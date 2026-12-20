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
use lindemannrock\smartlinkmanager\fields\SmartLinkField;
use lindemannrock\smartlinkmanager\tests\TestCase;

/**
 * @since 5.40.0
 */
final class SmartLinkFieldOrderingTest extends TestCase
{
    public function testSelectionsRetainTheirSequenceThroughQueryConsumers(): void
    {
        [$a, $b, $c] = $this->linkIds();
        $selected = [$b, $a, $c];
        foreach ([3, null] as $limit) {
            $field = new SmartLinkField(['allowMultiple' => true, 'limit' => $limit]);
            foreach ([$selected, ['', (string)$b, null, (string)$a, '', (string)$c]] as $input) {
                $query = $field->normalizeValue($input);
                self::assertSame($selected, $query->ids());
                self::assertSame($b, $query->one()->id);
                self::assertSame($selected, array_column($query->all(), 'id'));
                self::assertSame([$a], (clone $query)->offset(1)->limit(1)->ids());
                self::assertSame([$a, $b, $c], (clone $query)->orderBy(['elements.id' => SORT_ASC])->ids());
                self::assertSame([$c, $b, $a], (clone $query)->orderBy(['elements.id' => SORT_DESC])->ids());
                self::assertSame([$a, $b, $c], (clone $query)->addOrderBy(['elements.id' => SORT_ASC])->ids());
                self::assertSame($selected, $field->serializeValue($query));
                self::assertSame($selected, $field->serializeValue($input));
            }
        }
    }

    public function testReplacingMembershipUsesCraftFixedOrderSemantics(): void
    {
        [$a, $b, $c] = $this->linkIds();
        $field = new SmartLinkField(['allowMultiple' => true]);
        $query = $field->normalizeValue([$b, $a, $b, $c + 1000000, $c]);
        self::assertSame([$b, $a, $c], $query->ids());
        self::assertSame([$a, $c, $b], (clone $query)->id([$a, $c, $b])->ids());
        self::assertSame([], (clone $query)->id(null)->ids());
        self::assertSame([$c, $b, $a], (clone $query)->fixedOrder(false)->ids());
    }

    public function testEmptySingleExpressionAndQueryInputsKeepTheirCriteria(): void
    {
        $field = new SmartLinkField();
        $id = $this->seedSmartLink()->id;
        foreach ([null, '', [], ['', null]] as $input) {
            $query = $field->normalizeValue($input);
            self::assertFalse($query->fixedOrder);
            self::assertSame([], $query->ids());
        }
        foreach ([$id, (string)$id, [$id], ['', (string)$id, null]] as $input) {
            $query = $field->normalizeValue($input);
            self::assertFalse($query->fixedOrder);
            self::assertSame([$id], $query->ids());
        }
        $expression = ['not', $id];
        $query = $field->normalizeValue($expression);
        self::assertFalse($query->fixedOrder);
        self::assertSame($expression, $query->id);

        $existing = SmartLink::find()->id($id)->status(null);
        self::assertSame($existing, $field->normalizeValue($existing));
        self::assertSame([$id], $field->serializeValue($existing));
    }

    public function testUnavailableLinksRemainSelectedInOrder(): void
    {
        $disabled = $this->seedSmartLink();
        $disabled->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($disabled));
        $scheduled = $this->seedSmartLink(['postDate' => new DateTime('+1 day')]);
        $expired = $this->seedSmartLink(['postDate' => new DateTime('-2 days'), 'dateExpired' => new DateTime('-1 day')]);
        $local = $this->seedSmartLink(['enabled' => false]);
        $ids = [$scheduled->id, $disabled->id, $local->id, $expired->id];
        $field = new SmartLinkField(['allowMultiple' => true]);
        $query = $field->normalizeValue($ids);
        self::assertNull($query->status);
        self::assertSame($ids, $query->ids());
        self::assertSame([], (clone $query)->status('enabled')->ids());
    }

    public function testTwigCanSortACloneWithoutChangingTheFirstSelection(): void
    {
        [$a, $b, $c] = $this->linkIds();
        $field = new SmartLinkField(['allowMultiple' => true]);
        $result = Craft::$app->getView()->renderString(
            '{{ links.one().id }}|{{ clone(links).orderBy("elements.id ASC").all()|column("id")|join(",") }}|{{ links.all()|column("id")|join(",") }}',
            ['links' => $field->normalizeValue([$b, $a, $c])],
        );
        self::assertSame("$b|$a,$b,$c|$b,$a,$c", $result);
    }

    /** @return int[] */
    private function linkIds(): array
    {
        return [$this->seedSmartLink()->id, $this->seedSmartLink()->id, $this->seedSmartLink()->id];
    }
}
