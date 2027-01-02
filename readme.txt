=== Tamiro Connector ===
Contributors: kaigen
Tags: ai, content, seo, automation, integration
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect your WordPress site to Tamiro for AI-powered content generation and management.

== Description ==

Tamiro Connector seamlessly integrates your WordPress site with the Tamiro platform, enabling:

* **Dual Authentication**: Support for both API Key and WordPress Application Password authentication
* **Every content type**: Tamiro reaches every public content type of the site, its products and its own types included
* **Content Discovery**: Automatically detect and share your site structure, custom fields (ACF, Meta Box, Pods, CMB2), and editor type
* **Bidirectional Sync**: Generate content in Tamiro and publish directly to WordPress, or update existing posts
* **Editor Integration**: "Open in Tamiro" button in post editor for seamless editing
* **Role-Based Permissions**: Configure which user roles can access Tamiro features
* **Audit Logs**: Track all synchronization activities

= Features =

* Support for Gutenberg, Classic Editor, and custom editors
* ACF, Meta Box, Pods, and CMB2 custom fields detection
* Yoast SEO, Rank Math, and SEOPress integration
* Internal linking suggestions
* Content library for avoiding duplicates
* Secure API key management

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/kaigen-connector` directory, or install through WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to Settings > Tamiro Connector to configure
4. Choose authentication method (API Key recommended)
5. If using API Key: Generate a key in your Tamiro dashboard and paste it here
6. If using Application Password: Generate one in your WordPress profile and configure in Tamiro
7. Configure role permissions
8. Test the connection

== Updates ==

This plugin can check for updates from the GitHub repository:

* https://github.com/laurentvergnaud/kaigen-plugin

To publish a dashboard-installable update, create a GitHub Release and upload a packaged ZIP asset named like `kaigen-connector.zip`.

== Frequently Asked Questions ==

= What is Tamiro? =

Tamiro is an AI-powered content generation and management platform that helps you create high-quality, SEO-optimized content.

= Which authentication method should I use? =

We recommend using API Key authentication for better security and easier management. Application Password is available for backward compatibility.

= Can I control which post types are accessible? =

No, since 1.13.0: Tamiro reaches every public content type of the site, the media library left out, and the Post Types tab lists them. The fields WordPress protects stay out of reach, whatever the type.

= Does it work with custom field plugins? =

Yes! The plugin automatically detects and supports ACF, Meta Box, Pods, and CMB2.

= Is my data secure? =

Yes. All communication is encrypted via HTTPS, API keys are stored securely in your WordPress database, and you have full control over what data is shared.

== Screenshots ==

1. Settings page - Authentication tab
2. Settings page - Post Types list
3. Settings page - Role permissions
4. "Open in Tamiro" button in post editor
5. Sync logs viewer

== Changelog ==

= 1.17.3 =
* Fix: a page put in the trash leaves Tamiro. WordPress saves the page once more after putting it there, and that save took the place of its removal among the changes to send: the page stayed known as online. Restored, it is sent again.
* Fix: the empty post WordPress creates when someone opens « Add » is no longer sent. It is at its first save, as a draft or published.
* Fix: a change made while the plugin is sending the previous ones is no longer lost.
* Fix: the content list gives a post's content whole. It stopped at « Read more » and at the first page break.
* Fix: the text of a post under a password is no longer sent to Tamiro.
* Fix: titles, excerpts and the structured data of a post are given as they are read, no longer with their punctuation in HTML codes (`&rsquo;`, `&#8211;`), nor with the « Private: » WordPress adds to a title.

= 1.17.2 =
* The main image of an article can arrive with a caption: it is kept as the image's legend in the media library. Whether visitors read it is the theme's choice.

= 1.17.1 =
* Fix: a title, a description, structured data or another field Tamiro writes shows on the site right away. They are kept apart from the post, whose save is what the page caches listen to, so a cached page kept its former title until it expired. The plugin now tells the caches of that page alone, never of the whole site: Faaaster and Nginx Helper, WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache and SiteGround Optimizer (its home page left out: SiteGround would empty the whole site). The post is not saved again: no revision, no new modification date.

= 1.17.0 =
* A copy of the site (a branch, a staging) no longer measures its visits for the site it was copied from. The audience measurement keeps the address Tamiro gave it to; at another address it is dropped and asked again, and Tamiro refuses a copy that uses the site's key. A copy needs a key of its own, in another Tamiro project.

= 1.16.0 =
* Tamiro places a link in the paragraphs the classic editor writes without tags: a text of the content's first level, between two blank lines, a heading or a list, is a paragraph as WordPress shows it. Before, only a paragraph or a list item with its tags could take a link, and a link proposed in an article of the classic editor was refused. A text inside another element (a box, a table, a quote) stays out of reach, and the content is still written back unchanged around the link.

= 1.15.0 =
* Tamiro replaces a dead link, or a link to a redirect, outside the articles' content too (`POST /wp-json/kaigen/v1/links/repoint`): a custom menu item's address, the links of a block navigation, of a template part or a synced pattern saved in the database, and of block, text and HTML widgets. Only the address changes, its fragment kept; nothing else of the menu, the template or the widget moves, and no content is created. A menu's caches are told through the usual menu save hook. A WordPress user (application password mode) needs the right to edit the theme options. A theme's own files and a page builder's headers stay out of reach.
* The site structure says which redirect manager is active (Yoast Premium, SEOPress PRO, Rank Math's redirections, Redirection), read only: Tamiro tells the team where to create a redirect.
* Fix: an update keeps the backslashes of what it writes. Since 1.4.0, replacing links, editing a heading or updating a post saved its content, title and fields without the escaping WordPress expects, so the escaped characters of Gutenberg block attributes (`\u002d`, `\u003c`, `\u0022`) lost their backslash and the layout broke on the next save in the editor.

= 1.14.0 =
* Tamiro can install the latest release of this plugin on the site when its team asks for it (`POST /wp-json/kaigen/v1/self-update`, Tamiro's key only): the update comes from the plugin's own repository, the one WordPress already checks, never from an address in the request. The plugin stays active during the update. A site where WordPress cannot write its own files (FTP credentials asked), that forbids file changes (`DISALLOW_FILE_MODS`) or that is a multisite network is still updated by hand.
* Updates come from the release asset only: when the latest release cannot be read or has no asset, nothing is offered, never the source of a tag or of the branch.
* Security review of 2026-11-08: a content is created only in a type Tamiro reaches, never a template or a menu; a WordPress user (application password mode) may only create, edit and publish what WordPress lets them; the zones and the schema preview reach only the types Tamiro reaches; the internal links list is bounded to 500.

= 1.13.0 =
* Tamiro reaches every public content type of the site, its products and its own types included, with no selection to make: the « Post Types » tab lists them, the index Tamiro keeps of the site, the reading of a content and the writing of its links, headings, SEO fields and structured data cover them all. The media library stays out; the protected fields of a content stay out of reach, whatever its type.

= 1.12.0 =
* A post read by Tamiro says its own editor (`extensions.page_editor`): Elementor, Divi, WPBakery, Beaver Builder, Oxygen, Bricks, blocks or classic, from what the post itself holds. Until now Tamiro only knew the site's editor, and refused every post of a site with Elementor installed, the classic ones included. `editor_type` stays the site's editor.

= 1.11.0 =
* The links that lead to a redirect: Tamiro replaces their address by the one they end on (`changes.repoints`, each `from` the href as the content holds it, `to` the final address). Only the `href` of an `a` tag changes, everything else is written back byte for byte; an address the content does not hold refuses the whole edit, and a post changed since Tamiro read it is never written.

= 1.10.0 =
* The site's inventory for Tamiro: `GET /structure` says the version of the SEO plugin, and with `?include=abilities` the abilities the site registers with WordPress's Abilities API (WordPress 6.9 and later), each by its name, its category and whether it declares itself read only, destructive or idempotent. Nothing is executed; the list is null before WordPress 6.9.

= 1.9.0 =
* The copies of a page Tamiro's writes keep, to bring the page back, really last 30 days: a daily task drops every copy of the site past that age, on any page, where before a copy was dropped only by the next write on its own page.
* Deleting the plugin deletes its copies of pages and their daily task; an update never does.

= 1.7.0 =
* The text zones of a page, for the refresh of existing pages: Tamiro reads a page's paragraphs, headings, lists, buttons and, on an Elementor page, its widgets' text fields (`GET /wp-json/kaigen/v1/zones/<id>`), and writes only the zones it changes (`POST`), everything else kept byte for byte, the layout, images and embeds included.
* A whole section is duplicated, its images, icons, cards and buttons included: Tamiro chooses a section of the page by its shape, the plugin copies it among its siblings with every text of the copy rewritten (never the source's), its links set, the elements it does not need dropped and its anchors removed, never keeping an H1, since the page keeps one; the copy keeps the source's images until Tamiro generates its own. A section holding a form, an HTML or shortcode widget, a global widget, a dynamic field or a widget whose text Tamiro does not read is never duplicated. Elementor's sections and containers, Gutenberg's groups, columns, covers and media and text.
* The editor is detected page by page: an Elementor page on a site that stays on Gutenberg is an Elementor page. Divi, WPBakery, Beaver Builder, Oxygen and Bricks pages are read as not writable.
* A write is refused when the page changed since Tamiro read it, or a zone changed. The plugin keeps its own exact copy of the page first (never a WordPress revision, which a site may prune), names it, and `POST /zones/<id>/revert` brings the page back to it, through Elementor's save on an Elementor page so that its caches and CSS follow. Every write and revert says whether the page holds what was written. A global widget, a dynamic field, an image or a shortcode inside a zone is never rewritten; a heading widget rendered as a paragraph is read as one.

= 1.6.2 =
* The measurement goals validated in Tamiro reach the site at once: Tamiro pushes the rules (`POST /wp-json/kaigen/v1/measure/goals`, with the plugin key); the hourly read stays for a site unreachable at that moment.
* The measurement script is written as a file under uploads (`kaigen/m.js`) and served by the web server without PHP; the REST route only stands in when the file cannot be written.

= 1.6.1 =
* The measurement script is served on `/wp-json/kaigen/v1/m/script`: a host's web server answered 404 on the `.js` route before WordPress, so the tag was never posed there.
* The goal rules are read every ten minutes while none is posed, so a goal validated in Tamiro counts within minutes.

= 1.6.0 =
* The measurement goals the client validated in Tamiro are posed on the site: a page reached, a click, a form sent, each counted as one named event; what the page holds for each rule is told back to Tamiro (`/m/goals`).

= 1.5.0 =
* Audience measurement: the plugin serves the measurement script Tamiro runs (Umami) under the site's own domain and relays the visits to it, first-party; the website and the instance come from Tamiro
* The native tracker (pageviews sent to Tamiro, `/wp-json/kaigen/v1/track`) is removed; the WooCommerce events are not sent until the next version

= 1.4.1 =
* « Save Changes » with a new API key activates it as « Save and activate Tamiro » does: the project is linked and site tracking starts, or the page says why Tamiro refused the key
* After a successful activation the settings page reloads and shows the linked project; a key left in the field no longer unlinked the project at the next save

= 1.4.0 =
* An update may carry the date Tamiro read the post: when the post changed since, nothing is written (409)
* Tamiro places an internal link on words a paragraph or a list already holds, and demotes or removes an H1 of a post's content; the rest of the content is written back unchanged
* Schema templates: Article, Service, FAQ and Event, filled on every page view from the post's own data, applied to a post type, a post type and a term, or to chosen posts; joined to Yoast's or Rank Math's graph, never as a second node of a kind the graph has
* Tamiro reads and sets the schema type of a post type in Yoast and Rank Math
* The JSON-LD of Tamiro's automations joins the SEO plugin's graph: a post no longer carries two Article nodes

= 1.3.0 =
* A Tamiro key writes only to the post types enabled in the settings; it cannot write meta WordPress protects (SEO plugin fields excepted), set an author who cannot edit the post type, or use a taxonomy the post type does not have
* An update writes only the fields Tamiro changes; it no longer rewrites the other meta of the post
* The tracker counts pageviews only: form submissions are no longer read
* Internal links list only the enabled post types
* JSON-LD is escaped inside its script tag (1.2.1, never released on its own)

= 1.2.0 =
* Kaigen is now Tamiro: plugin name, settings, editor button and messages
* New installations point to https://app.tamiro.ai; an existing API URL is kept
* Tracking errors are handled more gracefully (1.1.8, never released on its own)

= 1.0.0 =
* Initial release
* API Key and Application Password authentication
* Custom post type selection
* Content discovery and sync
* Editor integration
* Role-based permissions
* Audit logging

== Upgrade Notice ==

= 1.6.2 =
The goals validated in Tamiro count within the minute; the measurement script no longer costs a PHP request.

= 1.6.1 =
The measurement tag is served on a route without extension; update if the site's tag never appeared.

= 1.6.0 =
The conversions asked in Tamiro are counted on the site; nothing to configure.

= 1.5.0 =
Audience measurement served by the site and relayed to Tamiro's measurement; the native tracker is removed.

= 1.4.1 =
Saving a new API key links the Tamiro project without a separate activation.

= 1.4.0 =
Internal links, heading fixes and schema templates approved in Tamiro, written by the plugin.

= 1.3.0 =
Security update: a narrower write scope for the Tamiro key, updates that write only what changed, no more form capture.

= 1.2.0 =
Kaigen is now Tamiro. Your settings and connection are kept.

= 1.0.0 =
Initial release of Tamiro Connector.




