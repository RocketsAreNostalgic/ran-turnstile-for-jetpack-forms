<?php
/**
 * Settings page in the WordPress admin.
 *
 * @package RAN_Turnstile_For_Jetpack_Forms
 */

namespace RAN\TurnstileForJetpackForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows the settings page, and runs the health check from it.
 */
final class Admin {
	/** Settings page slug. */
	const PAGE_SLUG = 'ran-turnstile-for-jetpack-forms';

	/** Handle for the styles of the shared RAN page header. */
	const SHELL_STYLE_HANDLE = 'ran-turnstile-for-jetpack-forms-admin-shell';

	/** Handle for the styles that animate the shared header's tabs between pages. */
	const SHELL_TRANSITIONS_STYLE_HANDLE = 'ran-turnstile-for-jetpack-forms-admin-shell-transitions';

	/** Handle for the card styles, which come from WordPress. */
	const UI_STYLE_HANDLE = 'ran-turnstile-for-jetpack-forms-ui';

	/** Handle for the collapsible card's script, and for the styles it has without the script. */
	const CARD_HANDLE = 'ran-turnstile-for-jetpack-forms-collapsible-card';

	/** Handle for this plugin's own admin styles. */
	const ADMIN_STYLE_HANDLE = 'ran-turnstile-for-jetpack-forms-admin';

	/** Handle for Cloudflare's script, which the health check needs. */
	const HEALTH_SCRIPT_HANDLE = 'ran-turnstile-for-jetpack-forms-health';

	/** Prefix for the last health check result, saved for each user. */
	private const HEALTH_TRANSIENT_PREFIX = 'ran_turnstile_for_jetpack_forms_health_';

	/**
	 * Register the admin hooks.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_protection_notice' ) );
		add_action( 'admin_post_ran_turnstile_for_jetpack_forms_run_health_check', array( __CLASS__, 'run_health_check' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_FILE ), array( __CLASS__, 'plugin_action_links' ) );
	}

	/**
	 * Add the page under Settings, or under RAN Apps for people with other RAN pages. They must be able to manage options.
	 *
	 * @return void
	 */
	public static function add_page(): void {
		$ran_admin_shell_menu_page = array(
			'slug'        => self::PAGE_SLUG,
			'title'       => __( 'RAN Turnstile for Jetpack Forms', 'ran-turnstile-for-jetpack-forms' ),
			'short_title' => __( 'Turnstile', 'ran-turnstile-for-jetpack-forms' ),
			'menu_title'  => __( 'RAN Apps', 'ran-turnstile-for-jetpack-forms' ),
			'capability'  => 'manage_options',
			'callback'    => array( __CLASS__, 'render_page' ),
			'parent'      => 'options-general.php',
		);
		include RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_DIR . 'includes/generated/ran-admin-shell-menu.php';
	}

	/**
	 * Register the settings, so WordPress cleans them before every save.
	 *
	 * @return void
	 */
	public static function register_settings(): void {
		register_setting(
			'ran_turnstile_for_jetpack_forms',
			Settings::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Settings::class, 'sanitize' ),
				'default'           => Settings::get_defaults(),
			)
		);
	}

	/**
	 * Add a Settings link to the plugin's row on the Plugins page.
	 *
	 * The parameter has no native type, because other plugins can filter these links.
	 *
	 * @param array<int|string,string> $links Links WordPress already shows.
	 * @return array<int|string,string> Links with Settings first.
	 */
	public static function plugin_action_links( $links ): array {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( add_query_arg( 'tab', 'settings', admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) ),
				esc_html__( 'Settings', 'ran-turnstile-for-jetpack-forms' )
			)
		);

		return $links;
	}

	/**
	 * Warn administrators while protection is on but can't work, until it's fixed.
	 *
	 * This shows on the settings page, the Dashboard, the Plugins page, and lists of posts and pages.
	 *
	 * @return void
	 */
	public static function render_protection_notice(): void {
		$screen  = get_current_screen();
		$base    = $screen ? $screen->base : '';
		$on_page = str_ends_with( $base, '_page_' . self::PAGE_SLUG );

		if ( ! current_user_can( 'manage_options' ) || ( ! $on_page && ! in_array( $base, array( 'dashboard', 'plugins', 'edit' ), true ) ) ) {
			return;
		}

		$problem = self::get_protection_problem();

		if ( '' === $problem ) {
			return;
		}

		$message = '<strong>' . esc_html__( 'RAN Turnstile for Jetpack Forms:', 'ran-turnstile-for-jetpack-forms' ) . '</strong> ' . esc_html( $problem );

		if ( ! $on_page || 'settings' !== self::get_active_tab() ) {
			$message .= sprintf( ' <a href="%s">%s</a>', esc_url( add_query_arg( 'tab', 'settings', admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) ), esc_html__( 'Open the Turnstile settings', 'ran-turnstile-for-jetpack-forms' ) );
		}

		wp_admin_notice( $message, array( 'type' => 'error' ) );
	}

	/**
	 * Say why protection can't work with the current keys, and what to do.
	 *
	 * @return string Translated text, or an empty string if protection is off or nothing is wrong.
	 */
	private static function get_protection_problem(): string {
		if ( ! Settings::is_turnstile_enabled() ) {
			return '';
		}

		$site_key   = Settings::get_turnstile_site_key();
		$secret_key = Settings::get_turnstile_secret_key();

		if ( '' === $site_key && '' === $secret_key ) {
			$problem = __( 'Protection is on, but the site key and secret key are missing, so your forms refuse every message. Add both keys from Cloudflare, or turn protection off.', 'ran-turnstile-for-jetpack-forms' );
		} elseif ( '' === $site_key ) {
			$problem = __( 'Protection is on, but the site key is missing, so your forms refuse every message. Add the site key from Cloudflare, or turn protection off.', 'ran-turnstile-for-jetpack-forms' );
		} elseif ( '' === $secret_key ) {
			$problem = __( 'Protection is on, but the secret key is missing, so your forms refuse every message. Add the secret key from Cloudflare, or turn protection off.', 'ran-turnstile-for-jetpack-forms' );
		} elseif ( Settings::is_production_environment() && ( Settings::is_test_key( $site_key ) || Settings::is_test_key( $secret_key ) ) ) {
			$problem = __( 'Protection is on with Cloudflare’s test keys, but WordPress treats this as a live site. Test keys don’t work on a live site, and your forms may refuse every message. Replace them with your own keys from Cloudflare, or turn protection off.', 'ran-turnstile-for-jetpack-forms' );
		} else {
			return '';
		}

		if ( defined( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SITE_KEY' ) || defined( 'RAN_TURNSTILE_FOR_JETPACK_FORMS_SECRET_KEY' ) ) {
			$problem .= ' ' . __( 'This site has keys in wp-config.php, so check them there first.', 'ran-turnstile-for-jetpack-forms' );
		}

		return $problem;
	}

	/**
	 * Get the selected tab, falling back to Overview for anything unknown.
	 *
	 * @return string Either overview or settings.
	 */
	private static function get_active_tab(): string {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view selection.

		return 'settings' === $tab ? 'settings' : 'overview';
	}

	/**
	 * Load the page's styles, the collapsible card on the Settings tab, and Cloudflare's
	 * script only where the health check needs it.
	 *
	 * @param string $hook_suffix Current admin page. Untyped, because any plugin can fire this hook.
	 * @return void
	 */
	public static function enqueue_scripts( $hook_suffix ): void {
		if ( ! str_ends_with( (string) $hook_suffix, '_page_' . self::PAGE_SLUG ) ) {
			return;
		}

		wp_enqueue_style( self::SHELL_STYLE_HANDLE, RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-admin-shell.css', array(), RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION );
		wp_enqueue_style( self::SHELL_TRANSITIONS_STYLE_HANDLE, RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-admin-shell-transitions.css', array( self::SHELL_STYLE_HANDLE ), RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION );
		wp_enqueue_style( self::UI_STYLE_HANDLE, RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-turnstile-ui.css', array(), RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION );
		wp_enqueue_style( self::ADMIN_STYLE_HANDLE, RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/admin.css', array( self::SHELL_STYLE_HANDLE, self::UI_STYLE_HANDLE ), RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION );

		if ( 'settings' !== self::get_active_tab() ) {
			return;
		}

		wp_enqueue_style( self::CARD_HANDLE, RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-collapsible-card.css', array(), RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION );
		wp_enqueue_script( self::CARD_HANDLE, RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-collapsible-card.js', array( 'wp-compose', 'wp-element', 'wp-primitives' ), RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION, true );

		if ( ! Settings::can_use_turnstile() ) {
			return;
		}

		wp_enqueue_script( self::HEALTH_SCRIPT_HANDLE, 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- External service script.
		wp_add_inline_script(
			self::HEALTH_SCRIPT_HANDLE,
			'window.ranTurnstileForJetpackFormsReady=function(){var button=document.getElementById("ran-turnstile-for-jetpack-forms-run-health-check");if(button){button.disabled=false;}};window.ranTurnstileForJetpackFormsExpired=function(){var button=document.getElementById("ran-turnstile-for-jetpack-forms-run-health-check");if(button){button.disabled=true;}};document.addEventListener("DOMContentLoaded",function(){var widget=document.querySelector("#ran-turnstile-for-jetpack-forms-health-check-form .cf-turnstile");var button=document.getElementById("ran-turnstile-for-jetpack-forms-run-health-check");if(widget&&button&&window.turnstile){button.disabled=true;}});',
			'before'
		);
	}

	/**
	 * Show the Overview tab: what the plugin does, and where to find help.
	 *
	 * @return void
	 */
	private static function render_overview(): void {
		?>
		<section class="ran-turnstile-ui-card ran-turnstile-ui-box-sizing" aria-labelledby="ran-turnstile-about">
			<div class="ran-turnstile-ui-card__content">
				<header class="ran-turnstile-overview__header">
					<img class="ran-turnstile-overview__mark" src="<?php echo esc_url( RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-turnstile-mark.svg' ); ?>" width="48" height="48" alt="" />
					<h2 id="ran-turnstile-about"><?php esc_html_e( 'Protects your Jetpack forms with Cloudflare Turnstile', 'ran-turnstile-for-jetpack-forms' ); ?></h2>
				</header>
				<p><?php esc_html_e( 'RAN Turnstile for Jetpack Forms puts Cloudflare Turnstile in front of every Jetpack form on your site. Add your Cloudflare keys once, and any form you add later is covered too.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
				<div class="ran-turnstile-overview__visitors">
					<img class="ran-turnstile-overview__picture" src="<?php echo esc_url( RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-turnstile-overview.svg' ); ?>" width="1200" height="676" alt="" />
					<div class="ran-turnstile-overview__text">
						<h3><?php esc_html_e( 'What your visitors see', 'ran-turnstile-for-jetpack-forms' ); ?></h3>
						<p><?php esc_html_e( 'Turnstile checks their browser in the background, and they press Send as usual. If Cloudflare isn’t sure about them, a box to tick appears at the bottom of the form.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
					</div>
				</div>
			</div>
		</section>
		<section class="ran-turnstile-ui-card ran-turnstile-ui-box-sizing" aria-labelledby="ran-turnstile-support">
			<div class="ran-turnstile-ui-card__content">
				<h2 id="ran-turnstile-support"><?php esc_html_e( 'Documentation and support', 'ran-turnstile-for-jetpack-forms' ); ?></h2>
				<ul class="ran-turnstile-overview__links">
					<li><a href="https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms#readme"><?php esc_html_e( 'Read the documentation', 'ran-turnstile-for-jetpack-forms' ); ?></a></li>
					<li><a href="https://developers.cloudflare.com/turnstile/"><?php esc_html_e( 'Turnstile documentation', 'ran-turnstile-for-jetpack-forms' ); ?></a></li>
					<li><a href="https://jetpack.com/support/jetpack-blocks/contact-form/"><?php esc_html_e( 'Jetpack Form block support', 'ran-turnstile-for-jetpack-forms' ); ?></a></li>
					<li><a href="https://github.com/RocketsAreNostalgic/ran-turnstile-for-jetpack-forms/issues"><?php esc_html_e( 'Report an issue on GitHub', 'ran-turnstile-for-jetpack-forms' ); ?></a></li>
				</ul>
			</div>
		</section>
		<?php
	}

	/**
	 * Show the settings page for people who can manage options.
	 *
	 * The saved secret key is never printed. Dots show that there is one.
	 *
	 * @return void
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings         = Settings::get_all();
		$has_saved_secret = '' !== (string) $settings['turnstile_secret_key'];
		$health           = self::get_health_result();
		$page_url         = admin_url( 'admin.php?page=' . self::PAGE_SLUG );
		$active_tab       = self::get_active_tab();
		$ran_admin_shell  = array(
			'name'               => __( 'RAN Turnstile for Jetpack Forms', 'ran-turnstile-for-jetpack-forms' ),
			'home_url'           => $page_url,
			'strapline'          => __( 'Rockets Are Nostalgic', 'ran-turnstile-for-jetpack-forms' ),
			'logo'               => array(
				'url'    => RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-turnstile-mark.svg',
				'width'  => 40,
				'height' => 40,
			),
			'background'         => array(
				'url'    => RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_URL . 'assets/ran-turnstile-header.svg',
				'width'  => 1200,
				'height' => 84,
			),
			'navigation_label'   => __( 'RAN Turnstile', 'ran-turnstile-for-jetpack-forms' ),
			'navigation_variant' => 'thick',
			'navigation'         => array(
				array(
					'label'   => __( 'Overview', 'ran-turnstile-for-jetpack-forms' ),
					'url'     => $page_url,
					'current' => 'overview' === $active_tab,
				),
				array(
					'label'   => __( 'Settings', 'ran-turnstile-for-jetpack-forms' ),
					'url'     => add_query_arg( 'tab', 'settings', $page_url ),
					'current' => 'settings' === $active_tab,
				),
			),
		);
		?>
		<div class="ran-admin-shell-notices"><hr class="wp-header-end"></div>
		<?php include RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_DIR . 'includes/generated/ran-admin-shell.php'; ?>
		<div class="wrap ran-turnstile-settings">
			<?php if ( 'overview' === $active_tab ) : ?>
				<?php self::render_overview(); ?>
			<?php else : ?>
			<form id="ran-turnstile-settings" method="post" action="options.php">
				<?php settings_fields( 'ran_turnstile_for_jetpack_forms' ); ?>
				<section class="ran-turnstile-ui-card ran-turnstile-ui-box-sizing" aria-labelledby="ran-turnstile-keys-title">
					<div class="ran-turnstile-ui-card__content">
						<h2 id="ran-turnstile-keys-title"><?php esc_html_e( 'Cloudflare Turnstile', 'ran-turnstile-for-jetpack-forms' ); ?></h2>
						<div class="ran-turnstile-group">
							<div class="ran-turnstile-field">
								<label for="ran-turnstile-site-key"><?php esc_html_e( 'Site key', 'ran-turnstile-for-jetpack-forms' ); ?></label>
								<input id="ran-turnstile-site-key" class="regular-text code" type="text" name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[turnstile_site_key]" value="<?php echo esc_attr( $settings['turnstile_site_key'] ); ?>" autocomplete="off" />
							</div>
							<div class="ran-turnstile-field">
								<label for="ran-turnstile-secret-key"><?php esc_html_e( 'Secret key', 'ran-turnstile-for-jetpack-forms' ); ?></label>
								<input id="ran-turnstile-secret-key" class="regular-text code" type="password" name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[turnstile_secret_key]" value=""
								<?php if ( $has_saved_secret ) : ?>
									placeholder="••••••••••••"
								<?php endif; ?>
								autocomplete="new-password" aria-describedby="ran-turnstile-secret-key-description" />
								<p id="ran-turnstile-secret-key-description" class="description">
									<?php if ( $has_saved_secret ) : ?>
										<?php esc_html_e( 'Cloudflare secret saved.', 'ran-turnstile-for-jetpack-forms' ); ?>
									<?php else : ?>
										<?php esc_html_e( 'Enter the Cloudflare secret key. After it is saved, this field will show dots instead of the key.', 'ran-turnstile-for-jetpack-forms' ); ?>
									<?php endif; ?>
								</p>
							</div>
						</div>
						<div class="ran-turnstile-group">
							<p><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[turnstile_enabled]" value="1" aria-describedby="ran-turnstile-enabled-description" <?php checked( ! empty( $settings['turnstile_enabled'] ) ); ?> /> <?php esc_html_e( 'Enable Turnstile protection for all Jetpack forms', 'ran-turnstile-for-jetpack-forms' ); ?></label></p>
							<p id="ran-turnstile-enabled-description" class="description"><?php esc_html_e( 'If you use Akismet, keep it on. Do not run another Turnstile integration on the same form unless code explicitly excludes that form from this plugin.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
						</div>
						<div class="ran-turnstile-group">
							<p><label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[turnstile_always_visible]" value="1" aria-describedby="ran-turnstile-widget-description" <?php checked( ! empty( $settings['turnstile_always_visible'] ) ); ?> /> <?php esc_html_e( 'Always show the Turnstile widget', 'ran-turnstile-for-jetpack-forms' ); ?></label></p>
							<p id="ran-turnstile-widget-description" class="description"><?php esc_html_e( 'Leave off to show the frontend widget only when Cloudflare requires visitor interaction (recommended). This does not change the widget mode configured for the site key in Cloudflare. The troubleshooting widget remains visible.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
						</div>
					</div>
					<?php // Save comes before the test keys, because Enter in a field uses the form's first submit button. ?>
					<div class="ran-turnstile-card-footer"><?php submit_button( __( 'Save settings', 'ran-turnstile-for-jetpack-forms' ), 'primary', 'submit', false ); ?></div>
				</section>
				<section id="ran-turnstile-local-testing" aria-labelledby="ran-turnstile-local-testing-title">
					<?php self::render_local_testing_details(); ?>
				</section>
			</form>

			<section id="ran-turnstile-troubleshooting" class="ran-turnstile-ui-card ran-turnstile-ui-box-sizing" aria-labelledby="ran-turnstile-troubleshooting-title">
				<div class="ran-turnstile-ui-card__content">
					<h2 id="ran-turnstile-troubleshooting-title"><?php esc_html_e( 'Troubleshooting', 'ran-turnstile-for-jetpack-forms' ); ?></h2>
					<p><?php esc_html_e( 'Runs safe diagnostics without sending mail, submitting a form, or creating feedback posts. Cloudflare validation occurs only when you press the button.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
					<form id="ran-turnstile-for-jetpack-forms-health-check-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="ran_turnstile_for_jetpack_forms_run_health_check" />
						<?php wp_nonce_field( 'ran_turnstile_for_jetpack_forms_run_health_check' ); ?>
						<?php if ( Settings::can_use_turnstile() ) : ?>
							<?php // If Cloudflare's box fails or its script is blocked, the check can still run, and says so. ?>
							<p><?php esc_html_e( 'If the button is gray, wait for Cloudflare’s box to finish. If the box asks you to tick it, do that first.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
							<div class="ran-turnstile-health-actions">
								<input id="ran-turnstile-for-jetpack-forms-run-health-check" class="button button-secondary button-hero" type="submit" value="<?php echo esc_attr__( 'Run health check', 'ran-turnstile-for-jetpack-forms' ); ?>" />
								<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( Settings::get_turnstile_site_key() ); ?>" data-appearance="always" data-callback="ranTurnstileForJetpackFormsReady" data-error-callback="ranTurnstileForJetpackFormsReady" data-expired-callback="ranTurnstileForJetpackFormsExpired" data-timeout-callback="ranTurnstileForJetpackFormsExpired"></div>
							</div>
						<?php else : ?>
							<input id="ran-turnstile-for-jetpack-forms-run-health-check" class="button button-secondary" type="submit" value="<?php echo esc_attr__( 'Run health check', 'ran-turnstile-for-jetpack-forms' ); ?>" />
						<?php endif; ?>
					</form>
					<?php self::render_health_result( $health ); ?>
				</div>
			</section>
			<?php endif; ?>
			<?php
			$ran_admin_shell_footer = array(
				'name'    => __( 'Turnstile for Jetpack Forms', 'ran-turnstile-for-jetpack-forms' ),
				'version' => RAN_TURNSTILE_FOR_JETPACK_FORMS_VERSION,
			);
			include RAN_TURNSTILE_FOR_JETPACK_FORMS_PLUGIN_DIR . 'includes/generated/ran-admin-shell-footer.php';
			?>
		</div>
		<?php
	}

	/**
	 * Run the health check, then return to the section that shows its result.
	 *
	 * @return void
	 */
	public static function run_health_check(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to run this health check.', 'ran-turnstile-for-jetpack-forms' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'ran_turnstile_for_jetpack_forms_run_health_check' );
		$token                   = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Sanitized after capability and nonce checks.
		$health                  = HealthCheck::run( $token );
		$health['settings_hash'] = Settings::get_health_hash();

		set_transient( self::HEALTH_TRANSIENT_PREFIX . get_current_user_id(), $health, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '&tab=settings#ran-turnstile-troubleshooting' ) );
		exit;
	}

	/**
	 * Show Cloudflare's test keys, and the buttons that set them up.
	 *
	 * A live site has no buttons, because either pair would stop its forms from working.
	 *
	 * The card's script replaces the details element, and keeps its contents.
	 *
	 * @return void
	 */
	private static function render_local_testing_details(): void {
		$is_live = Settings::is_production_environment();
		?>
		<details data-ran-collapsible-card>
			<summary><h2 id="ran-turnstile-local-testing-title"><?php esc_html_e( 'Local testing keys', 'ran-turnstile-for-jetpack-forms' ); ?></h2></summary>
			<div class="ran-turnstile-testing-keys">
				<p>
					<?php if ( $is_live ) : ?>
						<?php esc_html_e( 'WordPress treats this as a live site, where test keys would make your forms refuse every message. To use them on a development site, set WP_ENVIRONMENT_TYPE to local, development or staging first.', 'ran-turnstile-for-jetpack-forms' ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Use Cloudflare’s test keys on a development site. Each button turns protection on, and replaces the keys you have saved.', 'ran-turnstile-for-jetpack-forms' ); ?>
					<?php endif; ?>
				</p>
				<div class="ran-turnstile-group">
					<div class="ran-turnstile-field">
						<label for="ran-turnstile-pass-site-key"><?php esc_html_e( 'Always-pass site key', 'ran-turnstile-for-jetpack-forms' ); ?></label>
						<input id="ran-turnstile-pass-site-key" class="regular-text code" type="text" readonly value="<?php echo esc_attr( Settings::TURNSTILE_TEST_SITE_KEY ); ?>" />
					</div>
					<div class="ran-turnstile-field">
						<label for="ran-turnstile-pass-secret-key"><?php esc_html_e( 'Always-pass secret key', 'ran-turnstile-for-jetpack-forms' ); ?></label>
						<input id="ran-turnstile-pass-secret-key" class="regular-text code" type="text" readonly value="<?php echo esc_attr( Settings::TURNSTILE_TEST_SECRET_KEY ); ?>" />
					</div>
					<p class="description"><?php esc_html_e( 'Turnstile lets every message through.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
				</div>
				<div class="ran-turnstile-group">
					<div class="ran-turnstile-field">
						<label for="ran-turnstile-fail-site-key"><?php esc_html_e( 'Always-fail site key', 'ran-turnstile-for-jetpack-forms' ); ?></label>
						<input id="ran-turnstile-fail-site-key" class="regular-text code" type="text" readonly value="<?php echo esc_attr( Settings::TURNSTILE_FAIL_TEST_SITE_KEY ); ?>" />
					</div>
					<div class="ran-turnstile-field">
						<label for="ran-turnstile-fail-secret-key"><?php esc_html_e( 'Always-fail secret key', 'ran-turnstile-for-jetpack-forms' ); ?></label>
						<input id="ran-turnstile-fail-secret-key" class="regular-text code" type="text" readonly value="<?php echo esc_attr( Settings::TURNSTILE_FAIL_TEST_SECRET_KEY ); ?>" />
					</div>
					<p class="description"><?php esc_html_e( 'Turnstile refuses every message, so you can see what visitors see. The health check fails too.', 'ran-turnstile-for-jetpack-forms' ); ?></p>
				</div>
				<?php if ( ! $is_live ) : ?>
					<div class="ran-turnstile-card-footer">
						<button class="button button-secondary" type="submit" name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[turnstile_test_keys]" value="pass"><?php esc_html_e( 'Set up always pass', 'ran-turnstile-for-jetpack-forms' ); ?></button>
						<button class="button button-secondary" type="submit" name="<?php echo esc_attr( Settings::OPTION_NAME ); ?>[turnstile_test_keys]" value="fail"><?php esc_html_e( 'Set up always fail', 'ran-turnstile-for-jetpack-forms' ); ?></button>
					</div>
				<?php endif; ?>
			</div>
		</details>
		<?php
	}

	/**
	 * Get the current user's last health check result, if the settings haven't changed since.
	 *
	 * @return array<string,mixed>|false Saved result, or false if there isn't a current one.
	 */
	private static function get_health_result(): array|false {
		$result = get_transient( self::HEALTH_TRANSIENT_PREFIX . get_current_user_id() );

		return is_array( $result ) && ( $result['settings_hash'] ?? '' ) === Settings::get_health_hash() ? $result : false;
	}

	/**
	 * Get the translated word for a health check status.
	 *
	 * @param string $status One of pass, error or skipped.
	 * @return string Word to show.
	 */
	private static function get_status_label( string $status ): string {
		$labels = array(
			'pass'    => _x( 'Pass', 'health check result', 'ran-turnstile-for-jetpack-forms' ),
			'skipped' => _x( 'Skipped', 'health check result', 'ran-turnstile-for-jetpack-forms' ),
		);

		return $labels[ $status ] ?? _x( 'Fail', 'health check result', 'ran-turnstile-for-jetpack-forms' );
	}

	/**
	 * Show the last health check result, or nothing if there isn't one.
	 *
	 * @param array<string,mixed>|false $health Saved result.
	 * @return void
	 */
	private static function render_health_result( array|false $health ): void {
		if ( ! is_array( $health ) ) {
			return;
		}
		?>
		<?php /* translators: %s: health-check status. */ ?>
		<h3><?php echo esc_html( sprintf( __( 'Latest result: %s', 'ran-turnstile-for-jetpack-forms' ), self::get_status_label( (string) $health['overall'] ) ) ); ?></h3>
		<table class="widefat striped">
			<thead><tr><th scope="col"><?php esc_html_e( 'Check', 'ran-turnstile-for-jetpack-forms' ); ?></th><th scope="col"><?php esc_html_e( 'Status', 'ran-turnstile-for-jetpack-forms' ); ?></th><th scope="col"><?php esc_html_e( 'Detail', 'ran-turnstile-for-jetpack-forms' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $health['checks'] as $check ) : ?>
				<tr>
					<td><?php echo esc_html( $check['label'] ); ?></td>
					<td><strong class="<?php echo esc_attr( 'ran-turnstile-status-' . sanitize_html_class( $check['status'] ) ); ?>"><?php echo esc_html( self::get_status_label( $check['status'] ) ); ?></strong></td>
					<td><?php echo esc_html( $check['message'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
