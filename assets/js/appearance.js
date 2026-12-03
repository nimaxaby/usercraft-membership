/**
 * Follow the site's own light/dark switch.
 *
 * Usercraft's palette can react to two things on its own: the visitor's device
 * preference, and a `data-theme` attribute on `<html>`. Most themes do neither
 * of those things by name — they toggle a `dark` class, write `data-bs-theme`,
 * swap a stylesheet, or set `color-scheme` on the root — and a visitor who
 * flips that switch expects the whole page to follow, including the member
 * area.
 *
 * So: read what the theme did, and mirror the answer onto `data-uc-theme`, an
 * attribute of our own that its CSS already understands. Nothing here decides
 * the mode; the theme does, and this only passes the answer along. When the
 * site owner pinned a mode in the settings, this script is not loaded at all.
 */
(function () {
	'use strict';

	var config = window.usercraftAppearance || {};
	var attribute = config.attribute || 'data-uc-theme';
	var root = document.documentElement;

	if (!root || !attribute) {
		return;
	}

	// Attribute names themes are known to switch. Ours is not in this list, so
	// writing it can never start another pass.
	var ATTRIBUTES = [
		'data-theme',
		'data-bs-theme',
		'data-mode',
		'data-dark-mode',
		'data-color-mode',
		'data-color-scheme',
		'data-scheme',
		'data-appearance'
	];

	var DARK_CLASSES = ['dark', 'darkmode', 'dark-mode', 'theme-dark', 'is-dark', 'night', 'night-mode', 'dark-scheme', 'has-dark-mode'];
	var LIGHT_CLASSES = ['light', 'lightmode', 'light-mode', 'theme-light', 'is-light', 'day', 'day-mode', 'light-scheme', 'has-light-mode'];

	/**
	 * Turn a theme's own vocabulary into dark, light, or nothing.
	 *
	 * @param {string} value Attribute value or class name.
	 * @return {string} 'dark', 'light' or ''.
	 */
	function read(value) {
		var word = String(value || '').toLowerCase().trim();

		if (!word) {
			return '';
		}

		if (word === 'true' || word === '1' || word === 'on') {
			return 'dark';
		}

		if (word === 'false' || word === '0' || word === 'off') {
			return 'light';
		}

		if (word.indexOf('dark') !== -1 || word === 'night' || word === 'dim' || word === 'black') {
			return 'dark';
		}

		if (word.indexOf('light') !== -1 || word === 'day' || word === 'white') {
			return 'light';
		}

		return '';
	}

	/**
	 * What the element's attributes say.
	 *
	 * @param {Element} element Element to read.
	 * @return {string}
	 */
	function fromAttributes(element) {
		if (!element || !element.getAttribute) {
			return '';
		}

		for (var i = 0; i < ATTRIBUTES.length; i++) {
			var found = read(element.getAttribute(ATTRIBUTES[i]));

			if (found) {
				return found;
			}
		}

		return '';
	}

	/**
	 * What the element's classes say.
	 *
	 * A class has to match a whole token: `dark` is a switch, `darkroom` is a
	 * layout.
	 *
	 * @param {Element} element Element to read.
	 * @return {string}
	 */
	function fromClasses(element) {
		if (!element || !element.classList) {
			return '';
		}

		for (var i = 0; i < element.classList.length; i++) {
			var name = String(element.classList[i]).toLowerCase();

			if (DARK_CLASSES.indexOf(name) !== -1) {
				return 'dark';
			}

			if (LIGHT_CLASSES.indexOf(name) !== -1) {
				return 'light';
			}
		}

		return '';
	}

	/**
	 * What the browser is actually painting with.
	 *
	 * Last resort, and the honest one for a theme that swaps a whole stylesheet:
	 * `color-scheme` follows that swap.
	 *
	 * @return {string}
	 */
	function fromComputed() {
		if (!window.getComputedStyle) {
			return '';
		}

		var scheme = window.getComputedStyle(root).colorScheme;

		if (!scheme) {
			return '';
		}

		scheme = String(scheme).toLowerCase();

		if (scheme.indexOf('dark') !== -1) {
			return 'dark';
		}

		if (scheme.indexOf('light') !== -1) {
			return 'light';
		}

		return '';
	}

	/**
	 * The theme's current answer.
	 *
	 * @return {string}
	 */
	function detect() {
		var scheme = fromAttributes(root) || fromClasses(root);

		if (!scheme && document.body) {
			scheme = fromAttributes(document.body) || fromClasses(document.body);
		}

		return scheme || fromComputed();
	}

	/**
	 * Pass the answer on.
	 *
	 * @return {void}
	 */
	function sync() {
		var scheme = detect();

		if (!scheme) {
			if (root.hasAttribute(attribute)) {
				root.removeAttribute(attribute);
			}

			return;
		}

		if (root.getAttribute(attribute) !== scheme) {
			root.setAttribute(attribute, scheme);
		}
	}

	var scheduled = false;

	/**
	 * Coalesce a burst of attribute writes into one pass.
	 *
	 * @return {void}
	 */
	function schedule() {
		if (scheduled) {
			return;
		}

		scheduled = true;

		var run = function () {
			scheduled = false;
			sync();
		};

		if (window.requestAnimationFrame) {
			window.requestAnimationFrame(run);
		} else {
			window.setTimeout(run, 16);
		}
	}

	sync();

	if (!window.MutationObserver) {
		return;
	}

	var observer = new window.MutationObserver(schedule);
	var options = { attributes: true, attributeFilter: ATTRIBUTES.concat(['class', 'style']) };

	observer.observe(root, options);

	if (document.body) {
		observer.observe(document.body, options);
	} else {
		document.addEventListener('DOMContentLoaded', function () {
			observer.observe(document.body, options);
			schedule();
		});
	}

	// A theme may change the mode while the tab is hidden and only paint after
	// it is shown again; nothing mutates in that case, so ask once more.
	document.addEventListener('visibilitychange', schedule);
}());
