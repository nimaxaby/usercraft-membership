<?php
declare(strict_types=1);

/**
 * Directory sort controls.
 *
 * @var array $args { settings, options, current, order, action }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.
?>
<form class="uc-sort-form" method="get" action="<?php echo esc_url( $args['action'] ); ?>">
	<input type="hidden" name="usercraft_order" value="<?php echo esc_attr( $args['order'] ); ?>" data-uc-order />
	<?php
	// Preserve the current search/filter state.
	foreach ( array( 'usercraft_search', 'usercraft_role' ) as $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		if ( isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
			printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $key ), esc_attr( sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) ) );
		}
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
	if ( isset( $_GET['usercraft_filter'] ) ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links; each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
		foreach ( (array) wp_unslash( $_GET['usercraft_filter'] ) as $key => $value ) {
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			printf( '<input type="hidden" name="usercraft_filter[%s]" value="%s" />', esc_attr( sanitize_key( $key ) ), esc_attr( sanitize_text_field( (string) $value ) ) );
		}
	}
	?>
	<label class="uc-sort-label" for="uc-sort"><?php esc_html_e( 'Sort by', 'usercraft-membership' ); ?></label>
	<select class="uc-input uc-select uc-sort-select" id="uc-sort" name="usercraft_sort" onchange="this.form.submit()">
		<?php foreach ( $args['options'] as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>"<?php selected( $args['current'], $value ); ?>><?php echo esc_html( $label ); ?></option>
		<?php endforeach; ?>
	</select>
	<noscript><button type="submit" class="uc-button uc-button-small"><?php esc_html_e( 'Apply', 'usercraft-membership' ); ?></button></noscript>
</form>
