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
use craft\elements\actions\Duplicate;
use craft\services\Sites;
use DateTime;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\TestCase;
use RuntimeException;
use yii\base\Event;

/**
 * @since 5.40.0
 */
final class SmartLinkDuplicationTest extends TestCase
{
    public function testAlternatingSitesShareOneSlugPerCopyAndKeepLocalizedContent(): void
    {
        $sites = Craft::$app->getSites()->getAllSiteIds();
        [$primary, $secondary] = $sites;
        $link = $this->seedSmartLink(['postDate' => new DateTime('-1 day')]);
        $this->seedSmartLink(['slug' => $link->slug . '-1']);
        $this->seedSmartLink(['slug' => $link->slug . '-2']);
        $localized = $this->variant($link, $secondary);
        $localized->title = 'Lokaler Titel';
        $localized->description = 'Beschreibung';
        foreach (['fallbackUrl', 'iosUrl', 'androidUrl', 'huaweiUrl', 'amazonUrl', 'windowsUrl', 'macUrl'] as $field) {
            $localized->$field = 'https://example.com/de/' . $field;
        }
        $localized->setEnabledForSite(false);
        self::assertTrue($this->smartLinks->saveSmartLink($localized));
        $scheduled = $this->seedSmartLink(['postDate' => new DateTime('+1 day')]);

        $this->copy($link, $primary, 3);
        $this->copy($link, $secondary, 4);
        $this->copy($scheduled, $primary, 1);
        $this->copy($link, end($sites), 5);
        $this->copy($scheduled, $secondary, 2);
    }

    public function testSingleSiteCopyKeepsItsOwnSlug(): void
    {
        $sites = Craft::$app->getSites();
        Craft::$app->set('sites', new class() extends Sites {
            public function getAllSiteIds(?bool $withDisabled = null): array
            {
                return [$this->getPrimarySite()->id];
            }
        });
        try {
            $this->copy($this->seedSmartLink(['postDate' => new DateTime('-1 day')]), $sites->getPrimarySite()->id, 1);
        } finally {
            Craft::$app->set('sites', $sites);
        }
    }

    public function testNativeBulkActionCopiesEachSelectedLinkOnce(): void
    {
        $site = Craft::$app->getSites()->getAllSiteIds()[1];
        $links = [
            $this->seedSmartLink(['enabled' => false, 'postDate' => new DateTime('-1 day')]),
            $this->seedSmartLink(['dateExpired' => new DateTime('-1 day'), 'postDate' => new DateTime('-2 days')]),
        ];
        $editor = $this->createTestUser(self::MARKER);
        $this->grantPermissions($editor, [
            'smartLinkManager:manageLinks',
            'smartLinkManager:createLinks',
            'editSite:' . Craft::$app->getSites()->getSiteById($site)->uid,
        ]);
        $this->actingAs($editor);
        $before = $this->countLinks();
        try {
            $action = new Duplicate(['elementType' => SmartLink::class]);
            $query = SmartLink::find()->siteId($site)->id(array_column($links, 'id'))->status(null);
            self::assertTrue($action->performAction($query), (string)$action->getMessage());
            self::assertSame($before + 2, $this->countLinks());
            foreach ($links as $link) {
                $copy = SmartLink::find()->siteId($site)->slug($link->slug . '-1')->status(null)->one();
                self::assertInstanceOf(SmartLink::class, $copy);
                $this->assertVariants($link, $copy);
            }
        } finally {
            foreach ($links as $link) {
                foreach (SmartLink::find()->slug($link->slug . '-1')->status(null)->ids() as $id) {
                    $this->trackElementForCleanup((int)$id);
                }
            }
        }
    }

    public function testNativeActionRequiresCreateAccessAndAnEditableSourceSite(): void
    {
        [$primary, $secondary] = Craft::$app->getSites()->getAllSites();
        $link = $this->seedSmartLink();
        $before = $this->countLinks();
        foreach ([['editSite:' . $secondary->uid], ['smartLinkManager:createLinks', 'editSite:' . $primary->uid]] as $permissions) {
            $editor = $this->createTestUser(self::MARKER);
            $this->grantPermissions($editor, ['smartLinkManager:manageLinks', ...$permissions]);
            $this->actingAs($editor);
            $source = $this->variant($link, $secondary->id);
            self::assertFalse(Craft::$app->getElements()->canDuplicate($source, $editor));
            $action = new Duplicate(['elementType' => SmartLink::class]);
            self::assertFalse($action->performAction(SmartLink::find()->siteId($secondary->id)->id($link->id)->status(null)));
            self::assertSame($before, $this->countLinks());
        }
    }

    public function testNestedDuplicationKeepsBothSlugsDuringPropagation(): void
    {
        $outer = $this->seedSmartLink(['postDate' => new DateTime('-1 day')]);
        $inner = $this->seedSmartLink(['postDate' => new DateTime('-1 day')]);
        $nested = null;
        $listener = function(Event $event) use ($outer, $inner, &$nested) {
            $copy = $event->sender;
            if (!$copy->propagating && $copy->duplicateOf?->id === $outer->id) {
                $nested = Craft::$app->getElements()->duplicateElement($inner);
                $this->trackElementForCleanup((int)$nested->id);
            }
        };
        Event::on(SmartLink::class, SmartLink::EVENT_AFTER_SAVE, $listener);
        try {
            $copy = Craft::$app->getElements()->duplicateElement($outer);
            $this->trackElementForCleanup((int)$copy->id);
        } finally {
            Event::off(SmartLink::class, SmartLink::EVENT_AFTER_SAVE, $listener);
        }
        self::assertInstanceOf(SmartLink::class, $nested);
        self::assertInstanceOf(SmartLink::class, $copy);
        self::assertSame($outer->slug . '-1', $copy->slug);
        self::assertSame($inner->slug . '-1', $nested->slug);
        $this->assertVariants($outer, $copy);
        $this->assertVariants($inner, $nested);
    }

    public function testRolledBackCopyCannotChangeAnotherSaveOrRetry(): void
    {
        $elements = Craft::$app->getElements();
        [$primary, $secondary] = Craft::$app->getSites()->getAllSiteIds();
        $link = $this->seedSmartLink(['postDate' => new DateTime('-1 day')]);
        $other = $this->seedSmartLink(['postDate' => new DateTime('-1 day')]);
        $before = $this->countLinks();
        $abort = static function(Event $event) use ($link) {
            if ($event->sender->duplicateOf?->id === $link->id) {
                throw new RuntimeException('Cancel copy');
            }
        };
        Event::on(SmartLink::class, SmartLink::EVENT_AFTER_PROPAGATE, $abort);
        try {
            $elements->duplicateElement($link);
            self::fail('Expected the listener to abort the copy');
        } catch (RuntimeException $exception) {
            self::assertSame('Cancel copy', $exception->getMessage());
        } finally {
            Event::off(SmartLink::class, SmartLink::EVENT_AFTER_PROPAGATE, $abort);
        }
        self::assertSame($before, $this->countLinks());
        $other->title = 'Unrelated edit';
        self::assertTrue($this->smartLinks->saveSmartLink($other));
        self::assertSame($other->slug, $this->variant($other, $secondary)->slug);
        $this->copy($other, $secondary, 1);
        $this->copy($link, $primary, 1);
        self::assertTrue($elements->deleteElement($link));
        self::assertTrue($elements->restoreElement($link));
        $this->copy($link, $secondary, 2);
    }

    private function countLinks(): int
    {
        return (int)(new Query())->from('{{%smartlinkmanager}}')->count();
    }

    private function variant(SmartLink $link, int $site): SmartLink
    {
        $variant = SmartLink::find()->id($link->id)->siteId($site)->status(null)->one();
        self::assertInstanceOf(SmartLink::class, $variant);
        return $variant;
    }

    private function copy(SmartLink $link, int $site, int $suffix): void
    {
        $before = $this->countLinks();
        $source = $this->variant($link, $site);
        $copy = Craft::$app->getElements()->duplicateElement($source);
        $this->trackElementForCleanup((int)$copy->id);
        self::assertInstanceOf(SmartLink::class, $copy);
        self::assertSame($before + 1, $this->countLinks());
        self::assertNotSame($link->id, $copy->id);
        self::assertSame($link->slug, $source->slug);
        self::assertSame($link->slug . '-' . $suffix, $copy->slug);
        self::assertTrue($copy->validate());
        self::assertTrue($copy->validate());
        $this->assertVariants($link, $copy);
    }

    private function assertVariants(SmartLink $link, SmartLink $copy): void
    {
        $slugs = (new Query())->from(Table::ELEMENTS_SITES)->select('slug')->where(['elementId' => $copy->id])->column();
        $sites = Craft::$app->getSites()->getAllSiteIds();
        self::assertSame(array_fill(0, count($sites), $copy->slug), $slugs);
        self::assertSame($copy->slug, (new Query())->from('{{%smartlinkmanager}}')->select('slug')->where(['id' => $copy->id])->scalar());
        foreach ($sites as $id) {
            $source = $this->variant($link, $id);
            $fresh = $this->variant($copy, $id);
            self::assertSame($link->slug, $source->slug);
            self::assertSame($copy->slug, $fresh->slug);
            self::assertSame($source->getEnabledForSite(), $fresh->getEnabledForSite());
            self::assertSame($source->getStatus(), $fresh->getStatus());
            foreach (['title', 'description', 'fallbackUrl', 'iosUrl', 'androidUrl', 'amazonUrl', 'huaweiUrl', 'windowsUrl', 'macUrl', 'imageId', 'imageSize', 'enabled', 'qrCodeEnabled', 'qrCodeSize', 'trackAnalytics'] as $field) {
                self::assertSame($source->$field, $fresh->$field, $field);
            }
            self::assertEquals($source->postDate, $fresh->postDate);
            self::assertEquals($source->dateExpired, $fresh->dateExpired);
        }
    }
}
