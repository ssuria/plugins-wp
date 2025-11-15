<?php
/**
 * Login form integration.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SMC_Captcha_Login
 *
 * Handles CAPTCHA integration for WordPress login form.
 */
class SMC_Captcha_Login {

	/**
	 * Core instance.
	 *
	 * @var SMC_Captcha_Core
	 */
	private $core;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->core = new SMC_Captcha_Core();

		// Check if login CAPTCHA is enabled.
		$settings = $this->core->get_settings();
		if ( isset( $settings['enable_login'] ) && '1' === $settings['enable_login'] ) {
			$this->init_hooks();
		}
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'login_form', array( $this, 'display_captcha' ) );
		add_filter( 'authenticate', array( $this, 'validate_captcha' ), 30, 3 );
	}

	/**
	 * Display CAPTCHA on login form.
	 */
	public function display_captcha() {
		// Don't display on logout.
		if ( isset( $_GET['action'] ) && 'logout' === $_GET['action'] ) {
			return;
		}

		echo '<div class="smc-login-captcha">';
		$this->core->render_captcha_field( 'smc_login_answer', true );
		echo '</div>';
	}

	/**
	 * Validate CAPTCHA on login.
	 *
	 * @param WP_User|WP_Error|null $user     User object or error.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error
	 */
	public function validate_captcha( $user, $username, $password ) {
		// Skip validation if already an error or if credentials are empty.
		if ( is_wp_error( $user ) || empty( $username ) || empty( $password ) ) {
			return $user;
		}

		// Skip validation for XMLRPC and REST requests.
		if ( defined( 'XMLRPC_REQUEST' ) || defined( 'REST_REQUEST' ) ) {
			return $user;
		}

		// Verify nonce.
		if ( ! $this->core->verify_nonce() ) {
			return new WP_Error(
				'smc_nonce_failed',
				__( '<strong>Error:</strong> Security verification failed. Please try again.', 'simple-math-captcha' )
			);
		}

		// Get user answer.
		$user_answer = isset( $_POST['smc_login_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['smc_login_answer'] ) ) : '';

		// Validate CAPTCHA.
		$validation = $this->core->validate_captcha( $user_answer, 'login' );

		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		return $user;
	}
}
