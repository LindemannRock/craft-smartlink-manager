<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Integration;

use Craft;
use craft\elements\Asset;
use craft\elements\User;
use craft\fs\Local;
use craft\models\Volume;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @since 5.40.0
 */
final class SmartLinkRelationsTest extends TestCase
{
    private ?Local $filesystem = null;
    private ?Volume $volume = null;

    protected function tearDown(): void
    {
        try {
            parent::tearDown();
        } finally {
            try {
                if ($this->volume?->id) {
                    Craft::$app->getVolumes()->deleteVolume($this->volume);
                }
            } finally {
                if ($this->filesystem) {
                    Craft::$app->getFs()->removeFilesystem($this->filesystem);
                }
            }
        }
    }

    private function image(string $filename): Asset
    {
        $app = Craft::$app;
        $root = $app->getPath()->getTempPath();
        self::assertStringStartsWith(sys_get_temp_dir() . '/smartlink-manager-fixture-', $root);
        if (!$this->volume) {
            $handle = 'images' . bin2hex(random_bytes(6));
            $folder = Craft::getAlias('@webroot') . '/' . $handle;
            $this->trackTempPath($folder);
            $fs = new Local(['name' => $handle, 'handle' => $handle, 'path' => $folder, 'hasUrls' => true, 'url' => '/images']);
            self::assertTrue($app->getFs()->saveFilesystem($fs), (string)json_encode($fs->getErrors()));
            $this->filesystem = $fs;
            $this->volume = new Volume(['name' => $handle, 'handle' => $handle, 'fsHandle' => $handle]);
            self::assertTrue($app->getVolumes()->saveVolume($this->volume));
        }
        $path = "$root/{$this->volume->handle}-$filename";
        $this->trackTempPath($path);
        imagepng(imagecreatetruecolor(16, 12), $path);
        $asset = new Asset([
            'tempFilePath' => $path,
            'filename' => $filename,
            'newFolderId' => $app->getAssets()->getRootFolderByVolumeId($this->volume->id)->id,
            'volumeId' => $this->volume->id,
            'scenario' => Asset::SCENARIO_CREATE,
        ]);
        $this->saveTestElement($asset, true);

        return $asset;
    }

    private function link(?User $author, ?Asset $image): SmartLink
    {
        $link = $this->seedSmartLink(['postDate' => new \DateTime('2025-01-01')]);
        $link->authorId = $author?->id;
        $link->imageId = $image?->id;
        self::assertTrue($this->smartLinks->saveSmartLink($link));

        return $link;
    }

    /** @return array{int, int} */
    private function reads(callable $operation): array
    {
        [$sql] = SmartLinkQueryProbe::observe($operation);

        return [count(preg_grep('/join users /', $sql)), count(preg_grep('/join assets /', $sql))];
    }

    /** @return iterable<string, array{list<string>, int, int}> */
    public static function requestedRelations(): iterable
    {
        yield 'author' => [['author'], 1, 0];
        yield 'image' => [['image'], 0, 1];
        yield 'both' => [['image', 'author'], 1, 1];
        yield 'neither' => [[], 0, 0];
    }

    /** @param list<string> $with */
    #[DataProvider('requestedRelations')]
    public function testOnlyRequestedRelationsAreBatched(array $with, int $users, int $assets): void
    {
        $author = $this->createTestUser('author');
        $image = $this->image('shared.png');
        $ids = [
            $this->link($author, $image)->id,
            $this->link($author, $image)->id,
            $this->link($this->createTestUser('writer'), $this->image('other.png'))->id,
            $this->link(null, null)->id,
        ];
        $links = [];
        $load = $this->reads(static function() use ($ids, $with, &$links): void {
            $links = SmartLink::find()->id($ids)->orderBy('elements.id')->with($with)->all();
        });
        self::assertSame($ids, array_column($links, 'id'));
        $access = static function() use ($links): void {
            foreach ($links as $link) {
                self::assertSame($link->imageId, $link->getImage()?->id);
                self::assertSame($link->authorId, $link->getAuthor()?->id);
                self::assertSame($link->getImage(), $link->image);
                self::assertSame($link->getAuthor(), $link->author);
            }
        };
        $first = $this->reads($access);
        self::assertSame([0, 0], $this->reads($access));
        self::assertSame('shared.png', $links[0]->getSearchKeywords('imageFilename'));
        self::assertSame($author->id, $links[0]->getAuthor()->id);
        self::assertNotSame($links[0]->getAuthor(), $links[1]->getAuthor());
        self::assertNotSame($links[0]->getImage(), $links[1]->getImage());
        self::assertNotSame($links[0]->getImage()->dateCreated, $links[1]->getImage()->dateCreated);
        self::assertFalse($links[0]->getImage()->isAttributeDirty('title'));
        self::assertSame([[$users, $assets], [$users ? 0 : 3, $assets ? 0 : 3]], [$load, $first], 'User and asset reads during hydration, then first access');
    }

    public function testNullAndTrashedRelationsDoNotRetryOrClearStoredIds(): void
    {
        $empty = $this->link(null, null);
        self::assertSame([0, 0], $this->reads(static function() use ($empty): void {
            $link = SmartLink::find()->id($empty->id)->with(['author', 'image'])->one();
            self::assertNull($link->getAuthor());
            self::assertNull($link->getImage());
        }));
        $image = $this->image('trashed.png');
        $link = $this->link(null, $image);
        $image->keepFileOnDelete = true;
        self::assertTrue(Craft::$app->getElements()->deleteElement($image));
        try {
            $loaded = SmartLink::find()->id($link->id)->with(['image'])->one();
            self::assertInstanceOf(SmartLink::class, $loaded);
            self::assertSame($image->id, $loaded->imageId);
            self::assertSame([0, 0], $this->reads(static function() use ($loaded): void {
                self::assertNull($loaded->getImage());
                self::assertNull($loaded->image);
            }));
        } finally {
            self::assertTrue(Craft::$app->getElements()->restoreElement(Asset::find()->trashed()->id($image->id)->one()));
        }
        self::assertNull($loaded->getImage());
        self::assertSame($image->id, SmartLink::find()->id($link->id)->one()->getImage()->id);
    }

    public function testLocalizedIdsUseTheCurrentAssetQueryAndKeepIndependentSnapshots(): void
    {
        $sites = Craft::$app->getSites();
        $primary = $sites->getPrimarySite();
        $other = $sites->getSiteByHandle('smartlinkDe');
        $this->applySettingsForTest(['enabledSites' => [$primary->id, $other->id]]);
        $author = $this->createTestUser('writer');
        $first = $this->image('first.png');
        $second = $this->image('second.png');
        $link = $this->link($author, $first);
        $variant = $this->smartLinks->getSmartLinkById($link->id, $other->id);
        self::assertInstanceOf(SmartLink::class, $variant);
        $variant->title = 'Zweite';
        $variant->imageId = $second->id;
        $variant->imageSize = 'sm';
        self::assertTrue($this->smartLinks->saveSmartLink($variant));
        $query = SmartLink::find()->id($link->id)->siteId([$primary->id, $other->id])->with(['image', 'author']);
        $loaded = (clone $query)->indexBy('siteId')->all();
        self::assertCount(2, $loaded);
        self::assertSame($first->id, $loaded[$primary->id]->getImage()->id);
        $translated = $loaded[$other->id];
        self::assertSame('Zweite', $translated->title);
        self::assertSame('sm', $translated->imageSize);
        self::assertSame($second->id, $translated->getImage()->id);
        self::assertSame($primary->id, $translated->getImage()->siteId);
        self::assertNotSame($loaded[$primary->id]->getAuthor(), $translated->getAuthor());
        $originalSite = $sites->getCurrentSite();
        try {
            $sites->setCurrentSite($other);
            $expected = Asset::find()->id($second->id)->one();
            $new = (clone $query)->siteId($other->id)->one();
            self::assertSame($expected?->siteId, $new->getImage()?->siteId);
            self::assertSame($second->id, $translated->getImage()->id);
        } finally {
            $sites->setCurrentSite($originalSite);
        }
    }

    public function testEagerValuesFollowIdChangesAndDoNotShareMutableObjects(): void
    {
        $user = $this->createTestUser('author');
        $other = $this->createTestUser('editor');
        $image = $this->image('first.png');
        $replacement = $this->image('replacement.png');
        $link = $this->link($user, $image);
        $query = SmartLink::find()->id($link->id)->with(['author', 'image']);
        $loaded = (clone $query)->one();
        self::assertInstanceOf(SmartLink::class, $loaded);
        $copy = clone $loaded;
        self::assertNotSame($copy->getImage(), $loaded->getImage());
        self::assertNotSame($copy->getAuthor(), $loaded->getAuthor());
        $loaded->authorId = $loaded->imageId = null;
        self::assertNull($loaded->getImage());
        self::assertNull($loaded->getAuthor());
        $loaded->imageId = $replacement->id;
        $loaded->authorId = $other->id;
        $loaded->title = 'Updated';
        self::assertTrue($this->smartLinks->saveSmartLink($loaded));
        self::assertSame('replacement.png', $loaded->getSearchKeywords('imageFilename'));
        self::assertSame($other->id, $loaded->getAuthor()->id);
        self::assertSame($image->id, $copy->getImage()->id);
        self::assertSame($replacement->id, $query->one()->getImage()->id);
    }

    public function testCustomPlansAndRawQueriesDoNotPopulateScalarRelations(): void
    {
        $image = $this->image('file.png');
        $link = $this->link($this->createTestUser('writer'), $image);
        $query = SmartLink::find()->id($link->id);
        self::assertSame([0, 0], $this->reads(static function() use ($query, $link): void {
            $with = (clone $query)->with(['image', 'author']);
            self::assertCount(1, (clone $with)->asArray()->all());
            self::assertSame([$link->id], (clone $with)->ids());
            self::assertTrue((clone $with)->exists());
            self::assertSame(1, (int)(clone $with)->count());
        }));
        foreach (['image as preview', 'image.uploader', ['image', ['status' => null]], ['path' => 'image', 'count' => true]] as $plan) {
            $result = null;
            self::assertSame([0, 0], $this->reads(static function() use ($query, $plan, &$result): void {
                $result = (clone $query)->with([$plan])->one();
            }));
            self::assertInstanceOf(SmartLink::class, $result);
            self::assertSame($image->id, $result->getImage()->id);
            self::assertSame($image->id, $result->imageId);
        }
    }
}
