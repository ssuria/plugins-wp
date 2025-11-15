<?php
/**
 * WooCommerce integration.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SMC_Captcha_WooCommerce
 *
 * Handles CAPTCHA integration for WooCommerce product comments and reviews.
 */
class SMC_Captcha_WooCommerce {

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
		// Check if WooCommerce is active.
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		$this->core     = new SMC_Captcha_Core();
		$this->settings = $this->core->get_settings();

		$this->init_hooks();
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool
	 */
	private function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		// Product comments/reviews - WooCommerce uses the same comment system.
		if ( isset( $this->settings['enable_woocommerce'] ) && '1' === $this->settings['enable_woocommerce'] ) {
			add_action( 'comment_form_after_fields', array( $this, 'display_product_captcha' ), 5 );
			add_action( 'comment_form_logged_in_after', array( $this, 'display_product_captcha' ), 5 );
		}

		// Additional reviews hook if enabled.
		if ( isset( $this->settings['enable_woo_reviews'] ) && '1' === $this->settings['enable_woo_reviews'] ) {
			add_action( 'woocommerce_product_review_comment_form_args', array( $this, 'modify_review_form' ) );
		}

		// Validation for both.
		if (
			( isset( $this->settings['enable_woocommerce'] ) && '1' === $this->settings['enable_woocommerce'] ) ||
			( isset( $this->settings['enable_woo_reviews'] ) && '1' === $this->settings['enable_woo_reviews'] )
		) {
			add_filter( 'preprocess_comment', array( $this, 'validate_product_captcha' ), 5 );
		}
	}

	/**
	 * Display CAPTCHA on product comment/review form.
	 */
	public function display_product_captcha() {
		// Only show on product pages.
		if ( ! is_product() ) {
			return;
		}

		// Skip for logged-in users with moderate permissions.
		if ( current_user_can( 'moderate_comments' ) ) {
			return;
		}

		// Check if we've already displayed the captcha (prevent duplicates).
		static $displayed = false;
		if ( $displayed ) {
			return;
		}
		$displayed = true;

		echo '<div class="smc-woocommerce-captcha">';
		$this->core->render_captcha_field( 'smc_woo_answer', true );
		echo '</div>';
	}

	/**
	 * Modify review form arguments to include CAPTCHA.
	 *
	 * @param array $args Comment form arguments.
	 * @return array
	 */
	public function modify_review_form( $args ) {
		// Skip for logged-in users with moderate permissions.
		if ( current_user_can( 'moderate_comments' ) ) {
			return $args;
		}

		// Add CAPTCHA before submit button.
		if ( isset( $args['comment_field'] ) ) {
			$captcha_html          = '<div class="smc-woocommerce-review-captcha">';
			$captcha_html         .= $this->core->render_captcha_field( 'smc_woo_answer', false );
			$captcha_html         .= '</div>';
			$args['comment_field'] = $args['comment_field'] . $captcha_html;
		}

		return $args;
	}

	/**
	 * Validate CAPTCHA on product comment/review submission.
	 *
	 * @param array $commentdata Comment data.
	 * @return array
	 */
	public function validate_product_captcha( $commentdata ) {
		// Only validate on product pages or for product reviews.
		$post_id = isset( $commentdata['comment_post_ID'] ) ? intval( $commentdata['comment_post_ID'] ) : 0;

		if ( $post_id > 0 ) {
			$post_type = get_post_type( $post_id );
			if ( 'product' !== $post_type ) {
				return $commentdata;
			}
		}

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
			wc_add_notice(
				__( 'Security verification failed. Please try again.', 'simple-math-captcha' ),
				'error'
			);
			wp_safe_redirect( wp_get_referer() );
			exit;
		}

		// Get user answer.
		$user_answer = isset( $_POST['smc_woo_answer'] ) ? sanitize_text_field( wp_unslash( $_POST['smc_woo_answer'] ) ) : '';

		// Validate CAPTCHA.
		$validation = $this->core->validate_captcha( $user_answer, 'woocommerce' );

		if ( is_wp_error( $validation ) ) {
			// Use WooCommerce notice system if available.
			if ( function_exists( 'wc_add_notice' ) ) {
				wc_add_notice( $validation->get_error_message(), 'error' );
				wp_safe_redirect( wp_get_referer() );
				exit;
			} else {
				// Fallback to wp_die.
				wp_die(
					esc_html( $validation->get_error_message() ),
					esc_html__( 'Review Error', 'simple-math-captcha' ),
					array( 'back_link' => true )
				);
			}
		}

		return $commentdata;
	}
}
