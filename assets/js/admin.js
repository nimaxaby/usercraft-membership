/**
 * Usercraft admin script (vanilla JS, no dependencies): the form builder and
 * the Settings → Pages check.
 */
( function () {
	'use strict';

	const data = window.UsercraftAdmin || { i18n: {} };

	function ready( callback ) {
		if ( document.readyState !== 'loading' ) {
			callback();
		} else {
			document.addEventListener( 'DOMContentLoaded', callback );
		}
	}

	/**
	 * Settings → Pages: check a page the moment it is chosen.
	 *
	 * The answer comes from a server-side scan of the page as it is now: the
	 * save button is off until it arrives, and whatever it says — a form from
	 * another plugin, a second Usercraft form, a page that is gone — is written
	 * under that row. When the page carries another plugin's form, the row asks
	 * what should happen to it and keeps saving off until the owner answers.
	 */
	function initPages() {
		const pickers = document.querySelectorAll( '.uc-pages-table select[id^="uc-page-"]' );

		if ( ! pickers.length || ! data.ajaxUrl ) {
			return;
		}

		const save = document.querySelector( 'input[name="usercraft_save_settings"]' );
		const i18n = data.i18n || {};

		function setSaving( enabled ) {
			if ( save ) {
				save.disabled = ! enabled;
			}
		}

		function label( key, fallback ) {
			return i18n[ key ] || fallback;
		}

		Array.prototype.forEach.call( pickers, function ( select ) {
			const row = select.closest( 'tr' );

			if ( ! row ) {
				return;
			}

			const key    = select.id.replace( 'uc-page-', '' );
			const stored = parseInt( row.getAttribute( 'data-uc-page-stored' ) || '0', 10 ) || 0;
			let seq    = 0;

			// The messages WordPress printed for the stored choice. They come
			// back when the owner cancels a change, so the row always describes
			// the page it is actually on.
			const staticMessages = Array.prototype.slice.call( row.querySelectorAll( '.uc-setup-warning, .uc-setup-hint' ) );

			function showStatic( shown ) {
				staticMessages.forEach( function ( node ) {
					node.hidden = ! shown;
				} );
			}

			// The slot under the picker: status line while checking, warning
			// afterwards.
			const live = document.createElement( 'p' );
			live.className = 'description uc-page-live';
			live.hidden = true;
			select.parentNode.insertBefore( live, select.nextSibling );

			function show( text, warn ) {
				live.textContent = text || '';
				live.hidden = ! text;
				live.classList.toggle( 'uc-setup-warning', !! warn );
			}

			// The owner's answer travels with the settings form, per row. It
			// starts empty: a page with another plugin's form cannot be saved
			// until one of the three buttons below is pressed.
			const decision = document.createElement( 'div' );
			decision.className = 'uc-page-decision';
			decision.hidden = true;
			live.parentNode.insertBefore( decision, live.nextSibling );

			const field = document.createElement( 'input' );
			field.type = 'hidden';
			field.name = 'usercraft_page_decisions[' + key + ']';
			field.value = '';
			decision.appendChild( field );

			const ask = document.createElement( 'p' );
			ask.className = 'description uc-page-decision-ask';
			ask.hidden = true;
			decision.appendChild( ask );

			const choices = document.createElement( 'p' );
			choices.className = 'uc-page-decision-choices';
			choices.hidden = true;
			decision.appendChild( choices );

			const buttons = [];

			function clearDecision() {
				field.value = '';
				decision.hidden = true;
				ask.hidden = true;
				choices.hidden = true;
				buttons.forEach( function ( button ) {
					button.setAttribute( 'aria-pressed', 'false' );
				} );
			}

			function pick( button, value ) {
				field.value = value;
				buttons.forEach( function ( other ) {
					other.setAttribute( 'aria-pressed', other === button ? 'true' : 'false' );
				} );
				setSaving( true );
			}

			[ [ 'replace', 'decisionReplace' ], [ 'append', 'decisionAppend' ], [ 'cancel', 'decisionCancel' ] ].forEach( function ( entry, index ) {
				const button = document.createElement( 'button' );
				button.type = 'button';
				button.className = index === 0 ? 'button button-primary' : 'button';
				button.textContent = label( entry[ 1 ], entry[ 0 ] );
				button.setAttribute( 'aria-pressed', 'false' );

				button.addEventListener( 'click', function () {
					if ( 'cancel' === entry[ 0 ] ) {
						select.value = String( stored );
						clearDecision();
						show( '' );
						showStatic( true );
						setSaving( true );
						return;
					}

					pick( button, entry[ 0 ] );
				} );

				buttons.push( button );
				choices.appendChild( button );
			} );

			function askForDecision( foreign ) {
				clearDecision();

				ask.textContent = label( 'decisionAsk', 'This page also contains a form from another plugin: %s. What should happen when you save?' ).replace( '%s', ( foreign || [] ).join( ', ' ) );

				ask.hidden = false;
				choices.hidden = false;
				decision.hidden = false;

				// Nothing to save until the row knows what happens to that form.
				setSaving( false );
			}

			select.addEventListener( 'change', function () {
				const mine = ++seq;
				const page = parseInt( select.value, 10 ) || 0;

				showStatic( false );
				clearDecision();

				// Nothing chosen yet is a decided state, not a pending one.
				if ( ! page ) {
					show( '' );
					showStatic( true );
					setSaving( true );
					return;
				}

				show( i18n.checking || 'Checking this page…', false );
				setSaving( false );

				const body = new FormData();
				body.append( 'action', 'usercraft_page_probe' );
				body.append( 'nonce', data.nonce );
				body.append( 'page', String( page ) );
				body.append( 'key', key );

				window.fetch( data.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: body
				} )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( payload ) {
						// Another choice followed this one: only the last answer counts.
						if ( mine !== seq ) {
							return;
						}

						if ( ! payload || ! payload.success || ! payload.data ) {
							show( i18n.undetermined || '', true );
							setSaving( false );
							return;
						}

						const warnings = payload.data.warnings || [];

						show( warnings.join( ' ' ), warnings.length > 0 );

						if ( 'confirm' === payload.data.needs ) {
							askForDecision( payload.data.foreign || [] );
							return;
						}

						clearDecision();
						setSaving( true );
					} )
					.catch( function () {
						if ( mine !== seq ) {
							return;
						}

						show( i18n.undetermined || '', true );
						setSaving( false );
					} );
			} );
		} );
	}

	/**
	 * Settings → tabs: move a tab up or down, then renumber the list.
	 *
	 * The number input stays editable, so a tab can also be placed by typing
	 * a position. Renumbering after every move keeps the two in step.
	 */
	function initTabOrder() {
		Array.prototype.forEach.call( document.querySelectorAll( '.uc-tab-order' ), function ( list ) {
			const rows = function () {
				return Array.prototype.slice.call( list.querySelectorAll( '.uc-tab-order-row' ) );
			};

			function number() {
				rows().forEach( function ( row, index ) {
					const input = row.querySelector( '[data-uc-tab-position]' );
					const label = row.querySelector( '.uc-tab-order-position' );

					if ( input ) {
						input.value = String( index + 1 );
					}

					if ( label ) {
						label.textContent = String( index + 1 );
					}
				} );
			}

			function move( row, direction ) {
				const sibling = direction < 0 ? row.previousElementSibling : row.nextElementSibling;

				if ( ! sibling || ! sibling.classList.contains( 'uc-tab-order-row' ) ) {
					return;
				}

				if ( direction < 0 ) {
					list.insertBefore( row, sibling );
				} else {
					list.insertBefore( sibling, row );
				}

				number();
			}

			// Rows are already in their saved order; renumbering once makes the
			// positions the form will submit match what is on screen.
			number();

			rows().forEach( function ( row ) {
				const up   = row.querySelector( '.uc-tab-up' );
				const down = row.querySelector( '.uc-tab-down' );

				if ( up ) {
					up.addEventListener( 'click', function () {
						move( row, -1 );
					} );
				}

				if ( down ) {
					down.addEventListener( 'click', function () {
						move( row, 1 );
					} );
				}
			} );
		} );
	}

	/**
	 * Audience pickers: the list of roles only matters when the chosen
	 * audience is a set of roles, so it is shown and hidden with the select.
	 */
	function initVisibility() {
		const groups = document.querySelectorAll( '.uc-visibility-group' );

		Array.prototype.forEach.call( groups, function ( group ) {
			const select = group.querySelector( '.uc-visibility-select' );
			const roles = group.querySelector( '.uc-visibility-roles' );

			if ( ! select || ! roles ) {
				return;
			}

			function refresh() {
				roles.style.display = 'roles' === select.value ? '' : 'none';
			}

			select.addEventListener( 'change', refresh );
			refresh();
		} );
	}

	/**
	 * The two buttons beside a fractional number box.
	 *
	 * A box whose value is a fraction (the smallest reCAPTCHA v3 score, for
	 * one) is counted in tenths, so the buttons move it by its own step and
	 * stay inside the minimum and the maximum the field declares.
	 */
	function initSteppers() {
		document.addEventListener( 'click', function ( event ) {
			const button = event.target && event.target.closest ? event.target.closest( '[data-uc-stepper]' ) : null;

			if ( ! button ) {
				return;
			}

			const input = button.parentNode ? button.parentNode.querySelector( 'input[type="number"]' ) : null;

			if ( ! input ) {
				return;
			}

			event.preventDefault();

			const step     = Math.abs( parseFloat( input.getAttribute( 'step' ) || '1' ) ) || 1;
			const decimals = Math.max( 0, ( String( step ).split( '.' )[ 1 ] || '' ).length );
			const min      = '' !== ( input.getAttribute( 'min' ) || '' ) ? parseFloat( input.getAttribute( 'min' ) ) : -Infinity;
			const max      = '' !== ( input.getAttribute( 'max' ) || '' ) ? parseFloat( input.getAttribute( 'max' ) ) : Infinity;
			const current  = parseFloat( input.value );
			const start    = isNaN( current ) ? ( isFinite( min ) ? min : 0 ) : current;
			let next = start + step * parseInt( button.getAttribute( 'data-uc-stepper' ), 10 );

			next = Math.min( max, Math.max( min, next ) );
			// Tenths do not survive floating point (0.5 + 0.1 is 0.6000000000000001),
			// so the value is written back at the precision of its own step.
			input.value = next.toFixed( decimals );
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		} );
	}

	/**
	 * Settings: keep the save bar honest.
	 *
	 * The bar says there are unsaved changes as soon as one is made, and the
	 * browser asks before a reload or a closed tab would throw it away. A
	 * submitted form is no longer dirty.
	 */
	function initSettings() {
		const form = document.querySelector( '.uc-settings-form' );

		if ( ! form ) {
			return;
		}

		const flag = form.querySelector( '[data-uc-unsaved]' );
		let dirty = false;

		function mark() {
			if ( dirty ) {
				return;
			}

			dirty = true;

			if ( flag ) {
				flag.hidden = false;
			}

			form.classList.add( 'is-dirty' );
		}

		form.addEventListener( 'input', mark );
		form.addEventListener( 'change', mark );
		form.addEventListener( 'submit', function () {
			dirty = false;

			if ( flag ) {
				flag.hidden = true;
			}

			form.classList.remove( 'is-dirty' );
		} );

		window.addEventListener( 'beforeunload', function ( event ) {
			if ( ! dirty ) {
				return;
			}

			event.preventDefault();
			event.returnValue = '';
		} );
	}

	/**
	 * Settings: a number field that declares a range says so in the
	 * visitor's language, instead of the browser's untranslated default.
	 */
	function initSettingsValidation() {
		const form = document.querySelector( '.uc-settings-form' );

		if ( ! form ) {
			return;
		}

		const template = ( data.i18n || {} ).outOfRange || '';

		if ( ! template ) {
			return;
		}

		Array.prototype.forEach.call( form.querySelectorAll( 'input[type="number"]' ), function ( input ) {
			function check() {
				const raw = input.value;
				const min = '' !== ( input.getAttribute( 'min' ) || '' ) ? parseFloat( input.getAttribute( 'min' ) ) : -Infinity;
				const max = '' !== ( input.getAttribute( 'max' ) || '' ) ? parseFloat( input.getAttribute( 'max' ) ) : Infinity;
				const value = parseFloat( raw );

				if ( '' === raw || isNaN( value ) || ( value >= min && value <= max ) ) {
					input.setCustomValidity( '' );
					return;
				}

				input.setCustomValidity( template.replace( '%1$s', String( min ) ).replace( '%2$s', String( max ) ) );
			}

			input.addEventListener( 'input', check );
			check();
		} );
	}

	ready( function () {
		initSettings();
		initSettingsValidation();
		initTabOrder();
		initPages();
		initVisibility();
		initSteppers();

		const body = document.querySelector( '[data-uc-fields-body]' );
		const template = document.getElementById( 'tmpl-uc-field-row' );

		if ( ! body ) {
			return;
		}

		// Types whose options come from the choices/options section.
		const CHOOSABLE = [ 'select', 'multiselect', 'radio', 'checkbox' ];

		function reindex() {
			Array.prototype.forEach.call( body.querySelectorAll( '.uc-field-row' ), function ( row, index ) {
				Array.prototype.forEach.call( row.querySelectorAll( 'input, select, textarea' ), function ( input ) {
					input.name = input.name.replace( /usercraft_fields\[[^\]]*\]/, 'usercraft_fields[' + index + ']' );
				} );
				const number = row.querySelector( '[data-uc-field-number]' );
				if ( number ) {
					number.textContent = String( index + 1 );
				}
			} );
		}

		// Show only the sections and cells that apply to the chosen type and
		// option source, so a text field never shows dropdown settings.
		function refreshSections( row ) {
			const type = row.querySelector( '.uc-field-type' );
			const source = row.querySelector( '.uc-field-source' );
			const choices = row.querySelector( '.uc-field-section-choices' );
			const taxonomy = row.querySelector( '[data-uc-field-taxonomy]' );
			const manual = row.querySelector( '[data-uc-field-manual]' );
			const typeValue = type ? type.value : row.getAttribute( 'data-uc-field-type' ) || '';
			const sourceValue = source ? source.value : row.getAttribute( 'data-uc-field-source' ) || '';

			if ( choices ) {
				choices.hidden = CHOOSABLE.indexOf( typeValue ) === -1;
			}
			if ( taxonomy ) {
				taxonomy.hidden = sourceValue !== 'taxonomy';
			}
			if ( manual ) {
				manual.hidden = sourceValue !== '';
			}
		}

		function bind( row ) {
			const remove = row.querySelector( '.uc-field-remove' );
			const up = row.querySelector( '.uc-field-up' );
			const down = row.querySelector( '.uc-field-down' );
			const select = row.querySelector( '.uc-field-id' );
			const label = row.querySelector( '.uc-field-label' );
			const type = row.querySelector( '.uc-field-type' );
			const source = row.querySelector( '.uc-field-source' );
			const taxonomy = row.querySelector( '[data-uc-field-taxonomy] input' );

			if ( remove ) {
				remove.addEventListener( 'click', function () {
					// Removing a field is confirmed in the row itself: the first
					// click asks, the second one removes, and walking away cancels.
					if ( '1' === remove.getAttribute( 'data-uc-confirming' ) ) {
						row.parentNode.removeChild( row );
						reindex();
						return;
					}

					const question = data.i18n.removeField || 'Remove this field?';
					const hint = document.createElement( 'span' );
					hint.className = 'uc-field-remove-hint description';
					hint.setAttribute( 'role', 'status' );
					hint.textContent = question;

					remove.setAttribute( 'data-uc-confirming', '1' );
					remove.setAttribute( 'aria-label', question );
					remove.classList.add( 'uc-field-remove-confirm' );
					remove.parentNode.insertBefore( hint, remove.nextSibling );

					function reset() {
						if ( ! remove.parentNode ) {
							return;
						}

						remove.removeAttribute( 'data-uc-confirming' );
						remove.removeAttribute( 'aria-label' );
						remove.classList.remove( 'uc-field-remove-confirm' );

						if ( hint.parentNode ) {
							hint.remove();
						}
					}

					window.setTimeout( reset, 6000 );
					remove.addEventListener( 'blur', reset, { once: true } );
				} );
			}

			if ( up ) {
				up.addEventListener( 'click', function () {
					const previous = row.previousElementSibling;
					if ( previous ) {
						body.insertBefore( row, previous );
						reindex();
					}
				} );
			}

			if ( down ) {
				down.addEventListener( 'click', function () {
					const next = row.nextElementSibling;
					if ( next ) {
						body.insertBefore( next, row );
						reindex();
					}
				} );
			}

			// Prefill label/type (and the option source) when a predefined field
			// is picked, so the card keeps matching the shipped definition.
			if ( select ) {
				select.addEventListener( 'change', function () {
					const definition = ( data.i18n.fields || {} )[ select.value ];
					if ( ! definition ) {
						return;
					}
					if ( label && ! label.value ) {
						label.value = definition.label || '';
					}
					if ( type ) {
						type.value = definition.type || 'text';
					}
					if ( source ) {
						const choices = definition.choices;
						source.value = typeof choices === 'string' ? choices : '';
					}
					if ( taxonomy && definition.taxonomy ) {
						taxonomy.value = definition.taxonomy;
					}
					row.setAttribute( 'data-uc-field-type', type ? type.value : '' );
					row.setAttribute( 'data-uc-field-source', source ? source.value : '' );
					refreshSections( row );
				} );
			}

			[ type, source ].forEach( function ( control ) {
				if ( ! control ) {
					return;
				}
				control.addEventListener( 'change', function () {
					if ( control === type ) {
						row.setAttribute( 'data-uc-field-type', control.value );
					} else {
						row.setAttribute( 'data-uc-field-source', control.value );
					}
					refreshSections( row );
				} );
			} );

			refreshSections( row );
		}

		Array.prototype.forEach.call( body.querySelectorAll( '.uc-field-row' ), bind );

		function addRow( mode ) {
			if ( ! template ) {
				return;
			}

			const index = body.querySelectorAll( '.uc-field-row' ).length;
			const html = template.innerHTML.replace( /__INDEX__/g, String( index ) );
			// The builder is a plain container of field cards, so a div wrapper
			// parses the template unchanged (a table element would drop it).
			const wrapper = document.createElement( 'div' );
			wrapper.innerHTML = html;

			const row = wrapper.querySelector( '.uc-field-row' );
			if ( ! row ) {
				return;
			}

			body.appendChild( row );
			bind( row );
			reindex();

			const first = row.querySelector( 'input, select' );
			if ( first ) {
				first.focus();
			}

			// Suggest a starting type for custom fields.
			if ( 'custom' === mode ) {
				const select = row.querySelector( '.uc-field-id' );
				if ( select ) {
					select.value = '';
				}
			}
		}

		Array.prototype.forEach.call( document.querySelectorAll( '[data-uc-add-field], [data-uc-add-custom]' ), function ( button ) {
			button.addEventListener( 'click', function () {
				addRow( button.hasAttribute( 'data-uc-add-custom' ) ? 'custom' : 'preset' );
			} );
		} );
	} );
} )();

/* ------------------------------------------------------------ appearance
 *
 * The profile picker is a native radio group, so the only job here is the
 * preview: as a colour row changes, the light and dark samples above show the
 * result immediately, before anything is saved. “Reset” puts the screen back
 * on the neutral profile with no overrides, which is what a site that has
 * never touched the appearance screen looks like.
 */
( function () {
	'use strict';

	function ready( callback ) {
		if ( document.readyState !== 'loading' ) {
			callback();
		} else {
			document.addEventListener( 'DOMContentLoaded', callback );
		}
	}

	ready( function () {
		const picker = document.querySelector( '.uc-profile-picker' );

		if ( ! picker ) {
			return;
		}

		const previews = document.querySelectorAll( '[data-uc-theme-preview]' );
		const fields   = document.querySelectorAll( '.uc-color-field' );
		const source   = document.querySelector( '[data-uc-presets]' );

		// Both palettes of every preset, written into the screen by the server: a
		// profile can be shown without asking for it again.
		let presets = {};

		try {
			presets = JSON.parse( source ? source.getAttribute( 'data-uc-presets' ) || '{}' : '{}' );
		} catch ( error ) {
			presets = {};
		}

		const VARS = {
			primary: '--uc-preview-primary',
			accent: '--uc-preview-accent',
			text: '--uc-preview-text',
			bg: '--uc-preview-bg',
			soft: '--uc-preview-soft',
			border: '--uc-preview-border'
		};

		/**
		 * What a colour row stands for: its palette key, and whether it is the
		 * dark one.
		 *
		 * @param {HTMLElement} field Colour input.
		 * @return {{key: string, dark: boolean}}
		 */
		function describe( field ) {
			const name = ( field.id || '' ).replace( 'uc-appearance-', '' );
			const dark = 0 === name.indexOf( 'dark_' );

			return { key: dark ? name.slice( 5 ) : name, dark: dark };
		}

		/**
		 * Whether a typed value is a colour the browser can paint.
		 *
		 * @param {string} value Typed value.
		 * @return {boolean}
		 */
		function isColor( value ) {
			if ( ! value ) {
				return false;
			}

			if ( window.CSS && window.CSS.supports ) {
				return window.CSS.supports( 'color', value );
			}

			return /^#([0-9a-f]{3,8})$/i.test( value );
		}

		/**
		 * The colour a row will produce: what was typed, or the palette value it
		 * falls back to while the box is empty.
		 *
		 * @param {HTMLElement} field Colour input.
		 * @return {string}
		 */
		function valueOf( field ) {
			const typed = ( field.value || '' ).trim();

			return isColor( typed ) ? typed : ( field.getAttribute( 'data-default-color' ) || '' );
		}

		/**
		 * Show a row's colour in the chip and the code beside the box.
		 *
		 * @param {HTMLElement} field Colour input.
		 * @return {void}
		 */
		function showColor( field ) {
			const cell = field.closest( 'td' );
			const box  = cell ? cell.querySelector( '[data-uc-color-preview]' ) : null;

			if ( ! box ) {
				return;
			}

			const shown = valueOf( field );
			const chip  = box.querySelector( '[data-uc-color-chip]' );
			const code  = box.querySelector( '[data-uc-color-code]' );

			if ( chip && shown ) {
				chip.style.backgroundColor = shown;
			}

			if ( code ) {
				code.textContent = shown;
			}
		}

		/**
		 * Push one field's value into the sample it belongs to, and into its own
		 * row, so the screen never shows two different colours for one setting.
		 *
		 * @param {HTMLElement} field Colour input.
		 * @return {void}
		 */
		function paint( field ) {
			const info   = describe( field );
			const value  = valueOf( field );
			const target = info.dark ? 'dark' : 'light';

			if ( VARS[ info.key ] && value ) {
				previews.forEach( function ( preview ) {
					if ( preview.getAttribute( 'data-uc-theme-preview' ) === target ) {
						preview.style.setProperty( VARS[ info.key ], value );
					}
				} );
			}

			showColor( field );
		}

		/**
		 * Repaint the whole screen for a preset: every row without an override of
		 * its own takes the new palette, and each preview follows its own rows.
		 *
		 * @param {string} slug Preset slug.
		 * @return {void}
		 */
		function applyPreset( slug ) {
			const chosen = presets[ slug ];

			if ( ! chosen ) {
				return;
			}

			fields.forEach( function ( field ) {
				const info    = describe( field );
				const palette = chosen[ info.dark ? 'dark' : 'light' ];
				const next    = palette ? palette[ info.key ] : '';
				const hidden  = document.getElementById( field.getAttribute( 'data-uc-color-target' ) );
				const kept    = ! ! hidden && '' !== ( hidden.value || '' ).trim();

				if ( next ) {
					field.setAttribute( 'data-default-color', next );
				}

				if ( next && ! kept ) {
					field.value = next;

					if ( window.jQuery && window.jQuery.fn.wpColorPicker ) {
						try {
							window.jQuery( field ).wpColorPicker( 'color', next );
						} catch ( error ) {
							showColor( field );
						}
					}

					// Picking a preset is not an override: the hidden field keeps
					// following the palette, so the next preset still moves it. The
					// picker echoes the value it was handed, so that echo is cleared
					// once more after the picker has had its turn.
					if ( hidden ) {
						hidden.value = '';

						window.setTimeout( function () {
							if ( hidden.value === next ) {
								hidden.value = '';
							}
						}, 0 );
					}
				}

				paint( field );
			} );
		}

		fields.forEach( function ( field ) {
			field.addEventListener( 'input', function () {
				paint( field );
			} );
			field.addEventListener( 'change', function () {
				paint( field );
			} );
		} );

		/**
		 * Mark the chosen chip for browsers without :has().
		 *
		 * @return {void}
		 */
		function mark() {
			picker.querySelectorAll( '.uc-profile-option' ).forEach( function ( option ) {
				const input = option.querySelector( 'input' );
				option.classList.toggle( 'is-selected', !! ( input && input.checked ) );
			} );
		}

		picker.addEventListener( 'change', function ( event ) {
			mark();

			const input = event.target;

			if ( input && 'radio' === input.type && 0 === input.name.indexOf( 'usercraft_appearance[preset]' ) ) {
				applyPreset( input.value );
			}
		} );
		mark();

		const reset = document.querySelector( '[data-uc-appearance-reset]' );

		if ( ! reset ) {
			return;
		}

		reset.addEventListener( 'click', function () {
			const neutral = picker.querySelector( 'input[value="default"]' );

			if ( neutral ) {
				neutral.checked = true;
			}

			fields.forEach( function ( field ) {
				const hidden = document.getElementById( field.getAttribute( 'data-uc-color-target' ) );

				if ( hidden ) {
					hidden.value = '';
				}
			} );

			applyPreset( 'default' );
			mark();
		} );
	} );
}() );
