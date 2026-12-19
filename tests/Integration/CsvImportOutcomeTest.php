<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Integration;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use craft\services\Elements;
use craft\web\Response;
use lindemannrock\smartlinkmanager\controllers\ImportExportController;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use lindemannrock\smartlinkmanager\tests\Support\ImportApplication;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use yii\base\Event;

/**
 * @since 5.40.0
 */
final class CsvImportOutcomeTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int, list<int>, int, string}>
     */
    public static function outcomes(): iterable
    {
        yield 'first committed' => ['committed', 0, [0], 2, 'saved'];
        yield 'intermediate committed' => ['committed', 1, [0, 1], 3, 'saved'];
        yield 'final committed after veto' => ['mixed', 2, [0, 2], 3, 'saved'];
        yield 'disabled committed' => ['disabled', 1, [0, 1], 3, 'saved'];
        yield 'before persistence' => ['before', 1, [0], 2, ''];
        yield 'rollback of identical disabled variant' => ['rollback', 1, [0], 2, ''];
        yield 'unrelated commit during rollback' => ['intervening', 1, [0], 2, 'confirm'];
        yield 'commit notification interrupted' => ['unknown', 1, [0, 1], 2, 'confirm'];
        yield 'validation error' => ['validation', 1, [0, 2], 3, ''];
        yield 'save veto' => ['veto', 1, [0, 2], 3, ''];
        yield 'ordinary group' => ['success', 1, [0, 1, 2], 4, ''];
    }

    /** @param list<int> $persisted */
    #[DataProvider('outcomes')]
    public function testImportHistoryAndStoredDestinations(string $mode, int $index, array $persisted, int $imported, string $warning): void
    {
        $app = Craft::$app;
        $sites = array_slice(array_values($app->getSites()->getAllSiteIds()), 0, 3);
        $this->applySettingsForTest(['enabledSites' => $sites]);
        $slug = str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'csv'));
        $filename = $slug . '.csv';
        $headers = ['slug', 'siteId', 'fallbackUrl', 'enabled'];
        $rows = [];
        foreach ($sites as $i => $id) {
            $rows[] = [$slug, $id, 'https://example.org/' . ($mode === 'rollback' ? 0 : $i), $i === 1 && in_array($mode, ['disabled', 'rollback'], true) ? '0' : '1'];
        }
        $rows[] = $rows[0];
        $rows[] = [$slug, 'invalid', 'https://example.org/', '1'];
        $rows[] = [$slug . '-next', $sites[0], 'https://example.org/next', '1'];
        $listener = static function($event) use ($slug, $sites, $mode, $index): void {
            $link = $event->element ?? $event->sender;
            if (!$link instanceof SmartLink || $link->slug !== $slug || $link->propagating) {
                return;
            }
            if ($event->name === SmartLink::EVENT_BEFORE_SAVE && $link->siteId === $sites[1] && in_array($mode, ['veto', 'mixed'], true)) {
                $event->isValid = false;
            }
            if ($link->siteId !== $sites[$index]) {
                return;
            }
            if ($event->name === SmartLink::EVENT_BEFORE_VALIDATE && $mode === 'validation') {
                $link->addError('slug', 'Rejected by extension');
                $event->isValid = false;
            }
            if ($event->name === SmartLink::EVENT_AFTER_PROPAGATE && $mode === 'intervening') {
                Craft::$app->getDb()->onAfterTransaction(static function(): void {
                    Craft::$app->getDb()->transaction(static fn() => Craft::$app->getDb()->createCommand('SELECT 1')->queryScalar());
                });
                throw new \RuntimeException('/private/example');
            }
            if ($event->name === SmartLink::EVENT_AFTER_PROPAGATE && $mode === 'unknown') {
                Craft::$app->getDb()->onAfterTransaction(static fn() => throw new \RuntimeException('/private/example'));
            }
            if ($event->name === match ($mode) {
                'before' => SmartLink::EVENT_BEFORE_SAVE,
                'rollback' => SmartLink::EVENT_AFTER_PROPAGATE,
                'committed', 'mixed', 'disabled' => Elements::EVENT_AFTER_SAVE_ELEMENT,
                default => null,
            }) {
                throw new \RuntimeException('/private/example');
            }
        };
        $events = [
            SmartLink::EVENT_BEFORE_VALIDATE => SmartLink::class,
            SmartLink::EVENT_BEFORE_SAVE => SmartLink::class,
            SmartLink::EVENT_AFTER_PROPAGATE => SmartLink::class,
            Elements::EVENT_AFTER_SAVE_ELEMENT => Elements::class,
        ];
        $user = $app->getUser();
        $identity = $user->getIdentity();
        $request = $app->getRequest();
        $response = $app->getResponse();
        $application = new ImportApplication($app, $user);
        try {
            $user->setIdentity($app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            $app->set('request', ImportApplication::request(['mapping' => $headers]));
            $app->set('response', new Response());
            Craft::$app = \Yii::$app = $application;
            $session = $application->getSession();
            $data = ['headers' => $headers, 'allRows' => $rows, 'filename' => $filename, 'rowCount' => count($rows), 'filesize' => 123];
            $session->set('smartlink-import', $data);
            $controller = new class('import-export', SmartLinkManager::$plugin) extends ImportExportController {
                public function renderTemplate(string $template, array $variables = [], ?string $templateMode = null): Response
                {
                    return Craft::$app->getResponse();
                }
            };
            $controller->actionPreview();
            self::assertSame([6, 4, 1, 1], array_values($session->get('smartlink-preview')['summary']));
            foreach ($events as $name => $class) {
                Event::on($class, $name, $listener);
            }
            $controller->actionImport();
            self::assertFalse($session->has('smartlink-preview'));
            self::assertFalse($session->has('smartlink-import'));
            self::assertTrue(SmartLink::find()->slug($slug . '-next')->siteId($sites[0])->exists());
            foreach ($sites as $i => $id) {
                $link = SmartLink::find()->slug($slug)->siteId($id)->status(null)->one();
                self::assertInstanceOf(SmartLink::class, $link);
                $saved = in_array($i, $persisted, true);
                self::assertSame($rows[$saved ? $i : 0][2], $link->fallbackUrl);
                self::assertSame($saved && $rows[$i][3] === '1', $link->getEnabledForSite());
            }
            $history = (new Query())->from('{{%smartlinkmanager_import_history}}')->where(['filename' => $filename])->one();
            self::assertSame([$imported, 4 - $imported], [(int)$history['imported'], (int)$history['failed']]);
            self::assertStringContainsString("$imported smartlinks imported", $session->get('notice'));
            if ($warning !== '') {
                self::assertStringContainsString($warning, (string)$session->get('error'));
                self::assertStringContainsString($slug . ' (Site ID ' . $sites[$index] . ')', $session->get('error'));
                self::assertStringNotContainsString('/private/', $session->get('error'));
            } else {
                self::assertNull($session->get('error'));
            }
            $session->set('smartlink-import', $data);
            $controller->actionPreview();
            self::assertSame([6, 0, 5, 1], array_values($session->get('smartlink-preview')['summary']));
        } finally {
            foreach ($events as $name => $class) {
                Event::off($class, $name, $listener);
            }
            Craft::$app = \Yii::$app = $app;
            $app->set('request', $request);
            $app->set('response', $response);
            $user->setIdentity($identity);
            Db::delete('{{%smartlinkmanager_import_history}}', ['filename' => $filename]);
            foreach ([$slug, $slug . '-next'] as $key) {
                $link = SmartLink::find()->slug($key)->siteId($sites[0])->status(null)->one();
                if ($link) {
                    $app->getElements()->deleteElement($link, true);
                }
            }
        }
    }
}
