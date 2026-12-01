<?php

namespace App\Cli;

use App\Utilities\ImageAltSync;

/**
 * `wp embold sync-image-alt` — retroactively fill blank core/image block
 * alt text from each attachment's current Alt Text. One-off fix for
 * content saved before the automatic updated_postmeta hook existed (see
 * EmboldWordpressTweaks::syncImageAltText()); safe to re-run any time.
 */
class ImageAltSyncCommand {

	public static function register() {
		\WP_CLI::add_command( 'embold sync-image-alt', [ self::class, 'run' ] );
	}

	/**
	 * Fill blank core/image block alt text from each attachment's current
	 * Alt Text.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Report what would change without saving.
	 *
	 * [--force]
	 * : Also overwrite non-blank alt text that differs from the
	 * attachment's Alt Text. Without this, a non-blank alt is left alone,
	 * since it may be text an editor typed into that specific instance on
	 * purpose.
	 *
	 * ## EXAMPLES
	 *
	 *     wp embold sync-image-alt
	 *     wp embold sync-image-alt --dry-run
	 *     wp embold sync-image-alt --force
	 *
	 * @param array<int, string>   $args       Positional arguments (unused).
	 * @param array<string, mixed> $assoc_args Associative arguments; supports --dry-run and --force.
	 */
	public static function run( array $args, array $assoc_args ): void {
		$dry_run = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$force   = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false );

		$attachment_ids = get_posts(
			[
				'post_type'      => 'attachment',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_wp_attachment_image_alt', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-off maintenance command, not a hot path.
				'meta_compare'   => 'EXISTS',
			]
		);

		$progress    = \WP_CLI\Utils\make_progress_bar( 'Syncing image alt text', count( $attachment_ids ) );
		$total_posts = 0;

		foreach ( $attachment_ids as $attachment_id ) {
			$total_posts += ImageAltSync::syncAttachment( (int) $attachment_id, $dry_run, $force );
			$progress->tick();
		}

		$progress->finish();

		\WP_CLI::success(
			$dry_run
				? "{$total_posts} post(s) would be updated."
				: "{$total_posts} post(s) updated."
		);
	}
}

ImageAltSyncCommand::register();
