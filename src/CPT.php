<?php
declare(strict_types=1);

/**
 * Custom post types used as configuration records.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class CPT.
 */
class CPT {

	/**
	 * Form record post type.
	 *
	 * @var string
	 */
	const FORM = 'usercraft_form';

	/**
	 * Member directory record post type.
	 *
	 * @var string
	 */
	const DIRECTORY = 'usercraft_directory';

	/**
	 * Register post types and their meta keys.
	 *
	 * @return void
	 */
	public function register() {
		register_post_type(
			self::FORM,
			array(
				'labels'          => array(
					'name'          => __( 'UserCraft Forms', 'usercraft-membership' ),
					'singular_name' => __( 'UserCraft Form', 'usercraft-membership' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'capability_type' => 'post',
				'capabilities'    => array(
					'create_posts' => 'manage_options',
				),
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
			)
		);

		register_post_type(
			self::DIRECTORY,
			array(
				'labels'          => array(
					'name'          => __( 'Member Directories', 'usercraft-membership' ),
					'singular_name' => __( 'Member Directory', 'usercraft-membership' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => false,
				'show_in_rest'    => false,
				'capability_type' => 'post',
				'capabilities'    => array(
					'create_posts' => 'manage_options',
				),
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
			)
		);

		$this->register_meta();
	}

	/**
	 * Register configuration meta with sanitising/auth callbacks.
	 *
	 * @return void
	 */
	private function register_meta() {
		$auth_callback = function () {
			return current_user_can( 'manage_options' );
		};

		$scalar = array(
			'_usercraft_mode'        => 'string',
			'_usercraft_role'        => 'string',
			'_usercraft_status'      => 'string',
			'_usercraft_template'    => 'string',
			'_usercraft_redirect'    => 'string',
			'_usercraft_post_type'   => 'string',
			'_usercraft_post_status' => 'string',
		);

		foreach ( $scalar as $key => $type ) {
			foreach ( array( self::FORM, self::DIRECTORY ) as $post_type ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'          => $type,
						'single'        => true,
						'show_in_rest'  => false,
						'auth_callback' => $auth_callback,
					)
				);
			}
		}

		register_post_meta(
			self::FORM,
			'_usercraft_fields',
			array(
				'type'          => 'array',
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => $auth_callback,
			)
		);

		register_post_meta(
			self::DIRECTORY,
			'_usercraft_settings',
			array(
				'type'          => 'array',
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => $auth_callback,
			)
		);
	}

	/**
	 * Sanitize an array meta value.
	 *
	 * @param mixed $value Raw value.
	 * @return array
	 */
	public function sanitize_array( $value ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_map(
			function ( $item ) {
				return is_scalar( $item ) ? sanitize_text_field( (string) $item ) : $item;
			},
			$value
		);
	}
}
