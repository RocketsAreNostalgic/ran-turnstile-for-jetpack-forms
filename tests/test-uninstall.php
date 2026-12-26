<?php
/**
 * Integration coverage for removing saved settings when the plugin is deleted.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

use RAN\TurnstileForJetpackForms\Settings;

/**
 * Verify that uninstalling clears this plugin's settings and nothing else.
 */
class RAN_Turnstile_For_Jetpack_Forms_Uninstall_Test extends WP_UnitTestCase {
	/** The current site loses its keys and nothing else. */
	public function test_uninstall_removes_only_this_plugins_settings(): void {
		update_option( Settings::OPTION_NAME, array( 'turnstile_secret_key' => 'example-secret' ) );
		update_option( 'example_other_plugin_settings', array( 'enabled' => 1 ) );

		$this->run_uninstall();

		$this->assertFalse( get_option( Settings::OPTION_NAME ) );
		$this->assertSame( array( 'enabled' => 1 ), get_option( 'example_other_plugin_settings' ) );
	}

	/** Every site on a network loses its keys. */
	public function test_uninstall_removes_settings_from_every_site(): void {
		$this->skipWithoutMultisite();

		$site_ids = array( get_current_blog_id(), self::factory()->blog->create(), self::factory()->blog->create() );

		foreach ( $site_ids as $site_id ) {
			update_blog_option( $site_id, Settings::OPTION_NAME, array( 'turnstile_secret_key' => 'example-secret' ) );
		}

		$this->run_uninstall();

		foreach ( $site_ids as $site_id ) {
			$this->assertFalse( get_blog_option( $site_id, Settings::OPTION_NAME ) );
		}
		$this->assertSame( $site_ids[0], get_current_blog_id() );
	}

	/**
	 * Load the uninstall file the way WordPress does.
	 *
	 * @return void
	 */
	private function run_uninstall(): void {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'ran-turnstile-for-jetpack-forms/ran-turnstile-for-jetpack-forms.php' );
		}

		include dirname( __DIR__ ) . '/uninstall.php';
	}
}
