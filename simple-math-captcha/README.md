# Simple Math CAPTCHA

A lightweight, privacy-friendly WordPress plugin that implements a simple mathematical CAPTCHA system without external dependencies.

## Description

Simple Math CAPTCHA provides an effective spam prevention solution by adding simple math problems to various WordPress forms. Unlike external CAPTCHA services like Google reCAPTCHA, this plugin:

- **Privacy-friendly**: No data sent to external services
- **Lightweight**: Minimal performance impact
- **User-friendly**: Simple math problems (addition, subtraction, multiplication)
- **No dependencies**: Works completely standalone
- **Highly configurable**: Customize difficulty, messages, and locations
- **Multisite compatible**: Works seamlessly with WordPress networks

## Features

### Core Features
- Simple math questions (addition, subtraction, multiplication)
- Configurable difficulty levels (Easy: 1-10, Medium: 1-20, Hard: 1-50)
- Session-based answer storage with timeout
- Brute force protection with configurable attempt limits
- Clean, responsive design that adapts to any theme

### Integration Points
- **WordPress Login**: Protect login form from automated attacks
- **Post Comments**: Prevent comment spam
- **WooCommerce Product Comments**: Protect WooCommerce product discussions
- **WooCommerce Reviews**: Secure product review submissions
- **Formidable Forms**: Add CAPTCHA to Formidable form submissions

### Security Features
- Session timeout (configurable, default 5 minutes)
- Maximum attempt limits (configurable, default 3 attempts)
- Automatic question regeneration on failed attempts
- WordPress nonce verification
- Input sanitization and validation
- Brute force attack prevention

### Accessibility
- ARIA labels for screen readers
- Keyboard navigation support
- High contrast mode support
- RTL (Right-to-Left) language support
- Mobile-friendly interface

## Requirements

- **WordPress**: 6.0 or higher
- **PHP**: 8.0 or higher
- **WooCommerce** (optional): For WooCommerce integrations
- **Formidable Forms** (optional): For Formidable Forms integration

## Installation

### Manual Installation

1. Download the plugin files
2. Upload the `simple-math-captcha` folder to `/wp-content/plugins/`
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Go to **Settings > Math CAPTCHA** to configure the plugin

### Via WordPress Admin

1. Go to **Plugins > Add New**
2. Search for "Simple Math CAPTCHA"
3. Click **Install Now** and then **Activate**
4. Go to **Settings > Math CAPTCHA** to configure the plugin

### Multisite Installation

1. Upload and activate the plugin network-wide or on individual sites
2. Each site can have independent settings
3. Network admins can access settings via **Settings > Math CAPTCHA** in the Network Admin

## Configuration

### General Settings

Navigate to **Settings > Math CAPTCHA** in your WordPress admin panel.

#### Enable CAPTCHA Locations

Check the boxes to enable CAPTCHA on:
- WordPress login form
- Post comment forms
- WooCommerce product comments (requires WooCommerce)
- WooCommerce product reviews (requires WooCommerce)
- Formidable Forms (requires Formidable Forms)

#### CAPTCHA Configuration

**Question Text**: Customize the text displayed before the math problem
- Default: "Please solve this math problem:"

**Error Message**: Customize the error message for incorrect answers
- Default: "Incorrect answer. Please try again."

**Math Operations**: Select which operations to use
- Addition (+)
- Subtraction (-)
- Multiplication (×)

**Difficulty Level**: Choose the range of numbers
- Easy: Numbers from 1-10
- Medium: Numbers from 1-20
- Hard: Numbers from 1-50

#### Security Settings

**Maximum Attempts**: Number of failed attempts before blocking (1-10)
- Default: 3

**Session Timeout**: How long the CAPTCHA remains valid in seconds (60-3600)
- Default: 300 (5 minutes)

## Usage

Once configured, the CAPTCHA will automatically appear on the selected form locations.

### For End Users

1. A math problem will be displayed (e.g., "5 + 3 = ?")
2. Enter the correct answer in the input field
3. Submit the form as normal

### For Administrators

Administrators with the `moderate_comments` capability are exempt from CAPTCHA verification on comment forms.

## Customization

### Styling

The plugin includes minimal CSS that adapts to most themes. To customize the appearance:

1. Create a custom CSS file in your theme
2. Override the following classes:
   - `.smc-captcha-field`: Main container
   - `.smc-captcha-label`: Label text
   - `.smc-captcha-question`: Question display
   - `.smc-captcha-input`: Answer input field

Example:
```css
.smc-captcha-field {
    background-color: #f0f0f0;
    padding: 20px;
    border-radius: 8px;
}

.smc-captcha-question {
    color: #0066cc;
    font-size: 18px;
}
```

### Translation

The plugin is translation-ready and supports all WordPress languages.

#### Translating the Plugin

1. Use a plugin like Loco Translate or Poedit
2. Create a translation for your language
3. Save the `.mo` file to `/wp-content/languages/plugins/`
4. Name it `simple-math-captcha-{locale}.mo` (e.g., `simple-math-captcha-es_ES.mo`)

#### Available for Translation

All user-facing text strings are translatable:
- Question text
- Error messages
- Admin panel text
- Field labels

## Frequently Asked Questions

### Does this plugin require any external services?

No. Simple Math CAPTCHA works completely standalone without any external dependencies or API calls.

### Will this plugin slow down my site?

No. The plugin is extremely lightweight and uses minimal server resources.

### Can I use this with WooCommerce?

Yes! The plugin includes specific integrations for WooCommerce product comments and reviews.

### Does it work with page builders?

Yes, it works with any page builder that uses standard WordPress comment forms or Formidable Forms.

### Is it compatible with caching plugins?

Yes, the plugin is fully compatible with caching plugins.

### Can I exclude administrators from CAPTCHA?

Yes, users with the `moderate_comments` capability are automatically exempt from comment form CAPTCHA.

### Does it support multisite?

Yes, the plugin is fully compatible with WordPress multisite installations.

### What happens when a user fails the CAPTCHA multiple times?

After the maximum number of attempts (default: 3), the user must refresh the page to get a new question.

### Can I change the difficulty of the math problems?

Yes, you can choose from three difficulty levels (Easy, Medium, Hard) and select which operations to use.

### Is it accessible for users with disabilities?

Yes, the plugin includes ARIA labels, keyboard navigation support, and screen reader compatibility.

## Developer Documentation

### Hooks and Filters

The plugin provides several hooks for developers:

#### Filters

```php
// Modify CAPTCHA difficulty range
add_filter('smc_difficulty_range', function($range, $difficulty) {
    // $range = array(min, max)
    // $difficulty = 'easy', 'medium', or 'hard'
    return $range;
}, 10, 2);

// Modify generated question
add_filter('smc_generated_question', function($question_data) {
    // $question_data = array('question' => string, 'answer' => int)
    return $question_data;
});

// Customize field HTML
add_filter('smc_captcha_field_html', function($html, $field_name) {
    return $html;
}, 10, 2);
```

#### Actions

```php
// After successful validation
add_action('smc_captcha_validated', function($context) {
    // $context = 'login', 'comment', 'woocommerce', or 'formidable'
});

// After failed validation
add_action('smc_captcha_failed', function($context, $error) {
    // $context = validation context
    // $error = WP_Error object
}, 10, 2);

// When max attempts exceeded
add_action('smc_max_attempts_exceeded', function($context) {
    // Log or take action
});
```

### Programmatic Usage

```php
// Get plugin instance
$smc = simple_math_captcha();

// Generate a question
$core = new SMC_Captcha_Core();
$question = $core->generate_question();
// Returns: array('question' => '5 + 3 = ?', 'answer' => 8)

// Validate an answer
$result = $core->validate_captcha($user_answer, 'custom_context');
if (is_wp_error($result)) {
    // Handle error
    echo $result->get_error_message();
}

// Render CAPTCHA field
$core->render_captcha_field('my_field_name', true);
```

## Troubleshooting

### CAPTCHA not appearing

1. Check that the feature is enabled in **Settings > Math CAPTCHA**
2. Ensure your theme uses standard WordPress hooks
3. Check for JavaScript errors in the browser console
4. Try deactivating other plugins to check for conflicts

### Session errors

1. Ensure PHP sessions are working on your server
2. Check that the session timeout is appropriate
3. Verify file permissions for session storage

### Validation always fails

1. Clear your browser cache and cookies
2. Check that sessions are enabled on your server
3. Ensure the session timeout hasn't expired
4. Verify that no other security plugin is interfering

### Styling issues

1. Check your theme's CSS for conflicts
2. Add custom CSS to override plugin styles
3. Ensure your theme is enqueueing scripts properly

## Changelog

### 1.0.0 (2025)
- Initial release
- WordPress login integration
- Comment form integration
- WooCommerce integration (comments and reviews)
- Formidable Forms integration
- Configurable difficulty levels
- Session-based validation
- Brute force protection
- Multisite support
- Full i18n support
- Accessibility features
- Dark mode support
- RTL language support

## Support

For support, please:

1. Check the [FAQ section](#frequently-asked-questions)
2. Review the [troubleshooting guide](#troubleshooting)
3. Visit the plugin support forum
4. Open an issue on GitHub

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Follow WordPress coding standards
4. Test thoroughly
5. Submit a pull request

## License

This plugin is licensed under the GPL v2 or later.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## Credits

Developed by the Simple Math CAPTCHA Team

## Privacy Policy

Simple Math CAPTCHA does not:
- Send any data to external services
- Store personal information
- Use cookies (except PHP sessions for CAPTCHA validation)
- Track users

The plugin only stores:
- Your configured settings in the WordPress database
- Temporary CAPTCHA answers in PHP sessions (cleared after validation or timeout)

## Roadmap

Future enhancements may include:
- Custom question templates
- Math word problems
- Statistics dashboard
- IP-based blocking
- Rate limiting per user
- Additional form integrations
- reCAPTCHA fallback option

## Donate

If you find this plugin helpful, please consider supporting its development.

---

**Version**: 1.0.0
**Requires**: WordPress 6.0+, PHP 8.0+
**Tested up to**: WordPress 6.7
**License**: GPLv2 or later
