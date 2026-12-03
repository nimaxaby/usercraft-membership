<?php
declare(strict_types=1);

/**
 * Feedback form and direct contact details for the site owner.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Feedback_Admin.
 */
class Feedback_Admin {

	/**
	 * Render the feedback screen and contact routes that do not depend on email.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$mail_body = implode(
			"\n",
			array(
				__( 'Site', 'usercraft-membership' ) . ': ' . esc_url_raw( home_url( '/' ) ),
				__( 'Topic', 'usercraft-membership' ) . ': ',
				__( 'Message', 'usercraft-membership' ) . ': ',
			)
		);
		$mail_url  = 'mailto:support@usercraft.org?subject=' . rawurlencode( __( 'Feedback about UserCraft', 'usercraft-membership' ) ) . '&body=' . rawurlencode( $mail_body );
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'Contact and feedback', 'usercraft-membership' ); ?></h1>
			<p class="uc-admin-lead"><?php esc_html_e( 'Choose a direct contact method. Email opens your own email app with the site address and blank topic and message fields; nothing is sent by UserCraft.', 'usercraft-membership' ); ?></p>

			<div class="uc-admin-feedback-layout">
				<section class="uc-admin-feedback-card">
					<h2><?php esc_html_e( 'Email', 'usercraft-membership' ); ?></h2>
					<p><?php esc_html_e( 'This opens your configured email application. Review the draft and send it yourself; UserCraft never sends feedback in the background.', 'usercraft-membership' ); ?></p>
					<p><a class="button button-primary" href="<?php echo esc_url( $mail_url ); ?>"><?php esc_html_e( 'Write an email', 'usercraft-membership' ); ?></a></p>
					<p class="description"><?php esc_html_e( 'The draft includes only this site’s address and blank fields for a topic and message. Do not include passwords, API keys or other secrets.', 'usercraft-membership' ); ?></p>
				</section>

				<section class="uc-admin-feedback-card">
					<h2><?php esc_html_e( 'Contact UserCraft directly', 'usercraft-membership' ); ?></h2>
					<p><?php esc_html_e( 'These external links do not use this site’s mail setup.', 'usercraft-membership' ); ?></p>
					<ul class="uc-admin-feedback-links">
						<li><strong><?php esc_html_e( 'Email', 'usercraft-membership' ); ?>:</strong> <a href="mailto:support@usercraft.org">support@usercraft.org</a></li>
						<li><strong><?php esc_html_e( 'Website', 'usercraft-membership' ); ?>:</strong> <a href="https://usercraft.org" target="_blank" rel="noopener noreferrer">usercraft.org</a></li>
					</ul>
				</section>
			</div>
		</div>
		<?php
	}
}
