<?php

namespace App\Admin;

use App\Utilities\ImageAltSync;

/**
 * Surfaces where an image attachment is used, and lets an editor opt in,
 * per post, to syncing that post's alt text to the attachment's current
 * Alt Text — on the attachment edit screen and the Media Library modal's
 * "Attachment Details" panel (the same filters reach both).
 *
 * Deliberately human-in-the-loop rather than automatic: a blank alt can
 * mean "nobody ever set it" (the bug this fixes) or "an editor deliberately
 * cleared it for a decorative image per WCAG" (a correct accessibility
 * choice this must not undo) — both are byte-identical `alt=""` in
 * storage, so no heuristic can tell them apart safely. Showing the current
 * alt text per post and letting an editor pick which ones to sync,
 * including ones that already have text, sidesteps that entirely.
 */
class ImageAltSyncAttachmentFields {

	public function register(): void {
		add_filter( 'attachment_fields_to_edit', [ $this, 'addFields' ], 10, 2 );
		add_filter( 'attachment_fields_to_save', [ $this, 'saveFields' ], 10, 2 );
	}

	/**
	 * @param array<string, mixed> $form_fields Fields to render for this attachment.
	 * @param \WP_Post             $post        The attachment being edited.
	 * @return array<string, mixed>
	 */
	public function addFields( $form_fields, $post ) {
		if ( ! wp_attachment_is_image( $post->ID ) ) {
			return $form_fields;
		}

		$rows = '';

		foreach ( ImageAltSync::postsReferencing( $post->ID ) as $referencing_post ) {
			$alt = ImageAltSync::currentAltForPost( $referencing_post, $post->ID );

			// Not an actual core/image block for this attachment — the LIKE
			// pre-filter matched a coincidental substring elsewhere in the post.
			if ( $alt === null ) {
				continue;
			}

			$is_blank = $alt === '';

			$rows .= sprintf(
				'<tr>
					<th scope="row" class="check-column"><input type="checkbox" class="embold-alt-sync-row" name="attachments[%1$d][embold_sync_posts][]" value="%2$d"%3$s /></th>
					<td><a href="%4$s">%5$s</a></td>
					<td>%6$s</td>
				</tr>',
				(int) $post->ID,
				(int) $referencing_post->ID,
				$is_blank ? ' checked="checked"' : '',
				esc_url( (string) get_edit_post_link( $referencing_post->ID, 'raw' ) ),
				esc_html( get_the_title( $referencing_post ) ),
				$is_blank
					? '<em>' . esc_html__( '(blank)', 'embold-wordpress-tweaks' ) . '</em>'
					: esc_html( $alt )
			);
		}

		if ( $rows === '' ) {
			return $form_fields;
		}

		$container_id = 'embold-alt-sync-' . (int) $post->ID;

		$html  = '<div id="' . esc_attr( $container_id ) . '">';
		$html .= '<p style="margin:0 0 8px;">' . esc_html__( "Select which pages to update with this image's current alt text. Blank rows are pre-selected.", 'embold-wordpress-tweaks' ) . '</p>';
		$html .= '<table class="widefat fixed striped">';
		$html .= '<thead><tr>';
		$html .= '<td class="check-column"><label class="screen-reader-text" for="' . esc_attr( $container_id ) . '-select-all">' . esc_html__( 'Select all', 'embold-wordpress-tweaks' ) . '</label><input type="checkbox" id="' . esc_attr( $container_id ) . '-select-all" class="embold-alt-sync-select-all" /></td>';
		$html .= '<th>' . esc_html__( 'Page', 'embold-wordpress-tweaks' ) . '</th>';
		$html .= '<th>' . esc_html__( 'Current alt text', 'embold-wordpress-tweaks' ) . '</th>';
		$html .= '</tr></thead>';
		$html .= '<tbody>' . $rows . '</tbody>';
		$html .= '</table>';
		$html .= '</div>';

		$html .= '<script>(function(){'
			. 'var c=document.getElementById(' . wp_json_encode( $container_id ) . ');if(!c)return;'
			. 'var all=c.querySelector(".embold-alt-sync-select-all"),boxes=c.querySelectorAll(".embold-alt-sync-row");'
			. 'if(!all||!boxes.length)return;'
			. 'function syncAll(){var n=0;boxes.forEach(function(b){if(b.checked)n++;});all.checked=n===boxes.length;all.indeterminate=n>0&&n<boxes.length;}'
			. 'all.addEventListener("change",function(){boxes.forEach(function(b){b.checked=all.checked;});all.indeterminate=false;});'
			. 'boxes.forEach(function(b){b.addEventListener("change",syncAll);});'
			. 'syncAll();'
			. '})();</script>';

		$form_fields['embold_alt_sync'] = [
			'label' => __( 'Used in', 'embold-wordpress-tweaks' ),
			'input' => 'html',
			'html'  => $html,
		];

		return $form_fields;
	}

	/**
	 * @param array<string, mixed> $post       Attachment fields prepped for wp_update_post().
	 * @param array<string, mixed> $attachment Raw submitted fields, including our checkboxes.
	 * @return array<string, mixed>
	 */
	public function saveFields( $post, $attachment ) {
		$selected = $attachment['embold_sync_posts'] ?? [];

		if ( ! is_array( $selected ) || empty( $selected ) ) {
			return $post;
		}

		$attachment_id = (int) $post['ID'];
		$alt           = (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

		foreach ( $selected as $referencing_post_id ) {
			$referencing_post = get_post( (int) $referencing_post_id );

			if ( ! $referencing_post instanceof \WP_Post ) {
				continue;
			}

			// $force: the checkbox itself is the explicit, per-post confirmation
			// to overwrite — the editor has already seen this post's current
			// alt text in the table above and chose to replace it.
			ImageAltSync::syncPost( $referencing_post, $attachment_id, $alt, false, true );
		}

		return $post;
	}
}
