<?php
declare(strict_types=1);

/**
 * Profile edit form (also reused by the account "Account details" tab).
 *
 * @var array $args Render context.
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

?>
<div class="uc-profile-edit">
	<?php usercraft_template( 'parts/form', $args ); ?>
</div>
