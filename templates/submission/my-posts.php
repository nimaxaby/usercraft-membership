<?php
declare(strict_types=1);

/**
 * A member's submissions.
 *
 * @var array $args { query, user_id, can_edit, can_delete, approval, edit_approval, submit_url, notice }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$query    = $args['query'];
$statuses = array(
	'publish' => array( 'published', __( 'Published', 'usercraft-membership' ) ),
	'pending' => array( 'pending', __( 'Pending review', 'usercraft-membership' ) ),
	'draft'   => array( 'draft', __( 'Draft', 'usercraft-membership' ) ),
	'future'  => array( 'future', __( 'Scheduled', 'usercraft-membership' ) ),
	'private' => array( 'private', __( 'Private', 'usercraft-membership' ) ),
);
?>
<div class="uc-my-posts">
	<header class="uc-my-posts-header">
		<h2 class="uc-panel-title"><?php echo usercraft_icon( 'file-text' ); ?><?php esc_html_e( 'My posts', 'usercraft-membership' ); ?></h2>
		<a class="uc-button uc-button-primary uc-button-small" href="<?php echo esc_url( $args['submit_url'] ); ?>">
			<?php echo usercraft_icon( 'plus' ); ?>
			<?php esc_html_e( 'New submission', 'usercraft-membership' ); ?>
		</a>
	</header>

	<?php echo wp_kses( $args['notice'], usercraft_allowed_html() ); ?>

	<?php if ( ! $query->have_posts() ) : ?>
		<p class="uc-empty"><span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'inbox' ); ?></span><?php esc_html_e( 'You have not submitted anything yet.', 'usercraft-membership' ); ?></p>
	<?php else : ?>
		<ul class="uc-my-posts-list">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				$post_id = get_the_ID();
				$status    = get_post_status( $post_id );
				$badge     = isset( $statuses[ $status ] ) ? $statuses[ $status ] : array( 'default', $status );
				$requested = Usercraft()->submission()->delete_requested( $post_id );
				$edited    = Usercraft()->submission()->edit_requested( $post_id );
				?>
				<li class="uc-my-post" data-uc-post="<?php echo esc_attr( $post_id ); ?>">
					<div class="uc-my-post-main">
						<h3 class="uc-my-post-title">
							<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php the_title(); ?></a>
						</h3>
						<p class="uc-my-post-meta">
							<span class="uc-status-badge uc-status-<?php echo esc_attr( $badge[0] ); ?>"><?php echo esc_html( $badge[1] ); ?></span>
							<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $post_id ) ); ?>"><?php echo esc_html( get_the_date( '', $post_id ) ); ?></time>
							<span class="uc-my-post-type"><?php echo esc_html( get_post_type_object( get_post_type( $post_id ) )->labels->singular_name ); ?></span>
						</p>
					</div>

					<div class="uc-my-post-actions">
						<?php if ( $edited ) : ?>
							<span class="uc-my-post-note">
								<?php esc_html_e( 'Edit waiting for the site owner.', 'usercraft-membership' ); ?>
							</span>
						<?php endif; ?>

						<?php if ( $args['can_edit'] ) : ?>
							<a class="uc-button uc-button-ghost uc-button-small" href="<?php echo esc_url( Usercraft()->submission()->edit_url( $post_id ) ); ?>">
								<?php echo usercraft_icon( 'pencil' ); ?>
								<?php esc_html_e( 'Edit', 'usercraft-membership' ); ?>
							</a>
						<?php endif; ?>

						<?php if ( $requested ) : ?>
							<span class="uc-my-post-note">
								<?php esc_html_e( 'Deletion requested — waiting for the site owner.', 'usercraft-membership' ); ?>
							</span>
						<?php elseif ( $args['can_delete'] ) : ?>
							<a class="uc-button uc-button-ghost uc-button-small uc-danger" href="<?php echo esc_url( Usercraft()->submission()->delete_url( $post_id ) ); ?>" data-uc-confirm="<?php echo esc_attr( $args['approval'] ? __( 'Ask the site owner to delete this post?', 'usercraft-membership' ) : __( 'Delete this post?', 'usercraft-membership' ) ); ?>">
								<?php echo usercraft_icon( 'trash', array( 'tone' => 'danger' ) ); ?>
								<?php echo esc_html( $args['approval'] ? __( 'Request deletion', 'usercraft-membership' ) : __( 'Delete', 'usercraft-membership' ) ); ?>
							</a>
						<?php endif; ?>

						<?php
						/**
						 * Fires in the actions cell of a member's post row.
						 *
						 * @param int      $post_id Post id.
						 * @param \WP_Post $post    Post.
						 */
						do_action( 'usercraft_my_posts_actions', $post_id, get_post( $post_id ) );
						?>
					</div>
				</li>
				<?php
			endwhile;
			?>
		</ul>
	<?php endif; ?>
</div>
