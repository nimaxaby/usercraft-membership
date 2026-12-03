<?php
declare(strict_types=1);

/**
 * Members screen: list, filter and moderate members.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Users_Admin.
 */
class Users_Admin {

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
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_usercraft_member_action', array( $this, 'handle_action' ) );
	}

	/**
	 * Members screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$status = isset( $_GET['usercraft_status'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_status'] ) ) : '';

		$args = array(
			'number'      => 20,
			'paged'       => $paged,
			'count_total' => true,
			'orderby'     => 'registered',
			'order'       => 'DESC',
		);

		if ( $search ) {
			$args['search']         = '*' . $search . '*';
			$args['search_columns'] = array( 'user_login', 'user_email', 'display_name' );
		}

		if ( $status ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => 'usercraft_status',
					'value' => $status,
				),
			);
		}

		$query    = new \WP_User_Query( $args );
		$statuses = Usercraft()->user()->statuses();
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'Members', 'usercraft-membership' ); ?></h1>

			<?php if ( isset( $_GET['usercraft_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links. ?>
				<?php Settings::admin_notice( __( 'Member updated.', 'usercraft-membership' ) ); ?>
			<?php endif; ?>

			<form method="get" class="uc-admin-filters">
				<input type="hidden" name="page" value="usercraft-members" />
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Name, username or email', 'usercraft-membership' ); ?>" />
				<select name="usercraft_status">
					<option value=""><?php esc_html_e( 'Any status', 'usercraft-membership' ); ?></option>
					<?php foreach ( $statuses as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $status, $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php submit_button( __( 'Filter', 'usercraft-membership' ), 'secondary', '', false ); ?>
			</form>

			<table class="widefat striped uc-admin-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Member', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Email', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Role', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Status', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Registered', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'usercraft-membership' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $query->get_results() ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'No members found.', 'usercraft-membership' ); ?></td></tr>
					<?php endif; ?>

					<?php
					foreach ( $query->get_results() as $user ) :
						$member_status = Usercraft()->user()->status( $user->ID );
						?>
						<tr>
							<td>
								<?php echo wp_kses( get_avatar( $user->ID, 32 ), usercraft_allowed_html() ); ?>
								<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a>
								<div><code class="uc-code">@<?php echo esc_html( $user->user_login ); ?></code></div>
							</td>
							<td><?php echo esc_html( $user->user_email ); ?></td>
							<td>
								<?php
								$role_names = wp_roles()->get_names();
								$role_list  = array();
								foreach ( (array) $user->roles as $role ) {
									$role_list[] = isset( $role_names[ $role ] ) ? translate_user_role( $role_names[ $role ] ) : $role;
								}
								echo esc_html( $role_list ? implode( ', ', $role_list ) : '—' );
								?>
							</td>
							<td>
								<span class="uc-badge uc-badge-status uc-badge-<?php echo esc_attr( $member_status ); ?>">
									<?php echo esc_html( isset( $statuses[ $member_status ] ) ? $statuses[ $member_status ] : $member_status ); ?>
								</span>
							</td>
							<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $user->user_registered ) ); ?></td>
							<td class="uc-admin-actions">
								<?php
								$actions = array();

								if ( in_array( $member_status, array( 'pending', 'email' ), true ) ) {
									$actions['approve'] = array( __( 'Approve', 'usercraft-membership' ), 'approved' );
								}
								if ( 'rejected' !== $member_status ) {
									$actions['reject'] = array( __( 'Reject', 'usercraft-membership' ), 'rejected' );
								}
								if ( 'deactivated' !== $member_status ) {
									$actions['deactivate'] = array( __( 'Deactivate', 'usercraft-membership' ), 'deactivated' );
								}
								if ( ! in_array( $member_status, array( 'approved', 'pending' ), true ) ) {
									$actions['approve'] = array( __( 'Approve', 'usercraft-membership' ), 'approved' );
								}
								$actions['resend'] = array( __( 'Resend activation', 'usercraft-membership' ), 'resend' );

								foreach ( $actions as $key => $action ) :
									$url = wp_nonce_url(
										add_query_arg(
											array(
												'action' => 'usercraft_member_action',
												'user'   => $user->ID,
												'do'     => $key,
												'usercraft_status' => $action[1],
											),
											admin_url( 'admin-post.php' )
										),
										'usercraft_member_' . $user->ID . '_' . $key
									);
									?>
									<a class="button button-small" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $action[0] ); ?></a>
									<?php
								endforeach;
								?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$total = (int) $query->get_total();
			$pages = (int) ceil( $total / 20 );

			echo wp_kses(
				paginate_links(
					array(
						'base'      => add_query_arg( 'paged', '%#%' ),
						'format'    => '',
						'current'   => $paged,
						'total'     => max( 1, $pages ),
						'prev_text' => '‹',
						'next_text' => '›',
					)
				),
				usercraft_allowed_html()
			);
			?>
		</div>
		<?php
	}

	/**
	 * Handle member actions.
	 *
	 * @return void
	 */
	public function handle_action() {
		$user_id = isset( $_GET['user'] ) ? absint( wp_unslash( $_GET['user'] ) ) : 0;
		$action  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$status  = isset( $_GET['usercraft_status'] ) ? sanitize_key( wp_unslash( $_GET['usercraft_status'] ) ) : '';

		if ( ! current_user_can( 'manage_options' ) || ! $user_id ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		check_admin_referer( 'usercraft_member_' . $user_id . '_' . $action );

		// Never change the status of the current administrator or any user who
		// can manage options: that would lock the site out. Resending an
		// activation email changes nothing, so it stays available.
		if ( $status && user_can( $user_id, 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change the status of an administrator.', 'usercraft-membership' ) );
		}

		if ( 'resend' === $action ) {
			Usercraft()->auth()->send_activation_email( $user_id );
		} elseif ( $status ) {
			Usercraft()->user()->set_status( $user_id, $status );

			/**
			 * Fires when an administrator changes a member's status.
			 *
			 * @param int    $user_id User id.
			 * @param string $status  New status.
			 * @param string $action  Requested action.
			 */
			do_action( 'usercraft_admin_member_action', $user_id, $status, $action );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'usercraft-members', 'usercraft_saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
