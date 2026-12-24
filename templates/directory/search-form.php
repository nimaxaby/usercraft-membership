<?php
declare(strict_types=1);

/**
 * Directory search form.
 *
 * @var array $args { settings, filters, roles, search_value, filter_values, role_value, action }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$filters = isset( $args['filters'] ) ? (array) $args['filters'] : array();
$roles   = isset( $args['roles'] ) ? (array) $args['roles'] : array();
?>
<form class="uc-search-form" method="get" action="<?php echo esc_url( $args['action'] ); ?>" role="search">
	<div class="uc-search-fields">
		<div class="uc-search-input-wrap">
			<span class="uc-search-icon"><?php echo usercraft_icon( 'search' ); ?></span>
			<label class="screen-reader-text" for="uc-search"><?php esc_html_e( 'Search members', 'usercraft-membership' ); ?></label>
			<input type="search" id="uc-search" class="uc-input uc-search-input" name="usercraft_search" value="<?php echo esc_attr( $args['search_value'] ); ?>" placeholder="<?php esc_attr_e( 'Search by name, username or email…', 'usercraft-membership' ); ?>" />
		</div>

		<?php if ( count( $roles ) > 1 ) : ?>
			<div class="uc-search-filter">
				<label class="screen-reader-text" for="uc-role"><?php esc_html_e( 'Role', 'usercraft-membership' ); ?></label>
				<select class="uc-input uc-select" id="uc-role" name="usercraft_role">
					<option value=""><?php esc_html_e( 'All roles', 'usercraft-membership' ); ?></option>
					<?php foreach ( $roles as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $args['role_value'], $slug ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endif; ?>

		<?php foreach ( $filters as $field_id => $filter ) : ?>
			<div class="uc-search-filter uc-search-filter-<?php echo esc_attr( $field_id ); ?>">
				<label class="screen-reader-text" for="uc-filter-<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $filter['label'] ); ?></label>
				<select class="uc-input uc-select" id="uc-filter-<?php echo esc_attr( $field_id ); ?>" name="usercraft_filter[<?php echo esc_attr( $field_id ); ?>]">
					<option value=""><?php echo esc_html( $filter['label'] ); ?></option>
					<?php foreach ( $filter['choices'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>"<?php selected( isset( $args['filter_values'][ $field_id ] ) ? $args['filter_values'][ $field_id ] : '', $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endforeach; ?>

		<button type="submit" class="uc-button uc-button-primary uc-search-submit"><?php echo usercraft_icon( 'search' ); ?><?php esc_html_e( 'Search', 'usercraft-membership' ); ?></button>

		<a class="uc-search-reset" href="<?php echo esc_url( $args['action'] ); ?>"><?php echo usercraft_icon( 'rotate-ccw' ); ?><?php esc_html_e( 'Reset', 'usercraft-membership' ); ?></a>
	</div>
</form>
