<?php
/**
 * Plugin startup.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

namespace RAN\TurnstileForJetpackForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Starts the settings page and the form protection.
 */
final class Plugin {
	/**
	 * Register every WordPress hook the plugin uses.
	 *
	 * @return void
	 */
	public static function register(): void {
		Admin::register();
		Turnstile::register();
	}
}
