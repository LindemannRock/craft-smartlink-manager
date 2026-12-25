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
use craft\web\Request;
use craft\web\Response;
use lindemannrock\smartlinkmanager\controllers\AnalyticsController;
use lindemannrock\smartlinkmanager\records\AnalyticsRecord;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use lindemannrock\smartlinkmanager\tests\TestCase;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

/**
 * @since 5.40.0
 */
final class AnalyticsWorkbookTest extends TestCase
{
    public function testLinkAndVersionTextSurvivesDownload(): void
    {
        $this->actingAs(new \craft\elements\User(['admin' => true]));
        $link = $this->seedSmartLink(['title' => '1E5']);
        $record = new AnalyticsRecord();
        $record->linkId = $link->id;
        $record->siteId = $link->siteId;
        $record->browserVersion = '123.0';
        $record->osVersion = '12.00';
        $record->metadata = json_encode(['redirectUrl' => $link->fallbackUrl], JSON_THROW_ON_ERROR);
        self::assertTrue($record->save(false));
        try {
            $rows = $this->download(
                ['smartLinkId' => $link->id],
                static fn() => (new AnalyticsController('analytics', SmartLinkManager::$plugin))->actionExport(),
            );
            self::assertCount(2, $rows);
            self::assertSame('1E5', $rows[1][1]);
            self::assertSame($link->fallbackUrl, $rows[1][8]);
            self::assertSame('12.00', $rows[1][14]);
            self::assertSame('123.0', $rows[1][16]);
        } finally {
            $record->delete();
        }
    }

    private function download(array $params, callable $action): array
    {
        $app = Craft::$app;
        $request = $app->getRequest();
        $response = $app->getResponse();
        $post = new class() extends Request {
            public function getIsPost(): bool
            {
                return true;
            }
        };
        $post->setBodyParams($params + ['format' => 'xlsx', 'dateRange' => 'all']);
        try {
            $app->set('request', $post);
            $app->set('response', new Response());
            $bytes = $action()->content;
        } finally {
            $app->set('request', $request);
            $app->set('response', $response);
        }

        $path = $this->createTrackedTempDirectory('workbook-') . '/export.xlsx';
        self::assertSame(strlen($bytes), file_put_contents($path, $bytes));
        $book = (new Xlsx())->load($path);
        try {
            return $book->getActiveSheet()->toArray(null, false, false);
        } finally {
            $book->disconnectWorksheets();
        }
    }
}
