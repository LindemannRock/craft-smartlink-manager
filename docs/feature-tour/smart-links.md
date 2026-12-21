# Smart Links

A smart link is a Craft element that holds platform-specific destination URLs and routes visitors to the right one based on their device.

## What a Smart Link Is

Smart links are first-class Craft elements — they have slugs, titles, statuses, publish dates, expiry dates, and full support for multi-site. Each smart link generates a public redirect URL at `/{slugPrefix}/{slug}` (default: `/go/{slug}`) that detects the visitor's device and immediately redirects them to the appropriate destination.

You create and manage smart links in **SmartLink Manager** in the Craft control panel, the same way you work with entries.

## Finding links after a bulk import

The Smart Links list and the link picker default to **Post Date**, newest first. If you import a batch with the same date or leave every date blank, you can still page through the batch without skipping links. Craft keeps your other sort choices, then uses the element ID to settle any remaining ties.

To find a particular link, select its site and search for its title or slug. If someone imports or edits links while you’re paging through the list, [start again from the first page](../resources/troubleshooting.md#why-did-a-link-appear-twice-or-disappear-between-pages).

## What you'll use it for

- **App marketing** — one link that lands iOS visitors in the App Store, Android visitors in Google Play, and everyone else on a fallback page.
- **Multi-store apps** — reach Huawei AppGallery and Amazon Appstore audiences alongside the major stores, from the same link.
- **Scheduled launches** — set a publish date so a link goes live the moment a campaign starts, and an expiry date so it retires itself.

## Creating and Editing Smart Links

Go to **SmartLink Manager → New SmartLink** to create a link.

![Creating a smart link in the Craft control panel](../images/smart-links-create.webp)

The edit screen has these main fields:

| Field | Description |
|-------|-------------|
| **Title** | Internal name shown in the CP listing |
| **Slug** | The URL segment used in `/{prefix}/{slug}` — must be unique |
| **Description** | Optional internal note about this link |
| **Fallback URL** | Where to send visitors when no platform-specific URL matches |
| **Enabled** | Whether this link accepts redirects |
| **Track Analytics** | Whether clicks on this link are recorded |
| **QR Code Enabled** | Whether the QR code endpoint is active for this link |
| **Hide Title** | Controls whether the title is shown on the QR display page |

### Where a new link goes live

On a multisite installation, **Enabled** controls the site you’re viewing. When you save a new link in the control panel, Craft also creates a version for each other site. Sites you can’t edit start disabled. Other sites you can edit start enabled, even if you switch off the first site.

For example, if you can edit German and French but not English, saving a new German link with **Enabled** off leaves German and English off. French can go live immediately. To prepare a campaign before launch, set a future **Post Date** before the first save. Then check each site and turn off any version that should stay paused.

These defaults apply only when you create the link. Changing an editor’s [site permissions](../developers/permissions.md#multisite-the-native-editsite-permission) later leaves existing switches in place.

## Duplicating a Smart Link

To reuse a campaign’s destinations, select one or more links in **SmartLink Manager** and choose **Actions → Duplicate**. You need permission to create smart links and, on a multi-site installation, to edit the site you’re viewing.

Each selected link gets one copy with a new slug shared across sites. For example, if `launch` and `launch-1` are taken, duplicating `launch` from the German site creates `launch-2`. The German and English versions keep their own titles and destinations. Existing references still point to the original.

The copy keeps the original **Author** and **Post Date**. If either is blank, Craft uses your account for a missing author and the time you duplicate the link for a missing post date. These values are shared across all sites. For example, duplicating an undated CSV import gives the copy a post date and leaves the original undated.

**Check where the original is live before you duplicate it.** The copy can go live immediately on every site where the original is live, including sites you can’t edit. If the new campaign should run only in German, check the other sites with an editor who has access before making the copy. To prepare a campaign privately, [create a new link with a future post date](#where-a-new-link-goes-live) and review each site before launch.

## Platform-Specific URLs

The core of a smart link is its platform URL table. Add a URL for any platform you want to target:

| Platform | Typical Destination |
|----------|-------------------|
| **iOS** | Apple App Store listing URL |
| **Android** | Google Play Store listing URL |
| **Huawei** | Huawei AppGallery listing URL |
| **Amazon** | Amazon Appstore listing URL |
| **Windows** | Microsoft Store or Windows download page |
| **Mac** | Mac App Store or macOS download page |
| **Fallback** | Universal fallback — any unmatched device lands here |

Leave a platform field blank and that platform falls through to the next available match. If no platform matches at all, the visitor is sent to the Fallback URL. If no Fallback URL is set, a 404 is returned.

### Fallback Chain

SmartLink Manager resolves the redirect URL in this order:

1. Exact platform match (e.g., iOS URL for iOS visitors)
2. Related platform fallback (e.g., Huawei → Android if no Huawei URL is set)
3. Fallback URL
4. 404

## URL Structure

Smart links are accessible at two URL patterns:

| Pattern | Purpose |
|---------|---------|
| `/{slugPrefix}/{slug}` | Redirect landing — detects device and redirects (default: `/go/{slug}`) |
| `/{qrPrefix}/{slug}` | Serves the raw QR code image (default: `/qr/{slug}`) |
| `/{qrPrefix}/{slug}/view` | QR code display page with title and download button |

Configure the prefixes in **Settings → General**:

```php
// config/smartlink-manager.php
return [
    'slugPrefix' => 'go',   // default
    'qrPrefix'   => 'qr',   // default
];
```

### Custom Domain @since(5.22.0)

You can serve smart links from a dedicated custom domain like `go.myapp.com`. See [Custom Domain](custom-domain.md) for single-site and multisite configuration.

## Element Statuses

Smart links support four statuses, matching the standard Craft element lifecycle:

| Status | Color | When |
|--------|-------|------|
| **Enabled** | Green | The link is live and accepts redirects |
| **Disabled** | Red | The link is switched off globally or on this site |
| **Pending** | Orange | `postDate` is set to a future date — not yet live |
| **Expired** | Grey | `dateExpired` has passed |

To pause one link, open it on the affected site, turn **Enabled** off and save. To pause several links, select them in the Smart Links list and choose **Set status** → **Disabled**. Refresh the list to confirm their status. Choose **Enabled** to resume the campaign. The original launch and expiry dates still apply.

On a multisite installation, **Disabled** changes only the selected site. If two editors resume a paused campaign on different sites, both selected sites can go live. Other sites stay off until you enable them.

If someone pauses or resumes a campaign before you submit your edits, leave **Enabled** untouched to keep their change. Coordinate destination edits with other editors because saving an older form can replace their URLs. If a [status change fails](../resources/troubleshooting.md#the-status-could-not-be-updated), check which sites still need attention.

If you add a second Craft site, links you paused on the original site stay off on both sites. Editing a title or resaving the links won’t restart a campaign. To resume it in one language, select that site in the Smart Links list and choose **Enabled**. Repeat on each additional site where the campaign should run. Links that were already live still follow their usual site propagation rules.

Existing Craft Link fields can keep their references. Visitors who follow a disabled, pending or expired link go to the configured **404 Redirect URL**, and public QR requests return 404. [Check a disabled link](../resources/troubleshooting.md#a-disabled-link-still-opens-its-destination) if it still opens the campaign.

An enabled link with no post date is available immediately. Set a future `postDate` to schedule a launch, or set `dateExpired` to retire the link when a campaign ends. The expiry date still applies if the post date is empty.

## Image Attachments

Each smart link can have an associated image asset. This image is used on the QR code display page and can be rendered in templates via `smartLink.getImage()`.

Configure the `imageSize` property to control the size at which the asset transform is applied.

## Custom Redirect Templates

By default, SmartLink Manager handles redirects internally with a 302 response. If you need to customize the redirect experience — for example, to show an interstitial page or fire custom JavaScript before the redirect — you can override the redirect template.

The following variables are available in the redirect template:

| Variable | Type | Description |
|----------|------|-------------|
| `smartLink` | `SmartLink` | The smart link element being followed |
| `device` | `DeviceInfo` | The detected device information |
| `goUrls` | `array` | Tracked button URLs keyed by platform: `ios`, `android`, `huawei`, `amazon`, `windows`, `mac`, `fallback`. Each one is a tracked `smartlink-manager/redirect/go` action URL that records the click server-side before redirecting. |
| `source` | `string` | Traffic source for this view: `direct` or `qr` (from the `?src=` query parameter). |

> [!IMPORTANT]
> Point your platform buttons at the `goUrls` values, **not** `smartLink.getUrl()` — the `goUrls` route through the tracked hop so the click is recorded before the visitor is sent on. For the automatic forward, use `smartLink.renderRedirectScript()`. See [Device Detection](device-detection.md#redirect-template-variables) and [Custom templates](../developers/custom-templates.md#cache-safe-auto-redirect) for complete examples.

## Querying Smart Links in Templates

Use `craft.smartLinks` to query smart links in your Twig templates:

```twig
{# Get a single smart link by slug #}
{% set link = craft.smartLinks.getBySlug('my-app') %}

{# Get all enabled smart links #}
{% set links = craft.smartLinks.active().all() %}

{# Render the public redirect URL #}
<a href="{{ link.getUrl() }}">Download our app</a>
```

See [Template Variables](../developers/template-variables.md) for the full query API.

## Limitations

- Slugs must be unique across all sites — there is no per-site slug scoping
- Platform detection depends on the `User-Agent` header — clients that send no user agent fall through to the fallback URL
