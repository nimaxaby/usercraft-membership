<?php
declare(strict_types=1);

/**
 * About tab.
 *
 * The panel deliberately carries no title: the tab name above it already says
 * “About”. The owner gets a “+” shortcut whenever the biography is empty, so
 * the introduction can be written right here.
 *
 * @var array $args { user_id, fields, edit_url, add_form_id, bio, bio_empty, is_owner }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$fields    = isset( $args['fields'] ) ? (array) $args['fields'] : array();
$edit_url  = isset( $args['edit_url'] ) ? (string) $args['edit_url'] : '';
$form_id   = isset( $args['add_form_id'] ) ? absint( $args['add_form_id'] ) : 0;
$bio_empty = ! empty( $args['bio_empty'] );
$can_add   = ! empty( $args['is_owner'] ) && $form_id;
$add_args  = array(
	'user_id'  => isset( $args['user_id'] ) ? absint( $args['user_id'] ) : 0,
	'form_id'  => $form_id,
	'bio'      => isset( $args['bio'] ) ? (string) $args['bio'] : '',
	'edit_url' => $edit_url,
);
?>
<section class="uc-panel uc-panel-about">
	<?php if ( $fields ) : ?>
		<dl class="uc-about-list">
			<?php foreach ( $fields as $id => $field ) : ?>
				<?php
				// The biography is the one row that reads as a paragraph of its
				// own: it keeps no “Biography” heading above it.
				$bare = 'description' === $id;
				?>
				<div class="uc-about-item uc-about-<?php echo esc_attr( $id ); ?><?php echo $bare ? ' uc-about-bare' : ''; ?>">
					<?php if ( ! $bare ) : ?>
						<dt class="uc-about-label"><?php echo esc_html( $field['label'] ); ?></dt>
					<?php endif; ?>
					<dd class="uc-about-value">
						<?php if ( 'url' === $field['type'] ) : ?>
							<a href="<?php echo esc_url( $field['value'] ); ?>" rel="nofollow noopener" target="_blank"><?php echo esc_html( $field['value'] ); ?></a>
						<?php else : ?>
							<?php echo wp_kses_post( wpautop( (string) $field['value'] ) ); ?>
						<?php endif; ?>
					</dd>
				</div>
			<?php endforeach; ?>
		</dl>

		<?php if ( $can_add && $bio_empty ) : ?>
			<?php usercraft_template( 'profile/about-add', $add_args ); ?>
		<?php elseif ( $edit_url ) : ?>
			<div class="uc-about-actions">
				<a class="uc-button uc-button-ghost uc-button-small uc-about-edit" href="<?php echo esc_url( $edit_url ); ?>">
					<?php echo usercraft_icon( 'pencil' ); ?>
					<?php esc_html_e( 'Edit profile', 'usercraft-membership' ); ?>
				</a>
			</div>
		<?php endif; ?>
	<?php elseif ( $can_add ) : ?>
		<p class="uc-about-empty-text"><?php esc_html_e( 'Nothing has been shared yet.', 'usercraft-membership' ); ?></p>
		<?php usercraft_template( 'profile/about-add', $add_args ); ?>
	<?php else : ?>
		<p class="uc-empty"><span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'inbox' ); ?></span><?php esc_html_e( 'Nothing has been shared yet.', 'usercraft-membership' ); ?></p>
	<?php endif; ?>
</section>
