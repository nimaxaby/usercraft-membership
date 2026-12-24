<?php
declare(strict_types=1);

/**
 * Settings screen with tabs.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Pages;
use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings.
 */
class Settings {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_post_usercraft_save_settings', array( $this, 'save' ) );
		add_action( 'admin_post_usercraft_reset_settings', array( $this, 'handle_reset' ) );
		add_action( 'admin_post_usercraft_page_decision', array( $this, 'handle_page_decision' ) );
		add_action( 'admin_post_usercraft_unlock_login', array( $this, 'handle_unlock_login' ) );
	}

	/**
	 * Tabs and their fields.
	 *
	 * @return array<string,array>
	 */
	public function tabs() {
		$pages = array( 0 => __( '— Select a page —', 'usercraft-membership' ) );
		foreach ( get_pages( array( 'number' => 200 ) ) as $page ) {
			$pages[ $page->ID ] = $page->post_title;
		}

		$tabs = array(
			'general'    => array(
				'label'  => __( 'General', 'usercraft-membership' ),
				'fields' => array(
					'default_role'             => array(
						'label'   => __( 'Default member role', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => Usercraft()->roles()->selectable_roles(),
						'help'    => __( 'Role assigned when a registration form does not specify one. Roles that can manage the site — administrator and editor — are not offered, because this role is what anybody who registers receives.', 'usercraft-membership' ),
					),
					'registrations_open'       => array(
						'label'          => __( 'Site registration', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Allow new members to register', 'usercraft-membership' ),
						'help'           => __( 'This is the site’s registration switch. The first time the plugin runs it reads the setting WordPress already had; from then on you change it here, and UserCraft keeps WordPress’s own setting in step with it.', 'usercraft-membership' ),
					),
					'registration_status'      => array(
						'label'   => __( 'Registration approval', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => Usercraft()->forms()->status_options(),
					),
					'show_admin_bar'           => array(
						'label' => __( 'Show the WordPress admin bar to members', 'usercraft-membership' ),
						'type'  => 'checkbox',
					),
					'delete_account'           => array(
						'label' => __( 'Let members delete their own account', 'usercraft-membership' ),
						'type'  => 'checkbox',
					),
					'require_terms'            => array(
						'label'          => __( 'Terms and conditions', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Members must tick “I agree” before they can register', 'usercraft-membership' ),
						'help'           => __( 'Turn this off to keep the checkbox on the form without blocking registration. The checkbox itself is only shown when the registration form contains a “terms” field.', 'usercraft-membership' ),
					),
					'terms_page'               => array(
						'label'   => __( 'Terms and conditions page', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => $pages,
						'help'    => __( 'Linked from the checkbox label on the registration form.', 'usercraft-membership' ),
					),
					'privacy_page'             => array(
						'label'   => __( 'Privacy policy page', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => $pages,
						'help'    => __( 'Linked next to the terms page on the registration form.', 'usercraft-membership' ),
					),
					'password_min_length'      => array(
						'label' => __( 'Minimum password length', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Passwords shorter than this are rejected on registration, password reset and when changing the password. Any value from 4 to 64.', 'usercraft-membership' ),
					),
					'password_require_upper'   => array(
						'label'          => __( 'Passwords must contain a capital letter', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Require at least one A-Z letter', 'usercraft-membership' ),
					),
					'password_require_number'  => array(
						'label'          => __( 'Passwords must contain a number', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Require at least one digit', 'usercraft-membership' ),
					),
					'password_require_special' => array(
						'label'          => __( 'Passwords must contain a special character', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Require at least one symbol such as ! ? @ #', 'usercraft-membership' ),
					),
					'password_alnum_only'      => array(
						'label'          => __( 'English letters, numbers and symbols only', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Reject passwords typed in another alphabet', 'usercraft-membership' ),
						'help'           => __( 'On by default, and it also asks for at least one English letter. Turn it off to let a member choose a password in their own alphabet; the number and capital-letter rules above then no longer require Latin letters.', 'usercraft-membership' ),
					),
					'password_rules_info'      => array(
						'label' => __( 'Password rules', 'usercraft-membership' ),
						'type'  => 'html',
						'help'  => '<p class="description">' . esc_html__( 'The rules you tick are checked one by one under the password box as the member types, on registration, password reset and the Change password screen. Sign-in asks for an existing password and shows no rules.', 'usercraft-membership' ) . '</p>',
					),
					'password_help'            => array(
						'label' => __( 'Password help text', 'usercraft-membership' ),
						'type'  => 'textarea',
						'help'  => __( 'Replaces the rules text under a password field when you want your own wording. Leave empty to list the rules.', 'usercraft-membership' ),
					),
					'honeypot'                 => array(
						'label' => __( 'Anti-spam honeypot + submit delay', 'usercraft-membership' ),
						'type'  => 'checkbox',
					),
					'min_submit_seconds'       => array(
						'label' => __( 'Minimum seconds before a form can be submitted', 'usercraft-membership' ),
						'type'  => 'number',
					),
					'delete_data_on_uninstall' => array(
						'label'          => __( 'Data removal on uninstall', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Delete every UserCraft option, role, page and member meta when the plugin is deleted', 'usercraft-membership' ),
						'help'           => __( 'Off by default, so uninstalling never touches your members, pages or settings.', 'usercraft-membership' ),
					),
				),
			),
			'pages'      => array(
				'label'  => __( 'Pages', 'usercraft-membership' ),
				'fields' => array(),
			),
			'members'    => array(
				'label'  => __( 'Members', 'usercraft-membership' ),
				'fields' => array(
					'profile_enabled'          => array(
						'label'          => __( 'Public profiles', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Give members a public profile page', 'usercraft-membership' ),
						'help'           => __( 'On by default, so a member who joins has a profile to link to. Turn it off and a member has an account page and nothing else: “View profile” is hidden from the account, profile addresses open the account page, and the plugin never creates a profile page of its own.', 'usercraft-membership' ),
					),
					'profile_base'             => array(
						'label' => __( 'Profile URL base', 'usercraft-membership' ),
						'type'  => 'text',
						'help'  => __( 'Example: "member" produces /member/username/.', 'usercraft-membership' ),
					),
					'pretty_profiles'          => array(
						'label' => __( 'Use pretty profile URLs', 'usercraft-membership' ),
						'type'  => 'checkbox',
					),
					'profile_visibility'       => array(
						'label'   => __( 'Profile visibility for everybody', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => array(
							'public'    => __( 'Everyone', 'usercraft-membership' ),
							'logged_in' => __( 'Signed-in members only', 'usercraft-membership' ),
							'roles'     => __( 'Only selected roles', 'usercraft-membership' ),
						),
						'help'    => __( 'The floor every profile stands on. A member may still hide from the role levels below their own, but never from a level at or above it, and never from the site owner or an editor.', 'usercraft-membership' ),
					),
					'profile_visibility_roles' => array(
						'label'   => __( 'Roles that see profiles by default', 'usercraft-membership' ),
						'type'    => 'checkboxes',
						'options' => Usercraft()->roles()->selectable_roles(),
						'help'    => __( 'Used when the visibility above is “Only selected roles”. Leave every box empty to let all signed-in members view profiles.', 'usercraft-membership' ),
					),
					'directory_per_page'       => array(
						'label' => __( 'Members per directory page', 'usercraft-membership' ),
						'type'  => 'number',
					),
					'display_name_source'      => array(
						'label'   => __( 'Name shown for members', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => array(
							'display_name' => __( 'Their display name', 'usercraft-membership' ),
							'first_last'   => __( 'First name and last name', 'usercraft-membership' ),
							'first_name'   => __( 'First name only', 'usercraft-membership' ),
							'last_name'    => __( 'Last name only', 'usercraft-membership' ),
							'nickname'     => __( 'Their nickname', 'usercraft-membership' ),
							'user_login'   => __( 'Their username', 'usercraft-membership' ),
						),
						'help'    => __( 'Used on profiles, member cards and the account header. The member’s own display name stays untouched in WordPress.', 'usercraft-membership' ),
					),
					'member_card_fields'       => array(
						'label'   => __( 'Member card details', 'usercraft-membership' ),
						'type'    => 'checkboxes',
						'options' => $this->card_field_options(),
						'help'    => __( 'The photo and the name always show. These are the extra lines under them — one per member who filled the field in, and none for a field a visitor may not see. The average rating line carries a star, the average and the number of votes, and draws nothing while member rating is switched off or until somebody has voted. A directory that picks its own list on its own screen uses that list instead.', 'usercraft-membership' ),
					),
					'avatar_display_size'      => array(
						'label' => __( 'Profile photo size (pixels)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'For example 40 draws a 40×40 photo. Values from 24 to 320; smaller screens scale it down on their own.', 'usercraft-membership' ),
					),
					'avatar_upload'            => array(
						'label'          => __( 'Profile photo upload', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Let members upload and change their profile photo', 'usercraft-membership' ),
						'help'           => __( 'Turn this off to keep the photos members already have and stop new ones: the picker is replaced by a line saying uploads are closed, and a file sent by hand is refused. The cover has its own switch below.', 'usercraft-membership' ),
					),
					'cover_upload'             => array(
						'label'          => __( 'Cover upload', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Let members upload and change a cover photo', 'usercraft-membership' ),
						'help'           => __( 'Turn this off to keep the covers members already have and stop new ones. The profile photo has its own switch above.', 'usercraft-membership' ),
					),
					'cover_visible'            => array(
						'label'          => __( 'Show covers', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Show the covers members already uploaded', 'usercraft-membership' ),
						'help'           => __( 'Turn this off to hide every existing cover without deleting anything. Members can find one again on their own profile.', 'usercraft-membership' ),
					),
					'default_cover'            => array(
						'label' => __( 'Default cover', 'usercraft-membership' ),
						'type'  => 'text',
						'help'  => __( 'Shown for a member without a cover. Paste the address of an image, or the attachment id from the Media library.', 'usercraft-membership' ),
					),
					'cover_ratio_desktop'      => array(
						'label'   => __( 'Cover shape on desktop', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => wp_list_pluck( Usercraft()->config()->cover_ratios(), 'label' ),
					),
					'cover_ratio_tablet'       => array(
						'label'   => __( 'Cover shape on a tablet (up to 1024px)', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => wp_list_pluck( Usercraft()->config()->cover_ratios(), 'label' ),
					),
					'cover_ratio_mobile'       => array(
						'label'   => __( 'Cover shape on a phone (up to 600px)', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => wp_list_pluck( Usercraft()->config()->cover_ratios(), 'label' ),
					),
					'profile_max_width'        => array(
						'label' => __( 'Profile page width', 'usercraft-membership' ),
						'type'  => 'number',
					),
					'profile_width_unit'       => array(
						'label'   => __( 'Profile width unit', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => array(
							'px'      => __( 'Pixels', 'usercraft-membership' ),
							'percent' => __( 'Percent', 'usercraft-membership' ),
						),
					),
					'account_max_width'        => array(
						'label' => __( 'Account page width', 'usercraft-membership' ),
						'type'  => 'number',
					),
					'account_width_unit'       => array(
						'label'   => __( 'Account width unit', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => array(
							'px'      => __( 'Pixels', 'usercraft-membership' ),
							'percent' => __( 'Percent', 'usercraft-membership' ),
						),
					),
					'seo_noindex_profiles'     => array(
						'label'          => __( 'Search engine indexing', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Ask search engines not to index member profiles', 'usercraft-membership' ),
						'help'           => __( 'Adds a noindex rule to every public profile while the directory page itself stays indexable.', 'usercraft-membership' ),
					),
					'account_tabs'             => array(
						'label'        => __( 'Account tabs', 'usercraft-membership' ),
						'type'         => 'tabs',
						'order_option' => 'account_tab_order',
						'items_option' => 'account_tab_items',
						'items'        => Usercraft()->account()->tab_items(),
						'options'      => array(
							'general'       => __( 'Account details', 'usercraft-membership' ),
							'password'      => __( 'Password', 'usercraft-membership' ),
							'privacy'       => __( 'Privacy', 'usercraft-membership' ),
							'posts'         => __( 'My posts', 'usercraft-membership' ),
							'bookmarks'     => __( 'Bookmarks', 'usercraft-membership' ),
							'verification'  => __( 'Verification', 'usercraft-membership' ),
							'notifications' => __( 'Notifications', 'usercraft-membership' ),
							'delete'        => __( 'Delete account', 'usercraft-membership' ),
						),
						'help'         => __( 'Tick a tab to show it, and use the arrows to choose where it sits in the list above the tabs. A tab that is not ticked never appears. Under each tab, tick the options it should offer: an option that is not ticked is hidden from members and the value they saved before is kept.', 'usercraft-membership' ),
					),
					'account_tab_order'        => array(
						'label' => '',
						'type'  => 'order',
					),
					'account_tab_items'        => array(
						'label' => '',
						'type'  => 'tab_items',
					),
					'profile_tabs'             => array(
						'label'        => __( 'Profile tabs', 'usercraft-membership' ),
						'type'         => 'tabs',
						'order_option' => 'profile_tab_order',
						'options'      => array(
							'about'     => __( 'About', 'usercraft-membership' ),
							'posts'     => __( 'Posts', 'usercraft-membership' ),
							'comments'  => __( 'Comments', 'usercraft-membership' ),
							'bookmarks' => __( 'Bookmarks', 'usercraft-membership' ),
						),
					),
					'profile_tab_order'        => array(
						'label' => '',
						'type'  => 'order',
					),
					'profile_show_website'     => array(
						'label'          => __( 'Website', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Show the member’s website on their profile', 'usercraft-membership' ),
						'help'           => __( 'The website a member adds under “Social networks” on their profile form. An address saved by the old website box stays where it is and shows under the same switch.', 'usercraft-membership' ),
					),
					'profile_show_location'    => array(
						'label'          => __( 'Location', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Show the member’s city and country on their profile', 'usercraft-membership' ),
					),
					'profile_show_phone'       => array(
						'label'          => __( 'Phone number', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Show the member’s phone number on their profile', 'usercraft-membership' ),
						'help'           => __( 'Only the member can fill the number in, and only members who choose to share it with the site have one. Turn this off to keep every number out of the public profile.', 'usercraft-membership' ),
					),
				),
			),
			'forms'      => array(
				'label'  => __( 'Forms', 'usercraft-membership' ),
				'fields' => array(
					'form_columns'             => array(
						'label'   => __( 'Form layout', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => array(
							'1' => __( 'One field per row', 'usercraft-membership' ),
							'2' => __( 'Two columns', 'usercraft-membership' ),
							'3' => __( 'Three columns', 'usercraft-membership' ),
						),
						'help'    => __( 'Applies to the sign-in, registration and profile forms. Long fields keep a row of their own, and a phone always shows one column.', 'usercraft-membership' ),
					),
					'form_max_width'           => array(
						'label' => __( 'Form width', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Zero keeps the default width of the sign-in card.', 'usercraft-membership' ),
					),
					'form_width_unit'          => array(
						'label'   => __( 'Form width unit', 'usercraft-membership' ),
						'type'    => 'select',
						'options' => array(
							'px'      => __( 'Pixels', 'usercraft-membership' ),
							'percent' => __( 'Percent', 'usercraft-membership' ),
						),
					),
					'upload_max_kb'            => array(
						'label' => __( 'Largest profile upload (KB)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Applies to every image and file field of the profile form. The photo and the cover have their own limits below. The server’s own upload limit still applies when it is lower.', 'usercraft-membership' ),
					),
					'avatar_upload_max_kb'     => array(
						'label' => __( 'Largest profile photo (KB)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Zero follows the profile upload limit above. A bigger photo is refused before it is stored, and members read the limit under the picker.', 'usercraft-membership' ),
					),
					'cover_upload_max_kb'      => array(
						'label' => __( 'Largest cover photo (KB)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Zero follows the profile upload limit above. A bigger cover is refused before it is stored, and members read the limit under the picker.', 'usercraft-membership' ),
					),
					'avatar_stored_size'       => array(
						'label' => __( 'Profile photo stored at (pixels)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Every photo is cropped to this square and the stored copy is never bigger. 400 is sharp on a high-density phone. Photos uploaded before a change keep the old crop until they are uploaded again.', 'usercraft-membership' ),
					),
					'cover_stored_size'        => array(
						'label' => __( 'Cover photo stored at (pixels)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'The stored cover is scaled down to this longest edge; the photo is never stretched or cropped into the box. 1600 stays sharp on a wide screen.', 'usercraft-membership' ),
					),
					'image_target_kb'          => array(
						'label' => __( 'Shrink photos above this size (KB)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'The stored profile photo and cover are re-compressed, one quality step at a time, until each file fits under this. Zero turns it off. The image quality below is where the first attempt starts.', 'usercraft-membership' ),
					),
					'submission_upload_max_kb' => array(
						'label' => __( 'Largest submission file (KB)', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Used by the submission and recipe forms for every file they accept.', 'usercraft-membership' ),
					),
					'image_quality'            => array(
						'label' => __( 'Image quality', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'From 40 to 100. Lower values make uploads smaller; 82 is visually lossless for most photos.', 'usercraft-membership' ),
					),
				),
			),
			'appearance' => array(
				'label'  => __( 'Appearance', 'usercraft-membership' ),
				'fields' => array(),
			),
			'access'     => array(
				'label'  => __( 'Access', 'usercraft-membership' ),
				'fields' => array(),
			),
			'security'   => array(
				'label'  => __( 'Security', 'usercraft-membership' ),
				'fields' => array(
					'username_blacklist'    => array(
						'label' => __( 'Words not allowed in usernames', 'usercraft-membership' ),
						'type'  => 'textarea',
						'help'  => __( 'One word per line. A username that contains one of them is refused at registration, and the live availability check says why before the form is sent. Case does not matter.', 'usercraft-membership' ),
					),
					'blocked_emails'        => array(
						'label' => __( 'Blocked email addresses', 'usercraft-membership' ),
						'type'  => 'textarea',
						'help'  => __( 'One per line. A whole domain is blocked with *@domain.com. A blocked address cannot register, sign in or ask for a new password.', 'usercraft-membership' ),
					),
					'password_reset_limit'  => array(
						'label' => __( 'Password reset requests allowed', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Requests one address may make in the window below. Zero removes the limit. Further requests are ignored silently.', 'usercraft-membership' ),
					),
					'password_reset_window' => array(
						'label' => __( 'Reset request window (minutes)', 'usercraft-membership' ),
						'type'  => 'number',
					),
					'login_attempts'        => array(
						'label' => __( 'Failed login attempts before lockout', 'usercraft-membership' ),
						'type'  => 'number',
						'help'  => __( 'Zero turns the lockout off.', 'usercraft-membership' ),
					),
					'login_lockout'         => array(
						'label' => __( 'Lockout duration (seconds)', 'usercraft-membership' ),
						'type'  => 'number',
					),
				),
			),
			'emails'     => array(
				'label'  => __( 'Emails', 'usercraft-membership' ),
				'fields' => array(
					'admin_email'     => array(
						'label' => __( 'Notification address', 'usercraft-membership' ),
						'type'  => 'email',
						'help'  => __( 'New registrations, verification requests and other messages meant for the site owner are sent here. Leave empty to use the administrator address of the site.', 'usercraft-membership' ),
					),
					'mail_from_email' => array(
						'label' => __( 'Sent from address', 'usercraft-membership' ),
						'type'  => 'email',
						'help'  => __( 'For example no-reply@your-domain.com. Leave empty to let WordPress decide. A host’s own address is often refused by mail providers.', 'usercraft-membership' ),
					),
					'mail_from_name'  => array(
						'label' => __( 'Sent from name', 'usercraft-membership' ),
						'type'  => 'text',
						'help'  => __( 'The name a member sees in their inbox. Leave empty for the site name.', 'usercraft-membership' ),
					),
					'email_html'      => array(
						'label'          => __( 'HTML emails', 'usercraft-membership' ),
						'type'           => 'checkbox',
						'checkbox_label' => __( 'Send styled HTML emails; turn this off to send plain text', 'usercraft-membership' ),
						'help'           => __( 'Templates may still contain links and paragraphs: in HTML they are clickable buttons, in plain text they stay readable links.', 'usercraft-membership' ),
					),
				),
			),
		);

		// A logical reading order: the everyday switches first, the page
		// assignment last because it is set once and rarely opened again. A tab
		// an add-on added is not in this list and keeps its own place.
		$order  = array( 'general', 'members', 'forms', 'bookmarks', 'appearance', 'access', 'security', 'emails', 'pages' );
		$sorted = array();

		foreach ( $order as $slug ) {
			if ( isset( $tabs[ $slug ] ) ) {
				$sorted[ $slug ] = $tabs[ $slug ];
			}
		}

		$tabs = $sorted + $tabs;

		/**
		 * Filter the Usercraft settings tabs.
		 *
		 * Add-ons add their own tabs here.
		 *
		 * @param array $tabs Tabs.
		 */
		return apply_filters( 'usercraft_settings_tabs', $tabs );
	}

	/**
	 * Section headings that group the rows of a tab.
	 *
	 * The map names the field a heading sits above, so a tab stays one list of
	 * fields: nothing is moved between tabs, and a heading is written once
	 * rather than twice.
	 *
	 * @return array<string,array<string,array>>
	 */
	private function headings() {
		$headings = array(
			'general'  => array(
				'default_role'             => array(
					'label' => __( 'Membership and accounts', 'usercraft-membership' ),
					'help'  => __( 'Who may join, what a new account becomes and what it can do.', 'usercraft-membership' ),
				),
				'require_terms'            => array(
					'label' => __( 'Terms and privacy', 'usercraft-membership' ),
					'help'  => __( 'The registration form can link to your terms and conditions and to your privacy policy. Pick the pages below; whatever is chosen is linked from the “I agree” checkbox.', 'usercraft-membership' ),
				),
				'password_min_length'      => array(
					'label' => __( 'Passwords', 'usercraft-membership' ),
				),
				'honeypot'                 => array(
					'label' => __( 'Built-in spam checks', 'usercraft-membership' ),
					'help'  => __( 'These need no outside service. Captcha, when you want it, has its own tab.', 'usercraft-membership' ),
				),
				'delete_data_on_uninstall' => array(
					'label' => __( 'Data', 'usercraft-membership' ),
				),
			),
			'members'  => array(
				'profile_enabled'      => array(
					'label' => __( 'Public profiles', 'usercraft-membership' ),
					'help'  => __( 'An account page is what every site needs. A public profile is a second screen, and it is published from the first request — this is where it is turned off, together with the button that links to it.', 'usercraft-membership' ),
				),
				'profile_base'         => array(
					'label' => __( 'Profile addresses and who may see them', 'usercraft-membership' ),
				),
				'display_name_source'  => array(
					'label' => __( 'The name, and what a member card shows', 'usercraft-membership' ),
				),
				'avatar_display_size'  => array(
					'label' => __( 'Photo and cover', 'usercraft-membership' ),
				),
				'profile_max_width'    => array(
					'label' => __( 'Layout width', 'usercraft-membership' ),
					'help'  => __( 'The widest each part may get. Choose pixels for a fixed width or a percentage to follow the theme. Zero means no limit.', 'usercraft-membership' ),
				),
				'directory_per_page'   => array(
					'label' => __( 'Directories', 'usercraft-membership' ),
					'help'  => __( 'How many members a page of a directory lists.', 'usercraft-membership' ),
				),
				'seo_noindex_profiles' => array(
					'label' => __( 'Search engines', 'usercraft-membership' ),
				),
				'account_tabs'         => array(
					'label' => __( 'Account and profile tabs', 'usercraft-membership' ),
					'help'  => __( 'Tick a tab to show it and use the arrows to choose where it sits. Under each tab, tick the options it should offer.', 'usercraft-membership' ),
				),
				'profile_show_website' => array(
					'label' => __( 'What a profile shows', 'usercraft-membership' ),
					'help'  => __( 'The name, the photo and the social networks always show. These three are extra, and every one of them is off until you switch it on. A member can still hide their own copy under Account → Privacy.', 'usercraft-membership' ),
				),
			),
			'forms'    => array(
				'form_columns'  => array(
					'label' => __( 'Layout', 'usercraft-membership' ),
				),
				'upload_max_kb' => array(
					'label' => __( 'Uploads and stored copies', 'usercraft-membership' ),
					'help'  => __( 'How large a file may be, at what size the stored copy is made and how far it is compressed. Zero in a photo or cover limit follows the profile limit above it.', 'usercraft-membership' ),
				),
			),
			'security' => array(
				'username_blacklist'   => array(
					'label' => __( 'Names and addresses', 'usercraft-membership' ),
					'help'  => __( 'A username holding one of these words is refused, and so is a registration from a blocked address.', 'usercraft-membership' ),
				),
				'password_reset_limit' => array(
					'label' => __( 'Password resets', 'usercraft-membership' ),
					'help'  => __( 'How many resets one client may ask for, and how long the count is kept.', 'usercraft-membership' ),
				),
				'login_attempts'       => array(
					'label' => __( 'Failed sign-ins', 'usercraft-membership' ),
					'help'  => __( 'How many failed attempts lock a client out, and how long the lock lasts.', 'usercraft-membership' ),
				),
			),
		);

		/**
		 * Filter the section headings of a settings tab.
		 *
		 * The key names the field a heading is printed above.
		 *
		 * @param array $headings Tab slug => ( field id => heading ).
		 */
		return (array) apply_filters( 'usercraft_settings_headings', $headings );
	}

	/**
	 * Insert a tab's headings into its field list.
	 *
	 * @param string $tab    Tab slug.
	 * @param array  $fields Field definitions.
	 * @return array
	 */
	private function with_headings( $tab, array $fields ) {
		$headings = $this->headings();

		if ( empty( $headings[ $tab ] ) ) {
			return $fields;
		}

		$out = array();

		foreach ( $fields as $id => $field ) {
			if ( isset( $headings[ $tab ][ $id ] ) ) {
				$out[ 'heading_' . $id ] = array(
					'label' => $headings[ $tab ][ $id ]['label'],
					'help'  => isset( $headings[ $tab ][ $id ]['help'] ) ? $headings[ $tab ][ $id ]['help'] : '',
					'type'  => 'heading',
				);
			}

			$out[ $id ] = $field;
		}

		return $out;
	}

	/**
	 * Current tab slug.
	 *
	 * @return string
	 */
	private function current_tab() {
		$tabs = $this->tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general';
		return isset( $tabs[ $tab ] ) ? $tab : 'general';
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs    = $this->tabs();
		$tab     = $this->current_tab();
		$options = Usercraft()->options();
		$icons   = $this->tab_icons();
		$intros  = $this->tab_intros();
		$current = isset( $tabs[ $tab ] ) ? $tabs[ $tab ] : array(
			'label'  => __( 'Settings', 'usercraft-membership' ),
			'fields' => array(),
		);
		$intro   = '';

		if ( isset( $current['description'] ) && '' !== trim( (string) $current['description'] ) ) {
			$intro = (string) $current['description'];
		} elseif ( isset( $intros[ $tab ] ) ) {
			$intro = (string) $intros[ $tab ];
		}
		?>
		<div class="wrap uc-admin uc-settings">
			<h1 class="screen-reader-text"><?php esc_html_e( 'UserCraft settings', 'usercraft-membership' ); ?></h1>

			<div class="uc-settings-shell">
				<nav class="uc-settings-sidebar" aria-label="<?php esc_attr_e( 'UserCraft settings', 'usercraft-membership' ); ?>">
					<p class="uc-settings-sidebar-title"><?php esc_html_e( 'Settings', 'usercraft-membership' ); ?></p>
					<ul class="uc-settings-nav">
						<?php foreach ( $tabs as $slug => $definition ) : ?>
							<?php
							$icon  = isset( $icons[ $slug ] ) ? (string) $icons[ $slug ] : 'dashicons-admin-generic';
							$is_on = $slug === $tab;
							?>
							<li>
								<a class="uc-settings-nav-link<?php echo $is_on ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( array( 'page' => 'usercraft-settings', 'tab' => $slug ), admin_url( 'admin.php' ) ) ); ?>"<?php echo $is_on ? ' aria-current="page"' : ''; ?>>
									<span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
									<span class="uc-settings-nav-label"><?php echo esc_html( $definition['label'] ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</nav>

				<main class="uc-settings-main">
					<header class="uc-settings-page-head">
						<h2 class="uc-settings-page-title">
							<?php echo wp_kses( Admin::logo_image(), usercraft_allowed_html() ); ?>
							<?php echo esc_html( $current['label'] ); ?>
						</h2>
						<?php if ( '' !== $intro ) : ?>
							<p class="uc-settings-page-desc"><?php echo esc_html( $intro ); ?></p>
						<?php endif; ?>
					</header>

					<?php if ( isset( $_GET['usercraft_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links. ?>
						<?php self::admin_notice( __( 'Settings saved.', 'usercraft-membership' ) ); ?>
					<?php endif; ?>

					<?php if ( isset( $_GET['usercraft_reset'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links. ?>
						<?php
						// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
						$scope = sanitize_key( wp_unslash( $_GET['usercraft_reset'] ) );
						self::admin_notice(
							'all' === $scope
								? __( 'The settings are back to their defaults.', 'usercraft-membership' )
								: __( 'The settings on this tab are back to their defaults.', 'usercraft-membership' )
						);
						?>
					<?php endif; ?>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="uc-settings-form">
						<input type="hidden" name="action" value="usercraft_save_settings" />
						<input type="hidden" name="usercraft_tab" value="<?php echo esc_attr( $tab ); ?>" />
						<?php wp_nonce_field( 'usercraft_save_settings' ); ?>

						<?php
						if ( 'pages' === $tab ) {
							$this->render_pages( $options );
						} elseif ( 'emails' === $tab ) {
							$this->render_emails( $options, $tabs['emails']['fields'] );
						} elseif ( 'appearance' === $tab ) {
							$this->render_appearance();
						} elseif ( 'access' === $tab ) {
							$this->render_access( $options );
						} elseif ( 'security' === $tab ) {
							$this->render_security( $options, $tabs['security']['fields'] );
						} else {
							$this->render_fields( $this->with_headings( $tab, $tabs[ $tab ]['fields'] ), $options, (string) $current['label'] );
						}
						?>

						<div class="uc-settings-actions">
							<p class="uc-settings-unsaved" data-uc-unsaved hidden><?php esc_html_e( 'You have unsaved changes. Save them before leaving this screen.', 'usercraft-membership' ); ?></p>
							<?php submit_button( __( 'Save changes', 'usercraft-membership' ), 'primary', 'usercraft_save_settings', false ); ?>
						</div>
					</form>

					<?php
					if ( 'pages' === $tab ) {
						$this->render_page_confirmation();
					}

					$this->render_restore( $tab, $tabs );
					?>
				</main>
			</div>
		</div>
		<?php
	}

	/**
	 * The restore buttons: one for this section, and the full reset on the
	 * General tab.
	 *
	 * A section reset only puts back the settings the tab in front of you
	 * saves, so it can be pressed without wondering what else it will take
	 * with it. The full reset belongs to one place — the first tab — rather
	 * than being repeated on every screen.
	 *
	 * @param string $tab  Current tab slug.
	 * @param array  $tabs Tabs.
	 * @return void
	 */
	private function render_restore( $tab, $tabs ) {
		// The Pages tab assigns pages rather than holding settings, so there
		// is nothing here for a restore button to put back.
		if ( 'pages' === $tab ) {
			return;
		}

		$label = isset( $tabs[ $tab ]['label'] ) ? (string) $tabs[ $tab ]['label'] : '';
		?>
		<section class="uc-settings-card uc-settings-danger">
			<header class="uc-settings-card-head">
				<h3 class="uc-settings-card-title"><?php esc_html_e( 'Restore this section', 'usercraft-membership' ); ?></h3>
				<p class="uc-settings-card-help description">
					<?php
					printf(
						/* translators: %s: label of the settings tab the button sits on. */
						esc_html__( 'Puts the settings on this tab (%s) back to the way the plugin ships. The other tabs keep the values you chose, and forms, directories, members and their data are never touched.', 'usercraft-membership' ),
						esc_html( $label )
					);
					?>
				</p>
			</header>
			<div class="uc-settings-card-body uc-settings-danger-actions">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Put the settings on this tab back to their default values? Your own choices on this tab are lost; the other tabs and the member data stay.', 'usercraft-membership' ) ); ?>');">
					<input type="hidden" name="action" value="usercraft_reset_settings" />
					<input type="hidden" name="usercraft_tab" value="<?php echo esc_attr( $tab ); ?>" />
					<input type="hidden" name="usercraft_scope" value="section" />
					<?php wp_nonce_field( 'usercraft_reset_settings' ); ?>
					<?php submit_button( __( 'Restore this section', 'usercraft-membership' ), 'secondary', 'usercraft_reset_settings', false ); ?>
				</form>
				<?php if ( 'general' === $tab ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Put every UserCraft setting back to its default value? Your own choices are lost; the pages and the member data stay.', 'usercraft-membership' ) ); ?>');">
						<input type="hidden" name="action" value="usercraft_reset_settings" />
						<input type="hidden" name="usercraft_tab" value="<?php echo esc_attr( $tab ); ?>" />
						<input type="hidden" name="usercraft_scope" value="all" />
						<?php wp_nonce_field( 'usercraft_reset_settings' ); ?>
						<?php submit_button( __( 'Restore all settings', 'usercraft-membership' ), 'secondary', 'usercraft_reset_settings_all', false ); ?>
					</form>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * Put settings back to their shipped value.
	 *
	 * The form decides the scope: `usercraft_scope=all` rewrites every option, while
	 * `usercraft_scope=section` only touches the keys the tab it was pressed on
	 * saves — so a section button never changes another tab. Either way the
	 * pages the owner assigned stay assigned, and forms, directories and
	 * members are separate posts and users that a settings reset has no
	 * business touching.
	 *
	 * @return void
	 */
	public function handle_reset() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_reset_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$tab     = isset( $_POST['usercraft_tab'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_tab'] ) ) : 'general';
		$scope   = isset( $_POST['usercraft_scope'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_scope'] ) ) : 'section';
		$tabs    = $this->tabs();
		$options = Usercraft()->options();

		$restored = 'section';

		if ( 'all' === $scope ) {
			$pages = (array) $options->get( 'pages', array() );

			$options->replace( array_merge( $options->defaults(), array( 'pages' => $pages ) ) );

			$restored = 'all';
		} elseif ( isset( $tabs[ $tab ] ) ) {
			// A tab the screen does not know has no settings to put back, so
			// it is left alone rather than being read as a full reset.
			$stored   = (array) $options->all();
			$defaults = $options->defaults();

			foreach ( $this->tab_option_keys( $tab, $tabs ) as $key ) {
				// A key the plugin ships goes back to the value it ships with;
				// one an add-on or an older release stored without a default is
				// dropped, so the code falls back to whatever it answers when
				// nothing is stored at all.
				if ( array_key_exists( $key, $defaults ) ) {
					$stored[ $key ] = $defaults[ $key ];
				} else {
					unset( $stored[ $key ] );
				}
			}

			$options->replace( $stored );

			$restored = 'section';
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'usercraft-settings', 'tab' => $tab, 'usercraft_reset' => $restored ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * The option keys one settings tab is responsible for.
	 *
	 * The rows a tab saves are also the settings its restore button puts
	 * back: the field ids, plus the order and items options a tab-list row
	 * carries beside its own id, and the keys the custom screens write
	 * (Appearance stores one `appearance` array, Access its three rules,
	 * Emails the templates beside the delivery fields).
	 *
	 * @param string $tab  Tab slug.
	 * @param array  $tabs Tabs.
	 * @return string[]
	 */
	private function tab_option_keys( $tab, $tabs ) {
		// Page assignment is not a setting, and the Pages tab has no restore
		// button; nothing outside the assigned pages is written there.
		if ( 'pages' === $tab ) {
			return array();
		}

		if ( 'appearance' === $tab ) {
			return array( 'appearance' );
		}

		if ( 'access' === $tab ) {
			return array_keys( self::sanitize_access( array() ) );
		}

		$keys   = array();
		$fields = isset( $tabs[ $tab ]['fields'] ) ? (array) $tabs[ $tab ]['fields'] : array();

		foreach ( $fields as $id => $field ) {
			$keys[] = (string) $id;

			$type = isset( $field['type'] ) ? (string) $field['type'] : '';

			if ( 'tabs' !== $type ) {
				continue;
			}

			if ( ! empty( $field['order_option'] ) ) {
				$keys[] = (string) $field['order_option'];
			}

			if ( ! empty( $field['items_option'] ) ) {
				$keys[] = (string) $field['items_option'];
			}
		}

		if ( 'emails' === $tab ) {
			$keys[] = 'emails';
		}

		return array_values( array_unique( array_filter( $keys ) ) );
	}

	/**
	 * Render a field list.
	 *
	 * @param array $fields  Field definitions.
	 * @param object $options Options service.
	 * @return void
	 */
	private function render_fields( $fields, $options, $title = '' ) {
		$open = false;
		$head = array( 'title' => (string) $title, 'help' => '' );
		$body = '';

		foreach ( $fields as $id => $field ) {
			$field = wp_parse_args(
				$field,
				array(
					'label'   => $id,
					'type'    => 'text',
					'help'    => '',
					'options' => array(),
					'default' => null,
				)
			);

			// An `order` or `tab_items` row only exists so its values are
			// sanitized: the tab rows above it carry the inputs themselves.
			if ( 'order' === $field['type'] || 'tab_items' === $field['type'] ) {
				continue;
			}

			if ( 'heading' === $field['type'] ) {
				if ( $open ) {
					$this->print_card( $head, $body );
				}

				$head = array( 'title' => (string) $field['label'], 'help' => (string) $field['help'] );
				$body = '';
				$open = true;
				continue;
			}

			if ( ! $open ) {
				$head = array( 'title' => (string) $title, 'help' => '' );
				$body = '';
				$open = true;
			}

			$body .= $this->render_field( (string) $id, $field, $options );
		}

		if ( $open ) {
			$this->print_card( $head, $body );
		}
	}

	/**
	 * Print one card of the settings form.
	 *
	 * @param array  $head Card title and help.
	 * @param string $body Field markup, escaped as it was built.
	 * @return void
	 */
	private function print_card( $head, $body ) {
		$title = isset( $head['title'] ) ? (string) $head['title'] : '';
		$help  = isset( $head['help'] ) ? (string) $head['help'] : '';

		echo '<section class="uc-settings-card">';

		if ( '' !== $title || '' !== $help ) {
			echo '<header class="uc-settings-card-head uc-settings-heading">';

			if ( '' !== $title ) {
				echo '<h3 class="uc-settings-card-title">' . esc_html( $title ) . '</h3>';
			}

			if ( '' !== $help ) {
				echo '<p class="uc-settings-card-help description">' . esc_html( $help ) . '</p>';
			}

			echo '</header>';
		}

		echo '<div class="uc-settings-card-body">' . $body . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every field is escaped in render_field().
		echo '</section>';
	}

	/**
	 * Print the tabs and descriptions of each settings screen.
	 *
	 * @return array<string,string>
	 */
	private function tab_intros() {
		// Every line is one the plugin already prints elsewhere, so the
		// heading above each group and the line under the tab title come from
		// the same translated sentence.
		$intros = array(
			'general'    => __( 'Who may join, what a new account becomes and what it can do.', 'usercraft-membership' ),
			'members'    => __( 'An account page is what every site needs. A public profile is a second screen, and it is published from the first request — this is where it is turned off, together with the button that links to it.', 'usercraft-membership' ),
			'forms'      => __( 'How large a file may be, at what size the stored copy is made and how far it is compressed. Zero in a photo or cover limit follows the profile limit above it.', 'usercraft-membership' ),
			'appearance' => __( 'Pick a preset to match UserCraft pages to your site design, then fine-tune single colors below. Leave an override empty to keep the preset value.', 'usercraft-membership' ),
			'access'     => __( 'Choose who may open the member directory page.', 'usercraft-membership' ),
			'security'   => __( 'Words a username may not contain, addresses that may not be used, and how often a password may be reset.', 'usercraft-membership' ),
			'emails'     => __( 'Where the site’s own messages go, what they are sent from, and whether they are styled.', 'usercraft-membership' ),
			'pages'      => __( 'Each UserCraft screen renders on one WordPress page. Activation creates the pages that are missing, with an English address; an existing page is never claimed or changed on its own.', 'usercraft-membership' ),
		);

		/**
		 * Filter the line each settings tab opens with.
		 *
		 * @param array $intros Tab slug => description.
		 */
		return (array) apply_filters( 'usercraft_settings_tab_intros', $intros );
	}

	/**
	 * The icon each settings tab carries in the sidebar.
	 *
	 * @return array<string,string>
	 */
	private function tab_icons() {
		$icons = array(
			'general'    => 'dashicons-admin-generic',
			'members'    => 'dashicons-groups',
			'forms'      => 'dashicons-feedback',
			'bookmarks'  => 'dashicons-star-filled',
			'appearance' => 'dashicons-admin-appearance',
			'access'     => 'dashicons-lock',
			'security'   => 'dashicons-shield',
			'emails'     => 'dashicons-email-alt',
			'pages'      => 'dashicons-admin-page',
			// Add-ons: each package brings its own settings tab, so it gets a
			// matching mark in the sidebar instead of the generic cog.
			'captcha'       => 'dashicons-shield-alt',
			'presence'      => 'dashicons-visibility',
			'publishing'    => 'dashicons-edit',
			'ratings'       => 'dashicons-star-half',
			'recipes'       => 'dashicons-book',
			'sms'           => 'dashicons-smartphone',
			'social'        => 'dashicons-groups',
			'social-links'  => 'dashicons-share',
			'verification'  => 'dashicons-yes-alt',
			'woocommerce'   => 'dashicons-cart',
			'edd'           => 'dashicons-download',
			'support'       => 'dashicons-sos',
		);

		/**
		 * Filter the icon of each settings tab.
		 *
		 * @param array $icons Tab slug => Dashicon class.
		 */
		return (array) apply_filters( 'usercraft_settings_tab_icons', $icons );
	}

	/**
	 * One field of the settings form.
	 *
	 * @param string $id      Field id.
	 * @param array  $field   Field definition.
	 * @param object $options Options service.
	 * @return string Escaped markup.
	 */
	private function render_field( $id, $field, $options ) {
		$field_default = array_key_exists( 'default', $field ) ? $field['default'] : null;
		$value         = $options->get( $id, $field_default );
		$name          = 'usercraft_options[' . $id . ']';
		$label         = (string) $field['label'];
		$help          = isset( $field['help'] ) ? (string) $field['help'] : '';
		$help_id       = '' !== $help ? 'uc-help-' . $id : '';
		$described     = '' !== $help_id ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '';
		$classes       = 'uc-field uc-field-' . sanitize_html_class( (string) $field['type'] );
		$control       = '';
		$label_html    = '';

		if ( 'html' === $field['type'] ) {
			return '<div class="uc-field uc-field-notice">' . wp_kses_post( $help ) . '</div>';
		}

		switch ( $field['type'] ) {
			case 'textarea':
				$control = sprintf(
					'<textarea class="large-text code" rows="5" id="uc-opt-%1$s" name="%2$s"%3$s>%4$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					$described,
					esc_textarea( is_scalar( $value ) ? (string) $value : '' )
				);
				break;

			case 'checkbox':
				$classes .= ' uc-field-toggle';
				$control  = sprintf(
					'<input type="hidden" name="%1$s" value="0" /><label class="uc-switch"><input type="checkbox" id="uc-opt-%2$s" name="%1$s" value="1"%3$s%4$s /><span class="uc-switch-track" aria-hidden="true"></span><span class="uc-switch-text">%5$s</span></label>',
					esc_attr( $name ),
					esc_attr( $id ),
					checked( $value, 1, false ),
					$described,
					esc_html( isset( $field['checkbox_label'] ) ? (string) $field['checkbox_label'] : __( 'Enabled', 'usercraft-membership' ) )
				);
				break;

			case 'select':
				$choices = '';

				foreach ( (array) $field['options'] as $key => $choice ) {
					$choices .= sprintf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $key ),
						selected( (string) $value, (string) $key, false ),
						esc_html( translate_user_role( (string) $choice ) )
					);
				}

				$control = sprintf(
					'<select id="uc-opt-%1$s" name="%2$s"%3$s>%4$s</select>',
					esc_attr( $id ),
					esc_attr( $name ),
					$described,
					$choices
				);
				break;

			case 'checkboxes':
				$choices = '';

				foreach ( (array) $field['options'] as $key => $choice ) {
					$choices .= sprintf(
						'<label class="uc-option-stack"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s /> %4$s</label>',
						esc_attr( $name ),
						esc_attr( $key ),
						checked( in_array( (string) $key, array_map( 'strval', (array) $value ), true ), true, false ),
						esc_html( is_array( $choice ) ? (string) ( $choice['label'] ?? $choice['native'] ?? '' ) : (string) $choice )
					);
				}

				$control = '<fieldset class="uc-checkboxes"' . $described . '>' . $choices . '</fieldset>';
				break;

			case 'color':
				$control = sprintf(
					'<input type="text" class="uc-color-field" id="uc-opt-%1$s" name="%2$s" value="%3$s"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( is_scalar( $value ) ? (string) $value : '' ),
					$described
				);
				break;

			case 'number':
				$step = isset( $field['step'] ) ? (string) $field['step'] : '';
				$min  = isset( $field['min'] ) ? (string) $field['min'] : '';
				$max  = isset( $field['max'] ) ? (string) $field['max'] : '';
				$box  = sprintf(
					'<input type="number" class="small-text uc-number" id="uc-opt-%1$s" name="%2$s" value="%3$s"%4$s%5$s%6$s%7$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( is_scalar( $value ) ? (string) $value : '' ),
					'' !== $step ? ' step="' . esc_attr( $step ) . '"' : '',
					'' !== $min ? ' min="' . esc_attr( $min ) . '"' : '',
					'' !== $max ? ' max="' . esc_attr( $max ) . '"' : '',
					$described
				);

				$control = '' === $step ? $box : '<span class="uc-stepper">'
					. '<button type="button" class="uc-stepper-button" data-uc-stepper="-1" aria-label="' . esc_attr__( 'Decrease', 'usercraft-membership' ) . '">&minus;</button>'
					. $box
					. '<button type="button" class="uc-stepper-button" data-uc-stepper="1" aria-label="' . esc_attr__( 'Increase', 'usercraft-membership' ) . '">+</button>'
					. '</span>';
				break;

			case 'email':
				$control = sprintf(
					'<input type="email" class="regular-text" id="uc-opt-%1$s" name="%2$s" value="%3$s"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( is_scalar( $value ) ? (string) $value : '' ),
					$described
				);
				break;

			case 'tabs':
				$order_option = isset( $field['order_option'] ) ? $field['order_option'] : $id . '_order';
				$order        = usercraft_tab_positions( (array) $options->get( $order_option, array() ) );
				$enabled      = array_map( 'strval', (array) $value );
				$slugs        = array_keys( (array) $field['options'] );
				$default      = array_flip( $slugs );
				$items        = isset( $field['items'] ) ? (array) $field['items'] : array();
				$items_option = isset( $field['items_option'] ) ? (string) $field['items_option'] : '';
				$shown_items  = array();

				if ( '' !== $items_option ) {
					$shown_items = (array) $options->get( $items_option, array() );
				}

				// Rows follow the saved order, and a tab that was never
				// placed keeps its own position at the end.
				usort(
					$slugs,
					function ( $a, $b ) use ( $order, $default ) {
						$oa = isset( $order[ $a ] ) ? (int) $order[ $a ] : 1000 + ( isset( $default[ $a ] ) ? $default[ $a ] : 0 );
						$ob = isset( $order[ $b ] ) ? (int) $order[ $b ] : 1000 + ( isset( $default[ $b ] ) ? $default[ $b ] : 0 );

						return $oa <=> $ob;
					}
				);

				ob_start();
				echo '<fieldset class="uc-tab-order" data-uc-tab-order="' . esc_attr( $id ) . '">';

				foreach ( $slugs as $index => $slug ) {
					$position = $index + 1;

					printf(
						'<div class="uc-tab-order-row" data-uc-tab-slug="%s"><label class="uc-tab-order-name"><input type="checkbox" name="%s[]" value="%s"%s /> %s</label><span class="uc-tab-order-position" aria-hidden="true">%d</span><span class="screen-reader-text">%s</span><span class="uc-tab-order-move"><button type="button" class="button-link uc-tab-up" aria-label="%s" data-uc-tip="%s">&#9650;</button><button type="button" class="button-link uc-tab-down" aria-label="%s" data-uc-tip="%s">&#9660;</button></span>',
						esc_attr( $slug ),
						esc_attr( $name ),
						esc_attr( $slug ),
						checked( in_array( (string) $slug, $enabled, true ), true, false ),
						esc_html( $field['options'][ $slug ] ),
						absint( $position ),
						/* translators: %d: position of the tab in the list. */
						esc_html( sprintf( __( 'Position %d', 'usercraft-membership' ), $position ) ),
						esc_attr__( 'Move up', 'usercraft-membership' ),
						esc_attr__( 'Move up', 'usercraft-membership' ),
						esc_attr__( 'Move down', 'usercraft-membership' ),
						esc_attr__( 'Move down', 'usercraft-membership' )
					);

					if ( '' !== $items_option && ! empty( $items[ $slug ] ) ) {
						$item_name = 'usercraft_options[' . $items_option . '][' . $slug . '][]';

						echo '<div class="uc-tab-items">';
						printf( '<input type="hidden" name="%s" value="" />', esc_attr( $item_name ) );

						foreach ( (array) $items[ $slug ] as $item => $item_label ) {
							$is_shown = ! array_key_exists( (string) $slug, $shown_items )
								|| in_array( (string) $item, array_map( 'strval', (array) $shown_items[ $slug ] ), true );

							printf(
								'<label class="uc-tab-item"><input type="checkbox" name="%s" value="%s"%s /> %s</label>',
								esc_attr( $item_name ),
								esc_attr( $item ),
								checked( $is_shown, true, false ),
								esc_html( (string) $item_label )
							);
						}

						echo '</div>';
					}

					echo '</div>';
				}

				echo '</fieldset>';
				$control = (string) ob_get_clean();
				break;

			default:
				$control = sprintf(
					'<input type="text" class="regular-text" id="uc-opt-%1$s" name="%2$s" value="%3$s"%4$s />',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( is_scalar( $value ) ? (string) $value : '' ),
					$described
				);
				break;
		}

		if ( 'checkbox' === $field['type'] ) {
			$label_html = '<span class="uc-field-name" id="uc-label-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</span>';
		} else {
			$label_html = '<label class="uc-field-name" for="uc-opt-' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		}

		$help_html = '' !== $help
			? '<p class="description uc-field-help" id="' . esc_attr( $help_id ) . '">' . esc_html( $help ) . '</p>'
			: '';

		return '<div class="' . esc_attr( $classes ) . '" id="uc-field-' . esc_attr( $id ) . '">'
			. '<div class="uc-field-text">' . $label_html . $help_html . '</div>'
			. '<div class="uc-field-control">' . $control . '</div>'
			. '</div>';
	}

	/**
	 * Create the page for one screen and queue what happened.
	 *
	 * @param string $key Page key.
	 * @return void
	 */
	private function create_one_page( $key ) {
		$out = Usercraft()->pages()->create_one( $key );

		foreach ( $out['notices'] as $notice ) {
			self::queue_notice( $notice['message'], $notice['type'] );
		}
	}

	/**
	 * Store a page choice, adding the shortcode to the page when needed.
	 *
	 * A page that carries another plugin's form is not changed without an
	 * explicit confirmation: the decision is queued here and asked on the same
	 * screen, under the table.
	 *
	 * @param string $key      Page key.
	 * @param int    $page_id  Page id.
	 * @param string $decision What to do with another plugin's form: replace,
	 *                         append, cancel, or empty to ask first.
	 * @return bool True when the choice was stored.
	 */
	private function assign_page( $key, $page_id, $decision = '' ) {
		$pages   = Usercraft()->pages();
		$plan    = $pages->assignment_plan( $key, $page_id );
		$confirm = 'confirm' === $plan['action'];

		// Another plugin's form sits on the chosen page: nothing happens until
		// the owner has said what should become of it.
		if ( $confirm ) {
			if ( 'cancel' === $decision ) {
				self::queue_notice(
					sprintf(
						/* translators: %s: page title. */
						__( 'Nothing was changed: “%s” kept its content and was not assigned.', 'usercraft-membership' ),
						esc_html( $plan['title'] )
					)
				);

				delete_transient( 'usercraft_pending_page' );

				return false;
			}

			// Replacing edits the page itself, so it happens before the choice
			// is stored: a page that could not be changed is not claimed.
			if ( 'replace' === $decision && ! $pages->replace_foreign_content( $key, $plan['page'] ) ) {
				self::queue_notice( __( 'The other plugin’s shortcode could not be found in the page content, so nothing was replaced.', 'usercraft-membership' ), 'error' );
				return false;
			}

			// No answer yet (a request without the row's buttons): ask on the
			// screen itself, under the table.
			if ( ! in_array( $decision, array( 'replace', 'append' ), true ) ) {
				set_transient(
					'usercraft_pending_page',
					array(
						'user' => get_current_user_id(),
						'key'  => (string) $key,
						'page' => (int) $plan['page']->ID,
						'time' => time(),
					),
					15 * MINUTE_IN_SECONDS
				);

				return false;
			}
		}

		$result = $pages->assign( $key, $page_id );

		if ( is_wp_error( $result ) ) {
			self::queue_notice( $result->get_error_message(), 'error' );
			return false;
		}

		$post = $pages->post( $key );

		if ( ! $post ) {
			return true;
		}

		$shortcode = '<code>' . esc_html( (string) $pages->definition( $key )['shortcode'] ) . '</code>';

		if ( $confirm ) {
			$plugins = array();

			foreach ( $plan['foreign'] as $conflict ) {
				$plugins[] = sprintf( '%1$s (%2$s)', $conflict['plugin'], $conflict['shortcode'] );
			}

			delete_transient( 'usercraft_pending_page' );

			if ( 'replace' === $decision ) {
				self::queue_notice(
					sprintf(
						/* translators: 1: page title, 2: plugins and shortcodes, 3: Usercraft shortcode. */
						__( 'The form on “%1$s” (%2$s) was replaced with %3$s. The previous content was saved, so it can be restored from this screen.', 'usercraft-membership' ),
						esc_html( get_the_title( $post ) ),
						esc_html( implode( ', ', $plugins ) ),
						$shortcode
					)
				);

				return true;
			}

			if ( ! $pages->embed_shortcode( $key, $post ) ) {
				self::queue_notice(
					sprintf(
						/* translators: 1: page title, 2: shortcode. */
						__( '“%1$s” was chosen, but the form could not be added to it. Add %2$s to the page by hand.', 'usercraft-membership' ),
						esc_html( get_the_title( $post ) ),
						$shortcode
					),
					'error'
				);

				return false;
			}

			self::queue_notice(
				sprintf(
					/* translators: 1: Usercraft screen name, 2: page title, 3: plugins and shortcodes. */
					__( 'The %1$s form was added to “%2$s”, next to the existing form (%3$s). Both now show on that page.', 'usercraft-membership' ),
					esc_html( $pages->label( $key ) ),
					esc_html( get_the_title( $post ) ),
					esc_html( implode( ', ', $plugins ) )
				)
			);

			return true;
		}

		if ( 'embed' === $plan['action'] ) {
			if ( $pages->embed_shortcode( $key, $post ) ) {
				self::queue_notice(
					sprintf(
						/* translators: 1: Usercraft screen name, 2: page title, 3: shortcode. */
						__( 'The %1$s form was added to “%2$s” automatically. %3$s is now on that page.', 'usercraft-membership' ),
						$pages->label( $key ),
						get_the_title( $post ),
						$shortcode
					)
				);
			} else {
				self::queue_notice(
					sprintf(
						/* translators: 1: page title, 2: shortcode. */
						__( '“%1$s” was chosen, but the form could not be added to it. Add %2$s to the page by hand.', 'usercraft-membership' ),
						get_the_title( $post ),
						$shortcode
					),
					'error'
				);
			}
		}

		foreach ( $pages->assignment_warnings( $key, $post ) as $warning ) {
			self::queue_notice( $warning, 'warning' );
		}

		return true;
	}

	/**
	 * Put back the content stored before a confirmed replacement.
	 *
	 * @param string $key Page key.
	 * @return void
	 */
	private function restore_page( $key ) {
		$pages = Usercraft()->pages();
		$post  = $pages->post( $key );

		if ( ! $post ) {
			self::queue_notice( __( 'That page does not exist any more.', 'usercraft-membership' ), 'error' );
			return;
		}

		if ( ! $pages->restore_content( $post ) ) {
			self::queue_notice( __( 'There is no saved content to restore for that page.', 'usercraft-membership' ), 'error' );
			return;
		}

		self::queue_notice(
			sprintf(
				/* translators: %s: page title. */
				__( 'The content of “%s” was restored to the copy saved before the replacement.', 'usercraft-membership' ),
				get_the_title( $post )
			)
		);
	}

	/**
	 * Render the pages tab.
	 *
	 * @param object $options Options service.
	 * @return void
	 */
	private function render_pages( $options ) {
		$pages_service = Usercraft()->pages();

		self::print_queued_notices();

		$created = get_transient( 'usercraft_pages_created' );

		if ( is_array( $created ) ) {
			delete_transient( 'usercraft_pages_created' );

			$count = count( (array) $created['created'] );

			if ( $count ) {
				self::admin_notice(
					sprintf(
						/* translators: %s: number of pages. */
						_n( '%s UserCraft page was created automatically, with its form already on it.', '%s UserCraft pages were created automatically, with their forms already on them.', $count, 'usercraft-membership' ),
						number_format_i18n( $count )
					)
				);
			}

			if ( ! empty( $created['review'] ) ) {
				self::admin_notice( __( 'Some screens already had a page at their address. Those pages were left exactly as they were: choose each one below and UserCraft adds its form to it.', 'usercraft-membership' ), 'warning' );
			}
		}
		?>
		<?php
		$usercraft_pending = $pages_service->pending_migration();

		if ( $usercraft_pending && ! empty( Usercraft()->admin ) ) :
			?>
			<div class="notice notice-warning uc-page-migration-notice inline">
				<?php Usercraft()->admin->migration_prompt( $usercraft_pending, 'pages' ); ?>
			</div>
		<?php endif; ?>
		<p class="description">
			<?php esc_html_e( 'Each UserCraft screen renders on one WordPress page. Activation creates the pages that are missing, with an English address; an existing page is never claimed or changed on its own.', 'usercraft-membership' ); ?>
		</p>
		<p class="description">
			<?php esc_html_e( 'Choose an existing page and its form is added automatically; a page made with your theme builder works too, as long as it ends up containing the shortcode. Each option names the plugin that made the page. If the page already contains a form from another plugin, UserCraft warns under that row as soon as the page is chosen — saving waits until the page has been checked.', 'usercraft-membership' ); ?>
		</p>
		<p class="description">
			<?php esc_html_e( 'The Pages list labels each page with its UserCraft screen name, for example “UserCraft: Login”.', 'usercraft-membership' ); ?>
		</p>

		<?php if ( $pages_service->missing_core() ) : ?>
			<?php
			self::admin_notice(
				sprintf(
					/* translators: %s: list of Usercraft screen names. */
					__( 'These required screens still have no page: %s. Choose a page below or create one.', 'usercraft-membership' ),
					esc_html( implode( ', ', array_map( array( $pages_service, 'label' ), $pages_service->missing_core() ) ) )
				),
				'warning'
			);
			?>
		<?php endif; ?>

		<table class="form-table uc-pages-table" role="presentation"><tbody>
		<?php foreach ( $pages_service->rows() as $row ) : ?>
			<tr data-uc-page-row="<?php echo esc_attr( $row['key'] ); ?>" data-uc-page-needs="<?php echo esc_attr( $row['needs'] ); ?>" data-uc-page-stored="<?php echo esc_attr( (string) $row['page_id'] ); ?>">
				<th scope="row">
					<label for="uc-page-<?php echo esc_attr( $row['key'] ); ?>"><?php echo esc_html( $row['label'] ); ?></label>
					<?php if ( $row['shortcode'] ) : ?>
						<br /><code class="uc-code"><?php echo esc_html( $row['shortcode'] ); ?></code>
					<?php endif; ?>
				</th>
				<td>
					<?php
					// A page dropdown is form markup: it is escaped against the
					// elements a <select> is allowed to contain rather than trusted
					// wholesale.
					echo wp_kses(
						$pages_service->page_dropdown( $row['key'], $row['page_id'] ),
						array(
							'select' => array(
								'name'     => true,
								'id'       => true,
								'class'    => true,
								'disabled' => true,
							),
							'option' => array(
								'value'    => true,
								'selected' => true,
								'class'    => true,
								'disabled' => true,
							),
							'optgroup' => array(
								'label'    => true,
								'disabled' => true,
							),
							'span' => array( 'class' => true ),
						)
					);
					?>
					<?php if ( Pages::STATUS_CREATED !== $row['status'] ) : ?>
						<span class="uc-badge uc-badge-version"><?php echo esc_html( $row['status_text'] ); ?></span>
					<?php endif; ?>

					<?php if ( $row['permalink'] ) : ?>
						<a href="<?php echo esc_url( $row['permalink'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'usercraft-membership' ); ?></a>
						&nbsp;
						<a href="<?php echo esc_url( (string) get_edit_post_link( $row['page_id'] ) ); ?>"><?php esc_html_e( 'Edit page', 'usercraft-membership' ); ?></a>
					<?php endif; ?>

					<?php if ( ! $row['page_id'] ) : ?>
						<button type="submit" class="button" name="usercraft_create_page" value="<?php echo esc_attr( $row['key'] ); ?>">
							<?php esc_html_e( 'Create a page automatically', 'usercraft-membership' ); ?>
						</button>
					<?php endif; ?>

					<?php if ( Pages::STATUS_REVIEW === $row['status'] && $row['suggestion'] ) : ?>
						<?php $by_slug = $pages_service->page_with_slug( $row['slug'] ); ?>
						<p class="uc-setup-hint description">
							<?php
							if ( $by_slug && (int) $by_slug === (int) $row['suggestion'] ) {
								printf(
									/* translators: 1: page slug, 2: page title. */
									esc_html__( 'A page already exists at “/%1$s/”: “%2$s”. It was not changed. Choose it in the list above and UserCraft adds this screen’s form to it automatically.', 'usercraft-membership' ),
									esc_html( $row['slug'] ),
									esc_html( (string) get_the_title( $row['suggestion'] ) )
								);
							} else {
								printf(
									/* translators: %s: page title. */
									esc_html__( '“%s” already looks like this screen. It was not changed — choose it in the list above and the form is added to it automatically.', 'usercraft-membership' ),
									esc_html( (string) get_the_title( $row['suggestion'] ) )
								);
							}
							?>
						</p>
					<?php endif; ?>

					<?php if ( $row['page_id'] && ! $pages_service->has_shortcode( $row['page_id'], $row['key'] ) ) : ?>
						<p class="uc-setup-warning description">
							<?php
							printf(
								/* translators: 1: page title, 2: shortcode. */
								esc_html__( '“%1$s” does not contain %2$s yet. Save this screen to add it automatically, or add the shortcode to the page by hand.', 'usercraft-membership' ),
								esc_html( $row['page_title'] ),
								'<code>' . esc_html( $row['shortcode'] ) . '</code>'
							);
							?>
						</p>
					<?php endif; ?>

					<?php if ( $row['warnings'] ) : ?>
						<?php foreach ( $row['warnings'] as $warning ) : ?>
							<p class="uc-setup-warning description"><?php echo esc_html( $warning ); ?></p>
						<?php endforeach; ?>
					<?php endif; ?>

					<?php if ( Pages::STATUS_MISSING === $row['status'] ) : ?>
						<p class="uc-setup-warning description"><?php esc_html_e( 'The page that was chosen here no longer exists. Pick another page or create one.', 'usercraft-membership' ); ?></p>
					<?php endif; ?>

					<?php if ( $row['page_id'] && get_post_meta( $row['page_id'], Pages::BACKUP_META, true ) ) : ?>
						<button type="submit" class="button-link" name="usercraft_restore_page" value="<?php echo esc_attr( $row['key'] ); ?>">
							<?php esc_html_e( 'Undo: restore the content saved before the form was replaced', 'usercraft-membership' ); ?>
						</button>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody></table>
		<?php
	}

	/**
	 * Ask for confirmation before replacing another plugin's form.
	 *
	 * Rendered outside the settings form: an HTML form may not contain another
	 * one. Only the person who made the choice sees it.
	 *
	 * @return void
	 */
	private function render_page_confirmation() {
		$pending = get_transient( 'usercraft_pending_page' );

		if ( ! is_array( $pending ) || empty( $pending['key'] ) || get_current_user_id() !== (int) $pending['user'] ) {
			return;
		}

		$pages = Usercraft()->pages();
		$post  = get_post( (int) $pending['page'] );

		if ( ! $post ) {
			delete_transient( 'usercraft_pending_page' );
			return;
		}

		$conflicts = $pages->foreign_conflicts( $post );
		$plugins   = array();

		foreach ( $conflicts as $conflict ) {
			$plugins[] = sprintf( '%1$s (%2$s)', $conflict['plugin'], $conflict['shortcode'] );
		}

		$definition = $pages->definition( $pending['key'] );
		?>
		<div class="card uc-page-confirm">
			<h2><?php esc_html_e( 'Replace the existing form?', 'usercraft-membership' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: 1: Usercraft screen name, 2: page title, 3: plugin names and shortcodes. */
					esc_html__( 'You chose “%2$s” for %1$s. That page already contains a form from another plugin: %3$s.', 'usercraft-membership' ),
					esc_html( $pages->label( $pending['key'] ) ),
					esc_html( get_the_title( $post ) ),
					esc_html( implode( ', ', $plugins ) )
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: 1: page title, 2: shortcode, 3: plugin names and shortcodes. */
					esc_html__( 'Are you sure you want UserCraft to replace the existing form on “%1$s” with %2$s? The other plugin’s form (%3$s) will no longer be shown there. The current content is saved first, so this can be undone.', 'usercraft-membership' ),
					esc_html( get_the_title( $post ) ),
					'<code>' . esc_html( (string) $definition['shortcode'] ) . '</code>',
					esc_html( implode( ', ', $plugins ) )
				);
				?>
			</p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="usercraft_page_decision" />
				<input type="hidden" name="usercraft_page_key" value="<?php echo esc_attr( $pending['key'] ); ?>" />
				<input type="hidden" name="usercraft_page_id" value="<?php echo esc_attr( (string) $pending['page'] ); ?>" />
				<?php wp_nonce_field( 'usercraft_page_decision' ); ?>
				<p>
					<button type="submit" class="button button-primary" name="usercraft_page_decision" value="replace">
						<?php esc_html_e( 'Yes, replace the existing form', 'usercraft-membership' ); ?>
					</button>
					<button type="submit" class="button" name="usercraft_page_decision" value="cancel">
						<?php esc_html_e( 'Cancel — leave the page unchanged', 'usercraft-membership' ); ?>
					</button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Render the appearance tab.
	 *
	 * @return void
	 */
	private function render_appearance() {
		$themes      = Usercraft()->themes();
		$settings    = $themes->settings();
		$presets     = $themes->presets();
		$colors      = $themes->colors();
		$dark_colors = $themes->dark_colors();
		$mode        = $themes->dark_mode();
		// The preset palette (no overrides) drives the picker's default swatch.
		$defaults = $themes->base_colors();

		// The shipped palette, used for the Neutral profile: its preset carries
		// no colours of its own because the stylesheet already declares them.
		$shipped      = array(
			'primary' => '#2f6fed',
			'accent'  => '#12b886',
			'text'    => '#16181d',
			'bg'      => '#ffffff',
			'soft'    => '#f5f7fa',
			'border'  => '#dfe3ea',
		);
		$shipped_dark = array(
			'primary' => '#598cf1',
			'accent'  => '#12b886',
			'text'    => '#e9ecf1',
			'bg'      => '#15171c',
			'soft'    => '#1b1e24',
			'border'  => '#2b2f38',
		);

		// Both palettes of every preset, handed to the screen as data: choosing
		// a profile repaints the preview — and the color rows under it — at
		// once, without a request and before anything is saved. A profile with
		// no night palette of its own keeps the shipped dark surfaces and
		// carries its light primary and accent into them, which is what the
		// stylesheet does with the preset once it is saved.
		$palettes = array();
		foreach ( $presets as $slug => $preset ) {
			$light = array_merge( $shipped, ! empty( $preset['colors'] ) ? (array) $preset['colors'] : array() );
			$night = array_merge(
				$shipped_dark,
				array(
					'primary' => $light['primary'],
					'accent'  => $light['accent'],
				),
				! empty( $preset['dark'] ) ? (array) $preset['dark'] : array()
			);

			$palettes[ $slug ] = array( 'light' => $light, 'dark' => $night );
		}
		?>
		<div class="uc-appearance-live" data-uc-presets="<?php echo esc_attr( (string) wp_json_encode( $palettes ) ); ?>">
			<h3 class="uc-appearance-live-title"><?php esc_html_e( 'Preview', 'usercraft-membership' ); ?></h3>

			<div class="uc-appearance-previews">
				<?php if ( 'dark' !== $mode ) : ?>
					<div class="uc-theme-preview" data-uc-theme-preview="light" style="--uc-preview-primary: <?php echo esc_attr( $colors['primary'] ); ?>; --uc-preview-accent: <?php echo esc_attr( $colors['accent'] ); ?>; --uc-preview-bg: <?php echo esc_attr( $colors['bg'] ); ?>; --uc-preview-text: <?php echo esc_attr( $colors['text'] ); ?>; --uc-preview-border: <?php echo esc_attr( $colors['border'] ); ?>; --uc-preview-soft: <?php echo esc_attr( $colors['soft'] ); ?>;">
						<span class="uc-theme-swatch" style="background: <?php echo esc_attr( $colors['primary'] ); ?>"></span>
						<span class="uc-theme-swatch" style="background: <?php echo esc_attr( $colors['accent'] ); ?>"></span>
						<span class="uc-theme-swatch" style="background: <?php echo esc_attr( $colors['soft'] ); ?>"></span>
						<span class="uc-theme-sample"><?php esc_html_e( 'A member card looks like this.', 'usercraft-membership' ); ?></span>

						<span class="uc-preview-card" aria-hidden="true">
							<span class="uc-preview-avatar"></span>
							<span class="uc-preview-lines"><i></i><i></i></span>
							<span class="uc-preview-actions"><i class="uc-preview-btn is-primary"></i><i class="uc-preview-btn"></i></span>
						</span>
					</div>
				<?php endif; ?>
				<div class="uc-theme-preview is-dark" data-uc-theme-preview="dark" style="--uc-preview-primary: <?php echo esc_attr( $dark_colors['primary'] ); ?>; --uc-preview-accent: <?php echo esc_attr( $dark_colors['accent'] ); ?>; --uc-preview-bg: <?php echo esc_attr( $dark_colors['bg'] ); ?>; --uc-preview-text: <?php echo esc_attr( $dark_colors['text'] ); ?>; --uc-preview-border: <?php echo esc_attr( $dark_colors['border'] ); ?>; --uc-preview-soft: <?php echo esc_attr( $dark_colors['soft'] ); ?>;">
					<span class="uc-theme-swatch" style="background: <?php echo esc_attr( $dark_colors['primary'] ); ?>"></span>
					<span class="uc-theme-swatch" style="background: <?php echo esc_attr( $dark_colors['accent'] ); ?>"></span>
					<span class="uc-theme-swatch" style="background: <?php echo esc_attr( $dark_colors['soft'] ); ?>"></span>
					<span class="uc-theme-sample">
						<?php
						if ( 'dark' === $mode ) {
							esc_html_e( 'Dark mode is in force for every visitor.', 'usercraft-membership' );
						} elseif ( 'light' === $mode ) {
							esc_html_e( 'Dark mode is off. These dark colors are kept, but nothing shows them.', 'usercraft-membership' );
						} else {
							esc_html_e( 'Dark mode, when the device prefers it.', 'usercraft-membership' );
						}
						?>
					</span>

					<span class="uc-preview-card" aria-hidden="true">
						<span class="uc-preview-avatar"></span>
						<span class="uc-preview-lines"><i></i><i></i></span>
						<span class="uc-preview-actions"><i class="uc-preview-btn is-primary"></i><i class="uc-preview-btn"></i></span>
					</span>
				</div>
			</div>
		</div>

		<p class="description">
			<?php esc_html_e( 'Pick a preset to match UserCraft pages to your site design, then fine-tune single colors below. Leave an override empty to keep the preset value.', 'usercraft-membership' ); ?>
		</p>

		<?php if ( $themes->inherits_theme() ) : ?>
			<?php
			$palette = $themes->theme_palette();
			$found   = array_filter( array( isset( $palette['__bg'] ) ? $palette['__bg'] : '', isset( $palette['__text'] ) ? $palette['__text'] : '' ) );
			?>
			<div class="notice notice-info inline">
				<p>
					<?php if ( count( $found ) === 2 ) : ?>
						<?php
						printf(
							/* translators: 1: theme background colour, 2: theme text colour. */
							esc_html__( 'UserCraft is inheriting colors from the active theme (background %1$s, text %2$s). The preset is not used while this is on, but any single color set below still overrides the theme.', 'usercraft-membership' ),
							'<code>' . esc_html( $found[0] ) . '</code>',
							'<code>' . esc_html( $found[1] ) . '</code>'
						);
						?>
					<?php else : ?>
						<?php esc_html_e( 'The active theme publishes no color palette UserCraft can read, so its own palette still supplies the colors. Any single color set below still overrides the palette.', 'usercraft-membership' ); ?>
					<?php endif; ?>
				</p>
			</div>
		<?php endif; ?>

		<table class="form-table" role="presentation"><tbody>
			<tr class="uc-appearance-profiles">
				<th scope="row"><?php esc_html_e( 'Theme preset', 'usercraft-membership' ); ?></th>
				<td>
					<fieldset class="uc-profile-picker">
						<legend class="screen-reader-text"><?php esc_html_e( 'Theme preset', 'usercraft-membership' ); ?></legend>
						<?php
						foreach ( $presets as $slug => $preset ) :
							$light = $palettes[ $slug ]['light'];
							$night = $palettes[ $slug ]['dark'];
							?>
							<label class="uc-profile-option">
								<input type="radio" class="screen-reader-text" name="usercraft_appearance[preset]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( $settings['preset'], $slug ); ?> />
								<span class="uc-profile-chip">
									<span class="uc-profile-swatch" aria-hidden="true">
										<span class="uc-profile-swatch-light" style="background: <?php echo esc_attr( $light['primary'] ); ?>"></span>
										<span class="uc-profile-swatch-dark" style="background: <?php echo esc_attr( $night['bg'] ); ?>"></span>
									</span>
									<span class="uc-profile-text">
										<span class="uc-profile-name"><?php echo esc_html( $preset['label'] ); ?></span>
										<span class="uc-profile-dots" aria-hidden="true">
											<i style="background: <?php echo esc_attr( $light['primary'] ); ?>"></i>
											<i style="background: <?php echo esc_attr( $light['accent'] ); ?>"></i>
											<i style="background: <?php echo esc_attr( $light['soft'] ); ?>"></i>
											<i style="background: <?php echo esc_attr( $night['primary'] ); ?>"></i>
										</span>
									</span>
								</span>
							</label>
						<?php endforeach; ?>
					</fieldset>

					<p class="description">
						<button type="button" class="button uc-appearance-reset" data-uc-appearance-reset>
							<?php esc_html_e( 'Reset', 'usercraft-membership' ); ?>
						</button>
					</p>
				</td>
			</tr>
			<?php foreach ( $themes->custom_fields() as $id => $field ) : ?>
				<?php if ( 'dark_mode' === $id ) : ?>
					<tr class="uc-appearance-section">
						<th colspan="2">
							<h3 class="uc-section-title"><?php esc_html_e( 'Dark mode', 'usercraft-membership' ); ?></h3>
						</th>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><label for="uc-appearance-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
					<td>
						<?php if ( 'color' === $field['type'] ) : ?>
							<?php
							// A dark row names the same part of the light palette with a
							// `dark_` prefix, so its swatch shows the dark palette and a light
							// row shows the light one — never the other way round.
							$is_dark   = 0 === strpos( $id, 'dark_' );
							$color_key = $is_dark ? substr( $id, 5 ) : $id;
							$palette   = $is_dark ? $dark_colors : $colors;

							// The visible color picker always shows the effective colour
							// (palette + any override) so the swatch is never empty, while the
							// hidden field carries the actual override that gets saved. An
							// empty override keeps following the palette.
							$override  = isset( $settings[ $id ] ) ? (string) $settings[ $id ] : '';
							$effective = '' !== $override ? $override : ( isset( $palette[ $color_key ] ) ? (string) $palette[ $color_key ] : '' );
							$fallback  = $is_dark
								? $effective
								: ( isset( $defaults[ $color_key ] ) ? (string) $defaults[ $color_key ] : '' );
							?>
						<input type="text" class="uc-color-field" id="uc-appearance-<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $effective ); ?>" data-default-color="<?php echo esc_attr( $fallback ); ?>" data-uc-color-target="uc-appearance-value-<?php echo esc_attr( $id ); ?>" />
						<input type="hidden" id="uc-appearance-value-<?php echo esc_attr( $id ); ?>" name="usercraft_appearance[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $override ); ?>" />
						<span class="uc-color-preview" data-uc-color-preview="uc-appearance-<?php echo esc_attr( $id ); ?>">
							<span class="uc-color-chip" data-uc-color-chip aria-hidden="true" style="background-color: <?php echo esc_attr( $effective ); ?>"></span>
							<code class="uc-code" data-uc-color-code><?php echo esc_html( $effective ); ?></code>
						</span>
						<?php elseif ( 'textarea' === $field['type'] ) : ?>
							<textarea class="large-text code" rows="10" id="uc-appearance-<?php echo esc_attr( $id ); ?>" name="usercraft_appearance[<?php echo esc_attr( $id ); ?>]"><?php echo esc_textarea( isset( $settings[ $id ] ) ? (string) $settings[ $id ] : '' ); ?></textarea>
						<?php elseif ( 'select' === $field['type'] ) : ?>
							<select id="uc-appearance-<?php echo esc_attr( $id ); ?>" name="usercraft_appearance[<?php echo esc_attr( $id ); ?>]">
								<?php foreach ( $field['options'] as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>"<?php selected( isset( $settings[ $id ] ) ? $settings[ $id ] : '', $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						<?php else : ?>
							<input type="text" class="regular-text" id="uc-appearance-<?php echo esc_attr( $id ); ?>" name="usercraft_appearance[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $settings[ $id ] ); ?>" />
						<?php endif; ?>
						<?php if ( ! empty( $field['applies'] ) ) : ?>
							<p class="description uc-applies"><?php echo esc_html( sprintf( /* translators: %s: list of interface parts. */ __( 'Used for: %s.', 'usercraft-membership' ), $field['applies'] ) ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $field['help'] ) ) : ?>
							<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody></table>
		<?php
	}

	/**
	 * Render the access tab.
	 *
	 * @param object $options Options service.
	 * @return void
	 */
	private function render_access( $options ) {
		$mode       = (string) $options->get( 'directory_visibility', 'everyone' );
		$roles      = array_map( 'strval', (array) $options->get( 'directory_visibility_roles', array() ) );
		$audiences  = Usercraft()->access()->audiences();
		$roles_list = Usercraft()->roles()->selectable_roles();
		$fields     = $this->visibility_fields();
		$visibility = (array) $options->get( 'field_visibility', array() );
		$modes      = Usercraft()->access()->modes();

		$roles_list['administrator'] = __( 'Administrators', 'usercraft-membership' );
		?>
		<h2><?php esc_html_e( 'Members directory', 'usercraft-membership' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Choose who may open the member directory page.', 'usercraft-membership' ); ?></p>
		<table class="form-table" role="presentation"><tbody>
			<tr>
				<th scope="row"><label for="uc-directory-visibility"><?php esc_html_e( 'Who can view the directory', 'usercraft-membership' ); ?></label></th>
				<td>
					<select id="uc-directory-visibility" name="usercraft_directory_visibility" class="uc-directory-visibility">
						<?php foreach ( $modes as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $mode, $slug ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr class="uc-directory-roles-row">
				<th scope="row"><?php esc_html_e( 'Roles allowed', 'usercraft-membership' ); ?></th>
				<td>
					<fieldset class="uc-directory-roles">
						<?php foreach ( $roles_list as $slug => $label ) : ?>
							<label class="uc-option-stack"><input type="checkbox" name="usercraft_directory_roles[]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( in_array( (string) $slug, $roles, true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
		</tbody></table>

		<h2><?php esc_html_e( 'What each member may see', 'usercraft-membership' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'For every profile field choose the audience that is allowed to see it. Leave everything unchecked to keep the field’s own public setting.', 'usercraft-membership' ); ?>
		</p>
		<table class="widefat striped uc-visibility-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Field', 'usercraft-membership' ); ?></th>
					<?php foreach ( $audiences as $slug => $label ) : ?>
						<th><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $fields as $field_id => $label ) : ?>
					<?php $rule = isset( $visibility[ $field_id ] ) ? array_map( 'strval', (array) $visibility[ $field_id ] ) : array(); ?>
					<tr>
						<td><strong><?php echo esc_html( $label ); ?></strong><br /><code class="uc-code"><?php echo esc_html( $field_id ); ?></code></td>
						<?php foreach ( $audiences as $slug => $audience_label ) : ?>
							<td><input type="checkbox" name="usercraft_field_visibility[<?php echo esc_attr( $field_id ); ?>][]" value="<?php echo esc_attr( $slug ); ?>"<?php checked( in_array( (string) $slug, $rule, true ) ); ?> /></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<h2><?php esc_html_e( 'Navigation menus', 'usercraft-membership' ); ?></h2>
		<p class="description">
			<?php
			printf(
				/* translators: %s: link to the WordPress menus screen. */
				esc_html__( 'Every menu item can carry a rule of its own: signed-in members, signed-out visitors, or the members of chosen roles. Set it on the menu item itself, on %s.', 'usercraft-membership' ),
				'<a href="' . esc_url( admin_url( 'nav-menus.php' ) ) . '">' . esc_html__( 'Appearance → Menus', 'usercraft-membership' ) . '</a>'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Fields a member card can show.
	 *
	 * @return array<string,string> field id => label.
	 */
	private function card_field_options() {
		$out = array();

		foreach ( Usercraft()->builtin()->fields() as $id => $field ) {
			if ( empty( $field['public'] ) || 'description' === $id ) {
				continue;
			}
			if ( in_array( $field['type'], array( 'heading', 'divider', 'html', 'hidden', 'image', 'file', 'password', 'social' ), true ) ) {
				continue;
			}               $out[ $id ] = $field['label'];
		}

		// The average is not a profile field, but it is one of the lines a
		// card may carry, so it is offered with the rest of them and is
		// switched on and off the same way.
		$out['rating'] = __( 'Average rating', 'usercraft-membership' );

		/**
		 * Filter the fields offered for member cards.
		 *
		 * @param array $out Field id => label.
		 */
		return apply_filters( 'usercraft_member_card_fields', $out );
	}

	/**
	 * Public profile fields offered in the access settings.
	 *
	 * @return array<string,string> field id => label.
	 */
	private function visibility_fields() {
		$out = array();
		foreach ( Usercraft()->builtin()->fields() as $id => $field ) {
			if ( empty( $field['public'] ) ) {
				continue;
			}
			if ( in_array( $field['type'], array( 'heading', 'divider', 'html', 'hidden', 'image', 'file' ), true ) ) {
				continue;
			}
			$out[ $id ] = $field['label'];
		}

		/**
		 * Filter the fields listed in the access settings.
		 *
		 * @param array $out Field id => label.
		 */
		return apply_filters( 'usercraft_visibility_fields', $out );
	}

	/**
	 * Render the security tab: the rules, then who is locked out right now.
	 *
	 * @param object $options Options service.
	 * @param array  $fields  Field definitions of the tab.
	 * @return void
	 */
	private function render_security( $options, $fields ) {
		echo '<h2>' . esc_html__( 'Joining and signing in', 'usercraft-membership' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Words a username may not contain, addresses that may not be used, and how often a password may be reset.', 'usercraft-membership' ) . '</p>';

		$this->render_fields( $this->with_headings( 'security', $fields ), $options );

		$lockouts = Usercraft()->auth()->lockouts();
		$window   = max( 60, (int) $options->get( 'login_lockout', 900 ) );
		$limit    = (int) $options->get( 'login_attempts', 5 );

		echo '<h2>' . esc_html__( 'Locked out right now', 'usercraft-membership' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'A client is listed here once it has failed to sign in too often. The lock lifts on its own when its time runs out; “Unlock” lets it try again now.', 'usercraft-membership' ) . '</p>';

		if ( ! $lockouts ) {
			echo '<p>' . esc_html__( 'No client is locked out.', 'usercraft-membership' ) . '</p>';
			return;
		}

		$unlock_base = wp_nonce_url( admin_url( 'admin-post.php?action=usercraft_unlock_login' ), 'usercraft_unlock_login' );
		?>
		<table class="widefat striped uc-lockout-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Username tried', 'usercraft-membership' ); ?></th>
					<th><?php esc_html_e( 'Address', 'usercraft-membership' ); ?></th>
					<th><?php esc_html_e( 'Failed attempts', 'usercraft-membership' ); ?></th>
					<th><?php esc_html_e( 'Locked for', 'usercraft-membership' ); ?></th>
					<th><?php esc_html_e( 'Action', 'usercraft-membership' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $lockouts as $key => $row ) : ?>
					<?php
					$remaining = max( 0, (int) $row['time'] + $window - time() );
					$locked    = $limit > 0 && (int) $row['count'] >= $limit;
					?>
					<tr>
						<td><code class="uc-code"><?php echo esc_html( ! empty( $row['login'] ) ? $row['login'] : '—' ); ?></code></td>
						<td><code class="uc-code"><?php echo esc_html( isset( $row['ip'] ) ? $row['ip'] : '' ); ?></code></td>
						<td><?php echo esc_html( number_format_i18n( (int) $row['count'] ) ); ?></td>
						<td><?php echo esc_html( $locked ? sprintf( /* translators: %s: time left. */ __( '%s left', 'usercraft-membership' ), human_time_diff( time(), (int) $row['time'] + $window ) ) : __( 'not locked', 'usercraft-membership' ) ); ?></td>
						<td>
							<a class="button button-small" href="<?php echo esc_url( add_query_arg( 'key', rawurlencode( $key ), $unlock_base ) ); ?>">
								<?php esc_html_e( 'Unlock', 'usercraft-membership' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p>
			<a class="button" href="<?php echo esc_url( add_query_arg( 'key', 'all', $unlock_base ) ); ?>">
				<?php esc_html_e( 'Unlock every client', 'usercraft-membership' ); ?>
			</a>
		</p>
		<?php
	}

	/**
	 * Lift one lockout, or all of them.
	 *
	 * @return void
	 */
	public function handle_unlock_login() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_unlock_login' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : '';

		if ( 'all' === $key ) {
			Usercraft()->auth()->unlock_all();
			self::queue_notice( __( 'Every lockout was lifted.', 'usercraft-membership' ) );
		} elseif ( $key && Usercraft()->auth()->unlock( $key ) ) {
			self::queue_notice( __( 'That client may try again now.', 'usercraft-membership' ) );
		} else {
			self::queue_notice( __( 'That lockout had already ended.', 'usercraft-membership' ), 'warning' );
		}

		wp_safe_redirect( add_query_arg( array( 'page' => 'usercraft-settings', 'tab' => 'security' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render the emails tab.
	 *
	 * @param object $options Options service.
	 * @return void
	 */
	private function render_emails( $options, $fields = array() ) {
		$emails = Usercraft()->mail()->templates();
		$tags   = Usercraft()->config()->email_tags();

		$this->render_fields( $fields, $options, __( 'Delivery', 'usercraft-membership' ) );

		echo '<h2 class="uc-settings-group-title">' . esc_html__( 'Templates', 'usercraft-membership' ) . '</h2>';
		echo '<p class="description">' . esc_html__( 'Each template is switched on or off on its own, so a message the site does not need is never sent.', 'usercraft-membership' ) . '</p>';

		echo '<p class="description">' . esc_html__( 'Available tags:', 'usercraft-membership' ) . ' ';
		foreach ( $tags as $tag => $label ) {
			echo '<code class="uc-code" title="' . esc_attr( $label ) . '">' . esc_html( $tag ) . '</code> ';
		}
		echo '</p>';

		foreach ( $emails as $key => $email ) {
			$email = wp_parse_args(
				$email,
				array(
					'enabled' => 0,
					'subject' => '',
					'body'    => '',
				)
			);

			$label = ucwords( str_replace( '_', ' ', $key ) );
			?>
			<div class="uc-email-template">
				<h3>
					<?php echo esc_html( $label ); ?>
					<label class="uc-email-toggle">
						<input type="hidden" name="usercraft_emails[<?php echo esc_attr( $key ); ?>][enabled]" value="0" />
						<input type="checkbox" name="usercraft_emails[<?php echo esc_attr( $key ); ?>][enabled]" value="1"<?php checked( $email['enabled'], 1 ); ?> />
						<?php esc_html_e( 'Enabled', 'usercraft-membership' ); ?>
					</label>
				</h3>
				<p>
					<label for="uc-email-<?php echo esc_attr( $key ); ?>-subject"><?php esc_html_e( 'Subject', 'usercraft-membership' ); ?></label>
					<input type="text" class="large-text" id="uc-email-<?php echo esc_attr( $key ); ?>-subject" name="usercraft_emails[<?php echo esc_attr( $key ); ?>][subject]" value="<?php echo esc_attr( $email['subject'] ); ?>" />
				</p>
				<p>
					<label for="uc-email-<?php echo esc_attr( $key ); ?>-body"><?php esc_html_e( 'Body', 'usercraft-membership' ); ?></label>
					<textarea rows="7" class="large-text code" id="uc-email-<?php echo esc_attr( $key ); ?>-body" name="usercraft_emails[<?php echo esc_attr( $key ); ?>][body]"><?php echo esc_textarea( $email['body'] ); ?></textarea>
				</p>
			</div>
			<?php
		}
	}

	/**
	 * Keep a tab list and its order in step.
	 *
	 * The settings screen renders one row per tab, and a row holds one
	 * checkbox: whether the tab is shown. The browser submits those boxes in
	 * the order the rows appear, so the row order the owner arranged is the
	 * order that is saved — after a tab was enabled, disabled or moved.
	 *
	 * @param array $values Sanitized values of the tab.
	 * @param array $fields Fields of that tab.
	 * @return array
	 */
	private function normalize_tab_values( array $values, array $fields ) {
		foreach ( $fields as $id => $field ) {
			if ( ! isset( $field['type'] ) || 'tabs' !== $field['type'] ) {
				continue;
			}

			$order_key = isset( $field['order_option'] ) ? (string) $field['order_option'] : $id . '_order';
			$allowed   = array_map( 'strval', array_keys( (array) ( isset( $field['options'] ) ? $field['options'] : array() ) ) );
			// Intersecting in this order keeps the submitted (row) order: the
			// tabs the owner moved stay where the screen shows them.
			$enabled = array_values( array_intersect( array_map( 'strval', (array) ( isset( $values[ $id ] ) ? $values[ $id ] : array() ) ), $allowed ) );

			// The submitted list already follows the rows: the checkboxes are the
			// only thing the screen posts, in the order they are shown. The stored
			// order is that same list, so the two can never disagree.
			$values[ $id ]        = $enabled;
			$values[ $order_key ] = array_values( $enabled );
		}

		return $values;
	}

	/**
	 * Sanitize one option value the way its field type demands.
	 *
	 * The single place where a settings value is cleaned: the settings screen
	 * and an imported file both come through here, so a value can never arrive
	 * by one path and skip the rules of the other.
	 *
	 * @param array $field Field definition (its `type` decides the rule).
	 * @param mixed $raw   Value as submitted or read from a file.
	 * @return mixed
	 */
	public static function sanitize_option_value( array $field, $raw ) {
		$type = isset( $field['type'] ) ? (string) $field['type'] : 'text';

		switch ( $type ) {
			case 'checkbox':
				return empty( $raw ) ? 0 : 1;
			case 'number':
				// A field with a step is a fractional value: 0.7 is the answer a
				// score is given in, and rounding it to a whole number would
				// silently turn “refuse below 0.7” into “refuse below 0”.
				if ( ! isset( $field['step'] ) ) {
					return (int) $raw;
				}

				$step     = (string) $field['step'];
				$point    = strpos( $step, '.' );
				$decimals = false === $point ? 0 : strlen( $step ) - $point - 1;
				$number   = round( (float) $raw, $decimals );

				if ( isset( $field['min'] ) ) {
					$number = max( (float) $field['min'], $number );
				}

				if ( isset( $field['max'] ) ) {
					$number = min( (float) $field['max'], $number );
				}

				return (float) number_format( $number, $decimals, '.', '' );
			case 'textarea':
				return sanitize_textarea_field( (string) $raw );
			case 'html':
			case 'heading':
				return null;
			case 'tabs':
				return is_array( $raw ) ? array_values( array_unique( array_map( 'sanitize_key', $raw ) ) ) : array();
			case 'tab_items':
				return self::sanitize_tab_items( $raw );
			case 'order':
				// Stored as the list of tabs in the order they are shown. An older
				// site (or an imported file) may carry a position per tab instead;
				// both are reduced to the same ordered list here.
				$positions = usercraft_tab_positions( (array) $raw );
				asort( $positions );

				return array_values( array_keys( $positions ) );
			case 'checkboxes':
				return is_array( $raw ) ? array_values( array_map( 'sanitize_key', $raw ) ) : array();
			case 'email':
				// The RFC-aware normaliser first (an internationalised domain is
				// turned into its ASCII form), then WordPress' own check.
				$email = \Usercraft\Email::normalize( (string) $raw );
				return ( \Usercraft\Email::is_valid( $email ) && is_email( $email ) ) ? $email : '';
			case 'select':
				$value = sanitize_key( $raw );

				// A select is a closed list: a value that is not on it is not
				// stored. The form cannot offer “administrator” as the default
				// role any more, and a request written by hand cannot smuggle it
				// in either — the first choice is the safe fallback.
				if ( isset( $field['options'] ) && is_array( $field['options'] ) && $field['options'] ) {
					if ( array_key_exists( $value, $field['options'] ) ) {
						return $value;
					}

					$choices = array_keys( $field['options'] );

					return (string) reset( $choices );
				}

				return $value;
			case 'color':
				$color = sanitize_hex_color( trim( (string) $raw ) );
				return $color ? $color : '';
		}

		return sanitize_text_field( is_scalar( $raw ) ? (string) $raw : '' );
	}

	/**
	 * Sanitize the options shown inside each account tab.
	 *
	 * Stored as the items the owner kept, per tab. A tab that has no key was
	 * never saved and shows every item it has, so a new release or a new
	 * add-on never hides an option behind the owner's back.
	 *
	 * @param mixed $raw Posted tab => item slugs.
	 * @return array<string,array<int,string>>
	 */
	public static function sanitize_tab_items( $raw ) {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$clean = array();

		foreach ( Usercraft()->account()->tab_items() as $tab => $items ) {
			if ( ! array_key_exists( $tab, $raw ) ) {
				continue;
			}

			$known = array_map( 'strval', array_keys( (array) $items ) );
			$shown = array_values( array_filter( array_map( 'sanitize_key', (array) $raw[ $tab ] ) ) );

			$clean[ (string) $tab ] = array_values( array_unique( array_intersect( $shown, $known ) ) );
		}

		return $clean;
	}

	/**
	 * Sanitize the three options of the Access tab.
	 *
	 * @param array $raw Keys visibility, roles and fields (the stored shape).
	 * @return array<string,mixed>
	 */
	public static function sanitize_access( array $raw ) {
		$mode = isset( $raw['visibility'] ) ? sanitize_key( $raw['visibility'] ) : 'everyone';

		if ( ! in_array( $mode, array_keys( Usercraft()->access()->modes() ), true ) ) {
			$mode = 'everyone';
		}

		$roles = array_values( array_filter( array_map( 'sanitize_key', (array) ( isset( $raw['roles'] ) ? $raw['roles'] : array() ) ) ) );

		$visibility = array();

		foreach ( (array) ( isset( $raw['fields'] ) ? $raw['fields'] : array() ) as $field_id => $audience ) {
			$field_id = sanitize_key( $field_id );
			$audience = array_values( array_filter( array_map( 'sanitize_key', (array) $audience ) ) );

			if ( $field_id && $audience ) {
				$visibility[ $field_id ] = $audience;
			}
		}

		return array(
			'directory_visibility'       => $mode,
			'directory_visibility_roles' => $roles,
			'field_visibility'           => $visibility,
		);
	}

	/**
	 * Sanitize the email templates.
	 *
	 * @param array $raw Template key => array( enabled, subject, body ).
	 * @return array<string,array>
	 */
	public static function sanitize_emails( array $raw ) {
		$clean = array();

		foreach ( $raw as $key => $email ) {
			$key = sanitize_key( $key );

			if ( ! $key || ! is_array( $email ) ) {
				continue;
			}

			$clean[ $key ] = array(
				'enabled' => empty( $email['enabled'] ) ? 0 : 1,
				'subject' => isset( $email['subject'] ) ? sanitize_text_field( $email['subject'] ) : '',
				'body'    => isset( $email['body'] ) ? wp_kses_post( $email['body'] ) : '',
			);
		}

		return $clean;
	}

	/**
	 * The settings tabs' option fields, keyed by option id.
	 *
	 * @return array<string,array>
	 */
	public function option_fields() {
		$out = array();

		foreach ( $this->tabs() as $tab ) {
			foreach ( isset( $tab['fields'] ) ? (array) $tab['fields'] : array() as $id => $field ) {
				if ( 'html' === ( isset( $field['type'] ) ? $field['type'] : '' ) ) {
					continue;
				}

				$out[ $id ] = $field;
			}
		}

		return $out;
	}

	/**
	 * Save settings.
	 *
	 * @return void
	 */
	public function save() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_save_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$tab     = isset( $_POST['usercraft_tab'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_tab'] ) ) : 'general';
		$tabs    = $this->tabs();
		$options = Usercraft()->options();
		$values  = array();

		if ( 'pages' === $tab ) {
			// Page assignment goes through the Pages service, which also adds the
			// shortcode to the chosen page. A page that carries another plugin's
			// form is not changed here: assign_page() queues the confirmation.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$posted  = isset( $_POST['usercraft_pages'] ) ? (array) wp_unslash( $_POST['usercraft_pages'] ) : array();
			$service = Usercraft()->pages();

			// What the owner chose about another plugin's form, row by row. The
			// row's live check offers these three answers under the picker, and
			// saving is held until one of them is picked.
			$decisions = array();
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$chosen    = isset( $_POST['usercraft_page_decisions'] ) ? (array) wp_unslash( $_POST['usercraft_page_decisions'] ) : array();

			foreach ( $chosen as $decision_key => $decision ) {
				$decision_key = sanitize_key( $decision_key );
				$decision     = sanitize_key( $decision );

				if ( $decision_key && in_array( $decision, array( 'replace', 'append', 'cancel' ), true ) ) {
					$decisions[ $decision_key ] = $decision;
				}
			}

			// Creating a page is always an explicit request, from the row whose
			// button was pressed.
			$create_one = isset( $_POST['usercraft_create_page'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_create_page'] ) ) : '';
			$restore    = isset( $_POST['usercraft_restore_page'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_restore_page'] ) ) : '';

			foreach ( $service->keys() as $key ) {
				// The dropdown of the row asking for a new page is ignored.
				if ( ! isset( $posted[ $key ] ) || $key === $create_one || $key === $restore ) {
					continue;
				}

				$wanted = absint( $posted[ $key ] );

				// An unchanged choice is normally skipped, but a page that was
				// picked before this release may still be missing its form: saving
				// again adds it rather than silently doing nothing.
				if ( $wanted === $service->page_id( $key ) ) {
					$existing = $service->post( $key );

					if ( ! $existing || $service->has_shortcode( $existing, $key ) ) {
						continue;
					}
				}

				$decision = isset( $decisions[ $key ] ) ? $decisions[ $key ] : '';

				$this->assign_page( $key, $wanted, $decision );
			}

			// The profile rewrite rule is derived from the assigned pages, so the
			// stored set is dropped and rebuilt from the new choices.
			usercraft_refresh_rewrite_rules();

			if ( $restore ) {
				$this->restore_page( $restore );
			}

			if ( $create_one ) {
				$this->create_one_page( $create_one );
			}
		} elseif ( 'appearance' === $tab ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$raw                  = isset( $_POST['usercraft_appearance'] ) ? (array) wp_unslash( $_POST['usercraft_appearance'] ) : array();
			$values['appearance'] = Usercraft()->themes()->sanitize( $raw );
		} elseif ( 'access' === $tab ) {
			$values = array_merge(
				$values,
				self::sanitize_access(
					array(
						'visibility' => isset( $_POST['usercraft_directory_visibility'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_directory_visibility'] ) ) : 'everyone',
						'roles'      => isset( $_POST['usercraft_directory_roles'] ) ? array_values( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['usercraft_directory_roles'] ) ) ) ) : array(),
						'fields'     => isset( $_POST['usercraft_field_visibility'] ) ? map_deep( (array) wp_unslash( $_POST['usercraft_field_visibility'] ), 'sanitize_key' ) : array(),
					)
				)
			);
		} elseif ( 'emails' === $tab ) {
			$posted_emails    = isset( $_POST['usercraft_emails'] ) ? map_deep( (array) wp_unslash( $_POST['usercraft_emails'] ), 'wp_kses_post' ) : array();
			$values['emails'] = self::sanitize_emails( $posted_emails );

			// Delivery settings sit above the templates but are ordinary fields.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$posted = isset( $_POST['usercraft_options'] ) ? (array) wp_unslash( $_POST['usercraft_options'] ) : array();

			foreach ( isset( $tabs['emails']['fields'] ) ? (array) $tabs['emails']['fields'] : array() as $id => $field ) {
				$value = self::sanitize_option_value( $field, isset( $posted[ $id ] ) ? $posted[ $id ] : '' );

				if ( null === $value ) {
					continue;
				}

				$values[ $id ] = $value;
			}
		} else {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitised by the field or settings sanitiser before it is stored or printed; only the raw array is carried here.
			$posted = isset( $_POST['usercraft_options'] ) ? (array) wp_unslash( $_POST['usercraft_options'] ) : array();
			$fields = isset( $tabs[ $tab ]['fields'] ) ? $tabs[ $tab ]['fields'] : array();

			foreach ( $fields as $id => $field ) {
				$value = self::sanitize_option_value( $field, isset( $posted[ $id ] ) ? $posted[ $id ] : '' );

				// A display-only row stores nothing.
				if ( null === $value ) {
					continue;
				}

				$values[ $id ] = $value;
			}
		}

		// A tab list and its order are one decision: sort the enabled tabs the
		// way the rows are arranged and renumber them, so a tab that was moved
		// is stored where the owner saw it and two rows can never share a
		// position.
		$values = $this->normalize_tab_values( $values, isset( $tabs[ $tab ]['fields'] ) ? (array) $tabs[ $tab ]['fields'] : array() );

		/**
		 * Filter settings before they are saved.
		 *
		 * @param array  $values Sanitized values.
		 * @param string $tab    Settings tab.
		 */
		$values = apply_filters( 'usercraft_save_settings', $values, $tab );

		// A profile address that was in use keeps working after it is renamed:
		// every link already shared or indexed still opens the same profile.
		if ( isset( $values['profile_base'] ) ) {
			Usercraft()->user()->remember_profile_base( (string) $options->get( 'profile_base', '' ) );
		}

		$options->update_many( $values );

		// Site registration is one decision on two screens: WordPress's own
		// switch is written here as well, so wp-login.php cannot keep offering
		// (or refusing) registrations that the plugin already decided.
		if ( array_key_exists( 'registrations_open', $values ) ) {
			update_option( 'users_can_register', $values['registrations_open'] ? 1 : 0 );
		}

		if ( isset( $values['pages'] ) || isset( $values['profile_base'] ) || isset( $values['pretty_profiles'] ) ) {
			usercraft_refresh_rewrite_rules();
		}

		/**
		 * Fires after Usercraft settings were saved.
		 *
		 * @param array  $values Saved values.
		 * @param string $tab    Settings tab.
		 */
		do_action( 'usercraft_settings_saved', $values, $tab );

		$args = array(
			'page' => 'usercraft-settings',
			'tab'  => $tab,
		);

		// A page that awaits confirmation was not saved, so do not claim it was.
		if ( 'pages' !== $tab || ! get_transient( 'usercraft_pending_page' ) ) {
			$args['usercraft_saved'] = 1;
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Apply the site owner's decision about another plugin's form.
	 *
	 * Replacing is the only path that edits an existing page without the
	 * shortcode being requested there, and it always stores the previous
	 * content first so the row offers an undo afterwards.
	 *
	 * @return void
	 */
	public function handle_page_decision() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_page_decision' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$pending = get_transient( 'usercraft_pending_page' );
		delete_transient( 'usercraft_pending_page' );

		$decision = isset( $_POST['usercraft_page_decision'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_page_decision'] ) ) : 'cancel';
		$key      = isset( $_POST['usercraft_page_key'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_page_key'] ) ) : '';
		$page_id  = isset( $_POST['usercraft_page_id'] ) ? absint( wp_unslash( $_POST['usercraft_page_id'] ) ) : 0;

		if (
			! is_array( $pending )
			|| empty( $pending['key'] )
			|| get_current_user_id() !== (int) $pending['user']
			|| (string) $pending['key'] !== $key
			|| (int) $pending['page'] !== $page_id
		) {
			self::queue_notice( __( 'That choice expired before it was confirmed. Choose the page again.', 'usercraft-membership' ), 'error' );
			$this->pages_redirect();
		}

		if ( 'replace' !== $decision ) {
			self::queue_notice( __( 'Nothing was changed: the page kept its original content.', 'usercraft-membership' ) );
			$this->pages_redirect();
		}

		$pages = Usercraft()->pages();
		$post  = get_post( $page_id );

		if ( ! $post || ! $pages->definition( $key ) ) {
			self::queue_notice( __( 'That page does not exist any more.', 'usercraft-membership' ), 'error' );
			$this->pages_redirect();
		}

		$plugins = array();
		foreach ( $pages->foreign_conflicts( $post ) as $conflict ) {
			$plugins[] = sprintf( '%1$s (%2$s)', $conflict['plugin'], $conflict['shortcode'] );
		}

		if ( ! $pages->replace_foreign_content( $key, $post ) ) {
			self::queue_notice( __( 'The other plugin’s shortcode could not be found in the page content, so nothing was replaced.', 'usercraft-membership' ), 'error' );
			$this->pages_redirect();
		}

		$pages->assign( $key, $page_id );

		self::queue_notice(
			sprintf(
				/* translators: 1: page title, 2: plugins and shortcodes, 3: Usercraft shortcode. */
				__( 'The form on “%1$s” (%2$s) was replaced with %3$s. The previous content was saved, so it can be restored from this screen.', 'usercraft-membership' ),
				get_the_title( $post ),
				implode( ', ', $plugins ),
				'<code>' . esc_html( (string) $pages->definition( $key )['shortcode'] ) . '</code>'
			)
		);

		$this->pages_redirect( array( 'usercraft_saved' => 1 ) );
	}

	/**
	 * Redirect back to Settings → Pages.
	 *
	 * @param array<string,mixed> $args Extra query args.
	 * @return void
	 */
	private function pages_redirect( $args = array() ) {
		$args = array_merge(
			array(
				'page' => 'usercraft-settings',
				'tab'  => 'pages',
			),
			$args
		);

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Queue an admin notice for the next request.
	 *
	 * Kept in a short-lived transient so a handler can finish with a redirect
	 * (the "save" pattern WordPress expects) instead of rendering on POST.
	 *
	 * @param string $message Message.
	 * @param string $type    success|warning|error.
	 * @return void
	 */
	public static function queue_notice( $message, $type = 'success' ) {
		$queue = get_transient( 'usercraft_setup_notices' );
		$queue = is_array( $queue ) ? $queue : array();

		$queue[] = array(
			'message' => (string) $message,
			'type'    => in_array( $type, array( 'success', 'warning', 'error' ), true ) ? $type : 'success',
		);

		set_transient( 'usercraft_setup_notices', $queue, MINUTE_IN_SECONDS * 5 );
	}

	/**
	 * Print and clear the queued notices.
	 *
	 * @return void
	 */
	public static function print_queued_notices() {
		$queue = get_transient( 'usercraft_setup_notices' );

		if ( ! is_array( $queue ) || ! $queue ) {
			return;
		}

		foreach ( $queue as $notice ) {
			self::admin_notice( $notice['message'], $notice['type'] );
		}

		delete_transient( 'usercraft_setup_notices' );
	}

	/**
	 * Print an admin notice.
	 *
	 * @param string $message Message.
	 * @param string $type    Notice type.
	 * @return void
	 */
	public static function admin_notice( $message, $type = 'success' ) {
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $message )
		);
	}
}
