<?php
/**
 * Admin menu cleanup.
 *
 * @package HerdExperience
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hide platform plugin menus from everyone but Super Admins, and drop the
 * empty separators plugins leave in the admin menu.
 */
final class Herd_Experience_Admin_Menu {
	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function bootstrap() {
		// Late, after plugins have added their menus.
		add_action( 'admin_menu', array( __CLASS__, 'remove_plugin_menus' ), 999 );
		add_action( 'admin_menu', array( __CLASS__, 'remove_stray_separators' ), 9999 );
	}

	/**
	 * Remove plugin menus that only Super Admins manage.
	 *
	 * @return void
	 */
	public static function remove_plugin_menus() {
		if ( is_super_admin() ) {
			return;
		}

		/**
		 * Filters the admin menu slugs hidden from everyone but Super Admins.
		 *
		 * @param string[] $slugs Top-level menu slugs.
		 */
		$slugs = (array) apply_filters(
			'herd_experience_super_admin_menus',
			array(
				'lockr',        // Lockr.
				'wp-mail-smtp', // WP Mail SMTP.
				'WFLS',         // Wordfence Login Security.
			)
		);

		foreach ( $slugs as $slug ) {
			remove_menu_page( $slug );
		}
	}

	/**
	 * Remove separators that aren't core's.
	 *
	 * Core's separators have slugs starting with `separator`. Plugins such
	 * as WP Mail SMTP add separator-styled items with other slugs, which
	 * show as empty menu entries.
	 *
	 * @return void
	 */
	public static function remove_stray_separators() {
		global $menu;

		foreach ( (array) $menu as $position => $item ) {
			if ( isset( $item[2], $item[4] ) && str_contains( $item[4], 'wp-menu-separator' ) && ! str_starts_with( $item[2], 'separator' ) ) {
				unset( $menu[ $position ] ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
	}
}
