<?php
declare(strict_types=1);

/**
 * Page management: which WordPress page powers which Usercraft screen.
 *
 * Activation creates the pages a screen needs, with an English slug, and
 * points each screen at them. A page that already exists at that address is
 * never claimed or rewritten on its own: it is reported on *Settings → Pages*,
 * where the site owner chooses it and Usercraft then adds its shortcode to
 * the page. If the page carries another plugin's form, the replacement only
 * happens after an explicit confirmation, and the previous content is stored
 * first so it can be restored.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Pages.
 */
class Pages {

	/**
	 * Post meta naming the Usercraft screen a page was created for.
	 *
	 * Only pages Usercraft created itself carry this; a page the site owner
	 * picked is remembered through the `pages` option alone.
	 *
	 * @var string
	 */
	const CREATED_META = '_usercraft_core_page';

	/**
	 * Post meta holding the content replaced at the site owner's request.
	 *
	 * @var string
	 */
	const BACKUP_META = '_usercraft_content_backup';

	/**
	 * Post meta holding the time of that replacement.
	 *
	 * @var string
	 */
	const BACKUP_TIME_META = '_usercraft_content_backup_time';

	/**
	 * Option holding existing pages the owner has not answered about yet.
	 *
	 * Written on activation when a page another plugin made already looks like
	 * a Usercraft screen, and cleared as soon as the question is answered.
	 *
	 * @var string
	 */
	const MIGRATION_OPTION = 'usercraft_page_migration';

	/**
	 * Status values reported for a feature.
	 *
	 * @var string
	 */
	const STATUS_UNSET    = 'unset';
	const STATUS_ASSIGNED = 'assigned';
	const STATUS_CREATED  = 'created';
	const STATUS_REVIEW   = 'review';
	const STATUS_MISSING  = 'missing';

	/**
	 * Register the filters that name a screen in the language of the visitor.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'the_title', array( $this, 'screen_title' ), 10, 2 );
		add_filter( 'document_title_parts', array( $this, 'title_parts' ) );
		add_filter( 'nav_menu_item_title', array( $this, 'menu_title' ), 10, 2 );
	}

	/**
	 * The title a visitor reads for a page Usercraft created.
	 *
	 * WordPress stores a page title once, when the page is created, in the
	 * language the dashboard happened to be in at that moment. The pages this
	 * plugin creates are not content the owner wrote: they are the names of
	 * screens — Login, Register, Members — and the plugin knows each of them in
	 * every language it ships. So the stored title is left exactly as it is (that
	 * is what the editor and *Settings → Pages* show, and renaming stays
	 * possible), and only what a visitor reads is resolved again, through the
	 * catalogue of the language this request is in.
	 *
	 * Only pages carrying the creation marker are touched: a page the owner
	 * picked in *Settings → Pages* keeps the title they gave it.
	 *
	 * @param string $title The stored title.
	 * @param int    $id    Post id.
	 * @return string
	 */
	public function screen_title( $title, $id = 0 ) {
		$id = (int) $id;

		if ( ! $id || is_admin() ) {
			return $title;
		}

		$key = (string) get_post_meta( $id, self::CREATED_META, true );

		if ( '' === $key ) {
			return $title;
		}

		$definition = $this->definition( $key );

		if ( empty( $definition['title'] ) ) {
			return $title;
		}

		/**
		 * Filters the title a visitor reads for a page Usercraft created.
		 *
		 * Returning the stored title keeps the page exactly as WordPress holds
		 * it, which is what an owner who renamed one of these screens wants.
		 *
		 * @param string $screen Title in the language of this request.
		 * @param string $title  Title stored with the page.
		 * @param string $key    Screen key.
		 * @param int    $id     Page id.
		 */
		return (string) apply_filters( 'usercraft_page_title', (string) $definition['title'], $title, $key, $id );
	}

	/**
	 * The `<title>` of a Usercraft screen, in the language of the visitor.
	 *
	 * @param array<string,string> $parts Title parts.
	 * @return array<string,string>
	 */
	public function title_parts( $parts ) {
		if ( ! is_array( $parts ) || ! isset( $parts['title'] ) || ! is_page() ) {
			return $parts;
		}

		$parts['title'] = $this->screen_title( (string) $parts['title'], (int) get_queried_object_id() );

		return $parts;
	}

	/**
	 * A menu link to a Usercraft screen, in the language of the visitor.
	 *
	 * @param string        $title Menu item title.
	 * @param \WP_Post|null $item  Menu item.
	 * @return string
	 */
	public function menu_title( $title, $item = null ) {
		if ( ! $item instanceof \WP_Post || 'post_type' !== $item->type || 'page' !== $item->object ) {
			return $title;
		}

		return $this->screen_title( $title, (int) $item->object_id );
	}

	/**
	 * Page definitions with defaults filled in.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function definitions() {
		$definitions = array();

		foreach ( Usercraft()->config()->pages() as $key => $definition ) {
			$definition['label']     = isset( $definition['label'] ) ? (string) $definition['label'] : (string) $definition['title'];
			$definition['slug']      = isset( $definition['slug'] ) ? (string) $definition['slug'] : (string) $key;
			$definition['shortcode'] = isset( $definition['shortcode'] ) ? (string) $definition['shortcode'] : '';
			$definition['required']  = ! empty( $definition['required'] );

			$definitions[ $key ] = $definition;
		}

		/**
		 * Filters the Usercraft page definitions.
		 *
		 * @param array<string,array<string,mixed>> $definitions Page definitions.
		 */
		return apply_filters( 'usercraft_page_definitions', $definitions );
	}

	/**
	 * All page keys.
	 *
	 * @return string[]
	 */
	public function keys() {
		return array_keys( $this->definitions() );
	}

	/**
	 * Keys the setup screen treats as required.
	 *
	 * @return string[]
	 */
	public function core_keys() {
		$keys = array();

		foreach ( $this->definitions() as $key => $definition ) {
			if ( $definition['required'] ) {
				$keys[] = $key;
			}
		}

		return $keys;
	}

	/**
	 * One definition.
	 *
	 * @param string $key Page key.
	 * @return array<string,mixed>
	 */
	public function definition( $key ) {
		$definitions = $this->definitions();

		return isset( $definitions[ $key ] ) ? $definitions[ $key ] : array();
	}

	/**
	 * Label for one feature.
	 *
	 * @param string $key Page key.
	 * @return string
	 */
	public function label( $key ) {
		$definition = $this->definition( $key );

		if ( isset( $definition['label'] ) ) {
			return (string) $definition['label'];
		}

		return ucfirst( (string) $key );
	}

	/**
	 * Stored page id for a feature.
	 *
	 * @param string $key Page key.
	 * @return int
	 */
	public function page_id( $key ) {
		return Usercraft()->options()->page_id( $key );
	}

	/**
	 * The assigned page, if it still exists.
	 *
	 * @param string $key Page key.
	 * @return \WP_Post|null
	 */
	public function post( $key ) {
		$id = $this->page_id( $key );

		if ( ! $id ) {
			return null;
		}

		$post = get_post( $id );

		if ( ! $post || 'page' !== $post->post_type || 'trash' === $post->post_status ) {
			return null;
		}

		return $post;
	}

	/**
	 * Store a page id without validating it (used by creation and migration).
	 *
	 * @param string $key Page key.
	 * @param int    $id  Page id.
	 * @return void
	 */
	public function store_page_id( $key, $id ) {
		Usercraft()->options()->set_page_id( $key, absint( $id ) );
	}

	/**
	 * Status of one feature.
	 *
	 * - `assigned`: an existing page was chosen for this feature;
	 * - `created` : Usercraft created the page itself;
	 * - `missing` : a page was chosen but has since been deleted or trashed;
	 * - `review`  : nothing is chosen yet, but a page that looks like it
	 *               belongs to this feature already exists;
	 * - `unset`   : nothing chosen and nothing that looks like it.
	 *
	 * @param string $key Page key.
	 * @return string
	 */
	public function status( $key ) {
		$id = $this->page_id( $key );

		if ( $id ) {
			$post = $this->post( $key );

			if ( ! $post ) {
				return self::STATUS_MISSING;
			}

			return get_post_meta( $post->ID, self::CREATED_META, true ) === $key
				? self::STATUS_CREATED
				: self::STATUS_ASSIGNED;
		}

		if ( $this->suggestion( $key ) ) {
			return self::STATUS_REVIEW;
		}

		return self::STATUS_UNSET;
	}

	/**
	 * Human readable status label.
	 *
	 * @param string $status Status value.
	 * @return string
	 */
	public function status_label( $status ) {
		switch ( $status ) {
			case self::STATUS_ASSIGNED:
				return __( 'An existing page is used', 'usercraft-membership' );
			case self::STATUS_CREATED:
				return __( 'Created by UserCraft', 'usercraft-membership' );
			case self::STATUS_MISSING:
				return __( 'The page was deleted', 'usercraft-membership' );
			case self::STATUS_REVIEW:
				return __( 'A similar page exists — please confirm', 'usercraft-membership' );
			default:
				return __( 'Not set yet', 'usercraft-membership' );
		}
	}

	/**
	 * Is a feature ready to be used?
	 *
	 * @param string $key Page key.
	 * @return bool
	 */
	public function is_ready( $key ) {
		return in_array( $this->status( $key ), array( self::STATUS_ASSIGNED, self::STATUS_CREATED ), true );
	}

	/**
	 * First page that exists and looks like it is not yet linked.
	 *
	 * Only ever a suggestion: a matching slug or a page that already carries
	 * the shortcode. Nothing is assigned automatically.
	 *
	 * @param string $key Page key.
	 * @return int Page id, 0 when there is nothing to suggest.
	 */
	public function suggestion( $key ) {
		$definition = $this->definition( $key );

		if ( ! $definition ) {
			return 0;
		}

		$taken = array_map( 'absint', (array) Usercraft()->options()->get( 'pages', array() ) );

		if ( ! empty( $definition['shortcode'] ) ) {
			foreach ( $this->pages_with_shortcode( $definition['shortcode'] ) as $page_id ) {
				if ( ! in_array( (int) $page_id, $taken, true ) ) {
					return (int) $page_id;
				}
			}
		}

		$by_slug = $this->page_with_slug( (string) $definition['slug'] );

		if ( $by_slug && ! in_array( (int) $by_slug, $taken, true ) ) {
			return (int) $by_slug;
		}

		return 0;
	}

	/**
	 * Existing pages another plugin may already use for Usercraft screens.
	 *
	 * Activation asks before it creates anything: a page already sitting at a
	 * screen's address (or at a common variant another membership plugin uses)
	 * can become that screen's page, with its form replaced by Usercraft's.
	 * Only screens that are not linked yet are offered, and one page is never
	 * offered for two screens.
	 *
	 * @return array<string,int> Screen key => page id.
	 */
	public function migration_candidates() {
		$found = array();
		$used  = array();

		foreach ( $this->keys() as $key ) {
			if ( $this->is_ready( $key ) ) {
				continue;
			}

			$definition = $this->definition( $key );

			if ( ! empty( $definition['shortcode'] ) ) {
				foreach ( $this->pages_with_shortcode( (string) $definition['shortcode'] ) as $page_id ) {
					if ( ! in_array( (int) $page_id, $used, true ) ) {
						$found[ $key ] = (int) $page_id;
						$used[]        = (int) $page_id;
						break;
					}
				}
			}

			if ( isset( $found[ $key ] ) ) {
				continue;
			}

			foreach ( $this->migration_slugs( $key ) as $slug ) {
				$page_id = $this->page_with_slug( $slug );

				if ( $page_id && ! in_array( (int) $page_id, $used, true ) ) {
					$found[ $key ] = (int) $page_id;
					$used[]        = (int) $page_id;
					break;
				}
			}
		}

		/**
		 * Filter the existing pages offered for adoption after activation.
		 *
		 * @param array<string,int> $found Screen key => page id.
		 */
		return apply_filters( 'usercraft_page_migration_candidates', $found );
	}

	/**
	 * Addresses another plugin may have given a screen's page.
	 *
	 * @param string $key Screen key.
	 * @return string[]
	 */
	private function migration_slugs( $key ) {
		$definition = $this->definition( $key );
		$slugs      = $definition ? array( (string) $definition['slug'] ) : array();

		$aliases = array(
			'login'    => array( 'sign-in', 'signin', 'log-in' ),
			'register' => array( 'sign-up', 'signup', 'registration' ),
			'password' => array( 'lostpassword', 'lost-password', 'password-reset', 'reset-password' ),
			'user'     => array( 'member-profile', 'user-profile' ),
			'account'  => array( 'my-account', 'member-account' ),
		);

		if ( isset( $aliases[ $key ] ) ) {
			$slugs = array_merge( $slugs, $aliases[ $key ] );
		}

		/**
		 * Filter the addresses searched for a page another plugin already made.
		 *
		 * @param string[] $slugs Addresses without slashes.
		 * @param string   $key   Screen key.
		 */
		return array_values( array_unique( array_filter( array_map( 'sanitize_title', (array) apply_filters( 'usercraft_page_migration_slugs', $slugs, $key ) ) ) ) );
	}

	/**
	 * Remember the pages the owner still has to answer about.
	 *
	 * @param array<string,int> $candidates Screen key => page id.
	 * @return void
	 */
	public function queue_migration( array $candidates ) {
		if ( ! $candidates ) {
			$this->clear_migration();
			return;
		}

		update_option(
			self::MIGRATION_OPTION,
			array(
				'pages'    => $candidates,
				'time'     => time(),
				'deferred' => 0,
			),
			false
		);
	}

	/**
	 * Put the question off until the owner looks for it.
	 *
	 * The pages and the screens stay untouched and the question stays open;
	 * only the dashboard notice stops nagging. The same question is rendered
	 * again on Settings → Pages, so the answer can be given from there.
	 *
	 * @return void
	 */
	public function defer_migration() {
		$stored = get_option( self::MIGRATION_OPTION, array() );

		if ( ! is_array( $stored ) || empty( $stored['pages'] ) || ! is_array( $stored['pages'] ) ) {
			return;
		}

		$stored['deferred'] = time();

		update_option( self::MIGRATION_OPTION, $stored, false );
	}

	/**
	 * Was the question postponed by the owner?
	 *
	 * @return bool
	 */
	public function migration_deferred() {
		$stored = get_option( self::MIGRATION_OPTION, array() );

		return is_array( $stored ) && ! empty( $stored['deferred'] );
	}

	/**
	 * The pending question, without screens that have been answered since.
	 *
	 * @return array<string,int> Screen key => page id.
	 */
	public function pending_migration() {
		$stored = get_option( self::MIGRATION_OPTION, array() );

		if ( ! is_array( $stored ) || empty( $stored['pages'] ) || ! is_array( $stored['pages'] ) ) {
			return array();
		}

		$out = array();

		foreach ( $stored['pages'] as $key => $page_id ) {
			$key     = sanitize_key( $key );
			$page_id = absint( $page_id );

			if ( ! $key || ! $page_id || $this->is_ready( $key ) || ! $this->definition( $key ) || ! get_post( $page_id ) ) {
				continue;
			}

			$out[ $key ] = $page_id;
		}

		if ( ! $out ) {
			$this->clear_migration();
		}

		return $out;
	}

	/**
	 * Drop the pending question.
	 *
	 * @return void
	 */
	public function clear_migration() {
		delete_option( self::MIGRATION_OPTION );
	}

	/**
	 * A published page using an English slug.
	 *
	 * @param string $slug Slug.
	 * @return int Page id, 0 when free.
	 */
	public function page_with_slug( $slug ) {
		$slug = sanitize_title( $slug );

		if ( '' === $slug ) {
			return 0;
		}

		$found = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'name'             => $slug,
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);

		return $found ? (int) $found[0] : 0;
	}

	/**
	 * Pages whose content contains a shortcode.
	 *
	 * @param string $shortcode Shortcode, brackets included.
	 * @return int[]
	 */
	public function pages_with_shortcode( $shortcode ) {
		$shortcode = (string) $shortcode;

		if ( '' === $shortcode ) {
			return array();
		}

		$found = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				's'                => $shortcode,
				'posts_per_page'   => 20,
				'fields'           => 'ids',
				'suppress_filters' => false,
			)
		);

		// `s` is a full-text search: keep only pages that really carry it.
		return array_values(
			array_filter(
				array_map( 'absint', $found ),
				static function ( $page_id ) use ( $shortcode ) {
					$post = get_post( $page_id );
					return $post && false !== strpos( (string) $post->post_content, $shortcode );
				}
			)
		);
	}

	/**
	 * Shortcodes from other membership plugins found on a page.
	 *
	 * Used for warnings only — no content is ever edited because of this.
	 *
	 * @param \WP_Post|int $page Page or page id.
	 * @return array<int,array<string,string>> Rows of plugin/shortcode pairs.
	 */
	public function foreign_conflicts( $page ) {
		$post = $page instanceof \WP_Post ? $page : get_post( $page );

		if ( ! $post ) {
			return array();
		}

		$content = $this->without_code_samples( (string) $post->post_content );
		$found   = array();

		foreach ( $this->foreign_markers() as $plugin => $markers ) {
			foreach ( (array) $markers as $marker ) {
				if ( '' !== $marker && false !== stripos( $content, $marker ) ) {
					$found[] = array(
						'plugin'    => $plugin,
						'shortcode' => $marker,
					);
					break;
				}
			}
		}

		/**
		 * Filters the extra warnings shown for a Usercraft page.
		 *
		 * @param array<int,array<string,string>> $found Conflict rows.
		 * @param \WP_Post                        $post  Page being inspected.
		 */
		return apply_filters( 'usercraft_page_conflicts', $found, $post );
	}

	/**
	 * Shortcodes of *other* Usercraft screens found on a page.
	 *
	 * Two Usercraft forms on one page means two forms — or two login boxes —
	 * are rendered at once, which is nearly always a mistake.
	 *
	 * @param \WP_Post|int $page    Page or page id.
	 * @param string       $key     The screen this page is meant for.
	 * @return string[] Shortcodes.
	 */
	public function other_usercraft_shortcodes( $page, $key ) {
		$post = $page instanceof \WP_Post ? $page : get_post( $page );

		if ( ! $post ) {
			return array();
		}

		$content = $this->without_code_samples( (string) $post->post_content );
		$found   = array();

		foreach ( $this->definitions() as $other_key => $definition ) {
			if ( $other_key === $key || empty( $definition['shortcode'] ) ) {
				continue;
			}

			if ( false !== strpos( $content, (string) $definition['shortcode'] ) ) {
				$found[] = (string) $definition['shortcode'];
			}
		}

		return $found;
	}

	/**
	 * What to tell somebody who just pointed a screen at a page.
	 *
	 * Worth saying once, in one place: a page that carries another plugin's form
	 * keeps it, and a page that renders a second Usercraft form shows two forms.
	 * Both the setup screen and the Pages list report exactly this, with the same
	 * words, so the message never depends on where the choice was made.
	 *
	 * @param string   $key  The screen the page was chosen for.
	 * @param \WP_Post $post Page that was chosen.
	 * @return string[] Messages.
	 */
	public function assignment_warnings( $key, $post ) {
		if ( ! $post instanceof \WP_Post ) {
			return array();
		}

		$warnings = array();

		foreach ( $this->foreign_conflicts( $post ) as $conflict ) {
			$warnings[] = sprintf(
				/* translators: 1: Usercraft screen name, 2: plugin name, 3: page title. */
				__( '“%1$s” now points at “%3$s”, which also contains a %2$s form. Both forms may appear on that page.', 'usercraft-membership' ),
				$this->label( $key ),
				$conflict['plugin'],
				get_the_title( $post )
			);
		}

		foreach ( $this->other_usercraft_shortcodes( $post, $key ) as $other ) {
			$warnings[] = sprintf(
				/* translators: 1: page title, 2: other Usercraft shortcode. */
				__( '“%1$s” also contains %2$s, so two UserCraft forms would be rendered on that page.', 'usercraft-membership' ),
				get_the_title( $post ),
				$other
			);
		}

		return $warnings;
	}

	/**
	 * Content with examples taken out.
	 *
	 * A page that *documents* a shortcode — inside `<code>`, `<pre>` or an HTML
	 * comment — does not render it. Reading those mentions as live shortcodes
	 * would report the page as a conflict and, worse, a confirmed replacement
	 * would rewrite the code sample instead of a form.
	 *
	 * Block markup is dropped too: the shortcode itself sits between the
	 * `<!-- wp:shortcode -->` comments, so it survives this and is still found.
	 *
	 * @param string $content Raw post content.
	 * @return string Content with code samples blanked out.
	 */
	public function without_code_samples( $content ) {
		$content = (string) $content;
		$content = (string) preg_replace( '/<!--.*?-->/s', ' ', $content );

		return (string) preg_replace( '#<(code|pre)\b[^>]*>.*?</\1>#is', ' ', $content );
	}

	/**
	 * Replace the first live instance of another plugin's shortcode.
	 *
	 * Only the first one outside a code sample is swapped, so a page that shows
	 * an example next to a live form keeps its example.
	 *
	 * @param string $content     Raw post content.
	 * @param string $marker      Foreign shortcode marker, e.g. `[um_login`.
	 * @param string $replacement Usercraft shortcode to put in its place.
	 * @return string New content, unchanged when only examples mention the marker.
	 */
	public function replace_foreign_shortcode( $content, $marker, $replacement ) {
		$content  = (string) $content;
		$marker   = ltrim( (string) $marker, '[' );
		$pattern  = '/\[' . preg_quote( $marker, '/' ) . '[^\]]*\]/i';
		$segments = preg_split(
			'#(<!--.*?-->|<(?:code|pre)\b[^>]*>.*?</(?:code|pre)>)#is',
			$content,
			-1,
			PREG_SPLIT_DELIM_CAPTURE
		);

		if ( ! is_array( $segments ) ) {
			return $content;
		}

		$replaced = false;

		foreach ( $segments as $index => $segment ) {
			// Odd positions are the code samples kept aside above.
			if ( 1 === $index % 2 ) {
				continue;
			}

			if ( $replaced || ! preg_match( $pattern, $segment ) ) {
				continue;
			}

			$segments[ $index ] = (string) preg_replace( $pattern, $replacement, $segment, 1 );
			$replaced           = true;
		}

		return $replaced ? implode( '', $segments ) : $content;
	}

	/**
	 * Markers of other membership plugins, keyed by plugin name.
	 *
	 * @return array<string,string[]>
	 */
	public function foreign_markers() {
		/**
		 * Filters the shortcode markers scanned for on Usercraft pages.
		 *
		 * @param array<string,string[]> $markers Markers keyed by plugin name.
		 */
		return apply_filters(
			'usercraft_page_foreign_shortcodes',
			array(
				'Ultimate Member'      => array( '[ultimatemember', '[um_' ),
				'ProfilePress'         => array( '[profilepress', '[pp-' ),
				'Theme My Login'       => array( '[theme-my-login' ),
				'WP User Frontend'     => array( '[wpuf_' ),
				'Paid Memberships Pro' => array( '[pmpro_' ),
				'MemberPress'          => array( '[mepr-' ),
				'WP-Members'           => array( '[wpmem_form', '[wpmem_profile' ),
				'Simple Membership'    => array( '[swpm_login_form', '[swpm_registration_form', '[swpm_profile_form' ),
				'Profile Builder'      => array( '[wppb-login', '[wppb-register' ),
				'UsersWP'              => array( '[uwp_login', '[uwp_register', '[uwp_account', '[uwp_profile' ),
				'WishList Member'      => array( '[wlm_loginform', '[wlm_profileform' ),
				'Restrict Content Pro' => array( '[register_form', '[login_form' ),
				'LifterLMS'            => array( '[lifterlms_my_account', '[lifterlms_checkout' ),
				'Tutor LMS'            => array( '[tutor_login', '[tutor_dashboard', '[tutor_student_registration_form' ),
				'LearnDash'            => array( '[learndash', '[ld_' ),
				'bbPress'              => array( '[bbp-' ),
				'WooCommerce'          => array( '[woocommerce_' ),
				'WP Recipe Maker'      => array( '[wprm-recipe' ),
			)
		);
	}

	/**
	 * Which plugin a page belongs to.
	 *
	 * The page picker writes this behind every option — “Contact — Contact Form
	 * 7”, a fresh screen page as “Login — Usercraft” — so the person choosing a
	 * page sees what it was made with before pointing a screen at it. An empty
	 * string means no plugin left a trace: the page was made by hand.
	 *
	 * @param \WP_Post|int $page Page or page id.
	 * @return string Plugin name, or an empty string.
	 */
	public function page_creator( $page ) {
		$post = $page instanceof \WP_Post ? $page : get_post( $page );

		if ( ! $post ) {
			return '';
		}

		$content = $this->without_code_samples( (string) $post->post_content );
		$creator = '';

		// Pages Usercraft created carry its mark; pages it was added to carry
		// its shortcode. Both are Usercraft pages.
		$marked = (string) get_post_meta( $post->ID, self::CREATED_META, true );
		if ( $marked && $this->definition( $marked ) ) {
			$creator = 'UserCraft';
		}

		if ( ! $creator ) {
			foreach ( $this->definitions() as $definition ) {
				if ( ! empty( $definition['shortcode'] ) && false !== stripos( $content, (string) $definition['shortcode'] ) ) {
					$creator = 'UserCraft';
					break;
				}
			}
		}

		if ( ! $creator ) {
			foreach ( $this->creator_markers() as $plugin => $markers ) {
				foreach ( (array) $markers as $marker ) {
					if ( '' !== $marker && false !== stripos( $content, $marker ) ) {
						$creator = (string) $plugin;
						break 2;
					}
				}
			}
		}

		// Block plugins write their blocks into the raw content as HTML
		// comments, which the code-sample filter above has rightly stripped
		// away, so those markers are read from the raw content with only the
		// code samples removed.
		if ( ! $creator ) {
			$raw = (string) preg_replace( '#<(?:code|pre)\b[^>]*>.*?</(?:code|pre)>#is', ' ', (string) $post->post_content );

			foreach ( $this->block_markers() as $block => $plugin ) {
				if ( '' !== $block && false !== stripos( $raw, $block ) ) {
					$creator = (string) $plugin;
					break;
				}
			}
		}

		// Page builders leave their hand in post meta, not in the content.
		if ( ! $creator ) {
			foreach ( $this->builder_markers() as $meta => $plugin ) {
				if ( '' !== (string) get_post_meta( $post->ID, $meta, true ) ) {
					$creator = (string) $plugin;
					break;
				}
			}
		}

		/**
		 * Filter the plugin a page is attributed to in the page picker.
		 *
		 * @param string   $creator Plugin name, empty when none was found.
		 * @param \WP_Post $post    Page.
		 */
		return (string) apply_filters( 'usercraft_page_creator', $creator, $post );
	}

	/**
	 * Shortcode markers that name the plugin a page was made with.
	 *
	 * The membership plugins from foreign_markers() come first (those are the
	 * ones a Usercraft screen might replace), followed by the common form,
	 * booking, shop, events and mailing plugins whose pages site owners point
	 * screens at.
	 *
	 * @return array<string,string[]> Markers keyed by plugin name.
	 */
	public function creator_markers() {
		$markers = array_merge(
			$this->foreign_markers(),
			array(
				'Contact Form 7'   => array( '[contact-form-7' ),
				'WPForms'          => array( '[wpforms' ),
				'Gravity Forms'    => array( '[gravityform' ),
				'Formidable Forms' => array( '[formidable' ),
				'Ninja Forms'      => array( '[ninja_forms', '[ninja-forms' ),
				'Fluent Forms'     => array( '[fluentform' ),
				'JetFormBuilder'   => array( '[jetformbuilder' ),
				'Caldera Forms'    => array( '[caldera_form' ),
				'GiveWP'           => array( '[give_form', '[give_goal' ),
				'MailPoet'         => array( '[mailpoet' ),
				'Forminator'       => array( '[forminator_form', '[forminator' ),
				'Everest Forms'    => array( '[everest_form', '[everest_forms' ),
				'weForms'          => array( '[weforms' ),
				'Quform'           => array( '[quform' ),
				'Newsletter'       => array( '[newsletter_form', '[newsletter' ),
				'Amelia'           => array( '[ameliastepbooking', '[ameliacustomerpanel' ),
				'LatePoint'        => array( '[latepoint_' ),
				'Bookly'           => array( '[bookly-' ),
				'Events Calendar'  => array( '[tribe_events' ),
				'WPBakery'         => array( '[vc_row', '[vc_column' ),
				'Sensei LMS'       => array( '[sensei_courses', '[sensei_user_courses' ),
			)
		);

		/**
		 * Filter the markers that name a page's plugin.
		 *
		 * @param array<string,string[]> $markers Markers keyed by plugin name.
		 */
		return apply_filters( 'usercraft_page_creator_markers', $markers );
	}

	/**
	 * Page builders, recognised by the post meta they leave behind.
	 *
	 * @return array<string,string> Post meta key => plugin name.
	 */
	public function builder_markers() {
		/**
		 * Filter the post meta that identifies a page builder.
		 *
		 * @param array<string,string> $markers Meta key => plugin name.
		 */
		return apply_filters(
			'usercraft_page_builder_markers',
			array(
				'_elementor_edit_mode'   => 'Elementor',
				'_fl_builder'            => 'Beaver Builder',
				'_divi_builder'          => 'Divi',
				'_brizy_edit_mode'       => 'Brizy',
				'_wpb_vc_js_status'      => 'WPBakery',
				'_bricks_page_content_2' => 'Bricks',
			)
		);
	}

	/**
	 * Block plugins, recognised by the block comments in the raw content.
	 *
	 * without_code_samples() drops every HTML comment — rightly, because a
	 * commented-out shortcode is documentation, not a form — but a page built
	 * out of blocks stores its very structure in those comments, so
	 * page_creator() reads these markers from the raw content with only the
	 * code samples taken out.
	 *
	 * @return array<string,string> Block name marker => plugin name.
	 */
	public function block_markers() {
		/**
		 * Filter the block markers that identify a block plugin.
		 *
		 * @param array<string,string> $markers Block name marker => plugin name.
		 */
		return apply_filters(
			'usercraft_page_block_markers',
			array(
				'<!-- wp:generateblocks/' => 'GenerateBlocks',
				'<!-- wp:stackable/'      => 'Stackable',
				'<!-- wp:woocommerce/'    => 'WooCommerce',
			)
		);
	}

	/**
	 * The warnings a chosen page shows under its row.
	 *
	 * One home for both readers: the settings screen prints them when it
	 * renders, and the live check answers with them while saving waits — so the
	 * same page always gets the same words, wherever it was picked.
	 *
	 * @param string       $key      Screen the page was chosen for.
	 * @param \WP_Post|int $post     Page to describe.
	 * @param array|null   $conflicts Precomputed foreign conflicts (null: look them up).
	 * @param array|null   $extra    Precomputed extra Usercraft shortcodes (null: look them up).
	 * @return string[] Messages, translated.
	 */
	public function row_warnings( $key, $post, $conflicts = null, $extra = null ) {
		$post = $post instanceof \WP_Post ? $post : get_post( $post );

		if ( ! $post ) {
			return array();
		}

		$title = (string) get_the_title( $post );

		if ( null === $conflicts ) {
			$conflicts = $this->foreign_conflicts( $post );
		}
		if ( null === $extra ) {
			$extra = $this->other_usercraft_shortcodes( $post, $key );
		}

		$warnings = array();

		if ( $conflicts ) {
			$plugins = array();
			foreach ( (array) $conflicts as $conflict ) {
				$plugins[] = sprintf( '%1$s (%2$s)', $conflict['plugin'], $conflict['shortcode'] );
			}

			$warnings[] = sprintf(
				/* translators: 1: page title, 2: list of plugins and their shortcodes. */
				__( 'This page also contains a form from another plugin: %2$s. Both forms may appear on “%1$s”.', 'usercraft-membership' ),
				$title,
				implode( ', ', $plugins )
			);
		}

		if ( $extra ) {
			$warnings[] = sprintf(
				/* translators: 1: page title, 2: list of Usercraft shortcodes. */
				__( '“%1$s” also contains %2$s, so more than one UserCraft form would be shown on that page.', 'usercraft-membership' ),
				$title,
				implode( ', ', (array) $extra )
			);
		}

		return $warnings;
	}

	/**
	 * Point a feature at an existing page.
	 *
	 * Content is never touched: the page only becomes the place where the
	 * Usercraft form is rendered. Passing 0 (or a page id that no longer
	 * exists) clears the selection.
	 *
	 * @param string $key     Page key.
	 * @param int    $page_id Page id, 0 to clear.
	 * @return true|\WP_Error
	 */
	public function assign( $key, $page_id ) {
		if ( ! isset( $this->definitions()[ $key ] ) ) {
			return new \WP_Error( 'usercraft_page_unknown', __( 'Unknown UserCraft screen.', 'usercraft-membership' ) );
		}

		$page_id = absint( $page_id );

		if ( ! $page_id ) {
			$this->store_page_id( $key, 0 );
			return true;
		}

		$post = get_post( $page_id );

		if ( ! $post || 'page' !== $post->post_type || 'trash' === $post->post_status ) {
			return new \WP_Error(
				'usercraft_page_missing',
				__( 'That page does not exist any more. Pick another page or create a new one.', 'usercraft-membership' )
			);
		}

		$owner = $this->owner_of( $page_id );

		if ( $owner && $owner !== $key ) {
			return new \WP_Error(
				'usercraft_page_in_use',
				sprintf(
					/* translators: 1: Usercraft screen name, 2: other Usercraft screen name. */
					__( 'This page is already used for “%1$s”. Each UserCraft screen needs its own page, otherwise “%2$s” would disappear from the site.', 'usercraft-membership' ),
					$this->label( $owner ),
					$this->label( $key )
				)
			);
		}

		$this->store_page_id( $key, $page_id );

		return true;
	}

	/**
	 * Which screen a page is assigned to.
	 *
	 * @param int $page_id Page id.
	 * @return string Page key, empty when unassigned.
	 */
	public function owner_of( $page_id ) {
		$page_id  = absint( $page_id );
		$assigned = (array) Usercraft()->options()->get( 'pages', array() );

		foreach ( $assigned as $key => $id ) {
			if ( absint( $id ) === $page_id ) {
				return (string) $key;
			}
		}

		return '';
	}

	/**
	 * What choosing a page would do to it.
	 *
	 * The caller uses this to decide between linking (the shortcode is already
	 * there), adding the shortcode, or asking for confirmation because another
	 * plugin's form sits on the page.
	 *
	 * @param string $key     Page key.
	 * @param int    $page_id Page id.
	 * @return array<string,mixed>
	 */
	public function assignment_plan( $key, $page_id ) {
		$plan = array(
			'key'           => (string) $key,
			'page'          => null,
			'title'         => '',
			'exists'        => false,
			'owner'         => '',
			'has_shortcode' => false,
			'foreign'       => array(),
			'action'        => 'invalid',
		);

		if ( ! isset( $this->definitions()[ $key ] ) ) {
			return $plan;
		}

		$page_id = absint( $page_id );

		if ( ! $page_id ) {
			$plan['action'] = 'clear';
			return $plan;
		}

		$post = get_post( $page_id );

		if ( ! $post || 'page' !== $post->post_type || 'trash' === $post->post_status ) {
			return $plan;
		}

		$plan['page']          = $post;
		$plan['title']         = (string) get_the_title( $post );
		$plan['exists']        = true;
		$plan['owner']         = $this->owner_of( $page_id );
		$plan['has_shortcode'] = $this->has_shortcode( $post, $key );
		$plan['foreign']       = $this->foreign_conflicts( $post );

		if ( $plan['owner'] && $plan['owner'] !== $key ) {
			$plan['action'] = 'in_use';
		} elseif ( $plan['has_shortcode'] ) {
			$plan['action'] = 'link';
		} elseif ( $plan['foreign'] ) {
			$plan['action'] = 'confirm';
		} else {
			$plan['action'] = 'embed';
		}

		return $plan;
	}

	/**
	 * What a chosen page still needs from the site owner.
	 *
	 * One word, shared by the rendered row and the live check so both always
	 * offer the same buttons:
	 *  - `link`    — the page already renders this screen's form;
	 *  - `embed`   — the form has to be added to the page;
	 *  - `confirm` — the page carries another plugin's form, so Usercraft and
	 *                the owner have to agree on what happens to it;
	 *  - `in_use`  — a different Usercraft screen owns that page;
	 *  - `missing` — the page is gone.
	 *
	 * @param string       $key  Screen the page was chosen for.
	 * @param \WP_Post|int $page Page that was chosen.
	 * @return string
	 */
	public function needs( $key, $page ) {
		$plan = $this->assignment_plan( $key, $page instanceof \WP_Post ? $page->ID : $page );

		switch ( $plan['action'] ) {
			case 'link':
			case 'embed':
			case 'confirm':
			case 'in_use':
				return $plan['action'];
			case 'clear':
				return 'unset';
		}

		return 'missing';
	}

	/**
	 * Does a page already render this screen's form?
	 *
	 * Code samples are ignored: a page that documents the shortcode does not
	 * render it, and must not be mistaken for a page that does.
	 *
	 * @param \WP_Post|int $page Page or page id.
	 * @param string       $key  Page key.
	 * @return bool
	 */
	public function has_shortcode( $page, $key ) {
		$post       = $page instanceof \WP_Post ? $page : get_post( $page );
		$definition = $this->definition( $key );

		if ( ! $post || empty( $definition['shortcode'] ) ) {
			return false;
		}

		return false !== strpos( $this->without_code_samples( (string) $post->post_content ), (string) $definition['shortcode'] );
	}

	/**
	 * Add this screen's shortcode to a page that does not have it yet.
	 *
	 * This is the step that makes the chosen page actually render the form. The
	 * shortcode is appended, so whatever else the page already shows stays
	 * where it is. A page that already carries the shortcode is left alone.
	 *
	 * @param string       $key  Page key.
	 * @param \WP_Post|int $page Page or page id.
	 * @return bool
	 */
	public function embed_shortcode( $key, $page ) {
		$post       = $page instanceof \WP_Post ? $page : get_post( $page );
		$definition = $this->definition( $key );

		if ( ! $post || empty( $definition['shortcode'] ) || $this->has_shortcode( $post, $key ) ) {
			return (bool) $post;
		}

		$content  = rtrim( (string) $post->post_content );
		$content .= ( '' === $content ? '' : "\n\n" ) . (string) $definition['shortcode'];

		$result = wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => $content,
			),
			true
		);

		return ! is_wp_error( $result ) && (bool) $result;
	}

	/**
	 * Swap another plugin's form on a page for this screen's shortcode.
	 *
	 * Only runs on an explicit, confirmed request. The page's content is stored
	 * first, so the change can be undone from *Settings → Pages*.
	 *
	 * @param string       $key  Page key.
	 * @param \WP_Post|int $page Page or page id.
	 * @return bool
	 */
	public function replace_foreign_content( $key, $page ) {
		$post       = $page instanceof \WP_Post ? $page : get_post( $page );
		$definition = $this->definition( $key );

		if ( ! $post || empty( $definition['shortcode'] ) ) {
			return false;
		}

		$original = (string) $post->post_content;
		$content  = $original;
		$replaced = false;

		foreach ( $this->foreign_conflicts( $post ) as $conflict ) {
			$next = $this->replace_foreign_shortcode( $content, (string) $conflict['shortcode'], (string) $definition['shortcode'] );

			if ( $next !== $content ) {
				$content  = $next;
				$replaced = true;
				break;
			}
		}

		if ( ! $replaced ) {
			return false;
		}

		// Keep the oldest copy: a second replacement still restores the page as
		// it was before Usercraft ever touched it.
		if ( ! get_post_meta( $post->ID, self::BACKUP_META, true ) ) {
			update_post_meta( $post->ID, self::BACKUP_META, $original );
			update_post_meta( $post->ID, self::BACKUP_TIME_META, (string) current_time( 'mysql' ) );
		}

		$result = wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => $content,
			),
			true
		);

		return ! is_wp_error( $result ) && (bool) $result;
	}

	/**
	 * Make an existing page the home of a screen.
	 *
	 * Only runs on the owner's explicit answer to the activation question.
	 * Another plugin's form is swapped for this screen's shortcode — with the
	 * previous content stored first, exactly like a confirmed replacement on
	 * Settings → Pages — and a page without a form simply gets the shortcode.
	 *
	 * @param string $key     Screen key.
	 * @param int    $page_id Page id.
	 * @return bool
	 */
	public function adopt( $key, $page_id ) {
		$post = get_post( absint( $page_id ) );

		if ( ! $post || 'page' !== $post->post_type || 'trash' === $post->post_status || ! $this->definition( $key ) ) {
			return false;
		}

		$owner = $this->owner_of( $post->ID );

		if ( $owner && $owner !== $key ) {
			return false;
		}

		if ( $this->foreign_conflicts( $post ) ) {
			// A shortcode that cannot be found in the stored content falls back
			// to adding Usercraft's form next to it instead of losing the page.
			if ( ! $this->replace_foreign_content( $key, $post ) ) {
				$this->embed_shortcode( $key, $post );
			}
		} else {
			$this->embed_shortcode( $key, $post );
		}

		return true === $this->assign( $key, $post->ID );
	}

	/**
	 * Put a stored copy back into a page.
	 *
	 * @param \WP_Post|int $page Page or page id.
	 * @return bool
	 */
	public function restore_content( $page ) {
		$post = $page instanceof \WP_Post ? $page : get_post( $page );

		if ( ! $post ) {
			return false;
		}

		$backup = get_post_meta( $post->ID, self::BACKUP_META, true );

		if ( ! is_string( $backup ) || '' === $backup ) {
			return false;
		}

		$result = wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => $backup,
			),
			true
		);

		delete_post_meta( $post->ID, self::BACKUP_META );
		delete_post_meta( $post->ID, self::BACKUP_TIME_META );

		return ! is_wp_error( $result ) && (bool) $result;
	}

	/**
	 * Create a page for a feature.
	 *
	 * The slug is always English and independent of the title: on a Persian
	 * site a translated title would otherwise become a non-Latin address. When
	 * the wanted slug is taken the content of the existing page is left alone
	 * and a free numbered slug is used instead.
	 *
	 * @param string $key Page key.
	 * @return array<string,mixed>|\WP_Error
	 */
	public function create( $key ) {
		$definition = $this->definition( $key );

		if ( ! $definition ) {
			return new \WP_Error( 'usercraft_page_unknown', __( 'Unknown UserCraft screen.', 'usercraft-membership' ) );
		}

		// Creating is always an explicit request from a person (the per-row
		// button on Settings → Pages). A screen that already points at a page
		// gets a fresh one and is repointed; the old page is left untouched.
		$wanted = sanitize_title( (string) $definition['slug'] );

		if ( '' === $wanted ) {
			$wanted = sanitize_title( (string) $key );
		}

		$slug  = $wanted;
		$owner = $this->page_with_slug( $slug );
		$n     = 1;

		while ( $owner && $n < 20 ) {
			++$n;
			$slug  = $wanted . '-' . $n;
			$owner = $this->page_with_slug( $slug );
		}

		$page_id = wp_insert_post(
			array(
				'post_title'     => (string) $definition['title'],
				'post_content'   => (string) $definition['content'],
				'post_status'    => 'publish',
				'post_type'      => 'page',
				'post_name'      => $slug,
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			return new \WP_Error(
				'usercraft_page_create_failed',
				sprintf(
					/* translators: 1: Usercraft screen name, 2: error message from WordPress. */
					__( 'The %1$s page could not be created: %2$s', 'usercraft-membership' ),
					$this->label( $key ),
					$page_id->get_error_message()
				),
				$page_id
			);
		}

		if ( ! $page_id ) {
			return new \WP_Error(
				'usercraft_page_create_failed',
				sprintf(
					/* translators: %s: Usercraft screen name. */
					__( 'The %s page could not be created.', 'usercraft-membership' ),
					$this->label( $key )
				)
			);
		}

		update_post_meta( $page_id, self::CREATED_META, $key );
		$this->store_page_id( $key, $page_id );

		$created = get_post( $page_id );

		return array(
			'id'        => (int) $page_id,
			'slug'      => $created ? (string) $created->post_name : $slug,
			'requested' => $wanted,
			'fallback'  => $created ? ( (string) $created->post_name !== $wanted ) : false,
			'owner'     => $owner ? (int) $owner : 0,
		);
	}

	/**
	 * The page picker for one screen.
	 *
	 * `wp_dropdown_pages()` prints nothing at all when the site has no pages,
	 * which leaves the row looking broken on a brand-new install. In that case a
	 * disabled picker is returned instead, so the row still reads as "choose a
	 * page" and says why there is nothing to choose yet.
	 *
	 * @param string $key      Page key.
	 * @param int    $selected Currently chosen page id.
	 * @return string Safe HTML.
	 */
	public function page_dropdown( $key, $selected = 0 ) {
		$markup = wp_dropdown_pages(
			array(
				'name'              => esc_attr( 'usercraft_pages[' . sanitize_key( (string) $key ) . ']' ),
				'id'                => esc_attr( 'uc-page-' . sanitize_key( (string) $key ) ),
				'selected'          => absint( $selected ),
				'show_option_none'  => esc_html__( '— Select a page —', 'usercraft-membership' ),
				'option_none_value' => 0,
				'echo'              => false,
			)
		);

		if ( '' !== trim( (string) $markup ) ) {
			// Every option says which plugin made that page, so a form from another
			// plugin is visible before it is chosen, not only after.
			return (string) preg_replace_callback(
				'/<option[^>]*value="(\d+)"[^>]*>.*?<\/option>/s',
				function ( $matches ) {
					$creator = $this->page_creator( (int) $matches[1] );

					if ( ! $creator ) {
						return $matches[0];
					}

					$end = strrpos( $matches[0], '</option>' );

					return substr( $matches[0], 0, $end )
						. ' — ' . esc_html( $creator )
						. '</option>';
				},
				(string) $markup
			);
		}

		return sprintf(
			'<select name="%1$s" id="%2$s" disabled="disabled"><option value="0">%3$s</option></select> <span class="description">%4$s</span>',
			esc_attr( 'usercraft_pages[' . $key . ']' ),
			esc_attr( 'uc-page-' . $key ),
			esc_html__( '— Select a page —', 'usercraft-membership' ),
			esc_html__( 'This site has no pages yet — use “Create a new page” to make one.', 'usercraft-membership' )
		);
	}

	/**
	 * Create every page the site is still missing and report what happened.
	 *
	 * Runs on activation, and again whenever the site owner asks for it. A
	 * screen that already points at a page is skipped, so running it twice
	 * creates nothing twice. A screen whose English address is already taken by
	 * a page Usercraft did not create is *not* given a second page: it is put in
	 * `review`, so the site owner chooses that page on *Settings → Pages* and
	 * the shortcode is added there.
	 *
	 * @param string[] $skip Screens left alone because the owner is being asked
	 *                       about an existing page (the activation notice).
	 * @return array{created:int[],review:string[],errors:array<string,string>,notices:array<int,array<string,string>>}
	 */
	public function create_missing( $skip = array() ) {
		$created = array();
		$review  = array();
		$errors  = array();
		$notices = array();
		$skip    = array_map( 'sanitize_key', (array) $skip );

		// A site with public profiles switched off needs the account page and
		// nothing beside it, so the profile screen is never created there — no
		// page is left behind for a screen that only redirects to the account.
		if ( ! Usercraft()->options()->get( 'profile_enabled', 1 ) ) {
			$skip[] = 'user';
		}

		foreach ( $this->keys() as $key ) {
			if ( in_array( $key, $skip, true ) || $this->is_ready( $key ) ) {
				continue;
			}

			// An existing page that looks like this screen is never duplicated:
			// only a person can decide that it is the right one.
			if ( $this->suggestion( $key ) ) {
				$review[] = $key;
				continue;
			}

			$out = $this->create_one( $key );

			if ( $out['id'] ) {
				$created[] = (int) $out['id'];
			}

			if ( is_wp_error( $out['error'] ) ) {
				$errors[ $key ] = $out['error']->get_error_message();
			}

			$notices = array_merge( $notices, $out['notices'] );
		}

		if ( $created ) {
			// Page → rewrite rules: a new page may have introduced a URL, and the
			// rule of the profile screen names the page it belongs to.
			usercraft_refresh_rewrite_rules();
		}

		return array(
			'created' => $created,
			'review'  => $review,
			'errors'  => $errors,
			'notices' => $notices,
		);
	}

	/**
	 * Create one page and describe the outcome in words.
	 *
	 * Both admin screens say the same thing about the same event, so the wording
	 * lives here: callers only have to print `notices` and look at `error`.
	 *
	 * @param string $key Page key.
	 * @return array{key:string,id:int,error:\WP_Error|null,notices:array<int,array<string,string>>}
	 */
	public function create_one( $key ) {
		$out = array(
			'key'     => (string) $key,
			'id'      => 0,
			'error'   => null,
			'notices' => array(),
		);

		if ( ! $this->definition( $key ) ) {
			$out['error'] = new \WP_Error( 'usercraft_page_unknown', __( 'Unknown UserCraft screen.', 'usercraft-membership' ) );
		} else {
			$result = $this->create( $key );

			if ( is_wp_error( $result ) ) {
				$out['error'] = $result;
			} elseif ( ! empty( $result['fallback'] ) ) {
				$out['id']        = (int) $result['id'];
				$out['notices'][] = array(
					'type'    => 'warning',
					'message' => sprintf(
						/* translators: 1: Usercraft screen name, 2: requested slug, 3: slug that was used, 4: title of the page that owns the slug. */
						__( 'The %1$s page was created, but the slug “%2$s” is already used by “%4$s”, so the address “%3$s” was used instead. The existing page was not changed.', 'usercraft-membership' ),
						$this->label( $key ),
						$result['requested'],
						$result['slug'],
						$result['owner'] ? get_the_title( $result['owner'] ) : __( 'another page', 'usercraft-membership' )
					),
				);
			} else {
				$out['id']        = (int) $result['id'];
				$out['notices'][] = array(
					'type'    => 'success',
					'message' => sprintf(
						/* translators: 1: Usercraft screen name, 2: page slug. */
						__( 'The %1$s page was created at “/%2$s”.', 'usercraft-membership' ),
						$this->label( $key ),
						$result['slug']
					),
				);
			}
		}

		if ( is_wp_error( $out['error'] ) ) {
			$out['notices'][] = array(
				'type'    => 'error',
				'message' => $out['error']->get_error_message(),
			);
		}

		return $out;
	}

	/**
	 * Record that a page created by Usercraft still belongs to a feature.
	 *
	 * @param int    $page_id Page id.
	 * @param string $key     Page key.
	 * @return void
	 */
	public function mark_created( $page_id, $key ) {
		$page_id = absint( $page_id );

		if ( $page_id ) {
			update_post_meta( $page_id, self::CREATED_META, (string) $key );
		}
	}

	/**
	 * Everything the setup screen and the settings tab need, per feature.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function rows() {
		$rows = array();

		foreach ( $this->definitions() as $key => $definition ) {
			$status     = $this->status( $key );
			$post       = $this->post( $key );
			$suggestion = $this->suggestion( $key );
			$conflicts  = $post ? $this->foreign_conflicts( $post ) : array();
			$extra      = $post ? $this->other_usercraft_shortcodes( $post, $key ) : array();

			$rows[] = array(
				'key'         => $key,
				'label'       => $this->label( $key ),
				'slug'        => (string) $definition['slug'],
				'shortcode'   => (string) $definition['shortcode'],
				'required'    => (bool) $definition['required'],
				'status'      => $status,
				'status_text' => $this->status_label( $status ),
				// What this row's page still needs from the owner, which is what
				// the live check turns into buttons under the picker.
				'needs'       => $post ? $this->needs( $key, $post ) : 'unset',
				'page_id'     => $post ? (int) $post->ID : 0,
				'page_title'  => $post ? (string) get_the_title( $post ) : '',
				'permalink'   => $post ? (string) get_permalink( $post ) : '',
				'suggestion'  => $suggestion ? (int) $suggestion : 0,
				'conflicts'   => $conflicts,
				'extra'       => $extra,
				'warnings'    => $post ? $this->row_warnings( $key, $post, $conflicts, $extra ) : array(),
			);
		}

		return $rows;
	}

	/**
	 * Required features that are not usable yet.
	 *
	 * @return string[]
	 */
	public function missing_core() {
		$missing = array();

		foreach ( $this->core_keys() as $key ) {
			if ( ! $this->is_ready( $key ) ) {
				$missing[] = $key;
			}
		}

		return $missing;
	}
}
