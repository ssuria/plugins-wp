<?php
/**
 * Formidable Forms integration.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SMC_Captcha_Formidable
 *
 * Handles CAPTCHA integration for Formidable Forms.
 * Note: Formidable Forms free version does not include a native CAPTCHA that doesn't use Google reCAPTCHA,
 * so this integration adds a custom field to all forms when enabled.
 */
class SMC_Captcha_Formidable {

	/**
	 * Core instance.
	 *
	 * @var SMC_Captcha_Core
	 */
	private $core;

	/**
	 * Settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Check if Formidable Forms is active.
		if ( ! $this->is_formidable_active() ) {
			return;
		}

		$this->core     = new SMC_Captcha_Core();
		$this->settings = $this->core->get_settings();

		// Check if Formidable CAPTCHA is enabled.
		if ( isset( $this->settings['enable_formidable'] ) && '1' === $this->settings['enable_formidable'] ) {
			$this->init_hooks();
		}
	}

	/**
	 * Check if Formidable Forms is active.
	 *
	 * @return bool
	 */
	private function is_formidable_active() {
		return class_exists( 'FrmForm' ) || class_exists( 'FrmAppHelper' );
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		// Add CAPTCHA field to form.
		add_action( 'frm_entry_form', array( $this, 'display_captcha' ), 20, 1 );

		// Validate CAPTCHA on form submission.
		add_filter( 'frm_validate_entry', array( $this, 'validate_captcha' ), 10, 2 );
	}

	/**
	 * Display CAPTCHA on Formidable form.
	 *
	 * @param array $form Form object/array.
	 */
	public function display_captcha( $form ) {
		// Skip for logged-in admins if desired.
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="frm_form_field smc-formidable-captcha">';
		$this->core->render_captcha_field( 'smc_formidable_answer', true );
		echo '</div>';
	}

	/**
	 * Validate CAPTCHA on Formidable form submission.
	 *
	 * @param array $errors Existing errors.
	 * @param array $values Form values.
	 * @return array
	 */
	public function validate_captcha( $errors, $values ) {
		// Skip for logged-in admins.
		if ( current_user_can( 'manage_options' ) ) {
			return $errors;
		}

		// Verify nonce.
		if ( ! $this->core->verify_nonce() ) {
			$errors['smc_captcha'] = __( 'Security verification failed. Please try again.', 'simple-math-captcha' );
			return $errors;
		}

		// Get user answer.
		$user_answer = isset( $_POST['smc_formidable_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['smc_formidable_answer'] ) ) : '';

		// Validate CAPTCHA.
		$validation = $this->core->validate_captcha( $user_answer, 'formidable' );

		if ( is_wp_error( $validation ) ) {
			$errors['smc_captcha'] = $validation->get_error_message();
		}

		return $errors;
	}
}
