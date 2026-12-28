# Troubleshooting

Common issues encountered when setting up and using SmartLink Manager, with steps to diagnose and fix each one.

## Why are two versions grouped together in Excel?

An older workbook may have dropped trailing zeros. Compare the version with the recorded visit. Update the plugin and its LindemannRock Base dependency together, then download a fresh Excel file. Older workbooks cannot recover the original text. If Excel export rejects a value it cannot preserve, use JSON if enabled.

## Why does my export show Direct for a GraphQL visit?

Earlier versions displayed **Direct** even when the stored source was **GraphQL**. Update SmartLink Manager and download the same date range and site again. The corrected label applies to retained visits without replaying the query. Replaying a tracked resolution would add another visit.

The [dashboard](../feature-tour/analytics.md#analytics-dashboard) still includes GraphQL visits in **Direct Visits**. Check the **Source** column for individual visits.

## Why is a SmartLink missing from a GraphQL response?

Repeat the request with the frontend token or public schema. An administrator in GraphiQL may have broader access.

1. If both SmartLink queries are missing, check **Query SmartLink Manager data** on that schema.
2. If resolve returns `null` or the list returns `[]`, pass the intended site handle explicitly. Check that the schema can read that site and that the link is active there. An omitted site can also produce `null` if the fallback variant belongs to a site outside the schema. A denied resolve records no visit.
3. If the entry loads but a SmartLink field is empty or shorter, compare the request site with the entry site. The selected variants may belong to a different site. Use an authorized request context or grant access only if those destinations should be visible. The saved selections are unchanged.

See [GraphQL site and field access](../developers/graphql.md#before-you-query) for examples and the separate behavior of Craft’s native Link field.

## Why can I open a smart link on a secondary site but not save it?

Older versions could check your access to the primary site when you could edit only one secondary site. Update SmartLink Manager, reopen the link on the intended site and try saving again. You don’t need access to the primary site.

If the save still fails, ask an administrator to check your [site and SmartLink permissions](../developers/permissions.md#multisite-the-native-editsite-permission). Creating a link and editing an existing one require separate permissions.

## Why did a link appear twice or disappear between pages?

Older versions could show the same link twice and skip another when many links shared a post date, including a blank date. Update SmartLink Manager and reopen the list or picker. You can keep the dates blank. You don’t need to import the links again.

If the list changes while you browse, a link can move across a page boundary. Refresh and start on the first page with the same site, filters and sort order. To check one link, search for its slug on the intended site.

## Why are some labels still in English after I select Bokmål?

Check that your account **Language** is Norwegian Bokmål. Changing the formatting locale alone leaves the interface language unchanged. If you use custom translations, check the [Bokmål override path](translations.md) for this plugin. Shared controls use `translations/nb/lindemannrock-base.php`.

## Why does my integration still show the previous author or image?

Older versions could return the previous user, image or an empty result after your code changed the ID on a smart link it had already read. Search indexing could also read the image during an earlier save.

Update SmartLink Manager and [read the relation again](../developers/element-queries.md#changing-the-author-or-image-in-php) after assigning the new ID. If the result still looks wrong, check that the save succeeded and reload the link for the site you edited. The author is shared across sites, but each site can have its own image.

## Why does an array show another site’s title?

Run the [element query](../developers/element-queries.md#localized-titles) with the intended site and without a custom `select()`. Compare `one().title` with `asArray().one().title` for the same link. If only the array shows another translation, update SmartLink Manager. Older versions could return the shared title even when the site and title filters matched the right link.

The same issue could make Craft reindex unchanged translations on every save. After updating, a difference between sites alone no longer triggers that work. Changes to searchable content can still queue indexing.

## Why does search still find a previous title?

Switch to the site you searched and open the smart link by its slug. If the title is correct, let Craft’s queue finish and search again. Try a word that appears only in the new title. A word in the slug, description or image can still match.

Older versions could leave the previous title in Craft’s search index when you changed a translation to match another site’s title. Updating SmartLink Manager prevents new missed updates. It leaves existing search results in place.

To refresh an affected link, a developer can run this in a Craft console command. Replace `123` with the smart link ID and `2` with the affected site ID. This runs Craft’s normal resave process, including save listeners.

```php
$query = \lindemannrock\smartlinkmanager\elements\SmartLink::find()
    ->id(123)
    ->siteId(2)
    ->status(null);

\Craft::$app->getElements()->resaveElements($query, updateSearchIndex: true);
```

After any queued work finishes, search on the same site for the new title and for a word unique to the previous title.

## Why does search still find the old image filename?

Check the image on the site you searched. Each site can use a different image. When you add, replace or remove an image on a smart link, Craft updates the searchable image title and filename. If Craft queued the update, let the queue finish and search again.

An image change saved with an older plugin version may have left stale keywords. Updating the plugin alone won’t rebuild them. Rebuild Craft’s search index to refresh those links. The same step can help if you renamed the asset itself without changing the smart link’s image selection.

## Why did the author or post date change after I edited a copy?

On older versions, [duplicating a smart link](../feature-tour/smart-links.md#duplicating-a-smart-link) on a multi-site installation could leave a missing author or post date blank in storage. An integration that saved the returned copy could then fill in those fields even if it only changed the title.

Update SmartLink Manager before making more copies. Existing copies stay as they are. To correct one, open the copy, check **Author** and **Post Date** and save the intended values. A future post date schedules the link across sites, so check the launch time before saving.

## Why does Duplicate fail on a secondary site?

If Craft reports validation errors when you duplicate a link from a secondary site, an older version of SmartLink Manager may have tried to reuse the original slug. Update the plugin and refresh the list. You can [duplicate the link](../feature-tour/smart-links.md#duplicating-a-smart-link) from the site you’re editing without changing the original URL.

If you selected several links, check which copies already exist before retrying. A copy may already be live on other sites. Retry only the missing links. If **Duplicate** is unavailable, ask an administrator to check your permission to create smart links and edit the selected site.

## The status could not be updated

If the editor says it couldn’t update the status, check any unsaved edits before leaving the page. Open the link again on the same site, check **Enabled** and retry the change if needed. This can happen when you try to change the switch from a form opened before an update.

If **Set status** fails, refresh the Smart Links list and check each selected link. Some changes may already have succeeded. Retry only the missing ones. If your integration still sends Craft’s original status action, ask its developer to [look up the registered action](../developers/events.md#finding-the-registered-action).

Older versions could overwrite a newer destination or change which sites were live when saves overlapped. Updating cannot recover a previous URL or determine which sites you meant to enable. Compare each site with your campaign records. If a background task also changes the switches, ask its developer to [use the reopening service](../developers/events.md#re-enabling-a-smart-link-on-one-site).

## Why did a new link go live on another site?

Check the slug in the Smart Links list on each site. When you [create a link in the control panel](../feature-tour/smart-links.md#where-a-new-link-goes-live), turning **Enabled** off pauses the selected site. Other sites you can edit start enabled.

Older versions could also publish a new link on sites you couldn’t edit. Update SmartLink Manager to prevent this on new links. The update leaves existing links unchanged. Ask an editor with access to each affected site to check the link, turn **Enabled** off where needed and save. Test each public URL in a private window.

## A disabled link still opens its destination

On a single-site installation, an older version could report “Statuses updated.” while leaving the selected links live. Update SmartLink Manager and refresh the Smart Links list. Select any links that should be off but are still enabled, choose **Set status** → **Disabled**, then refresh again to confirm. The update can’t recover which links you previously selected.

If you imported a CSV with `enabled=0` on a single-site installation, an older version could show the link as enabled and still redirect visitors. Update SmartLink Manager, then open the link on the affected site and check **Enabled**. If it’s already off, you don’t need to reimport or resave it. If an earlier edit turned it back on, switch it off and save.

Did you add a second Craft site? In older versions, editing or resaving a paused link after adding a site could make it live on another site. Update SmartLink Manager, then use the site switcher to check the link on **each site**. Turn **Enabled** off and save wherever the campaign should stay paused. The update prevents future accidental activation, but it can’t tell which sites you intended to enable in the past.

Test the public URL in a private window. You should reach the configured **404 Redirect URL**. A fresh request for the public QR image should return 404. If you still see an old page or image, check whether a browser or CDN is serving a cached copy.

## Why did a paused link go live after a CSV import?

An older export could contain `enabled=1` for a globally disabled link. Update SmartLink Manager and export a fresh file, or set `enabled` to `0` in each affected row of your saved CSV. Map that column during [import](../feature-tour/import-export.md#importing).

Earlier imports could also enable a link on sites missing from the file, including sites the importer couldn’t edit. Updating prevents this on new imports. It doesn’t change existing links.

If you already imported the copy, have someone with access to all sites check each one, including sites missing from the CSV. Switch **Enabled** off and save wherever the link should be paused. Importing the same slug again skips the existing link.

## What should I check after a CSV import warning?

Open the slug on each site named in the warning. Compare the destination URLs and **Enabled** switch with the CSV. A link can already work even if a later step failed. If the destination is wrong and visitors can reach it, turn off **Enabled** on that site while you correct it.

Check the remaining sites for the same slug too. A site can show a copy of the first row’s destination even when its own row never saved. Correct missing translations on the existing link. A new import skips any slug that already exists.

If you can’t find the slug, ask someone with access to all sites to check it. If it’s absent everywhere, upload the affected rows again and review the preview before confirming. If the warning returns, give your administrator the filename, import time, slug and site ID so they can check the logs.

Older versions could count the same row twice after an exception. Updating changes [future import totals](../feature-tour/import-export.md#import-history). It leaves previous history and saved links unchanged.

## Why does CSV preview show “Invalid site” or the wrong site?

Check the [site mappings](../feature-tour/import-export.md#multi-site-imports) against the destination installation. A mapped `siteHandle` takes priority when it has a value. Correct a renamed handle, or clear it and supply the destination’s numeric `siteId`. Leaving both blank selects the current site. Upload the corrected file and check **Site** in preview before importing.

Older versions could use the current site for an unknown handle or choose a different site when columns changed order. If you already imported the link, review its destinations and **Enabled** switch on each site. Save corrections on the existing link. Reimporting its slug skips it.

## Why is a new CSV link disabled on another site?

Only sites with successfully imported rows can start enabled. If you didn’t map a site column, the importer targeted the current site. Check the [multi-site import instructions](../feature-tour/import-export.md#multi-site-imports) and the import summary. To publish on another site, open the link there, check the copied destinations and dates, turn on **Enabled** and save.

## A smart link redirects unexpectedly or returns 404

**Symptom:** Visiting `/go/{slug}` takes you to the wrong page or returns a 404 error.

**Quick checks:**

1. **Is the smart link enabled?** Go to **SmartLink Manager** in the CP and confirm the link's status is **Enabled** (green). Disabled, pending, and expired links send visitors to the configured `notFoundRedirectUrl`, which defaults to `/`.

2. **Is the slug correct?** The URL segment must match the slug exactly. Check for typos, uppercase letters, or trailing slashes. Slugs are case-sensitive.

3. **Does the slugPrefix match?** The default prefix is `go`. If you changed `slugPrefix` in your config file, use the new prefix in your URL. Verify the setting in `config/smartlink-manager.php`:

    ```php
    return [
        'slugPrefix' => 'go',  // check this matches your URL
    ];
    ```

4. **Is the plugin installed and enabled?** Go to **Settings → Plugins** and confirm SmartLink Manager is installed and enabled.

5. **Is the route registered?** SmartLink Manager registers its routes on plugin load. If you recently installed the plugin without running a full Craft init, try clearing the Craft caches: **Utilities → Caches → Clear All Caches**.

6. **Are both SmartLink Manager and ShortLink Manager in root mode on the same host?** If both plugins have URL prefix disabled and share a host, root routes like `/{slug}` can collide. One plugin may capture requests meant for the other and trigger its own `notFoundRedirectUrl`.

---

## Twig says it cannot find `smartlink-manager/redirect`

If a public smart link or QR landing page fails with a Twig template loading error such as:

```text
Unable to find the template "smartlink-manager/redirect".
```

the starter templates have not been copied into your site's `templates/` folder, or the template path setting points at a custom location where no file exists.

Open **SmartLink Manager → Setup** and follow the template task, or run:

```bash title="PHP"
php craft smartlink-manager/setup/copy-templates
```

```bash title="DDEV"
ddev craft smartlink-manager/setup/copy-templates
```

The command installs a missing global fallback and skips copying when every enabled SmartLink Manager site already resolves the template. If you changed `redirectTemplate` or `qrTemplate`, make sure every enabled in-scope site can resolve either `templates/{siteHandle}/{configured-path}` or the global `templates/{configured-path}` fallback. Use the Craft site handle exactly; the site's language code is not substituted automatically.

If the setting contains `$ENV_VAR`, confirm that the variable is defined for both web and console processes and resolves to the intended relative path. SmartLink Manager keeps the raw expression in the setting but uses its effective value for Setup, copying, and public rendering. An undefined, empty, or incorrectly mapped value remains Missing. Explicit `.twig` and `.html` paths must match exactly; an explicit `.twig` path is not satisfied by a same-stem `.html` file.

For template source paths, manual copy commands, and available variables, see [Custom templates](../developers/custom-templates.md).

---

## QR Code Not Generating

**Symptom:** The QR endpoint (`/qr/{slug}`) returns a blank page, error, or 500.

**Quick checks:**

1. **Does Craft have an effective image driver?** PNG generation uses whichever raster driver Craft is configured to use: Imagick or GD. Check the available PHP extensions with:

    ```bash title="PHP"
    php -m | grep -E 'imagick|gd'
    ```

    ```bash title="DDEV"
    ddev exec "php -m | grep -E 'imagick|gd'"
    ```

    Make sure Craft's image driver configuration selects one of the installed extensions. SVG generation is independent of the raster driver, but PNG needs effective Imagick or GD support.

2. **Is QR code enabled on the smart link?** On the smart link edit page, confirm **QR Code Enabled** is checked.

3. **Is QR code enabled globally?** In **Settings → QR Codes**, confirm QR generation is not globally disabled.

4. **Is the logo asset valid?** PNG logos can be readable JPEG, PNG, or GIF Assets on local or remote volumes. SmartLink Manager asks Craft for a temporary copy, so the volume must be accessible to Craft. If the asset is missing, unreadable or unsupported, the QR code still works without the logo. If Craft temporarily loses access to the file, the next request that reaches Craft retries the overlay.

5. **Could the cached output be stale or damaged?** SmartLink Manager rejects invalid cached PNG/SVG data and regenerates it. If regeneration also fails, check the cache and renderer messages separately in the logs.

6. **Check the logs.** Go to **SmartLink Manager → Logs** (or **Utilities → Logs** if enabled). Renderer capability failures, logo/Asset-copy problems, and cache failures are logged separately.

---

## A QR Code Still Shows an Old Logo

Check the logo selected on the smart link first. A per-link selection takes priority over the default in **Settings → QR Codes**. If several links share the same artwork, replace the file through Craft’s **Assets** section so Craft records the change.

Request the public PNG directly from the origin. SmartLink Manager refreshes it when Craft replaces, trashes or restores the selected asset. If the origin shows the new artwork but the published page still shows the old image, check the browser and CDN caches. The public image allows up to 24 hours of caching. Refresh the affected URL there or let it expire.

See [Logo Overlay](../feature-tour/qr-codes.md#logo-overlay) for what happens when the asset is unavailable or permanently deleted.

---

## Public QR Query Parameters Do Not Change the Image

**Symptom:** Adding `size`, `format`, color, eye, module, margin, or logo parameters to a public `/qr/{slug}` or `/qr/{slug}/view` URL does not change the code.

**Expected behavior:** Public QR URLs always use the smart link's saved canonical QR settings. Change and save the QR fields on the smart link to change public output. The authenticated edit-page preview reflects unsaved styling at 150px, and its download menu supports exact preset and custom exports from 100–4096px. Public `download=1` remains available when downloads are enabled, but uses the saved size and style.

After upgrading from a version that generated public query-selected variants, go to **Utilities → SmartLink Manager** and clear the SmartLink Manager QR cache once. Use the plugin utility for this upgrade cleanup so unrelated application cache data is left alone.

For large print output, choose SVG from the authenticated edit-page download menu.

---

## A New Link Uses an Unexpected QR Size

**Symptom:** A newly created or imported smart link uses a different QR size than expected.

**Quick checks:**

1. **Check the effective global default.** `defaultQrSize` can be set in the Control Panel or overridden by `config/smartlink-manager.php`. Supported creation paths use the effective value when no size is supplied.
2. **Check for an explicit value.** A QR size supplied by the Control Panel, a mapped non-empty CSV column, or `craft.smartLinks.create({ qrCodeSize: ... })` overrides the default.
3. **Check when the link was created.** The global default initializes new links; it does not dynamically resize saved links. Edit and save an existing link if its canonical public QR output needs a different size.

CSV import preview and final persistence use the same resolution. Omitted, unmapped, empty, and whitespace-only QR-size cells use the effective default, while supplied values retain the importer's existing normalization and 100–1000px limits.

---

## Why does the Interactions total differ from my analytics report?

The **Interactions** column shows the running total for a smart link across all its sites. A report filtered to one site or date range can show fewer interactions. For example, two interactions on one site and one on another give the link a total of three on both sites.

Reload the list to see new interactions. An open page doesn’t update automatically. Clearing all analytics deletes the records and resets the totals for every link across all sites. You don’t need to clear analytics to refresh the list.

---

## Why are visits missing after I restore a smart link?

Restore the link from Trash, then open its **Analytics** tab. Check the report’s date range and site filter. The **Interactions** total covers all sites and can include visits older than your [retention period](../feature-tour/analytics.md#data-retention).

Trash keeps the link’s history, but scheduled cleanup still removes expired visits. Earlier versions could delete visit details as soon as you moved a link to Trash. Restoring the link or updating the plugin can’t reconstruct those visits from the counter. If you need the original details, check for an export or backup from before they were deleted.

---

## Analytics Not Recording Clicks

**Symptom:** Clicks happen but the analytics tab shows 0 clicks, or click counts don't increment.

**Quick checks:**

1. **Is the IP hash salt configured?** Open **SmartLink Manager → Setup** if the salt is missing. Public smart links can still resolve when templates are present, but setup remains incomplete and analytics privacy features are limited until the salt is configured. Set the salt with:

    ```bash title="PHP"
    php craft smartlink-manager/security/generate-salt
    ```

    ```bash title="DDEV"
    ddev craft smartlink-manager/security/generate-salt
    ```

2. **Is analytics enabled globally?** In **Settings → Analytics**, confirm **Enable Analytics** is on.

3. **Is analytics enabled on the specific smart link?** On the smart link edit page, confirm **Track Analytics** is checked.

4. **Are requests reaching the tracked hop?** SmartLink click analytics are written synchronously on the internal `smartlink-manager/redirect/go` action route, not via the Craft queue. If counts are missing, inspect plugin logs and confirm your redirect/QR flow is still reaching that action.

5. **Check the logs** for database write errors that might indicate a missing `smartlinkmanager_analytics` table or permission issue.

---

## Salt Command Cannot Update `.env`

**Symptom:** `smartlink-manager/security/generate-salt` reports that it could not write to `.env` and prints a `SMARTLINK_MANAGER_IP_SALT` assignment.

**What happened:** SmartLink Manager prepares and verifies the complete replacement in the same directory before replacing an existing `.env`. If that preparation or replacement fails, the original `.env` bytes and permissions remain unchanged. The command does not leave a persistent backup file.

**Fix:**

1. Copy the printed assignment to a secure place so the generated salt is not lost.
2. Check that the console process can read `.env` and create, write, change permissions on, and rename a file in the `.env` directory.
3. Check that the filesystem has enough available storage.
4. Correct the permission or storage issue, then rerun the command or add the printed assignment manually.

If `.env` was already incomplete or damaged by an older SmartLink Manager version that wrote directly to it, this command cannot reconstruct the missing content. Restore `.env` from your deployment source, secret manager, or backup, verify the restored settings, and then rerun the salt command.

---

## Scheduled Analytics Cleanup Does Not Reappear

SmartLink Manager schedules a recurring queue job for analytics cleanup. If the queue is empty after the cleanup job runs:

1. Confirm the queue worker is running.
2. Visit any CP page to let SmartLink Manager bootstrap the initial job.
3. Check that **Enable Analytics** is on.
4. Check that analytics retention is greater than `0`.

The queued job description shows when that specific queued row is due to run. Craft stores that description when the row is queued, so date/time format changes apply to newly queued rows. Existing delayed rows keep their old label until they run or are requeued. Queue labels stay compact: numeric months render numerically, while short and long month settings both render as short month names.

If a deployment or multiple web processes create duplicate pending cleanup rows, SmartLink Manager collapses the duplicate pending rows during bootstrap and keeps one row for the next scheduled run.

---

## Date Format Changes Do Not Appear in the Smart Links Index

The SmartLink Manager index uses the plugin date/time settings for its date columns, including **Post Date**, **Expiry Date**, **Date Created**, and **Date Updated**.

If a date-format setting does not appear to change the index:

1. Make sure you are changing **SmartLink Manager → Settings → Interface**, not only Craft's global locale preferences.
2. Check whether `config/smartlink-manager.php` sets `timeFormat`, `monthFormat`, `dateOrder`, `dateSeparator`, or `showSeconds`; config-file values override the CP settings.
3. Clear caches and reload the index.
4. Confirm the relevant column is enabled in the index column settings.

---

## Geo-Detection Not Working

**Symptom:** Country and city are blank in analytics even though clicks are recording.

**Quick checks:**

1. **Is geo-detection enabled?** In **Settings → Analytics → Geo Detection**, confirm **Enable Geo Detection** is on.

2. **Is the API provider configured?** Select a provider (`ip-api.com`, `ipapi.co`, or `ipinfo.io`). If using `ipapi.co` or `ipinfo.io`, an API key is required.

3. **Is the API reachable?** The Craft server must be able to make outbound HTTP requests to the provider's API. Check firewall rules or proxy settings on your server.

4. **Is the IP address a private/localhost address?** Local development requests (127.0.0.1, ::1, 192.168.x.x) cannot be geo-located automatically. SmartLink Manager leaves geo fields empty unless you set both defaults:

    ```bash
    SMARTLINK_MANAGER_DEFAULT_COUNTRY=US
    SMARTLINK_MANAGER_DEFAULT_CITY=New York
    ```

    If either value is missing or does not match a supported location, SmartLink Manager leaves the geo fields empty instead of inventing a fallback location.

5. **Have you hit the API rate limit?** Free tiers on geo APIs have request limits. Check the provider's dashboard for rate limit errors.

---

## SEOmatic Tracking Not Firing

**Symptom:** GTM/GA4 data layer events (`smart_links_redirect`, etc.) are not appearing.

**Quick checks:**

1. **Is the SEOmatic integration enabled?** In **Settings → Integrations**, confirm the SEOmatic toggle is on.

2. **Is SEOmatic installed and enabled?** Go to **Settings → Plugins** and confirm SEOmatic is installed. The integration option only appears when SEOmatic is present.

3. **Is your GTM/GA4 container configured?** SmartLink Manager pushes to SEOmatic’s configured GTM queue (`window.dataLayer` by default). GTM must be configured to listen for events with the names `smart_links_redirect`, `smart_links_qr_scan`, or `smart_links_button_click`.

4. **Did automatic navigation actually start?** `_redirect` is emitted when automatic navigation is initiated. If the automatic visit queued a selected redirect or QR-arrival event, the browser gives tracking a 2-second grace period before leaving. A desktop visit, missing platform destination, failed resolver, or supported `debug=1` pause should produce no redirect event. Choosing a button before automatic navigation is initiated produces `_button_click` instead. Choosing one during the tracking grace period cancels the pending automatic navigation, but its already-queued `_redirect` event remains; that event does not confirm arrival at the destination.

5. **Does the custom landing template include both helpers?** Render `{{ smartLink.renderRedirectSeomaticTracking() }}` once before `{{ smartLink.renderRedirectScript() }}`, outside any HTML tag attributes. Use `goUrls` for button links. Each selected event in **Settings → Integrations → SEOmatic** works independently.

6. **Are you testing a QR arrival or displaying its image?** Open the encoded landing URL with `?src=qr` to emit `_qr_scan`. The QR display page and image download do not represent a scan and emit no scan event. Automatic navigation afterward can emit a separate `_redirect` with QR source.

7. **Do the queue names match, and does GTM preserve queued events?** SmartLink Manager uses the active SEOmatic Google Tag Manager script’s **DataLayer Variable Name** for the rendered site, including environment-backed names. Inspect that queue: for example, `window.linkEvents` when the configured name is `linkEvents`, or `window.dataLayer` for the default. GTM initialization must preserve existing entries with `window.linkEvents = window.linkEvents || []` (using your actual queue name). Check the rendered script for the site you are testing, including any saved SEOmatic script customization; replacing the queue with an empty array discards events queued before GTM loads.

Use GTM Preview to identify the event and tag firing, then verify receipt in GA4. The automatic tracking grace period is bounded, so a blocked or very slow tag cannot hold the visitor indefinitely. A tag firing is not a delivery guarantee; privacy settings, consent, blockers, and navigation can affect browser analytics independently of SmartLink Manager's own server-side analytics.

## SmartLinks do not appear in SEOmatic Content SEO

**Symptom:** SEOmatic is installed, but SmartLinks are missing from **SEOmatic → Content SEO**, or only the title is available as a source field.

**Quick checks:**

1. **Is the SEOmatic integration enabled?** In **Settings → Integrations**, confirm the SEOmatic toggle is on. The content source is only registered when the integration is enabled.

2. **Did you recently enable it?** Clear SEOmatic metadata and sitemap caches, then reload the SEOmatic Content SEO screen.

3. **Are you looking for description or image source fields?** SEOmatic only lists actual Craft custom fields from the SmartLink field layout, plus SEOmatic's built-in title source. Native SmartLink properties such as the built-in description and image are not listed. Add a SEOmatic SEO field for per-link metadata, or add your own text/asset fields and map those fields in SEOmatic Content SEO.

---

## Custom redirect template uses the wrong host

**Symptom:** The smart link landing page loads, but its app-store or fallback buttons point at Craft's default host instead of your configured smart link base URL.

**Quick checks:**

1. **Use the generated URLs from the controller.** Custom redirect templates should use `goUrls.ios`, `goUrls.android`, `goUrls.fallback`, etc. for buttons, and `smartLink.renderRedirectScript()` for the automatic forward. Do not rebuild action URLs manually in Twig.

2. **Check debug mode in development.** With the shipped template (`{{ smartLink.renderRedirectScript() }}`), `?debug=1` works **only when `devMode` is enabled** — it does nothing on staging or production. In a `devMode` environment, add `?debug=1` to a rendered smart link URL to stop the browser before the auto-forward; the script then logs the resolver URL in the browser console, so you can confirm custom domains and multisite site parameters. To debug on staging without `devMode`, switch your custom template to `{{ smartLink.renderRedirectScript(true) }}` (allows `?debug=1` regardless of `devMode`). Otherwise diagnose caching from the **response headers** — `curl -sI 'https://example.com/go/your-link'` and check `x-cache` (a `HIT`, or a non-zero `age`, means a CDN served a cached copy) and `cache-control`.

3. **Check your base URL setting.** If `smartlinkBaseUrl` has no `{siteHandle}`, `{siteId}`, or `{siteUid}` token, SmartLink Manager adds the current link's site as a query parameter on generated tracking URLs.

---

## Cache Not Clearing

**Symptom:** QR codes or device detection results show stale data after changing settings.

**Quick checks:**

1. **For file-based cache** — confirm the Craft web process has write permission to the cache directory. Check `storage/runtime/` permissions:

    ```bash title="DDEV"
    ddev exec ls -la storage/runtime/
    ```

2. **For Redis cache** — confirm the Redis connection is active. Check `config/app.php` or `config/app.web.php` for the Redis component configuration and verify the host/port are reachable. If SmartLink Manager is set to Redis but Craft is not using a Redis-backed cache component, the plugin logs a cache-component warning and skips Redis-specific cache operations until the component is fixed.

3. **Clear manually** — go to **Utilities → SmartLink Manager** and use the **Clear Cache** button. Alternatively, use **Utilities → Caches → Clear All Caches** to flush all Craft caches.

4. **Check the `clearCache` permission** — users need the `smartLinkManager:clearCache` permission to clear the cache from the CP. Admins always have access.

If the Servd Asset Storage plugin is installed and enabled, SmartLink Manager queues targeted Servd static-cache purges for the public smart link URL and QR landing URL when a smart link is saved, deleted, renamed, or when SmartLink Manager caches are cleared. This helps clear stale cached redirect and QR landing responses after content changes. Purging only runs on Servd's own hosting — it also requires the PHP `redis` extension and Servd's runtime environment variables, with `ENVIRONMENT` set to exactly `development`, `staging`, or `production`; otherwise it is silently skipped (see [Integrations → Servd static cache](../feature-tour/integrations.md#servd-static-cache)).

---

## Settings Save Shows Numeric Field Errors

Numeric settings such as QR cache duration, device detection cache duration, QR size, logo size, and analytics retention must be whole numbers within the range shown in the field instructions.

If a settings save fails, keep the submitted form open and check the inline field errors. SmartLink Manager validates posted values before saving and does not partially save invalid settings.

---

## Smart Link or Import Row Rejected for Its URL or Markup

**Symptom:** Saving a smart link fails with a validation error on a URL field, or on the **Title** or **Description** ("… contains markup that is not allowed"). A CSV import marks rows as errors for the same fields.

**Cause:** SmartLink Manager validates link data before storing it, and the Control Panel form and the CSV importer enforce the same rules:

- **URLs** (platform URLs and the fallback URL) must be absolute `http://` or `https://` addresses. Other schemes — `mailto:`, `ftp:`, custom app/deep-link schemes, and executable schemes such as `javascript:` or `data:` — are rejected.
- **Title** and **Description** reject embedded HTML or script markup (for example a `<script>` tag or an HTML element with attributes). Plain text is fine — a lone `<` in everyday text like `price < $5` is not flagged.

**Fix:**

1. Use a full `https://` (or `http://`) URL for every platform and fallback link. For a non-web target such as a deep link, point the link at a web URL that performs the redirect rather than storing the custom scheme directly.
2. Remove HTML or script markup from the Title and Description and store plain text.
3. For imports, correct the flagged rows in your CSV and re-upload — the preview step lists each rejected row with its reason.

**Why it happens:** Restricting links to `http(s)` and rejecting markup in free-text fields prevents dangerous values (such as `javascript:` URLs or injected scripts) from being stored and later rendered.

---

## CSV Import Fails with "Failed to parse CSV"

**Symptom:** Uploading a CSV on the Import step fails immediately with "Failed to parse CSV: …" before any rows are previewed.

**Fix:**

1. **Is the file valid UTF-8 CSV?** Re-save the file as UTF-8 CSV from your spreadsheet tool. Excel's default encodings and stray BOMs are the most common cause.
2. **Is the file within limits?** Imports accept up to 4,000 rows and 5 MB per file.
3. **Is the delimiter detected correctly?** If auto-detection struggles, specify the delimiter (comma, semicolon, or tab) manually on the upload step.

**Why it happens:** In production the flash message intentionally shows a generic "An unexpected error occurred." — the underlying parse error is written to the plugin log. With `devMode` enabled, the flash message includes the real error instead. Check **SmartLink Manager → Logs** (or `storage/logs/`) for the specific cause.

---

## Multisite Custom Domain Resolves to Wrong Site

**Symptom:** In multisite, generated SmartLink URLs all resolve to one site unless the URL contains a site segment.

**Cause:** A non-tokenized `smartlinkBaseUrl` (for example `https://go.example.com`) generates identical URLs for all sites. Incoming requests are then resolved by host/current site context.

**Fix:** Use tokenized `smartlinkBaseUrl`:

```php
'smartlinkBaseUrl' => 'https://go.example.com/{siteHandle}',
```

Supported tokens: `{siteHandle}`, `{siteId}`, `{siteUid}`.

All three tokens are routable for redirects, QR images, and QR display pages. If a tokenized URL returns not found, confirm that the identifier still belongs to an enabled Craft site, SmartLink Manager is enabled for that site, and the exact site's link variant is active. QR routes do not borrow a matching slug from another site.

Use `{siteHandle}` for the most readable and portable troubleshooting path. Numeric `{siteId}` values can differ between environments after sites are created or imported in a different order. `{siteUid}` values remain stable through project config, but make the URL longer.

---

## Why are my selected smart links in the wrong order?

Older versions could save multiple selections in creation order, newest first. The original arrangement can’t be recovered automatically. After updating, open the entry, [move the links into the order you want](../feature-tour/smartlink-field.md#choosing-which-link-comes-first), save and reopen it.

If the field looks right but the page shows a different first link, check the template for [explicit sorting](../developers/fields.md#sorting-selected-links). A sort applied to the field query also affects later calls to `.one()` on that query.

## Why can I see a saved SmartLink but can’t select it again?

Craft’s [Link field](../feature-tour/integrations.md#craft-link-field-integration) keeps an existing selection when the smart link becomes unavailable. Before clearing it, check the site you’re editing, the global and site-specific enabled switches, the post date and the expiry date. You can leave the post date blank.

If you want to use the same link again, restore its availability and reopen the picker. If you’re only changing the page, you can keep the saved selection. Check the public destination separately before publishing a button.

## Why does my Link field still show the old title?

Check whether the [Link field](../feature-tour/integrations.md#craft-link-field-integration) has a custom label. Clear it to use the smart link’s title, then check the title on the site you’re viewing.

If your code saves a smart link and renders a button in the same request, read `ctaLink.label` again after the save succeeds. A title or element you stored in a variable before the save still holds the earlier value. If you also changed the slug and already rendered the URL, reload the field value before reading its URL again.

## Why does my smart link list run a query for every row?

A standard [smart link query](../developers/template-variables.md) loads localized destinations with the links. If your template looks up each link again inside a loop, read `link.title`, `link.description` and `link.fallbackUrl` directly from the results instead. Loading an image asset or an author can still trigger a separate query.

If saving a page with many [Link fields](../feature-tour/integrations.md#craft-link-field-integration) is slow, check how many references the page validates. Each check looks up the ID on the current site, including repeated selections.

## "No Smart Links Found" When Querying in Templates

**Symptom:** `craft.smartLinks.all()` returns an empty array even though smart links exist in the CP.

If you imported the links without a post date, leave that field empty. Enabled queries include undated links automatically. Check the site’s enabled switch and the expiry date before editing or re-importing any rows.

**Quick checks:**

1. **Default status filter** — by default, `craft.smartLinks.all()` only returns **enabled** smart links. If all your links are disabled, pending, or expired, the result will be empty. Use `.status(null)` to return all:

    ```twig
    {% set links = craft.smartLinks.find().status(null).all() %}
    ```

2. **Site scope** — in a multi-site setup, queries default to the current site. Smart links created under a different site won't appear. Use `.site('*')` to query across all sites:

    ```twig
    {% set links = craft.smartLinks.find().site('*').all() %}
    ```

3. **Permissions** — anonymous Twig queries are not restricted by user permissions, but if you're debugging from a logged-in user context, confirm no unexpected permission checks are filtering results.

## SQL Errors on PostgreSQL (Column Does Not Exist / Ambiguous)

```text
SQLSTATE[42703]: column "..." does not exist
SQLSTATE[42702]: column reference "..." is ambiguous
```

Either of these on a PostgreSQL install — in analytics pages, dashboards, or tracking — means you're on a version whose SQL was only exercised on MySQL. PostgreSQL folds unquoted identifiers to lowercase and resolves upsert column references differently; MySQL surfaces neither, so the issues were invisible there.

**Fix:** Update to the latest version. All plugin SQL is now dialect-safe on both MySQL and PostgreSQL.
