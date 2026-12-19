<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Integration;

use DateTime;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\TestCase;
use ReflectionMethod;

/**
 * @since 5.40.0
 */
final class SmartLinkIndexPaginationTest extends TestCase
{
    public function testPublicationDateTiesRemainOrderedAcrossPages(): void
    {
        foreach ([null, new DateTime('2024-01-01')] as $date) {
            $ids = [];
            for ($i = 0; $i < 5; $i++) {
                $ids[] = $this->seedSmartLink(['postDate' => $date])->id;
            }
            foreach ([SORT_DESC, SORT_ASC] as $direction) {
                $this->assertPages($ids, ['smartlinkmanager.postDate' => $direction], array_reverse($ids));
            }
        }
    }

    public function testSortHistoryAndExplicitIdDirectionTakePriority(): void
    {
        $ids = [];
        foreach (['2028-01-01', '2029-01-01', '2028-01-01'] as $expiry) {
            $ids[] = $this->seedSmartLink(['dateExpired' => new DateTime($expiry)])->id;
        }
        $order = ['smartlinkmanager.postDate' => SORT_DESC, 'smartlinkmanager.dateExpired' => SORT_DESC];
        $this->assertPages($ids, $order, [$ids[1], $ids[2], $ids[0]]);
        $this->assertPages($ids, $order + ['elements.id' => SORT_ASC], [$ids[1], $ids[0], $ids[2]]);

        $consumer = SmartLink::find()->id($ids)->orderBy($order);
        $consumer->all();
        self::assertSame($order, $consumer->orderBy);
    }

    private function assertPages(array $ids, array $order, array $expected): void
    {
        $actual = [];
        $index = new ReflectionMethod(SmartLink::class, 'indexElements');
        for ($offset = 0; $offset < count($ids); $offset += 2) {
            $query = SmartLink::find()->id($ids)->status(null)->orderBy($order)->limit(2)->offset($offset);
            $page = $index->invoke(null, $query, '*');
            // A database can return stable ties by chance even without the final sort key.
            self::assertSame($order + ['elements.id' => SORT_DESC], $query->orderBy);
            array_push($actual, ...array_column($page, 'id'));
        }
        self::assertSame($expected, $actual);
    }
}
