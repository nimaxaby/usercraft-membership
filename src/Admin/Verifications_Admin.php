<?php
declare(strict_types=1);

/**
 * Verification requests screen.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Verifications_Admin.
 */
class Verifications_Admin {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks. Decisions are handled by the Verification service.
	 *
	 * @return void
	 */
	public function init() {
	}

	/**
	 * Render the screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$verification = Usercraft()->verification();
		$pending      = $verification->query( 'pending' );
		$verified     = $verification->query( 'approved' );
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'Verification requests', 'usercraft-membership' ); ?></h1>

			<?php if ( isset( $_GET['usercraft_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links. ?>
				<?php Settings::admin_notice( __( 'Verification updated.', 'usercraft-membership' ) ); ?>
			<?php endif; ?>

			<p class="description">
				<?php esc_html_e( 'Members may request the blue check from their account area. Approving a request adds the check to their profile and directory card.', 'usercraft-membership' ); ?>
			</p>

			<h2><?php esc_html_e( 'Awaiting review', 'usercraft-membership' ); ?></h2>
			<?php if ( ! $pending ) : ?>
				<p class="uc-admin-empty"><?php esc_html_e( 'No pending requests right now.', 'usercraft-membership' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Member', 'usercraft-membership' ); ?></th>
							<th><?php esc_html_e( 'Message', 'usercraft-membership' ); ?></th>
							<th><?php esc_html_e( 'Documents', 'usercraft-membership' ); ?></th>
							<th><?php esc_html_e( 'Decision', 'usercraft-membership' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $pending as $user_id ) : ?>
							<?php
							$user = get_userdata( $user_id );
							$note = (string) get_user_meta( $user_id, 'usercraft_verification_note', true );
							$docs = $verification->documents( $user_id );
							?>
							<tr>
								<td>
									<strong><?php echo esc_html( $user ? $user->display_name : '#' . $user_id ); ?></strong><br />
									<a href="<?php echo esc_url( get_edit_user_link( $user_id ) ); ?>"><?php esc_html_e( 'Edit member', 'usercraft-membership' ); ?></a>
									&middot;
									<a href="<?php echo esc_url( usercraft_get_profile_url( $user_id ) ); ?>"><?php esc_html_e( 'View profile', 'usercraft-membership' ); ?></a>
								</td>
								<td><?php echo $note ? nl2br( esc_html( $note ) ) : '&mdash;'; ?></td>
								<td>
									<?php if ( $docs ) : ?>
										<?php foreach ( $docs as $doc ) : ?>
											<a href="<?php echo esc_url( $doc['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $doc['name'] ); ?></a><br />
										<?php endforeach; ?>
									<?php else : ?>
										&mdash;
									<?php endif; ?>
								</td>
								<td>
									<?php $this->decision_form( $user_id, 'approve', __( 'Approve', 'usercraft-membership' ), 'button button-primary' ); ?>
									<?php $this->decision_form( $user_id, 'reject', __( 'Reject', 'usercraft-membership' ), 'button' ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Verified members', 'usercraft-membership' ); ?></h2>
			<?php if ( ! $verified ) : ?>
				<p class="uc-admin-empty"><?php esc_html_e( 'Nobody is verified yet.', 'usercraft-membership' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<tbody>
						<?php foreach ( $verified as $user_id ) : ?>
							<?php $user = get_userdata( $user_id ); ?>
							<tr>
								<td>
									<?php echo wp_kses( $verification->badge( $user_id ), usercraft_allowed_html() ); ?>
									<strong><?php echo esc_html( $user ? $user->display_name : '#' . $user_id ); ?></strong>
								</td>
								<td><?php $this->decision_form( $user_id, 'revoke', __( 'Remove check', 'usercraft-membership' ), 'button' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * A single decision button.
	 *
	 * @param int    $user_id  Member.
	 * @param string $decision approve|reject|revoke.
	 * @param string $label    Button label.
	 * @param string $class    CSS class.
	 * @return void
	 */
	private function decision_form( $user_id, $decision, $label, $class ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-inline-form">
			<input type="hidden" name="action" value="usercraft_verification_decision" />
			<input type="hidden" name="user_id" value="<?php echo esc_attr( $user_id ); ?>" />
			<input type="hidden" name="decision" value="<?php echo esc_attr( $decision ); ?>" />
			<?php wp_nonce_field( 'usercraft_verification_decision' ); ?>
			<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}
}
