# Fields

SmartLink Manager provides a **SmartLinkField** — a custom element picker field that lets editors attach smart links to any Craft element.

## SmartLinkField

The SmartLinkField is a standard Craft element relation field. Add it to any field layout through **Settings → Fields → New Field → SmartLink Manager → SmartLink**.

### Field Settings

| Setting | Type | Default | Description |
|---------|------|---------|-------------|
| **Limit** | `int\|null` | `null` | Maximum number of smart links that can be selected (null = unlimited) |
| **Allow Multiple** | `bool` | `false` | Whether multiple smart links can be selected |
| **Selection Label** | `string` | `'Add a smart link'` | The label text shown on the "Add" button |

### Template Usage

The field returns a `SmartLinkQuery` in Twig. Use `.one()` to get a single element or `.all()` to get a list:

```twig
{# Single smart link (limit: 1 field) #}
{% set smartLink = entry.smartLinkField.one() %}
{% if smartLink %}
    <a href="{{ smartLink.getUrl() }}">{{ smartLink.title }}</a>
{% endif %}

{# Multiple smart links #}
{% set smartLinks = entry.smartLinkField.all() %}
{% for smartLink in smartLinks %}
    <a href="{{ smartLink.getUrl() }}">{{ smartLink.title }}</a>
{% endfor %}
```

### Sorting selected links

For multiple selections, `.ids()` and `.all()` follow the saved order, and `.one()` returns the first matching link. An explicit `orderBy()` or `addOrderBy()` takes precedence. Clone the field query if you need a sorted list and the editor’s first choice on the same page.

```twig
{% set links = entry.smartLinkField %}
{% set newest = clone(links).orderBy('elements.dateCreated DESC').all() %}
{% set featured = links.one() %}
```

Craft uses fixed ordering for lists of two or more IDs. If you replace the IDs with `id([...])`, the new list can determine the order. Clearing the IDs with `id(null)` while fixed ordering is active can return no results. To change membership deliberately, call `fixedOrder(false)` on a clone before changing the IDs, or start a [standalone query](element-queries.md).

### Frontend Rendering

`SmartLinkField` returns related `SmartLink` elements, so you can render their URLs, images, and QR helpers directly:

```twig
{% for smartLink in entry.smartLinkField.all() %}
    {% if smartLink.status == 'enabled' and smartLink.url %}
        <a href="{{ smartLink.url }}">{{ smartLink.title }}</a>
    {% endif %}
{% endfor %}
```

### Status-Aware URLs

Use `smartLink.url` for a frontend link only when the smart link is enabled. Expired or disabled smart links return `null` for `url`.

If you need the public redirect path regardless of status, use `smartLink.redirectUrl` instead:

```twig
{% set smartLink = entry.smartLinkField.one() %}

{% if smartLink %}
    {% if smartLink.url %}
        <a href="{{ smartLink.url }}">{{ smartLink.title }}</a>
    {% endif %}

    <code>{{ smartLink.redirectUrl }}</code>
{% endif %}
```

### Checking if a Field is Set

Since the field returns a query object, always check the result of `.one()` before using it:

```twig
{% set smartLink = entry.smartLinkField.one() %}
{% if smartLink %}
    {# Link is set and the element exists #}
    <a href="{{ smartLink.getUrl() }}">{{ smartLink.title }}</a>
{% endif %}
```

### Full Example

A common pattern is rendering a download button on a product entry using a SmartLink field:

```twig
{% set downloadLink = entry.downloadSmartLink.one() %}

{% if downloadLink %}
    <div class="download-buttons">
        {% if downloadLink.iosUrl %}
            <a href="{{ downloadLink.getUrl() }}" class="btn btn--ios">
                Download on the App Store
            </a>
        {% endif %}

        {% if downloadLink.androidUrl %}
            <a href="{{ downloadLink.getUrl() }}" class="btn btn--android">
                Get it on Google Play
            </a>
        {% endif %}

        <a href="{{ downloadLink.getUrl() }}" class="btn btn--fallback">
            Download Now
        </a>
    </div>
{% endif %}
```

> [!TIP]
> The `getUrl()` method always returns the smart link's public redirect URL. Visitors who click it are automatically detected and routed to the correct platform. You don't need to write device-detection logic in your template.

## Craft Link Field Integration

SmartLink Manager registers a **SmartLink** option in the type selector of Craft's native [Link field](https://craftcms.com/docs/5.x/reference/field-types/link.html) (available in Craft CMS 5.3+).

This is separate from the SmartLinkField — it allows editors to pick a smart link in any Link field alongside URLs, entries, categories, and assets.

```twig
{# Link field returns the public redirect URL of the selected smart link #}
<a href="{{ entry.ctaLink.url }}">{{ entry.ctaLink.text }}</a>
```

See [Integrations](../feature-tour/integrations.md) for setup details.

See [Element Queries](element-queries.md) for the full query API.

### Checking multiple SmartLink references

When importing several Link field values for one site, call `SmartLinkType::validateValues(array $values): bool` to check them together. Pass the serialized `value` strings from SmartLink selections. A raw ID, a URL or the whole field array will fail.

```php
// $field is a Craft Link field configured to allow SmartLink selections.
$provider = $field->getLinkTypes()['smartLink'];
$values = ['{smartLink:42@1:url}', '{smartLink:73:url}'];
$valid = $provider->validateValues($values);
```

The result is `true` for an empty list or when every reference exists on the current site. If you get `false`, use `validateValue($value, $error)` on individual strings to get a translated error. Craft still uses that single-value check for normal field saves.

Run a separate check for each site. In the control panel, the posted `siteId` takes precedence over the `site` query handle. Otherwise the current Craft site applies, including on the front end and in console commands. Even the first reference above must exist on the site being checked, regardless of `@1`. A label displayed from a fallback site doesn't establish that the local version exists.

Disabled, scheduled and expired links can pass. Deleted links fail. Check publication, picker restrictions and permissions separately before offering a link to an editor.

The provider checks up to 250 distinct IDs per query. Leading zeros and different site suffixes on the same ID add no extra lookups. If an ID exceeds 2,147,483,647, the provider checks the list individually in order. A database range error can propagate just as it would for a single value.
