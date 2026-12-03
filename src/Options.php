<?php
declare(strict_types=1);

/**
 * Options storage and access.
 *
 * Everything lives in a single autoloaded array option (`usercraft_options`),
 * which keeps reads cheap and lets add-ons register defaults through the
 * `usercraft_default_options` filter.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Options.
 */
class Options {

	/**
	 * Option name.
	 *
	 * @var string
	 */
	const OPTION = 'usercraft_options';

	/**
	 * Cached option array.
	 *
	 * @var array|null
	 */
	private $data = null;

	/**
	 * Merged defaults.
	 *
	 * @var array|null
	 */
	private $defaults = null;

	/**
	 * Get defaults (filterable).
	 *
	 * @return array
	 */
	public function defaults() {
		if ( null === $this->defaults ) {
			/**
			 * Filter the plugin default options.
			 *
			 * @param array $defaults Default options.
			 */
			$this->defaults = apply_filters( 'usercraft_default_options', Usercraft()->config()->defaults() );
		}
		return $this->defaults;
	}

	/**
	 * Drop the cached defaults once add-ons have added theirs.
	 *
	 * `defaults()` answers once and keeps the answer, so an add-on that
	 * registers a default later in the boot — a settings tab of its own, say
	 * — would otherwise be missing from the array this request works with.
	 * Callers keep holding the same object; only the cache is dropped.
	 *
	 * @return void
	 */
	public function refresh_defaults() {
		$this->defaults = null;
		$this->data     = null;
	}

	/**
	 * Load and cache the option array.
	 *
	 * @return array
	 */
	public function all() {
		if ( null === $this->data ) {
			$stored = get_option( self::OPTION, array() );
			if ( ! is_array( $stored ) ) {
				$stored = array();
			}
			$this->data = array_merge( $this->defaults(), $stored );
		}
		return $this->data;
	}

	/**
	 * Get a single option.
	 *
	 * @param string $id      Option id.
	 * @param mixed  $default Fallback when the option is not set.
	 * @return mixed
	 */
	public function get( $id, $default = null ) {
		$all   = $this->all();
		$value = array_key_exists( $id, $all ) ? $all[ $id ] : $default;
		if ( null === $value && null !== $default ) {
			$value = $default;
		}
		return $value;
	}

	/**
	 * Get an option with its dedicated filter applied.
	 *
	 * Kept separate from `get()` so hot paths (loops rendering directories)
	 * can skip filter overhead.
	 *
	 * @param string $id      Option id.
	 * @param mixed  $default Fallback value.
	 * @return mixed
	 */
	public function get_filtered( $id, $default = null ) {
		$value = $this->get( $id, $default );

		/** This filter is documented on the line below. */
		$value = apply_filters( "usercraft_get_option_{$id}", $value );

		/**
		 * Filter any Usercraft option value.
		 *
		 * @param mixed  $value Option value.
		 * @param string $id    Option id.
		 */
		return apply_filters( 'usercraft_get_option', $value, $id );
	}

	/**
	 * Update a single option.
	 *
	 * @param string $id    Option id.
	 * @param mixed  $value New value.
	 * @return bool
	 */
	public function update( $id, $value ) {
		$all        = $this->all();
		$all[ $id ] = $value;
		$this->data = $all;
		return update_option( self::OPTION, $all );
	}

	/**
	 * Update several options at once.
	 *
	 * @param array $values Map of id => value.
	 * @return bool
	 */
	public function update_many( array $values ) {
		$all        = array_merge( $this->all(), $values );
		$this->data = $all;
		return update_option( self::OPTION, $all );
	}

	/**
	 * Replace the whole stored array.
	 *
	 * A settings reset writes exactly what it is given, so a value an add-on or
	 * an older release stored on top of the defaults is dropped rather than
	 * left behind as the new default.
	 *
	 * @param array $values Full new option array.
	 * @return bool
	 */
	public function replace( array $values ) {
		$this->data = $values;
		return update_option( self::OPTION, $values );
	}

	/**
	 * Delete an option (reverts to its default).
	 *
	 * @param string $id Option id.
	 * @return bool
	 */
	public function delete( $id ) {
		$all = $this->all();
		unset( $all[ $id ] );
		$this->data = $all;
		return update_option( self::OPTION, $all );
	}

	/**
	 * Forget the cached copy (used after external updates).
	 *
	 * @return void
	 */
	public function refresh() {
		$this->data = null;
	}

	/**
	 * Get a page id stored under `pages`.
	 *
	 * @param string $key Page key, e.g. `account`.
	 * @return int
	 */
	public function page_id( $key ) {
		$pages = $this->get( 'pages', array() );
		return isset( $pages[ $key ] ) ? absint( $pages[ $key ] ) : 0;
	}

	/**
	 * Store a page id under `pages`.
	 *
	 * @param string $key Page key.
	 * @param int    $id  Page id.
	 * @return void
	 */
	public function set_page_id( $key, $id ) {
		$pages         = $this->get( 'pages', array() );
		$pages[ $key ] = absint( $id );
		$this->update( 'pages', $pages );
	}
}
