# Analytics

SmartLink Manager records a click event every time a smart link is followed, capturing device type, geography, language, referrer, and click type — all without requiring a third-party analytics service.

## What you'll use it for

- **Campaign reporting** — see total clicks, unique visitors, and trends over any date range, per link.
- **Audience insight** — break clicks down by device, OS, country, city, and language to learn who's engaging.
- **Channel attribution** — read referrers to see which sites and campaigns send traffic.
- **Privacy-friendly tracking** — keep first-party click data in your own database, with IP anonymization and a configurable retention window.

## What Gets Tracked

Each click event records:

| Data Point | Description |
|------------|-------------|
| **Device type** | Phone, tablet, desktop, smart TV, etc. |
| **OS** | iOS, Android, Windows, macOS, Linux, etc. |
| **Browser** | Chrome, Safari, Firefox, Samsung Internet, etc. |
| **Traffic type** | Human, system, or bot traffic based on user-agent detection |
| **Agent** | Bot/system-agent name, category, and producer when detected |
| **Country** | Visitor's country (requires geo-detection enabled) |
| **City** | Visitor's city (requires geo-detection enabled) |
| **Detected language** | Detected browser language code captured with device analytics |
| **Referrer** | HTTP referrer URL |
| **Click type** | `redirect` (followed the link), `qr_scan` (scanned QR), `button_click` (SEOmatic event) |
| **Site** | Which Craft site the smart link belongs to |
| **Timestamp** | When the click occurred |

## Enabling and Disabling Analytics

Analytics can be toggled at two levels:

**Globally** — in **Settings → Analytics**, toggle **Enable Analytics**. When disabled globally, no clicks are recorded for any smart link.

**Per link** — on the smart link edit page, toggle **Track Analytics**. This lets you selectively disable tracking on specific links without affecting others.

```php
// config/smartlink-manager.php
return [
    'enableAnalytics' => true,  // global toggle
];
```

> [!IMPORTANT]
> The `SMARTLINK_MANAGER_IP_SALT` environment variable must be set before analytics will record clicks. See [Quickstart](../get-started/quickstart.md) for how to generate it.

## IP Anonymization

SmartLink Manager never stores raw IP addresses. Instead, it stores a one-way SHA-256 hash of the IP address combined with the salt from `SMARTLINK_MANAGER_IP_SALT`. This means:

- The same visitor generates the same hash → unique visitor counting works
- The hash cannot be reversed to recover the IP address → GDPR-friendly
- If you rotate the salt, all existing hashes become unresolvable (this is intentional — it provides a "right to be forgotten" mechanism)

Enable full anonymization (truncate the IP before hashing) in **Settings → Analytics → Anonymize IP Address**:

```php
// config/smartlink-manager.php
return [
    'anonymizeIpAddress' => true,
];
```

When `anonymizeIpAddress` is `true`, the last octet of IPv4 addresses (and the last 80 bits of IPv6 addresses) are zeroed before hashing, reducing precision further.

## Geo-Detection

Country and city data require an external geo-detection API. Configure it in **Settings → Analytics → Geo Detection**:

| Setting | Description |
|---------|-------------|
| `enableGeoDetection` | Toggle geo lookups on/off |
| `geoProvider` | API provider: `'ip-api.com'`, `'ipapi.co'`, or `'ipinfo.io'` |
| `geoApiKey` | API key (required by ipapi.co and ipinfo.io; free tier for ip-api.com) |

```php
// config/smartlink-manager.php
return [
    'enableGeoDetection' => true,
    'geoProvider'        => 'ip-api.com',
    'geoApiKey'          => null,  // not required for ip-api.com free tier
];
```

Private/local IP addresses cannot be geolocated automatically. Set both defaults to record a local test location:

```bash
# .env
SMARTLINK_MANAGER_DEFAULT_COUNTRY=US
SMARTLINK_MANAGER_DEFAULT_CITY=New York
```

If either value is missing or unsupported, SmartLink Manager leaves local/private IP geo fields empty instead of inventing a fallback location.

## Data Retention

By default, click data is retained for 90 days. Configure a different retention period in **Settings → Analytics → Retention** (set to `0` for unlimited):

```php
// config/smartlink-manager.php
return [
    'analyticsRetention' => 365,  // keep data for 365 days (0 = unlimited)
];
```

When a retention period is set, SmartLink Manager runs a `CleanupAnalyticsJob` queue job to purge old records. Cleanup runs automatically on a schedule — you can also trigger it manually from the **Utilities** panel.

## Analytics Dashboard

The analytics dashboard is available in the **SmartLink Manager** CP section under **Analytics**.

![SmartLink Manager analytics dashboard](../images/analytics-dashboard.webp)

It shows:

- **Summary stats** — total clicks, unique visitors, top devices, top countries
- **Click trend chart** — clicks over time (configurable date range)
- **Device breakdown** — pie or bar chart of device types
- **Traffic type** — human, system, and bot traffic split
- **Top agents** — known bots and first-party system agents such as cache warmers
- **Geographic map** — country-level click distribution
- **Top links** — most-clicked smart links in the selected period
- **Referrer breakdown** — where traffic is coming from

The dashboard date range filter applies to all charts and stats simultaneously.

The **Source** column in **Latest Interactions**, the individual link’s **Analytics** tab and analytics exports shows **GraphQL** for tracked [GraphQL resolutions](../developers/graphql.md). In **Top Links**, **Direct Visits** counts every interaction except QR scans, so it includes GraphQL visits.

## Redirect Tracking Under Cache

SmartLink Manager records redirect and QR-scan analytics on the internal `smartlink-manager/redirect/go` action route before the final redirect is issued.

This matters because:

- the public redirect or QR page can be cached independently
- the tracked hop itself is the server-side analytics write
- when analytics are active, the final redirect response from that route uses `no-store` headers

That tracked-hop architecture is why SmartLink redirect and QR analytics remain reliable under cache in the normal flow.

## Exporting Analytics Data

Export click data from the analytics dashboard using the **Export** button. Three formats are available:

| Format | Use |
|--------|-----|
| **CSV** | Spreadsheet import, raw data analysis |
| **Excel** | Formatted spreadsheet with column headers |
| **JSON** | API consumers, programmatic processing |

Exports respect the currently active date range and site filters. The `exportAnalytics` permission is required to export. Export rows include device brand and model, OS, browser with version and engine, detected language, traffic type, robot and system-agent flags, bot name, bot category, bot producer, and the user agent — plus optional country and city when geolocation is enabled, and SmartLink-specific columns such as click type and platform/button.

Excel keeps link names, destinations and device versions as text. For example, you can filter for OS version `12.10` separately from `12.1`.

## What happens to analytics in Trash?

Moving a smart link to Trash keeps its **Interactions** total and the individual visits recorded for each site. Those visits still count toward dashboard totals, but exports omit links in Trash. Restore the link to include its remaining visits in exports again. New visits add to its existing total.

The retention period still applies in Trash. Cleanup removes old visits without reducing the running total. Permanently deleting the link, either yourself or through Craft’s garbage collection, removes its remaining history across all sites.

## Clearing Analytics Data

> [!CAUTION]
> Clearing analytics is permanent and cannot be undone.

Use **Utilities → SmartLink Manager → Clear All Analytics** to delete visits and reset interaction totals for every link across all sites, including links in Trash. This action requires the `clearAnalytics` permission.

## Multi-Site Analytics

Each click is associated with the Craft site the smart link belongs to. The analytics dashboard includes a site filter when running a multi-site installation, letting you view analytics per site or across all sites combined.

## Analytics in Templates

Retrieve analytics data for a specific smart link in your Twig templates using `craft.smartLinks.getAnalytics()`:

```twig
{% set stats = craft.smartLinks.getAnalytics(smartLink, {
    from: now|date_modify('-30 days'),
    to: now
}) %}

<p>{{ stats.totalClicks }} clicks in the last 30 days</p>
```

See [Template Variables](../developers/template-variables.md) for the full `getAnalytics()` API.
