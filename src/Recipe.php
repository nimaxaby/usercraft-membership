<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Recipes add-on.
 *
 * Writing a recipe as a real WP Recipe Maker recipe — its meta keys, its
 * taxonomies, the ingredient and instruction rows and the values the recipe
 * form shows again — ships as the `usercraft-recipes` add-on. This class keeps
 * the plugin working without it: the recipe form is not installed, no recipe
 * meta is written and a recipe post behaves like any other post.
 *
 * The add-on replaces this class through the `usercraft_service_recipe` filter,
 * so `Usercraft()->recipe()` keeps answering the same calls either way and no
 * core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Recipe.
 */
class Recipe {

	/**
	 * Post type used to store recipes.
	 *
	 * Kept here as well, so the services that list bookmarkable or rateable
	 * post types do not depend on the add-on being present.
	 *
	 * @var string
	 */
	const POST_TYPE = 'wprm_recipe';

	/**
	 * No hooks: the add-on fires its own.
	 *
	 * @return void
	 */
	public function init() {}

	/**
	 * Is the recipe feature installed?
	 *
	 * @return bool
	 */
	public function enabled() {
		return false;
	}

	/**
	 * Is WP Recipe Maker available on this site?
	 *
	 * @return bool
	 */
	public function is_active() {
		return false;
	}

	/**
	 * Post type used to store recipes.
	 *
	 * @return string
	 */
	public function post_type() {
		return self::POST_TYPE;
	}

	/**
	 * Field id => recipe meta key.
	 *
	 * @return array<string,string>
	 */
	public function meta_map() {
		return array();
	}

	/**
	 * Field id => recipe taxonomy.
	 *
	 * @return array<string,string>
	 */
	public function term_map() {
		return array();
	}

	/**
	 * Nutrition keys a recipe carries.
	 *
	 * @return array<int,string>
	 */
	public function nutrition_keys() {
		return array();
	}

	/**
	 * Store the recipe values of a post.
	 *
	 * @param int   $post_id Post id.
	 * @param array $data    Submitted values.
	 * @param array $fields  Form fields.
	 * @return void
	 */
	public function store( $post_id, $data, $fields = array() ) {}

	/**
	 * Turn the ingredient text into rows.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public function parse_ingredients( $raw ) {
		return array();
	}

	/**
	 * Turn the instruction text into rows.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public function parse_instructions( $raw ) {
		return array();
	}

	/**
	 * Rows of the ingredient repeater.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public function ingredient_rows( $raw ) {
		return array();
	}

	/**
	 * Turn the nutrition text into key => value.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public function parse_nutrition( $raw ) {
		return array();
	}

	/**
	 * One value of a stored recipe.
	 *
	 * @param string $field_id Field id.
	 * @param int    $post_id  Post id.
	 * @return string
	 */
	public function value( $field_id, $post_id ) {
		return '';
	}

	/**
	 * Stored ingredients as repeater rows.
	 *
	 * @param mixed $stored Stored value.
	 * @return array
	 */
	public function ingredients_to_rows( $stored ) {
		return array();
	}

	/**
	 * Stored instructions as repeater rows.
	 *
	 * @param mixed $stored Stored value.
	 * @return array
	 */
	public function instructions_to_rows( $stored ) {
		return array();
	}

	/**
	 * Stored ingredients as text.
	 *
	 * @param mixed $stored Stored value.
	 * @return string
	 */
	public function ingredients_to_text( $stored ) {
		return '';
	}

	/**
	 * Stored instructions as text.
	 *
	 * @param mixed $stored Stored value.
	 * @return string
	 */
	public function instructions_to_text( $stored ) {
		return '';
	}
}
