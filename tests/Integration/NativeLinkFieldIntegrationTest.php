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
use craft\events\ModelEvent;
use craft\fields\Link;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkQuery;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\integrations\SmartLinkType;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\base\Event;

/**
 * Pins the Craft native Link field integration for SmartLink elements.
 *
 * @since 5.30.0
 */
final class NativeLinkFieldIntegrationTest extends TestCase
{
    public function testNativeLinkSelectorKeepsFieldSettingsAndUsesModalContextForChooser(): void
    {
        $field = new Link([
            'types' => ['url', 'smartLink'],
            'typeSettings' => ['smartLink' => ['sources' => ['*']]],
        ]);
        $type = $field->getLinkTypes()['smartLink'];
        $view = Craft::$app->getView();
        $mode = $view->getTemplateMode();
        $view->startJsBuffer();
        try {
            $view->setTemplateMode('cp');
            $type->inputHtml($field, null, 'destination');
        } finally {
            $js = $view->clearJsBuffer(false);
            $view->setTemplateMode($mode);
        }

        self::assertIsString($js);
        self::assertSame(1, preg_match('/new Craft\.BaseElementSelectInput\((\{.*?\})\);/s', $js, $matches));
        $input = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $siteId = Craft::$app->getSites()->getCurrentSite()->id;
        self::assertSame('field', $input['context']);
        self::assertNull($input['sources']);
        self::assertSame(['status' => 'enabled', 'siteId' => $siteId], $input['criteria']);
        self::assertTrue($input['single']);
        self::assertSame(1, $input['limit']);
        self::assertFalse($input['showSiteMenu']);
        self::assertSame($siteId, $input['modalSettings']['defaultSiteId']);
        self::assertArrayNotHasKey('criteria', $input['modalSettings']);
        self::assertSame('modal', $input['modalSettings']['context'] ?? null);
    }

    public function testNativeLinkTypeFormatsAndResolvesSmartLinkValue(): void
    {
        $smartLink = $this->seedSmartLink([
            'title' => 'Native Link SmartLink',
            'slug' => str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'native-link')),
            'fallbackUrl' => 'https://example.com/native-link',
        ]);
        $type = new SmartLinkType();

        $expectedValue = sprintf('{smartLink:%s@%s:url}', $smartLink->id, $smartLink->siteId);

        self::assertSame($expectedValue, $type->value($smartLink));
        self::assertSame($expectedValue, $type->normalizeValue($smartLink));

        $resolved = $type->element($expectedValue);
        self::assertInstanceOf(SmartLink::class, $resolved);
        self::assertSame($smartLink->id, $resolved->id);
        self::assertSame($resolved, $type->element($expectedValue), 'Repeated native Link field resolution should reuse the request-local element lookup.');

        self::assertSame($resolved->getUrl(), $type->renderValue($expectedValue));
        self::assertSame($resolved->title, $type->linkLabel($expectedValue));
        self::assertFalse($type->isValueEmpty($expectedValue));
    }

    public function testSavedSelectionSurvivesChangesInPublicationStatus(): void
    {
        $link = $this->seedSmartLink(['title' => 'Download']);
        $field = new Link(['types' => ['smartLink']]);
        $type = new SmartLinkType();
        $stored = $field->normalizeValue(['type' => 'smartLink', 'value' => $link->id], null)->serialize();

        foreach (['disabled', 'scheduled', 'expired', 'enabled'] as $status) {
            $link->enabled = $status !== 'disabled';
            $link->postDate = $status === 'scheduled' ? new \DateTime('+1 day') : null;
            $link->dateExpired = $status === 'expired' ? new \DateTime('-1 day') : null;
            self::assertTrue($this->smartLinks->saveSmartLink($link));

            $value = $field->normalizeValue($stored, null);
            self::assertSame($stored, $value->serialize());
            self::assertTrue($type->validateValue($stored['value']));
            self::assertTrue($type->validateValues([$stored['value']]));
            self::assertSame('Download', $value->getLabel());
            self::assertSame($status === 'enabled', SmartLink::find()->id($link->id)->siteId($link->siteId)->status('enabled')->exists());
        }
    }

    public function testNativeLinkTypeValidationRejectsMalformedValues(): void
    {
        $type = new SmartLinkType();
        $error = null;

        self::assertFalse($type->validateValue('not-a-smartlink-token', $error));
        self::assertIsString($error);
        self::assertStringContainsString('Invalid', $error);
        self::assertTrue($type->isValueEmpty('not-a-smartlink-token'));
    }

    public function testNativeLinkTypeGraphqlFieldIdMatchesSmartLinkRefHandle(): void
    {
        self::assertSame('smartLink', SmartLink::refHandle());
        self::assertSame(SmartLink::refHandle(), SmartLinkType::id());
        self::assertSame('SmartLinkManagerSmartLink', SmartLinkType::elementGqlType()->name);
    }

    public function testValidationChecksExistenceWithoutPopulatingElements(): void
    {
        $link = $this->seedSmartLink(['enabled' => false]);
        $type = new SmartLinkType();
        [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($link, $type): void {
            foreach ([$type->value($link), "{smartLink:$link->id:url}", $type->value($link)] as $token) {
                $error = null;
                self::assertTrue($type->validateValue($token, $error));
                self::assertNull($error);
            }
        });
        self::assertSame([0, 3], [$populated, count($sql)], 'Populated elements and SQL statements for three valid calls');
        foreach ($sql as $statement) {
            self::assertStringContainsString('exists', $statement);
            self::assertStringNotContainsString('smartlinkmanager_content', $statement);
        }
    }

    public function testMalformedReferencesSkipSqlAndMissingReferencesKeepTheirError(): void
    {
        $type = new SmartLinkType();
        [$sql] = SmartLinkQueryProbe::observe(static function() use ($type): void {
            self::assertFalse($type->validateValue('{smartLink:1@:url}', $error));
            self::assertStringContainsString('Invalid', $error);
        });
        self::assertSame([], $sql);
        self::assertFalse($type->validateValue('{smartLink:99999999:url}', $error));
        self::assertStringContainsString('not found', $error);
    }

    /**
     * @since 5.40.0
     */
    public function testBulkValidationRejectsMixedInvalidValuesInScalarOrder(): void
    {
        $type = new SmartLinkType();
        $valid = $type->normalizeValue($this->seedSmartLink());
        $user = $this->createTestUser('bulk');
        $missing = '{smartLink:99999999:url}';
        foreach ([null, false, 1, [$valid], new \stdClass(), '', 'invalid', '{smartLink:1@:url}', "{smartLink:$user->id:url}", '{smartLink:000:url}', $missing] as $invalid) {
            self::assertFalse($type->validateValues([$valid, $invalid, $valid]));
        }

        // PostgreSQL raises a range error for IDs that MySQL reports as missing.
        $outcome = static function(callable $validate): bool|string {
            try {
                return $validate();
            } catch (\yii\db\Exception $e) {
                self::assertSame('22003', (string)$e->getCode());
                return '22003';
            }
        };
        foreach (['2147483648', '9223372036854775808', str_repeat('9', 80)] as $id) {
            $token = "{smartLink:$id:url}";
            self::assertFalse($type->validateValues([$missing, $token]));
            self::assertSame(
                $outcome(fn() => $type->validateValue($token)),
                $outcome(fn() => $type->validateValues([$valid, $token, null])),
            );
        }
    }

    /**
     * @since 5.40.0
     */
    public function testBulkValidationReadsOnlyDistinctIdsInBatchesWithoutLoadingContent(): void
    {
        $type = new SmartLinkType();
        [$empty] = SmartLinkQueryProbe::observe(static function() use ($type): void {
            self::assertTrue($type->validateValues([]));
        });
        self::assertSame([], $empty);

        $tokens = [];
        for ($i = 0; $i < 251; $i++) {
            $link = $this->seedSmartLink();
            $tokens[] = $type->normalizeValue($link);
        }
        $padded = '{smartLink:' . str_repeat('0', 50) . $link->id . '@999999:url}';
        $repeated = [...array_fill(0, 1000, $padded), "{smartLink:$link->id:url}\n"];
        foreach ([1 => $repeated, 2 => [...$tokens, $padded]] as $reads => $values) {
            [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($type, $values): void {
                self::assertTrue($type->validateValues($values));
            });
            self::assertSame(0, $populated);
            self::assertCount($reads, $sql);
            foreach ($sql as $statement) {
                self::assertStringStartsWith("select elements.id\n", $statement);
                self::assertStringNotContainsString('smartlinkmanager_content', $statement);
                self::assertStringNotContainsString('order by', $statement);
            }
        }
        $tokens[250] = '{smartLink:99999999:url}';
        self::assertFalse($type->validateValues($tokens));
    }

    public function testValidationUsesCurrentSiteEvenWhenThePickerStoredAnotherSite(): void
    {
        $link = $this->seedSmartLink();
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe');
        $token = "{smartLink:$link->id@$other->id:url}";
        $type = new SmartLinkType();
        $this->applySettingsForTest(['enabledSites' => [$other->id]]);
        self::assertNull($type->element($token));
        self::assertSame($other->id, $type->elementQuery($token)->siteId);

        $criteria = [];
        $listener = static function(Event $event) use (&$criteria): void {
            $query = $event->sender;
            if ($query instanceof SmartLinkQuery) {
                $criteria[] = [$query->siteId, $query->status];
            }
        };
        Event::on(SmartLinkQuery::class, SmartLinkQuery::EVENT_BEFORE_PREPARE, $listener);
        try {
            self::assertTrue($type->validateValue($token));
            self::assertTrue($type->validateValues([$token]));
        } finally {
            Event::off(SmartLinkQuery::class, SmartLinkQuery::EVENT_BEFORE_PREPARE, $listener);
        }
        self::assertSame([[$link->siteId, null], [$link->siteId, null]], $criteria);
    }

    public function testSavedChangesRefreshOnlyTheSelectedLinkAcrossFieldInstances(): void
    {
        $link = $this->seedSmartLink(['title' => 'Launch']);
        $other = $this->seedSmartLink();
        $type = new SmartLinkType();
        $token = "{smartLink:$link->id:url}";
        $otherToken = $type->normalizeValue($other);
        $unrelated = $type->element($otherToken);
        self::assertInstanceOf(SmartLink::class, $unrelated);
        $field = new Link(['types' => ['smartLink']]);
        $value = $field->normalizeValue(['type' => 'smartLink', 'value' => $link->id], null);
        $previous = $value->getElement();
        $padded = "{smartLink:00$link->id:url}";
        self::assertSame('Launch', $type->linkLabel($padded));
        self::assertInstanceOf(SmartLink::class, $previous);
        self::assertSame('Launch', $value->getLabel());

        foreach (['Summer', 'Winter'] as $title) {
            $edit = $this->smartLinks->getSmartLinkById($link->id, $link->siteId);
            self::assertNotSame($previous, $edit);
            $edit->title = $title;
            $edit->description = "$title offer";
            $edit->iosUrl = "https://example.com/$title";
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            self::assertSame($title, $this->smartLinks->getSmartLinkById($link->id, $link->siteId)->title);
            self::assertSame($title, $type->linkLabel($token));
            self::assertSame($title, $type->linkLabel($padded));
            $current = $value->getElement();
            self::assertInstanceOf(SmartLink::class, $current);
            self::assertNotSame($previous, $current);
            self::assertSame($edit->description, $current->description);
            self::assertSame($edit->iosUrl, $current->iosUrl);
            [$sql] = SmartLinkQueryProbe::observe(static function() use ($type, $token, $current, $otherToken, $unrelated, $value, $title): void {
                self::assertSame($current, $type->element($token));
                self::assertSame($title, $value->getLabel());
                self::assertSame($unrelated, $type->element($otherToken));
            });
            self::assertSame([], $sql);
            $previous = $current;
        }
    }

    public function testNativeSaveRefreshesLocalizedAndSharedValuesForBothSites(): void
    {
        $link = $this->seedSmartLink(['title' => 'Launch']);
        $type = new SmartLinkType();
        $token = $type->normalizeValue($link);
        $sites = Craft::$app->getSites();
        $primary = $sites->getCurrentSite();
        $de = $sites->getSiteByHandle('smartlinkDe');
        self::assertSame('Launch', $type->linkLabel($token));
        try {
            $sites->setCurrentSite($de);
            self::assertSame($de->id, $type->element($token)->siteId);
            $edit = $this->smartLinks->getSmartLinkById($link->id, $de->id);
            $edit->title = 'Start';
            $edit->fallbackUrl = 'https://example.com/de';
            $edit->trackAnalytics = false;
            $edit->setEnabledForSite(false);
            self::assertTrue(Craft::$app->getElements()->saveElement($edit));
            self::assertSame('Start', $type->linkLabel($token));
            $localized = $type->element($token);
            self::assertInstanceOf(SmartLink::class, $localized);
            self::assertFalse($localized->getEnabledForSite());
            self::assertSame($edit->fallbackUrl, $localized->fallbackUrl);
            self::assertTrue($type->validateValue($token));
        } finally {
            $sites->setCurrentSite($primary);
        }
        $resolved = $type->element($type->normalizeValue($edit));
        self::assertInstanceOf(SmartLink::class, $resolved);
        self::assertFalse($resolved->trackAnalytics);
        self::assertSame('Launch', $resolved->title);
        self::assertSame($link->fallbackUrl, $resolved->fallbackUrl);
    }

    public function testSiteDeletionResolvesTheVariantCraftKeepsAfterResaving(): void
    {
        $link = $this->seedSmartLink(['title' => 'Original']);
        $sites = Craft::$app->getSites();
        $primary = $sites->getCurrentSite();
        $de = $sites->getSiteByHandle('smartlinkDe');
        $edit = $this->smartLinks->getSmartLinkById($link->id, $de->id);
        $edit->title = 'Start';
        self::assertTrue($this->smartLinks->saveSmartLink($edit));
        $type = new SmartLinkType();
        $token = $type->normalizeValue($link);
        try {
            $sites->setCurrentSite($de);
            self::assertSame('Start', $type->linkLabel($token));
            Craft::$app->getElements()->deleteElementForSite($edit);
            $local = $this->smartLinks->getSmartLinkById($link->id, $de->id);
            self::assertInstanceOf(SmartLink::class, $local);
            self::assertSame('Original', $local->title);
            self::assertSame($local->title, $type->linkLabel($token));
        } finally {
            $sites->setCurrentSite($primary);
        }
    }

    public function testDeletionAndRestorationRefreshCachedSelectionsAndMisses(): void
    {
        $link = $this->seedSmartLink();
        $type = new SmartLinkType();
        $token = $type->normalizeValue($link);
        self::assertFalse($type->isValueEmpty($token));
        self::assertTrue($this->smartLinks->deleteSmartLink($link));
        self::assertTrue($type->isValueEmpty($token));
        self::assertFalse($type->validateValues([$token]));
        [$sql] = SmartLinkQueryProbe::observe(static function() use ($type, $token): void {
            self::assertSame('', $type->linkLabel($token));
            self::assertSame('', $type->renderValue($token));
            self::assertNull($type->element($token));
        });
        self::assertSame([], $sql);
        self::assertTrue(Craft::$app->getElements()->restoreElement($link));
        self::assertTrue($type->validateValues([$token]));
        self::assertSame($link->title, $type->linkLabel($token));
        self::assertTrue(Craft::$app->getElements()->deleteElement($link, true));
        self::assertNull($type->element($token));
    }

    public function testRestoringAnAlreadyTrashedLinkReplacesAPreviouslyCachedMiss(): void
    {
        $link = $this->seedSmartLink();
        $type = new SmartLinkType();
        $token = $type->normalizeValue($link);
        self::assertTrue($this->smartLinks->deleteSmartLink($link));
        self::assertNull($type->element($token));
        self::assertTrue(Craft::$app->getElements()->restoreElement($link));
        self::assertTrue($type->validateValue($token));
        self::assertFalse($type->isValueEmpty($token));
    }

    public function testRejectedAndCancelledEditsLeaveThePersistedLabelAvailable(): void
    {
        $link = $this->seedSmartLink(['title' => 'Original']);
        $type = new SmartLinkType();
        $token = $type->normalizeValue($link);
        $original = $type->element($token);
        $link->title = 'Rejected';
        $link->fallbackUrl = 'ftp://example.com';
        self::assertFalse($this->smartLinks->saveSmartLink($link));
        self::assertTrue($type->validateValues([$token]));
        self::assertSame($original, $type->element($token));
        $link->fallbackUrl = 'https://example.com';
        $link->on(SmartLink::EVENT_BEFORE_SAVE, static function(ModelEvent $event): void {
            $event->isValid = false;
        });
        self::assertFalse($this->smartLinks->saveSmartLink($link));
        self::assertSame('Original', $type->linkLabel($token));
        self::assertSame($original, $type->element($token));
    }

    public function testResolutionInsideARolledBackTransactionDoesNotEscapeIt(): void
    {
        $link = $this->seedSmartLink(['title' => 'Original']);
        $type = new SmartLinkType();
        $token = $type->normalizeValue($link);
        $transaction = Craft::$app->getDb()->beginTransaction();
        try {
            $link->title = 'Temporary';
            self::assertTrue($this->smartLinks->saveSmartLink($link));
            self::assertSame('Temporary', $type->linkLabel($token));
        } finally {
            $transaction->rollBack();
        }
        self::assertSame('Original', $this->smartLinks->getSmartLinkById($link->id, $link->siteId)->title);
        self::assertSame('Original', $type->linkLabel($token));
    }
}
