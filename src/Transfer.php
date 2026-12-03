<?php
declare(strict_types=1);

/**
 * Settings export and import.
 *
 * A site owner moves their Usercraft settings between sites with one JSON
 * file: the appearance, the access rules, the emails, the bookmarks and every
 * other option, plus the page choices (as slugs, because a page id means
 * nothing on another site) and the per-role behaviour.
 *
 * Import never writes on the spot: the uploaded file is validated, shown as a
 * summary of what it would change, and applied only when the owner confirms.
 *
 * @package Usercraft
 */

namespace Usercraft;

use Usercraft\Admin\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class Transfer.
 */
class Transfer {

	/**
	 * Format of the file this release writes and reads.
	 *
	 * @var int
	 */
	const FORMAT = 1;

	/**
	 * Transient holding the file an owner uploaded but has not applied yet.
	 *
	 * @var string
	 */
	const PENDING = 'usercraft_import_pending';

	/**
	 * Largest settings file accepted, in bytes.
	 *
	 * A settings file is a few kilobytes; anything far larger is not one.
	 *
	 * @var int
	 */
	const MAX_BYTES = 512000;

	/**
	 * Register the request handlers.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_usercraft_export_settings', array( $this, 'export' ) );
		add_action( 'admin_post_usercraft_import_settings', array( $this, 'stage' ) );
		add_action( 'admin_post_usercraft_import_apply', array( $this, 'apply' ) );
	}

	/**
	 * Option keys that belong to one site rather than to the settings.
	 *
	 * @return string[]
	 */
	public function site_keys() {
		/**
		 * Filter the option keys left out of an export.
		 *
		 * @param string[] $keys Option keys.
		 */
		return (array) apply_filters( 'usercraft_transfer_site_keys', array( 'pages', 'terms_page', 'privacy_page' ) );
	}

	/**
	 * Option keys that hold a provider credential.
	 *
	 * An export is a file the owner downloads, mails around and keeps in a
	 * backup folder, and the form that makes it is not the place to hand out
	 * the site's reCAPTCHA secret or its OAuth client secret. The keys stay on
	 * the site that typed them in; the site that imports the file enters its
	 * own, and every feature that needs one says so until it is there.
	 *
	 * @return string[]
	 */
	public function secret_keys() {
		$suffixes = array( '_secret', '_secret_key', '_token', '_api_key', '_private_key' );
		$secrets  = array();

		foreach ( array_keys( (array) Usercraft()->options()->all() ) as $key ) {
			$key = (string) $key;

			foreach ( $suffixes as $suffix ) {
				if ( substr( $key, -strlen( $suffix ) ) === $suffix ) {
					$secrets[] = $key;
					continue 2;
				}
			}
		}

		/**
		 * Filter the option keys left out of an export because they hold a credential.
		 *
		 * @param string[] $secrets Option keys.
		 */
		return (array) apply_filters( 'usercraft_transfer_secret_keys', $secrets );
	}

	/**
	 * Everything the file carries.
	 *
	 * @return array<string,mixed>
	 */
	public function payload() {
		$settings = array();
		$site     = $this->site_keys();
		$secrets  = $this->secret_keys();

		foreach ( Usercraft()->options()->all() as $key => $value ) {
			if ( in_array( (string) $key, $site, true ) || in_array( (string) $key, $secrets, true ) ) {
				continue;
			}

			$settings[ $key ] = $value;
		}

		return array(
			'plugin'   => 'usercraft',
			'format'   => self::FORMAT,
			'version'  => (string) USERCRAFT_VERSION,
			'created'  => gmdate( 'c' ),
			'site'     => home_url(),
			'settings' => $settings,
			'roles'    => (array) get_option( Roles::META_OPTION, array() ),
			'pages'    => $this->page_slugs(),
		);
	}

	/**
	 * Page choices as slugs, so another site can resolve its own pages.
	 *
	 * @return array<string,string>
	 */
	private function page_slugs() {
		$out      = array();
		$assigned = (array) Usercraft()->options()->get( 'pages', array() );

		foreach ( $assigned as $key => $page_id ) {
			$slug = $page_id ? get_post_field( 'post_name', absint( $page_id ) ) : '';

			if ( $slug ) {
				$out[ (string) $key ] = (string) $slug;
			}
		}

		foreach ( array( 'terms_page', 'privacy_page' ) as $key ) {
			$slug = get_post_field( 'post_name', absint( Usercraft()->options()->get( $key, 0 ) ) );

			if ( $slug ) {
				$out[ $key ] = (string) $slug;
			}
		}

		return $out;
	}

	/**
	 * File name of the download.
	 *
	 * @return string
	 */
	public function filename() {
		return 'usercraft-settings-' . gmdate( 'Y-m-d' ) . '.json';
	}

	/**
	 * Send the settings file to the browser.
	 *
	 * @return void
	 */
	public function export() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_transfer' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		/**
		 * Filter the exported payload before it is written.
		 *
		 * @param array $payload Export payload.
		 */
		$payload = apply_filters( 'usercraft_export_settings', $this->payload() );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $this->filename() . '"' );

		// A JSON file download: the encoder escapes the document it writes, and
		// HTML-escaping it would corrupt the file that is saved.
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a JSON file download.
		exit;
	}

	/**
	 * Read an uploaded file, check it and hold it for confirmation.
	 *
	 * @return void
	 */
	public function stage() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_transfer' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$file = isset( $_FILES['usercraft_import'] ) ? (array) $_FILES['usercraft_import'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- read below through is_uploaded_file() and a size check.

		$result = $this->read_upload( $file );

		if ( ! is_wp_error( $result ) ) {
			$result = $this->validate( (array) $result );
		}

		if ( is_wp_error( $result ) ) {
			Settings::queue_notice( $result->get_error_message(), 'error' );
			$this->redirect();
		}

		$data = (array) $result;

		set_transient(
			self::PENDING,
			array(
				'user' => get_current_user_id(),
				'data' => $data,
				'time' => time(),
			),
			15 * MINUTE_IN_SECONDS
		);

		Settings::queue_notice(
			sprintf(
				/* translators: %s: name of the site the file came from. */
				__( 'The file was read. Nothing has been changed yet: check the summary below and press “Import these settings”. It comes from %s.', 'usercraft-membership' ),
				empty( $data['site'] ) ? __( 'another site', 'usercraft-membership' ) : (string) $data['site']
			)
		);

		$this->redirect();
	}

	/**
	 * Read the uploaded file into the array it holds.
	 *
	 * @param array $file Entry of $_FILES.
	 * @return array|\WP_Error Decoded payload, or the reason it was refused.
	 */
	private function read_upload( array $file ) {
		if ( empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new \WP_Error( 'usercraft_transfer_upload', __( 'No file was uploaded, or the upload did not finish. Please choose the file again.', 'usercraft-membership' ) );
		}

		$tmp = (string) $file['tmp_name'];

		// The file is read in place and never moved or stored.
		if ( ! is_uploaded_file( $tmp ) ) {
			return new \WP_Error( 'usercraft_transfer_upload', __( 'That upload could not be read. Please choose the file again.', 'usercraft-membership' ) );
		}

		if ( isset( $file['size'] ) && (int) $file['size'] > self::MAX_BYTES ) {
			return new \WP_Error( 'usercraft_transfer_size', __( 'That file is far too large to be a settings file.', 'usercraft-membership' ) );
		}

		$raw = file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local upload, read once.

		if ( false === $raw || strlen( $raw ) > self::MAX_BYTES ) {
			return new \WP_Error( 'usercraft_transfer_size', __( 'That file is far too large to be a settings file.', 'usercraft-membership' ) );
		}

		$data = json_decode( (string) $raw, true );

		if ( ! is_array( $data ) ) {
			return new \WP_Error( 'usercraft_transfer_json', __( 'That file is not JSON, so it is not a UserCraft settings file.', 'usercraft-membership' ) );
		}

		return $data;
	}

	/**
	 * Check a decoded file before it is offered for import.
	 *
	 * @param array $data Decoded payload.
	 * @return array|\WP_Error Payload, or the reason it was refused.
	 */
	private function validate( array $data ) {
		if ( empty( $data['plugin'] ) || 'usercraft' !== $data['plugin'] ) {
			return new \WP_Error( 'usercraft_transfer_plugin', __( 'That file was not written by UserCraft.', 'usercraft-membership' ) );
		}

		if ( ! isset( $data['format'] ) || self::FORMAT !== (int) $data['format'] ) {
			return new \WP_Error(
				'usercraft_transfer_format',
				sprintf(
					/* translators: %d: format number this release writes. */
					__( 'That file was written in a different format (%d is the one this version reads).', 'usercraft-membership' ),
					self::FORMAT
				)
			);
		}

		$settings = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		$roles    = isset( $data['roles'] ) && is_array( $data['roles'] ) ? $data['roles'] : array();
		$pages    = isset( $data['pages'] ) && is_array( $data['pages'] ) ? $data['pages'] : array();

		if ( ! $settings && ! $roles && ! $pages ) {
			return new \WP_Error( 'usercraft_transfer_empty', __( 'That file holds no settings to import.', 'usercraft-membership' ) );
		}

		$data['settings'] = $settings;
		$data['roles']    = $roles;
		$data['pages']    = $pages;

		return $data;
	}

	/**
	 * The file waiting for confirmation, for this user only.
	 *
	 * @return array<string,mixed>
	 */
	public function pending() {
		$pending = get_transient( self::PENDING );

		if ( ! is_array( $pending ) || empty( $pending['data'] ) || get_current_user_id() !== (int) $pending['user'] ) {
			return array();
		}

		return (array) $pending['data'];
	}

	/**
	 * Forget the file waiting for confirmation.
	 *
	 * @return void
	 */
	public function forget() {
		delete_transient( self::PENDING );
	}

	/**
	 * Apply the file the owner confirmed.
	 *
	 * @return void
	 */
	public function apply() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_transfer' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$data = $this->pending();
		$this->forget();

		if ( ! $data ) {
			Settings::queue_notice( __( 'That import expired before it was confirmed. Upload the file again.', 'usercraft-membership' ), 'error' );
			$this->redirect();
		}

		$clean = $this->sanitize( $data );

		Usercraft()->options()->update_many( $clean['settings'] );
		Usercraft()->options()->refresh();

		// Registration is one decision on two screens: a file that carries it
		// is applied to WordPress's own switch as well, exactly as saving the
		// settings screen does.
		if ( array_key_exists( 'registrations_open', (array) $clean['settings'] ) ) {
			update_option( 'users_can_register', $clean['settings']['registrations_open'] ? 1 : 0 );
		}

		$roles = $this->import_roles( $clean['roles'] );
		$pages = $this->import_pages( $clean['pages'] );

		Settings::queue_notice(
			sprintf(
				/* translators: 1: number of settings, 2: number of roles, 3: number of page choices. */
				__( '%1$s settings, %2$s role rules and %3$s page choices were imported.', 'usercraft-membership' ),
				number_format_i18n( count( $clean['settings'] ) ),
				number_format_i18n( $roles ),
				number_format_i18n( $pages )
			)
		);

		/**
		 * Fires after a settings file was imported.
		 *
		 * @param array $clean Imported values.
		 * @param array $data  The file as it was uploaded.
		 */
		do_action( 'usercraft_settings_imported', $clean, $data );

		usercraft_refresh_rewrite_rules();
		$this->redirect();
	}

	/**
	 * Sanitize every value of a file with the same rules the settings screen uses.
	 *
	 * @param array $data Decoded payload.
	 * @return array<string,array>
	 */
	public function sanitize( array $data ) {
		$settings = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
		$fields   = $this->option_fields();
		$clean    = array();

		// Appearance is one structured option, sanitized by the service that
		// owns it (the same call the Appearance screen makes on save).
		if ( isset( $settings['appearance'] ) ) {
			$clean['appearance'] = Usercraft()->themes()->sanitize( (array) $settings['appearance'] );
			unset( $settings['appearance'] );
		}

		// Emails carry HTML bodies, so they go through the same kses rules.
		if ( isset( $settings['emails'] ) ) {
			$clean['emails'] = Settings::sanitize_emails( (array) $settings['emails'] );
			unset( $settings['emails'] );
		}

		// The directory rules are three separate options on one screen.
		$access = array_intersect_key( $settings, array_flip( array( 'directory_visibility', 'directory_visibility_roles', 'field_visibility' ) ) );

		if ( $access ) {
			$clean = array_merge( $clean, Settings::sanitize_access( $access ) );

			foreach ( array_keys( $access ) as $key ) {
				unset( $settings[ $key ] );
			}
		}

		foreach ( $settings as $key => $value ) {
			$key = sanitize_key( $key );

			if ( '' === $key ) {
				continue;
			}

			$clean[ $key ] = isset( $fields[ $key ] )
				? Settings::sanitize_option_value( $fields[ $key ], $value )
				: $this->sanitize_stored( $key, $value );
		}

		return array(
			'settings' => $clean,
			'roles'    => $this->sanitize_roles( isset( $data['roles'] ) ? (array) $data['roles'] : array() ),
			'pages'    => $this->sanitize_pages( isset( $data['pages'] ) ? (array) $data['pages'] : array() ),
		);
	}

	/**
	 * Option field definitions of every settings tab, keyed by option id.
	 *
	 * The definitions come from the settings screen itself, so an imported
	 * value is cleaned by exactly the field it would be edited with.
	 *
	 * @return array<string,array>
	 */
	private function option_fields() {
		if ( ! Usercraft()->admin || ! isset( Usercraft()->admin->settings ) ) {
			return array();
		}

		return Usercraft()->admin->settings->option_fields();
	}

	/**
	 * Sanitize an option that no settings tab edits.
	 *
	 * The registered default says what shape the value has, so a list stays a
	 * list and a flag stays a flag even for options an add-on registered.
	 *
	 * @param string $key   Option id.
	 * @param mixed  $value Value from the file.
	 * @return mixed
	 */
	private function sanitize_stored( $key, $value ) {
		$defaults = Usercraft()->options()->defaults();
		$default  = array_key_exists( $key, $defaults ) ? $defaults[ $key ] : null;

		if ( is_array( $value ) ) {
			$out = array();

			foreach ( $value as $index => $item ) {
				$index         = is_string( $index ) ? sanitize_key( $index ) : absint( $index );
				$out[ $index ] = is_array( $item ) ? $this->sanitize_stored( $key, $item ) : sanitize_text_field( (string) $item );
			}

			return $out;
		}

		if ( is_bool( $default ) || 0 === $default || 1 === $default ) {
			return empty( $value ) ? 0 : 1;
		}

		if ( is_int( $default ) ) {
			return absint( $value );
		}

		return sanitize_text_field( (string) $value );
	}

	/**
	 * Sanitize the role behaviour group.
	 *
	 * @param array $roles Role slug => behaviour.
	 * @return array<string,array>
	 */
	private function sanitize_roles( array $roles ) {
		$clean = array();

		foreach ( $roles as $role => $meta ) {
			$role = sanitize_key( $role );

			if ( ! $role || ! is_array( $meta ) ) {
				continue;
			}

			$clean[ $role ] = Usercraft()->roles()->sanitize_meta( $meta );
		}

		return $clean;
	}

	/**
	 * Sanitize the page choices group: screen key => page slug.
	 *
	 * @param array $pages Key => slug.
	 * @return array<string,string>
	 */
	private function sanitize_pages( array $pages ) {
		$clean = array();

		foreach ( $pages as $key => $slug ) {
			$key  = sanitize_key( $key );
			$slug = sanitize_title( $slug );

			if ( $key && $slug ) {
				$clean[ $key ] = $slug;
			}
		}

		return $clean;
	}

	/**
	 * Write the role rules.
	 *
	 * @param array $roles Role slug => behaviour.
	 * @return int Number of roles written.
	 */
	private function import_roles( array $roles ) {
		$written = 0;

		foreach ( $roles as $role => $meta ) {
			if ( ! get_role( $role ) ) {
				// A role this site does not have would be invisible; skip it
				// rather than write rules nobody can use.
				continue;
			}

			Usercraft()->roles()->update_meta( $role, $meta );
			++$written;
		}

		return $written;
	}

	/**
	 * Point the screens at the pages of this site.
	 *
	 * @param array $pages Key => slug.
	 * @return int Number of page choices written.
	 */
	private function import_pages( array $pages ) {
		$written = 0;
		$service = Usercraft()->pages();

		foreach ( $pages as $key => $slug ) {
			$page_id = $service->page_with_slug( $slug );

			if ( ! $page_id ) {
				continue;
			}

			if ( in_array( $key, array( 'terms_page', 'privacy_page' ), true ) ) {
				Usercraft()->options()->update( $key, absint( $page_id ) );
				++$written;
				continue;
			}

			if ( ! $service->definition( $key ) ) {
				continue;
			}

			if ( true === $service->assign( $key, $page_id ) ) {
				++$written;
			}
		}

		return $written;
	}

	/**
	 * What an import would change, for the confirmation summary.
	 *
	 * @param array $data Decoded payload.
	 * @return array<string,mixed>
	 */
	public function summary( array $data ) {
		$clean = $this->sanitize( $data );
		$now   = Usercraft()->options()->all();
		$rows  = array();
		$same  = 0;

		foreach ( $clean['settings'] as $key => $value ) {
			if ( array_key_exists( $key, $now ) && $now[ $key ] === $value ) {
				++$same;
				continue;
			}

			$rows[] = $key;
		}

		$pages = array();

		foreach ( $clean['pages'] as $key => $slug ) {
			$found = Usercraft()->pages()->page_with_slug( $slug );
			$label = in_array( $key, array( 'terms_page', 'privacy_page' ), true )
				? $key
				: Usercraft()->pages()->label( $key );

			$pages[] = array(
				'key'   => $key,
				'label' => $label,
				'slug'  => $slug,
				'page'  => $found ? (int) $found : 0,
				'title' => $found ? (string) get_the_title( $found ) : '',
			);
		}

		return array(
			'changed'   => $rows,
			'same'      => $same,
			'roles'     => $clean['roles'],
			'pages'     => $pages,
			'role_list' => array_keys( $clean['roles'] ),
		);
	}

	/**
	 * Back to the Tools screen.
	 *
	 * @return void
	 */
	private function redirect() {
		wp_safe_redirect( admin_url( 'admin.php?page=usercraft-tools' ) );
		exit;
	}
}
