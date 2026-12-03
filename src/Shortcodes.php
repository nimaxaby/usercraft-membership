<?php
declare(strict_types=1);

/**
 * Shortcode registration.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Shortcodes.
 */
class Shortcodes {

	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public function init() {
		add_shortcode( 'usercraft', array( $this, 'form' ) );
		add_shortcode( 'usercraft_form', array( $this, 'form' ) );
		add_shortcode( 'usercraft_login', array( $this, 'login' ) );
		add_shortcode( 'usercraft_register', array( $this, 'register' ) );
		add_shortcode( 'usercraft_password_reset', array( $this, 'password_reset' ) );
		add_shortcode( 'usercraft_profile', array( $this, 'profile' ) );
		add_shortcode( 'usercraft_account', array( $this, 'account' ) );
		add_shortcode( 'usercraft_directory', array( $this, 'directory' ) );
		add_shortcode( 'usercraft_members', array( $this, 'directory' ) );
		add_shortcode( 'usercraft_search_form', array( $this, 'search_form' ) );
		add_shortcode( 'usercraft_submit', array( $this, 'submit' ) );
		add_shortcode( 'usercraft_my_posts', array( $this, 'my_posts' ) );
		add_shortcode( 'usercraft_recipe', array( $this, 'recipe' ) );
		add_shortcode( 'usercraft_logout', array( $this, 'logout' ) );
		add_shortcode( 'usercraft_loggedin', array( $this, 'logged_in' ) );
		add_shortcode( 'usercraft_loggedout', array( $this, 'logged_out' ) );
		add_shortcode( 'usercraft_show_content', array( $this, 'show_content' ) );
		add_shortcode( 'usercraft_author_profile_link', array( $this, 'author_profile_link' ) );
		add_shortcode( 'usercraft_field', array( $this, 'field' ) );
		add_shortcode( 'usercraft_notice', array( $this, 'notice' ) );
	}

	/**
	 * `[usercraft form_id="12"]` — render any form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function form( $atts ) {
		$atts = shortcode_atts(
			array(
				'form_id'  => 0,
				'redirect' => '',
				'title'    => '',
			),
			$atts,
			'usercraft_form'
		);

		/**
		 * Filter shortcode arguments before a form is rendered.
		 *
		 * @param array  $atts    Shortcode attributes.
		 * @param string $context Shortcode tag context.
		 */
		$atts = apply_filters( 'usercraft_shortcode_args', $atts, 'form' );

		return Usercraft()->form()->render(
			absint( $atts['form_id'] ),
			array(
				'redirect' => $atts['redirect'],
				'title'    => $atts['title'],
			)
		);
	}

	/**
	 * Login form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function login( $atts ) {
		return $this->render_mode( 'login', $atts );
	}

	/**
	 * Registration form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function register( $atts ) {
		return $this->render_mode( 'register', $atts );
	}

	/**
	 * Password reset form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function password_reset( $atts ) {
		return $this->render_mode( 'password', $atts );
	}

	/**
	 * Submit-post form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function submit( $atts ) {
		$atts = shortcode_atts(
			array(
				'form_id'  => 0,
				'redirect' => '',
				'title'    => '',
			),
			$atts,
			'usercraft_submit'
		);

		$form_id = absint( $atts['form_id'] ) ? absint( $atts['form_id'] ) : Usercraft()->forms()->core_form_id( 'post' );

		if ( ! $form_id ) {
			return '';
		}

		// Editing an existing submission: `?usercraft_post=123`.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$post_id = isset( $_GET['usercraft_post'] ) ? absint( wp_unslash( $_GET['usercraft_post'] ) ) : 0;

		if ( $post_id && ! Usercraft()->submission()->can_edit( $post_id ) ) {
			return usercraft_template(
				'parts/notice',
				array(
					'type'    => 'error',
					'message' => __( 'You are not allowed to edit this post.', 'usercraft-membership' ),
				),
				false
			);
		}

		return Usercraft()->form()->render(
			$form_id,
			array(
				'redirect' => $atts['redirect'],
				'title'    => $atts['title'] ? $atts['title'] : ( $post_id ? __( 'Edit submission', 'usercraft-membership' ) : '' ),
				'post_id'  => $post_id,
			)
		);
	}

	/**
	 * Render the shipped form of a mode.
	 *
	 * @param string $mode Mode.
	 * @param array  $atts Attributes.
	 * @return string
	 */
	private function render_mode( $mode, $atts = array() ) {
		$form_id = Usercraft()->forms()->core_form_id( $mode );

		if ( ! $form_id ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'redirect' => '',
				'title'    => '',
			),
			$atts,
			'usercraft_' . $mode
		);

		return Usercraft()->form()->render(
			$form_id,
			array(
				'redirect' => $atts['redirect'],
				'title'    => $atts['title'],
			)
		);
	}

	/**
	 * Profile view (own profile, or the profile in the URL).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function profile( $atts ) {
		$atts = shortcode_atts(
			array(
				'user_id' => 0,
				'mode'    => 'view',
			),
			$atts,
			'usercraft_profile'
		);

		if ( 'edit' === $atts['mode'] ) {
			return Usercraft()->form()->render(
				Usercraft()->forms()->core_form_id( 'profile' ),
				array( 'user_id' => absint( $atts['user_id'] ) )
			);
		}

		return Usercraft()->profile()->render( absint( $atts['user_id'] ) );
	}

	/**
	 * Account page.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function account( $atts ) {
		$atts = shortcode_atts(
			array(
				'tab' => '',
			),
			$atts,
			'usercraft_account'
		);
		return Usercraft()->account()->render( $atts['tab'] );
	}

	/**
	 * Member directory.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function directory( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'per_page' => 0,
				'template' => '',
				'roles'    => '',
				'search'   => '',
				'user_id'  => 0,
			),
			$atts,
			'usercraft_directory'
		);

		$atts = apply_filters( 'usercraft_shortcode_args', $atts, 'directory' );

		return Usercraft()->directory()->render( $atts );
	}

	/**
	 * Standalone directory search form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function search_form( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'usercraft_search_form' );
		return Usercraft()->directory()->search_form( absint( $atts['id'] ) );
	}

	/**
	 * Current members' submissions.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function my_posts( $atts ) {
		$atts = shortcode_atts(
			array(
				'post_type' => '',
				'per_page'  => 10,
			),
			$atts,
			'usercraft_my_posts'
		);
		return Usercraft()->submission()->my_posts( $atts );
	}

	/**
	 * `[usercraft_recipe]` — the shipped WP Recipe Maker submission form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function recipe( $atts ) {
		$atts = shortcode_atts(
			array(
				'redirect' => '',
				'title'    => '',
			),
			$atts,
			'usercraft_recipe'
		);

		$form_id = Usercraft()->forms()->core_form_id( 'recipe' );

		if ( ! $form_id ) {
			return usercraft_template(
				'parts/notice',
				array(
					'type'    => 'info',
					'message' => __( 'No recipe form is available yet. Create one under UserCraft → Forms.', 'usercraft-membership' ),
				),
				false
			);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$post_id = isset( $_GET['usercraft_post'] ) ? absint( wp_unslash( $_GET['usercraft_post'] ) ) : 0;

		if ( $post_id && ! Usercraft()->submission()->can_edit( $post_id ) ) {
			return usercraft_template(
				'parts/notice',
				array(
					'type'    => 'error',
					'message' => __( 'You are not allowed to edit this recipe.', 'usercraft-membership' ),
				),
				false
			);
		}

		return Usercraft()->form()->render(
			$form_id,
			array(
				'redirect' => $atts['redirect'],
				'title'    => $atts['title'] ? $atts['title'] : ( $post_id ? __( 'Edit recipe', 'usercraft-membership' ) : '' ),
				'post_id'  => $post_id,
			)
		);
	}

	/**
	 * `[usercraft_loggedin]...[/usercraft_loggedin]`
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function logout( $atts ) {
		if ( ! is_user_logged_in() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'text'     => __( 'Sign out', 'usercraft-membership' ),
				'class'    => 'uc-button uc-button-ghost uc-button-small',
				'redirect' => '',
			),
			$atts,
			'usercraft_logout'
		);

		$redirect = $atts['redirect'] ? $atts['redirect'] : usercraft_get_page_url( 'login' );

		/**
		 * Filter where a member lands after signing out.
		 *
		 * @param string $redirect Redirect URL.
		 */
		$redirect = apply_filters( 'usercraft_logout_redirect', $redirect );

		return sprintf(
			'<a class="%s uc-signout" href="%s">%s</a>',
			esc_attr( $atts['class'] ),
			esc_url( wp_logout_url( $redirect ) ),
			esc_html( $atts['text'] )
		);
	}

	public function logged_in( $atts, $content = '' ) {
		return is_user_logged_in() ? usercraft_safe_html( do_shortcode( $content ) ) : '';
	}

	/**
	 * `[usercraft_loggedout]...[/usercraft_loggedout]`
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function logged_out( $atts, $content = '' ) {
		return is_user_logged_in() ? '' : usercraft_safe_html( do_shortcode( $content ) );
	}

	/**
	 * `[usercraft_show_content roles="member,author"]` / `not="..."`
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	public function show_content( $atts, $content = '' ) {
		$atts = shortcode_atts(
			array(
				'roles' => '',
				'not'   => '',
			),
			$atts,
			'usercraft_show_content'
		);

		$user  = wp_get_current_user();
		$roles = array_filter( array_map( 'trim', explode( ',', $atts['roles'] ) ) );
		$not   = array_filter( array_map( 'trim', explode( ',', $atts['not'] ) ) );

		if ( $not && array_intersect( $not, (array) $user->roles ) ) {
			return '';
		}
		if ( $roles && ! array_intersect( $roles, (array) $user->roles ) ) {
			return '';
		}

		return usercraft_safe_html( do_shortcode( $content ) );
	}

	/**
	 * `[usercraft_author_profile_link user_id="3"]Label[/usercraft_author_profile_link]`
	 *
	 * @param array  $atts    Attributes.
	 * @param string $content Link text.
	 * @return string
	 */
	public function author_profile_link( $atts, $content = '' ) {
		$atts = shortcode_atts(
			array(
				'user_id' => 0,
				'title'   => '',
				'raw'     => 0,
			),
			$atts,
			'usercraft_author_profile_link'
		);

		$user_id = absint( $atts['user_id'] );
		if ( ! $user_id && in_the_loop() ) {
			$user_id = (int) get_the_author_meta( 'ID' );
		}
		if ( ! $user_id ) {
			return '';
		}

		$url = usercraft_get_profile_url( $user_id );

		if ( $atts['raw'] ) {
			return esc_url( $url );
		}

		$label = $content ? trim( wp_strip_all_tags( do_shortcode( $content ) ) ) : '';
		if ( ! $label ) {
			$label = $atts['title'] ? $atts['title'] : Usercraft()->user()->display_name( $user_id );
		}

		return sprintf( '<a class="uc-profile-link" href="%s">%s</a>', esc_url( $url ), esc_html( $label ) );
	}

	/**
	 * `[usercraft_field key="country" user_id="3"]`
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function field( $atts ) {
		$atts = shortcode_atts(
			array(
				'key'     => '',
				'user_id' => 0,
			),
			$atts,
			'usercraft_field'
		);

		$key  = sanitize_key( $atts['key'] );
		$user = absint( $atts['user_id'] ) ? absint( $atts['user_id'] ) : Usercraft()->user()->current_id();

		if ( ! $key || ! $user ) {
			return '';
		}

		$definition = Usercraft()->builtin()->get( $key );
		$value      = $definition
			? Usercraft()->user()->get_field( $user, $definition )
			: get_user_meta( $user, $key, true );

		if ( '' === $value || null === $value || array() === $value ) {
			return '';
		}

		if ( is_array( $value ) ) {
			$value = implode( ', ', $value );
		}

		return esc_html( $value );
	}

	/**
	 * Print the current notice (handy inside page builders).
	 *
	 * @return string
	 */
	public function notice() {
		return Usercraft()->form()->query_notice();
	}
}
