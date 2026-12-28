<?php
/**
 * Stand-in for Jetpack's form class, which the tests don't load.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

namespace Automattic\Jetpack\Forms\ContactForm; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedNamespaceFound -- Stands in for Jetpack's own class.

/**
 * The parts of Jetpack's class that say which form is being processed.
 */
class Contact_Form {
	/**
	 * Forms Jetpack has built, by hash.
	 *
	 * @var array<string,Contact_Form>
	 */
	public static array $forms = array();

	/**
	 * Last form Jetpack has shown.
	 *
	 * @var Contact_Form|null
	 */
	public static ?Contact_Form $last = null;

	/**
	 * Build a form with a known identity.
	 *
	 * @param string $id   Form ID.
	 * @param string $hash Form hash.
	 */
	public function __construct( private string $id, public string $hash ) {}

	/**
	 * Get the form's ID, the only attribute the plugin reads.
	 *
	 * @param string $key Attribute name.
	 * @return string|null Form ID, or null for anything else.
	 */
	public function get_attribute( string $key ): ?string {
		return 'id' === $key ? $this->id : null;
	}

	/**
	 * Read a token. Jetpack's are signed, and these are just the ID and hash.
	 *
	 * @param string $token Form ID and hash, separated by a vertical bar.
	 * @return Contact_Form Form the token was made for.
	 */
	public static function get_instance_from_jwt( string $token ): Contact_Form {
		return new self( ...explode( '|', $token ) );
	}
}
