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
use craft\elements\actions\SetStatus;
use craft\events\ModelEvent;
use craft\events\MultiElementActionEvent;
use craft\helpers\Queue as QueueHelper;
use craft\queue\jobs\ResaveElements;
use craft\queue\Queue;
use craft\services\Elements;
use craft\services\Sites;
use craft\web\Response;
use DateTime;
use lindemannrock\smartlinkmanager\controllers\ImportExportController;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\gql\resolvers\SmartLinkResolver;
use lindemannrock\smartlinkmanager\integrations\SmartLinkType;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use lindemannrock\smartlinkmanager\tests\Support\ImportApplication;
use lindemannrock\smartlinkmanager\tests\TestCase;
use yii\base\Event;

/**
 * @since 5.40.0
 */
final class SmartLinkPublicationTest extends TestCase
{
    public function testBulkStatusPersistsForMixedSelectionsOnOneSite(): void
    {
        $this->withOneSite(function() {
            $live = $this->seedSmartLink();
            $off = $this->seedSmartLink(['enabled' => false]);
            $type = new SmartLinkType();
            $value = $type->value($live);
            self::assertNotNull($type->element($value)->getUrl());

            foreach ([false, false, true, true, false, true] as $enabled) {
                $this->changeStatus([$live, $off], $enabled);
                $this->assertPublication($live, $enabled, true);
                $this->assertPublication($off, $enabled, true);
                self::assertTrue($type->validateValue($value));
                self::assertSame($enabled, $type->element($value)->getUrl() !== null);
            }
        });
    }

    public function testDisabledLinkStaysDisabledThroughUnrelatedSaves(): void
    {
        $this->withOneSite(function() {
            $link = $this->seedSmartLink(['enabled' => false]);
            $elements = Craft::$app->getElements();
            $elements->resaveElements(SmartLink::find()->id($link->id)->status(null));
            $this->assertPublication($link, false, true);

            $edit = SmartLink::find()->id($link->id)->status(null)->one();
            $edit->title = 'Updated title';
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            $this->assertPublication($edit, false, true);
            $copy = $elements->duplicateElement($edit);
            $this->trackElementForCleanup((int)$copy->id);
            self::assertInstanceOf(SmartLink::class, $copy);
            $this->assertPublication($copy, false, true);
        });
    }

    public function testOneSiteLinkCanBeReenabledAfterAddingASite(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $link->setEnabledForSite(true);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($link, true, true);
        $this->assertPublication($other, true, false);
        $this->assertPublication($third, true, false);

        $this->changeStatus([$other], true);
        $link->title = 'Edited again';
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($other, true, true);
        $this->assertPublication($third, true, false);
    }

    public function testEditingAPausedLinkAfterExpansionKeepsAllSitesUnavailable(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $link->title = 'Still paused';
        $link->setEnabledForSite(false);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($link, false, false);
        $this->assertPublication($other, false, true);
        $this->assertPublication($third, false, true);

        $link->setEnabledForSite(true);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($link, true, true);
        $this->assertPublication($other, true, false);
        $this->assertPublication($third, true, false);
    }

    public function testResavingAfterSiteExpansionPreservesTheGlobalSwitch(): void
    {
        $variants = $this->expandedLink();
        $link = $variants[0];
        Craft::$app->getElements()->resaveElements(SmartLink::find()->siteId($link->siteId)->id($link->id)->status(null));
        foreach ($variants as $variant) {
            $this->assertPublication($variant, false, true);
        }
    }

    public function testQueuedResaveCanReopenOnlyTheOriginalSite(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $this->queueResave($link);
        foreach ([$link, $other, $third] as $variant) {
            $this->assertPublication($variant, false, true);
        }

        $this->queueResave($link, true);
        $this->assertPublication($link, true, true);
        $this->assertPublication($other, true, false);
        $this->assertPublication($third, true, false);
    }

    public function testQueuedResavesPreserveIndependentSwitchesAfterEnablingANewSite(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $this->queueResave($other, true);
        $this->assertPublication($other, true, true);
        $this->assertPublication($link, true, false);
        $this->assertPublication($third, true, false);

        foreach ([true, true, false, false] as $enabled) {
            $this->queueResave($third, $enabled);
            $this->assertPublication($link, true, false);
            $this->assertPublication($other, true, true);
            $this->assertPublication($third, true, $enabled);
        }
    }

    private function queueResave(SmartLink $link, ?bool $enabled = null): void
    {
        $queue = Craft::$app->getQueue();
        self::assertInstanceOf(Queue::class, $queue);
        $job = new ResaveElements([
            'elementType' => SmartLink::class,
            'criteria' => ['id' => $link->id, 'siteId' => $link->siteId, 'status' => null],
        ]);
        if ($enabled !== null) {
            $job->set = 'enabledForSite';
            $job->to = $enabled ? 'fn() => true' : 'fn() => false';
        }

        $id = QueueHelper::push($job);
        self::assertNotNull($id);
        try {
            self::assertTrue($queue->executeJob($id));
            self::assertFalse($queue->isFailed($id));
        } finally {
            $queue->release($id);
        }
    }

    public function testSynchronousResaveCanReopenAndDisableOneSite(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $elements = Craft::$app->getElements();
        foreach ([true, false] as $enabled) {
            $query = SmartLink::find()->siteId($third->siteId)->id($third->id)->status(null);
            $setSwitch = static function(MultiElementActionEvent $event) use ($query, $enabled) {
                if ($event->query === $query) {
                    $event->element->setEnabledForSite([$event->element->siteId => $enabled]);
                }
            };
            $elements->on(Elements::EVENT_BEFORE_RESAVE_ELEMENT, $setSwitch);
            try {
                $elements->resaveElements($query);
            } finally {
                $elements->off(Elements::EVENT_BEFORE_RESAVE_ELEMENT, $setSwitch);
            }
            $this->assertPublication($third, true, $enabled);
            $this->assertPublication($link, true, false);
            $this->assertPublication($other, true, false);
        }
    }

    public function testBulkEnableAfterExpansionOnlyOpensTheSelectedVariant(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $live = $this->seedSmartLink(['siteId' => $other->siteId]);
        foreach ([true, true, false, false] as $enabled) {
            $this->changeStatus([$other, $live], $enabled);
            $this->assertPublication($other, true, $enabled);
            $this->assertPublication($live, true, $enabled);
            $this->assertPublication($link, true, false);
            $this->assertPublication($third, true, false);
        }
        $this->changeStatus([$third], true);
        $this->assertPublication($link, true, false);
        $this->assertPublication($other, true, false);
        $this->assertPublication($third, true, true);
    }

    public function testExplicitSiteMapCanReopenTheCurrentSiteAfterExpansion(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $third->setEnabledForSite([$third->siteId => true]);
        self::assertTrue(Craft::$app->getElements()->saveElement($third));
        $this->assertPublication($third, true, true);
        $this->assertPublication($link, true, false);
        $this->assertPublication($other, true, false);
    }

    public function testReopeningWithoutPropagationCannotPublishSiblings(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $originalTitle = $link->title;
        $link->title = 'Retry publication';
        $link->setEnabledForSite(true);
        self::assertFalse(Craft::$app->getElements()->saveElement($link, propagate: false));
        $query = SmartLink::find()->siteId($link->siteId)->id($link->id)->status(null);
        self::assertSame($originalTitle, (clone $query)->one()->title);
        self::assertNull($link->getEnabledForSite($other->siteId));
        foreach ([$link, $other, $third] as $variant) {
            $this->assertPublication($variant, false, true);
        }

        self::assertTrue($this->smartLinks->saveSmartLink($link));
        self::assertSame($link->title, $query->one()->title);
        $this->assertPublication($link, true, true);
        $this->assertPublication($other, true, false);
        $this->assertPublication($third, true, false);

        $this->changeStatus([$other], true);
        $link->description = 'Updated after retry';
        self::assertTrue(Craft::$app->getElements()->saveElement($link, propagate: false));
        $this->assertPublication($link, true, true);
        $this->assertPublication($other, true, true);
        $this->assertPublication($third, true, false);
    }

    /** @return array{SmartLink, SmartLink, SmartLink} */
    private function expandedLink(): array
    {
        $id = null;
        $this->withOneSite(function() use (&$id) {
            $link = $this->seedSmartLink(['enabled' => false]);
            $this->assertPublication($link, false, true);
            $id = $link->id;
        });

        $sites = Craft::$app->getSites();
        $primary = $sites->getPrimarySite()->id;
        $other = $sites->getSiteByHandle('smartlinkDe')->id;
        $third = $sites->getSiteByHandle('smartlinkFr')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other, $third]]);
        $query = SmartLink::find()->siteId($primary)->id($id)->status(null);
        Craft::$app->getElements()->propagateElements(clone $query, [$other, $third]);
        $variants = [];
        foreach ([$primary, $other, $third] as $siteId) {
            $variant = (clone $query)->siteId($siteId)->one();
            $this->assertPublication($variant, false, true);
            $variants[] = $variant;
        }
        return $variants;
    }

    public function testBulkChangesOnlyAffectTheSelectedSite(): void
    {
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $link = $this->seedSmartLink();
        $localized = SmartLink::find()->siteId($other)->id($link->id)->status(null)->one();
        foreach ([false, true] as $enabled) {
            $this->changeStatus([$link], $enabled);
            $this->assertPublication($link, true, $enabled);
            $this->assertPublication($localized, true, true);
        }
    }

    /**
     * @param non-empty-list<SmartLink> $links
     */
    private function changeStatus(array $links, bool $enabled): void
    {
        $user = Craft::$app->getUser();
        $original = $user->getIdentity();
        try {
            $user->setIdentity(Craft::$app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            $action = new SetStatus([
                'elementType' => SmartLink::class,
                'status' => $enabled ? SetStatus::ENABLED : SetStatus::DISABLED,
            ]);
            $query = SmartLink::find()->siteId($links[0]->siteId)->id(array_column($links, 'id'))->status(null);
            self::assertTrue($action->performAction($query), (string)$action->getMessage());
        } finally {
            $user->setIdentity($original);
        }
    }

    private function withOneSite(callable $test): void
    {
        $sites = Craft::$app->getSites();
        $this->applySettingsForTest(['enabledSites' => [$sites->getPrimarySite()->id]]);
        // Limit the site inventory only. Craft still normalizes and persists both flags.
        Craft::$app->set('sites', new class() extends Sites {
            public function getAllSiteIds(?bool $withDisabled = null): array
            {
                return [$this->getPrimarySite()->id];
            }
        });
        try {
            $test();
        } finally {
            Craft::$app->set('sites', $sites);
        }
    }

    public function testDisabledLinkOnOneSupportedSiteRetainsGlobalSwitchUntilReenabled(): void
    {
        $this->withOneSite(function() {
            $link = $this->seedSmartLink(['enabled' => false]);
            $this->assertPublication($link, false, true);
            $type = new SmartLinkType();
            $value = $type->value($link);
            self::assertTrue($type->validateValue($value));
            self::assertNull($type->element($value)->getUrl());

            $edit = SmartLink::find()->id($link->id)->status(null)->one();
            $edit->setEnabledForSite(true);
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            $this->assertPublication($edit, true, true);
            self::assertNotNull($type->element($value)->getUrl());

            $edit->setEnabledForSite(false);
            self::assertTrue($this->smartLinks->saveSmartLink($edit));
            $this->assertPublication($edit, false, true);
            self::assertNull($type->element($value)->getUrl());

            self::assertTrue($this->smartLinks->deleteSmartLink($edit));
            self::assertNull($type->element($value));
            self::assertTrue(Craft::$app->getElements()->restoreElement($edit));
            self::assertTrue($type->validateValue($value));
            $this->assertPublication($edit, false, true);
        });
    }

    public function testDisablingOneVariantPreservesGlobalEnablement(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other]]);
        $link = $this->seedSmartLink();
        $link->setEnabledForSite(false);
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->assertPublication($link, true, false);
        $localized = SmartLink::find()->id($link->id)->siteId($other)->status(null)->one();
        $this->assertPublication($localized, true, true);
    }

    private function assertPublication(SmartLink $link, bool $global, bool $local): void
    {
        $flags = (new Query())
            ->select(['e.enabled', 'enabledForSite' => 's.enabled'])
            ->from(['e' => Table::ELEMENTS])
            ->innerJoin(['s' => Table::ELEMENTS_SITES], '[[s.elementId]] = [[e.id]]')
            ->where(['e.id' => $link->id, 's.siteId' => $link->siteId])
            ->one();
        self::assertSame([$global, $local], [(bool)$flags['enabled'], (bool)$flags['enabledForSite']]);
        $query = SmartLink::find()->siteId($link->siteId)->id($link->id)->status(null);
        $live = $global && $local;
        self::assertSame($live, (clone $query)->status('enabled')->exists());
        $row = (clone $query)->asArray()->one();
        self::assertSame([$global, $local], [(bool)$row['enabled'], (bool)$row['enabledForSite']]);
        $partial = (clone $query)->select(['elements.id', 'elements_sites.siteId', 'elements.enabled', 'enabledForSite' => 'elements_sites.enabled']);
        $full = $query->one();
        self::assertSame($live, SmartLinkResolver::toArray($full)['enabled']);
        foreach ([$full, $partial->one()] as $element) {
            self::assertSame([$global, $local], [$element->enabled, $element->getEnabledForSite()]);
            self::assertSame($live ? SmartLink::STATUS_ENABLED : SmartLink::STATUS_DISABLED, $element->getStatus());
            self::assertSame($live, $element->getUrl() !== null);
        }
    }

    public function testCsvEnablesOnlySuccessfullyImportedSites(): void
    {
        $sites = Craft::$app->getSites();
        $de = $sites->getSiteByHandle('smartlinkDe')->id;
        $fr = $sites->getSiteByHandle('smartlinkFr')->id;
        $this->applySettingsForTest(['enabledSites' => [$de, $fr]]);
        $this->assertImportedSites([[$de, '0'], [$fr, 'yes'], [$sites->getPrimarySite()->id, '1']], [$fr], 1);
    }

    public function testRejectedTranslationStaysDisabledAfterCsvCreation(): void
    {
        $sites = Craft::$app->getSites();
        $de = $sites->getSiteByHandle('smartlinkDe')->id;
        $fr = $sites->getSiteByHandle('smartlinkFr')->id;
        $this->applySettingsForTest(['enabledSites' => [$de, $fr]]);
        $reject = static function(ModelEvent $event) use ($fr): void {
            $link = $event->sender;
            if ($link instanceof SmartLink && !$link->propagating && $link->siteId === $fr) {
                $event->isValid = false;
            }
        };
        Event::on(SmartLink::class, SmartLink::EVENT_BEFORE_SAVE, $reject);
        try {
            $this->assertImportedSites([[$de, '1'], [$fr, '1']], [$de], 1);
        } finally {
            Event::off(SmartLink::class, SmartLink::EVENT_BEFORE_SAVE, $reject);
        }
    }

    public function testCsvWithoutSiteOrSwitchDefaultsToCurrentSiteOnly(): void
    {
        $current = Craft::$app->getSites()->getCurrentSite()->id;
        $this->applySettingsForTest(['enabledSites' => [$current]]);
        $this->assertImportedSites([[]], [$current], 0);
    }

    public function testDuplicatingAnUndatedCsvLinkKeepsItsPublicationSites(): void
    {
        $sites = Craft::$app->getSites()->getAllSiteIds();
        $site = $sites[1];
        $this->applySettingsForTest(['enabledSites' => [$site]]);
        $this->assertImportedSites([[$site, '1']], [$site], 0, verify: function(string $slug) use ($site, $sites) {
            $source = SmartLink::find()->siteId($site)->slug($slug)->status(null)->one();
            self::assertInstanceOf(SmartLink::class, $source);
            self::assertNull($source->authorId);
            self::assertNull($source->postDate);
            $copy = Craft::$app->getElements()->duplicateElement($source, checkAuthorization: true);
            $this->trackElementForCleanup((int)$copy->id);
            self::assertNotNull($copy->postDate);
            foreach ($sites as $id) {
                $fresh = SmartLink::find()->siteId($id)->id($copy->id)->status(null)->one();
                self::assertInstanceOf(SmartLink::class, $fresh);
                self::assertSame(Craft::$app->getUser()->id, $fresh->getAuthor()?->id);
                self::assertSame($copy->postDate->getTimestamp(), $fresh->postDate?->getTimestamp());
                $this->assertPublication($fresh, true, $id === $site);
            }
        });
    }

    public function testCsvSiteHandleWinsInEitherColumnOrder(): void
    {
        $sites = Craft::$app->getSites();
        $de = $sites->getSiteByHandle('smartlinkDe')->id;
        $fr = $sites->getSiteByHandle('smartlinkFr')->id;
        $this->applySettingsForTest(['enabledSites' => [$de, $fr]]);
        foreach ([['siteHandle', 'siteId'], ['siteId', 'siteHandle']] as $columns) {
            $rows = [[' smartlinkDe ', $fr], ['smartlinkFr', $de]];
            if ($columns[0] === 'siteId') {
                $rows = array_map('array_reverse', $rows);
            }
            $this->assertImportedSites($rows, [$de, $fr], 0, $columns);
        }
    }

    public function testCsvRejectsUnknownHandlesEvenWithAValidId(): void
    {
        $sites = Craft::$app->getSites();
        $de = $sites->getSiteByHandle('smartlinkDe')->id;
        $current = $sites->getCurrentSite()->id;
        $this->applySettingsForTest(['enabledSites' => [$current, $de]]);
        $this->assertImportedSites([
            ['missingHandle', $current],
            ['missingHandle', ''],
            ['0', $current],
            ['smartlinkDe', '999999'],
        ], [$de], 0, ['siteHandle', 'siteId'], 3);
    }

    public function testCsvRequiresAnExactSiteIdWhenTheHandleIsBlank(): void
    {
        $sites = Craft::$app->getSites();
        $de = $sites->getSiteByHandle('smartlinkDe')->id;
        $current = $sites->getCurrentSite()->id;
        $this->applySettingsForTest(['enabledSites' => [$current, $de]]);
        $invalid = ['0', '-1', '999999', 'abc', $de . 'abc', $de . '.5', $de . 'e0', str_repeat('9', 30)];
        $rows = array_map(static fn(string $id) => [$id, ''], $invalid);
        $rows[] = [' 00' . $de . ' ', '  '];
        $rows[] = [' ', ''];
        $this->assertImportedSites($rows, [$de, $current], 0, ['siteId', 'siteHandle'], count($invalid));
    }

    /**
     * @param list<list<int|string>> $targets
     * @param list<int> $enabled
     * @param list<string> $columns
     */
    private function assertImportedSites(array $targets, array $enabled, int $failed, array $columns = ['siteId', 'enabled'], int $errors = 0, ?callable $verify = null): void
    {
        $slug = str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'import'));
        $filename = $slug . '.csv';
        $rows = [];
        foreach ($targets as $index => $target) {
            $rows[] = [$slug, 'https://example.com/' . $index, ...$target];
        }
        $app = Craft::$app;
        $user = $app->getUser();
        $identity = $user->getIdentity();
        $request = $app->getRequest();
        $response = $app->getResponse();
        $headers = $targets[0] ? ['slug', 'fallbackUrl', ...$columns] : ['slug', 'fallbackUrl'];
        $application = new ImportApplication($app, $user);
        try {
            $user->setIdentity($app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            $app->set('request', ImportApplication::request(['mapping' => $headers]));
            $app->set('response', new Response());
            Craft::$app = \Yii::$app = $application;
            $application->getSession()->set('smartlink-import', [
                'headers' => $headers,
                'allRows' => $rows,
                'filename' => $filename,
                'rowCount' => count($rows),
                'filesize' => 123,
            ]);
            $controller = new class('import-export', SmartLinkManager::$plugin) extends ImportExportController {
                public function renderTemplate(string $template, array $variables = [], ?string $templateMode = null): Response
                {
                    return Craft::$app->getResponse();
                }
            };
            $controller->actionPreview();
            $preview = $application->getSession()->get('smartlink-preview');
            self::assertCount($errors, $preview['errorRows']);
            if (!$failed) {
                self::assertSame($enabled, array_column($preview['validRows'], 'resolvedSiteId'));
            }
            foreach ($preview['validRows'] as $row) {
                self::assertSame($row['siteId'] ?? $app->getSites()->getCurrentSite()->id, $row['resolvedSiteId']);
            }
            $controller->actionImport();
            $history = (new Query())->from('{{%smartlinkmanager_import_history}}')->where(['filename' => $filename])->one();
            self::assertSame([count($rows) - $errors - $failed, $failed], [(int)$history['imported'], (int)$history['failed']]);
            foreach ($app->getSites()->getAllSiteIds() as $id) {
                $link = SmartLink::find()->slug($slug)->siteId($id)->status(null)->one();
                self::assertInstanceOf(SmartLink::class, $link);
                $this->assertPublication($link, true, in_array($id, $enabled, true));
            }
            if ($verify !== null) {
                $verify($slug);
            }
        } finally {
            Craft::$app = \Yii::$app = $app;
            $app->set('request', $request);
            $app->set('response', $response);
            $user->setIdentity($identity);
            \craft\helpers\Db::delete('{{%smartlinkmanager_import_history}}', ['filename' => $filename]);
            $link = SmartLink::find()->slug($slug)->status(null)->one();
            if ($link) {
                $app->getElements()->deleteElement($link, true);
            }
        }
    }

    public function testCsvExportsBothSwitchesIndependentlyOfPublicationDates(): void
    {
        $this->withOneSite(function() {
            $expected = [];
            foreach ([true, false] as $enabled) {
                foreach ([[], ['postDate' => new DateTime('-1 day')], ['postDate' => new DateTime('+1 day')], ['dateExpired' => new DateTime('-1 day')]] as $dates) {
                    $link = $this->seedSmartLink(['enabled' => $enabled] + $dates);
                    $saved = SmartLink::find()->id($link->id)->status(null)->one();
                    self::assertSame([$enabled, true], [$saved->enabled, $saved->getEnabledForSite()]);
                    $expected[$link->slug][$link->siteId] = $enabled ? '1' : '0';
                }
            }
            self::assertEquals($expected, $this->exportedSwitches());
        });
    }

    public function testCsvExportsOnlyTheReopenedVariantAsEnabledAfterSiteExpansion(): void
    {
        [$link, $other, $third] = $this->expandedLink();
        $expected = [$link->siteId => '0', $other->siteId => '0', $third->siteId => '0'];
        self::assertEquals($expected, $this->exportedSwitches()[$link->slug]);

        $this->changeStatus([$other], true);
        $expected[$other->siteId] = '1';
        self::assertEquals($expected, $this->exportedSwitches()[$link->slug]);
    }

    /** @return array<string, array<int, string>> */
    private function exportedSwitches(): array
    {
        $user = Craft::$app->getUser();
        $identity = $user->getIdentity();
        $request = Craft::$app->getRequest();
        $response = Craft::$app->getResponse();
        $sites = Craft::$app->getSites();
        $stream = fopen('php://memory', 'w+');
        try {
            $user->setIdentity(Craft::$app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            // Editable site IDs are cached per request, even across console identity changes.
            Craft::$app->set('sites', clone $sites);
            Craft::$app->getSites()->refreshSites();
            Craft::$app->set('request', ImportApplication::request([]));
            Craft::$app->set('response', new Response());
            $controller = new ImportExportController('import-export', SmartLinkManager::$plugin);
            fwrite($stream, $controller->actionExport()->content);
            rewind($stream);
            $headers = fgetcsv($stream, escape: '\\');
            $switches = [];
            while (($values = fgetcsv($stream, escape: '\\')) !== false) {
                $row = array_combine($headers, $values);
                self::assertArrayNotHasKey($row['siteId'], $switches[$row['slug']] ?? []);
                $switches[$row['slug']][(int)$row['siteId']] = $row['enabled'];
            }
            return $switches;
        } finally {
            fclose($stream);
            Craft::$app->set('sites', $sites);
            Craft::$app->set('request', $request);
            Craft::$app->set('response', $response);
            $user->setIdentity($identity);
        }
    }

    public function testEnabledQueryIncludesUnscheduledLinksUntilExpiry(): void
    {
        $past = new DateTime('-1 day');
        $future = new DateTime('+1 day');
        $open = $this->seedSmartLink();
        $limited = $this->seedSmartLink(['dateExpired' => $future]);
        $dated = $this->seedSmartLink(['postDate' => $past]);
        $pending = $this->seedSmartLink(['postDate' => $future]);
        $expired = $this->seedSmartLink(['dateExpired' => $past]);
        $disabled = $this->seedSmartLink(['enabled' => false]);
        $ids = [$open->id, $limited->id, $dated->id, $pending->id, $expired->id, $disabled->id];
        $query = SmartLink::find()->siteId($open->siteId)->id($ids)->orderBy(['elements.id' => SORT_ASC]);

        self::assertSame($ids, (clone $query)->status(null)->ids());
        self::assertSame([$pending->id], (clone $query)->status('pending')->ids());
        self::assertSame([$expired->id], (clone $query)->status('expired')->ids());
        self::assertSame([$disabled->id], (clone $query)->status('disabled')->ids());
        $expected = [$open->id, $limited->id, $dated->id];
        self::assertSame($expected, (clone $query)->status('enabled')->ids());
        self::assertSame($expected, $query->ids());
    }

    public function testUndatedSelectionRespectsEachSiteWhileExistingReferencesRemainValid(): void
    {
        $primary = Craft::$app->getSites()->getPrimarySite()->id;
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $this->applySettingsForTest(['enabledSites' => [$primary, $other]]);
        $link = $this->seedSmartLink(['enabled' => false]);
        $query = SmartLink::find()->id($link->id);
        $localized = (clone $query)->siteId($other)->status(null)->one();
        self::assertInstanceOf(SmartLink::class, $localized);
        $localized->setEnabledForSite(true);
        self::assertTrue($this->smartLinks->saveSmartLink($localized));
        $reloaded = (clone $query)->siteId($other)->status(null)->one();
        self::assertNull($reloaded->postDate);
        self::assertSame(SmartLink::STATUS_ENABLED, $reloaded->getStatus());
        $type = new SmartLinkType();
        self::assertTrue($type->validateValue($type->value($link)));
        self::assertFalse((clone $query)->siteId($primary)->status('enabled')->exists());
        self::assertTrue((clone $query)->siteId($other)->status('enabled')->exists());
    }
}
