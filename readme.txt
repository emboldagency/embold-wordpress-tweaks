=== emBold Wordpress Tweaks ===
Contributors: itsjsutxan, emboldtyler
Tags: tweaks, improvements
Requires at least: 6.0
Tested up to: 6.9.0
Stable tag: 1.13.0
Requires PHP: 7.4

A collection of our common tweaks and upgrades to WordPress.

== Description ==

# Tweaks and Changes to WordPress

There are common changes we normally have to make in every generic WordPress website.

1. Allow SVG uploads in the admin panel.
2. Local only: Defer and async various Gutenberg scripts to avoid Coders 502 errors.
3. Non-prod only: Disable all "wp_mail" functions by default so Mailgun can't randomly mass email users. This will also break the test
   email sent out from local. Override SMTP settings with constants or plugin options.
4. Disable the XML-RPC functionality.
5. Remove line breaks from img tags if litespeed cache plugin is active.
6. Allow searching for posts/pages by slug in the admin panel using the prefix 'slug:' before the search term.
7. Adds a slug column to the posts/pages tables in the admin panel.
8. Disables plugin, theme, and file management unless email is our set email. Additional emails can be set in the wp-config.
9. Adds a "Duplicate" row action to posts, pages, and custom post types to clone them as a new draft.
10. Disables the built-in WordPress emoji JavaScript and styles.
11. Disables Dashicons on the front end for logged out users.
12. Removes the RSD (Really Simple Discovery) link tag from the page head.
13. Removes the shortlink tag from the page head.
14. Removes the WordPress version generator meta tag from the page head and RSS/Atom feeds.
15. Removes the RSS/Atom feed link tags from the page head.
16. Removes WP REST API metadata (discovery link tag and HTTP header) from the page head without disabling the REST API.
17. Disables automatic oEmbed embedding (YouTube, Tweets, etc.) when pasting a URL into post content. Off by default.
18. Adds a "Used in" list and an opt-in checkbox to the image attachment editor (and Media Library modal) to fill in blank Image block alt text from the attachment's Alt Text, on the posts shown. A WP-CLI command for a bulk retroactive fix is also available.


## Strict requirements

1. Define the 'WP_ENVIRONMENT_TYPE' as 'development', 'staging', or 'production' in the corresponding wp-config.php

```php
define('WP_ENVIRONMENT_TYPE', 'development');
```

2. Make sure that our user account for the site is set to info@embold.com or info@wphaven.app.

## Configuration

This plugin uses constants in wp-config.php to control behavior across environments.

**Mail Configuration**
`define('DISABLE_MAIL', false);` // Enable mail
`define('EMBOLD_SMTP_HOST', 'mailpit');` // Define SMTP host to enable override mode

**Full Documentation**
For a complete list of all available constants (including SMTP settings, security toggles, and performance options), please refer to the [GitHub Repository](https://github.com/emboldagency/embold-wordpress-tweaks).

== Changelog ==

= Unreleased =
* Add `--format=<table|csv|json|yaml|count>` to `wp embold sync-image-alt`: lists every post that would change instead of just a summary count, with its title, edit link, attachment, and current vs. new alt text. Always preview-only regardless of `--dry-run` — review before trusting a run against real content, especially with `--force`.

= 1.13.0 =
* Add "Image Alt Text Sync" feature: the Image block is static — it bakes `alt` text into post content at insert time and never re-reads the attachment's Alt Text afterward, so editing Alt Text in the Media Library never reaches existing content on its own. Adds a "Used in" table to the image attachment editor and the Media Library's Attachment Details panel, listing every post embedding that image with its current alt text, each with its own checkbox to sync it to the attachment's alt text on save — pre-checked where currently blank, left for you to decide where text is already set. Deliberately manual and human-reviewed rather than automatic: a blank alt can be an editor's intentional choice for a decorative image, and nothing can tell that apart from an alt nobody ever set. On by default; toggle via the settings page or the EMBOLD_SYNC_IMAGE_ALT_TEXT constant.
* Add `wp embold sync-image-alt` WP-CLI command for a bulk retroactive fix across a whole site, independent of the feature toggle above. Supports `--dry-run` to preview and `--force` to also overwrite non-blank alt text that differs from the attachment.

= 1.12.1 =
* Fix: the first save of Elevated Admin Emails is no longer lost when WP Haven Connect is active. On a site whose settings had never been saved (or after a reset), the emails only stuck on the second save.

= 1.12.0 =
* Fix: Mailgun in API mode no longer sends real mail while mail is blocked or overridden. It replaces wp_mail() and skipped both, so non-production sites sent through it until an admin visit deactivated the plugin.
* Fix: a site that sets only the legacy WP_ENV, or no environment at all, is no longer treated as production. Unconfigured sites are inferred from the home URL (*.embold.net, *.wphaven.dev and staging.* read as staging).
* Fix: Gravity SMTP is deactivated while mail is blocked or overridden, since it ignored the SMTP override.
* Send Gravity Forms notifications inline outside production instead of queueing them for WP-Cron, which silently lost them where the cron loopback can't reach the site. Toggle on the Mail tab or with EMBOLD_SYNC_GF_NOTIFICATIONS.

= 1.11.0 =
* Add "Highlight Custom HTML Blocks" feature: outlines and labels Custom HTML blocks in the block editor so embed code made only of script tags doesn't look like an empty block. On by default; toggle via the settings page or the EMBOLD_HIGHLIGHT_HTML_BLOCKS constant.
* Reorganize the settings page into tabs: Security, Mail, Admin & Editor, Performance and Developer.
* Fix: saving the settings page no longer turns off options locked by a constant, or loosens user restrictions when LOOSE_USER_RESTRICTIONS is set.
* Fix: saving the settings page no longer copies constant-defined SMTP values (including the password) into the database.

= 1.10.4 =
* Fix the plugin header version so WordPress offers this update; 1.10.3 was tagged with an older header, so sites never saw it.

= 1.10.3 =
* Version bump to fix WP version comparison downgrade warning

= 1.10.2 =
* Internal: Upgraded deployment pipeline to generate checksum-compliant release zips.

= 1.10.0 =
* Add "Disable WP Emoji" feature: disables the built-in WordPress JavaScript/styles used to render emojis on the front end. Toggle via the settings page or the EMBOLD_DISABLE_WP_EMOJI constant.
* Add "Disable Dashicons" feature: disables Dashicons on the front end for logged out users. Toggle via the settings page or the EMBOLD_DISABLE_DASHICONS constant.
* Add "Disable RSD Link" feature: removes the Really Simple Discovery (RSD) link tag from the page head. Toggle via the settings page or the EMBOLD_DISABLE_RSD_LINK constant.
* Add "Disable Shortlink" feature: removes the shortlink tag from the page head. Toggle via the settings page or the EMBOLD_DISABLE_SHORTLINK constant.
* Add "Disable Generator Tag" feature: removes the WordPress version generator meta tag from the page head and RSS/Atom feeds. Toggle via the settings page or the EMBOLD_DISABLE_GENERATOR_TAG constant.
* Add "Disable RSS Links" feature: removes the RSS/Atom feed link tags from the page head. Toggle via the settings page or the EMBOLD_DISABLE_RSS_LINKS constant.
* Add "Disable WP REST Metadata" feature: removes WP REST metadata from the page head (discovery link tag and HTTP header) without disabling the REST API itself. Toggle via the settings page or the EMBOLD_DISABLE_REST_METADATA constant.
* Add "Disable oEmbed" feature: disables the automatic embedding of content (such as YouTube videos and Tweets) when pasting a URL into post content. Unchecked (disabled) by default. Toggle via the settings page or the EMBOLD_DISABLE_OEMBED constant.

= 1.9.0 =
* Add "Duplicate Post/Page" feature: adds a "Duplicate" link to the row actions on posts, pages, and custom post types that clones the item (content, post meta, and taxonomy terms) as a new draft and opens it in the editor. Toggle via the settings page or the EMBOLD_ENABLE_DUPLICATE_POST constant.

= 1.8.1 =
* Fix bug preventing ELEVATED_EMAILS field from persisting.
* Linting fixes.

= 1.8.0 =
* Enhance XML-RPC disable feature: add X-Pingback header removal and explicit pingback.ping method removal for complete security hardening
* Add conflict detection warning for remove-xmlrpc-pingback-ping plugin (displays banner when both are enabled)
* Add Settings link to plugin row on plugins page for easier access

= 1.7.0 =
* Add support for SMTP authentication: smtp_username and smtp_password (via plugin options or EMBOLD_SMTP_USERNAME and EMBOLD_SMTP_PASSWORD constants). Also add smtp_secure option/constant to control encryption ('' | 'ssl' | 'tls').
* Enable SMTPAuth automatically when smtp_username is provided; preserves previous behavior (no auth) when empty.
* Add unsaved changes warning to settings page before sending test email
* Enhance error suppression to filter PHP errors and warnings by string
* Auto update mu-plugin
* Add constant support for more settings
* Update README.md and readme.txt plugin documentation

= 1.6.0 =
* Add plugin options page with settings.
* Implement SMTP override functionality for non-production environments with configurable host, port, from email, and from name.
* Migrate log suppression feature from wphaven-connect including MU-plugin template for early suppression.
* Add support for EMBOLD_SUPPRESS_LOGS_EXTRA constant for custom notice string suppression (supports array or newline-separated string format).
* Add plugin reset tool to clear MU-plugin when plugin is deactivated.
* Improve development workflow with updated build process and documentation.

= 1.5.0 =
* Remove EMBOLD_ADMIN_URL constant and related admin URL change feature
* Updated development documentation and Docker setup (README.md changes only)

= 1.4.0 =
* Allow changing the admin URL with EMBOLD_ADMIN_URL constant

= 1.3.0 =
* Allow sending email on local/staging with flag

= 1.2.0 =
* Remove Howdy from the admin bar my account menu item

= 1.1.4 =
* Also disable mail when WP_ENVIRONMENT_TYPE is 'maintenance'

= 1.1.3 =
* Don't hide the plugin from the wp cli

= 1.1.2 =
* Swap 'install_plugins' disabled permission for 'update_plugins' disabled permission

= 1.1.1 =
* Also disable mail when WP_ENVIRONMENT_TYPE is staging or local

= 1.1.0 =
* Add info@wphaven.app to default emails
* Add distignore for wp-cli/dist-archive-command

= 1.0.0 =
* Disable plugin, theme, and file editing for accounts that are now designated as super admins via the wp-config

= 0.8.1 =
* fix for search-by-slug sometimes breaking frontend results

= 0.8.0 =
* disable ACF shortcode content escaping

= 0.7.0 =
* disable ACF shortcode content escaping

= 0.6.0 =
* go open source, remove coder async defer scripts

= 0.5.0 =
* skip checking for plugin updates if the API is down

= 0.4.0 =
* show post/page slugs in the admin panel and enable slug search

= 0.3.4 =
* check for is_plugin_active function existing before using it

= 0.3.3 =
* update linebreak removal function

= 0.3.0 =
* remove linebreaks from img tags if litespeed enabled

= 0.2.7 =
* now stop deferring a few scripts

= 0.2.6 =
* defer and async some additional scripts when on Coder

= 0.2.5 =
* Disable XML-RPC for security reasons.

= 0.2.4 =
* Trim the value pulled for the GitHub token and fallback if key missing.

= 0.2.3 =
* Plugin update key now stored remotely

= 0.2.2 =
* Add plugin update ability

== Upgrade Notice ==

= 0.2.4 =
* Trim the value pulled for the GitHub token and fallback if key missing.
