<?php
/**
 * PHPUnit bootstrap file for WordPress plugin tests.
 *
 * @package PluginsWP\Tests
 */

// Composer autoloader must be loaded before WP_PHPUNIT__DIR will be available
require_once dirname( __DIR__ ) . '/vendor/autoload.php';

// Give access to tests_add_filter() function.
require_once getenv( 'WP_PHPUNIT__DIR' ) . '/includes/functions.php';

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin() {
    // Load your main plugin file here when it exists
    // require dirname( __DIR__ ) . '/plugin-name.php';
}

// Add filter to load plugin before WordPress loads
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require getenv( 'WP_PHPUNIT__DIR' ) . '/includes/bootstrap.php';
