<?php
declare(strict_types=1);

/**
 * Public helper API.
 *
 * These `usercraft_*` functions are the stable surface add-ons and themes should use.
 * They intentionally stay small and delegate to services.
 *
 * @package Usercraft
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read an option.
 *
 * @param string $id      Option id.
 * @param mixed  $default Fallback value.
 * @return mixed
 */
function usercraft_get_option( $id, $default = null ) {
	return Usercraft()->options()->get_filtered( $id, $default );
}

/**
 * Update an option.
 *
 * @param string $id    Option id.
 * @param mixed  $value Value.
 * @return bool
 */
function usercraft_update_option( $id, $value ) {
	return Usercraft()->options()->update( $id, $value );
}

/**
 * Get the URL of one of the plugin pages.
 *
 * @param string $key Page key (user|login|register|password|account|members|submit|my_posts).
 * @return string
 */
function usercraft_get_page_url( $key ) {
	$id = Usercraft()->options()->page_id( $key );
	return $id ? (string) get_permalink( $id ) : home_url( '/' );
}

/**
 * Get the id of one of the plugin pages.
 *
 * @param string $key Page key.
 * @return int
 */
function usercraft_get_page_id( $key ) {
	return Usercraft()->options()->page_id( $key );
}

/**
 * Get the shipped ("core") form id for a mode.
 *
 * @param string $mode register|login|profile|password|post.
 * @return int
 */
function usercraft_get_core_form_id( $mode ) {
	return Usercraft()->forms()->core_form_id( $mode );
}

/**
 * Currently viewed user id (profile pages fall back to the author).
 *
 * @return int
 */
function usercraft_get_user_id() {
	return Usercraft()->user()->current_id();
}

/**
 * Is the current visitor logged in?
 *
 * @return bool
 */
function usercraft_is_logged_in() {
	return is_user_logged_in();
}

/**
 * Get a user meta value with Usercraft defaults applied.
 *
 * @param string   $key     Meta key.
 * @param int|null $user_id User id, defaults to current.
 * @return mixed
 */
function usercraft_get_user_meta( $key, $user_id = null ) {
	return Usercraft()->user()->get_meta( $key, $user_id );
}

/**
 * Update a user meta value (fires the Usercraft update hooks).
 *
 * @param string   $key     Meta key.
 * @param mixed    $value   Value.
 * @param int|null $user_id User id.
 * @return void
 */
function usercraft_update_user_meta( $key, $value, $user_id = null ) {
	Usercraft()->user()->update_meta( $key, $value, $user_id );
}

/**
 * Profile permalink for a user.
 *
 * @param int|null $user_id User id.
 * @return string
 */
function usercraft_get_profile_url( $user_id = null ) {
	return Usercraft()->user()->profile_url( $user_id );
}

/**
 * Account page URL for a user.
 *
 * @param int|null $user_id User id.
 * @param string   $tab     Optional tab slug.
 * @return string
 */
function usercraft_get_account_url( $user_id = null, $tab = '' ) {
	$url = usercraft_get_page_url( 'account' );
	if ( $tab ) {
		$url = add_query_arg( 'tab', $tab, $url );
	}
	return $url;
}

/**
 * Avatar tag for a user.
 *
 * @param int|null $user_id User id.
 * @param int      $size    Pixel size.
 * @param array    $args    Extra attributes.
 * @return string
 */
function usercraft_get_avatar( $user_id = null, $size = 96, $args = array() ) {
	return Usercraft()->user()->avatar( $user_id, $size, $args );
}

/**
 * Name a member is shown under.
 *
 * The site owner chooses the source once (display name, first and last name,
 * nickname, username) instead of every template deciding for itself.
 *
 * @param int|null $user_id User id.
 * @return string
 */
function usercraft_get_display_name( $user_id = null ) {
	$user_id = $user_id ? absint( $user_id ) : get_current_user_id();
	$user    = $user_id ? get_userdata( $user_id ) : null;

	if ( ! $user ) {
		return '';
	}

	$source = (string) Usercraft()->options()->get( 'display_name_source', 'display_name' );

	switch ( $source ) {
		case 'first_last':
			$name = trim( $user->first_name . ' ' . $user->last_name );
			break;
		case 'first_name':
			$name = (string) $user->first_name;
			break;
		case 'last_name':
			$name = (string) $user->last_name;
			break;
		case 'nickname':
			$name = (string) get_user_meta( $user_id, 'nickname', true );
			break;
		case 'user_login':
			$name = (string) $user->user_login;
			break;
		default:
			$name = (string) $user->display_name;
			break;
	}

	if ( '' === trim( $name ) ) {
		$name = (string) $user->display_name;
	}

	/**
	 * Filter the name a member is shown under.
	 *
	 * @param string $name    Visible name.
	 * @param int    $user_id Member.
	 * @param string $source  Chosen source.
	 */
	return (string) apply_filters( 'usercraft_display_name', $name, $user_id, $source );
}

/**
 * Order tabs the way the site owner arranged them.
 *
 * Tabs without a number (an add-on's new tab) keep their own position at the
 * end, so nothing disappears when the owner never touched the list.
 *
 * @param array<string,array> $tabs  Tabs keyed by slug.
 * @param array<string,int>   $order Slug => position.
 * @return array<string,array>
 */
function usercraft_order_tabs( array $tabs, array $order ) {
	if ( ! $tabs || ! $order ) {
		return $tabs;
	}

	$order    = usercraft_tab_positions( $order );
	$position = array_flip( array_keys( $tabs ) );
	$keys     = array_keys( $tabs );

	usort(
		$keys,
		function ( $a, $b ) use ( $order, $position ) {
			$oa = isset( $order[ $a ] ) ? (int) $order[ $a ] : 1000 + ( isset( $position[ $a ] ) ? (int) $position[ $a ] : 0 );
			$ob = isset( $order[ $b ] ) ? (int) $order[ $b ] : 1000 + ( isset( $position[ $b ] ) ? (int) $position[ $b ] : 0 );

			return $oa <=> $ob;
		}
	);

	$sorted = array();

	foreach ( $keys as $key ) {
		$sorted[ $key ] = $tabs[ $key ];
	}

	return $sorted;
}

/**
 * Make WordPress rebuild the stored rewrite rules on the next request.
 *
 * Called after a setting that decides an address is saved. Rebuilding right
 * here would store a rule set built from the values this request started
 * with — the profile rule still carries the old base and page — which is how
 * a changed address kept answering at the previous one while the new one
 * returned 404. Dropping the set lets the next request build it again, after
 * every plugin registered its rules and with the values that were just saved.
 *
 * @return void
 */
function usercraft_refresh_rewrite_rules() {
	delete_option( 'rewrite_rules' );
}

/**
 * Read a stored tab order as slug => position.
 *
 * The order is stored as the list of tabs, in the order they are shown. A
 * site saved before this release has a position per tab instead, and an
 * add-on may hand over either shape, so both are accepted here and the rest
 * of the plugin only ever deals with the positions.
 *
 * @param array $order Stored order (a list of slugs, or slug => position).
 * @return array<string,int>
 */
function usercraft_tab_positions( array $order ) {
	$positions = array();
	$next      = 1;

	foreach ( $order as $key => $value ) {
		if ( is_string( $key ) && ! is_numeric( $key ) ) {
			$slug     = sanitize_key( $key );
			$position = (int) $value;

			if ( '' === $slug ) {
				continue;
			}

			$positions[ $slug ] = $position > 0 ? $position : $next;
		} else {
			$slug = sanitize_key( is_scalar( $value ) ? (string) $value : '' );

			if ( '' === $slug ) {
				continue;
			}

			$positions[ $slug ] = $next;
		}

		++$next;
	}

	return $positions;
}

/**
 * Is the current user viewing their own profile?
 *
 * @param int|null $user_id Profile owner.
 * @return bool
 */
function usercraft_is_own_profile( $user_id = null ) {
	return get_current_user_id() && (int) get_current_user_id() === (int) $user_id;
}

/**
 * Render (or return) a plugin template.
 *
 * Theme overrides live in `theme/usercraft/{$template}.php`.
 *
 * @param string $template Template name relative to /templates, without extension.
 * @param array  $args     Variables exposed as `$args` inside the template.
 * @param bool   $echo     Whether to print or return.
 * @return string
 */
function usercraft_template( $template, $args = array(), $echo = true ) {
	return Usercraft()->template()->render( $template, $args, $echo );
}

/**
 * Register an add-on instance.
 *
 * @param \Usercraft\Addon\Addon $addon Add-on object.
 * @return void
 */
function usercraft_register_addon( $addon ) {
	Usercraft()->addons()->register( $addon );
}

/**
 * Registered add-ons.
 *
 * @return array<string,\Usercraft\Addon\Addon>
 */
function usercraft_get_addons() {
	return Usercraft()->addons()->all();
}

/**
 * Field definitions of a form.
 *
 * @param int   $form_id Form id.
 * @param array $args    Extra arguments.
 * @return array
 */
function usercraft_get_form_fields( $form_id, $args = array() ) {
	return Usercraft()->fields()->get_form_fields( $form_id, $args );
}

/**
 * Is the current request one of the plugin's pages?
 *
 * @param string $key Page key.
 * @return bool
 */
function usercraft_is_page( $key ) {
	$id = usercraft_get_page_id( $key );
	return $id && is_page( $id );
}

/**
 * The language this page is served in.
 *
 * An add-on that prints its own labels asks here rather than reading
 * `get_locale()` itself, so the answer is the same language the core's own
 * screens use: whatever WordPress resolved for this request — the site
 * language, or the one a multilingual plugin or the theme set. A language with
 * no translation prints the English source, which is what every string in this
 * project is written in.
 *
 * @return string A locale such as `fa_IR`.
 */
function usercraft_language() {
	if ( class_exists( '\\Usercraft\\I18n' ) && method_exists( '\\Usercraft\\I18n', 'addon_locale' ) ) {
		return \Usercraft\I18n::addon_locale();
	}

	return function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
}

/**
 * Is this page printed right to left?
 *
 * @return bool
 */
function usercraft_is_rtl() {
	if ( function_exists( 'is_rtl' ) && is_rtl() ) {
		return true;
	}

	return in_array( strtolower( substr( (string) usercraft_language(), 0, 2 ) ), array( 'ar', 'fa', 'he', 'ur' ), true );
}

/**
 * The colour scheme the site is in.
 *   * Three answers, because an add-on has three: `light`, `dark`, and `auto` when
	 * something else decides (the visitor's device, or the theme's own switch).
	 * The site owner's appearance setting is what is returned, and a theme that
	 * lets a visitor switch (the storefront theme does, with `data-theme` and a
	 * `usercraft_theme` cookie) is read too, so an add-on never disagrees with the page
	 * it is printed on.
	 *
	 * The four dark-mode settings collapse to three here on purpose: `device`
	 * and `theme` are both `auto`, because neither says which side of the switch
	 * this particular page ended up on, and guessing would be worse than saying
	 * “unknown”.
	 *
	 * @return string One of `light`, `dark`, `auto`.
	 */
function usercraft_scheme() {
	$mode = 'auto';

	if ( function_exists( 'UserCraft' ) && Usercraft()->themes() && method_exists( Usercraft()->themes(), 'dark_mode' ) ) {
		$mode = (string) Usercraft()->themes()->dark_mode();
	}

	if ( 'device' === $mode ) {
		$mode = 'auto';
	}

	// The theme's own visitor switch wins over a device preference, exactly as
	// it does for the theme's stylesheet; the owner's “always light” or “always
	// dark” still wins over both.
	if ( 'theme' === $mode && isset( $_COOKIE['usercraft_theme'] ) ) {
		$chosen = sanitize_key( (string) wp_unslash( $_COOKIE['usercraft_theme'] ) );

		if ( 'light' === $chosen || 'dark' === $chosen ) {
			$mode = $chosen;
		}
	}

	if ( 'theme' === $mode ) {
		$mode = 'auto';
	}

	/**
	 * Filter the colour scheme add-ons are printed in.
	 *
	 * @param string $mode One of `light`, `dark`, `auto`.
	 */
	return (string) apply_filters( 'usercraft_scheme', $mode );
}

/**
 * Trigger an email template.
 *
 * @param string $template Email template key.
 * @param int    $user_id  Recipient user id.
 * @param array  $tags     Extra merge tags.
 * @return bool
 */
function usercraft_send_email( $template, $user_id, $tags = array() ) {
	return Usercraft()->mail()->send_template( $template, $user_id, $tags );
}

/**
 * Get the member directory by id or the default one.
 *
 * @param int $id Directory post id (0 = default).
 * @return array
 */
function usercraft_get_directory( $id = 0 ) {
	return Usercraft()->directory()->get_settings( $id );
}
/**
 * The HTML the plugin's own markup may contain.
 *
 * Everything the plugin prints is built by its templates and by esc_*() calls,
 * so no request data reaches an echo unescaped. Escaping that markup at the
 * point of output — "escape late" — is still the rule, and this is the list
 * wp_kses() is given when it happens: the post list plus the attributes the
 * forms, tables and inline artwork need and the post list, written for post
 * content, does not carry.
 *
 * @return array<string,array<string,bool>>
 */
function usercraft_allowed_html() {
	$allowed = wp_kses_allowed_html( 'post' );

	if ( ! is_array( $allowed ) ) {
		$allowed = array();
	}

	// Form controls. The post list has dropped them, so a profile, account or
	// sign-up form has to be described here or its fields would be stripped.
	$form_tags = array(
		'form'     => array(
			'action'         => true,
			'accept-charset' => true,
			'enctype'        => true,
			'method'         => true,
			'name'           => true,
			'target'         => true,
			'novalidate'     => true,
		),
		'input'    => array(
			'type'         => true,
			'name'         => true,
			'value'        => true,
			'placeholder'  => true,
			'required'     => true,
			'disabled'     => true,
			'readonly'     => true,
			'checked'      => true,
			'autocomplete' => true,
			'autofocus'    => true,
			'maxlength'    => true,
			'minlength'    => true,
			'size'         => true,
			'list'         => true,
			'form'         => true,
			'src'          => true,
			'alt'          => true,
			'width'        => true,
			'height'       => true,
			'for'          => true,
		),
		'select'   => array(
			'name'         => true,
			'multiple'     => true,
			'required'     => true,
			'disabled'     => true,
			'size'         => true,
			'autocomplete' => true,
			'form'         => true,
		),
		'option'   => array(
			'value'    => true,
			'selected' => true,
			'disabled' => true,
			'label'    => true,
		),
		'optgroup' => array(
			'label'    => true,
			'disabled' => true,
		),
		'textarea' => array(
			'name'        => true,
			'rows'        => true,
			'cols'        => true,
			'wrap'        => true,
			'placeholder' => true,
			'required'    => true,
			'readonly'    => true,
			'disabled'    => true,
			'maxlength'   => true,
			'minlength'   => true,
			'spellcheck'  => true,
			'form'        => true,
		),
		'button'   => array(
			'type'     => true,
			'name'     => true,
			'value'    => true,
			'disabled' => true,
			'form'     => true,
		),
	);

	foreach ( $form_tags as $tag => $attributes ) {
		$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? (array) $allowed[ $tag ] : array(), $attributes );
	}

	$extra = array(
		'class'            => true,
		'id'               => true,
		'style'            => true,
		'title'            => true,
		'lang'             => true,
		'dir'              => true,
		'aria-pressed'     => true,
		'aria-hidden'      => true,
		'aria-label'       => true,
		'aria-labelledby'  => true,
		'aria-live'        => true,
		'aria-current'     => true,
		'aria-expanded'    => true,
		'aria-controls'    => true,
		'aria-busy'        => true,
		'aria-invalid'     => true,
		'aria-atomic'      => true,
		'aria-relevant'    => true,
		'aria-selected'    => true,
		'aria-checked'     => true,
		'aria-describedby' => true,
		'aria-valuemin'    => true,
		'aria-valuemax'    => true,
		'aria-valuenow'    => true,
		'role'             => true,
		'tabindex'         => true,
		'hidden'           => true,
		'open'             => true,
		'min'              => true,
		'max'              => true,
		'step'             => true,
		'pattern'          => true,
		'multiple'         => true,
		'accept'           => true,
		'capture'          => true,
		'spellcheck'       => true,
		'inputmode'        => true,
		'enterkeyhint'     => true,
		'loading'          => true,
		'decoding'         => true,
		'fetchpriority'    => true,
		'srcset'           => true,
		'sizes'            => true,
		'referrerpolicy'   => true,
		'download'         => true,
		'hreflang'         => true,
		'colspan'          => true,
		'rowspan'          => true,
		'scope'            => true,
		'data-*'           => true,
	);

	foreach ( $allowed as $tag => $attributes ) {
		$allowed[ $tag ] = array_merge( (array) $attributes, $extra );
	}

	// Inline artwork: the blue check, the social network logos and the mark.
	$svg = array(
		'viewBox'             => true,
		'viewbox'             => true,
		'xmlns'               => true,
		'fill'                => true,
		'fill-rule'           => true,
		'clip-rule'           => true,
		'fill-opacity'        => true,
		'stroke'              => true,
		'stroke-width'        => true,
		'stroke-linecap'      => true,
		'stroke-linejoin'     => true,
		'stroke-miterlimit'   => true,
		'stroke-dasharray'    => true,
		'stroke-dashoffset'   => true,
		'stroke-opacity'      => true,
		'opacity'             => true,
		'd'                   => true,
		'cx'                  => true,
		'cy'                  => true,
		'r'                   => true,
		'rx'                  => true,
		'ry'                  => true,
		'x'                   => true,
		'y'                   => true,
		'x1'                  => true,
		'x2'                  => true,
		'y1'                  => true,
		'y2'                  => true,
		'points'              => true,
		'transform'           => true,
		'preserveAspectRatio' => true,
		'preserveaspectratio' => true,
		'focusable'           => true,
		'version'             => true,
		'baseProfile'         => true,
		'data-*'              => true,
	);

	foreach ( array( 'svg', 'path', 'circle', 'rect', 'g', 'line', 'polyline', 'polygon', 'ellipse', 'defs', 'use', 'symbol', 'title', 'desc', 'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask' ) as $tag ) {
		// The shared attributes too: an icon carries its own class and its
		// `aria-hidden`, and kses would otherwise strip both from the artwork
		// and leave an SVG a stylesheet cannot size and a reader cannot skip.
		$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? (array) $allowed[ $tag ] : array(), $svg, $extra );
	}

	// `script` is not allowed on purpose: the only script the plugin prints is the
	// Telegram widget, and it is put outside this filtered markup by
	// usercraft_telegram_widget() instead of being allowlisted here.

	/**
	 * Filter the HTML the plugin's own markup may contain.
	 *
	 * @param array $allowed Allowed tags and attributes.
	 */
	return (array) apply_filters( 'usercraft_allowed_html', $allowed );
}

/**
 * Filter the plugin's markup, and give SVG back the case it needs.
 *
 * wp_kses() lowercases attribute names, and SVG's own are case-sensitive: an
 * icon left with `viewbox` has no box, so a browser draws its paths at their
 * own size and the icon is cropped. The two attributes the plugin prints are
 * put back once the filter has run.
 *
 * @param string $html Markup built by the plugin.
 * @return string
 */
function usercraft_safe_html( $html ) {
	$html = wp_kses( (string) $html, usercraft_allowed_html() );

	if ( false === stripos( $html, '<svg' ) ) {
		return $html;
	}

	return str_replace(
		array( 'viewbox=', 'preserveaspectratio=' ),
		array( 'viewBox=', 'preserveAspectRatio=' ),
		$html
	);
}

/**
 * The Telegram sign-in widget.
 *
 * The widget reads its settings — the bot, the callback, the request scope —
 * out of the script tag's own data attributes, so it cannot be enqueued like an
 * ordinary script. `script` stays out of usercraft_allowed_html(), and the tag
 * printed into the page would be stripped by wp_kses() on the way out: this
 * returns a span carrying the same settings, and usercraft_print_telegram_widgets()
 * builds the script element from it once the page is complete, in its place.
 *
 * @param string $bot      Bot username.
 * @param string $callback Address Telegram posts the sign-in to.
 * @return string Markup to print where the button belongs.
 */
function usercraft_telegram_widget( $bot, $callback ) {
	static $hooked = false;

	if ( ! $hooked ) {
		add_action( 'wp_footer', 'usercraft_print_telegram_widgets', 20 );
		$hooked = true;
	}

	return '<span class="uc-telegram-login" data-telegram-src="' . esc_url( 'https://telegram.org/js/telegram-widget.js?22' ) . '"'
		. ' data-telegram-login="' . esc_attr( $bot ) . '"'
		. ' data-size="medium" data-radius="20"'
		. ' data-auth-url="' . esc_url( $callback ) . '"'
		. ' data-request-access="write"></span>';
}

/**
 * Turn every Telegram widget marker into the script tag the widget needs.
 *
 * Printed in the footer, after the markup has been filtered and wp_kses() has
 * run: the script element is created here, from the settings the marker carries,
 * and takes the marker's place in the page so the button still appears there.
 *
 * @return void
 */
function usercraft_print_telegram_widgets() {
	wp_print_inline_script_tag(
		"document.querySelectorAll('.uc-telegram-login').forEach(function(holder){var script=document.createElement('script');holder.getAttributeNames().forEach(function(name){if(name!=='class'&&name!=='data-telegram-src'){script.setAttribute(name,holder.getAttribute(name));}});script.async=true;script.src=holder.getAttribute('data-telegram-src');holder.parentNode.replaceChild(script,holder);});"
	);
}


/**
 * An icon from the plugin's own set.
 *
 * Every front-end icon is drawn by `Usercraft\Icons`, so a tab, a notice and a
 * button share one 24×24 box, one stroke width and one colour rule. An icon
 * that is not in the set renders as a readable “unknown” glyph, never as an
 * empty box, which is what the old CSS-drawn dots became.
 *
 * @param string              $name Icon name, for example `bookmark`, `user` or `lock`.
 * @param array<string,mixed> $args Optional. class, tone, size, label, flip.
 * @return string SVG markup, safe to print.
 */
function usercraft_icon( $name, $args = array() ) {
	return Usercraft\Icons::svg( $name, $args );
}

/**
 * Print an icon from the plugin's own set.
 *
 * @param string              $name Icon name.
 * @param array<string,mixed> $args Optional. class, tone, size, label, flip.
 * @return void
 */
function usercraft_the_icon( $name, $args = array() ) {
	echo usercraft_icon( $name, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons::svg() escapes every attribute and label itself.
}

