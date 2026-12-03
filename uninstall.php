<?php
declare(strict_types=1);

/**
 * Uninstall routine.
 *
 * Usercraft keeps every member, page, setting and piece of meta on the site by
 * default. Data is only removed when the site owner explicitly opts in through
 * Usercraft → Settings → General → “Data removal on uninstall”.
 *
 * @package Usercraft
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove one site's Usercraft data, when that site opted in.
 *
 * @return void
 */
function usercraft_uninstall_site() {
	$options = get_option( 'usercraft_options', array() );

	// Default behaviour: leave the site exactly as it was.
	if ( ! is_array( $options ) || empty( $options['delete_data_on_uninstall'] ) ) {
		return;
	}

	global $wpdb;

	// Stop background work. Every event the plugin schedules is cleared, not
	// only the oldest one.
	wp_clear_scheduled_hook( 'usercraft_cron' );
	wp_clear_scheduled_hook( 'usercraft_addon_update_cron' );
	wp_clear_scheduled_hook( 'usercraft_verification_cleanup' );

	/*
	 * Known option names first: delete_option() also clears the object cache,
	 * which the wildcard query below cannot do.
	 */
	$known_options = array(
		'usercraft_options',
		'usercraft_version',
		'usercraft_core_forms',
		'usercraft_core_directory',
		'usercraft_role_meta',
		'usercraft_page_migration',
		'usercraft_login_lockouts',
		// Written by the licence screen up to 0.8; the feature is gone, but a site
		// that stored a key still owns that row and removal here is opt-in.
		'usercraft_license',
	);

	foreach ( $known_options as $option_name ) {
		delete_option( $option_name );
		delete_site_option( $option_name );
	}

	/*
	 * Options and transients.
	 *
	 * `usercraft_options` holds everything the plugin configured, `usercraft_*`
	 * covers the core form/directory maps and version marker, and the rest
	 * clear the caches and the counters the plugin created — including the
	 * per-client sign-in counters, which are named `usercraft_*`.
	 */
	$patterns = array(
		$wpdb->esc_like( 'usercraft_' ) . '%',
		$wpdb->esc_like( '_transient_usercraft_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_usercraft_' ) . '%',
		$wpdb->esc_like( '_transient_usercraft_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_timeout_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_timeout_usercraft_' ) . '%',
	);

	foreach ( $patterns as $pattern ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $pattern ) ); // phpcs:ignore WordPress.DB
	}

	// Roles added on activation.
	remove_role( 'usercraft_member' );
	remove_role( 'usercraft_pending' );

	// Configuration post types (forms and directories).
	foreach ( array( 'usercraft_form', 'usercraft_directory' ) as $type ) {
		$ids = get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}

	// The pages the plugin created, and only those. A page the site owner wrote
	// herself and then mapped to a Usercraft screen (login, members, …) was
	// never the plugin's to delete: unmapping it is enough, and deleting it here
	// would take her content with it.
	$pages = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", '_usercraft_core_page' ) ); // phpcs:ignore WordPress.DB

	foreach ( array_unique( array_filter( array_map( 'absint', (array) $pages ) ) ) as $page_id ) {
		if ( get_post( $page_id ) ) {
			wp_delete_post( $page_id, true );
		}
	}

	// Documents sent with a verification request are files, not rows, and they
	// are kept outside the media library. Nothing else points at them once the
	// requests are gone, so they go too — and so does the folder earlier
	// releases wrote under the uploads directory, so an upgrade leaves no ID
	// document behind.
	$roots = array();

	if ( defined( 'USERCRAFT_PRIVATE_DIR' ) && USERCRAFT_PRIVATE_DIR ) {
		$roots[] = rtrim( (string) USERCRAFT_PRIVATE_DIR, '/\\' );
	}

	$roots[] = rtrim( (string) apply_filters( 'usercraft_private_dir', WP_CONTENT_DIR . '/usercraft-private' ), '/\\' );

	$uploads = wp_upload_dir( null, false );

	if ( empty( $uploads['error'] ) && ! empty( $uploads['basedir'] ) ) {
		$roots[] = rtrim( trailingslashit( $uploads['basedir'] ) . 'usercraft-private', '/\\' );
	}

	foreach ( array_unique( array_filter( $roots ) ) as $private ) {
		if ( ! is_dir( $private ) ) {
			continue;
		}

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		// The filesystem API removes the folder and everything in it.
		if ( WP_Filesystem() ) {
			global $wp_filesystem;

			if ( $wp_filesystem ) {
				$wp_filesystem->delete( $private, true );
			}
		}
	}

	// Member meta written by Usercraft. User accounts themselves are never deleted.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( 'usercraft_' ) . '%' ) ); // phpcs:ignore WordPress.DB

	// The marks a member migration left on an account (Usercraft → Tools).
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( '_usercraft_migrated_' ) . '%' ) ); // phpcs:ignore WordPress.DB
}

if ( is_multisite() ) {
	// Every site carries its own opt-in, so every site is asked.
	$usercraft_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( (array) $usercraft_site_ids as $usercraft_site_id ) {
		switch_to_blog( (int) $usercraft_site_id );
		usercraft_uninstall_site();
		restore_current_blog();
	}

	// Network-level rows: the settings and caches a network shares.
	global $wpdb;

	foreach ( array( 'usercraft_options', 'usercraft_version', 'usercraft_login_lockouts', 'usercraft_license' ) as $usercraft_network_option ) {
		delete_site_option( $usercraft_network_option );
	}

	$usercraft_network_patterns = array(
		$wpdb->esc_like( '_site_transient_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_timeout_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_usercraft_' ) . '%',
		$wpdb->esc_like( '_site_transient_timeout_usercraft_' ) . '%',
	);

	foreach ( $usercraft_network_patterns as $usercraft_network_pattern ) {
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $usercraft_network_pattern ) ); // phpcs:ignore WordPress.DB
	}
} else {
	usercraft_uninstall_site();
}
