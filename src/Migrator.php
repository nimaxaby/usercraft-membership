<?php
declare(strict_types=1);

/**
 * Member migration from other membership plugins.
 *
 * A site that already has members somewhere else should not have to ask them
 * to register again. This service reads the member records another membership
 * plugin left in the database — Ultimate Member's user meta, Simple
 * Membership's own table, Paid Memberships Pro's membership rows, or simply a
 * WordPress role — and gives those users a Usercraft account: a status, the
 * Usercraft member role and the profile fields the source holds.
 *
 * Three rules the whole feature follows:
 *  - nothing is deleted: the old role and the old data stay where they are;
 *  - nothing is overwritten: a value the site already has wins;
 *  - every imported user is marked, so running the migration twice changes
 *    nothing the second time.
 *
 * @package Usercraft
 */

namespace Usercraft;

use Usercraft\Admin\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migrator.
 */
class Migrator {

	/**
	 * User meta marking the source an account was imported from.
	 *
	 * @var string
	 */
	const MARK = '_usercraft_migrated_from';

	/**
	 * User meta holding when that import happened.
	 *
	 * @var string
	 */
	const MARK_TIME = '_usercraft_migrated_at';

	/**
	 * User meta keeping the membership level the source had, for reference.
	 *
	 * @var string
	 */
	const MARK_LEVEL = '_usercraft_migrated_level';

	/**
	 * How many members one request imports.
	 *
	 * Kept small enough that a shared host finishes the request comfortably;
	 * the screen offers a Continue button for the rest.
	 *
	 * @var int
	 */
	const PER_REQUEST = 50;

	/**
	 * Register the request handler.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_usercraft_migrate_members', array( $this, 'handle' ) );
	}

	/**
	 * The membership plugins this release knows how to read.
	 *
	 * @return array<string,array>
	 */
	public function sources() {
		$sources = array(
			'ultimate_member'      => array(
				'label'  => __( 'Ultimate Member', 'usercraft-membership' ),
				'help'   => __( 'Reads the account status, the first and last name, the biography and the profile photo of every account Ultimate Member stored.', 'usercraft-membership' ),
				'status' => array(
					'approved'                    => 'approved',
					'awaiting_admin_review'       => 'pending',
					'awaiting_email_confirmation' => 'email',
					'inactive'                    => 'deactivated',
					'rejected'                    => 'rejected',
				),
			),
			'simple_membership'    => array(
				'label'  => __( 'Simple Membership', 'usercraft-membership' ),
				'help'   => __( 'Reads the member table: account state, first and last name, phone, city, country, website and the membership level.', 'usercraft-membership' ),
				'status' => array(
					'active'   => 'approved',
					'pending'  => 'pending',
					'inactive' => 'deactivated',
					'expired'  => 'deactivated',
				),
			),
			'paid_memberships_pro' => array(
				'label'  => __( 'Paid Memberships Pro', 'usercraft-membership' ),
				'help'   => __( 'Reads the members whose membership is active, together with the level name.', 'usercraft-membership' ),
				'status' => array(
					'active' => 'approved',
				),
			),
			'role'                 => array(
				'label'  => __( 'A WordPress role', 'usercraft-membership' ),
				'help'   => __( 'Turns every user who holds one WordPress role into a UserCraft member. Useful for a site that just used roles.', 'usercraft-membership' ),
				'option' => 'role',
				'status' => array(),
			),
		);

		/**
		 * Filter the membership sources offered for migration.
		 *
		 * @param array $sources Source slug => definition.
		 */
		return apply_filters( 'usercraft_migration_sources', $sources );
	}

	/**
	 * Is the data of a source present in this database?
	 *
	 * @param string $source Source slug.
	 * @return bool
	 */
	public function detected( $source ) {
		global $wpdb;

		switch ( $source ) {
			case 'ultimate_member':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no WordPress API covers this lookup; a one-off lookup whose answer must be current; caching it would return stale data.
				return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s LIMIT 1", 'account_status' ) );

			case 'simple_membership':
				return $this->table_exists( $this->table( 'swpm_members_tbl' ) );

			case 'paid_memberships_pro':
				return $this->table_exists( $this->table( 'pmpro_memberships_users' ) );

			case 'role':
				return true;
		}

		/**
		 * Filter whether an add-on source finds its data here.
		 *
		 * @param bool   $found  Whether the data is present.
		 * @param string $source Source slug.
		 */
		return (bool) apply_filters( 'usercraft_migration_detected', false, $source );
	}

	/**
	 * Does a table exist in this database?
	 *
	 * @param string $table Table name, prefix included.
	 * @return bool
	 */
	private function table_exists( $table ) {
		global $wpdb;

		// The name is built here from the prefix, and the query is prepared.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no WordPress API covers this lookup; a one-off lookup whose answer must be current; caching it would return stale data.
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

		return $found === $table;
	}

	/**
	 * Name of a table this migration reads, with the site's prefix.
	 *
	 * A table name is an identifier, not a value, so it cannot be bound by a
	 * placeholder. It is therefore built only from the site prefix and a
	 * suffix written in this file — never from a request — and the pattern
	 * check refuses anything that is not a plain table name.
	 *
	 * @param string $suffix Table name without the prefix.
	 * @return string Empty when the suffix is not a safe identifier.
	 */
	private function table( $suffix ) {
		global $wpdb;

		$suffix = (string) $suffix;

		if ( ! preg_match( '/^[a-z0-9_]+$/', $suffix ) ) {
			return '';
		}

		return $wpdb->prefix . $suffix;
	}

	/**
	 * How many accounts a source holds, and how many are already imported.
	 *
	 * @param string $source Source slug.
	 * @param array  $args   Source arguments (for example a role).
	 * @return array<string,int>
	 */
	public function scan( $source, array $args = array() ) {
		$out = array(
			'total'     => 0,
			'imported'  => 0,
			'remaining' => 0,
		);

		foreach ( $this->candidate_ids( $source, $args ) as $user_id ) {
			$user = get_userdata( $user_id );

			// An administrator is never migrated, so counting one as waiting
			// would leave the screen promising work that never happens.
			if ( ! $user || user_can( $user, 'manage_options' ) ) {
				continue;
			}

			++$out['total'];

			if ( get_user_meta( $user_id, self::MARK, true ) ) {
				++$out['imported'];
				continue;
			}

			++$out['remaining'];
		}

		return $out;
	}

	/**
	 * Every account a source holds.
	 *
	 * @param string $source Source slug.
	 * @param array  $args   Source arguments.
	 * @return int[]
	 */
	public function candidate_ids( $source, array $args = array() ) {
		global $wpdb;

		switch ( $source ) {
			case 'ultimate_member':
				$query = new \WP_User_Query(
					array(
						'meta_key'    => 'account_status', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- reading another plugin's rows.
						'fields'      => 'ID',
						'number'      => -1,
						'orderby'     => 'ID',
						'order'       => 'ASC',
						'count_total' => false,
					)
				);

				return array_map( 'absint', (array) $query->get_results() );

			case 'simple_membership':
				$table = $this->table( 'swpm_members_tbl' );

				if ( ! $table || ! $this->table_exists( $table ) ) {
					return array();
				}

				$names = $wpdb->get_col( "SELECT user_name FROM {$table} ORDER BY member_id ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table(), which rejects anything but a plain table name.
				$ids   = array();

				foreach ( (array) $names as $login ) {
					$user = get_user_by( 'login', (string) $login );

					if ( $user ) {
						$ids[] = (int) $user->ID;
					}
				}

				return array_values( array_unique( $ids ) );

			case 'paid_memberships_pro':
				$table = $this->table( 'pmpro_memberships_users' );

				if ( ! $table || ! $this->table_exists( $table ) ) {
					return array();
				}

				$ids = $wpdb->get_col( "SELECT DISTINCT user_id FROM {$table} WHERE status = 'active' ORDER BY user_id ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table(), which rejects anything but a plain table name.

				return array_map( 'absint', (array) $ids );

			case 'role':
				$role = isset( $args['role'] ) ? sanitize_key( $args['role'] ) : '';

				if ( ! $role || ! get_role( $role ) ) {
					return array();
				}

				$query = new \WP_User_Query(
					array(
						'role'        => $role,
						'fields'      => 'ID',
						'number'      => -1,
						'orderby'     => 'ID',
						'order'       => 'ASC',
						'count_total' => false,
					)
				);

				return array_map( 'absint', (array) $query->get_results() );
		}

		/**
		 * Filter the accounts an add-on source found.
		 *
		 * @param int[]  $ids    User ids.
		 * @param string $source Source slug.
		 * @param array  $args   Source arguments.
		 */
		return array_map( 'absint', (array) apply_filters( 'usercraft_migration_candidates', array(), $source, $args ) );
	}

	/**
	 * Import one page of accounts.
	 *
	 * @param string $source Source slug.
	 * @param array  $args   Source arguments.
	 * @param int    $offset Start of the page.
	 * @param int    $limit  Page size.
	 * @return array<string,mixed>
	 */
	public function run( $source, array $args = array(), $offset = 0, $limit = self::PER_REQUEST ) {
		$offset  = max( 0, absint( $offset ) );
		$limit   = max( 1, absint( $limit ) );
		$all     = $this->candidate_ids( $source, $args );
		$page    = array_slice( $all, $offset, $limit );
		$records = $this->records( $source, $page );
		$result  = array(
			'imported' => 0,
			'skipped'  => 0,
			'total'    => count( $all ),
			'next'     => $offset + count( $page ),
			'notes'    => array(),
		);

		foreach ( $page as $user_id ) {
			$outcome = $this->import_user( $source, (int) $user_id, isset( $records[ (int) $user_id ] ) ? $records[ (int) $user_id ] : array() );

			if ( 'imported' === $outcome ) {
				++$result['imported'];
			} else {
				++$result['skipped'];
				$result['notes'][ $outcome ] = isset( $result['notes'][ $outcome ] ) ? $result['notes'][ $outcome ] + 1 : 1;
			}
		}

		$result['done'] = $result['next'] >= $result['total'];

		return $result;
	}

	/**
	 * The extra data a source holds about a page of accounts.
	 *
	 * @param string $source Source slug.
	 * @param int[]  $ids    User ids.
	 * @return array<int,array>
	 */
	public function records( $source, array $ids ) {
		global $wpdb;

		$ids = array_map( 'absint', $ids );
		$out = array();

		if ( ! $ids ) {
			return $out;
		}

		switch ( $source ) {
			case 'ultimate_member':
				foreach ( $ids as $user_id ) {
					$out[ $user_id ] = array(
						'status' => (string) get_user_meta( $user_id, 'account_status', true ),
						'level'  => '',
						'fields' => array(
							'first_name'  => (string) get_user_meta( $user_id, 'first_name', true ),
							'last_name'   => (string) get_user_meta( $user_id, 'last_name', true ),
							'description' => (string) get_user_meta( $user_id, 'description', true ),
						),
						'avatar' => (string) get_user_meta( $user_id, 'profile_photo', true ),
					);
				}

				return $out;

			case 'simple_membership':
				$table = $this->table( 'swpm_members_tbl' );

				if ( ! $table || ! $this->table_exists( $table ) ) {
					return $out;
				}

				// The rows are keyed by a login, not by the WordPress user id, so
				// the page of ids has to be turned back into logins first.
				$logins = array();

				foreach ( $ids as $user_id ) {
					$user = get_userdata( $user_id );

					if ( $user ) {
						$logins[ $user->user_login ] = $user_id;
					}
				}

				if ( ! $logins ) {
					return $out;
				}

				$placeholders = implode( ',', array_fill( 0, count( $logins ), '%s' ) );
				$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_name IN ({$placeholders})", array_keys( $logins ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table(); the logins are placeholders.

				foreach ( (array) $rows as $row ) {
					$login = (string) $row['user_name'];

					if ( ! isset( $logins[ $login ] ) ) {
						continue;
					}

					$out[ (int) $logins[ $login ] ] = array(
						'status' => (string) $row['account_state'],
						'level'  => $this->level_name( 'simple_membership', isset( $row['membership_level'] ) ? absint( $row['membership_level'] ) : 0 ),
						'fields' => array(
							'first_name' => isset( $row['first_name'] ) ? (string) $row['first_name'] : '',
							'last_name'  => isset( $row['last_name'] ) ? (string) $row['last_name'] : '',
							'phone'      => isset( $row['phone'] ) ? (string) $row['phone'] : '',
							'city'       => isset( $row['address_city'] ) ? (string) $row['address_city'] : '',
							'country'    => isset( $row['country'] ) ? (string) $row['country'] : '',
							'website'    => isset( $row['home_page'] ) ? (string) $row['home_page'] : '',
						),
						'avatar' => '',
					);
				}

				return $out;

			case 'paid_memberships_pro':
				$table = $this->table( 'pmpro_memberships_users' );
				$ids   = array_values( array_filter( array_map( 'absint', (array) $ids ) ) );

				if ( ! $table || ! $this->table_exists( $table ) || ! $ids ) {
					return $out;
				}

				// One placeholder per id: the list is data, so it is bound, never
				// pasted into the statement.
				$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, membership_id FROM {$table} WHERE status = 'active' AND user_id IN ({$placeholders}) ORDER BY id ASC", $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table(); the ids are placeholders.

				foreach ( (array) $rows as $row ) {
					$user_id = absint( $row['user_id'] );

					if ( isset( $out[ $user_id ] ) ) {
						continue;
					}

					$out[ $user_id ] = array(
						'status' => 'active',
						'level'  => $this->level_name( 'paid_memberships_pro', absint( $row['membership_id'] ) ),
						'fields' => array(),
						'avatar' => '',
					);
				}

				return $out;

			case 'role':
				foreach ( $ids as $user_id ) {
					$out[ $user_id ] = array(
						'status' => 'approved',
						'level'  => '',
						'fields' => array(),
						'avatar' => '',
					);
				}

				return $out;
		}

		/**
		 * Filter the records an add-on source found.
		 *
		 * @param array  $out  User id => record.
		 * @param int[]  $ids  User ids.
		 * @param string $source Source slug.
		 */
		return (array) apply_filters( 'usercraft_migration_records', $out, $ids, $source );
	}

	/**
	 * The name of a membership level in the source.
	 *
	 * @param string $source   Source slug.
	 * @param int    $level_id Level id.
	 * @return string
	 */
	private function level_name( $source, $level_id ) {
		global $wpdb;

		if ( ! $level_id ) {
			return '';
		}

		if ( 'simple_membership' === $source ) {
			$table = $this->table( 'swpm_membership_tbl' );

			if ( ! $table || ! $this->table_exists( $table ) ) {
				return '';
			}

			$name = $wpdb->get_var( $wpdb->prepare( "SELECT alias FROM {$table} WHERE id = %d", $level_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table().

			return is_string( $name ) ? $name : '';
		}

		if ( 'paid_memberships_pro' === $source ) {
			$table = $this->table( 'pmpro_membership_levels' );

			if ( ! $table || ! $this->table_exists( $table ) ) {
				return '';
			}

			$name = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM {$table} WHERE id = %d", $level_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table().

			return is_string( $name ) ? $name : '';
		}

		return '';
	}

	/**
	 * Give one account a Usercraft membership.
	 *
	 * @param string $source Source slug.
	 * @param int    $user_id User id.
	 * @param array  $record  Extra data of the source.
	 * @return string Either `imported` or the reason it was left alone.
	 */
	public function import_user( $source, $user_id, array $record ) {
		$user = get_userdata( absint( $user_id ) );

		if ( ! $user ) {
			return 'missing';
		}

		// An administrator is never turned into a member by a migration.
		if ( user_can( $user, 'manage_options' ) ) {
			return 'administrator';
		}

		if ( get_user_meta( $user->ID, self::MARK, true ) ) {
			return 'already-imported';
		}

		$sources = $this->sources();
		$map     = isset( $sources[ $source ]['status'] ) ? (array) $sources[ $source ]['status'] : array();
		$status  = isset( $record['status'], $map[ $record['status'] ] ) ? (string) $map[ $record['status'] ] : 'approved';

		/**
		 * Filter the status one migrated account receives.
		 *
		 * @param string $status  Usercraft status slug.
		 * @param string $source  Source slug.
		 * @param int    $user_id User id.
		 * @param array  $record  Source record.
		 */
		$status = apply_filters( 'usercraft_migration_status', $status, $source, $user->ID, $record );

		if ( ! in_array( $status, array_keys( Usercraft()->user()->statuses() ), true ) ) {
			$status = 'approved';
		}

		update_user_meta( $user->ID, 'usercraft_status', $status );

		$this->set_role( $user, $status );

		$fields = $this->map_fields( isset( $record['fields'] ) ? (array) $record['fields'] : array() );

		/**
		 * Filter the profile fields one migrated account receives.
		 *
		 * @param array  $fields  Usercraft meta key => value.
		 * @param string $source  Source slug.
		 * @param int    $user_id User id.
		 */
		$fields = (array) apply_filters( 'usercraft_migration_fields', $fields, $source, $user->ID );

		foreach ( $fields as $key => $value ) {
			$key = sanitize_key( $key );

			if ( '' === $key || '' === trim( (string) $value ) ) {
				continue;
			}

			// Never overwrite what this site already holds.
			if ( get_user_meta( $user->ID, $key, true ) ) {
				continue;
			}

			if ( 'user_url' === $key ) {
				wp_update_user(
					array(
						'ID'       => $user->ID,
						'user_url' => esc_url_raw( (string) $value ),
					)
				);
				continue;
			}

			update_user_meta( $user->ID, $key, sanitize_text_field( (string) $value ) );
		}

		$this->set_avatar( $user->ID, isset( $record['avatar'] ) ? (string) $record['avatar'] : '' );
		$this->import_extras( $source, $user->ID );

		if ( ! empty( $record['level'] ) ) {
			update_user_meta( $user->ID, self::MARK_LEVEL, sanitize_text_field( (string) $record['level'] ) );
		}

		update_user_meta( $user->ID, self::MARK, $source );
		update_user_meta( $user->ID, self::MARK_TIME, (string) current_time( 'mysql' ) );

		/**
		 * Fires after one account was migrated.
		 *
		 * @param int    $user_id User id.
		 * @param string $source  Source slug.
		 * @param array  $record  Source record.
		 */
		do_action( 'usercraft_migration_imported', $user->ID, $source, $record );

		return 'imported';
	}

	/**
	 * Give a migrated account the Usercraft role that matches its status.
	 *
	 * The role the account already had is kept: the migration adds, it never
	 * removes.
	 *
	 * @param \WP_User $user   User.
	 * @param string   $status Usercraft status slug.
	 * @return void
	 */
	private function set_role( $user, $status ) {
		if ( ! get_role( 'usercraft_member' ) ) {
			Usercraft()->roles()->install();
		}

		if ( 'approved' === $status ) {
			$user->add_role( 'usercraft_member' );

			if ( in_array( 'usercraft_pending', (array) $user->roles, true ) ) {
				$user->remove_role( 'usercraft_pending' );
			}

			return;
		}

		$user->add_role( 'usercraft_pending' );

		if ( in_array( 'usercraft_member', (array) $user->roles, true ) ) {
			$user->remove_role( 'usercraft_member' );
		}
	}

	/**
	 * Translate the source's field names into Usercraft's meta keys.
	 *
	 * @param array $fields Source fields.
	 * @return array<string,string>
	 */
	private function map_fields( array $fields ) {
		$map = array(
			'first_name'  => 'first_name',
			'last_name'   => 'last_name',
			'description' => 'description',
			'phone'       => 'usercraft_phone',
			'city'        => 'usercraft_city',
			'country'     => 'usercraft_country',
			'website'     => 'user_url',
		);

		$out = array();

		foreach ( $map as $from => $to ) {
			if ( empty( $fields[ $from ] ) ) {
				continue;
			}

			$value = trim( (string) $fields[ $from ] );

			// A country is only kept when it is one of the codes the field
			// offers; anything else would show as an empty choice.
			if ( 'usercraft_country' === $to ) {
				$countries = Usercraft()->builtin()->countries();
				$code      = strtoupper( $value );

				if ( ! isset( $countries[ $code ] ) ) {
					continue;
				}

				$value = $code;
			}

			$out[ $to ] = $value;
		}

		return $out;
	}

	/**
	 * Adopt the source's profile photo when it really is an attachment.
	 *
	 * Ultimate Member stores its own upload value, which is not always an
	 * attachment id, so anything that does not resolve to an image here is
	 * left alone rather than guessed at.
	 *
	 * @param int    $user_id User id.
	 * @param string $value   Stored photo value.
	 * @return void
	 */
	private function set_avatar( $user_id, $value ) {
		if ( ! $value || ! ctype_digit( $value ) ) {
			return;
		}

		if ( get_user_meta( $user_id, 'usercraft_avatar', true ) ) {
			return;
		}

		$attachment_id = absint( $value );

		if ( 'image' !== substr( (string) get_post_mime_type( $attachment_id ), 0, 5 ) ) {
			return;
		}

		update_user_meta( $user_id, 'usercraft_avatar', $attachment_id );
	}

	/**
	 * Everything about an account that WordPress does not hold by itself.
	 *
	 * A cover, its chosen focal point, social links, bookmarks, points and
	 * trophies, privacy choices and the settings a source plugin kept. Each
	 * part is read only when the source still has it, and the whole map is
	 * filtered so an add-on can add its own shared data.
	 *
	 * @param string $source  Source slug.
	 * @param int    $user_id User id.
	 * @return array<string,mixed>
	 */
	public function extras( $source, $user_id ) {
		$user_id = absint( $user_id );
		$out     = array(
			'cover'          => '',
			'cover_position' => '',
			'socials'        => array(),
			'bookmarks'      => array(),
			'points'         => null,
			'trophies'       => array(),
			'profile'        => array(),
		);

		if ( 'ultimate_member' === $source && $user_id ) {
			$out['cover']          = (string) get_user_meta( $user_id, 'cover_photo', true );
			$out['cover_position'] = get_user_meta( $user_id, 'cover_photo_position', true );

			$socials = array();

			foreach ( array( 'facebook', 'instagram', 'twitter', 'linkedin', 'youtube', 'telegram', 'tiktok', 'website' ) as $network ) {
				$value = (string) get_user_meta( $user_id, $network, true );

				if ( '' !== trim( $value ) ) {
					$socials[] = array(
						'network' => $network,
						'url'     => $value,
					);
				}
			}

			$out['socials'] = $socials;

			// Notification choices Ultimate Member kept on the account.
			$notify = get_user_meta( $user_id, 'um_notifications', true );

			if ( is_array( $notify ) ) {
				$out['profile']['usercraft_notify_account']  = empty( $notify['account'] ) ? 0 : 1;
				$out['profile']['usercraft_notify_comments'] = empty( $notify['comment'] ) ? 0 : 1;
			}
		}

		$out['bookmarks'] = $this->favorite_post_ids( $user_id );
		$out['points']    = $this->points_of( $user_id );
		$out['trophies']  = $this->trophies_of( $user_id );

		/**
		 * Filter the extra data carried for one account.
		 *
		 * An add-on that stores something of its own about a member adds it to
		 * this map, so a shared feature added later is migrated too.
		 *
		 * @param array  $out     cover, cover_position, socials, bookmarks, points, trophies, profile.
		 * @param string $source  Source slug.
		 * @param int    $user_id User id.
		 */
		return (array) apply_filters( 'usercraft_migration_extras', $out, $source, $user_id );
	}

	/**
	 * Store the extra data of a freshly migrated account.
	 *
	 * @param string $source  Source slug.
	 * @param int    $user_id User id.
	 * @return void
	 */
	private function import_extras( $source, $user_id ) {
		$extras = $this->extras( $source, $user_id );

		// The cover and its focal point.
		$cover = isset( $extras['cover'] ) ? (string) $extras['cover'] : '';

		if ( $cover && ctype_digit( $cover ) && ! get_user_meta( $user_id, 'usercraft_cover', true ) && wp_attachment_is_image( absint( $cover ) ) ) {
			update_user_meta( $user_id, 'usercraft_cover', absint( $cover ) );
		}

		$position = isset( $extras['cover_position'] ) ? $extras['cover_position'] : '';

		if ( $position && ! get_user_meta( $user_id, 'usercraft_cover_position', true ) ) {
			if ( is_array( $position ) && isset( $position['x'], $position['y'] ) ) {
				$position = (int) $position['x'] . ',' . (int) $position['y'];
			}

			if ( is_string( $position ) && preg_match( '/^\s*\d{1,3}\s*,\s*\d{1,3}\s*$/', $position ) ) {
				update_user_meta( $user_id, 'usercraft_cover_position', sanitize_text_field( $position ) );
			}
		}

		// Social links, normalised exactly as the profile form stores them.
		if ( ! empty( $extras['socials'] ) && ! get_user_meta( $user_id, Social_Links::LINKS_META, true ) ) {
			$links = Usercraft()->social_links()->normalize( $extras['socials'] );

			if ( $links ) {
				update_user_meta( $user_id, Social_Links::LINKS_META, $links );
			}
		}

		// Bookmarks are merged, never replaced: a member may already have saved
		// something here.
		if ( ! empty( $extras['bookmarks'] ) ) {
			$existing = (array) get_user_meta( $user_id, Bookmarks::META, true );
			$merged   = array_values( array_unique( array_filter( array_map( 'absint', array_merge( $existing, (array) $extras['bookmarks'] ) ) ) ) );

			if ( $merged ) {
				update_user_meta( $user_id, Bookmarks::META, array_slice( $merged, 0, 200 ) );
			}
		}

		if ( null !== $extras['points'] && '' === (string) get_user_meta( $user_id, 'usercraft_points', true ) ) {
			update_user_meta( $user_id, 'usercraft_points', (int) $extras['points'] );
		}

		if ( ! empty( $extras['trophies'] ) && ! get_user_meta( $user_id, 'usercraft_trophies', true ) ) {
			update_user_meta( $user_id, 'usercraft_trophies', array_values( array_map( 'sanitize_text_field', (array) $extras['trophies'] ) ) );
		}

		foreach ( (array) ( isset( $extras['profile'] ) ? $extras['profile'] : array() ) as $key => $value ) {
			$key = sanitize_key( $key );

			if ( '' === $key || get_user_meta( $user_id, $key, true ) ) {
				continue;
			}

			update_user_meta( $user_id, $key, is_scalar( $value ) ? sanitize_text_field( (string) $value ) : $value );
		}

		// The member's own posts are already theirs; the count makes the “My
		// posts” tab right on the first visit.
		update_user_meta( $user_id, 'usercraft_migrated_posts', (int) count_user_posts( $user_id, 'post', true ) );
	}

	/**
	 * Posts the member saved with the Favorites plugin.
	 *
	 * @param int $user_id User id.
	 * @return int[]
	 */
	private function favorite_post_ids( $user_id ) {
		global $wpdb;

		$table = $this->table( 'favorites' );

		if ( ! $user_id || ! $table || ! $this->table_exists( $table ) ) {
			return array();
		}

		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT 200", $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table().

		return array_values( array_filter( array_map( 'absint', (array) $ids ) ) );
	}

	/**
	 * Point total the member earned in a points plugin.
	 *
	 * @param int $user_id User id.
	 * @return int|null
	 */
	private function points_of( $user_id ) {
		foreach ( array( 'mycred_default', '_gamipress_points', 'gamipress_points' ) as $key ) {
			$value = get_user_meta( $user_id, $key, true );

			if ( is_numeric( $value ) && (int) $value > 0 ) {
				return (int) $value;
			}
		}

		return null;
	}

	/**
	 * Achievements the member was awarded.
	 *
	 * Both plugins keep the award as a WordPress post id, so the titles are the
	 * trophies a member would recognise.
	 *
	 * @param int $user_id User id.
	 * @return string[]
	 */
	private function trophies_of( $user_id ) {
		global $wpdb;

		$ids = array();

		$earnings = $this->table( 'gamipress_user_earnings' );

		if ( $earnings && $this->table_exists( $earnings ) ) {
			$ids = array_merge( $ids, (array) $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$earnings} WHERE user_id = %d LIMIT 100", $user_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table().
		}

		$achievements = $this->table( 'badgeos_achievements' );

		if ( $achievements && $this->table_exists( $achievements ) ) {
			$ids = array_merge( $ids, (array) $wpdb->get_col( $wpdb->prepare( "SELECT achievement_id FROM {$achievements} WHERE user_id = %d LIMIT 100", $user_id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- the identifier comes from table().
		}

		$titles = array();

		foreach ( array_unique( array_filter( array_map( 'absint', $ids ) ) ) as $id ) {
			$title = get_the_title( $id );

			if ( $title ) {
				$titles[] = $title;
			}
		}

		return array_values( array_unique( $titles ) );
	}

	/**
	 * Handle the migration request from the Migrate screen.
	 *
	 * @return void
	 */
	public function handle() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_migrate' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$source = isset( $_POST['usercraft_source'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_source'] ) ) : '';
		$offset = isset( $_POST['usercraft_offset'] ) ? absint( wp_unslash( $_POST['usercraft_offset'] ) ) : 0;
		$role   = isset( $_POST['usercraft_role'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_role'] ) ) : '';
		$args   = $role ? array( 'role' => $role ) : array();

		$sources = $this->sources();

		if ( ! isset( $sources[ $source ] ) ) {
			Settings::queue_notice( __( 'That membership source is not known.', 'usercraft-membership' ), 'error' );
			$this->redirect();
		}

		if ( isset( $sources[ $source ]['option'] ) && ! $role ) {
			Settings::queue_notice( __( 'Choose the role you want to import.', 'usercraft-membership' ), 'error' );
			$this->redirect();
		}

		$result = $this->run( $source, $args, $offset );

		Settings::queue_notice(
			sprintf(
				/* translators: 1: number imported, 2: number skipped, 3: source name. */
				__( '%1$s accounts were imported from %3$s and %2$s were left alone.', 'usercraft-membership' ),
				number_format_i18n( $result['imported'] ),
				number_format_i18n( $result['skipped'] ),
				(string) $sources[ $source ]['label']
			),
			$result['imported'] ? 'success' : 'warning'
		);

		if ( ! empty( $result['notes'] ) ) {
			$reasons = array();

			foreach ( $result['notes'] as $reason => $count ) {
				$reasons[] = sprintf( '%1$s (%2$s)', $this->reason_label( $reason ), number_format_i18n( $count ) );
			}

			Settings::queue_notice(
				sprintf(
					/* translators: %s: list of reasons with counts. */
					__( 'Left alone: %s.', 'usercraft-membership' ),
					implode( ', ', $reasons )
				)
			);
		}

		if ( empty( $result['done'] ) ) {
			set_transient(
				'usercraft_migration_resume',
				array(
					'user'   => get_current_user_id(),
					'source' => $source,
					'role'   => $role,
					'offset' => (int) $result['next'],
					'total'  => (int) $result['total'],
				),
				30 * MINUTE_IN_SECONDS
			);
		} else {
			delete_transient( 'usercraft_migration_resume' );

			Settings::queue_notice(
				sprintf(
					/* translators: %s: source name. */
					__( 'Every account from %s has been read.', 'usercraft-membership' ),
					(string) $sources[ $source ]['label']
				)
			);
		}

		$this->redirect();
	}

	/**
	 * Human wording for the reason an account was skipped.
	 *
	 * @param string $reason Reason key.
	 * @return string
	 */
	public function reason_label( $reason ) {
		switch ( $reason ) {
			case 'already-imported':
				$label = __( 'already migrated', 'usercraft-membership' );
				break;
			case 'administrator':
				$label = __( 'administrators are never migrated', 'usercraft-membership' );
				break;
			case 'missing':
				$label = __( 'the account does not exist any more', 'usercraft-membership' );
				break;
			default:
				$label = ucfirst( str_replace( '-', ' ', (string) $reason ) );
		}

		/**
		 * Filter the wording of a migration skip reason.
		 *
		 * @param string $label  Wording.
		 * @param string $reason Reason key.
		 */
		return (string) apply_filters( 'usercraft_migration_reason', $label, $reason );
	}

	/**
	 * The migration waiting for its next page, for this user only.
	 *
	 * @return array<string,mixed>
	 */
	public function resume() {
		$pending = get_transient( 'usercraft_migration_resume' );

		if ( ! is_array( $pending ) || get_current_user_id() !== (int) $pending['user'] ) {
			return array();
		}

		return $pending;
	}

	/**
	 * Back to the Migrate screen.
	 *
	 * @return void
	 */
	private function redirect() {
		wp_safe_redirect( admin_url( 'admin.php?page=usercraft-migration' ) );
		exit;
	}
}
