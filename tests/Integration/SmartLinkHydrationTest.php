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
use craft\events\DefineEagerLoadingMapEvent;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\records\SmartLinkContentRecord;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\base\Event;
use yii\db\Expression;

/**
 * @since 5.40.0
 */
final class SmartLinkHydrationTest extends TestCase
{
    public function testCollectionsReadLocalizedVariantsWithoutPerElementQueries(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other]]);
        $ids = [];
        $expected = [];
        for ($i = 1; $i <= 10; $i++) {
            $link = $this->seedSmartLink(['title' => "English $i", 'fallbackUrl' => "https://example.com/en/$i"]);
            $ids[] = $link->id;
            $variant = SmartLink::find()->id($link->id)->siteId($other)->status(null)->one();
            self::assertInstanceOf(SmartLink::class, $variant);
            $variant->title = "Deutsch $i";
            $variant->fallbackUrl = "https://example.com/de/$i";
            $variant->description = "Beschreibung $i";
            $variant->imageSize = 'sm';
            self::assertTrue($this->smartLinks->saveSmartLink($variant));
            $expected[] = [$link->id, $primary, $link->title, $link->fallbackUrl, null, 'xl'];
            $expected[] = [$link->id, $other, $variant->title, $variant->fallbackUrl, $variant->description, 'sm'];
        }

        $reads = [];
        foreach ([1, 9, 10] as $size) {
            [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($size, $ids, $expected, $primary, $other): void {
                $rows = SmartLink::find()->id(array_slice($ids, 0, $size))->siteId([$primary, $other])->status(null)
                    ->orderBy(['elements.id' => SORT_ASC, 'elements_sites.siteId' => SORT_ASC])->all();
                self::assertSame(array_slice($expected, 0, $size * 2), array_map(
                    static fn(SmartLink $row) => [$row->id, $row->siteId, $row->title, $row->fallbackUrl, $row->description, $row->imageSize],
                    $rows,
                ));
            });
            self::assertSame($size * 2, $populated);
            $reads[] = count($sql);
        }
        self::assertSame([1, 1, 1], $reads, 'SQL for 2, 18 and 20 localized variants');
    }

    public function testArrayRowsStayRawUntilCraftCreatesEagerLoadedElements(): void
    {
        $links = array_map(fn($i) => $this->seedSmartLink(['title' => "Target $i"]), range(1, 9));
        $query = SmartLink::find()->id(array_column($links, 'id'))->status(null)->orderBy(['elements.id' => SORT_ASC])->asArray();
        [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($query, $links): void {
            /** @var list<array<string, mixed>> $rows */
            $rows = $query->all();
            self::assertArrayNotHasKey('fallbackUrl', $rows[0]);
            foreach ($rows as $i => $row) {
                $target = $query->createElement($row);
                self::assertInstanceOf(SmartLink::class, $target);
                self::assertSame($links[$i]->fallbackUrl, $target->fallbackUrl);
                self::assertSame($links[$i]->title, $target->title);
            }
        });
        self::assertSame(9, $populated);
        self::assertStringNotContainsString('smartlinkmanager_content', $sql[0]);
        self::assertLessThanOrEqual(2, count($sql));
    }

    public function testPartialSelectionsAndDirectConstructionPreserveReloadSemantics(): void
    {
        $link = $this->seedSmartLink(['iosUrl' => 'https://example.com/ios']);
        $pair = ['id' => $link->id, 'siteId' => $link->siteId];
        $supplied = new SmartLink($pair + ['fallbackUrl' => 'https://example.com/custom', 'description' => 'Custom']);
        self::assertSame('Custom', $supplied->description);
        $supplied->loadContent();
        self::assertNull($supplied->description);
        $query = SmartLink::find()->id($link->id)->status(null);
        foreach ([
            $supplied,
            new SmartLink(['id' => $link->id]),
            new SmartLink($pair + ['fallbackUrl' => null, 'description' => 'Replace me']),
            (clone $query)->select(['elements.id'])->one(),
            (clone $query)->select(['elements.id', 'elements_sites.siteId'])->one(),
        ] as $target) {
            self::assertSame($link->fallbackUrl, $target->fallbackUrl);
            self::assertSame($link->iosUrl, $target->iosUrl);
            self::assertNull($target->description);
        }
        $unsaved = new SmartLink(['description' => 'Draft text']);
        $unsaved->loadContent();
        self::assertNull($unsaved->fallbackUrl);
        self::assertSame('Draft text', $unsaved->description);
        self::assertFalse($unsaved->hasRevisions());
        self::assertFalse(SmartLink::hasDrafts());
        [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($query, $link): void {
            self::assertTrue((clone $query)->exists());
            self::assertSame(1, (int)(clone $query)->count());
            self::assertSame([$link->id], (clone $query)->ids());
            self::assertSame([$link->id], (clone $query)->select(['elements.id'])->column());
            self::assertSame($link->id, (int)(clone $query)->select(['elements.id'])->scalar());
            self::assertSame(['code' => $link->slug], (clone $query)->select(['code' => 'smartlinkmanager.slug'])->asArray()->one());
        });
        self::assertSame(0, $populated);
        self::assertStringNotContainsString('smartlinkmanager_content', implode("\n", $sql));
    }

    public function testMainRowSurvivesUntilItsFirstSiteContentInsert(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $observed = [];
        $listener = static function(Event $event) use ($primary, &$observed): void {
            $record = $event->sender;
            if (!$record instanceof SmartLinkContentRecord || (int)$record->siteId !== $primary) {
                return;
            }

            // Craft has saved its site settings and the main row at this point.
            $observed = SmartLink::find()->id($record->smartLinkId)->siteId($primary)->status(null)->all();
        };
        Event::on(SmartLinkContentRecord::class, SmartLinkContentRecord::EVENT_BEFORE_INSERT, $listener);
        try {
            $link = $this->seedSmartLink();
        } finally {
            Event::off(SmartLinkContentRecord::class, SmartLinkContentRecord::EVENT_BEFORE_INSERT, $listener);
        }

        self::assertCount(1, $observed);
        self::assertSame($link->title, $observed[0]->title);
        self::assertSame($link->slug, $observed[0]->slug);
        self::assertNull($observed[0]->fallbackUrl);
        self::assertSame('xl', $observed[0]->imageSize);
        $observed[0]->loadContent();
        self::assertSame($link->fallbackUrl, $observed[0]->fallbackUrl);
    }

    public function testProjectedFallbackAndSiteSelectionRemainIndependent(): void
    {
        $link = $this->seedSmartLink();
        $site = Craft::$app->getSites()->getSiteByHandle('smartlinkDe');
        $variant = SmartLink::find()->id($link->id)->siteId($site->id)->status(null)->one();
        $variant->title = 'Localized';
        $variant->fallbackUrl = 'https://example.com/de';
        self::assertTrue($this->smartLinks->saveSmartLink($variant));
        $query = SmartLink::find()->id($link->id)->siteId('*')->unique()->preferSites([$site->id])->status(null);
        $row = (clone $query)->one();
        self::assertSame($site->id, $row->siteId);
        self::assertSame($variant->title, $row->title);

        $partial = (clone $query)->select([
            'elements.id',
            'elements_sites.siteId',
            'fallbackUrl' => new Expression('NULL'),
            'description' => new Expression("'Selected'"),
        ])->one();
        self::assertSame($variant->fallbackUrl, $partial->fallbackUrl);
        self::assertNull($partial->description);

        $supplied = $query->select([
            'elements.id',
            'elements_sites.siteId',
            'fallbackUrl' => new Expression("'https://example.com/custom'"),
            'description' => new Expression("'Selected'"),
        ])->one();
        self::assertSame('https://example.com/custom', $supplied->fallbackUrl);
        self::assertSame('Selected', $supplied->description);
    }

    public function testCraftEagerLoadingSharesTheSiteContentBatch(): void
    {
        $source = $this->seedSmartLink();
        $targets = array_map(fn($i) => $this->seedSmartLink(['fallbackUrl' => "https://example.com/$i"]), range(1, 9));
        $map = static function(DefineEagerLoadingMapEvent $event) use ($source, $targets): void {
            if ($event->handle === 'linkedTargets') {
                $event->elementType = SmartLink::class;
                $event->criteria = ['status' => null];
                $event->map = array_map(
                    static fn(SmartLink $target) => ['source' => $source->id, 'target' => $target->id],
                    $targets,
                );
            }
        };
        Event::on(SmartLink::class, SmartLink::EVENT_DEFINE_EAGER_LOADING_MAP, $map);
        try {
            [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($source): void {
                Craft::$app->getElements()->eagerLoadElements(SmartLink::class, [$source], ['linkedTargets']);
            });
        } finally {
            Event::off(SmartLink::class, SmartLink::EVENT_DEFINE_EAGER_LOADING_MAP, $map);
        }
        $loaded = $source->getEagerLoadedElements('linkedTargets');
        self::assertNotNull($loaded);
        self::assertSame(array_column($targets, 'fallbackUrl'), array_column($loaded->all(), 'fallbackUrl'));
        self::assertSame(9, $populated);
        self::assertLessThanOrEqual(2, count($sql));
    }

    public function testOrderedPagesKeepCraftSelectionAndBatchOnlyTheReturnedSite(): void
    {
        $titles = [];
        for ($i = 0; $i < 10; $i++) {
            $link = $this->seedSmartLink(['title' => "Paged $i"]);
            $titles[$link->id] = $link->title;
        }
        $query = SmartLink::find()->status(null)->orderBy(['elements.dateCreated' => SORT_DESC])
            ->andWhere(['elements.id' => array_keys($titles)])->offset(1)->limit(9);
        $expected = (clone $query)->asArray()->all();
        [$sql, $populated] = SmartLinkQueryProbe::observe(static function() use ($query, $expected, $titles): void {
            $page = $query->all();
            self::assertSame(array_column($expected, 'id'), array_column($page, 'id'));
            foreach ($page as $item) {
                self::assertSame($titles[$item->id], $item->title);
                self::assertSame('https://example.com/fallback', $item->fallbackUrl);
            }
        });
        self::assertSame(9, $populated);
        self::assertCount(2, $sql);
        self::assertStringNotContainsString('smartlinkmanager_content', $sql[0]);
        self::assertStringContainsString('smartlinkmanager_content', $sql[1]);
    }
}
