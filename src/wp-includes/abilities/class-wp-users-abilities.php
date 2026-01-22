<?php
/**
 * Registers core user abilities.
 *
 * This is a utility class to encapsulate the registration of user-related abilities.
 * It is not intended to be instantiated or consumed directly by any other code or plugin.
 *
 * @package WordPress
 * @subpackage Abilities_API
 * @since 6.9.0
 *
 * @internal This class is not part of the public API.
 * @access private
 */

declare( strict_types=1 );

/**
 * Registers core user abilities.
 *
 * @since 6.9.0
 * @access private
 */
class WP_Users_Abilities {

	/**
	 * Registers all user-related abilities.
	 *
	 * @since 6.9.0
	 *
	 * @return void
	 */
	public static function register(): void {
		self::register_get_current_user();
	}

	/**
	 * Registers the core/get-current-user ability.
	 *
	 * @since 6.9.0
	 *
	 * @return void
	 */
	private static function register_get_current_user(): void {
		wp_register_ability(
			'core/get-current-user',
			array(
				'label'               => __( 'Get Current User' ),
				'description'         => __( 'Returns comprehensive profile details for the current authenticated user including identity, profile fields, and roles.' ),
				'category'            => 'user',
				'input_schema'        => self::get_current_user_input_schema(),
				'output_schema'       => self::get_current_user_output_schema(),
				'execute_callback'    => array( __CLASS__, 'execute_get_current_user' ),
				'permission_callback' => static function (): bool {
					return is_user_logged_in();
				},
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
				),
			)
		);
	}

	/**
	 * Gets the input schema for the get-current-user ability.
	 *
	 * @since 6.9.0
	 *
	 * @return array<string, mixed> The input schema.
	 */
	private static function get_current_user_input_schema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'include_capabilities' => array(
					'type'        => 'boolean',
					'description' => __( 'Whether to include the user capabilities in the response.' ),
					'default'     => false,
				),
				'include_meta'         => array(
					'type'        => 'boolean',
					'description' => __( 'Whether to include user meta fields in the response.' ),
					'default'     => false,
				),
			),
			'additionalProperties' => false,
			'default'              => array(),
		);
	}

	/**
	 * Gets the output schema for the get-current-user ability.
	 *
	 * @since 6.9.0
	 *
	 * @return array<string, mixed> The output schema.
	 */
	private static function get_current_user_output_schema(): array {
		return array(
			'type'                 => 'object',
			'required'             => array(
				'id',
				'username',
				'email',
				'display_name',
				'first_name',
				'last_name',
				'nickname',
				'description',
				'url',
				'link',
				'slug',
				'registered_date',
				'roles',
				'locale',
				'avatar_urls',
			),
			'properties'           => array(
				'id'              => array(
					'type'        => 'integer',
					'description' => __( 'Unique identifier for the user.' ),
				),
				'username'        => array(
					'type'        => 'string',
					'description' => __( 'Login name for the user.' ),
				),
				'email'           => array(
					'type'        => 'string',
					'description' => __( 'The email address for the user.' ),
				),
				'display_name'    => array(
					'type'        => 'string',
					'description' => __( 'Display name for the user.' ),
				),
				'first_name'      => array(
					'type'        => 'string',
					'description' => __( 'First name for the user.' ),
				),
				'last_name'       => array(
					'type'        => 'string',
					'description' => __( 'Last name for the user.' ),
				),
				'nickname'        => array(
					'type'        => 'string',
					'description' => __( 'The nickname for the user.' ),
				),
				'description'     => array(
					'type'        => 'string',
					'description' => __( 'Description of the user.' ),
				),
				'url'             => array(
					'type'        => 'string',
					'description' => __( 'URL of the user.' ),
				),
				'link'            => array(
					'type'        => 'string',
					'description' => __( 'Author URL of the user.' ),
				),
				'slug'            => array(
					'type'        => 'string',
					'description' => __( 'An alphanumeric identifier for the user.' ),
				),
				'registered_date' => array(
					'type'        => 'string',
					'description' => __( 'Registration date for the user in ISO 8601 format.' ),
				),
				'roles'           => array(
					'type'        => 'array',
					'description' => __( 'Roles assigned to the user.' ),
					'items'       => array(
						'type' => 'string',
					),
				),
				'locale'          => array(
					'type'        => 'string',
					'description' => __( 'Locale for the user.' ),
				),
				'avatar_urls'     => array(
					'type'        => 'object',
					'description' => __( 'Avatar URLs for the user at various sizes.' ),
				),
				'capabilities'    => array(
					'type'        => 'object',
					'description' => __( 'All capabilities assigned to the user. Only included if include_capabilities is true.' ),
				),
				'meta'            => array(
					'type'        => 'object',
					'description' => __( 'User meta fields. Only included if include_meta is true.' ),
				),
			),
			'additionalProperties' => false,
		);
	}

	/**
	 * Executes the get-current-user ability.
	 *
	 * @since 6.9.0
	 *
	 * @param array<string, mixed> $input The input parameters.
	 * @return array<string, mixed> The current user data.
	 */
	public static function execute_get_current_user( array $input = array() ): array {
		$input                = is_array( $input ) ? $input : array();
		$include_capabilities = ! empty( $input['include_capabilities'] ) && ( $input['include_capabilities'] === true || $input['include_capabilities'] === 'true' );
		$include_meta         = ! empty( $input['include_meta'] ) && ( $input['include_meta'] === true || $input['include_meta'] === 'true' );

		$user = wp_get_current_user();

		$result = array(
			'id'              => $user->ID,
			'username'        => $user->user_login,
			'email'           => $user->user_email,
			'display_name'    => $user->display_name,
			'first_name'      => $user->first_name,
			'last_name'       => $user->last_name,
			'nickname'        => $user->nickname,
			'description'     => $user->description,
			'url'             => $user->user_url,
			'link'            => get_author_posts_url( $user->ID, $user->user_nicename ),
			'slug'            => $user->user_nicename,
			'registered_date' => gmdate( 'c', strtotime( $user->user_registered ) ),
			'roles'           => array_values( $user->roles ),
			'locale'          => get_user_locale( $user ),
			'avatar_urls'     => rest_get_avatar_urls( $user ),
		);

		if ( $include_capabilities ) {
			$result['capabilities'] = (object) $user->allcaps;
		}

		if ( $include_meta ) {
			$result['meta'] = self::get_user_meta_for_response( $user->ID );
		}

		return $result;
	}

	/**
	 * Gets user meta fields for the response.
	 *
	 * @since 6.9.0
	 *
	 * @param int $user_id The user ID.
	 * @return array<string, mixed> The user meta.
	 */
	private static function get_user_meta_for_response( int $user_id ): array {
		$meta           = get_user_meta( $user_id );
		$processed_meta = array();

		foreach ( $meta as $key => $values ) {
			// Skip private meta keys (prefixed with underscore).
			if ( str_starts_with( $key, '_' ) ) {
				continue;
			}

			if ( count( $values ) === 1 ) {
				$processed_meta[ $key ] = maybe_unserialize( $values[0] );
			} else {
				$processed_meta[ $key ] = array_map( 'maybe_unserialize', $values );
			}
		}

		return $processed_meta;
	}
}
