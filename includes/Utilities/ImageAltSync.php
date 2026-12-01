<?php

namespace App\Utilities;

/**
 * Fills in blank alt text on core/image blocks from their attachment.
 *
 * The core Image block is static: `<img alt="...">` is serialized into
 * post_content at insert/save time and never re-read from the attachment
 * afterward. Editing Alt Text in the Media Library only affects new
 * inserts, so blocks inserted before an attachment had alt text stay
 * blank forever. This fills those in.
 *
 * Never overwrites a non-blank alt unless $force is passed — a non-blank
 * alt may be text an editor typed into that specific block instance on
 * purpose (Gutenberg supports per-instance alt text independent of the
 * attachment's own Alt Text field).
 */
class ImageAltSync {

	/**
	 * Sync every core/image block referencing $attachmentId, across all
	 * posts, to the attachment's current alt text.
	 *
	 * @return int Number of posts updated (or, with $dryRun, that would be).
	 */
	public static function syncAttachment( int $attachmentId, bool $dryRun = false, bool $force = false ): int {
		$alt = (string) get_post_meta( $attachmentId, '_wp_attachment_image_alt', true );

		$updated = 0;

		foreach ( self::postsReferencing( $attachmentId ) as $post ) {
			if ( self::syncPost( $post, $attachmentId, $alt, $dryRun, $force ) ) {
				++$updated;
			}
		}

		return $updated;
	}

	/**
	 * Patch a single post's content in place if it contains a stale
	 * core/image block for $attachmentId.
	 */
	public static function syncPost( \WP_Post $post, int $attachmentId, string $alt, bool $dryRun = false, bool $force = false ): bool {
		$changed = false;
		$blocks  = self::walkBlocks( parse_blocks( $post->post_content ), $attachmentId, $alt, $force, $changed );

		if ( ! $changed ) {
			return false;
		}

		if ( ! $dryRun ) {
			wp_update_post(
				[
					'ID'           => $post->ID,
					'post_content' => serialize_blocks( $blocks ),
				]
			);
		}

		return true;
	}

	/**
	 * The first alt text found on a core/image block referencing
	 * $attachmentId within $post, or null if none is found (e.g. the LIKE
	 * pre-filter in postsReferencing() matched a coincidental substring
	 * rather than an actual block). Read-only — does not patch anything.
	 *
	 * A post can embed the same attachment more than once with different
	 * per-instance alt text; this only reports the first match, which is
	 * a reasonable summary for a "used in" listing but not exhaustive.
	 */
	public static function currentAltForPost( \WP_Post $post, int $attachmentId ): ?string {
		return self::findAlt( parse_blocks( $post->post_content ), $attachmentId );
	}

	/**
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks to search.
	 */
	private static function findAlt( array $blocks, int $attachmentId ): ?string {
		foreach ( $blocks as $block ) {
			if (
				( $block['blockName'] ?? null ) === 'core/image'
				&& (int) ( $block['attrs']['id'] ?? 0 ) === $attachmentId
			) {
				$processor = new \WP_HTML_Tag_Processor( $block['innerHTML'] );
				if ( $processor->next_tag( 'img' ) ) {
					return (string) $processor->get_attribute( 'alt' );
				}
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = self::findAlt( $block['innerBlocks'], $attachmentId );
				if ( $found !== null ) {
					return $found;
				}
			}
		}

		return null;
	}

	/**
	 * Posts whose content mentions this attachment ID. A cheap LIKE
	 * pre-filter — callers that care about an exact match (walkBlocks(),
	 * findAlt()) re-check the block + id themselves, so a coincidental
	 * substring match here is harmless, just excluded downstream.
	 *
	 * @return \WP_Post[]
	 */
	public static function postsReferencing( int $attachmentId ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cheap candidate pre-filter, no suitable WP_Query/cache equivalent for an arbitrary post_content substring match.
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts}
				 WHERE post_status NOT IN ( 'auto-draft', 'trash' )
				   AND post_type NOT IN ( 'attachment', 'revision', 'nav_menu_item' )
				   AND post_content LIKE %s",
				'%"id":' . $attachmentId . '%'
			)
		);

		return array_values( array_filter( array_map( 'get_post', $ids ) ) );
	}

	/**
	 * @param array<int, array<string, mixed>> $blocks Parsed blocks to walk.
	 * @return array<int, array<string, mixed>>
	 */
	private static function walkBlocks( array $blocks, int $attachmentId, string $alt, bool $force, bool &$changed ): array {
		foreach ( $blocks as &$block ) {
			if (
				( $block['blockName'] ?? null ) === 'core/image'
				&& (int) ( $block['attrs']['id'] ?? 0 ) === $attachmentId
			) {
				$patched = self::patchImgAlt( $block['innerHTML'], $alt, $force );
				if ( $patched !== null ) {
					$block['innerHTML']    = $patched;
					$block['innerContent'] = [ $patched ];
					$changed               = true;
				}
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				$block['innerBlocks'] = self::walkBlocks( $block['innerBlocks'], $attachmentId, $alt, $force, $changed );
			}
		}

		return $blocks;
	}

	/**
	 * Set the `<img>` tag's alt attribute, returning the updated HTML, or
	 * null if there's no `<img>` tag or nothing needs to change.
	 *
	 * Without $force: only fills a blank alt. With $force: also overwrites
	 * a non-blank alt that differs from $alt.
	 */
	private static function patchImgAlt( string $html, string $alt, bool $force ): ?string {
		$processor = new \WP_HTML_Tag_Processor( $html );

		if ( ! $processor->next_tag( 'img' ) ) {
			return null;
		}

		$current = (string) $processor->get_attribute( 'alt' );

		if ( $current === $alt ) {
			return null;
		}

		if ( $current !== '' && ! $force ) {
			return null;
		}

		if ( $alt === '' ) {
			return null;
		}

		$processor->set_attribute( 'alt', $alt );

		return $processor->get_updated_html();
	}
}
