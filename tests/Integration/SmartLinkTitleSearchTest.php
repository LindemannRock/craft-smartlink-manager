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
use craft\events\ElementEvent;
use craft\queue\jobs\UpdateSearchIndex;
use craft\queue\Queue;
use craft\services\Elements;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use yii\queue\PushEvent;

/**
 * @since 5.40.0
 */
final class SmartLinkTitleSearchTest extends TestCase
{
    public static function titleEdits(): iterable
    {
        foreach ([true, false] as $immediate) {
            $mode = $immediate ? 'immediate' : 'queued';
            yield "$mode service" => [$immediate, false, false, 'Alderwood', 'Birchwood'];
            yield "$mode native" => [$immediate, true, false, 'Alderwood', 'Birchwood'];
            yield "$mode previously observed" => [$immediate, false, true, 'Alderwood', 'Birchwood'];
            yield "$mode numeric strings" => [$immediate, false, false, '00012345', '12345'];
        }
    }

    #[DataProvider('titleEdits')]
    public function testReusingTheSharedTitleRefreshesOnlyTheEditedSite(
        bool $immediate,
        bool $native,
        bool $observed,
        string $shared,
        string $local,
    ): void {
        $app = Craft::$app;
        $primary = $app->getSites()->getPrimarySite()->id;
        $other = $app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $site = $native ? $primary : $other;
        $sibling = $native ? $other : $primary;
        $seed = $this->seedSmartLink(['title' => $shared, 'siteId' => $sibling]);
        $localized = $this->smartLinks->getSmartLinkById($seed->id, $site);
        $localized->title = $local;
        $localized->updateSearchIndexImmediately = true;
        self::assertTrue($this->smartLinks->saveSmartLink($localized));
        $matches = static fn(int $siteId): array => array_map(
            static fn(string $word): bool => SmartLink::find()->id($seed->id)->siteId($siteId)->status(null)->search($word)->exists(),
            [$local, $shared],
        );
        self::assertSame([true, false], $matches($site));
        self::assertSame([false, true], $matches($sibling));

        // Reading the dirty list can itself register the title. Only the control observes the edit instance.
        $link = $this->smartLinks->getSmartLinkById($seed->id, $site);
        if ($observed) {
            $link->getDirtyAttributes();
        }
        $link->title = $shared;
        $link->updateSearchIndexImmediately = $immediate;
        $queue = $app->getQueue();
        self::assertInstanceOf(Queue::class, $queue);
        $jobs = $requests = [];
        $capture = static function(PushEvent $event) use ($link, &$jobs): void {
            if ($event->job instanceof UpdateSearchIndex && $event->job->elementId === $link->id) {
                $jobs[$event->id] = $event->job->siteId;
            }
        };
        $observe = static function(ElementEvent $event) use ($link, &$requests): void {
            if ($event->element->id === $link->id) {
                $requests[] = $event->element->siteId;
            }
        };
        $pending = static fn(): int => (int)(new Query())->from(Table::SEARCHINDEXQUEUE)->where(['elementId' => $seed->id])->count();
        $queue->on(Queue::EVENT_AFTER_PUSH, $capture);
        $app->getElements()->on(Elements::EVENT_BEFORE_UPDATE_SEARCH_INDEX, $observe);
        try {
            self::assertTrue($native ? $app->getElements()->saveElement($link) : $this->smartLinks->saveSmartLink($link));
            self::assertSame($shared, $this->smartLinks->getSmartLinkById($seed->id, $site)->title);
            self::assertSame([$site], $requests);
            self::assertSame($immediate ? [] : [$site], array_values($jobs));
            self::assertSame($immediate ? 0 : 1, $pending());
            if (!$immediate) {
                self::assertSame([true, false], $matches($site));
            }
            foreach (array_keys($jobs) as $id) {
                self::assertTrue($queue->executeJob((string)$id));
                self::assertFalse($queue->isFailed((string)$id));
            }
            self::assertSame(0, $pending());
            self::assertSame([false, true], $matches($site));
            self::assertSame([false, true], $matches($sibling));
        } finally {
            $app->getElements()->off(Elements::EVENT_BEFORE_UPDATE_SEARCH_INDEX, $observe);
            $queue->off(Queue::EVENT_AFTER_PUSH, $capture);
            foreach (array_keys($jobs) as $id) {
                $queue->release((string)$id);
            }
        }
    }
}
