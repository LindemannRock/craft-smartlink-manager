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
        } finally {
            Event::off(SmartLinkQuery::class, SmartLinkQuery::EVENT_BEFORE_PREPARE, $listener);
        }
        self::assertSame([[$link->siteId, null]], $criteria);
    }
}
