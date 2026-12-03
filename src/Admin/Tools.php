<?php
declare(strict_types=1);

/**
 * Tools screen: settings export and import.
 *
 * Member migration moved to its own screen (Usercraft → Migrate): it is a
 * one-off job about accounts, not a setting to carry between sites.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Tools.
 */
class Tools {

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
	 * Register hooks.
	 *
	 * The screen only renders forms that post to handlers owned by the
	 * transfer service, so there is nothing to hook here.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Render the Tools screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'UserCraft tools', 'usercraft-membership' ); ?></h1>
			<p class="uc-admin-lead"><?php esc_html_e( 'Take your settings to another site, or keep a copy of them before a big change.', 'usercraft-membership' ); ?></p>
			<?php Settings::print_queued_notices(); ?>
			<?php $this->render(); ?>
		</div>
		<?php
	}

	/**
	 * The export and the import, each in its own section.
	 *
	 * Every panel here is its own form, and the screen therefore has none
	 * around them (an HTML form may not contain another one).
	 *
	 * @return void
	 */
	private function render() {
		$transfer = Usercraft()->transfer();
		$pending  = $transfer->pending();
		$post     = admin_url( 'admin-post.php' );
		$export   = wp_nonce_url( add_query_arg( array( 'action' => 'usercraft_export_settings' ), $post ), 'usercraft_transfer' );
		?>
		<h2><?php esc_html_e( 'Export settings', 'usercraft-membership' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Write one JSON file holding the appearance, the access rules, the emails, the bookmarks, the social sign-in, the per-role behaviour and the page choices by address. Members and their data are never part of it, and neither are the provider keys it needs to talk to Google, GitHub, Facebook, Telegram or a captcha service: enter those on the site that will use them.', 'usercraft-membership' ); ?>
		</p>
		<p>
			<a class="button button-primary" href="<?php echo esc_url( $export ); ?>">
				<?php esc_html_e( 'Download the settings file', 'usercraft-membership' ); ?>
			</a>
			<span class="description"><?php esc_html_e( 'A JSON file named', 'usercraft-membership' ); ?> <code><?php echo esc_html( $transfer->filename() ); ?></code></span>
		</p>

		<h2><?php esc_html_e( 'Import settings', 'usercraft-membership' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Choose a settings file from this or another UserCraft site. It is read first and nothing is written until you confirm the summary below, so you always see what would change.', 'usercraft-membership' ); ?>
		</p>

		<form method="post" action="<?php echo esc_url( $post ); ?>" enctype="multipart/form-data" class="uc-tools-import">
			<input type="hidden" name="action" value="usercraft_import_settings" />
			<?php wp_nonce_field( 'usercraft_transfer' ); ?>
			<input type="file" name="usercraft_import" accept="application/json,.json" required />
			<?php submit_button( __( 'Read the file', 'usercraft-membership' ), 'secondary', 'submit', false ); ?>
		</form>
		<p class="description">
			<?php esc_html_e( 'Page choices are matched by address: a choice whose page does not exist on this site is skipped, never guessed.', 'usercraft-membership' ); ?>
		</p>

		<?php if ( $pending ) : ?>
			<?php $summary = $transfer->summary( $pending ); ?>
			<div class="card uc-transfer-summary">
				<h2><?php esc_html_e( 'Ready to import', 'usercraft-membership' ); ?></h2>
				<p>
					<?php
					printf(
						/* translators: 1: site the file came from, 2: number of settings that would change, 3: number of settings that already match. */
						esc_html__( 'The file was written on %1$s. It would change %2$s settings and leave %3$s as they are.', 'usercraft-membership' ),
						'<code>' . esc_html( empty( $pending['site'] ) ? __( 'an unknown site', 'usercraft-membership' ) : (string) $pending['site'] ) . '</code>',
						'<strong>' . esc_html( number_format_i18n( count( $summary['changed'] ) ) ) . '</strong>',
						esc_html( number_format_i18n( $summary['same'] ) )
					);
					?>
				</p>

				<?php if ( $summary['changed'] ) : ?>
					<p class="description"><?php esc_html_e( 'Settings that would change:', 'usercraft-membership' ); ?></p>
					<p><code><?php echo esc_html( implode( ', ', $summary['changed'] ) ); ?></code></p>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'This site already holds these values.', 'usercraft-membership' ); ?></p>
				<?php endif; ?>

				<?php if ( $summary['role_list'] ) : ?>
					<p class="description">
						<?php
						printf(
							/* translators: %s: role slugs. */
							esc_html__( 'Role rules for: %s.', 'usercraft-membership' ),
							'<code>' . esc_html( implode( ', ', $summary['role_list'] ) ) . '</code>'
						);
						?>
					</p>
				<?php endif; ?>

				<?php if ( $summary['pages'] ) : ?>
					<table class="widefat striped uc-transfer-pages">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Screen', 'usercraft-membership' ); ?></th>
								<th><?php esc_html_e( 'Address in the file', 'usercraft-membership' ); ?></th>
								<th><?php esc_html_e( 'Page on this site', 'usercraft-membership' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $summary['pages'] as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['label'] ); ?></td>
									<td><code><?php echo esc_html( $row['slug'] ); ?></code></td>
									<td>
										<?php if ( $row['page'] ) : ?>
											<?php echo esc_html( $row['title'] ); ?>
										<?php else : ?>
											<span class="uc-setup-hint"><?php esc_html_e( 'No page here has that address — this choice is skipped.', 'usercraft-membership' ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( $post ); ?>">
					<input type="hidden" name="action" value="usercraft_import_apply" />
					<?php wp_nonce_field( 'usercraft_transfer' ); ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Import these settings', 'usercraft-membership' ); ?></button>
				</form>
			</div>
		<?php endif; ?>
		<?php
	}
}
