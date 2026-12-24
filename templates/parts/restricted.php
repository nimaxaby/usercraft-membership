<?php
declare(strict_types=1);

/**
 * Restricted content placeholder.
 *
 * @var array $args { message, post_id }
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="uc-restricted">
	<span class="uc-restricted-icon" aria-hidden="true"><?php echo usercraft_icon( 'lock' ); ?></span>
	<p><?php echo wp_kses_post( isset( $args['message'] ) ? $args['message'] : '' ); ?></p>
</div>
