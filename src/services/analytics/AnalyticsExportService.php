<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\services\analytics;

use Craft;
use craft\db\Query;
use lindemannrock\base\helpers\GeoHelper;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\SmartLinkManager;

/**
 * Analytics Export Service
 *
 * Export data formatting and analytics deletion.
 *
 * @author    LindemannRock
 * @package   SmartLinkManager
 * @since     5.22.0
 */
class AnalyticsExportService
{
    use AnalyticsQueryTrait;

    /**
     * Get analytics data formatted for export
     *
     * @param int|null $smartLinkId
     * @param string $dateRange
     * @param int|int[]|null $siteId
     * @return array
     */
    public function getExportData(?int $smartLinkId, string $dateRange, int|array|null $siteId = null): array
    {
        $columns = $this->_analyticsColumns();
        $optionalSelect = array_values(array_intersect([
            'isSystemAgent',
            'trafficType',
            'isRobot',
            'botName',
            'botCategory',
            'botProducerName',
        ], $columns));

        $query = (new Query())
            ->from('{{%smartlinkmanager_analytics}}')
            ->select(array_merge([
                'dateCreated',
                'linkId',
                'siteId',
                'metadata',
                'deviceType',
                'deviceBrand',
                'deviceModel',
                'osName',
                'osVersion',
                'browser',
                'browserVersion',
                'browserEngine',
                'country',
                'city',
                'language',
                'referrer',
                'userAgent',
            ], $optionalSelect))
            ->orderBy(['dateCreated' => SORT_DESC]);

        $this->applyDateRangeFilter($query, $dateRange);

        if ($smartLinkId) {
            $query->andWhere(['linkId' => $smartLinkId]);
        }

        if ($siteId !== null) {
            $query->andWhere(['siteId' => $siteId]);
        }

        $results = $query->all();

        $settings = SmartLinkManager::$plugin->getSettings();
        $geoEnabled = $settings->enableGeoDetection ?? true;
        $usePrefix = (bool) ($settings->usePrefix ?? true);
        $slugPrefix = trim((string) ($settings->slugPrefix ?? 'go'), '/');
        $slugPrefix = $slugPrefix !== '' ? $slugPrefix : 'go';

        $linkIds = array_unique(array_column($results, 'linkId'));
        $siteIds = array_unique(array_column($results, 'siteId'));
        $smartLinks = [];
        if (!empty($linkIds)) {
            foreach (SmartLink::find()->id($linkIds)->siteId($siteIds)->status(null)->all() as $link) {
                $smartLinks[self::linkSiteKey((int)$link->id, (int)$link->siteId)] = $link;
            }
        }

        // Pre-fetch all sites keyed by ID (cached by Craft's Sites service)
        $sitesById = [];
        foreach (Craft::$app->getSites()->getAllSites() as $site) {
            $sitesById[$site->id] = $site;
        }

        $exportData = [];
        foreach ($results as $row) {
            $smartLink = $smartLinks[self::linkSiteKey((int)$row['linkId'], (int)$row['siteId'])] ?? null;

            if (!$smartLink) {
                continue;
            }

            $status = $smartLink->getStatus();
            $statusLabel = match ($status) {
                SmartLink::STATUS_ENABLED => 'Active',
                SmartLink::STATUS_DISABLED => 'Disabled',
                SmartLink::STATUS_PENDING => 'Pending',
                SmartLink::STATUS_EXPIRED => 'Expired',
                default => 'Unknown'
            };

            $siteName = '';
            $smartLinkUrl = '';
            if (!empty($row['siteId'])) {
                $site = $sitesById[$row['siteId']] ?? null;
                $siteName = $site ? $site->name : '';
                $path = $usePrefix ? "{$slugPrefix}/{$smartLink->slug}" : $smartLink->slug;
                $smartLinkUrl = $settings->buildPublicUrl($path, (int) $row['siteId']);
            }

            $metadata = AnalyticsMetadata::decode($row['metadata']);
            $sourceValue = $metadata['source'] ?? 'direct';
            $clickTypeValue = $metadata['clickType'] ?? 'redirect';

            $source = match ($sourceValue) {
                'qr' => 'QR',
                'landing' => 'Landing',
                'graphql' => 'GraphQL',
                default => 'Direct'
            };

            $clickType = match ($clickTypeValue) {
                'button' => 'Button',
                default => 'Redirect'
            };

            $platformLabel = '';
            $destinationUrl = '';
            if ($clickTypeValue === 'button') {
                $destinationUrl = $metadata['buttonUrl'] ?? '';
                if (isset($metadata['platform'])) {
                    $platformDisplay = [
                        'ios' => 'iOS',
                        'android' => 'Android',
                        'macos' => 'macOS',
                        'windows' => 'Windows',
                        'linux' => 'Linux',
                        'huawei' => 'Huawei',
                        'amazon' => 'Amazon',
                        'other' => 'Other',
                    ];
                    $platformLabel = $platformDisplay[$metadata['platform']] ?? ucfirst($metadata['platform']);
                }
            } else {
                $destinationUrl = $metadata['redirectUrl'] ?? $metadata['buttonUrl'] ?? '';
            }

            $record = [
                'dateCreated' => $row['dateCreated'],
                'name' => $smartLink->title ?? '',
                'status' => $statusLabel,
                'smartLinkUrl' => $smartLinkUrl,
                'siteName' => $siteName,
                'clickType' => $clickType,
                'platform' => $platformLabel,
                'source' => $source,
                'destinationUrl' => $destinationUrl,
                'referrer' => $row['referrer'] ?? '',
                'deviceType' => $row['deviceType'] ?? '',
                'deviceBrand' => $row['deviceBrand'] ?? '',
                'deviceModel' => $row['deviceModel'] ?? '',
                'osName' => $row['osName'] ?? '',
                'osVersion' => $row['osVersion'] ?? '',
                'browser' => $row['browser'] ?? '',
                'browserVersion' => $row['browserVersion'] ?? '',
                'browserEngine' => $row['browserEngine'] ?? '',
                'language' => $row['language'] ?? '',
                'trafficType' => $row['trafficType'] ?? 'human',
                'isSystemAgent' => !empty($row['isSystemAgent']) ? 'Yes' : 'No',
                'isRobot' => !empty($row['isRobot']) ? 'Yes' : 'No',
                'botName' => $row['botName'] ?? '',
                'botCategory' => $row['botCategory'] ?? '',
                'botProducerName' => $row['botProducerName'] ?? '',
                'userAgent' => $row['userAgent'] ?? '',
            ];

            if ($geoEnabled) {
                $record['country'] = GeoHelper::getCountryName($row['country'] ?? '');
                $record['city'] = $row['city'] ?? '';
            }

            $exportData[] = $record;
        }

        return $exportData;
    }

    private static function linkSiteKey(int $linkId, int $siteId): string
    {
        return $linkId . ':' . $siteId;
    }

    /**
     * Delete analytics data for a smart link
     *
     * @param SmartLink $smartLink
     * @return int Number of records deleted
     */
    public function deleteAnalyticsForLink(SmartLink $smartLink): int
    {
        return Craft::$app->db->createCommand()
            ->delete('{{%smartlinkmanager_analytics}}', ['linkId' => $smartLink->id])
            ->execute();
    }

    /**
     * @return string[]
     */
    private function _analyticsColumns(): array
    {
        return Craft::$app->getDb()->getTableSchema('{{%smartlinkmanager_analytics}}')?->columnNames ?? [];
    }
}
