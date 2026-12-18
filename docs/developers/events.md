# Events

Events allow you to extend SmartLink Manager's behavior with custom logic.

## SmartLinkEvent Properties

All events below use the `SmartLinkEvent` class with these properties:

| Property | Type | Description |
|----------|------|-------------|
| `smartLink` | `SmartLink` | The smart link element |
| `device` | `DeviceInfo` | The visitor's device information |
| `redirectUrl` | `string` | The redirect URL (modifiable in `beforeRedirect`) |
| `metadata` | `array` | Additional metadata (language, referrer, source, IP) |

## `EVENT_BEFORE_REDIRECT`

Triggered before a smart link redirects the visitor. Modify `$event->redirectUrl` to change the redirect destination.

```php
use lindemannrock\smartlinkmanager\services\SmartLinksService;
use lindemannrock\smartlinkmanager\events\SmartLinkEvent;
use yii\base\Event;

Event::on(
    SmartLinksService::class,
    SmartLinksService::EVENT_BEFORE_REDIRECT,
    function(SmartLinkEvent $event) {
        // Modify redirect URL based on device
        if ($event->device->platform === 'ios') {
            $event->redirectUrl = 'https://apps.apple.com/your-app';
        }
    }
);
```

## `EVENT_AFTER_TRACK_ANALYTICS`

Triggered after analytics are recorded for a redirect. Use this to send data to external services or trigger custom logic.

```php
use lindemannrock\smartlinkmanager\services\SmartLinksService;
use lindemannrock\smartlinkmanager\events\SmartLinkEvent;
use yii\base\Event;

Event::on(
    SmartLinksService::class,
    SmartLinksService::EVENT_AFTER_TRACK_ANALYTICS,
    function(SmartLinkEvent $event) {
        // Send analytics to external service
        $smartLink = $event->smartLink;
        $device = $event->device;
        $metadata = $event->metadata;

        // $metadata contains: redirectUrl, language, referrer, source, ip
    }
);
```

## `EVENT_AFTER_SAVE_SETTINGS`

Triggered after plugin settings are saved. Defined on the `Settings` model.

```php
use lindemannrock\smartlinkmanager\models\Settings;
use yii\base\Event;

Event::on(
    Settings::class,
    Settings::EVENT_AFTER_SAVE_SETTINGS,
    function(Event $event) {
        // React to settings changes
    }
);
```

## Validating a smart link before save

If your module changes a SmartLink in a Craft save listener, check the return value of `SmartLinksService::saveSmartLink()`. Craft can reject the changed value even when the original submission was valid. For example, if a listener replaces the fallback URL with an unsupported address, the service returns `false`. Read `$smartLink->getErrors('fallbackUrl')` for the reason.

By default, the service validates the submitted values first. Invalid submissions stop before Craft calls your save listener. Ordinary saves reuse that validation. When a field layout contains custom fields or a validation or before-save listener is registered, Craft validates again during the save. Keep validation handlers safe to run more than once.

Passing `runValidation: false` skips the initial check only. Craft still validates the element during the save.

## Re-enabling a smart link on one site

If a link was paused before a second site was added, load it with `status(null)` on the site you want to enable. Call `$smartLink->setEnabledForSite(true)` and save with `SmartLinksService::saveSmartLink()` or Craft’s default `saveElement()`. Only that site turns on. The same rule applies when a queued resave or a before-resave listener sets `enabledForSite` to `true`. A maintenance resave that leaves the switch alone keeps the link paused.

That first Enable needs propagation so Craft can keep the other sites off in the same transaction. If you pass `propagate: false` to `saveElement()`, Craft rolls back the save and returns `false`. Retry with the same element and normal propagation, then check the return value. Once the link is globally enabled, changing one site’s switch leaves the other sites’ switches alone.
