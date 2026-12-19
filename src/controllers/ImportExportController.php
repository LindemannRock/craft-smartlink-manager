<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 */

namespace lindemannrock\smartlinkmanager\controllers;

use Craft;
use craft\db\Connection;
use craft\helpers\Db;
use craft\helpers\StringHelper;
use craft\web\Controller;
use craft\web\UploadedFile;
use lindemannrock\base\helpers\AssetVolumeHelper;
use lindemannrock\base\helpers\ContentSafetyHelper;
use lindemannrock\base\helpers\CsvImportHelper;
use lindemannrock\base\helpers\DateFormatHelper;
use lindemannrock\base\helpers\ExportHelper;
use lindemannrock\base\helpers\SlugHandleHelper;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\records\ImportHistoryRecord;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use yii\base\Event;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * @since 5.24.0
 */
class ImportExportController extends Controller
{
    use LoggingTrait;

    public function init(): void
    {
        parent::init();
        $this->setLoggingHandle(SmartLinkManager::$plugin->id);
    }

    public function actionIndex(): Response
    {
        $this->requirePermission('smartLinkManager:manageImportExport');

        $canImport = $this->canImport();
        $canExport = $this->canExport();
        $canClearHistory = $this->canClearHistory();

        /** @var ImportHistoryRecord[] $records */
        $records = ImportHistoryRecord::find()
            ->orderBy(['dateCreated' => SORT_DESC])
            ->limit(20)
            ->all();

        // Pre-fetch all users in one query to avoid N+1
        $userIds = array_unique(array_filter(array_map(
            fn($r) => $r->userId,
            $records,
        )));
        $usersById = [];
        if ($userIds) {
            $usersById = \craft\elements\User::find()
                ->id($userIds)
                ->indexBy('id')
                ->all();
        }

        $history = [];
        foreach ($records as $record) {
            $user = $usersById[$record->userId] ?? null;
            $history[] = [
                'formattedDate' => DateFormatHelper::formatDatetime($record->dateCreated),
                'user' => $user?->username ?? Craft::t('smartlink-manager', 'Unknown'),
                'filename' => $record->filename,
                'formattedSize' => $record->filesize
                    ? Craft::$app->getFormatter()->asShortSize($record->filesize, 2)
                    : '-',
                'imported' => (int)$record->imported,
                'failed' => (int)$record->failed,
            ];
        }

        return $this->renderTemplate('smartlink-manager/import-export/index', [
            'canImport' => $canImport,
            'canExport' => $canExport,
            'canClearHistory' => $canClearHistory,
            'importHistory' => $history,
            'importLimits' => [
                'maxRows' => CsvImportHelper::DEFAULT_MAX_ROWS,
                'maxBytes' => CsvImportHelper::DEFAULT_MAX_BYTES,
            ],
        ]);
    }

    public function actionExport(): Response
    {
        $this->requirePostRequest();
        $this->requireExportPermission();

        $rows = [];
        $headers = [
            'slug', 'title', 'description', 'iosUrl', 'androidUrl', 'huaweiUrl', 'amazonUrl', 'windowsUrl', 'macUrl', 'fallbackUrl',
            'imageId', 'imageSize', 'enabled', 'siteId', 'siteHandle', 'trackAnalytics',
            'qrCodeEnabled', 'qrCodeSize', 'qrCodeColor', 'qrCodeBgColor', 'qrCodeEyeColor', 'qrCodeFormat', 'qrLogoId',
            'hideTitle', 'postDate', 'dateExpired',
        ];

        $siteIds = array_values(array_map(
            static fn($site): int => (int)$site->id,
            SmartLinkManager::$plugin->getEnabledSites(),
        ));
        if (empty($siteIds)) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'No smart links to export.'));
            return $this->redirect('smartlink-manager/import-export');
        }

        $smartLinks = SmartLink::find()
            ->siteId($siteIds)
            ->status(null)
            ->orderBy(['elements.dateCreated' => SORT_DESC])
            ->all();
        $sitesById = [];
        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            if (!in_array((int)$site->id, $siteIds, true)) {
                continue;
            }
            $sitesById[$site->id] = $site;
        }

        foreach ($smartLinks as $smartLink) {
            $site = $sitesById[$smartLink->siteId] ?? null;
            $rows[] = [
                'slug' => $smartLink->slug,
                'title' => $smartLink->title,
                'description' => $smartLink->description,
                'iosUrl' => $smartLink->iosUrl,
                'androidUrl' => $smartLink->androidUrl,
                'huaweiUrl' => $smartLink->huaweiUrl,
                'amazonUrl' => $smartLink->amazonUrl,
                'windowsUrl' => $smartLink->windowsUrl,
                'macUrl' => $smartLink->macUrl,
                'fallbackUrl' => $smartLink->fallbackUrl,
                'imageId' => $smartLink->imageId,
                'imageSize' => $smartLink->imageSize,
                'enabled' => $smartLink->enabled && $smartLink->getEnabledForSite() ? '1' : '0',
                'siteId' => $smartLink->siteId,
                'siteHandle' => $site?->handle,
                'trackAnalytics' => $smartLink->trackAnalytics ? '1' : '0',
                'qrCodeEnabled' => $smartLink->qrCodeEnabled ? '1' : '0',
                'qrCodeSize' => $smartLink->qrCodeSize,
                'qrCodeColor' => $smartLink->qrCodeColor,
                'qrCodeBgColor' => $smartLink->qrCodeBgColor,
                'qrCodeEyeColor' => $smartLink->qrCodeEyeColor,
                'qrCodeFormat' => $smartLink->qrCodeFormat,
                'qrLogoId' => $smartLink->qrLogoId,
                'hideTitle' => $smartLink->hideTitle ? '1' : '0',
                'postDate' => $smartLink->postDate,
                'dateExpired' => $smartLink->dateExpired,
            ];
        }

        if (empty($rows)) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'No smart links to export.'));
            return $this->redirect('smartlink-manager/import-export');
        }

        $settings = SmartLinkManager::$plugin->getSettings();
        $filename = ExportHelper::filename($settings, ['export'], 'csv');

        return ExportHelper::dispatchTable($rows, $headers, 'csv', $filename, ['postDate', 'dateExpired']);
    }

    public function actionUpload(): Response
    {
        $this->requirePostRequest();
        $this->requireImportPermission();

        $file = UploadedFile::getInstanceByName('csvFile');
        if (!$file) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Please select a CSV file to upload.'));
            return $this->redirect('smartlink-manager/import-export');
        }

        $delimiter = (string)Craft::$app->getRequest()->getBodyParam('delimiter', 'auto');
        $detectDelimiter = $delimiter === 'auto';
        $delimiter = $detectDelimiter ? null : $delimiter;

        try {
            $parsed = CsvImportHelper::parseUpload($file, [
                'maxRows' => CsvImportHelper::DEFAULT_MAX_ROWS,
                'maxBytes' => CsvImportHelper::DEFAULT_MAX_BYTES,
                'delimiter' => $delimiter,
                'detectDelimiter' => $detectDelimiter,
            ]);

            Craft::$app->getSession()->set('smartlink-import', [
                'headers' => $parsed['headers'],
                'allRows' => $parsed['allRows'],
                'rowCount' => $parsed['rowCount'],
                'filename' => $file->name,
                'filesize' => $file->size,
            ]);

            return $this->redirect('smartlink-manager/import-export/map');
        } catch (\Throwable $e) {
            $this->logError('Failed to parse smartlink CSV', ['error' => $e->getMessage()]);
            $error = Craft::$app->getConfig()->getGeneral()->devMode
                ? $e->getMessage()
                : Craft::t('smartlink-manager', 'An unexpected error occurred.');
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Failed to parse CSV: {error}', ['error' => $error]));
            return $this->redirect('smartlink-manager/import-export');
        }
    }

    public function actionMap(): Response
    {
        $this->requireImportPermission();

        $importData = Craft::$app->getSession()->get('smartlink-import');
        if (!$importData || !isset($importData['allRows'])) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'No import data found. Please upload a CSV file.'));
            return $this->redirect('smartlink-manager/import-export');
        }

        return $this->renderTemplate('smartlink-manager/import-export/map', [
            'headers' => $importData['headers'],
            'previewRows' => array_slice($importData['allRows'], 0, 5),
            'rowCount' => $importData['rowCount'],
        ]);
    }

    public function actionPreview(): Response
    {
        $this->requireImportPermission();

        if (!Craft::$app->getRequest()->getIsPost()) {
            $previewData = Craft::$app->getSession()->get('smartlink-preview');
            if (!$previewData) {
                Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'No preview data found. Please map columns first.'));
                return $this->redirect('smartlink-manager/import-export');
            }
            return $this->renderTemplate('smartlink-manager/import-export/preview', $previewData);
        }

        $importData = Craft::$app->getSession()->get('smartlink-import');
        if (!$importData || !isset($importData['allRows'])) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Import session expired. Please upload the file again.'));
            return $this->redirect('smartlink-manager/import-export');
        }

        $mapping = Craft::$app->getRequest()->getBodyParam('mapping', []);
        $columnMap = [];
        foreach ($mapping as $colIndex => $fieldName) {
            if (!empty($fieldName)) {
                $columnMap[(int)$colIndex] = $fieldName;
            }
        }

        $mappedFields = array_values($columnMap);
        if (!in_array('slug', $mappedFields, true)) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Slug must be mapped.'));
            return $this->redirect('smartlink-manager/import-export/map');
        }

        $validRows = [];
        $duplicateRows = [];
        $errorRows = [];
        $sites = Craft::$app->getSites();
        $defaultSiteId = $sites->getCurrentSite()->id;
        $siteIds = array_column($sites->getAllSites(), 'id', 'id');

        $existingSlugs = (new \craft\db\Query())
            ->select(['slug'])
            ->from('{{%smartlinkmanager}}')
            ->column();
        $existingLookup = array_fill_keys(array_map(static fn($slug) => strtolower((string)$slug), $existingSlugs), true);
        $seenImportRows = [];

        $rowNumber = 1;
        foreach ($importData['allRows'] as $row) {
            $rowNumber++;

            $item = [
                'slug' => '',
                'title' => '',
                'description' => '',
                'iosUrl' => '',
                'androidUrl' => '',
                'huaweiUrl' => '',
                'amazonUrl' => '',
                'windowsUrl' => '',
                'macUrl' => '',
                'fallbackUrl' => '',
                'imageId' => null,
                'imageSize' => 'xl',
                'enabled' => true,
                'siteId' => '',
                'siteHandle' => '',
                'trackAnalytics' => true,
                'qrCodeEnabled' => true,
                'qrCodeSize' => $this->resolveImportQrCodeSize(null),
                'qrCodeColor' => null,
                'qrCodeBgColor' => null,
                'qrCodeEyeColor' => null,
                'qrCodeFormat' => null,
                'qrLogoId' => null,
                'hideTitle' => false,
                'postDate' => null,
                'dateExpired' => null,
            ];

            foreach ($columnMap as $colIndex => $fieldName) {
                if (!isset($row[$colIndex])) {
                    continue;
                }

                $value = trim((string)$row[$colIndex]);
                $value = CsvImportHelper::stripFormulaEscapePrefix($value);

                if (in_array($fieldName, ['enabled', 'trackAnalytics', 'qrCodeEnabled', 'hideTitle'], true)) {
                    $item[$fieldName] = $this->parseBool($value);
                    continue;
                }

                if ($fieldName === 'qrCodeSize') {
                    $item[$fieldName] = $this->resolveImportQrCodeSize($value);
                    continue;
                }

                if (in_array($fieldName, ['imageId', 'qrLogoId'], true)) {
                    $item[$fieldName] = $value === '' ? null : (int)$value;
                    continue;
                }

                if (in_array($fieldName, ['postDate', 'dateExpired'], true)) {
                    $item[$fieldName] = $this->parseDateOrNull($value);
                    continue;
                }

                $item[$fieldName] = $value;
            }

            $item['slug'] = $this->normalizeSlug((string)$item['slug']);
            if ($item['slug'] === '') {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => '-',
                    'fallbackUrl' => $item['fallbackUrl'] ?: '-',
                    'error' => Craft::t('smartlink-manager', 'Missing required field: {field}', [
                        'field' => $this->importFieldLabel('slug'),
                    ]),
                ];
                continue;
            }

            if ($item['title'] === '') {
                $item['title'] = $item['slug'];
            }

            if ($item['fallbackUrl'] === '') {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => $item['slug'],
                    'fallbackUrl' => '-',
                    'error' => Craft::t('smartlink-manager', 'Missing required field: {field}', [
                        'field' => $this->importFieldLabel('fallbackUrl'),
                    ]),
                ];
                continue;
            }

            if (!$this->isValidUrl($item['fallbackUrl'])) {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'error' => Craft::t('smartlink-manager', 'Invalid fallback URL'),
                ];
                continue;
            }

            foreach (['iosUrl', 'androidUrl', 'huaweiUrl', 'amazonUrl', 'windowsUrl', 'macUrl'] as $urlField) {
                if (!empty($item[$urlField]) && !$this->isValidUrl((string)$item[$urlField])) {
                    $errorRows[] = [
                        'rowNumber' => $rowNumber,
                        'slug' => $item['slug'],
                        'fallbackUrl' => $item['fallbackUrl'],
                        'error' => Craft::t('smartlink-manager', 'Invalid URL in field: {field}', [
                            'field' => $this->importFieldLabel($urlField),
                        ]),
                    ];
                    continue 2;
                }
            }

            // Reject dangerous markup in the free-text fields before it reaches storage.
            if (ContentSafetyHelper::containsMaliciousMarkup((string)$item['title'])
                || ContentSafetyHelper::containsMaliciousMarkup((string)$item['description'])) {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'error' => Craft::t('smartlink-manager', 'Disallowed markup in title or description'),
                ];
                continue;
            }

            if (!in_array((string)$item['imageSize'], ['xl', 'lg', 'md', 'sm'], true)) {
                $item['imageSize'] = 'xl';
            }

            if (!in_array((string)$item['qrCodeFormat'], ['', 'png', 'svg'], true)) {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'error' => Craft::t('smartlink-manager', 'QR format must be png or svg'),
                ];
                continue;
            }

            // Match the complete ID as a key so malformed values cannot cast to a real site.
            $resolvedSiteId = match (true) {
                $item['siteHandle'] !== '' => $sites->getSiteByHandle($item['siteHandle'])?->id,
                $item['siteId'] !== '' => $siteIds[ltrim($item['siteId'], '0')] ?? null,
                default => $defaultSiteId,
            };
            if ($resolvedSiteId === null) {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'error' => Craft::t('smartlink-manager', 'Invalid site'),
                ];
                continue;
            }

            if (!empty($item['imageId']) && !Craft::$app->getAssets()->getAssetById((int)$item['imageId'])) {
                $errorRows[] = [
                    'rowNumber' => $rowNumber,
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'error' => Craft::t('smartlink-manager', 'Image asset not found for {field}', [
                        'field' => $this->importFieldLabel('imageId'),
                    ]),
                ];
                continue;
            }

            $slugKey = strtolower((string)$item['slug']);
            if (isset($existingLookup[$slugKey])) {
                $duplicateRows[] = [
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'reason' => Craft::t('smartlink-manager', 'Slug already exists'),
                ];
                continue;
            }

            $importRowKey = $slugKey . '|' . $resolvedSiteId;
            if (isset($seenImportRows[$importRowKey])) {
                $duplicateRows[] = [
                    'slug' => $item['slug'],
                    'fallbackUrl' => $item['fallbackUrl'],
                    'reason' => Craft::t('smartlink-manager', 'Duplicate row for the same {slugField} and {siteField}', [
                        'slugField' => $this->importFieldLabel('slug'),
                        'siteField' => $this->importFieldLabel('site'),
                    ]),
                ];
                continue;
            }

            unset($item['siteHandle']);
            $item['siteId'] = $resolvedSiteId;
            $item['resolvedSiteId'] = $resolvedSiteId;
            $validRows[] = $item;
            $seenImportRows[$importRowKey] = true;
        }

        $summary = [
            'totalRows' => count($importData['allRows']),
            'validRows' => count($validRows),
            'duplicates' => count($duplicateRows),
            'errors' => count($errorRows),
        ];

        $previewData = [
            'validRows' => $validRows,
            'duplicateRows' => $duplicateRows,
            'errorRows' => $errorRows,
            'summary' => $summary,
        ];

        Craft::$app->getSession()->set('smartlink-preview', $previewData);

        return $this->renderTemplate('smartlink-manager/import-export/preview', $previewData);
    }

    public function actionImport(): ?Response
    {
        $this->requirePostRequest();
        $this->requireImportPermission();

        $previewData = Craft::$app->getSession()->get('smartlink-preview');
        $importData = Craft::$app->getSession()->get('smartlink-import');

        if (!$previewData || !$importData) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Import session expired. Please upload the file again.'));
            return $this->redirect('smartlink-manager/import-export');
        }

        $imported = 0;
        $committed = [];
        $uncertain = [];

        $report = static function(string $target, string $outcome) use (&$imported, &$committed, &$uncertain): void {
            if ($outcome === 'committed') {
                $imported++;
                $committed[] = $target;
            } else {
                $uncertain[] = $target;
            }
        };

        /** @var array<string, array<int, array<string, mixed>>> $rowsBySlug */
        $rowsBySlug = [];
        foreach ($previewData['validRows'] as $row) {
            $slug = strtolower((string)($row['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }
            $rowsBySlug[$slug][] = $row;
        }

        foreach ($rowsBySlug as $slug => $slugRows) {
            $siteId = null;
            try {
                $primaryRow = $slugRows[0];
                $siteId = (int)($primaryRow['resolvedSiteId'] ?? $primaryRow['siteId'] ?? Craft::$app->getSites()->getCurrentSite()->id);
                if (!$this->canImportToSite($siteId)) {
                    continue;
                }

                $smartLink = new SmartLink();
                $smartLink->siteId = $siteId;
                $this->applyRowToSmartLink($smartLink, $primaryRow, true);
                // Craft propagates new links to every supported site. Each later row
                // must pass its own permission check and save before it can go live.
                $enabledBySite = array_fill_keys($smartLink->getSupportedSites(), false);
                $enabledBySite[$siteId] = (bool)($primaryRow['enabled'] ?? true);
                $smartLink->setEnabledForSite($enabledBySite);

                if (!$this->saveImportRow($smartLink, $report)) {
                    continue;
                }

                $imported++;

                foreach (array_slice($slugRows, 1) as $siteRow) {
                    $siteId = (int)($siteRow['resolvedSiteId'] ?? $siteRow['siteId'] ?? 0);
                    if ($siteId <= 0) {
                        continue;
                    }

                    if (!$this->canImportToSite($siteId)) {
                        continue;
                    }

                    $siteVariant = SmartLink::find()
                        ->id($smartLink->id)
                        ->siteId($siteId)
                        ->status(null)
                        ->one();

                    if (!$siteVariant) {
                        continue;
                    }

                    $siteVariant->siteId = $siteId;
                    $this->applyRowToSmartLink($siteVariant, $siteRow, false);
                    $siteVariant->setEnabledForSite((bool)($siteRow['enabled'] ?? true));

                    if (!$this->saveImportRow($siteVariant, $report)) {
                        continue;
                    }

                    $imported++;
                }
            } catch (\Throwable $e) {
                $target = $siteId === null ? (string)$slug : "$slug ($siteId)";
                Craft::error("CSV import interrupted for $target: " . $e::class, __METHOD__);
            }
        }

        // Only preview-approved rows enter execution. This includes any remainder
        // of an interrupted group, without counting earlier failures twice.
        $failed = count($previewData['validRows']) - $imported;
        Db::insert('{{%smartlinkmanager_import_history}}', [
            'userId' => Craft::$app->getUser()->getId(),
            'filename' => $importData['filename'] ?? null,
            'filesize' => $importData['filesize'] ?? null,
            'imported' => $imported,
            'failed' => $failed,
            'dateCreated' => Db::prepareDateForDb(new \DateTime()),
            'dateUpdated' => Db::prepareDateForDb(new \DateTime()),
            'uid' => StringHelper::UUID(),
        ]);

        Craft::$app->getSession()->remove('smartlink-import');
        Craft::$app->getSession()->remove('smartlink-preview');

        $pluginName = SmartLinkManager::$plugin->getSettings()->getPluralLowerDisplayName();

        if ($failed > 0) {
            Craft::$app->getSession()->setNotice(Craft::t('smartlink-manager', 'Import completed: {imported} {pluginName} imported, {failed} failed.', [
                'imported' => $imported,
                'pluginName' => $pluginName,
                'failed' => $failed,
            ]));
        } else {
            Craft::$app->getSession()->setNotice(Craft::t('smartlink-manager', 'Import completed: {imported} {pluginName} imported.', [
                'imported' => $imported,
                'pluginName' => $pluginName,
            ]));
        }

        $warnings = [];
        if ($committed) {
            $warnings[] = Craft::t('smartlink-manager', 'Changes were saved, but further processing failed. Check {links} before retrying.', [
                'links' => implode(', ', $committed),
            ]);
        }
        if ($uncertain) {
            $warnings[] = Craft::t('smartlink-manager', 'Could not confirm whether changes were saved. Check {links} before retrying.', [
                'links' => implode(', ', $uncertain),
            ]);
        }
        if ($warnings) {
            Craft::$app->getSession()->setError(implode(' ', $warnings));
        }

        return $this->redirect('smartlink-manager/import-export');
    }

    public function actionClearLogs(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $this->requireClearImportHistoryPermission();

        try {
            Db::delete(ImportHistoryRecord::tableName());
            return $this->asJson(['success' => true]);
        } catch (\Throwable) {
            return $this->asJson(['success' => false, 'error' => Craft::t('smartlink-manager', 'Failed to clear import history.')]);
        }
    }

    /**
     * Observe only the transaction containing this exact row's write. Craft can
     * run callbacks before Yii announces completion, even on a rollback.
     */
    private function saveImportRow(SmartLink $link, callable $report): bool
    {
        $slug = $link->slug;
        $siteId = $link->siteId;
        $outcome = null;
        $success = false;
        $db = Craft::$app->getDb();
        $finish = $this->transactionObserver($outcome);
        $events = [Connection::EVENT_BEGIN_TRANSACTION, Connection::EVENT_COMMIT_TRANSACTION, Connection::EVENT_ROLLBACK_TRANSACTION];
        $written = static function(Event $event) use ($link, $db, $events, $finish, &$outcome): void {
            if ($event->sender !== $link || $outcome !== null) {
                return;
            }
            $outcome = 'uncertain';
            // Releasing a nested savepoint is not a durable commit.
            if ($db->getTransaction()?->getLevel() === 1) {
                $outcome = 'pending';
                foreach ($events as $name) {
                    $db->on($name, $finish, null, false);
                }
            }
        };

        $link->on(SmartLink::EVENT_AFTER_SAVE, $written, null, false);
        try {
            $success = SmartLinkManager::$plugin->smartLinks->saveSmartLink($link);
            return $success;
        } finally {
            $link->off(SmartLink::EVENT_AFTER_SAVE, $written);
            foreach ($events as $name) {
                $db->off($name, $finish);
            }
            // Craft can also convert an InvalidConfigException to false. Preserve
            // that return value and the caller's normal group control flow.
            if (!$success && $outcome !== null) {
                $label = Craft::t('smartlink-manager', 'Site ID');
                $report("$slug ($label $siteId)", $outcome);
            }
        }
    }

    private function transactionObserver(?string &$outcome): \Closure
    {
        return static function(Event $event) use (&$outcome): void {
            if ($outcome !== 'pending') {
                return;
            }
            // A new transaction from a callback cannot prove the original result.
            $outcome = match ($event->name) {
                Connection::EVENT_COMMIT_TRANSACTION => 'committed',
                Connection::EVENT_ROLLBACK_TRANSACTION => null,
                default => 'uncertain',
            };
        };
    }

    private function applyRowToSmartLink(SmartLink $smartLink, array $row, bool $applyGlobalFields): void
    {
        $smartLink->title = (string)($row['title'] ?? $smartLink->title ?? '');
        $smartLink->description = (string)($row['description'] ?? '');
        $smartLink->iosUrl = (string)($row['iosUrl'] ?? '');
        $smartLink->androidUrl = (string)($row['androidUrl'] ?? '');
        $smartLink->huaweiUrl = (string)($row['huaweiUrl'] ?? '');
        $smartLink->amazonUrl = (string)($row['amazonUrl'] ?? '');
        $smartLink->windowsUrl = (string)($row['windowsUrl'] ?? '');
        $smartLink->macUrl = (string)($row['macUrl'] ?? '');
        $smartLink->fallbackUrl = (string)($row['fallbackUrl'] ?? '');
        // Validate the imported image against the configured volume + the importing
        // user's viewAssets permission, rather than trusting the raw asset ID.
        $smartLink->imageId = AssetVolumeHelper::validateAssetId(
            $row['imageId'] ?? null,
            SmartLinkManager::$plugin->getSettings()->imageVolumeUid,
        );
        $smartLink->imageSize = in_array((string)($row['imageSize'] ?? ''), ['xl', 'lg', 'md', 'sm'], true)
            ? (string)$row['imageSize']
            : 'xl';

        if ($applyGlobalFields) {
            $smartLink->slug = (string)($row['slug'] ?? $smartLink->slug);
            $smartLink->trackAnalytics = (bool)($row['trackAnalytics'] ?? true);
            $smartLink->qrCodeEnabled = (bool)($row['qrCodeEnabled'] ?? true);
            $smartLink->qrCodeSize = $this->resolveImportQrCodeSize($row['qrCodeSize'] ?? null);
            $smartLink->qrCodeColor = $this->normalizeHexColor($row['qrCodeColor'] ?? null);
            $smartLink->qrCodeBgColor = $this->normalizeHexColor($row['qrCodeBgColor'] ?? null);
            $smartLink->qrCodeEyeColor = $this->normalizeHexColor($row['qrCodeEyeColor'] ?? null);
            $smartLink->qrCodeFormat = in_array((string)($row['qrCodeFormat'] ?? ''), ['png', 'svg'], true)
                ? (string)$row['qrCodeFormat']
                : null;
            // Validate the imported logo against the configured volume + the
            // importing user's viewAssets permission, rather than trusting the
            // raw asset ID from the CSV row.
            $smartLink->qrLogoId = AssetVolumeHelper::validateAssetId(
                $row['qrLogoId'] ?? null,
                SmartLinkManager::$plugin->getSettings()->qrLogoVolumeUid,
            );
            $smartLink->hideTitle = (bool)($row['hideTitle'] ?? false);
            $smartLink->postDate = $row['postDate'] instanceof \DateTime ? $row['postDate'] : null;
            $smartLink->dateExpired = $row['dateExpired'] instanceof \DateTime ? $row['dateExpired'] : null;
        }
    }

    private function requireImportPermission(): void
    {
        if (!$this->canImport()) {
            throw new ForbiddenHttpException(Craft::t('smartlink-manager', 'User does not have permission to import smart links.'));
        }
    }

    private function requireExportPermission(): void
    {
        if (!$this->canExport()) {
            throw new ForbiddenHttpException(Craft::t('smartlink-manager', 'User does not have permission to export smart links.'));
        }
    }

    private function requireClearImportHistoryPermission(): void
    {
        if (!$this->canClearHistory()) {
            throw new ForbiddenHttpException(Craft::t('smartlink-manager', 'User does not have permission to clear import history.'));
        }
    }

    private function canImport(): bool
    {
        return Craft::$app->getUser()->checkPermission('smartLinkManager:importLinks');
    }

    private function canExport(): bool
    {
        return Craft::$app->getUser()->checkPermission('smartLinkManager:exportLinks');
    }

    private function canClearHistory(): bool
    {
        return Craft::$app->getUser()->checkPermission('smartLinkManager:clearImportHistory');
    }

    private function canImportToSite(int $siteId): bool
    {
        $site = Craft::$app->getSites()->getSiteById($siteId);
        if (!$site) {
            return false;
        }

        if (!SmartLinkManager::$plugin->getSettings()->isSiteEnabled($siteId)) {
            return false;
        }

        return !Craft::$app->getIsMultiSite() || Craft::$app->getUser()->checkPermission('editSite:' . $site->uid);
    }

    private function parseBool(string $value): bool
    {
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'enabled', 'on'], true);
    }

    private function resolveImportQrCodeSize(mixed $value): int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $value = SmartLinkManager::$plugin->getSettings()->defaultQrSize;
        }

        return max(100, min(1000, (int)$value));
    }

    private function normalizeSlug(string $slug): string
    {
        return SlugHandleHelper::normalizeSlug($slug, '');
    }

    private function importFieldLabel(string $field): string
    {
        $labels = [
            'slug' => Craft::t('smartlink-manager', 'Slug'),
            'fallbackUrl' => Craft::t('smartlink-manager', 'Fallback URL'),
            'iosUrl' => Craft::t('smartlink-manager', 'iOS URL'),
            'androidUrl' => Craft::t('smartlink-manager', 'Android URL'),
            'huaweiUrl' => Craft::t('smartlink-manager', 'Huawei URL'),
            'amazonUrl' => Craft::t('smartlink-manager', 'Amazon URL'),
            'windowsUrl' => Craft::t('smartlink-manager', 'Windows URL'),
            'macUrl' => Craft::t('smartlink-manager', 'Mac URL'),
            'imageId' => Craft::t('smartlink-manager', 'Image Asset ID'),
            'site' => Craft::t('smartlink-manager', 'Site'),
        ];

        return $labels[$field] ?? $field;
    }

    private function parseDateOrNull(string $value): ?\DateTime
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            $localDate = DateFormatHelper::toCraftTimezone($value, false);
            if ($localDate === null) {
                return null;
            }

            $utcDate = clone $localDate;
            $utcDate->setTimezone(new \DateTimeZone('UTC'));

            return $utcDate;
        } catch (\Throwable) {
            return null;
        }
    }

    private function isValidUrl(string $value): bool
    {
        // Store and fallback URLs must be absolute http(s) — matching the CP
        // form's UrlValidator. The http(s) allowlist rejects mailto:, ftp:,
        // custom app schemes, and executable schemes (javascript:, data:) in one
        // check; filter_var then validates the rest of the URL structure.
        if ($value === '' || !preg_match('#^https?://#i', $value)) {
            return false;
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    private function normalizeHexColor(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if ($trimmed[0] !== '#') {
            $trimmed = '#' . $trimmed;
        }

        return preg_match('/^#[0-9A-F]{6}$/i', $trimmed) ? strtoupper($trimmed) : null;
    }
}
