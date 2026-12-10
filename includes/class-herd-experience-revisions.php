<?php
/**
 * Keep editors in the block editor after restoring a revision.
 *
 * @package HerdExperience
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stop "Restore This Revision" on the classic revisions screen from bouncing back to it.
 *
 * When a post type has a classic meta box, WordPress 7.x turns off in-editor
 * revisions and Gutenberg's useClassicRevisionRedirect sends any editor URL
 * with `revision=` to revision.php. Core's restore redirects to the editor with
 * `revision=<id>`, so the editor loads and jumps straight back to the revisions
 * screen. Dropping that arg keeps the editor open; the restore has already
 * succeeded, but the "restored to revision from [date]" notice no longer shows.
 *
 * Remove this class once https://github.com/WordPress/gutenberg/pull/82158 ships.
 */
final class Herd_Experience_Revisions {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function bootstrap() {
		add_action( 'wp_restore_post_revision', array( __CLASS__, 'on_restore' ) );
	}

	/**
	 * Filter the redirect that follows a restore from the revisions screen.
	 *
	 * @return void
	 */
	public static function on_restore() {
		if ( 'revision.php' !== ( $GLOBALS['pagenow'] ?? '' ) ) {
			return;
		}

		add_filter( 'wp_redirect', array( __CLASS__, 'remove_revision_arg' ) );
	}

	/**
	 * Remove the `revision` query arg from a redirect location.
	 *
	 * @param string $location Redirect URL.
	 * @return string
	 */
	public static function remove_revision_arg( $location ) {
		return remove_query_arg( 'revision', $location );
	}
}
