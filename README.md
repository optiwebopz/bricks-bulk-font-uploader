# Bricks Bulk Font Uploader

> Drag & drop bulk font upload + scan & register existing font files for **Bricks Builder Custom Fonts** — no more adding fonts one by one.

![Version](https://img.shields.io/badge/version-2.3.0-blue) ![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759b) ![License](https://img.shields.io/badge/license-GPL%20v2-green) ![Bricks](https://img.shields.io/badge/Bricks%20Builder-compatible-orange)

---

## What It Does

Managing custom fonts in Bricks Builder is painfully slow when you have multiple font families — you have to create a post for each one, then manually attach every weight and format file. This plugin solves that completely.

It adds two tools directly onto the Bricks Custom Fonts admin screen:

### ⬆ Bulk Upload
Drop all your font files at once. The plugin parses filenames to auto-detect font family, weight, and style — then groups them, shows you a preview mapping, and imports everything into Bricks Custom Fonts in one click.

### 🔍 Scan & Link Existing
Already have fonts uploaded to your server? Scan a folder inside `/wp-content/uploads/`, and the plugin finds every font file, registers them in the WordPress Media Library, and links them to Bricks Custom Fonts with the correct weight mapping — all automatically.

---

## Screenshots

### 1. Drag & Drop Upload Panel
![Bulk Upload Drop Zone](screenshots/01-bulk-upload-drop-zone.png)

### 2. Font Mapping Preview
Auto-detected families, weights, and formats — editable before import.

![Font Mapping Preview](screenshots/02-font-mapping-preview.png)

### 3. Import Progress Log
Real-time progress bar with per-file status log.

![Import Progress Log](screenshots/03-import-progress-log.png)

### 4. Scan & Link Existing Fonts
Finds fonts already on your server, shows registered vs unregistered, and links them to Bricks.

![Scan & Link Existing](screenshots/04-scan-link-existing.png)

---

## Features

- **Drag & drop multi-file upload** — drop as many font files as you want at once
- **Smart filename parsing** — detects weight and style from filenames automatically
  - `Poppins-Bold.woff2` → family: Poppins, weight: 700, style: normal
  - `Inter-SemiBold-Italic.woff2` → family: Inter, weight: 600, style: italic
  - Supports numeric weights too: `Roboto-300.ttf` → weight: 300
- **All font formats** — `.woff2`, `.woff`, `.ttf`, `.otf`, `.eot`
- **Editable mapping preview** — review and adjust family names, weights, and styles before importing
- **Family merging** — rename a family to an existing one to merge their variants
- **Server scan mode** — finds fonts already on disk, registers them in Media Library, links to Bricks
- **Real-time progress bar** — with per-file console log during import
- **Duplicate-safe** — updates existing Bricks font posts instead of creating duplicates
- **No external dependencies** — pure WordPress + jQuery (already loaded in admin)
- **Fully secure** — nonce verification, capability checks, input sanitization on every AJAX call

---

## Supported Font Weights (auto-detected from filename)

| Keyword in filename | Maps to weight |
|---|---|
| Thin, Hairline | 100 |
| ExtraLight, UltraLight | 200 |
| Light | 300 |
| Regular, Normal, Book, Roman | 400 |
| Medium | 500 |
| SemiBold, DemiBold | 600 |
| Bold | 700 |
| ExtraBold, UltraBold | 800 |
| Black, Heavy | 900 |

Numeric weights in filenames (`-300`, `-700`, etc.) are also detected directly.

---

## Requirements

- WordPress **6.0 or higher**
- **Bricks Builder** installed and active (any recent version)
- PHP **7.4 or higher**
- User role: **Administrator** (plugin is admin-only, never loads on the front end)

---

## Installation

### Via GitHub Desktop (recommended for developers)

1. Clone this repository:
   ```
   git clone https://github.com/optiwebopz/bricks-bulk-font-uploader.git
   ```
2. Copy the cloned folder into your WordPress plugins directory:
   ```
   /wp-content/plugins/bricks-bulk-font-uploader/
   ```
3. Go to **WordPress Admin → Plugins** and activate **Bricks Bulk Font Uploader**

### Manual Upload

1. Download the repository as a `.zip` from GitHub
2. Go to **WordPress Admin → Plugins → Add New → Upload Plugin**
3. Upload the `.zip` and activate

---

## File Structure

```
bricks-bulk-font-uploader/
├── bricks-bulk-font-uploader.php   ← Main plugin file
├── screenshots/                    ← README screenshots
│   ├── 01-bulk-upload-drop-zone.png
│   ├── 02-font-mapping-preview.png
│   ├── 03-import-progress-log.png
│   └── 04-scan-link-existing.png
└── assets/
    ├── admin.js                    ← Upload UI, font parser, scan & register logic
    └── admin.css                   ← Admin panel styles (scoped to Bricks fonts screen)
```

---

## How to Use

### Bulk Upload (new font files)

1. Go to **Bricks → Custom Fonts** in WordPress admin
2. Click **⬆ Bulk Upload Fonts** at the top of the page
3. Drag & drop your font files into the drop zone (or click to browse)
4. Click **Preview & Map Fonts** to review the auto-detected mapping
5. Adjust any family names, weights, or styles as needed
6. Click **Import to Bricks Custom Fonts**
7. Reload the page — your fonts are ready in Bricks

### Scan & Link (fonts already on the server)

1. Go to **Bricks → Custom Fonts** in WordPress admin
2. Click **🔍 Scan & Link Existing** at the top of the page
3. Enter a subfolder path (e.g. `2025/09`) or leave blank to scan all uploads
4. Click **Scan Now**
5. Review the found files and the auto-detected family/weight mapping
6. Click **Register in Media Library & Link to Bricks**
7. Reload the page — fonts are now registered and linked

---

## How Filename Parsing Works

The plugin strips the extension and parses the remaining filename to extract three pieces of data:

1. **Font family** — everything left after removing the weight/style keywords
2. **Weight** — detected from keywords (`Bold`, `Light`, etc.) or numeric values (`700`, `300`)
3. **Style** — detected from `Italic`, `Oblique`, or `It` keywords

Common suffixes like `Web`, `Webfont`, `Subset`, `Latin`, `Cyrillic` are automatically stripped from the family name.

**Examples:**

| Filename | Family | Weight | Style |
|---|---|---|---|
| `Poppins-Regular.woff2` | Poppins | 400 | normal |
| `Poppins-BoldItalic.woff2` | Poppins | 700 | italic |
| `Inter_SemiBold.ttf` | Inter | 600 | normal |
| `Montserrat-ExtraLight-Italic.woff` | Montserrat | 200 | italic |
| `CustomFont-300.otf` | Custom Font | 300 | normal |
| `MyFont-Web-Bold.woff2` | My Font | 700 | normal |

---

## Compatibility

- ✅ Bricks Builder (all recent versions using `bricks_fonts` CPT)
- ✅ WordPress multisite (per-site, not network-wide)
- ✅ WP Rocket and other caching plugins (admin-only, no front-end assets)
- ✅ LiteSpeed, Nginx, Apache server environments
- ✅ PHP 7.4, 8.0, 8.1, 8.2, 8.3

---

## Security

- All AJAX endpoints verify a WordPress nonce (`bbfu`)
- All endpoints require `manage_options` capability (admin only)
- All inputs are sanitized: `sanitize_text_field`, `sanitize_key`, `absint`, `esc_url_raw`
- Direct file access is blocked via `if (!defined('ABSPATH')) exit;`
- All database queries use `$wpdb->prepare()` — no raw SQL
- Assets are only enqueued on the Bricks Custom Fonts admin screen — never globally

---

## Changelog

### v2.3.0
- Added Scan & Link mode for fonts already on the server
- Debug meta and test attachment tools for troubleshooting
- Dual meta key support (`bricks_custom_font_variants` + `bricks_font_faces`)
- Improved attachment registration with 3-method URL fallback
- Recursive directory scan using `RecursiveIteratorIterator`

### v2.2.0
- Family name merging when renaming to an existing family
- Improved weight keyword matching (longer keywords take priority)
- Real-time progress bar during import
- Per-font import log with error highlighting

### v2.1.0
- Auto-detects `bricks_fonts`, `bricks_custom_font`, `bricks_custom_fonts` CPT variants
- Handles both `post.php` (edit) and `edit.php` (list) Bricks fonts screens
- Duplicate-safe: updates existing font posts instead of creating new ones

### v2.0.0
- Full UI rewrite with drag & drop zone, file list, and mapping preview
- Smart filename parser with 20+ weight keyword mappings
- Support for `.woff2`, `.woff`, `.ttf`, `.otf`, `.eot`

---

## Contributing

Pull requests are welcome. For major changes, please open an issue first to discuss what you'd like to change.

---

## License

[GPL v2 or later](https://www.gnu.org/licenses/gpl-2.0.html)

---

## Author

**Opti Webopz** — Full-service digital agency  
[optiwebopz.com](https://optiwebopz.com)
