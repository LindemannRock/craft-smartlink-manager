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
use craft\helpers\Db;
use lindemannrock\base\testing\StubConsoleRequest;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\jobs\CleanupAnalyticsJob;
use lindemannrock\smartlinkmanager\models\DeviceInfo;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\base\ModelEvent;

/**
 * Analytics history belongs to the persisted campaign across all sites.
 *
 * @since 5.40.0
 */
final class AnalyticsHistoryTest extends TestCase
{
    private const TABLE = '{{%smartlinkmanager_analytics}}';

    protected function setUp(): void
    {
        parent::setUp();
        $this->applySettingsForTest([
            'enableGeoDetection' => false,
            'ipHashSalt' => bin2hex(random_bytes(16)),
            'analyticsRetention' => 90,
        ]);
    }

    public function testTrashAndRestoreKeepSiteHistoryUntilPermanentDeletion(): void
    {
        $elements = Craft::$app->getElements();
        [$primary, $other] = array_values(Craft::$app->getSites()->getAllSites());
        $control = $this->seedSmartLink();
        $this->track($control);
        $untouched = $this->rows($control);
        self::assertCount(1, $untouched);

        $link = $this->seedSmartLink();
        $localized = $this->load($link, false, $other->id);
        $localized->fallbackUrl = 'https://example.com/localized';
        self::assertTrue($this->smartLinks->saveSmartLink($localized));
        $this->track($link);
        $this->track($localized);
        $history = $this->rows($link);
        self::assertSame([$primary->id, $other->id], array_map('intval', array_column($history, 'siteId')));

        for ($cycle = 0; $cycle < 2; $cycle++) {
            self::assertTrue($this->smartLinks->deleteSmartLink($link));
            $trashed = $this->load($link, true);
            self::assertSame($history, $this->rows($trashed));
            self::assertSame(2, $this->fetchHitsFromDb($link->id));
            self::assertSame([], $this->analytics->getExportData($link->id, 'all'));
            self::assertSame(2, $this->analytics->getAnalyticsSummary('all', $link->id)['totalClicks']);
            self::assertTrue($elements->restoreElement($trashed));
            $link = $this->load($link);
            self::assertSame($history, $this->rows($link));
            self::assertSame(2, $link->hits);
            self::assertSame($localized->fallbackUrl, $this->load($link, false, $other->id)->fallbackUrl);
            self::assertCount(1, $this->analytics->getExportData($link->id, 'all', $other->id));
            self::assertSame($untouched, $this->rows($control));
        }

        $this->track($link);
        self::assertSame(3, $this->fetchHitsFromDb($link->id));
        self::assertSame($history, array_slice($this->rows($link), 0, 2));
        self::assertCount(3, $this->analytics->getExportData($link->id, 'all'));
        self::assertTrue($elements->deleteElement($link));
        self::assertTrue($elements->deleteElement($this->load($link, true), true));
        self::assertSame([], $this->rows($link));
        self::assertSame($untouched, $this->rows($control));
        self::assertSame(1, $this->fetchHitsFromDb($control->id));
    }

    public function testUnavailableCampaignsRetainEarlierVisitsUntilExplicitlyCleared(): void
    {
        foreach (['disabled', 'pending', 'expired'] as $status) {
            $link = $this->seedSmartLink();
            $this->track($link);
            $history = $this->rows($link);
            $link = $this->load($link);
            $link->setEnabledForSite($status !== 'disabled');
            $link->postDate = new \DateTime($status === 'pending' ? '+1 day' : '-2 days');
            $link->dateExpired = $status === 'expired' ? new \DateTime('-1 day') : null;
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertTrue($this->smartLinks->deleteSmartLink($link));
            self::assertTrue(Craft::$app->getElements()->restoreElement($this->load($link, true)));
            $restored = $this->load($link);
            self::assertSame($status, $restored->getStatus());
            self::assertSame($history, $this->rows($restored));
            self::assertSame(1, $this->analytics->deleteAnalyticsForLink($restored));
            self::assertSame([], $this->rows($restored));
            self::assertSame(1, $this->fetchHitsFromDb($link->id));
        }
    }

    public function testCancelledAndRolledBackDeletesLeaveTheCampaignIntact(): void
    {
        $link = $this->seedSmartLink();
        $this->track($link);
        $history = $this->rows($link);
        self::assertCount(1, $history);
        $link->on(SmartLink::EVENT_BEFORE_DELETE, static function(ModelEvent $event): void {
            $event->isValid = false;
        });
        self::assertFalse($this->smartLinks->deleteSmartLink($link));
        self::assertSame($history, $this->rows($link));

        foreach ([false, true] as $hard) {
            $link = $this->load($link);
            $failure = new \RuntimeException('Abort the deletion transaction');
            $link->on(SmartLink::EVENT_AFTER_DELETE, static function() use ($failure): void {
                throw $failure;
            });
            try {
                Craft::$app->getElements()->deleteElement($link, $hard);
                self::fail('Expected the afterDelete listener to abort deletion.');
            } catch (\RuntimeException $exception) {
                self::assertSame($failure, $exception);
            }
            self::assertSame(1, $this->load($link)->hits);
            self::assertSame($history, $this->rows($link));
        }
    }

    public function testRetentionStillAppliesInTrashAndGarbageCollectionRemovesRemainingHistory(): void
    {
        if (($_SERVER['SMARTLINK_MANAGER_TEST_PROJECT_ROOT'] ?? null) !== Craft::getAlias('@root')) {
            self::markTestSkipped('Global cleanup requires the disposable Craft fixture.');
        }

        $link = $this->seedSmartLink();
        $this->track($link);
        $this->track($link);
        $history = $this->rows($link);
        self::assertCount(2, $history);
        $transaction = Craft::$app->getDb()->beginTransaction();
        try {
            Db::update(self::TABLE, ['dateCreated' => Db::prepareDateForDb(new \DateTime('-91 days'))], ['id' => $history[0]['id']]);
            self::assertTrue($this->smartLinks->deleteSmartLink($link));
            self::assertCount(2, $this->rows($link));
            (new CleanupAnalyticsJob())->execute(Craft::$app->getQueue());
            self::assertSame([$history[1]], $this->rows($link));
            self::assertSame(2, $this->fetchHitsFromDb($link->id));
            Db::update('{{%elements}}', ['dateDeleted' => Db::prepareDateForDb(new \DateTime('-1 year'))], ['id' => $link->id]);
            Craft::$app->getGc()->hardDeleteElements();
            self::assertSame([], $this->rows($link));
            self::assertNull($this->fetchRow('{{%smartlinkmanager}}', ['id' => $link->id]));
        } finally {
            $transaction->rollBack();
        }
    }

    private function track(SmartLink $link): void
    {
        $request = Craft::$app->getRequest();
        try {
            Craft::$app->set('request', new StubConsoleRequest());
            $device = new DeviceInfo();
            $device->platform = 'other';
            $device->deviceType = 'desktop';
            $this->analytics->trackClick($link, $device, ['siteId' => $link->siteId]);
        } finally {
            Craft::$app->set('request', $request);
        }
    }

    private function load(SmartLink $link, bool $trashed = false, ?int $siteId = null): SmartLink
    {
        $result = SmartLink::find()->id($link->id)->siteId($siteId ?? $link->siteId)->status(null)->trashed($trashed)->one();
        self::assertInstanceOf(SmartLink::class, $result);
        return $result;
    }

    private function rows(SmartLink $link): array
    {
        return (new Query())->from(self::TABLE)->where(['linkId' => $link->id])->orderBy(['id' => SORT_ASC])->all();
    }
}
