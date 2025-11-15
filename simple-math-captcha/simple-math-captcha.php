<?php
/**
 * Simple Math CAPTCHA
 *
 * @package     SimpleMathCaptcha
 * @author      Simple Math CAPTCHA Team
 * @copyright   2025 Simple Math CAPTCHA
 * @license     GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name: Simple Math CAPTCHA
 * Plugin URI:  https://github.com/simple-math-captcha/simple-math-captcha
 * Description: A simple math CAPTCHA system for WordPress login, comments, WooCommerce, and Formidable Forms without external dependencies.
 * Version:     1.0.0
 * Author:      Simple Math CAPTCHA Team
 * Author URI:  https://github.com/simple-math-captcha
 * Text Domain: simple-math-captcha
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * License:     GPL v2 or later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Network:     true
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'SMC_VERSION', '1.0.0' );
define( 'SMC_PLUGIN_FILE', __FILE__ );
define( 'SMC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SMC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SMC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class.
 */
class Simple_Math_Captcha {

	/**
	 * Single instance of the class.
	 *
	 * @var Simple_Math_Captcha
	 */
	private static $instance = null;

	/**
	 * Captcha core instance.
	 *
	 * @var SMC_Captcha_Core
	 */
	public $core;

	/**
	 * Captcha admin instance.
	 *
	 * @var SMC_Captcha_Admin
	 */
	public $admin;

	/**
	 * Captcha login instance.
	 *
	 * @var SMC_Captcha_Login
	 */
	public $login;

	/**
	 * Captcha comments instance.
	 *
	 * @var SMC_Captcha_Comments
	 */
	public $comments;

	/**
	 * Captcha WooCommerce instance.
	 *
	 * @var SMC_Captcha_WooCommerce
	 */
	public $woocommerce;

	/**
	 * Captcha Formidable instance.
	 *
	 * @var SMC_Captcha_Formidable
	 */
	public $formidable;

	/**
	 * Get single instance.
	 *
	 * @return Simple_Math_Captcha
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Include required files.
	 */
	private function includes() {
		require_once SMC_PLUGIN_DIR . 'includes/class-captcha-core.php';
		require_once SMC_PLUGIN_DIR . 'includes/class-captcha-admin.php';
		require_once SMC_PLUGIN_DIR . 'includes/class-captcha-login.php';
		require_once SMC_PLUGIN_DIR . 'includes/class-captcha-comments.php';
		require_once SMC_PLUGIN_DIR . 'includes/class-captcha-woocommerce.php';
		require_once SMC_PLUGIN_DIR . 'includes/class-captcha-formidable.php';
	}

	/**
	 * Initialize hooks.
	 */
	private function init_hooks() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_start_session' ), 1 );

		// Register activation and deactivation hooks.
		register_activation_hook( SMC_PLUGIN_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( SMC_PLUGIN_FILE, array( $this, 'deactivate' ) );
	}

	/**
	 * Initialize plugin components.
	 */
	public function init() {
		// Initialize core.
		$this->core = new SMC_Captcha_Core();

		// Initialize admin.
		if ( is_admin() ) {
			$this->admin = new SMC_Captcha_Admin();
		}

		// Initialize integrations based on settings.
		$this->login       = new SMC_Captcha_Login();
		$this->comments    = new SMC_Captcha_Comments();
		$this->woocommerce = new SMC_Captcha_WooCommerce();
		$this->formidable  = new SMC_Captcha_Formidable();

		// Enqueue assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Load plugin textdomain.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'simple-math-captcha',
			false,
			dirname( SMC_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Start session if needed.
	 */
	public function maybe_start_session() {
		if ( ! session_id() && ! headers_sent() ) {
			session_start();
		}
	}

	/**
	 * Enqueue frontend assets.
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style(
			'simple-math-captcha-frontend',
			SMC_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			SMC_VERSION
		);

		wp_enqueue_script(
			'simple-math-captcha-frontend',
			SMC_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			SMC_VERSION,
			true
		);

		wp_localize_script(
			'simple-math-captcha-frontend',
			'smcData',
			array(
				'requiredText' => __( 'This field is required.', 'simple-math-captcha' ),
			)
		);
	}

	/**
	 * Plugin activation.
	 */
	public function activate() {
		// Set default options.
		$default_options = array(
			'enable_login'           => '1',
			'enable_comments'        => '1',
			'enable_woocommerce'     => '1',
			'enable_woo_reviews'     => '1',
			'enable_formidable'      => '0',
			'question_text'          => __( 'Please solve this math problem:', 'simple-math-captcha' ),
			'error_message'          => __( 'Incorrect answer. Please try again.', 'simple-math-captcha' ),
			'operations'             => array( 'add', 'subtract', 'multiply' ),
			'difficulty'             => 'easy',
			'max_attempts'           => '3',
			'session_timeout'        => '300',
		);

		// Only add if not exists (multisite compatible).
		if ( is_multisite() ) {
			$sites = get_sites();
			foreach ( $sites as $site ) {
				switch_to_blog( $site->blog_id );
				if ( ! get_option( 'simple_math_captcha_settings' ) ) {
					add_option( 'simple_math_captcha_settings', $default_options );
				}
				restore_current_blog();
			}
		} else {
			if ( ! get_option( 'simple_math_captcha_settings' ) ) {
				add_option( 'simple_math_captcha_settings', $default_options );
			}
		}

		// Flush rewrite rules.
		flush_rewrite_rules();
	}

	/**
	 * Plugin deactivation.
	 */
	public function deactivate() {
		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}

/**
 * Get main plugin instance.
 *
 * @return Simple_Math_Captcha
 */
function simple_math_captcha() {
	return Simple_Math_Captcha::get_instance();
}

// Initialize the plugin.
simple_math_captcha();
