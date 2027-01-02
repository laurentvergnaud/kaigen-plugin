# Tamiro Connector - WordPress Plugin

Connect your WordPress site to Tamiro for AI-powered content generation and management.

## Features

- **Dual Authentication**: Support for both API Key and WordPress Application Password authentication
- **Every content type**: Tamiro reaches every public content type of the site, its products and its own types included (since 1.13.0, ADR 0197)
- **Content Discovery**: Automatically detect and share your site structure, custom fields (ACF, Meta Box, Pods, CMB2), and editor type
- **Bidirectional Sync**: Generate content in Tamiro and publish directly to WordPress, or update existing posts
- **Editor Integration**: "Open in Tamiro" button in post editor for seamless editing
- **Role-Based Permissions**: Configure which user roles can access Tamiro features
- **Audit Logs**: Track all synchronization activities

## Requirements

- WordPress 6.0 or higher
- PHP 7.4 or higher
- HTTPS enabled (required for secure API communication)

## Installation

### From ZIP File

1. Download the plugin ZIP file
2. Go to WordPress Admin > Plugins > Add New
3. Click "Upload Plugin"
4. Choose the ZIP file and click "Install Now"
5. Activate the plugin

### Manual Installation

1. Upload the `kaigen-connector` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress

## Updates

This plugin is configured to check for updates from the GitHub repository:

- Repository: `https://github.com/laurentvergnaud/kaigen-plugin`
- Delivery method: GitHub Releases ZIP assets

To publish an update that WordPress can install correctly:

1. Build the release ZIP with `scripts/build-kaigen-plugin-release.sh`
2. Create a GitHub release in `laurentvergnaud/kaigen-plugin`
3. Upload the generated `kaigen-connector.zip` as a release asset

The uploaded asset name should start with `kaigen-connector` and end with `.zip`.

Since 1.14.0 (ADR 0199) Tamiro can ask a site to install the latest release: `POST /wp-json/kaigen/v1/self-update`, Tamiro's key only (never a WordPress user), nothing in the request. The plugin reads the latest release on its own repository with the update checker, installs it when it is newer with WordPress's upgrader as a background update does (the plugin stays active), and answers `{status: updated | up_to_date, from, to, latest}`; it refuses `file_mods_disallowed` (409, `DISALLOW_FILE_MODS`), `multisite` (409, the network's files), `filesystem_not_direct` (409) when WordPress cannot write its own files, `update_in_progress` (409), `release_unreadable` (502, the reason logged on the site) and `update_failed` (500) with the upgrader's messages, the server's paths removed; it reads the release on GitHub once a minute at most and gives the upgrade 300 seconds. Since 1.14.0 the update checker offers the latest release's asset only, never the source of a tag or of the branch (security review of 2026-11-08) (`includes/class-kaigen-self-update.php`, tested by `php test/kaigen-plugin/self-update.test.php`). A super admin asks it from Tamiro's page « Extension sur les sites ».

## Configuration

### Method 1: API Key Authentication (Recommended)

1. Go to **Settings > Tamiro Connector**
2. Select **API Key** as authentication method
3. Log in to your Tamiro dashboard
4. Navigate to WordPress Integration settings
5. Generate a new API key
6. Copy the API key (shown only once!)
7. Paste it into the WordPress plugin settings
8. Click **Test Connection** to verify
9. Save settings

### Method 2: Application Password

1. Go to **Settings > Tamiro Connector**
2. Select **Application Password** as authentication method
3. Go to your WordPress profile
4. Scroll to **Application Passwords**
5. Create a new application password named "Tamiro"
6. Copy the generated password
7. Enter your username and password in Tamiro project settings
8. Test the connection

## Usage

### Post Types

Since 1.13.0 (ADR 0197) Tamiro reaches every public content type of the site, the media library left out, with nothing to select: the **Settings > Tamiro Connector > Post Types** tab lists them. A choice saved by an older version is no longer read.

### Setting Permissions

1. Go to **Settings > Tamiro Connector > Permissions** tab
2. Select which user roles can use Tamiro features
3. Click **Save Changes**

### Syncing Content

1. Go to **Settings > Tamiro Connector > Logs** tab
2. Click **Sync Content Now**
3. Wait for the sync to complete
4. View sync logs for details

### Editing Posts in Tamiro

1. Open any post in WordPress editor
2. Look for the **Tamiro** meta box in the sidebar (Gutenberg) or the **Open in Tamiro** button (Classic Editor)
3. Click the button to open the post in Tamiro
4. Edit the content using AI-powered tools
5. Save changes back to WordPress

## REST API Endpoints

The plugin registers the following REST API endpoints:

- `GET /wp-json/kaigen/v1/structure` - Get site structure; since 1.10.0 it also says the SEO plugin's version (`seoPluginVersion`), and with `?include=abilities` the abilities the site registers with WordPress's Abilities API (6.9 and later; `null` before), each by its name, category and declarations (read only, destructive, idempotent), sorted, 300 at most with their `count` (ADR 0188, `includes/class-kaigen-abilities.php`). Nothing is executed. Tests: `php test/kaigen-plugin/abilities.test.php` (`yarn test:plugin`).
- `GET /wp-json/kaigen/v1/content` - Get content library; since 1.17.3 titles and excerpts come as they are read, without HTML codes (`Kaigen_Content::plain_text`), and the content whole, past « Read more » and the page breaks; a post under a password gives none
- `POST /wp-json/kaigen/v1/content` - Create post
- `GET /wp-json/kaigen/v1/content/{id}` - Get specific post; since 1.12.0 `extensions.page_editor` is the post's own editor, read from what it holds (`Kaigen_Zones::editor_of`), while `extensions.editor_type` stays the site's (ADR 0193)
- `POST /wp-json/kaigen/v1/content/{id}` - Update post (a v2 patch); since 1.11.0 `changes.repoints` replaces the address of the links that lead to a redirect, the `href` of an `a` tag alone, all or nothing (ADR 0189, `Kaigen_Content_Edits::apply_repoints`, tested by `php scripts/test-kaigen-content-edits.php`)
- `POST /wp-json/kaigen/v1/media/import` - Import a remote image into the media library: `source_url`, `filename`, `alt`, `title` and, since 1.17.2, `caption`, kept as the image's legend
- `POST /wp-json/kaigen/v1/links/repoint` - Since 1.15.0 (ADR 0216, `includes/class-kaigen-site-links.php`): `{ repoints: [{ from, to }] }`, the links outside the articles' content that lead to a `from` take its `to`: a custom menu item's `_menu_item_url`, the `href` and block `url` attributes of the `wp_navigation`, `wp_template_part` and `wp_block` posts, and of the block, text and HTML widgets; the address alone, its fragment kept, compared host without `www.` and path without its trailing slash, a relative one read against the site; `wp_update_nav_menu` fired for each menu touched; a WordPress user needs `edit_theme_options`. Answers the `places` rewritten (`kind`, `id`, `label`). `/structure` also says `redirectManagers` since 1.15.0, read only. Tests: `php test/kaigen-plugin/site-links.test.php` (`yarn test:plugin`).
- `GET /wp-json/kaigen/v1/links` - Get internal linking candidates
- `GET /wp-json/kaigen/v1/m/script` - The audience measurement script (Umami's, read on Tamiro's instance once a day), no key (1.5.0; `/m.js` until 1.6.0, a `.js` route a host's web server answers 404 before WordPress)
- `POST /wp-json/kaigen/v1/m/api/send` - Relay one measurement call to Tamiro's instance, same origin only, no key (1.5.0)
- `POST /wp-json/kaigen/v1/m/goals` - What a page found for each measurement goal, from `kaigen-goals.js`, same origin only, passed to Tamiro at most every ten minutes (1.6.0, ADR 0104)
- `POST /wp-json/kaigen/v1/measure/goals` - The active goal rules pushed by Tamiro at each decision, API key required (1.6.2)
- `POST /wp-json/kaigen/v1/self-update` - Install the latest release of the plugin's own repository, Tamiro's key only, nothing in the request (1.14.0, ADR 0199)
- `GET /wp-json/kaigen/v1/schema` - Schema templates and the SEO plugin's schema settings per post type (1.4.0)
- `POST /wp-json/kaigen/v1/schema/templates` - Save or delete schema templates (1.4.0)
- `POST /wp-json/kaigen/v1/schema/settings` - Set the schema type of a post type in Yoast or Rank Math, closed lists (1.4.0)
- `POST /wp-json/kaigen/v1/schema/assign` - Name a template on posts, `_kaigen_schema_template` (1.4.0)
- `GET /wp-json/kaigen/v1/schema/samples` - A few posts of a scope with their custom fields and terms (1.4.0)
- `POST /wp-json/kaigen/v1/schema/preview` - The node a template prints on given posts, nothing saved (1.4.0)
- `POST /wp-json/kaigen/v1/resolve` - The posts behind addresses: their type and terms (1.4.0)
- `GET /wp-json/kaigen/v1/zones/{id}` - A page's editor, modified date, text zones and sections, read live (1.7.0, ADR 0108)
- `POST /wp-json/kaigen/v1/zones/{id}` - Rewrite zones, insert blocks, duplicate a section, all or nothing, after keeping an exact copy of the page (1.7.0)
- `POST /wp-json/kaigen/v1/zones/{id}/revert` - Bring the page back to a copy a write kept (1.7.0)

All endpoints but `m/script`, `m/api/send` and `m/goals` require authentication via API key or application password.

A request authenticated by the API key runs without a WordPress user, so no capability check applies to it. Since 1.3.0 (security audit 2026-10-05, `validate_write_scope` of `includes/class-kaigen-update.php`), what it may write is bounded, and a refusal answers `403` or `422` naming what it refused:

- read, list, create and update only the public content types of the site, the media library left out (since 1.13.0; the types enabled in the **Post Types** tab before), and since 1.14.0 create only in those types (any existing type before);
- no meta WordPress protects (a leading underscore), except the SEO plugins' keys (`_yoast_wpseo_*`, `rank_math_*`, `_seopress_*`); `seo.raw_meta` holds SEO keys only; with ACF active, only fields ACF knows;
- an author only if that user can edit the post type, terms only of the taxonomies of the post type.

An update writes only the fields its patch changes. Up to 1.2.x it wrote back the whole merged document: every meta of the post, read serialized, was serialized a second time (another plugin's arrays broke), and `wp_update_post` ran even for a meta-only change, passing the content through the HTML filter of a request without a user. Up to 1.14.0 an update handed WordPress its content, title and metas unslashed: WordPress removes one level of backslashes on save, so a link or heading edit, which writes back the post's own content, turned the `\u002d`, `\u003c` of Gutenberg block attributes into `u002d`, `u003c` (Novalturel, 2026-11-18); every write is slashed since (`php test/kaigen-plugin/update-slashes.test.php`). Since 1.17.1 (ADR 0287) an update that writes anything beside the post itself (title and description of the SEO plugin, structured data, fields, taxonomies, media) tells the page caches of that page once everything is written, `purge_page_cache`: WordPress's object cache, then, on a published post and when present, Faaaster and Nginx Helper, WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache and SiteGround Optimizer. Never the whole site: SiteGround, which empties it when given the home page's address, is not called for the home page. The post is never saved again for it, and a cache plugin that fails is logged, the write kept (`php test/kaigen-plugin/update-page-cache.test.php`).

Since 1.4.0 (ADR 0064) an update may carry `expected_modified`, the post's `modified_gmt` as Tamiro read it: when the post changed since, nothing is written (`409`). Its changes may hold `links` (`text`, `sentence`, `href`: the words of a paragraph's or a list's text get the link, never inside a heading, a link or code; since 1.16.0 also a paragraph the classic editor writes without tags, a run of text and inline tags at the content's first level ended by a blank line, a comment or any other tag, `Kaigen_Content_Edits::text_blocks`, the blocks Tamiro reads its sentences from at proposal) and `headings` (`text`, `action` `demote` or `remove`: an H1 of the content, its Gutenberg block included), all or nothing (`422` naming the one not found); the content is cut into its tags and texts, the fragment changed, the rest written back unchanged, without WordPress's HTML filter, which would strip from the rest of the post what a request without a user may not write (`includes/class-kaigen-content-edits.php`). Schema templates (`includes/class-kaigen-schema.php`, option `kaigen_schema_templates`, a post's own in `_kaigen_schema_template`) are rendered on every page view from the post's data (`post:`, `meta:` but never a protected one, `acf:`, `term:`, `const:` sources), nothing printed when a required property is missing; the node joins Yoast's graph (`wpseo_schema_graph`) or Rank Math's (`rank_math/json_ld`), never beside a node of its family, else the plugin prints its own graph; the automations' JSON-LD (`_kaigen_structured_data_json`) joins the same graph under the same rule.

The audience measurement (1.5.0, ADR 0075): the plugin prints on every public page a tag that loads `wp-content/uploads/kaigen/m.js` (a copy of Umami's tracker rewritten once a day, served by the web server without PHP since 1.6.2; `m/script` only when the file cannot be written), Umami's tracker read on the instance Tamiro runs and kept a day in a transient, with `data-host-url` pointing at `m` of this site, so that the script posts its visits to `m/api/send`, which relays them to the instance with the visitor's address (first of `X-Forwarded-For`), their browser and Umami's session token (`x-umami-cache`) both ways; same origin only, 120 calls a minute per visitor at most. The website id and the instance URL come from `POST api/wordpress/umami-config` on Tamiro, asked once and kept in `kaigen_settings` (`umami_website_id`, `umami_base_url`), retried ten times at most ten minutes apart when it fails. Since 1.17.0 (ADR 0266) they are kept with the address they were given to (`umami_config_site`, the site's `home` option, never a language plugin's filtered address): at another address, a copy of the site, they are dropped and asked again, and Tamiro refuses a copy (`409`, `code: key_held_by_another_site`), so the copy measures nothing; kept before 1.17.0, they are asked again once for this address. The native tracker of the versions before (`public/js/kaigen-tracker.js`, `/track`) is gone: Tamiro answers its calls 410.

The measurement goals (1.6.0, ADR 0104): the rules the client validated in Tamiro (a page reached, a click on a text, a link or a selector, a form sent, including the Ajax success events of Contact Form 7, WPForms, Gravity Forms, Ninja Forms and Elementor) are read with `umami-goals` every hour, kept in the option `kaigen_measure_goals`, printed as `window.kaigenGoals` before `public/js/kaigen-goals.js`, which sends one named event to Umami per rule met and tells the plugin once per session what the page holds for each rule. A form's content is never read.

The text zones of a page (1.7.0, ADR 0108, `includes/class-kaigen-zones.php` and `includes/zones/`): the editor is detected page by page (Elementor when `_elementor_edit_mode` is `builder`; Divi, Beaver Builder, Oxygen, Bricks and WPBakery detected and never written; Gutenberg when the page has blocks; else classic). A zone is a Gutenberg text block (paragraph, heading, list, button) found byte for byte without reserializing the blocks, a classic paragraph, heading or list, or a text field of an Elementor widget; a zone holding a shortcode, an embed, nested blocks or a dynamic tag is read but never rewritten. A write carries `expected_modified` and each zone's `hash` (`409` when either changed), its HTML is checked per role (text tags only, `http(s)`, relative or anchor links), and it applies all its operations or none. Before writing, the plugin keeps its own exact copy of the page (post meta `_kaigen_zones_backup_<id>`, read back first; dropped once restored, or once 30 days old: by the next write on its page, and since 1.9.0 by a daily purge of the whole site, `kaigen_purge_page_copies`, ADR 0152; deleting the plugin deletes them, `uninstall.php`) and answers its name (`backup`); `revert` restores that copy, never a WordPress revision, refused when the page changed since Tamiro's last write. Gutenberg and classic contents are written back byte for byte outside the zones, without WordPress's HTML filter; an Elementor page is saved through Elementor's document API as its author, which regenerates its CSS. Every write and revert answers its `integrity`. A section (Elementor section or container; Gutenberg group, columns, column, cover, media and text) is duplicated whole among its siblings: every text it keeps rewritten, its images kept and reported to replace, inner elements only removed, anchors removed, button links set to checked addresses, never an H1 kept (`422 copy_keeps_h1`, the heading dropped from the copy or another section chosen); a section holding a form, HTML, a shortcode, a global or dynamic widget or an unknown widget is not duplicable. Tests: `php test/kaigen-plugin/zones.test.php` (`yarn test:plugin`), without WordPress.

## Supported Plugins

### Custom Fields

- Advanced Custom Fields (ACF)
- Meta Box
- Pods
- CMB2

### SEO Plugins

- Yoast SEO
- Rank Math
- SEOPress
- All in One SEO

### Page Builders

- Gutenberg (Block Editor)
- Classic Editor
- Elementor
- Beaver Builder
- Divi

## Developer Hooks

### Filters

```php
// Modify post types list
add_filter('kaigen_post_types', function($post_types) {
    // Your custom logic
    return $post_types;
});

// Modify custom fields
add_filter('kaigen_custom_fields', function($fields, $post_type) {
    // Your custom logic
    return $fields;
}, 10, 2);

// Modify editor URL
add_filter('kaigen_editor_url', function($url, $post_id) {
    // Your custom logic
    return $url;
}, 10, 2);
```

### Actions

```php
// Before post update
add_action('kaigen_before_update', function($post_id, $data) {
    // Your custom logic
}, 10, 2);

// After post update
add_action('kaigen_after_update', function($post_id, $result) {
    // Your custom logic
}, 10, 2);
```

## Troubleshooting

### Connection Test Fails

1. Verify your API key or application password is correct
2. Check that your WordPress site is accessible via HTTPS
3. Ensure no firewall is blocking requests from Tamiro
4. Check WordPress error logs for details

### "Open in Tamiro" Button Not Showing

1. Verify the post type is enabled in settings
2. Check that your user role has `kaigen_edit_posts` capability
3. Clear browser cache and reload

### Sync Fails

1. Check that you have published content
2. Verify your API key has write permissions
3. Check sync logs for error details
4. Increase PHP memory limit if needed

## Security

- API keys are encrypted using WordPress salts before storage
- All communication uses HTTPS
- Rate limiting prevents abuse (60 requests per minute)
- Role-based access control
- Input sanitization and validation
- Audit logging of all activities

## Support

For support, please contact:
- Email: support@kaigen.app
- Documentation: https://docs.kaigen.app
- GitHub Issues: https://github.com/laurentvergnaud/kaigen-plugin/issues

## Changelog

### 1.0.0 (2024-11-24)
- Initial release
- API Key and Application Password authentication
- Custom post type selection
- Content discovery and sync
- Editor integration
- Role-based permissions
- Audit logging
- ACF, Meta Box, Pods, CMB2 support
- Yoast, Rank Math, SEOPress integration

## License

GPL v2 or later

## Credits

Developed by the Tamiro team.




