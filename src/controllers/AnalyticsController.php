<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\controllers;

use Craft;
use craft\web\Controller;
use lindemannrock\base\helpers\DateFormatHelper;
use lindemannrock\base\helpers\DateRangeHelper;
use lindemannrock\base\helpers\ExportHelper;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use yii\web\Response;

/**
 * Analytics Controller
 *
 * @since 1.0.0
 */
class AnalyticsController extends Controller
{
    use LoggingTrait;
    /**
     * @var array<int|string>|bool|int
     */
    protected array|bool|int $allowAnonymous = false;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();
        $this->setLoggingHandle(SmartLinkManager::$plugin->id);
    }

    /**
     * Analytics dashboard
     *
     * @return Response
     */
    public function actionIndex(): Response
    {
        $this->requirePermission('smartLinkManager:viewAnalytics');

        // Check if analytics are globally enabled
        if (!SmartLinkManager::$plugin->getSettings()->enableAnalytics) {
            throw new \yii\web\ForbiddenHttpException(Craft::t('smartlink-manager', 'Analytics are disabled in plugin settings.'));
        }

        $variables = [
            'title' => Craft::t('smartlink-manager', 'Analytics'),
        ];

        // Get date range and site
        $request = Craft::$app->getRequest();
        $dateRange = $request->getParam('dateRange', DateRangeHelper::getDefaultDateRange(SmartLinkManager::$plugin->id));
        $siteId = $request->getParam('siteId');
        $siteId = $siteId ? (int)$siteId : null;
        $resolvedSiteId = $this->_resolveSiteId($siteId);

        $variables['dateRange'] = $dateRange;
        $variables['siteId'] = $siteId;

        // Get enabled sites for site selector (respects enabledSites + user permissions)
        $settings = SmartLinkManager::$plugin->getSettings();
        $variables['sites'] = SmartLinkManager::$plugin->getEnabledSites();

        // Get analytics data (scoped to user's allowed sites)
        $variables['analyticsData'] = $resolvedSiteId === []
            ? self::emptyAnalyticsSummary()
            : SmartLinkManager::$plugin->analytics->getAnalyticsSummary($dateRange, null, $resolvedSiteId);

        // Pass settings to template
        $variables['settings'] = $settings;
        $variables['pluginHandle'] = SmartLinkManager::$plugin->id;

        return $this->renderTemplate('smartlink-manager/analytics/index', $variables);
    }

    /**
     * Get analytics data via AJAX
     *
     * @return Response
     */
    public function actionGetData(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $this->requireLogin();
        $this->requirePermission('smartLinkManager:viewAnalytics');

        // Check if analytics are globally enabled
        if (!SmartLinkManager::$plugin->getSettings()->enableAnalytics) {
            return $this->asJson([
                'success' => false,
                'error' => Craft::t('smartlink-manager', 'Analytics are disabled in plugin settings.'),
            ]);
        }

        $request = Craft::$app->getRequest();
        $smartLinkId = $request->getParam('smartLinkId');
        $dateRange = $request->getParam('dateRange', DateRangeHelper::getDefaultDateRange(SmartLinkManager::$plugin->id));
        $type = $request->getParam('type', 'summary');

        $validTypes = ['summary', 'clicks', 'devices', 'device-types', 'device-brands', 'traffic-types', 'top-agents', 'platforms', 'os-breakdown', 'browsers', 'countries', 'all-countries', 'all-cities', 'languages', 'hourly', 'insights', 'recent-clicks'];
        if (!in_array($type, $validTypes, true)) {
            throw new \yii\web\BadRequestHttpException('Invalid data type.');
        }

        $siteId = $request->getParam('siteId');
        $siteId = $siteId ? (int)$siteId : null;
        $resolvedSiteId = $this->_resolveSiteId($siteId);

        // If requesting data for a specific SmartLink, check if it has analytics enabled
        if ($smartLinkId) {
            $smartLink = \lindemannrock\smartlinkmanager\elements\SmartLink::find()
                ->id($smartLinkId)
                ->status(null)
                ->one();

            if (!$smartLink) {
                return $this->asJson([
                    'success' => false,
                    'error' => Craft::t('smartlink-manager', 'Smart link not found'),
                ]);
            }

            if (!($smartLink->trackAnalytics ?? true)) {
                return $this->asJson([
                    'success' => false,
                    'error' => Craft::t('smartlink-manager', 'Analytics tracking is disabled for this smart link.'),
                ]);
            }
        }

        try {
            if ($resolvedSiteId === []) {
                return $this->asJson([
                    'success' => true,
                    'data' => self::emptyAnalyticsData($type),
                ]);
            }

            $data = match ($type) {
                'clicks' => SmartLinkManager::$plugin->analytics->getClicksData($smartLinkId, $dateRange, $resolvedSiteId),
                'devices' => SmartLinkManager::$plugin->analytics->getDeviceBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'device-types' => SmartLinkManager::$plugin->analytics->getDeviceTypeBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'device-brands' => SmartLinkManager::$plugin->analytics->getDeviceBrandBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'traffic-types' => SmartLinkManager::$plugin->analytics->getTrafficTypeBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'top-agents' => SmartLinkManager::$plugin->analytics->getTopAgents($smartLinkId, $dateRange, 10, $resolvedSiteId),
                'platforms' => SmartLinkManager::$plugin->analytics->getPlatformBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'os-breakdown' => SmartLinkManager::$plugin->analytics->getOsBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'browsers' => SmartLinkManager::$plugin->analytics->getBrowserBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'countries' => SmartLinkManager::$plugin->analytics->getTopCountries($smartLinkId, $dateRange, 15, $resolvedSiteId),
                'all-countries' => SmartLinkManager::$plugin->analytics->getAllCountries($smartLinkId, $dateRange, $resolvedSiteId),
                'all-cities' => SmartLinkManager::$plugin->analytics->getTopCities($smartLinkId, $dateRange, 50, $resolvedSiteId),
                'languages' => SmartLinkManager::$plugin->analytics->getLanguageBreakdown($smartLinkId, $dateRange, $resolvedSiteId),
                'hourly' => SmartLinkManager::$plugin->analytics->getHourlyAnalytics($smartLinkId, $dateRange, $resolvedSiteId),
                'insights' => SmartLinkManager::$plugin->analytics->getInsights($dateRange, $resolvedSiteId),
                'recent-clicks' => $this->_formatRecentClicks(
                    SmartLinkManager::$plugin->analytics->getAllRecentClicks($dateRange, 20, $resolvedSiteId)
                ),
                default => SmartLinkManager::$plugin->analytics->getAnalyticsSummary($dateRange, $smartLinkId, $resolvedSiteId), // 'summary'
            };

            return $this->asJson([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            $context = ['error' => $e->getMessage()];
            if (Craft::$app->getConfig()->getGeneral()->devMode) {
                $context['trace'] = $e->getTraceAsString();
            }
            $this->logError('Analytics getData error', $context);

            return $this->asJson([
                'success' => false,
                'error' => Craft::$app->getConfig()->getGeneral()->devMode
                    ? $e->getMessage()
                    : Craft::t('smartlink-manager', 'An unexpected error occurred.'),
            ]);
        }
    }

    /**
     * Export analytics data
     *
     * Supports CSV, JSON, and Excel formats using ExportHelper.
     *
     * @return Response
     */
    public function actionExport(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission('smartLinkManager:exportAnalytics');

        // Check if analytics are globally enabled
        if (!SmartLinkManager::$plugin->getSettings()->enableAnalytics) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Analytics are disabled in plugin settings.'));
            return $this->redirect('smartlink-manager');
        }

        $request = Craft::$app->getRequest();
        $smartLinkId = $request->getBodyParam('smartLinkId');
        // Accept both 'range' and 'dateRange' parameter names
        $dateRange = $request->getBodyParam('range') ?? $request->getBodyParam('dateRange', DateRangeHelper::getDefaultDateRange(SmartLinkManager::$plugin->id));
        $format = $request->getBodyParam('format', 'csv');
        $siteId = $request->getBodyParam('siteId');
        $siteId = $siteId ? (int)$siteId : null;
        $resolvedSiteId = $this->_resolveSiteId($siteId);

        if (!ExportHelper::isFormatEnabled($format, SmartLinkManager::$plugin->id)) {
            throw new \yii\web\BadRequestHttpException("Export format '{$format}' is not enabled.");
        }

        // If exporting for a specific SmartLink, check if it has analytics enabled
        if ($smartLinkId) {
            $smartLink = \lindemannrock\smartlinkmanager\elements\SmartLink::find()
                ->id($smartLinkId)
                ->status(null)
                ->one();

            if (!$smartLink) {
                Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Smart link not found'));
                return $this->redirect('smartlink-manager');
            }

            if (!($smartLink->trackAnalytics ?? true)) {
                Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Analytics tracking is disabled for this smart link.'));
                return $this->redirect('smartlink-manager/smartlinks/' . $smartLinkId);
            }
        }

        // Get export data (scoped to user's allowed sites)
        $exportData = $resolvedSiteId === []
            ? []
            : SmartLinkManager::$plugin->analytics->getExportData(
                $smartLinkId ? (int)$smartLinkId : null,
                $dateRange,
                $resolvedSiteId
            );

        // Check for empty data
        if (empty($exportData)) {
            Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'No analytics data to export.'));
            $encodedDateRange = urlencode((string)$dateRange);
            if ($smartLinkId) {
                return $this->redirect('smartlink-manager/smartlinks/' . $smartLinkId . '?range=' . $encodedDateRange);
            }
            return $this->redirect('smartlink-manager/analytics?dateRange=' . $encodedDateRange);
        }

        $settings = SmartLinkManager::$plugin->getSettings();
        $geoEnabled = $settings->enableGeoDetection ?? true;

        // Build filename parts
        $dateRangeLabel = $dateRange === 'all' ? 'alltime' : $dateRange;
        $filenameParts = ['analytics'];

        // Add slug to filename if specific smart link
        if ($smartLinkId) {
            $smartLink = \lindemannrock\smartlinkmanager\elements\SmartLink::find()
                ->id($smartLinkId)
                ->one();
            if ($smartLink) {
                $filenameParts[] = $smartLink->slug;
            }
        }

        // Add site to filename if filtered
        if ($siteId) {
            $site = Craft::$app->getSites()->getSiteById($siteId);
            if ($site) {
                $filenameParts[] = $site->name;
            }
        }

        $filenameParts[] = $dateRangeLabel;

        // Build headers for CSV/Excel
        $headers = [
            'dateCreated' => Craft::t('smartlink-manager', 'Date/Time'),
            'name' => Craft::t('smartlink-manager', 'Name'),
            'status' => Craft::t('smartlink-manager', 'Status'),
            'smartLinkUrl' => Craft::t('smartlink-manager', 'Smart Link URL'),
            'siteName' => Craft::t('smartlink-manager', 'Site'),
            'clickType' => Craft::t('smartlink-manager', 'Type'),
            'platform' => Craft::t('smartlink-manager', 'Button'),
            'source' => Craft::t('smartlink-manager', 'Source'),
            'destinationUrl' => Craft::t('smartlink-manager', 'Destination URL'),
            'referrer' => Craft::t('smartlink-manager', 'Referrer'),
            'deviceType' => Craft::t('smartlink-manager', 'Device Type'),
            'deviceBrand' => Craft::t('smartlink-manager', 'Device Brand'),
            'deviceModel' => Craft::t('smartlink-manager', 'Device Model'),
            'osName' => Craft::t('smartlink-manager', 'OS'),
            'osVersion' => Craft::t('smartlink-manager', 'OS Version'),
            'browser' => Craft::t('smartlink-manager', 'Browser'),
            'browserVersion' => Craft::t('smartlink-manager', 'Browser Version'),
            'browserEngine' => Craft::t('smartlink-manager', 'Browser Engine'),
            'language' => Craft::t('smartlink-manager', 'Detected Language'),
            'trafficType' => Craft::t('smartlink-manager', 'Traffic Type'),
            'isSystemAgent' => Craft::t('smartlink-manager', 'System Agent'),
            'isRobot' => Craft::t('smartlink-manager', 'Is Bot'),
            'botName' => Craft::t('smartlink-manager', 'Bot Name'),
            'botCategory' => Craft::t('smartlink-manager', 'Bot Category'),
            'botProducerName' => Craft::t('smartlink-manager', 'Bot Producer'),
            'userAgent' => Craft::t('smartlink-manager', 'User Agent'),
        ];

        // Add geo headers if enabled
        if ($geoEnabled) {
            $headers['country'] = Craft::t('smartlink-manager', 'Country');
            $headers['city'] = Craft::t('smartlink-manager', 'City');
        }

        // Date columns for formatting
        $dateColumns = ['dateCreated'];

        // Export based on format
        $extension = ExportHelper::extensionForFormat($format);
        $filename = ExportHelper::filename($settings, $filenameParts, $extension);

        return ExportHelper::dispatchTable(
            rows: $exportData,
            headers: $headers,
            format: $format,
            filename: $filename,
            dateColumns: $dateColumns,
            excelOptions: [
                'literalStrings' => true,
                'sheetTitle' => Craft::t('smartlink-manager', 'Analytics'),
            ],
        );
    }

    /**
     * Get site IDs the current user is allowed to view analytics for
     *
     * Returns the intersection of plugin-enabled sites and user-editable sites.
     *
     * @return int[]
     */
    private function _getAllowedSiteIds(): array
    {
        return array_map(
            fn($site) => $site->id,
            SmartLinkManager::$plugin->getEnabledSites()
        );
    }

    /**
     * @return array<string, mixed>
     */
    private static function emptyAnalyticsSummary(): array
    {
        return [
            'totalClicks' => 0,
            'uniqueVisitors' => 0,
            'activeLinks' => 0,
            'totalLinks' => 0,
            'linksUsed' => 0,
            'linksUsedPercentage' => 0,
            'topLinks' => [],
        ];
    }

    /**
     * @return array<string, mixed>|list<array<string, mixed>>
     */
    private static function emptyAnalyticsData(string $type): array
    {
        return match ($type) {
            'clicks', 'devices', 'platforms' => ['labels' => [], 'values' => []],
            'device-types' => [
                'labels' => [],
                'values' => [],
                'categories' => ['mobile' => 0, 'desktop' => 0, 'other' => 0, 'unknown' => 0],
                'categoryPercentages' => ['mobile' => 0, 'desktop' => 0, 'other' => 0, 'unknown' => 0],
                'totalClicks' => 0,
            ],
            'device-brands', 'os-breakdown', 'browsers' => [
                'labels' => [],
                'values' => [],
                'percentages' => [],
                'totalClicks' => 0,
            ],
            'traffic-types' => ['labels' => [], 'types' => [], 'values' => []],
            'hourly' => [
                'data' => array_fill(0, 24, 0),
                'peakHour' => 0,
                'peakHourFormatted' => DateFormatHelper::formatTime('00:00:00', 'cascade', false, false, SmartLinkManager::$plugin->id) ?? '00:00',
            ],
            'insights' => ['cityMobileUsage' => [], 'browserByCountry' => [], 'brandsByCountry' => []],
            'top-agents', 'countries', 'all-countries', 'all-cities', 'languages', 'recent-clicks' => [],
            default => self::emptyAnalyticsSummary(),
        };
    }

    /**
     * Resolve site ID parameter for analytics queries
     *
     * If a specific site ID is provided and the user has access, returns that int.
     * Otherwise returns the array of all allowed site IDs to scope the query.
     *
     * @param int|null $siteId
     * @return int|int[]
     */
    private function _resolveSiteId(?int $siteId): int|array
    {
        $allowedSiteIds = $this->_getAllowedSiteIds();

        if ($siteId !== null && in_array($siteId, $allowedSiteIds, true)) {
            return $siteId;
        }

        return $allowedSiteIds;
    }

    /**
     * Format recent clicks for AJAX response with server-side date/time formatting
     *
     * @param array $clicks Raw clicks from getAllRecentClicks()
     * @return array Formatted clicks with dateFormatted/timeFormatted strings
     */
    private function _formatRecentClicks(array $clicks): array
    {
        $settings = SmartLinkManager::$plugin->getSettings();
        $geoEnabled = $settings->enableGeoDetection ?? true;

        $platformLabels = [
            'ios' => 'iOS',
            'android' => 'Android',
            'macos' => 'macOS',
            'windows' => 'Windows',
            'linux' => 'Linux',
            'huawei' => 'Huawei',
            'amazon' => 'Amazon',
            'other' => 'Other',
        ];

        $formatted = [];
        foreach ($clicks as $click) {
            $dateFormatted = '';
            $timeFormatted = '';
            if (!empty($click['dateCreated'])) {
                // dateCreated is already converted to local timezone by getAllRecentClicks()
                $dateFormatted = DateFormatHelper::formatDate($click['dateCreated'], 'cascade', true, false) ?? '';
                $timeFormatted = DateFormatHelper::formatTime($click['dateCreated'], 'cascade', null, false) ?? '';
            }

            $platformLabel = '';
            if (($click['clickType'] ?? '') === 'button' && !empty($click['platform'])) {
                $platformLabel = $platformLabels[$click['platform']] ?? ucfirst($click['platform']);
            }

            $sourceLabel = match ($click['source'] ?? 'direct') {
                'qr' => Craft::t('smartlink-manager', 'QR'),
                'landing' => Craft::t('smartlink-manager', 'Landing'),
                'graphql' => Craft::t('smartlink-manager', 'GraphQL'),
                default => Craft::t('smartlink-manager', 'Direct'),
            };

            $clickTypeLabel = ($click['clickType'] ?? 'redirect') === 'button'
                ? Craft::t('smartlink-manager', 'Button')
                : Craft::t('smartlink-manager', 'Redirect');

            $location = '';
            if ($geoEnabled) {
                if (!empty($click['city']) && !empty($click['country'])) {
                    $location = $click['city'] . ', ' . $click['country'];
                } elseif (!empty($click['country'])) {
                    $location = $click['country'];
                }
            }

            $formatted[] = [
                'dateFormatted' => $dateFormatted,
                'timeFormatted' => $timeFormatted,
                'linkId' => $click['linkId'] ?? '',
                'smartLinkTitle' => $click['smartLinkTitle'] ?? '',
                'siteName' => $click['siteName'] ?? '',
                'clickTypeLabel' => $clickTypeLabel,
                'platformLabel' => $platformLabel,
                'sourceLabel' => $sourceLabel,
                'destinationUrl' => $click['destinationUrl'] ?? '',
                'deviceType' => !empty($click['deviceType']) ? ucfirst($click['deviceType']) : '',
                'browser' => $click['browser'] ?? '',
                'osName' => $click['osName'] ?? '',
                'trafficType' => $click['trafficType'] ?? 'human',
                'botName' => $click['botName'] ?? null,
                'botCategory' => $click['botCategory'] ?? null,
                'botProducerName' => $click['botProducerName'] ?? null,
                'location' => $location,
                'geoEnabled' => $geoEnabled,
            ];
        }

        return $formatted;
    }
}
