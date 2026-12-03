<?php
declare(strict_types=1);

/**
 * Predefined fields and field types.
 *
 * Add-ons extend both registries with `usercraft_predefined_fields` and
 * `usercraft_core_fields`.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Builtin.
 */
class Builtin {

	/**
	 * Cached predefined fields.
	 *
	 * @var array|null
	 */
	private $fields = null;

	/**
	 * Cached field types.
	 *
	 * @var array|null
	 */
	private $types = null;

	/**
	 * Supported field types.
	 *
	 * @return array<string,array<string,string>>
	 */
	public function field_types() {
		if ( null === $this->types ) {
			$this->types = array(
				'text'       => array( 'label' => __( 'Text', 'usercraft-membership' ) ),
				'textarea'   => array( 'label' => __( 'Textarea', 'usercraft-membership' ) ),
				'wysiwyg'    => array( 'label' => __( 'Rich text', 'usercraft-membership' ) ),
				'email'      => array( 'label' => __( 'Email', 'usercraft-membership' ) ),
				'url'        => array( 'label' => __( 'URL', 'usercraft-membership' ) ),
				'tel'        => array( 'label' => __( 'Phone', 'usercraft-membership' ) ),
				'number'     => array( 'label' => __( 'Number', 'usercraft-membership' ) ),
				'range'      => array( 'label' => __( 'Range', 'usercraft-membership' ) ),
				'date'       => array( 'label' => __( 'Date', 'usercraft-membership' ) ),
				'password'   => array( 'label' => __( 'Password', 'usercraft-membership' ) ),
				'select'     => array( 'label' => __( 'Dropdown', 'usercraft-membership' ) ),
				'multiselect' => array( 'label' => __( 'Multi select', 'usercraft-membership' ) ),
				'radio'      => array( 'label' => __( 'Radio buttons', 'usercraft-membership' ) ),
				'checkbox'   => array( 'label' => __( 'Checkbox', 'usercraft-membership' ) ),
				'ingredients' => array( 'label' => __( 'Ingredient list (amount / unit / ingredient)', 'usercraft-membership' ) ),
				'instructions' => array( 'label' => __( 'Step list (with per-step photo)', 'usercraft-membership' ) ),
				'image'      => array( 'label' => __( 'Image upload', 'usercraft-membership' ) ),
				'file'       => array( 'label' => __( 'File upload', 'usercraft-membership' ) ),
				'hidden'     => array( 'label' => __( 'Hidden', 'usercraft-membership' ) ),
				'heading'    => array( 'label' => __( 'Heading', 'usercraft-membership' ) ),
				'divider'    => array( 'label' => __( 'Divider', 'usercraft-membership' ) ),
				'html'       => array( 'label' => __( 'Custom HTML', 'usercraft-membership' ) ),
			);

			/**
			 * Filter the supported field types.
			 *
			 * @param array $types Field types.
			 */
			$this->types = apply_filters( 'usercraft_core_fields', $this->types );
		}
		return $this->types;
	}

	/**
	 * All predefined fields.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function fields() {
		if ( null !== $this->fields ) {
			return $this->fields;
		}

		$f = array();

		/* ---- Account / identity ---------------------------------------- */
		$f['user_login'] = $this->field( 'user_login', __( 'Username', 'usercraft-membership' ), 'text', array(
			'required'  => 1,
			'validate'  => 'user_login',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key'  => 'user_login',
			'position'  => 10,
			'help'      => __( '3 to 30 characters: English letters, numbers, underscores and dashes.', 'usercraft-membership' ),
		) );

		$f['user_email'] = $this->field( 'user_email', __( 'Email address', 'usercraft-membership' ), 'email', array(
			'required' => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'user_email',
			'position' => 20,
		) );

		$f['password'] = $this->field( 'password', __( 'Password', 'usercraft-membership' ), 'password', array(
			'required' => 1,
			'position' => 30,
			'help'     => __( 'At least 8 characters.', 'usercraft-membership' ),
		) );

		$f['password_confirm'] = $this->field( 'password_confirm', __( 'Confirm password', 'usercraft-membership' ), 'password', array(
			'required' => 1,
			'position' => 40,
		) );

		$f['username_or_email'] = $this->field( 'username_or_email', __( 'Email or Username', 'usercraft-membership' ), 'text', array(
			'required'    => 1,
			'position'    => 10,
			'placeholder' => __( 'Email or Username', 'usercraft-membership' ),
		) );

		$f['remember'] = $this->field( 'remember', __( 'Remember me', 'usercraft-membership' ), 'checkbox', array(
			'position' => 60,
		) );

		$f['terms'] = $this->field( 'terms', __( 'I agree to the terms and conditions', 'usercraft-membership' ), 'checkbox', array(
			'required' => 1,
			'position' => 90,
			'validate' => 'terms',
		) );

		$f['role'] = $this->field( 'role', __( 'Account type', 'usercraft-membership' ), 'select', array(
			'choices'  => 'roles',
			'position' => 50,
		) );

		/* ---- Profile ---------------------------------------------------- */
		$f['avatar'] = $this->field( 'avatar', __( 'Profile photo', 'usercraft-membership' ), 'image', array(
			'public'    => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key'  => 'usercraft_avatar',
			'position'  => 1,
			'in_directory' => 0,
		) );

		$f['cover'] = $this->field( 'cover', __( 'Cover photo', 'usercraft-membership' ), 'image', array(
			'public'   => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'usercraft_cover',
			'position' => 2,
			'in_directory' => 0,
		) );

		$f['first_name'] = $this->field( 'first_name', __( 'First name', 'usercraft-membership' ), 'text', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'first_name', 'position' => 10, 'in_directory' => 1,
		) );

		$f['last_name'] = $this->field( 'last_name', __( 'Last name', 'usercraft-membership' ), 'text', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'last_name', 'position' => 20, 'in_directory' => 1,
		) );

		$f['nickname'] = $this->field( 'nickname', __( 'Nickname', 'usercraft-membership' ), 'text', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'nickname', 'position' => 30,
		) );

		$f['display_name'] = $this->field( 'display_name', __( 'Display name', 'usercraft-membership' ), 'text', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'display_name', 'position' => 40, 'public' => 1,
		) );

		$f['description'] = $this->field( 'description', __( 'Biography', 'usercraft-membership' ), 'textarea', array(
			'public'   => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'description',
			'position' => 50,
			'in_directory' => 0,
		) );

		$f['website'] = $this->field( 'website', __( 'Website', 'usercraft-membership' ), 'url', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'user_url', 'position' => 60, 'in_directory' => 1,
		) );

		$f['phone'] = $this->field( 'phone', __( 'Phone number', 'usercraft-membership' ), 'tel', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_phone', 'position' => 70, 'in_directory' => 1,
		) );

		$f['country'] = $this->field( 'country', __( 'Country', 'usercraft-membership' ), 'select', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_country', 'position' => 80, 'in_directory' => 1,
			'choices' => 'countries',
			// The list opens on an explicit "nothing selected yet" entry, so a
			// country is never stored by accident just because it came first.
			'placeholder' => __( 'Select a country', 'usercraft-membership' ),
		) );

		$f['city'] = $this->field( 'city', __( 'City', 'usercraft-membership' ), 'text', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_city', 'position' => 90, 'in_directory' => 1,
		) );

		$f['gender'] = $this->field( 'gender', __( 'Gender', 'usercraft-membership' ), 'radio', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_gender', 'position' => 100, 'in_directory' => 1,
			'choices' => array(
				'male'   => __( 'Male', 'usercraft-membership' ),
				'female' => __( 'Female', 'usercraft-membership' ),
				'none'   => __( 'Prefer not to say', 'usercraft-membership' ),
			),
		) );

		$f['birth_date'] = $this->field( 'birth_date', __( 'Date of birth', 'usercraft-membership' ), 'date', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'usercraft_birth_date', 'position' => 110,
		) );

		$f['facebook'] = $this->field( 'facebook', __( 'Facebook', 'usercraft-membership' ), 'url', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_facebook', 'position' => 120, 'in_directory' => 0,
		) );

		$f['twitter'] = $this->field( 'twitter', __( 'X (Twitter)', 'usercraft-membership' ), 'url', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_twitter', 'position' => 130, 'in_directory' => 0,
		) );

		$f['instagram'] = $this->field( 'instagram', __( 'Instagram', 'usercraft-membership' ), 'url', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_instagram', 'position' => 140, 'in_directory' => 0,
		) );

		$f['linkedin'] = $this->field( 'linkedin', __( 'LinkedIn', 'usercraft-membership' ), 'url', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'public' => 1, 'meta_key' => 'usercraft_linkedin', 'position' => 150, 'in_directory' => 0,
		) );

		$f['social_links'] = $this->field( 'social_links', __( 'Social networks', 'usercraft-membership' ), 'social', array(
			'public'   => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'usercraft_social_links',
			'position' => 126,
			'in_directory' => 0,
			'help'     => __( 'Pick a network and paste the link to your profile. These links are shown on your profile page.', 'usercraft-membership' ),
		) );

		$f['privacy'] = $this->field( 'privacy', __( 'Hide my profile from lower levels', 'usercraft-membership' ), 'checkbox', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'usercraft_hide_from_lower',
			'position' => 160,
			'help'     => __( 'Members of a lower role level cannot open the profile. Members at the same level or above always can, and the site owner and editors always see every profile.', 'usercraft-membership' ),
		) );

		/* ---- Layout helpers -------------------------------------------- */
		$f['heading'] = $this->field( 'heading', __( 'Section heading', 'usercraft-membership' ), 'heading', array(
			'position' => 5,
		) );

		$f['divider'] = $this->field( 'divider', __( 'Divider', 'usercraft-membership' ), 'divider', array(
			'position' => 6,
		) );

		$f['html'] = $this->field( 'html', __( 'Custom HTML', 'usercraft-membership' ), 'html', array(
			'position' => 7,
		) );

		$f['honeypot'] = $this->field( 'honeypot', __( 'Anti-spam honeypot', 'usercraft-membership' ), 'hidden', array(
			'position' => 999,
		) );

		/* ---- Front-end submission -------------------------------------- */
		$f['post_title'] = $this->field( 'post_title', __( 'Title', 'usercraft-membership' ), 'text', array(
			'required' => 1, 'position' => 10,
		) );

		$f['post_content'] = $this->field( 'post_content', __( 'Content', 'usercraft-membership' ), 'wysiwyg', array(
			'required' => 1, 'position' => 20,
		) );

		$f['post_excerpt'] = $this->field( 'post_excerpt', __( 'Excerpt', 'usercraft-membership' ), 'textarea', array(
			'position' => 30,
		) );

		$f['post_categories'] = $this->field( 'post_categories', __( 'Categories', 'usercraft-membership' ), 'multiselect', array(
			'taxonomy' => 'category', 'position' => 40,
		) );

		$f['post_tags'] = $this->field( 'post_tags', __( 'Tags', 'usercraft-membership' ), 'text', array(
			'taxonomy' => 'post_tag', 'position' => 50, 'help' => __( 'Separate tags with commas.', 'usercraft-membership' ),
		) );

		$f['post_thumbnail'] = $this->field( 'post_thumbnail', __( 'Featured image', 'usercraft-membership' ), 'image', array(
			'position' => 60,
		) );

		$f['post_id'] = $this->field( 'post_id', __( 'Post ID', 'usercraft-membership' ), 'hidden', array(
			'position' => 90,
		) );

		/* ---- WP Recipe Maker submissions -------------------------------- */
		$f['recipe_name'] = $this->field( 'recipe_name', __( 'Recipe name', 'usercraft-membership' ), 'text', array(
			'required' => 1,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'post_title',
			'position' => 10,
		) );

		$f['recipe_summary'] = $this->field( 'recipe_summary', __( 'Recipe summary', 'usercraft-membership' ), 'textarea', array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
			'meta_key' => 'post_content',
			'position' => 20,
			'help'     => __( 'A short introduction shown above the recipe card.', 'usercraft-membership' ),
		) );

		$f['recipe_image'] = $this->field( 'recipe_image', __( 'Recipe photo', 'usercraft-membership' ), 'image', array(
			'position' => 25,
		) );

		$f['recipe_author_name'] = $this->field( 'recipe_author_name', __( 'Recipe author', 'usercraft-membership' ), 'text', array(
			'position' => 30,
		) );

		$f['recipe_servings'] = $this->field( 'recipe_servings', __( 'Servings', 'usercraft-membership' ), 'text', array(
			'position' => 40,
		) );

		$f['recipe_servings_unit'] = $this->field( 'recipe_servings_unit', __( 'Servings unit', 'usercraft-membership' ), 'text', array(
			'position' => 50,
			'placeholder' => __( 'servings', 'usercraft-membership' ),
		) );

		$f['recipe_prep_time'] = $this->field( 'recipe_prep_time', __( 'Preparation time', 'usercraft-membership' ), 'text', array(
			'position' => 60,
			'help'     => __( 'In minutes, for example 15.', 'usercraft-membership' ),
		) );

		$f['recipe_rest_time'] = $this->field( 'recipe_rest_time', __( 'Resting time', 'usercraft-membership' ), 'text', array(
			'position' => 70,
			'help'     => __( 'In minutes, for example 15. Leave empty when the recipe does not rest.', 'usercraft-membership' ),
		) );

		$f['recipe_cook_time'] = $this->field( 'recipe_cook_time', __( 'Cooking time', 'usercraft-membership' ), 'text', array(
			'position' => 75,
			'help'     => __( 'In minutes, for example 30.', 'usercraft-membership' ),
		) );

		$f['recipe_total_time'] = $this->field( 'recipe_total_time', __( 'Total time', 'usercraft-membership' ), 'text', array(
			'position' => 80,
			'editable' => 0,
			'help'     => __( 'Calculated automatically from the preparation, resting and cooking time.', 'usercraft-membership' ),
		) );

		$f['recipe_ingredients'] = $this->field( 'recipe_ingredients', __( 'Ingredients', 'usercraft-membership' ), 'ingredients', array(
			'required' => 1,
			'position' => 90,
			'help'     => __( 'Add one row per ingredient: amount, unit and the ingredient itself.', 'usercraft-membership' ),
		) );

		$f['recipe_instructions'] = $this->field( 'recipe_instructions', __( 'Instructions', 'usercraft-membership' ), 'instructions', array(
			'required' => 1,
			'position' => 100,
			'help'     => __( 'Describe the dish one step at a time. Each step can have its own photo.', 'usercraft-membership' ),
		) );

		$f['recipe_notes'] = $this->field( 'recipe_notes', __( 'Recipe notes', 'usercraft-membership' ), 'textarea', array(
			'position' => 110,
		) );

		$f['recipe_nutrition'] = $this->field( 'recipe_nutrition', __( 'Nutrition', 'usercraft-membership' ), 'textarea', array(
			'position' => 120,
			'help'     => __( 'One value per line, for example “calories: 320”.', 'usercraft-membership' ),
		) );

		// Meal type and cooking style are picked from the WP Recipe Maker
		// taxonomies so the member reuses the terms the site already has.
		$f['recipe_course'] = $this->field( 'recipe_course', __( 'Meal type (course)', 'usercraft-membership' ), 'select', array(
			'position'    => 130,
			'choices'     => 'taxonomy',
			'taxonomy'    => 'wprm_course',
			'placeholder' => __( '— Choose a meal type —', 'usercraft-membership' ),
			'help'        => __( 'Filled from the WP Recipe Maker “Course” taxonomy.', 'usercraft-membership' ),
		) );

		$f['recipe_cuisine'] = $this->field( 'recipe_cuisine', __( 'Cooking style (cuisine)', 'usercraft-membership' ), 'multiselect', array(
			'position' => 140,
			'choices'  => 'taxonomy',
			'taxonomy' => 'wprm_cuisine',
			'help'     => __( 'Pick one or more cuisines. Hold Ctrl (⌘ on a Mac) to select several.', 'usercraft-membership' ),
		) );

		$f['recipe_keywords'] = $this->field( 'recipe_keywords', __( 'Keywords', 'usercraft-membership' ), 'multiselect', array(
			'position' => 150,
			'choices'  => 'taxonomy',
			'taxonomy' => 'wprm_keyword',
			'help'     => __( 'Pick the keywords that describe the recipe.', 'usercraft-membership' ),
		) );

		$f['recipe_video'] = $this->field( 'recipe_video', __( 'Video URL', 'usercraft-membership' ), 'url', array(
			'position' => 160,
		) );

		/**
		 * Filter the predefined field registry.
		 *
		 * Add-ons add new fields here, or override existing ones.
		 *
		 * @param array $f Map of field id => definition.
		 */
		$this->fields = apply_filters( 'usercraft_predefined_fields', $f );

		return $this->fields;
	}

	/**
	 * Get one predefined field.
	 *
	 * @param string $id Field id.
	 * @return array|null
	 */
	public function get( $id ) {
		$fields = $this->fields();
		return isset( $fields[ $id ] ) ? $fields[ $id ] : null;
	}

	/**
	 * Build a field definition with defaults filled in.
	 *
	 * @param string $id    Field id.
	 * @param string $label Label.
	 * @param string $type  Field type.
	 * @param array  $args  Overrides.
	 * @return array
	 */
	private function field( $id, $label, $type, $args = array() ) {
		return array_merge(
			array(
				'id'           => $id,
				'label'        => $label,
				'type'         => $type,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
				'meta_key'     => $id,
				'required'     => 0,
				'public'       => 0,
				'editable'     => 1,
				'in_directory' => 0,
				'placeholder'  => '',
				'help'         => '',
				'choices'      => array(),
				'position'     => 10,
				'taxonomy'     => '',
				'validate'     => '',
				'conditional'  => array(),
				'roles'        => array(),
			),
			$args
		);
	}

	/**
	 * Country list (extendable, kept untranslated on purpose).
	 *
	 * @return array<string,string>
	 */
	public function countries() {
		$countries = array(
			'AF' => 'Afghanistan', 'AL' => 'Albania', 'DZ' => 'Algeria', 'AR' => 'Argentina', 'AM' => 'Armenia',
			'AU' => 'Australia', 'AT' => 'Austria', 'AZ' => 'Azerbaijan', 'BH' => 'Bahrain', 'BD' => 'Bangladesh',
			'BY' => 'Belarus', 'BE' => 'Belgium', 'BA' => 'Bosnia and Herzegovina', 'BR' => 'Brazil', 'BG' => 'Bulgaria',
			'CA' => 'Canada', 'CL' => 'Chile', 'CN' => 'China', 'CO' => 'Colombia', 'HR' => 'Croatia',
			'CY' => 'Cyprus', 'CZ' => 'Czechia', 'DK' => 'Denmark', 'EG' => 'Egypt', 'EE' => 'Estonia',
			'FI' => 'Finland', 'FR' => 'France', 'GE' => 'Georgia', 'DE' => 'Germany', 'GR' => 'Greece',
			'HK' => 'Hong Kong', 'HU' => 'Hungary', 'IS' => 'Iceland', 'IN' => 'India', 'ID' => 'Indonesia',
			'IR' => 'Iran', 'IQ' => 'Iraq', 'IE' => 'Ireland', 'IL' => 'Israel', 'IT' => 'Italy',
			'JP' => 'Japan', 'JO' => 'Jordan', 'KZ' => 'Kazakhstan', 'KE' => 'Kenya', 'KW' => 'Kuwait',
			'LV' => 'Latvia', 'LB' => 'Lebanon', 'LT' => 'Lithuania', 'LU' => 'Luxembourg', 'MY' => 'Malaysia',
			'MX' => 'Mexico', 'MA' => 'Morocco', 'NL' => 'Netherlands', 'NZ' => 'New Zealand', 'NG' => 'Nigeria',
			'NO' => 'Norway', 'OM' => 'Oman', 'PK' => 'Pakistan', 'PS' => 'Palestine', 'PE' => 'Peru',
			'PH' => 'Philippines', 'PL' => 'Poland', 'PT' => 'Portugal', 'QA' => 'Qatar', 'RO' => 'Romania',
			'RU' => 'Russia', 'SA' => 'Saudi Arabia', 'RS' => 'Serbia', 'SG' => 'Singapore', 'SK' => 'Slovakia',
			'SI' => 'Slovenia', 'ZA' => 'South Africa', 'KR' => 'South Korea', 'ES' => 'Spain', 'LK' => 'Sri Lanka',
			'SE' => 'Sweden', 'CH' => 'Switzerland', 'SY' => 'Syria', 'TW' => 'Taiwan', 'TH' => 'Thailand',
			'TN' => 'Tunisia', 'TR' => 'Turkey', 'UA' => 'Ukraine', 'AE' => 'United Arab Emirates', 'GB' => 'United Kingdom',
			'US' => 'United States', 'UZ' => 'Uzbekistan', 'VE' => 'Venezuela', 'VN' => 'Vietnam', 'YE' => 'Yemen',
		);

		/**
		 * Filter the country list used by the `country` field.
		 *
		 * @param array $countries ISO code => name.
		 */
		return apply_filters( 'usercraft_countries', $countries );
	}
}
