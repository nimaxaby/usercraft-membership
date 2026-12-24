<?php
declare(strict_types=1);

/**
 * Installation: pages, shipped forms, directory and options.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Setup.
 */
class Setup {

	/**
	 * Option storing the installed schema version.
	 *
	 * @var string
	 */
	const VERSION_OPTION = 'usercraft_version';

	/**
	 * Install everything needed on activation.
	 *
	 * Pages a screen needs are created here, with an English slug, and each
	 * screen is pointed at its page — so a fresh install has working login,
	 * registration, profile and account pages straight away. A page that
	 * already exists at the wanted address is never copied, claimed or
	 * rewritten: the site owner is taken to *Settings → Pages* to choose it,
	 * and Usercraft then adds the shortcode to that page (asking first if the
	 * page carries another plugin's form).
	 *
	 * @return void
	 */
	public function install() {
		$this->install_options();
		$this->create_forms();
		$this->create_directories();
		$this->create_pages();

		update_option( self::VERSION_OPTION, USERCRAFT_VERSION );

		// Rewrite rules depend on the pages that are in use.
		Usercraft()->cpt()->register();
		Usercraft()->user()->add_rewrite_rules();
		flush_rewrite_rules();

		/**
		 * Fires after Usercraft finished installing.
		 *
		 * @param Setup $setup Setup service.
		 */
		do_action( 'usercraft_installed', $this );
	}

	/**
	 * Create default options without overwriting existing values.
	 *
	 * @return void
	 */
	private function install_options() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( ! is_array( $stored ) || ! $stored ) {
			$defaults = $options->defaults();

			// A membership plugin that installs with registration closed looks
			// broken: the Register page it just made says “Registrations are
			// currently closed” before the owner has touched a setting, and the
			// first test account cannot be made. A new site starts open. A site
			// that already runs the plugin keeps the switch it has, and a site
			// whose WordPress registration was already on stays on.
			$defaults['registrations_open'] = 1;

			add_option( Options::OPTION, $defaults );
			$options->refresh();
		} else {
			$options->refresh();
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
		}

		// Registration was read from WordPress above (or was already stored by
		// this plugin). Applying it back keeps the site's own switch in step
		// from the first request, whichever screen a visitor signs up on.
		update_option( 'users_can_register', (int) $options->get( 'registrations_open', 0 ) );
	}

	/**
	 * Create the pages the screens need, and ask about the ones that exist.
	 *
	 * A page another plugin already published for a screen is never copied or
	 * rewritten here. Activation first asks the site owner — with an admin
	 * notice — whether to use those pages and replace their forms, and only
	 * creates the screens that have no existing page meanwhile. An answer of
	 * “create new pages” makes the missing ones at a free address later, so
	 * either way every screen ends up with a page of its own.
	 *
	 * @return void
	 */
	public function create_pages() {
		$pages      = Usercraft()->pages();
		$candidates = $pages->migration_candidates();

		$pages->queue_migration( $candidates );

		$keys = array_keys( $candidates );

		// The submit and my-posts screens belong to the Front-end submissions
		// add-on: a site without it gets no page holding a form nothing would
		// handle, exactly as it gets no recipe form without the Recipes add-on.
		if ( ! Usercraft()->submission()->enabled() ) {
			$keys = array_values( array_diff( $keys, array( 'submit', 'my_posts' ) ) );
		}

		$result = $pages->create_missing( $keys );

		set_transient(
			'usercraft_pages_created',
			array(
				'created' => (array) $result['created'],
				'review'  => (array) $result['review'],
			),
			5 * MINUTE_IN_SECONDS
		);

		// A page that already existed is reported by the activation notice and
		// on the dashboard; the question waits there. Nothing redirects the
		// owner out of the screen they opened on activation day.
	}

	/**
	 * Create the shipped forms.
	 *
	 * @return void
	 */
	public function create_forms() {
		$forms = Usercraft()->config()->default_forms();

		// The recipe form belongs to the Recipes add-on: a site without it
		// gets no form that would only store values nothing reads.
		if ( ! Usercraft()->recipe()->enabled() ) {
			unset( $forms['recipe'] );
		}

		// The submission form belongs to the Front-end submissions add-on, for
		// the same reason.
		if ( ! Usercraft()->submission()->enabled() ) {
			unset( $forms['post'] );
		}

		foreach ( $forms as $key => $definition ) {
			if ( Usercraft()->forms()->core_form_id( $key ) ) {
				continue;
			}

			$form_id = wp_insert_post(
				array(
					'post_title'  => $definition['title'],
					'post_type'   => CPT::FORM,
					'post_status' => 'publish',
				)
			);

			if ( ! $form_id || is_wp_error( $form_id ) ) {
				continue;
			}

			update_post_meta( $form_id, '_usercraft_mode', $definition['mode'] );
			update_post_meta( $form_id, '_usercraft_fields', $definition['fields'] );

			foreach ( array( 'role', 'status', 'post_type', 'post_status', 'template', 'redirect' ) as $meta ) {
				if ( ! empty( $definition[ $meta ] ) ) {
					update_post_meta( $form_id, '_usercraft_' . $meta, $definition[ $meta ] );
				}
			}

			Usercraft()->forms()->set_core_form( $key, $form_id );
		}
	}

	/**
	 * Create the shipped member directory.
	 *
	 * @return void
	 */
	public function create_directories() {
		if ( Usercraft()->directory()->default_id() ) {
			return;
		}

		$directory_id = wp_insert_post(
			array(
				'post_title'  => __( 'Members', 'usercraft-membership' ),
				'post_type'   => CPT::DIRECTORY,
				'post_status' => 'publish',
			)
		);

		if ( ! $directory_id || is_wp_error( $directory_id ) ) {
			return;
		}

		update_post_meta( $directory_id, '_usercraft_settings', Usercraft()->config()->directory_defaults() );
		update_option( 'usercraft_core_directory', $directory_id );
	}

	/**
	 * Run pending upgrade routines.
	 *
	 * @return void
	 */
	public function maybe_upgrade() {
		$installed = get_option( self::VERSION_OPTION );

		if ( USERCRAFT_VERSION === $installed ) {
			return;
		}

		// The identifiers this plugin stores were spelled `uc_` once — two
		// letters, below the four the plugin directory asks for — and 1.1.0
		// spells every one of them out. The rename runs before anything else
		// here on purpose: the routines below read the stored meta of the
		// shipped forms, directory and pages, and they would see none of it if
		// they ran first.
		if ( version_compare( (string) $installed, '1.1.0', '<' ) ) {
			$this->migrate_identifiers();
		}

		// Make sure the shipped forms and the directory exist. Both routines are
		// idempotent, so this also adds the defaults introduced by an update (for
		// example the WP Recipe Maker submission form). Pages are *not* touched:
		// an update never publishes a page into somebody's site, and a site that
		// already points its screens at pages keeps them exactly as they are.
		$this->create_forms();
		$this->create_directories();

		if ( version_compare( (string) $installed, '0.3.0', '<' ) ) {
			$this->migrate_to_030();
		}

		if ( version_compare( (string) $installed, '0.4.0', '<' ) ) {
			$this->migrate_to_040();
		}

		if ( version_compare( (string) $installed, '0.5.0', '<' ) ) {
			$this->migrate_to_050();
		}

		if ( version_compare( (string) $installed, '0.6.0', '<' ) ) {
			$this->migrate_to_060();
		}

		if ( version_compare( (string) $installed, '0.10.1', '<' ) ) {
			$this->migrate_to_0101();
		}

		if ( version_compare( (string) $installed, '0.12.1', '<' ) ) {
			$this->migrate_to_0121();
		}

		if ( version_compare( (string) $installed, '0.12.2', '<' ) ) {
			$this->migrate_to_0122();
		}

		if ( version_compare( (string) $installed, '0.12.3', '<' ) ) {
			$this->migrate_to_0123();
		}

		if ( version_compare( (string) $installed, '0.13.0', '<' ) ) {
			$this->migrate_to_0130();
		}

		if ( version_compare( (string) $installed, '0.13.3', '<' ) ) {
			$this->migrate_to_0133();
		}

		if ( version_compare( (string) $installed, '0.14.1', '<' ) ) {
			$this->migrate_to_0141();
		}

		// Profile addresses depend on rules that are stored in the database, and
		// an update never runs the activation hook. Throwing the stored set away
		// is what a release should do: WordPress rebuilds it on the next request,
		// when every rule of the site and of its other plugins is registered.
		// Flushing here instead would save a *partial* set — this runs early on
		// `init` — and that is what turned existing addresses into 404s.
		usercraft_refresh_rewrite_rules();

		// An update never runs the activation hook, so the background jobs are
		// put back here: a site that upgraded keeps the schedule it had, and one
		// whose events were lost gets them again.
		if ( ! wp_next_scheduled( 'usercraft_cron' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'usercraft_cron' );
		}

		update_option( self::VERSION_OPTION, USERCRAFT_VERSION );

		/**
		 * Fires when the stored version differs from the plugin version.
		 *
		 * @param string $installed Previously stored version.
		 */
		do_action( 'usercraft_upgrade', $installed );
	}

	/**
	 * Carry stored data from the old `uc_` identifiers to `usercraft_`.
	 *
	 * Only keys this plugin wrote are touched: the lists below are the exact
	 * keys earlier releases used, so a key another plugin happens to keep under
	 * the same short prefix is left where it is. Nothing is overwritten — a row
	 * whose new key already exists is simply left alone, and the value that is
	 * there now wins.
	 *
	 * The two role slugs are stored in far more places than a key list can
	 * name (WordPress's own role table, every member's capabilities, the
	 * default-role option, per-role settings, visibility rules and a form built
	 * for one role), so they are renamed through the role API and the settings
	 * are walked once.
	 *
	 * The post types are part of it too. A post keeps the type it was written
	 * with, and `usercraft_form` is a different type from `uc_form`: without
	 * the rename the shipped forms and the directory would vanish from their
	 * screens and be created a second time beside the old ones.
	 *
	 * @return void
	 */
	private function migrate_identifiers() {
		global $wpdb;

		$roles = array(
			'uc_member'  => 'usercraft_member',
			'uc_pending' => 'usercraft_pending',
		);

		foreach ( array(
			'uc_form'      => CPT::FORM,
			'uc_directory' => CPT::DIRECTORY,
		) as $old => $new ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rename of the plugin's own posts; there is no API that changes a post's type in place.
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->posts} SET post_type = %s WHERE post_type = %s", $new, $old ) );
		}

		$user_meta = array(
			'uc_activation_expires'    => 'usercraft_activation_expires',
			'uc_activation_token'      => 'usercraft_activation_token',
			'uc_avatar'                => 'usercraft_avatar',
			'uc_bookmarks'             => 'usercraft_bookmarks',
			'uc_cover'                 => 'usercraft_cover',
			'uc_cover_position'        => 'usercraft_cover_position',
			'uc_display_name_custom'   => 'usercraft_display_name_custom',
			'uc_email_code'            => 'usercraft_email_code',
			'uc_hide_from_lower'       => 'usercraft_hide_from_lower',
			'uc_hide_presence'         => 'usercraft_hide_presence',
			'uc_in_directory'          => 'usercraft_in_directory',
			'uc_last_seen'             => 'usercraft_last_seen',
			'uc_migrated_posts'        => 'usercraft_migrated_posts',
			'uc_points'                => 'usercraft_points',
			'uc_posts_rating'          => 'usercraft_posts_rating',
			'uc_privacy'               => 'usercraft_privacy',
			'uc_privacy_roles'         => 'usercraft_privacy_roles',
			'uc_profile_change'        => 'usercraft_profile_change',
			'uc_rating'                => 'usercraft_rating',
			'uc_rating_votes'          => 'usercraft_rating_votes',
			'uc_registered'            => 'usercraft_registered',
			'uc_role'                  => 'usercraft_role',
			'uc_show_bookmarks'        => 'usercraft_show_bookmarks',
			'uc_social_links'          => 'usercraft_social_links',
			'uc_status'                => 'usercraft_status',
			'uc_trophies'              => 'usercraft_trophies',
			'uc_trophies_granted'      => 'usercraft_trophies_granted',
			'uc_verified'              => 'usercraft_verified',
			'uc_verified_at'           => 'usercraft_verified_at',
			'uc_verification_docs'     => 'usercraft_verification_docs',
			'uc_verification_note'     => 'usercraft_verification_note',
			'uc_verification_status'   => 'usercraft_verification_status',
		);

		$post_meta = array(
			'_uc_bookmark_position'       => '_usercraft_bookmark_position',
			'_uc_bookmark_show'           => '_usercraft_bookmark_show',
			'_uc_bookmark_style'          => '_usercraft_bookmark_style',
			'_uc_content_backup'          => '_usercraft_content_backup',
			'_uc_content_backup_time'     => '_usercraft_content_backup_time',
			'_uc_core_page'               => '_usercraft_core_page',
			'_uc_delete_request'          => '_usercraft_delete_request',
			'_uc_edit_request'            => '_usercraft_edit_request',
			'_uc_fields'                  => '_usercraft_fields',
			'_uc_menu_visibility'         => '_usercraft_menu_visibility',
			'_uc_menu_visibility_roles'   => '_usercraft_menu_visibility_roles',
			'_uc_mode'                    => '_usercraft_mode',
			'_uc_post_status'             => '_usercraft_post_status',
			'_uc_post_type'               => '_usercraft_post_type',
			'_uc_rating'                  => '_usercraft_rating',
			'_uc_rating_votes'            => '_usercraft_rating_votes',
			'_uc_redirect'                => '_usercraft_redirect',
			'_uc_restrict'                => '_usercraft_restrict',
			'_uc_restrict_roles'          => '_usercraft_restrict_roles',
			'_uc_role'                    => '_usercraft_role',
			'_uc_settings'                => '_usercraft_settings',
			'_uc_status'                  => '_usercraft_status',
			'_uc_submission'              => '_usercraft_submission',
			'_uc_template'                => '_usercraft_template',
			'_uc_uploader'                => '_usercraft_uploader',
		);

		foreach ( $user_meta as $old => $new ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rename of the plugin's own rows; there is no API that renames a meta key.
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->usermeta} SET meta_key = %s WHERE meta_key = %s", $new, $old ) );
		}

		foreach ( $post_meta as $old => $new ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rename of the plugin's own rows; there is no API that renames a meta key.
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_key = %s WHERE meta_key = %s", $new, $old ) );
		}

		// Two families of member meta are keyed by whatever they belong to (a
		// mail type, a post type), so they are matched by prefix.
		foreach ( array( 'uc_notify_', 'uc_show_' ) as $prefix ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rename of the plugin's own rows; there is no API that renames a meta key.
			$keys = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );

			foreach ( (array) $keys as $key ) {
				// Drop the short `uc_` only: the family stays part of the name, so
				// `uc_notify_comment` becomes `usercraft_notify_comment`, which is
				// the key the rest of the plugin reads.
				$new = 'usercraft_' . substr( (string) $key, 3 );

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rename of the plugin's own rows; there is no API that renames a meta key.
				$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->usermeta} SET meta_key = %s WHERE meta_key = %s", $new, $key ) );
			}
		}

		foreach ( $roles as $old => $new ) {
			$role = get_role( $old );

			if ( ! $role ) {
				continue;
			}

			// `WP_Role::$name` is the slug. The human name is kept in the role
			// table, and a renamed role has to keep it — otherwise the Members
			// screen would list `usercraft_member` instead of “Member”.
			$table = wp_roles()->roles;
			$label = isset( $table[ $old ]['name'] ) ? $table[ $old ]['name'] : $old;

			if ( ! get_role( $new ) ) {
				add_role( $new, $label, $role->capabilities );
			}

			$members = get_users(
				array(
					'role'   => $old,
					'fields' => 'ID',
					'number' => -1,
				)
			);

			foreach ( $members as $member_id ) {
				$member = new \WP_User( (int) $member_id );
				$member->remove_role( $old );
				$member->add_role( $new );
			}

			remove_role( $old );
		}

		// Some values are a role slug themselves rather than keyed by one: the
		// role a member is meant to get, the roles a profile, menu entry or
		// post is limited to, and a directory's own role lists.
		foreach ( array( 'usercraft_role', 'usercraft_privacy_roles' ) as $key ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rewrite of the plugin's own rows.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s", $key ) );

			foreach ( (array) $ids as $id ) {
				$value = get_user_meta( (int) $id, $key, true );
				$clean = $this->replace_role_slugs( $value, $roles );

				if ( $clean !== $value ) {
					update_user_meta( (int) $id, $key, $clean );
				}
			}
		}

		foreach ( array( '_usercraft_role', '_usercraft_restrict_roles', '_usercraft_menu_visibility_roles', '_usercraft_settings' ) as $key ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- a one-time rewrite of the plugin's own rows.
			$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", $key ) );

			foreach ( (array) $ids as $id ) {
				$value = get_post_meta( (int) $id, $key, true );
				$clean = $this->replace_role_slugs( $value, $roles );

				if ( $clean !== $value ) {
					update_post_meta( (int) $id, $key, $clean );
				}
			}
		}

		$options = Usercraft()->options();
		$changed = array();

		// Role slugs the settings keep inside their values: the default role
		// itself, the two visibility lists, and the per-role field rules.
		foreach ( array( 'default_role', 'profile_visibility_roles', 'directory_visibility_roles', 'field_visibility' ) as $key ) {
			$value = $options->get( $key );
			$clean = $this->replace_role_slugs( $value, $roles );

			if ( $clean !== $value ) {
				$changed[ $key ] = $clean;
			}
		}

		if ( $changed ) {
			$options->update_many( $changed );
		}

		// Per-role behaviour is keyed by the role slug itself.
		$meta = get_option( Roles::META_OPTION, array() );

		if ( is_array( $meta ) && $meta ) {
			$clean = array();

			foreach ( $meta as $slug => $behaviour ) {
				$clean[ isset( $roles[ $slug ] ) ? $roles[ $slug ] : $slug ] = $behaviour;
			}

			if ( $clean !== $meta ) {
				update_option( Roles::META_OPTION, $clean );
			}
		}

		// The two roles must exist even on a site that never activated the
		// plugin with the new name, and the routine is idempotent.
		Usercraft()->roles()->install();
	}

	/**
	 * Replace a role slug inside a stored settings value.
	 *
	 * @param mixed                $value Stored value (string, array or scalar).
	 * @param array<string,string> $roles Old slug => new slug.
	 * @return mixed
	 */
	private function replace_role_slugs( $value, array $roles ) {
		if ( is_array( $value ) ) {
			$clean = array();

			foreach ( $value as $key => $item ) {
				$key           = is_string( $key ) && isset( $roles[ $key ] ) ? $roles[ $key ] : $key;
				$clean[ $key ] = $this->replace_role_slugs( $item, $roles );
			}

			return $clean;
		}

		if ( is_string( $value ) && isset( $roles[ $value ] ) ) {
			return $roles[ $value ];
		}

		return $value;
	}

	/**
	 * Upgrade routine for 0.3.0.
	 *
	 * - Enables the new account tabs (bookmarks, verification).
	 * - Refreshes the shipped recipe form: the ingredient and instruction lists
	 *   became repeaters, a resting time was added, and the nutrition and total
	 *   time inputs are gone (the total is now calculated and nutrition is read
	 *   from the ingredients by WP Recipe Maker).
	 *
	 * @return void
	 */
	private function migrate_to_030() {
		$options = Usercraft()->options();

		$tabs = (array) $options->get( 'account_tabs', array() );
		foreach ( array( 'bookmarks', 'verification' ) as $tab ) {
			if ( ! in_array( $tab, $tabs, true ) ) {
				$tabs[] = $tab;
			}
		}
		$options->update_many( array( 'account_tabs' => array_values( $tabs ) ) );

		$form_id = Usercraft()->forms()->core_form_id( 'recipe' );
		if ( ! $form_id ) {
			return;
		}

		$raw = get_post_meta( $form_id, '_usercraft_fields', true );
		if ( ! is_array( $raw ) || ! $raw ) {
			return;
		}

		$ids = array();
		foreach ( $raw as $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$ids[] = $item['id'];
			} elseif ( is_string( $item ) ) {
				$ids[] = $item;
			}
		}

		// Only touch the form while it still looks like the shipped one.
		if ( ! in_array( 'recipe_ingredients', $ids, true ) ) {
			return;
		}

		$has_rest = in_array( 'recipe_rest_time', $ids, true );
		$fields   = array();

		foreach ( $raw as $item ) {
			$id = is_array( $item ) && isset( $item['id'] ) ? $item['id'] : ( is_string( $item ) ? $item : '' );
			if ( '' === $id || in_array( $id, array( 'recipe_nutrition', 'recipe_total_time' ), true ) ) {
				continue;
			}

			$fields[] = is_array( $item ) ? $item : array( 'id' => $id );

			if ( 'recipe_cook_time' === $id && ! $has_rest ) {
				$fields[] = array( 'id' => 'recipe_rest_time' );
			}
		}

		update_post_meta( $form_id, '_usercraft_fields', $fields );
	}

	/**
	 * Upgrade routine for 0.4.0.
	 *
	 * - Seeds the options introduced in 0.4.0 (capital-letter and
	 *   letters-and-numbers password rules, online status, the profile social
	 *   network section and the bookmark button design).
	 * - Adds the social-network section to the shipped profile form when the
	 *   form still matches the shipped list from 0.3.0, so existing sites get
	 *   it without editing the form by hand.
	 *
	 * @return void
	 */
	private function migrate_to_040() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}

		$form_id = Usercraft()->forms()->core_form_id( 'profile' );
		if ( ! $form_id ) {
			return;
		}

		$raw = get_post_meta( $form_id, '_usercraft_fields', true );
		if ( ! is_array( $raw ) || ! $raw ) {
			return;
		}

		$ids = array();
		foreach ( $raw as $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) ) {
				$ids[] = $item['id'];
			} elseif ( is_string( $item ) ) {
				$ids[] = $item;
			}
		}

		if ( in_array( 'social_links', $ids, true ) ) {
			return;
		}

		// A bare id resolves to the full shipped definition on read.
		$raw[] = array( 'id' => 'social_links' );
		update_post_meta( $form_id, '_usercraft_fields', $raw );
	}

	/**
	 * Upgrade routine for 0.5.0.
	 *
	 * - Seeds the new options (the privacy policy page next to the terms page,
	 *   plus the two refresh intervals the account screens use).
	 * - Moves the username to the top of the shipped registration form and pins
	 *   every field's position, so the order stays the same on sites that were
	 *   installed before this release.
	 * - Refreshes the stored social-link values: the form now asks for a
	 *   username, and older rows carried a full URL.
	 *
	 * @return void
	 */
	private function migrate_to_050() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}

		$form_id = Usercraft()->forms()->core_form_id( 'register' );
		if ( $form_id ) {
			$raw = get_post_meta( $form_id, '_usercraft_fields', true );

			if ( is_array( $raw ) && $raw ) {
				$order    = array( 'user_login', 'user_email', 'password', 'password_confirm', 'first_name', 'last_name', 'terms' );
				$existing = array();

				foreach ( $raw as $item ) {
					$id = is_array( $item ) && isset( $item['id'] ) ? $item['id'] : ( is_string( $item ) ? $item : '' );
					if ( '' === $id ) {
						continue;
					}
					$existing[ $id ] = is_array( $item ) ? $item : array( 'id' => $id );
				}

				// Only the shipped set is reordered; a form the site owner built
				// by hand is left exactly as it is.
				$shipped = array_diff( array_keys( $existing ), $order ) === array() && array_diff( $order, array_keys( $existing ) ) === array();

				if ( $shipped ) {
					$fields   = array();
					$position = 10;

					foreach ( $order as $id ) {
						$field             = $existing[ $id ];
						$field['position'] = $position;
						$fields[]          = $field;
						$position         += 10;
					}

					update_post_meta( $form_id, '_usercraft_fields', $fields );
				}
			}
		}

		// Social links became username-based; make sure stored rows stay links.
		$users = get_users(
			array(
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
				'meta_key' => Social_Links::LINKS_META,
				'fields'   => 'ID',
				'number'   => 500,
			)
		);

		foreach ( $users as $user_id ) {
			$links = Usercraft()->social_links()->links( $user_id );
			if ( $links ) {
				update_user_meta( $user_id, Social_Links::LINKS_META, $links );
			}
		}
	}

	/**
	 * Upgrade routine for 0.6.0.
	 *
	 * - Seeds the appearance sub-option that lets Usercraft inherit the active
	 *   theme's colours and dark mode.
	 * - Drops the recipe author box from the shipped recipe form: the member who
	 *   submits a recipe is its author, and the display name is stored on save.
	 *
	 * @return void
	 */
	private function migrate_to_060() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}

		// Appearance settings live in a nested array, which the top-level merge
		// above cannot reach: merge the new keys into the stored map by hand.
		$defaults   = Usercraft()->config()->defaults();
		$appearance = $options->get( 'appearance', array() );

		$options->update(
			'appearance',
			array_merge(
				isset( $defaults['appearance'] ) ? (array) $defaults['appearance'] : array(),
				is_array( $appearance ) ? $appearance : array()
			)
		);

		$this->prune_recipe_author_field();
	}

	/**
	 * Upgrade routine for 0.10.1.
	 *
	 * - Puts the first and last name right after the username on the shipped
	 *   registration form and makes them optional, on sites installed before
	 *   this release too.
	 * - Gives every tab a position, so the account/profile tab settings start
	 *   from the order the site actually shows instead of an empty list.
	 * - Lets the shipped directory follow the site-wide member-card list.
	 * - Turns the password rules on: they are now always enforced.
	 *
	 * @return void
	 */
	private function migrate_to_0101() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}

		$options->update_many(
			array(
				'password_require_number'  => 1,
				'password_require_upper'   => 1,
				'password_require_special' => 1,
				'password_alnum_only'      => 1,
			)
		);

		// Tab order: keep what the owner chose, give the rest their current spot,
		// and store the result as the list of tabs in the order they are shown.
		// The stored shape used to differ between a fresh install (a list) and a
		// saved screen (a position per tab), which is why a moved tab sometimes
		// came back where it started.
		foreach ( array( 'account_tab_order' => 'account_tabs', 'profile_tab_order' => 'profile_tabs' ) as $order_key => $tabs_key ) {
			$enabled   = array_values( (array) $options->get( $tabs_key, array() ) );
			$positions = usercraft_tab_positions( (array) $options->get( $order_key, array() ) );
			$clean     = array();

			foreach ( $enabled as $slug ) {
				$slug = sanitize_key( $slug );

				if ( ! $slug || isset( $clean[ $slug ] ) ) {
					continue;
				}

				$clean[ $slug ] = isset( $positions[ $slug ] ) ? (int) $positions[ $slug ] : count( $clean ) + 1;
			}

			asort( $clean );

			$options->update( $order_key, array_values( array_keys( $clean ) ) );
		}

		$this->migrate_register_names();
		$this->migrate_directory_card_fields();
	}

	/**
	 * Move the names under the username on a form that is still shipped.
	 *
	 * Only a field list that matches the shipped one is rewritten, so a form the
	 * owner edited is never touched.
	 *
	 * @return void
	 */
	private function migrate_register_names() {
		$form_id = Usercraft()->forms()->core_form_id( 'register' );

		if ( ! $form_id ) {
			return;
		}

		$raw = get_post_meta( $form_id, '_usercraft_fields', true );

		if ( ! is_array( $raw ) || ! $raw ) {
			return;
		}

		$order    = array( 'user_login', 'first_name', 'last_name', 'user_email', 'password', 'password_confirm', 'terms' );
		$existing = array();

		foreach ( $raw as $item ) {
			$id = is_array( $item ) && isset( $item['id'] ) ? (string) $item['id'] : ( is_string( $item ) ? $item : '' );

			if ( '' === $id ) {
				continue;
			}

			$existing[ $id ] = is_array( $item ) ? $item : array( 'id' => $id );
		}

		$keys = array_keys( $existing );

		// The shipped set only: a custom field means the owner built this form.
		if ( array_diff( $keys, $order ) || array_diff( $order, $keys ) ) {
			return;
		}

		$fields   = array();
		$position = 10;

		foreach ( $order as $id ) {
			$field = $existing[ $id ];

			if ( in_array( $id, array( 'first_name', 'last_name' ), true ) ) {
				$field['required'] = 0;
			}

			$field['position'] = $position;
			$fields[]          = $field;
			$position         += 10;
		}

		update_post_meta( $form_id, '_usercraft_fields', $fields );
	}

	/**
	 * Let an untouched shipped directory follow the site-wide card list.
	 *
	 * Directory settings written before this release always carried their own
	 * list (the shipped default), which is why the site-wide “Member card
	 * details” setting appeared to do nothing. An untouched directory now
	 * inherits it; a directory the owner changed keeps its own list.
	 *
	 * @return void
	 */
	private function migrate_directory_card_fields() {
		$ids = get_posts(
			array(
				'post_type'        => CPT::DIRECTORY,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
				'numberposts'      => -1,
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);

		foreach ( $ids as $directory_id ) {
			$settings = get_post_meta( $directory_id, '_usercraft_settings', true );

			if ( ! is_array( $settings ) || empty( $settings['card_fields'] ) ) {
				continue;
			}

			// Only the list the previous release shipped is cleared: a list the
			// owner built by hand is a decision and is left alone.
			if ( array( 'first_name', 'last_name', 'country' ) === array_values( (array) $settings['card_fields'] ) ) {
				$settings['card_fields'] = array();
				update_post_meta( $directory_id, '_usercraft_settings', $settings );
			}
		}
	}

	/**
	 * Upgrade routine for 0.12.1.
	 *
	 * - Reads the site's registration switch once and stores it, so the plugin
	 *   owns registration from this release on instead of asking WordPress a
	 *   question it never offered a way to answer.
	 * - Adds the bookmarks tab to the profile of sites that already chose their
	 *   tabs, in the list and in the order.
	 *
	 * @return void
	 */
	private function migrate_to_0121() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		// Only the keys this site does not have yet are seeded; the seeding of
		// `registrations_open` is the one read of WordPress's own setting.
		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}

		if ( ! Usercraft()->bookmarks()->enabled() ) {
			return;
		}

		$tabs = array_values( (array) $options->get( 'profile_tabs', array() ) );
		if ( ! in_array( 'bookmarks', $tabs, true ) ) {
			$tabs[] = 'bookmarks';
			$options->update( 'profile_tabs', $tabs );
		}

		$order = array_values( (array) $options->get( 'profile_tab_order', array() ) );
		if ( ! in_array( 'bookmarks', $order, true ) ) {
			$order[] = 'bookmarks';
			$options->update( 'profile_tab_order', $order );
		}
	}

	/**
	 * Upgrade routine for 0.12.2.
	 *
	 * - Adds the settings introduced with the member privacy controls and the
	 *   moderated deletions to sites that already stored their options, without
	 *   touching a value the site owner already has.
	 *
	 * @return void
	 */
	private function migrate_to_0122() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}
	}

	/**
	 * Upgrade routine for 0.12.3.
	 *
	 * - Adds the reviewed-edits switch to sites that already stored their
	 *   options, without touching a value the site owner already has.
	 *
	 * @return void
	 */
	private function migrate_to_0123() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}
	}

	/**
	 * Upgrade routine for 0.13.0.
	 *
	 * - Profile visibility now follows the role levels: the member's own
	 *   audience choice is gone from the account screen. A member who had
	 *   narrowed their audience keeps that intent as “hide from the levels
	 *   below my own”.
	 * - The request flow ships with new email templates; they are added to a
	 *   stored list that was saved before they existed.
	 *
	 * @return void
	 */
	private function migrate_to_0130() {
		$options = Usercraft()->options();
		$stored  = get_option( Options::OPTION, array() );

		if ( is_array( $stored ) && $stored ) {
			unset( $stored['privacy_member_control'], $stored['privacy_options'] );

			$emails = isset( $stored['emails'] ) && is_array( $stored['emails'] ) ? $stored['emails'] : array();
			foreach ( Usercraft()->config()->email_defaults() as $key => $default ) {
				if ( ! isset( $emails[ $key ] ) ) {
					$emails[ $key ] = $default;
				}
			}

			$stored['emails'] = $emails;
			update_option( Options::OPTION, $stored );

			$options->refresh();
			$options->update_many( array_diff_key( $options->defaults(), $stored ) );
			$options->refresh();
		}

		$users = get_users(
			array(
				'meta_key'     => 'usercraft_privacy', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare' => 'EXISTS',
				'fields'       => 'ID',
				'number'       => -1,
			)
		);

		foreach ( (array) $users as $user_id ) {
			$privacy = (string) get_user_meta( (int) $user_id, 'usercraft_privacy', true );

			if ( in_array( $privacy, array( 'logged_in', 'roles', 'private' ), true ) ) {
				update_user_meta( (int) $user_id, 'usercraft_hide_from_lower', 1 );
			}
		}
	}

	/**
	 * Upgrade routine for 0.13.3.
	 *
	 * - The website is one of the networks in the social repeater now, so it is
	 *   added to the offered networks of a site that narrowed that list before
	 *   it existed. A site that kept every network needs nothing.
	 * - The profile form loses the website box it used to carry, and keeps every
	 *   other row exactly where the owner put it.
	 *
	 * @return void
	 */
	private function migrate_to_0133() {
		$options  = Usercraft()->options();
		$networks = array_values( array_filter( array_map( 'sanitize_key', (array) $options->get( 'profile_social_networks', array() ) ) ) );

		// An empty list means “every network”, which already includes the
		// website: only a narrowed list has to be widened.
		if ( $networks && ! in_array( 'website', $networks, true ) ) {
			$networks[] = 'website';
			$options->update( 'profile_social_networks', array_values( $networks ) );
		}

		$form_id = Usercraft()->forms()->core_form_id( 'profile' );

		if ( ! $form_id ) {
			return;
		}

		$raw = get_post_meta( $form_id, '_usercraft_fields', true );

		if ( ! is_array( $raw ) || ! $raw ) {
			return;
		}

		$ids = array();
		foreach ( $raw as $item ) {
			$ids[] = is_array( $item ) && isset( $item['id'] ) ? (string) $item['id'] : ( is_string( $item ) ? $item : '' );
		}

		if ( ! in_array( 'website', $ids, true ) ) {
			return;
		}

		// A form the owner arranged differently is theirs: only a field list
		// that still matches the shipped one is rewritten, so a box the owner
		// added back on purpose is never taken away.
		$shipped = array();
		foreach ( Usercraft()->config()->default_forms()['profile']['fields'] as $field ) {
			$shipped[] = (string) $field['id'];
		}

		if ( array_values( array_diff( $ids, array( 'website' ) ) ) !== $shipped ) {
			return;
		}

		$fields = array();
		foreach ( $raw as $item ) {
			$id = is_array( $item ) && isset( $item['id'] ) ? (string) $item['id'] : ( is_string( $item ) ? $item : '' );

			if ( 'website' === $id ) {
				continue;
			}

			$fields[] = $item;
		}

		update_post_meta( $form_id, '_usercraft_fields', $fields );
	}

	/**
	 * Upgrade routine for 0.14.1.
	 *
	 * The cover shape menu offers strips only now: the square and the photo
	 * shape are gone from the list. A site that picked one of them keeps the
	 * choice it made as closely as the list allows — 16:9 is the closest shape
	 * still offered — instead of dropping back to a shape it never chose.
	 *
	 * @return void
	 */
	private function migrate_to_0141() {
		$options = Usercraft()->options();
		$map     = array(
			'square' => 'video',
			'photo'  => 'video',
		);
		$changed = array();

		foreach ( array( 'cover_ratio_desktop', 'cover_ratio_tablet', 'cover_ratio_mobile' ) as $key ) {
			$value = (string) $options->get( $key, '' );

			if ( isset( $map[ $value ] ) ) {
				$changed[ $key ] = $map[ $value ];
			}
		}

		if ( $changed ) {
			$options->update_many( $changed );
		}
	}

	/**
	 * Remove the recipe author box from a form that still matches the shipped one.
	 *
	 * A form the site owner has edited is left exactly as it is: only a field
	 * list identical to the shipped one, apart from the box itself, is rewritten.
	 * The field definition stays registered, so anyone who wants to ask for a
	 * different author name can add it back from the form builder.
	 *
	 * @return void
	 */
	public function prune_recipe_author_field() {
		$form_id = Usercraft()->forms()->core_form_id( 'recipe' );

		if ( ! $form_id ) {
			return;
		}

		$raw = get_post_meta( $form_id, '_usercraft_fields', true );

		if ( ! is_array( $raw ) || ! $raw ) {
			return;
		}

		$ids = array();
		foreach ( $raw as $item ) {
			$ids[] = is_array( $item ) && isset( $item['id'] ) ? (string) $item['id'] : ( is_string( $item ) ? $item : '' );
		}

		if ( ! in_array( 'recipe_author_name', $ids, true ) ) {
			return;
		}

		$shipped = array();
		foreach ( Usercraft()->config()->default_forms()['recipe']['fields'] as $field ) {
			$shipped[] = (string) $field['id'];
		}

		// Everything but the author box still matching the shipped order means
		// nobody has touched this form.
		if ( array_values( array_diff( $ids, array( 'recipe_author_name' ) ) ) !== $shipped ) {
			return;
		}

		$fields = array();
		foreach ( $raw as $item ) {
			$id = is_array( $item ) && isset( $item['id'] ) ? (string) $item['id'] : ( is_string( $item ) ? $item : '' );

			if ( 'recipe_author_name' === $id ) {
				continue;
			}

			$fields[] = $item;
		}

		update_post_meta( $form_id, '_usercraft_fields', $fields );
	}

	/**
	 * Reset the shipped forms/pages (used by the admin "reset" tool).
	 *
	 * @return void
	 */
	public function recreate_defaults() {
		delete_option( Forms::CORE_OPTION );
		delete_option( 'usercraft_core_directory' );
		$this->create_forms();
		$this->create_directories();
	}
}
