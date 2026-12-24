<?php
declare(strict_types=1);

/**
 * Pagination for directories, profiles and submission lists.
 *
 * @var array $args { paged, pages, base, type }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$paged = isset( $args['paged'] ) ? max( 1, (int) $args['paged'] ) : 1;
$pages = isset( $args['pages'] ) ? (int) $args['pages'] : 0;
$base  = isset( $args['base'] ) ? $args['base'] : '';
$type = isset( $args['type'] ) ? $args['type'] : 'links';

if ( $pages < 2 ) {
	return;
}

if ( 'directory' === $type ) {
	$links = paginate_links(
		array(
			'base'      => add_query_arg( 'usercraft_paged', '%#%', $base ),
			'format'    => '',
			'current'   => $paged,
			'total'     => $pages,
			'mid_size'  => 1,
			'end_size'  => 1,
			'type'      => 'array',
			'prev_text' => usercraft_icon( 'chevron-left', array( 'flip' => true ) ) . esc_html__( 'Previous', 'usercraft-membership' ),
			'next_text' => esc_html__( 'Next', 'usercraft-membership' ) . usercraft_icon( 'chevron-right', array( 'flip' => true ) ),
		)
	);
} else {
	$links = paginate_links(
		array(
			'base'      => add_query_arg( 'paged', '%#%', $base ),
			'format'    => '',
			'current'   => $paged,
			'total'     => $pages,
			'mid_size'  => 1,
			'end_size'  => 1,
			'type'      => 'array',
			'prev_text' => usercraft_icon( 'chevron-left', array( 'flip' => true ) ) . esc_html__( 'Previous', 'usercraft-membership' ),
			'next_text' => esc_html__( 'Next', 'usercraft-membership' ) . usercraft_icon( 'chevron-right', array( 'flip' => true ) ),
		)
	);
}

if ( ! $links ) {
	return;
}
?>
<nav class="uc-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'usercraft-membership' ); ?>">
	<ul class="uc-pagination-list">
		<?php foreach ( $links as $link ) : ?>
			<li class="uc-pagination-item"><?php echo usercraft_safe_html( $link ); ?></li>
		<?php endforeach; ?>
	</ul>
</nav>
