<?php
declare(strict_types=1);

/**
 * Navigation menu items that only part of the audience may see.
 *
 * The rule of an item is the same rule the rest of Usercraft uses: everybody,
 * signed-in members, signed-out visitors, or the members of chosen roles.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Menus.
 */
class Menus {

	/**
	 * Post meta holding the access mode of a menu item.
	 *
	 * @var string
	 */
	const MODE_META = '_usercraft_menu_visibility';

	/**
	 * Post meta holding the roles a menu item is limited to.
	 *
	 * @var string
	 */
	const ROLES_META = '_usercraft_menu_visibility_roles';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'wp_nav_menu_objects', array( $this, 'filter_items' ), 10, 2 );
	}

	/**
	 * Access mode of a menu item ('' means everybody).
	 *
	 * @param int $item_id Menu item id.
	 * @return string
	 */
	public function item_mode( $item_id ) {
		$mode = (string) get_post_meta( absint( $item_id ), self::MODE_META, true );

		return in_array( $mode, array_keys( Usercraft()->access()->modes() ), true ) ? $mode : '';
	}

	/**
	 * Roles a menu item is limited to.
	 *
	 * @param int $item_id Menu item id.
	 * @return array<int,string>
	 */
	public function item_roles( $item_id ) {
		$roles = get_post_meta( absint( $item_id ), self::ROLES_META, true );

		if ( ! is_array( $roles ) ) {
			return array();
		}

		return array_values( array_filter( array_map( 'strval', $roles ) ) );
	}

	/**
	 * Store the rule of a menu item.
	 *
	 * @param int    $item_id Menu item id.
	 * @param string $mode    Access mode.
	 * @param array  $roles   Role slugs allowed in the `roles` mode.
	 * @return void
	 */
	public function save_item( $item_id, $mode, $roles = array() ) {
		$item_id = absint( $item_id );

		if ( ! $item_id ) {
			return;
		}

		$mode  = (string) $mode;
		$valid = array_keys( Usercraft()->access()->modes() );

		if ( ! in_array( $mode, $valid, true ) ) {
			$mode = '';
		}

		if ( 'everyone' === $mode ) {
			$mode = '';
		}

		if ( '' === $mode ) {
			delete_post_meta( $item_id, self::MODE_META );
			delete_post_meta( $item_id, self::ROLES_META );
			return;
		}

		$roles = array_values( array_filter( array_map( 'sanitize_key', (array) $roles ) ) );

		update_post_meta( $item_id, self::MODE_META, $mode );
		update_post_meta( $item_id, self::ROLES_META, $roles );
	}

	/**
	 * May the current visitor see this menu item?
	 *
	 * The rule is the rule for everybody, the site owner included: an owner
	 * who wants the item back changes the rule on the Menus screen, or
	 * looks at the site while signed out. An owner who is exempt would make
	 * the rule a promise the owner never keeps.
	 *
	 * @param object $item Menu item object.
	 * @return bool
	 */
	public function can_see_item( $item ) {
		if ( ! is_object( $item ) || ! isset( $item->ID ) ) {
			return true;
		}

		$mode = $this->item_mode( $item->ID );

		if ( '' === $mode ) {
			return true;
		}

		$allowed = Usercraft()->access()->allows( $mode, $this->item_roles( $item->ID ) );

		/**
		 * Filter whether the current visitor may see a menu item.
		 *
		 * @param bool   $allowed Allowed?
		 * @param object $item    Menu item object.
		 * @param string $mode    Access mode of the item.
		 */
		return (bool) apply_filters( 'usercraft_can_see_menu_item', $allowed, $item, $mode );
	}

	/**
	 * Hide the items the visitor may not see.
	 *
	 * A child of a hidden item goes with its parent, so no orphan is left
	 * behind at the top level of the menu.
	 *
	 * @param array $items Menu items, keyed by menu order.
	 * @param mixed $args  Menu arguments (unused).
	 * @return array
	 */
	public function filter_items( $items, $args = array() ) {
		$items = (array) $items;

		if ( ! $items ) {
			return $items;
		}

		$hidden = array();

		foreach ( $items as $key => $item ) {
			if ( ! $this->can_see_item( $item ) ) {
				$hidden[ (int) $item->ID ] = true;
				unset( $items[ $key ] );
			}
		}

		if ( ! $hidden ) {
			return $items;
		}

		// Children of a hidden item go with it.
		$changed = true;

		while ( $changed ) {
			$changed = false;

			foreach ( $items as $key => $item ) {
				$parent = isset( $item->menu_item_parent ) ? (int) $item->menu_item_parent : 0;

				if ( $parent && isset( $hidden[ $parent ] ) ) {
					$hidden[ (int) $item->ID ] = true;
					unset( $items[ $key ] );
					$changed = true;
				}
			}
		}

		return $items;
	}
}
