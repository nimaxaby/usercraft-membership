<?php
declare(strict_types=1);

/**
 * Template loading with theme and add-on overrides.
 *
 * Resolution order (first match wins):
 *  1. theme/{active-theme}/usercraft/{template}.php
 *  2. wp-content/usercraft-templates/{template}.php (site level overrides)
 *  3. add-on template directories (LIFO of registration)
 *  4. plugin /templates/{template}.php
 *
 * @package Usercraft
 */

namespace Usercraft;

defined( 'ABSPATH' ) || exit;

/**
 * Class Template.
 */
class Template {

	/**
	 * Template directories registered by add-ons: path => priority.
	 *
	 * @var array<string,int>
	 */
	private $dirs = array();

	/**
	 * Render a template.
	 *
	 * @param string $template Template name relative to /templates, without .php.
	 * @param array  $args     Variables exposed as `$args`.
	 * @param bool   $echo     Print or return.
	 * @return string
	 */
	public function render( $template, $args = array(), $echo = true ) {
		$file = $this->locate( $template );

		if ( ! $file ) {
			return '';
		}

		/**
		 * Filter the arguments passed to a template.
		 *
		 * @param array  $args     Template arguments.
		 * @param string $template Template name.
		 * @param string $file     Located file.
		 */
		$args = apply_filters( 'usercraft_template_args', $args, $template, $file );

		ob_start();
		// Templates receive `$args` and are expected to escape their own output.
		$usercraft_template_args = $args;
		include $file;
		$html = ob_get_clean();

		/**
		 * Filter the rendered template output.
		 *
		 * @param string $html     Rendered HTML.
		 * @param string $template Template name.
		 * @param array  $args     Template arguments.
		 */
		$html = apply_filters( 'usercraft_template_output', $html, $template, $args );

		// Templates and filters may run the markup through wp_kses(), which
		// lowercases the SVG attributes the plugin prints (viewBox,
		// preserveAspectRatio). The case is put back once here, on the way out,
		// or the browser draws the icon at its own size and crops it.
		$html = usercraft_safe_html( $html );

		if ( $echo ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- usercraft_safe_html() has already run wp_kses() with the plugin's allow list.
			echo $html;
			return '';
		}

		return $html;
	}

	/**
	 * Locate a template file.
	 *
	 * @param string $template Template name.
	 * @return string Absolute path or empty string.
	 */
	public function locate( $template ) {
		$template = ltrim( str_replace( array( '..', "\0" ), '', $template ), '/' );
		$template = preg_replace( '/\.php$/', '', $template );

		$paths = array();

		// 1. Active theme.
		$paths[] = trailingslashit( get_stylesheet_directory() ) . 'usercraft/' . $template . '.php';

		// 2. Parent theme.
		if ( get_template_directory() !== get_stylesheet_directory() ) {
			$paths[] = trailingslashit( get_template_directory() ) . 'usercraft/' . $template . '.php';
		}

		// 3. Site level override folder.
		$paths[] = trailingslashit( WP_CONTENT_DIR ) . 'usercraft-templates/' . $template . '.php';

		// 4. Add-on directories (highest priority last).
		foreach ( $this->dirs as $dir => $priority ) {
			$paths[] = trailingslashit( $dir ) . $template . '.php';
		}

		// 5. Plugin templates.
		$paths[] = USERCRAFT_DIR . 'templates/' . $template . '.php';

		/**
		 * Filter the candidate paths for a template.
		 *
		 * @param array  $paths    Candidate absolute paths.
		 * @param string $template Template name.
		 */
		$paths = apply_filters( 'usercraft_template_paths', $paths, $template );

		foreach ( $paths as $path ) {
			if ( $path && is_readable( $path ) ) {
				/**
				 * Filter the located template file.
				 *
				 * @param string $path     Located file.
				 * @param string $template Template name.
				 */
				return apply_filters( 'usercraft_locate_template', $path, $template );
			}
		}

		return '';
	}

	/**
	 * Register an additional template directory (used by add-ons).
	 *
	 * @param string $dir      Absolute path.
	 * @param int    $priority Higher = searched earlier.
	 * @return void
	 */
	public function add_dir( $dir, $priority = 10 ) {
		$dir = rtrim( $dir, '/' );
		if ( $dir && is_dir( $dir ) ) {
			$this->dirs[ $dir ] = (int) $priority;
			arsort( $this->dirs );
		}
	}

	/**
	 * Get the markup of an add-on/plugin template as a string.
	 *
	 * @param string $template Template name.
	 * @param array  $args     Arguments.
	 * @return string
	 */
	public function get( $template, $args = array() ) {
		return $this->render( $template, $args, false );
	}
}
