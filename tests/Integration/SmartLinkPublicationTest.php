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
use craft\elements\actions\SetStatus;
use craft\services\Sites;
use DateTime;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\gql\resolvers\SmartLinkResolver;
use lindemannrock\smartlinkmanager\integrations\SmartLinkType;
use lindemannrock\smartlinkmanager\tests\TestCase;

/**
 * @since 5.40.0
 */
final class SmartLinkPublicationTest extends TestCase
{
    public function testBulkStatusPersistsForMixedSelectionsOnOneSite(): void
    {
        $this->withOneSite(function() {
            $live = $this->seedSmartLink();
            $off = $this->seedSmartLink(['enabled' => false]);
            $type = new SmartLinkType();
            $value = $type->value($live);
            self::assertNotNull($type->element($value)->getUrl());

            foreach ([false, false, true, true, false, true] as $enabled) {
                $this->changeStatus([$live, $off], $enabled);
                $this->assertPublication($live, $enabled, true);
                $this->assertPublication($off, $enabled, true);
                self::assertTrue($type->validateValue($value));
                self::assertSame($enabled, $type->element($value)->getUrl() !== null);
            }
        });
    }

    public function testDisabledLinkStaysDisabledThroughUnrelatedSaves(): void
    {
        $this->withOneSite(function() {
            $link = $this->seedSmartLink(['enabled' => false]);
            $elements = Craft::$app->getElements();
            $elements->resaveElements(SmartLink::find()->id($link->id)->status(null));
            $this->assertPublication($link, false, true);

            $edit = SmartLink::find()->id($link->id)->status(null)->one();
            $edit->title = 'Updated title';
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            $this->assertPublication($edit, false, true);
            $copy = $elements->duplicateElement($edit);
            $this->trackElementForCleanup((int)$copy->id);
            self::assertInstanceOf(SmartLink::class, $copy);
            $this->assertPublication($copy, false, true);
        });
    }

    public function testOneSiteLinkCanBeReenabledAfterAddingASite(): void
    {
        $id = null;
        $this->withOneSite(function() use (&$id) {
            $id = $this->seedSmartLink(['enabled' => false])->id;
        });

        $sites = Craft::$app->getSites();
        $primary = $sites->getPrimarySite()->id;
        $other = $sites->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other]]);
        $query = SmartLink::find()->siteId($primary)->id($id)->status(null);
        Craft::$app->getElements()->propagateElements(clone $query, [$other]);
        $link = $query->one();
        $this->assertPublication($link, false, true);
        $link->setEnabledForSite(true);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($link, true, true);
    }

    public function testBulkChangesOnlyAffectTheSelectedSite(): void
    {
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $link = $this->seedSmartLink();
        $localized = SmartLink::find()->siteId($other)->id($link->id)->status(null)->one();
        foreach ([false, true] as $enabled) {
            $this->changeStatus([$link], $enabled);
            $this->assertPublication($link, true, $enabled);
            $this->assertPublication($localized, true, true);
        }
    }

    /**
     * @param non-empty-list<SmartLink> $links
     */
    private function changeStatus(array $links, bool $enabled): void
    {
        $user = Craft::$app->getUser();
        $original = $user->getIdentity();
        try {
            $user->setIdentity(Craft::$app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            $action = new SetStatus([
                'elementType' => SmartLink::class,
                'status' => $enabled ? SetStatus::ENABLED : SetStatus::DISABLED,
            ]);
            $query = SmartLink::find()->siteId($links[0]->siteId)->id(array_column($links, 'id'))->status(null);
            self::assertTrue($action->performAction($query), (string)$action->getMessage());
        } finally {
            $user->setIdentity($original);
        }
    }

    private function withOneSite(callable $test): void
    {
        $sites = Craft::$app->getSites();
        $this->applySettingsForTest(['enabledSites' => [$sites->getPrimarySite()->id]]);
        // Limit the site inventory only. Craft still normalizes and persists both flags.
        Craft::$app->set('sites', new class() extends Sites {
            public function getAllSiteIds(?bool $withDisabled = null): array
            {
                return [$this->getPrimarySite()->id];
            }
        });
        try {
            $test();
        } finally {
            Craft::$app->set('sites', $sites);
        }
    }

    public function testDisabledLinkOnOneSupportedSiteRetainsGlobalSwitchUntilReenabled(): void
    {
        $this->withOneSite(function() {
            $link = $this->seedSmartLink(['enabled' => false]);
            $this->assertPublication($link, false, true);
            $type = new SmartLinkType();
            $value = $type->value($link);
            self::assertTrue($type->validateValue($value));
            self::assertNull($type->element($value)->getUrl());

            $edit = SmartLink::find()->id($link->id)->status(null)->one();
            $edit->setEnabledForSite(true);
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            $this->assertPublication($edit, true, true);
            self::assertNotNull($type->element($value)->getUrl());

            $edit->setEnabledForSite(false);
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            $this->assertPublication($edit, false, true);
            self::assertNull($type->element($value)->getUrl());

            self::assertTrue($this->smartLinks->deleteSmartLink($edit));
            self::assertNull($type->element($value));
            self::assertTrue(Craft::$app->getElements()->restoreElement($edit));
            self::assertTrue($type->validateValue($value));
            $this->assertPublication($edit, false, true);
        });
    }

    public function testDisablingOneVariantPreservesGlobalEnablement(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other]]);
        $link = $this->seedSmartLink();
        $link->setEnabledForSite(false);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($link, true, false);
        $localized = SmartLink::find()->id($link->id)->siteId($other)->status(null)->one();
        $this->assertPublication($localized, true, true);
    }

    private function assertPublication(SmartLink $link, bool $global, bool $local): void
    {
        $flags = (new Query())
            ->select(['e.enabled', 'enabledForSite' => 's.enabled'])
            ->from(['e' => Table::ELEMENTS])
            ->innerJoin(['s' => Table::ELEMENTS_SITES], '[[s.elementId]] = [[e.id]]')
            ->where(['e.id' => $link->id, 's.siteId' => $link->siteId])
            ->one();
        self::assertSame([$global, $local], [(bool)$flags['enabled'], (bool)$flags['enabledForSite']]);
        $query = SmartLink::find()->siteId($link->siteId)->id($link->id)->status(null);
        $live = $global && $local;
        self::assertSame($live, (clone $query)->status('enabled')->exists());
        $row = (clone $query)->asArray()->one();
        self::assertSame([$global, $local], [(bool)$row['enabled'], (bool)$row['enabledForSite']]);
        $partial = (clone $query)->select(['elements.id', 'elements_sites.siteId', 'elements.enabled', 'enabledForSite' => 'elements_sites.enabled']);
        $full = $query->one();
        self::assertSame($live, SmartLinkResolver::toArray($full)['enabled']);
        foreach ([$full, $partial->one()] as $element) {
            self::assertSame([$global, $local], [$element->enabled, $element->getEnabledForSite()]);
            self::assertSame($live ? SmartLink::STATUS_ENABLED : SmartLink::STATUS_DISABLED, $element->getStatus());
            self::assertSame($live, $element->getUrl() !== null);
        }
    }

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
