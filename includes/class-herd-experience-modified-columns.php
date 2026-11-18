<?php
/**
 * Last Modified list-table columns.
 *
 * @package HerdExperience
 */

defined( 'ABSPATH' ) || exit;

/**
 * Add sortable Last Modified and Last Modified By columns to the Posts,
 * Pages, and custom post type list tables.
 *
 * Replaces the copies in the HerdPress, Marsha, and FortySeven themes. The
 * column keys are the ones those themes used, so theme code that hides or
 * moves `modified` on a post type's list keeps working.
 */
final class Herd_Experience_Modified_Columns {
	/**
	 * Last Modified column key.
	 */
	const MODIFIED_COLUMN = 'modified';

	/**
	 * Last Modified By column key.
	 */
	const MODIFIED_BY_COLUMN = 'modified_by';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function bootstrap() {
		// Core fires manage_pages_columns for pages and manage_posts_columns for
		// every other type; the custom column actions split on hierarchy.
		add_filter( 'manage_posts_columns', array( __CLASS__, 'add_columns' ), 10, 2 );
		add_filter( 'manage_pages_columns', array( __CLASS__, 'add_columns' ) );
		add_action( 'manage_posts_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'manage_pages_custom_column', array( __CLASS__, 'render_column' ), 10, 2 );
		add_action( 'load-edit.php', array( __CLASS__, 'add_sortable_filter' ) );
	}

	/**
	 * Whether the current user sees the columns on a post type's list.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	private static function is_shown( $post_type ) {
		/**
		 * Filters whether the Last Modified columns are shown. Default: Super
		 * Admins only (administrators on a single site).
		 *
		 * @param bool   $show      Whether to show the columns.
		 * @param string $post_type Post type of the list table.
		 */
		return (bool) apply_filters( 'herd_experience_modified_columns', is_super_admin(), $post_type );
	}

	/**
	 * Add the columns after Date, or at the end when there is no Date column.
	 *
	 * @param string[] $columns   Column headers.
	 * @param string   $post_type Post type; manage_pages_columns doesn't pass one.
	 * @return string[]
	 */
	public static function add_columns( $columns, $post_type = 'page' ) {
		if ( ! self::is_shown( $post_type ) ) {
			return $columns;
		}

		$added = array(
			self::MODIFIED_COLUMN    => __( 'Last Modified', 'herd-experience' ),
			self::MODIFIED_BY_COLUMN => __( 'Last Modified By', 'herd-experience' ),
		);

		$new_columns = array();

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;

			if ( 'date' === $key ) {
				$new_columns += $added;
			}
		}

		return $new_columns + $added;
	}

	/**
	 * Print a post's modified date or last editor.
	 *
	 * @param string $column_name Column key.
	 * @param int    $post_id     Post ID.
	 * @return void
	 */
	public static function render_column( $column_name, $post_id ) {
		if ( self::MODIFIED_COLUMN === $column_name ) {
			echo esc_html( get_the_modified_date( 'Y/m/d g:i a', $post_id ) );
		} elseif ( self::MODIFIED_BY_COLUMN === $column_name ) {
			echo esc_html( self::get_modified_by( get_post( $post_id ) ) );
		}
	}

	/**
	 * Get the display name of whoever last saved a post.
	 *
	 * The newest revision that isn't an autosave records it reliably; the
	 * block editor saves through the REST API, which doesn't update
	 * `_edit_last` (core #50255). Post types without revisions fall back to
	 * `_edit_last`, then to the post's author.
	 *
	 * @param WP_Post|null $post Post.
	 * @return string
	 */
	private static function get_modified_by( $post ) {
		if ( ! $post ) {
			return '';
		}

		$user_id = 0;

		// Newest first. Each user has at most one autosave, so a few cover it.
		foreach ( wp_get_post_revisions( $post, array( 'posts_per_page' => 5 ) ) as $revision ) {
			if ( ! wp_is_post_autosave( $revision ) ) {
				$user_id = (int) $revision->post_author;
				break;
			}
		}

		if ( ! $user_id ) {
			$user_id = (int) get_post_meta( $post->ID, '_edit_last', true );
		}

		if ( ! $user_id ) {
			$user_id = (int) $post->post_author;
		}

		$user = get_userdata( $user_id );

		return $user ? $user->display_name : '';
	}

	/**
	 * Make Last Modified sortable on the current Posts screen.
	 *
	 * Core's WP_Query already accepts `orderby=modified`, so only the header
	 * link is needed.
	 *
	 * @return void
	 */
	public static function add_sortable_filter() {
		$screen = get_current_screen();

		if ( $screen && self::is_shown( $screen->post_type ) ) {
			add_filter( "manage_{$screen->id}_sortable_columns", array( __CLASS__, 'add_sortable_column' ) );
		}
	}

	/**
	 * Sort by Last Modified, newest first on the first click.
	 *
	 * @param array $columns Sortable columns.
	 * @return array
	 */
	public static function add_sortable_column( $columns ) {
		$columns[ self::MODIFIED_COLUMN ] = array( 'modified', true );

		return $columns;
	}
}
