<?php
/**
 * Cloudflare Turnstile integration.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

namespace RAN\TurnstileForJetpackForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the Turnstile widget to Jetpack forms, and checks its token when a form is sent.
 */
final class Turnstile {
	/** Cloudflare address that checks a token. */
	const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

	/** Handle for Cloudflare's own script. */
	const SCRIPT_HANDLE = 'ran-turnstile-for-jetpack-forms';

	/** Handle for this plugin's script, which resets the widget after a failed send. */
	const CLIENT_SCRIPT_HANDLE = 'ran-turnstile-for-jetpack-forms-client';

	/** Plugin-specific response field, isolated from other Turnstile integrations. */
	const RESPONSE_FIELD = 'ran-turnstile-for-jetpack-forms-response';

	/** Posted when another Turnstile widget already occupies the form. */
	const CONFLICT_FIELD = 'ran-turnstile-for-jetpack-forms-conflict';

	/**
	 * Register the form hooks.
	 *
	 * The widget is added last, so it can see one from another plugin. The token is
	 * checked at priority 5, before Akismet's check at 10.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_script' ) );
		add_filter( 'jetpack_contact_form_html', array( __CLASS__, 'append_widget' ), PHP_INT_MAX );
		add_filter( 'jetpack_contact_form_is_spam', array( __CLASS__, 'validate_submission' ), 5, 2 );
	}

	/**
	 * Register the scripts without loading them, so pages without a form don't contact Cloudflare.
	 *
	 * @return void
	 */
	public static function register_script(): void {
		wp_register_script( self::SCRIPT_HANDLE, 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External service script.
		wp_register_script(
			self::CLIENT_SCRIPT_HANDLE,
			plugins_url( 'assets/turnstile.js', RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_FILE ),
			array( self::SCRIPT_HANDLE ),
			RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION,
			true
		);
	}

	/**
	 * Add the widget to a form, before its submit button.
	 *
	 * If the form already has another plugin's widget, a hidden field marks the
	 * conflict instead, and the form refuses messages.
	 *
	 * There are no native types here or in the helpers that read this HTML, because
	 * another plugin's filter could return something else.
	 *
	 * @param string $form_html Rendered form HTML.
	 * @return string Form HTML, unchanged if the form isn't protected.
	 */
	public static function append_widget( $form_html ) {
		if ( ! Settings::is_turnstile_enabled() ) {
			return $form_html;
		}

		$context = self::get_form_context_from_html( $form_html );

		if ( ! self::should_protect_form( $context['form_id'], $context['form_hash'], 'render' ) ) {
			return $form_html;
		}

		if ( self::has_class( $form_html, 'ran-turnstile-for-jetpack-forms' ) ) {
			if ( Settings::can_use_turnstile() ) {
				self::enqueue_script();
			}

			return $form_html;
		}

		if ( self::has_class( $form_html, 'cf-turnstile' ) ) {
			if ( self::has_input_named( $form_html, self::CONFLICT_FIELD ) ) {
				return $form_html;
			}

			return self::insert_before_form_end(
				$form_html,
				'<input type="hidden" name="' . esc_attr( self::CONFLICT_FIELD ) . '" value="1" />'
			);
		}

		if ( ! Settings::can_use_turnstile() ) {
			return $form_html;
		}

		self::enqueue_script();

		$widget  = self::get_widget_html( $context );
		$count   = 0;
		$updated = preg_replace( '/<div class="wp-block-button/', $widget . ' <div class="wp-block-button', $form_html, 1, $count );

		if ( is_string( $updated ) && 0 < $count ) {
			return $updated;
		}

		return self::insert_before_form_end( $form_html, $widget );
	}

	/**
	 * Check the token before Jetpack accepts a message.
	 *
	 * A message is refused if its token is missing or fails, or if Cloudflare can't be
	 * reached. An earlier spam result or error is passed on without a check.
	 *
	 * There are no native types, because another plugin's filter could return something else.
	 *
	 * @param bool|\WP_Error      $is_spam        Result from earlier filters.
	 * @param array<string,mixed> $akismet_values Values Jetpack prepared for Akismet. Not used.
	 * @return bool|\WP_Error The earlier result, or an error that refuses the message.
	 */
	public static function validate_submission( $is_spam, $akismet_values ) {
		unset( $akismet_values );

		if ( is_wp_error( $is_spam ) || true === $is_spam ) {
			return $is_spam;
		}

		if ( ! Settings::is_turnstile_enabled() ) {
			return $is_spam;
		}

		// Jetpack 15.3 and earlier run this filter again on saved messages when an
		// administrator presses "Check for spam". Those have no token to verify.
		if ( doing_action( 'wp_ajax_grunion_recheck_queue' ) ) {
			return $is_spam;
		}

		$context = self::get_submitted_form_context();

		if ( ! self::should_protect_form( $context['form_id'], $context['form_hash'], 'submission' ) ) {
			return $is_spam;
		}

		if ( isset( $_POST[ self::CONFLICT_FIELD ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only collision marker; removing it does not bypass token validation.
			return new \WP_Error( 'ran_turnstile_for_jetpack_forms_conflict', __( 'This form has more than one Turnstile integration configured. Please contact the site administrator.', 'ran-turnstile-for-jetpack-forms' ) );
		}

		if ( ! Settings::can_use_turnstile() ) {
			return new \WP_Error( 'ran_turnstile_for_jetpack_forms_misconfigured', __( 'Verification is not configured correctly. Please contact the site administrator.', 'ran-turnstile-for-jetpack-forms' ) );
		}

		$token = isset( $_POST[ self::RESPONSE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::RESPONSE_FIELD ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Jetpack owns submission validation; this filter only reads the Turnstile response.

		$result = self::verify_token( $token );

		return is_wp_error( $result ) ? $result : $is_spam;
	}

	/**
	 * Ask Cloudflare whether a token is valid.
	 *
	 * This sends the secret key, the token and, if it's known, the visitor's IP address.
	 *
	 * @param string $token Turnstile response token.
	 * @return true|\WP_Error True if Cloudflare accepts it, or an error with a message for the visitor.
	 */
	public static function verify_token( $token ): bool|\WP_Error {
		$secret = Settings::get_turnstile_secret_key();

		if ( '' === $secret || '' === $token ) {
			return new \WP_Error( 'ran_turnstile_for_jetpack_forms_missing', __( 'Verification is required. Please try again.', 'ran-turnstile-for-jetpack-forms' ) );
		}

		$payload   = array(
			'secret'   => $secret,
			'response' => $token,
		);
		$remote_ip = self::get_remote_ip();

		if ( '' !== $remote_ip ) {
			$payload['remoteip'] = $remote_ip;
		}

		$response = wp_remote_post(
			self::SITEVERIFY_URL,
			array(
				'headers' => array( 'Accept' => 'application/json' ),
				'body'    => $payload,
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new \WP_Error( 'ran_turnstile_for_jetpack_forms_unreachable', __( 'Verification could not be completed. Please try again.', 'ran-turnstile-for-jetpack-forms' ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( is_array( $body ) && ! empty( $body['success'] ) ) {
			return true;
		}

		return new \WP_Error( 'ran_turnstile_for_jetpack_forms_failed', __( 'Verification failed. Please try again.', 'ran-turnstile-for-jetpack-forms' ), is_array( $body ) ? $body : array() );
	}

	/**
	 * Build the widget for one form.
	 *
	 * The plugin's own response field name keeps its token apart from another plugin's.
	 *
	 * @param array{form_id: string, form_hash: string} $context Jetpack form identity.
	 * @return string Widget HTML.
	 */
	private static function get_widget_html( array $context ): string {
		return sprintf(
			'<div class="ran-turnstile-for-jetpack-forms"><div id="%1$s" class="cf-turnstile" data-sitekey="%2$s" data-response-field-name="%3$s" data-appearance="%4$s"></div></div>',
			esc_attr( wp_unique_id( 'ran-turnstile-widget-' ) ),
			esc_attr( Settings::get_turnstile_site_key() ),
			esc_attr( self::RESPONSE_FIELD ),
			esc_attr( self::get_widget_appearance( $context ) )
		);
	}

	/**
	 * Get the widget appearance for one form, ignoring any filtered value except the two the plugin supports.
	 *
	 * @param array{form_id: string, form_hash: string} $context Jetpack form identity.
	 * @return string Either always or interaction-only.
	 */
	private static function get_widget_appearance( array $context ): string {
		$default = Settings::is_turnstile_always_visible() ? 'always' : 'interaction-only';

		/**
		 * Filters whether one form's widget always shows, or only when Cloudflare needs the visitor to act.
		 *
		 * @param string                                    $appearance Either always or interaction-only. Other values are ignored.
		 * @param array{form_id: string, form_hash: string} $context    Jetpack form identity.
		 */
		$appearance = (string) apply_filters( 'ran_turnstile_for_jetpack_forms_widget_appearance', $default, $context );

		return in_array( $appearance, array( 'always', 'interaction-only' ), true ) ? $appearance : $default;
	}

	/**
	 * Load the scripts on a page that shows a protected form.
	 *
	 * @return void
	 */
	private static function enqueue_script(): void {
		if ( ! wp_script_is( self::SCRIPT_HANDLE, 'registered' ) ) {
			self::register_script();
		}

		wp_enqueue_script( self::SCRIPT_HANDLE );
		wp_enqueue_script( self::CLIENT_SCRIPT_HANDLE );
	}

	/**
	 * Decide whether to protect one form.
	 *
	 * The ID and hash have no native types, because other plugins can filter the
	 * functions that clean them.
	 *
	 * @param string $form_id   Jetpack form ID.
	 * @param string $form_hash Jetpack form hash.
	 * @param string $phase     Either render or submission.
	 * @return bool True if the form needs a widget and a valid token.
	 */
	private static function should_protect_form( $form_id, $form_hash, string $phase ): bool {
		$context = array(
			'phase'     => $phase,
			'form_id'   => $form_id,
			'form_hash' => $form_hash,
			'post_id'   => ctype_digit( $form_id ) ? absint( $form_id ) : 0,
		);

		/**
		 * Filters whether RAN Turnstile protects a Jetpack form.
		 *
		 * This runs when the form is shown and again when it's sent. Give the same answer
		 * both times, or the form may refuse messages. The hash tells apart forms that
		 * share one post or template.
		 *
		 * @param bool                                                                    $protect Whether to show the widget and check its token.
		 * @param array{phase: string, form_id: string, form_hash: string, post_id: int} $context Form identity, and whether it's being shown (render) or sent (submission).
		 */
		return (bool) apply_filters( 'ran_turnstile_for_jetpack_forms_should_protect_form', true, $context );
	}

	/**
	 * Get a form's identity from the hidden fields Jetpack puts in its HTML.
	 *
	 * @param string $form_html Rendered form HTML.
	 * @return array{form_id: string, form_hash: string} Form identity, with empty strings for missing fields.
	 */
	private static function get_form_context_from_html( $form_html ): array {
		$context = array(
			'form_id'   => '',
			'form_hash' => '',
		);

		$processor = new \WP_HTML_Tag_Processor( $form_html );

		while ( $processor->next_tag( 'input' ) ) {
			$name = $processor->get_attribute( 'name' );

			if ( 'contact-form-id' === $name ) {
				$context['form_id'] = sanitize_text_field( (string) $processor->get_attribute( 'value' ) );
			} elseif ( 'contact-form-hash' === $name ) {
				$context['form_hash'] = sanitize_text_field( (string) $processor->get_attribute( 'value' ) );
			}
		}

		return $context;
	}

	/**
	 * Get a form's identity from the hidden fields the browser sent.
	 *
	 * @return array{form_id: string, form_hash: string} Form identity, with empty strings for missing fields.
	 */
	private static function get_submitted_form_context(): array {
		return array(
			'form_id'   => isset( $_POST['contact-form-id'] ) ? sanitize_text_field( wp_unslash( $_POST['contact-form-id'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only routing context.
			'form_hash' => isset( $_POST['contact-form-hash'] ) ? sanitize_text_field( wp_unslash( $_POST['contact-form-hash'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only routing context.
		);
	}

	/**
	 * Insert markup just before the form closes.
	 *
	 * @param string $form_html Rendered form HTML.
	 * @param string $markup    Markup to insert.
	 * @return string Updated form HTML.
	 */
	private static function insert_before_form_end( $form_html, string $markup ) {
		return str_replace( '</form>', $markup . '</form>', $form_html );
	}

	/**
	 * Check whether any element in the form has a class. Text that mentions it doesn't count.
	 *
	 * @param string $form_html  Rendered form HTML.
	 * @param string $class_name Exact class name.
	 * @return bool True if an element has the class.
	 */
	private static function has_class( $form_html, string $class_name ): bool {
		$processor = new \WP_HTML_Tag_Processor( $form_html );

		return $processor->next_tag( array( 'class_name' => $class_name ) );
	}

	/**
	 * Check whether the form has an input with a given name.
	 *
	 * @param string $form_html  Rendered form HTML.
	 * @param string $field_name Exact field name.
	 * @return bool True if there's a matching input.
	 */
	private static function has_input_named( $form_html, string $field_name ): bool {
		$processor = new \WP_HTML_Tag_Processor( $form_html );

		while ( $processor->next_tag( 'input' ) ) {
			if ( $field_name === $processor->get_attribute( 'name' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the visitor's IP address, which helps Cloudflare judge the token.
	 *
	 * Proxy headers come first, and a visitor can fake them, so don't use this for
	 * access decisions.
	 *
	 * @return string Valid IP address, or an empty string if there isn't one.
	 */
	private static function get_remote_ip(): string {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
			if ( empty( $_SERVER[ $key ] ) || ! is_string( $_SERVER[ $key ] ) ) {
				continue;
			}

			$value = sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
			$parts = explode( ',', $value );
			$ip    = trim( (string) reset( $parts ) );

			if ( rest_is_ip_address( $ip ) ) {
				return $ip;
			}
		}

		return '';
	}
}
