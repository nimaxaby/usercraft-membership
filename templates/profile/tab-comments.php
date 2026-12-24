<?php
declare(strict_types=1);

/**
 * Comments tab.
 *
 * @var array $args { user_id, comments }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

$comments = isset( $args['comments'] ) ? (array) $args['comments'] : array();
?>
<section class="uc-panel uc-panel-comments">
	<?php if ( ! $comments ) : ?>
		<p class="uc-empty"><span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'message' ); ?></span><?php esc_html_e( 'No comments yet.', 'usercraft-membership' ); ?></p>
	<?php else : ?>
		<ul class="uc-comment-list">
			<?php foreach ( $comments as $comment ) : ?>
				<li class="uc-comment-item">
					<div class="uc-comment-text"><?php echo wp_kses_post( wpautop( get_comment_excerpt( $comment ) ) ); ?></div>
					<p class="uc-comment-meta">
						<a href="<?php echo esc_url( get_comment_link( $comment ) ); ?>">
							<?php
							printf(
								/* translators: %s: post title. */
								esc_html__( 'on %s', 'usercraft-membership' ),
								esc_html( get_the_title( $comment->comment_post_ID ) )
							);
							?>
						</a>
						&middot;
						<time datetime="<?php echo esc_attr( get_comment_date( DATE_W3C, $comment ) ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
