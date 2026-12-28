<?php
/**
 * Plugin settings.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

namespace RAN\TurnstileForJetpackForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and cleans the saved settings, and decides whether protection can run.
 */
final class Settings {
	/** Option that holds every setting for one site. */
	const OPTION_NAME = 'ran_turnstile_for_jetpack_forms_settings';

	/** Cloudflare always-pass visible test site key. */
	const TURNSTILE_TEST_SITE_KEY = '1x00000000000000000000AA';

	/** Cloudflare always-pass test secret key. */
	const TURNSTILE_TEST_SECRET_KEY = '1x0000000000000000000000000000000AA';

	/** Cloudflare always-fail visible test site key. */
	const TURNSTILE_FAIL_TEST_SITE_KEY = '2x00000000000000000000AB';

	/** Cloudflare always-fail test secret key. */
	const TURNSTILE_FAIL_TEST_SECRET_KEY = '2x0000000000000000000000000000000AA';

	/**
	 * Get the settings a new site starts with, which leave protection off.
	 *
	 * @return array{turnstile_enabled: int, turnstile_always_visible: int, turnstile_site_key: string, turnstile_secret_key: string} Default settings.
	 */
	public static function get_defaults(): array {
		return array(
			'turnstile_enabled'        => 0,
			'turnstile_always_visible' => 0,
			'turnstile_site_key'       => '',
			'turnstile_secret_key'     => '',
		);
	}

	/**
	 * Get the saved settings, with defaults for any that are missing.
	 *
	 * Keys this plugin doesn't know are dropped. Values come straight from the
	 * database, so their types aren't guaranteed.
	 *
	 * @return array{turnstile_enabled: mixed, turnstile_always_visible: mixed, turnstile_site_key: mixed, turnstile_secret_key: mixed} Current settings.
	 */
	public static function get_all(): array {
		$settings = get_option( self::OPTION_NAME, array() );
		$defaults = self::get_defaults();

		return array_intersect_key( wp_parse_args( is_array( $settings ) ? $settings : array(), $defaults ), $defaults );
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed Saved or default value, or null if the key is unknown.
	 */
	private static function get( $key ): mixed {
		$settings = self::get_all();

		return $settings[ $key ] ?? null;
	}

	/**
	 * Clean the settings before WordPress saves them.
	 *
	 * A blank secret key keeps the saved one, because the form never shows it. The
	 * buttons for test keys turn protection on with one of Cloudflare's pairs.
	 *
	 * @param mixed $input Submitted settings. WordPress can pass any type.
	 * @return array{turnstile_enabled: int, turnstile_always_visible: int, turnstile_site_key: string, turnstile_secret_key: string} Settings to save.
	 */
	public static function sanitize( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$current  = self::get_all();
		$settings = self::get_defaults();

		$settings['turnstile_enabled']        = empty( $input['turnstile_enabled'] ) ? 0 : 1;
		$settings['turnstile_always_visible'] = empty( $input['turnstile_always_visible'] ) ? 0 : 1;
		$settings['turnstile_site_key']       = sanitize_text_field( $input['turnstile_site_key'] ?? '' );

		$secret_key                       = sanitize_text_field( $input['turnstile_secret_key'] ?? '' );
		$settings['turnstile_secret_key'] = '' === $secret_key ? (string) ( $current['turnstile_secret_key'] ?? '' ) : $secret_key;

		$test_keys = array(
			'pass' => array( self::TURNSTILE_TEST_SITE_KEY, self::TURNSTILE_TEST_SECRET_KEY ),
			'fail' => array( self::TURNSTILE_FAIL_TEST_SITE_KEY, self::TURNSTILE_FAIL_TEST_SECRET_KEY ),
		);
		$pair      = $input['turnstile_test_keys'] ?? null;

		if ( 'pass' === $pair || 'fail' === $pair ) {
			$settings['turnstile_enabled'] = 1;

			list( $settings['turnstile_site_key'], $settings['turnstile_secret_key'] ) = $test_keys[ $pair ];
		}

		return $settings;
	}

	/**
	 * Get a hash of the saved settings, so a health check result from before a change isn't shown.
	 *
	 * @return string MD5 hash.
	 */
	public static function get_health_hash(): string {
		return md5( (string) wp_json_encode( self::get_all() ) );
	}

	/**
	 * Check whether protection is turned on, even if it can't run yet.
	 *
	 * @return bool True if it's turned on.
	 */
	public static function is_turnstile_enabled(): bool {
		return (bool) self::get( 'turnstile_enabled' );
	}

	/**
	 * Check whether visitors should always see the Turnstile box.
	 *
	 * @return bool False if it only appears when Cloudflare needs the visitor to act.
	 */
	public static function is_turnstile_always_visible(): bool {
		return (bool) self::get( 'turnstile_always_visible' );
	}

	/**
	 * Get the environment type, which decides whether test keys are allowed.
	 *
	 * @return string Environment type, such as production or local.
	 */
	private static function get_environment_type(): string {
		$environment = wp_get_environment_type();

		/**
		 * Filters the environment type that decides whether Cloudflare's test keys are refused.
		 *
		 * @param string $environment Environment type. Only production refuses the keys.
		 */
		return (string) apply_filters( 'ran_turnstile_for_jetpack_forms_environment_type', $environment );
	}

	/**
	 * Check whether this is a live site.
	 *
	 * @return bool True if the environment type is production.
	 */
	public static function is_production_environment(): bool {
		return 'production' === self::get_environment_type();
	}

	/**
	 * Get the public site key, preferring the one in wp-config.php.
	 *
	 * @return string Site key, or an empty string if there isn't one.
	 */
	public static function get_turnstile_site_key(): string {
		$key = defined( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SITE_KEY' ) ? constant( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SITE_KEY' ) : self::get( 'turnstile_site_key' );

		return is_string( $key ) ? $key : '';
	}

	/**
	 * Get the secret key, preferring the one in wp-config.php.
	 *
	 * This must only be sent to Cloudflare, never to a browser.
	 *
	 * @return string Secret key, or an empty string if there isn't one.
	 */
	public static function get_turnstile_secret_key(): string {
		$key = defined( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SECRET_KEY' ) ? constant( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SECRET_KEY' ) : self::get( 'turnstile_secret_key' );

		return is_string( $key ) ? $key : '';
	}

	/**
	 * Check that there's a site key and a secret key, without testing them.
	 *
	 * @return bool True if both are set.
	 */
	public static function has_turnstile_keys(): bool {
		return '' !== self::get_turnstile_site_key() && '' !== self::get_turnstile_secret_key();
	}

	/**
	 * Check whether both keys are Cloudflare's always-pass test keys.
	 *
	 * @return bool True if they're the always-pass pair.
	 */
	public static function is_turnstile_test_key_pair(): bool {
		return self::TURNSTILE_TEST_SITE_KEY === self::get_turnstile_site_key() && self::TURNSTILE_TEST_SECRET_KEY === self::get_turnstile_secret_key();
	}

	/**
	 * Check whether a key is one of Cloudflare's test keys, including those this plugin doesn't offer.
	 *
	 * @param string $key Site key or secret key.
	 * @return bool True if it's a test key. Real keys start with 0x.
	 */
	public static function is_test_key( string $key ): bool {
		return 1 === preg_match( '/^[123]x0+[A-F]{2}$/', $key );
	}

	/**
	 * Check whether the keys must be refused, because protection can't work on a live site with a test key.
	 *
	 * @return bool True if either key on a live site is a test key.
	 */
	public static function blocks_turnstile_test_keys(): bool {
		return self::is_production_environment() && ( self::is_test_key( self::get_turnstile_site_key() ) || self::is_test_key( self::get_turnstile_secret_key() ) );
	}

	/**
	 * Check whether protection is turned on and has keys it can use.
	 *
	 * If it's on but this is false, protected forms refuse every message.
	 *
	 * @return bool True if forms can show the widget and check its token.
	 */
	public static function can_use_turnstile(): bool {
		return self::is_turnstile_enabled() && self::has_turnstile_keys() && ! self::blocks_turnstile_test_keys();
	}
}
