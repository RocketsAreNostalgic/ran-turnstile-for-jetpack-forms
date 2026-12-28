<?php
/**
 * Optional shared menu for RAN plugins.
 *
 * A person who can open one RAN page finds it in its usual place, such as Settings. With two or more, the pages
 * are together under RAN Apps. Every plugin carries a copy of this file, and the newest copy builds the menu.
 *
 * Expects a local `$ran_admin_shell_menu_page` array. Include this from an `admin_menu` callback.
 *
 * @package RAN_Admin_Shell
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $ran_admin_shell_menu_page ) || ! is_array( $ran_admin_shell_menu_page ) || ! isset( $ran_admin_shell_menu_page['slug'] ) ) {
	return;
}

/*
 * Older and newer copies meet here, so this part must never change once a plugin has shipped it: the name of the
 * global, its two lists, the hook and its priority, and the keys of a page. Copies have whole numbers, the highest
 * builds the menu, and it's called with the pages and nothing else. A page can gain optional keys, but don't rename
 * or remove any.
 *
 * The names start with "ran" like the rest of our code. Otherwise Plugin Check takes them for the plugin's own prefix,
 * and warns about everything else.
 */
if ( ! isset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'] ) ) {
	// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Every RAN plugin shares this one global.
	$GLOBALS['ran_rocketsarenostalgic_apps_menu'] = array(
		'pages'  => array(),
		'copies' => array(),
	);
	add_action(
		'admin_menu',
		static function (): void {
			$copies = $GLOBALS['ran_rocketsarenostalgic_apps_menu']['copies'];
			ksort( $copies );
			call_user_func( end( $copies ), $GLOBALS['ran_rocketsarenostalgic_apps_menu']['pages'] );
		},
		20
	);
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Every RAN plugin shares this one global.
$GLOBALS['ran_rocketsarenostalgic_apps_menu']['pages'][ $ran_admin_shell_menu_page['slug'] ] = $ran_admin_shell_menu_page;

/*
 * This copy's number. Raise it whenever anything below changes, so that the newest copy wins.
 *
 * It receives every plugin's page, by slug.
 */
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Every RAN plugin shares this one global.
$GLOBALS['ran_rocketsarenostalgic_apps_menu']['copies'][5] = static function ( array $pages ): void {
	// Plugins load in a different order on different sites.
	ksort( $pages );

	$grouped = array_filter(
		$pages,
		static function ( $page ) {
			return current_user_can( $page['capability'] );
		}
	);
	if ( 2 > count( $grouped ) ) {
		$grouped = array();
	}

	$current = $GLOBALS['plugin_page'] ?? '';

	// A bookmark from before the page moved, such as options-general.php?page=…, would stop at an error.
	if ( isset( $grouped[ $current ], $_SERVER['QUERY_STRING'] ) && 'admin.php' !== $GLOBALS['pagenow'] ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw() cleans the whole address.
		wp_safe_redirect( esc_url_raw( admin_url( 'admin.php?' . wp_unslash( $_SERVER['QUERY_STRING'] ) ) ) );
		exit;
	}

	// Links go to admin.php, where WordPress doesn't mark a page under Settings or Users as the current one.
	if ( isset( $pages[ $current ] ) ) {
		add_filter(
			'submenu_file',
			static function () use ( $current ) {
				return $current;
			}
		);
	}

	// WordPress gives its own message to someone who can't open a page, so those are registered too.
	foreach ( array_diff_key( $pages, $grouped ) as $slug => $page ) {
		add_submenu_page( $page['parent'], $page['title'], $page['title'], $page['capability'], $slug, $page['callback'] );
	}

	if ( array() === $grouped ) {
		return;
	}

	// Each plugin sends the menu's name in the person's language, or in English without a translation.
	$translated = array_diff( array_map( 'trim', array_filter( array_column( $grouped, 'menu_title' ), 'is_string' ) ), array( '', 'RAN Apps' ) );
	$menu_title = array() === $translated ? 'RAN Apps' : reset( $translated );

	add_menu_page(
		$menu_title,
		$menu_title,
		'read',
		'ran-rocketsarenostalgic-apps',
		'',
		// A flat upright rocket. WordPress recolors it to match the sidebar.
		'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCI+PHBhdGggZmlsbD0iI2E3YWFhZCIgZD0iTTkuNzIgMC44SDEwLjI4TDEwLjU1IDMuNEwxMS4zIDYuMEwxMS45IDguNlYxNS42NUwxMy45IDE3LjA1VjE3Ljg1SDExLjk1TDEyLjMgMTlIMTAuNjVMMTAuOSAxNy44NUg5LjFMOS4zNSAxOUg3LjdMOC4wNSAxNy44NUg2LjFWMTcuMDVMOC4xIDE1LjY1VjguNkw4LjcgNi4wTDkuNDUgMy40WiIvPjwvc3ZnPg==',
		81
	);
	foreach ( $grouped as $slug => $page ) {
		$hook = add_submenu_page( 'ran-rocketsarenostalgic-apps', $page['title'], $page['short_title'], $page['capability'], $slug, $page['callback'] );

		// WordPress only shows "Settings saved" by itself on pages under Settings.
		if ( 'options-general.php' === $page['parent'] ) {
			add_action(
				'load-' . $hook,
				static function (): void {
					add_action( 'all_admin_notices', 'settings_errors', 10, 0 );
				}
			);
		}
	}

	// WordPress adds a link to the menu itself, which has no page. Without it, the menu opens the first plugin.
	remove_submenu_page( 'ran-rocketsarenostalgic-apps', 'ran-rocketsarenostalgic-apps' );
};
