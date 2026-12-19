# Import & Export

Move smart links in bulk using CSV. Export your whole library to edit offline or back it up, and import a CSV to create many links at once — useful when migrating from another system or setting up a new site.

## What you'll use it for

- **Bulk setup** — create dozens or hundreds of links at once from a spreadsheet instead of one at a time.
- **Migrations** — bring links over from another tool by mapping its CSV columns to smart link fields.
- **Backups** — export your whole library to a single timestamped CSV you can archive or edit offline.
- **Round-tripping** — export links to a spreadsheet and give each copy a new slug before importing it. Existing slugs are skipped.

## Access

Go to **SmartLink Manager → Import/Export**. The page shows up to three sections depending on your permissions:

- **Export** — download your smart links as a CSV file
- **Import** — upload a CSV and map its columns to smart link fields
- **Import History** — a log of past imports

![The Import/Export page in the SmartLink Manager Control Panel](../images/import-export-main.webp)

## Exporting

Click **Export All Smart Links as CSV** to download your smart links as a single CSV with a timestamped filename. The export covers every site that is enabled for the plugin *and* that you have edit access to (Craft's native "Edit site" permission) — on multi-site installs, links on sites you can't edit are left out. If no sites qualify, the page shows "No smart links to export." The file contains one column per smart link field:

| Column | Description |
|--------|-------------|
| `slug` | The link's unique slug |
| `title` | Display title |
| `description` | Optional description |
| `iosUrl` | iOS destination URL |
| `androidUrl` | Android destination URL |
| `huaweiUrl` | Huawei destination URL |
| `amazonUrl` | Amazon Appstore destination URL |
| `windowsUrl` | Windows destination URL |
| `macUrl` | macOS destination URL |
| `fallbackUrl` | URL used when no platform-specific URL matches |
| `imageId` | Asset ID for the link's image (empty if none) |
| `imageSize` | Image display size (e.g. `xl`) |
| `enabled` | `1` when the link is enabled both globally and on this site. If either switch is off, the row contains `0`. |
| `siteId` | Numeric site ID |
| `siteHandle` | Site handle (e.g. `default`) |
| `trackAnalytics` | `1` or `0` |
| `qrCodeEnabled` | `1` or `0` |
| `qrCodeSize` | QR size in pixels |
| `qrCodeColor` | Foreground color (hex) |
| `qrCodeBgColor` | Background color (hex) |
| `qrCodeEyeColor` | Eye color override (hex, empty to use `qrCodeColor`) |
| `qrCodeFormat` | `png` or `svg` |
| `qrLogoId` | Asset ID for the QR logo (empty if none) |
| `hideTitle` | `1` or `0` |
| `postDate` | Optional publication date. Omit the column, leave it unmapped, or leave the cell blank to make an enabled, unexpired link available immediately. The saved date stays empty. |
| `dateExpired` | Expiry date (empty if not set) |

A scheduled or expired link can still have `enabled=1`. Its publication and expiry dates control when visitors can use it. Keep both date columns mapped when you import a copy so it follows the same schedule.

To keep a link paused, map the `enabled` column and check for `0` on each site that should stay off. If you omit the column or leave it unmapped, each successfully imported row defaults to enabled on its target site.

## Importing

Import is a four-step wizard.

### 1. Upload

Select your CSV and click **Upload**. The importer accepts UTF-8 CSV files up to **4,000 rows** and **5 MB**. The delimiter (comma, semicolon, or tab) is auto-detected, or you can set it manually.

### 2. Map columns

A dropdown appears for each column. Map **`slug`** and **`fallbackUrl`** so each row has a unique link identifier and a destination. Check the suggested mappings before continuing. The importer ignores unmapped columns.

![Mapping CSV columns to SmartLink Manager fields](../images/import-export-map.webp)

### 3. Preview

Review what will happen before committing. Rows are sorted into:

- **Valid** — ready for the final permission and save checks
- **Duplicates** — the slug already exists, or an earlier valid row targets the same slug and site (skipped)
- **Errors** — failed validation, e.g. a missing slug or fallback URL, or an invalid URL (skipped)

![Import preview showing valid smart links, duplicates, and error row counts](../images/import-export-preview.webp)

### 4. Import

Confirm to create the smart links. Import history counts imported rows and failures at this step. Rows marked as errors or duplicates in preview never reach this step.

## Multi-site imports

**Change for existing customers:** Earlier imports could publish a new link on sites missing from the CSV. Those sites now start disabled, even when Craft copies the first row’s content to them. Existing links are unchanged.

Include one row per intended site with the same `slug`. Check the **Site** column in preview before you confirm, especially when moving a file between installations. The importer ignores unmapped columns and trims surrounding whitespace.

1. A nonblank `siteHandle` takes priority in either column order. If the handle matches a site, the importer uses that site even if the numeric ID is outdated. If the handle is unknown, preview marks the row **Invalid site**.
2. With no handle, a nonblank `siteId` must identify an existing site using digits only. For example, `002` selects site 2. Values such as `0`, `-2` and `2.5` fail validation.
3. If both identifiers are blank or unmapped, the row targets the current site.

For example, on an English, German and French installation, these rows enable the link only in German. The English row switches it off explicitly. French stays off because it has no row.

```csv
slug,siteHandle,fallbackUrl,enabled
launch,en,https://example.com/en/launch,0
launch,de,https://example.com/de/launch,1
```

The first valid row for a slug sets the publication and expiry dates for all its sites. For example, if that row has no `postDate`, a date on a later translation won’t schedule the link. Each site still has its own enabled switch.

At confirmation, the importer checks your [site permissions](../developers/permissions.md#multisite-the-native-editsite-permission). If you can’t import the first valid row, the whole slug group fails. If a later row fails its permission check or validation, that site stays off and the earlier saves remain. To add a missing translation afterwards, open the existing link on that site, review its destinations and turn on **Enabled**. Importing an existing slug skips it.

## Import validation rules

| Rule | Detail |
|------|--------|
| `slug` required | Rows with an empty slug after normalization are skipped |
| Slug normalized | Slugs are lowercased and cleaned to a valid format |
| Unique slug | Existing slugs are skipped. For a new slug, only the first valid row per site is used |
| `fallbackUrl` required | Rows without a fallback URL are skipped |
| URL format | `fallbackUrl` and any platform URLs must be valid URLs |
| Safe content | Rows whose title or description contain markup that could be unsafe are skipped |
| `qrCodeSize` | An omitted, unmapped, empty, or whitespace-only value uses the effective `defaultQrSize`; an explicit value is normalized and clamped to 100–1000 pixels |
| Boolean columns | `enabled`, `trackAnalytics`, `qrCodeEnabled`, `hideTitle` accept truthy/falsy values (e.g. `1`/`0`) |
| Site must be importable | The target site must be enabled for the plugin and editable by you (multi-site) — otherwise the row fails. This check runs at the final import step, so it isn't reflected in the preview counts |

If `title` is left empty, the slug is used as the title.

The preview and final import resolve `qrCodeSize` the same way. A valid explicit size such as `100`, `256`, or `1000` overrides the global default. Otherwise, an absent value initializes the new link from the effective default, including an environment-specific config override. That size is saved on the imported link; later changes to `defaultQrSize` do not update existing links.

## Import history

The **Import History** table shows the last 20 imports, who ran them, the date, filename, file size and totals. **Clear History** removes all records.

Each valid preview row counts once, even when several sites share a slug. For example, if the English row saves and the German row rolls back, history shows **1 imported** and **1 failed**. An exception stops the remaining rows for that slug. Those rows count as failed, and the importer continues with the next slug.

If you see a warning, note the slug and site ID before leaving the page. History stores the totals only.

- **Changes were saved** means the row counts as imported. A later step failed, so the link may already be live.
- **Could not confirm** means the row counts as failed, but the changes may have reached the site. [Check the saved link before retrying](../resources/troubleshooting.md#what-should-i-check-after-a-csv-import-warning).

## Permissions

| Permission | Grants |
|------------|--------|
| `smartLinkManager:manageImportExport` | Access the Import/Export section |
| `smartLinkManager:exportLinks` | Download the CSV export |
| `smartLinkManager:importLinks` | Upload and run imports |
| `smartLinkManager:clearImportHistory` | Clear the import history |

See [Permissions](../developers/permissions.md) for the full hierarchy.
