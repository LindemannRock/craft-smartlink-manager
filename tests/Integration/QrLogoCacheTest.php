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
use craft\events\InvalidateElementCachesEvent;
use craft\fs\Local;
use craft\models\Volume;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\services\QrCodeService;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use yii\caching\FileCache;

/**
 * @since 5.40.0
 */
final class QrLogoCacheTest extends TestCase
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

    /** @return iterable<string, array{string, string}> */
    public static function changes(): iterable
    {
        foreach (['craft', 'file'] as $storage) {
            foreach (['replace', 'trash', 'restore', 'permanent', 'site', 'commit', 'rollback', 'reader', 'late', 'retry'] as $change) {
                yield "$storage $change" => [$storage, $change];
            }
        }
    }

    #[DataProvider('changes')]
    public function testSharedOverrideAndDefaultFollowTheAsset(string $storage, string $change): void
    {
        $app = Craft::$app;
        self::assertStringStartsWith(sys_get_temp_dir() . '/smartlink-manager-fixture-', $app->getPath()->getTempPath());
        $runtime = $app->getRuntimePath();
        $cache = $app->getCache();
        $root = $this->createTrackedTempDirectory('smartlink-logo-');
        try {
            $app->setRuntimePath($root);
            $app->set('cache', new FileCache(['cachePath' => $root . '/cache']));
            $logo = $this->createLogo();
            $override = $this->seedSmartLink();
            $override->qrLogoId = $logo->id;
            $default = $this->seedSmartLink();
            $this->applySettingsForTest([
                'cacheStorageMethod' => $storage,
                'enableQrCodeCache' => true,
                'enableQrLogo' => true,
                'defaultQrLogoId' => $logo->id,
                'defaultQrFormat' => 'png',
                'defaultQrErrorCorrection' => 'H',
            ]);

            $elements = $app->getElements();
            if ($change === 'restore') {
                $logo->keepFileOnDelete = true;
                self::assertTrue($elements->deleteElement($logo));
            }
            $before = $this->outputs($override, $default);
            $bare = $override->getQrCode(['logo' => null]);
            self::assertSame($change === 'restore', $before[0] === $bare);
            $this->assertWarm($override, $default, $before);

            if (in_array($change, ['commit', 'rollback', 'reader'], true)) {
                $this->assertTransactionOutcome($change, $logo, $override, $default, $before, $bare);
                return;
            }

            if ($change === 'late' || $change === 'retry') {
                $this->assertRenderRecovery($change, $logo, $override);
                return;
            }

            if ($change === 'site') {
                // Hold the destination fixed. The Asset is assigned only to its original site.
                $sites = $app->getSites();
                $original = $sites->getCurrentSite();
                try {
                    $sites->setCurrentSite($sites->getSiteByHandle('smartlinkDe'));
                    self::assertSame($bare, $this->outputs($override, $default)[0]);
                } finally {
                    $sites->setCurrentSite($original);
                }
                $this->assertWarm($override, $default, $before);
                return;
            }

            if ($change === 'replace') {
                foreach ([0x0000ff, 0x00ff00] as $color) {
                    $app->getAssets()->replaceAssetFile($logo, $this->image($color), $logo->filename);
                    $after = $this->outputs($override, $default);
                    self::assertNotSame($before[0], $after[0]);
                    self::assertNotSame($before[1], $after[1]);
                    self::assertNotSame($bare, $after[0]);
                    $before = $after;
                }
            } else {
                if ($change === 'restore') {
                    self::assertTrue($elements->restoreElement(Asset::find()->trashed()->id($logo->id)->one()));
                } else {
                    self::assertTrue($elements->deleteElement($logo, $change === 'permanent'));
                }
                $after = $this->outputs($override, $default);
                self::assertNotSame($before[0], $after[0]);
                self::assertNotSame($before[1], $after[1]);
                self::assertSame($change !== 'restore', $after[0] === $bare);
            }
            $this->assertWarm($override, $default, $after);
        } finally {
            $app->set('cache', $cache);
            $app->setRuntimePath($runtime);
        }
    }

    /** @param list<string> $before */
    private function assertTransactionOutcome(string $change, Asset $logo, SmartLink $override, SmartLink $default, array $before, string $bare): void
    {
        $elements = Craft::$app->getElements();
        $logo->keepFileOnDelete = true;
        if ($change === 'commit') {
            // Craft has changed the tag but has not yet updated dateDeleted.
            $during = null;
            $listener = static function(InvalidateElementCachesEvent $event) use ($logo, $override, &$during): void {
                if ($event->element?->id === $logo->id) {
                    $during = $override->getQrCode();
                }
            };
            $elements->on($elements::EVENT_INVALIDATE_CACHES, $listener);
            try {
                self::assertTrue($elements->deleteElement($logo));
            } finally {
                $elements->off($elements::EVENT_INVALIDATE_CACHES, $listener);
            }
            self::assertSame($before[0], $during);
            $expected = $bare;
        } elseif ($change === 'reader') {
            // A second connection still sees the committed logo after the tag has changed.
            $writer = Craft::$app->getDb();
            $reader = clone $writer;
            $transaction = $writer->beginTransaction();
            try {
                self::assertTrue($elements->deleteElement($logo));
                try {
                    Craft::$app->set('db', $reader);
                    self::assertSame($before, $this->outputs($override, $default));
                } finally {
                    Craft::$app->set('db', $writer);
                }
                $transaction->commit();
            } finally {
                if ($transaction->getIsActive()) {
                    $transaction->rollBack();
                }
                $reader->close();
            }
            $expected = $bare;
        } else {
            $transaction = Craft::$app->getDb()->beginTransaction();
            try {
                self::assertTrue($elements->deleteElement($logo));
                self::assertSame($bare, $override->getQrCode());
                self::assertNotSame($before[1], $default->getQrCode());
            } finally {
                $transaction->rollBack();
            }
            $expected = $before[0];
        }

        $after = $this->outputs($override, $default);
        self::assertSame($expected, $after[0]);
        $this->assertWarm($override, $default, $after);
    }

    private function assertRenderRecovery(string $change, Asset $logo, SmartLink $link): void
    {
        $renderer = new class() extends QrCodeService {
            public ?\Closure $beforeEncode = null;

            protected function encodeLogoPng(\GdImage $image): string|false
            {
                $callback = $this->beforeEncode;
                $this->beforeEncode = null;
                if ($callback && !$callback()) {
                    return false;
                }

                return parent::encodeLogoPng($image);
            }
        };
        $url = $link->getRedirectUrl() . '?size=print';
        $render = static fn(bool $cache = true): string => $renderer->generateQrCode($url, ['logo' => $logo->id, '_cache' => $cache]);
        $branded = $render(false);
        $bare = $renderer->generateQrCode($url, ['_cache' => false]);
        self::assertNotSame($bare, $branded);
        if ($change === 'late') {
            // Complete a newer render while the first writer still holds the old pixels.
            $renderer->beforeEncode = static function() use ($logo, $render, $bare): bool {
                $logo->keepFileOnDelete = true;
                self::assertTrue(Craft::$app->getElements()->deleteElement($logo));
                self::assertSame($bare, $render());
                return true;
            };
            self::assertSame($branded, $render());
            $expected = $bare;
        } else {
            $renderer->beforeEncode = static fn(): bool => false;
            self::assertSame($bare, $render());
            $expected = $branded;
        }

        self::assertSame($expected, $render(false));
        self::assertTrue($expected === $render());
        self::assertTrue($expected === $render());
    }

    /** @return list<string> */
    private function outputs(SmartLink ...$links): array
    {
        $outputs = [];
        foreach ($links as $link) {
            $png = $link->getQrCode();
            self::assertStringStartsWith("\x89PNG", $png);
            self::assertSame(256, getimagesizefromstring($png)[0]);
            self::assertTrue($link->getQrCode(['_cache' => false]) === $png, 'Warm and fresh PNG bytes must match.');
            $outputs[] = $png;
        }

        return $outputs;
    }

    /** @param list<string> $expected */
    private function assertWarm(SmartLink $override, SmartLink $default, array $expected): void
    {
        [$queries] = SmartLinkQueryProbe::observe(static function() use ($override, $default, $expected): void {
            self::assertSame($expected, [$override->getQrCode(), $default->getQrCode()]);
        });
        self::assertSame([], array_filter($queries, static fn(string $sql): bool => str_contains($sql, 'join assets ')));
    }

    private function createLogo(): Asset
    {
        $app = Craft::$app;
        $handle = 'logos' . bin2hex(random_bytes(6));
        $folder = $this->createTrackedTempDirectory('smartlink-logos-');
        $fs = new Local(['name' => $handle, 'handle' => $handle, 'path' => $folder]);
        self::assertTrue($app->getFs()->saveFilesystem($fs));
        $this->filesystem = $fs;
        $this->volume = new Volume(['name' => $handle, 'handle' => $handle, 'fsHandle' => $handle]);
        self::assertTrue($app->getVolumes()->saveVolume($this->volume));
        $asset = new Asset([
            'tempFilePath' => $this->image(0xff0000),
            'filename' => 'logo.png',
            'newFolderId' => $app->getAssets()->getRootFolderByVolumeId($this->volume->id)->id,
            'volumeId' => $this->volume->id,
            'scenario' => Asset::SCENARIO_CREATE,
        ]);
        $this->saveTestElement($asset, true);

        return $asset;
    }

    private function image(int $color): string
    {
        $path = Craft::$app->getPath()->getTempPath() . '/' . bin2hex(random_bytes(8)) . '.png';
        $this->trackTempPath($path);
        $image = imagecreatetruecolor(40, 40);
        imagefill($image, 0, 0, $color);
        self::assertTrue(imagepng($image, $path));

        return $path;
    }
}
