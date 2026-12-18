<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Support;

use Craft;
use craft\db\Command;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkQuery;
use yii\base\Event;

/**
 * Records executed statements and element population for one operation.
 *
 * @since 5.40.0
 */
final class SmartLinkQueryProbe extends Command
{
    /** @var list<string> */
    private static array $queries = [];

    /**
     * @return array{list<string>, int}
     */
    public static function observe(callable $operation): array
    {
        $db = Craft::$app->getDb();
        $original = $db->commandClass;
        $queries = self::$queries;
        self::$queries = [];
        $populated = 0;
        $listener = static function() use (&$populated): void {
            $populated++;
        };
        Event::on(SmartLinkQuery::class, SmartLinkQuery::EVENT_AFTER_POPULATE_ELEMENT, $listener);
        try {
            $db->commandClass = self::class;
            $operation();

            return [self::$queries, $populated];
        } finally {
            $db->commandClass = $original;
            self::$queries = $queries;
            Event::off(SmartLinkQuery::class, SmartLinkQuery::EVENT_AFTER_POPULATE_ELEMENT, $listener);
        }
    }

    /**
     * @inheritdoc
     */
    protected function internalExecute($rawSql)
    {
        $sql = strtolower(str_replace(['`', '"'], '', $this->getSql()));
        if (str_contains($sql, 'smartlinkmanager') || str_contains($sql, 'join users ') || str_contains($sql, 'join assets ') || preg_match('/^\s*(insert|update|delete|replace)\b/', $sql)) {
            self::$queries[] = $sql;
        }
        parent::internalExecute($rawSql);
    }
}
