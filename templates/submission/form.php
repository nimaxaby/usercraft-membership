<?php
declare(strict_types=1);

/**
 * Front-end submission form.
 *
 * @var array $args Render context.
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="uc-submission">
	<?php echo wp_kses_post( Usercraft()->form()->query_notice() ); ?>

	<?php if ( ! empty( $args['post_id'] ) ) : ?>
		<p class="uc-submission-editing">
			<?php
			printf(
				/* translators: %s: post title. */
				esc_html__( 'You are editing “%s”.', 'usercraft-membership' ),
				esc_html( get_the_title( $args['post_id'] ) )
			);
			?>
			<a href="<?php echo esc_url( usercraft_get_page_url( 'my_posts' ) ); ?>"><?php esc_html_e( 'Back to my posts', 'usercraft-membership' ); ?></a>
		</p>
	<?php endif; ?>

	<?php usercraft_template( 'parts/form', $args ); ?>

	<?php
	/**
	 * Fires after the submission form.
	 *
	 * @param array $args Render context.
	 */
	do_action( 'usercraft_submission_form_after', $args );
	?>
</div>
