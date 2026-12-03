<?php
declare(strict_types=1);

/**
 * Plugin Name:       UserCraft Membership
 * Plugin URI:       https://usercraft.org
 * Description:       Membership, user profiles and member directories for WordPress. Multilingual (RTL ready) and extendable through add-ons.
 * Version:           1.1.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            UserCraft
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       usercraft-membership
 *
 * @package Usercraft
 */

/*
 * Usercraft is free software: you can redistribute it and/or modify it under
 * the terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 2 of the License, or (at your option) any later
 * version.
 *
 * Usercraft is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR
 * A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with
 * Usercraft (the full text is in LICENSE). If not, see
 * https://www.gnu.org/licenses/gpl-2.0.html.
 */

defined( 'ABSPATH' ) || exit;

define( 'USERCRAFT_VERSION', '1.1.2' );
define( 'USERCRAFT_DB_VERSION', '1.0.0' );
define( 'USERCRAFT_FILE', __FILE__ );
define( 'USERCRAFT_DIR', rtrim( plugin_dir_path( __FILE__ ), '/' ) . '/' );
define( 'USERCRAFT_URL', rtrim( plugin_dir_url( __FILE__ ), '/' ) . '/' );
define( 'USERCRAFT_BASENAME', plugin_basename( __FILE__ ) );
define( 'USERCRAFT_SLUG', 'usercraft' );

require_once USERCRAFT_DIR . 'src/Autoloader.php';

\Usercraft\Autoloader::register();

require_once USERCRAFT_DIR . 'src/functions.php';

/**
 * Main plugin accessor.
 *
 * A single service locator shared by every part of the plugin:
 * `Usercraft()->options()`, `Usercraft()->roles()`, `Usercraft()->form()`, ...
 *
 * @return \Usercraft\Plugin
 */
// phpcs:ignore WordPress.NamingConventions.ValidFunctionName.FunctionNameInvalid -- the container every `usercraft_*()` helper reads, spelled the way WordPress' own `WooCommerce()` / `BuddyPress()` containers are.
function Usercraft() {
	return \Usercraft\Plugin::instance();
}

// Boot the plugin (registers lifecycle hooks, nothing heavy runs yet).
Usercraft();
