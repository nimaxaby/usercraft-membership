<?php
declare(strict_types=1);

/**
 * Login form.
 *
 * @var array $args Render context.
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="uc-auth uc-auth-login">
	<?php echo wp_kses_post( Usercraft()->form()->query_notice() ); ?>
	<?php usercraft_template( 'parts/form', $args ); ?>
</div>
