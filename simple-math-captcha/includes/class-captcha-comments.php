<?php
/**
 * Comments form integration.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SMC_Captcha_Comments
 *
 * Handles CAPTCHA integration for WordPress comments.
 */
class SMC_Captcha_Comments {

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

		// Check if comments CAPTCHA is enabled.
		$settings = $this->core->get_settings();
		if ( isset( $settings['enable_comments'] ) && '1' === $settings['enable_comments'] ) {
			$this->init_hooks();
		}
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'comment_form_after_fields', array( $this, 'display_captcha' ) );
		add_action( 'comment_form_logged_in_after', array( $this, 'display_captcha' ) );
		add_filter( 'preprocess_comment', array( $this, 'validate_captcha' ) );
	}

	/**
	 * Display CAPTCHA on comment form.
	 */
	public function display_captcha() {
		// Skip for logged-in users if admin.
		if ( current_user_can( 'moderate_comments' ) ) {
			return;
		}

		echo '<div class="smc-comment-captcha">';
		$this->core->render_captcha_field( 'smc_comment_answer', true );
		echo '</div>';
	}

	/**
	 * Validate CAPTCHA on comment submission.
	 *
	 * @param array $commentdata Comment data.
	 * @return array
	 */
	public function validate_captcha( $commentdata ) {
		// Skip for logged-in admins.
		if ( current_user_can( 'moderate_comments' ) ) {
			return $commentdata;
		}

		// Skip for trackbacks and pingbacks.
		if ( isset( $commentdata['comment_type'] ) && in_array( $commentdata['comment_type'], array( 'trackback', 'pingback' ), true ) ) {
			return $commentdata;
		}

		// Skip for REST API requests.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return $commentdata;
		}

		// Verify nonce.
		if ( ! $this->core->verify_nonce() ) {
			wp_die(
				esc_html__( 'Security verification failed. Please go back and try again.', 'simple-math-captcha' ),
				esc_html__( 'Comment Error', 'simple-math-captcha' ),
				array( 'back_link' => true )
			);
		}

		// Get user answer.
		$user_answer = isset( $_POST['smc_comment_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['smc_comment_answer'] ) ) : '';

		// Validate CAPTCHA.
		$validation = $this->core->validate_captcha( $user_answer, 'comment' );

		if ( is_wp_error( $validation ) ) {
			wp_die(
				esc_html( $validation->get_error_message() ),
				esc_html__( 'Comment Error', 'simple-math-captcha' ),
				array( 'back_link' => true )
			);
		}

		return $commentdata;
	}
}
