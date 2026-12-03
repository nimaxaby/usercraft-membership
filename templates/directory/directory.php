<?php
declare(strict_types=1);

/**
 * Member directory wrapper.
 *
 * @var array $args { settings, atts, search, sort, html, found, paged, pages, notice }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$settings = $args['settings'];
$id = isset( $settings['id'] ) ? (int) $settings['id'] : 0;
?>
<div class="uc-directory uc-directory-<?php echo esc_attr( $settings['template'] ); ?>" data-uc-directory="<?php echo esc_attr( $id ); ?>" data-uc-per-page="<?php echo esc_attr( $settings['per_page'] ); ?>">
	<?php if ( ! empty( $settings['title'] ) ) : ?>
		<h2 class="uc-directory-title"><?php echo esc_html( $settings['title'] ); ?></h2>
	<?php endif; ?>

	<?php echo wp_kses( $args['notice'], usercraft_allowed_html() ); ?>

	<div class="uc-directory-toolbar">
		<?php echo wp_kses( $args['search'], usercraft_allowed_html() ); ?>
		<?php echo wp_kses( $args['sort'], usercraft_allowed_html() ); ?>
	</div>

	<p class="uc-directory-count" data-uc-count>
		<?php
		printf(
			/* translators: %s: number of members. */
			esc_html( _n( '%s member found', '%s members found', (int) $args['found'], 'usercraft-membership' ) ),
			esc_html( number_format_i18n( (int) $args['found'] ) )
		);
		?>
	</p>

	<div class="uc-directory-results" data-uc-results>
		<?php echo wp_kses( $args['html'], usercraft_allowed_html() ); ?>
	</div>

	<div class="uc-directory-footer" data-uc-pagination>
		<?php
		echo wp_kses( Usercraft()->directory()->pagination( (int) $args['paged'], (int) $args['pages'], Usercraft()->directory()->current_url() ), usercraft_allowed_html() );
		?>
	</div>
</div>
