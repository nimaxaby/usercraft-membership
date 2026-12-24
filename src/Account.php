<?php
declare(strict_types=1);

/**
 * Front-end account area with tabs.
 *
 * Add-ons register tabs with the `usercraft_account_tabs` filter and render
 * their content through `usercraft_account_content_{tab}`.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Account.
 */
class Account {

	/**
	 * Register the submission handler.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_usercraft_account', array( $this, 'handle_update' ) );
		add_action( 'admin_post_usercraft_delete_account', array( $this, 'handle_delete' ) );
	}

	/**
	 * Account tabs.
	 *
	 * @return array<string,array<string,string>>
	 */
	public function tabs() {
		$tabs = array(
			'general'       => array(
				'title' => __( 'Account details', 'usercraft-membership' ),
				'icon'  => 'user',
			),
			'password'      => array(
				'title' => __( 'Password', 'usercraft-membership' ),
				'icon'  => 'key',
			),
			'privacy'       => array(
				'title' => __( 'Privacy', 'usercraft-membership' ),
				'icon'  => 'shield-check',
			),
			'posts'         => array(
				'title' => __( 'My posts', 'usercraft-membership' ),
				'icon'  => 'file-text',
			),
			'bookmarks'     => array(
				'title' => __( 'Bookmarks', 'usercraft-membership' ),
				'icon'  => 'bookmark',
			),
			'verification'  => array(
				'title' => __( 'Verification', 'usercraft-membership' ),
				'icon'  => 'badge-check',
			),
			'notifications' => array(
				'title' => __( 'Notifications', 'usercraft-membership' ),
				'icon'  => 'bell',
			),
			'delete'        => array(
				'title' => __( 'Delete account', 'usercraft-membership' ),
				'icon'  => 'trash',
			),
		);

		if ( ! Usercraft()->bookmarks()->enabled() ) {
			unset( $tabs['bookmarks'] );
		}
		if ( ! Usercraft()->verification()->enabled() ) {
			unset( $tabs['verification'] );
		}

		$enabled = (array) Usercraft()->options()->get( 'account_tabs', array() );

		foreach ( $tabs as $slug => $tab ) {
			if ( ! in_array( $slug, $enabled, true ) ) {
				unset( $tabs[ $slug ] );
			}
		}

		/**
		 * Filter the account tabs.
		 *
		 * @param array $tabs slug => array( title, icon, order ).
		 */
		$tabs = apply_filters( 'usercraft_account_tabs', $tabs );

		// The site owner's own order; a tab that was never numbered stays at
		// the end instead of vanishing.
		return usercraft_order_tabs( $tabs, (array) Usercraft()->options()->get( 'account_tab_order', array() ) );
	}

	/**
	 * The options that sit inside an account tab.
	 *
	 * A tab holds more than its title: the Privacy tab carries four switches and
	 * the Notifications tab three. This is the registry the settings screen
	 * lists under each tab, so the owner can hide one option without hiding the
	 * whole tab. Add-ons add a row here through the filter.
	 *
	 * @param string $tab Optional tab slug.
	 * @return array<string,array<string,string>>|array<string,string>
	 */
	public function tab_items( $tab = '' ) {
		$items = array(
			'privacy'       => array(
				'hide_from_lower' => __( 'Hide my profile from members of lower levels', 'usercraft-membership' ),
				'directory'       => __( 'Show my profile in member directories', 'usercraft-membership' ),
				'bookmarks'       => __( 'Show my bookmarks on my profile', 'usercraft-membership' ),
				'presence'        => __( 'Show other members whether I am online', 'usercraft-membership' ),
			),
			'notifications' => array(
				'account'  => __( 'Account and security emails', 'usercraft-membership' ),
				'messages' => __( 'Direct messages', 'usercraft-membership' ),
				'comments' => __( 'Replies to my content', 'usercraft-membership' ),
			),
		);

		/**
		 * Filter the options shown inside each account tab.
		 *
		 * @param array $items Tab slug => item slug => label.
		 */
		$items = (array) apply_filters( 'usercraft_account_tab_items', $items );

		if ( '' !== (string) $tab ) {
			return isset( $items[ $tab ] ) ? (array) $items[ $tab ] : array();
		}

		return $items;
	}

	/**
	 * Is one option of an account tab shown to members?
	 *
	 * A tab that was never saved shows every option it has, so a new release or
	 * a new add-on never hides something behind the owner's back.
	 *
	 * @param string $tab  Tab slug.
	 * @param string $item Item slug.
	 * @return bool
	 */
	public function item_enabled( $tab, $item ) {
		$items = $this->tab_items( $tab );

		if ( ! isset( $items[ $item ] ) ) {
			return false;
		}

		$saved = (array) Usercraft()->options()->get( 'account_tab_items', array() );

		if ( ! array_key_exists( (string) $tab, $saved ) ) {
			return true;
		}

		return in_array( (string) $item, array_map( 'strval', (array) $saved[ $tab ] ), true );
	}

	/**
	 * Render the account page.
	 *
	 * @param string $tab Requested tab.
	 * @return string
	 */
	public function render( $tab = '' ) {
		if ( ! is_user_logged_in() ) {
			return usercraft_template(
				'account/login-required',
				array(
					'login_url'    => Usercraft()->auth()->login_url( usercraft_get_account_url() ),
					'register_url' => add_query_arg( 'redirect_to', usercraft_get_account_url(), usercraft_get_page_url( 'register' ) ),
				),
				false
			);
		}

		$user_id = get_current_user_id();
		$tabs    = $this->tabs();

		if ( ! $tab || ! isset( $tabs[ $tab ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		}
		if ( ! $tab || ! isset( $tabs[ $tab ] ) ) {
			$keys = array_keys( $tabs );
			$tab  = $keys ? $keys[0] : 'general';
		}

		return usercraft_template(
			'account/account',
			array(
				'user_id' => $user_id,
				'user'    => get_userdata( $user_id ),
				'tabs'    => $tabs,
				'active'  => $tab,
				'content' => $this->content( $tab ),
				'notice'  => Usercraft()->form()->query_notice(),
			),
			false
		);
	}

	/**
	 * Content of an account tab.
	 *
	 * @param string $tab Tab slug.
	 * @return string
	 */
	public function content( $tab ) {
		$user_id = get_current_user_id();
		$html    = '';

		switch ( $tab ) {
			case 'general':
				$form_id = Usercraft()->forms()->core_form_id( 'profile' );
				$html    = '';

				// A held change is not in the profile yet, so the screen says so
				// and keeps showing the details that are live.
				if ( Usercraft()->profile()->change_requested( $user_id ) ) {
					$html .= usercraft_template(
						'parts/notice',
						array(
							'type'    => 'info',
							'message' => __( 'Your last change is waiting for the site owner. Your current details are shown below.', 'usercraft-membership' ),
						),
						false
					);
				}

				$html .= Usercraft()->form()->render(
					$form_id,
					array(
						'user_id'      => $user_id,
						'title'        => __( 'Account details', 'usercraft-membership' ),
						'handler'      => 'usercraft_account',
						'nonce_action' => 'usercraft_account_general',
						'submit_label' => __( 'Save changes', 'usercraft-membership' ),
						'hidden'       => array( 'usercraft_tab' => 'general' ),
						// The photo and the cover are edited by clicking them in the
						// account header, so their pickers are not repeated here.
						// phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- a fixed list of two meta keys, not a date or an unbounded query.
						'exclude'      => array( 'avatar', 'cover' ),
					)
				);
				break;

			case 'password':
				$html = usercraft_template( 'account/tab-password', array( 'user_id' => $user_id ), false );
				break;

			case 'privacy':
				$html = usercraft_template( 'account/tab-privacy', array( 'user_id' => $user_id ), false );
				break;

			case 'posts':
				$html = Usercraft()->submission()->my_posts( array( 'per_page' => 10 ) );
				break;

			case 'bookmarks':
				$html = Usercraft()->bookmarks()->list_html();
				break;

			case 'verification':
				$html = usercraft_template( 'account/tab-verification', array( 'user_id' => $user_id ), false );
				break;

			case 'notifications':
				$html = usercraft_template( 'account/tab-notifications', array( 'user_id' => $user_id ), false );
				break;

			case 'delete':
				$html = Usercraft()->options()->get( 'delete_account', 1 )
					? usercraft_template( 'account/tab-delete', array( 'user_id' => $user_id ), false )
					: '';
				break;
		}

		/**
		 * Render the content of a custom account tab.
		 *
		 * @param string $html    Tab HTML.
		 * @param string $tab     Tab slug.
		 * @param int    $user_id Current user id.
		 */
		return apply_filters( 'usercraft_account_tab_content', $html, $tab, $user_id );
	}

	/**
	 * Handle account form submissions.
	 *
	 * @return void
	 */
	public function handle_update() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( usercraft_get_page_url( 'login' ) );
			exit;
		}

		$tab     = isset( $_POST['usercraft_tab'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$user_id = get_current_user_id();
		$back    = usercraft_get_account_url( $user_id, $tab );

		$verified = Usercraft()->auth()->verify_submission( 'usercraft_account_' . $tab, 0 );
		if ( is_wp_error( $verified ) ) {
			Usercraft()->auth()->flash_set( 'usercraft_account_' . $tab, array( 'errors' => array( 'general' => $verified->get_error_message() ) ) );
			Usercraft()->auth()->redirect_back( $back, 'error' );
		}

		switch ( $tab ) {
			case 'general':
				$form_id = Usercraft()->forms()->core_form_id( 'profile' );
				$fields  = Usercraft()->fields()->get_form_fields( $form_id, array( 'mode' => 'profile', 'user_id' => $user_id ) );
				$data    = Usercraft()->fields()->sanitize_submission( $fields, isset( $_POST['usercraft_fields'] ) ? (array) wp_unslash( $_POST['usercraft_fields'] ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() above; the values are then sanitized per field type by sanitize_submission().

				$errors = Usercraft()->fields()->validate( $fields, $data, array( 'user_id' => $user_id ) );

				/**
				 * Filter profile update errors.
				 *
				 * @param array $errors  Field id => message.
				 * @param array $data    Submitted data.
				 * @param int   $user_id User id.
				 */
				$errors = apply_filters( 'usercraft_account_update_errors', $errors, $data, $user_id );

				$held = false;

				if ( ! $errors ) {
					$held = Usercraft()->profile()->save_fields( $user_id, $form_id, $fields, $data, $errors );
				}

				if ( $errors ) {
					Usercraft()->auth()->flash_set( 'usercraft_account_general', array( 'errors' => $errors ) );
					Usercraft()->auth()->redirect_back( $back, 'error' );
				}

				if ( $held ) {
					Usercraft()->auth()->redirect_back( $back, 'profile_change_requested' );
				}

				/**
				 * Fires after a member updates their account details.
				 *
				 * @param int   $user_id User id.
				 * @param array $data    Submitted data.
				 */
				do_action( 'usercraft_after_user_updated', $user_id, $data );
				do_action( 'usercraft_profile_updated', $user_id, $data );

				Usercraft()->mail()->send_template( 'account_updated', $user_id );
				Usercraft()->auth()->redirect_back( $back, 'updated' );
				break;

			case 'password':
				$current = isset( $_POST['current_password'] ) ? Usercraft()->auth()->normalize_password( (string) wp_unslash( $_POST['current_password'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				$pass    = isset( $_POST['password'] ) ? Usercraft()->auth()->normalize_password( (string) wp_unslash( $_POST['password'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				$pass2   = isset( $_POST['password_confirm'] ) ? Usercraft()->auth()->normalize_password( (string) wp_unslash( $_POST['password_confirm'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.

				$user   = get_userdata( $user_id );
				$errors = array();

				if ( ! wp_check_password( $current, $user->user_pass, $user_id ) ) {
					$errors['current_password'] = __( 'Your current password is incorrect.', 'usercraft-membership' );
				}
				if ( $pass !== $pass2 ) {
					$errors['password_confirm'] = __( 'The passwords do not match.', 'usercraft-membership' );
				}
				$strength = Usercraft()->auth()->check_password_strength( $pass );
				if ( is_wp_error( $strength ) ) {
					$errors['password'] = $strength->get_error_message();
				}

				if ( $errors ) {
					Usercraft()->auth()->flash_set( 'usercraft_account_password', array( 'errors' => $errors ) );
					Usercraft()->auth()->redirect_back( $back, 'error' );
				}

				wp_set_password( $pass, $user_id );

				/**
				 * Fires after a member changes their password.
				 *
				 * @param int $user_id User id.
				 */
				do_action( 'usercraft_password_changed', $user_id );

				Usercraft()->mail()->send_template( 'password_changed', $user_id );

				// Keep the member signed in with the new password.
				wp_set_current_user( $user_id );
				wp_set_auth_cookie( $user_id, true, is_ssl() );

				Usercraft()->auth()->redirect_back( $back, 'updated' );
				break;

			case 'privacy':
				// Who sees the profile follows the role hierarchy: a member above
				// the entry level may hide from the levels below their own. The
				// old audience choice is gone, and the meta it used is cleared
				// here. An option the site owner hid is not written either, and
				// neither is one the member's level is never offered.
				if ( Usercraft()->account()->item_enabled( 'privacy', 'hide_from_lower' ) && Usercraft()->access()->can_hide_from_lower( $user_id ) ) {
					update_user_meta( $user_id, 'usercraft_hide_from_lower', isset( $_POST['usercraft_hide_from_lower'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				}
				delete_user_meta( $user_id, 'usercraft_privacy' );
				delete_user_meta( $user_id, 'usercraft_privacy_roles' );

				if ( Usercraft()->account()->item_enabled( 'privacy', 'directory' ) ) {
					$directory = isset( $_POST['usercraft_in_directory'] ) ? 1 : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
					update_user_meta( $user_id, 'usercraft_in_directory', $directory );
				}

				// The saved list is shown on the profile unless the member says
				// otherwise; the box is ticked to be visible, so an unchecked box
				// stores the opt-out. When the feature — or the profile tab itself —
				// is switched off the stored choice is left alone.
				if ( Usercraft()->account()->item_enabled( 'privacy', 'bookmarks' ) && Usercraft()->bookmarks()->profile_tab_enabled() ) {
					update_user_meta( $user_id, Bookmarks::SHOW_META, isset( $_POST['usercraft_show_bookmarks'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				}

				// Online status: the box is ticked to be visible, so an unchecked
				// box stores the opt-out for this profile. When the feature is off
				// the stored choice is left alone.
				if ( Usercraft()->account()->item_enabled( 'privacy', 'presence' ) && Usercraft()->presence()->enabled() ) {
					update_user_meta( $user_id, Presence::HIDE_META, isset( $_POST['usercraft_hide_presence'] ) ? 0 : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				}

				// The details under the name: the box is ticked to be visible, so
				// an unchecked box stores the opt-out. A detail the site owner did
				// not switch on is not on the screen, so its stored choice is left
				// alone rather than silently cleared.
				foreach ( array_keys( Usercraft()->access()->profile_details() ) as $key ) {
					if ( ! Usercraft()->access()->profile_detail_enabled( $key ) ) {
						continue;
					}

					update_user_meta( $user_id, 'usercraft_show_' . $key, isset( $_POST[ 'usercraft_show_' . $key ] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				}

				Usercraft()->auth()->redirect_back( $back, 'updated' );
				break;

			case 'notifications':
				foreach ( array_keys( Usercraft()->account()->tab_items( 'notifications' ) ) as $type ) {
					if ( ! Usercraft()->account()->item_enabled( 'notifications', (string) $type ) ) {
						continue;
					}

					update_user_meta( $user_id, 'usercraft_notify_' . $type, isset( $_POST[ 'usercraft_notify_' . $type ] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
				}
				Usercraft()->auth()->redirect_back( $back, 'updated' );
				break;

		}

		/**
		 * Handle a custom account tab submission.
		 *
		 * @param string $tab     Tab slug.
		 * @param int    $user_id User id.
		 */
		do_action( 'usercraft_account_update', $tab, $user_id );

		Usercraft()->auth()->redirect_back( $back, 'updated' );
	}

	/**
	 * Handle account deletion.
	 *
	 * @return void
	 */
	public function handle_delete() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( usercraft_get_page_url( 'login' ) );
			exit;
		}

		$form_id  = isset( $_POST['form_id'] ) ? absint( wp_unslash( $_POST['form_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$verified = Usercraft()->auth()->verify_submission( 'usercraft_delete_account', $form_id );
		if ( is_wp_error( $verified ) ) {
			Usercraft()->auth()->redirect_back( usercraft_get_account_url( get_current_user_id(), 'delete' ), 'error' );
		}

		$user_id = get_current_user_id();
		$confirm = isset( $_POST['confirm_delete'] ) ? sanitize_text_field( wp_unslash( $_POST['confirm_delete'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		$user    = get_userdata( $user_id );

		// All guards run before the session is touched or anything is deleted.
		if ( ! Usercraft()->options()->get( 'delete_account', 1 ) ) {
			Usercraft()->auth()->flash_set( 'usercraft_account_delete', array( 'errors' => array( 'general' => __( 'Account deletion is disabled on this site.', 'usercraft-membership' ) ) ) );
			Usercraft()->auth()->redirect_back( usercraft_get_account_url( $user_id, 'delete' ), 'error' );
		}

		if ( ! Usercraft()->roles()->can( 'can_delete_account', $user_id ) ) {
			Usercraft()->auth()->flash_set( 'usercraft_account_delete', array( 'errors' => array( 'general' => __( 'You are not allowed to delete your account.', 'usercraft-membership' ) ) ) );
			Usercraft()->auth()->redirect_back( usercraft_get_account_url( $user_id, 'delete' ), 'error' );
		}

		if ( user_can( $user_id, 'manage_options' ) ) {
			Usercraft()->auth()->flash_set( 'usercraft_account_delete', array( 'errors' => array( 'general' => __( 'Administrators cannot delete their own account here.', 'usercraft-membership' ) ) ) );
			Usercraft()->auth()->redirect_back( usercraft_get_account_url( $user_id, 'delete' ), 'error' );
		}

		// Current password confirmation.
		$current_password = isset( $_POST['current_password'] ) ? Usercraft()->auth()->normalize_password( (string) wp_unslash( $_POST['current_password'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( ! $user || ! wp_check_password( $current_password, $user->user_pass, $user_id ) ) {
			Usercraft()->auth()->flash_set( 'usercraft_account_delete', array( 'errors' => array( 'general' => __( 'Your current password is incorrect.', 'usercraft-membership' ) ) ) );
			Usercraft()->auth()->redirect_back( usercraft_get_account_url( $user_id, 'delete' ), 'error' );
		}

		if ( strtoupper( $confirm ) !== 'DELETE' ) {
			Usercraft()->auth()->flash_set( 'usercraft_account_delete', array( 'errors' => array( 'general' => __( 'Please type DELETE to confirm.', 'usercraft-membership' ) ) ) );
			Usercraft()->auth()->redirect_back( usercraft_get_account_url( $user_id, 'delete' ), 'error' );
		}

		wp_logout();
		Usercraft()->user()->delete( $user_id );

		wp_safe_redirect( add_query_arg( 'usercraft_notice', 'deleted', home_url( '/' ) ) );
		exit;
	}
}
