<?php
/**
 * @wordpress-plugin
 * Plugin Name:        emBold WordPress Tweaks
 * Plugin URI:         https://embold.com
 * Description:        A collection of our common tweaks and upgrades to WordPress.
 * Version:            1.13.0
 * Author:             emBold
 * Author URI:         https://embold.com/
 * Primary Branch:     master
 */

// Prevent direct access to this file
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Include plugin classes
require_once plugin_dir_path( __FILE__ ) . 'includes/EmboldWordpressTweaks.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/Utilities/Environment.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/Utilities/ImageAltSync.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/Services/DisableMailService.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/Admin/SettingsPage.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/Admin/ImageAltSyncAttachmentFields.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once plugin_dir_path( __FILE__ ) . 'includes/Cli/ImageAltSyncCommand.php';
}

require 'plugin-update-checker/plugin-update-checker.php';

use App\Admin\SettingsPage;
use App\Services\DisableMailService;
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$embold_update_checker = PucFactory::buildUpdateChecker(
	'https://github.com/emboldagency/embold-wordpress-tweaks/',
	__FILE__,
	'embold-wordpress-tweaks'
);

// Set authentication and enable release assets
/** @var \YahnisElsts\PluginUpdateChecker\v5p4\Vcs\GitHubApi $api */
$api = $embold_update_checker->getVcsApi();
$api->enableReleaseAssets();

// Register deactivation hook
register_deactivation_hook( __FILE__, '\App\EmboldWordpressTweaks::onDeactivation' );

// Plugin initialization
function embold_wordpress_tweaks_init() {
	// Create an instance of the plugin class
	$plugin = new \App\EmboldWordpressTweaks();

	// Apply user restrictions unless explicitly disabled
	if ( is_admin() && ! embold_tweaks_should_disable_restrictions() ) {
		// Allow specific users to edit files
		$plugin->allowSpecificUsersToEditFiles();
	}

	// Allow SVG uploads
	$plugin->addSvgSupport();

	// Disable XML-RPC
	$plugin->disableXmlRpc();

	// Disable the built-in WP emoji JavaScript/styles
	$plugin->disableWpEmoji();

	// Disable Dashicons for logged out users
	$plugin->disableDashiconsForLoggedOutUsers();

	// Disable the RSD link tag
	$plugin->disableRsdLink();

	// Disable the shortlink tag
	$plugin->disableShortlink();

	// Disable the WordPress generator meta tag
	$plugin->disableGeneratorTag();

	// Disable the RSS feed links in the page head
	$plugin->disableRssLinks();

	// Disable WP REST API metadata (head link + HTTP header)
	$plugin->disableRestMetadata();

	// Disable oEmbed auto-embedding of pasted URLs
	$plugin->disableOembed();

	// Remove line breaks from img tags if litespeed is enabled
	$plugin->removeLineBreaksFromImgTags();

	// Show post/page slugs in the admin panel and enable slug search
	$plugin->addSlugSearchAndColumns();

	$plugin->disableEscapingAcfShortcodes();

	$plugin->removeHowdy();

	// Outline Custom HTML blocks in the block editor
	$plugin->highlightHtmlBlocksInEditor();

	// Add "Duplicate" row action to posts/pages
	$plugin->enablePostDuplication();

	// Notice Suppression
	$plugin->enableNoticeSuppression();

	// Send Gravity Forms notifications inline outside production
	$plugin->forceSyncGravityFormsNotifications();

	// Fill in blank core/image block alt text from the attachment
	$plugin->syncImageAltText();

	// Register mail control service
	$mailService = new DisableMailService();
	$mailService->register();

	// Settings page (admin only)
	if ( is_admin() ) {
		$settings = new SettingsPage();
		$settings->register();
	}
}

/**
 * Determine if user restrictions should be disabled
 * Checks constant first, then option, defaults to false (restrictions enabled)
 *
 * @return bool True if restrictions should be disabled
 */
function embold_tweaks_should_disable_restrictions() {
	// Constant takes priority
	if ( defined( 'LOOSE_USER_RESTRICTIONS' ) ) {
		return (bool) constant( 'LOOSE_USER_RESTRICTIONS' );
	}

	// Plugin option
	$opts = get_option( 'embold_tweaks_options', [] );
	if ( isset( $opts['loose_user_restrictions'] ) ) {
		return (bool) $opts['loose_user_restrictions'];
	}

	// Default: restrictions are enabled (returns false)
	return false;
}

add_action( 'plugins_loaded', 'embold_wordpress_tweaks_init', 0 );
