<?php
declare(strict_types=1);

/**
 * Directory results list.
 *
 * @var array $args { users, settings, template, paged }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- this template is included inside a method, so every variable below is local to that scope.

$users = isset( $args['users'] ) ? (array) $args['users'] : array();
?>
<?php if ( ! $users ) : ?>
	<p class="uc-empty uc-directory-empty"><span class="uc-empty-icon" aria-hidden="true"><?php echo usercraft_icon( 'users' ); ?></span><?php esc_html_e( 'No members found.', 'usercraft-membership' ); ?></p>
<?php else : ?>
	<div class="uc-members uc-members-<?php echo esc_attr( $args['settings']['template'] ); ?>">
		<?php
		foreach ( $users as $user ) {
			usercraft_template(
				$args['template'],
				array(
					'user'     => $user,
					'settings' => $args['settings'],
				)
			);
		}
		?>
	</div>
<?php endif; ?>
