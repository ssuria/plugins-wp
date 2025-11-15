/**
 * Simple Math CAPTCHA - Frontend JavaScript
 *
 * @package SimpleMathCaptcha
 */

(function($) {
	'use strict';

	/**
	 * Initialize CAPTCHA functionality.
	 */
	var SimpleMathCaptcha = {

		/**
		 * Initialize.
		 */
		init: function() {
			this.validateInput();
			this.enhanceAccessibility();
			this.preventAutocomplete();
		},

		/**
		 * Validate CAPTCHA input (only allow numbers and minus sign).
		 */
		validateInput: function() {
			$(document).on('keypress', '.smc-captcha-input', function(e) {
				// Allow: backspace, delete, tab, escape, enter
				if ($.inArray(e.keyCode, [46, 8, 9, 27, 13]) !== -1 ||
					// Allow: Ctrl+A, Ctrl+C, Ctrl+V, Ctrl+X
					(e.keyCode === 65 && e.ctrlKey === true) ||
					(e.keyCode === 67 && e.ctrlKey === true) ||
					(e.keyCode === 86 && e.ctrlKey === true) ||
					(e.keyCode === 88 && e.ctrlKey === true) ||
					// Allow: home, end, left, right
					(e.keyCode >= 35 && e.keyCode <= 39)) {
					return;
				}

				// Allow minus sign only at the beginning
				if (e.which === 45 && this.value.length === 0) {
					return;
				}

				// Ensure that it is a number and stop the keypress
				if ((e.which < 48 || e.which > 57)) {
					e.preventDefault();
				}
			});

			// Paste validation
			$(document).on('paste', '.smc-captcha-input', function(e) {
				var pastedData = e.originalEvent.clipboardData.getData('text');

				// Check if pasted data is a valid number
				if (!/^-?\d+$/.test(pastedData)) {
					e.preventDefault();
				}
			});
		},

		/**
		 * Enhance accessibility.
		 */
		enhanceAccessibility: function() {
			// Add ARIA labels
			$('.smc-captcha-input').each(function() {
				var $input = $(this);
				var $question = $input.closest('.smc-captcha-field').find('.smc-captcha-question');

				if ($question.length) {
					var questionText = $question.text().trim();
					$input.attr('aria-label', questionText);
				}
			});

			// Add live region for errors
			if ($('.smc-captcha-field').length && !$('#smc-captcha-error-region').length) {
				$('body').append('<div id="smc-captcha-error-region" class="screen-reader-text" role="alert" aria-live="polite"></div>');
			}
		},

		/**
		 * Prevent autocomplete on CAPTCHA fields.
		 */
		preventAutocomplete: function() {
			$('.smc-captcha-input').attr('autocomplete', 'off');
		},

		/**
		 * Display error message in accessible way.
		 *
		 * @param {string} message Error message.
		 */
		showError: function(message) {
			$('#smc-captcha-error-region').text(message);
		},

		/**
		 * Clear error message.
		 */
		clearError: function() {
			$('#smc-captcha-error-region').text('');
		}
	};

	/**
	 * Form submission validation.
	 */
	var FormValidation = {

		/**
		 * Initialize.
		 */
		init: function() {
			this.loginForm();
			this.commentForm();
			this.woocommerceForm();
			this.formidableForm();
		},

		/**
		 * Login form validation.
		 */
		loginForm: function() {
			$('#loginform').on('submit', function(e) {
				var $captchaInput = $(this).find('.smc-captcha-input');

				if ($captchaInput.length) {
					var value = $captchaInput.val().trim();

					if (value === '') {
						e.preventDefault();
						$captchaInput.addClass('error').focus();
						SimpleMathCaptcha.showError(smcData.requiredText || 'This field is required.');
						return false;
					}

					$captchaInput.removeClass('error');
					SimpleMathCaptcha.clearError();
				}
			});
		},

		/**
		 * Comment form validation.
		 */
		commentForm: function() {
			$('#commentform').on('submit', function(e) {
				var $captchaInput = $(this).find('.smc-captcha-input');

				if ($captchaInput.length) {
					var value = $captchaInput.val().trim();

					if (value === '') {
						e.preventDefault();
						$captchaInput.addClass('error').focus();
						SimpleMathCaptcha.showError(smcData.requiredText || 'This field is required.');

						// Scroll to CAPTCHA field
						$('html, body').animate({
							scrollTop: $captchaInput.offset().top - 100
						}, 500);

						return false;
					}

					$captchaInput.removeClass('error');
					SimpleMathCaptcha.clearError();
				}
			});
		},

		/**
		 * WooCommerce form validation.
		 */
		woocommerceForm: function() {
			// WooCommerce review form (uses comment form)
			$('.woocommerce-review-link, .woocommerce-Reviews-title').on('click', function() {
				// Ensure accessibility is enhanced when review form becomes visible
				setTimeout(function() {
					SimpleMathCaptcha.enhanceAccessibility();
				}, 300);
			});
		},

		/**
		 * Formidable Forms validation.
		 */
		formidableForm: function() {
			$('.frm-show-form').on('submit', function(e) {
				var $captchaInput = $(this).find('.smc-captcha-input');

				if ($captchaInput.length) {
					var value = $captchaInput.val().trim();

					if (value === '') {
						e.preventDefault();
						$captchaInput.addClass('error').focus();
						SimpleMathCaptcha.showError(smcData.requiredText || 'This field is required.');
						return false;
					}

					$captchaInput.removeClass('error');
					SimpleMathCaptcha.clearError();
				}
			});
		}
	};

	/**
	 * Document ready.
	 */
	$(document).ready(function() {
		SimpleMathCaptcha.init();
		FormValidation.init();
	});

	/**
	 * Handle AJAX form submissions (for themes that use AJAX).
	 */
	$(document).on('DOMContentLoaded', function() {
		// Re-initialize after AJAX content load
		$(document).ajaxComplete(function() {
			if ($('.smc-captcha-field').length) {
				SimpleMathCaptcha.enhanceAccessibility();
				SimpleMathCaptcha.preventAutocomplete();
			}
		});
	});

})(jQuery);
