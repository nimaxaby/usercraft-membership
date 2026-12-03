<?php
declare(strict_types=1);

/**
 * WordPress privacy tools: what the plugin keeps, an export and an erasure.
 *
 * Usercraft stores member data in the site's own database — profile fields,
 * photo, cover, bookmarks, the points and trophies of the gamification, the
 * verification request and its note. WordPress already carries a screen that
 * exports and erases personal data per address; this class teaches it where
 * that data lives, so an owner does not have to answer a request by hand.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Privacy.
 */
class Privacy {

	/**
	 * User meta the plugin writes but never exports.
	 *
	 * An activation token is a secret that lets whoever holds it activate the
	 * account; it is not the member's data to carry around in an export.
	 *
	 * @var string[]
	 */
	const SKIP_META = array( 'usercraft_activation_token', 'usercraft_activation_expires' );

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_init', array( $this, 'policy' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
	}

	/**
	 * Suggested text for the site's privacy policy.
	 *
	 * @return void
	 */
	public function policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$html  = '<p>' . esc_html__( 'UserCraft keeps a member’s profile in this site’s own database: the name and the details the member filled in, the profile photo, the cover photo, the social links, the biography, the saved bookmarks, and the time they were last seen when the online status is in use.', 'usercraft-membership' ) . '</p>';
		$html .= '<p>' . esc_html__( 'A member who asks for the blue check also sends a message and, optionally, documents. Those documents are stored outside the media library and are read only by the member who sent them and by the site’s administrators.', 'usercraft-membership' ) . '</p>';
		$html .= '<p>' . esc_html__( 'Nothing is sent to another server unless the site owner has configured social sign-in or a captcha. Those features send the sign-in request, or the spam-check answer, to the provider named in the settings, and that provider’s own privacy policy applies.', 'usercraft-membership' ) . '</p>';
		$html .= '<p>' . esc_html__( 'A member may change or hide these details from their account area at any time, and may ask the site to erase them with the WordPress personal-data tools, which delete the profile details, the bookmarks and the verification request while keeping the account itself.', 'usercraft-membership' ) . '</p>';

		wp_add_privacy_policy_content( 'UserCraft', wp_kses_post( $html ) );
	}

	/**
	 * Register the exporter.
	 *
	 * @param array $exporters Registered exporters.
	 * @return array
	 */
	public function exporters( $exporters ) {
		$exporters['usercraft'] = array(
			'exporter_friendly_name' => __( 'UserCraft', 'usercraft-membership' ),
			'callback'               => array( $this, 'export' ),
		);

		return $exporters;
	}

	/**
	 * Register the eraser.
	 *
	 * @param array $erasers Registered erasers.
	 * @return array
	 */
	public function erasers( $erasers ) {
		$erasers['usercraft'] = array(
			'eraser_friendly_name' => __( 'UserCraft', 'usercraft-membership' ),
			'callback'             => array( $this, 'erase' ),
		);

		return $erasers;
	}

	/**
	 * The profile data of one member, for an export.
	 *
	 * @param string $email Address to export.
	 * @param int    $page  Page number (everything fits on the first one).
	 * @return array
	 */
	public function export( $email, $page = 1 ) {
		$user = get_user_by( 'email', $email );

		if ( ! $user ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		$rows = array();

		foreach ( $this->member_meta( $user->ID ) as $key => $value ) {
			$rows[] = array(
				'name'  => $this->label( $key ),
				'value' => $this->readable( $value ),
			);
		}

		if ( ! $rows ) {
			return array(
				'data' => array(),
				'done' => true,
			);
		}

		return array(
			'data' => array(
				array(
					'group_id'    => 'usercraft',
					'group_label' => __( 'UserCraft', 'usercraft-membership' ),
					'item_id'     => 'usercraft-' . $user->ID,
					'data'        => $rows,
				),
			),
			'done' => true,
		);
	}

	/**
	 * Erase the profile data of one member.
	 *
	 * The WordPress account itself is left alone: an erasure request removes
	 * what Usercraft added, never the login another plugin or the site owner may
	 * still be relying on.
	 *
	 * @param string $email Address to erase.
	 * @param int    $page  Page number (everything goes on the first one).
	 * @return array
	 */
	public function erase( $email, $page = 1 ) {
		$user = get_user_by( 'email', $email );

		if ( ! $user ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			);
		}

		$removed = false;

		foreach ( array_keys( $this->member_meta( $user->ID ) ) as $key ) {
			if ( delete_user_meta( $user->ID, $key ) ) {
				$removed = true;
			}
		}

		// The documents are files, not rows, so they go with a second pass.
		if ( $this->delete_documents( $user->ID ) ) {
			$removed = true;
		}

		return array(
			'items_removed'  => $removed,
			'items_retained' => false,
			'messages'       => array(),
			'done'           => true,
		);
	}

	/**
	 * Every user meta row the plugin wrote for a member.
	 *
	 * @param int $user_id Member.
	 * @return array<string,mixed>
	 */
	private function member_meta( $user_id ) {
		$all = get_user_meta( absint( $user_id ) );

		if ( ! is_array( $all ) ) {
			return array();
		}

		$out = array();

		foreach ( $all as $key => $value ) {
			$key = (string) $key;

			if ( 0 !== strpos( $key, 'usercraft_' ) || in_array( $key, self::SKIP_META, true ) ) {
				continue;
			}

			$out[ $key ] = is_array( $value ) && 1 === count( $value ) ? reset( $value ) : $value;
		}

		return $out;
	}

	/**
	 * A name for a meta row that a person can read.
	 *
	 * @param string $key Meta key.
	 * @return string
	 */
	private function label( $key ) {
		$names = array(
			'usercraft_status'              => __( 'Account status', 'usercraft-membership' ),
			'usercraft_role'                => __( 'Member role', 'usercraft-membership' ),
			'usercraft_registered'          => __( 'Registration date', 'usercraft-membership' ),
			'usercraft_avatar'              => __( 'Profile photo', 'usercraft-membership' ),
			'usercraft_cover'               => __( 'Cover photo', 'usercraft-membership' ),
			'usercraft_cover_position'      => __( 'Cover photo position', 'usercraft-membership' ),
			'usercraft_social_links'        => __( 'Social links', 'usercraft-membership' ),
			'usercraft_social_avatar'       => __( 'Photo from a social provider', 'usercraft-membership' ),
			'usercraft_privacy'             => __( 'Privacy choices', 'usercraft-membership' ),
			'usercraft_hide_from_lower'     => __( 'Profile hidden from lower levels', 'usercraft-membership' ),
			'usercraft_display_name_custom' => __( 'Chosen display name', 'usercraft-membership' ),
			'usercraft_bookmarks'           => __( 'Saved bookmarks', 'usercraft-membership' ),
			'usercraft_points'              => __( 'Points', 'usercraft-membership' ),
			'usercraft_trophies'            => __( 'Trophies', 'usercraft-membership' ),
			'usercraft_verification_note'   => __( 'Verification request', 'usercraft-membership' ),
			'usercraft_verification_status' => __( 'Verification state', 'usercraft-membership' ),
			'usercraft_verification_docs'   => __( 'Verification documents', 'usercraft-membership' ),
			'usercraft_verified'            => __( 'Verified', 'usercraft-membership' ),
			'usercraft_verified_at'         => __( 'Verification date', 'usercraft-membership' ),
			'usercraft_last_seen'           => __( 'Last seen', 'usercraft-membership' ),
		);

		if ( isset( $names[ $key ] ) ) {
			return $names[ $key ];
		}

		if ( 0 === strpos( $key, 'usercraft_notify_' ) ) {
			return __( 'Email notifications', 'usercraft-membership' );
		}

		return $key;
	}

	/**
	 * A stored value as text a person can read.
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	private function readable( $value ) {
		if ( is_array( $value ) ) {
			$flat = array();

			foreach ( $value as $item ) {
				$flat[] = is_scalar( $item ) ? (string) $item : wp_json_encode( $item );
			}

			return implode( ', ', $flat );
		}

		if ( is_bool( $value ) ) {
			return $value ? '1' : '0';
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Delete the documents a member sent with a verification request.
	 *
	 * @param int $user_id Member.
	 * @return bool Whether anything was removed.
	 */
	private function delete_documents( $user_id ) {
		$user_id = absint( $user_id );

		$roots   = $this->document_roots();
		$removed = false;

		foreach ( $roots as $root ) {
			$real = realpath( $root . '/verification/' . $user_id );
			$base = realpath( $root . '/verification' );

			// Only ever inside the folder this plugin made.
			if ( ! $real || ! $base || 0 !== strpos( $real, $base . DIRECTORY_SEPARATOR ) ) {
				continue;
			}

			foreach ( (array) glob( trailingslashit( $real ) . '*' ) as $path ) {
				if ( ! is_file( $path ) ) {
					continue;
				}

				wp_delete_file( $path );
				$removed = true;
			}

			// The folder goes too when it is empty. A folder another request is
			// still using fails, and that is not an error.
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}

			WP_Filesystem();

			global $wp_filesystem;

			if ( $wp_filesystem ) {
				$wp_filesystem->rmdir( $real );
			}
		}

		return $removed;
	}

	/**
	 * Every folder verification documents may live in.
	 *
	 * The first is the one this release writes to; the second is the uploads
	 * folder earlier releases used, so an upgrade still erases what it left
	 * behind when a member asks for their data to be deleted.
	 *
	 * @return array<int,string>
	 */
	private function document_roots() {
		$roots = array();

		if ( defined( 'USERCRAFT_PRIVATE_DIR' ) && USERCRAFT_PRIVATE_DIR ) {
			$roots[] = rtrim( (string) USERCRAFT_PRIVATE_DIR, '/\\' );
		}

		/**
		 * Filter the folder that holds submitted verification documents.
		 *
		 * @param string $dir Absolute path.
		 */
		$roots[] = rtrim( (string) apply_filters( 'usercraft_private_dir', WP_CONTENT_DIR . '/usercraft-private' ), '/\\' );

		$uploads = wp_upload_dir( null, false );

		if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ) {
			$roots[] = rtrim( trailingslashit( $uploads['basedir'] ) . 'usercraft-private', '/\\' );
		}

		return array_values( array_unique( array_filter( $roots ) ) );
	}
}
