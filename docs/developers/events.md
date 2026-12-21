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

Starting in 5.40.0, use `reopenSmartLink()` when another editor or worker might enable the same link. Pass the element ID and the site ID. The service takes a lock, loads the current site variant and enables it. The first request after a global pause keeps all other sites off. Later requests can enable additional sites without switching the first one off. Publication dates still apply.

```php
use lindemannrock\smartlinkmanager\elements\SmartLink;
use lindemannrock\smartlinkmanager\exceptions\SmartLinkConflictException;
use lindemannrock\smartlinkmanager\SmartLinkManager;

$links = SmartLinkManager::$plugin->smartLinks;

// Check the caller's permission to edit this link and site first.
try {
    $saved = $links->reopenSmartLink($linkId, $siteId);
} catch (SmartLinkConflictException $conflict) {
    // Let the transaction owner end this attempt and arrange a fresh retry.
    throw $conflict;
}
if (!$saved) {
    throw new \RuntimeException('Craft rejected the smart link save.');
}
```

To change a destination in the same save, replace the call inside the `try` block with the following. Change only the fields you intend to edit. Leave the identity and site alone. The service sets the switches and saves once.

```php
$saved = $links->reopenSmartLink($linkId, $siteId, function(SmartLink $current) use ($url) {
    $current->fallbackUrl = $url;
});
```

Without an edit callback, an already enabled site returns `true` without a save. A validation failure or veto returns `false`. Listener exceptions can propagate. If you own an outer transaction, you still own its commit or rollback. Its locks can last until then. On a conflict, finish that transaction, check the link and site still exist, review the current values and retry in a **new transaction**. A MySQL savepoint can still see the old switches. Discard instances retained from a failed or rolled-back attempt.

### Which writers coordinate?

The **Set status** action, deliberate changes to **Enabled** in the editor and `reopenSmartLink()` use the same per-link lock. When the switch is unchanged, the editor keeps the status it reads when processing the submission. It saves content through Craft without taking that lock. Another write between that read and save can still race with it. When two people edit content, the later submission can overwrite earlier edits, including destination URLs. A status-only action preserves destination changes committed before it acquires the lock.

 Replace a load, `setEnabledForSite(true)` and `saveSmartLink()` or `saveElement()` sequence with the call above for concurrent reopening. Ordinary model saves remain available. They can still overwrite a concurrent change, even when the other writer used the lock.

Maintenance resaves that leave the switch alone keep a paused link off. In isolation, an explicit first Enable still needs normal propagation to turn other sites off. Craft returns `false` and rolls back if you skip required propagation. A before-resave listener or a queued resave that sets the switch does not acquire the SmartLink lock. Two competing first Enables can leave both sites off. For explicit requests, run the service operation once per link **inside the worker** and check each result. Queue completion alone cannot confirm that a particular save succeeded.

### Finding the registered action

Refresh indexes opened before the update. Integrations that submit the native Craft class name must use the registered SmartLink action on single-site and multisite installations. Craft checks the exact class. Resolve it for the current source and user.

```php
$statusClass = null;
foreach (SmartLink::actions('*') as $action) {
    $class = is_object($action) ? $action::class : $action;
    if (is_string($class) && is_a($class, \craft\elements\actions\SetStatus::class, true)) {
        $statusClass = $class;
        break;
    }
}
```

Only offer the action if you found it. Each selected link can succeed or fail independently. Check the action message as well as the return value before retrying any selection. If you submit an existing editor form, preserve its hidden `originalSiteId` and `originalEnabled` values. A missing or mismatched site or missing original switch can prevent a status change. For programmatic reopening, use the service instead of submitting a form.
