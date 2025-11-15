<?php
/**
 * Core CAPTCHA functionality.
 *
 * @package SimpleMathCaptcha
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class SMC_Captcha_Core
 *
 * Handles the core CAPTCHA logic including generation, validation, and session management.
 */
class SMC_Captcha_Core {

	/**
	 * Session key for storing CAPTCHA data.
	 *
	 * @var string
	 */
	const SESSION_KEY = 'smc_captcha_data';

	/**
	 * Session key for attempt count.
	 *
	 * @var string
	 */
	const ATTEMPTS_KEY = 'smc_captcha_attempts';

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Nothing to initialize here for now.
	}

	/**
	 * Get plugin settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$defaults = array(
			'enable_login'       => '1',
			'enable_comments'    => '1',
			'enable_woocommerce' => '1',
			'enable_woo_reviews' => '1',
			'enable_formidable'  => '0',
			'question_text'      => __( 'Please solve this math problem:', 'simple-math-captcha' ),
			'error_message'      => __( 'Incorrect answer. Please try again.', 'simple-math-captcha' ),
			'operations'         => array( 'add', 'subtract', 'multiply' ),
			'difficulty'         => 'easy',
			'max_attempts'       => '3',
			'session_timeout'    => '300',
		);

		$settings = get_option( 'simple_math_captcha_settings', array() );
		return wp_parse_args( $settings, $defaults );
	}

	/**
	 * Get difficulty range based on settings.
	 *
	 * @return array
	 */
	private function get_difficulty_range() {
		$settings   = $this->get_settings();
		$difficulty = isset( $settings['difficulty'] ) ? $settings['difficulty'] : 'easy';

		$ranges = array(
			'easy'   => array( 1, 10 ),
			'medium' => array( 1, 20 ),
			'hard'   => array( 1, 50 ),
		);

		return isset( $ranges[ $difficulty ] ) ? $ranges[ $difficulty ] : $ranges['easy'];
	}

	/**
	 * Generate a random math question.
	 *
	 * @return array Array containing 'question' and 'answer'.
	 */
	public function generate_question() {
		$settings   = $this->get_settings();
		$operations = isset( $settings['operations'] ) && is_array( $settings['operations'] )
			? $settings['operations']
			: array( 'add', 'subtract', 'multiply' );

		// Get random operation.
		$operation = $operations[ array_rand( $operations ) ];

		// Get difficulty range.
		list( $min, $max ) = $this->get_difficulty_range();

		// Generate random numbers.
		$num1 = wp_rand( $min, $max );
		$num2 = wp_rand( $min, $max );

		// Calculate answer based on operation.
		$answer = 0;
		$symbol = '';

		switch ( $operation ) {
			case 'add':
				$answer = $num1 + $num2;
				$symbol = '+';
				break;

			case 'subtract':
				// Ensure result is positive.
				if ( $num1 < $num2 ) {
					$temp = $num1;
					$num1 = $num2;
					$num2 = $temp;
				}
				$answer = $num1 - $num2;
				$symbol = '-';
				break;

			case 'multiply':
				// Use smaller numbers for multiplication.
				$num1   = wp_rand( $min, min( 10, $max ) );
				$num2   = wp_rand( $min, min( 10, $max ) );
				$answer = $num1 * $num2;
				$symbol = '×';
				break;
		}

		$question = sprintf( '%d %s %d = ?', $num1, $symbol, $num2 );

		return array(
			'question' => $question,
			'answer'   => $answer,
		);
	}

	/**
	 * Store CAPTCHA data in session.
	 *
	 * @param array $data CAPTCHA data to store.
	 */
	public function store_captcha( $data ) {
		if ( ! isset( $_SESSION ) ) {
			return;
		}

		$_SESSION[ self::SESSION_KEY ] = array(
			'answer'    => $data['answer'],
			'timestamp' => time(),
		);

		// Reset attempts.
		$_SESSION[ self::ATTEMPTS_KEY ] = 0;
	}

	/**
	 * Get stored CAPTCHA data.
	 *
	 * @return array|null
	 */
	public function get_captcha_data() {
		if ( ! isset( $_SESSION[ self::SESSION_KEY ] ) ) {
			return null;
		}

		$data = $_SESSION[ self::SESSION_KEY ];

		// Check if expired.
		$settings = $this->get_settings();
		$timeout  = isset( $settings['session_timeout'] ) ? intval( $settings['session_timeout'] ) : 300;

		if ( ( time() - $data['timestamp'] ) > $timeout ) {
			$this->clear_captcha();
			return null;
		}

		return $data;
	}

	/**
	 * Clear CAPTCHA data from session.
	 */
	public function clear_captcha() {
		if ( isset( $_SESSION[ self::SESSION_KEY ] ) ) {
			unset( $_SESSION[ self::SESSION_KEY ] );
		}
		if ( isset( $_SESSION[ self::ATTEMPTS_KEY ] ) ) {
			unset( $_SESSION[ self::ATTEMPTS_KEY ] );
		}
	}

	/**
	 * Get current attempt count.
	 *
	 * @return int
	 */
	public function get_attempts() {
		return isset( $_SESSION[ self::ATTEMPTS_KEY ] ) ? intval( $_SESSION[ self::ATTEMPTS_KEY ] ) : 0;
	}

	/**
	 * Increment attempt count.
	 */
	public function increment_attempts() {
		if ( ! isset( $_SESSION ) ) {
			return;
		}

		$attempts = $this->get_attempts();
		$_SESSION[ self::ATTEMPTS_KEY ] = $attempts + 1;
	}

	/**
	 * Check if max attempts exceeded.
	 *
	 * @return bool
	 */
	public function is_max_attempts_exceeded() {
		$settings     = $this->get_settings();
		$max_attempts = isset( $settings['max_attempts'] ) ? intval( $settings['max_attempts'] ) : 3;
		$attempts     = $this->get_attempts();

		return $attempts >= $max_attempts;
	}

	/**
	 * Validate CAPTCHA answer.
	 *
	 * @param string $user_answer User's answer.
	 * @param string $context     Context for logging (optional).
	 * @return bool|WP_Error True if valid, WP_Error if invalid.
	 */
	public function validate_captcha( $user_answer, $context = '' ) {
		$settings = $this->get_settings();

		// Check if max attempts exceeded.
		if ( $this->is_max_attempts_exceeded() ) {
			$this->clear_captcha();
			return new WP_Error(
				'smc_max_attempts',
				__( 'Maximum attempts exceeded. Please refresh the page and try again.', 'simple-math-captcha' )
			);
		}

		// Get stored CAPTCHA data.
		$captcha_data = $this->get_captcha_data();

		if ( ! $captcha_data ) {
			return new WP_Error(
				'smc_session_expired',
				__( 'CAPTCHA session expired. Please refresh the page and try again.', 'simple-math-captcha' )
			);
		}

		// Sanitize user answer.
		$user_answer = trim( sanitize_text_field( $user_answer ) );

		// Validate answer.
		if ( empty( $user_answer ) ) {
			$this->increment_attempts();
			return new WP_Error(
				'smc_empty_answer',
				__( 'Please provide an answer to the math problem.', 'simple-math-captcha' )
			);
		}

		// Check if answer is correct.
		if ( intval( $user_answer ) !== intval( $captcha_data['answer'] ) ) {
			$this->increment_attempts();

			$error_message = isset( $settings['error_message'] )
				? $settings['error_message']
				: __( 'Incorrect answer. Please try again.', 'simple-math-captcha' );

			return new WP_Error( 'smc_incorrect_answer', $error_message );
		}

		// Valid answer - clear CAPTCHA data.
		$this->clear_captcha();

		return true;
	}

	/**
	 * Render CAPTCHA field.
	 *
	 * @param string $field_name Field name attribute.
	 * @param bool   $echo       Whether to echo or return the output.
	 * @return string|void
	 */
	public function render_captcha_field( $field_name = 'smc_captcha_answer', $echo = true ) {
		$settings = $this->get_settings();

		// Generate new question.
		$question_data = $this->generate_question();
		$this->store_captcha( $question_data );

		$question_text = isset( $settings['question_text'] )
			? $settings['question_text']
			: __( 'Please solve this math problem:', 'simple-math-captcha' );

		ob_start();
		?>
		<div class="smc-captcha-field">
			<label for="<?php echo esc_attr( $field_name ); ?>" class="smc-captcha-label">
				<?php echo esc_html( $question_text ); ?>
			</label>
			<p class="smc-captcha-question">
				<strong><?php echo esc_html( $question_data['question'] ); ?></strong>
			</p>
			<p class="smc-captcha-input-wrap">
				<input
					type="text"
					name="<?php echo esc_attr( $field_name ); ?>"
					id="<?php echo esc_attr( $field_name ); ?>"
					class="smc-captcha-input"
					required="required"
					aria-required="true"
					autocomplete="off"
					inputmode="numeric"
					pattern="[0-9-]*"
					placeholder="<?php esc_attr_e( 'Your answer', 'simple-math-captcha' ); ?>"
				/>
			</p>
			<?php wp_nonce_field( 'smc_captcha_nonce', 'smc_captcha_nonce_field' ); ?>
		</div>
		<?php
		$output = ob_get_clean();

		if ( $echo ) {
			echo $output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} else {
			return $output;
		}
	}

	/**
	 * Verify nonce.
	 *
	 * @param string $nonce_field Nonce field name.
	 * @param string $nonce_action Nonce action.
	 * @return bool
	 */
	public function verify_nonce( $nonce_field = 'smc_captcha_nonce_field', $nonce_action = 'smc_captcha_nonce' ) {
		if ( ! isset( $_POST[ $nonce_field ] ) ) {
			return false;
		}

		return wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ $nonce_field ] ) ), $nonce_action );
	}
}
