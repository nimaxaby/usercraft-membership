<?php
declare(strict_types=1);

/**
 * Appearance presets and the generated front-end stylesheet.
 *
 * Site designers pick a preset (or override single colours) under
 * Usercraft → Settings → Appearance. The chosen palette is printed as CSS
 * custom properties after the main stylesheet, so it always wins over the
 * shipped defaults and over the automatic dark-mode block.
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Themes.
 */
class Themes {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'wp_enqueue_scripts', array( $this, 'stylesheet' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'appearance_script' ), 21 );
	}

	/**
	 * The curated colour profiles.
	 *
	 * Each profile is a complete palette, not a set of accents: every surface,
	 * border and foreground is chosen for the light side, and the dark side is
	 * designed rather than derived, so “Indigo at night” is as deliberate as
	 * “Indigo in daylight”. `default` keeps the shipped stylesheet's own
	 * palette and its automatic dark values.
	 *
	 * A profile may be printed, inherited from the theme or overridden one
	 * colour at a time; the settings screen only ever stores the slug.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function profiles() {
		$profiles = array(
			'default'    => array(
				'label'  => __( 'Neutral — the default palette', 'usercraft-membership' ),
				'colors' => array(),
				'dark'   => array(),
			),
			'indigo'     => array(
				'label'  => __( 'Indigo — confident and modern', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#4f46e5',
					'accent'  => '#818cf8',
					'text'    => '#1b1b2f',
					'muted'   => '#5b5b74',
					'bg'      => '#ffffff',
					'soft'    => '#f7f7ff',
					'sunken'  => '#eef0ff',
					'border'  => '#e4e4f2',
					'strong'  => '#cfcfe4',
				),
				'dark'   => array(
					'primary' => '#818cf8',
					'accent'  => '#a5b4fc',
					'text'    => '#ecebfa',
					'muted'   => '#a8a7c0',
					'bg'      => '#12121c',
					'soft'    => '#191926',
					'sunken'  => '#212132',
					'border'  => '#2c2c3f',
					'strong'  => '#3b3b52',
				),
			),
			'ocean-blue' => array(
				'label'  => __( 'Ocean Blue — clear and calm', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#0369a1',
					'accent'  => '#0ea5e9',
					'text'    => '#0c2233',
					'muted'   => '#5b7285',
					'bg'      => '#ffffff',
					'soft'    => '#f0f9ff',
					'sunken'  => '#e0f2fe',
					'border'  => '#cfe7f5',
					'strong'  => '#a9cbe0',
				),
				'dark'   => array(
					'primary' => '#38bdf8',
					'accent'  => '#7dd3fc',
					'text'    => '#e6f1f8',
					'muted'   => '#9fb6c6',
					'bg'      => '#0b1620',
					'soft'    => '#101f2b',
					'sunken'  => '#152a3a',
					'border'  => '#1e3648',
					'strong'  => '#2c4a60',
				),
			),
			'emerald'    => array(
				'label'  => __( 'Emerald — fresh and grounded', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#047857',
					'accent'  => '#34d399',
					'text'    => '#08231b',
					'muted'   => '#4f7064',
					'bg'      => '#ffffff',
					'soft'    => '#ecfdf5',
					'sunken'  => '#d1fae5',
					'border'  => '#cdeadd',
					'strong'  => '#a7d3c1',
				),
				'dark'   => array(
					'primary' => '#34d399',
					'accent'  => '#6ee7b7',
					'text'    => '#e3f6ee',
					'muted'   => '#96b8a9',
					'bg'      => '#08150f',
					'soft'    => '#0d1f18',
					'sunken'  => '#122a21',
					'border'  => '#1c3a2e',
					'strong'  => '#2a5041',
				),
			),
			'violet'     => array(
				'label'  => __( 'Violet — rich and expressive', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#7c3aed',
					'accent'  => '#c084fc',
					'text'    => '#20122f',
					'muted'   => '#6b5a7e',
					'bg'      => '#ffffff',
					'soft'    => '#faf5ff',
					'sunken'  => '#f3e8ff',
					'border'  => '#e9d5ff',
					'strong'  => '#cdb3e3',
				),
				'dark'   => array(
					'primary' => '#a78bfa',
					'accent'  => '#d8b4fe',
					'text'    => '#f1eafb',
					'muted'   => '#b4a4c8',
					'bg'      => '#150e21',
					'soft'    => '#1c142b',
					'sunken'  => '#251a38',
					'border'  => '#332647',
					'strong'  => '#46335e',
				),
			),
			'rose'       => array(
				'label'  => __( 'Rose — warm and inviting', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#be123c',
					'accent'  => '#fb7185',
					'text'    => '#251016',
					'muted'   => '#7d5b64',
					'bg'      => '#fffafc',
					'soft'    => '#fff1f2',
					'sunken'  => '#ffe4e6',
					'border'  => '#fecdd3',
					'strong'  => '#e4b4bd',
				),
				'dark'   => array(
					'primary' => '#fb7185',
					'accent'  => '#fda4af',
					'text'    => '#fbeef1',
					'muted'   => '#c3a3ac',
					'bg'      => '#1a0f13',
					'soft'    => '#22151a',
					'sunken'  => '#2c1b21',
					'border'  => '#3b242c',
					'strong'  => '#54323c',
				),
			),
			'slate'      => array(
				'label'  => __( 'Slate — quiet and precise', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#334155',
					'accent'  => '#64748b',
					'text'    => '#0f172a',
					'muted'   => '#5a6b80',
					'bg'      => '#ffffff',
					'soft'    => '#f8fafc',
					'sunken'  => '#f1f5f9',
					'border'  => '#e2e8f0',
					'strong'  => '#cbd5e1',
				),
				'dark'   => array(
					'primary' => '#94a3b8',
					'accent'  => '#cbd5e1',
					'text'    => '#e8eef7',
					'muted'   => '#9aabc0',
					'bg'      => '#0b0f16',
					'soft'    => '#111824',
					'sunken'  => '#182131',
					'border'  => '#232f42',
					'strong'  => '#33445c',
				),
			),
		);

		/**
		 * Filter the curated colour profiles.
		 *
		 * @param array $profiles slug => array( label, colors, dark ).
		 */
		return apply_filters( 'usercraft_theme_profiles', $profiles );
	}

	/**
	 * Colour presets shipped with the plugin.
	 *
	 * The curated profiles come first; the presets older versions shipped stay
	 * available so a site that chose one keeps exactly the palette it had.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public function presets() {
		$presets = array(
			'default'  => array(
				'label'  => __( 'Default (the plugin’s own colors)', 'usercraft-membership' ),
				'colors' => array(),
			),
			'light'    => array(
				'label'  => __( 'Light — clean white and blue', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#2563eb',
					'accent'  => '#0ea5e9',
					'text'    => '#111827',
					'muted'   => '#6b7280',
					'bg'      => '#ffffff',
					'soft'    => '#f8fafc',
					'sunken'  => '#eef2f7',
					'border'  => '#e2e8f0',
					'strong'  => '#cbd5e1',
				),
			),
			'ocean'    => array(
				'label'  => __( 'Ocean — teal and deep blue', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#0f766e',
					'accent'  => '#0891b2',
					'text'    => '#0f172a',
					'muted'   => '#64748b',
					'bg'      => '#ffffff',
					'soft'    => '#f0fdfa',
					'sunken'  => '#e6fffa',
					'border'  => '#cceee8',
					'strong'  => '#99d9d0',
				),
			),
			'sunset'   => array(
				'label'  => __( 'Sunset — warm orange and red', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#c2410c',
					'accent'  => '#f59e0b',
					'text'    => '#1c1917',
					'muted'   => '#78716c',
					'bg'      => '#fffdf9',
					'soft'    => '#fff7ed',
					'sunken'  => '#ffedd5',
					'border'  => '#fed7aa',
					'strong'  => '#fdba74',
				),
			),
			'forest'   => array(
				'label'  => __( 'Forest — natural green', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#166534',
					'accent'  => '#65a30d',
					'text'    => '#14201a',
					'muted'   => '#5b6b60',
					'bg'      => '#ffffff',
					'soft'    => '#f6fbf4',
					'sunken'  => '#ecf6e6',
					'border'  => '#d6e7cc',
					'strong'  => '#b4d3a4',
				),
			),
			'rose'     => array(
				'label'  => __( 'Rose — soft pink', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#be185d',
					'accent'  => '#f472b6',
					'text'    => '#1f1417',
					'muted'   => '#7c6870',
					'bg'      => '#fffafc',
					'soft'    => '#fdf2f8',
					'sunken'  => '#fce7f3',
					'border'  => '#fbcfe8',
					'strong'  => '#f9a8d4',
				),
			),
			'nord'     => array(
				'label'  => __( 'Nord — calm slate blue', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#4f6e95',
					'accent'  => '#88c0d0',
					'text'    => '#2e3440',
					'muted'   => '#4c566a',
					'bg'      => '#ffffff',
					'soft'    => '#f4f6f9',
					'sunken'  => '#e9edf2',
					'border'  => '#d8dee9',
					'strong'  => '#c2cbd8',
				),
			),
			'mono'     => array(
				'label'  => __( 'Mono — minimal black and white', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#111111',
					'accent'  => '#6b7280',
					'text'    => '#111111',
					'muted'   => '#737373',
					'bg'      => '#ffffff',
					'soft'    => '#fafafa',
					'sunken'  => '#f0f0f0',
					'border'  => '#e5e5e5',
					'strong'  => '#d4d4d4',
				),
			),
			'midnight' => array(
				'label'  => __( 'Midnight — dark surfaces', 'usercraft-membership' ),
				'colors' => array(
					'primary' => '#60a5fa',
					'accent'  => '#34d399',
					'text'    => '#e8ecf3',
					'muted'   => '#a4adbd',
					'bg'      => '#151822',
					'soft'    => '#1b1f2b',
					'sunken'  => '#232838',
					'border'  => '#2c3242',
					'strong'  => '#3c4356',
				),
			),
		);

		// The curated profiles win a slug clash: `rose` is both a profile and a
		// preset an older version shipped, and the profile is the complete one.
		$presets = array_merge( $presets, $this->profiles() );

		/**
		 * Filter the shipped appearance presets.
		 *
		 * @param array $presets slug => array( label, colors ).
		 */
		return apply_filters( 'usercraft_theme_presets', $presets );
	}

	/**
	 * Custom (per-site) override fields.
	 *
	 * @return array<string,array<string,string>>
	 */
	public function custom_fields() {
		return apply_filters(
			'usercraft_theme_fields',
			array(
				'inherit'         => array(
					'label'   => __( 'Color source', 'usercraft-membership' ),
					'type'    => 'select',
					'options' => array(
						''      => __( 'UserCraft palette (pick a preset or single colors below)', 'usercraft-membership' ),
						'theme' => __( 'Inherit from the active theme', 'usercraft-membership' ),
					),
					'help'    => __( 'Inheriting takes the main, box and text colors from your theme palette instead of the preset. A single color set below still overrides the theme. Dark mode is UserCraft’s own either way.', 'usercraft-membership' ),
				),
				'primary'         => array(
					'label'   => __( 'Primary color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'buttons, links, active tabs, badges and the cover gradient', 'usercraft-membership' ),
				),
				'accent'          => array(
					'label'   => __( 'Accent color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'the second color of the cover gradient and highlighted details', 'usercraft-membership' ),
				),
				'text'            => array(
					'label'   => __( 'Text color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'headings, body text, form labels and member cards', 'usercraft-membership' ),
				),
				'bg'              => array(
					'label'   => __( 'Surface / box background', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'cards, panels, forms and input boxes', 'usercraft-membership' ),
				),
				'soft'            => array(
					'label'   => __( 'Soft background (panels, notices)', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'the panel behind the tabs, notices, repeater rows and the account sidebar', 'usercraft-membership' ),
				),
				'border'          => array(
					'label'   => __( 'Border color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'card edges, separators, input outlines and the tab strip', 'usercraft-membership' ),
				),
				'dark_mode'       => array(
					'label'   => __( 'Dark mode', 'usercraft-membership' ),
					'type'    => 'select',
					'options' => array(
						'dark'   => __( 'Always dark', 'usercraft-membership' ),
						'light'  => __( 'Always light', 'usercraft-membership' ),
						'device' => __( 'Follow the visitor’s device setting', 'usercraft-membership' ),
						'theme'  => __( 'Follow the site theme (default)', 'usercraft-membership' ),
					),
					'help'    => __( '“Follow the site theme” takes the answer from your theme’s own light/dark switch and falls back to light when it has none. “Follow the visitor’s device setting” asks the browser. The two “always” choices override both, for every visitor.', 'usercraft-membership' ),
					'applies' => __( 'every UserCraft screen and profile card, on any theme', 'usercraft-membership' ),
				),
				'dark_primary'    => array(
					'label'   => __( 'Dark mode: primary color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'buttons, links and active tabs while dark mode shows', 'usercraft-membership' ),
				),
				'dark_accent'     => array(
					'label'   => __( 'Dark mode: accent color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'the cover gradient while dark mode shows', 'usercraft-membership' ),
				),
				'dark_text'       => array(
					'label'   => __( 'Dark mode: text color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'headings and body text while dark mode shows', 'usercraft-membership' ),
				),
				'dark_bg'         => array(
					'label'   => __( 'Dark mode: background', 'usercraft-membership' ),
					'type'    => 'color',
					'help'    => __( 'Leave a color empty to keep the derived dark value.', 'usercraft-membership' ),
					'applies' => __( 'cards, panels, forms and input boxes while dark mode shows', 'usercraft-membership' ),
				),
				'dark_soft'       => array(
					'label'   => __( 'Dark mode: soft background', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'panels, notices and repeater rows while dark mode shows', 'usercraft-membership' ),
				),
				'dark_border'     => array(
					'label'   => __( 'Dark mode: border color', 'usercraft-membership' ),
					'type'    => 'color',
					'applies' => __( 'card edges, separators and input outlines while dark mode shows', 'usercraft-membership' ),
				),
				'radius'          => array(
					'label'   => __( 'Corner radius', 'usercraft-membership' ),
					'type'    => 'text',
					'help'    => __( 'Any CSS length, for example 12px or 1rem.', 'usercraft-membership' ),
					'applies' => __( 'cards, buttons, inputs and panels', 'usercraft-membership' ),
				),
				'font'            => array(
					'label' => __( 'Font family', 'usercraft-membership' ),
					'type'  => 'text',
					'help'  => __( 'Used inside UserCraft pages only. Leave empty to inherit your theme font.', 'usercraft-membership' ),
				),
				'profile_style'   => array(
					'label'   => __( 'Profile card style', 'usercraft-membership' ),
					'type'    => 'select',
					'options' => array(
						''         => __( 'Default (rounded cards)', 'usercraft-membership' ),
						'flat'     => __( 'Flat (no shadows)', 'usercraft-membership' ),
						'bordered' => __( 'Bordered (strong outlines)', 'usercraft-membership' ),
						'compact'  => __( 'Compact (tighter spacing)', 'usercraft-membership' ),
					),
				),
			)
		);
	}

	/**
	 * Stored appearance settings.
	 *
	 * @return array<string,string>
	 */
	public function settings() {
		$stored = Usercraft()->options()->get( 'appearance', array() );
		$stored = is_array( $stored ) ? $stored : array();

		$defaults = array(
			'preset'          => 'default',
			'inherit'         => '',
			'primary'         => '',
			'accent'          => '',
			'text'            => '',
			'bg'              => '',
			'soft'            => '',
			'border'          => '',
			'radius'          => '',
			'font'            => '',
			'profile_style'   => '',
			'dark_mode'       => 'theme',
			'dark_primary'    => '',
			'dark_accent'     => '',
			'dark_text'       => '',
			'dark_bg'         => '',
			'dark_soft'       => '',
			'dark_border'     => '',
		);

		return array_merge( $defaults, array_intersect_key( $stored, $defaults ) );
	}

	/**
	 * Sanitize submitted appearance values.
	 *
	 * @param array $raw Raw values.
	 * @return array
	 */
	public function sanitize( $raw ) {
		$raw     = is_array( $raw ) ? $raw : array();
		$presets = $this->presets();
		$clean   = array();

		$preset          = isset( $raw['preset'] ) ? sanitize_key( $raw['preset'] ) : 'default';
		$clean['preset'] = isset( $presets[ $preset ] ) ? $preset : 'default';

		foreach ( $this->custom_fields() as $id => $field ) {
			if ( 'dark_mode' === $id ) {
				$value        = isset( $raw[ $id ] ) ? sanitize_key( $raw[ $id ] ) : 'theme';
				$clean[ $id ] = in_array( $value, array( 'dark', 'light', 'device', 'theme' ), true ) ? $value : 'theme';
				continue;
			}

			if ( 'profile_style' === $id || 'select' === $field['type'] ) {
				$value        = isset( $raw[ $id ] ) ? sanitize_key( $raw[ $id ] ) : '';
				$clean[ $id ] = array_key_exists( $value, (array) $field['options'] ) ? $value : '';
				continue;
			}

			if ( 'color' === $field['type'] ) {
				$value        = isset( $raw[ $id ] ) ? sanitize_hex_color( trim( (string) $raw[ $id ] ) ) : '';
				$clean[ $id ] = $value ? $value : '';
				continue;
			}

			if ( 'radius' === $id ) {
				$value        = isset( $raw[ $id ] ) ? trim( (string) $raw[ $id ] ) : '';
				$clean[ $id ] = preg_match( '/^[0-9.]+(px|rem|em|%)$/', $value ) ? $value : '';
				continue;
			}

			if ( 'font' === $id ) {
				$clean[ $id ] = $this->font_family( isset( $raw[ $id ] ) ? $raw[ $id ] : '' );
				continue;
			}

			$clean[ $id ] = isset( $raw[ $id ] ) ? sanitize_text_field( $raw[ $id ] ) : '';
		}

		return $clean;
	}

	/**
	 * The palette of the active preset, before any per-site overrides.
	 *
	 * Used by the settings screen so each colour swatch starts on the preset
	 * value and the “Default” button reverts to it rather than to the last
	 * override.
	 *
	 * @return array<string,string>
	 */
	public function base_colors() {
		$settings = $this->settings();
		$presets  = $this->presets();

		$preset = isset( $presets[ $settings['preset'] ] ) ? $settings['preset'] : 'default';
		$base   = $presets[ $preset ]['colors'];

		// "Default" keeps the built-in palette + automatic dark mode.
		if ( 'default' !== $preset ) {
			// Any chosen preset overrides the shipped stylesheet.
			$base['custom'] = 1;
		}

		if ( empty( $base ) ) {
			$base                 = array(
				'primary' => '#2f6fed',
				'accent'  => '#12b886',
				'text'    => '#16181d',
				'muted'   => '#5c6470',
				'bg'      => '#ffffff',
				'soft'    => '#f5f7fa',
				'sunken'  => '#eef1f6',
				'border'  => '#dfe3ea',
				'strong'  => '#c6ccd7',
			);
			$base['uses_default'] = 1;
		}

		return array_merge(
			array( 'radius' => '12px', 'font' => '', 'profile_style' => '' ),
			$base
		);
	}

	/**
	 * Resolve the active palette (preset colors + site overrides).
	 *
	 * @return array<string,string>
	 */
	public function colors() {
		$settings = $this->settings();
		$presets  = $this->presets();
		$preset   = isset( $presets[ $settings['preset'] ] ) ? $settings['preset'] : 'default';
		$base     = $this->base_colors();

		foreach ( array( 'primary', 'accent', 'text', 'bg', 'soft', 'border' ) as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				$base[ $key ]   = $settings[ $key ];
				$base['custom'] = 1;
			}
		}

		if ( ! empty( $settings['radius'] ) ) {
			$base['radius'] = $settings['radius'];
			$base['custom'] = 1;
		}
		if ( ! empty( $settings['font'] ) ) {
			$base['font']   = $settings['font'];
			$base['custom'] = 1;
		}
		if ( ! empty( $settings['profile_style'] ) ) {
			$base['profile_style'] = $settings['profile_style'];
			$base['custom']        = 1;
		}

		/**
		 * Filter the resolved appearance colors.
		 *
		 * @param array  $base     Color map.
		 * @param string $preset   Preset slug.
		 * @param array  $settings Stored settings.
		 */
		return apply_filters( 'usercraft_appearance_colors', $base, $preset, $settings );
	}

	/**
	 * Is the palette the untouched shipped default?
	 *
	 * @return bool
	 */
	public function is_default() {
		return empty( $this->colors()['custom'] );
	}

	/**
	 * Does the site theme decide the scheme?
	 *
	 * True only in `theme` mode, which is the one mode that reads the page and
	 * therefore needs the small script. Every other answer is already in the
	 * stylesheet, so nothing is loaded and nothing can disagree.
	 *
	 * @return bool
	 */
	public function follows_theme() {
		return 'theme' === $this->dark_mode();
	}

	/**
	 * The chosen dark mode.
	 *
	 * Four states, two answers each:
	 *  - `dark`   — always dark, for every visitor on every device;
	 *  - `light`  — always light, even on a device set to dark;
	 *  - `device` — follow the visitor's device setting;
	 *  - `theme`  — follow the site theme's own light/dark switch (the default).
	 *
	 * The two “follow” states differ in what decides: the device is the only
	 * answer in `device`, the theme is the only answer in `theme` (and a theme
	 * with no switch means light). A value stored by an earlier version is read
	 * as the state it behaved as: `auto` watched the device and let a theme
	 * switch overrule it, which is today's `theme`; `on` was the same switch on
	 * a dark device; `off` never switched at all.
	 *
	 * @return string One of dark, light, device, theme.
	 */
	public function dark_mode() {
		$mode = isset( $this->settings()['dark_mode'] ) ? (string) $this->settings()['dark_mode'] : 'theme';

		$legacy = array(
			'auto' => 'theme',
			'on'   => 'device',
			'off'  => 'light',
		);

		if ( isset( $legacy[ $mode ] ) ) {
			$mode = $legacy[ $mode ];
		}

		return in_array( $mode, array( 'dark', 'light', 'device', 'theme' ), true ) ? $mode : 'theme';
	}

	/**
	 * The palette dark mode shows.
	 *
	 * The surfaces are the shipped dark ones, so the default palette switches
	 * exactly as the stylesheet does on its own. A light palette that is
	 * already dark (the Midnight preset, a dark inherited theme) is kept as it
	 * is instead of being darkened twice, and the brand colors always travel
	 * from the light palette — dark mode is the same site, lit differently.
	 *
	 * @param array $light Light palette to derive from; defaults to colors().
	 * @return array<string,string>
	 */
	public function dark_colors( array $light = array() ) {
		if ( empty( $light ) ) {
			$light = $this->colors();
		}

		$settings = $this->settings();
		$bg       = isset( $light['bg'] ) ? trim( (string) $light['bg'] ) : '';
		$already  = '' !== $bg && $this->luminance( $bg ) < 0.2;

		if ( $already ) {
			$dark = $light;
		} else {
			$dark = array(
				'primary' => isset( $light['primary'] ) ? $light['primary'] : '#2f6fed',
				'accent'  => isset( $light['accent'] ) ? $light['accent'] : '#12b886',
				'text'    => '#e9ecf1',
				'muted'   => '#a2abb8',
				'bg'      => '#15171c',
				'soft'    => '#1b1e24',
				'sunken'  => '#21242b',
				'border'  => '#2b2f38',
				'strong'  => '#3a3f4a',
			);

			// A curated profile brings its own night palette. It is applied
			// before the site owner's single colours, so an edit still wins.
			$designed = $this->preset_dark_colors();

			if ( $designed ) {
				$dark = array_merge( $dark, $designed );
			}
		}

		// The shape of the interface does not change with the light.
		foreach ( array( 'radius', 'font', 'profile_style' ) as $key ) {
			$dark[ $key ] = isset( $light[ $key ] ) ? $light[ $key ] : '';
		}

		// Colors the site owner set by hand always win over derived ones.
		$map = array(
			'dark_primary' => 'primary',
			'dark_accent'  => 'accent',
			'dark_text'    => 'text',
			'dark_bg'      => 'bg',
			'dark_soft'    => 'soft',
			'dark_border'  => 'border',
		);

		$edited = false;
		foreach ( $map as $setting => $key ) {
			if ( ! empty( $settings[ $setting ] ) ) {
				$dark[ $key ] = $settings[ $setting ];
				$edited       = true;
			}
		}

		// A hand-picked dark surface gets its matching partners (panels,
		// borders, muted labels) derived from it, so the surfaces never mix a
		// custom background with the stock ones. Only a background edit needs
		// this: recolouring the button must not throw away the designed panels
		// of the active profile.
		if ( ! empty( $settings['dark_bg'] ) && ! empty( $dark['bg'] ) && ! empty( $dark['text'] ) ) {
			if ( empty( $settings['dark_soft'] ) ) {
				$dark['soft']   = $this->mix( $dark['text'], $dark['bg'], 6 );
				$dark['sunken'] = $this->mix( $dark['text'], $dark['bg'], 11 );
			}
			if ( empty( $settings['dark_border'] ) ) {
				$dark['border'] = $this->mix( $dark['text'], $dark['bg'], 17 );
				$dark['strong'] = $this->mix( $dark['text'], $dark['bg'], 29 );
			}
			$dark['muted'] = $this->accessible_text(
				$this->mix( $dark['text'], $dark['bg'], 62 ),
				array( $dark['bg'], $dark['soft'], $dark['sunken'] )
			);
		}

		/**
		 * Filter the palette dark mode shows.
		 *
		 * @param array  $dark   Dark colors.
		 * @param array  $light  Light palette they were derived from.
		 * @param array  $settings Stored appearance settings.
		 */
		return apply_filters( 'usercraft_dark_colors', $dark, $light, $settings );
	}

	/**
	 * The CSS custom properties one palette prints.
	 *
	 * Shared by the light palette, the dark palette and the palette inherited
	 * from the theme: each surface-dependent color (labels on tinted pills,
	 * the unselected tab, panel shadows) is corrected against the surfaces it
	 * is shown on, and the dark side passes the dark surfaces.
	 *
	 * @param array $c        Resolved palette (may be partial for a theme).
	 * @param array $settings Stored appearance settings.
	 * @param bool  $dark     Whether these are the dark-mode values.
	 * @return string Declarations without the surrounding block.
	 */
	private function var_decl( array $c, array $settings, $dark = false ) {
		$get = static function ( $key ) use ( $c ) {
			return isset( $c[ $key ] ) ? trim( (string) $c[ $key ] ) : '';
		};

		$bg      = $get( 'bg' );
		$soft    = $get( 'soft' );
		$sunken  = $get( 'sunken' );
		$text    = $get( 'text' );
		$muted   = $get( 'muted' );
		$primary = $get( 'primary' );
		$accent  = $get( 'accent' );
		$border  = $get( 'border' );
		$strong  = $get( 'strong' );

		$vars = array();

		if ( $primary ) {
			$surfaces = array_values( array_filter( array( $bg, $soft, $sunken ) ) );

			$vars['--uc-primary'] = $primary;
			// On a dark surface a button reads better a shade lighter.
			$vars['--uc-primary-hover']    = $this->shade( $primary, $dark ? 14 : -12 );
			$vars['--uc-primary-text']     = $this->accessible_text( $primary, $surfaces ? $surfaces : array( '#ffffff' ) );
			$vars['--uc-primary-contrast'] = $this->contrast( $primary );
		}

		if ( $accent ) {
			$vars['--uc-accent'] = $accent;
		}

		if ( $bg && $text ) {
			// Fixed semantic fills shipped in the stylesheet; only their
			// text-safe partners depend on the surface they are shown on.
			$danger  = '#e03131';
			$warning = '#f08c00';
			$success = '#2f9e44';

			// Every surface text may sit on: page, panels, inputs and the tinted
			// status pills (backgrounds above the pill colors below).
			$surfaces         = array( $bg, $soft, $sunken );
			$danger_surfaces  = array_merge( $surfaces, array( $this->mix( $danger, $bg, 14 ) ) );
			$warning_surfaces = array_merge( $surfaces, array( $this->mix( $warning, $bg, 18 ) ) );
			$success_surfaces = array_merge( $surfaces, array( $this->mix( $success, $bg, 15 ) ) );

			// The inactive tab label is readable on the palette's surfaces. An
			// explicit text color from the site owner drives it first, so their
			// choice still leads; otherwise the muted color is corrected until it
			// reaches a readable contrast. The dark side uses its own muted
			// color: the owner's light text choice says nothing about dark mode.
			$tab_base = ( ! $dark && ! empty( $settings['text'] ) )
				? $this->mix( $text, $bg, 78 )
				: ( $muted ? $muted : $text );

			$vars['--uc-danger-text']      = $this->accessible_text( $danger, $danger_surfaces );
			$vars['--uc-danger-contrast']  = $this->contrast( $danger );
			$vars['--uc-warning-text']     = $this->accessible_text( $warning, $warning_surfaces );
			$vars['--uc-warning-contrast'] = $this->contrast( $warning );
			$vars['--uc-success-text']     = $this->accessible_text( $success, $success_surfaces );
			$vars['--uc-success-contrast'] = $this->contrast( $success );
			$vars['--uc-text']             = $text;
			if ( $muted ) {
				$vars['--uc-text-muted'] = $muted;
			}
			$vars['--uc-tab-text'] = $this->accessible_text( $tab_base, array( $bg, $soft ) );
			$vars['--uc-bg']       = $bg;
			if ( $soft ) {
				$vars['--uc-bg-soft'] = $soft;
			}
			if ( $sunken ) {
				$vars['--uc-bg-sunken'] = $sunken;
			}
			if ( $border ) {
				$vars['--uc-border'] = $border;
			}
			if ( $strong ) {
				$vars['--uc-border-strong'] = $strong;
			}
		} else {
			// A theme that publishes only part of a palette: declare what exists
			// and let the shipped stylesheet supply the rest.
			if ( $text ) {
				$vars['--uc-text'] = $text;
			}
			if ( $muted ) {
				$vars['--uc-text-muted'] = $muted;
			}
			if ( $bg ) {
				$vars['--uc-bg'] = $bg;
			}
			if ( $soft ) {
				$vars['--uc-bg-soft'] = $soft;
			}
			if ( $border ) {
				$vars['--uc-border'] = $border;
			}
		}

		// Shadows are re-declared so the dark block can pin or swap them: the
		// shipped stylesheet darkens them when the device prefers dark.
		$vars['--uc-shadow']    = $dark ? '0 4px 16px rgba(0, 0, 0, .4)' : '0 4px 12px rgba(16, 24, 40, .08)';
		$vars['--uc-shadow-lg'] = $dark ? '0 18px 40px rgba(0, 0, 0, .5)' : '0 18px 40px rgba(16, 24, 40, .14)';

		// Parts the browser draws itself — a file button, a scrollbar, the list
		// a <select> opens — follow the palette through this, so a forced dark
		// screen does not keep light native widgets.
		$vars['--uc-color-scheme'] = $dark ? 'dark' : 'light';

		$radius = $get( 'radius' );
		if ( $radius ) {
			$vars['--uc-radius']    = $radius;
			$vars['--uc-radius-sm'] = $this->scale_length( $radius, 0.66 );
			$vars['--uc-radius-lg'] = $this->scale_length( $radius, 1.5 );
		}

		$font = $this->font_family( $get( 'font' ) );
		if ( $font ) {
			$vars['--uc-font'] = $font;
		}

		$decl = '';
		foreach ( $vars as $prop => $value ) {
			$decl .= $prop . ':' . $value . ';';
		}

		return $decl;
	}

	/**
	 * Mirror the theme's own light/dark choice onto our palette.
	 *
	 * Only in automatic mode: an owner who pinned a mode has decided for every
	 * visitor, and a theme toggle must not quietly overrule that. The script is
	 * deliberately tiny and dependency-free — it runs before paint, straight
	 * after the stylesheet, and does nothing at all when the page never changes
	 * its appearance.
	 *
	 * @return void
	 */
	public function appearance_script() {
		if ( ! $this->follows_theme() ) {
			return;
		}

		if ( ! Usercraft()->assets()->needed() || ! wp_style_is( 'usercraft', 'enqueued' ) ) {
			return;
		}

		$relative = 'assets/js/appearance.js';

		wp_enqueue_script(
			'usercraft-appearance',
			Usercraft()->url( $relative ),
			array(),
			Assets::asset_version( $relative ),
			false
		);

		// It reads the theme attribute before the page settles; deferring keeps
		// it out of the parser's way without moving it past the first paint.
		wp_script_add_data( 'usercraft-appearance', 'strategy', 'defer' );

		wp_localize_script(
			'usercraft-appearance',
			'usercraftAppearance',
			array(
				'attribute' => 'data-uc-theme',
			)
		);
	}

	/**
	 * Stylesheet printed after assets/css/usercraft.css.
	 *
	 * @return string
	 */
	public function css() {
		$settings = $this->settings();
		$inherits = $this->inherits_theme();
		$light_c  = $inherits ? $this->theme_colors() : $this->colors();
		$light    = $this->var_decl( $light_c, $settings, false );
		$dark_c   = $this->dark_colors( $light_c );
		$dark     = $this->var_decl( $dark_c, $settings, true );
		$mode     = $this->dark_mode();

		// The shipped stylesheet already declares the default light palette, so
		// a palette of Usercraft's own is only written out when it differs from
		// it (a preset, a single color, an inherited theme palette).
		$own_light = $inherits || ! $this->is_default();

		$css = '';

		if ( 'dark' === $mode ) {
			// Always dark: the dark palette is *the* palette, for every visitor
			// on every device, so no media query is involved at all.
			$css .= ':root{' . $dark . '}';
			$css .= $this->arrow_css( isset( $dark_c['muted'] ) ? $dark_c['muted'] : '' );
		} else {
			if ( $light && $own_light ) {
				$css .= ':root{' . $light . '}';
				$css .= $this->arrow_css( isset( $light_c['muted'] ) ? $light_c['muted'] : '' );
			}

			if ( 'light' === $mode ) {
				// Always light pins the palette the shipped stylesheet would
				// otherwise swap for a device that prefers dark: the palette in
				// force (the theme's where it has one) written inside the query.
				$merged = array_merge( $this->colors(), array_filter( $light_c, 'strlen' ) );
				$pin    = $this->var_decl( $merged, $settings, false );

				$css .= '@media (prefers-color-scheme: dark){:root{' . $pin . '}}';
				$css .= '@media (prefers-color-scheme: dark){' . $this->arrow_css( isset( $light_c['muted'] ) ? $light_c['muted'] : '' ) . '}';
			} elseif ( 'device' === $mode ) {
				// Device: the dark palette shows whenever the visitor's browser
				// asks for it, and nothing else decides — a theme's own switch is
				// not read, so the page cannot contradict itself.
				$css .= '@media (prefers-color-scheme: dark){:root{' . $dark . '}}';
				$css .= '@media (prefers-color-scheme: dark){' . $this->arrow_css( isset( $dark_c['muted'] ) ? $dark_c['muted'] : '' ) . '}';

				// Native widgets (a file button, a scrollbar, an open <select>)
				// keep following the browser too, which is what the two-value
				// `color-scheme` says.
				$css .= ':root{--uc-color-scheme:light dark}';
			} else {
				// Theme (the default): the answer comes from the active theme's
				// own light/dark switch, in both directions — an explicit light
				// on a device set to dark stays light. The light palette is
				// written out in full so it can undo the dark one, not just add
				// to it, and a theme with no switch at all means light.
				$pin = $this->var_decl( array_merge( $this->colors(), array_filter( $light_c, 'strlen' ) ), $settings, false );

				// The shipped stylesheet swaps in its dark palette for a device
				// that prefers dark; that is the device's opinion, not the
				// theme's, so it is undone here and only the theme decides.
				if ( $light && ! $own_light ) {
					$css .= ':root{' . $light . '}';
					$css .= $this->arrow_css( isset( $light_c['muted'] ) ? $light_c['muted'] : '' );
				}

				$css .= ':root[data-theme="dark"]{' . $dark . '}';
				$css .= ':root[data-theme="dark"] ' . $this->arrow_css( isset( $dark_c['muted'] ) ? $dark_c['muted'] : '' );
				$css .= ':root[data-theme="light"]{' . $pin . '}';
				$css .= ':root[data-theme="light"] ' . $this->arrow_css( isset( $light_c['muted'] ) ? $light_c['muted'] : '' );

				// A theme that switches with a class, its own attribute or a
				// stylesheet swap says nothing here. A small script mirrors that
				// choice onto `data-uc-theme`, which is ours and cannot collide
				// with whatever the theme called its own, so the palette follows
				// the switch without a reload — and follows it back when the
				// visitor toggles again.
				$css .= ':root[data-uc-theme="dark"]{' . $dark . '}';
				$css .= ':root[data-uc-theme="dark"] ' . $this->arrow_css( isset( $dark_c['muted'] ) ? $dark_c['muted'] : '' );
				$css .= ':root[data-uc-theme="light"]{' . $pin . '}';
				$css .= ':root[data-uc-theme="light"] ' . $this->arrow_css( isset( $light_c['muted'] ) ? $light_c['muted'] : '' );
				$css .= ':root[data-uc-theme="dark"]{color-scheme:dark}';
				$css .= ':root[data-uc-theme="light"]{color-scheme:light}';
			}
		}

		$css .= $this->profile_style_css( isset( $light_c['profile_style'] ) ? $light_c['profile_style'] : '' );

		/**
		 * Filter the generated appearance CSS.
		 *
		 * @param string $css Markup.
		 * @param array  $c   Resolved colors.
		 */
		return apply_filters( 'usercraft_appearance_css', $css, $this->colors() );
	}

	/**
	 * Should the plugin take its colours from the active theme?
	 *
	 * @return bool
	 */
	public function inherits_theme() {
		$settings = $this->settings();

		return 'theme' === $settings['inherit'];
	}

	/**
	 * The dark palette the active profile ships, if it has one.
	 *
	 * Empty for the neutral profile (the stylesheet's own dark values are the
	 * design there) and while the palette is inherited from the site theme,
	 * because then the theme, not a profile, decides the light side and the
	 * dark side follows from it.
	 *
	 * @return array<string,string>
	 */
	private function preset_dark_colors() {
		if ( $this->inherits_theme() ) {
			return array();
		}

		$settings = $this->settings();
		$presets  = $this->presets();
		$slug     = isset( $settings['preset'] ) ? (string) $settings['preset'] : 'default';

		if ( isset( $presets[ $slug ]['dark'] ) && is_array( $presets[ $slug ]['dark'] ) ) {
			return $presets[ $slug ]['dark'];
		}

		return array();
	}

	/**
	 * The colour palette the active theme publishes.
	 *
	 * Slugs come from the theme's `theme.json` (block themes, and most modern
	 * classic themes, ship one). `__bg` and `__text` carry the *resolved*
	 * background and text colours, which is what a page actually reads on, so
	 * they win over any palette slot with a similar name.
	 *
	 * @return array<string,string>
	 */
	public function theme_palette() {
		$palette = array();

		if ( function_exists( 'wp_get_global_settings' ) ) {
			$theme = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );

			if ( is_array( $theme ) ) {
				foreach ( $theme as $entry ) {
					if ( ! is_array( $entry ) || empty( $entry['slug'] ) || empty( $entry['color'] ) ) {
						continue;
					}

					$hex = sanitize_hex_color( (string) $entry['color'] );
					if ( $hex ) {
						$palette[ (string) $entry['slug'] ] = $hex;
					}
				}
			}
		}

		// A classic theme publishes its palette through the editor palette
		// instead of theme.json. Reading it keeps “inherit” working on the
		// themes that still use add_theme_support( 'editor-color-palette' ).
		if ( empty( $palette ) && function_exists( 'get_theme_support' ) ) {
			$support = get_theme_support( 'editor-color-palette' );

			if ( is_array( $support ) && isset( $support[0] ) && is_array( $support[0] ) ) {
				foreach ( $support[0] as $entry ) {
					if ( ! is_array( $entry ) || empty( $entry['slug'] ) || empty( $entry['color'] ) ) {
						continue;
					}

					$hex = sanitize_hex_color( (string) $entry['color'] );
					if ( $hex ) {
						$palette[ (string) $entry['slug'] ] = $hex;
					}
				}
			}
		}

		if ( function_exists( 'wp_get_global_styles' ) ) {
			foreach ( array( 'background' => '__bg', 'text' => '__text' ) as $key => $slot ) {
				$value = wp_get_global_styles( array( 'color', $key ) );

				if ( ! is_string( $value ) ) {
					continue;
				}

				$value = trim( $value );
				$hex   = sanitize_hex_color( $value );

				// A block theme answers with a reference such as
				// `var(--wp--preset--color--base)`: follow it to the colour it
				// names, so the value can be mixed and contrasted here.
				if ( ! $hex && preg_match( '/var\(\s*--wp--preset--color--([a-z0-9-]+)\s*\)/i', $value, $matches ) && isset( $palette[ $matches[1] ] ) ) {
					$hex = $palette[ $matches[1] ];
				}

				if ( $hex ) {
					$palette[ $slot ] = $hex;
				}
			}
		}

		/**
		 * Filter the palette read from the active theme.
		 *
		 * @param array $palette Slug => hex colour.
		 */
		return apply_filters( 'usercraft_theme_palette', $palette );
	}

	/**
	 * First colour the theme actually defines, out of a list of candidates.
	 *
	 * @param array $slugs   Candidate slugs, most specific first.
	 * @param array $palette Palette map.
	 * @return string Hex colour, or an empty string when the theme has none.
	 */
	private function pick_color( $slugs, $palette ) {
		foreach ( (array) $slugs as $slug ) {
			if ( ! empty( $palette[ $slug ] ) ) {
				return $palette[ $slug ];
			}
		}

		return '';
	}

	/**
	 * The color palette the active theme provides.
	 *
	 * Inheriting is a starting point, not a lock: a single color set by the
	 * site owner still wins over the theme, so the theme's main color can be
	 * inherited while one surface is adjusted by hand. The result is a palette
	 * like any other (possibly partial when the theme publishes little), which
	 * css() then prints with the same code that prints a preset — the dark side
	 * included, so “always dark” works on an inherited theme as well.
	 *
	 * @return array<string,string>
	 */
	public function theme_colors() {
		$palette = $this->theme_palette();

		$bg      = $this->pick_color( array( '__bg', 'base', 'background', 'white' ), $palette );
		$text    = $this->pick_color( array( '__text', 'contrast', 'foreground', 'black' ), $palette );
		$primary = $this->pick_color( array( 'primary', 'accent', 'brand', 'secondary' ), $palette );
		$accent  = $this->pick_color( array( 'secondary', 'accent', 'tertiary', 'accent-2', 'accent-3' ), $palette );

		// A theme that names no brand colour yet paints its own buttons in the
		// text colour (Twenty Twenty-Five does exactly that); following it keeps
		// Usercraft looking like the rest of the site instead of dropping a blue
		// button onto a monochrome design.
		if ( ! $primary && $text ) {
			$primary = $text;
		}
		if ( ! $accent && $primary && $bg ) {
			$accent = $this->mix( $primary, $bg, 55 );
		}

		$settings = $this->settings();

		if ( ! empty( $settings['bg'] ) ) {
			$bg = $settings['bg'];
		}
		if ( ! empty( $settings['text'] ) ) {
			$text = $settings['text'];
		}
		if ( ! empty( $settings['primary'] ) ) {
			$primary = $settings['primary'];
		}
		if ( ! empty( $settings['accent'] ) ) {
			$accent = $settings['accent'];
		}

		$out = array(
			'bg'            => $bg,
			'text'          => $text,
			'primary'       => $primary,
			'accent'        => $accent,
			'radius'        => ! empty( $settings['radius'] ) ? $settings['radius'] : '',
			'font'          => ! empty( $settings['font'] ) ? $settings['font'] : '',
			'profile_style' => ! empty( $settings['profile_style'] ) ? $settings['profile_style'] : '',
			'custom'        => 1,
		);

		// Tinted surfaces are the theme's own text colour laid over its own
		// background, so they stay neutral on any palette and follow a theme
		// that switches between light and dark.
		if ( $bg && $text ) {
			$soft   = ! empty( $settings['soft'] ) ? $settings['soft'] : $this->mix( $text, $bg, 5 );
			$sunken = $this->mix( $text, $bg, 10 );

			$out['soft']   = $soft;
			$out['sunken'] = $sunken;
			$out['muted']  = $this->accessible_text( $this->mix( $text, $bg, 62 ), array( $bg, $soft, $sunken ) );
			$out['border'] = ! empty( $settings['border'] ) ? $settings['border'] : $this->mix( $text, $bg, 16 );
			$out['strong'] = $this->mix( $text, $bg, 28 );
		}

		return $out;
	}

	/**
	 * The dropdown arrow, drawn in the palette's muted colour.
	 *
	 * A native `<select>` draws its arrow as an image, so the colour cannot
	 * come from `currentColor`; writing it here keeps the arrow readable in
	 * dark mode and on a palette inherited from the theme.
	 *
	 * @param string $color Hex colour.
	 * @return string
	 */
	private function arrow_css( $color ) {
		$hex = sanitize_hex_color( (string) $color );

		if ( ! $hex ) {
			return '';
		}

		$svg = sprintf(
			"<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%s' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'><path d='M6 9l6 6 6-6'/></svg>",
			$hex
		);

		return '.uc-select{background-image:url("data:image/svg+xml,' . rawurlencode( $svg ) . '");}';
	}

	/**
	 * A font family list, or an empty string when the value is not one.
	 *
	 * The setting is written inside the inline stylesheet, so it is validated
	 * as CSS rather than as text: a comma-separated list of family names, and
	 * nothing that could end the declaration it is placed in.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private function font_family( $value ) {
		$value = trim( (string) preg_replace( '/\s+/', ' ', (string) $value ) );

		if ( '' === $value || strlen( $value ) > 200 ) {
			return '';
		}

		// Letters, digits, spaces, commas, dots, hyphens, underscores and
		// quotes only: no `;`, `{`, `}`, `(`, `)` or `\`, so the value cannot
		// close its declaration or open a rule of its own.
		if ( ! preg_match( '/^[A-Za-z0-9 _.,\'"-]+$/', $value ) ) {
			return '';
		}

		return $value;
	}

	/**
	 * Extra rules for the chosen profile style.
	 *
	 * @param string $style Style slug.
	 * @return string
	 */
	private function profile_style_css( $style ) {
		switch ( $style ) {
			case 'flat':
				return '.uc-form,.uc-panel,.uc-member-card,.uc-profile-header,.uc-account-header{box-shadow:none;}'
					. '.uc-member-card:hover{box-shadow:none;}';
			case 'bordered':
				return '.uc-form,.uc-panel,.uc-member-card,.uc-profile-header,.uc-account-header{border-width:2px;border-color:var(--uc-border-strong);box-shadow:none;}';
			case 'compact':
				return '.uc-form{padding:1.25rem;}.uc-panel{padding:1.25rem;}'
					. '.uc-fields{gap:.75rem;}.uc-profile-header{padding:1.25rem;gap:.75rem;}'
					. '.uc-member-card-grid{padding:1.25rem;gap:.75rem;}';
		}
		return '';
	}

	/**
	 * Print the palette on the front end.
	 *
	 * @return void
	 */
	public function stylesheet() {
		$css    = $this->css();
		$needed = Usercraft()->assets()->needed() && wp_style_is( 'usercraft', 'enqueued' );

		if ( $needed && $css ) {
			wp_add_inline_style( 'usercraft', $css );
		}
	}

	/**
	 * Choose a readable foreground for a background color.
	 *
	 * @param string $hex Background.
	 * @return string
	 */
	public function contrast( $hex ) {
		$rgb = $this->rgb( $hex );
		if ( ! $rgb ) {
			return '#ffffff';
		}

		$light = $this->ratio( '#ffffff', $hex );
		$dark  = $this->ratio( '#101418', $hex );

		return $dark > $light ? '#101418' : '#ffffff';
	}

	/**
	 * Blend a colour over another, mirroring CSS `color-mix(in srgb, ...)`.
	 *
	 * Used to derive readable text colours for the tinted status pills, whose
	 * background is the semantic fill mixed into the surface colour.
	 *
	 * @param string $fg  Colour.
	 * @param string $bg  Surface colour.
	 * @param int    $pct Percentage of $fg (0-100).
	 * @return string
	 */
	public function mix( $fg, $bg, $pct ) {
		$a = $this->rgb( $fg );
		$b = $this->rgb( $bg );

		if ( ! $a || ! $b ) {
			return $fg;
		}

		$pct = max( 0, min( 100, (float) $pct ) ) / 100;
		$out = array();
		foreach ( $a as $index => $channel ) {
			$out[] = max( 0, min( 255, (int) round( $channel * $pct + $b[ $index ] * ( 1 - $pct ) ) ) );
		}

		return sprintf( '#%02x%02x%02x', $out[0], $out[1], $out[2] );
	}

	/**
	 * Relative luminance of a hex colour (WCAG definition).
	 *
	 * @param string $hex Colour.
	 * @return float 0 (black) to 1 (white).
	 */
	public function luminance( $hex ) {
		$rgb = $this->rgb( $hex );
		if ( ! $rgb ) {
			return 0.0;
		}

		$channels = array();
		foreach ( $rgb as $channel ) {
			$value      = $channel / 255;
			$channels[] = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
		}

		return ( 0.2126 * $channels[0] ) + ( 0.7152 * $channels[1] ) + ( 0.0722 * $channels[2] );
	}

	/**
	 * WCAG contrast ratio between two colours.
	 *
	 * @param string $a First colour.
	 * @param string $b Second colour.
	 * @return float 1 to 21.
	 */
	public function ratio( $a, $b ) {
		$la = $this->luminance( $a );
		$lb = $this->luminance( $b );

		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Make a colour readable as text on a given surface.
	 *
	 * Darkens (or lightens) the colour until it reaches the requested contrast
	 * ratio, so a pastel brand colour or a dark palette never produces
	 * invisible labels.
	 *
	 * @param string $hex   Colour.
	 * @param string $bg    Surface colour.
	 * @param float  $min   Minimum contrast ratio.
	 * @return string
	 */
	public function accessible_text( $hex, $bg = '#ffffff', $min = 4.5 ) {
		$surfaces = is_array( $bg ) ? $bg : array( $bg );
		$surfaces = array_values( array_filter( $surfaces, array( $this, 'rgb' ) ) );

		if ( ! $this->rgb( $hex ) || empty( $surfaces ) ) {
			return $hex;
		}

		$readable = function ( $candidate ) use ( $surfaces, $min ) {
			foreach ( $surfaces as $surface ) {
				if ( $this->ratio( $candidate, $surface ) < $min ) {
					return false;
				}
			}
			return true;
		};

		if ( $readable( $hex ) ) {
			return $hex;
		}

		// Move away from the surfaces: darken a colour that sits below them,
		// lighten one that sits above them.
		$darken    = $this->luminance( $hex ) < $this->luminance( $surfaces[0] );
		$candidate = $hex;

		for ( $amount = 6; $amount <= 92; $amount += 6 ) {
			$candidate = $this->shade( $hex, $darken ? -$amount : $amount );
			if ( $readable( $candidate ) ) {
				return $candidate;
			}
		}

		return $this->shade( $candidate, $darken ? -8 : 8 );
	}

	/**
	 * Darken (negative) or lighten (positive) a hex color by a percentage.
	 *
	 * @param string $hex     Color.
	 * @param int    $percent Amount.
	 * @return string
	 */
	public function shade( $hex, $percent ) {
		$rgb = $this->rgb( $hex );
		if ( ! $rgb ) {
			return $hex;
		}

		$out = array();
		foreach ( $rgb as $channel ) {
			$value = $percent < 0
				? $channel * ( 1 + $percent / 100 )
				: $channel + ( 255 - $channel ) * ( $percent / 100 );
			$out[] = (int) max( 0, min( 255, round( $value ) ) );
		}

		return sprintf( '#%02x%02x%02x', $out[0], $out[1], $out[2] );
	}

	/**
	 * Scale a CSS length.
	 *
	 * @param string $length Length, e.g. 12px.
	 * @param float  $factor Factor.
	 * @return string
	 */
	private function scale_length( $length, $factor ) {
		if ( ! preg_match( '/^([0-9.]+)([a-z%]+)$/', trim( (string) $length ), $m ) ) {
			return $length;
		}
		return round( (float) $m[1] * $factor, 2 ) . $m[2];
	}

	/**
	 * Parse #rgb / #rrggbb into RGB channels.
	 *
	 * @param string $hex Color.
	 * @return array|false
	 */
	private function rgb( $hex ) {
		$hex = ltrim( trim( (string) $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
			return false;
		}
		return array(
			hexdec( substr( $hex, 0, 2 ) ),
			hexdec( substr( $hex, 2, 2 ) ),
			hexdec( substr( $hex, 4, 2 ) ),
		);
	}
}
