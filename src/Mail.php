<?php
declare(strict_types=1);

/**
 * Notification emails with merge tags.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Mail.
 */
class Mail {

	/**
	 * Whether a message of ours is on its way to the mailer.
	 *
	 * The content-type filter is global, so it only answers for the messages
	 * this class sends and leaves another plugin's mail untouched.
	 *
	 * @var bool
	 */
	private $sending = false;

	/**
	 * Hook the content filter that keeps emails readable.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'wp_mail_content_type', array( $this, 'content_type' ) );
	}

	/**
	 * Should emails be sent as HTML?
	 *
	 * @return bool
	 */
	public function html_enabled() {
		return (bool) Usercraft()->options()->get( 'email_html', 1 );
	}

	/**
	 * Content type of an outgoing message.
	 *
	 * @param string $type Type handed in by WordPress or another plugin.
	 * @return string
	 */
	public function content_type( $type = 'text/html' ) {
		if ( ! $this->sending ) {
			return $type;
		}

		return $this->html_enabled() ? 'text/html' : 'text/plain';
	}

	/**
	 * Address a message is sent from.
	 *
	 * A host's own address is often refused by mail providers, so the site
	 * owner may set one that belongs to the domain. Empty keeps WordPress's.
	 *
	 * @param string $email Address WordPress would use.
	 * @return string
	 */
	public function from_email( $email ) {
		$configured = Email::normalize( (string) Usercraft()->options()->get( 'mail_from_email', '' ) );

		return $configured && is_email( $configured ) ? $configured : $email;
	}

	/**
	 * Name a message is sent from.
	 *
	 * @param string $name Name WordPress would use.
	 * @return string
	 */
	public function from_name( $name ) {
		$configured = (string) Usercraft()->options()->get( 'mail_from_name', '' );

		return '' !== trim( $configured ) ? sanitize_text_field( $configured ) : $name;
	}

	/**
	 * Address the site's own notifications go to.
	 *
	 * @return string
	 */
	public function admin_recipient() {
		$configured = Email::normalize( (string) Usercraft()->options()->get( 'admin_email', '' ) );

		return $configured && is_email( $configured ) ? $configured : (string) get_option( 'admin_email' );
	}

	/**
	 * Every email template, stored values on top of the shipped defaults.
	 *
	 * A template added by an update appears on the next request even on a site
	 * that saved its settings long ago: the stored list only ever replaces the
	 * templates it actually holds.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function templates() {
		$defaults = Usercraft()->config()->email_defaults();
		$stored   = Usercraft()->options()->get( 'emails', array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$out      = array();

		foreach ( $defaults as $key => $default ) {
			$value       = isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ? $stored[ $key ] : array();
			$out[ $key ] = wp_parse_args( $value, $default );
		}

		// Templates an add-on registered are kept as they were stored.
		foreach ( $stored as $key => $value ) {
			if ( ! isset( $out[ $key ] ) && is_array( $value ) ) {
				$out[ $key ] = wp_parse_args(
					$value,
					array(
						'enabled' => 0,
						'subject' => '',
						'body'    => '',
					)
				);
			}
		}

		return $out;
	}

	/**
	 * Build the merge tag map for a recipient.
	 *
	 * @param int   $user_id User id.
	 * @param array $extra   Additional tags.
	 * @return array<string,string>
	 */
	public function tags( $user_id, $extra = array() ) {
		$user = get_userdata( absint( $user_id ) );

		$tags = array(
			'{site_name}'          => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'{site_url}'           => home_url( '/' ),
			'{admin_email}'        => $this->admin_recipient(),
			'{user_name}'          => $user ? $user->display_name : '',
			'{display_name}'       => $user ? $user->display_name : '',
			'{user_login}'         => $user ? $user->user_login : '',
			'{user_email}'         => $user ? $user->user_email : '',
			'{login_url}'          => usercraft_get_page_url( 'login' ),
			'{account_url}'        => usercraft_get_account_url( $user_id ),
			'{profile_url}'        => usercraft_get_profile_url( $user_id ),
			'{activate_url}'       => '',
			'{password_set_url}'   => '',
			'{password_reset_url}' => usercraft_get_page_url( 'password' ),
			'{post_title}'         => '',
			'{post_url}'           => '',
			'{request_type}'       => '',
			'{review_url}'         => '',
		);

		/**
		 * Filter email merge tags.
		 *
		 * @param array $tags    Tag => value.
		 * @param int   $user_id User id.
		 */
		$tags = apply_filters( 'usercraft_email_tags', $tags, $user_id );

		return array_merge( $tags, $extra );
	}

	/**
	 * Send a stored email template.
	 *
	 * @param string $template Template key.
	 * @param int    $user_id  Recipient user id.
	 * @param array  $tags     Extra merge tag values.
	 * @return bool
	 */
	public function send_template( $template, $user_id, $tags = array() ) {
		$emails = $this->templates();

		if ( ! isset( $emails[ $template ] ) || empty( $emails[ $template ]['enabled'] ) ) {
			return false;
		}

		$user = get_userdata( absint( $user_id ) );
		if ( ! $user ) {
			return false;
		}

		// Informational emails honour the member's notification preferences.
		// Security-critical templates (activation, password reset, deletion) are
		// deliberately not gated: a member must always be able to recover access.
		$preference = $this->preference_for( $template );
		if ( $preference && ! Usercraft()->user()->notifications_enabled( $user_id, $preference ) ) {
			return false;
		}

		$subject = isset( $emails[ $template ]['subject'] ) ? $emails[ $template ]['subject'] : '';
		$body    = isset( $emails[ $template ]['body'] ) ? $emails[ $template ]['body'] : '';

		/**
		 * Filter an email before it is sent.
		 *
		 * @param array  $email    subject/body/to.
		 * @param string $template Template key.
		 * @param int    $user_id  Recipient.
		 */
		$email = apply_filters(
			'usercraft_email',
			array(
				'subject' => $subject,
				'body'    => $body,
				'to'      => $user->user_email,
			),
			$template,
			$user_id
		);

		$tags = $this->tags( $user_id, $tags );

		$subject = strtr( $email['subject'], $tags );
		$body    = strtr( $email['body'], $tags );

		return $this->send( $email['to'], $subject, $body );
	}

	/**
	 * Send a stored template to the site's notification address.
	 *
	 * The merge tags still describe the member the message is about, while the
	 * message itself goes to the owner. That keeps one editable template for
	 * “a member asked for something” instead of an admin-only copy.
	 *
	 * @param string $template  Template key.
	 * @param int    $user_id   Member the message is about.
	 * @param array  $tags      Extra merge tag values.
	 * @return bool
	 */
	public function send_admin_template( $template, $user_id, $tags = array() ) {
		$emails = $this->templates();

		if ( ! isset( $emails[ $template ] ) || empty( $emails[ $template ]['enabled'] ) ) {
			return false;
		}

		$tags    = $this->tags( $user_id, $tags );
		$subject = isset( $emails[ $template ]['subject'] ) ? strtr( $emails[ $template ]['subject'], $tags ) : '';
		$body    = isset( $emails[ $template ]['body'] ) ? strtr( $emails[ $template ]['body'], $tags ) : '';

		$to = apply_filters( 'usercraft_admin_notification_email', $this->admin_recipient(), $user_id );

		return $this->send( $to, $subject, $body );
	}

	/**
	 * Send an HTML email.
	 *
	 * @param string|array $to      Recipient(s).
	 * @param string       $subject Subject.
	 * @param string       $body    Plain body (newlines preserved).
	 * @param array        $headers Extra headers.
	 * @return bool
	 */
	public function send( $to, $subject, $body, $headers = array() ) {
		$html_mode = $this->html_enabled();

		$headers[] = 'Content-Type: ' . ( $html_mode ? 'text/html' : 'text/plain' ) . '; charset=UTF-8';

		$message = wpautop( wp_kses_post( make_clickable( $body ) ) );

		if ( $html_mode ) {
			$html  = '<div style="font-family:-apple-system,Segoe UI,Roboto,Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;color:#111">';
			$html .= '<div style="max-width:600px;margin:0 auto;padding:24px">';
			// Activation/reset emails carry bare URLs; linkify them before kses so the
			// href survives and the member gets a tappable button-like link.
			$html .= $message;
			$html .= '<hr style="border:none;border-top:1px solid #eee;margin:24px 0" />';
			$html .= '<p style="font-size:12px;color:#666">' . esc_html( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) . '</p>';
			$html .= '</div></div>';

			/**
			 * Filter the final email HTML.
			 *
			 * @param string $html    HTML body.
			 * @param string $subject Subject.
			 * @param mixed  $to      Recipients.
			 */
			$message = apply_filters( 'usercraft_email_html', $html, $subject, $to );
		} else {
			// Plain text: keep the line breaks and drop the markup a template
			// may carry, so nothing arrives as literal tags.
			$message = wp_strip_all_tags( wp_specialchars_decode( $body, ENT_QUOTES ) );
		}

		add_filter( 'wp_mail_from', array( $this, 'from_email' ) );
		add_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );

		$this->sending = true;
		$sent          = wp_mail( $to, $subject, $message, $headers );
		$this->sending = false;

		remove_filter( 'wp_mail_from', array( $this, 'from_email' ) );
		remove_filter( 'wp_mail_from_name', array( $this, 'from_name' ) );

		return $sent;
	}

	/**
	 * Notification preference that governs a stored email template.
	 *
	 * @param string $template Template key.
	 * @return string Preference slug, or '' when the email is always sent.
	 */
	public function preference_for( $template ) {
		$map = array(
			'welcome'          => 'account',
			'pending'          => 'account',
			'account_approved' => 'account',
			'account_rejected' => 'account',
			'account_updated'  => 'account',
			'post_pending'     => 'comments',
			'post_published'   => 'comments',
		);

		/**
		 * Filter which notification preference gates an email template.
		 *
		 * @param string $preference Preference slug ('' sends it always).
		 * @param string $template   Template key.
		 */
		return (string) apply_filters( 'usercraft_email_preference', isset( $map[ $template ] ) ? $map[ $template ] : '', $template );
	}

	/**
	 * Notify the site administrator about a new registration.
	 *
	 * @param int $user_id User id.
	 * @return bool
	 */
	public function notify_admin_new_user( $user_id ) {
		$emails = $this->templates();
		if ( empty( $emails['admin_new_user']['enabled'] ) ) {
			return false;
		}

		$user = get_userdata( absint( $user_id ) );
		if ( ! $user ) {
			return false;
		}

		$tags    = $this->tags( $user_id );
		$subject = strtr( $emails['admin_new_user']['subject'], $tags );
		$body    = strtr( $emails['admin_new_user']['body'], $tags );

		$to = apply_filters( 'usercraft_admin_notification_email', $this->admin_recipient(), $user_id );

		return $this->send( $to, $subject, $body );
	}
}
