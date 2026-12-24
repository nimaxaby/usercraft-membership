<?php
declare(strict_types=1);

/**
 * Bookmark toggle button.
 *
 * @var array $args { post_id, active, logged_in, login_url, design, icons, args }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$post_id   = (int) $args['post_id'];
$active    = ! empty( $args['active'] );
$logged_in = ! empty( $args['logged_in'] );
$remove    = ! empty( $args['args']['remove'] );
$design    = isset( $args['design'] ) && is_array( $args['design'] ) ? $args['design'] : array();

// An add-on may hand the button its own glyphs; the plugin's own button draws
// the bookmark from its icon set, so the saved state is filled rather than
// swapped for a different character.
$icons  = isset( $args['icons'] ) && is_array( $args['icons'] ) ? $args['icons'] : array( 'inactive' => '', 'active' => '' );
$glyphs = isset( $icons['inactive'] ) && '' !== (string) $icons['inactive'] || isset( $icons['active'] ) && '' !== (string) $icons['active'];

$style = isset( $design['style'] ) ? (string) $design['style'] : 'pill';
$label = $active
	? ( isset( $design['active_label'] ) ? $design['active_label'] : __( 'Bookmarked', 'usercraft-membership' ) )
	: ( isset( $design['label'] ) ? $design['label'] : __( 'Bookmark', 'usercraft-membership' ) );
$icon  = $active
	? ( isset( $icons['active'] ) ? (string) $icons['active'] : '' )
	: ( isset( $icons['inactive'] ) ? (string) $icons['inactive'] : '' );

$classes = array( 'uc-bookmark', 'uc-bookmark-style-' . sanitize_html_class( $style ) );
if ( $active ) {
	$classes[] = 'is-active';
}
$classes = implode( ' ', array_filter( $classes ) );
?>
<?php if ( ! $logged_in ) : ?>
	<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $args['login_url'] ); ?>" rel="nofollow">
		<span class="uc-bookmark-icon" aria-hidden="true"><?php echo '' !== $icon ? esc_html( $icon ) : usercraft_icon( 'bookmark' ); ?></span>
		<span class="uc-bookmark-label"><?php echo esc_html( isset( $design['label'] ) ? $design['label'] : __( 'Bookmark', 'usercraft-membership' ) ); ?></span>
	</a>
	<?php
	return;
endif;
?>
<button type="button" class="<?php echo esc_attr( $classes ); ?>" data-uc-bookmark="<?php echo esc_attr( $post_id ); ?>"<?php echo $remove ? ' data-uc-bookmark-remove="1"' : ''; ?>
	<?php if ( $glyphs ) : ?>
	data-uc-icon-inactive="<?php echo esc_attr( (string) $icons['inactive'] ); ?>"
	data-uc-icon-active="<?php echo esc_attr( (string) $icons['active'] ); ?>"
	<?php endif; ?>
	aria-pressed="<?php echo esc_attr( $active ? 'true' : 'false' ); ?>">
	<?php if ( $glyphs ) : ?>
		<span class="uc-bookmark-icon uc-bookmark-glyph" aria-hidden="true"><?php echo esc_html( $icon ); ?></span>
	<?php else : ?>
		<span class="uc-bookmark-icon" aria-hidden="true"><?php echo usercraft_icon( 'bookmark' ); ?></span>
	<?php endif; ?>
	<span class="uc-bookmark-label"><?php echo esc_html( $label ); ?></span>
</button>
