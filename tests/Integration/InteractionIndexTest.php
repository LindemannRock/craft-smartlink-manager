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
use craft\cache\ElementQueryTagDependency;
use lindemannrock\base\testing\StubConsoleRequest;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\models\DeviceInfo;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use ReflectionMethod;

/**
 * @since 5.40.0
 */
final class InteractionIndexTest extends TestCase
{
    public function testWarmPagesShowSharedInteractionsAcrossLocalizedVariants(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other], 'enableGeoDetection' => false]);
        $first = $this->seedSmartLink();
        $second = $this->seedSmartLink();
        $third = $this->seedSmartLink();
        $ids = [$first->id, $second->id, $third->id];
        $original = $this->page($ids, $other);
        self::assertSame(['0', '0'], $this->render($original));
        self::assertSame('—', $original[0]->getTableAttributeHtml('clicks'));
        self::assertSame(['0', '0'], $this->render($this->page($ids, $primary)));
        self::assertSame(['0'], $this->render($this->page($ids, $other, 2)));

        $this->track($first);
        self::assertSame(1, $this->fetchHitsFromDb($first->id));
        $variant = SmartLink::find()->id($first->id)->siteId($other)->status(null)->one();
        self::assertSame(1, $variant->getClicks());
        self::assertSame(0, $original[0]->hits);
        self::assertSame(['1', '0'], $this->render($this->page($ids, $other)));

        $this->track($variant);
        $this->track($second);
        $this->track($third);
        $this->track($third);
        foreach ([$primary, $other] as $site) {
            $page = $this->page($ids, $site);
            self::assertSame([$first->id, $second->id], array_column($page, 'id'));
            self::assertSame(['2', '1'], $this->render($page));
            self::assertSame('2', $page[0]->getTableAttributeHtml('analytics'));
            self::assertSame(['2'], $this->render($this->page($ids, $site, 2)));
        }
    }

    public function testRestoringTheColumnRefreshesOnlyTheVisiblePageWithoutWrites(): void
    {
        $this->applySettingsForTest(['enableGeoDetection' => false]);
        $first = $this->seedSmartLink();
        $second = $this->seedSmartLink();
        $ids = [$first->id, $second->id];
        $site = $first->siteId;
        $this->page($ids, $site, visible: false);
        $this->track($second);
        [$hidden] = SmartLinkQueryProbe::observe(fn() => $this->page($ids, $site, visible: false));
        self::assertSame([], preg_grep('/\bhits\b/', $hidden));

        [$visible] = SmartLinkQueryProbe::observe(function() use ($ids, $site): void {
            $page = $this->page($ids, $site);
            self::assertSame(['0', '1'], $this->render($page));
            foreach ($page as $link) {
                self::assertFalse($link->isAttributeDirty('hits'));
                self::assertFalse($link->isAttributeDirty('clicks'));
            }
        });
        self::assertCount(1, preg_grep('/\bhits\b/', $visible));
        self::assertSame([], preg_grep('/^\s*(insert|update|delete|replace)\b/', $visible));
    }

    private function track(SmartLink $link): void
    {
        $request = Craft::$app->getRequest();
        try {
            Craft::$app->set('request', new StubConsoleRequest());
            $this->analytics->trackClick($link, new DeviceInfo(), ['siteId' => $link->siteId]);
        } finally {
            Craft::$app->set('request', $request);
        }
    }

    /** @return SmartLink[] */
    private function page(array $ids, int $site, int $offset = 0, bool $visible = true): array
    {
        // Craft indexHtml resolves columns before enabling the index query cache.
        $query = SmartLink::find()->siteId($site)->id($ids)->status(null)
            ->orderBy(['elements.id' => SORT_ASC])->offset($offset)->limit(2);
        (new ReflectionMethod(SmartLink::class, 'prepElementQueryForTableAttribute'))
            ->invoke(null, $query, $visible ? 'clicks' : 'slug');
        $query->cache(dependency: new ElementQueryTagDependency($query));

        return (new ReflectionMethod(SmartLink::class, 'indexElements'))->invoke(null, $query, '*');
    }

    private function render(array $links): array
    {
        return array_map(static fn(SmartLink $link) => $link->getAttributeHtml('clicks'), $links);
    }
}
