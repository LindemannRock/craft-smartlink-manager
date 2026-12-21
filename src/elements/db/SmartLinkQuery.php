<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\elements\db;

use Craft;
use craft\base\ElementInterface;
use craft\db\Query;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\records\SmartLinkContentRecord;

/**
 * SmartLinkQuery represents a SELECT SQL statement for smart links.
 *
 * @method SmartLink[]|array all($db = null)
 * @method SmartLink|array|null one($db = null)
 * @method SmartLink|array|null nth(int $n, ?Connection $db = null)
 * @since 1.0.0
 */
class SmartLinkQuery extends ElementQuery
{
    private const CONTENT_COLUMNS = [
        'smartLinkId', 'siteId', 'title', 'description', 'iosUrl', 'androidUrl', 'huaweiUrl',
        'amazonUrl', 'windowsUrl', 'macUrl', 'fallbackUrl', 'imageId', 'imageSize',
    ];

    private bool $selectContent = false;

    /** @var array<int, array<int, bool>> IDs by site awaiting Craft eager or partial hydration. */
    private array $pendingIds = [];

    /** @var array<int, array<int, array>> Localized rows for the current result only. */
    private array $contentRows = [];

    // Store slug in custom property to prevent Craft from adding elements_sites.slug filter
    /**
     * @var mixed|null Smart link slug filter stored separately from the base query
     */
    private mixed $_smartLinkSlug = null;

    /**
     * @var mixed|null Whether to filter by analytics tracking state
     * @since 5.0.0
     */
    public mixed $trackAnalytics = null;

    /**
     * @var mixed|null Whether to filter by QR code enabled state
     * @since 5.0.0
     */
    public mixed $qrCodeEnabled = null;

    /**
     * @var int|null Field ID for relational queries
     * @since 5.0.0
     */
    public ?int $fieldId = null;

    /**
     * @var int|null Owner element ID for relational queries
     * @since 5.0.0
     */
    public ?int $ownerId = null;

    /**
     * @var bool Whether populated elements should expose synthetic public URLs through `uri`.
     * @since 5.31.0
     */
    public bool $withSyntheticUris = false;

    /**
     * Narrows the query results based on the smart links' slugs.
     *
     * NOTE: We store slug in a private property to prevent Craft from
     * adding elements_sites.slug to the query. SmartLinks store slug in
     * the smartlinks table, not elements_sites.
     */
    public function slug($value): static
    {
        $this->_smartLinkSlug = $value;
        // DON'T set $this->slug or call parent - prevents elements_sites.slug filter
        return $this;
    }


    /**
     * Narrows the query results based on whether the smart links track analytics.
     */
    public function trackAnalytics($value = true): static
    {
        $this->trackAnalytics = $value;
        return $this;
    }

    /**
     * Narrows the query results based on whether the smart links have QR codes enabled.
     */
    public function qrCodeEnabled($value = true): static
    {
        $this->qrCodeEnabled = $value;
        return $this;
    }

    /**
     * Sets whether populated elements should expose synthetic public URLs through `uri`.
     *
     * @since 5.31.0
     */
    public function withSyntheticUris(bool $value = true): static
    {
        $this->withSyntheticUris = $value;
        return $this;
    }

    /**
     * @inheritdoc
     */
    public function all($db = null): array
    {
        $this->selectContent = !$this->asArray;
        try {
            return parent::all($db);
        } finally {
            $this->selectContent = false;
        }
    }

    /**
     * @inheritdoc
     */
    public function one($db = null): mixed
    {
        $this->selectContent = !$this->asArray;
        try {
            return parent::one($db);
        } finally {
            $this->selectContent = false;
        }
    }

    /**
     * In an existing MySQL snapshot even one() can read an older destination.
     * Use the same single-link projection with a current read on the writer.
     *
     * @internal
     * @since 5.40.0
     */
    public function oneForUpdate(): ?SmartLink
    {
        $db = Craft::$app->getDb();
        $this->selectContent = true;
        try {
            $command = $this->createCommand($db);
            $row = $db->createCommand($command->getSql() . ' FOR UPDATE', $command->params)
                ->noCache()->queryOne();
            if (!$row || !isset($row['_sl_smartLinkId'])) {
                return null;
            }
            $link = $this->populate([$row])[0] ?? null;
            return $link instanceof SmartLink ? $link : null;
        } finally {
            $this->selectContent = false;
        }
    }

    /**
     * @inheritdoc
     */
    public function populate($rows): array
    {
        $this->pendingIds = $this->contentRows = [];

        // Craft fetches raw arrays first for eager loading. Defer the batch
        // until createElement() so plain array results never read content.
        if ($rows && !array_key_exists('_sl_smartLinkId', reset($rows))) {
            foreach ($rows as $row) {
                if (is_numeric($row['id'] ?? null) && !isset($row['fallbackUrl']) && empty($row['revisionId'])) {
                    $siteId = $row['siteId'] ?? Craft::$app->getSites()->getPrimarySite()->id;
                    if (is_numeric($siteId)) {
                        $this->pendingIds[(int)$siteId][(int)$row['id']] = true;
                    }
                }
            }
        }

        return parent::populate($rows);
    }

    /**
     * @inheritdoc
     */
    public function createElement(array $row): ElementInterface
    {
        $id = (int)($row['id'] ?? 0);
        $siteId = (int)($row['siteId'] ?? Craft::$app->getSites()->getPrimarySite()->id);
        if (array_key_exists('_sl_smartLinkId', $row)) {
            $content = [];
            foreach (self::CONTENT_COLUMNS as $column) {
                $content[$column] = $row['_sl_' . $column];
                unset($row['_sl_' . $column]);
            }
            $content = $content['smartLinkId'] === null ? null : $content;
        } elseif (isset($this->pendingIds[$siteId][$id])) {
            if (!isset($this->contentRows[$siteId])) {
                $this->contentRows[$siteId] = (new Query())
                    ->select(self::CONTENT_COLUMNS)
                    ->from(SmartLinkContentRecord::tableName())
                    ->where(['siteId' => $siteId, 'smartLinkId' => array_keys($this->pendingIds[$siteId])])
                    ->indexBy('smartLinkId')
                    ->all();
            }
            $content = $this->contentRows[$siteId][$id] ?? null;
            unset($this->pendingIds[$siteId][$id], $this->contentRows[$siteId][$id]);
        } else {
            return parent::createElement($row);
        }

        $row['_smartLinkContent'] = compact('id', 'siteId', 'content');

        return parent::createElement($row);
    }

    /**
     * @inheritdoc
     */
    public function afterPopulate(array $elements): array
    {
        $elements = parent::afterPopulate($elements);

        if (!$this->withSyntheticUris) {
            return $elements;
        }

        foreach ($elements as $element) {
            if ($element instanceof SmartLink) {
                $element->uri = $element->getUrl();
            }
        }

        return $elements;
    }

    /**
     * @inheritdoc
     */
    protected function statusCondition(string $status): mixed
    {
        // Always consider "now" to be the current time @ 59 seconds into the minute.
        // This makes smart link queries more cacheable, since they only change once every
        // minute, while not excluding smart links published in the past minute.
        $now = new \DateTime();
        $now->setTime((int)$now->format('H'), (int)$now->format('i'), 59);
        $currentTimeDb = Db::prepareDateForDb($now);

        return match ($status) {
            SmartLink::STATUS_ENABLED => [
                'and',
                ['elements.enabled' => true, 'elements_sites.enabled' => true],
                ['or', ['smartlinkmanager.postDate' => null], ['<=', 'smartlinkmanager.postDate', $currentTimeDb]],
                ['or', ['smartlinkmanager.dateExpired' => null], ['>', 'smartlinkmanager.dateExpired', $currentTimeDb]],
            ],
            SmartLink::STATUS_PENDING => [
                'and',
                ['elements.enabled' => true, 'elements_sites.enabled' => true],
                ['>', 'smartlinkmanager.postDate', $currentTimeDb],
            ],
            SmartLink::STATUS_EXPIRED => [
                'and',
                ['elements.enabled' => true, 'elements_sites.enabled' => true],
                ['not', ['smartlinkmanager.dateExpired' => null]],
                ['<=', 'smartlinkmanager.dateExpired', $currentTimeDb],
            ],
            default => parent::statusCondition($status),
        };
    }

    protected function beforePrepare(): bool
    {
        // Call parent first to handle revisions/drafts properly
        if (!parent::beforePrepare()) {
            return false;
        }

        // Join in the smartlinkmanager table
        $this->joinElementTable('smartlinkmanager');

        // Select the columns from main table (non-translatable fields)
        $this->query->select([
            'smartlinkmanager.slug',
            'smartlinkmanager.authorId',
            'smartlinkmanager.postDate',
            'smartlinkmanager.dateExpired',
            'smartlinkmanager.trackAnalytics',
            'smartlinkmanager.hideTitle',
            'smartlinkmanager.qrCodeEnabled',
            'smartlinkmanager.qrCodeSize',
            'smartlinkmanager.qrCodeColor',
            'smartlinkmanager.qrCodeBgColor',
            'smartlinkmanager.qrCodeFormat',
            'smartlinkmanager.qrCodeEyeColor',
            'smartlinkmanager.qrLogoId',
            'smartlinkmanager.hits',
            'smartlinkmanager.metadata',
        ]);

        // A wider outer row can change the database's sort of tied timestamps
        // in ordered lists and exports. Keep their original SQL and batch the
        // returned variants in populate(), as we do for partial selections.
        $orderedList = $this->orderBy && !$this->id;
        if ($this->selectContent && !$orderedList && isset($this->select['**'])) {
            $this->query->leftJoin(
                ['slContent' => SmartLinkContentRecord::tableName()],
                '[[slContent.smartLinkId]] = [[elements.id]] AND [[slContent.siteId]] = [[elements_sites.siteId]]',
            );
            foreach (self::CONTENT_COLUMNS as $column) {
                $this->query->addSelect(['_sl_' . $column => 'slContent.' . $column]);
            }
        }

        if ($this->_smartLinkSlug !== null) {
            $this->subQuery->andWhere(Db::parseParam('smartlinkmanager.slug', $this->_smartLinkSlug));
        }

        if ($this->trackAnalytics !== null) {
            $this->subQuery->andWhere(Db::parseParam('smartlinkmanager.trackAnalytics', is_bool($this->trackAnalytics) ? (int)$this->trackAnalytics : $this->trackAnalytics));
        }

        if ($this->qrCodeEnabled !== null) {
            $this->subQuery->andWhere(Db::parseParam('smartlinkmanager.qrCodeEnabled', is_bool($this->qrCodeEnabled) ? (int)$this->qrCodeEnabled : $this->qrCodeEnabled));
        }

        return true;
    }
}
