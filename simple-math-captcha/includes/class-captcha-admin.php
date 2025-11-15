<?php
/**
 * Admin settings and configuration.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SMC_Captcha_Admin
 *
 * Handles admin panel, settings page, and plugin configuration.
 */
class SMC_Captcha_Admin {

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'simple-math-captcha-settings';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . SMC_PLUGIN_BASENAME, array( $this, 'add_action_links' ) );

		// Network admin for multisite.
		if ( is_multisite() ) {
			add_action( 'network_admin_menu', array( $this, 'add_network_admin_menu' ) );
		}
	}

	/**
	 * Add admin menu.
	 */
	public function add_admin_menu() {
		add_options_page(
			__( 'Simple Math CAPTCHA Settings', 'simple-math-captcha' ),
			__( 'Math CAPTCHA', 'simple-math-captcha' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Add network admin menu for multisite.
	 */
	public function add_network_admin_menu() {
		add_submenu_page(
			'settings.php',
			__( 'Simple Math CAPTCHA Settings', 'simple-math-captcha' ),
			__( 'Math CAPTCHA', 'simple-math-captcha' ),
			'manage_network_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings.
	 */
	public function register_settings() {
		register_setting(
			'simple_math_captcha_settings',
			'simple_math_captcha_settings',
			array( $this, 'sanitize_settings' )
		);

		// General Settings Section.
		add_settings_section(
			'smc_general_section',
			__( 'General Settings', 'simple-math-captcha' ),
			array( $this, 'render_general_section' ),
			self::PAGE_SLUG
		);

		// Enable/Disable Locations.
		add_settings_section(
			'smc_locations_section',
			__( 'Enable CAPTCHA Locations', 'simple-math-captcha' ),
			array( $this, 'render_locations_section' ),
			self::PAGE_SLUG
		);

		// CAPTCHA Configuration.
		add_settings_section(
			'smc_config_section',
			__( 'CAPTCHA Configuration', 'simple-math-captcha' ),
			array( $this, 'render_config_section' ),
			self::PAGE_SLUG
		);

		// Security Settings.
		add_settings_section(
			'smc_security_section',
			__( 'Security Settings', 'simple-math-captcha' ),
			array( $this, 'render_security_section' ),
			self::PAGE_SLUG
		);

		// Add fields.
		$this->add_settings_fields();
	}

	/**
	 * Add settings fields.
	 */
	private function add_settings_fields() {
		// Location fields.
		add_settings_field(
			'enable_login',
			__( 'Login Form', 'simple-math-captcha' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'smc_locations_section',
			array(
				'name'  => 'enable_login',
				'label' => __( 'Enable CAPTCHA on WordPress login form', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'enable_comments',
			__( 'Post Comments', 'simple-math-captcha' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'smc_locations_section',
			array(
				'name'  => 'enable_comments',
				'label' => __( 'Enable CAPTCHA on post comment forms', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'enable_woocommerce',
			__( 'WooCommerce Product Comments', 'simple-math-captcha' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'smc_locations_section',
			array(
				'name'        => 'enable_woocommerce',
				'label'       => __( 'Enable CAPTCHA on WooCommerce product comment forms', 'simple-math-captcha' ),
				'description' => __( 'Requires WooCommerce plugin to be active', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'enable_woo_reviews',
			__( 'WooCommerce Reviews', 'simple-math-captcha' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'smc_locations_section',
			array(
				'name'        => 'enable_woo_reviews',
				'label'       => __( 'Enable CAPTCHA on WooCommerce product reviews', 'simple-math-captcha' ),
				'description' => __( 'Requires WooCommerce plugin to be active', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'enable_formidable',
			__( 'Formidable Forms', 'simple-math-captcha' ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'smc_locations_section',
			array(
				'name'        => 'enable_formidable',
				'label'       => __( 'Enable CAPTCHA on Formidable Forms', 'simple-math-captcha' ),
				'description' => __( 'Requires Formidable Forms plugin to be active', 'simple-math-captcha' ),
			)
		);

		// Configuration fields.
		add_settings_field(
			'question_text',
			__( 'Question Text', 'simple-math-captcha' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG,
			'smc_config_section',
			array(
				'name'        => 'question_text',
				'placeholder' => __( 'Please solve this math problem:', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'error_message',
			__( 'Error Message', 'simple-math-captcha' ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG,
			'smc_config_section',
			array(
				'name'        => 'error_message',
				'placeholder' => __( 'Incorrect answer. Please try again.', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'operations',
			__( 'Math Operations', 'simple-math-captcha' ),
			array( $this, 'render_operations_field' ),
			self::PAGE_SLUG,
			'smc_config_section',
			array()
		);

		add_settings_field(
			'difficulty',
			__( 'Difficulty Level', 'simple-math-captcha' ),
			array( $this, 'render_difficulty_field' ),
			self::PAGE_SLUG,
			'smc_config_section',
			array()
		);

		// Security fields.
		add_settings_field(
			'max_attempts',
			__( 'Maximum Attempts', 'simple-math-captcha' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'smc_security_section',
			array(
				'name'        => 'max_attempts',
				'min'         => '1',
				'max'         => '10',
				'default'     => '3',
				'description' => __( 'Maximum number of failed attempts before blocking (1-10)', 'simple-math-captcha' ),
			)
		);

		add_settings_field(
			'session_timeout',
			__( 'Session Timeout', 'simple-math-captcha' ),
			array( $this, 'render_number_field' ),
			self::PAGE_SLUG,
			'smc_security_section',
			array(
				'name'        => 'session_timeout',
				'min'         => '60',
				'max'         => '3600',
				'default'     => '300',
				'description' => __( 'CAPTCHA session timeout in seconds (60-3600)', 'simple-math-captcha' ),
			)
		);
	}

	/**
	 * Render section descriptions.
	 */
	public function render_general_section() {
		echo '<p>' . esc_html__( 'Configure the general settings for Simple Math CAPTCHA.', 'simple-math-captcha' ) . '</p>';
	}

	public function render_locations_section() {
		echo '<p>' . esc_html__( 'Select where you want to display the math CAPTCHA.', 'simple-math-captcha' ) . '</p>';
	}

	public function render_config_section() {
		echo '<p>' . esc_html__( 'Customize the CAPTCHA appearance and behavior.', 'simple-math-captcha' ) . '</p>';
	}

	public function render_security_section() {
		echo '<p>' . esc_html__( 'Configure security settings to prevent brute force attacks.', 'simple-math-captcha' ) . '</p>';
	}

	/**
	 * Render checkbox field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_checkbox_field( $args ) {
		$settings = get_option( 'simple_math_captcha_settings', array() );
		$value    = isset( $settings[ $args['name'] ] ) ? $settings[ $args['name'] ] : '0';
		$checked  = ( '1' === $value ) ? 'checked' : '';
		?>
		<label>
			<input
				type="checkbox"
				name="simple_math_captcha_settings[<?php echo esc_attr( $args['name'] ); ?>]"
				value="1"
				<?php echo esc_attr( $checked ); ?>
			/>
			<?php echo esc_html( $args['label'] ); ?>
		</label>
		<?php if ( isset( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render text field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_text_field( $args ) {
		$settings    = get_option( 'simple_math_captcha_settings', array() );
		$value       = isset( $settings[ $args['name'] ] ) ? $settings[ $args['name'] ] : '';
		$placeholder = isset( $args['placeholder'] ) ? $args['placeholder'] : '';
		?>
		<input
			type="text"
			name="simple_math_captcha_settings[<?php echo esc_attr( $args['name'] ); ?>]"
			value="<?php echo esc_attr( $value ); ?>"
			placeholder="<?php echo esc_attr( $placeholder ); ?>"
			class="regular-text"
		/>
		<?php if ( isset( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render number field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_number_field( $args ) {
		$settings = get_option( 'simple_math_captcha_settings', array() );
		$value    = isset( $settings[ $args['name'] ] ) ? $settings[ $args['name'] ] : $args['default'];
		?>
		<input
			type="number"
			name="simple_math_captcha_settings[<?php echo esc_attr( $args['name'] ); ?>]"
			value="<?php echo esc_attr( $value ); ?>"
			min="<?php echo esc_attr( $args['min'] ); ?>"
			max="<?php echo esc_attr( $args['max'] ); ?>"
			class="small-text"
		/>
		<?php if ( isset( $args['description'] ) ) : ?>
			<p class="description"><?php echo esc_html( $args['description'] ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Render operations field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_operations_field( $args ) {
		$settings   = get_option( 'simple_math_captcha_settings', array() );
		$operations = isset( $settings['operations'] ) && is_array( $settings['operations'] )
			? $settings['operations']
			: array( 'add', 'subtract', 'multiply' );

		$available_operations = array(
			'add'      => __( 'Addition (+)', 'simple-math-captcha' ),
			'subtract' => __( 'Subtraction (-)', 'simple-math-captcha' ),
			'multiply' => __( 'Multiplication (×)', 'simple-math-captcha' ),
		);

		foreach ( $available_operations as $key => $label ) {
			$checked = in_array( $key, $operations, true ) ? 'checked' : '';
			?>
			<label style="display: block; margin-bottom: 5px;">
				<input
					type="checkbox"
					name="simple_math_captcha_settings[operations][]"
					value="<?php echo esc_attr( $key ); ?>"
					<?php echo esc_attr( $checked ); ?>
				/>
				<?php echo esc_html( $label ); ?>
			</label>
			<?php
		}
		?>
		<p class="description"><?php esc_html_e( 'Select at least one operation type', 'simple-math-captcha' ); ?></p>
		<?php
	}

	/**
	 * Render difficulty field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_difficulty_field( $args ) {
		$settings   = get_option( 'simple_math_captcha_settings', array() );
		$difficulty = isset( $settings['difficulty'] ) ? $settings['difficulty'] : 'easy';

		$levels = array(
			'easy'   => __( 'Easy (1-10)', 'simple-math-captcha' ),
			'medium' => __( 'Medium (1-20)', 'simple-math-captcha' ),
			'hard'   => __( 'Hard (1-50)', 'simple-math-captcha' ),
		);
		?>
		<select name="simple_math_captcha_settings[difficulty]">
			<?php foreach ( $levels as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $difficulty, $key ); ?>>
					<?php echo esc_html( $label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Select the difficulty level for math problems', 'simple-math-captcha' ); ?></p>
		<?php
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Input settings.
	 * @return array Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		// Checkboxes.
		$checkboxes = array( 'enable_login', 'enable_comments', 'enable_woocommerce', 'enable_woo_reviews', 'enable_formidable' );
		foreach ( $checkboxes as $checkbox ) {
			$sanitized[ $checkbox ] = isset( $input[ $checkbox ] ) ? '1' : '0';
		}

		// Text fields.
		if ( isset( $input['question_text'] ) ) {
			$sanitized['question_text'] = sanitize_text_field( $input['question_text'] );
		}

		if ( isset( $input['error_message'] ) ) {
			$sanitized['error_message'] = sanitize_text_field( $input['error_message'] );
		}

		// Operations.
		if ( isset( $input['operations'] ) && is_array( $input['operations'] ) ) {
			$sanitized['operations'] = array_map( 'sanitize_text_field', $input['operations'] );
		} else {
			// Default to all operations if none selected.
			$sanitized['operations'] = array( 'add', 'subtract', 'multiply' );
		}

		// Difficulty.
		if ( isset( $input['difficulty'] ) && in_array( $input['difficulty'], array( 'easy', 'medium', 'hard' ), true ) ) {
			$sanitized['difficulty'] = $input['difficulty'];
		}

		// Numbers.
		if ( isset( $input['max_attempts'] ) ) {
			$sanitized['max_attempts'] = max( 1, min( 10, intval( $input['max_attempts'] ) ) );
		}

		if ( isset( $input['session_timeout'] ) ) {
			$sanitized['session_timeout'] = max( 60, min( 3600, intval( $input['session_timeout'] ) ) );
		}

		return $sanitized;
	}

	/**
	 * Render settings page.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'manage_network_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<form method="post" action="options.php">
				<?php
				settings_fields( 'simple_math_captcha_settings' );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>

			<div class="smc-admin-info">
				<h2><?php esc_html_e( 'About Simple Math CAPTCHA', 'simple-math-captcha' ); ?></h2>
				<p>
					<?php
					echo esc_html__(
						'Simple Math CAPTCHA provides a lightweight, privacy-friendly alternative to external CAPTCHA services.
						It generates simple math problems that are easy for humans to solve but effective at blocking automated spam.',
						'simple-math-captcha'
					);
					?>
				</p>
				<p>
					<strong><?php esc_html_e( 'Version:', 'simple-math-captcha' ); ?></strong> <?php echo esc_html( SMC_VERSION ); ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook && 'settings_page_' . self::PAGE_SLUG . '-network' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'simple-math-captcha-admin',
			SMC_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SMC_VERSION
		);
	}

	/**
	 * Add plugin action links.
	 *
	 * @param array $links Existing links.
	 * @return array Modified links.
	 */
	public function add_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'options-general.php?page=' . self::PAGE_SLUG ),
			__( 'Settings', 'simple-math-captcha' )
		);

		array_unshift( $links, $settings_link );
		return $links;
	}
}
