<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

use lindemannrock\smartlinkmanager\SmartLinkManager;

$projectRoot = $_SERVER['SMARTLINK_MANAGER_TEST_PROJECT_ROOT'] ?? null;
$expected = '#^' . preg_quote(rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR), '#')
    . '/smartlink-manager-fixture-[a-f0-9]{16}$#';
if (!is_string($projectRoot) || preg_match($expected, $projectRoot) !== 1) {
    throw new RuntimeException('Concurrent save requires the exact disposable project boundary.');
}

require $projectRoot . '/bootstrap.php';
require $projectRoot . '/vendor/craftcms/cms/bootstrap/console.php';

[, $id, $site, $operation] = $argv;
if ($operation === 'single') {
    Craft::$app->set('sites', new class() extends \craft\services\Sites {
        public function getAllSiteIds(?bool $withDisabled = null): array
        {
            return [$this->getPrimarySite()->id];
        }
    });
}
$service = SmartLinkManager::$plugin->smartLinks;
$link = $service->getSmartLinkById((int)$id, (int)$site);
if (!$link) {
    throw new RuntimeException('Missing link.');
}
if ($operation === 'pause') {
    $link->enabled = false;
} elseif ($operation === 'enable') {
    $link->setEnabledForSite(true);
} else {
    $link->description = $link->fallbackUrl = $argv[4];
}
if (!$service->saveSmartLink($link)) {
    throw new RuntimeException(json_encode($link->getErrors()));
}
