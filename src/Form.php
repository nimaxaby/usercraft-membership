<?php
declare(strict_types=1);

/**
 * Form rendering: builds the context every form template needs.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Form.
 */
class Form {

	/**
	 * Template used for each mode.
	 *
	 * @return array<string,string>
	 */
	public function templates() {
		return array(
			'register' => 'auth/register',
			'login'    => 'auth/login',
			'password' => 'auth/password',
			'profile'  => 'profile/edit',
			'post'     => 'submission/form',
			'recipe'   => 'submission/form',
		);
	}

	/**
	 * Render a form by id.
	 *
	 * @param int   $form_id Form post id.
	 * @param array $args    Extra arguments (values, post_id, redirect, title).
	 * @return string
	 */
	public function render( $form_id, $args = array() ) {
		$form_id = absint( $form_id );
		$form    = Usercraft()->forms()->settings( $form_id );
		$mode    = $form['mode'];

		if ( ! $mode ) {
			return $this->error( __( 'This form is not configured correctly.', 'usercraft-membership' ) );
		}

		$flash = Usercraft()->auth()->flash_get( $form_id );

		// The account area and the submission handlers flash their field errors
		// under the nonce action instead of the form id, so look there too —
		// otherwise the member only ever saw a generic “something went wrong”.
		if ( ! is_array( $flash ) || ! $flash ) {
			// A handler that flashes under the nonce action still finds its
			// form when the screen did not spell the action out: every mode
			// has a default one, and it is the key those handlers use.
			$nonce_action = isset( $args['nonce_action'] ) ? (string) $args['nonce_action'] : $this->nonce_action( $mode, $form_id );
			if ( '' !== $nonce_action ) {
				$fallback = Usercraft()->auth()->flash_get( $nonce_action );
				if ( is_array( $fallback ) && $fallback ) {
					$flash = $fallback;
				}
			}
		}

		$errors = isset( $flash['errors'] ) ? $flash['errors'] : array();
		$values = isset( $flash['values'] ) ? $flash['values'] : array();

		if ( isset( $args['values'] ) && is_array( $args['values'] ) ) {
			$errors = isset( $args['errors'] ) ? $args['errors'] : $errors;
			$values = array_merge( $values, $args['values'] );
		}

		$user_id = isset( $args['user_id'] ) ? absint( $args['user_id'] ) : 0;
		if ( ! $user_id && 'profile' === $mode ) {
			$user_id = get_current_user_id();
		}

		// A screen may leave out fields the form ships with: the account area
		// hides the photo and cover pickers, because those two are edited on the
		// picture itself, right above the form.
		$fields = array_map( 'strval', (array) ( isset( $args['exclude'] ) ? $args['exclude'] : array() ) );

		foreach ( array_filter( $fields ) as $excluded ) {
			unset( $form['fields'][ sanitize_key( $excluded ) ] );
		}

		$context = array(
			'form_id'      => $form_id,
			'form'         => $form,
			'mode'         => $mode,
			'fields'       => $form['fields'],
			'errors'       => $errors,
			'values'       => $values,
			'user_id'      => $user_id,
			'post_id'      => isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0,
			'action'       => admin_url( 'admin-post.php' ),
			'nonce_action' => isset( $args['nonce_action'] ) ? $args['nonce_action'] : $this->nonce_action( $mode, $form_id ),
			'handler'      => isset( $args['handler'] ) ? $args['handler'] : $this->handler( $mode ),
			'hidden'       => isset( $args['hidden'] ) ? (array) $args['hidden'] : array(),
			'submit_label' => isset( $args['submit_label'] ) ? $args['submit_label'] : $this->submit_label( $mode ),
			'title'        => isset( $args['title'] ) ? $args['title'] : '',
			'redirect'     => isset( $args['redirect'] ) ? $args['redirect'] : '',
			'message'      => isset( $args['message'] ) ? $args['message'] : '',
			'notice'       => '',
			'args'         => $args,
		);

		// Logged-in visitors should not see the login/register forms.
		if ( in_array( $mode, array( 'login', 'register' ), true ) && is_user_logged_in() ) {
			$context['notice']       = 'logged_in';
			$context['submit_label'] = '';
		}

		// A site that stopped taking new members says so above the form instead
		// of letting a visitor fill in every field before finding out.
		if ( 'register' === $mode && ! $context['notice'] && ! Usercraft()->auth()->registration_open() ) {
			$context['notice']       = 'registration_closed';
			$context['submit_label'] = '';
		}

		// A guest who signs in (or registers) from somewhere specific goes back
		// there: the profile that asked for a sign-in, the page that was out of
		// reach. Without it everybody was sent to their own account page — a
		// page they never asked for — after opening somebody else's profile.
		if ( in_array( $mode, array( 'login', 'register' ), true )
			&& ! is_user_logged_in()
			&& '' === (string) $context['redirect'] ) {
			$context['redirect'] = Usercraft()->auth()->return_to_url();
		}

		if ( 'profile' === $mode && ! $context['user_id'] ) {
			$context['notice'] = 'login_required';
		}

		if ( in_array( $mode, array( 'post', 'recipe' ), true ) && ! is_user_logged_in() && Usercraft()->options()->get( 'post_require_login', 1 ) ) {
			$context['notice'] = 'login_required';
		}

		$explicit = apply_filters( 'usercraft_form_notice', '', $context );
		if ( $explicit ) {
			$context['notice'] = $explicit;
		}

		$templates = $this->templates();
		$template  = ! empty( $form['template'] ) && 'default' !== $form['template']
			? 'auth/' . $form['template']
			: $templates[ $mode ];

		/**
		 * Filter which template renders a form.
		 *
		 * @param string $template Template name.
		 * @param array  $context  Render context.
		 */
		$template = apply_filters( 'usercraft_form_template', $template, $context );

		return usercraft_template( $template, $context, false );
	}

	/**
	 * Nonce action for a form.
	 *
	 * @param string $mode    Form mode.
	 * @param int    $form_id Form id.
	 * @return string
	 */
	private function nonce_action( $mode, $form_id ) {
		switch ( $mode ) {
			case 'login':
				return 'usercraft_login_' . $form_id;
			case 'register':
				return 'usercraft_register_' . $form_id;
			case 'password':
				return 'usercraft_password_request';
			case 'recipe':
				// Recipe submissions are handled by the post submission handler.
				return 'usercraft_post_' . $form_id;
			default:
				return 'usercraft_' . $mode . '_' . $form_id;
		}
	}

	/**
	 * admin-post action name for a mode.
	 *
	 * @param string $mode Mode.
	 * @return string
	 */
	private function handler( $mode ) {
		switch ( $mode ) {
			case 'login':
				return 'usercraft_login';
			case 'register':
				return 'usercraft_register';
			case 'password':
				return 'usercraft_password_reset';
			case 'profile':
				return 'usercraft_profile';
			case 'post':
			case 'recipe':
				return 'usercraft_submit_post';
		}
		return '';
	}

	/**
	 * Default submit button label.
	 *
	 * @param string $mode Mode.
	 * @return string
	 */
	private function submit_label( $mode ) {
		switch ( $mode ) {
			case 'login':
				return __( 'Sign in', 'usercraft-membership' );
			case 'register':
				return __( 'Create account', 'usercraft-membership' );
			case 'password':
				return __( 'Send reset link', 'usercraft-membership' );
			case 'post':
				return __( 'Submit', 'usercraft-membership' );
			case 'recipe':
				return __( 'Submit recipe', 'usercraft-membership' );
		}
		return __( 'Save changes', 'usercraft-membership' );
	}

	/**
	 * Standard error box.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private function error( $message ) {
		return usercraft_template(
			'parts/notice',
			array(
				'type'    => 'error',
				'message' => $message,
			),
			false
		);
	}

	/**
	 * Render the notice requested through the `usercraft_notice` query argument.
	 *
	 * @return string
	 */
	public function query_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$notice = isset( $_GET['usercraft_notice'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_notice'] ) ) : '';
		if ( ! $notice ) {
			return '';
		}

		$map = array(
			'registered'        => array( 'success', __( 'Your account has been created. Welcome!', 'usercraft-membership' ) ),
			'pending'           => array( 'info', __( 'Thanks! Your account is awaiting approval.', 'usercraft-membership' ) ),
			'activated'         => array( 'success', __( 'Your email address is confirmed. You can sign in now.', 'usercraft-membership' ) ),
			'activation_failed' => array( 'error', __( 'This activation link is invalid or has expired.', 'usercraft-membership' ) ),
			'password_sent'     => array( 'info', __( 'If that address belongs to an account, a reset link is on its way.', 'usercraft-membership' ) ),
			'password_reset'    => array( 'success', __( 'Your password has been updated. You can sign in now.', 'usercraft-membership' ) ),
			'account_disabled'  => array( 'error', __( 'This account is not active. Please contact the site administrator.', 'usercraft-membership' ) ),
			'logged_out'        => array( 'info', __( 'You have been signed out.', 'usercraft-membership' ) ),
			'updated'           => array( 'success', __( 'Your changes have been saved.', 'usercraft-membership' ) ),
			'post_created'      => array( 'success', __( 'Your submission has been received.', 'usercraft-membership' ) ),
			'post_pending'      => array( 'info', __( 'Your submission is waiting for review.', 'usercraft-membership' ) ),
			'post_deleted'      => array( 'success', __( 'The post has been deleted.', 'usercraft-membership' ) ),
			'error'             => array( 'error', __( 'Something went wrong. Please try again.', 'usercraft-membership' ) ),
		);

		/**
		 * Filter the front-end notice map.
		 *
		 * @param array $map slug => array( type, message ).
		 */
		$map = apply_filters( 'usercraft_notices', $map );

		if ( ! isset( $map[ $notice ] ) ) {
			return '';
		}

		return usercraft_template(
			'parts/notice',
			array(
				'type'    => $map[ $notice ][0],
				'message' => $map[ $notice ][1],
			),
			false
		);
	}

	/**
	 * Hidden inputs every form needs (nonce, action, timing, honeypot).
	 *
	 * @param array $context Render context.
	 * @return string
	 */
	public function hidden_inputs( $context ) {
		$html  = '<input type="hidden" name="action" value="' . esc_attr( $context['handler'] ) . '" />';
		$html .= '<input type="hidden" name="form_id" value="' . esc_attr( $context['form_id'] ) . '" />';
		$html .= wp_nonce_field( $context['nonce_action'], 'usercraft_nonce', true, false );
		$html .= '<input type="hidden" name="usercraft_ts" value="' . esc_attr( time() ) . '" />';

		if ( Usercraft()->options()->get( 'honeypot', 1 ) ) {
			$html .= '<input type="text" name="usercraft_hp" class="uc-hp" value="" tabindex="-1" autocomplete="off" aria-hidden="true" />';
		}

		if ( $context['redirect'] ) {
			$html .= '<input type="hidden" name="usercraft_redirect" value="' . esc_url( $context['redirect'] ) . '" />';
		}
		if ( $context['post_id'] ) {
			$html .= '<input type="hidden" name="usercraft_post_id" value="' . esc_attr( $context['post_id'] ) . '" />';
		}

		foreach ( (array) $context['hidden'] as $name => $value ) {
			$html .= sprintf(
				'<input type="hidden" name="%s" value="%s" />',
				esc_attr( sanitize_key( $name ) ),
				esc_attr( is_scalar( $value ) ? (string) $value : '' )
			);
		}

		return $html;
	}

	/**
	 * Render the fields block of a form.
	 *
	 * @param array $context Render context.
	 * @return string
	 */
	public function fields( $context ) {
		return Usercraft()->fields()->render(
			array(
				'form_id' => $context['form_id'],
				'mode'    => $context['mode'],
				'fields'  => $context['fields'],
				'values'  => $context['values'],
				'errors'  => $context['errors'],
				'user_id' => $context['user_id'],
				'post_id' => $context['post_id'],
			)
		);
	}
}
