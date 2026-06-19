=== Advance Headless Mode ===
Contributors: invizo
Tags: headless, rest-api, decoupled, cors, security
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Turn WordPress into a headless CMS with front-end redirects, CORS, draft previews, custom login branding, and security hardening.

== Description ==

Advance Headless Mode helps teams run WordPress as a content/API backend for a decoupled front end such as Next.js, Gatsby, Nuxt, SvelteKit, or a custom application.

The plugin keeps WordPress administration and APIs available while redirecting public front-end requests to your configured site URL.

= Features =

* Redirect public front-end traffic to a configured headless front-end URL.
* Keep REST API, AJAX, cron, static assets, and WPGraphQL requests available.
* Add strict CORS headers for your front-end origin.
* Generate signed draft preview links for headless preview workflows.
* Optional custom admin slug for the login gateway.
* Login page logo, colors, background image, and custom CSS controls.
* Disable XML-RPC, hide the WordPress version, and block common user enumeration routes.
* Disable RSS/Atom feeds, RSD, WLW manifest, oEmbed discovery, shortlinks, and related front-end discovery links.
* Optionally rewrite generated post, page, post type, and term permalinks to the headless front-end URL.

= Privacy and external requests =

This plugin does not send tracking data to the plugin author.

When you configure a Front-End URL, the plugin may redirect visitors or logged-out users to that URL according to your settings. CORS headers and preview URLs are also based on URLs that you configure in the plugin settings.

== Installation ==

1. Upload the `advance-headless-mode` folder to `/wp-content/plugins/`.
2. Activate the plugin through the Plugins screen in WordPress.
3. Go to Settings > Headless Mode.
4. Enter your headless front-end URL.
5. Review the CORS, preview, security, login, discovery, permalink, and login design settings.
6. Save changes.

If you enable permalink restructuring or change the custom admin slug, visit Settings > Permalinks and click Save Changes once to flush rewrite rules.

== Frequently Asked Questions ==

= Will this break my REST API? =

No. REST API requests are excluded from public front-end redirects.

= Does this support WPGraphQL? =

Yes. Requests marked by WPGraphQL are excluded from redirects, and the CORS handler can send headers for GraphQL requests.

= What does the custom admin slug do? =

It lets you serve the login page from a custom path such as `/manage/`. When configured, direct logged-out access to `/wp-admin/` and `/wp-login.php` returns a JSON error response.

= What is the Preview Secret? =

The Preview Secret signs draft preview tokens. Your front end can verify those tokens before showing unpublished content.

= What does Restructure Permalinks do? =

When enabled, generated post, page, custom post type, and term links point to your configured front-end URL instead of the WordPress backend URL.

= Does the plugin contact invizo.io? =

No. The author URL is listed as plugin metadata only. The plugin uses the front-end URL that you configure.

== Screenshots ==

1. General settings for front-end URL, CORS, previews, security, discovery, login redirects, and permalinks.
2. Login Page Customization settings with a live preview panel.

== Changelog ==

= 1.0.0 =
* Initial release.
