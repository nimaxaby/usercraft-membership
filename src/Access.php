<?php
declare(strict_types=1);

/**
 * Content restrictions and profile visibility helpers.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Access.
 */
class Access {

	/**
	 * Hook restrictions.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'the_content', array( $this, 'restrict_content' ), 12 );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_meta_box' ), 10, 2 );
	}

	/**
	 * The answers every restriction screen offers.
	 *
	 * The same four answers are used for content, for member directories and
	 * for navigation menu items, so one rule means the same thing everywhere:
	 * everybody, signed-in members, signed-out visitors, or the members of the
	 * chosen roles.
	 *
	 * @return array<string,string>
	 */
	public function modes() {
		$modes = array(
			'everyone'   => __( 'Everyone (including visitors)', 'usercraft-membership' ),
			'logged_in'  => __( 'Signed-in members only', 'usercraft-membership' ),
			'logged_out' => __( 'Signed-out visitors only', 'usercraft-membership' ),
			'roles'      => __( 'Selected roles only', 'usercraft-membership' ),
		);

		/**
		 * Filter the access modes Usercraft offers.
		 *
		 * @param array $modes Mode slug => label.
		 */
		return apply_filters( 'usercraft_access_modes', $modes );
	}

	/**
	 * Restriction choices for the post meta box.
	 *
	 * `''` is the stored form of "no restriction"; the restricted modes are
	 * the ones from modes().
	 *
	 * @return array<string,string>
	 */
	public function choices() {
		$choices = array(
			'' => __( 'No restriction', 'usercraft-membership' ),
		);

		foreach ( $this->modes() as $slug => $label ) {
			if ( 'everyone' === $slug ) {
				continue;
			}
			$choices[ $slug ] = $label;
		}

		return $choices;
	}

	/**
	 * Every role of the site, for the role pickers.
	 *
	 * The role lists of the access screens hold all roles — including the
	 * ones a new member may not register with — because the owner decides
	 * who may read a restricted screen, not who may join the site.
	 *
	 * @return array<string,string>
	 */
	public function role_choices() {
		$names = wp_roles()->get_names();
		$out   = array();

		foreach ( $names as $slug => $label ) {
			$out[ $slug ] = translate_user_role( $label );
		}

		return $out;
	}

	/**
	 * Does an access mode let the current visitor in?
	 *
	 * This is the one place where a mode becomes an answer, so content,
	 * directories and menu items all behave the same way.
	 *
	 * @param string $mode  Mode slug: '', 'everyone', 'logged_in', 'logged_out' or 'roles'.
	 * @param array  $roles Role slugs allowed in the `roles` mode.
	 * @return bool
	 */
	public function allows( $mode, $roles = array() ) {
		$mode  = (string) $mode;
		$roles = array_values( array_filter( array_map( 'strval', (array) $roles ) ) );

		if ( '' === $mode || 'everyone' === $mode ) {
			$allowed = true;
		} elseif ( 'logged_in' === $mode ) {
			$allowed = is_user_logged_in();
		} elseif ( 'logged_out' === $mode ) {
			$allowed = ! is_user_logged_in();
		} elseif ( 'roles' === $mode ) {
			$allowed = false;

			if ( $roles && is_user_logged_in() ) {
				$user    = wp_get_current_user();
				$allowed = (bool) array_intersect( $roles, (array) $user->roles );
			}
		} else {
			// A mode nobody knows about must not lock a screen: the rule
			// stays open until an add-on answers for that mode.
			$allowed = true;
		}

		/**
		 * Filter whether an access mode lets the current visitor in.
		 *
		 * An add-on that adds a mode of its own answers here.
		 *
		 * @param bool   $allowed Allowed?
		 * @param string $mode    Access mode.
		 * @param array  $roles   Role slugs the mode allows.
		 */
		return (bool) apply_filters( 'usercraft_access_allows', $allowed, $mode, $roles );
	}

	/**
	 * Register the restriction meta box on public post types.
	 *
	 * @return void
	 */
	public function register_meta_box() {
		/**
		 * Filter the post types the restriction box is offered on.
		 *
		 * A plugin that gates its own content — EDD does, for downloads — is
		 * not helped by a second rule the visitor sees instead of the page.
		 *
		 * @param array<int,string> $types Public post types.
		 */
		$types = (array) apply_filters( 'usercraft_restrictable_post_types', get_post_types( array( 'public' => true ) ) );
		foreach ( $types as $type ) {
			add_meta_box(
				'usercraft-access',
				__( 'UserCraft access', 'usercraft-membership' ),
				array( $this, 'render_meta_box' ),
				$type,
				'side',
				'default'
			);
		}
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( 'usercraft_access_save', 'usercraft_access_nonce' );

		$mode  = (string) get_post_meta( $post->ID, '_usercraft_restrict', true );
		$roles = (array) get_post_meta( $post->ID, '_usercraft_restrict_roles', true );

		// The same picker the directories and the menu items use: the list of
		// roles only shows when the chosen audience is a set of roles.
		echo '<div class="uc-visibility-group">';
		echo '<p><select class="uc-access-select uc-visibility-select" name="usercraft_restrict">';
		foreach ( $this->choices() as $value => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $mode, $value, false ), esc_html( $label ) );
		}
		echo '</select></p>';

		echo '<div class="uc-visibility-roles">';
		echo '<p><strong>' . esc_html__( 'Allowed roles', 'usercraft-membership' ) . '</strong></p>';
		foreach ( $this->role_choices() as $slug => $label ) {
			printf(
				'<label class="uc-option-stack"><input type="checkbox" name="usercraft_restrict_roles[]" value="%s"%s /> %s</label>',
				esc_attr( $slug ),
				checked( in_array( $slug, $roles, true ), true, false ),
				esc_html( $label )
			);
		}
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Save the meta box.
	 *
	 * @param int      $post_id Post id.
	 * @param \WP_Post $post    Post.
	 * @return void
	 */
	public function save_meta_box( $post_id, $post ) {
		if ( ! isset( $_POST['usercraft_access_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['usercraft_access_nonce'] ) ), 'usercraft_access_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$mode = isset( $_POST['usercraft_restrict'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_restrict'] ) ) : '';
		if ( $mode && array_key_exists( $mode, $this->choices() ) ) {
			update_post_meta( $post_id, '_usercraft_restrict', $mode );
		} else {
			delete_post_meta( $post_id, '_usercraft_restrict' );
		}

		$roles = isset( $_POST['usercraft_restrict_roles'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['usercraft_restrict_roles'] ) ) : array();
		update_post_meta( $post_id, '_usercraft_restrict_roles', $roles );
	}

	/**
	 * Filter restricted content.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function restrict_content( $content ) {
		if ( is_admin() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || ! $this->is_restricted( $post_id ) ) {
			return $content;
		}

		$mode    = (string) get_post_meta( $post_id, '_usercraft_restrict', true );
		$message = $this->restricted_message( $mode );

		return usercraft_template(
			'parts/restricted',
			array(
				'message' => $message,
				'post_id' => $post_id,
			),
			false
		);
	}

	/**
	 * Is the content restricted for the current visitor?
	 *
	 * @param int $post_id Post id.
	 * @return bool
	 */
	public function is_restricted( $post_id ) {
		$mode  = (string) get_post_meta( $post_id, '_usercraft_restrict', true );
		$roles = (array) get_post_meta( $post_id, '_usercraft_restrict_roles', true );

		// The site owner and the editors are the people who set these rules;
		// a rule that hides content from the one who wrote it is no rule at
		// all. Lower roles stay bound by it, and a role above them can still
		// be kept out by a rule from somebody above it.
		$restricted = $this->is_privileged() ? false : ! $this->allows( $mode, $roles );

		/**
		 * Filter whether a post is restricted for the current visitor.
		 *
		 * @param bool $restricted Restricted?
		 * @param int  $post_id    Post id.
		 */
		return (bool) apply_filters( 'usercraft_is_restricted', $restricted, $post_id );
	}

	/**
	 * The notice shown in place of a restricted piece of content.
	 *
	 * @param string $mode Access mode of the content.
	 * @return string
	 */
	public function restricted_message( $mode ) {
		if ( 'logged_out' === (string) $mode ) {
			return __( 'This content is available to visitors who are not signed in.', 'usercraft-membership' );
		}

		if ( ! is_user_logged_in() ) {
			return __( 'This content is available to members only.', 'usercraft-membership' )
				. ' <a class="uc-button uc-button-small" href="' . esc_url( Usercraft()->auth()->login_url() ) . '">' . esc_html__( 'Sign in', 'usercraft-membership' ) . '</a>';
		}

		return __( 'You do not have permission to view this content.', 'usercraft-membership' );
	}

	/**
	 * Audiences offered in the field-visibility matrix.
	 *
	 * @return array<string,string>
	 */
	public function audiences() {
		$roles = array(
			'everyone'   => __( 'Everyone (including visitors)', 'usercraft-membership' ),
			'logged_in'  => __( 'Signed-in members', 'usercraft-membership' ),
			'logged_out' => __( 'Signed-out visitors', 'usercraft-membership' ),
		);

		foreach ( Usercraft()->roles()->selectable_roles() as $slug => $label ) {
			$roles[ $slug ] = $label;
		}
		$roles['administrator'] = __( 'Administrators', 'usercraft-membership' );

		/**
		 * Filter the audiences available in the field-visibility settings.
		 *
		 * @param array $roles Audience slug => label.
		 */
		return apply_filters( 'usercraft_field_audiences', $roles );
	}

	/**
	 * Visibility rule of a profile field (empty = no restriction).
	 *
	 * @param string $field_id Field id.
	 * @return array<int,string>
	 */
	public function field_rule( $field_id ) {
		$map = Usercraft()->options()->get( 'field_visibility', array() );
		if ( ! is_array( $map ) || empty( $map[ $field_id ] ) ) {
			return array();
		}
		return array_values( array_filter( array_map( 'strval', (array) $map[ $field_id ] ) ) );
	}

	/**
	 * Can the current visitor see one field of a member's profile?
	 *
	 * @param string $field_id Field id.
	 * @param int    $owner_id Profile owner.
	 * @return bool
	 */
	public function can_view_field( $field_id, $owner_id = 0 ) {
		$field_id = sanitize_key( $field_id );
		$owner_id = absint( $owner_id );

		if ( $owner_id && (int) get_current_user_id() === $owner_id ) {
			return true;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$audience = $this->field_rule( $field_id );

		// No explicit rule: the field's own "public" flag decides.
		if ( ! $audience ) {
			return true;
		}

		$allowed = false;
		if ( in_array( 'everyone', $audience, true ) ) {
			$allowed = true;
		} elseif ( in_array( 'logged_out', $audience, true ) && ! is_user_logged_in() ) {
			$allowed = true;
		} elseif ( in_array( 'logged_in', $audience, true ) && is_user_logged_in() ) {
			$allowed = true;
		} elseif ( is_user_logged_in() ) {
			$user    = wp_get_current_user();
			$allowed = (bool) array_intersect( $audience, (array) $user->roles );
		}

		/**
		 * Filter whether the current visitor may see a profile field.
		 *
		 * @param bool   $allowed  Allowed?
		 * @param string $field_id Field id.
		 * @param int    $owner_id Profile owner.
		 */
		return (bool) apply_filters( 'usercraft_can_view_field', $allowed, $field_id, $owner_id );
	}

	/**
	 * Profile details a site owner switches on one at a time.
	 *
	 * A member's name, photo and social networks are what a profile is for, so
	 * they always show. These three are extra: the site owner decides whether
	 * they belong on a profile at all, and every member can still hide their
	 * own copy.
	 *
	 * @return array<string,string> Key => label.
	 */
	public function profile_details() {
		$details = array(
			'website'  => __( 'Website', 'usercraft-membership' ),
			'location' => __( 'Location', 'usercraft-membership' ),
			'phone'    => __( 'Phone number', 'usercraft-membership' ),
		);

		/**
		 * Filter the profile details a site owner can switch on.
		 *
		 * @param array $details Key => label.
		 */
		return (array) apply_filters( 'usercraft_profile_details', $details );
	}

	/**
	 * Has the site owner switched a profile detail on?
	 *
	 * The answer is “no” until the owner says otherwise: a phone number that
	 * came along with an import must not appear on a profile by itself.
	 *
	 * @param string $key Detail key.
	 * @return bool
	 */
	public function profile_detail_enabled( $key ) {
		$key = sanitize_key( $key );

		if ( '' === $key || ! array_key_exists( $key, $this->profile_details() ) ) {
			return false;
		}

		return (bool) Usercraft()->options()->get( 'profile_show_' . $key, 0 );
	}

	/**
	 * Has the member kept this detail on their own profile?
	 *
	 * Absent meta means “yes”: switching a detail on for the site should show
	 * it for the members who never touched the switch.
	 *
	 * @param string $key     Detail key.
	 * @param int    $user_id Profile owner.
	 * @return bool
	 */
	public function member_shows_detail( $key, $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return false;
		}

		return '0' !== (string) get_user_meta( $user_id, 'usercraft_show_' . sanitize_key( $key ), true );
	}

	/**
	 * Does a profile show one of the optional details?
	 *
	 * Both answers are needed: the owner's switch says whether the site shows
	 * it at all, the member's says whether their own profile does.
	 *
	 * @param string $key     Detail key.
	 * @param int    $user_id Profile owner.
	 * @return bool
	 */
	public function profile_detail_visible( $key, $user_id ) {
		$key = sanitize_key( $key );

		if ( ! $this->profile_detail_enabled( $key ) || ! $this->member_shows_detail( $key, $user_id ) ) {
			return false;
		}

		/**
		 * Filter whether a profile shows one of its optional details.
		 *
		 * @param bool   $visible Visible?
		 * @param string $key     Detail key.
		 * @param int    $user_id Profile owner.
		 */
		return (bool) apply_filters( 'usercraft_profile_detail_visible', true, $key, absint( $user_id ) );
	}

	/**
	 * The rule of one member directory.
	 *
	 * A directory may carry a rule of its own; an empty rule means it
	 * follows the site-wide setting.
	 *
	 * @param int $directory_id Directory id (0 = the default directory).
	 * @return array{mode:string,roles:array<int,string>}
	 */
	public function directory_rule( $directory_id = 0 ) {
		$directory_id = absint( $directory_id );

		// "0" is the directory the site uses when a shortcode names none, so
		// the rule of the shipped directory is the rule of that page.
		if ( ! $directory_id ) {
			$directory_id = (int) Usercraft()->directory()->default_id();
		}

		if ( ! $directory_id ) {
			return array(
				'mode'  => '',
				'roles' => array(),
			);
		}

		$settings = Usercraft()->directory()->get_settings( $directory_id );
		$mode     = isset( $settings['visibility'] ) ? (string) $settings['visibility'] : '';

		if ( '' === $mode || 'inherit' === $mode || 'everyone' === $mode ) {
			return array(
				'mode'  => '',
				'roles' => array(),
			);
		}

		return array(
			'mode'  => $mode,
			'roles' => isset( $settings['visibility_roles'] ) ? (array) $settings['visibility_roles'] : array(),
		);
	}

	/**
	 * Can the current visitor open the members directory?
	 *
	 * The site-wide rule and the rule of the directory itself both apply: a
	 * directory can narrow what the site allows, never widen it. The rule
	 * is the rule for the site owner as well — the owner manages the
	 * members from the admin screen, not from the front end.
	 *
	 * @param int $directory_id Directory id (0 = the default directory).
	 * @return bool
	 */
	public function can_view_directory( $directory_id = 0 ) {
		$mode    = (string) Usercraft()->options()->get( 'directory_visibility', 'everyone' );
		$roles   = (array) Usercraft()->options()->get( 'directory_visibility_roles', array() );
		$allowed = $this->allows( $mode, $roles );

		$rule = $this->directory_rule( $directory_id );

		if ( $allowed && $rule['mode'] ) {
			$allowed = $this->allows( $rule['mode'], $rule['roles'] );
		}

		/**
		 * Filter whether the members directory may be viewed.
		 *
		 * @param bool   $allowed      Allowed?
		 * @param string $mode         Site-wide visibility mode.
		 * @param int    $directory_id Directory id.
		 */
		return (bool) apply_filters( 'usercraft_can_view_directory', (bool) $allowed, $mode, absint( $directory_id ) );
	}

	/**
	 * Notice shown when the members directory is restricted.
	 *
	 * @param int $directory_id Directory id (0 = the default directory).
	 * @return string
	 */
	public function directory_restricted_message( $directory_id = 0 ) {
		$rule = $this->directory_rule( $directory_id );
		$mode = $rule['mode'];

		if ( ! $mode ) {
			$mode = (string) Usercraft()->options()->get( 'directory_visibility', 'everyone' );
		}

		if ( 'logged_out' === $mode ) {
			return __( 'The member directory is available to visitors who are not signed in.', 'usercraft-membership' );
		}

		if ( ! is_user_logged_in() ) {
			return __( 'The member directory is available to signed-in members only.', 'usercraft-membership' )
				. ' <a class="uc-button uc-button-small" href="' . esc_url( Usercraft()->auth()->login_url() ) . '">' . esc_html__( 'Sign in', 'usercraft-membership' ) . '</a>';
		}

		return __( 'You do not have permission to view the member directory.', 'usercraft-membership' );
	}

	/**
	 * Audiences a profile may be limited to.
	 *
	 * @return array<string,string> Mode => label.
	 */
	public function privacy_modes() {
		return array(
			'public'    => __( 'Everyone', 'usercraft-membership' ),
			'logged_in' => __( 'Signed-in members only', 'usercraft-membership' ),
			'roles'     => __( 'Only selected roles', 'usercraft-membership' ),
			'private'   => __( 'Only me and the site owner', 'usercraft-membership' ),
		);
	}

	/**
	 * Levels of the roles on this site.
	 *
	 * WordPress roles carry no order of their own, so one is stated here: the
	 * owner at the top, then editors, authors, contributors, subscribers and
	 * members. A Usercraft role takes the priority its owner gave it on the
	 * Roles screen; any other role sits above a member and below an author.
	 *
	 * @return array<string,int>
	 */
	public function role_levels() {
		$levels = array(
			'administrator' => 100,
			'editor'        => 90,
			'author'        => 70,
			'contributor'   => 50,
			'subscriber'    => 30,
			'usercraft_member'     => 20,
			'usercraft_pending'    => 0,
		);

		foreach ( array_keys( (array) wp_roles()->get_names() ) as $role ) {
			if ( isset( $levels[ $role ] ) ) {
				continue;
			}

			$levels[ $role ] = 'usercraft_' === substr( (string) $role, 0, 3 )
				? (int) Usercraft()->roles()->meta( $role )['priority']
				: 10;
		}

		/**
		 * Filter the level of each role.
		 *
		 * @param array $levels Role slug => level.
		 */
		return (array) apply_filters( 'usercraft_role_levels', $levels );
	}

	/**
	 * The level of a member, or of the current visitor.
	 *
	 * @param int $user_id User id (0 = current user).
	 * @return int
	 */
	public function level( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( ! $user ) {
			return 0;
		}

		$levels = $this->role_levels();
		$level  = 0;

		foreach ( (array) $user->roles as $role ) {
			$level = max( $level, isset( $levels[ $role ] ) ? (int) $levels[ $role ] : 10 );
		}

		return (int) apply_filters( 'usercraft_user_level', $level, $user_id );
	}

	/**
	 * Is this member above the level new members join at?
	 *
	 * “Hide from lower levels” only means something for a member who has a
	 * lower level below their own. The entry level is the role a new account
	 * is given under Settings → Members; everybody on it is offered the same
	 * profile as the next member, so the switch is not shown to them and a
	 * value left behind by an older release is not acted on either.
	 *
	 * @param int $user_id User id (0 = current user).
	 * @return bool
	 */
	public function can_hide_from_lower( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		$levels  = $this->role_levels();
		$default = (string) Usercraft()->options()->get( 'default_role', 'usercraft_member' );
		$floor   = isset( $levels[ $default ] ) ? (int) $levels[ $default ] : 20;
		$own     = $this->level( $user_id );
		$below   = false;

		foreach ( $levels as $level ) {
			if ( (int) $level < $own ) {
				$below = true;
				break;
			}
		}

		/**
		 * Filter whether a member is offered the lower-level switch.
		 *
		 * @param bool $offered Offered?
		 * @param int  $user_id Member.
		 */
		return (bool) apply_filters( 'usercraft_can_hide_from_lower', $below && $own > $floor, $user_id );
	}

	/**
	 * Is this member one of the people who always see everything?
	 *
	 * The site owner and editors are the ones the rules are written by; nobody
	 * can hide a profile or a post from them.
	 *
	 * @param int $user_id User id (0 = current user).
	 * @return bool
	 */
	public function is_privileged( $user_id = 0 ) {
		$user_id = $user_id ? absint( $user_id ) : get_current_user_id();

		if ( ! $user_id ) {
			return false;
		}

		$user   = get_userdata( $user_id );
		$roles  = $user ? (array) $user->roles : array();
		$always = user_can( $user_id, 'manage_options' ) || (bool) array_intersect( array( 'administrator', 'editor' ), $roles );

		/**
		 * Filter whether a member always sees profiles and posts.
		 *
		 * @param bool $always  Always sees?
		 * @param int  $user_id User id.
		 */
		return (bool) apply_filters( 'usercraft_is_privileged_viewer', $always, $user_id );
	}

	/**
	 * Can the current user view a member's profile?
	 *
	 * The site default still sets the floor for everybody (a site that keeps
	 * profiles behind the sign-in form keeps them there). On top of it a
	 * member may hide from the levels below their own — never from a level at
	 * or above it, and never from the owner or an editor.
	 *
	 * @param int $user_id Profile owner.
	 * @return bool
	 */
	public function can_view_profile( $user_id ) {
		$user_id = absint( $user_id );

		if ( ! $user_id ) {
			return false;
		}
		if ( (int) get_current_user_id() === $user_id || $this->is_privileged() ) {
			return true;
		}

		$default = (string) Usercraft()->options()->get_filtered( 'profile_visibility', 'public' );
		$allowed = true;

		if ( 'private' === $default ) {
			$allowed = false;
		} elseif ( 'logged_in' === $default ) {
			$allowed = is_user_logged_in();
		} elseif ( 'roles' === $default ) {
			$roles = array_filter( array_map( 'strval', (array) Usercraft()->options()->get( 'profile_visibility_roles', array() ) ) );

			if ( ! $roles ) {
				$allowed = is_user_logged_in();
			} else {
				$visitor = wp_get_current_user();
				$allowed = $visitor->ID && (bool) array_intersect( $roles, array_map( 'strval', (array) $visitor->roles ) );
			}
		}

		// Hiding is one-directional: a member above the entry level can keep
		// the levels below their own out, and everybody at their own level or
		// above still gets in. A member on the entry level has nothing to hide
		// from, so a value stored for them by an older release is ignored.
		if ( $allowed && get_user_meta( $user_id, 'usercraft_hide_from_lower', true ) && $this->can_hide_from_lower( $user_id ) && $this->level() < $this->level( $user_id ) ) {
			$allowed = false;
		}

		/**
		 * Filter profile visibility.
		 *
		 * @param bool $allowed Allowed?
		 * @param int  $user_id Profile owner.
		 */
		return (bool) apply_filters( 'usercraft_user_can_view_profile', $allowed, $user_id );
	}
}
