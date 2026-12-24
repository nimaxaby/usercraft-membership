<?php
declare(strict_types=1);

/**
 * Default configuration: pages, options, forms and email templates.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Config.
 */
class Config {

	/**
	 * Page definitions created on activation.
	 *
	 * The array key is the option key inside the `pages` option.
	 *
	 * Each definition carries:
	 * - `title`    page title, translated, used when Usercraft creates the page;
	 * - `label`    short name for admins (the setup screen and the Pages list);
	 * - `slug`     the English slug a new page gets. Translated titles must never
	 *              leak into a slug: on a Persian site `sanitize_title()` would
	 *              otherwise produce a non-Latin address;
	 * - `shortcode` the Usercraft shortcode that renders this screen;
	 * - `content`  the content of a freshly created page;
	 * - `required` whether the setup screen treats a missing page as unfinished.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function pages() {
		return array(
			'login'    => array(
				'title'     => __( 'Login', 'usercraft-membership' ),
				'label'     => __( 'Login', 'usercraft-membership' ),
				'slug'      => 'login',
				'shortcode' => '[usercraft_login]',
				'content'   => '[usercraft_login]',
				'required'  => true,
			),
			'register' => array(
				'title'     => __( 'Register', 'usercraft-membership' ),
				'label'     => __( 'Registration', 'usercraft-membership' ),
				'slug'      => 'register',
				'shortcode' => '[usercraft_register]',
				'content'   => '[usercraft_register]',
				'required'  => true,
			),
			'user'     => array(
				'title'     => __( 'User', 'usercraft-membership' ),
				'label'     => __( 'Profile', 'usercraft-membership' ),
				'slug'      => 'profile',
				'shortcode' => '[usercraft_profile]',
				'content'   => '[usercraft_profile]',
				'required'  => true,
			),
			'account'  => array(
				'title'     => __( 'Account', 'usercraft-membership' ),
				'label'     => __( 'Account', 'usercraft-membership' ),
				'slug'      => 'account',
				'shortcode' => '[usercraft_account]',
				'content'   => '[usercraft_account]',
				'required'  => true,
			),
			'password' => array(
				'title'     => __( 'Password Reset', 'usercraft-membership' ),
				'label'     => __( 'Lost password', 'usercraft-membership' ),
				'slug'      => 'lost-password',
				'shortcode' => '[usercraft_password_reset]',
				'content'   => '[usercraft_password_reset]',
				'required'  => true,
			),
			'members'  => array(
				'title'     => __( 'Members', 'usercraft-membership' ),
				'label'     => __( 'Members', 'usercraft-membership' ),
				'slug'      => 'members',
				'shortcode' => '[usercraft_directory]',
				'content'   => '[usercraft_directory]',
				'required'  => false,
			),
			'submit'   => array(
				'title'     => __( 'Submit Post', 'usercraft-membership' ),
				'label'     => __( 'Submit Post', 'usercraft-membership' ),
				'slug'      => 'submit',
				'shortcode' => '[usercraft_submit]',
				'content'   => '[usercraft_submit]',
				'required'  => false,
			),
			'my_posts' => array(
				'title'     => __( 'My Posts', 'usercraft-membership' ),
				'label'     => __( 'My Posts', 'usercraft-membership' ),
				'slug'      => 'my-posts',
				'shortcode' => '[usercraft_my_posts]',
				'content'   => '[usercraft_my_posts]',
				'required'  => false,
			),
		);
	}

	/**
	 * Default plugin options.
	 *
	 * @return array<string,mixed>
	 */
	public function defaults() {
		return array(
			'pages'                      => array(),
			'default_role'               => 'usercraft_member',
			'registrations_open'         => $this->wp_registration(),
			'registration_status'        => 'auto',
			// The terms box is on the form, but it does not block a new member
			// until the owner picks the page it links to: a fresh install has no
			// terms page, and a required tick that links nowhere is a dead end
			// on the first form a member ever fills in.
			'require_terms'              => 0,
			'terms_page'                 => 0,
			'privacy_page'               => 0,
			'honeypot'                   => 1,
			'min_submit_seconds'         => 2,
			'login_attempts'             => 5,
			'login_lockout'              => 900,
			'password_min_length'        => 8,
			'password_require_number'    => 1,
			'password_require_upper'     => 1,
			'password_require_special'   => 1,
			'password_alnum_only'        => 1,
			'password_help'              => '',
			// Profiles are a screen of their own, and they are on from the
			// first request: a member who joins a members site expects to be
			// able to open somebody's profile. A site that only needs the
			// account area turns them off and never gets a profile page.
			'profile_enabled'            => 1,
			'profile_in_directory'       => 'public',
			'profile_visibility'         => 'public',
			'profile_visibility_roles'   => array(),
			'directory_per_page'         => 12,
			'show_admin_bar'             => 1,
			'delete_account'             => 1,
			'account_tabs'               => array( 'general', 'password', 'privacy', 'posts', 'bookmarks', 'verification', 'notifications', 'delete' ),
			// Which options inside a tab are shown: tab slug => item slugs.
			// A tab that is not listed shows every option it has.
			'account_tab_items'          => array(),
			'profile_tabs'               => array( 'about', 'posts', 'comments', 'bookmarks' ),
			// The submission switches (`post_*`) are declared by the Front-end
			// submissions add-on, beside the form it creates.
			'rest_enabled'               => 1,
			'directory_visibility'       => 'everyone',
			'directory_visibility_roles' => array(),
			'field_visibility'           => array(),
			'delete_data_on_uninstall'   => 0,
			// The details under a member's name. Name, photo and networks always
			// show; these three are extra, and each one is off until the owner
			// switches it on.
			'profile_show_website'       => 0,
			'profile_show_location'      => 0,
			'profile_show_phone'         => 0,
			// Who a member's name is read from, and what a card shows.
			'display_name_source'        => 'display_name',
			'member_card_fields'         => array( 'first_name', 'last_name', 'country' ),
			'seo_noindex_profiles'       => 0,
			// How the photo and the cover are shown, and whether a member may
			// upload each of them at all.
			'avatar_display_size'        => 120,
			'avatar_upload'              => 1,
			'cover_upload'               => 1,
			'cover_visible'              => 1,
			'default_cover'              => '',
			'cover_ratio_desktop'        => 'wide',
			'cover_ratio_tablet'         => 'wide',
			'cover_ratio_mobile'         => 'half',
			// Widest the profile, the account and the forms may get. 0 = no limit.
			'profile_max_width'          => 0,
			'profile_width_unit'         => 'px',
			'account_max_width'          => 0,
			'account_width_unit'         => 'px',
			'form_max_width'             => 0,
			'form_width_unit'            => 'px',
			'form_columns'               => 1,
			'account_tab_order'          => array( 'general', 'password', 'privacy', 'posts', 'bookmarks', 'verification', 'notifications', 'delete' ),
			'profile_tab_order'          => array( 'about', 'posts', 'comments', 'bookmarks' ),
			// Who may join, and how often a reset mail may be asked for.
			'username_blacklist'         => '',
			'blocked_emails'             => '',
			'password_reset_limit'       => 3,
			'password_reset_window'      => 60,
			// Uploads: kilobytes per file, the JPEG/WebP quality, and the copy
			// that is kept. Zero for the photo or the cover follows the general
			// profile limit; zero for the size target turns compression off.
			'upload_max_kb'              => 2048,
			'submission_upload_max_kb'   => 2048,
			'avatar_upload_max_kb'       => 0,
			'cover_upload_max_kb'        => 0,
			'avatar_stored_size'         => 400,
			'cover_stored_size'          => 1600,
			'image_target_kb'            => 0,
			'image_quality'              => 82,
			// Mail: who hears about the site, and what a message is sent from.
			'admin_email'                => '',
			'mail_from_email'            => '',
			'mail_from_name'             => '',
			'email_html'                 => 1,
			'appearance'                 => array(
				'preset'        => 'default',
				// 'theme' makes the plugin take its colours from the active theme.
				'inherit'       => '',
				'primary'       => '',
				'accent'        => '',
				'text'          => '',
				'bg'            => '',
				'soft'          => '',
				'border'        => '',
				'radius'        => '',
				'font'          => '',
				'profile_style' => '',
			),
			'emails'                     => $this->email_defaults(),
		);
	}

	/**
	 * WordPress's own registration switch, as 0 or 1.
	 *
	 * Read once, when the plugin is installed or updated, so an existing site
	 * starts from the choice it already made. The stored option takes over
	 * from then on: registration is changed in Usercraft's settings, and the
	 * plugin keeps WordPress's switch in step with it.
	 *
	 * @return int
	 */
	private function wp_registration() {
		return get_option( 'users_can_register' ) ? 1 : 0;
	}

	/**
	 * Default email templates.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function email_defaults() {
		$site = $this->tag( 'site_name' );

		$defaults = array(
			'welcome'                 => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( 'Welcome to %s', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nYour account on {site_name} is ready.\n\nUsername: {user_login}\nSet your password: {password_set_url}\n\nYour account: {account_url}", 'usercraft-membership' ),
			),
			'activation'              => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( 'Activate your account on %s', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nPlease confirm your email address to activate your account:\n{activate_url}\n\nThis link expires in 24 hours.", 'usercraft-membership' ),
			),
			'pending'                 => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( 'Your account on %s is pending review', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThanks for registering. An administrator will review your account shortly.", 'usercraft-membership' ),
			),
			'admin_new_user'          => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] New member registration', 'usercraft-membership' ), $site ),
				'body'    => __( "A new member registered.\n\nName: {user_name}\nEmail: {user_email}\nProfile: {profile_url}", 'usercraft-membership' ),
			),
			'account_approved'        => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( 'Your %s account has been approved', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nGood news - your account has been approved.\n\nLogin here: {login_url}", 'usercraft-membership' ),
			),
			'account_rejected'        => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( 'Your %s account request was rejected', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nUnfortunately your account request was not approved.", 'usercraft-membership' ),
			),
			'password_reset'          => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Password reset', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nSomeone requested a password reset for your account.\n\n{password_reset_url}\n\nIf this was not you, you can ignore this email.", 'usercraft-membership' ),
			),
			'password_changed'        => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your password was changed', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nYour password was changed successfully.", 'usercraft-membership' ),
			),
			'account_updated'         => array(
				'enabled' => 0,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your profile was updated', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nYour profile was updated.", 'usercraft-membership' ),
			),
			'account_deleted'         => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your account was deleted', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nYour account on {site_name} has been deleted.", 'usercraft-membership' ),
			),
			'post_pending'            => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your submission is awaiting review', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThanks for your submission \"{post_title}\". It is awaiting review.", 'usercraft-membership' ),
			),
			'post_published'          => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your submission is live', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nYour submission \"{post_title}\" is now published:\n{post_url}", 'usercraft-membership' ),
			),
			'admin_post_request'      => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] A member asked to change a post', 'usercraft-membership' ), $site ),
				'body'    => __( "A member asked for a change to one of their posts.\n\nMember: {user_name}\nRequest: {request_type}\nPost: {post_title}\n\nReview it: {review_url}", 'usercraft-membership' ),
			),
			'post_delete_approved'    => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your post was deleted', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThe site owner approved your request and \"{post_title}\" was deleted.", 'usercraft-membership' ),
			),
			'post_delete_rejected'    => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your post was kept', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThe site owner declined your request, so \"{post_title}\" is still published.", 'usercraft-membership' ),
			),
			'post_edit_approved'      => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your edit was approved', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThe site owner approved your edit and \"{post_title}\" now shows the new text:\n{post_url}", 'usercraft-membership' ),
			),
			'post_edit_rejected'      => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your edit was not approved', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThe site owner declined your edit, so \"{post_title}\" keeps its published text.", 'usercraft-membership' ),
			),
			'admin_profile_request'   => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] A verified member asked to change their profile', 'usercraft-membership' ), $site ),
				'body'    => __( "A verified member asked to change their profile details.\n\nMember: {user_name}\nProfile: {profile_url}\n\nReview it: {review_url}", 'usercraft-membership' ),
			),
			'profile_change_approved' => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your profile change was approved', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThe site owner approved your profile change. Your new details are live:\n{profile_url}", 'usercraft-membership' ),
			),
			'profile_change_rejected' => array(
				'enabled' => 1,
				/* translators: %s: site name. */
				'subject' => sprintf( __( '[%s] Your profile change was not approved', 'usercraft-membership' ), $site ),
				'body'    => __( "Hi {user_name},\n\nThe site owner declined your profile change, so your profile keeps its current details.", 'usercraft-membership' ),
			),
		);

		/**
		 * Filter the default email templates.
		 *
		 * Add-ons register their own templates here so the site owner can edit
		 * them on the Emails settings tab alongside the core ones.
		 *
		 * @param array $defaults Default templates.
		 */
		return (array) apply_filters( 'usercraft_email_defaults', $defaults );
	}

	/**
	 * Available merge tags for email templates.
	 *
	 * @return array<string,string>
	 */
	public function email_tags() {
		$tags = array(
			'{site_name}'          => __( 'Site name', 'usercraft-membership' ),
			'{site_url}'           => __( 'Site URL', 'usercraft-membership' ),
			'{user_name}'          => __( 'Member display name', 'usercraft-membership' ),
			'{user_login}'         => __( 'Username', 'usercraft-membership' ),
			'{user_email}'         => __( 'Email address', 'usercraft-membership' ),
			'{display_name}'       => __( 'Display name', 'usercraft-membership' ),
			'{activate_url}'       => __( 'Email activation link', 'usercraft-membership' ),
			'{password_set_url}'   => __( 'Set password link', 'usercraft-membership' ),
			'{password_reset_url}' => __( 'Password reset link', 'usercraft-membership' ),
			'{login_url}'          => __( 'Login page URL', 'usercraft-membership' ),
			'{account_url}'        => __( 'Account page URL', 'usercraft-membership' ),
			'{profile_url}'        => __( 'Profile URL', 'usercraft-membership' ),
			'{post_title}'         => __( 'Submitted post title', 'usercraft-membership' ),
			'{post_url}'           => __( 'Submitted post URL', 'usercraft-membership' ),
			'{request_type}'       => __( 'What the request is for', 'usercraft-membership' ),
			'{review_url}'         => __( 'Link to the review screen', 'usercraft-membership' ),
			'{admin_email}'        => __( 'Administrator email', 'usercraft-membership' ),
		);

		/**
		 * Filter the list of email merge tags shown on the Emails tab.
		 *
		 * Add-ons add the tags their templates use so the site owner sees them.
		 *
		 * @param array $tags Tag => label.
		 */
		return (array) apply_filters( 'usercraft_email_tags_list', $tags );
	}

	/**
	 * Default (shipped) forms created at install time.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function default_forms() {
		return array(
			'register' => array(
				'title'  => __( 'Default Registration Form', 'usercraft-membership' ),
				'mode'   => 'register',
				'role'   => '',
				// Empty: inherit "Registration approval" from the Usercraft settings.
				'status' => '',
				// The username comes first so the form asks for the one thing that
				// needs a live availability check before anything else. Explicit
				// positions keep that order even where two fields would score the
				// same rank.
				// The username stays first because it is the one value that needs a
				// live availability check. The names follow it and are optional:
				// a member can add them later from the account screen.
				'fields' => array(
					$this->field( 'user_login', array( 'position' => 10 ) ),
					$this->field( 'first_name', array( 'required' => 0, 'position' => 20 ) ),
					$this->field( 'last_name', array( 'required' => 0, 'position' => 30 ) ),
					$this->field( 'user_email', array( 'position' => 40 ) ),
					$this->field( 'password', array( 'position' => 50 ) ),
					$this->field( 'password_confirm', array( 'position' => 60 ) ),
					$this->field( 'terms', array( 'position' => 90 ) ),
				),
			),
			'login'    => array(
				'title'  => __( 'Default Login Form', 'usercraft-membership' ),
				'mode'   => 'login',
				'fields' => array(
					$this->field( 'username_or_email' ),
					$this->field( 'password' ),
					$this->field( 'remember' ),
				),
			),
			'profile'  => array(
				'title'  => __( 'Default Profile Form', 'usercraft-membership' ),
				'mode'   => 'profile',
				'fields' => array(
					$this->field( 'avatar' ),
					$this->field( 'cover' ),
					$this->field( 'first_name' ),
					$this->field( 'last_name' ),
					$this->field( 'description' ),
					$this->field( 'phone' ),
					$this->field( 'country' ),
					// The website is one of the networks in the social repeater
					// below, so it has no box of its own here.
					$this->field( 'social_links' ),
				),
			),
			'password' => array(
				'title'  => __( 'Default Password Reset Form', 'usercraft-membership' ),
				'mode'   => 'password',
				'fields' => array(
					$this->field( 'user_email' ),
				),
			),
			'post'     => array(
				'title'       => __( 'Default Post Submission Form', 'usercraft-membership' ),
				'mode'        => 'post',
				'post_type'   => 'post',
				// Empty: inherit "Status of new posts" from the Usercraft settings.
				'post_status' => '',
				'fields'      => array(
					$this->field( 'post_title' ),
					$this->field( 'post_content' ),
					$this->field( 'post_excerpt' ),
					$this->field( 'post_categories' ),
					$this->field( 'post_tags' ),
					$this->field( 'post_thumbnail' ),
				),
			),
			'recipe'   => array(
				'title'       => __( 'Default Recipe Submission Form (WP Recipe Maker)', 'usercraft-membership' ),
				'mode'        => 'recipe',
				'post_type'   => 'wprm_recipe',
				// Empty: inherit "Status of new posts" from the Usercraft settings.
				'post_status' => '',
				'fields'      => array(
					$this->field( 'recipe_name' ),
					$this->field( 'recipe_summary' ),
					$this->field( 'recipe_image' ),
					// No author box: the member who submits the recipe is its author,
					// and their display name is stored on save.
					$this->field( 'recipe_servings' ),
					$this->field( 'recipe_servings_unit' ),
					$this->field( 'recipe_prep_time' ),
					$this->field( 'recipe_rest_time' ),
					$this->field( 'recipe_cook_time' ),
					$this->field( 'recipe_ingredients' ),
					$this->field( 'recipe_instructions' ),
					$this->field( 'recipe_notes' ),
					$this->field( 'recipe_course' ),
					$this->field( 'recipe_cuisine' ),
					$this->field( 'recipe_keywords' ),
					$this->field( 'recipe_video' ),
				),
			),
		);
	}

	/**
	 * Minimal field definition helper for the shipped forms.
	 *
	 * @param string $id   Field id (registered in Builtin).
	 * @param array  $args Overrides merged on top of the builtin definition.
	 * @return array
	 */
	private function field( $id, $args = array() ) {
		return array_merge( array( 'id' => $id ), $args );
	}

	/**
	 * Wrap a merge tag in braces for sprintf-free concatenation.
	 *
	 * @param string $tag Tag name without braces.
	 * @return string
	 */
	private function tag( $tag ) {
		return '{' . $tag . '}';
	}

	/**
	 * Default member directory settings.
	 *
	 * @return array<string,mixed>
	 */
	public function directory_defaults() {
		return array(
			'per_page'         => 12,
			'template'         => 'grid',
			'roles'            => array(),
			'search'           => 1,
			'filters'          => array( 'country' ),
			'sort'             => 1,
			'sort_fields'      => array( 'display_name', 'first_name', 'last_name', 'registered' ),
			'sort_default'     => 'display_name',
			'show_pagination'  => 1,
			'show_search'      => 1,
			// Empty: follow the site-wide “Member card details” list. A directory
			// only carries its own list when the owner ticks one on its screen.
			'card_fields'      => array(),
			'profile_link'     => 1,
			// Who may see this directory. `inherit` follows the site-wide
			// rule; a directory may narrow that rule, never widen it.
			'visibility'       => 'inherit',
			'visibility_roles' => array(),
		);
	}

	/**
	 * Cover shapes a site owner can pick, one per device size.
	 *
	 * Each entry carries the value CSS `aspect-ratio` takes. A taller shape
	 * shows more of the photo on a phone, where a wide strip would leave only
	 * a few pixels of it visible. The label *is* the ratio: a name beside the
	 * number only repeats it, and the number needs no translation.
	 *
	 * @return array<string,array{label:string,css:string}>
	 */
	public function cover_ratios() {
		$ratios = array(
			'video' => array(
				'label' => '16:9',
				'css'   => '16 / 9',
			),
			// The wider the photo, the shorter the strip: 2:1 is the tall one,
			// 3:1 sits between it and 4:1. The labels say so, in that order.
			'half'  => array(
				'label' => '2:1',
				'css'   => '2 / 1',
			),
			'wide'  => array(
				'label' => '3:1',
				'css'   => '3 / 1',
			),
			'slim'  => array(
				'label' => '4:1',
				'css'   => '4 / 1',
			),
		);

		/**
		 * Filter the cover shapes offered in the settings.
		 *
		 * @param array $ratios Slug => definition.
		 */
		return apply_filters( 'usercraft_cover_ratios', $ratios );
	}

	/**
	 * CSS value of a stored cover shape, with a fallback.
	 *
	 * @param string $slug     Shape slug.
	 * @param string $fallback Fallback slug.
	 * @return string
	 */
	public function cover_ratio_css( $slug, $fallback = 'wide' ) {
		$ratios = $this->cover_ratios();
		$slug   = (string) $slug;

		if ( isset( $ratios[ $slug ] ) ) {
			return $ratios[ $slug ]['css'];
		}

		return isset( $ratios[ $fallback ] ) ? $ratios[ $fallback ]['css'] : '3 / 1';
	}
}
