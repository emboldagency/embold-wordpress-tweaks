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
	 * [--format=<format>]
	 * : Always preview-only, regardless of --dry-run: lists every post
	 * that would change instead of just a summary count, one row per
	 * post, with its title, edit link, the attachment, and its current
	 * vs. new alt text — nothing is saved. Review this before trusting a
	 * run against real content, especially with --force.
	 * ---
	 * default: summary
	 * options:
	 *   - summary
	 *   - table
	 *   - csv
	 *   - json
	 *   - yaml
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp embold sync-image-alt
	 *     wp embold sync-image-alt --dry-run
	 *     wp embold sync-image-alt --dry-run --force --format=table
	 *     wp embold sync-image-alt --force
	 *
	 * @param array<int, string>   $args       Positional arguments (unused).
	 * @param array<string, mixed> $assoc_args Associative arguments; supports --dry-run, --force and --format.
	 */
	public static function run( array $args, array $assoc_args ): void {
		$dry_run = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', false );
		$force   = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false );
		$format  = (string) \WP_CLI\Utils\get_flag_value( $assoc_args, 'format', 'summary' );

		$changes = ImageAltSync::plannedChanges( $force );

		if ( $format !== 'summary' ) {
			self::report( $changes, $format );
			return;
		}

		if ( ! $dry_run ) {
			foreach ( $changes as $change ) {
				ImageAltSync::syncPost( $change['post'], $change['attachment_id'], $change['new_alt'], false, $force );
			}
		}

		\WP_CLI::success(
			$dry_run
				? count( $changes ) . ' post(s) would be updated.'
				: count( $changes ) . ' post(s) updated.'
		);
	}

	/**
	 * Print $changes in $format. Read-only — nothing is saved.
	 *
	 * @param array<int, array{post: \WP_Post, attachment_id: int, current_alt: string, new_alt: string}> $changes Planned changes to print.
	 * @param string                                                                                      $format Any wp-cli list format (table, csv, json, yaml, count).
	 */
	private static function report( array $changes, string $format ): void {
		$rows = [];

		foreach ( $changes as $change ) {
			$rows[] = [
				'post_id'       => $change['post']->ID,
				'post_title'    => $change['post']->post_title,
				// get_edit_post_link() checks capabilities against the current user, which
				// WP-CLI runs as none of by default — build the URL directly instead.
				'edit_link'     => admin_url( 'post.php?post=' . $change['post']->ID . '&action=edit' ),
				'attachment_id' => $change['attachment_id'],
				'current_alt'   => $change['current_alt'],
				'new_alt'       => $change['new_alt'],
			];
		}

		\WP_CLI\Utils\format_items(
			$format,
			$rows,
			[ 'post_id', 'post_title', 'edit_link', 'attachment_id', 'current_alt', 'new_alt' ]
		);
	}
}

ImageAltSyncCommand::register();
