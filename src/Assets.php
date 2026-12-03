<?php
declare(strict_types=1);

/**
 * Front-end assets.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Assets.
 */
class Assets {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Should the front-end assets load on this request?
	 *
	 * @return bool
	 */
	public function needed() {
		$needed = false;

		foreach ( array( 'user', 'login', 'register', 'password', 'account', 'members', 'submit', 'my_posts' ) as $key ) {
			if ( usercraft_is_page( $key ) ) {
				$needed = true;
				break;
			}
		}

		// Any Usercraft shortcode on a custom page (for example [usercraft_recipe]
		// or [usercraft_submit] on a page built with a theme builder) needs the
		// stylesheet and script too.
		if ( ! $needed && is_singular() ) {
			$post = get_post();
			if ( $post && isset( $post->post_content ) && preg_match( '/\[usercraft[a-z_]*/', (string) $post->post_content ) ) {
				$needed = true;
			}
		}

		// Bookmarkable posts print a toggle button, which needs the script and
		// stylesheet even though they are ordinary WordPress posts.
		if ( ! $needed && is_singular() ) {
			$post = get_post();
			if ( $post && Usercraft()->bookmarks()->enabled() && in_array( $post->post_type, Usercraft()->bookmarks()->post_types(), true ) ) {
				$needed = true;
			}
		}

		// The same holds for a post that carries the rating bar: its stars
		// send their score through the front-end script.
		if ( ! $needed && is_singular() ) {
			$post = get_post();
			if ( $post && Usercraft()->rating()->posts_enabled() && in_array( $post->post_type, Usercraft()->rating()->post_types(), true ) ) {
				$needed = true;
			}
		}

		/**
		 * Filter whether Usercraft assets should load.
		 *
		 * @param bool $needed Load assets.
		 */
		return (bool) apply_filters( 'usercraft_load_assets', $needed );
	}

	/**
	 * Enqueue styles and scripts.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->needed() ) {
			return;
		}

		$version = USERCRAFT_VERSION;

		wp_enqueue_style( 'usercraft', Usercraft()->url( 'assets/css/usercraft.css' ), array(), $this->file_version( 'assets/css/usercraft.css' ) );

		if ( is_rtl() ) {
			wp_enqueue_style( 'usercraft-rtl', Usercraft()->url( 'assets/css/usercraft-rtl.css' ), array( 'usercraft' ), $this->file_version( 'assets/css/usercraft-rtl.css' ) );
		}

		wp_add_inline_style( 'usercraft', $this->inline_style() );

		wp_enqueue_script( 'usercraft', Usercraft()->url( 'assets/js/usercraft.js' ), array(), $this->file_version( 'assets/js/usercraft.js' ), true );

		$data = array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'nonce'           => Usercraft()->ajax()->nonce(),
			'pageId'          => get_queried_object_id(),
			'locale'          => get_locale(),
			'isRtl'           => is_rtl(),
			'maxUpload'       => Usercraft()->uploader()->max_size(),
			// The photo and the cover may have a limit of their own; the script
			// checks the file before it is sent so a member is told at once.
			'maxUploadAvatar' => Usercraft()->uploader()->max_size( 'avatar' ),
			'maxUploadCover'  => Usercraft()->uploader()->max_size( 'cover' ),
			'i18n'            => array(
				'loading'           => __( 'Loading…', 'usercraft-membership' ),
				'noResults'         => __( 'No members found.', 'usercraft-membership' ),
				'upload'            => __( 'Upload', 'usercraft-membership' ),
				'showPassword'      => __( 'Show password', 'usercraft-membership' ),
				'hidePassword'      => __( 'Hide password', 'usercraft-membership' ),
				'confirm'           => __( 'Are you sure?', 'usercraft-membership' ),
				'required'          => __( 'This field is required.', 'usercraft-membership' ),
				'email'             => __( 'Please enter a valid email address.', 'usercraft-membership' ),
				'emailLength'       => __( 'This email address is too long.', 'usercraft-membership' ),
				'emailLocal'        => __( 'The part before @ in this email address is not valid.', 'usercraft-membership' ),
				'emailDomain'       => __( 'The domain in this email address is not valid.', 'usercraft-membership' ),
				'fileTooBig'        => __( 'The uploaded file is too large.', 'usercraft-membership' ),
				'uploadFailed'      => __( 'The upload failed. Please try again.', 'usercraft-membership' ),
				'changeCover'       => __( 'Change cover', 'usercraft-membership' ),
				'usernameChecking'  => __( 'Checking…', 'usercraft-membership' ),
				'usernameAvailable' => __( 'This username is available.', 'usercraft-membership' ),
				'usernameTaken'     => __( 'This username is already taken.', 'usercraft-membership' ),
				'usernameUnknown'   => __( 'We could not check this username right now. It will be checked when you submit the form.', 'usercraft-membership' ),
				/* translators: %s: number of remaining characters. */
				'passwordStrength'  => __( 'Password strength', 'usercraft-membership' ),
			),
		);

		/**
		 * Filter the data exposed to the front-end script.
		 *
		 * @param array $data Localised data.
		 */
		$data = apply_filters( 'usercraft_script_data', $data );

		wp_localize_script( 'usercraft', 'UsercraftData', $data );
		wp_script_add_data( 'usercraft', 'strategy', 'defer' );
	}

	/**
	 * Cache-busting version of one asset file.
	 *
	 * The plugin version alone is not enough: a fix that ships between two
	 * releases kept the old stylesheet and script in every browser that had
	 * already loaded the page, so the fix looked like it had not been made.
	 * The file's own modification time changes whenever it does.
	 *
	 * @param string $relative Path inside the plugin.
	 * @return string
	 */
	public static function asset_version( $relative ) {
		$file = USERCRAFT_DIR . ltrim( (string) $relative, '/' );
		$time = is_readable( $file ) ? (int) filemtime( $file ) : 0;

		return USERCRAFT_VERSION . '.' . $time;
	}

	/**
	 * Cache-busting version of one front-end asset.
	 *
	 * @param string $relative Path inside the plugin.
	 * @return string
	 */
	private function file_version( $relative ) {
		return self::asset_version( $relative );
	}

	/**
	 * Style values the site owner chose, printed after the stylesheet.
	 *
	 * Everything that is a number, a length or a ratio lives here rather than
	 * in the stylesheet, so a setting takes effect without touching CSS.
	 *
	 * @return string
	 */
	public function inline_style() {
		$options = Usercraft()->options();
		$config  = Usercraft()->config();

		$avatar = (int) $options->get( 'avatar_display_size', 120 );
		$avatar = max( 24, min( 320, $avatar ) );

		$width = function ( $id, $unit_id ) use ( $options ) {
			$value = (int) $options->get( $id, 0 );

			if ( $value <= 0 ) {
				return '';
			}

			return $value . ( 'percent' === $options->get( $unit_id, 'px' ) ? '%' : 'px' );
		};

		$css  = ':root{--uc-avatar-size:' . $avatar . 'px;';
		$css .= '--uc-cover-ratio:' . $config->cover_ratio_css( $options->get( 'cover_ratio_desktop', 'wide' ) ) . ';';

		$targets = array(
			'--uc-profile-max-width' => $width( 'profile_max_width', 'profile_width_unit' ),
			'--uc-account-max-width' => $width( 'account_max_width', 'account_width_unit' ),
			'--uc-form-max-width'    => $width( 'form_max_width', 'form_width_unit' ),
		);

		foreach ( $targets as $name => $value ) {
			if ( '' !== $value ) {
				$css .= $name . ':' . $value . ';';
			}
		}

		$css .= '}';

		$tablet = $config->cover_ratio_css( $options->get( 'cover_ratio_tablet', 'wide' ) );
		$mobile = $config->cover_ratio_css( $options->get( 'cover_ratio_mobile', 'half' ) );

		$css .= '@media (max-width:1024px){:root{--uc-cover-ratio:' . $tablet . ';}}';
		$css .= '@media (max-width:600px){:root{--uc-cover-ratio:' . $mobile . ';}}';

		/**
		 * Filter the extra style printed with the front-end stylesheet.
		 *
		 * @param string $css Inline CSS.
		 */
		return (string) apply_filters( 'usercraft_inline_style', $css );
	}
}
