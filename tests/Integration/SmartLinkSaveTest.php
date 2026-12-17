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
use craft\events\ElementEvent;
use craft\services\Elements;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\Support\SmartLinkQueryProbe;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\validators\InlineValidator;

/**
 * Service validation, save hooks and slug lookups.
 *
 * @since 5.40.0
 */
final class SmartLinkSaveTest extends TestCase
{
    public function testCreationChecksAvailabilityAndUniquenessOnce(): void
    {
        $link = new SmartLink([
            'title' => '  Launch  ',
            'slug' => self::MARKER . 'Mixed Case',
            'fallbackUrl' => 'example.org/app',
        ]);
        $this->assertSaveChecks($link, 2);
    }

    public function testLocalizedUpdateChecksUniquenessOnce(): void
    {
        $original = $this->seedSmartLink();
        $site = Craft::$app->getSites()->getSiteByHandle('smartlinkDe');
        $link = $this->smartLinks->getSmartLinkById($original->id, $site->id);
        self::assertInstanceOf(SmartLink::class, $link);
        $link->title = '  Launch  ';
        $link->slug = self::MARKER . 'Mixed Case';
        $link->fallbackUrl = 'example.org/app';
        $this->assertSaveChecks($link, 1);
        self::assertSame($original->title, $this->smartLinks->getSmartLinkById($original->id, $original->siteId)->title);
    }

    public function testInvalidInputStopsBeforeSaveButSkippingPreflightStillValidates(): void
    {
        $link = new SmartLink(['title' => 'Launch', 'slug' => self::MARKER . 'invalid', 'fallbackUrl' => 'ftp://example.org']);
        $events = [];
        foreach ([SmartLink::EVENT_BEFORE_VALIDATE, SmartLink::EVENT_AFTER_VALIDATE, SmartLink::EVENT_BEFORE_SAVE] as $name) {
            $link->on($name, static function() use (&$events, $name): void {
                $events[] = $name;
            });
        }

        self::assertFalse($this->smartLinks->saveSmartLink($link));
        self::assertSame(['beforeValidate', 'afterValidate'], $events);
        $errors = $link->getErrors('fallbackUrl');
        self::assertNotEmpty($errors);
        $events = [];
        self::assertFalse($this->smartLinks->saveSmartLink($link, false));
        self::assertSame(['beforeSave', 'beforeValidate', 'afterValidate'], $events);
        self::assertSame($errors, $link->getErrors('fallbackUrl'));
        self::assertNull($link->id);
    }

    public function testCraftRejectsChangesMadeBySaveListeners(): void
    {
        $link = $this->seedSmartLink();
        $link = $this->smartLinks->getSmartLinkById($link->id, $link->siteId);
        self::assertInstanceOf(SmartLink::class, $link);
        $link->setScenario(SmartLink::SCENARIO_LIVE);
        $original = $link->fallbackUrl;
        $listener = static function(ElementEvent $event) use ($link): void {
            if ($event->element === $link) {
                $link->fallbackUrl = 'ftp://example.org';
            }
        };
        $elements = Craft::$app->getElements();
        $elements->on(Elements::EVENT_BEFORE_SAVE_ELEMENT, $listener);
        try {
            self::assertFalse($this->smartLinks->saveSmartLink($link));
            self::assertTrue($link->hasErrors('fallbackUrl'));
            self::assertSame($original, $this->smartLinks->getSmartLinkById($link->id, $link->siteId)->fallbackUrl);
        } finally {
            $elements->off(Elements::EVENT_BEFORE_SAVE_ELEMENT, $listener);
        }
    }

    private function assertSaveChecks(SmartLink $link, int $expectedReads): void
    {
        $passes = 0;
        $link->getValidators()->append(new InlineValidator([
            'attributes' => ['fallbackUrl'],
            'method' => function() use (&$passes): void {
                $passes++;
            },
        ]));
        [$sql] = SmartLinkQueryProbe::observe(function() use ($link): void {
            try {
                self::assertTrue($this->smartLinks->saveSmartLink($link), json_encode($link->getErrors()));
            } finally {
                if ($link->id !== null) {
                    $this->trackElementForCleanup($link->id);
                }
            }
        });
        $saved = $this->smartLinks->getSmartLinkById($link->id, $link->siteId);
        self::assertInstanceOf(SmartLink::class, $saved);
        self::assertSame('Launch', $saved->title);
        self::assertSame(self::MARKER . 'mixed-case', $saved->slug);
        self::assertSame('https://example.org/app', $saved->fallbackUrl);
        $reads = preg_grep('/^select .*from smartlinkmanager\s+where .*slug/s', $sql);
        self::assertSame([1, $expectedReads], [$passes, count($reads)], implode("\n", $sql));
    }
}
