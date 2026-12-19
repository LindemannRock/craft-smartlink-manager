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
use craft\events\PopulateElementEvent;
use craft\services\Elements;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkQuery;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\base\Event;

/**
 * @since 5.40.0
 */
final class SmartLinkTitleQueryTest extends TestCase
{
    public function testDefaultRowsMatchTheSiteAndTitleFilter(): void
    {
        $query = $this->translatedQuery()->title('Birchwood');
        self::assertSame('Birchwood', (clone $query)->one()->title);
        self::assertSame(['Birchwood'], array_column((clone $query)->all(), 'title'));
        self::assertSame('Birchwood', (clone $query)->asArray()->one()['title']);
        self::assertSame(['Birchwood'], array_column($query->asArray()->all(), 'title'));
    }

    public function testQualifiedTitleSelectionsRemainIndependent(): void
    {
        $query = $this->translatedQuery();
        self::assertSame('Alderwood', (clone $query)->select(['smartlinkmanager.title'])->scalar());
        self::assertSame(['Birchwood'], (clone $query)->select(['elements_sites.title'])->column());
        self::assertSame(['local' => 'Birchwood', 'shared' => 'Alderwood'], $query->select([
            'local' => 'elements_sites.title',
            'shared' => 'smartlinkmanager.title',
        ])->asArray()->one());
    }

    public function testListenersSeeTheSiteTitleBeforeChoosingAFallback(): void
    {
        $query = $this->translatedQuery();
        $seen = [];
        $query->on(SmartLinkQuery::EVENT_BEFORE_POPULATE_ELEMENT, static function(PopulateElementEvent $event) use (&$seen): void {
            $seen['before'] = $event->row['title'];
        });
        $init = static function(Event $event) use (&$seen): void {
            $link = $event->sender;
            $seen['init'] = $link->title;
            if ($link->title === 'Birchwood') {
                $link->fallbackUrl = 'https://example.com/translated';
            }
        };
        $query->on(SmartLinkQuery::EVENT_AFTER_POPULATE_ELEMENT, static function(PopulateElementEvent $event) use (&$seen): void {
            $seen['after'] = $event->element->title;
        });
        Event::on(SmartLink::class, SmartLink::EVENT_INIT, $init);
        try {
            $link = $query->one();
        } finally {
            Event::off(SmartLink::class, SmartLink::EVENT_INIT, $init);
        }
        self::assertSame(['before' => 'Birchwood', 'init' => 'Birchwood', 'after' => 'Birchwood'], $seen);
        self::assertSame('https://example.com/translated', $link->fallbackUrl);
        $link->loadContent();
        self::assertSame('https://example.com/fallback', $link->fallbackUrl);
    }

    public function testSavingAnUnchangedTranslationDoesNotReindexAnySite(): void
    {
        $link = $this->translatedQuery()->one();
        $requests = [];
        $observe = static function(ElementEvent $event) use ($link, &$requests): void {
            if ($event->element->id === $link->id) {
                $requests[] = $event->element->siteId;
            }
        };
        $elements = Craft::$app->getElements();
        $elements->on(Elements::EVENT_BEFORE_UPDATE_SEARCH_INDEX, $observe);
        try {
            self::assertTrue($this->smartLinks->saveSmartLink($link));
        } finally {
            $elements->off(Elements::EVENT_BEFORE_UPDATE_SEARCH_INDEX, $observe);
        }
        self::assertSame([], $requests);
    }

    private function translatedQuery(): SmartLinkQuery
    {
        $link = $this->seedSmartLink(['title' => 'Alderwood']);
        $site = Craft::$app->getSites()->getSiteByHandle('smartlinkDe');
        $query = SmartLink::find()->id($link->id)->siteId($site->id)->status(null);
        $translation = (clone $query)->one();
        $translation->title = 'Birchwood';
        self::assertTrue($this->smartLinks->saveSmartLink($translation));

        return $query;
    }
}
