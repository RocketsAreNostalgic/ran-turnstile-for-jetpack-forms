<?php
/**
 * WordPress integration-test bootstrap.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

$ran_turnstile_tests_dir  = getenv( 'WP_TESTS_DIR' );
$ran_turnstile_vendor_dir = getenv( 'RAN_TURNSTILE_VENDOR_DIR' );

if ( ! $ran_turnstile_tests_dir ) {
	$ran_turnstile_tests_dir = '/tmp/wordpress-tests-lib';
}

if ( ! $ran_turnstile_vendor_dir ) {
	$ran_turnstile_vendor_dir = dirname( __DIR__ ) . '/vendor';
}

if ( ! file_exists( $ran_turnstile_tests_dir . '/includes/functions.php' ) ) {
	fwrite( STDERR, "WordPress test library is not installed. Set WP_TESTS_DIR before running PHPUnit.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Runs before WordPress loads.
	exit( 1 );
}

if ( file_exists( $ran_turnstile_vendor_dir . '/autoload.php' ) ) {
	require_once $ran_turnstile_vendor_dir . '/autoload.php';
}

if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $ran_turnstile_vendor_dir . '/yoast/phpunit-polyfills' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Name required by the WordPress test library.
}

require_once $ran_turnstile_tests_dir . '/includes/functions.php';
require_once __DIR__ . '/class-contact-form.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		require dirname( __DIR__ ) . '/ran-turnstile-for-jetpack-forms.php';
	}
);

require $ran_turnstile_tests_dir . '/includes/bootstrap.php';
