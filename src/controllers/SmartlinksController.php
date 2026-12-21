<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2025-2026 LindemannRock
 */

namespace lindemannrock\smartlinkmanager\controllers;

use Craft;
use craft\helpers\DateTimeHelper;
use craft\web\Controller;
use lindemannrock\base\helpers\AssetVolumeHelper;
use lindemannrock\base\helpers\CpNavHelper;
use lindemannrock\logginglibrary\traits\LoggingTrait;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\exceptions\SmartLinkConflictException;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use yii\web\Response;

/**
 * Smartlinks Controller
 *
 * @since 1.0.0
 */
class SmartlinksController extends Controller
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
     * List all links (element index)
     *
     * @return Response
     */
    public function actionIndex(): Response
    {
        $user = Craft::$app->getUser();
        $settings = SmartLinkManager::$plugin->getSettings();

        // If user doesn't have manageLinks permission, redirect to first accessible section
        if (!$user->checkPermission('smartLinkManager:manageLinks')) {
            $sections = SmartLinkManager::$plugin->getCpSections($settings, false, true);
            $route = CpNavHelper::firstAccessibleRoute($user, $settings, $sections);
            if ($route) {
                return $this->redirect($route);
            }
            // No access at all
            $this->requirePermission('smartLinkManager:manageLinks');
        }

        // Get current site from request or Craft's current site
        $siteHandle = $this->request->getParam('site');
        $currentSite = $siteHandle
            ? Craft::$app->getSites()->getSiteByHandle($siteHandle)
            : null;

        // Fallback to current site if handle is invalid
        if (!$currentSite) {
            $currentSite = Craft::$app->getSites()->getCurrentSite();
        }

        // If current site is not enabled or user can't edit it, redirect to first accessible site
        $enabledSites = SmartLinkManager::$plugin->getEnabledSites();
        $enabledSiteIds = array_map(fn($s) => $s->id, $enabledSites);

        if (!in_array($currentSite->id, $enabledSiteIds, true)) {
            $firstSite = reset($enabledSites);
            if ($firstSite) {
                return $this->redirect('smartlink-manager?site=' . $firstSite->handle);
            }
        }

        // Enforce site edit permission (multi-site only)
        if (Craft::$app->getIsMultiSite()) {
            $this->requirePermission('editSite:' . $currentSite->uid);
        }

        return $this->renderTemplate('smartlink-manager/smartlinks/index');
    }

    /**
     * Edit a smart link
     *
     * @param int|null $smartLinkId
     * @param SmartLink|null $smartLink
     * @return Response
     */
    public function actionEdit(?int $smartLinkId = null, ?SmartLink $smartLink = null): Response
    {
        $this->requirePermission('smartLinkManager:manageLinks');

        $variables = [
            'smartLinkId' => $smartLinkId,
            'smartLink' => $smartLink,
        ];

        // Get the site
        $siteParam = Craft::$app->getRequest()->getQueryParam('site');
        if ($siteParam) {
            $site = is_numeric($siteParam) ? Craft::$app->getSites()->getSiteById($siteParam) : Craft::$app->getSites()->getSiteByHandle($siteParam);
            if (!$site) {
                throw new \yii\web\BadRequestHttpException('Invalid site.');
            }
        } else {
            $site = Craft::$app->getSites()->getCurrentSite();
        }

        // Check if SmartLink Manager is enabled for this site
        $settings = SmartLinkManager::getInstance()->getSettings();
        if (!$settings->isSiteEnabled($site->id)) {
            throw new \yii\web\ForbiddenHttpException(Craft::t('smartlink-manager', '{pluginName} is not enabled for this site.', ['pluginName' => SmartLinkManager::$plugin->getSettings()->getFullName()]));
        }

        // Enforce site edit permission (multi-site only)
        if (Craft::$app->getIsMultiSite()) {
            $this->requirePermission('editSite:' . $site->uid);
        }

        // Get the smart link
        if ($smartLinkId !== null) {
            if ($smartLink === null) {
                // Try to find the element
                $smartLink = SmartLink::find()
                    ->id($smartLinkId)
                    ->siteId($site->id)
                    ->status(null)
                    ->trashed(null)
                    ->one();

                if (!$smartLink) {
                    throw new \yii\web\NotFoundHttpException(Craft::t('smartlink-manager', 'Smart link not found'));
                }

                // Don't allow editing trashed elements
                if ($smartLink->trashed) {
                    Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Cannot edit trashed smart links.'));
                    return $this->redirect('smartlink-manager');
                }
            }

            $this->requirePermission('smartLinkManager:editLinks');

            // Set the title
            $variables['title'] = $smartLink->title;
        } else {
            $this->requirePermission('smartLinkManager:createLinks');

            if ($smartLink === null) {
                $smartLink = new SmartLink();
                $smartLink->siteId = $site->id;

                // Set default QR code values from settings
                $settings = SmartLinkManager::$plugin->getSettings();
                $smartLink->qrCodeSize = $settings->defaultQrSize;
                $smartLink->qrCodeColor = $settings->defaultQrColor;
                $smartLink->qrCodeBgColor = $settings->defaultQrBgColor;
            }

            $variables['title'] = Craft::t('smartlink-manager', 'Create a new smart link');
        }

        if (Craft::$app->getRequest()->getIsPost()) {
            $variables['originalEnabled'] = $this->originalEnabled($smartLink);
            $variables['submittedEnabled'] = $this->submittedEnabled();
        }
        $variables['smartLink'] = $smartLink;
        $variables['fullPageForm'] = true;
        $variables['saveShortcutRedirect'] = 'smartlink-manager/smartlinks/{id}';
        $variables['continueEditingUrl'] = 'smartlink-manager/smartlinks/{id}';

        // Breadcrumbs
        $variables['crumbs'] = [
            [
                'label' => SmartLinkManager::$plugin->getSettings()->getFullName(),
                'url' => 'smartlink-manager',
            ],
        ];

        // Set the base CP edit URL
        $variables['baseCpEditUrl'] = 'smartlink-manager/smartlinks/{id}';

        // Pass analytics service to the template
        // Always pass analytics service if the smart link exists and analytics is enabled
        $plugin = SmartLinkManager::getInstance();
        if ($smartLink->id && $plugin && $plugin->getSettings()->enableAnalytics) {
            $variables['analyticsService'] = $plugin->analytics;
        }

        // Pass enabled sites for site switcher
        $variables['enabledSites'] = $plugin->getEnabledSites();

        return $this->renderTemplate('smartlink-manager/smartlinks/edit', $variables);
    }

    /**
     * Save a smart link
     *
     * @return Response|null
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        try {
            $request = Craft::$app->getRequest();


            $smartLinkId = $request->getBodyParam('smartLinkId');
            $siteId = (int)($request->getBodyParam('siteId') ?: Craft::$app->getSites()->getPrimarySite()->id);

            // Validate site exists
            $site = Craft::$app->getSites()->getSiteById($siteId);
            if (!$site) {
                throw new \yii\web\BadRequestHttpException('Invalid site ID.');
            }

            // Validate site is enabled for this plugin
            $settings = SmartLinkManager::$plugin->getSettings();
            if (!$settings->isSiteEnabled($siteId)) {
                throw new \yii\web\ForbiddenHttpException(Craft::t('smartlink-manager', '{pluginName} is not enabled for this site.', ['pluginName' => SmartLinkManager::$plugin->getSettings()->getFullName()]));
            }

            // Enforce site edit permission (multi-site only)
            if (Craft::$app->getIsMultiSite()) {
                $this->requirePermission('editSite:' . $site->uid);
            }

            // Get the smart link
            if ($smartLinkId) {
                $smartLink = SmartLinkManager::$plugin->smartLinks->getSmartLinkById($smartLinkId, $siteId);

                if (!$smartLink) {
                    throw new \yii\web\NotFoundHttpException(Craft::t('smartlink-manager', 'Smart link not found'));
                }

                $this->requirePermission('smartLinkManager:editLinks');
            } else {
                $this->requirePermission('smartLinkManager:createLinks');
                $smartLink = new SmartLink();
                $smartLink->siteId = $siteId;
            }

            try {
                $saved = $this->saveEditorLink($smartLink);
            } catch (SmartLinkConflictException) {
                $this->applyForm($smartLink);
                return $this->asModelFailure(
                    $smartLink,
                    Craft::t('smartlink-manager', 'The status could not be updated. Reload the page and try again.'),
                    'smartLink',
                );
            }
            if (!$saved) {
                $this->logError('Smart link save failed', ['errors' => $smartLink->getErrors()]);
                // If it's an AJAX request, return JSON response
                if ($this->request->getAcceptsJson()) {
                    return $this->asModelFailure(
                    $smartLink,
                    Craft::t('smartlink-manager', 'Couldn\'t save smart link.'),
                    'smartLink'
                );
                }

                // Otherwise, set error flash and re-render the template
                Craft::$app->getSession()->setError(Craft::t('smartlink-manager', 'Couldn\'t save smart link.'));

                // Set route params so Craft can re-render the template with errors
                Craft::$app->getUrlManager()->setRouteParams([
                'smartLink' => $smartLink,
                'title' => $smartLink->id ? $smartLink->title : Craft::t('smartlink-manager', 'New smart link'),
            ]);

                return null;
            }

            // Clear ALL caches for this element across all sites
            Craft::$app->getElements()->invalidateCachesForElement($smartLink);

            // Reload the element in the correct site context for the response
            // This ensures the notification chip shows the correct enabled status
            $smartLink = SmartLink::find()
            ->id($smartLink->id)
            ->siteId($smartLink->siteId)
            ->status(null)
            ->one();

            return $this->asModelSuccess(
            $smartLink,
            Craft::t('smartlink-manager', 'Smart link saved.'),
            'smartLink'
        );
        } catch (\Exception $e) {
            $context = ['error' => $e->getMessage()];
            if (Craft::$app->getConfig()->getGeneral()->devMode) {
                $context['trace'] = $e->getTraceAsString();
            }
            $this->logError('Smart link save error', $context);

            // Return error response
            $errorMsg = Craft::$app->getConfig()->getGeneral()->devMode
                ? Craft::t('smartlink-manager', 'Error saving smart link: {error}', ['error' => $e->getMessage()])
                : Craft::t('smartlink-manager', 'Could not save smart link.');
            Craft::$app->getSession()->setError($errorMsg);

            $plugin = SmartLinkManager::getInstance();

            return $this->renderTemplate('smartlink-manager/smartlinks/edit', [
                'smartLink' => $smartLink ?? new SmartLink(),
                'title' => Craft::t('smartlink-manager', 'New smart link'),
                'enabledSites' => $plugin->getEnabledSites(),
                'analyticsService' => $plugin->analytics,
            ]);
        }
    }

    private function originalEnabled(SmartLink $link): ?bool
    {
        if ((int)$this->request->getBodyParam('originalSiteId') !== $link->siteId) {
            return null;
        }

        return match ($this->request->getBodyParam('originalEnabled')) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }

    private function submittedEnabled(): ?bool
    {
        $value = $this->request->getBodyParam('enabled');
        return $value === null ? null : in_array($value, ['1', 1, true], true);
    }

    private function saveEditorLink(SmartLink &$link): bool
    {
        $service = SmartLinkManager::$plugin->smartLinks;
        $enabled = $this->submittedEnabled();
        if (!$link->id) {
            $this->applyForm($link, $enabled ?? false);
            if (Craft::$app->getIsMultiSite()) {
                // Leave editable siblings on Craft's default during initial propagation.
                $uneditable = array_diff($link->getSupportedSites(), Craft::$app->getSites()->getEditableSiteIds());
                $link->setEnabledForSite([$link->siteId => $link->getEnabledForSite()] + array_fill_keys($uneditable, false));
            }

            return $service->saveSmartLink($link);
        }

        // An unchanged form switch says nothing about the current publication state.
        $original = $this->originalEnabled($link);
        $initial = $original ?? ($link->enabled && $link->getEnabledForSite());
        if ($enabled === null || $enabled === $initial) {
            $this->applyForm($link);
            return $service->saveSmartLink($link);
        }
        if ($original === null) {
            throw new SmartLinkConflictException('The original site switch is missing.');
        }

        return $service->changeStatus($link->id, $link->siteId, function(SmartLink $current) use (&$link, $service, $enabled) {
            if (!Craft::$app->getElements()->canSave($current, Craft::$app->getUser()->getIdentity())) {
                throw new \yii\web\ForbiddenHttpException();
            }
            $link = $current;
            $this->applyForm($link, $enabled);
            return $service->saveSmartLink($link);
        }, editsContent: true);
    }

    private function applyForm(SmartLink $smartLink, ?bool $enabled = null): void
    {
        $request = Craft::$app->getRequest();
        // Set non-translatable attributes (main table)
        $smartLink->title = $request->getBodyParam('title');
        $smartLink->slug = $request->getBodyParam('slug');
        $smartLink->description = $request->getBodyParam('description');

        // Handle authorId - elementSelectField returns an array
        $authorIds = $request->getBodyParam('authorId');
        $smartLink->authorId = is_array($authorIds) ? ($authorIds[0] ?? null) : $authorIds;
        $trackAnalytics = $request->getBodyParam('trackAnalytics');
        if ($trackAnalytics !== null) {
            $smartLink->trackAnalytics = (bool)$trackAnalytics;
        }
        $smartLink->hideTitle = (bool)$request->getBodyParam('hideTitle');

        $settings = SmartLinkManager::$plugin->getSettings();
        $smartLink->qrCodeEnabled = (bool)$request->getBodyParam('qrCodeEnabled');
        $smartLink->qrCodeSize = $request->getBodyParam('qrCodeSize') ?: $settings->defaultQrSize;

        // Fix color values - ensure they have # prefix, or set to null if empty
        $qrCodeColor = $request->getBodyParam('qrCodeColor');
        $smartLink->qrCodeColor = $qrCodeColor ? (strpos($qrCodeColor, '#') === 0 ? $qrCodeColor : '#' . $qrCodeColor) : null;

        $qrCodeBgColor = $request->getBodyParam('qrCodeBgColor');
        $smartLink->qrCodeBgColor = $qrCodeBgColor ? (strpos($qrCodeBgColor, '#') === 0 ? $qrCodeBgColor : '#' . $qrCodeBgColor) : null;

        // QR code eye color (can be empty)
        $qrCodeEyeColor = $request->getBodyParam('qrCodeEyeColor');
        $smartLink->qrCodeEyeColor = $qrCodeEyeColor ? (strpos($qrCodeEyeColor, '#') === 0 ? $qrCodeEyeColor : '#' . $qrCodeEyeColor) : null;

        // QR code format (empty string means use default, store as null)
        $qrCodeFormat = $request->getBodyParam('qrCodeFormat');
        $smartLink->qrCodeFormat = $qrCodeFormat ? $qrCodeFormat : null;

        // Validate qrLogoId server-side against the configured volume + the user's
        // viewAssets permission. The field's source restriction is client-side only,
        // so a crafted POST could otherwise embed any asset as the QR logo.
        $smartLink->qrLogoId = AssetVolumeHelper::validateAssetId(
            $request->getBodyParam('qrLogoId'),
            SmartLinkManager::$plugin->getSettings()->qrLogoVolumeUid,
        );

        // Validate imageId server-side against the configured image volume + the
        // user's viewAssets permission. The field's source restriction is
        // client-side only, and the image renders on the public landing page.
        $smartLink->imageId = AssetVolumeHelper::validateAssetId(
            $request->getBodyParam('imageId'),
            SmartLinkManager::$plugin->getSettings()->imageVolumeUid,
        );

        // Smart Link image size
        $smartLink->imageSize = $request->getBodyParam('imageSize', 'xl');

        if ($enabled !== null) {
            $smartLink->setEnabledForSite($enabled);
        }

        // Set translatable attributes (content table) - these need to be set on the element
        $smartLink->iosUrl = $request->getBodyParam('iosUrl');
        $smartLink->androidUrl = $request->getBodyParam('androidUrl');
        $smartLink->huaweiUrl = $request->getBodyParam('huaweiUrl');
        $smartLink->amazonUrl = $request->getBodyParam('amazonUrl');
        $smartLink->windowsUrl = $request->getBodyParam('windowsUrl');
        $smartLink->macUrl = $request->getBodyParam('macUrl');
        $smartLink->fallbackUrl = $request->getBodyParam('fallbackUrl');

        // Set field values
        $smartLink->setFieldValuesFromRequest('fields');

        // Handle dates
        $postDate = $request->getBodyParam('postDate');
        if ($postDate) {
            $dateTime = DateTimeHelper::toDateTime($postDate, true);
            $smartLink->postDate = $dateTime !== false ? $dateTime : null;
        }

        $expiryDate = $request->getBodyParam('expiryDate');
        if ($expiryDate) {
            $dateTime = DateTimeHelper::toDateTime($expiryDate, true);
            $smartLink->dateExpired = $dateTime !== false ? $dateTime : null;
        }
    }

    /**
     * Delete a smart link
     *
     * @return Response
     */
    public function actionDelete(): Response
    {
        $this->requirePostRequest();
        $this->requirePermission('smartLinkManager:deleteLinks');

        $smartLinkId = Craft::$app->getRequest()->getRequiredBodyParam('id');
        $smartLink = SmartLinkManager::$plugin->smartLinks->getSmartLinkById($smartLinkId);

        if (!$smartLink) {
            throw new \yii\web\NotFoundHttpException(Craft::t('smartlink-manager', 'Smart link not found'));
        }

        // Enforce site edit permission (multi-site only)
        if (Craft::$app->getIsMultiSite()) {
            $site = Craft::$app->getSites()->getSiteById($smartLink->siteId);
            if (!$site) {
                throw new \yii\web\BadRequestHttpException('Invalid site.');
            }

            $this->requirePermission('editSite:' . $site->uid);
        }

        if (!SmartLinkManager::$plugin->smartLinks->deleteSmartLink($smartLink)) {
            return $this->asFailure(Craft::t('smartlink-manager', 'Couldn\'t delete smart link.'));
        }

        return $this->asSuccess(Craft::t('smartlink-manager', 'Smart link deleted.'));
    }


    /**
     * Restore a soft-deleted smart link
     *
     * @return Response
     */
    public function actionRestore(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $this->requirePermission('smartLinkManager:editLinks');

        $smartLinkId = Craft::$app->getRequest()->getRequiredBodyParam('id');

        // Find the trashed smart link
        $smartLink = SmartLink::find()
            ->id($smartLinkId)
            ->trashed(true)
            ->status(null)
            ->one();

        if (!$smartLink) {
            throw new \yii\web\NotFoundHttpException(Craft::t('smartlink-manager', 'Smart link not found'));
        }

        // Enforce site edit permission (multi-site only)
        if (Craft::$app->getIsMultiSite()) {
            $site = Craft::$app->getSites()->getSiteById($smartLink->siteId);
            if (!$site) {
                throw new \yii\web\BadRequestHttpException('Invalid site.');
            }

            $this->requirePermission('editSite:' . $site->uid);
        }

        // Restore the element
        if (!Craft::$app->elements->restoreElement($smartLink)) {
            return $this->asFailure(Craft::t('smartlink-manager', 'Couldn\'t restore smart link.'));
        }

        return $this->asSuccess(Craft::t('smartlink-manager', 'Smart link restored.'));
    }

    /**
     * Permanently delete a smart link
     *
     * @return Response
     */
    public function actionHardDelete(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();
        $this->requirePermission('smartLinkManager:deleteLinks');

        $smartLinkId = Craft::$app->getRequest()->getRequiredBodyParam('id');

        // Find the smart link (including trashed)
        $smartLink = SmartLink::find()
            ->id($smartLinkId)
            ->trashed(null)
            ->status(null)
            ->one();

        if (!$smartLink) {
            throw new \yii\web\NotFoundHttpException(Craft::t('smartlink-manager', 'Smart link not found'));
        }

        // Enforce site edit permission (multi-site only)
        if (Craft::$app->getIsMultiSite()) {
            $site = Craft::$app->getSites()->getSiteById($smartLink->siteId);
            if (!$site) {
                throw new \yii\web\BadRequestHttpException('Invalid site.');
            }

            $this->requirePermission('editSite:' . $site->uid);
        }

        // Permanently delete the element
        if (!Craft::$app->elements->deleteElement($smartLink, true)) {
            return $this->asFailure(Craft::t('smartlink-manager', 'Couldn\'t delete smart link permanently.'));
        }

        return $this->asSuccess(Craft::t('smartlink-manager', 'Smart link permanently deleted.'));
    }

    /**
     * Get smart link details
     *
     * @return Response
     */
    public function actionGetDetails(): Response
    {
        $this->requireAcceptsJson();
        $this->requirePermission('smartLinkManager:manageLinks');

        $smartLinkId = Craft::$app->getRequest()->getRequiredParam('id');
        $smartLink = SmartLinkManager::$plugin->smartLinks->getSmartLinkById($smartLinkId);

        if (!$smartLink) {
            return $this->asFailure(Craft::t('smartlink-manager', 'Smart link not found'));
        }

        return $this->asJson([
            'success' => true,
            'smartLink' => [
                'id' => $smartLink->id,
                'name' => $smartLink->title,
                'slug' => $smartLink->slug,
                'description' => $smartLink->description,
                'redirectUrl' => $smartLink->getRedirectUrl(),
                'qrCodeUrl' => $smartLink->getQrCodeUrl(),
                'clicks' => $smartLink->clicks,
                'dateCreated' => DateTimeHelper::toIso8601($smartLink->dateCreated),
                'dateUpdated' => DateTimeHelper::toIso8601($smartLink->dateUpdated),
            ],
        ]);
    }

    /**
     * Generate QR code
     *
     * @return Response
     */
    public function actionGenerateQrCode(): Response
    {
        $this->requireAcceptsJson();
        $this->requirePermission('smartLinkManager:editLinks');

        $smartLinkId = Craft::$app->getRequest()->getRequiredParam('id');
        $smartLink = SmartLinkManager::$plugin->smartLinks->getSmartLinkById($smartLinkId);

        if (!$smartLink) {
            return $this->asFailure(Craft::t('smartlink-manager', 'Smart link not found'));
        }

        $options = [
            'size' => Craft::$app->getRequest()->getParam('size', 200),
            'format' => Craft::$app->getRequest()->getParam('format', 'png'),
        ];

        try {
            $qrCodeDataUrl = SmartLinkManager::$plugin->smartLinks->generateQrCodeDataUrl($smartLink, $options);

            return $this->asJson([
                'success' => true,
                'qrCode' => $qrCodeDataUrl,
            ]);
        } catch (\Exception $e) {
            $this->logError('QR code generation failed', ['error' => $e->getMessage()]);
            return $this->asFailure(
                Craft::$app->getConfig()->getGeneral()->devMode
                    ? $e->getMessage()
                    : Craft::t('smartlink-manager', 'Failed to generate QR code.')
            );
        }
    }
}
