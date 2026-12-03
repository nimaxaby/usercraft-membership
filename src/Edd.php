<?php
declare(strict_types=1);

/**
 * Easy Digital Downloads compatibility.
 *
 * EDD has its own idea of who may read a download: a purchase, a licence, a
 * subscription. Two things in this plugin would argue with it if nobody spoke
 * up, so this class speaks up:
 *
 *  - the restriction meta box, which is offered on every public post type and
 *    would let an owner hide a download behind a role rule that EDD never reads;
 *  - the front-end palette, which is a set of custom properties EDD knows
 *    nothing about, so its cart, checkout and receipt would stay on EDD's own
 *    white-and-orange while the rest of the member area follows the site.
 *
 * Nothing here changes what EDD does. It keeps this plugin out of EDD's way,
 * and gives EDD's markup the site's colours.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Edd.
 */
class Edd {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'usercraft_restrictable_post_types', array( $this, 'restrictable_types' ) );
		add_filter( 'usercraft_is_restricted', array( $this, 'is_restricted' ), 10, 2 );
		add_filter( 'usercraft_load_assets', array( $this, 'load_on_edd_pages' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'style' ), 30 );
	}

	/**
	 * Is EDD running on this site?
	 *
	 * @return bool
	 */
	public function is_active(): bool {
		return defined( 'EDD_VERSION' ) || class_exists( 'Easy_Digital_Downloads' ) || function_exists( 'edd_get_download' );
	}

	/**
	 * Post types EDD gates itself.
	 *
	 * `download` is the obvious one. `edd_product` covers the newer custom
	 * tables build, where EDD registers a hidden type to hold the same data.
	 *
	 * @return array<int,string>
	 */
	public function own_types(): array {
		/**
		 * Filter the post types EDD is assumed to gate on its own.
		 *
		 * @param array<int,string> $types Post type names.
		 */
		return (array) apply_filters( 'usercraft_edd_post_types', array( 'download', 'edd_product', 'edd_discount' ) );
	}

	/**
	 * Take EDD's post types out of the restriction screen.
	 *
	 * A role rule on a download does not sit beside EDD's purchase check, it
	 * replaces the page: the visitor sees the restriction notice instead of the
	 * download, and a customer who paid sees it too. EDD's own access screen is
	 * the right place for that decision, so this one does not offer it.
	 *
	 * @param array<int,string> $types Public post types.
	 * @return array<int,string>
	 */
	public function restrictable_types( $types ) {
		if ( ! $this->is_active() ) {
			return $types;
		}

		return array_values( array_diff( (array) $types, $this->own_types() ) );
	}

	/**
	 * Never report an EDD-owned post as restricted.
	 *
	 * The meta box is gone, but a site may carry a rule from before this class
	 * existed. Deciding the content is restricted is what breaks the template,
	 * so the answer for EDD's own types is always no — whatever a stored rule
	 * says.
	 *
	 * @param bool $restricted  Whether the content is restricted.
	 * @param int  $post_id     Post id.
	 * @return bool
	 */
	public function is_restricted( $restricted, $post_id ) {
		if ( ! $restricted || ! $this->is_active() ) {
			return $restricted;
		}

		$type = get_post_type( (int) $post_id );

		return '' !== (string) $type && in_array( (string) $type, $this->own_types(), true ) ? false : $restricted;
	}

	/**
	 * Is this request one of EDD's own screens?
	 *
	 * A download page, the cart, the checkout, the receipt and the purchase
	 * history are EDD templates: no Usercraft shortcode appears on them, so
	 * nothing would otherwise load the palette they are about to be drawn in.
	 *
	 * A page that carries the [edd_receipt] shortcode is a receipt even when
	 * EDD's own "success page" setting points elsewhere, so it is detected by
	 * its content as well.
	 *
	 * @return bool
	 */
	public function is_edd_screen(): bool {
		if ( ! $this->is_active() ) {
			return false;
		}

		if ( is_singular( 'download' ) ) {
			return true;
		}

		foreach ( array( 'edd_is_checkout', 'edd_is_success_page', 'edd_is_failed_transaction_page', 'edd_is_purchase_history_page' ) as $callback ) {
			if ( function_exists( $callback ) && $callback() ) {
				return true;
			}
		}

		// A page that renders the EDD receipt is an EDD screen even when EDD's
		// own success-page setting points at a different page.
		if ( is_singular() ) {
			$post = get_post();
			if ( $post && isset( $post->post_content ) && preg_match( '/\[edd_receipt\b/', (string) $post->post_content ) ) {
				return true;
			}
		}

		/**
		 * Filter whether this request is one of EDD's own screens.
		 *
		 * @param bool $is_edd EDD screen?
		 */
		return (bool) apply_filters( 'usercraft_edd_screen', false );
	}

	/**
	 * Load the site's palette on EDD's screens.
	 *
	 * @param bool $needed Whether Usercraft assets load.
	 * @return bool
	 */
	public function load_on_edd_pages( $needed ) {
		return $needed || $this->is_edd_screen();
	}

	/**
	 * Give EDD's front end the site's palette.
	 *
	 * The stylesheet reads the `--uc-*` properties, so it follows a preset, an
	 * inherited theme palette and the dark palette without knowing any of them.
	 *
	 * @return void
	 */
	public function style() {
		if ( ! $this->is_active() ) {
			return;
		}

		// Ensure the palette (usercraft.css) is present so edd.css's var(--uc-*)
		// resolves even on screens where the full asset set is not loaded.
		if ( ! wp_style_is( 'usercraft', 'registered' ) ) {
			wp_register_style( 'usercraft', Usercraft()->url( 'assets/css/usercraft.css' ), array(), USERCRAFT_VERSION );
		}
		if ( ! wp_style_is( 'usercraft', 'enqueued' ) ) {
			wp_enqueue_style( 'usercraft' );
		}

		wp_enqueue_style(
			'usercraft-edd',
			Usercraft()->url( 'assets/css/edd.css' ),
			array( 'usercraft' ),
			USERCRAFT_VERSION
		);
	}
}
