<?php
declare(strict_types=1);

/**
 * Roles, capabilities and per-role front-end behaviour.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Roles.
 */
class Roles {

	/**
	 * Option holding extra role behaviour.
	 *
	 * @var string
	 */
	const META_OPTION = 'usercraft_role_meta';

	/**
	 * Default role behaviour.
	 *
	 * @return array<string,mixed>
	 */
	public function default_meta() {
		return array(
			'in_directory'       => 1,
			'can_edit_profile'   => 1,
			'can_upload'         => 1,
			'can_submit_posts'   => 1,
			'can_view_profiles'  => 'all',
			'can_delete_account' => 1,
			'registration_role'  => 1,
			'priority'           => 10,
			'label'              => '',
		);
	}

	/**
	 * Create/refresh the member role on activation.
	 *
	 * @return void
	 */
	public function install() {
		$capabilities = array(
			'read'         => true,
			'upload_files' => true,
		);

		/**
		 * Filter the capabilities granted to the default member role.
		 *
		 * @param array $capabilities Capability map.
		 */
		$capabilities = apply_filters( 'usercraft_member_capabilities', $capabilities );

		if ( ! get_role( 'usercraft_member' ) ) {
			add_role( 'usercraft_member', __( 'Member', 'usercraft-membership' ), $capabilities );
		}

		add_role( 'usercraft_pending', __( 'Pending Member', 'usercraft-membership' ), array( 'read' => false ) );

		if ( ! get_option( self::META_OPTION ) ) {
			add_option( self::META_OPTION, array() );
		}
	}

	/**
	 * All WordPress roles keyed by slug.
	 *
	 * @return array<string,\WP_Role>
	 */
	public function wp_roles() {
		return wp_roles()->roles ? wp_roles()->get_names() : array();
	}

	/**
	 * Roles selectable for registrations (excludes administrator/keymaster).
	 *
	 * @return array<string,string> slug => label
	 */
	public function selectable_roles() {
		$names = wp_roles()->get_names();
		$out   = array();
		// Capability set that marks a role as privileged: any role that can
		// manage the site, its users or its content is never offered to a
		// registration, no matter what the form builder asks for.
		$privileged = array(
			'manage_options', 'edit_users', 'promote_users', 'delete_users',
			'unfiltered_html', 'edit_others_posts', 'publish_posts',
			'manage_woocommerce',
		);
		foreach ( $names as $slug => $label ) {
			if ( in_array( $slug, array( 'administrator', 'editor' ), true ) ) {
				continue;
			}

			$role = get_role( $slug );
			$has_privileged = false;
			if ( $role ) {
				foreach ( $privileged as $cap ) {
					if ( $role->has_cap( $cap ) ) {
						$has_privileged = true;
						break;
					}
				}
			}
			if ( $has_privileged ) {
				continue;
			}
			$out[ $slug ] = translate_user_role( $label );
		}

		/**
		 * Filter roles offered in registration forms.
		 *
		 * @param array $out slug => label.
		 */
		return apply_filters( 'usercraft_selectable_roles', $out );
	}

	/**
	 * The role a new member may actually receive.
	 *
	 * A registration form, the default-role setting and a social sign-in all
	 * end up here: whatever they ask for, a role that can manage the site is
	 * never handed to a registration. A stale value left in the option (an
	 * administrator chosen before the list was restricted, an imported
	 * settings file) falls back to the plain member role.
	 *
	 * @param string $role Requested role slug.
	 * @return string
	 */
	public function safe_role( $role ) {
		$role       = sanitize_key( (string) $role );
		$selectable = $this->selectable_roles();

		if ( '' !== $role && isset( $selectable[ $role ] ) ) {
			return $role;
		}

		return 'usercraft_member';
	}

	/**
	 * Usercraft roles (roles that have behaviour meta or the usercraft_ prefix).
	 *
	 * @return array<string,string>
	 */
	public function get_roles() {
		$names = wp_roles()->get_names();
		$out   = array();
		foreach ( $names as $slug => $label ) {
			if ( 'usercraft_' === substr( $slug, 0, 3 ) ) {
				$out[ $slug ] = translate_user_role( $label );
			}
		}
		return $out;
	}

	/**
	 * Sanitize behaviour meta, keeping the shape of the defaults.
	 *
	 * Used whenever meta written from the outside (an add-on, an imported
	 * settings file) has to be trusted: only the keys of default_meta() are
	 * kept, flags stay 0/1, the audience stays a slug and the label plain text.
	 *
	 * @param array $meta Raw meta values.
	 * @return array<string,mixed>
	 */
	public function sanitize_meta( array $meta ) {
		$defaults = $this->default_meta();
		$clean    = array();

		foreach ( array_keys( $defaults ) as $key ) {
			if ( ! array_key_exists( $key, $meta ) ) {
				continue;
			}

			$value = $meta[ $key ];

			if ( 'priority' === $key ) {
				$clean[ $key ] = max( 0, min( 100, absint( $value ) ) );
			} elseif ( 'label' === $key ) {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			} elseif ( 'can_view_profiles' === $key ) {
				$audience      = sanitize_key( $value );
				$clean[ $key ] = $audience ? $audience : $defaults[ $key ];
			} else {
				$clean[ $key ] = empty( $value ) ? 0 : 1;
			}
		}

		return apply_filters( 'usercraft_role_meta_sanitized', $clean, $meta );
	}

	/**
	 * Behaviour meta for a role.
	 *
	 * @param string $role Role slug.
	 * @return array<string,mixed>
	 */
	public function meta( $role ) {
		$all = get_option( self::META_OPTION, array() );
		if ( ! is_array( $all ) ) {
			$all = array();
		}
		$meta = isset( $all[ $role ] ) && is_array( $all[ $role ] ) ? $all[ $role ] : array();
		return array_merge( $this->default_meta(), $meta );
	}

	/**
	 * Update behaviour meta for a role.
	 *
	 * @param string $role Role slug.
	 * @param array  $meta Meta values.
	 * @return void
	 */
	public function update_meta( $role, array $meta ) {
		$all          = get_option( self::META_OPTION, array() );
		$all          = is_array( $all ) ? $all : array();
		$all[ $role ] = array_merge( $this->default_meta(), $meta );
		update_option( self::META_OPTION, $all );
	}

	/**
	 * Check a permission for a user against role behaviour.
	 *
	 * @param string   $cap     Capability key from default_meta().
	 * @param int|null $user_id User id.
	 * @return bool
	 */
	public function can( $cap, $user_id = null ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		if ( ! $user_id ) {
			return false;
		}
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}

		$user  = get_userdata( $user_id );
		$roles = $user ? (array) $user->roles : array();
		$value = false;

		foreach ( $roles as $role ) {
			$meta = $this->meta( $role );
			if ( ! empty( $meta[ $cap ] ) ) {
				$value = true;
			}
		}

		/**
		 * Filter a resolved Usercraft permission.
		 *
		 * @param bool   $value   Resolved value.
		 * @param string $cap     Capability key.
		 * @param int    $user_id User id.
		 */
		return (bool) apply_filters( 'usercraft_user_can', $value, $cap, $user_id );
	}

	/**
	 * Roles that should appear in member directories.
	 *
	 * @return array
	 */
	public function directory_roles() {
		$out = array();
		foreach ( array_keys( wp_roles()->get_names() ) as $role ) {
			if ( ! empty( $this->meta( $role )['in_directory'] ) && 'administrator' !== $role ) {
				$out[] = $role;
			}
		}

		/**
		 * Filter roles included in member directories.
		 *
		 * @param array $out Role slugs.
		 */
		return apply_filters( 'usercraft_directory_roles', $out );
	}
}
