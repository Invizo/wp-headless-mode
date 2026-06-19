# Advance Headless Mode

Advance Headless Mode turns WordPress into a focused headless CMS backend. It redirects public front-end traffic to your decoupled site while keeping WordPress admin, REST API, AJAX, cron, static assets, and supported API routes available.

## Features

- Configure the headless front-end URL from WordPress admin.
- Redirect public WordPress front-end requests to the configured frontend.
- Add strict CORS headers for the configured frontend origin or a custom allowlist.
- Generate signed draft preview URLs for headless preview workflows.
- Use an optional custom login/admin slug.
- Customize the WordPress login page logo, colors, background, and CSS.
- Disable XML-RPC, hide WordPress version output, and block common user enumeration vectors.
- Disable RSS/Atom feeds, RSD, WLW manifest, oEmbed discovery, shortlinks, and related discovery headers.
- Optionally rewrite generated post, page, custom post type, and term permalinks to the headless frontend.

## Requirements

- WordPress 6.4 or later
- PHP 8.1 or later

## Installation

1. Copy the `advance-headless-mode` folder into `wp-content/plugins/`.
2. Activate **Advance Headless Mode** in WordPress.
3. Go to **Settings > Headless Mode**.
4. Set your **Front-End URL**.
5. Review the CORS, preview, security, discovery, login, permalink, and login design settings.

If you enable permalink restructuring or change the custom admin slug, go to **Settings > Permalinks** and click **Save Changes** once.

## Common Workflows

### Headless Frontend Redirect

Set **Front-End URL** to your public frontend, for example:

```text
https://example.com
```

Public WordPress routes redirect to the same path on that frontend. WordPress admin and API requests remain available.

### CORS

If **Allowed Origins** is empty, the plugin allows browser API requests only from the configured Front-End URL. Add one origin per line when you need additional trusted origins.

### Draft Preview

The plugin creates signed preview tokens using the **Preview Secret**. A frontend preview endpoint can verify those tokens before rendering unpublished content.

### Custom Admin Slug

When a custom slug is configured, logged-out visitors can use that slug to reach the login form. Direct logged-out access to `/wp-admin/` and `/wp-login.php` returns a JSON error response.

## Build a Release Zip

Run:

```bash
./scripts/make-release-zip.sh
```

The release archive is written to:

```text
dist/advance-headless-mode.1.0.0.zip
```

The zip contains the plugin under the required `advance-headless-mode/` root folder and excludes GitHub/development-only files.

## Development Checks

Run PHP syntax checks:

```bash
find . -name '*.php' -not -path './dist/*' -print0 | xargs -0 -n1 php -l
```

Run WordPress Plugin Check when available:

```bash
wp plugin check advance-headless-mode --format=table
```

## Privacy

This plugin does not send tracking data to the plugin author. It uses URLs that site administrators configure, such as the Front-End URL for redirects, CORS allowlisting, and preview links.

## License

GPLv2 or later. See `readme.txt` and the plugin header for license metadata.
