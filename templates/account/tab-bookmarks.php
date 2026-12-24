<?php
declare(strict_types=1);

/**
 * Account tab: saved posts and recipes.
 *
 * @var array $args { posts }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

$posts = isset( $args['posts'] ) ? (array) $args['posts'] : array();
?>
<section class="uc-panel uc-panel-bookmarks">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'bookmark' ); ?><?php esc_html_e( 'Bookmarks', 'usercraft-membership' ); ?></h2>
	<p class="uc-panel-description"><?php esc_html_e( 'Posts and recipes you saved for later.', 'usercraft-membership' ); ?></p>

	<?php if ( ! $posts ) : ?>
		<p class="uc-empty"><span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'bookmark' ); ?></span><?php esc_html_e( 'You have not bookmarked anything yet.', 'usercraft-membership' ); ?></p>
	<?php else : ?>
		<ul class="uc-bookmark-list">
			<?php
			foreach ( $posts as $post ) :
				$type = get_post_type_object( $post->post_type );
				?>
				<li class="uc-bookmark-item" data-uc-bookmark-item>
					<div>
						<h3 class="uc-bookmark-item-title">
							<a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a>
						</h3>
						<p class="uc-bookmark-item-meta">
							<?php
							echo esc_html( $type && isset( $type->labels->singular_name ) ? $type->labels->singular_name : $post->post_type );
							echo ' &middot; ';
							echo esc_html( get_the_date( '', $post ) );
							?>
						</p>
					</div>
					<?php
					echo wp_kses( Usercraft()->bookmarks()->button( $post->ID, array( 'remove' => true ) ), usercraft_allowed_html() );
					?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
