<?php
/**
 * LindemannRock SmartLink Manager
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

namespace lindemannrock\smartlinkmanager\tests\Integration;

use Craft;
use craft\web\Response;
use lindemannrock\smartlinkmanager\controllers\SmartlinksController;
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\SmartLinkManager;
use lindemannrock\smartlinkmanager\tests\Support\ImportApplication;
use lindemannrock\smartlinkmanager\tests\TestCase;

/**
 * @since 5.40.0
 */
final class SmartLinkEditorTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\TestWith([true])]
    #[\PHPUnit\Framework\Attributes\TestWith([false])]
    public function testCreationOnlyEnablesSitesTheEditorCanEdit(bool $enabled): void
    {
        $app = Craft::$app;
        $sites = $app->getSites();
        $origin = $sites->getSiteByHandle('smartlinkDe');
        $other = $sites->getSiteByHandle('smartlinkFr');
        $slug = str_replace('_', '-', $this->nextTestMarker(self::MARKER, 'create'));
        $editor = new \craft\elements\User([
            'username' => $slug,
            'email' => $slug . '@example.test',
            'active' => true,
        ]);
        self::assertTrue($app->getElements()->saveElement($editor));
        $this->trackElementForCleanup($editor->id);
        $app->getUserPermissions()->saveUserPermissions($editor->id, [
            'smartLinkManager:manageLinks',
            'smartLinkManager:createLinks',
            'editSite:' . $origin->uid,
            'editSite:' . $other->uid,
        ]);

        $user = $app->getUser();
        $identity = $user->getIdentity();
        $request = $app->getRequest();
        $response = $app->getResponse();
        try {
            $user->setIdentity($editor);
            $sites->refreshSites();
            $app->set('request', ImportApplication::request([
                'siteId' => $origin->id,
                'enabled' => $enabled ? '1' : '0',
                'slug' => $slug,
                'title' => 'Launch',
                'fallbackUrl' => 'https://example.org/launch',
            ]));
            $app->set('response', new Response());
            Craft::$app = \Yii::$app = new ImportApplication($app, $user);
            Craft::$app->edition = $app->edition;
            $controller = new SmartlinksController('smartlinks', SmartLinkManager::$plugin);
            $result = $controller->actionSave();
        } finally {
            Craft::$app = \Yii::$app = $app;
            $app->set('request', $request);
            $app->set('response', $response);
            $user->setIdentity($identity);
            $sites->refreshSites();
            $id = SmartLink::find()->siteId($origin->id)->slug($slug)->status(null)->one()?->id;
            if ($id) {
                $this->trackElementForCleanup((int)$id);
            }
        }

        self::assertInstanceOf(Response::class, $result);
        self::assertTrue($result->getIsSuccessful());
        self::assertNotEmpty($id);
        foreach ([$origin, $other, $sites->getPrimarySite()] as $site) {
            $link = SmartLink::find()->id($id)->siteId($site->id)->status(null)->one();
            self::assertInstanceOf(SmartLink::class, $link);
            self::assertSame('https://example.org/launch', $link->fallbackUrl);
            self::assertTrue($link->enabled);
            $expected = $site === $origin ? $enabled : $site === $other;
            self::assertSame($expected, $link->getEnabledForSite(), $site->handle);
            self::assertSame($expected, SmartLink::find()->id($id)->siteId($site->id)->exists());
        }
    }

    public function testUnchangedSwitchDoesNotUndoAPauseOrReopening(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $this->submit($link, true, true, 'Edited while paused');
        $paused = $this->smartLinks->getSmartLinkById($link->id, $link->siteId);
        self::assertSame('Edited while paused', $paused->title);
        self::assertFalse($paused->enabled);
        self::assertTrue($paused->getEnabledForSite());

        self::assertTrue($this->smartLinks->reopenSmartLink($link->id, $link->siteId));
        $this->submit($paused, false, false, 'Edited after reopening');
        $live = $this->smartLinks->getSmartLinkById($link->id, $link->siteId);
        self::assertSame('Edited after reopening', $live->title);
        self::assertTrue($live->enabled);
        self::assertTrue($live->getEnabledForSite());
    }

    public function testDeliberateReopeningKeepsAnotherSitesEarlierChoice(): void
    {
        $link = $this->seedSmartLink();
        $link->enabled = false;
        self::assertTrue($this->smartLinks->saveSmartLink($link));
        $other = Craft::$app->getSites()->getSiteByHandle('smartlinkDe')->id;
        $third = Craft::$app->getSites()->getSiteByHandle('smartlinkFr')->id;
        self::assertTrue($this->smartLinks->reopenSmartLink($link->id, $other));
        $this->submit($link, false, true, 'Resume');
        self::assertTrue($this->smartLinks->getSmartLinkById($link->id, $link->siteId)->getEnabledForSite());
        self::assertTrue($this->smartLinks->getSmartLinkById($link->id, $other)->getEnabledForSite());
        self::assertFalse($this->smartLinks->getSmartLinkById($link->id, $third)->getEnabledForSite());
        $this->submit($link, true, false, 'Pause');
        self::assertFalse($this->smartLinks->getSmartLinkById($link->id, $link->siteId)->getEnabledForSite());
        self::assertTrue($this->smartLinks->getSmartLinkById($link->id, $other)->getEnabledForSite());
    }

    private function submit(SmartLink $link, bool $original, bool $enabled, string $title): void
    {
        $app = Craft::$app;
        $user = $app->getUser();
        $identity = $user->getIdentity();
        $request = $app->getRequest();
        $response = $app->getResponse();
        try {
            $user->setIdentity($app->getUsers()->getUserByUsernameOrEmail('fixture-admin'));
            $app->set('request', ImportApplication::request([
                'smartLinkId' => $link->id,
                'siteId' => $link->siteId,
                'originalSiteId' => $link->siteId,
                'originalEnabled' => $original ? '1' : '0',
                'enabled' => $enabled ? '1' : '0',
                'slug' => $link->slug,
                'title' => $title,
                'fallbackUrl' => $link->fallbackUrl,
            ]));
            $app->set('response', new Response());
            Craft::$app = \Yii::$app = new ImportApplication($app, $user);
            $controller = new SmartlinksController('smartlinks', SmartLinkManager::$plugin);
            $result = $controller->actionSave();
            self::assertInstanceOf(Response::class, $result);
            self::assertTrue($result->getIsSuccessful());
        } finally {
            Craft::$app = \Yii::$app = $app;
            $app->set('request', $request);
            $app->set('response', $response);
            $user->setIdentity($identity);
        }
    }
}
