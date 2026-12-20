# SmartLink Field

The SmartLink Field is a custom Craft field type that lets editors attach smart links to any element (entries, products, categories, etc.). It works like a standard Craft element picker — select one or more existing smart links from a modal.

## What It Does

When you add a SmartLink Field to an entry's field layout, editors can pick from existing smart links using the familiar Craft element selector. The field stores a relation to the selected smart link(s), so you can render the smart link's redirect URL, QR code, or analytics data directly in your templates.

## What you'll use it for

- **Attach links to content** — give an entry, product, or category its own smart link to render a download button or QR code.
- **Editor-friendly picking** — let editors reuse existing smart links through the standard Craft element selector, no URL pasting.
- **Templated output** — pull the selected link's redirect URL, QR code, or analytics straight into your templates.

## Adding the Field

1. Go to **Settings → Fields → New Field**
2. Choose **SmartLink** as the field type
3. Configure field settings
4. Add the field to the desired field layout via **Settings → [Entry Type] → Field Layout**

## Field Settings

![SmartLink Field settings](../images/smartlink-field-settings.webp)

| Setting | Type | Default | Description |
|---------|------|---------|-------------|
| **Limit** | `int\|null` | `null` | Maximum number of smart links that can be selected (null = unlimited) |
| **Allow Multiple** | `bool` | `false` | Whether multiple smart links can be selected |
| **Selection Label** | `string` | `'Add a smart link'` | The label text shown on the "Add" button |

## Choosing which link comes first

With **Allow Multiple** on, the field saves links in the order you arrange them. For example, to feature the app download ahead of a help page, drag the download link by its **Reorder** handle or choose **Move up** from its action menu. Save the entry and reopen it to check the order.

The first link is the one a template gets with `.one()`. A template can [choose a different sort order](../developers/fields.md#sorting-selected-links). If an older version lost your preferred order, [rearrange the existing links and save again](../resources/troubleshooting.md#why-are-my-selected-smart-links-in-the-wrong-order).

## Accessing Field Values in Templates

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

### Rendering a Download Button

A common pattern is rendering a download button on a product entry using a SmartLink field:

```twig
{% set downloadLink = entry.downloadSmartLink.one() %}

{% if downloadLink %}
    <a href="{{ downloadLink.getUrl() }}" class="btn">
        Download Now
    </a>

    {# QR code for the same link #}
    <img src="{{ downloadLink.getQrCodeDataUri({size: 200}) }}" alt="QR Code">
{% endif %}
```

> [!TIP]
> The `getUrl()` method always returns the smart link's public redirect URL. Visitors who click it are automatically detected and routed to the correct platform. You don't need to write device-detection logic in your template.

## Frontend Rendering Example

If your field allows multiple selections, render the related smart links just like any other Craft relation field:

```twig
{% for smartLink in entry.smartTest.all() if smartLink.status == 'enabled' and smartLink.url %}
    <a href="{{ smartLink.url }}">{{ smartLink.title }}</a>
{% endfor %}
```

Use `smartLink.url` when you only want live links. If you need the public redirect URL regardless of current status, use `smartLink.redirectUrl`.

## Craft Link Field

SmartLink Manager also registers as a link type in Craft's native Link field (Craft CMS 5.3+). See [Integrations](integrations.md) for details.

## Developer Reference

For the full field API, query methods, and GQL type, see [Fields](../developers/fields.md).
