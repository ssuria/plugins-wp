<?php
/**
 * WordPress testing environment configuration.
 *
 * WARNING: This is an example configuration file for local development.
 * DO NOT commit actual database credentials to version control.
 */

// Test database settings - update these for your local environment
define( 'DB_NAME', getenv( 'WP_DB_NAME' ) ?: 'wordpress_test' );
define( 'DB_USER', getenv( 'WP_DB_USER' ) ?: 'root' );
define( 'DB_PASSWORD', getenv( 'WP_DB_PASSWORD' ) ?: '' );
define( 'DB_HOST', getenv( 'WP_DB_HOST' ) ?: 'localhost' );
define( 'DB_CHARSET', 'utf8' );
define( 'DB_COLLATE', '' );

// WordPress test suite location - configure via environment variable
define( 'WP_TESTS_DIR', getenv( 'WP_TESTS_DIR' ) ?: '/tmp/wordpress-tests-lib' );

// WordPress core directory - configure via environment variable
define( 'ABSPATH', getenv( 'WP_CORE_DIR' ) ?: '/tmp/wordpress/' );

// Test site settings
define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Site' );

// WordPress debugging
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', false );
define( 'WP_DEBUG_DISPLAY', false );

// Disable external HTTP calls during tests
define( 'WP_HTTP_BLOCK_EXTERNAL', true );
define( 'WP_ACCESSIBLE_HOSTS', 'api.wordpress.org,*.github.com' );

// WordPress table prefix
$table_prefix = 'wptests_';
