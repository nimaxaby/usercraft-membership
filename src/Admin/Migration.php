<?php
declare(strict_types=1);

/**
 * Migration screen: give existing accounts a Usercraft membership.
 *
 * Kept apart from Tools on purpose: moving members (and what they left on the
 * site) is a one-off, careful job, not a setting to export.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Migrator;
use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Migration.
 */
class Migration {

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
	 * The migrator registers its own request handler.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Render the migration screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$migrator = Usercraft()->migrator();
		$resume   = $migrator->resume();
		$post     = admin_url( 'admin-post.php' );
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'Migrate to UserCraft', 'usercraft-membership' ); ?></h1>
			<p class="uc-admin-lead">
				<?php esc_html_e( 'Give the accounts that are already in this database a UserCraft membership, and bring along what their old membership plugin kept about them.', 'usercraft-membership' ); ?>
			</p>
			<?php Settings::print_queued_notices(); ?>

			<p class="description">
				<?php esc_html_e( 'Nothing is deleted and nothing is overwritten: a value this site already has wins, the role an account already has is kept, and running the same migration twice changes nothing the second time. Administrators are never turned into members.', 'usercraft-membership' ); ?>
			</p>

			<table class="widefat striped uc-migrate-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Where the members come from', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Accounts', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Already migrated', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Waiting', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Start', 'usercraft-membership' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $migrator->sources() as $slug => $source ) : ?>
						<?php
						$detected = $migrator->detected( $slug );
						$role     = 'role' === $slug && ! empty( $resume['role'] ) ? (string) $resume['role'] : '';
						$scan     = $detected && ( 'role' !== $slug || $role ) ? $migrator->scan( $slug, $role ? array( 'role' => $role ) : array() ) : array( 'total' => 0, 'imported' => 0, 'remaining' => 0 );
						$resuming = $resume && isset( $resume['source'] ) && $resume['source'] === $slug;
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $source['label'] ); ?></strong>
								<?php if ( ! $detected ) : ?>
									<br /><span class="uc-setup-hint"><?php esc_html_e( 'No data from this plugin was found here.', 'usercraft-membership' ); ?></span>
								<?php else : ?>
									<br /><span class="description"><?php echo esc_html( $source['help'] ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( number_format_i18n( $scan['total'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $scan['imported'] ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( $scan['remaining'] ) ); ?></td>
							<td>
								<?php if ( $detected ) : ?>
									<form method="post" action="<?php echo esc_url( $post ); ?>">
										<input type="hidden" name="action" value="usercraft_migrate_members" />
										<input type="hidden" name="usercraft_source" value="<?php echo esc_attr( $slug ); ?>" />
										<input type="hidden" name="usercraft_offset" value="<?php echo esc_attr( (string) ( $resuming ? absint( $resume['offset'] ) : 0 ) ); ?>" />
										<?php wp_nonce_field( 'usercraft_migrate' ); ?>

										<?php if ( ! empty( $source['option'] ) ) : ?>
											<label class="screen-reader-text" for="uc-migrate-role-<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Role to import', 'usercraft-membership' ); ?></label>
											<select id="uc-migrate-role-<?php echo esc_attr( $slug ); ?>" name="usercraft_role">
												<option value=""><?php esc_html_e( '— Choose a role —', 'usercraft-membership' ); ?></option>
												<?php foreach ( Usercraft()->roles()->wp_roles() as $role_slug => $role_label ) : ?>
													<option value="<?php echo esc_attr( $role_slug ); ?>"<?php selected( $role, $role_slug ); ?>><?php echo esc_html( translate_user_role( $role_label ) ); ?></option>
												<?php endforeach; ?>
											</select>
										<?php endif; ?>

										<?php if ( $resuming ) : ?>
											<button type="submit" class="button button-primary">
												<?php
												echo esc_html(
													sprintf(
														/* translators: 1: number already read, 2: total number. */
														__( 'Continue (%1$s of %2$s)', 'usercraft-membership' ),
														number_format_i18n( absint( $resume['offset'] ) ),
														number_format_i18n( absint( $resume['total'] ) )
													)
												);
												?>
											</button>
										<?php else : ?>
											<button type="submit" class="button"><?php esc_html_e( 'Import members', 'usercraft-membership' ); ?></button>
										<?php endif; ?>
									</form>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: number of accounts per request. */
						__( 'One press imports up to %s accounts, so a large site is never cut off by a timeout; press Continue until every account has been read.', 'usercraft-membership' ),
						number_format_i18n( Migrator::PER_REQUEST )
					)
				);
				?>
			</p>

			<h2><?php esc_html_e( 'What comes along', 'usercraft-membership' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'WordPress alone only holds a name, an email and a biography. Everything else a membership plugin kept about a member is read here too — when the source still has it.', 'usercraft-membership' ); ?>
			</p>
			<table class="widefat striped uc-migrate-data">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Data', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Where it comes from', 'usercraft-membership' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $this->transferable() as $row ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
							<td><?php echo esc_html( $row['source'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">
				<?php esc_html_e( 'An add-on that stores something of its own about a member can join in through the usercraft_migration_extras filter, so a shared feature added later is carried over without changing this screen.', 'usercraft-membership' ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Rows of the “what comes along” table.
	 *
	 * @return array<int,array{label:string,source:string}>
	 */
	private function transferable() {
		$rows = array(
			array(
				'label'  => __( 'Account state and role', 'usercraft-membership' ),
				'source' => __( 'The membership plugin’s own status, mapped to approved, pending, unconfirmed or deactivated.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Profile details', 'usercraft-membership' ),
				'source' => __( 'First and last name, biography, phone, city, country and website, read from the user record and the plugin’s own tables.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Profile photo and cover', 'usercraft-membership' ),
				'source' => __( 'The photo and cover attachment ids, plus the point of the cover that was chosen to stay visible.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Social network links', 'usercraft-membership' ),
				'source' => __( 'The networks the source plugin stored on the account; a link that already exists here is left alone.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Bookmarks and saved pages', 'usercraft-membership' ),
				'source' => __( 'Saved posts and pages from the Favorites plugin’s table, added to the member’s UserCraft bookmarks.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Points and trophies', 'usercraft-membership' ),
				'source' => __( 'myCred and GamiPress point totals, and the achievements BadgeOS or GamiPress awarded, kept for the member’s profile and for any add-on that shows them.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Profile settings', 'usercraft-membership' ),
				'source' => __( 'Privacy and notification choices the source stored, kept as UserCraft member settings when the member has not chosen one here yet.', 'usercraft-membership' ),
			),
			array(
				'label'  => __( 'Submitted posts', 'usercraft-membership' ),
				'source' => __( 'Posts and pages the member already wrote stay theirs: authorship is not touched, and the count is recorded so the account tab is right from the first visit.', 'usercraft-membership' ),
			),
		);

		/**
		 * Filter the rows of the “what comes along” table.
		 *
		 * @param array $rows Rows with label and source.
		 */
		return (array) apply_filters( 'usercraft_migration_transferable', $rows );
	}
}
