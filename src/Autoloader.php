<?php
declare(strict_types=1);

/**
 * Lightweight explicit class autoloader.
 *
 * An explicit map is used on purpose: it keeps file names predictable for
 * add-on authors reading the source and makes missing files loud instead of
 * silently guessing paths.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Autoloader.
 */
class Autoloader {

	/**
	 * Class map: fully qualified name => relative file path.
	 *
	 * @var array<string,string>
	 */
	private static $map = array(
		'Usercraft\Plugin'                      => 'src/Plugin.php',
		'Usercraft\Autoloader'                  => 'src/Autoloader.php',
		'Usercraft\Config'                      => 'src/Config.php',
		'Usercraft\Options'                     => 'src/Options.php',
		'Usercraft\Roles'                       => 'src/Roles.php',
		'Usercraft\CPT'                         => 'src/CPT.php',
		'Usercraft\Builtin'                     => 'src/Builtin.php',
		'Usercraft\Fields'                      => 'src/Fields.php',
		'Usercraft\Form'                        => 'src/Form.php',
		'Usercraft\Forms'                       => 'src/Forms.php',
		'Usercraft\Directory'                   => 'src/Directory.php',
		'Usercraft\Template'                    => 'src/Template.php',
		'Usercraft\Shortcodes'                  => 'src/Shortcodes.php',
		'Usercraft\User'                        => 'src/User.php',
		'Usercraft\Auth'                        => 'src/Auth.php',
		'Usercraft\Account'                     => 'src/Account.php',
		'Usercraft\Profile'                     => 'src/Profile.php',
		'Usercraft\Submission'                  => 'src/Submission.php',
		'Usercraft\Requests'                    => 'src/Requests.php',
		'Usercraft\Uploader'                    => 'src/Uploader.php',
		'Usercraft\Mail'                        => 'src/Mail.php',
		'Usercraft\Access'                      => 'src/Access.php',
		'Usercraft\Menus'                       => 'src/Menus.php',
		'Usercraft\Ajax'                        => 'src/Ajax.php',
		'Usercraft\Setup'                       => 'src/Setup.php',
		'Usercraft\Pages'                       => 'src/Pages.php',
		'Usercraft\I18n'                        => 'src/I18n.php',
		'Usercraft\Assets'                      => 'src/Assets.php',
		'Usercraft\Icons'                       => 'src/Icons.php',
		'Usercraft\Themes'                      => 'src/Themes.php',
		'Usercraft\Recipe'                      => 'src/Recipe.php',
		'Usercraft\Bookmarks'                   => 'src/Bookmarks.php',
		'Usercraft\Edd'                         => 'src/Edd.php',
		'Usercraft\Email'                       => 'src/Email.php',
		'Usercraft\Presence'                    => 'src/Presence.php',
		'Usercraft\Rating'                      => 'src/Rating.php',
		'Usercraft\Trophies'                    => 'src/Trophies.php',
		'Usercraft\Blocks'                      => 'src/Blocks.php',
		'Usercraft\Verification'                => 'src/Verification.php',
		'Usercraft\Captcha'                     => 'src/Captcha.php',
		'Usercraft\Social'                      => 'src/Social.php',
		'Usercraft\Social_Links'                => 'src/Social_Links.php',
		'Usercraft\Transfer'                    => 'src/Transfer.php',
		'Usercraft\Migrator'                    => 'src/Migrator.php',
		'Usercraft\Privacy'                     => 'src/Privacy.php',
		'Usercraft\Addon_Manager'               => 'src/Addon_Manager.php',
		'Usercraft\Addon\Addon'                 => 'src/Addon/Addon.php',
		'Usercraft\Addon\Addon_Settings'        => 'src/Addon/Addon_Settings.php',
		'Usercraft\Admin\Admin'                 => 'src/Admin/Admin.php',
		'Usercraft\Admin\Settings'              => 'src/Admin/Settings.php',
		'Usercraft\Admin\Forms_Admin'           => 'src/Admin/Forms_Admin.php',
		'Usercraft\Admin\Directories_Admin'     => 'src/Admin/Directories_Admin.php',
		'Usercraft\Admin\Menus_Admin'           => 'src/Admin/Menus_Admin.php',
		'Usercraft\Admin\Addons_Admin'          => 'src/Admin/Addons_Admin.php',
		'Usercraft\Admin\Users_Admin'           => 'src/Admin/Users_Admin.php',
		'Usercraft\Admin\Bookmarks_Admin'       => 'src/Admin/Bookmarks_Admin.php',
		'Usercraft\Admin\Verifications_Admin'   => 'src/Admin/Verifications_Admin.php',
		'Usercraft\Admin\Profile_Changes_Admin' => 'src/Admin/Profile_Changes_Admin.php',
		'Usercraft\Admin\Tools'                 => 'src/Admin/Tools.php',
		'Usercraft\Admin\Migration'             => 'src/Admin/Migration.php',
		'Usercraft\Admin\Feedback_Admin'        => 'src/Admin/Feedback_Admin.php',
	);

	/**
	 * Register the autoloader.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Resolve a class name to a file and load it.
	 *
	 * @param string $class Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		if ( isset( self::$map[ $class ] ) ) {
			$file = USERCRAFT_DIR . self::$map[ $class ];
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	}
}
