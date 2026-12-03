<?php
declare(strict_types=1);

/**
 * The core's stand-in for the Social links add-on.
 *
 * The networks a member may add to their profile — the offered list, the
 * addresses a handle becomes, the repeater in the profile form and the chips on
 * the public profile — ship as the `usercraft-social-links` add-on. This class
 * keeps the plugin working without it: no network is offered, no chip is drawn
 * and the field is left out of the profile form.
 *
 * The add-on replaces this class through the `usercraft_service_social_links`
 * filter, so `Usercraft()->social_links()` keeps answering the same calls either
 * way and no core file has to know whether the add-on is installed.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Social_Links.
 */
class Social_Links {

	/**
	 * User meta key holding the profile's social links.
	 *
	 * Kept here as well, so code that reads or migrates them does not depend on
	 * the add-on being present.
	 *
	 * @var string
	 */
	const LINKS_META = 'usercraft_social_links';

	/**
	 * Networks members can add to their profile.
	 *
	 * @return array<string,string>
	 */
	public function networks() {
		return array();
	}

	/**
	 * Logo of each network.
	 *
	 * @return array<string,string>
	 */
	public function network_logos() {
		return array();
	}

	/**
	 * The address a handle is built on.
	 *
	 * @return array<string,string>
	 */
	public function network_bases() {
		return array();
	}

	/**
	 * Turn what a member typed into a full address.
	 *
	 * @param string $network Network slug.
	 * @param string $value   Handle or address.
	 * @return string
	 */
	public function expand( $network, $value ) {
		return '';
	}

	/**
	 * The handle inside an address.
	 *
	 * @param string $network Network slug.
	 * @param string $url     Address.
	 * @return string
	 */
	public function handle_of( $network, $url ) {
		return '';
	}

	/**
	 * Networks the site owner offers.
	 *
	 * @return array<string,string>
	 */
	public function enabled_networks() {
		return array();
	}

	/**
	 * Is the social field part of the profile form?
	 *
	 * @return bool
	 */
	public function profile_links_enabled() {
		return false;
	}

	/**
	 * The links of a member.
	 *
	 * @param int $user_id Member id.
	 * @return array<int,array>
	 */
	public function links( $user_id = 0 ) {
		return array();
	}

	/**
	 * Clean the value of the social repeater before it is stored.
	 *
	 * With no add-on installed the value is passed through: a site that
	 * deactivates the package must not lose the addresses its members already
	 * saved.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	public function normalize( $raw ) {
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * The network chips under a member's name.
	 *
	 * @param int   $user_id Member id.
	 * @param bool  $echo    Print instead of returning.
	 * @param array $exclude Networks to leave out.
	 * @return string
	 */
	public function links_html( $user_id = 0, $echo = false, $exclude = array() ) {
		return '';
	}
}
