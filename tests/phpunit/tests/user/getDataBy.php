<?php

/**
 * Tests for WP_User::get_data_by() caching behavior.
 *
 * @group user
 * @group cache
 *
 * @coversDefaultClass WP_User
 */
class Tests_User_GetDataBy extends WP_UnitTestCase {

	/**
	 * @ticket 46388
	 * @covers WP_User::get_data_by
	 */
	public function test_nonexistent_user_by_id_does_not_trigger_multiple_queries() {
		global $wpdb;

		$nonexistent_id = PHP_INT_MAX;

		wp_cache_delete( 'notuser_' . $nonexistent_id, 'users' );
		wp_cache_delete( $nonexistent_id, 'users' );

		$before = $wpdb->num_queries;
		get_userdata( $nonexistent_id );
		$after_first_call = $wpdb->num_queries;

		get_userdata( $nonexistent_id );
		$after_second_call = $wpdb->num_queries;

		$this->assertSame( 1, $after_first_call - $before, 'First call for non-existent user should trigger one DB query.' );
		$this->assertSame( 0, $after_second_call - $after_first_call, 'Second call for non-existent user should not trigger any DB queries.' );
	}

	/**
	 * @ticket 46388
	 * @covers WP_User::get_data_by
	 */
	public function test_nonexistent_user_by_id_is_added_to_notuser_cache() {
		$nonexistent_id = PHP_INT_MAX - 1;

		wp_cache_delete( 'notuser_' . $nonexistent_id, 'users' );
		wp_cache_delete( $nonexistent_id, 'users' );

		get_userdata( $nonexistent_id );

		$this->assertNotFalse(
			wp_cache_get( 'notuser_' . $nonexistent_id, 'users' ),
			'Non-existent user ID should be stored in the notuser cache after a DB miss.'
		);
	}

	/**
	 * @ticket 46388
	 * @covers WP_User::get_data_by
	 */
	public function test_existing_user_by_id_is_not_added_to_notuser_cache() {
		$user_id = self::factory()->user->create();

		get_userdata( $user_id );

		$this->assertFalse(
			wp_cache_get( 'notuser_' . $user_id, 'users' ),
			'Existing user ID should not be stored in the notuser cache.'
		);
	}

	/**
	 * Verifies that clean_user_cache() called with a plain integer (as in wp_insert_user())
	 * clears the notuser cache before constructing WP_User internally,
	 * preventing a self-referential cache miss.
	 *
	 * @ticket 46388
	 * @covers ::clean_user_cache
	 */
	public function test_clean_user_cache_with_integer_clears_notuser_cache() {
		$user_id = self::factory()->user->create();

		// Manually poison the notuser cache for this user.
		wp_cache_delete( $user_id, 'users' );
		wp_cache_set( 'notuser_' . $user_id, true, 'users' );

		// wp_insert_user() calls clean_user_cache() with a plain integer.
		clean_user_cache( $user_id );

		$this->assertFalse(
			wp_cache_get( 'notuser_' . $user_id, 'users' ),
			'clean_user_cache() with an integer must clear notuser_ before constructing WP_User.'
		);
	}

	/**
	 * Verifies that clean_user_cache() called with a WP_User object (as in wp_update_user())
	 * also clears the notuser cache.
	 *
	 * @ticket 46388
	 * @covers ::clean_user_cache
	 */
	public function test_clean_user_cache_with_wp_user_object_clears_notuser_cache() {
		$user_id  = self::factory()->user->create();
		$user_obj = get_userdata( $user_id );

		// Manually poison the notuser cache.
		wp_cache_set( 'notuser_' . $user_id, true, 'users' );

		// wp_update_user() calls clean_user_cache() with a WP_User object.
		clean_user_cache( $user_obj );

		$this->assertFalse(
			wp_cache_get( 'notuser_' . $user_id, 'users' ),
			'clean_user_cache() with a WP_User object must clear the notuser_ cache entry.'
		);
	}
}
