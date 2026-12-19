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
use craft\events\ElementEvent;
use craft\helpers\Db;
use craft\services\Elements;
use craft\services\Sites;
use DateTime;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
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
            $this->actingAs($this->createTestUser(self::MARKER));
            $this->assertCopyMetadata($this->seedSmartLink(), Craft::$app->getUser()->id, null);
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
                self::assertSame($editor->id, $copy->authorId);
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
        $this->actingAs($this->createTestUser(self::MARKER));
        $outer = $this->seedSmartLink(['postDate' => new DateTime('-1 day')]);
        $inner = $this->seedSmartLink();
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
        $this->actingAs($this->createTestUser(self::MARKER));
        $link = $this->seedSmartLink();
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
        $this->assertCopyMetadata($this->variant($link, $secondary), Craft::$app->getUser()->id, $link->postDate);
    }

    public function testDuplicateDefaultsOnlyMissingMetadataAcrossSites(): void
    {
        [$primary, $secondary] = Craft::$app->getSites()->getAllSiteIds();
        $editor = $this->createTestUser(self::MARKER);
        $author = $this->createTestUser(self::MARKER);
        $this->actingAs($editor);
        foreach ([
            [$primary, null, null],
            [$secondary, null, new DateTime('+1 day')],
            [$primary, $author->id, null],
            [$secondary, $author->id, new DateTime('-1 day')],
        ] as [$site, $authorId, $date]) {
            $source = $this->seedSmartLink(['siteId' => $site, 'postDate' => $date]);
            if ($authorId !== null) {
                $source->authorId = $authorId;
                self::assertTrue($this->smartLinks->saveSmartLink($source));
            }
            $this->assertCopyMetadata($source, $authorId ?? $editor->id, $date);
        }
    }

    public function testDuplicateOverridesReplaceEvenAPreviouslyResolvedAuthor(): void
    {
        [$primary, $secondary] = Craft::$app->getSites()->getAllSiteIds();
        $first = $this->createTestUser(self::MARKER);
        $second = $this->createTestUser(self::MARKER);
        $this->actingAs($first);
        $source = $this->seedSmartLink(['siteId' => $secondary, 'postDate' => new DateTime('-1 day')]);
        $source->authorId = $first->id;
        self::assertTrue($this->smartLinks->saveSmartLink($source));
        $date = new DateTime('2038-01-02T03:04:05.678+05:30');
        $attributes = ['authorId' => $second->id, 'postDate' => $date];
        $this->assertCopyMetadata($source, $second->id, $date, $attributes);
        $this->assertCopyMetadata($source, $first->id, null, ['authorId' => null, 'postDate' => null]);
        $this->assertCopyMetadata($source, $second->id, $date, [
            'siteAttributes' => [
                $secondary => $attributes,
                $primary => ['title' => 'Local title'],
            ],
        ]);
    }

    public static function duplicateAuthorCases(): iterable
    {
        yield 'default after cached null' => ['default'];
        yield 'initiating site override after cached user' => ['site'];
        yield 'existing author' => ['existing'];
        yield 'global override' => ['global'];
    }

    #[DataProvider('duplicateAuthorCases')]
    public function testDuplicateSaveListenersResolveTheSavedAuthorOnEverySite(string $mode): void
    {
        $elements = Craft::$app->getElements();
        $sites = Craft::$app->getSites()->getAllSiteIds();
        $site = $sites[1];
        $editor = $this->createTestUser(self::MARKER);
        $this->actingAs($editor);
        $source = $this->seedSmartLink(['siteId' => $site]);
        if ($mode !== 'default') {
            $source->authorId = $this->createTestUser(self::MARKER)->id;
            self::assertTrue($this->smartLinks->saveSmartLink($source));
        }
        $override = ['authorId' => $editor->id];
        $attributes = match ($mode) {
            'site' => ['siteAttributes' => [$site => $override]],
            'global' => $override,
            default => [],
        };
        $expected = $mode === 'existing' ? $source->authorId : $editor->id;

        $observed = [];
        $listener = static function(ElementEvent $event) use ($source, &$observed): void {
            $link = $event->element;
            if ($link instanceof SmartLink && $link->duplicateOf?->id === $source->id) {
                $observed[$link->siteId][] = [$event->name, $link->authorId, $link->getAuthor()];
            }
        };
        $elements->on(Elements::EVENT_BEFORE_SAVE_ELEMENT, $listener);
        $elements->on(Elements::EVENT_AFTER_SAVE_ELEMENT, $listener);
        try {
            $this->assertCopyMetadata($source, $expected, null, $attributes);
        } finally {
            $elements->off(Elements::EVENT_BEFORE_SAVE_ELEMENT, $listener);
            $elements->off(Elements::EVENT_AFTER_SAVE_ELEMENT, $listener);
        }

        self::assertEqualsCanonicalizing($sites, array_keys($observed));
        foreach ($sites as $id) {
            $before = $mode === 'global' || $id === $site ? $expected : $source->authorId;
            self::assertCount(2, $observed[$id]);
            [[$start, $oldId, $oldAuthor], [$end, $newId, $newAuthor]] = $observed[$id];
            self::assertSame([Elements::EVENT_BEFORE_SAVE_ELEMENT, $before, $before], [$start, $oldId, $oldAuthor?->id]);
            self::assertSame([Elements::EVENT_AFTER_SAVE_ELEMENT, $expected, $expected], [$end, $newId, $newAuthor?->id], "Site $id");
            if ($before === $expected) {
                self::assertSame($oldAuthor, $newAuthor);
            }
        }
    }

    public function testConsoleDuplicateWithoutIdentityRemainsAuthorless(): void
    {
        $user = Craft::$app->getUser();
        $identity = $user->getIdentity();
        try {
            $user->setIdentity(null);
            $this->assertCopyMetadata($this->seedSmartLink(), null, null);
        } finally {
            $user->setIdentity($identity);
        }
    }

    private function assertCopyMetadata(SmartLink $source, ?int $authorId, ?DateTime $date, array $attributes = []): void
    {
        $elements = Craft::$app->getElements();
        $original = $this->metadata($source);
        $start = time();
        $copy = $elements->duplicateElement($source, $attributes);
        $this->trackElementForCleanup((int)$copy->id);
        self::assertNotNull($copy->postDate);
        if ($date === null) {
            self::assertGreaterThanOrEqual($start, $copy->postDate->getTimestamp());
            self::assertLessThanOrEqual(time(), $copy->postDate->getTimestamp());
        }
        $expected = [$authorId, $authorId, Db::prepareDateForDb($date ?? $copy->postDate)];
        $this->assertStoredMetadata($copy, $expected);
        self::assertSame($expected, $this->metadata($copy));
        foreach ($attributes['siteAttributes'] ?? [] as $site => $overrides) {
            if (isset($overrides['title'])) {
                self::assertSame($overrides['title'], $this->variant($copy, $site)->title);
            }
        }
        $copy->title = 'Edited copy';
        self::assertTrue($this->smartLinks->saveSmartLink($copy));
        $this->assertStoredMetadata($copy, $expected);
        $elements->resaveElements(SmartLink::find()->siteId($copy->siteId)->id($copy->id)->status(null));
        $this->assertStoredMetadata($copy, $expected);
        self::assertSame($original, $this->metadata($source));
        $this->assertStoredMetadata($source, $original);
    }

    private function metadata(SmartLink $link): array
    {
        return [$link->authorId, $link->getAuthor()?->id, $link->postDate ? Db::prepareDateForDb($link->postDate) : null];
    }

    private function assertStoredMetadata(SmartLink $link, array $expected): void
    {
        $row = $this->fetchRow('{{%smartlinkmanager}}', ['id' => $link->id]);
        self::assertNotNull($row);
        self::assertSame([$expected[0], $expected[2]], [$row['authorId'], $row['postDate']]);
        foreach (Craft::$app->getSites()->getAllSiteIds() as $site) {
            $fresh = $this->variant($link, $site);
            self::assertSame($expected, $this->metadata($fresh));
            self::assertSame($link->slug, $fresh->slug);
            self::assertSame($link->getStatus(), $fresh->getStatus());
        }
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
            self::assertSame($this->metadata($copy), $this->metadata($fresh));
            self::assertNotNull($fresh->postDate);
            if ($source->postDate !== null) {
                self::assertEquals($source->postDate, $fresh->postDate);
            }
            self::assertEquals($source->dateExpired, $fresh->dateExpired);
        }
    }
}
