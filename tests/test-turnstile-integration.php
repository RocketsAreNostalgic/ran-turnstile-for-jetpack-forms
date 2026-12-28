<?php
/**
 * Integration coverage for settings, global protection, validation, and diagnostics.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

use Automattic\Jetpack\Forms\ContactForm\Contact_Form;
use RAN\TurnstileForJetpackForms\Admin;
use RAN\TurnstileForJetpackForms\HealthCheck;
use RAN\TurnstileForJetpackForms\Settings;
use RAN\TurnstileForJetpackForms\Turnstile;

/**
 * Verify the plugin against the WordPress test library, without Jetpack or Cloudflare.
 */
class RAN_Turnstile_For_Jetpack_Forms_Test extends WP_UnitTestCase {
	/** Reset options and request state. */
	public function set_up(): void {
		parent::set_up();
		delete_option( Settings::OPTION_NAME );
		$GLOBALS['wp_settings_errors'] = array();
		$_GET                          = array();
		$_POST                         = array();
		Contact_Form::$forms           = array();
		Contact_Form::$last            = null;
		$refusal                       = new ReflectionProperty( Turnstile::class, 'refusal' );
		$refusal->setAccessible( true );
		$refusal->setValue( null, null );
		unset( $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['REMOTE_ADDR'] );
		remove_all_filters( 'pre_http_request' );
		remove_all_filters( 'ran_turnstile_for_jetpack_forms_environment_type' );
		remove_all_filters( 'ran_turnstile_for_jetpack_forms_should_protect_form' );
		remove_all_filters( 'ran_turnstile_for_jetpack_forms_widget_appearance' );
		wp_dequeue_script( Turnstile::CLIENT_SCRIPT_HANDLE );
		wp_deregister_script( Turnstile::CLIENT_SCRIPT_HANDLE );
		wp_dequeue_script( Turnstile::SCRIPT_HANDLE );
		wp_deregister_script( Turnstile::SCRIPT_HANDLE );
		wp_dequeue_script( Admin::HEALTH_SCRIPT_HANDLE );
		wp_deregister_script( Admin::HEALTH_SCRIPT_HANDLE );
		wp_dequeue_script( Admin::CARD_HANDLE );
		wp_deregister_script( Admin::CARD_HANDLE );
		wp_dequeue_style( Admin::CARD_HANDLE );
		wp_deregister_style( Admin::CARD_HANDLE );
		wp_dequeue_style( Admin::SHELL_STYLE_HANDLE );
		wp_deregister_style( Admin::SHELL_STYLE_HANDLE );
		wp_dequeue_style( Admin::SHELL_TRANSITIONS_STYLE_HANDLE );
		wp_deregister_style( Admin::SHELL_TRANSITIONS_STYLE_HANDLE );
		wp_dequeue_style( Admin::ADMIN_STYLE_HANDLE );
		wp_deregister_style( Admin::ADMIN_STYLE_HANDLE );
		wp_dequeue_style( Admin::UI_STYLE_HANDLE );
		wp_deregister_style( Admin::UI_STYLE_HANDLE );
	}

	/** Restore request state. */
	public function tear_down(): void {
		$_GET  = array();
		$_POST = array();
		unset( $_SERVER['HTTP_CF_CONNECTING_IP'], $_SERVER['REMOTE_ADDR'] );
		remove_all_filters( 'pre_http_request' );
		remove_all_filters( 'ran_turnstile_for_jetpack_forms_environment_type' );
		remove_all_filters( 'ran_turnstile_for_jetpack_forms_should_protect_form' );
		remove_all_filters( 'ran_turnstile_for_jetpack_forms_widget_appearance' );
		wp_dequeue_script( Turnstile::CLIENT_SCRIPT_HANDLE );
		wp_deregister_script( Turnstile::CLIENT_SCRIPT_HANDLE );
		wp_dequeue_script( Turnstile::SCRIPT_HANDLE );
		wp_deregister_script( Turnstile::SCRIPT_HANDLE );
		wp_dequeue_script( Admin::HEALTH_SCRIPT_HANDLE );
		wp_deregister_script( Admin::HEALTH_SCRIPT_HANDLE );
		wp_dequeue_script( Admin::CARD_HANDLE );
		wp_deregister_script( Admin::CARD_HANDLE );
		wp_dequeue_style( Admin::CARD_HANDLE );
		wp_deregister_style( Admin::CARD_HANDLE );
		wp_dequeue_style( Admin::SHELL_STYLE_HANDLE );
		wp_deregister_style( Admin::SHELL_STYLE_HANDLE );
		wp_dequeue_style( Admin::SHELL_TRANSITIONS_STYLE_HANDLE );
		wp_deregister_style( Admin::SHELL_TRANSITIONS_STYLE_HANDLE );
		wp_dequeue_style( Admin::ADMIN_STYLE_HANDLE );
		wp_deregister_style( Admin::ADMIN_STYLE_HANDLE );
		wp_dequeue_style( Admin::UI_STYLE_HANDLE );
		wp_deregister_style( Admin::UI_STYLE_HANDLE );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/** Sanitization retains a blank secret and sets local keys intentionally. */
	public function test_sanitize_retains_secret_and_supports_local_setup(): void {
		update_option( Settings::OPTION_NAME, array( 'turnstile_secret_key' => 'stored-secret' ) );

		$settings = Settings::sanitize(
			array(
				'turnstile_enabled'        => 1,
				'turnstile_always_visible' => 1,
				'turnstile_site_key'       => 'updated-site',
				'turnstile_secret_key'     => '',
			)
		);

		$this->assertSame( 'stored-secret', $settings['turnstile_secret_key'] );
		$this->assertSame( 'updated-site', $settings['turnstile_site_key'] );
		$this->assertSame( 1, $settings['turnstile_always_visible'] );

		$pass = Settings::sanitize( array( 'turnstile_test_keys' => 'pass' ) );

		$this->assertSame( 1, $pass['turnstile_enabled'] );
		$this->assertSame( Settings::TURNSTILE_TEST_SITE_KEY, $pass['turnstile_site_key'] );
		$this->assertSame( Settings::TURNSTILE_TEST_SECRET_KEY, $pass['turnstile_secret_key'] );
		$this->assertSame( 0, $pass['turnstile_always_visible'] );

		$fail = Settings::sanitize( array( 'turnstile_test_keys' => 'fail' ) );

		$this->assertSame( 1, $fail['turnstile_enabled'] );
		$this->assertSame( Settings::TURNSTILE_FAIL_TEST_SITE_KEY, $fail['turnstile_site_key'] );
		$this->assertSame( Settings::TURNSTILE_FAIL_TEST_SECRET_KEY, $fail['turnstile_secret_key'] );

		$this->assertSame( 'stored-secret', Settings::sanitize( array( 'turnstile_test_keys' => array( 'pass' ) ) )['turnstile_secret_key'] );
	}

	/** Every rendered Jetpack form receives its own widget and the script loads lazily. */
	public function test_widget_is_added_to_every_jetpack_form(): void {
		$this->configure_enabled_plugin();

		$this->assertFalse( wp_script_is( Turnstile::SCRIPT_HANDLE, 'enqueued' ) );

		$first  = Turnstile::append_widget( $this->form_html( '101', 'first-hash' ) );
		$second = Turnstile::append_widget( $this->form_html( '202', 'second-hash' ) );

		$this->assertStringContainsString( 'class="ran-turnstile-for-jetpack-forms"', $first );
		$this->assertStringContainsString( 'class="ran-turnstile-for-jetpack-forms"', $second );
		$this->assertStringContainsString( 'data-response-field-name="' . Turnstile::RESPONSE_FIELD . '"', $first );
		$this->assertStringContainsString( 'data-appearance="interaction-only"', $first );
		$this->assertMatchesRegularExpression( '/id="ran-turnstile-widget-\d+"/', $first );
		$this->assertTrue( wp_script_is( Turnstile::SCRIPT_HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_script_is( Turnstile::CLIENT_SCRIPT_HANDLE, 'enqueued' ) );
	}

	/** The one presentation toggle can force visible frontend widgets. */
	public function test_visibility_toggle_and_filter_control_frontend_appearance(): void {
		$this->configure_enabled_plugin();
		update_option(
			Settings::OPTION_NAME,
			array_merge( Settings::get_all(), array( 'turnstile_always_visible' => 1 ) )
		);

		$always = Turnstile::append_widget( $this->form_html( '101', 'always-hash' ) );
		$this->assertStringContainsString( 'data-appearance="always"', $always );

		add_filter(
			'ran_turnstile_for_jetpack_forms_widget_appearance',
			static function ( $appearance, $context ) {
				return 'filtered-hash' === $context['form_hash'] ? 'interaction-only' : $appearance;
			},
			10,
			2
		);

		$filtered = Turnstile::append_widget( $this->form_html( '202', 'filtered-hash' ) );
		$this->assertStringContainsString( 'data-appearance="interaction-only"', $filtered );
	}

	/** The admin exposes one toggle while keeping diagnostics visibly rendered. */
	public function test_admin_visibility_toggle_does_not_hide_health_widget(): void {
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => 'local' );
		$this->configure_enabled_plugin();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertSame( 1, substr_count( $html, Settings::OPTION_NAME . '[turnstile_always_visible]' ) );
		$this->assertSame( 1, substr_count( $html, '<h1 ' ) );
		$this->assertStringContainsString( '<div class="ran-admin-shell', $html );
		$this->assertStringNotContainsString( '<style', $html );
		$this->assertStringContainsString( 'RAN Turnstile for Jetpack Forms', $html );
		$this->assertStringNotContainsString( 'ran-admin-shell--inverse', $html );
		$this->assertSame( 1, substr_count( $html, 'wp-header-end' ) );
		$this->assertLessThan( strpos( $html, 'class="ran-admin-shell"' ), strpos( $html, 'wp-header-end' ) );
		$this->assertStringContainsString( 'ran-admin-shell__logo', $html );
		$this->assertStringContainsString( 'assets/ran-turnstile-mark.svg', $html );
		$this->assertStringContainsString( 'width="40" height="40" alt="" aria-hidden="true"', $html );
		$this->assertStringContainsString( 'ran-admin-shell__background', $html );
		$this->assertMatchesRegularExpression( '#assets/ran-turnstile-header\.svg[^"]*" width="1200" height="84"#', $html );
		$this->assertStringContainsString( 'ran-admin-shell__navigation', $html );
		$this->assertSame( 1, substr_count( $html, 'aria-current="page"' ) );
		$this->assertStringContainsString( '>Settings<', $html );
		$this->assertStringContainsString( '>Overview<', $html );
		$this->assertStringNotContainsString( '>Other</a>', $html );
		$this->assertStringNotContainsString( 'ran-admin-shell__actions', $html );
		$shell_position = strpos( $html, 'class="ran-admin-shell' );
		$wrap_position  = strpos( $html, '<div class="wrap ran-turnstile-settings">' );
		$this->assertNotFalse( $shell_position );
		$this->assertNotFalse( $wrap_position );
		$this->assertLessThan( $wrap_position, $shell_position );
		$this->assertSame( 1, substr_count( $html, 'ran-section-navigation__indicator' ) );
		$this->assertSame( 3, substr_count( $html, '<section ' ) );
		$this->assertMatchesRegularExpression( '#<form id="ran-turnstile-settings"(?:(?!</form>)[\s\S])+id="ran-turnstile-local-testing"(?:(?!</form>)[\s\S])+\[turnstile_test_keys\]#', $html );
		$this->assertStringContainsString( 'only when Cloudflare requires visitor interaction (recommended)', $html );
		$this->assertMatchesRegularExpression( '/id="ran-turnstile-for-jetpack-forms-health-check-form"[\s\S]+class="cf-turnstile"[^>]+data-appearance="always"[^>]+data-error-callback="ranTurnstileForJetpackFormsReady"/', $html );
	}

	/** Pressing Enter in a field uses the form's first submit button, so that has to be Save. */
	public function test_enter_saves_settings_instead_of_test_keys(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => 'local' );

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertSame( 1, preg_match( '#<form id="ran-turnstile-settings"[\s\S]+?</form>#', $html, $form ) );
		preg_match_all( '#<(?:button|input)\b[^>]*type="submit"[^>]*>#', $form[0], $buttons );
		$this->assertCount( 3, $buttons[0] );
		$this->assertStringContainsString( 'name="submit"', $buttons[0][0] );
		$this->assertStringContainsString( '[turnstile_test_keys]" value="pass"', $buttons[0][1] );
		$this->assertStringContainsString( '[turnstile_test_keys]" value="fail"', $buttons[0][2] );
	}

	/** Without a token from Cloudflare's box the health check fails, and asks Cloudflare nothing. */
	public function test_health_check_fails_without_a_token(): void {
		update_option( Settings::OPTION_NAME, Settings::sanitize( array( 'turnstile_test_keys' => 'fail' ) ) );
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => 'local' );
		$requests = 0;
		add_filter(
			'pre_http_request',
			static function () use ( &$requests ) {
				++$requests;
				return new WP_Error( 'blocked' );
			}
		);

		$checks = array_column( HealthCheck::run( '' )['checks'], 'status', 'label' );

		$this->assertSame( 'error', $checks['Turnstile validation'] );
		$this->assertSame( 0, $requests );
	}

	/**
	 * A failed health check says what to do about these keys, not what a visitor should do.
	 *
	 * @dataProvider provide_failed_health_checks
	 *
	 * @param string $site_key   Saved site key.
	 * @param string $secret_key Saved secret key.
	 * @param string $token      Token from Cloudflare's box, or an empty string if it didn't pass.
	 * @param string $expected   Text in the result.
	 */
	public function test_failed_health_check_explains_the_keys( string $site_key, string $secret_key, string $token, string $expected ): void {
		update_option(
			Settings::OPTION_NAME,
			array(
				'turnstile_enabled'    => 1,
				'turnstile_site_key'   => $site_key,
				'turnstile_secret_key' => $secret_key,
			)
		);
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => 'local' );
		add_filter( 'pre_http_request', static fn(): array => array( 'body' => '{"success":false}' ) );

		$check = array_column( HealthCheck::run( $token )['checks'], null, 'label' )['Turnstile validation'];

		$this->assertSame( 'error', $check['status'] );
		$this->assertStringContainsString( $expected, $check['message'] );
	}

	/**
	 * Keys and tokens that fail the health check.
	 *
	 * @return array<string,array{string,string,string,string}> Site key, secret key, token and expected text.
	 */
	public static function provide_failed_health_checks(): array {
		return array(
			'always-fail pair'       => array( Settings::TURNSTILE_FAIL_TEST_SITE_KEY, Settings::TURNSTILE_FAIL_TEST_SECRET_KEY, '', 'test keys that always fail' ),
			'always-fail site key'   => array( Settings::TURNSTILE_FAIL_TEST_SITE_KEY, 'secret-key', '', 'test keys that always fail' ),
			'always-fail secret key' => array( Settings::TURNSTILE_TEST_SITE_KEY, Settings::TURNSTILE_FAIL_TEST_SECRET_KEY, 'token', 'test keys that always fail' ),
			'own keys, no token'     => array( 'site-key', 'secret-key', '', 'make sure your site key is right' ),
			'own keys, refused'      => array( 'site-key', 'secret-key', 'token', 'secret key may be wrong' ),
		);
	}

	/** The button waits for Cloudflare's box, so the page says why it can be gray. */
	public function test_page_explains_the_gray_health_check_button(): void {
		$this->configure_enabled_plugin();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';

		ob_start();
		Admin::render_page();

		$this->assertStringContainsString( 'If the button is gray', (string) ob_get_clean() );
	}

	/** On a live site either pair would stop every form from working, so there's no button for them. */
	public function test_live_site_has_no_test_key_buttons(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => 'production' );

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'turnstile_test_keys', $html );
		$this->assertStringContainsString( 'WordPress treats this as a live site', $html );
	}

	/** Without the card's script, the test keys are in a closed details element with the same heading. */
	public function test_testing_keys_work_without_the_card_script(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertMatchesRegularExpression( '#<section id="ran-turnstile-local-testing" aria-labelledby="ran-turnstile-local-testing-title">\s*<details data-ran-collapsible-card>\s*<summary><h2 id="ran-turnstile-local-testing-title">Local testing keys</h2></summary>#', $html );
	}

	/** A saved secret is represented by a non-secret placeholder and concise saved-state guidance. */
	public function test_admin_secret_field_uses_safe_saved_indicator(): void {
		update_option( Settings::OPTION_NAME, array( 'turnstile_secret_key' => 'stored-secret-must-not-render' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertMatchesRegularExpression( '/id="ran-turnstile-secret-key"[^>]+value=""[^>]+placeholder="••••••••••••"/', $html );
		$this->assertStringNotContainsString( 'stored-secret-must-not-render', $html );
		$this->assertStringContainsString( 'Cloudflare secret saved.', $html );
	}

	/** An empty secret field invites first-time configuration without a saved-state indicator. */
	public function test_admin_secret_field_without_saved_secret_has_setup_guidance(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET['tab'] = 'settings';

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertMatchesRegularExpression( '/id="ran-turnstile-secret-key"[^>]+value=""(?![^>]+placeholder=)[^>]*>/', $html );
		$this->assertStringContainsString( 'Enter the Cloudflare secret key. After it is saved, this field will show dots instead of the key.', $html );
		$this->assertStringNotContainsString( 'Cloudflare secret saved.', $html );
	}

	/** The plugin-list Settings action opens Settings instead of the Overview landing page. */
	public function test_plugin_list_settings_action_opens_settings_tab(): void {
		$links = Admin::plugin_action_links( array() );

		$this->assertCount( 1, $links );
		$this->assertStringContainsString( 'admin.php?page=' . Admin::PAGE_SLUG . '&#038;tab=settings', $links[0] );
		$this->assertStringContainsString( '>Settings</a>', $links[0] );
	}

	/** Shared and consumer styles are exact-screen while Cloudflare stays conditional. */
	public function test_admin_assets_keep_shell_independent_from_cloudflare(): void {
		Admin::enqueue_scripts( 'dashboard' );
		$this->assertFalse( wp_style_is( Admin::SHELL_STYLE_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_style_is( Admin::SHELL_TRANSITIONS_STYLE_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_style_is( Admin::ADMIN_STYLE_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_style_is( Admin::UI_STYLE_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_script_is( Admin::CARD_HANDLE, 'enqueued' ) );

		Admin::enqueue_scripts( 'settings_page_' . Admin::PAGE_SLUG );
		$this->assertTrue( wp_style_is( Admin::SHELL_STYLE_HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( Admin::SHELL_TRANSITIONS_STYLE_HANDLE, 'enqueued' ) );
		$this->assertSame( array( Admin::SHELL_STYLE_HANDLE ), wp_styles()->registered[ Admin::SHELL_TRANSITIONS_STYLE_HANDLE ]->deps );
		$this->assertTrue( wp_style_is( Admin::ADMIN_STYLE_HANDLE, 'enqueued' ) );
		$this->assertTrue( wp_style_is( Admin::UI_STYLE_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_script_is( Admin::HEALTH_SCRIPT_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_script_is( Admin::CARD_HANDLE, 'enqueued' ) );

		$_GET['tab'] = 'settings';
		Admin::enqueue_scripts( 'settings_page_' . Admin::PAGE_SLUG );
		$this->assertTrue( wp_script_is( Admin::CARD_HANDLE, 'enqueued' ) );
		$this->assertSame( array( 'wp-compose', 'wp-element', 'wp-primitives' ), wp_scripts()->registered[ Admin::CARD_HANDLE ]->deps );
		$this->assertTrue( wp_style_is( Admin::CARD_HANDLE, 'enqueued' ) );
		$this->assertFalse( wp_script_is( Admin::HEALTH_SCRIPT_HANDLE, 'enqueued' ) );

		$this->configure_enabled_plugin();
		Admin::enqueue_scripts( 'settings_page_' . Admin::PAGE_SLUG );
		$this->assertTrue( wp_script_is( Admin::HEALTH_SCRIPT_HANDLE, 'enqueued' ) );

		wp_dequeue_script( Admin::HEALTH_SCRIPT_HANDLE );
		wp_deregister_script( Admin::HEALTH_SCRIPT_HANDLE );
		$_GET['tab'] = 'overview';
		Admin::enqueue_scripts( 'settings_page_' . Admin::PAGE_SLUG );
		$this->assertFalse( wp_script_is( Admin::HEALTH_SCRIPT_HANDLE, 'enqueued' ) );
	}

	/** The shared menu can move the page, so its styles load wherever it is. */
	public function test_page_works_wherever_the_menu_puts_it(): void {
		unset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'] );
		Admin::add_page();
		$page = $GLOBALS['ran_rocketsarenostalgic_apps_menu']['pages'][ Admin::PAGE_SLUG ];
		unset( $GLOBALS['ran_rocketsarenostalgic_apps_menu'] );
		$this->assertSame( array( 'options-general.php', 'manage_options' ), array( $page['parent'], $page['capability'] ) );
		$this->assertSame( 'RAN Apps', $page['menu_title'] );

		foreach ( array( 'settings', 'ran-apps' ) as $parent ) {
			wp_styles()->queue = array();
			Admin::enqueue_scripts( $parent . '_page_' . Admin::PAGE_SLUG );
			$this->assertTrue( wp_style_is( Admin::SHELL_STYLE_HANDLE, 'enqueued' ) );
		}
	}

	/** Overview is the default landing tab and replaces native Help with product context and owned support links. */
	public function test_overview_is_the_default_tab_and_omits_settings_controls(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		set_current_screen( 'settings_page_' . Admin::PAGE_SLUG );

		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertSame( array(), get_current_screen()->get_help_tabs() );
		$this->assertSame( 1, substr_count( $html, '<h1 ' ) );
		$this->assertSame( 1, substr_count( $html, 'aria-current="page"' ) );
		$overview_position = strpos( $html, '>Overview<' );
		$settings_position = strpos( $html, '>Settings<' );
		$this->assertNotFalse( $overview_position );
		$this->assertNotFalse( $settings_position );
		$this->assertLessThan( $settings_position, $overview_position );
		$this->assertStringNotContainsString( 'Copyright', $html );
		$this->assertStringContainsString( 'href="https://github.com/RocketsAreNostalgic" dir="ltr"', $html );
		$this->assertStringContainsString( '>Turnstile for Jetpack Forms ' . RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION . '</p>', $html );
		$this->assertStringContainsString( 'Protects your Jetpack forms with Cloudflare Turnstile', $html );
		$this->assertMatchesRegularExpression( '#assets/ran-turnstile-mark\.svg[^"]*" width="48" height="48" alt=""#', $html );
		$this->assertMatchesRegularExpression( '#assets/ran-turnstile-overview\.svg[^"]*" width="1200" height="676" alt=""#', $html );
		$this->assertDoesNotMatchRegularExpression( '#assets/(?!ran-turnstile-)[^"]+\.svg#', $html );
		$this->assertStringContainsString( 'href="https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms#readme"', $html );
		$this->assertStringContainsString( 'href="https://developers.cloudflare.com/turnstile/"', $html );
		$this->assertStringContainsString( 'href="https://jetpack.com/support/jetpack-blocks/contact-form/"', $html );
		$this->assertStringContainsString( 'href="https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/issues"', $html );
		$this->assertStringNotContainsString( Settings::OPTION_NAME . '[turnstile_enabled]', $html );
		$this->assertStringNotContainsString( 'ran-turnstile-for-jetpack-forms-health-check-form', $html );
	}

	/** Runtime hooks run late for collision detection and before Akismet for validation. */
	public function test_runtime_hook_priorities_are_intentional(): void {
		$this->assertSame( PHP_INT_MAX, has_filter( 'jetpack_contact_form_html', array( Turnstile::class, 'append_widget' ) ) );
		$this->assertSame( 5, has_filter( 'jetpack_contact_form_is_spam', array( Turnstile::class, 'validate_submission' ) ) );
	}

	/** Filtering the same form twice cannot duplicate its widget. */
	public function test_widget_insertion_is_idempotent(): void {
		$this->configure_enabled_plugin();

		$once  = Turnstile::append_widget( $this->form_html() );
		$twice = Turnstile::append_widget( $once );

		$this->assertSame( 1, substr_count( $twice, 'class="ran-turnstile-for-jetpack-forms"' ) );
		$this->assertSame( 1, substr_count( $twice, 'class="cf-turnstile"' ) );
	}

	/** Disabled protection leaves forms and submissions untouched. */
	public function test_disabled_plugin_leaves_forms_and_submissions_unchanged(): void {
		$html     = $this->form_html();
		$requests = 0;
		add_filter(
			'pre_http_request',
			static function () use ( &$requests ) {
				++$requests;
				return false;
			}
		);

		$this->assertSame( $html, Turnstile::append_widget( $html ) );
		$this->assertFalse( Turnstile::validate_submission( false, array() ) );
		$this->assertFalse( wp_script_is( Turnstile::SCRIPT_HANDLE, 'enqueued' ) );
		$this->assertSame( 0, $requests );
	}

	/** The public filter can consistently delegate one form to another integration. */
	public function test_exclusion_filter_skips_rendering_and_submission(): void {
		$this->configure_enabled_plugin();
		$contexts = array();
		$requests = 0;
		add_filter(
			'ran_turnstile_for_jetpack_forms_should_protect_form',
			static function ( $protect, $context ) use ( &$contexts ) {
				$contexts[] = $context;
				return 'e0c1' === $context['form_hash'] ? false : $protect;
			},
			10,
			2
		);
		add_filter(
			'pre_http_request',
			static function () use ( &$requests ) {
				++$requests;
				return false;
			}
		);

		$html = $this->form_html( '303', 'e0c1' );
		$this->assertSame( $html, Turnstile::append_widget( $html ) );
		$this->prepare_submission( '303', 'e0c1' );
		$this->assertFalse( Turnstile::validate_submission( false, array() ) );

		$this->assertSame( array( 'render', 'submission' ), wp_list_pluck( $contexts, 'phase' ) );
		$this->assertSame( 303, $contexts[0]['post_id'] );
		$this->assertFalse( wp_script_is( Turnstile::SCRIPT_HANDLE, 'enqueued' ) );
		$this->assertSame( 0, $requests );
	}

	/** The filter gets the identity in Jetpack's signed token when there is one. */
	public function test_filter_uses_the_form_jetpack_signed(): void {
		$this->configure_enabled_plugin();
		$this->exclude_form_hash( 'e0c1' );
		$this->prepare_submission( '303-1', 'e0c1' );
		$_POST['jetpack_contact_form_jwt'] = '303|0d1a';

		$this->assertWPError( Turnstile::validate_submission( false, array() ) );

		$this->prepare_submission( '303', '0d1a' );
		$_POST['jetpack_contact_form_jwt'] = '303-1|e0c1';

		$this->assertFalse( Turnstile::validate_submission( false, array() ) );
	}

	/** Without a signed token, the filter gets the identity of the form Jetpack found. */
	public function test_filter_uses_the_id_of_the_form_jetpack_found(): void {
		$this->configure_enabled_plugin();
		$context = array();
		add_filter(
			'ran_turnstile_for_jetpack_forms_should_protect_form',
			static function ( $protect, $received ) use ( &$context ) {
				$context = $received;
				return $protect;
			},
			10,
			2
		);
		$this->prepare_submission( '303', 'f0a1' );
		$_POST['contact-form-id'] = '404';

		Turnstile::validate_submission( false, array() );

		$this->assertSame( '303', $context['form_id'] );
		$this->assertSame( 'f0a1', $context['form_hash'] );
	}

	/** The plugin cleans the hash the way Jetpack does, so both find the same form. */
	public function test_hash_is_cleaned_the_way_jetpack_does(): void {
		$this->configure_enabled_plugin();
		add_filter( 'ran_turnstile_for_jetpack_forms_should_protect_form', static fn( $protect, $context ) => '303-1' === $context['form_id'] ? false : $protect, 10, 2 );
		$this->prepare_submission( '303', 'f0a1' );
		$_POST['contact-form-hash'] = 'f0a1z';
		Contact_Form::$last         = new Contact_Form( '303-1', 'e0c1' );

		$this->assertWPError( Turnstile::validate_submission( false, array() ) );
	}

	/**
	 * The filter gets the post for every form in it, and 0 for forms elsewhere.
	 *
	 * @dataProvider provide_form_ids
	 *
	 * @param string $form_id Jetpack form ID.
	 * @param int    $post_id Expected post ID.
	 */
	public function test_filter_receives_the_post_id( string $form_id, int $post_id ): void {
		$this->configure_enabled_plugin();
		$received = null;
		add_filter(
			'ran_turnstile_for_jetpack_forms_should_protect_form',
			static function ( $protect, $context ) use ( &$received ) {
				$received = $context['post_id'];
				return $protect;
			},
			10,
			2
		);

		Turnstile::append_widget( $this->form_html( $form_id ) );

		$this->assertSame( $post_id, $received );
	}

	/**
	 * Form IDs from Jetpack's different versions and places.
	 *
	 * @return array<string,array{string,int}> Form ID and expected post ID.
	 */
	public static function provide_form_ids(): array {
		return array(
			'first form in a post'  => array( '9', 9 ),
			'second form in a post' => array( '9-2', 9 ),
			'no post'               => array( '-2-1', 0 ),
			'widget'                => array( 'widget-text-3', 0 ),
			'template'              => array( 'block-template-page', 0 ),
		);
	}

	/** After a reload, the refused form says why above itself, and other forms say nothing. */
	public function test_refusal_shows_above_its_own_form(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission( '101', '4ef5' );
		Turnstile::validate_submission( false, array() );

		$refused = Turnstile::append_widget( '<div>' . $this->form_html( '101', '4ef5' ) . '</div>' );
		$other   = Turnstile::append_widget( $this->form_html( '101-1', '07be' ) );

		$this->assertStringStartsWith( '<div><div class="ran-turnstile-refusal form-error" role="alert" tabindex="-1" autofocus>', $refused );
		$this->assertStringContainsString( '<strong>Your message wasn’t sent.</strong> Verification is required. Please try again.', $refused );
		$this->assertStringContainsString( '<noscript><p class="form-error-message">This form needs JavaScript.', $refused );
		$this->assertSame( $refused, Turnstile::append_widget( $refused ) );
		$this->assertStringNotContainsString( 'ran-turnstile-refusal', $other );
	}

	/** Translations can change the message, so it's escaped. */
	public function test_refusal_is_escaped(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission();
		$translate = static fn( $text, $original ) => 'Verification is required. Please try again.' === $original ? '<img src=x onerror=alert(1)>' : $text;
		add_filter( 'gettext', $translate, 10, 2 );
		Turnstile::validate_submission( false, array() );
		remove_filter( 'gettext', $translate );

		$html = Turnstile::append_widget( $this->form_html() );

		$this->assertStringContainsString( '&lt;img src=x', $html );
		$this->assertStringNotContainsString( '<img', $html );
	}

	/** An accepted message leaves nothing above the form. */
	public function test_accepted_message_shows_no_refusal(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission( '101', 'f0a1', 'accepted-token' );
		$body = null;
		$this->mock_cloudflare_success( $body );
		Turnstile::validate_submission( false, array() );

		$this->assertStringNotContainsString( 'ran-turnstile-refusal', Turnstile::append_widget( $this->form_html() ) );
	}

	/** Enabled protection fails closed when the browser provides no token. */
	public function test_missing_token_fails_closed_without_http_request(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission();
		$requests = 0;
		add_filter(
			'pre_http_request',
			static function () use ( &$requests ) {
				++$requests;
				return false;
			}
		);

		$result = Turnstile::validate_submission( false, array() );

		$this->assertWPError( $result );
		$this->assertSame( 'ran_turnstile_for_jetpack_forms_missing', $result->get_error_code() );
		$this->assertSame( 0, $requests );
	}

	/** Jetpack 15.3 and earlier recheck saved messages, which have no token, without losing them to spam. */
	public function test_spam_recheck_leaves_saved_messages_to_later_spam_filters(): void {
		$this->configure_enabled_plugin();
		$akismet_reply = false;
		$results       = array();
		add_filter(
			'jetpack_contact_form_is_spam',
			static function ( $is_spam ) use ( &$akismet_reply ) {
				return is_wp_error( $is_spam ) ? $is_spam : $akismet_reply;
			}
		);
		remove_all_actions( 'wp_ajax_grunion_recheck_queue' );
		add_action(
			'wp_ajax_grunion_recheck_queue',
			static function () use ( &$results ) {
				$results[] = apply_filters( 'jetpack_contact_form_is_spam', false, array( 'recheck_reason' => 'recheck_queue' ) );
			}
		);

		do_action( 'wp_ajax_grunion_recheck_queue' );
		$akismet_reply = true;
		do_action( 'wp_ajax_grunion_recheck_queue' );

		$this->assertSame( array( false, true ), $results );
	}

	/** Submitted values cannot make a new message look like a recheck. */
	public function test_recheck_values_do_not_bypass_verification(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission();
		$_POST['action'] = 'grunion_recheck_queue';

		$result = Turnstile::validate_submission( false, array( 'recheck_reason' => 'recheck_queue' ) );

		$this->assertWPError( $result );
		$this->assertSame( 'ran_turnstile_for_jetpack_forms_missing', $result->get_error_code() );
	}

	/** Cloudflare gets the secret key and the token, and never the visitor's address. */
	public function test_validation_sends_only_the_key_and_token(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission( '101', 'f0a1', 'accepted-token' );
		$_SERVER['HTTP_CF_CONNECTING_IP'] = '203.0.113.9';
		$_SERVER['REMOTE_ADDR']           = '203.0.113.10';
		$captured_body                    = array();
		$this->mock_cloudflare_success( $captured_body );

		$this->assertFalse( Turnstile::validate_submission( false, array() ) );
		$this->assertSame(
			array(
				'secret'   => 'secret-key',
				'response' => 'accepted-token',
			),
			$captured_body
		);
	}

	/** A visitor waits 5 seconds at most, and the secret key only goes to Cloudflare's own address. */
	public function test_check_is_short_and_does_not_follow_redirects(): void {
		$this->configure_enabled_plugin();
		$sent = array();
		add_filter(
			'pre_http_request',
			static function ( $preempt, $args ) use ( &$sent ) {
				unset( $preempt );
				$sent = $args;
				return array(
					'headers'  => array( 'location' => 'https://example.com/' ),
					'body'     => '',
					'response' => array( 'code' => 307 ),
					'cookies'  => array(),
				);
			},
			10,
			2
		);

		$this->assertWPError( Turnstile::verify_token( 'token' ) );
		$this->assertSame( 5, $sent['timeout'] );
		$this->assertSame( 0, $sent['redirection'] );
	}

	/** Failed verification returns a visitor-safe WP_Error. */
	public function test_validation_failure_returns_wp_error(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission( '101', 'f0a1', 'rejected-token' );
		add_filter(
			'pre_http_request',
			static function () {
				return array(
					'headers'  => array(),
					'body'     => '{"success":false,"error-codes":["invalid-input-response"]}',
					'response' => array( 'code' => 200 ),
					'cookies'  => array(),
				);
			}
		);

		$result = Turnstile::validate_submission( false, array() );

		$this->assertWPError( $result );
		$this->assertSame( 'ran_turnstile_for_jetpack_forms_failed', $result->get_error_code() );
	}

	/** Existing spam and error states bypass Cloudflare unchanged. */
	public function test_preexisting_spam_and_error_states_are_preserved(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission( '101', 'f0a1', 'accepted-token' );
		$requests = 0;
		add_filter(
			'pre_http_request',
			static function () use ( &$requests ) {
				++$requests;
				return false;
			}
		);
		$error = new WP_Error( 'existing', 'Existing failure' );

		$this->assertTrue( Turnstile::validate_submission( true, array() ) );
		$this->assertSame( $error, Turnstile::validate_submission( $error, array() ) );
		$this->assertSame( 0, $requests );
	}

	/** A valid challenge continues into Akismet-like filters at priority ten. */
	public function test_successful_turnstile_result_continues_to_akismet(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission( '101', 'f0a1', 'accepted-token' );
		$captured_body = array();
		$called        = false;
		$this->mock_cloudflare_success( $captured_body );
		$akismet = static function ( $is_spam ) use ( &$called ) {
			$called = true;
			return false === $is_spam;
		};
		add_filter( 'jetpack_contact_form_is_spam', $akismet, 10 );

		$result = apply_filters( 'jetpack_contact_form_is_spam', false, array() );

		remove_filter( 'jetpack_contact_form_is_spam', $akismet, 10 );
		$this->assertTrue( $called );
		$this->assertTrue( $result );
	}

	/** A later spam filter receives an existing Turnstile error unchanged. */
	public function test_turnstile_error_is_preserved_for_later_spam_filters(): void {
		$this->configure_enabled_plugin();
		$this->prepare_submission();
		$received = null;
		$later    = static function ( $is_spam ) use ( &$received ) {
			$received = $is_spam;
			return $is_spam;
		};
		add_filter( 'jetpack_contact_form_is_spam', $later, 10 );

		$result = apply_filters( 'jetpack_contact_form_is_spam', false, array() );

		remove_filter( 'jetpack_contact_form_is_spam', $later, 10 );
		$this->assertWPError( $result );
		$this->assertSame( $result, $received );
	}

	/** A foreign widget is not duplicated or silently accepted as our own. */
	public function test_foreign_turnstile_widget_fails_closed_as_a_conflict(): void {
		$this->configure_enabled_plugin();
		$foreign = str_replace(
			'<div class="wp-block-button">',
			'<div class="cf-turnstile" data-sitekey="foreign"></div><div class="wp-block-button">',
			$this->form_html()
		);

		$updated = Turnstile::append_widget( $foreign );
		$updated = Turnstile::append_widget( $updated );

		$this->assertSame( 1, substr_count( $updated, 'class="cf-turnstile"' ) );
		$this->assertSame( 1, substr_count( $updated, 'name="' . Turnstile::CONFLICT_FIELD . '"' ) );
		$this->assertFalse( wp_script_is( Turnstile::SCRIPT_HANDLE, 'enqueued' ) );

		$this->prepare_submission();
		$_POST[ Turnstile::CONFLICT_FIELD ] = '1';
		$result                             = Turnstile::validate_submission( false, array() );

		$this->assertWPError( $result );
		$this->assertSame( 'ran_turnstile_for_jetpack_forms_conflict', $result->get_error_code() );
	}

	/** Unrelated CAPTCHA markup is not mistaken for a Turnstile conflict. */
	public function test_other_captcha_markup_does_not_disable_turnstile(): void {
		$this->configure_enabled_plugin();
		$html = str_replace(
			'<div class="wp-block-button">',
			'<div class="g-recaptcha"></div><div class="wp-block-button">',
			$this->form_html()
		);

		$this->assertStringContainsString( 'class="ran-turnstile-for-jetpack-forms"', Turnstile::append_widget( $html ) );
	}

	/** Text that happens to mention a class name is not a structural conflict. */
	public function test_turnstile_class_names_in_text_do_not_suppress_widget(): void {
		$this->configure_enabled_plugin();
		$html = str_replace(
			'<div class="wp-block-button">',
			'<p>Help for cf-turnstile and ran-turnstile-for-jetpack-forms.</p><div class="wp-block-button">',
			$this->form_html()
		);

		$updated = Turnstile::append_widget( $html );

		$this->assertStringContainsString( 'class="ran-turnstile-for-jetpack-forms"', $updated );
		$this->assertStringNotContainsString( 'name="' . Turnstile::CONFLICT_FIELD . '"', $updated );
	}

	/**
	 * A live site refuses every message if either key is a test key. Other sites can use test keys.
	 *
	 * @dataProvider provide_test_keys
	 *
	 * @param string $site_key    Saved site key.
	 * @param string $secret_key  Saved secret key.
	 * @param string $environment Environment type.
	 * @param bool   $refused     Whether the keys are refused.
	 */
	public function test_live_site_refuses_any_test_key( string $site_key, string $secret_key, string $environment, bool $refused ): void {
		update_option(
			Settings::OPTION_NAME,
			array(
				'turnstile_enabled'    => 1,
				'turnstile_site_key'   => $site_key,
				'turnstile_secret_key' => $secret_key,
			)
		);
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => $environment );
		$this->prepare_submission( '101', 'f0a1', 'token' );
		$sent = null;
		$this->mock_cloudflare_success( $sent );

		$has_widget = str_contains( Turnstile::append_widget( $this->form_html() ), 'class="cf-turnstile"' );
		$result     = Turnstile::validate_submission( false, array() );
		$checks     = array_column( HealthCheck::run( 'token' )['checks'], 'status', 'label' );

		$this->assertSame( ! $refused, $has_widget );
		$this->assertSame( $refused ? 'error' : 'pass', $checks['Jetpack Forms coverage'] );

		if ( $refused ) {
			$this->assertWPError( $result );
			$this->assertSame( 'ran_turnstile_for_jetpack_forms_misconfigured', $result->get_error_code() );
			$this->assertSame( 'error', $checks['Environment safety'] );
			$this->assertNull( $sent, 'Cloudflare must not be asked.' );
		} else {
			$this->assertFalse( $result );
			$this->assertArrayNotHasKey( 'Environment safety', $checks );
		}
	}

	/**
	 * Test keys on their own and together, on a live site and a development site.
	 *
	 * @return array<string,array{string,string,string,bool}> Site key, secret key, environment type and whether they're refused.
	 */
	public static function provide_test_keys(): array {
		$site_key   = '0x4AAAAAAAexample';
		$secret_key = '0x4AAAAAAAexamplesecret';

		return array(
			'test site key, live site'          => array( Settings::TURNSTILE_TEST_SITE_KEY, $secret_key, 'production', true ),
			'test secret key, live site'        => array( $site_key, Settings::TURNSTILE_TEST_SECRET_KEY, 'production', true ),
			'always-pass pair, live site'       => array( Settings::TURNSTILE_TEST_SITE_KEY, Settings::TURNSTILE_TEST_SECRET_KEY, 'production', true ),
			'always-fail pair, live site'       => array( Settings::TURNSTILE_FAIL_TEST_SITE_KEY, Settings::TURNSTILE_FAIL_TEST_SECRET_KEY, 'production', true ),
			'own keys, live site'               => array( $site_key, $secret_key, 'production', false ),
			'test site key, development site'   => array( Settings::TURNSTILE_TEST_SITE_KEY, $secret_key, 'local', false ),
			'test secret key, development site' => array( $site_key, Settings::TURNSTILE_TEST_SECRET_KEY, 'local', false ),
			'always-pass pair, development'     => array( Settings::TURNSTILE_TEST_SITE_KEY, Settings::TURNSTILE_TEST_SECRET_KEY, 'local', false ),
		);
	}

	/**
	 * While protection is on but can't work, administrators see why on the main screens.
	 *
	 * @dataProvider provide_protection_problems
	 *
	 * @param string $site_key    Saved site key.
	 * @param string $secret_key  Saved secret key.
	 * @param string $environment Environment type.
	 * @param string $expected    Text in the notice, or an empty string if there's no notice.
	 */
	public function test_notice_says_why_protection_cannot_work( string $site_key, string $secret_key, string $environment, string $expected ): void {
		$settings = array(
			'turnstile_enabled'    => 1,
			'turnstile_site_key'   => $site_key,
			'turnstile_secret_key' => $secret_key,
		);
		update_option( Settings::OPTION_NAME, $settings );
		add_filter( 'ran_turnstile_for_jetpack_forms_environment_type', static fn(): string => $environment );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		foreach ( array( 'dashboard', 'plugins', 'edit-page' ) as $screen ) {
			$notice = $this->get_protection_notice( $screen );

			if ( '' === $expected ) {
				$this->assertSame( '', $notice );
			} else {
				$this->assertStringContainsString( $expected, $notice );
				$this->assertStringContainsString( 'notice-error', $notice );
				$this->assertStringNotContainsString( 'is-dismissible', $notice );
				$this->assertStringContainsString( 'tab=settings', $notice );
			}
		}

		$this->assertSame( '', $this->get_protection_notice( 'options-general' ) );

		$_GET['tab'] = 'settings';
		$notice      = $this->get_protection_notice( 'settings_page_' . Admin::PAGE_SLUG );
		$this->assertSame( '' === $expected, '' === $notice );
		$this->assertStringNotContainsString( '<a ', $notice );

		update_option( Settings::OPTION_NAME, array_merge( $settings, array( 'turnstile_enabled' => 0 ) ) );
		$this->assertSame( '', $this->get_protection_notice( 'dashboard' ) );
	}

	/**
	 * Keys that can't work, and some that can.
	 *
	 * @return array<string,array{string,string,string,string}> Site key, secret key, environment type and expected text.
	 */
	public static function provide_protection_problems(): array {
		return array(
			'no keys'                  => array( '', '', 'production', 'the site key and secret key are missing' ),
			'no site key'              => array( '', 'secret-key', 'production', 'the site key is missing' ),
			'no secret key'            => array( 'site-key', '', 'local', 'the secret key is missing' ),
			'always pass, live site'   => array( Settings::TURNSTILE_TEST_SITE_KEY, Settings::TURNSTILE_TEST_SECRET_KEY, 'production', 'treats this as a live site' ),
			'always fail, live site'   => array( Settings::TURNSTILE_FAIL_TEST_SITE_KEY, Settings::TURNSTILE_FAIL_TEST_SECRET_KEY, 'production', 'treats this as a live site' ),
			'test site key, live site' => array( Settings::TURNSTILE_TEST_SITE_KEY, '0x4AAAAAAAexamplesecret', 'production', 'treats this as a live site' ),
			'test secret key, live'    => array( '0x4AAAAAAAexample', Settings::TURNSTILE_TEST_SECRET_KEY, 'production', 'so your forms refuse every message' ),
			'always pass, development' => array( Settings::TURNSTILE_TEST_SITE_KEY, Settings::TURNSTILE_TEST_SECRET_KEY, 'local', '' ),
			'real keys, live site'     => array( '0x4AAAAAAAexample', '0x4AAAAAAAexamplesecret', 'production', '' ),
		);
	}

	/** Only people who can change the settings see the notice. */
	public function test_notice_is_only_for_administrators(): void {
		update_option( Settings::OPTION_NAME, array( 'turnstile_enabled' => 1 ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertSame( '', $this->get_protection_notice( 'dashboard' ) );
	}

	/** Someone without permission is told so, instead of that the site broke. */
	public function test_health_check_without_permission_is_forbidden(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$response = null;
		$handler  = static function () use ( &$response ) {
			return static function ( $message, $title, $args ) use ( &$response ) {
				unset( $title );
				$response = $args['response'] ?? null;
				throw new RuntimeException( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test-only signal, never printed.
			};
		};
		add_filter( 'wp_die_handler', $handler, 20 );

		try {
			Admin::run_health_check();
			$this->fail( 'The health check ran without permission.' );
		} catch ( RuntimeException $refusal ) {
			$this->assertStringContainsString( 'not allowed', $refusal->getMessage() );
		} finally {
			remove_filter( 'wp_die_handler', $handler, 20 );
		}

		$this->assertSame( 403, $response );
	}

	/** Every status is a translated word, in the heading and in the table. */
	public function test_health_check_statuses_are_translated(): void {
		$translate = static fn( $text, $original, $context ) => 'health check result' === $context ? 'x-' . $original : $text;
		add_filter( 'gettext_with_context', $translate, 10, 3 );
		$checks    = array();
		foreach ( array( 'pass', 'error', 'skipped' ) as $status ) {
			$checks[] = array(
				'status'  => $status,
				'label'   => 'Label',
				'message' => 'Message',
			);
		}
		$render = new ReflectionMethod( Admin::class, 'render_health_result' );
		$render->setAccessible( true );

		ob_start();
		$render->invoke(
			null,
			array(
				'overall' => 'error',
				'checks'  => $checks,
			)
		);
		$html = (string) ob_get_clean();
		remove_filter( 'gettext_with_context', $translate );

		$this->assertStringContainsString( 'Latest result: x-Fail', $html );
		foreach ( array( 'x-Pass', 'x-Fail', 'x-Skipped' ) as $word ) {
			$this->assertStringContainsString( '>' . $word . '</strong>', $html );
		}
	}

	/** Jetpack's code can be loaded while its forms are off, and then there's nothing to protect. */
	public function test_health_check_reports_whether_jetpack_forms_are_on(): void {
		$off = array_column( HealthCheck::run()['checks'], null, 'label' )['Jetpack Forms'];
		register_post_type( 'feedback' );
		$on = array_column( HealthCheck::run()['checks'], null, 'label' )['Jetpack Forms'];
		unregister_post_type( 'feedback' );

		$this->assertSame( 'error', $off['status'] );
		$this->assertStringContainsString( 'page=jetpack_modules', $off['message'] );
		$this->assertSame( 'pass', $on['status'] );
	}

	/** Running the health check returns to the tab and section that show its result. */
	public function test_health_check_returns_to_its_result(): void {
		$this->configure_enabled_plugin();
		$body = null;
		$this->mock_cloudflare_success( $body );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_POST    = array(
			'_wpnonce'              => wp_create_nonce( 'ran_turnstile_for_jetpack_forms_run_health_check' ),
			'cf-turnstile-response' => 'token',
		);
		$_REQUEST = $_POST; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Test request mirrors the nonce-protected POST.
		$stop     = static function ( $location ) {
			throw new RuntimeException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test-only signal, never printed.
		};
		add_filter( 'wp_redirect', $stop );

		$location = '';
		try {
			Admin::run_health_check();
		} catch ( RuntimeException $redirect ) {
			$location = $redirect->getMessage();
		}
		remove_filter( 'wp_redirect', $stop );
		$_REQUEST = array();

		wp_parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );
		$this->assertSame( Admin::PAGE_SLUG, $query['page'] );
		$_GET = $query;
		ob_start();
		Admin::render_page();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Latest result:', $html );
		$this->assertStringContainsString( 'id="' . wp_parse_url( $location, PHP_URL_FRAGMENT ) . '"', $html );
	}

	/** Health check reports global scope and the isolated Jetpack runtime accurately. */
	public function test_health_check_reports_global_coverage_and_disabled_turnstile(): void {
		$result   = HealthCheck::run();
		$labels   = wp_list_pluck( $result['checks'], 'label' );
		$statuses = wp_list_pluck( $result['checks'], 'status', 'label' );

		$this->assertContains( 'Jetpack Forms coverage', $labels );
		$this->assertContains( 'Turnstile', $labels );
		$this->assertSame( 'skipped', $statuses['Jetpack Forms coverage'] );
		$this->assertSame( 'error', $statuses['Jetpack Forms'], 'This plugin must not mistake its own Jetpack filter registration for the Jetpack Forms runtime.' );
		$this->assertSame( 'error', $result['overall'], 'The isolated test runtime deliberately does not load Jetpack Forms.' );
	}

	/** Coverage cannot report success when enabled protection is misconfigured. */
	public function test_health_check_reports_unusable_global_coverage(): void {
		update_option( Settings::OPTION_NAME, array( 'turnstile_enabled' => 1 ) );

		$result   = HealthCheck::run();
		$statuses = wp_list_pluck( $result['checks'], 'status', 'label' );

		$this->assertSame( 'error', $statuses['Jetpack Forms coverage'] );
	}

	/**
	 * Turn protection on with keys that aren't Cloudflare's test keys.
	 *
	 * @return void
	 */
	private function configure_enabled_plugin(): void {
		update_option(
			Settings::OPTION_NAME,
			array(
				'turnstile_enabled'    => 1,
				'turnstile_site_key'   => 'site-key',
				'turnstile_secret_key' => 'secret-key',
			)
		);
	}

	/**
	 * Leave one form out with the public filter.
	 *
	 * @param string $form_hash Jetpack form hash.
	 * @return void
	 */
	private function exclude_form_hash( string $form_hash ): void {
		add_filter( 'ran_turnstile_for_jetpack_forms_should_protect_form', static fn( $protect, $context ) => $form_hash === $context['form_hash'] ? false : $protect, 10, 2 );
	}

	/**
	 * Get the notice about protection on one admin screen.
	 *
	 * @param string $screen Screen ID.
	 * @return string Notice HTML, or an empty string.
	 */
	private function get_protection_notice( string $screen ): string {
		set_current_screen( $screen );
		ob_start();
		Admin::render_protection_notice();
		return (string) ob_get_clean();
	}

	/**
	 * Get HTML like a Jetpack form's, with its hidden fields and button.
	 *
	 * @param string $form_id   Jetpack form ID.
	 * @param string $form_hash Jetpack form hash.
	 * @return string Form HTML.
	 */
	private function form_html( string $form_id = '101', string $form_hash = 'f0a1' ): string {
		return '<form class="jetpack-contact-form"><input type="hidden" name="contact-form-id" value="' . esc_attr( $form_id ) . '" /><input type="hidden" name="contact-form-hash" value="' . esc_attr( $form_hash ) . '" /><div class="wp-block-button"><button type="submit">Send</button></div></form>';
	}

	/**
	 * Fill the request the way a browser sends a Jetpack form, and let Jetpack find that form.
	 *
	 * @param string $form_id   Jetpack form ID.
	 * @param string $form_hash Jetpack form hash.
	 * @param string $token     Turnstile token, or an empty string to leave it out.
	 * @return void
	 */
	private function prepare_submission( string $form_id = '101', string $form_hash = 'f0a1', string $token = '' ): void {
		$_POST = array(
			'contact-form-id'   => $form_id,
			'contact-form-hash' => $form_hash,
		);

		Contact_Form::$forms[ $form_hash ] = new Contact_Form( $form_id, $form_hash );

		if ( '' !== $token ) {
			$_POST[ Turnstile::RESPONSE_FIELD ] = $token;
		}
	}

	/**
	 * Answer as Cloudflare would for a valid token, and keep what was sent.
	 *
	 * @param array<string,string>|null $captured_body Filled with the request body.
	 * @return void
	 */
	private function mock_cloudflare_success( ?array &$captured_body ): void {
		add_filter(
			'pre_http_request',
			static function ( $preempt, $args, $url ) use ( &$captured_body ) {
				unset( $preempt, $url );
				$captured_body = $args['body'];
				return array(
					'headers'  => array(),
					'body'     => '{"success":true}',
					'response' => array( 'code' => 200 ),
					'cookies'  => array(),
				);
			},
			10,
			3
		);
	}
}
