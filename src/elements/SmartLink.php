<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\elements;

use Craft;
use craft\base\Element;
use craft\db\Query;
use craft\elements\actions\Delete;
use craft\elements\actions\Duplicate;
use craft\elements\actions\Restore;
use craft\elements\db\EagerLoadPlan;
use craft\elements\db\ElementQueryInterface;
use craft\elements\User;
use craft\helpers\DateTimeHelper;
use craft\helpers\ElementHelper;
use craft\helpers\Html;
use craft\models\FieldLayout;
use craft\validators\UniqueValidator;
use lindemannrock\base\helpers\ContentSafetyHelper;
use lindemannrock\base\helpers\DateFormatHelper;
use lindemannrock\base\helpers\SlugHandleHelper;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use lindemannrock\smartlinkmanager\elements\actions\SetStatusAction;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkQuery;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkRelationPlan;
use lindemannrock\smartlinkmanager\records\SmartLinkContentRecord;
use lindemannrock\smartlinkmanager\records\SmartLinkRecord;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use WeakMap;
use yii\validators\RequiredValidator;
use yii\validators\UrlValidator;

/**
 * SmartLink element
 *
 * @property-read User|null $author
 * @property-read \craft\elements\Asset|null $image
 * @property-read string $redirectUrl
 * @property-read string $qrCodeUrl
 * @property-read array $analyticsData
 * @property int $clicks
 * @property array|null $metadata
 * @since 1.0.0
 */
class SmartLink extends Element
{
    use LoggingTrait;

    private const DATE_FORMAT_PLUGIN_HANDLE = 'smartlink-manager';

    /** @var WeakMap<ElementQueryInterface, true>|null */
    private static ?WeakMap $interactionColumns = null;

    // Properties
    // =========================================================================


    /**
     * @var string|null Slug
     */
    public ?string $slug = null;

    /**
     * @var string|null Description (translatable)
     */
    public ?string $description = null;

    /**
     * @var string|null iOS URL
     */
    public ?string $iosUrl = null;

    /**
     * @var string|null Android URL
     */
    public ?string $androidUrl = null;

    /**
     * @var string|null Huawei URL
     */
    public ?string $huaweiUrl = null;

    /**
     * @var string|null Amazon URL
     */
    public ?string $amazonUrl = null;

    /**
     * @var string|null Windows URL
     */
    public ?string $windowsUrl = null;

    /**
     * @var string|null Mac URL
     */
    public ?string $macUrl = null;

    /**
     * @var string|null Fallback URL
     */
    public ?string $fallbackUrl = null;

    /**
     * @var int|null Image asset ID
     */
    public ?int $imageId = null;

    /**
     * @var string Image size
     */
    public string $imageSize = 'xl';

    /**
     * @var int|null Author ID
     */
    public ?int $authorId = null;

    /**
     * @var \DateTime|null Post date
     */
    public ?\DateTime $postDate = null;

    /**
     * @var \DateTime|null Expiry date
     */
    public ?\DateTime $dateExpired = null;

    /**
     * @var bool Track analytics
     */
    public bool $trackAnalytics = true;

    /**
     * @var bool Hide title on landing page
     */
    public bool $hideTitle = false;

    /**
     * @var string|null Runtime auto-redirect resolver URL prepared by the redirect controller
     */
    private ?string $autoRedirectScriptUrl = null;

    /**
     * @var bool QR code enabled
     */
    public bool $qrCodeEnabled = true;

    /**
     * @var int QR code size
     */
    public int $qrCodeSize = 256;

    /**
     * @var string|null QR code color
     */
    public ?string $qrCodeColor = null;

    /**
     * @var string|null QR code background color
     */
    public ?string $qrCodeBgColor = null;

    /**
     * @var string|null QR code format override
     */
    public ?string $qrCodeFormat = null;

    /**
     * @var string|null QR code eye color
     */
    public ?string $qrCodeEyeColor = null;

    /**
     * @var int|null QR code logo asset ID (overrides default)
     */
    public ?int $qrLogoId = null;

    /**
     * @var int Total click/hit count (stored in DB column)
     * @since 5.21.0
     */
    public int $hits = 0;

    /**
     * @var array|null Metadata
     */
    private ?array $_metadata = null;

    /**
     * @var User|false|null Cached author (false = looked up but null)
     */
    private User|false|null $_author = null;

    /**
     * @var \craft\elements\Asset|false|null Cached image (false = looked up but null)
     */
    private \craft\elements\Asset|false|null $_image = null;

    // Remember the lookup ID even on a miss. Only eager snapshots reset on clone.
    private ?int $cachedAuthorId = null;
    private ?int $cachedImageId = null;
    private bool $eagerAuthor = false;
    private bool $eagerImage = false;

    /**
     * @inheritdoc
     */
    public function setEagerLoadedElements(string $handle, array $elements, EagerLoadPlan $plan): void
    {
        if (!$plan instanceof SmartLinkRelationPlan) {
            parent::setEagerLoadedElements($handle, $elements, $plan);
            return;
        }

        if ($handle === 'author') {
            $this->eagerAuthor = true;
            $this->cachedAuthorId = $this->authorId;
            $this->_author = $elements[0] ?? false;
        } elseif ($handle === 'image') {
            $this->eagerImage = true;
            $this->cachedImageId = $this->imageId;
            $this->_image = $elements[0] ?? false;
        }
    }

    /**
     * @inheritdoc
     */
    public function __clone()
    {
        parent::__clone();
        if ($this->eagerAuthor) {
            $this->_author = null;
        }
        if ($this->eagerImage) {
            $this->_image = null;
        }
    }

    // Public Methods
    // =========================================================================

    /**
     * Set metadata - handles JSON decoding from database
     */
    public function setMetadata(array|string|null $value): void
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $this->_metadata = is_array($decoded) ? $decoded : null;
        } else {
            $this->_metadata = $value;
        }
    }

    // Magic property getter/setter for metadata

    /**
     * @inheritdoc
     */
    public function __get($name)
    {
        if ($name === 'metadata') {
            return $this->_metadata;
        }
        return parent::__get($name);
    }

    /**
     * @inheritdoc
     */
    public function __set($name, $value)
    {
        if ($name === 'metadata') {
            $this->setMetadata($value);
        } else {
            parent::__set($name, $value);
        }
    }

    // Static Methods
    // =========================================================================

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
    public static function lowerDisplayName(): string
    {
        return SmartLinkManager::$plugin->getSettings()->getLowerDisplayName();
    }

    /**
     * @inheritdoc
     */
    public static function pluralDisplayName(): string
    {
        return SmartLinkManager::$plugin->getSettings()->getPluralDisplayName();
    }

    /**
     * @inheritdoc
     */
    public static function pluralLowerDisplayName(): string
    {
        return SmartLinkManager::$plugin->getSettings()->getPluralLowerDisplayName();
    }

    /**
     * @inheritdoc
     */
    public static function refHandle(): ?string
    {
        return 'smartLink';
    }

    /**
     * @inheritdoc
     */
    public static function trackChanges(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    public static function hasContent(): bool
    {
        return true;
    }
    

    /**
     * @inheritdoc
     */
    public static function hasTitles(): bool
    {
        return true;
    }
    
    /**
     * @inheritdoc
     */
    protected static function defineSupportedSites(): array
    {
        // Smart links are available in all sites
        return Craft::$app->getSites()->getAllSiteIds();
    }

    /**
     * @inheritdoc
     */
    public static function hasUris(): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    public static function isLocalized(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    public static function hasStatuses(): bool
    {
        return true;
    }



    /**
     * @var string Status expired
     */
    public const STATUS_EXPIRED = 'expired';

    /**
     * @var string Status pending
     */
    public const STATUS_PENDING = 'pending';

    /**
     * @inheritdoc
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_ENABLED => Craft::t('smartlink-manager', 'Enabled'),
            self::STATUS_DISABLED => Craft::t('smartlink-manager', 'Disabled'),
            self::STATUS_PENDING => Craft::t('smartlink-manager', 'Pending'),
            self::STATUS_EXPIRED => Craft::t('smartlink-manager', 'Expired'),
        ];
    }

    /**
     * @inheritdoc
     * @return SmartLinkQuery
     */
    public static function find(): ElementQueryInterface
    {
        return new SmartLinkQuery(static::class);
    }

    /**
     * @inheritdoc
     */
    public static function supportedSites(): array
    {
        $settings = SmartLinkManager::getInstance()->getSettings();
        $enabledSiteIds = $settings->getEnabledSiteIds();


        // Return array of site IDs that support this element type
        return array_map(function($siteId) {
            return ['siteId' => $siteId, 'enabledByDefault' => true];
        }, $enabledSiteIds);
    }

    /**
     * @inheritdoc
     */
    protected static function defineSources(?string $context = null): array
    {
        return [
            [
                'key' => '*',
                'label' => Craft::t('smartlink-manager', 'All {pluginName}', [
                    'pluginName' => SmartLinkManager::$plugin->getSettings()->getPluralDisplayName(),
                ]),
                'criteria' => [],
                'defaultSort' => ['postDate', 'desc'],
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    protected static function defineActions(string $source): array
    {
        $actions = [];

        // Set Status
        $actions[] = SetStatusAction::class;

        // Delete
        $actions[] = Craft::$app->elements->createAction([
            'type' => Delete::class,
            'confirmationMessage' => Craft::t('smartlink-manager', 'Are you sure you want to delete the selected smart links?'),
            'successMessage' => Craft::t('smartlink-manager', 'Smart links deleted.'),
        ]);

        // Duplicate
        $actions[] = Duplicate::class;

        // Restore
        $actions[] = Craft::$app->elements->createAction([
            'type' => Restore::class,
            'successMessage' => Craft::t('smartlink-manager', 'Smart links restored.'),
            'partialSuccessMessage' => Craft::t('smartlink-manager', 'Some smart links restored.'),
            'failMessage' => Craft::t('smartlink-manager', 'Smart links not restored.'),
        ]);

        return $actions;
    }

    /**
     * @inheritdoc
     */
    protected static function includeSetStatusAction(): bool
    {
        return true;
    }

    /**
     * @inheritdoc
     */
    protected static function defineSortOptions(): array
    {
        return [
            'title' => Craft::t('smartlink-manager', 'Title'),
            'slug' => Craft::t('smartlink-manager', 'Slug'),
            [
                'label' => Craft::t('smartlink-manager', 'Post Date'),
                'orderBy' => 'smartlinkmanager.postDate',
                'attribute' => 'postDate',
                'defaultDir' => 'desc',
            ],
            [
                'label' => Craft::t('smartlink-manager', 'Expiry Date'),
                'orderBy' => 'smartlinkmanager.dateExpired',
                'attribute' => 'dateExpired',
                'defaultDir' => 'asc',
            ],
            [
                'label' => Craft::t('smartlink-manager', 'Date Created'),
                'orderBy' => 'elements.dateCreated',
                'attribute' => 'dateCreated',
                'defaultDir' => 'desc',
            ],
            [
                'label' => Craft::t('smartlink-manager', 'Date Updated'),
                'orderBy' => 'elements.dateUpdated',
                'attribute' => 'dateUpdated',
                'defaultDir' => 'desc',
            ],
            [
                'label' => Craft::t('smartlink-manager', 'ID'),
                'orderBy' => 'elements.id',
                'attribute' => 'id',
            ],
        ];
    }

    /**
     * @inheritdoc
     */
    protected static function prepElementQueryForTableAttribute(ElementQueryInterface $elementQuery, string $attribute): void
    {
        parent::prepElementQueryForTableAttribute($elementQuery, $attribute);
        if ($attribute === 'clicks' || $attribute === 'analytics') {
            self::$interactionColumns ??= new WeakMap();
            self::$interactionColumns[$elementQuery] = true;
        }
    }

    /**
     * @inheritdoc
     */
    protected static function indexElements(ElementQueryInterface $elementQuery, ?string $sourceKey): array
    {
        $showInteractions = isset(self::$interactionColumns[$elementQuery]);
        unset(self::$interactionColumns[$elementQuery]);

        // Craft has applied the index sort history. Break remaining post date ties
        // (including undated imports) without overriding an explicit ID direction.
        $order = $elementQuery->orderBy;
        if (isset($order['smartlinkmanager.postDate']) && !isset($order['elements.id']) && !isset($order['id']) && !isset($order['score'])) {
            $elementQuery->addOrderBy(['elements.id' => SORT_DESC]);
        }

        $elements = parent::indexElements($elementQuery, $sourceKey);

        // Craft caches index rows after column preparation. Traffic and analytics
        // resets update the shared counter without invalidating those rows.
        if ($showInteractions && $elements && ($elementQuery->queryCacheDuration ?? -1) >= 0) {
            $hits = (new Query())
                ->select(['hits', 'id'])
                ->from(SmartLinkRecord::tableName())
                ->where(['id' => array_column($elements, 'id')])
                ->indexBy('id')
                ->noCache()
                ->column();

            foreach ($elements as $element) {
                if ($element instanceof self && isset($hits[$element->id])) {
                    $element->hits = (int)$hits[$element->id];
                }
            }
        }

        return $elements;
    }

    /**
     * @inheritdoc
     */
    protected static function defineTableAttributes(): array
    {
        return [
            'slug' => ['label' => Craft::t('smartlink-manager', 'Slug')],
            'status' => ['label' => Craft::t('smartlink-manager', 'Status')],
            'postDate' => ['label' => Craft::t('smartlink-manager', 'Post Date')],
            'dateExpired' => ['label' => Craft::t('smartlink-manager', 'Expiry Date')],
            'clicks' => ['label' => Craft::t('smartlink-manager', 'Interactions')],
            'dateCreated' => ['label' => Craft::t('smartlink-manager', 'Date Created')],
            'dateUpdated' => ['label' => Craft::t('smartlink-manager', 'Date Updated')],
        ];
    }

    /**
     * @inheritdoc
     */
    protected static function defineDefaultTableAttributes(string $source): array
    {
        return [
            'slug',
            'status',
            'clicks',
            'postDate',
        ];
    }

    /**
     * @inheritdoc
     */
    protected static function defineSearchableAttributes(): array
    {
        return ['title', 'slug', 'description', 'imageTitle', 'imageFilename'];
    }

    /**
     * @inheritdoc
     */
    public function getSearchKeywords(string $attribute): string
    {
        switch ($attribute) {
            case 'imageTitle':
                $image = $this->getImage();
                return $image?->title ?? '';
            case 'imageFilename':
                $image = $this->getImage();
                return $image?->filename ?? '';
            default:
                return parent::getSearchKeywords($attribute);
        }
    }

    // Public Methods
    // =========================================================================

    /**
     * Get total clicks/hits count
     *
     * @return int
     */
    public function getClicks(): int
    {
        return $this->hits;
    }

    /**
     * Set clicks value.
     *
     * @param int|string $clicks
     */
    public function setClicks(int|string $clicks): void
    {
        $this->hits = (int) $clicks;
    }

    /**
     * Get the author user element
     *
     * @return User|null
     */
    public function getAuthor(): ?User
    {
        $id = $this->authorId;
        if ($this->_author === null || $this->cachedAuthorId !== $id) {
            $this->_author = $id
                ? (User::find()->id($id)->one() ?? false)
                : false;
            $this->cachedAuthorId = $id;
        }

        return $this->_author ?: null;
    }
    
    /**
     * Get the image asset element
     *
     * @return \craft\elements\Asset|null
     */
    public function getImage(): ?\craft\elements\Asset
    {
        $id = $this->imageId;
        if ($this->_image === null || $this->cachedImageId !== $id) {
            $this->_image = $id
                ? (\craft\elements\Asset::find()->id($id)->one() ?? false)
                : false;
            $this->cachedImageId = $id;
        }

        return $this->_image ?: null;
    }

    /**
     * @inheritdoc
     */
    protected function defineAttributes(): array
    {
        return [
            'slug' => null,
            'description' => null,
            'iosUrl' => null,
            'androidUrl' => null,
            'huaweiUrl' => null,
            'amazonUrl' => null,
            'windowsUrl' => null,
            'macUrl' => null,
            'fallbackUrl' => null,
            'imageId' => null,
            'imageSize' => 'xl',
            'authorId' => null,
            'postDate' => null,
            'dateExpired' => null,
            'trackAnalytics' => true,
            'hideTitle' => false,
            'qrCodeEnabled' => true,
            'qrCodeSize' => 256,
            'qrCodeColor' => null,
            'qrCodeBgColor' => null,
            'qrCodeFormat' => null,
            'qrCodeEyeColor' => null,
            'qrLogoId' => null,
            'metadata' => null,
        ];
    }
    
    /**
     * @inheritdoc
     */
    public function safeAttributes(): array
    {
        $attributes = parent::safeAttributes();
        $attributes[] = 'imageId';
        $attributes[] = 'imageSize';
        return $attributes;
    }
    
    /** @var array|null Query projection for this construction only. */
    private ?array $siteContentProjection = null;

    /** @var bool|null Global switch at hydration or last successful propagation. Null during construction. */
    private ?bool $savedEnabled = null;

    /** @var array<int, false>|null Siblings that must be saved off before a global enable can commit. */
    private ?array $pendingSiteDisables = null;

    /**
     * A listener may retain the freshly loaded instance even after a failed save.
     *
     * @internal
     * @since 5.40.0
     */
    public function withStatusChange(callable $change): bool
    {
        $global = $this->enabled;
        $local = $this->getEnabledForSite();
        $scenario = $this->getScenario();
        $dirty = $this->getDirtyAttributes();
        $saved = false;
        try {
            return $saved = $change($this);
        } finally {
            if (!$saved) {
                $this->pendingSiteDisables = null;
                $this->savedEnabled = $this->enabled = $global;
                parent::setEnabledForSite($local);
                $this->setScenario($scenario);
                $this->setDirtyAttributes($dirty, false);
            }
        }
    }

    /**
     * @inheritdoc
     */
    public function __construct($config = [])
    {
        $this->siteContentProjection = $config['_smartLinkContent'] ?? null;
        unset($config['_smartLinkContent']);
        parent::__construct($config);
        $this->savedEnabled = $this->enabled;
    }

    /**
     * @inheritdoc
     */
    public function setEnabledForSite(array|bool $enabledForSite): void
    {
        if ($this->savedEnabled !== null && !$this->enabled) {
            $singleSite = count($this->getSupportedSites()) === 1;
            // Craft normalizes a single-site disable by turning the local flag back on.
            if ($singleSite && is_bool($enabledForSite) && $this->getEnabledForSite()) {
                $this->enabled = $enabledForSite;
                return;
            }

            // Only an explicit request for the current variant can reopen it.
            // New propagation clones have no site settings yet.
            $requested = is_array($enabledForSite) ? ($enabledForSite[$this->siteId] ?? false) : $enabledForSite;
            if (!$singleSite && $this->siteSettingsId && $requested) {
                $this->enabled = true;
            }
        }

        parent::setEnabledForSite($enabledForSite);
    }

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();

        // Set logging handle for LoggingTrait
        $this->setLoggingHandle(SmartLinkManager::$plugin->id);

        // Apply localized values after Craft has initialized the main element.
        $projection = $this->siteContentProjection;
        $this->siteContentProjection = null;
        if ($this->id && $this->siteId && $this->fallbackUrl === null && !$this->getIsRevision()) {
            if ($projection === null || $projection['id'] !== $this->id || $projection['siteId'] !== $this->siteId) {
                $this->loadContent();
            } elseif ($projection['content'] !== null) {
                $this->applySiteContent($projection['content']);
            }
        }

        // Normalize date values
        $this->normalizeDateTime('postDate');
        $this->normalizeDateTime('dateExpired');
    }
    
    
    /**
     * Normalize a date property to DateTime object
     */
    private function normalizeDateTime(string $property): void
    {
        if ($this->$property !== null && !($this->$property instanceof \DateTime)) {
            try {
                $this->$property = DateTimeHelper::toDateTime($this->$property);
            } catch (\Exception) {
                $this->$property = null;
            }
        }
    }
    
    /**
     * Load content for the current site
     */
    public function loadContent(): void
    {
        if (!$this->id || !$this->siteId) {
            return;
        }
        
        // Skip loading from content table if this is a revision
        if ($this->getIsRevision()) {
            return;
        }
        
        $contentRecord = SmartLinkContentRecord::findOne([
            'smartLinkId' => $this->id,
            'siteId' => $this->siteId,
        ]);

        if ($contentRecord) {
            $this->applySiteContent($contentRecord->getAttributes());
        }
    }

    private function applySiteContent(array $content): void
    {
        $this->title = $content['title'];
        $this->description = $content['description'];
        $this->iosUrl = $content['iosUrl'];
        $this->androidUrl = $content['androidUrl'];
        $this->huaweiUrl = $content['huaweiUrl'];
        $this->amazonUrl = $content['amazonUrl'];
        $this->windowsUrl = $content['windowsUrl'];
        $this->macUrl = $content['macUrl'];
        $this->fallbackUrl = $content['fallbackUrl'];
        $this->imageId = $content['imageId'];
        $this->imageSize = $content['imageSize'] ?? 'xl';
    }

    /**
     * @inheritdoc
     */
    public function afterPopulate(): void
    {
        // Load content data for current site
        $this->loadContent();
    }

    /**
     * @inheritdoc
     */
    public static function defineNativeFields(): array
    {
        return [
            'slug',
            'description',
            'iosUrl',
            'androidUrl',
            'huaweiUrl',
            'amazonUrl',
            'windowsUrl',
            'macUrl',
            'fallbackUrl',
            'imageId',
            'imageSize',
            'qrCodeEnabled',
            'qrLogoId',
            'qrSize',
            'qrColor',
            'qrBgColor',
            'qrEyeColor',
            'qrLogoSize',
            'qrMargin',
            'hideTitle',
            'trackAnalytics',
        ];
    }

    /**
     * @inheritdoc
     */
    public function getFieldLayout(): ?FieldLayout
    {
        // Get field layouts from project config
        $fieldLayouts = Craft::$app->getProjectConfig()->get('smartlink-manager.fieldLayouts') ?? [];

        if (!empty($fieldLayouts)) {
            // Get the first (and only) field layout
            $fieldLayoutUid = array_key_first($fieldLayouts);
            $fieldLayout = Craft::$app->getFields()->getLayoutByUid($fieldLayoutUid);
            if ($fieldLayout) {
                return $fieldLayout;
            }
        }

        // Fallback to getting by type (for backwards compatibility)
        return Craft::$app->fields->getLayoutByType(SmartLink::class);
    }

    /**
     * @inheritdoc
     */
    public function canView(User $user): bool
    {
        return $user->can('smartLinkManager:manageLinks');
    }

    /**
     * @inheritdoc
     */
    public function canSave(User $user): bool
    {
        if (!$this->id) {
            return $user->can('smartLinkManager:createLinks');
        }

        return $user->can('smartLinkManager:editLinks') && $this->canEditCurrentSite($user);
    }

    /**
     * @inheritdoc
     */
    public function canDelete(User $user): bool
    {
        return $user->can('smartLinkManager:deleteLinks') && $this->canEditCurrentSite($user);
    }

    /**
     * @inheritdoc
     */
    public function canDuplicate(User $user): bool
    {
        return $user->can('smartLinkManager:createLinks') && $this->canEditCurrentSite($user);
    }

    private function canEditCurrentSite(User $user): bool
    {
        if (!Craft::$app->getIsMultiSite()) {
            return true;
        }

        if (!$this->siteId) {
            return false;
        }

        $site = Craft::$app->getSites()->getSiteById((int)$this->siteId);

        return $site !== null && $user->can('editSite:' . $site->uid);
    }
    
    /**
     * @inheritdoc
     */
    public function canCreateDrafts(User $user): bool
    {
        return false;
    }
    

    /**
     * @inheritdoc
     */
    public function hasRevisions(): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    public static function hasDrafts(): bool
    {
        return false;
    }

    /**
     * @inheritdoc
     */
    protected function previewTargets(): array
    {
        return [
            [
                'label' => Craft::t('smartlink-manager', 'Redirect Page'),
                'url' => $this->getRedirectUrl(),
            ],
        ];
    }

    /**
     * Get the redirect URL for this smart link
     */
    public function getRedirectUrl(): string
    {
        $settings = SmartLinkManager::$plugin->getSettings();
        $slug = ltrim((string) $this->slug, '/');
        $usePrefix = (bool) ($settings->usePrefix ?? true);

        if ($usePrefix) {
            $slugPrefix = trim((string) ($settings->slugPrefix ?? 'go'), '/');
            $slugPrefix = $slugPrefix !== '' ? $slugPrefix : 'go';
            return $settings->buildPublicUrl("{$slugPrefix}/{$slug}", $this->siteId);
        }

        return $settings->buildPublicUrl($slug, $this->siteId);
    }
    
    /**
     * @inheritdoc
     */
    public function getUrl(): ?string
    {
        $status = $this->getStatus();
        
        // Only return URL for enabled/live links
        if ($status !== self::STATUS_ENABLED) {
            return null;
        }
        
        return $this->getRedirectUrl();
    }

    /**
     * Get the QR code URL for this smart link
     */
    public function getQrCodeUrl(array $options = []): string
    {
        $settings = SmartLinkManager::$plugin->getSettings();
        $params = [];
        if (isset($options['download']) && is_scalar($options['download'])) {
            $params['download'] = $options['download'];
        }

        $qrPrefix = trim((string) ($settings->qrPrefix ?? 'qr'), '/');
        $qrPrefix = $qrPrefix !== '' ? $qrPrefix : 'qr';
        $slug = ltrim((string) $this->slug, '/');

        return $settings->buildPublicUrl("{$qrPrefix}/{$slug}", $this->siteId, $params);
    }
    
    /**
     * Get the QR code display page URL for this smart link
     */
    public function getQrCodeDisplayUrl(array $options = []): string
    {
        $settings = SmartLinkManager::$plugin->getSettings();

        $qrPrefix = trim((string) ($settings->qrPrefix ?? 'qr'), '/');
        $qrPrefix = $qrPrefix !== '' ? $qrPrefix : 'qr';
        $slug = ltrim((string) $this->slug, '/');

        return $settings->buildPublicUrl("{$qrPrefix}/{$slug}/view", $this->siteId);
    }

    /**
     * Get QR code as data URI (base64 encoded inline image)
     *
     * @param array $options Optional parameters to override defaults
     * @return string Data URI string
     */
    public function getQrCodeDataUri(array $options = []): string
    {
        // Get settings for fallback values
        $settings = SmartLinkManager::$plugin->getSettings();

        if (!$this->qrCodeEnabled) {
            return '';
        }

        // Get logo ID - use per-link logo or fall back to default
        $logoId = $this->qrLogoId ?: $settings->defaultQrLogoId;

        // Merge per-link settings with options
        $qrOptions = array_merge([
            'size' => $this->qrCodeSize,
            'color' => str_replace('#', '', $this->qrCodeColor ?: $settings->defaultQrColor),
            'bg' => str_replace('#', '', $this->qrCodeBgColor ?: $settings->defaultQrBgColor),
            'eyeColor' => $this->qrCodeEyeColor ? str_replace('#', '', $this->qrCodeEyeColor) : null,
            'format' => $this->qrCodeFormat,
            'errorCorrection' => $settings->defaultQrErrorCorrection,
            'logo' => $logoId,
        ], $options);

        return SmartLinkManager::$plugin->qrCode->generateQrCodeDataUrl($this->getRedirectUrl(), $qrOptions);
    }

    /**
     * Get QR code binary data
     *
     * @param array $options Optional parameters to override defaults
     * @return string Binary image data (PNG or SVG)
     */
    public function getQrCode(array $options = []): string
    {
        // Get settings for fallback values
        $settings = SmartLinkManager::$plugin->getSettings();

        if (!$this->qrCodeEnabled) {
            return '';
        }

        // Get logo ID - use per-link logo or fall back to default
        $logoId = $this->qrLogoId ?: $settings->defaultQrLogoId;

        // Merge per-link settings with options
        $qrOptions = array_merge([
            'size' => $this->qrCodeSize,
            'color' => str_replace('#', '', $this->qrCodeColor ?: $settings->defaultQrColor),
            'bg' => str_replace('#', '', $this->qrCodeBgColor ?: $settings->defaultQrBgColor),
            'eyeColor' => $this->qrCodeEyeColor ? str_replace('#', '', $this->qrCodeEyeColor) : null,
            'format' => $this->qrCodeFormat,
            'errorCorrection' => $settings->defaultQrErrorCorrection,
            'logo' => $logoId,
        ], $options);

        return SmartLinkManager::$plugin->qrCode->generateQrCode($this->getRedirectUrl(), $qrOptions);
    }

    /**
     * Get analytics data for this smart link
     */
    public function getAnalyticsData(array $criteria = []): array
    {
        return SmartLinkManager::$plugin->analytics->getAnalytics($this, $criteria);
    }

    /**
     * Render SEOmatic tracking script for this smart link
     *
     * @param string $eventType Landing-page tracking context; legacy 'qr_scan' display context emits nothing
     * @return \Twig\Markup|null HTML script tag or null if SEOmatic is not enabled
     * @since 1.23.0
     */
    public function renderSeomaticTracking(string $eventType = 'qr_scan'): ?\Twig\Markup
    {
        return SmartLinkManager::$plugin->integration->renderSeomaticTracking($this, $eventType);
    }

    /**
     * Render SEOmatic redirect-page tracking code for this smart link.
     *
     * @return \Twig\Markup|null
     * @since 5.33.0
     */
    public function renderRedirectSeomaticTracking(): ?\Twig\Markup
    {
        return $this->renderSeomaticTracking('redirect');
    }

    /**
     * Retain compatibility with QR display templates without recording a scan.
     * Scans are recorded on QR-tagged landing-page arrivals instead.
     *
     * @return \Twig\Markup|null
     * @since 5.33.0
     */
    public function renderQrSeomaticTracking(): ?\Twig\Markup
    {
        return $this->renderSeomaticTracking('qr_scan');
    }

    /**
     * Render the client-side tracked redirect script for this smart link.
     *
     * @param bool|null $allowDebugOverride Whether ?debug=1 should stop redirects; null limits it to devMode
     * @return \Twig\Markup|null HTML script tag or null if rendering fails
     * @since 5.33.0
     */
    public function renderRedirectScript(?bool $allowDebugOverride = null): ?\Twig\Markup
    {
        if ($this->autoRedirectScriptUrl === null) {
            return null;
        }

        return SmartLinkManager::$plugin->frontend->renderRedirectScript($this->autoRedirectScriptUrl, $allowDebugOverride);
    }

    /**
     * Set the runtime auto-redirect resolver URL used by renderRedirectScript().
     *
     * @param string $autoRedirectUrl Server-side resolver URL
     * @since 5.33.0
     */
    public function setAutoRedirectScriptUrl(string $autoRedirectUrl): void
    {
        $this->autoRedirectScriptUrl = $autoRedirectUrl;
    }

    /**
     * @inheritdoc
     */
    public function getStatus(): ?string
    {
        if (!$this->enabled || !$this->getEnabledForSite()) {
            return self::STATUS_DISABLED;
        }
        
        // Check if expired
        if ($this->dateExpired && $this->dateExpired < new \DateTime()) {
            return self::STATUS_EXPIRED;
        }
        
        // Check if pending (future post date)
        if ($this->postDate && $this->postDate > new \DateTime()) {
            return self::STATUS_PENDING;
        }
        
        return self::STATUS_ENABLED;
    }

    /**
     * @inheritdoc
     */
    protected function cpEditUrl(): ?string
    {
        return sprintf('smartlink-manager/%s', $this->getCanonicalId());
    }
    
    /**
     * @inheritdoc
     */
    protected static function defineIndexUrl(?string $source = null, ?string $siteHandle = null): ?string
    {
        return 'smartlink-manager';
    }
    
    
    
    /**
     * @inheritdoc
     */
    protected function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['title', 'slug', 'fallbackUrl'], RequiredValidator::class];
        $rules[] = [['slug'], 'match', 'pattern' => '/^[a-zA-Z0-9_\-]+$/', 'message' => Craft::t('smartlink-manager', '{attribute} should only contain letters, numbers, underscores, and hyphens.')];
        
        // Handle slug uniqueness
        $rules[] = [
            ['slug'],
            UniqueValidator::class,
            'targetClass' => SmartLinkRecord::class,
            'targetAttribute' => 'slug',
            'comboNotUnique' => Craft::t('yii', '{attribute} "{value}" has already been taken.'),
            'filter' => $this->id ? ['not', ['id' => $this->id]] : null,
            'when' => function($model) {
                // Skip standard unique validation during duplication
                return !($model->duplicateOf && !$model->id);
            },
        ];
        
        $rules[] = [
            ['iosUrl', 'androidUrl', 'huaweiUrl', 'amazonUrl', 'windowsUrl', 'macUrl', 'fallbackUrl'],
            UrlValidator::class,
            'defaultScheme' => 'https',
        ];

        // Reject dangerous HTML/script markup in the free-text fields, so the CP
        // form and CSV import enforce the same rule. Detect-and-reject (not strip):
        // a lone '<' in legitimate text like "price < $5" is not flagged.
        $rules[] = [
            ['title', 'description'],
            function(string $attribute): void {
                if (ContentSafetyHelper::containsMaliciousMarkup((string)$this->$attribute)) {
                    $this->addError($attribute, Craft::t('smartlink-manager', '{attribute} contains markup that is not allowed.', [
                        'attribute' => $this->getAttributeLabel($attribute),
                    ]));
                }
            },
        ];
        $rules[] = [['trackAnalytics', 'qrCodeEnabled'], 'boolean'];
        $rules[] = [['qrCodeSize'], 'integer', 'min' => 100, 'max' => 1000];
        $rules[] = [['qrCodeColor', 'qrCodeBgColor'], 'match', 'pattern' => '/^#[0-9A-F]{6}$/i'];
        $rules[] = [['qrCodeEyeColor'], 'match', 'pattern' => '/^#[0-9A-F]{6}$/i', 'when' => function($model) {
            return !empty($model->qrCodeEyeColor);
        }];
        $rules[] = [['qrCodeFormat'], 'in', 'range' => ['png', 'svg', null], 'allowArray' => false];
        $rules[] = [['imageSize'], 'in', 'range' => ['xl', 'lg', 'md', 'sm'], 'allowArray' => false];

        return $rules;
    }

    /**
     * @inheritdoc
     */
    public function getTableAttributeHtml(string $attribute): string
    {
        switch ($attribute) {
            case 'analytics':
            case 'clicks':
                $count = $this->getClicks();
                return $count > 0 ? number_format($count) : '—';
            
            case 'postDate':
                return $this->renderDateAttributeHtml($this->postDate);

            case 'dateExpired':
                return $this->renderDateAttributeHtml(
                    $this->dateExpired,
                    $this->dateExpired !== null && $this->dateExpired < new \DateTime() ? 'error' : '',
                );

            case 'dateCreated':
                return $this->renderDateAttributeHtml($this->dateCreated);

            case 'dateUpdated':
                return $this->renderDateAttributeHtml($this->dateUpdated);
        }

        return (string)$this->$attribute;
    }

    /**
     * @inheritdoc
     */
    public function beforeValidate(): bool
    {
        $this->slug = SlugHandleHelper::normalizeSlug($this->slug, (string)$this->title);

        // Handle new SmartLinks or duplication
        if (!$this->id) {
            $primarySiteId = Craft::$app->sites->getPrimarySite()->id;
            
            // For new SmartLinks (not duplications), ensure unique slug
            if (!$this->duplicateOf && $this->slug && ($this->siteId === $primarySiteId || !$this->propagating)) {
                $this->slug = SlugHandleHelper::makeUnique(SmartLinkRecord::tableName(), 'slug', $this->slug);
            }
        }
        
        // Craft validates the initiating clone before assigning its ID, regardless of site.
        if ($this->duplicateOf instanceof self && !$this->id) {
            // Ensure duplicateOf has its content loaded
            if (!$this->duplicateOf->fallbackUrl) {
                $this->duplicateOf->loadContent();
            }

            // Copy required fields if not set
            if (!$this->title && $this->duplicateOf->title) {
                $this->title = $this->duplicateOf->title;
            }
            if (!$this->fallbackUrl && $this->duplicateOf->fallbackUrl) {
                $this->fallbackUrl = $this->duplicateOf->fallbackUrl;
            }

            // Copy all URL fields
            if (!$this->iosUrl && $this->duplicateOf->iosUrl) {
                $this->iosUrl = $this->duplicateOf->iosUrl;
            }
            if (!$this->androidUrl && $this->duplicateOf->androidUrl) {
                $this->androidUrl = $this->duplicateOf->androidUrl;
            }
            if (!$this->huaweiUrl && $this->duplicateOf->huaweiUrl) {
                $this->huaweiUrl = $this->duplicateOf->huaweiUrl;
            }
            if (!$this->amazonUrl && $this->duplicateOf->amazonUrl) {
                $this->amazonUrl = $this->duplicateOf->amazonUrl;
            }
            if (!$this->windowsUrl && $this->duplicateOf->windowsUrl) {
                $this->windowsUrl = $this->duplicateOf->windowsUrl;
            }
            if (!$this->macUrl && $this->duplicateOf->macUrl) {
                $this->macUrl = $this->duplicateOf->macUrl;
            }
            if (!$this->description && $this->duplicateOf->description) {
                $this->description = $this->duplicateOf->description;
            }
            if (!$this->imageId && $this->duplicateOf->imageId) {
                $this->imageId = $this->duplicateOf->imageId;
            }
            if (!$this->imageSize && $this->duplicateOf->imageSize) {
                $this->imageSize = $this->duplicateOf->imageSize;
            }

            // Set author and post date
            if (!$this->authorId) {
                $this->authorId = Craft::$app->user->id;
            }
            if (!$this->postDate) {
                $this->postDate = new \DateTime();
            }

            $baseSlug = SlugHandleHelper::normalizeSlug($this->duplicateOf->slug ?: $this->slug, (string)$this->title);
            $this->slug = SlugHandleHelper::makeUnique(SmartLinkRecord::tableName(), 'slug', $baseSlug);
        }

        return parent::beforeValidate();
    }
    
    /**
     * @inheritdoc
     */
    public function beforeSave(bool $isNew): bool
    {
        // Craft clones each localized source separately, but all write the same shared row.
        if ($this->duplicateOf instanceof self && $this->propagatingFrom instanceof self) {
            $this->slug = $this->propagatingFrom->slug;
            if ($this->authorId !== $this->propagatingFrom->authorId) {
                $this->authorId = $this->propagatingFrom->authorId;
                // Reuse the initiating listener's lookup without forcing a cold read.
                $author = $this->propagatingFrom->_author;
                if ($author instanceof User && $author->id === $this->authorId) {
                    $this->_author = $author;
                    $this->cachedAuthorId = $this->authorId;
                }
            }
            $this->postDate = $this->propagatingFrom->postDate;
        }

        // During propagateAll Craft copies a local switch onto a clone before
        // marking it as propagating. Always inherit the source's global switch.
        if ($this->propagatingFrom) {
            $this->enabled = $this->propagatingFrom->enabled;
        }

        // Don't save QR settings that match global defaults - only save custom values
        $settings = SmartLinkManager::$plugin->getSettings();

        // Normalize and compare colors (strip # and check if empty or matches default)
        $normalizeColor = fn($color) => $color ? strtolower(ltrim($color, '#')) : '';

        $thisColor = $normalizeColor($this->qrCodeColor);
        $defaultColor = $normalizeColor($settings->defaultQrColor);

        if (empty($thisColor) || $thisColor === $defaultColor) {
            $this->qrCodeColor = null;
        }

        $thisBgColor = $normalizeColor($this->qrCodeBgColor);
        $defaultBgColor = $normalizeColor($settings->defaultQrBgColor);
        if (empty($thisBgColor) || $thisBgColor === $defaultBgColor) {
            $this->qrCodeBgColor = null;
        }

        $thisEyeColor = $normalizeColor($this->qrCodeEyeColor);
        $defaultEyeColor = $normalizeColor($settings->qrEyeColor);
        if (empty($thisEyeColor) || $thisEyeColor === $defaultEyeColor) {
            $this->qrCodeEyeColor = null;
        }

        if (empty($this->qrLogoId) || $this->qrLogoId === $settings->defaultQrLogoId) {
            $this->qrLogoId = null;
        }

        return parent::beforeSave($isNew);
    }

    /**
     * @inheritdoc
     */
    public function afterSave(bool $isNew): void
    {
        // Skip saving to custom tables if this is a revision
        if (!$this->getIsRevision()) {
            if (!$isNew) {
                $record = SmartLinkRecord::findOne($this->id);

                if (!$record) {
                    throw new \Exception('Invalid smart link ID: ' . $this->id);
                }
            } else {
                $record = new SmartLinkRecord();
                $record->id = $this->id;
            }

            // Save non-translatable fields to main table
            $record->title = $this->title;
            $record->slug = $this->slug;
            $record->authorId = $this->authorId;
            $record->postDate = $this->postDate ? DateTimeHelper::toIso8601($this->postDate) : null;
            $record->dateExpired = $this->dateExpired ? DateTimeHelper::toIso8601($this->dateExpired) : null;
            $record->trackAnalytics = $this->trackAnalytics;
            $record->hideTitle = $this->hideTitle;
            $record->qrCodeEnabled = $this->qrCodeEnabled;
            $record->qrCodeSize = $this->qrCodeSize;
            $record->qrCodeColor = $this->qrCodeColor;
            $record->qrCodeBgColor = $this->qrCodeBgColor;
            $record->qrCodeFormat = $this->qrCodeFormat;
            $record->qrCodeEyeColor = $this->qrCodeEyeColor;
            $record->qrLogoId = $this->qrLogoId;
            $record->metadata = $this->_metadata ? json_encode($this->_metadata) : null;

            $record->save(false);

            // Save translatable fields to content table
            $contentRecord = SmartLinkContentRecord::findOne([
                'smartLinkId' => $this->id,
                'siteId' => $this->siteId,
            ]);

            if (!$contentRecord) {
                $contentRecord = new SmartLinkContentRecord();
                $contentRecord->smartLinkId = $this->id;
                $contentRecord->siteId = $this->siteId;
            }

            $contentRecord->title = $this->title;
            $contentRecord->description = $this->description;
            $contentRecord->iosUrl = $this->iosUrl;
            $contentRecord->androidUrl = $this->androidUrl;
            $contentRecord->huaweiUrl = $this->huaweiUrl;
            $contentRecord->amazonUrl = $this->amazonUrl;
            $contentRecord->windowsUrl = $this->windowsUrl;
            $contentRecord->macUrl = $this->macUrl;
            $contentRecord->fallbackUrl = $this->fallbackUrl;
            $contentRecord->imageId = $this->imageId;
            $contentRecord->imageSize = $this->imageSize;

            // Craft can remember the shared title from initialization instead of this site's title.
            // Compare persisted site values before saving resets the record's dirty state.
            $titleChanged = !$contentRecord->getIsNewRecord() && $contentRecord->isAttributeChanged('title');
            $imageChanged = $contentRecord->isAttributeChanged('imageId', false);
            if (!$contentRecord->save(false)) {
                $this->logError('Failed to save content record', ['errors' => $contentRecord->getErrors()]);
            } elseif (!$isNew && ElementHelper::shouldTrackChanges($this)) {
                if ($titleChanged) {
                    $this->setDirtyAttributes(['title']);
                }

                $imageAttributes = ['imageTitle', 'imageFilename'];
                if ($imageChanged) {
                    $this->setDirtyAttributes($imageAttributes);
                } elseif ($this->propagatingFrom instanceof self) {
                    // Craft copies dirty attributes across sites, but each site owns its image.
                    $inherited = array_intersect($imageAttributes, $this->propagatingFrom->getDirtyAttributes());
                    if ($inherited) {
                        $this->setDirtyAttributes(array_diff($this->getDirtyAttributes(), $inherited), false);
                    }
                }
            }
        }

        if ($this->propagatingFrom instanceof self) {
            if ($this->propagatingFrom->pendingSiteDisables !== null && !$this->getEnabledForSite()) {
                unset($this->propagatingFrom->pendingSiteDisables[$this->siteId]);
            }
        } elseif (!$isNew && $this->enabled && $this->wasGloballyDisabled()) {
            $siblings = array_fill_keys($this->getSupportedSites(), false);
            unset($siblings[$this->siteId]);
            if ($siblings) {
                $this->pendingSiteDisables = $siblings;
                parent::setEnabledForSite([$this->siteId => $this->getEnabledForSite()] + $siblings);
            }
        }

        parent::afterSave($isNew);
    }
    
    private function wasGloballyDisabled(): bool
    {
        // Prefer Craft's comparison with storage. Queue and synchronous resaves
        // skip tracking, and can set the switch on either side of the resaving flag.
        return ElementHelper::shouldTrackChanges($this)
            ? in_array('enabled', $this->getDirtyAttributes(), true)
            : $this->savedEnabled === false;
    }

    /**
     * @inheritdoc
     */
    protected function attributeHtml(string $attribute): string
    {
        // Ensure content is loaded before displaying attributes
        if ($this->id && $this->siteId && $this->fallbackUrl === null) {
            $this->loadContent();
        }
        
        return match ($attribute) {
            'postDate' => $this->renderDateAttributeHtml($this->postDate),
            'dateExpired' => $this->renderDateAttributeHtml(
                $this->dateExpired,
                $this->dateExpired !== null && $this->dateExpired < new \DateTime() ? 'error' : '',
            ),
            'dateCreated' => $this->renderDateAttributeHtml($this->dateCreated),
            'dateUpdated' => $this->renderDateAttributeHtml($this->dateUpdated),
            default => parent::attributeHtml($attribute),
        };
    }

    private function renderDateAttributeHtml(?\DateTime $date, string $class = ''): string
    {
        if ($date === null) {
            return '—';
        }

        $attributes = [
            'title' => DateFormatHelper::formatDatetime($date, pluginHandle: self::DATE_FORMAT_PLUGIN_HANDLE) ?? '',
        ];

        if ($class !== '') {
            $attributes['class'] = $class;
        }

        return Html::tag(
            'span',
            DateFormatHelper::formatDate($date, pluginHandle: self::DATE_FORMAT_PLUGIN_HANDLE) ?? '',
            $attributes,
        );
    }
    
    /**
     * @inheritdoc
     */
    public function afterPropagate(bool $isNew): void
    {
        if ($this->pendingSiteDisables !== null) {
            // Never replay the one-save overrides if this instance is reused.
            parent::setEnabledForSite($this->getEnabledForSite());
            $pending = $this->pendingSiteDisables;
            $this->pendingSiteDisables = null;
            if ($pending) {
                // Craft rolls back and returns false, including for propagate: false.
                throw new \yii\base\InvalidConfigException('Re-enabling a SmartLink requires propagation to all supported sites.');
            }
        }

        parent::afterPropagate($isNew);
        $this->savedEnabled = $this->enabled;
    }

    /**
     * @inheritdoc
     */
    public function beforeDelete(): bool
    {
        if (!parent::beforeDelete()) {
            return false;
        }

        // Delete analytics data
        SmartLinkManager::$plugin->analytics->deleteAnalyticsForLink($this);

        return true;
    }
    
    /**
     * @inheritdoc
     */
    public function afterValidate(): void
    {
        parent::afterValidate();
    }
}
