<?php
/**
 * Base test case for all tests.
 *
 * @package PluginsWP\Tests
 */

namespace PluginsWP\Tests;

use WP_UnitTestCase;

/**
 * Base test case class that extends WordPress test case.
 * All test classes should extend this class.
 */
abstract class BaseTestCase extends WP_UnitTestCase {
    /**
     * Setup before each test method.
     */
    public function setUp(): void {
        parent::setUp();

        // Add common setup for all tests here
    }

    /**
     * Teardown after each test method.
     */
    public function tearDown(): void {
        // Add common cleanup for all tests here

        parent::tearDown();
    }

    /**
     * Helper method to create a test post.
     *
     * @param array $args Post arguments.
     * @return int Post ID.
     */
    protected function createTestPost( array $args = [] ): int {
        $defaults = [
            'post_title'   => 'Test Post',
            'post_content' => 'Test content',
            'post_status'  => 'publish',
            'post_type'    => 'post',
        ];

        $args = wp_parse_args( $args, $defaults );
        return $this->factory->post->create( $args );
    }

    /**
     * Helper method to create a test user.
     *
     * @param string $role User role.
     * @param array  $args User arguments.
     * @return int User ID.
     */
    protected function createTestUser( string $role = 'subscriber', array $args = [] ): int {
        $defaults = [
            'role' => $role,
        ];

        $args = wp_parse_args( $args, $defaults );
        return $this->factory->user->create( $args );
    }
}
