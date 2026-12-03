<?php
/**
 * Super Admin tools.
 *
 * @package HerdExperience
 */

defined( 'ABSPATH' ) || exit;

/**
 * Give Super Admins a Super Admin Tools admin bar menu and a Recently
 * Updated Pages link on Network Admin > Sites.
 */
final class Herd_Experience_Super_Admin_Tools {
	/**
	 * Admin bar node ID for the menu.
	 */
	const NODE = 'herd-super-admin-tools';

	/**
	 * Longest site name shown in the menu title, in characters.
	 */
	const TITLE_LENGTH = 30;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function bootstrap() {
		// After core adds My Sites (20) and Updates (50), so they can be removed.
		add_action( 'admin_bar_menu', array( __CLASS__, 'add_menu' ), 999 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'add_script' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'add_script' ) );
		add_filter( 'manage_sites_action_links', array( __CLASS__, 'add_recently_updated_link' ), 10, 2 );
	}

	/**
	 * Get the menu links.
	 *
	 * @return array<string, array{title: string, href: string, group?: string, meta?: array<string, string>}>
	 */
	private static function get_links() {
		$blog_id = get_current_blog_id();

		$links = array(
			'edit-site'      => array(
				'group' => 'site',
				'title' => __( 'Edit This Site', 'herd-experience' ),
				'href'  => network_admin_url( 'site-info.php?id=' . $blog_id ),
			),
			'site-plugins'   => array(
				'group' => 'site',
				'title' => __( 'Plugins', 'herd-experience' ),
				'href'  => admin_url( 'plugins.php' ),
			),
			'site-users'     => array(
				'group' => 'site',
				'title' => __( 'Users', 'herd-experience' ),
				'href'  => admin_url( 'users.php' ),
			),
			'recent-pages'   => array(
				'group' => 'site',
				'title' => __( 'Recently Updated Pages', 'herd-experience' ),
				'href'  => admin_url( 'edit.php?post_type=page&orderby=modified&order=desc' ),
			),
			'site-activity'  => array(
				'group' => 'site',
				'title' => __( 'Activity Log', 'herd-experience' ),
				'href'  => network_admin_url( 'admin.php?page=' . Herd_Experience_Activity_Log_Admin::PAGE . '&site=' . $blog_id ),
			),
			'all-sites'      => array(
				'group' => 'network',
				'title' => __( 'All Sites', 'herd-experience' ),
				'href'  => network_admin_url( 'sites.php?orderby=lastupdated&order=desc' ),
			),
			'new-site'       => array(
				'group' => 'network',
				'title' => __( 'Add New Site', 'herd-experience' ),
				'href'  => network_admin_url( 'site-new.php' ),
			),
			'all-plugins'    => array(
				'group' => 'network',
				'title' => __( 'All Plugins', 'herd-experience' ),
				'href'  => network_admin_url( 'plugins.php' ),
			),
			'network-events' => array(
				'group' => 'network',
				'title' => __( 'Network Activity Log', 'herd-experience' ),
				'href'  => network_admin_url( 'admin.php?page=' . Herd_Experience_Activity_Log_Admin::PAGE ),
			),
		);

		if ( ! Herd_Experience_Activity_Log::is_enabled() ) {
			unset( $links['site-activity'], $links['network-events'] );
		}

		// The MU Auth settings page only exists where MU Auth is loaded.
		if ( defined( 'MUCASAUTH_CAS_HOST' ) ) {
			$links['site-user-manager'] = array(
				'group' => 'site',
				'title' => __( 'Site User Manager', 'herd-experience' ),
				'href'  => admin_url( 'options-general.php?page=acf-options-mu-auth-settings' ),
			);
		}

		/**
		 * Filters the Super Admin Tools links, keyed by ID.
		 *
		 * `group` is `site` (default) for links about the current site or
		 * `network` for network-wide links. `meta` is passed to the admin
		 * bar node, such as `array( 'target' => '_blank' )`.
		 *
		 * @param array<string, array{title: string, href: string, group?: string, meta?: array<string, string>}> $links   Links.
		 * @param int                                                                                             $blog_id Current site ID.
		 */
		return (array) apply_filters( 'herd_experience_super_admin_tools_links', $links, $blog_id );
	}

	/**
	 * Replace My Sites and Updates with the Super Admin Tools menu.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 * @return void
	 */
	public static function add_menu( $wp_admin_bar ) {
		if ( ! is_super_admin() ) {
			return;
		}

		$wp_admin_bar->remove_node( 'my-sites' );
		$wp_admin_bar->remove_node( 'updates' );

		$environment = Herd_Experience_Environment_Indicator::get_environment();
		$blog_id     = get_current_blog_id();
		$site_name   = get_bloginfo( 'name' );

		$wp_admin_bar->add_node(
			array(
				'id'    => self::NODE,
				'title' => sprintf(
					'%1$s &middot; %2$d %3$s',
					'production' === $environment ? esc_html__( 'Live', 'herd-experience' ) : esc_html( ucfirst( $environment ) ),
					$blog_id,
					esc_html( wp_html_excerpt( $site_name, self::TITLE_LENGTH, '…' ) )
				),
				'meta'  => array(
					/* translators: 1: Site name, 2: Site ID. */
					'title' => sprintf( __( 'Super Admin Tools for %1$s (site %2$d)', 'herd-experience' ), $site_name, $blog_id ),
				),
			)
		);

		$wp_admin_bar->add_group(
			array(
				'id'     => self::NODE . '-site',
				'parent' => self::NODE,
			)
		);

		$wp_admin_bar->add_group(
			array(
				'id'     => self::NODE . '-network',
				'parent' => self::NODE,
				'meta'   => array( 'class' => 'ab-sub-secondary' ),
			)
		);

		$wp_admin_bar->add_node(
			array(
				'id'     => self::NODE . '-site-id',
				'parent' => self::NODE . '-site',
				/* translators: %d: Site ID. */
				'title'  => sprintf( __( 'Site ID: %d', 'herd-experience' ), $blog_id ),
				'href'   => '#',
				'meta'   => array(
					'title' => __( 'Copy the site ID', 'herd-experience' ),
				),
			)
		);

		foreach ( self::get_links() as $id => $link ) {
			$wp_admin_bar->add_node(
				array(
					'id'     => self::NODE . '-' . $id,
					'parent' => self::NODE . '-' . ( 'network' === ( $link['group'] ?? 'site' ) ? 'network' : 'site' ),
					'title'  => esc_html( $link['title'] ),
					'href'   => $link['href'],
					'meta'   => $link['meta'] ?? array(),
				)
			);
		}
	}

	/**
	 * Copy the site ID when Site ID is clicked.
	 *
	 * @return void
	 */
	public static function add_script() {
		if ( ! is_super_admin() || ! is_admin_bar_showing() ) {
			return;
		}

		$script = sprintf(
			'document.addEventListener( "click", function ( event ) {
				var link = event.target.closest( "#wp-admin-bar-%1$s-site-id > .ab-item" );
				if ( ! link ) { return; }
				event.preventDefault();
				var label = link.textContent;
				navigator.clipboard.writeText( %2$s ).then( function () {
					link.textContent = %3$s;
					setTimeout( function () { link.textContent = label; }, 1500 );
				} );
			} );',
			self::NODE,
			wp_json_encode( (string) get_current_blog_id() ),
			wp_json_encode( __( 'Copied!', 'herd-experience' ) )
		);

		wp_add_inline_script( 'admin-bar', $script );
	}

	/**
	 * Link each site on Network Admin > Sites to its Pages, newest edits first.
	 *
	 * @param array<string, string> $actions Row action links.
	 * @param int                   $blog_id Site ID.
	 * @return array<string, string>
	 */
	public static function add_recently_updated_link( $actions, $blog_id ) {
		$actions['herd_recently_updated'] = sprintf(
			'<a href="%s" target="_blank">%s</a>',
			esc_url( get_admin_url( $blog_id, 'edit.php?post_type=page&orderby=modified&order=desc' ) ),
			esc_html__( 'Recently Updated Pages', 'herd-experience' )
		);

		return $actions;
	}
}
