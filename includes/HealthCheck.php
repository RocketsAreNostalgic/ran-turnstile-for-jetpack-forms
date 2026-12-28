<?php
/**
 * Health check for the settings page.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

namespace RAN\TurnstileForJetpackForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reports whether protection can work, without sending a message or saving a response.
 */
final class HealthCheck {
	/**
	 * Run every check, and test the keys with Cloudflare if protection is on.
	 *
	 * @param string $turnstile_token Token created by the settings-page widget.
	 * @return array{overall: string, checks: list<array{status: string, label: string, message: string}>} Worst status found, and one row for each check.
	 */
	public static function run( $turnstile_token = '' ): array {
		$checks  = array_merge(
			self::check_runtime(),
			self::check_coverage(),
			self::check_turnstile( $turnstile_token ),
		);
		$overall = 'pass';

		foreach ( $checks as $check ) {
			if ( 'error' === $check['status'] ) {
				$overall = 'error';
				break;
			}

			if ( 'warning' === $check['status'] ) {
				$overall = 'warning';
			}
		}

		return array(
			'overall' => $overall,
			'checks'  => $checks,
		);
	}

	/**
	 * Check that this plugin is loaded, and that Jetpack's forms are turned on.
	 *
	 * Jetpack only registers its feedback post type when they're on. Its form block isn't
	 * a safe sign, because Jetpack 13.3.1 registers that either way.
	 *
	 * @return list<array{status: string, label: string, message: string}> Result rows.
	 */
	private static function check_runtime(): array {
		return array(
			self::status( class_exists( __CLASS__ ), __( 'RAN Turnstile', 'ran-turnstile-for-jetpack-forms' ), __( 'RAN Turnstile for Jetpack Forms is loaded.', 'ran-turnstile-for-jetpack-forms' ), __( 'The plugin is not loaded correctly.', 'ran-turnstile-for-jetpack-forms' ) ),
			self::status(
				post_type_exists( 'feedback' ),
				__( 'Jetpack Forms', 'ran-turnstile-for-jetpack-forms' ),
				__( 'Jetpack’s forms are turned on.', 'ran-turnstile-for-jetpack-forms' ),
				/* translators: %s: address of Jetpack's list of modules. */
				sprintf( __( 'Jetpack’s forms are turned off, so there’s nothing to protect. Activate Forms (called Contact Form in older versions) in Jetpack’s list of modules: %s', 'ran-turnstile-for-jetpack-forms' ), admin_url( 'admin.php?page=jetpack_modules' ) )
			),
		);
	}

	/**
	 * Check whether the site's forms are protected.
	 *
	 * @return list<array{status: string, label: string, message: string}> Result rows.
	 */
	private static function check_coverage(): array {
		if ( ! Settings::is_turnstile_enabled() ) {
			return array( self::row( 'skipped', __( 'Jetpack Forms coverage', 'ran-turnstile-for-jetpack-forms' ), __( 'Site-wide Turnstile protection is disabled.', 'ran-turnstile-for-jetpack-forms' ) ) );
		}

		if ( ! Settings::can_use_turnstile() ) {
			return array( self::row( 'error', __( 'Jetpack Forms coverage', 'ran-turnstile-for-jetpack-forms' ), __( 'Site-wide protection cannot run until valid Turnstile keys are configured.', 'ran-turnstile-for-jetpack-forms' ) ) );
		}

		return array( self::row( 'pass', __( 'Jetpack Forms coverage', 'ran-turnstile-for-jetpack-forms' ), __( 'All Jetpack forms are protected unless code explicitly excludes a form with the documented filter.', 'ran-turnstile-for-jetpack-forms' ) ) );
	}

	/**
	 * Check that the keys are there, then ask Cloudflare to accept them.
	 *
	 * Cloudflare is only contacted if protection is on and the keys can be used.
	 *
	 * @param string $turnstile_token Token created by the settings-page widget.
	 * @return list<array{status: string, label: string, message: string}> Result rows.
	 */
	private static function check_turnstile( $turnstile_token ): array {
		if ( ! Settings::is_turnstile_enabled() ) {
			return array( self::row( 'skipped', __( 'Turnstile', 'ran-turnstile-for-jetpack-forms' ), __( 'Turnstile is disabled.', 'ran-turnstile-for-jetpack-forms' ) ) );
		}

		$checks = array(
			self::status( '' !== Settings::get_turnstile_site_key(), __( 'Turnstile site key', 'ran-turnstile-for-jetpack-forms' ), __( 'A site key is present.', 'ran-turnstile-for-jetpack-forms' ), __( 'The site key is missing.', 'ran-turnstile-for-jetpack-forms' ) ),
			self::status( '' !== Settings::get_turnstile_secret_key(), __( 'Turnstile secret key', 'ran-turnstile-for-jetpack-forms' ), __( 'A secret key is present.', 'ran-turnstile-for-jetpack-forms' ), __( 'The secret key is missing.', 'ran-turnstile-for-jetpack-forms' ) ),
		);

		if ( ! Settings::has_turnstile_keys() ) {
			return $checks;
		}

		if ( Settings::blocks_turnstile_test_keys() ) {
			$checks[] = self::row( 'error', __( 'Environment safety', 'ran-turnstile-for-jetpack-forms' ), __( 'Cloudflare always-pass test keys are blocked in a production environment.', 'ran-turnstile-for-jetpack-forms' ) );
			return $checks;
		}

		if ( '' === $turnstile_token && Settings::is_turnstile_test_key_pair() ) {
			$turnstile_token = 'XXXX.DUMMY.TOKEN.XXXX';
		}

		$result  = '' === $turnstile_token ? false : Turnstile::verify_token( $turnstile_token );
		$message = __( 'Cloudflare accepted the configured key pair and token.', 'ran-turnstile-for-jetpack-forms' );

		if ( is_wp_error( $result ) && 'ran_turnstile_for_jetpack_forms_unreachable' === $result->get_error_code() ) {
			$message = $result->get_error_message();
		} elseif ( true !== $result && ( str_starts_with( Settings::get_turnstile_site_key(), '2x' ) || str_starts_with( Settings::get_turnstile_secret_key(), '2x' ) ) ) {
			$message = __( 'This is expected. You’re using Cloudflare’s test keys that always fail, so your forms refuse every message. To accept messages, replace both keys.', 'ran-turnstile-for-jetpack-forms' );
		} elseif ( false === $result ) {
			$message = __( 'Cloudflare’s box didn’t pass, so there was no result to check. If it shows an error, make sure your site key is right, and that Cloudflare has this site’s address.', 'ran-turnstile-for-jetpack-forms' );
		} elseif ( is_wp_error( $result ) ) {
			$message = __( 'Cloudflare didn’t accept the result from its box, so the secret key may be wrong. In your Cloudflare account, copy the site key and secret key again from the same widget. Save them here, then run this check again.', 'ran-turnstile-for-jetpack-forms' );
		}

		$checks[] = self::row( true === $result ? 'pass' : 'error', __( 'Turnstile validation', 'ran-turnstile-for-jetpack-forms' ), $message );

		return $checks;
	}

	/**
	 * Build a row that passes or fails on one condition.
	 *
	 * The text has no native type, because other plugins can filter translations.
	 *
	 * @param bool   $condition    Whether the check passed.
	 * @param string $label        Translated name of the check.
	 * @param string $pass_message Translated detail for a pass.
	 * @param string $fail_message Translated detail for a failure.
	 * @return array{status: string, label: string, message: string} Result row.
	 */
	private static function status( bool $condition, $label, $pass_message, $fail_message ): array {
		return self::row( $condition ? 'pass' : 'error', $label, $condition ? $pass_message : $fail_message );
	}

	/**
	 * Build one row of the result table.
	 *
	 * @param string $status  One of pass, warning, error or skipped.
	 * @param string $label   Translated name of the check.
	 * @param string $message Translated detail.
	 * @return array{status: string, label: string, message: string} Result row.
	 */
	private static function row( string $status, $label, $message ): array {
		return array(
			'status'  => $status,
			'label'   => $label,
			'message' => $message,
		);
	}
}
