<?php
/**
 * Values PHPStan needs for constants that only exist while WordPress runs.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

define( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );
define( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL', 'https://example.invalid/turnstile/' );
define( 'MINUTE_IN_SECONDS', 60 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant that its stubs omit.
