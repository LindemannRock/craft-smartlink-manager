<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\elements\actions;

use Craft;
use craft\base\Element;
use craft\elements\actions\SetStatus;
use craft\elements\db\ElementQueryInterface;
use craft\helpers\Db;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\exceptions\SmartLinkConflictException;
use lindemannrock\smartlinkmanager\SmartLinkManager;

/**
 * @since 5.40.0
 */
final class SetStatusAction extends SetStatus
{
    /**
     * @inheritdoc
     */
    public function performAction(ElementQueryInterface $query): bool
    {
        if (!in_array($this->status, [self::ENABLED, self::DISABLED], true)) {
            return false;
        }

        $db = Craft::$app->getDb();
        return $db->useMaster(fn() => $db->noCache(fn() => $this->applyStatus($query)));
    }

    private function applyStatus(ElementQueryInterface $query): bool
    {
        $db = Craft::$app->getDb();
        $checkSnapshot = $db->getIsMysql() && $db->getTransaction() !== null;
        $enable = $this->status === self::ENABLED;
        $elements = Craft::$app->getElements();
        $user = Craft::$app->getUser()->getIdentity();
        $total = $failed = 0;
        $conflict = false;

        // Craft includes denied and unchanged selections in its total.
        /** @var SmartLink $selected */
        foreach (Db::each($query) as $selected) {
            $total++;
            if (!$elements->canSave($selected, $user) || (!$checkSnapshot && !$this->needsChange($selected, $enable))) {
                continue;
            }
            try {
                $saved = SmartLinkManager::$plugin->smartLinks->changeStatus(
                    $selected->id,
                    $selected->siteId,
                    function(SmartLink $link) use ($elements, $user, $enable, $selected) {
                        if ($link->siteSettingsId !== $selected->siteSettingsId) {
                            throw new SmartLinkConflictException('The site variant was replaced.');
                        }
                        if (!$elements->canSave($link, $user) || !$this->needsChange($link, $enable)) {
                            return true;
                        }
                        if ($enable) {
                            $link->enabled = true;
                            $link->setEnabledForSite(true);
                            $link->setScenario(Element::SCENARIO_LIVE);
                        } elseif (count($link->getSupportedSites()) === 1) {
                            $link->enabled = false;
                        } else {
                            $link->setEnabledForSite(false);
                        }
                        return $elements->saveElement($link);
                    },
                );
                if (!$saved) {
                    $failed++;
                }
            } catch (SmartLinkConflictException) {
                $conflict = true;
                $failed++;
            }
        }

        $this->setMessage(match (true) {
            $conflict => Craft::t('smartlink-manager', 'One or more statuses could not be updated. Reload the page and try again.'),
            $failed === $total && $total === 1 => Craft::t('smartlink-manager', 'Could not update status due to a validation error.'),
            $failed === $total => Craft::t('smartlink-manager', 'Could not update statuses due to validation errors.'),
            $failed > 0 => Craft::t('smartlink-manager', 'Status updated, with some failures due to validation errors.'),
            $total === 1 => Craft::t('smartlink-manager', 'Status updated.'),
            default => Craft::t('smartlink-manager', 'Statuses updated.'),
        });
        return $failed !== $total;
    }

    private function needsChange(SmartLink $link, bool $enable): bool
    {
        if ($enable) {
            return !$link->enabled || !$link->getEnabledForSite();
        }
        return count($link->getSupportedSites()) === 1 ? $link->enabled : $link->getEnabledForSite();
    }
}
