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
use DateTime;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\integrations\SmartLinkType;
use lindemannrock\smartlinkmanager\tests\TestCase;

/**
 * @since 5.40.0
 */
final class SmartLinkPublicationTest extends TestCase
{
    public function testEnabledQueryIncludesUnscheduledLinksUntilExpiry(): void
    {
        $past = new DateTime('-1 day');
        $future = new DateTime('+1 day');
        $open = $this->seedSmartLink();
        $limited = $this->seedSmartLink(['dateExpired' => $future]);
        $dated = $this->seedSmartLink(['postDate' => $past]);
        $pending = $this->seedSmartLink(['postDate' => $future]);
        $expired = $this->seedSmartLink(['dateExpired' => $past]);
        $disabled = $this->seedSmartLink(['enabled' => false]);
        $ids = [$open->id, $limited->id, $dated->id, $pending->id, $expired->id, $disabled->id];
        $query = SmartLink::find()->siteId($open->siteId)->id($ids)->orderBy(['elements.id' => SORT_ASC]);

        self::assertSame($ids, (clone $query)->status(null)->ids());
        self::assertSame([$pending->id], (clone $query)->status('pending')->ids());
        self::assertSame([$expired->id], (clone $query)->status('expired')->ids());
        self::assertSame([$disabled->id], (clone $query)->status('disabled')->ids());
        $expected = [$open->id, $limited->id, $dated->id];
        self::assertSame($expected, (clone $query)->status('enabled')->ids());
        self::assertSame($expected, $query->ids());
    }

    public function testUndatedSelectionRespectsEachSiteWhileExistingReferencesRemainValid(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other]]);
        $link = $this->seedSmartLink(['enabled' => false]);
        $query = SmartLink::find()->id($link->id);
        $localized = (clone $query)->siteId($other)->status(null)->one();
        self::assertInstanceOf(SmartLink::class, $localized);
        $localized->setEnabledForSite(true);
        self::assertTrue($this->smartLinks->saveSmartLink($localized));
        $reloaded = (clone $query)->siteId($other)->status(null)->one();
        self::assertNull($reloaded->postDate);
        self::assertSame(SmartLink::STATUS_ENABLED, $reloaded->getStatus());
        $type = new SmartLinkType();
        self::assertTrue($type->validateValue($type->value($link)));
        self::assertFalse((clone $query)->siteId($primary)->status('enabled')->exists());
        self::assertTrue((clone $query)->siteId($other)->status('enabled')->exists());
    }
}
