<?php
declare(strict_types=1);

/**
 * Admin bootstrap: menus, assets and admin-post handlers.
 *
 * @package Usercraft
 */

namespace Usercraft\Admin;

use Usercraft\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Class Admin.
 */
class Admin {

	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private $plugin;

	/**
	 * Settings screen controller.
	 *
	 * @var Settings
	 */
	public $settings;

	/**
	 * Forms controller.
	 *
	 * @var Forms_Admin
	 */
	public $forms;

	/**
	 * Directories controller.
	 *
	 * @var Directories_Admin
	 */
	public $directories;

	/**
	 * Navigation menus controller.
	 *
	 * @var Menus_Admin
	 */
	public $menus;

	/**
	 * Add-ons controller.
	 *
	 * @var Addons_Admin
	 */
	public $addons;

	/**
	 * Members controller.
	 *
	 * @var Users_Admin
	 */
	public $members;

	/**
	 * Bookmarks controller.
	 *
	 * @var Bookmarks_Admin
	 */
	public $bookmarks;

	/**
	 * Verifications controller.
	 *
	 * @var Verifications_Admin
	 */
	public $verifications;

	/**
	 * Profile changes controller.
	 *
	 * @var Profile_Changes_Admin
	 */
	public $profile_changes;

	/**
	 * Tools controller (settings export/import).
	 *
	 * @var Tools
	 */
	public $tools;

	/**
	 * Migration controller (member migration).
	 *
	 * @var Migration
	 */
	public $migration;

	/**
	 * Feedback controller.
	 *
	 * @var Feedback_Admin
	 */
	public $feedback;

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widget' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . USERCRAFT_BASENAME, array( $this, 'action_links' ) );
		add_filter( 'display_post_states', array( $this, 'post_states' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'page_migration_notice' ) );
		add_action( 'admin_notices', array( $this, 'unlicensed_addons_notice' ) );
		add_action( 'admin_notices', array( $this, 'incompatible_addons_notice' ) );
		add_action( 'admin_post_usercraft_page_migration', array( $this, 'handle_page_migration' ) );

		$this->settings        = new Settings( $this->plugin );
		$this->forms           = new Forms_Admin( $this->plugin );
		$this->directories     = new Directories_Admin( $this->plugin );
		$this->menus           = new Menus_Admin( $this->plugin );
		$this->addons          = new Addons_Admin( $this->plugin );
		$this->members         = new Users_Admin( $this->plugin );
		$this->bookmarks       = new Bookmarks_Admin( $this->plugin );
		$this->verifications   = new Verifications_Admin( $this->plugin );
		$this->profile_changes = new Profile_Changes_Admin( $this->plugin );
		$this->tools           = new Tools( $this->plugin );
		$this->migration       = new Migration( $this->plugin );
		$this->feedback        = new Feedback_Admin();

		foreach ( array( $this->settings, $this->forms, $this->directories, $this->menus, $this->addons, $this->members, $this->bookmarks, $this->verifications, $this->tools, $this->migration ) as $controller ) {
			$controller->init();
		}

		add_action( 'admin_post_usercraft_recreate_defaults', array( $this, 'handle_recreate_defaults' ) );

		// The activation redirect is decided on `admin_init`: by then the
		// Usercraft menu exists, so `wp_safe_redirect()` lands on a real screen.
		add_action( 'admin_init', array( $this, 'maybe_pages_redirect' ) );
		add_action( 'admin_init', array( $this, 'maybe_activation_redirect' ) );
		add_action( 'admin_post_usercraft_open_registration', array( $this, 'handle_open_registration' ) );
	}

	/**
	 * Take the owner to Settings → Pages when a page already existed — once.
	 *
	 * Activation creates the pages that are missing, but a page that already
	 * sits at a screen's address is never claimed. The transient written then
	 * *is* the decision: it is consumed by the first redirect, so the screen can
	 * never open twice, can never loop, and never interrupts an AJAX, cron or
	 * network-admin request.
	 *
	 * @return void
	 */
	public function maybe_pages_redirect() {
		if ( ! get_transient( 'usercraft_pages_redirect' ) ) {
			return;
		}

		// Never hijack anything but a plain page view: a form post, an AJAX
		// request or a bulk action must reach its handler. The transient is left
		// in place, so the site owner is still taken to the setup screen on the
		// next page they open.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form's nonce is verified by Usercraft()->auth()->verify_submission() before this line reads the request.
		if ( 'GET' !== $method || ! empty( $_POST ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}

		if ( is_network_admin() || is_user_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only request parameter on a screen that changes nothing; a nonce would only break shared and bookmarked filter links.
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		if ( 'usercraft-settings' === $page && 'pages' === $tab ) {
			delete_transient( 'usercraft_pages_redirect' );
			return;
		}

		// Only the Dashboard and the Plugins list take the owner to the setup
		// screen. A deep link (a settings tab, an editor, a list table) is served
		// normally: the redirect waits for the next landing page instead of
		// interrupting whatever the owner opened.
		$pagenow = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';

		if ( ! in_array( $pagenow, array( 'index.php', 'plugins.php' ), true ) ) {
			return;
		}

		delete_transient( 'usercraft_pages_redirect' );

		wp_safe_redirect( admin_url( 'admin.php?page=usercraft-settings&tab=pages' ) );
		exit;
	}

	/**
	 * Ask, once, whether existing pages should become Usercraft's screens.
	 *
	 * Activation writes the question when a page another plugin made already
	 * sits at one of Usercraft's addresses. The notice stays on screen until
	 * the owner answers it — or postpones it, after which the same question
	 * waits on Settings → Pages instead.
	 *
	 * @return void
	 */
	public function page_migration_notice() {
		if ( ! current_user_can( 'manage_options' ) || is_network_admin() || wp_doing_ajax() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) && false === strpos( (string) $screen->id, 'usercraft' ) ) {
			return;
		}

		$pages   = Usercraft()->pages();
		$pending = $pages->pending_migration();

		if ( ! $pending || $pages->migration_deferred() ) {
			return;
		}
		?>
		<div class="notice notice-warning uc-page-migration-notice">
			<?php $this->migration_prompt( $pending, 'dashboard' ); ?>
		</div>
		<?php
	}

	/**
	 * Take the owner to the dashboard once, right after activation.
	 *
	 * Activation creates pages, forms and a directory, then leaves the owner on
	 * the Plugins list with no sign of what happened. This lands them on the
	 * screen that says what to do next, and never twice: the flag is read and
	 * deleted in the same request.
	 *
	 * @return void
	 */
	public function maybe_activation_redirect() {
		if ( ! get_transient( 'usercraft_activated' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() || is_network_admin() || is_user_admin() ) {
			return;
		}

		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return;
		}

		// Only a plain page view: a form post, an AJAX request or a bulk action
		// must reach its own handler. The flag stays for the next page opened.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- a read-only redirect after activation; nothing is changed by reading the request here.
		if ( 'GET' !== $method || ! empty( $_POST ) ) {
			return;
		}

		// Only the Plugins screen, which is where WordPress leaves the owner
		// after activation. Every other screen is served as usual: a redirect
		// from the dashboard would hide the notice that answers a question the
		// same activation raised.
		$pagenow = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';

		if ( 'plugins.php' !== $pagenow ) {
			return;
		}

		delete_transient( 'usercraft_activated' );

		wp_safe_redirect( admin_url( 'admin.php?page=usercraft' ) );
		exit;
	}

	/**
	 * Open registration from the dashboard's first step.
	 *
	 * The same switch lives in Settings → General, but a fresh install that
	 * cannot take a member is answered on the screen the owner lands on.
	 *
	 * @return void
	 */
	public function handle_open_registration() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_open_registration' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		Usercraft()->options()->update( 'registrations_open', 1 );
		update_option( 'users_can_register', 1 );

		Settings::queue_notice( __( 'Registration is open. The register page now shows the form.', 'usercraft-membership' ) );

		wp_safe_redirect( admin_url( 'admin.php?page=usercraft' ) );
		exit;
	}

	/**
	 * A single notice listing add-ons that have no valid licence, so the owner
	 * sees at a glance why some add-ons will not receive updates.
	 *
	 * Shown only on UserCraft's own screens: a licence problem is answered
	 * there, and the dashboard belongs to the site rather than to this plugin.
	 *
	 * @return void
	 */
	public function unlicensed_addons_notice() {
		if ( ! current_user_can( 'manage_options' ) || is_network_admin() || wp_doing_ajax() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && false === strpos( (string) $screen->id, 'usercraft' ) ) {
			return;
		}

		$names = array();

		foreach ( Usercraft()->addons()->all() as $slug => $addon ) {
			// The filter takes the add-on itself: a package looks up its own
			// registry entry by the object, and answers nothing for an add-on it
			// does not ship — which is not the same thing as “unlicensed”.
			$licence = (array) apply_filters( 'usercraft_licence_status', array(), $addon, $addon );

			if ( empty( $licence ) || ! isset( $licence['status'] ) ) {
				continue;
			}

			if ( 'valid' === (string) $licence['status'] ) {
				continue;
			}

			$name    = is_object( $addon ) && isset( $addon->name ) ? (string) $addon->name : '';
			$names[] = '' !== $name ? $name : (string) $slug;
		}

		if ( ! $names ) {
			return;
		}
		?>
		<div class="notice notice-warning uc-unlicensed-addons-notice">
			<p>
				<strong><?php esc_html_e( 'Some UserCraft add-ons are not licensed and will not receive updates:', 'usercraft-membership' ); ?></strong>
				<?php echo esc_html( implode( ', ', $names ) ); ?>.
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=usercraft-addons' ) ); ?>"><?php esc_html_e( 'Enter a licence key', 'usercraft-membership' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * A single notice listing add-ons that were deactivated because they are
	 * not compatible with this version of UserCraft, so the owner sees at a
	 * glance why a feature disappeared and which add-on to update.
	 *
	 * Shown on the dashboard and on UserCraft's own screens: a missing update
	 * is answered there, and the dashboard belongs to the site.
	 *
	 * @return void
	 */
	public function incompatible_addons_notice() {
		if ( ! current_user_can( 'manage_options' ) || is_network_admin() || wp_doing_ajax() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) && false === strpos( (string) $screen->id, 'usercraft' ) ) {
			return;
		}

		$names = array();

		foreach ( Usercraft()->addons()->errors() as $slug => $message ) {
			$addon = Usercraft()->addons()->get( $slug );
			$name  = is_object( $addon ) && isset( $addon->name ) && '' !== (string) $addon->name ? (string) $addon->name : (string) $slug;
			$names[] = $name;
		}

		if ( ! $names ) {
			return;
		}
		?>
		<div class="notice notice-warning uc-incompatible-addons-notice uc-outdated-addons-notice uc-deactivated-addons-notice">
			<p>
				<strong><?php esc_html_e( 'Some UserCraft add-ons are not compatible with this version of UserCraft and have been deactivated:', 'usercraft-membership' ); ?></strong>
				<?php echo esc_html( implode( ', ', $names ) ); ?>.
				<?php esc_html_e( 'Update them to restore their features.', 'usercraft-membership' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=usercraft-addons' ) ); ?>"><?php esc_html_e( 'View add-ons', 'usercraft-membership' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * The pending question: the pages it is about and the ways to answer it.
	 *
	 * Rendered as an admin notice on the dashboard and inside Settings →
	 * Pages, so an owner who postponed the choice finds it again there.
	 *
	 * @param array<string,int> $pending Screen key => page id.
	 * @param string            $back    Where the answer returns to: `dashboard`
	 *                                   or `pages` (Settings → Pages).
	 * @return void
	 */
	public function migration_prompt( array $pending, $back = 'dashboard' ) {
		$pages   = Usercraft()->pages();
		$is_page = 'pages' === $back;
		?>
		<p><strong><?php esc_html_e( 'Some pages on this site already look like UserCraft screens.', 'usercraft-membership' ); ?></strong></p>
		<p><?php esc_html_e( 'UserCraft did not create a second page for these screens. You can use the pages below — the forms another plugin put on them are replaced with UserCraft’s own forms, and the previous content is saved so it can be restored — or keep the pages as they are and let UserCraft create new ones.', 'usercraft-membership' ); ?></p>
		<ul class="uc-page-migration-list">
			<?php foreach ( $pending as $key => $page_id ) : ?>
				<?php $creator = $pages->page_creator( $page_id ); ?>
				<li>
					<?php
					printf(
						/* translators: 1: Usercraft screen name, 2: page title, 3: plugin name, empty when unknown. */
						esc_html__( '%1$s — “%2$s”%3$s', 'usercraft-membership' ),
						esc_html( $pages->label( $key ) ),
						esc_html( (string) get_the_title( $page_id ) ),
						$creator ? ' <span class="description">(' . esc_html( $creator ) . ')</span>' : ''
					);
					?>
					&nbsp;<a href="<?php echo esc_url( (string) get_edit_post_link( $page_id ) ); ?>"><?php esc_html_e( 'Edit page', 'usercraft-membership' ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="usercraft_page_migration" />
			<input type="hidden" name="usercraft_migration_back" value="<?php echo esc_attr( $back ); ?>" />
			<?php wp_nonce_field( 'usercraft_page_migration' ); ?>
			<p>
				<button type="submit" class="button button-primary" name="usercraft_migration_choice" value="adopt">
					<?php esc_html_e( 'Use these pages and replace their forms (migrate to UserCraft)', 'usercraft-membership' ); ?>
				</button>
				<button type="submit" class="button" name="usercraft_migration_choice" value="create">
					<?php esc_html_e( 'Keep them and create new UserCraft pages', 'usercraft-membership' ); ?>
				</button>
				<?php if ( ! $is_page ) : ?>
					<button type="submit" class="button" name="usercraft_migration_choice" value="later">
						<?php esc_html_e( 'Decide later', 'usercraft-membership' ); ?>
					</button>
					<a class="button-link" href="<?php echo esc_url( admin_url( 'admin.php?page=usercraft-settings&tab=pages' ) ); ?>">
						<?php esc_html_e( 'Choose pages myself', 'usercraft-membership' ); ?>
					</a>
				<?php endif; ?>
			</p>
		</form>
		<?php
	}

	/**
	 * Answer the activation question about existing pages.
	 *
	 * Adopting stores the old content of every page that carried another
	 * plugin's form, so the replacement can be undone from Settings → Pages.
	 *
	 * @return void
	 */
	public function handle_page_migration() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_page_migration' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		$pages   = Usercraft()->pages();
		$pending = $pages->pending_migration();
		$back    = isset( $_POST['usercraft_migration_back'] ) && 'pages' === sanitize_key( wp_unslash( $_POST['usercraft_migration_back'] ) ) ? 'pages' : 'dashboard';
		$to      = 'pages' === $back ? 'admin.php?page=usercraft-settings&tab=pages' : 'admin.php?page=usercraft';

		if ( ! $pending ) {
			Settings::queue_notice( __( 'That question was already answered.', 'usercraft-membership' ) );
			wp_safe_redirect( admin_url( $to ) );
			exit;
		}

		$decision = isset( $_POST['usercraft_migration_choice'] ) ? sanitize_key( wp_unslash( $_POST['usercraft_migration_choice'] ) ) : 'create';
		$created  = 0;

		if ( 'later' === $decision ) {
			// Postponed: the pages and the screens stay exactly as they are,
			// the dashboard stops asking, and Settings → Pages keeps the
			// question available until it is answered.
			$pages->defer_migration();

			Settings::queue_notice(
				__( 'The choice has been postponed. Whenever you are ready, open UserCraft → Settings → Pages to use these pages or to create new ones.', 'usercraft-membership' )
			);
		} elseif ( 'adopt' === $decision ) {
			$adopted = array();
			$failed  = array();

			foreach ( $pending as $key => $page_id ) {
				if ( $pages->adopt( $key, $page_id ) ) {
					$adopted[] = $pages->label( $key );
				} else {
					$failed[] = $pages->label( $key );
				}
			}

			$pages->clear_migration();
			$created = $this->finish_pages( $pages );

			Settings::queue_notice(
				sprintf(
					/* translators: 1: number of pages taken over, 2: Usercraft screen names. */
					__( '%1$s existing pages are now UserCraft screens: %2$s. The forms that were on them are replaced, and the previous content is saved so it can be restored from UserCraft → Settings → Pages.', 'usercraft-membership' ),
					number_format_i18n( count( $adopted ) ),
					implode( ', ', $adopted )
				)
			);

			if ( $failed ) {
				Settings::queue_notice(
					sprintf(
						/* translators: %s: Usercraft screen names. */
						__( 'These screens could not take the existing page and still wait for one: %s. Pick a page for them on Settings → Pages.', 'usercraft-membership' ),
						implode( ', ', $failed )
					),
					'warning'
				);
			}
		} else {
			// The owner keeps the old pages: every screen gets a page of its own
			// at a free address, and nothing on the old pages changes.
			$names = array();

			foreach ( array_keys( $pending ) as $key ) {
				if ( $pages->is_ready( $key ) ) {
					continue;
				}

				$out = $pages->create_one( $key );

				if ( $out['id'] ) {
					$names[] = $pages->label( $key );
				}

				$this->queue_create_notices( $out['notices'] );
			}

			$pages->clear_migration();
			$created = count( $names ) + $this->finish_pages( $pages );

			Settings::queue_notice(
				sprintf(
					/* translators: 1: number of pages created, 2: Usercraft screen names. */
					__( 'New UserCraft pages were created for %1$s screens: %2$s. The pages that already existed were left exactly as they were.', 'usercraft-membership' ),
					number_format_i18n( $created ),
					implode( ', ', $names )
				)
			);
		}

		if ( $created ) {
			usercraft_refresh_rewrite_rules();
		}

		wp_safe_redirect( admin_url( $to ) );
		exit;
	}

	/**
	 * Create the screens that still have no page, and report how many.
	 *
	 * @param \Usercraft\Pages $pages Pages service.
	 * @return int Pages created.
	 */
	private function finish_pages( $pages ) {
		$result = $pages->create_missing();

		foreach ( (array) $result['notices'] as $notice ) {
			if ( ! empty( $notice['message'] ) ) {
				Settings::queue_notice( $notice['message'], isset( $notice['type'] ) ? $notice['type'] : 'success' );
			}
		}

		return count( (array) $result['created'] );
	}

	/**
	 * Forward the words a page creation produced to the next request.
	 *
	 * @param array<int,array<string,string>> $notices Notices.
	 * @return void
	 */
	private function queue_create_notices( $notices ) {
		foreach ( (array) $notices as $notice ) {
			if ( ! empty( $notice['message'] ) ) {
				Settings::queue_notice( $notice['message'], isset( $notice['type'] ) ? $notice['type'] : 'success' );
			}
		}
	}

	/**
	 * Register the admin menu.
	 *
	 * @return void
	 */
	public function menu() {
		$capability = 'manage_options';

		// The number of decisions waiting sits on the menu itself, the same
		// bubble WordPress uses for comments and plugin updates.
		$menu_title = __( 'UserCraft', 'usercraft-membership' );
		$waiting    = current_user_can( $capability ) ? Usercraft()->requests()->total() : 0;

		if ( $waiting ) {
			$menu_title = sprintf(
				'%1$s <span class="update-plugins count-%2$d uc-requests-count"><span class="plugin-count">%3$s</span></span>',
				$menu_title,
				$waiting,
				number_format_i18n( $waiting )
			);
		}

		add_menu_page(
			__( 'UserCraft', 'usercraft-membership' ),
			$menu_title,
			$capability,
			'usercraft',
			array( $this, 'dashboard_page' ),
			// The plugin's own mark when the package carries one, the
			// groups dashicon when it does not. The mark is handed over as
			// inline SVG, which WordPress draws itself: centred, at 20px
			// and at full opacity.
			self::menu_icon(),
			26
		);

		add_submenu_page( 'usercraft', __( 'Dashboard', 'usercraft-membership' ), __( 'Dashboard', 'usercraft-membership' ), $capability, 'usercraft', array( $this, 'dashboard_page' ), 0 );
		add_submenu_page( 'usercraft', __( 'Forms', 'usercraft-membership' ), __( 'Forms', 'usercraft-membership' ), $capability, 'edit.php?post_type=usercraft_form' );
		add_submenu_page( 'usercraft', __( 'Member directories', 'usercraft-membership' ), __( 'Directories', 'usercraft-membership' ), $capability, 'edit.php?post_type=usercraft_directory' );
		add_submenu_page( 'usercraft', __( 'Members', 'usercraft-membership' ), __( 'Members', 'usercraft-membership' ), $capability, 'usercraft-members', array( $this->members, 'page' ) );
		// The queue belongs to the Verification add-on: with it absent there
		// are no requests to decide, so the screen is not offered.
		if ( Usercraft()->verification()->enabled() ) {
			add_submenu_page( 'usercraft', __( 'Verification requests', 'usercraft-membership' ), __( 'Verifications', 'usercraft-membership' ), $capability, 'usercraft-verifications', array( $this->verifications, 'page' ) );
		}
		add_submenu_page( 'usercraft', __( 'Profile changes', 'usercraft-membership' ), __( 'Profile changes', 'usercraft-membership' ), $capability, 'usercraft-profile-changes', array( $this->profile_changes, 'page' ) );
		add_submenu_page( 'usercraft', __( 'Settings', 'usercraft-membership' ), __( 'Settings', 'usercraft-membership' ), $capability, 'usercraft-settings', array( $this->settings, 'page' ) );
		add_submenu_page( 'usercraft', __( 'Tools', 'usercraft-membership' ), __( 'Tools', 'usercraft-membership' ), $capability, 'usercraft-tools', array( $this->tools, 'page' ) );
		add_submenu_page( 'usercraft', __( 'Migrate to UserCraft', 'usercraft-membership' ), __( 'Migrate', 'usercraft-membership' ), $capability, 'usercraft-migration', array( $this->migration, 'page' ) );
		add_submenu_page( 'usercraft', __( 'Add-ons', 'usercraft-membership' ), __( 'Add-ons', 'usercraft-membership' ), $capability, 'usercraft-addons', array( $this->addons, 'page' ) );
		add_submenu_page( 'usercraft', __( 'Contact and feedback', 'usercraft-membership' ), __( 'Contact and feedback', 'usercraft-membership' ), $capability, 'usercraft-feedback', array( $this->feedback, 'page' ) );
	}

	/**
	 * Enqueue admin assets on Usercraft screens.
	 *
	 * @param string $hook Current admin page.
	 * @return void
	 */
	public function assets( $hook ) {
		$screen = get_current_screen();

		// The WordPress dashboard carries the request list widget.
		if ( 'index.php' === $hook ) {
			wp_enqueue_style( 'usercraft-admin', Usercraft()->url( 'assets/css/admin.css' ), array(), $this->asset_version( 'assets/css/admin.css' ) );
			return;
		}

		// The Menus screen carries the per-item audience picker.
		if ( 'nav-menus.php' === $hook ) {
			wp_enqueue_style( 'usercraft-admin', Usercraft()->url( 'assets/css/admin.css' ), array(), $this->asset_version( 'assets/css/admin.css' ) );
			wp_enqueue_script( 'usercraft-admin', Usercraft()->url( 'assets/js/admin.js' ), array(), $this->asset_version( 'assets/js/admin.js' ), true );
			return;
		}

		$is_usercraft = false !== strpos( (string) $hook, 'usercraft' );
		$post_type    = $screen && isset( $screen->post_type ) ? (string) $screen->post_type : '';
		if ( $post_type && in_array( $post_type, array( 'usercraft_form', 'usercraft_directory' ), true ) ) {
			$is_usercraft = true;
		}

		// Posts and pages carry the per-post bookmark button box.
		if ( ! $is_usercraft && $post_type && in_array( $post_type, Usercraft()->bookmarks()->post_types(), true ) ) {
			$is_usercraft = true;
		}

		// The editor of a public post type carries the access box, so the
		// audience picker and its script are needed there too.
		if ( ! $is_usercraft && $post_type && in_array( $post_type, get_post_types( array( 'public' => true ), 'names' ), true ) ) {
			wp_enqueue_style( 'usercraft-admin', Usercraft()->url( 'assets/css/admin.css' ), array(), $this->asset_version( 'assets/css/admin.css' ) );
			wp_enqueue_script( 'usercraft-admin', Usercraft()->url( 'assets/js/admin.js' ), array(), $this->asset_version( 'assets/js/admin.js' ), true );
		}

		if ( ! $is_usercraft ) {
			return;
		}

		wp_enqueue_style( 'usercraft-admin', Usercraft()->url( 'assets/css/admin.css' ), array(), $this->asset_version( 'assets/css/admin.css' ) );

		if ( false !== strpos( (string) $hook, 'usercraft-settings' ) ) {
			wp_enqueue_style( 'wp-color-picker' );
			wp_enqueue_script( 'wp-color-picker' );
			wp_add_inline_script(
				'wp-color-picker',
				'jQuery(function($){'
				// The swatch mirrors the effective colour; the hidden field next to
				// it stores the override that is actually saved.
				. '$(".uc-color-field").each(function(){'
				. 'var f=$(this),t=f.attr("data-uc-color-target"),h=t?$("#"+t):$();'
				. 'function sync(){if(h.length){h.val(f.val());}}'
				. 'f.wpColorPicker({defaultColor:f.attr("data-default-color")||false,change:sync,clear:sync});'
				. 'f.on("change input",sync);});'
				. '$(".uc-directory-visibility").on("change",function(){'
				. '$(".uc-directory-roles-row").toggle($(this).val()==="roles");});'
				. '$(".uc-directory-visibility").trigger("change");});'
			);

			// The Pages tab checks a page the moment it is chosen: the save
			// button waits for the answer, and the warning about another
			// plugin's form lands under that row.
			wp_enqueue_script( 'usercraft-admin', Usercraft()->url( 'assets/js/admin.js' ), array(), $this->asset_version( 'assets/js/admin.js' ), true );
			wp_localize_script(
				'usercraft-admin',
				'UsercraftAdmin',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => Usercraft()->ajax()->nonce(),
					'i18n'    => array(
						'checking'        => __( 'Checking this page…', 'usercraft-membership' ),
						'undetermined'    => __( 'The status of this page could not be determined, so saving is off. Choose the page again to retry.', 'usercraft-membership' ),
						/* translators: %s: names of the plugins and shortcodes found on the page. */
						'decisionAsk'     => __( 'This page also contains a form from another plugin: %s. Choose what happens to it, then save. Nothing is changed until you choose.', 'usercraft-membership' ),
						'decisionReplace' => __( 'Replace the existing form', 'usercraft-membership' ),
						'decisionAppend'  => __( 'Add UserCraft’s form as well', 'usercraft-membership' ),
						'decisionCancel'  => __( 'Cancel', 'usercraft-membership' ),
						/* translators: 1: smallest allowed value, 2: largest allowed value. */
						'outOfRange'      => __( 'Enter a value between %1$s and %2$s.', 'usercraft-membership' ),
					),
				)
			);
		}

		if ( $screen && 'usercraft_directory' === $screen->post_type ) {
			wp_enqueue_script( 'usercraft-admin', Usercraft()->url( 'assets/js/admin.js' ), array(), $this->asset_version( 'assets/js/admin.js' ), true );
		}

		if ( $screen && 'usercraft_form' === $screen->post_type ) {
			wp_enqueue_script( 'usercraft-admin', Usercraft()->url( 'assets/js/admin.js' ), array(), $this->asset_version( 'assets/js/admin.js' ), true );
			wp_localize_script(
				'usercraft-admin',
				'UsercraftAdmin',
				array(
					'i18n' => array(
						'fieldId'     => __( 'Field key', 'usercraft-membership' ),
						'label'       => __( 'Label', 'usercraft-membership' ),
						'type'        => __( 'Type', 'usercraft-membership' ),
						'required'    => __( 'Required', 'usercraft-membership' ),
						'remove'      => __( 'Remove', 'usercraft-membership' ),
						'removeField' => __( 'Remove this field?', 'usercraft-membership' ),
						'fieldTypes'  => Usercraft()->builtin()->field_types(),
						'fields'      => Usercraft()->builtin()->fields(),
					),
				)
			);
		}
	}

	/**
	 * Plugin row action links.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=usercraft-settings' ) ),
			esc_html__( 'Settings', 'usercraft-membership' )
		);

		array_unshift( $links, $settings );

		return $links;
	}

	/**
	 * Label the pages Usercraft uses in the Pages list table with a short marker
	 * so it is obvious which page powers which Usercraft screen.
	 *
	 * @param array    $states Existing post states.
	 * @param \WP_Post $post   Post object.
	 * @return array
	 */
	public function post_states( $states, $post ) {
		if ( ! $post || 'page' !== $post->post_type ) {
			return $states;
		}

		$assigned = Usercraft()->options()->get( 'pages', array() );
		if ( ! is_array( $assigned ) || ! $assigned ) {
			return $states;
		}

		$assigned = array_map( 'intval', $assigned );
		$key      = array_search( (int) $post->ID, $assigned, true );

		if ( false === $key ) {
			return $states;
		}

		$definitions = Usercraft()->config()->pages();
		$label       = isset( $definitions[ $key ]['title'] ) ? $definitions[ $key ]['title'] : ucfirst( (string) $key );

		/* translators: %s: Usercraft page name (Login, Register, Account, ...). */
		$states['usercraft'] = sprintf( __( 'UserCraft: %s', 'usercraft-membership' ), $label );

		return $states;
	}

	/**
	 * Add the pending decisions to the WordPress dashboard.
	 *
	 * @return void
	 */
	public function dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'usercraft_requests',
			__( 'UserCraft requests', 'usercraft-membership' ),
			array( $this, 'render_requests_widget' )
		);
	}

	/**
	 * Render the WordPress dashboard widget.
	 *
	 * @return void
	 */
	public function render_requests_widget() {
		if ( ! Usercraft()->requests()->total() ) {
			echo '<p>' . esc_html__( 'Nothing is waiting for a decision.', 'usercraft-membership' ) . '</p>';
			return;
		}

		echo wp_kses( $this->request_list_html(), usercraft_allowed_html() );
	}

	/**
	 * The list of waiting requests, with a link to act on each.
	 *
	 * @return string
	 */
	private function request_list_html() {
		$html = '<ul class="uc-request-list">';

		foreach ( Usercraft()->requests()->items() as $item ) {
			$count = isset( $item['count'] ) ? (int) $item['count'] : 0;

			if ( $count < 1 ) {
				continue;
			}

			$html .= sprintf(
				'<li><a href="%s">%s</a> <span class="uc-request-count">%s</span></li>',
				esc_url( isset( $item['url'] ) ? (string) $item['url'] : admin_url() ),
				esc_html( isset( $item['label'] ) ? (string) $item['label'] : '' ),
				esc_html( number_format_i18n( $count ) )
			);
		}

		return $html . '</ul>';
	}

	/**
	 * The plugin's own mark, when the package carries one.
	 *
	 * A site (or a fork) drops an SVG into `assets/img/` and the menu, the
	 * dashboard heading and the add-on cards pick it up — no setting and no
	 * code change. Without one everything falls back to the WordPress
	 * dashicons, so the screens never show a broken image.
	 *
	 * @return string Path inside the plugin, or an empty string.
	 */
	public static function logo_relative() {
		foreach ( array( 'usercraft.svg', 'logo.svg', 'icon.svg' ) as $name ) {
			$relative = 'assets/img/' . $name;

			if ( file_exists( USERCRAFT_DIR . $relative ) ) {
				return $relative;
			}
		}

		return '';
	}

	/**
	 * URL of the packaged mark.
	 *
	 * @return string URL, or an empty string when the package has no mark.
	 */
	public static function logo_url() {
		$relative = self::logo_relative();

		return $relative ? USERCRAFT_URL . $relative : '';
	}

	/**
	 * The mark as an image, ready to print beside a heading.
	 *
	 * Every screen that carries the plugin's name prints the same mark, so the
	 * dashboard heading and the settings heading cannot drift apart. An empty
	 * string comes back when the package has no mark, so a site without one
	 * shows its heading and nothing broken.
	 *
	 * @return string
	 */
	public static function logo_image() {
		$url = self::logo_url();

		if ( ! $url ) {
			return '';
		}

		return '<img class="uc-admin-logo" src="' . esc_url( $url ) . '" alt="" width="26" height="26" />';
	}

	/**
	 * The mark as WordPress's own menu icon, or the dashicon fallback.
	 *
	 * A menu icon given as a URL is printed as an image that WordPress pads
	 * 9px down from the top and washes out to 60% opacity, which a mark drawn
	 * in thin white lines cannot survive. Inline SVG is a case the admin menu
	 * handles itself: the sidebar prints it as a centred 20px background at
	 * full opacity.
	 *
	 * The sidebar is dark and the slot is 20px, where a gradient loses its shape:
	 * the menu therefore takes the mark drawn in white
	 * (`assets/img/usercraft-menu.svg`) when the package ships one, and falls back
	 * to the gradient mark, then to the dashicon. The screens keep the gradient
	 * mark, and the files themselves are never changed: a site that swaps in its
	 * own keeps every pixel it drew.
	 *
	 * @return string
	 */
	private static function menu_icon() {
		foreach ( array( 'usercraft-menu.svg', 'usercraft.svg', 'logo.svg', 'icon.svg' ) as $name ) {
			$file = USERCRAFT_DIR . 'assets/img/' . $name;

			if ( ! is_readable( $file ) ) {
				continue;
			}

			$svg = self::read_local_file( $file );

			if ( '' !== trim( $svg ) ) {
				return 'data:image/svg+xml;base64,' . base64_encode( $svg );
			}
		}

		return 'dashicons-groups';
	}

	/**
	 * Read one file that ships with the plugin.
	 *
	 * The filesystem API is used when the host allows it, and the plain read
	 * stays as the fallback: an SVG is local, trusted and needed on the admin
	 * menu, where a failure would leave the menu without an icon.
	 *
	 * @param string $file Absolute path.
	 * @return string
	 */
	private static function read_local_file( $file ) {
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( WP_Filesystem() ) {
			global $wp_filesystem;

			if ( $wp_filesystem ) {
				$contents = $wp_filesystem->get_contents( $file );

				if ( is_string( $contents ) ) {
					return $contents;
				}
			}
		}

		return (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file shipped with the plugin, read once.
	}

	/**
	 * Cache-busting version of an admin asset.
	 *
	 * The plugin version alone is not enough: a fix that ships between two
	 * releases kept the old stylesheet and script in every browser that had
	 * already loaded the page, so the fix looked like it had not been made.
	 *
	 * @param string $relative Path inside the plugin.
	 * @return string
	 */
	private function asset_version( $relative ) {
		return \Usercraft\Assets::asset_version( $relative );
	}

	/**
	 * The packages and the languages the plugin ships, as the intro screen
	 * shows them.
	 *
	 * Both are read from what is actually installed: each mark is the file the
	 * package ships (`addons/<slug>/assets/icon.svg`), and the language list is
	 * the catalogue list the switcher uses. This is the plugin showing itself,
	 * not a picture of it.
	 *
	 * @param array<string,\Usercraft\Addon\Addon> $addons Registered add-ons.
	 * @return void
	 */
	private function extensions_html( $addons ) {
		?>
		<h2><?php esc_html_e( 'Add-ons', 'usercraft-membership' ); ?></h2>
		<p class="uc-admin-lead"><?php esc_html_e( 'Every feature beyond the core ships as its own package: each adds its own settings tab, and a site switches them on one at a time.', 'usercraft-membership' ); ?></p>
		<div class="uc-admin-marks">
			<?php
			foreach ( $addons as $slug => $addon ) :
				$icon = '';

				foreach ( array( 'icon.svg', 'logo.svg' ) as $candidate ) {
					if ( $addon->dir && file_exists( $addon->dir . '/assets/' . $candidate ) ) {
						$icon = $addon->url . 'assets/' . $candidate;
						break;
					}
				}

				$own_tabs = (array) $addon->settings_tabs();
				$target   = $own_tabs
					? add_query_arg( array( 'page' => 'usercraft-settings', 'tab' => (string) key( $own_tabs ) ), admin_url( 'admin.php' ) )
					: add_query_arg( array( 'page' => 'usercraft-addons' ), admin_url( 'admin.php' ) );
				?>
				<a class="uc-admin-mark<?php echo Usercraft()->addons()->is_active( $slug ) ? ' is-on' : ''; ?>" href="<?php echo esc_url( $target ); ?>">
					<span class="<?php echo esc_attr( $icon ? 'uc-admin-addon-mark uc-admin-addon-mark-image' : 'uc-admin-addon-mark' ); ?>" aria-hidden="true">
						<?php if ( $icon ) : ?>
							<img src="<?php echo esc_url( $icon ); ?>" alt="" width="24" height="24" />
						<?php else : ?>
							<span class="dashicons dashicons-admin-plugins"></span>
						<?php endif; ?>
					</span>
					<span class="uc-admin-mark-name"><?php echo esc_html( $this->addons->localized_copy( $slug, 'name', $addon->name ? $addon->name : $slug ) ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>

		<?php
	}

	public function dashboard_page() {
		$forms        = Usercraft()->forms()->get_forms();
		$addons       = Usercraft()->addons()->all();
		$member_count = count_users();
		$pending      = new \WP_User_Query(
			array(
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- filtering by one of this plugin's own meta keys is the purpose of the query.
				'meta_key'    => 'usercraft_status',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- filtering by one of this plugin's own meta values is the purpose of the query.
				'meta_value'  => 'pending',
				'count_total' => true,
				'number'      => 1,
				'fields'      => 'ID',
			)
		);
		?>
		<div class="wrap uc-admin">
			<h1 class="uc-admin-title">
				<?php echo wp_kses( self::logo_image(), usercraft_allowed_html() ); ?>
				<?php esc_html_e( 'UserCraft', 'usercraft-membership' ); ?>
			</h1>
			<p class="uc-admin-lead"><?php echo esc_html( $this->addons->localized_copy( 'core', 'description', __( 'Membership, profiles, directories and front-end publishing for WordPress.', 'usercraft-membership' ) ) ); ?></p>

			<?php Settings::print_queued_notices(); ?>

			<?php $this->start_here_card(); ?>

			<?php if ( Usercraft()->pages()->missing_core() ) : ?>
				<div class="notice notice-warning inline">
					<p>
						<?php
						printf(
							/* translators: %s: link to Settings → Pages. */
							esc_html__( 'One or more UserCraft screens still need a page, so their forms cannot be used yet. %s', 'usercraft-membership' ),
							'<a href="' . esc_url( admin_url( 'admin.php?page=usercraft-settings&tab=pages' ) ) . '">' . esc_html__( 'Choose the pages', 'usercraft-membership' ) . '</a>'
						);
						?>
					</p>
				</div>
			<?php endif; ?>

			<div class="uc-admin-cards">
				<div class="uc-admin-card">
					<span class="uc-admin-card-value"><?php echo esc_html( number_format_i18n( isset( $member_count['total_users'] ) ? $member_count['total_users'] : 0 ) ); ?></span>
					<span class="uc-admin-card-label"><?php esc_html_e( 'Users on this site', 'usercraft-membership' ); ?></span>
				</div>
				<div class="uc-admin-card">
					<span class="uc-admin-card-value"><?php echo esc_html( number_format_i18n( (int) $pending->get_total() ) ); ?></span>
					<span class="uc-admin-card-label"><?php esc_html_e( 'Members awaiting review', 'usercraft-membership' ); ?></span>
				</div>
				<div class="uc-admin-card">
					<span class="uc-admin-card-value"><?php echo esc_html( number_format_i18n( Usercraft()->requests()->total() ) ); ?></span>
					<span class="uc-admin-card-label"><?php esc_html_e( 'Decisions waiting', 'usercraft-membership' ); ?></span>
				</div>
				<div class="uc-admin-card">
					<span class="uc-admin-card-value"><?php echo esc_html( number_format_i18n( count( $forms ) ) ); ?></span>
					<span class="uc-admin-card-label"><?php esc_html_e( 'Forms', 'usercraft-membership' ); ?></span>
				</div>
				<div class="uc-admin-card">
					<span class="uc-admin-card-value"><?php echo esc_html( number_format_i18n( count( $addons ) ) ); ?></span>
					<span class="uc-admin-card-label"><?php esc_html_e( 'Add-ons', 'usercraft-membership' ); ?></span>
				</div>
			</div>

			<?php $this->extensions_html( $addons ); ?>

			<?php if ( Usercraft()->requests()->total() ) : ?>
				<h2><?php esc_html_e( 'Awaiting your decision', 'usercraft-membership' ); ?></h2>
				<?php echo wp_kses( $this->request_list_html(), usercraft_allowed_html() ); ?>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Shortcodes', 'usercraft-membership' ); ?></h2>
			<table class="widefat striped uc-admin-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'What it does', 'usercraft-membership' ); ?></th>
						<th><?php esc_html_e( 'Page', 'usercraft-membership' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$shortcodes = array(
						'[usercraft_login]'             => __( 'Login form', 'usercraft-membership' ),
						'[usercraft_register]'          => __( 'Registration form', 'usercraft-membership' ),
						'[usercraft_password_reset]'    => __( 'Password reset flow', 'usercraft-membership' ),
						'[usercraft_profile]'           => __( 'Member profile (add mode="edit" to edit)', 'usercraft-membership' ),
						'[usercraft_account]'           => __( 'Account area with tabs', 'usercraft-membership' ),
						'[usercraft_directory]'         => __( 'Member directory with search', 'usercraft-membership' ),
						'[usercraft_submit]'            => __( 'Front-end post submission', 'usercraft-membership' ),
						'[usercraft_my_posts]'          => __( 'The current member’s posts', 'usercraft-membership' ),
						'[usercraft_recipe]'            => __( 'WP Recipe Maker recipe submission', 'usercraft-membership' ),
					);

					$page_keys = array(
						'[usercraft_login]'          => 'login',
						'[usercraft_register]'       => 'register',
						'[usercraft_password_reset]' => 'password',
						'[usercraft_profile]'        => 'user',
						'[usercraft_account]'        => 'account',
						'[usercraft_directory]'      => 'members',
						'[usercraft_submit]'         => 'submit',
						'[usercraft_my_posts]'       => 'my_posts',
					);

					foreach ( $shortcodes as $code => $description ) :
						$page_id = isset( $page_keys[ $code ] ) ? usercraft_get_page_id( $page_keys[ $code ] ) : 0;
						?>
						<tr>
							<td><code class="uc-code"><?php echo esc_html( $code ); ?></code></td>
							<td><?php echo esc_html( $description ); ?></td>
							<td>
								<?php if ( $page_id ) : ?>
									<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
								<?php else : ?>
									&mdash;
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Maintenance', 'usercraft-membership' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="usercraft_recreate_defaults" />
				<?php wp_nonce_field( 'usercraft_recreate_defaults' ); ?>
				<p>
					<button type="submit" class="button"><?php esc_html_e( 'Re-create missing default forms and directories', 'usercraft-membership' ); ?></button>
					<span class="description"><?php esc_html_e( 'Existing forms, directories and member data are kept.', 'usercraft-membership' ); ?></span>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * The three steps that turn a new install into a working member site.
	 *
	 * Open registration, open the pages, put them in a menu: one card on the
	 * first screen answers “what now?” instead of listing counters.
	 *
	 * @return void
	 */
	private function start_here_card() {
		$pages = array(
			'register' => __( 'Register', 'usercraft-membership' ),
			'login'    => __( 'Sign in', 'usercraft-membership' ),
			'account'  => __( 'Account', 'usercraft-membership' ),
			'members'  => __( 'Members', 'usercraft-membership' ),
		);
		?>
		<div class="card">
			<h2><?php esc_html_e( 'Start here', 'usercraft-membership' ); ?></h2>
			<ol class="uc-admin-steps">
				<li>
					<strong><?php esc_html_e( 'Registration', 'usercraft-membership' ); ?></strong>
					<?php if ( Usercraft()->auth()->registration_open() ) : ?>
						<p><?php esc_html_e( 'Open. Your register page shows the form, so you can make a test account now.', 'usercraft-membership' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'Closed. Your register page says registrations are closed and nobody can join.', 'usercraft-membership' ); ?></p>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="usercraft_open_registration" />
							<?php wp_nonce_field( 'usercraft_open_registration' ); ?>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Open registration', 'usercraft-membership' ); ?></button>
						</form>
					<?php endif; ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Your pages', 'usercraft-membership' ); ?></strong>
					<p>
						<?php
						$links = array();

						foreach ( $pages as $key => $label ) {
							$id = usercraft_get_page_id( $key );

							if ( ! $id ) {
								continue;
							}

							$links[] = '<a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
						}

						echo wp_kses( implode( ' &middot; ', $links ), usercraft_allowed_html() );
						?>
					</p>
					<p class="description"><?php esc_html_e( 'Open each one in a new tab to see what a visitor sees.', 'usercraft-membership' ); ?></p>
				</li>
				<li>
					<strong><?php esc_html_e( 'Your menu', 'usercraft-membership' ); ?></strong>
					<p>
						<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>"><?php esc_html_e( 'Add Sign in and Register to the site menu', 'usercraft-membership' ); ?></a>
					</p>
					<p class="description"><?php esc_html_e( 'A page works without a menu link, but visitors will not find it.', 'usercraft-membership' ); ?></p>
				</li>
			</ol>
		</div>
		<?php
	}

	/**
	 * Recreate default forms/directories.
	 *
	 * @return void
	 */
	public function handle_recreate_defaults() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'usercraft_recreate_defaults' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'usercraft-membership' ) );
		}

		delete_option( 'usercraft_core_forms' );
		Usercraft()->setup()->create_forms();
		Usercraft()->setup()->create_directories();

		wp_safe_redirect( add_query_arg( array( 'page' => 'usercraft', 'usercraft_done' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render a settings notice.
	 *
	 * @param string $message Message.
	 * @param string $type    success|error|info.
	 * @return void
	 */
	public static function notice( $message, $type = 'success' ) {
		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $message )
		);
	}
}
