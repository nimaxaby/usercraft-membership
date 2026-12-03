<?php
declare(strict_types=1);

/**
 * Member directories.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Directory.
 */
class Directory {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_assets_data' ), 20 );
	}

	/**
	 * Nothing to do yet; kept so add-ons can rely on the lifecycle point.
	 *
	 * @return void
	 */
	public function register_assets_data() {
		/**
		 * Fires when directory settings are available.
		 *
		 * @param Directory $directory Directory service.
		 */
		do_action( 'usercraft_directory_init', $this );
	}

	/**
	 * Id of the shipped directory.
	 *
	 * @return int
	 */
	public function default_id() {
		$id = (int) get_option( 'usercraft_core_directory', 0 );

		if ( $id && CPT::DIRECTORY === get_post_type( $id ) ) {
			return $id;
		}

		$posts = get_posts(
			array(
				'post_type'      => CPT::DIRECTORY,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post_status'    => array( 'publish', 'draft' ),
			)
		);

		return $posts ? (int) $posts[0] : 0;
	}

	/**
	 * Resolve the settings of a directory.
	 *
	 * @param int $id Directory post id (0 = default).
	 * @return array
	 */
	public function get_settings( $id = 0 ) {
		$id = absint( $id );

		if ( ! $id ) {
			$id = $this->default_id();
		}

		$settings       = Usercraft()->config()->directory_defaults();
		$settings['id'] = $id;

		if ( $id && CPT::DIRECTORY === get_post_type( $id ) ) {
			$stored = get_post_meta( $id, '_usercraft_settings', true );
			if ( is_array( $stored ) ) {
				$settings = array_merge( $settings, $stored );
			}
			$settings['title'] = get_the_title( $id );
		}

		// Global fallbacks.
		if ( empty( $settings['per_page'] ) ) {
			$settings['per_page'] = (int) Usercraft()->options()->get( 'directory_per_page', 12 );
		}

		/**
		 * Filter member directory settings.
		 *
		 * @param array $settings Settings.
		 * @param int   $id       Directory id.
		 */
		return apply_filters( 'usercraft_directory_settings', $settings, $id );
	}

	/**
	 * Available sort fields.
	 *
	 * @return array<string,string>
	 */
	public function sort_options() {
		return apply_filters(
			'usercraft_directory_sort_options',
			array(
				'display_name' => __( 'Name', 'usercraft-membership' ),
				'registered'   => __( 'Recently joined', 'usercraft-membership' ),
				'first_name'   => __( 'First name', 'usercraft-membership' ),
				'last_name'    => __( 'Last name', 'usercraft-membership' ),
			)
		);
	}

	/**
	 * Render the directory.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts = array() ) {
		$atts = wp_parse_args(
			$atts,
			array(
				'id'       => 0,
				'per_page' => 0,
				'template' => '',
				'roles'    => '',
				'search'   => '',
			)
		);

		if ( ! Usercraft()->access()->can_view_directory( $atts['id'] ) ) {
			return $this->restricted( $atts['id'] );
		}

		$settings = $this->get_settings( $atts['id'] );

		if ( $atts['per_page'] ) {
			$settings['per_page'] = absint( $atts['per_page'] );
		}
		if ( $atts['template'] ) {
			$settings['template'] = sanitize_key( $atts['template'] );
		}
		if ( '' !== $atts['search'] ) {
			$settings['show_search'] = (int) (bool) $atts['search'];
		}
		if ( $atts['roles'] ) {
			$settings['roles'] = array_filter( array_map( 'sanitize_key', explode( ',', $atts['roles'] ) ) );
		}

		$results = $this->render_results( $atts, $settings );

		return usercraft_template(
			'directory/directory',
			array(
				'settings' => $settings,
				'atts'     => $atts,
				'search'   => $settings['show_search'] ? $this->search_form( $settings, $atts ) : '',
				'sort'     => $settings['sort'] ? $this->sort_form( $settings, $atts ) : '',
				'html'     => $results['html'],
				'found'    => $results['found'],
				'paged'    => $results['paged'],
				'pages'    => $results['pages'],
				'notice'   => Usercraft()->form()->query_notice(),
			),
			false
		);
	}

	/**
	 * Render just the results (used by AJAX and the template).
	 *
	 * @param array      $atts     Shortcode attributes / request arguments.
	 * @param array|null $settings Directory settings.
	 * @return array{html:string,found:int,pages:int,paged:int}
	 */
	public function render_results( $atts = array(), $settings = null ) {
		$atts = wp_parse_args(
			$atts,
			array(
				'id'       => 0,
				'per_page' => 0,
				'template' => '',
				'search'   => '',
				'sort'     => '',
				'order'    => '',
				'paged'    => 0,
				'role'     => '',
				'filters'  => array(),
			)
		);

		if ( ! Usercraft()->access()->can_view_directory( $atts['id'] ) ) {
			return array(
				'html'  => $this->restricted( $atts['id'] ),
				'found' => 0,
				'pages' => 0,
				'paged' => 1,
			);
		}

		if ( null === $settings ) {
			$settings = $this->get_settings( $atts['id'] );
			if ( $atts['per_page'] ) {
				$settings['per_page'] = absint( $atts['per_page'] );
			}
			if ( $atts['template'] ) {
				$settings['template'] = sanitize_key( $atts['template'] );
			}
		}

		$query = $this->query( $settings, $atts );

		$users = $query->get_results();
		$found = (int) $query->get_total();
		$pages = (int) $query->get_total_pages();
		$paged = (int) $query->get( 'paged' );
		$paged = $paged ? $paged : 1;

		$template = 'list' === $settings['template'] ? 'directory/card-list' : 'directory/card-grid';

		/**
		 * Filter the card template used for directory results.
		 *
		 * @param string $template Template name.
		 * @param array  $settings Settings.
		 */
		$template = apply_filters( 'usercraft_directory_card_template', $template, $settings );

		$html = usercraft_template(
			'directory/results',
			array(
				'users'    => $users,
				'settings' => $settings,
				'template' => $template,
				'paged'    => $paged,
			),
			false
		);

		/**
		 * Filter the directory results markup.
		 *
		 * @param string $html     Markup.
		 * @param array  $settings Settings.
		 * @param array  $atts     Request arguments.
		 */
		$html = apply_filters( 'usercraft_directory_results', $html, $settings, $atts );

		return array(
			'html'  => $html,
			'found' => $found,
			'pages' => $pages,
			'paged' => $paged,
		);
	}

	/**
	 * Build and run the member query.
	 *
	 * @param array $settings Directory settings.
	 * @param array $args     Request arguments.
	 * @return \WP_User_Query
	 */
	public function query( $settings, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'search'  => '',
				'sort'    => '',
				'order'   => '',
				'paged'   => 0,
				'role'    => '',
				'filters' => array(),
			)
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$search = '' !== $args['search'] ? $args['search'] : ( isset( $_GET['usercraft_search'] ) ? sanitize_text_field( wp_unslash( $_GET['usercraft_search'] ) ) : '' );
		$paged  = absint( $args['paged'] ) ? absint( $args['paged'] ) : max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$sort   = '' !== $args['sort'] ? $args['sort'] : ( isset( $_GET['usercraft_sort'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_sort'] ) ) : $settings['sort_default'] );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$order  = '' !== $args['order'] ? $args['order'] : ( isset( $_GET['usercraft_order'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_order'] ) ) : 'asc' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$role   = '' !== $args['role'] ? $args['role'] : ( isset( $_GET['usercraft_role'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_role'] ) ) : '' );

		$roles = ! empty( $settings['roles'] ) ? (array) $settings['roles'] : Usercraft()->roles()->directory_roles();
		if ( $role && in_array( $role, $roles, true ) ) {
			$roles = array( $role );
		}

		$per_page = absint( $settings['per_page'] ) ? absint( $settings['per_page'] ) : 12;

		// The same ceiling the AJAX endpoint applies: a directory page never
		// asks the database for an unbounded list of members, whoever set it.
		$per_page = min( max( 1, (int) apply_filters( 'usercraft_directory_max_per_page', 100 ) ), $per_page );

		$orderby = 'display_name' === $sort ? 'display_name' : $sort;
		if ( ! in_array( $orderby, array( 'display_name', 'registered', 'first_name', 'last_name', 'user_login', 'ID' ), true ) ) {
			$orderby = 'display_name';
		}

		$query_args = array(
			'number'      => $per_page,
			'paged'       => $paged,
			'orderby'     => $orderby,
			'order'       => 'DESC' === strtoupper( $order ) ? 'DESC' : 'ASC',
			'count_total' => true,
			'fields'      => 'all',
		);

		if ( $roles ) {
			$query_args['role__in'] = array_values( $roles );
		}

		if ( $search ) {
			$query_args['search']         = '*' . esc_attr( $search ) . '*';
			$query_args['search_columns'] = apply_filters(
				'usercraft_directory_search_columns',
				array( 'user_login', 'user_nicename', 'display_name' )
			);
		}

		// Meta filters (country, city, custom fields, ...).
		$meta_query = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links; each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		$filters    = ! empty( $args['filters'] ) ? $args['filters'] : ( isset( $_GET['usercraft_filter'] ) ? (array) wp_unslash( $_GET['usercraft_filter'] ) : array() );

		// Only configured public filter fields may be queried: never raw meta
		// keys from the request.
		$allowed_filters = array();
		if ( is_array( $settings ) && ! empty( $settings['filters'] ) ) {
			foreach ( (array) $settings['filters'] as $fid ) {
				$allowed_filters[] = sanitize_key( (string) $fid );
			}
		}

		foreach ( $filters as $key => $value ) {
			$key = sanitize_key( $key );

			if ( ! $key || ! in_array( $key, $allowed_filters, true ) ) {
				continue;
			}

			if ( is_array( $value ) ) {
				// A multiple value (checkbox list, country list) is a flat list of
				// strings; anything nested is dropped rather than coerced.
				$value = array_values( array_filter( Usercraft()->fields()->sanitize_array( $value ), 'is_string' ) );

				if ( ! $value ) {
					continue;
				}
			} else {
				$value = sanitize_text_field( $value );

				if ( '' === $value ) {
					continue;
				}
			}

			$field = Usercraft()->builtin()->get( $key );
			$meta  = $field ? $field['meta_key'] : $key;

			$meta_query[] = array(
				'key'     => $meta,
				'value'   => $value,
				'compare' => is_array( $value ) ? 'IN' : 'LIKE',
			);
		}

		// Hide members who opted out of the directory (always, even when
		// searching).
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => 'usercraft_in_directory',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => 'usercraft_in_directory',
				'value'   => '0',
				'compare' => '!=',
			),
		);

		if ( $meta_query ) {
			$query_args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		/**
		 * Filter member directory query arguments.
		 *
		 * @param array $query_args WP_User_Query arguments.
		 * @param array $settings   Directory settings.
		 */
		$query_args = apply_filters( 'usercraft_directory_query_args', $query_args, $settings );

		return Usercraft()->user()->query( $query_args );
	}

	/**
	 * Directory search form.
	 *
	 * @param array|int|null $settings Directory settings, or the directory id to resolve them from.
	 * @param array          $atts     Extra attributes.
	 * @return string
	 */
	public function search_form( $settings = null, $atts = array() ) {
		// The standalone shortcode only knows the directory id; anything that
		// is not resolved settings is read as that id.
		if ( ! is_array( $settings ) ) {
			$settings = $this->get_settings( $settings ? absint( $settings ) : ( isset( $atts['id'] ) ? $atts['id'] : 0 ) );
		}

		$filters = array();
		foreach ( (array) $settings['filters'] as $field_id ) {
			$field = Usercraft()->builtin()->get( $field_id );
			if ( ! $field ) {
				continue;
			}
			$choices = Usercraft()->fields()->choices( $field );
			if ( ! $choices ) {
				continue;
			}
			$filters[ $field_id ] = array(
				'label'   => $field['label'],
				'choices' => $choices,
			);
		}

		$roles        = ! empty( $settings['roles'] ) ? (array) $settings['roles'] : Usercraft()->roles()->directory_roles();
		$role_labels  = wp_roles()->get_names();
		$role_options = array();
		foreach ( $roles as $role ) {
			if ( isset( $role_labels[ $role ] ) ) {
				$role_options[ $role ] = translate_user_role( $role_labels[ $role ] );
			}
		}

		return usercraft_template(
			'directory/search-form',
			array(
				'settings'      => $settings,
				'filters'       => $filters,
				'roles'         => $role_options,
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
				'search_value'  => isset( $_GET['usercraft_search'] ) ? sanitize_text_field( wp_unslash( $_GET['usercraft_search'] ) ) : '',
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
				'filter_values' => isset( $_GET['usercraft_filter'] ) ? map_deep( (array) wp_unslash( $_GET['usercraft_filter'] ), 'sanitize_text_field' ) : array(),
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
				'role_value'    => isset( $_GET['usercraft_role'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_role'] ) ) : '',
				'action'        => $this->current_url(),
			),
			false
		);
	}

	/**
	 * Sort controls.
	 *
	 * @param array $settings Settings.
	 * @param array $atts     Attributes.
	 * @return string
	 */
	public function sort_form( $settings = null, $atts = array() ) {
		if ( null === $settings ) {
			$settings = $this->get_settings( isset( $atts['id'] ) ? $atts['id'] : 0 );
		}

		$options = $this->sort_options();

		return usercraft_template(
			'directory/sort',
			array(
				'settings' => $settings,
				'options'  => $options,
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
				'current'  => isset( $_GET['usercraft_sort'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_sort'] ) ) : $settings['sort_default'],
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
				'order'    => isset( $_GET['usercraft_order'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_order'] ) ) : 'asc',
				'action'   => $this->current_url(),
			),
			false
		);
	}

	/**
	 * Pagination markup for the directory.
	 *
	 * @param int    $paged Current page.
	 * @param int    $pages Total pages.
	 * @param string $base  Base URL.
	 * @return string
	 */
	public function pagination( $paged, $pages, $base ) {
		if ( $pages < 2 ) {
			return '';
		}

		return usercraft_template(
			'parts/pagination',
			array(
				'paged' => $paged,
				'pages' => $pages,
				'base'  => $base,
				'type'  => 'directory',
			),
			false
		);
	}

	/**
	 * Restricted notice markup.
	 *
	 * @param int $directory_id Directory id (0 = the default directory).
	 * @return string
	 */
	public function restricted( $directory_id = 0 ) {
		return usercraft_template(
			'parts/restricted',
			array(
				'message' => Usercraft()->access()->directory_restricted_message( $directory_id ),
				'post_id' => get_the_ID(),
			),
			false
		);
	}

	/**
	 * Current front-end URL without Usercraft query arguments.
	 *
	 * @return string
	 */
	public function current_url() {
		$path = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$url  = home_url( $path );
		foreach ( array( 'usercraft_search', 'usercraft_sort', 'usercraft_order', 'usercraft_role', 'usercraft_filter', 'usercraft_paged' ) as $key ) {
			$url = remove_query_arg( $key, $url );
		}
		return $url;
	}
}
