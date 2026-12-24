<?php
declare(strict_types=1);

/**
 * Posts tab.
 *
 * @var array $args { user_id, query }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$query = $args['query'];
?>
<section class="uc-panel uc-panel-posts">
	<?php if ( ! $query->have_posts() ) : ?>
		<p class="uc-empty"><span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'file-text' ); ?></span><?php esc_html_e( 'No posts yet.', 'usercraft-membership' ); ?></p>
	<?php else : ?>
		<ul class="uc-post-list">
			<?php
			while ( $query->have_posts() ) :
				$query->the_post();
				?>
				<li class="uc-post-item">
					<h3 class="uc-post-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
					<p class="uc-post-meta">
						<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					</p>
					<div class="uc-post-excerpt"><?php the_excerpt(); ?></div>
				</li>
				<?php
			endwhile;
			?>
		</ul>
	<?php endif; ?>
</section>
