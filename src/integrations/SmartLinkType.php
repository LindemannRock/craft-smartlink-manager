<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\integrations;

use Craft;
use craft\base\ElementInterface;
use craft\events\ElementEvent;
use craft\fields\Link;
use craft\fields\linktypes\BaseElementLinkType;
use craft\helpers\Cp;
use craft\helpers\Html;
use craft\services\Elements;
use GraphQL\Type\Definition\Type;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\gql\types\SmartLinkType as GqlSmartLinkType;
use lindemannrock\smartlinkmanager\SmartLinkManager;

/**
 * Smart Link Type for Link Field
 *
 * @since 1.0.0
 */
class SmartLinkType extends BaseElementLinkType
{
    /**
     * @var array<int|string, array<int, SmartLink|false>>
     */
    private static array $fetchedElements = [];

    /**
     * @inheritdoc
     */
    public static function displayName(): string
    {
        return SmartLinkManager::$plugin->getSettings()->getDisplayName();
    }

    /**
     * @inheritdoc
     */
    public static function elementType(): string
    {
        return SmartLink::class;
    }

    /**
     * @inheritdoc
     */
    public static function elementGqlType(): Type
    {
        return GqlSmartLinkType::getType();
    }

    /**
     * @inheritdoc
     */
    public function inputHtml(Link $field, ?string $value, string $containerId): string
    {
        $id = sprintf('smartlink%s', mt_rand());

        $request = Craft::$app->getRequest();

        // Get the site ID based on the current context. Skip request-sniffing under
        // console (getIsPost/getQueryParam are web-only) and fall through to current site.
        $siteId = null;

        if (!$request->getIsConsoleRequest()) {
            // Try to get site from POST data (when saving)
            if ($request->getIsPost()) {
                $siteId = $request->getBodyParam('siteId');
            }

            // Try to get site from query param (when editing)
            if (!$siteId) {
                $siteHandle = $request->getQueryParam('site');
                if ($siteHandle) {
                    $site = Craft::$app->sites->getSiteByHandle($siteHandle);
                    if ($site) {
                        $siteId = $site->id;
                    }
                }
            }
        }
        
        // Fall back to current site
        if (!$siteId) {
            $siteId = Craft::$app->sites->currentSite->id;
        }

        // Check if smart links are enabled for this site
        $settings = SmartLinkManager::$plugin->getSettings();
        $enabledSites = $settings->enabledSites ?? [];
        $siteEnabled = empty($enabledSites) || in_array($siteId, $enabledSites, true);

        // Parse the value to get the element
        $smartLink = null;
        if ($value) {
            $matches = [];
            if (preg_match('/^{smartLink:(\d+)(@(\d+))?:url}$/', $value, $matches)) {
                $elementId = $matches[1];
                // Always use current site context (ignore stored siteId)
                $smartLink = SmartLink::find()
                    ->id($elementId)
                    ->siteId($siteId)
                    ->status(null)
                    ->one();
            }
        }

        // Get site for the field, falling back to the current site if the requested
        // site id is stale/deleted (avoids a fatal on the null dereferences below).
        $currentSite = Craft::$app->sites->getSiteById($siteId) ?? Craft::$app->sites->getCurrentSite();

        // If site is not enabled, show warning
        if (!$siteEnabled) {
            $pluginName = SmartLinkManager::$plugin->getSettings()->getFullName();
            return Html::tag('div',
                Html::tag('p', Craft::t('smartlink-manager', '{pluginName} is not enabled for site "{site}". Enable it in plugin settings to use {pluginNameLower} here.', [
                    'pluginName' => $pluginName,
                    'pluginNameLower' => SmartLinkManager::$plugin->getSettings()->getPluralLowerDisplayName(),
                    'site' => $currentSite->name,
                ]), ['class' => 'warning']),
                ['class' => 'field']
            );
        }

        return Cp::elementSelectFieldHtml([
            'id' => $id,
            'name' => 'value',
            'elements' => $smartLink ? [$smartLink] : [],
            'elementType' => SmartLink::class,
            'sources' => $this->sources,
            'criteria' => [
                'status' => 'enabled',
                'siteId' => $currentSite->id,
            ],
            'single' => true,
            'showSiteMenu' => false,
            // Craft replaces the selector criteria wholesale if modalSettings defines its own.
            'modalSettings' => [
                'context' => 'modal',
                'defaultSiteId' => $currentSite->id,
            ],
        ]);
    }

    /**
     * @inheritdoc
     */
    public function renderValue(string $value): string
    {
        $element = $this->element($value);
        if (!$element instanceof SmartLink) {
            return '';
        }

        // Get destination URL for current site
        try {
            return $element->getRedirectUrl();
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * @inheritdoc
     */
    public function linkLabel(string $value): string
    {
        $element = $this->element($value);
        return $element instanceof SmartLink ? $element->title : '';
    }

    /**
     * @inheritdoc
     */
    public function normalizeValue(ElementInterface|string|int $value): string
    {
        if ($value instanceof SmartLink) {
            return sprintf('{smartLink:%s@%s:url}', $value->id, $value->siteId);
        }
        
        if (is_numeric($value)) {
            // If we get a numeric ID, we need to determine the correct site
            $siteId = $this->detectCurrentSiteId();
            return sprintf('{smartLink:%s@%s:url}', $value, $siteId);
        }
        
        return parent::normalizeValue($value);
    }
    
    /**
     * @inheritdoc
     */
    public function value(mixed $element): ?string
    {
        if ($element instanceof SmartLink) {
            return sprintf('{smartLink:%s@%s:url}', $element->id, $element->siteId);
        }
        return null;
    }
    
    /**
     * Detect the current site ID from the request context
     */
    private function detectCurrentSiteId(): int
    {
        $request = Craft::$app->getRequest();

        // Console runs (e.g. craft resave/entries) have no HTTP request context.
        // getIsPost(), getQueryParam(), and other web-only methods would fatal —
        // bail out early and use the current site.
        if ($request->getIsConsoleRequest()) {
            return Craft::$app->getSites()->getCurrentSite()->id;
        }

        // On frontend, always use the current site
        if ($request->getIsSiteRequest()) {
            return Craft::$app->getSites()->getCurrentSite()->id;
        }

        // In CP, try POST data first (when saving)
        if ($request->getIsPost()) {
            $siteId = $request->getBodyParam('siteId');
            if ($siteId) {
                return (int)$siteId;
            }
        }

        // Try query param (CP editing)
        $siteHandle = $request->getQueryParam('site');
        if ($siteHandle && $site = Craft::$app->sites->getSiteByHandle($siteHandle)) {
            return $site->id;
        }

        // Default to current site
        return Craft::$app->getSites()->getCurrentSite()->id;
    }
    
    /**
     * @inheritdoc
     */
    public function validateValue(string $value, ?string &$error = null): bool
    {
        $elementId = $this->referenceId($value);
        if ($elementId === null) {
            $error = Craft::t('smartlink-manager', 'Invalid {pluginName} format.', [
                'pluginName' => SmartLinkManager::$plugin->getSettings()->getLowerDisplayName(),
            ]);
            return false;
        }

        // Use current site context for validation
        $currentSiteId = $this->detectCurrentSiteId();

        $exists = SmartLink::find()
            ->id($elementId)
            ->siteId($currentSiteId)
            ->status(null)
            ->exists();

        if (!$exists) {
            $error = Craft::t('smartlink-manager', '{pluginName} not found.', [
                'pluginName' => SmartLinkManager::$plugin->getSettings()->getDisplayName(),
            ]);
            return false;
        }

        return true;
    }
    
    /**
     * Checks that every serialized SmartLink reference exists on the current site.
     * An empty array passes. Use validateValue() for individual error messages.
     *
     * @param array<array-key, mixed> $values Non-string values fail validation.
     * @since 5.40.0
     */
    public function validateValues(array $values): bool
    {
        if (!$values) {
            return true;
        }

        $ids = [];
        foreach ($values as $value) {
            if (!is_string($value) || ($id = $this->referenceId($value)) === null) {
                return false;
            }

            // Outside Craft's signed integer range, preserve database-specific
            // scalar behavior and the order in which validation stops.
            $id = ltrim($id, '0');
            if ($id === '') {
                return false;
            }
            if ($id > 2147483647) {
                foreach ($values as $reference) {
                    if (!is_string($reference) || !$this->validateValue($reference)) {
                        return false;
                    }
                }
                return true;
            }
            $ids[$id] = $id;
        }

        $siteId = $this->detectCurrentSiteId();
        foreach (array_chunk($ids, 250) as $batch) {
            $found = SmartLink::find()
                ->id($batch)
                ->siteId($siteId)
                ->status(null)
                ->orderBy(null)
                ->ids();
            if (array_diff($batch, $found)) {
                return false;
            }
        }

        return true;
    }

    private function referenceId(string $value): ?string
    {
        return preg_match('/^{smartLink:(\d+)(@(\d+))?:url}$/', $value, $matches) ? $matches[1] : null;
    }

    /**
     * @inheritdoc
     */
    public function isValueEmpty(string $value): bool
    {
        return !$this->element($value);
    }

    /**
     * @inheritdoc
     */
    public function element(?string $value): ?ElementInterface
    {
        if (!$value) {
            return null;
        }

        $matches = [];
        if (!preg_match('/^{smartLink:(\d+)(@(\d+))?:url}$/', $value, $matches)) {
            return null;
        }

        $elementId = $matches[1];

        // Always use CURRENT site context (not the stored siteId)
        // This ensures the smart link adapts to the current site like Entry fields do
        $currentSiteId = $this->detectCurrentSiteId();

        // Check if smart links are enabled for the current site
        $settings = SmartLinkManager::$plugin->getSettings();
        $enabledSites = $settings->enabledSites ?? [];
        $siteEnabled = empty($enabledSites) || in_array($currentSiteId, $enabledSites, true);

        // If site is not enabled, return null (field will be empty)
        if (!$siteEnabled) {
            return null;
        }

        // References may contain leading zeros. Match Craft's numeric ID without
        // casting oversized digit strings to PHP_INT_MAX.
        $cacheId = ltrim($elementId, '0');
        if (isset(self::$fetchedElements[$cacheId][$currentSiteId])) {
            return self::$fetchedElements[$cacheId][$currentSiteId] ?: null;
        }

        self::listenForElementChanges();

        $smartLink = SmartLink::find()
            ->id($elementId)
            ->siteId($currentSiteId)
            ->status(null)
            ->one();

        // If not found for current site, try to find in any enabled site (fallback)
        if (!$smartLink) {
            $smartLink = SmartLink::find()
                ->id($elementId)
                ->siteId('*')
                ->status(null)
                ->one();
        }

        self::$fetchedElements[$cacheId][$currentSiteId] = $smartLink instanceof SmartLink ? $smartLink : false;

        // A lookup inside a transaction can see changes that are later rolled back.
        $db = Craft::$app->getDb();
        if ($db->getTransaction() !== null) {
            $db->onAfterTransaction(static function() use ($cacheId, $currentSiteId): void {
                unset(self::$fetchedElements[$cacheId][$currentSiteId]);
                if (empty(self::$fetchedElements[$cacheId])) {
                    unset(self::$fetchedElements[$cacheId]);
                }
            });
        }

        return $smartLink;
    }

    private static function listenForElementChanges(): void
    {
        static $listening = false;
        if ($listening) {
            return;
        }

        $invalidate = static function(ElementEvent $event): void {
            if ($event->element instanceof SmartLink) {
                // Any requested site may have fallen back to the changed variant.
                unset(self::$fetchedElements[$event->element->id]);
            }
        };
        $elements = Craft::$app->getElements();
        $elements->on(Elements::EVENT_AFTER_SAVE_ELEMENT, $invalidate);
        $elements->on(Elements::EVENT_AFTER_DELETE_ELEMENT, $invalidate);
        $elements->on(Elements::EVENT_AFTER_DELETE_FOR_SITE, $invalidate);
        $elements->on(Elements::EVENT_AFTER_RESTORE_ELEMENT, $invalidate);
        $listening = true;
    }
}
