=== Kashida Coming Soon & Maintenance Mode ===
Contributors: kashidamedia
Tags: coming-soon, maintenance-mode, under-construction, coming-soon-page, website-maintenance
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Coming Soon, Maintenance Mode and Under Construction pages with private client preview access for WordPress websites.

== Description ==

Kashida Coming Soon & Maintenance Mode hides your website behind a professional page while you build it, and lets your client browse the whole site through a **private secret link** – no account, login, PIN or password.

**Features**

* Master Maintenance Mode switch and an admin-bar status indicator.
* Secret client preview link with copy and regenerate buttons. Regenerating revokes the old link and all sessions.
* Configurable client session duration: 12 hours, 24 hours, 3 days, 7 days or Unlimited (browser-session cookie).
* Built-in template: logo, headline, description, contact buttons (phone, WhatsApp, email, address), social icons.
* Backgrounds: solid color, gradient, image with overlay, MP4 / YouTube / Vimeo video with fallback image.
* Google Fonts (curated list or any family name), weights and sizes.
* Custom Page mode: use any published page (Gutenberg, Elementor, Bricks, Divi, WPBakery, theme templates) with no shortcode.
* Live Preview with Desktop, Tablet and Mobile views, including unsaved changes.
* HTTP 503 with Retry-After and noindex directives for public pages and REST API requests; no-cache headers and DONOTCACHE constants. Administrators and valid client-preview sessions retain access.
* RTL ready and translation ready.

**External services**

* Google Fonts (fonts.googleapis.com, fonts.gstatic.com): the maintenance page loads the selected font family from Google. Google receives the visitor's IP address and browser details as part of the request. Privacy policy: https://policies.google.com/privacy
* YouTube (youtube-nocookie.com) and Vimeo (player.vimeo.com): only if you choose a YouTube or Vimeo video background. Terms and privacy policies of the respective providers apply.
* WordPress.org Plugin Information API (api.wordpress.org): when an administrator opens the Help page, the plugin requests the public Kashida plugin directory listing to display related plugins. The response is cached locally for one day (with a stale fallback cache). The request sends the site server IP address and standard HTTP request metadata to WordPress.org. No visitor or client preview data is sent. Privacy policy: https://wordpress.org/about/privacy/

== Installation ==

1. Upload the `kashida-coming-soon-maintenance-mode` folder to `/wp-content/plugins/`, or install the ZIP via Plugins > Add New > Upload Plugin.
2. Activate the plugin. You are taken to the General settings page.
3. Switch Maintenance Mode on and click Save Changes.
4. Copy the secret preview link and share it with your client.

== Frequently Asked Questions ==

= How does the private preview link work? =
Opening the link verifies a secret token, sets a secure, HttpOnly session cookie and redirects to the same URL without the token. The client then browses the whole site until the session expires or you regenerate the link.

= Will it affect Google indexing? =
Visitors and bots receive HTTP 503 with Retry-After and noindex directives, signalling temporary downtime. Keep maintenance periods short.

= Can I use Elementor, Bricks, Divi or another builder? =
Choose Custom Page mode and select a published page. WordPress renders the page with your theme and builder. Compatibility with each builder has not been verified in this release; please test your own setup.

= Does it work with caching plugins and CDNs? =
The plugin sends no-cache headers and sets DONOTCACHEPAGE, DONOTCACHEOBJECT and DONOTCACHEDB. A plugin cannot control server or CDN caches. If you use one, bypass the cache for requests containing the cookie `kcsmm_preview_session` or the query parameter `kc`, and do not cache 503 responses. Examples: a Cloudflare Cache Rule with "Bypass cache" when the cookie name contains `kcsmm_preview_session`; an Nginx `fastcgi_cache_bypass`/`fastcgi_no_cache` on `$cookie_kcsmm_preview_session` and `$arg_kc`.

= Does it support RTL? =
Yes. The page follows the site language direction.

= What happens when I deactivate or delete the plugin? =
Deactivation turns Maintenance Mode off and revokes preview sessions; settings are kept. Deleting the plugin removes its settings and data. Media Library files are never deleted.

== Screenshots ==

1. General settings with the secret client preview link.
2. Content settings with Live Preview.
3. Appearance settings.
4. Background settings.
5. Typography settings.
6. Help & Documentation.

== Changelog ==

= 1.2.0 =
* New Background Effects section in Design: Network Particles, Floating Particles, Mouse Spotlight, Aurora, Animated Gradient, with a live animated gallery and instant Live Preview.
* Public REST API requests now receive HTTP 503 during maintenance; administrators and valid client-preview sessions retain access.
* Frontend video behavior and admin-bar styling are loaded from dedicated local assets.
* Effects respect reduced motion with a calmer (never frozen) version; optional switch for full motion.
* Hover effects for the logo, contact icons, links and social icons now stay active (gently) when reduced motion is on.
* Underline and ring hover effects, plus tap feedback on touch devices.

= 1.1.0 =
* Custom Page selector moved to General; Custom Page tab removed.
* Full-width settings layout.
* Custom Links (website, email, WhatsApp, phone, any URL).
* Short preview link (?kc=) with failed-attempt rate limit.
* New menu name and icon.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.0 =
Adds Background Effects and improved hover effects. Existing settings are preserved.

= 1.0.0 =
Initial release.
