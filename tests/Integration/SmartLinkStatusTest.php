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
use craft\elements\actions\SetStatus;
use craft\records\Element;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\exceptions\SmartLinkConflictException;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\base\Event;
use yii\db\Exception;

/**
 * @since 5.40.0
 */
final class SmartLinkStatusTest extends TestCase
{
    private function change(SmartLink $link, bool $enable, ?callable $selected = null): bool
    {
        $user = Craft::$app->getUser();
        $original = $user->getIdentity();
        try {
            $user->setIdentity(Craft::$app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            $types = array_filter(SmartLink::actions('*'), fn($type) => is_string($type) && is_a($type, SetStatus::class, true));
            self::assertCount(1, $types);
            $action = Craft::$app->getElements()->createAction(reset($types));
            self::assertInstanceOf(SetStatus::class, $action);
            $action->setElementType(SmartLink::class);
            $action->status = $enable ? SetStatus::ENABLED : SetStatus::DISABLED;
            self::assertTrue($action->validate());
            $query = SmartLink::find()->id($link->id)->siteId($link->siteId)->status(null);
            if ($selected) {
                $query->on($query::EVENT_AFTER_POPULATE_ELEMENT, function() use ($selected) {
                    $selected();
                });
            }
            return $action->performAction($query);
        } finally {
            $user->setIdentity($original);
        }
    }

    private function write(SmartLink $link, int $site, string $operation, string $url = ''): void
    {
        $process = new \Symfony\Component\Process\Process([
            PHP_BINARY, dirname(__DIR__) . '/Fixtures/Project/save-link.php',
            (string)$link->id, (string)$site, $operation, $url,
        ], $_SERVER['SMARTLINK_MANAGER_TEST_PROJECT_ROOT']);
        $process->setTimeout(20);
        $process->mustRun();
    }

    private function load(SmartLink $link, int $site): SmartLink
    {
        $current = $this->smartLinks->getSmartLinkById($link->id, $site);
        self::assertInstanceOf(SmartLink::class, $current);
        return $current;
    }

    public function testLocalDisablePreservesGlobalPauseCommittedAfterSelection(): void
    {
        $link = $this->seedSmartLink();
        self::assertTrue($this->change($link, false, function() use ($link) {
            $this->write($link, $link->siteId, 'pause');
        }));
        $current = $this->load($link, $link->siteId);
        self::assertFalse($current->enabled);
        self::assertFalse($current->getEnabledForSite());
        self::assertTrue($this->load($link, Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id)->getEnabledForSite());
    }

    public function testLocalDisablePreservesAnotherSitesReopening(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        self::assertTrue($this->change($link, false, function() use ($link, $other) {
            $this->write($link, $other, 'enable');
        }));
        self::assertTrue($this->load($link, $other)->enabled);
        self::assertTrue($this->load($link, $other)->getEnabledForSite());
        self::assertFalse($this->load($link, $link->siteId)->getEnabledForSite());
    }

    public static function statusChanges(): iterable
    {
        foreach ([false, true] as $single) {
            foreach ([false, true] as $enable) {
                yield [$single, $enable];
            }
        }
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('statusChanges')]
    public function testStatusChangesKeepCommittedDestinationEdits(bool $single, bool $enable): void
    {
        $sites = Craft::$app->getSites();
        if ($single) {
            Craft::$app->set('sites', new class() extends \craft\services\Sites {
                public function getAllSiteIds(?bool $withDisabled = null): array
                {
                    return [$this->getPrimarySite()->id];
                }
            });
        }
        try {
            $link = $this->seedSmartLink();
            if ($enable) {
                self::assertTrue($this->change($link, false));
            }
            $url = 'https://example.org/replacement-' . (int)$enable;
            self::assertTrue($this->change($link, $enable, function() use ($link, $url, $single) {
                $this->write($link, $link->siteId, $single ? 'single' : 'edit', $url);
            }));
            $current = $this->load($link, $link->siteId);
            self::assertSame($url, $current->fallbackUrl);
            self::assertSame($url, $current->description);
            self::assertSame($enable, $current->enabled && $current->getEnabledForSite());
        } finally {
            Craft::$app->set('sites', $sites);
        }
    }

    public function testFirstEnableSerializesBeforeCraftUpdatesGlobalRecord(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $attempted = $waiting = false;
        $beforeUpdate = function($event) use ($link, &$attempted, &$waiting) {
            if ($attempted || (int)$event->sender->id !== $link->id) {
                return;
            }
            $attempted = true;
            $db = clone Craft::$app->getDb();
            try {
                $db->createCommand('SELECT [[id]] FROM {{%elements}} WHERE [[id]]=:id FOR UPDATE NOWAIT', [':id' => $link->id])->queryScalar();
            } catch (Exception $e) {
                if (($e->errorInfo[0] ?? '') !== '55P03' && ($e->errorInfo[1] ?? 0) !== 3572) {
                    throw $e;
                }
                $waiting = true;
            } finally {
                $db->close();
            }
        };
        Event::on(Element::class, Element::EVENT_BEFORE_UPDATE, $beforeUpdate);
        try {
            self::assertTrue($this->change($link, true));
        } finally {
            Event::off(Element::class, Element::EVENT_BEFORE_UPDATE, $beforeUpdate);
        }
        $this->write($link, $other, 'enable');
        self::assertTrue($attempted);
        self::assertTrue($this->load($link, $link->siteId)->getEnabledForSite());
        self::assertTrue($this->load($link, $other)->getEnabledForSite());
        self::assertTrue($waiting);
    }

    public function testCallerSnapshotCannotLoseACompetingReopening(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $db = Craft::$app->getDb();
        $outer = $db->beginTransaction();
        try {
            self::assertFalse($this->load($link, $other)->enabled);
            $this->write($link, $other, 'enable');
            $fresh = $this->load($link, $other)->enabled;
            self::assertSame($fresh, $this->change($link, true));
            if (!$fresh) {
                try {
                    $this->smartLinks->reopenSmartLink($link->id, $link->siteId);
                    self::fail('A stale transaction must report a conflict.');
                } catch (SmartLinkConflictException $e) {
                    self::assertNotEmpty($e->getMessage());
                }
            }
            self::assertSame(1, $outer->getLevel());
        } finally {
            $outer->rollBack();
        }
        self::assertFalse($this->load($link, $link->siteId)->getEnabledForSite());
        self::assertTrue($this->smartLinks->reopenSmartLink($link->id, $link->siteId));
        self::assertTrue($this->load($link, $link->siteId)->getEnabledForSite());
        self::assertTrue($this->load($link, $other)->getEnabledForSite());
        self::assertFalse($this->load($link, Craft::$app->getSites()->getSiteByHandle('smartlinkFr')->id)->getEnabledForSite());
    }

    public function testStatusListenerSeesCommittedContentInsideCallerTransaction(): void
    {
        $link = $this->seedSmartLink();
        $url = 'https://example.org/new';
        $seen = [];
        $listener = function($event) use (&$seen, $link) {
            if ($event->sender->id === $link->id && !$event->sender->propagating) {
                $seen[] = $event->sender->fallbackUrl;
            }
        };
        $outer = Craft::$app->getDb()->beginTransaction();
        Event::on(SmartLink::class, SmartLink::EVENT_BEFORE_SAVE, $listener);
        try {
            self::assertNotSame($url, $this->load($link, $link->siteId)->fallbackUrl);
            $this->write($link, $link->siteId, 'edit', $url);
            self::assertTrue($this->change($link, false));
            self::assertSame([$url], $seen);
            self::assertSame(1, $outer->getLevel());
            $outer->commit();
        } finally {
            Event::off(SmartLink::class, SmartLink::EVENT_BEFORE_SAVE, $listener);
            if ($outer->getIsActive()) {
                $outer->rollBack();
            }
        }
        self::assertSame($url, $this->load($link, $link->siteId)->fallbackUrl);
        self::assertTrue($this->change($link, true));
        self::assertSame($url, $this->load($link, $link->siteId)->fallbackUrl);
    }

    public function testReopeningRollsBackLateFailureAndKeepsIndependentEditsOnRetry(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $elements = Craft::$app->getElements();
        $retained = null;
        $listener = function($event) use (&$retained, $link) {
            if ($event->element->id === $link->id && !$event->element->propagating) {
                $retained = $event->element;
                throw new \RuntimeException('Stop after propagation');
            }
        };
        $elements->on($elements::EVENT_AFTER_SAVE_ELEMENT, $listener);
        try {
            $this->smartLinks->reopenSmartLink($link->id, $link->siteId);
            self::fail('Listener failure must escape the save.');
        } catch (\RuntimeException $e) {
            self::assertSame('Stop after propagation', $e->getMessage());
        } finally {
            $elements->off($elements::EVENT_AFTER_SAVE_ELEMENT, $listener);
        }
        self::assertInstanceOf(SmartLink::class, $retained);
        self::assertFalse($retained->enabled);
        self::assertNull($retained->getEnabledForSite($other));
        self::assertNotContains('enabled', $retained->getDirtyAttributes());
        self::assertFalse($this->load($link, $other)->enabled);
        $url = 'https://example.org/new';
        $this->write($link, $link->siteId, 'edit', $url);
        self::assertTrue($this->smartLinks->reopenSmartLink($link->id, $other));
        self::assertTrue($this->smartLinks->reopenSmartLink($link->id, $link->siteId, function(SmartLink $current) {
            $current->description = 'Submitted change';
        }));
        $current = $this->load($link, $link->siteId);
        self::assertSame($url, $current->fallbackUrl);
        self::assertSame('Submitted change', $current->description);
        self::assertTrue($this->load($link, $other)->getEnabledForSite());
    }

    public function testExplicitEditCannotBeSkippedByAnOlderSnapshot(): void
    {
        $link = $this->seedSmartLink();
        $replacement = 'https://example.org/committed';
        $outer = Craft::$app->getDb()->beginTransaction();
        try {
            $original = $this->load($link, $link->siteId)->fallbackUrl;
            $this->write($link, $link->siteId, 'edit', $replacement);
            $stale = $this->load($link, $link->siteId)->fallbackUrl !== $replacement;
            $called = false;
            try {
                $saved = $this->smartLinks->reopenSmartLink($link->id, $link->siteId, function(SmartLink $current) use ($original, &$called) {
                    $called = true;
                    $current->fallbackUrl = $original;
                });
                self::assertFalse($stale);
                self::assertTrue($saved);
                self::assertTrue($called);
                self::assertSame($original, $this->load($link, $link->siteId)->fallbackUrl);
            } catch (SmartLinkConflictException) {
                self::assertTrue($stale);
                self::assertFalse($called);
            }
            self::assertSame(1, $outer->getLevel());
        } finally {
            $outer->rollBack();
        }
        self::assertSame($replacement, $this->load($link, $link->siteId)->fallbackUrl);
    }

    public function testReopeningRejectsInvalidContentAndKeepsPausedState(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        self::assertFalse($this->smartLinks->reopenSmartLink($link->id, $link->siteId, function(SmartLink $current) {
            $current->fallbackUrl = null;
        }));
        $current = $this->load($link, $link->siteId);
        self::assertFalse($current->enabled);
        self::assertSame($link->fallbackUrl, $current->fallbackUrl);
    }
}
