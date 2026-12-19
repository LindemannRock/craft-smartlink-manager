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
use craft\db\Query;
use craft\db\Table;
use craft\elements\Asset;
use craft\elements\User;
use craft\events\ElementEvent;
use craft\fs\Local;
use craft\models\Volume;
use craft\queue\jobs\UpdateSearchIndex;
use craft\queue\Queue;
use craft\services\Elements;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use yii\queue\PushEvent;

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

    private function image(string $filename, ?string $title = null): Asset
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
            'title' => $title,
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
            $available = Asset::find()->id($first->id)->one();
            $translated->imageId = $first->id;
            self::assertSame($available?->siteId, $translated->getImage()?->siteId);
            $lazy = SmartLink::find()->id($link->id)->siteId($primary->id)->one();
            self::assertSame($available?->siteId, $lazy->getImage()?->siteId);
            $sites->setCurrentSite($primary);
            self::assertSame($available?->siteId, $lazy->getImage()?->siteId);
            $lazy->imageId = $second->id;
            self::assertSame($primary->id, $lazy->getImage()?->siteId);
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

    public function testOnlyTheRequestedChangedIdRequiresAnotherLookup(): void
    {
        $first = $this->createTestUser('author');
        $second = $this->createTestUser('editor');
        $a = $this->image('first.png');
        $b = $this->image('second.png');
        $link = new SmartLink(['authorId' => $first->id, 'imageId' => $a->id]);
        $check = static function() use ($link): void {
            self::assertSame($link->authorId, $link->getAuthor()?->id);
            self::assertSame($link->imageId, $link->getImage()?->id);
        };
        self::assertSame([1, 1], $this->reads($check));
        $author = $link->getAuthor();
        $image = $link->getImage();
        $clone = clone $link;
        self::assertSame([0, 0], $this->reads(static function() use ($link, $first, $second, $a, $b, $author, $image): void {
            $link->authorId = $second->id;
            $link->imageId = $b->id;
            $link->authorId = $first->id;
            $link->imageId = $a->id;
            self::assertSame($author, $link->getAuthor());
            self::assertSame($image, $link->getImage());
            $link->authorId = $second->id;
            $link->imageId = $b->id;
        }));
        self::assertSame([1, 0], $this->reads(static function() use ($link, $second): void {
            self::assertSame($second->id, $link->getAuthor()?->id);
        }));
        self::assertSame([0, 1], $this->reads($check));
        self::assertSame([0, 0], $this->reads($check));
        $link->authorId = $first->id;
        $link->imageId = $a->id;
        self::assertSame([1, 1], $this->reads($check));
        self::assertSame($author, $clone->getAuthor());
        self::assertSame($image, $clone->getImage());
        $clone->authorId = $clone->imageId = null;
        self::assertNull($clone->getAuthor());
        self::assertNull($clone->getImage());
        self::assertSame([0, 0], $this->reads($check));
    }

    public function testFailedValidationAndRetryKeepCurrentIdsSeparateFromStoredValues(): void
    {
        $author = $this->createTestUser('author');
        $image = $this->image('first.png');
        $link = $this->link(null, null);
        self::assertNull($link->getAuthor());
        self::assertNull($link->getImage());
        $link->authorId = $author->id;
        $link->imageId = $image->id;
        $link->imageSize = 'invalid';
        self::assertFalse($this->smartLinks->saveSmartLink($link));
        self::assertTrue($link->hasErrors('imageSize'));
        $stored = $this->smartLinks->getSmartLinkById($link->id);
        self::assertNull($stored->authorId);
        self::assertNull($stored->imageId);
        self::assertSame($image->id, $link->getImage()?->id);
        self::assertSame($author->id, $link->getAuthor()?->id);
        $link->imageSize = 'sm';
        $link->title = 'Retry';
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $stored = $this->smartLinks->getSmartLinkById($link->id);
        self::assertSame($image->id, $stored->getImage()?->id);
        self::assertSame($author->id, $stored->getAuthor()?->id);
        $link->authorId = $link->imageId = null;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        self::assertNull($link->getAuthor());
        self::assertNull($link->getImage());
        $stored = $this->smartLinks->getSmartLinkById($link->id);
        self::assertNull($stored->authorId);
        self::assertNull($stored->imageId);
    }

    public function testUnavailableTargetsAreRememberedUntilReassigned(): void
    {
        $author = $this->createTestUser('author');
        $image = $this->image('previous.png');
        $other = $this->createTestUser('editor');
        $replacement = $this->image('current.png');
        $saved = $this->link($author, $image);
        $app = Craft::$app;
        $image->keepFileOnDelete = true;
        $app->getUsers()->suspendUser($author);
        try {
            self::assertTrue($app->getElements()->deleteElement($image));
            try {
                $link = SmartLink::find()->id($saved->id)->one();
                $expected = User::find()->id($author->id)->one();
                $missing = static function() use ($link, $expected): void {
                    self::assertSame($expected?->id, $link->getAuthor()?->id);
                    self::assertNull($link->getImage());
                };
                self::assertSame([1, 1], $this->reads($missing));
                self::assertSame([0, 0], $this->reads($missing));
            } finally {
                self::assertTrue($app->getElements()->restoreElement(Asset::find()->trashed()->id($image->id)->one()));
            }
        } finally {
            $app->getUsers()->unsuspendUser($author);
        }
        self::assertSame([0, 0], $this->reads($missing));
        $link->authorId = $other->id;
        $link->imageId = $replacement->id;
        self::assertSame($other->id, $link->getAuthor()?->id);
        self::assertSame($replacement->id, $link->getImage()?->id);
    }

    /** @return iterable<string, array{bool, bool}> */
    public static function indexingCases(): iterable
    {
        yield 'immediate after reading' => [true, true];
        yield 'immediate after indexing' => [true, false];
        yield 'queued after reading' => [false, true];
        yield 'queued after indexing' => [false, false];
    }

    #[DataProvider('indexingCases')]
    public function testTitleEditIndexesTheReassignedImage(bool $immediate, bool $explicit): void
    {
        $first = $this->image('oldfile.png', 'Oldpicture');
        $second = $this->image('newfile.png', 'Newpicture');
        $seed = $this->seedSmartLink(['postDate' => new \DateTime('2025-01-01')]);
        $link = $this->smartLinks->getSmartLinkById($seed->id);
        $link->updateSearchIndexImmediately = true;
        $link->imageId = $first->id;
        $link->title = 'First title';
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $matches = static fn(string $term): bool => SmartLink::find()->id($seed->id)->siteId($seed->siteId)->search($term)->exists();
        self::assertTrue($matches('oldpicture'));
        self::assertTrue($matches('oldfile'));
        if ($explicit) {
            $link = $this->smartLinks->getSmartLinkById($link->id);
            self::assertSame($first->id, $link->getImage()?->id);
        }
        $link->updateSearchIndexImmediately = $immediate;
        $link->imageId = $second->id;
        $link->title = 'Second title';
        $queue = Craft::$app->getQueue();
        self::assertInstanceOf(Queue::class, $queue);
        $jobs = [];
        $capture = static function(PushEvent $event) use ($link, &$jobs): void {
            if ($event->job instanceof UpdateSearchIndex && $event->job->elementId === $link->id) {
                $jobs[] = (string)$event->id;
            }
        };
        $queue->on(Queue::EVENT_AFTER_PUSH, $capture);
        try {
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertSame($immediate, !$jobs);
            foreach ($jobs as $id) {
                self::assertTrue($queue->executeJob($id));
                self::assertFalse($queue->isFailed($id));
            }
        } finally {
            $queue->off(Queue::EVENT_AFTER_PUSH, $capture);
            foreach ($jobs as $id) {
                $queue->release($id);
            }
        }
        self::assertSame($second->id, $this->smartLinks->getSmartLinkById($link->id)->getImage()?->id);
        self::assertFalse($matches('oldpicture'));
        self::assertFalse($matches('oldfile'));
        self::assertTrue($matches('newpicture'));
        self::assertTrue($matches('newfile'));
        self::assertSame($second->id, $link->getImage()?->id);
    }

    /** @return iterable<string, array{bool, string}> */
    public static function imageEdits(): iterable
    {
        foreach ([true, false] as $immediate) {
            foreach (['assign', 'replace', 'remove'] as $edit) {
                yield ($immediate ? 'immediate ' : 'queued ') . $edit => [$immediate, $edit];
            }
        }
    }

    #[DataProvider('imageEdits')]
    public function testImageEditUpdatesOnlyLocalSearchKeywords(bool $immediate, string $edit): void
    {
        $app = Craft::$app;
        $primary = $app->getSites()->getPrimarySite()->id;
        $other = $app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $a = $this->image('oldfile.png', 'Oldpicture');
        $b = $this->image('newfile.png', 'Newpicture');
        $site = $immediate ? $primary : $other;
        $sibling = $immediate ? $other : $primary;
        $link = new SmartLink([
            'siteId' => $site,
            'slug' => 'ever-' . bin2hex(random_bytes(6)),
            'title' => 'Evergreen',
            'fallbackUrl' => 'https://example.org/',
            'postDate' => new \DateTime('2025-01-01'),
            'imageId' => $edit === 'assign' ? null : $a->id,
            'updateSearchIndexImmediately' => true,
        ]);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->trackElementForCleanup($link->id);
        $seed = $link;
        $keywords = static fn(int $id): array => array_map(
            static fn(string $term): bool => SmartLink::find()->id($seed->id)->siteId($id)->status(null)->search($term)->exists(),
            ['oldpicture', 'oldfile', 'newpicture', 'newfile', 'evergreen'],
        );
        $old = [true, true, false, false, true];
        $empty = [false, false, false, false, true];
        $before = $edit === 'assign' ? $empty : $old;
        self::assertSame($before, $keywords($site));
        if ($edit !== 'remove') {
            $link = SmartLink::find()->id($seed->id)->siteId($site)->status(null)->with($edit === 'assign' ? ['image'] : [])->one();
        }
        $link->updateSearchIndexImmediately = $immediate;
        $link->imageId = $edit === 'remove' ? null : $b->id;
        $queue = $app->getQueue();
        self::assertInstanceOf(Queue::class, $queue);
        $jobs = $requests = [];
        $capture = static function(PushEvent $event) use ($link, &$jobs): void {
            if ($event->job instanceof UpdateSearchIndex && $event->job->elementId === $link->id) {
                $jobs[$event->id] = $event->job->siteId;
            }
        };
        $observe = static function(ElementEvent $event) use ($link, &$requests): void {
            if ($event->element->id === $link->id) {
                $requests[] = $event->element->siteId;
            }
        };
        $pending = static fn(): int => (int)(new Query())->from(Table::SEARCHINDEXQUEUE)->where(['elementId' => $seed->id])->count();
        $queue->on(Queue::EVENT_AFTER_PUSH, $capture);
        $app->getElements()->on(Elements::EVENT_BEFORE_UPDATE_SEARCH_INDEX, $observe);
        try {
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertSame($link->imageId, $this->smartLinks->getSmartLinkById($seed->id, $site)->imageId);
            if (!$immediate) {
                self::assertSame($before, $keywords($site));
                self::assertSame(1, $pending());
            }
            foreach ($jobs as $id => $jobSite) {
                self::assertTrue($queue->executeJob((string)$id));
                self::assertFalse($queue->isFailed((string)$id));
            }
            self::assertSame($edit === 'remove' ? $empty : [false, false, true, true, true], $keywords($site));
            self::assertSame($before, $keywords($sibling));
            self::assertSame(0, $pending());
            self::assertSame($link->imageId, $link->getImage()?->id);
            $saved = $link->imageId;
            $link->imageId = $a->id;
            $link->imageId = $saved;
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertSame([$site], $requests);
            self::assertSame($immediate ? [] : [$site], array_values($jobs));
        } finally {
            $app->getElements()->off(Elements::EVENT_BEFORE_UPDATE_SEARCH_INDEX, $observe);
            $queue->off(Queue::EVENT_AFTER_PUSH, $capture);
            foreach (array_keys($jobs) as $id) {
                $queue->release((string)$id);
            }
        }
    }

    public function testReusedAndPartialElementsFollowEditsAcrossRollbackAndRetry(): void
    {
        $first = $this->createTestUser('author');
        $second = $this->createTestUser('editor');
        $a = $this->image('first.png');
        $b = $this->image('second.png');
        $saved = $this->link($first, $a);
        $query = SmartLink::find()->id($saved->id);
        $link = (clone $query)->one();
        $partial = (clone $query)->select(['elements.id', 'elements_sites.siteId'])->one();
        self::assertSame($a->id, $partial->getImage()?->id);
        self::assertNull($partial->getAuthor());
        $partial->authorId = $second->id;
        $partial->imageId = $b->id;
        self::assertSame($a->id, $link->getImage()?->id);
        self::assertSame($first->id, $link->getAuthor()?->id);
        $link->authorId = $second->id;
        $link->imageId = $b->id;
        $link->title = 'Changed';
        $transaction = Craft::$app->getDb()->beginTransaction();
        try {
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertSame($second->id, $link->getAuthor()?->id);
            self::assertSame($b->id, $link->getImage()?->id);
        } finally {
            $transaction->rollBack();
        }
        $original = (clone $query)->one();
        self::assertSame($first->id, $original->authorId);
        self::assertSame($a->id, $original->imageId);
        $link->title = 'Retried';
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $fresh = $query->one();
        foreach ([$partial, $link, $fresh] as $current) {
            self::assertSame($second->id, $current->getAuthor()?->id);
            self::assertSame($b->id, $current->getImage()?->id);
        }
        self::assertSame($first->id, $original->getAuthor()?->id);
        self::assertSame($a->id, $original->getImage()?->id);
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
