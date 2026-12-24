<?php
declare(strict_types=1);

/**
 * Social network links of a profile.
 *
 * @var array $args { links, networks }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$links    = isset( $args['links'] ) ? (array) $args['links'] : array();
$networks = isset( $args['networks'] ) ? (array) $args['networks'] : array();

if ( ! $links ) {
	return;
}

// The network's own logo, or the first letter of its name for a network an
// add-on added without a logo.
$logos = Usercraft()->social_links()->network_logos();
?>
<ul class="uc-social-links">
	<?php foreach ( $links as $link ) : ?>
		<?php
		$network = isset( $link['network'] ) ? $link['network'] : 'website';
		$url     = isset( $link['url'] ) ? $link['url'] : '';
		if ( ! $url ) {
			continue;
		}
		$label = isset( $networks[ $network ] ) ? $networks[ $network ] : ucfirst( $network );
		?>
		<li class="uc-social-links-item">
			<a class="uc-social-link uc-social-link-<?php echo esc_attr( $network ); ?>" href="<?php echo esc_url( $url ); ?>" rel="nofollow noopener" target="_blank" title="<?php echo esc_attr( $label ); ?>">
				<span class="uc-social-link-icon" aria-hidden="true">
				<?php
				if ( isset( $logos[ $network ] ) ) {
					echo wp_kses( $logos[ $network ], usercraft_allowed_html() );
				} else {
					// A network an add-on added without a logo still carries a
					// meaning: a link, not the first letter of its name.
					echo usercraft_icon( 'globe' );
				}
				?>
				</span>
				<span class="uc-social-link-label"><?php echo esc_html( $label ); ?></span>
			</a>
		</li>
	<?php endforeach; ?>
</ul>
