<?php
declare(strict_types=1);

/**
 * Profile tab: the posts a member saved for later.
 *
 * Read-only, and only posts that are public anyway: a visitor sees the same
 * list the member sees on their account screen minus anything the site keeps
 * out of sight.
 *
 * @var array $args { user_id, posts, is_owner }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$user_id = isset( $args['user_id'] ) ? (int) $args['user_id'] : 0;
$posts    = isset( $args['posts'] ) ? (array) $args['posts'] : array();
$is_owner = ! empty( $args['is_owner'] );
?>
<section class="uc-panel uc-panel-bookmarks uc-panel-profile-bookmarks">
	<h2 class="uc-panel-title"><?php echo usercraft_icon( 'bookmark' ); ?><?php esc_html_e( 'Bookmarks', 'usercraft-membership' ); ?></h2>
	<p class="uc-panel-description">
		<?php
		echo esc_html(
			$is_owner
				? __( 'Posts and recipes you saved for later.', 'usercraft-membership' )
				: __( 'Posts and recipes this member saved for later.', 'usercraft-membership' )
		);
		?>
	</p>

	<?php if ( ! $posts ) : ?>
		<p class="uc-empty">
			<span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'bookmark' ); ?></span>
			<?php
			echo esc_html(
				$is_owner
					? __( 'You have not bookmarked anything yet.', 'usercraft-membership' )
					: __( 'No bookmarks to show yet.', 'usercraft-membership' )
			);
			?>
		</p>
	<?php else : ?>
		<ul class="uc-bookmark-list">
			<?php
			foreach ( $posts as $post ) :
				$type = get_post_type_object( $post->post_type );
				?>
				<li class="uc-bookmark-item">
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
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<?php if ( $is_owner ) : ?>
		<p class="uc-panel-footer">
			<a class="uc-button uc-button-small" href="<?php echo esc_url( usercraft_get_account_url( $user_id, 'bookmarks' ) ); ?>">
				<?php echo usercraft_icon( 'bookmark' ); ?>
				<?php esc_html_e( 'Manage your bookmarks', 'usercraft-membership' ); ?>
			</a>
		</p>
	<?php endif; ?>
</section>
