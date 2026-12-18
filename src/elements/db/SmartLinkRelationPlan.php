<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\elements\db;

use craft\elements\Asset;
use craft\elements\db\EagerLoadPlan;
use craft\elements\User;
use craft\events\EagerLoadElementsEvent;
use lindemannrock\smartlinkmanager\elements\SmartLink;

/**
 * Identifies scalar results so field and extension plans still go to Craft.
 *
 * @internal
 * @since 5.40.0
 */
final class SmartLinkRelationPlan extends EagerLoadPlan
{
    /**
     * Craft's mapping pass defaults to the source site and shares each target.
     * Use the original query defaults and hydrate a separate object per link.
     */
    public static function load(EagerLoadElementsEvent $event): void
    {
        if ($event->elementType !== SmartLink::class) {
            return;
        }

        foreach ($event->with as $plan) {
            $handle = $plan->handle;
            if (!in_array($handle, ['author', 'image'], true) || $plan->alias !== $handle ||
                !$plan->all || $plan->count || $plan->lazy || $plan->criteria || $plan->nested ||
                $plan->siteIds !== null || $plan->configureQuery !== null || $plan->when !== null) {
                continue;
            }

            // Leave the original plans intact for other listeners and source sites.
            $links = [];
            $ids = [];
            foreach ($event->elements as $link) {
                if (!$link instanceof SmartLink || $link->getFieldLayout()?->getFieldByHandle($handle)) {
                    continue;
                }
                $links[] = $link;
                $id = $handle === 'image' ? $link->imageId : $link->authorId;
                if ($id) {
                    $ids[$id] = $id;
                }
            }

            if (!$links) {
                continue;
            }

            $query = $handle === 'image' ? Asset::find() : User::find();
            $rows = $ids ? $query->id(array_values($ids))->asArray()->all() : [];
            $rows = array_column($rows, null, 'id');
            $query->asArray(false);
            $scalar = new self(['handle' => $handle, 'alias' => $handle, 'all' => true]);
            foreach ($links as $link) {
                $id = $handle === 'image' ? $link->imageId : $link->authorId;
                $targets = isset($rows[$id]) ? $query->populate([$rows[$id]]) : [];
                $link->setEagerLoadedElements($handle, $targets, $scalar);
            }
        }
    }
}
