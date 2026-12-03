<?php
declare(strict_types=1);

/**
 * Profile changes waiting for the site owner.
 *
 * A verified member's details are the ones the blue check vouches for, so a
 * change is a request: it waits here until it is approved or declined, and
 * both decisions are emailed to the member.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Plugin;
use Usercraft\Profile;

defined( 'ABSPATH' ) || exit;

/**
 * Class Profile_Changes_Admin.
 */
class Profile_Changes_Admin {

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
	 * Register hooks. Decisions are handled by the Profile service.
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

		$pending = $this->pending();
		?>
		<div class="wrap uc-admin">
			<h1><?php esc_html_e( 'Profile changes', 'usercraft-membership' ); ?></h1>

			<?php Settings::print_queued_notices(); ?>

			<p class="description">
				<?php esc_html_e( 'A verified member’s profile only changes after you approve it. The profile keeps its current details while a request waits, and the member is told by email when you decide.', 'usercraft-membership' ); ?>
			</p>

			<?php if ( ! $pending ) : ?>
				<p class="uc-admin-empty"><?php esc_html_e( 'No profile changes are waiting right now.', 'usercraft-membership' ); ?></p>
			<?php else : ?>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Member', 'usercraft-membership' ); ?></th>
							<th><?php esc_html_e( 'Requested changes', 'usercraft-membership' ); ?></th>
							<th><?php esc_html_e( 'Requested', 'usercraft-membership' ); ?></th>
							<th><?php esc_html_e( 'Decision', 'usercraft-membership' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $pending as $user_id ) : ?>
							<?php
							$request = Usercraft()->profile()->change_request( $user_id );
							$user    = get_userdata( $user_id );

							if ( ! $request ) {
								continue;
							}
							?>
							<tr>
								<td>
									<?php echo wp_kses( Usercraft()->verification()->name( $user_id, $user ? $user->display_name : '#' . $user_id ), usercraft_allowed_html() ); ?>
									<br />
									<a href="<?php echo esc_url( get_edit_user_link( $user_id ) ); ?>"><?php esc_html_e( 'Edit member', 'usercraft-membership' ); ?></a>
									&middot;
									<a href="<?php echo esc_url( usercraft_get_profile_url( $user_id ) ); ?>"><?php esc_html_e( 'View profile', 'usercraft-membership' ); ?></a>
								</td>
								<td>
									<?php foreach ( $this->change_rows( $user_id, $request ) as $row ) : ?>
										<p class="uc-change-row">
											<strong><?php echo esc_html( $row['label'] ); ?>:</strong>
											<?php if ( $row['link'] ) : ?>
												<a href="<?php echo esc_url( $row['link'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $row['value'] ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $row['value'] ); ?>
											<?php endif; ?>
										</p>
									<?php endforeach; ?>
								</td>
								<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $request['time'] ) ); ?></td>
								<td>
									<?php $this->decision_form( $user_id, 'approve', __( 'Approve', 'usercraft-membership' ), 'button button-primary' ); ?>
									<?php $this->decision_form( $user_id, 'reject', __( 'Decline', 'usercraft-membership' ), 'button' ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Members with a profile change waiting for a decision.
	 *
	 * @return array<int,int> User ids.
	 */
	private function pending() {
		$query = new \WP_User_Query(
			array(
				'meta_key'     => Profile::CHANGE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare' => 'EXISTS',
				'number'       => 100,
				'fields'       => 'ID',
				'orderby'      => 'registered',
				'order'        => 'DESC',
			)
		);

		return array_map( 'absint', (array) $query->get_results() );
	}

	/**
	 * The requested values, ready to print.
	 *
	 * @param int   $user_id Member.
	 * @param array $request Stored request.
	 * @return array<int,array{label:string,value:string,link:string}>
	 */
	private function change_rows( $user_id, $request ) {
		$fields = Usercraft()->fields()->get_form_fields(
			absint( $request['form_id'] ),
			array(
				'mode'    => 'profile',
				'user_id' => $user_id,
			)
		);

		$rows = array();

		foreach ( (array) $request['values'] as $id => $value ) {
			$field  = isset( $fields[ $id ] ) ? $fields[ $id ] : array();
			$rows[] = array(
				'label' => isset( $field['label'] ) ? $field['label'] : $id,
				'value' => $this->format_value( $value, $field ),
				'link'  => $this->value_link( $value, $field ),
			);
		}

		foreach ( (array) $request['removed'] as $id ) {
			$rows[] = array(
				'label' => isset( $fields[ $id ]['label'] ) ? $fields[ $id ]['label'] : $id,
				'value' => __( 'Removed', 'usercraft-membership' ),
				'link'  => '',
			);
		}

		return $rows;
	}

	/**
	 * A submitted value as plain text.
	 *
	 * @param mixed $value Submitted value.
	 * @param array $field Field definition.
	 * @return string
	 */
	private function format_value( $value, $field ) {
		if ( is_array( $value ) ) {
			$parts = array();
			foreach ( $value as $key => $item ) {
				if ( is_array( $item ) ) {
					$parts[] = implode( ': ', array_map( 'sanitize_text_field', array_filter( $item, 'is_scalar' ) ) );
				} else {
					$parts[] = sanitize_text_field( (string) $item );
				}
			}
			$value = implode( ', ', array_filter( $parts ) );
		}

		$value = (string) $value;

		if ( isset( $field['type'] ) && in_array( $field['type'], array( 'image', 'file' ), true ) && ctype_digit( $value ) ) {
			$url = wp_get_attachment_url( (int) $value );
			if ( $url ) {
				return wp_basename( $url );
			}
		}

		$value = wp_strip_all_tags( $value );

		return function_exists( 'mb_strimwidth' ) && mb_strlen( $value ) > 160
			? mb_strimwidth( $value, 0, 160, '…' )
			: $value;
	}

	/**
	 * Link to a submitted file, when the value is one.
	 *
	 * @param mixed $value Submitted value.
	 * @param array $field Field definition.
	 * @return string
	 */
	private function value_link( $value, $field ) {
		if ( ! isset( $field['type'] ) || ! in_array( $field['type'], array( 'image', 'file' ), true ) || ! ctype_digit( (string) $value ) ) {
			return '';
		}

		$url = wp_get_attachment_url( (int) $value );

		return $url ? $url : '';
	}

	/**
	 * A single decision button.
	 *
	 * @param int    $user_id  Member.
	 * @param string $decision approve|reject.
	 * @param string $label    Button label.
	 * @param string $class    CSS class.
	 * @return void
	 */
	private function decision_form( $user_id, $decision, $label, $class ) {
		$action = 'approve' === $decision ? 'usercraft_approve_profile_change' : 'usercraft_reject_profile_change';
		$nonce  = $action . '_' . absint( $user_id );
		?>
		<form method="post" action="<?php echo esc_url( add_query_arg( array( 'user' => absint( $user_id ) ), admin_url( 'admin-post.php' ) ) ); ?>" class="uc-inline-form">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>" />
			<?php wp_nonce_field( $nonce ); ?>
			<button type="submit" class="<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}
}
