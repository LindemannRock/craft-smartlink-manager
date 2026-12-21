<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\services;

use Craft;
use craft\base\Component;
use craft\db\Table;
use craft\services\Elements;
use lindemannrock\base\helpers\PluginHelper;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use lindemannrock\smartlinkmanager\elements\db\SmartLinkQuery;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\events\SmartLinkEvent;
use lindemannrock\smartlinkmanager\exceptions\SmartLinkConflictException;
use lindemannrock\smartlinkmanager\models\DeviceInfo;
use lindemannrock\smartlinkmanager\records\SmartLinkRecord;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use yii\base\Event;

/**
 * SmartLink Manager Service
 *
 * @property-read SmartLinkManager $module
 * @since 1.0.0
 */
class SmartLinksService extends Component
{
    use LoggingTrait;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        parent::init();
        $this->setLoggingHandle(SmartLinkManager::$plugin->id);
    }

    // Events
    // =========================================================================

    /**
     * @event SmartLinkEvent The event that is triggered before a smart link redirect.
     */
    public const EVENT_BEFORE_REDIRECT = 'beforeRedirect';

    /**
     * @event SmartLinkEvent The event that is triggered after analytics are tracked.
     */
    public const EVENT_AFTER_TRACK_ANALYTICS = 'afterTrackAnalytics';

    // Public Methods
    // =========================================================================

    /**
     * Reopen one site. The optional editor receives current content under the lock.
     * The caller is responsible for authorization. False means the save was rejected.
     *
     * @param null|callable(SmartLink):void $edit
     * @throws SmartLinkConflictException Start again in a fresh transaction.
     * @since 5.40.0
     */
    public function reopenSmartLink(int $id, int $siteId, ?callable $edit = null): bool
    {
        return $this->changeStatus($id, $siteId, function(SmartLink $link) use ($edit, $id, $siteId) {
            if (!$edit && $link->enabled && $link->getEnabledForSite()) {
                return true;
            }
            if ($edit) {
                $edit($link);
                if ($link->id !== $id || $link->siteId !== $siteId) {
                    throw new \InvalidArgumentException('A reopening cannot change the selected link or site.');
                }
            }
            $link->enabled = true;
            $link->setEnabledForSite(true);
            return $this->saveSmartLink($link);
        }, editsContent: $edit !== null);
    }

    /**
     * Serialize the decision before Craft reads either switch. Each item owns
     * only its transaction level, including validation and after-save listeners.
     *
     * @internal
     * @param callable(SmartLink):bool $change
     * @throws SmartLinkConflictException
     * @since 5.40.0
     */
    public function changeStatus(int $id, int $siteId, callable $change, bool $editsContent = false): bool
    {
        $db = Craft::$app->getDb();
        return $db->useMaster(fn() => $db->noCache(function() use ($id, $siteId, $change, $editsContent, $db) {
            $transaction = $db->beginTransaction();
            $level = $transaction->getLevel();
            try {
                $link = $this->lockVariant($id, $siteId, $level > 1, $editsContent);
                return $link->withStatusChange(function(SmartLink $link) use ($change, $transaction) {
                    if (!$change($link)) {
                        return false;
                    }
                    $transaction->commit();
                    return true;
                });
            } finally {
                if ($transaction->getLevel() === $level) {
                    $transaction->rollBack();
                }
            }
        }));
    }

    private function lockVariant(int $id, int $siteId, bool $nested, bool $editsContent): SmartLink
    {
        $db = Craft::$app->getDb();
        $row = $db->createCommand('SELECT [[enabled]] FROM ' . Table::ELEMENTS .
            ' WHERE [[id]]=:id AND [[type]]=:type AND [[dateDeleted]] IS NULL AND [[archived]]=FALSE' .
            ' AND [[draftId]] IS NULL AND [[revisionId]] IS NULL FOR UPDATE',
            [':id' => $id, ':type' => SmartLink::class])->queryOne();
        if (!$row || !Craft::$app->getSites()->getSiteById($siteId)) {
            throw new SmartLinkConflictException('The link or site is no longer available.');
        }

        /** @var SmartLinkQuery $query */
        $query = SmartLink::find()->id($id)->siteId($siteId)->status(null)->ignorePlaceholders();
        if ($nested && $db->getIsMysql()) {
            // A savepoint cannot advance an existing consistent read. Craft
            // compares ordinary records for the origin AND propagated sites.
            $sql = 'SELECT [[id]], [[siteId]], [[enabled]] FROM ' . Table::ELEMENTS_SITES .
                ' WHERE [[elementId]]=:id ORDER BY [[siteId]]';
            $current = $db->createCommand($sql . ' FOR UPDATE', [':id' => $id])->queryAll();
            $visible = $db->createCommand($sql, [':id' => $id])->queryAll();
            $snapshot = (clone $query)->one();
            if ($visible !== $current || !$snapshot || $snapshot->enabled !== (bool)$row['enabled']) {
                throw new SmartLinkConflictException('The transaction has an outdated view of publication.');
            }
            $link = $query->oneForUpdate();
            // A destination set back to its snapshot value can look clean to
            // ActiveRecord. Only compare URLs when the caller is editing them.
            if ($editsContent && $link) {
                $urls = ['fallbackUrl', 'iosUrl', 'androidUrl', 'huaweiUrl', 'amazonUrl', 'windowsUrl', 'macUrl'];
                if ($snapshot->getAttributes($urls) !== $link->getAttributes($urls)) {
                    throw new SmartLinkConflictException('The transaction has an outdated view of the destinations.');
                }
            }
        } else {
            $link = $query->one();
        }
        if (!$link || $link->id !== $id || $link->siteId !== $siteId || !$link->siteSettingsId ||
            !in_array($siteId, $link->getSupportedSites(), true)) {
            throw new SmartLinkConflictException('The selected variant has changed.');
        }
        return $link;
    }

    /**
     * Save a smart link
     *
     * @param SmartLink $smartLink
     * @param bool $runValidation Whether to validate before entering Craft’s save lifecycle.
     * @return bool
     */
    public function saveSmartLink(SmartLink $smartLink, bool $runValidation = true): bool
    {
        // Preserve early rejection and the original event sequence for extensions.
        // A false argument skips only preflight, never Craft validation.
        $validateInCraft = !$runValidation
            || $smartLink::class !== SmartLink::class
            || $smartLink->duplicateOf !== null
            || $smartLink->propagating
            || $smartLink->hasEventHandlers(SmartLink::EVENT_DEFINE_RULES)
            || $smartLink->hasEventHandlers(SmartLink::EVENT_BEFORE_VALIDATE)
            || $smartLink->hasEventHandlers(SmartLink::EVENT_AFTER_VALIDATE);

        if ($runValidation && !$smartLink->validate()) {
            $this->logInfo('Smart link not saved due to validation errors', [
                'errors' => $smartLink->getErrors(),
            ]);
            return false;
        }

        $oldSlug = null;

        // Get old slug if this is an update (element has an ID)
        if ($smartLink->id) {
            $oldRecord = SmartLinkRecord::findOne($smartLink->id);
            if ($oldRecord) {
                $oldSlug = $oldRecord->slug;
            }
        }

        // Fields and save listeners can change validated input before Craft writes it.
        $elements = Craft::$app->getElements();
        $validateInCraft = $validateInCraft
            || $elements->hasEventHandlers(Elements::EVENT_BEFORE_SAVE_ELEMENT)
            || $smartLink->hasEventHandlers(SmartLink::EVENT_BEFORE_SAVE)
            || !empty($smartLink->getFieldLayout()?->getCustomFields());

        $success = $elements->saveElement($smartLink, $validateInCraft, true, true);

        if ($success) {
            // Handle slug changes - create redirect from old to new
            if ($oldSlug && $oldSlug !== $smartLink->slug) {
                $this->handleSlugChange($oldSlug, $smartLink);
                SmartLinkManager::$plugin->servdStaticCache->purgeSlug($oldSlug);
            }
        }

        return $success;
    }

    /**
     * Delete a smart link
     *
     * @param SmartLink $smartLink
     * @return bool
     */
    public function deleteSmartLink(SmartLink $smartLink): bool
    {
        return Craft::$app->elements->deleteElement($smartLink);
    }

    /**
     * Get a smart link by ID
     *
     * @param int $id
     * @param int|null $siteId
     * @return SmartLink|null
     */
    public function getSmartLinkById(int $id, ?int $siteId = null): ?SmartLink
    {
        return SmartLink::find()
            ->id($id)
            ->siteId($siteId)
            ->status(null)
            ->one();
    }

    /**
     * Get a smart link by slug
     *
     * @param string $slug
     * @param int|null $siteId
     * @return SmartLink|null
     */
    public function getSmartLinkBySlug(string $slug, ?int $siteId = null): ?SmartLink
    {
        $slug = strtolower(trim($slug));

        $query = SmartLink::find()
            ->slug($slug)
            ->status(null);

        if ($siteId) {
            $query->siteId($siteId);
        } else {
            $query->siteId('*');
        }

        return $query->one();
    }

    /**
     * Generate QR code for a smart link
     *
     * @param SmartLink $smartLink
     * @param array $options
     * @return string
     */
    public function generateQrCode(SmartLink $smartLink, array $options = []): string
    {
        return SmartLinkManager::$plugin->qrCode->generateQrCode($smartLink->getRedirectUrl(), $options);
    }

    /**
     * Generate QR code data URL for a smart link
     *
     * @param SmartLink $smartLink
     * @param array $options
     * @return string
     */
    public function generateQrCodeDataUrl(SmartLink $smartLink, array $options = []): string
    {
        return SmartLinkManager::$plugin->qrCode->generateQrCodeDataUrl($smartLink->getRedirectUrl(), $options);
    }

    /**
     * Trigger before redirect event
     *
     * @param SmartLink $smartLink
     * @param DeviceInfo $device
     * @param string $redirectUrl
     * @return string The redirect URL (possibly modified by event handlers)
     */
    public function triggerBeforeRedirect(SmartLink $smartLink, DeviceInfo $device, string $redirectUrl): string
    {
        $event = new SmartLinkEvent([
            'smartLink' => $smartLink,
            'device' => $device,
            'redirectUrl' => $redirectUrl,
        ]);

        $this->trigger(self::EVENT_BEFORE_REDIRECT, $event);

        return $event->redirectUrl;
    }

    /**
     * Trigger after track analytics event
     *
     * @param SmartLink $smartLink
     * @param DeviceInfo $device
     * @param array $metadata
     */
    public function triggerAfterTrackAnalytics(SmartLink $smartLink, DeviceInfo $device, array $metadata): void
    {
        $event = new SmartLinkEvent([
            'smartLink' => $smartLink,
            'device' => $device,
            'metadata' => $metadata,
        ]);

        $this->trigger(self::EVENT_AFTER_TRACK_ANALYTICS, $event);
    }

    /**
     * Handle slug change by creating redirect in Redirect Manager
     *
     * @param string $oldSlug
     * @param SmartLink $link
     * @return void
     */
    private function handleSlugChange(string $oldSlug, SmartLink $link): void
    {
        $settings = SmartLinkManager::$plugin->getSettings();

        // Check if Redirect Manager integration is enabled
        $enabledIntegrations = $settings->enabledIntegrations ?? [];
        if (!in_array('redirect-manager', $enabledIntegrations, true)) {
            return;
        }

        // Check if slug change event is enabled
        $redirectManagerEvents = $settings->redirectManagerEvents ?? [];
        if (!in_array('slug-change', $redirectManagerEvents, true)) {
            return;
        }

        $slugPrefix = trim((string) ($settings->slugPrefix ?? 'go'), '/');
        $slugPrefix = $slugPrefix !== '' ? $slugPrefix : 'go';
        $usePrefix = (bool) ($settings->usePrefix ?? true);

        $oldUrl = $usePrefix ? '/' . $slugPrefix . '/' . $oldSlug : '/' . $oldSlug;
        $newUrl = $usePrefix ? '/' . $slugPrefix . '/' . $link->slug : '/' . $link->slug;

        // Check if Redirect Manager integration is available and enabled
        $redirectIntegration = SmartLinkManager::$plugin->integration->getIntegration('redirect-manager');
        if (!$redirectIntegration || !$redirectIntegration->isAvailable() || !$redirectIntegration->isEnabled()) {
            $this->logDebug('Redirect Manager integration not available or not enabled');
            return;
        }

        // Get redirect manager plugin instance
        $redirectManager = PluginHelper::getPlugin('redirect-manager');
        if (!$redirectManager instanceof \lindemannrock\redirectmanager\RedirectManager) {
            $this->logDebug('Redirect Manager plugin not found');
            return;
        }

        // SCENARIO 1: Try to handle undo
        try {
            $undoHandled = $redirectManager->redirects->handleUndoRedirect(
                $oldUrl,
                $newUrl,
                null, // null = all sites
                'smart-link-slug-change',
                'smartlink-manager'
            );

            if ($undoHandled) {
                return; // Undo was handled
            }
        } catch (\Exception $e) {
            $this->logWarning('Failed to handle undo redirect', ['error' => $e->getMessage()]);
        }

        // SCENARIO 2: Create the redirect
        try {
            $success = $redirectManager->redirects->createRedirect([
                'sourceUrl' => $oldUrl,
                'sourceUrlParsed' => $oldUrl,
                'destinationUrl' => $newUrl,
                'matchType' => 'exact',
                'redirectSrcMatch' => 'pathonly',
                'statusCode' => 301,
                'siteId' => null, // Smart link slugs are shared across all sites
                'enabled' => true,
                'priority' => 0,
                'creationType' => 'smart-link-slug-change',
                'sourcePlugin' => 'smartlink-manager',
            ], true); // Show notification

            if ($success) {
                $this->logInfo('Created redirect for slug change', [
                    'oldSlug' => $oldSlug,
                    'newSlug' => $link->slug,
                    'oldUrl' => $oldUrl,
                    'newUrl' => $newUrl,
                ]);
            }
        } catch (\Exception $e) {
            $this->logError('Failed to create redirect rule', ['error' => $e->getMessage()]);
        }
    }
}
