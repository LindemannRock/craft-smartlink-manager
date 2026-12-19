# Element Queries

SmartLink Manager provides a `SmartLinkQuery` class for querying smart link elements in PHP and Twig. It extends Craft's standard `ElementQuery` and supports all built-in Craft query parameters in addition to smart link-specific ones.

## Basic Usage

In Twig, access queries through `craft.smartLinks`:

```twig
{# All enabled smart links #}
{% set links = craft.smartLinks.all() %}

{# One smart link by slug #}
{% set link = craft.smartLinks.slug('my-app').one() %}

{# First enabled smart link #}
{% set link = craft.smartLinks.active().one() %}
```

In PHP, use the element query directly:

```php
use lindemannrock\smartlinkmanager\elements\SmartLink;

$links = SmartLink::find()
    ->trackAnalytics(true)
    ->limit(10)
    ->all();
```

## Localized titles

Choose the site whose title you want to display. By default, `one()` and `all()` use that site’s title for both elements and array rows. For example, if the German title is “Birchwood”, this query returns “Birchwood” even when the English title is “Alderwood”.

```twig
{% set row = craft.smartLinks.find().site('de').title('Birchwood').asArray().one() %}
{% if row %}
    {{ row.title }}
{% endif %}
```

Replace `de` with your site handle. If you use `select()` in PHP, choose `elements_sites.title` for the localized title. An explicit selection of `smartlinkmanager.title` reads a shared value that can change when another site saves the link.

**Upgrading an event listener?** On default queries, `SmartLinkQuery::EVENT_BEFORE_POPULATE_ELEMENT` now receives the site title in `$event->row['title']`. During `SmartLink::EVENT_INIT`, `$event->sender->title` starts with that value unless a listener changed it. Older versions could supply the shared title at both points.

If your listener chooses a fallback URL by title, test it on sites with different translations. Setting a non-null `fallbackUrl` during initialization skips the automatic loading of localized content. Otherwise, SmartLink Manager applies the saved site content after initialization and can replace a title set by your listener.

## Smart Link-Specific Parameters

These parameters are in addition to all standard Craft element query parameters (`id`, `title`, `status`, `orderBy`, `limit`, `offset`, `site`, etc.).

| Parameter | Type | Description |
|-----------|------|-------------|
| `slug` | `string\|string[]` | Filter by smart link slug |
| `trackAnalytics` | `bool\|null` | Filter by whether analytics tracking is enabled |
| `qrCodeEnabled` | `bool\|null` | Filter by whether QR code generation is enabled |

> [!NOTE]
> Smart links use a private `_smartLinkSlug` column in the plugin's own table, not the standard `elements_sites.slug` column. The `slug` parameter on the query correctly targets this internal column. Do not attempt to query by `elements_sites.slug` directly.

## Status Filtering

By default, queries return enabled links for the current site. A link with no `postDate` qualifies immediately if it’s enabled and hasn’t expired. This also applies to existing CSV imports, so lists and counts can grow without any records changing.

When you use `status(null)`, check `link.status` before showing a destination. Craft’s `link.enabled` flag is global, and `link.getEnabledForSite()` reads the site switch. Either can be off. For example, a disabled single-site link can have its site switch on while its global flag is off. Use `link.url` for a public link. It returns `null` while the link is disabled, pending or expired.

Queries use the last second of the current minute as the cutoff. A post date at the cutoff qualifies, and an expiry at the cutoff excludes the link. Redirects check the current time, so they can differ from a list during the minute a link starts or expires.

```twig
{# Only enabled links (live, not pending or expired) #}
{% set links = craft.smartLinks.status('enabled').all() %}

{# Only disabled links #}
{% set links = craft.smartLinks.status('disabled').all() %}

{# Pending links (postDate is in the future) #}
{% set links = craft.smartLinks.status('pending').all() %}

{# Expired links (dateExpired has passed) #}
{% set links = craft.smartLinks.status('expired').all() %}

{# Any status #}
{% set links = craft.smartLinks.status(null).all() %}
```

The `active()` shortcut on the Twig variable returns only enabled links:

```twig
{% set links = craft.smartLinks.active().all() %}
```

## Examples

### Get a Smart Link by Slug

```twig
{% set link = craft.smartLinks.getBySlug('my-app') %}
{% if link %}
    <a href="{{ link.getUrl() }}">{{ link.title }}</a>
{% endif %}
```

### Get All Links with QR Codes Enabled

```twig
{% set qrLinks = craft.smartLinks.qrCodeEnabled(true).all() %}
{% for link in qrLinks %}
    <img src="{{ link.getQrCodeUrl() }}" alt="{{ link.title }}">
{% endfor %}
```

`getQrCodeUrl()` returns the canonical public image URL. Public style options passed to this helper are discarded; set the link's QR fields to change visitor-facing output. Trusted server-side code can still use `getQrCode()` or `getQrCodeDataUri()` with rendering options.

If `smartlinkBaseUrl` uses `{siteHandle}`, `{siteId}`, or `{siteUid}`, the helper expands the token from the element's site and the resulting public QR route resolves that exact site variant. Numeric site IDs can differ between environments; site UIDs are stable but longer.

### Get Links That Are Tracked

```twig
{% set trackedLinks = craft.smartLinks.trackAnalytics(true).orderBy('title').all() %}
```

### Count Total Smart Links

```twig
{% set total = craft.smartLinks.status(null).count() %}
<p>{{ total }} smart links in total</p>
```

### Eager Loading

If a list shows the image filename and author for every link, ask for both when you build the query. Start with `active()` for enabled links or `find()` to choose your own filters.

```twig
{% set links = craft.smartLinks.active()
    .with(['image', 'author'])
    .all() %}

{% for link in links %}
    {% if link.image %}{{ link.image.filename }}{% endif %}
    {% if link.author %}{{ link.author.fullName }}{% endif %}
{% endfor %}
```

In PHP, use `SmartLink::find()->with(['image', 'author'])->all()`. Each link still returns a single Asset or User through `getImage()` and `getAuthor()`. If the related element is unavailable, the getter returns `null`.

Request just `.with(['image'])` or `.with(['author'])` if you only display one of them. Craft groups links by site, so a list spanning several sites can require several batches. Loading an image record does not download the file or generate a transform.

These two shortcuts support plain handles. Aliases, nested paths, counts and custom criteria do not preload these getters. The image lookup uses the current site, just like a regular image lookup. If you switch sites or another process updates a user or image, run the query again for fresh values.

Omit `with()` when you only need link titles or URLs. Without an explicit request, each link looks up a relation on first access and reuses the result.

### Changing the Author or Image in PHP

If you reuse a smart link, set `authorId` or `imageId` before you read the new relation. The next call to `getAuthor()` or `getImage()` looks up the new ID, even if you loaded the original with `with()`. Setting the ID to `null` clears the relation.

Repeated reads with the same ID return the same object or `null`. If a save fails validation, the getters still reflect your edits. Query the link again by ID and site to check what Craft saved.

Saving a different `imageId` updates the image title and filename that Craft can search for that site. Clearing the image removes both keywords. You can leave the smart link’s title alone. If Craft queues indexing, searches reflect the change once the job runs. Passing `updateSearchIndex: false` to Craft’s `saveElement()` skips the update.

## Standard Craft Parameters

All standard Craft element query parameters work on `SmartLinkQuery`. Commonly used ones:

| Parameter | Example |
|-----------|---------|
| `id` | `.id(42)` |
| `title` | `.title('My App*')` |
| `orderBy` | `.orderBy('title ASC')` |
| `limit` | `.limit(10)` |
| `offset` | `.offset(20)` |
| `site` | `.site('english')` |
| `siteId` | `.siteId(1)` |
| `with` | `.with(['image'])` |

See the [Craft element query documentation](https://craftcms.com/docs/5.x/element-queries.html) for the full list.
