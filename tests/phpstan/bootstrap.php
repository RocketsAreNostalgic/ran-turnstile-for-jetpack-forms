<?php
/** Analysis-only values for runtime-derived plugin paths and the WordPress duration constant. */

define( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_DIR', dirname( __DIR__, 2 ) . '/' );
define( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL', 'https://example.invalid/turnstile/' );
define( 'MINUTE_IN_SECONDS', 60 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress core constant that its stubs omit.
