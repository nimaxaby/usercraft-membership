<?php
declare(strict_types=1);

/**
 * Form records: lookup, modes and settings.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Forms.
 */
class Forms {

	/**
	 * Option mapping of core modes to form ids.
	 *
	 * @var string
	 */
	const CORE_OPTION = 'usercraft_core_forms';

	/**
	 * Supported form modes.
	 *
	 * @return array<string,string>
	 */
	public function modes() {
		return array(
			'register' => __( 'Registration', 'usercraft-membership' ),
			'login'    => __( 'Login', 'usercraft-membership' ),
			'profile'  => __( 'Profile', 'usercraft-membership' ),
			'password' => __( 'Password reset', 'usercraft-membership' ),
			'post'     => __( 'Post submission', 'usercraft-membership' ),
			'recipe'   => __( 'Recipe submission (WP Recipe Maker)', 'usercraft-membership' ),
		);
	}

	/**
	 * Map of mode => form id for the shipped forms.
	 *
	 * @return array<string,int>
	 */
	public function core_forms() {
		$map = get_option( self::CORE_OPTION, array() );
		return is_array( $map ) ? $map : array();
	}

	/**
	 * Id of the shipped form for a mode.
	 *
	 * @param string $mode Mode.
	 * @return int
	 */
	public function core_form_id( $mode ) {
		$map = $this->core_forms();
		return isset( $map[ $mode ] ) ? absint( $map[ $mode ] ) : 0;
	}

	/**
	 * Store the shipped form id for a mode.
	 *
	 * @param string $mode Mode.
	 * @param int    $id   Form id.
	 * @return void
	 */
	public function set_core_form( $mode, $id ) {
		$map          = $this->core_forms();
		$map[ $mode ] = absint( $id );
		update_option( self::CORE_OPTION, $map );
	}

	/**
	 * Form mode.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public function mode( $form_id ) {
		$mode = get_post_meta( absint( $form_id ), '_usercraft_mode', true );
		return is_string( $mode ) ? $mode : '';
	}

	/**
	 * Full settings array of a form.
	 *
	 * @param int $form_id Form id.
	 * @return array
	 */
	public function settings( $form_id ) {
		$form_id = absint( $form_id );
		$mode    = $this->mode( $form_id );

		$settings = array(
			'id'          => $form_id,
			'mode'        => $mode,
			'title'       => $form_id ? get_the_title( $form_id ) : '',
			'role'        => (string) get_post_meta( $form_id, '_usercraft_role', true ),
			'status'      => (string) get_post_meta( $form_id, '_usercraft_status', true ),
			'template'    => (string) get_post_meta( $form_id, '_usercraft_template', true ),
			'redirect'    => (string) get_post_meta( $form_id, '_usercraft_redirect', true ),
			'post_type'   => (string) get_post_meta( $form_id, '_usercraft_post_type', true ),
			'post_status' => (string) get_post_meta( $form_id, '_usercraft_post_status', true ),
			'fields'      => Usercraft()->fields()->get_form_fields( $form_id, array( 'mode' => $mode ) ),
		);

		if ( ! $settings['status'] ) {
			$settings['status'] = $this->default_status( $mode );
		}
		if ( 'post' === $mode && ! $settings['post_status'] ) {
			$settings['post_status'] = (string) Usercraft()->options()->get( 'post_status', 'pending' );
		}
		if ( 'post' === $mode && ! $settings['post_type'] ) {
			$settings['post_type'] = 'post';
		}

		/**
		 * Filter a form's settings.
		 *
		 * @param array $settings Settings.
		 * @param int   $form_id  Form id.
		 */
		return apply_filters( 'usercraft_form_settings', $settings, $form_id );
	}

	/**
	 * Default registration status for a mode.
	 *
	 * @param string $mode Mode.
	 * @return string
	 */
	private function default_status( $mode ) {
		if ( 'register' === $mode ) {
			return (string) Usercraft()->options()->get( 'registration_status', 'auto' );
		}
		return '';
	}

	/**
	 * Registration status choices.
	 *
	 * @return array<string,string>
	 */
	public function status_options( $include_inherit = false ) {
		$options = array(
			'auto'  => __( 'Auto approve and log in', 'usercraft-membership' ),
			'email' => __( 'Email activation required', 'usercraft-membership' ),
			'admin' => __( 'Administrator review required', 'usercraft-membership' ),
		);

		if ( $include_inherit ) {
			$options = array( '' => __( 'Use the plugin-wide setting', 'usercraft-membership' ) ) + $options;
		}

		return $options;
	}

	/**
	 * Query forms.
	 *
	 * @param array $args Query arguments.
	 * @return \WP_Post[]
	 */
	public function get_forms( $args = array() ) {
		$query = new \WP_Query(
			wp_parse_args(
				$args,
				array(
					'post_type'      => CPT::FORM,
					'post_status'    => array( 'publish', 'draft' ),
					'posts_per_page' => -1,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			)
		);
		return $query->posts;
	}

	/**
	 * Forms grouped by mode.
	 *
	 * @return array<string,array>
	 */
	public function get_forms_by_mode() {
		$out = array();
		foreach ( $this->get_forms() as $form ) {
			$mode = $this->mode( $form->ID );
			if ( ! $mode ) {
				continue;
			}
			$out[ $mode ][] = array(
				'id'    => $form->ID,
				'title' => $form->post_title,
			);
		}
		return $out;
	}

	/**
	 * Push a form (or its id) to the top of a lookup list.
	 *
	 * @param int $form_id Form id.
	 * @return array{id:int,title:string,notice:string}
	 */
	public function resolve( $form_id ) {
		$form_id = absint( $form_id );
		$mode    = $form_id ? $this->mode( $form_id ) : '';

		if ( ! $form_id || ! $mode ) {
			return array(
				'id'     => 0,
				'title'  => '',
				'notice' => __( 'The requested form could not be found.', 'usercraft-membership' ),
			);
		}

		return array(
			'id'     => $form_id,
			'title'  => get_the_title( $form_id ),
			'notice' => '',
		);
	}
}
