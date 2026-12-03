<?php
declare(strict_types=1);

/**
 * Gutenberg blocks.
 *
 * One dynamic block (`usercraft/form`) renders any Usercraft form record, with
 * a block variation per form type (login, registration, profile, password,
 * submission, recipe) so the editor can drop the right form in one click.
 *
 * The blocks live in their own “Usercraft” category and every block title
 * carries the plugin name, so they are grouped together in the inserter and
 * stay recognisable next to a theme's own blocks.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Blocks.
 */
class Blocks {

	/**
	 * Editor script handle.
	 *
	 * @var string
	 */
	const HANDLE = 'usercraft-blocks';

	/**
	 * Block category the plugin's blocks are filed under.
	 *
	 * @var string
	 */
	const CATEGORY = 'usercraft';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register' ), 20 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ) );

		// WordPress 5.8 renamed the filter; both are hooked so older cores and
		// newer ones file the blocks under Usercraft.
		add_filter( 'block_categories_all', array( $this, 'categories' ), 10, 2 );
		add_filter( 'block_categories', array( $this, 'categories' ), 10, 2 );
	}

	/**
	 * Add the plugin's own block category.
	 *
	 * @param array $categories Registered categories.
	 * @return array
	 */
	public function categories( $categories ) {
		if ( ! is_array( $categories ) ) {
			return $categories;
		}

		foreach ( $categories as $category ) {
			if ( isset( $category['slug'] ) && self::CATEGORY === $category['slug'] ) {
				return $categories;
			}
		}

		$categories[] = array(
			'slug'  => self::CATEGORY,
			'title' => __( 'UserCraft', 'usercraft-membership' ),
		);

		return $categories;
	}

	/**
	 * Register the block and its variations.
	 *
	 * @return void
	 */
	public function register() {
		wp_register_script(
			self::HANDLE,
			Usercraft()->url( 'assets/js/blocks.js' ),
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			\Usercraft\Assets::asset_version( 'assets/js/blocks.js' ),
			true
		);

		register_block_type(
			'usercraft/form',
			array(
				'api_version'     => 2,
				'editor_script'   => self::HANDLE,
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Hand the form list to the block editor.
	 *
	 * @return void
	 */
	public function editor_assets() {
		if ( ! wp_script_is( self::HANDLE, 'registered' ) ) {
			$this->register();
		}

		$forms = array();
		foreach ( Usercraft()->forms()->get_forms() as $form ) {
			$forms[] = array(
				'id'    => (int) $form->ID,
				'title' => $form->post_title,
				'mode'  => Usercraft()->forms()->mode( $form->ID ),
			);
		}

		// The editor's own wording is handed over already translated: the block
		// titles, the picker and the hints all come from the plugin catalogue,
		// so nothing in the block editor stays in English on a translated site.
		wp_localize_script(
			self::HANDLE,
			'UsercraftBlocks',
			array(
				'forms' => $forms,
				'modes' => Usercraft()->forms()->modes(),
				'i18n'  => array(
					'title'                => __( 'UserCraft: Form', 'usercraft-membership' ),
					/* translators: %s: form type, e.g. Login. */
					'variation'            => __( 'UserCraft: %s', 'usercraft-membership' ),
					'description'          => __( 'Show any UserCraft form — login, registration, profile, password reset, post or recipe submission.', 'usercraft-membership' ),
					/* translators: %s: form type, e.g. Login. */
					'variationDescription' => __( 'Show a %s form.', 'usercraft-membership' ),
					'select'               => __( '— Select a form —', 'usercraft-membership' ),
					'instructions'         => __( 'Pick the form to show here, then preview it below.', 'usercraft-membership' ),
					'noForm'               => __( 'No form of this type exists yet. Create one under UserCraft → Forms.', 'usercraft-membership' ),
					'heading'              => __( 'Heading (optional)', 'usercraft-membership' ),
					'rendered'             => __( 'The selected form is rendered on the published page.', 'usercraft-membership' ),
				),
			)
		);

		wp_enqueue_script( self::HANDLE );
	}

	/**
	 * Render the block on the front end (and in the editor preview).
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes = array() ) {
		$attributes = is_array( $attributes ) ? $attributes : array();

		$form_id = isset( $attributes['formId'] ) ? absint( $attributes['formId'] ) : 0;
		$mode    = isset( $attributes['mode'] ) ? sanitize_key( $attributes['mode'] ) : '';
		$title   = isset( $attributes['title'] ) ? (string) $attributes['title'] : '';

		if ( ! $form_id && $mode ) {
			$form_id = Usercraft()->forms()->core_form_id( $mode );
		}

		if ( ! $form_id ) {
			return $this->placeholder( __( 'Choose which UserCraft form this block should show.', 'usercraft-membership' ) );
		}

		$html = Usercraft()->form()->render(
			$form_id,
			array(
				'title' => $title,
			)
		);

		if ( '' === trim( (string) $html ) ) {
			return $this->placeholder( __( 'This UserCraft form cannot be rendered here (members may need to sign in first).', 'usercraft-membership' ) );
		}

		return $html;
	}

	/**
	 * Empty-state markup, only shown to people who can edit the site.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private function placeholder( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}

		return '<p class="uc-block-placeholder">' . esc_html( $message ) . '</p>';
	}
}
