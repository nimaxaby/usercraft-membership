/**
 * Usercraft front-end script.
 *
 * Vanilla JavaScript, no dependencies. Everything is progressive enhancement:
 * forms and directories work without it.
 */
( function () {
	'use strict';

	const data = window.UsercraftData || { i18n: {} };

	function onReady( callback ) {
		if ( document.readyState !== 'loading' ) {
			callback();
		} else {
			document.addEventListener( 'DOMContentLoaded', callback );
		}
	}

	function qs( selector, scope ) {
		return ( scope || document ).querySelector( selector );
	}

	function qsa( selector, scope ) {
		return Array.prototype.slice.call( ( scope || document ).querySelectorAll( selector ) );
	}

	function t( key, fallback ) {
		return ( data.i18n && data.i18n[ key ] ) || fallback || key;
	}

	/* ------------------------------------------------------------ notices */

	// A message the page shows itself, in the same shape as the notices the
	// templates print, so nothing has to leave the document for an alert.
	function notice( message, type ) {
		if ( ! message ) {
			return null;
		}

		let host = qs( '.uc-notices' );

		if ( ! host ) {
			host = document.createElement( 'div' );
			host.className = 'uc-notices';
			document.body.appendChild( host );
		}

		const box = document.createElement( 'div' );
		box.className = 'uc-notice uc-notice-' + ( type || 'error' );
		box.setAttribute( 'role', 'error' === ( type || 'error' ) ? 'alert' : 'status' );

		const text = document.createElement( 'p' );
		text.className = 'uc-notice-text';
		text.textContent = message;

		const close = document.createElement( 'button' );
		close.type = 'button';
		close.className = 'uc-notice-close';
		close.setAttribute( 'aria-label', t( 'dismiss', 'Dismiss' ) );
		close.textContent = '\u00d7';
		close.addEventListener( 'click', function () {
			box.remove();
		} );

		box.appendChild( text );
		box.appendChild( close );
		host.appendChild( box );

		window.setTimeout( function () {
			box.remove();

			if ( host && ! host.children.length ) {
				host.remove();
			}
		}, 9000 );

		return box;
	}

	/* ------------------------------------------------------------ confirm */

	// A confirmation the page draws: focus moves into it, Escape cancels and
	// focus returns to whatever opened it.
	function ask( message ) {
		return new Promise( function ( resolve ) {
			const opener = document.activeElement;

			const backdrop = document.createElement( 'div' );
			backdrop.className = 'uc-dialog-backdrop';

			const dialog = document.createElement( 'div' );
			dialog.className = 'uc-dialog';
			dialog.setAttribute( 'role', 'dialog' );
			dialog.setAttribute( 'aria-modal', 'true' );

			const text = document.createElement( 'p' );
			text.className = 'uc-dialog-text';
			text.id = 'uc-dialog-text';
			text.textContent = message;
			dialog.setAttribute( 'aria-describedby', 'uc-dialog-text' );

			const actions = document.createElement( 'div' );
			actions.className = 'uc-dialog-actions';

			const cancel = document.createElement( 'button' );
			cancel.type = 'button';
			cancel.className = 'uc-button uc-button-ghost uc-dialog-cancel';
			cancel.textContent = t( 'cancel', 'Cancel' );

			const confirm = document.createElement( 'button' );
			confirm.type = 'button';
			confirm.className = 'uc-button uc-button-danger uc-dialog-confirm';
			confirm.textContent = t( 'confirmButton', 'Confirm' );

			function close( answer ) {
				document.removeEventListener( 'keydown', onKey, true );
				backdrop.remove();

				if ( opener && typeof opener.focus === 'function' ) {
					opener.focus();
				}

				resolve( answer );
			}

			function onKey( event ) {
				if ( 'Escape' === event.key ) {
					event.preventDefault();
					close( false );
				}
			}

			cancel.addEventListener( 'click', function () {
				close( false );
			} );

			confirm.addEventListener( 'click', function () {
				close( true );
			} );

			actions.appendChild( cancel );
			actions.appendChild( confirm );
			dialog.appendChild( text );
			dialog.appendChild( actions );
			backdrop.appendChild( dialog );
			document.body.appendChild( backdrop );
			document.addEventListener( 'keydown', onKey, true );
			confirm.focus();
		} );
	}

	function initConfirms() {
		document.addEventListener( 'click', function ( event ) {
			const target = event.target.closest( '[data-uc-confirm]' );

			if ( ! target ) {
				return;
			}

			// The second click is the one the visitor agreed to.
			if ( '1' === target.getAttribute( 'data-uc-confirmed' ) ) {
				target.removeAttribute( 'data-uc-confirmed' );
				return;
			}

			const message = target.getAttribute( 'data-uc-confirm' ) || t( 'confirm', 'Are you sure?' );

			event.preventDefault();

			const submitter = 'FORM' === target.tagName ? event.target.closest( 'button, input[type="submit"]' ) : null;

			ask( message ).then( function ( ok ) {
				if ( ! ok ) {
					return;
				}

				if ( 'FORM' === target.tagName ) {
					if ( typeof target.requestSubmit === 'function' ) {
						target.requestSubmit( submitter || undefined );
					} else {
						target.submit();
					}

					return;
				}

				target.setAttribute( 'data-uc-confirmed', '1' );
				target.click();
			} );
		} );
	}

	/* --------------------------------------------------- password toggles */

	// Every password box the plugin renders gets the eye, including the
	// “repeat the new password” field and the reset screen.
	const PASSWORD_SELECTOR = [
		'.uc-form input[type="password"]',
		'.uc-auth input[type="password"]',
		'.uc-field-password input[type="password"]',
		'.uc-field-password_confirm input[type="password"]',
		'.uc-field-current_password input[type="password"]',
		'input[type="password"][data-uc-toggle]'
	].join( ', ' );

	// Where the password starts is the field's own direction, not the page's: a
	// theme may force inputs to left-to-right inside a right-to-left site. The
	// eye goes on the other side, so it never sits on top of what is typed.
	function passwordToggleSide( input ) {
		const style = window.getComputedStyle( input );
		const rtl = style.direction === 'rtl';
		let align = style.textAlign;

		if ( align === 'start' ) align = rtl ? 'right' : 'left';
		if ( align === 'end' ) align = rtl ? 'left' : 'right';
		if ( align !== 'left' && align !== 'right' ) align = rtl ? 'right' : 'left';

		return align === 'right' ? 'left' : 'right';
	}

	function initPasswordToggles() {
		qsa( PASSWORD_SELECTOR ).forEach( function ( input ) {
			if ( input.dataset.ucToggleBound ) {
				return;
			}
			input.dataset.ucToggleBound = '1';

			// The button belongs inside the box: the input is wrapped in a
			// relative container and the eye is pinned to its end, so the field
			// keeps one height instead of growing a button under itself.
			const wrap = document.createElement( 'span' );
			wrap.className = 'uc-input-affix';
			input.parentNode.insertBefore( wrap, input );
			wrap.appendChild( input );
			wrap.dataset.ucToggleSide = passwordToggleSide( input );

			const button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'uc-password-toggle';
			button.setAttribute( 'aria-label', t( 'showPassword', 'Show password' ) );
			button.setAttribute( 'aria-pressed', 'false' );
			button.setAttribute( 'title', t( 'showPassword', 'Show password' ) );

			const eye = document.createElement( 'span' );
			eye.className = 'uc-password-eye';
			eye.setAttribute( 'aria-hidden', 'true' );
			eye.textContent = '👁';
			button.appendChild( eye );

			button.addEventListener( 'click', function () {
				const show = input.type === 'password';
				const label = show ? t( 'hidePassword', 'Hide password' ) : t( 'showPassword', 'Show password' );

				input.type = show ? 'text' : 'password';
				button.classList.toggle( 'is-visible', show );
				button.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
				button.setAttribute( 'aria-label', label );
				button.setAttribute( 'title', label );
			} );

			wrap.appendChild( button );
		} );
	}

	/* --------------------------------------------- new-password checklist */

	// The digits a Persian or Arabic keyboard produces, mapped to the Latin
	// ones. The server does the same, so a password always means the same
	// thing whichever keyboard typed it.
	const PASSWORD_DIGITS = {
		'۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9',
		'٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9',
		'０': '0', '１': '1', '２': '2', '３': '3', '４': '4', '５': '5', '６': '6', '７': '7', '８': '8', '９': '9'
	};

	function toLatinDigits( value ) {
		return String( value ).replace( /[\u06F0-\u06F9\u0660-\u0669\uFF10-\uFF19]/g, function ( digit ) {
			return PASSWORD_DIGITS[ digit ] || digit;
		} );
	}

	/**
	 * Rewrite a password box in place, keeping the caret where it was.
	 *
	 * @param {HTMLInputElement} input Password box.
	 */
	function normalizePasswordInput( input ) {
		const value = input.value;
		const next  = toLatinDigits( value );

		if ( next === value ) {
			return;
		}

		const start = input.selectionStart;
		input.value = next;

		try {
			input.setSelectionRange( start, start );
		} catch ( error ) {
			// A box without a text selection (or a hidden one) needs nothing.
		}
	}

	/**
	 * The confirm box next to a new password turns green as soon as the two
	 * values match, and red while they differ.
	 *
	 * @param {HTMLInputElement} confirm Confirm box.
	 * @param {HTMLInputElement} input   New-password box.
	 */
	function refreshConfirm( confirm, input ) {
		if ( ! confirm ) {
			return;
		}

		const filled = confirm.value.length > 0;
		const match  = filled && confirm.value === input.value;

		confirm.classList.toggle( 'is-valid', match );
		confirm.classList.toggle( 'is-invalid', filled && ! match );
	}

	function initPasswordRules( scope ) {
		qsa( '.uc-password-rules', scope ).forEach( function ( list ) {
			const field = list.closest( '.uc-field' ) || list.parentNode;
			const input = qs( 'input[type="password"]', field );

			if ( ! input || input.dataset.ucRulesBound ) {
				return;
			}

			input.dataset.ucRulesBound = '1';

			const form    = input.form;
			const confirm = form ? qs( 'input[name="password_confirm"], input[name$="[password_confirm]"]', form ) : null;
			const min     = parseInt( list.getAttribute( 'data-uc-min-length' ) || '8', 10 );

			function state( value ) {
				return {
					length: value.length >= min,
					letter: /[A-Za-z]/.test( value ),
					upper: /[A-Z]/.test( value ),
					number: /[0-9]/.test( value ),
					symbol: /[!-\/:-@\[-`{-~]/.test( value ),
					latin: /^[\x21-\x7E]+$/.test( value )
				};
			}

			function refresh() {
				const value   = input.value;
				const checked = state( value );
				let complete  = value.length > 0;

				qsa( '.uc-password-rule', list ).forEach( function ( row ) {
					const met = !! checked[ row.getAttribute( 'data-uc-rule' ) ];
					row.classList.toggle( 'is-met', met );

					if ( ! met ) {
						complete = false;
					}
				} );

				input.classList.toggle( 'is-valid', complete );
				input.classList.remove( 'is-invalid' );
				refreshConfirm( confirm, input );
			}

			input.addEventListener( 'input', function () {
				normalizePasswordInput( input );
				refresh();
			} );

			if ( confirm ) {
				confirm.addEventListener( 'input', function () {
					normalizePasswordInput( confirm );
					refreshConfirm( confirm, input );
				} );
			}

			refresh();
		} );

		// The sign-in form carries no checklist, but its password still becomes
		// Latin as it is typed, so a member can sign in from either keyboard.
		qsa( '.uc-form input[type="password"]:not([data-uc-rules-bound])', scope ).forEach( function ( input ) {
			if ( input.dataset.ucDigitsBound ) {
				return;
			}

			input.dataset.ucDigitsBound = '1';
			input.addEventListener( 'input', function () {
				normalizePasswordInput( input );
			} );
		} );

		// Whatever the browser submits, the digits are Latin by then.
		if ( ! document.documentElement.dataset.ucPasswordSubmitBound ) {
			document.documentElement.dataset.ucPasswordSubmitBound = '1';
			document.addEventListener( 'submit', function ( event ) {
				if ( event.target && event.target.querySelectorAll ) {
					qsa( 'input[type="password"]', event.target ).forEach( normalizePasswordInput );
				}
			}, true );
		}
	}

	/* ------------------------------------------------- conditional fields */

	function initConditionalFields( scope ) {
		const wrappers = qsa( '[data-uc-conditional]', scope );
		if ( ! wrappers.length ) {
			return;
		}

		function refresh() {
			wrappers.forEach( function ( wrapper ) {
				const controller = qs( '[name="usercraft_fields[' + wrapper.getAttribute( 'data-uc-conditional' ) + ']"]' );
				if ( ! controller ) {
					return;
				}
				const expected = wrapper.getAttribute( 'data-uc-conditional-value' );
				const value = controller.type === 'checkbox' ? ( controller.checked ? '1' : '' ) : controller.value;
				const match = expected === '' ? !! value : value === expected;
				wrapper.hidden = ! match;
				wrapper.style.display = match ? '' : 'none';
			} );
		}

		wrappers.forEach( function ( wrapper ) {
			const controller = qs( '[name="usercraft_fields[' + wrapper.getAttribute( 'data-uc-conditional' ) + ']"]' );
			if ( controller ) {
				controller.addEventListener( 'change', refresh );
				controller.addEventListener( 'input', refresh );
			}
		} );

		refresh();
	}

	/* ---------------------------------------------------------- uploads */

	function initUploads( scope ) {
		qsa( '[data-uc-upload]', scope ).forEach( function ( container ) {
			if ( container.dataset.ucUploadBound ) {
				return;
			}
			container.dataset.ucUploadBound = '1';

			const input      = qs( 'input.uc-file', container );
			const trigger    = qs( '[data-uc-upload-trigger]', container );
			const preview    = qs( '[data-uc-upload-preview]', container );
			const existing   = qs( '[data-uc-upload-existing]', container );
			const removeFlag = qs( '[data-uc-upload-remove-flag]', container );

			function open() {
				if ( input ) {
					input.click();
				}
			}

			if ( trigger ) {
				trigger.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					open();
				} );
				trigger.addEventListener( 'keydown', function ( event ) {
					if ( event.key === 'Enter' || event.key === ' ' ) {
						event.preventDefault();
						open();
					}
				} );
			}

			const replaceBtn = qs( '[data-uc-upload-replace]', container );
			if ( replaceBtn ) {
				replaceBtn.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					open();
				} );
			}

			const removeBtn = qs( '[data-uc-upload-remove]', container );
			if ( removeBtn ) {
				removeBtn.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					if ( input ) {
						input.value = '';
					}
					if ( removeFlag ) {
						removeFlag.value = '1';
					}
					if ( existing ) {
						existing.value = '0';
					}
					if ( preview ) {
						const media = qs( 'img, a', preview );
						if ( media ) {
							media.remove();
						}
						preview.hidden = true;
					}
					if ( trigger ) {
						trigger.hidden = false;
					}
				} );
			}

			if ( input ) {
				input.addEventListener( 'change', function () {
					const file = input.files && input.files[0];
					if ( ! file ) {
						return;
					}
					if ( data.maxUpload && file.size > data.maxUpload ) {
						notice( t( 'fileTooBig', 'The uploaded file is too large.' ) );
						input.value = '';
						return;
					}
					if ( removeFlag ) {
						removeFlag.value = '0';
					}
					if ( preview ) {
						const media = qs( 'img, a', preview );
						if ( media ) {
							media.remove();
						}
						if ( /^image\//.test( file.type ) ) {
							const img = document.createElement( 'img' );
							img.src = URL.createObjectURL( file );
							img.alt = '';
							preview.appendChild( img );
						} else {
							const link = document.createElement( 'a' );
							link.textContent = file.name;
							preview.appendChild( link );
						}
						preview.hidden = false;
					}
					if ( trigger ) {
						trigger.hidden = true;
					}
				} );
			}
		} );
	}

	window.UsercraftInitUploads = initUploads;

	/* --------------------------------------------------------- repeaters */

	function initRepeaters() {
		qsa( '[data-uc-repeater]' ).forEach( function ( repeater ) {
			if ( repeater.dataset.ucRepeaterBound ) {
				return;
			}
			repeater.dataset.ucRepeaterBound = '1';

			const rows   = qs( '.uc-repeater-rows', repeater );
			const addBtn = qs( '[data-uc-repeater-add]', repeater );
			const tpl    = qs( 'template[data-uc-repeater-template]', repeater );

			if ( ! rows ) {
				return;
			}

			function renumber() {
				qsa( '[data-uc-step-index]', repeater ).forEach( function ( el, i ) {
					el.textContent = String( i + 1 );
				} );
			}

			function clearRow( row ) {
				qsa( 'input[type="text"], input[type="url"], textarea', row ).forEach( function ( el ) {
					el.value = '';
				} );
				qsa( 'select', row ).forEach( function ( el ) {
					el.selectedIndex = 0;
				} );
				const ex = qs( '[data-uc-upload-existing]', row );
				if ( ex ) {
					ex.value = '0';
				}
				const prev = qs( '[data-uc-upload-preview]', row );
				if ( prev ) {
					const media = qs( 'img, a', prev );
					if ( media ) {
						media.remove();
					}
					prev.hidden = true;
				}
				const trg = qs( '[data-uc-upload-trigger]', row );
				if ( trg ) {
					trg.hidden = false;
				}
			}

			function bindRemove( row ) {
				const btn = qs( '[data-uc-repeater-remove]', row );
				if ( ! btn || btn.dataset.ucBound ) {
					return;
				}
				btn.dataset.ucBound = '1';
				btn.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					if ( rows.querySelectorAll( '.uc-repeater-row' ).length <= 1 ) {
						clearRow( row );
						return;
					}
					row.remove();
					renumber();
				} );
			}

			qsa( '.uc-repeater-row', rows ).forEach( bindRemove );

			if ( addBtn && tpl ) {
				addBtn.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					const fragment = tpl.content ? tpl.content.cloneNode( true ) : null;
					if ( ! fragment ) {
						return;
					}
					rows.appendChild( fragment );
					const newRow = rows.lastElementChild;
					bindRemove( newRow );
					initUploads( newRow );
					renumber();
					const first = qs( 'textarea, input[type="text"]', newRow );
					if ( first ) {
						first.focus();
					}
				} );
			}

			renumber();
		} );
	}

	/* ---------------------------------------------------------- bookmarks */

	function initBookmarks() {
		qsa( '[data-uc-bookmark]' ).forEach( function ( button ) {
			if ( button.dataset.ucBookmarkBound ) {
				return;
			}
			button.dataset.ucBookmarkBound = '1';

			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				if ( ! data.ajaxUrl || button.disabled ) {
					return;
				}

				const body = new URLSearchParams();
				body.append( 'action', 'usercraft_bookmark' );
				body.append( 'nonce', data.nonce );
				body.append( 'post_id', button.getAttribute( 'data-uc-bookmark' ) );
				button.disabled = true;

				window.fetch( data.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString()
				} )
					.then( function ( response ) {
						return response.json();
					} )
					.then( function ( payload ) {
						button.disabled = false;
						if ( ! payload || ! payload.success ) {
							if ( payload && payload.data && payload.data.message ) {
								notice( payload.data.message );
							}
							return;
						}
						const active = !! payload.data.active;
						button.classList.toggle( 'is-active', active );
						button.setAttribute( 'aria-pressed', active ? 'true' : 'false' );
						const label = qs( '.uc-bookmark-label', button );
						if ( label && payload.data.label ) {
							label.textContent = payload.data.label;
						}
						// Only an add-on's own character pair is swapped: the plugin's own
						// bookmark is an SVG and keeps its shape, filled through CSS.
						const icon = qs( '.uc-bookmark-glyph', button );
						if ( icon ) {
							const activeIcon = button.getAttribute( 'data-uc-icon-active' );
							const idleIcon = button.getAttribute( 'data-uc-icon-inactive' );
							icon.textContent = active ? ( activeIcon || '★' ) : ( idleIcon || '☆' );
						}
						if ( button.hasAttribute( 'data-uc-bookmark-remove' ) ) {
							const item = button.closest( '[data-uc-bookmark-item]' );
							if ( item ) {
								item.remove();
							}
						}
					} )
					.catch( function () {
						button.disabled = false;
					} );
			} );
		} );
	}

	/* ------------------------------------------------------------ ratings */

	/**
	 * The average written the way the server writes it: one or two
	 * decimals, and never a bare whole number, which reads as a count.
	 *
	 * @param {string|number} value Average from 0 to 5.
	 * @return {string}
	 */
	function scoreText( value ) {
		const parts   = ( Math.round( ( parseFloat( value ) || 0 ) * 100 ) / 100 ).toFixed( 2 ).split( '.' );
		const decimal = parts[ 1 ].replace( /0+$/, '' );

		return parts[ 0 ] + '.' + ( '' === decimal ? '0' : decimal );
	}

	/**
	 * The star buttons of a post and of a profile.
	 *
	 * A click sends the score and the row is redrawn from the answer, so the
	 * average a visitor sees is the one the server stored — not the one the
	 * click suggested. Moving over a star lights every star up to it, which
	 * is the score the click would give.
	 */
	function initRatings() {
		qsa( '[data-uc-rate]' ).forEach( function ( row ) {
			if ( row.dataset.ucRateBound ) {
				return;
			}
			row.dataset.ucRateBound = '1';

			const buttons = qsa( '[data-uc-rate-value]', row );

			/**
			 * Light the stars up to the one under the pointer or under the
			 * keyboard cursor; null puts the row back to the saved score.
			 *
			 * @param {HTMLElement|null} button Star being previewed.
			 */
			function preview( button ) {
				const upTo = button ? parseInt( button.getAttribute( 'data-uc-rate-value' ), 10 ) || 0 : 0;

				buttons.forEach( function ( star ) {
					const starValue = parseInt( star.getAttribute( 'data-uc-rate-value' ), 10 ) || 0;

					star.classList.toggle( 'is-preview', 0 < upTo && starValue <= upTo );
				} );
			}

			buttons.forEach( function ( button ) {
				button.addEventListener( 'pointerenter', function () {
					preview( button );
				} );

				button.addEventListener( 'focus', function () {
					preview( button );
				} );

				button.addEventListener( 'blur', function () {
					preview( null );
				} );
				button.addEventListener( 'click', function () {
					if ( ! data.ajaxUrl || button.disabled ) {
						return;
					}

					const body = new URLSearchParams();
					body.append( 'action', 'usercraft_rate' );
					body.append( 'nonce', data.nonce );
					body.append( 'target', row.getAttribute( 'data-uc-rate' ) );
					body.append( 'id', row.getAttribute( 'data-uc-rate-id' ) || '0' );
					body.append( 'value', button.getAttribute( 'data-uc-rate-value' ) || '0' );

					qsa( '[data-uc-rate-value]', row ).forEach( function ( star ) {
						star.disabled = true;
					} );

					window.fetch( data.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
						body: body.toString()
					} )
						.then( function ( response ) {
							return response.json();
						} )
						.then( function ( payload ) {
							qsa( '[data-uc-rate-value]', row ).forEach( function ( star ) {
								star.disabled = false;
							} );

							if ( ! payload || ! payload.success ) {
								if ( payload && payload.data && payload.data.message ) {
									notice( payload.data.message );
								}
								return;
							}

							const answer = payload.data || {};
							const value = parseInt( answer.value, 10 ) || 0;

							row.setAttribute( 'data-average', String( answer.average ) );
							row.setAttribute( 'data-count', String( answer.count ) );
							row.setAttribute( 'data-yours', String( value ) );

							const fill = qs( '.uc-stars-fill', row );
							if ( fill ) {
								fill.style.setProperty( '--uc-stars', ( Math.max( 0, Math.min( 100, ( parseFloat( answer.average ) || 0 ) / 5 * 100 ) ) ) + '%' );
							}

							const average = qs( '.uc-rating-average', row );
							if ( average ) {
								average.textContent = scoreText( answer.average );
							}

							const count = qs( '.uc-rating-count', row );
							if ( count ) {
								count.textContent = '(' + String( answer.count ) + ')';
							}

							qsa( '[data-uc-rate-value]', row ).forEach( function ( star ) {
								const starValue = parseInt( star.getAttribute( 'data-uc-rate-value' ), 10 ) || 0;
								star.classList.toggle( 'is-on', starValue <= value );
								star.setAttribute( 'aria-pressed', starValue === value ? 'true' : 'false' );
							} );
						} )
						.catch( function () {
							qsa( '[data-uc-rate-value]', row ).forEach( function ( star ) {
								star.disabled = false;
							} );
						} );
				} );
			} );

			row.addEventListener( 'pointerleave', function () {
				preview( null );
			} );
		} );
	}

	/* --------------------------------------------------- client validation */

	// atext (RFC 5322 §3.2.3) plus the dot that joins atoms.
	const EMAIL_LOCAL = /^[A-Za-z0-9!#$%&'*+\/=?^_`{|}~.-]+$/;

	// The same rules the server applies, reduced to what a browser can check
	// without a round trip: the length limits, the dot rules of the local part,
	// the domain labels and a real domain ending. It returns a reason code so
	// the message can name what is wrong.
	function emailProblem( value ) {
		const address = String( value || '' ).trim();

		if ( address.length > 254 ) {
			return 'length';
		}

		const at = address.lastIndexOf( '@' );

		if ( at < 1 || at === address.length - 1 ) {
			return 'structure';
		}

		const local = address.slice( 0, at );
		let domain = address.slice( at + 1 );

		if ( local.length > 64 ) {
			return 'length';
		}

		if ( local.charAt( 0 ) === '"' ) {
			if ( local.length < 3 || local.charAt( local.length - 1 ) !== '"' ) {
				return 'local';
			}
		} else if (
			! EMAIL_LOCAL.test( local ) ||
			local.charAt( 0 ) === '.' ||
			local.charAt( local.length - 1 ) === '.' ||
			local.indexOf( '..' ) !== -1
		) {
			return 'local';
		}

		// A non-ASCII domain is turned into its ASCII (punycode) form the way
		// the server does it, so an internationalised address is accepted.
		if ( /[^\x00-\x7F]/.test( domain ) ) {
			try {
				domain = new URL( 'http://' + domain + '/' ).hostname;
			} catch ( error ) {
				return 'domain';
			}
		}

		if ( domain.length > 253 ) {
			return 'length';
		}

		const labels = domain.split( '.' );

		if ( labels.length < 2 ) {
			return 'domain';
		}

		for ( let i = 0; i < labels.length; i++ ) {
			if ( ! labels[ i ] || labels[ i ].length > 63 || ! /^[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?$/.test( labels[ i ] ) ) {
				return 'domain';
			}
		}

		const tld = labels[ labels.length - 1 ];

		if ( tld.length < 2 || /^[0-9]+$/.test( tld ) || ( tld.indexOf( 'xn--' ) !== 0 && ! /^[A-Za-z]+$/.test( tld ) ) ) {
			return 'domain';
		}

		return '';
	}

	function emailMessage( reason ) {
		if ( reason === 'length' ) {
			return t( 'emailLength', 'This email address is too long.' );
		}
		if ( reason === 'local' ) {
			return t( 'emailLocal', 'The part before @ in this email address is not valid.' );
		}
		if ( reason === 'domain' ) {
			return t( 'emailDomain', 'The domain in this email address is not valid.' );
		}
		return t( 'email', 'Please enter a valid email address.' );
	}

	function initValidation( scope ) {
		qsa( 'form[data-uc-form]', scope ).forEach( function ( form ) {
			form.addEventListener( 'submit', function ( event ) {
				let invalid = null;

				qsa( '[required]', form ).forEach( function ( input ) {
					const field = input.closest( '.uc-field' );
					const value = input.type === 'checkbox' ? ( input.checked ? '1' : '' ) : input.value.trim();
					let valid = value !== '';

					let reason = '';

					if ( valid && input.type === 'email' ) {
						reason = emailProblem( value );
						valid  = reason === '';
					}

					if ( field ) {
						field.classList.toggle( 'has-error', ! valid );
						let message = qs( '.uc-field-error', field );
						if ( ! valid && ! message ) {
							message = document.createElement( 'span' );
							message.className = 'uc-field-error';
							message.setAttribute( 'role', 'alert' );
							( qs( '.uc-field-control', field ) || field ).appendChild( message );
						}
						if ( message ) {
							message.textContent = valid ? '' : ( input.type === 'email' ? emailMessage( reason ) : t( 'required', 'This field is required.' ) );
						}
					}

					if ( ! valid && ! invalid ) {
						invalid = input;
					}
				} );

				if ( invalid ) {
					event.preventDefault();
					invalid.focus();
				}
			} );
		} );
	}

	/* --------------------------------------------------- directory AJAX */

	function initDirectory() {
		const directory = qs( '[data-uc-directory]' );
		if ( ! directory || ! data.ajaxUrl ) {
			return;
		}

		const results = qs( '[data-uc-results]', directory );
		const count = qs( '[data-uc-count]', directory );
		const pagination = qs( '[data-uc-pagination]', directory );
		const searchForm = qs( '.uc-search-form', directory );
		const sortForm = qs( '.uc-sort-form', directory );

		function collect( page ) {
			const args = {
				id: directory.getAttribute( 'data-uc-directory' ) || 0,
				per_page: directory.getAttribute( 'data-uc-per-page' ) || 0,
				paged: page || 1,
				filters: {}
			};

			if ( searchForm ) {
				const searchInput = qs( '[name="usercraft_search"]', searchForm );
				const roleInput = qs( '[name="usercraft_role"]', searchForm );
				if ( searchInput ) {
					args.search = searchInput.value;
				}
				if ( roleInput ) {
					args.role = roleInput.value;
				}
				qsa( '[name^="usercraft_filter["]', searchForm ).forEach( function ( input ) {
					const match = input.name.match( /\[([^\]]+)\]/ );
					if ( match && input.value ) {
						args.filters[ match[1] ] = input.value;
					}
				} );
			}

			if ( sortForm ) {
				const sort = qs( '[name="usercraft_sort"]', sortForm );
				const order = qs( '[data-uc-order]', sortForm );
				if ( sort ) {
					args.sort = sort.value;
				}
				if ( order ) {
					args.order = order.value;
				}
			}

			return args;
		}

		function load( page, pushState ) {
			directory.classList.add( 'uc-is-loading' );

			const body = new URLSearchParams();
			body.append( 'action', 'usercraft_directory' );
			body.append( 'nonce', data.nonce );
			const args = collect( page );
			Object.keys( args ).forEach( function ( key ) {
				if ( 'filters' === key ) {
					Object.keys( args.filters ).forEach( function ( filterKey ) {
						body.append( 'args[filters][' + filterKey + ']', args.filters[ filterKey ] );
					} );
				} else {
					body.append( 'args[' + key + ']', args[ key ] );
				}
			} );

			window.fetch( data.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( payload ) {
					if ( ! payload || ! payload.success ) {
						throw new Error( 'request failed' );
					}
					const result = payload.data;
					if ( results ) {
						results.innerHTML = result.html;
					}
					if ( count ) {
						count.textContent = String( result.found );
					}
					directory.setAttribute( 'data-uc-page', result.paged );

					if ( pagination ) {
						pagination.innerHTML = '';
					}

					if ( pushState && window.history.replaceState ) {
						const url = new URL( window.location.href );
						url.searchParams.set( 'usercraft_paged', result.paged );
						if ( args.search ) {
							url.searchParams.set( 'usercraft_search', args.search );
						}
						window.history.replaceState( {}, '', url.toString() );
					}
				} )
				.catch( function () {
					// Fall back to a normal request when AJAX fails.
					if ( searchForm ) {
						searchForm.submit();
					}
				} )
				.finally( function () {
					directory.classList.remove( 'uc-is-loading' );
				} );
		}

		if ( searchForm ) {
			searchForm.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				load( 1, true );
			} );
		}

		if ( sortForm ) {
			sortForm.addEventListener( 'submit', function ( event ) {
				event.preventDefault();
				load( 1, true );
			} );
		}

		directory.addEventListener( 'click', function ( event ) {
			const link = event.target.closest( '.uc-pagination a' );
			if ( ! link ) {
				return;
			}
			const match = link.href.match( /usercraft_paged=(\d+)/ );
			if ( ! match ) {
				return;
			}
			event.preventDefault();
			load( parseInt( match[1], 10 ), true );
		} );
	}

	/* ------------------------------------------------------- about quick add */

	function initAboutAdd() {
		qsa( '[data-uc-about-add-toggle]' ).forEach( function ( button ) {
			if ( button.dataset.ucAboutBound ) {
				return;
			}
			button.dataset.ucAboutBound = '1';

			const form = document.getElementById( button.getAttribute( 'aria-controls' ) );
			if ( ! form ) {
				return;
			}

			function toggle( open ) {
				form.hidden = ! open;
				button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
				button.hidden = open;
				if ( open ) {
					const first = qs( 'textarea, input[type="text"]', form );
					if ( first ) {
						first.focus();
					}
				}
			}

			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				toggle( true );
			} );

			const cancel = qs( '[data-uc-about-add-cancel]', form );
			if ( cancel ) {
				cancel.addEventListener( 'click', function ( event ) {
					event.preventDefault();
					toggle( false );
				} );
			}
		} );
	}

	/* ------------------------------------------------ photo & cover editing
	 *
	 * Both the profile and the account header reuse the same avatar upload
	 * endpoint, which stores the avatar or the cover depending on `type`.
	 */

	function uploadMedia( type, file, button ) {
		const scope = button.closest( '[data-uc-media]' ) || button.parentNode;
		// A site owner can give the cover its own limit; the photo follows its
		// own, and both fall back to the general profile limit.
		const limit = ( 'cover' === type ? data.maxUploadCover : data.maxUploadAvatar ) || data.maxUpload;

		if ( limit && file.size > limit ) {
			notice( t( 'fileTooBig', 'The uploaded file is too large.' ) );
			return;
		}

		const body = new FormData();
		body.append( 'action', 'usercraft_avatar_upload' );
		body.append( 'nonce', data.nonce );
		body.append( 'type', type );
		body.append( 'usercraft_' + type, file );

		scope.classList.add( 'uc-is-loading' );
		button.disabled = true;

		window.fetch( data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				if ( ! payload || ! payload.success ) {
					notice( payload && payload.data && payload.data.message ? payload.data.message : t( 'uploadFailed', 'The upload failed. Please try again.' ) );
					return;
				}

				// The photo of a verified member waits with the rest of their
				// profile change, so the page keeps showing the current one.
				if ( payload.data.pending ) {
					notice( payload.data.message || t( 'uploadPending', 'Your change is waiting for the site owner.' ), 'info' );
					return;
				}

				const url = payload.data.url || payload.data.thumb;
				const image = scope.querySelector( 'img' );

				if ( image ) {
					image.src = url;
					image.classList.add( 'uc-media-custom' );
				} else {
					const img = document.createElement( 'img' );
					img.src = url;
					img.alt = '';
					img.className = type === 'cover' ? 'uc-cover-image uc-media-custom' : 'uc-avatar uc-media-custom';
					scope.insertBefore( img, scope.firstChild );
				}

				if ( 'cover' === type ) {
					scope.classList.add( 'has-cover' );
					qsa( '[data-uc-media-edit="cover"] .uc-media-edit-text', scope ).forEach( function ( label ) {
						label.textContent = t( 'changeCover', 'Change cover' );
					} );

					// A new photo starts centred; the member can drag it afterwards.
					const coverImage = scope.querySelector( 'img' );

					if ( coverImage ) {
						coverImage.style.objectPosition = '50% 50%';
						coverImage.setAttribute( 'data-uc-cover-x', '50' );
						coverImage.setAttribute( 'data-uc-cover-y', '50' );
						// The file has not decoded yet, so the focal point is applied
						// once its natural size is known.
						coverImage.addEventListener( 'load', function () {
							applyCoverFocus( coverImage );
						}, { once: true } );
					}

					// The reposition control was waiting for a photo — bind it (and
					// the box watcher that keeps the focal point framed) now that
					// the cover has one, even though the page was rendered without.
					initMediaEdit();
					initCoverFocus();
				}
			} )
			.catch( function () {
				notice( t( 'uploadFailed', 'The upload failed. Please try again.' ) );
			} )
			.finally( function () {
				scope.classList.remove( 'uc-is-loading' );
				button.disabled = false;
			} );
	}

	/* -------------------------------------------------- cover repositioning
	 *
	 * A cover photo is never cropped on disk: it keeps its own shape and the
	 * visible strip is chosen with `object-position`. Dragging moves that point,
	 * which is how a member picks the part of their picture that shows. The
	 * point is saved per member and the photo itself is left untouched.
	 */

	/*
	 * The stored cover point is a *focal point in the photo*, not an
	 * object-position. The chosen point always sits in the middle of the visible
	 * strip, so the same photo is framed the same way on a phone, a tablet and a
	 * desktop — where the cover box has a different shape and height. The
	 * percentages stay meaningful on their own; this only turns them into the
	 * object-position each box needs.
	 */

	/*
	 * The cover box arrives either as the element itself or as the rectangle it
	 * currently occupies. An element has no `width` of its own, so it is measured
	 * first: reading one directly is what turned every computed position into
	 * `NaN`, which the browser then threw away.
	 */
	function coverBox( box ) {
		if ( ! box ) {
			return { width: 0, height: 0 };
		}

		if ( typeof box.width === 'number' && typeof box.height === 'number' ) {
			return box;
		}

		if ( box.getBoundingClientRect ) {
			return box.getBoundingClientRect();
		}

		return { width: 0, height: 0 };
	}

	function coverMetrics( image, box ) {
		box = coverBox( box );

		const nw    = image.naturalWidth || box.width || 1;
		const nh    = image.naturalHeight || box.height || 1;
		const scale = Math.max( box.width / nw, box.height / nh );

		return {
			nw: nw,
			nh: nh,
			w: nw * scale,
			h: nh * scale
		};
	}

	function coverObjectPosition( image, box, x, y ) {
		box = coverBox( box );

		const m = coverMetrics( image, box );

		function axis( focus, size, boxSize ) {
			// The photo already fits this axis: there is nothing to move.
			if ( size <= boxSize + 0.5 ) {
				return 50;
			}

			const percent = ( ( boxSize / 2 ) - ( focus / 100 ) * size ) / ( boxSize - size ) * 100;

			return Math.max( 0, Math.min( 100, percent ) );
		}

		return axis( x, m.w, box.width ) + '% ' + axis( y, m.h, box.height ) + '%';
	}

	function applyCoverFocus( image ) {
		if ( ! image ) {
			return;
		}

		const box = image.closest( '[data-uc-media="cover"]' ) || image.parentNode;

		if ( ! box ) {
			return;
		}

		const x = parseFloat( image.getAttribute( 'data-uc-cover-x' ) || '50' );
		const y = parseFloat( image.getAttribute( 'data-uc-cover-y' ) || '50' );

		image.style.objectPosition = coverObjectPosition( image, box, x, y );
	}

	/**
	 * Apply every cover's focal point now and whenever its box changes size.
	 */
	function initCoverFocus() {
		qsa( '.uc-cover-image' ).forEach( function ( image ) {
			applyCoverFocus( image );

			if ( ! image.dataset.ucFocusBound ) {
				image.dataset.ucFocusBound = '1';

				if ( ! image.complete ) {
					image.addEventListener( 'load', function () {
						applyCoverFocus( image );
					} );
				}

				const box = image.closest( '[data-uc-media="cover"]' );

				if ( box && 'ResizeObserver' in window ) {
					new ResizeObserver( function () {
						applyCoverFocus( image );
					} ).observe( box );
				}
			}
		} );
	}

	let coverFocusTimer = null;

	window.addEventListener( 'resize', function () {
		window.clearTimeout( coverFocusTimer );
		coverFocusTimer = window.setTimeout( initCoverFocus, 120 );
	} );

	function bindCoverPosition( button ) {
		const scope = button.closest( '[data-uc-media]' );

		if ( ! scope || ! data.ajaxUrl || button.dataset.ucPositionBound ) {
			return;
		}
		button.dataset.ucPositionBound = '1';

		let dragging = null;
		let start    = { x: 0, y: 0 };
		let origin   = { x: 50, y: 50 };
		let current  = { x: 50, y: 50 };

		// The photo is looked up every time it is needed, never held from the
		// page load: a cover uploaded during this visit arrives after the
		// control was bound, and it has to be moveable right away.
		function photo() {
			return qs( '.uc-cover-image', scope ) || qs( 'img', scope );
		}

		function clamp( value ) {
			return Math.max( 0, Math.min( 100, value ) );
		}

		// The stored point of the photo now on the page, so a fresh photo starts
		// its own drag from its own centre.
		function readPoint() {
			const image = photo();

			current = {
				x: parseInt( ( image && image.getAttribute( 'data-uc-cover-x' ) ) || '50', 10 ),
				y: parseInt( ( image && image.getAttribute( 'data-uc-cover-y' ) ) || '50', 10 )
			};

			current.x = clamp( isNaN( current.x ) ? 50 : current.x );
			current.y = clamp( isNaN( current.y ) ? 50 : current.y );
		}

		function apply() {
			const image = photo();

			if ( ! image ) {
				return;
			}

			image.setAttribute( 'data-uc-cover-x', String( current.x ) );
			image.setAttribute( 'data-uc-cover-y', String( current.y ) );
			applyCoverFocus( image );
		}

		// How far the photo can travel inside the box, in device pixels. Dragging
		// by that distance is what moves the point from 0% to 100%, so the photo
		// follows the pointer one to one at every size and every aspect ratio.
		function travel() {
			const image = photo();
			const box   = scope.getBoundingClientRect();
			const m     = coverMetrics( image, box );

			// One pointer pixel moves the photo one pixel, and the focal point
			// moves against it by one pixel of the photo's displayed size.
			return {
				box: box,
				x: Math.max( 1, m.w ),
				y: Math.max( 1, m.h )
			};
		}

		function save() {
			const body = new FormData();
			body.append( 'action', 'usercraft_cover_position' );
			body.append( 'nonce', data.nonce );
			body.append( 'x', current.x );
			body.append( 'y', current.y );

			scope.classList.add( 'uc-is-loading' );

			window.fetch( data.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: body
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( payload ) {
					if ( payload && payload.success && payload.data ) {
						current = {
							x: parseInt( payload.data.x, 10 ),
							y: parseInt( payload.data.y, 10 )
						};
						apply();
					}
				} )
				.catch( function () {} )
				.finally( function () {
					scope.classList.remove( 'uc-is-loading' );
				} );
		}

		button.addEventListener( 'click', function ( event ) {
			event.preventDefault();

			// The point the photo is on now, which may not be the one this control
			// started with: the cover can have been uploaded in this visit.
			readPoint();

			const on = scope.classList.toggle( 'uc-media-positioning' );
			button.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );

		// Arrow keys move the photo as well, so the control is not mouse-only.
		button.addEventListener( 'keydown', function ( event ) {
			if ( ! scope.classList.contains( 'uc-media-positioning' ) ) {
				return;
			}

			const step = event.shiftKey ? 10 : 2;

			if ( 'ArrowLeft' === event.key ) {
				current.x = clamp( current.x - step );
			} else if ( 'ArrowRight' === event.key ) {
				current.x = clamp( current.x + step );
			} else if ( 'ArrowUp' === event.key ) {
				current.y = clamp( current.y - step );
			} else if ( 'ArrowDown' === event.key ) {
				current.y = clamp( current.y + step );
			} else {
				return;
			}

			event.preventDefault();
			apply();
		} );

		button.addEventListener( 'keyup', function ( event ) {
			if ( event.key.indexOf( 'Arrow' ) === 0 ) {
				save();
			}
		} );

		// Dragging is bound to the cover box, not to one photo, and the pointer is
		// followed on the window: a drop that leaves the photo keeps working, and
		// a cover uploaded after this control was bound drags the same way.
		scope.addEventListener( 'pointerdown', function ( event ) {
			const image = photo();

			if ( ! image || ! scope.classList.contains( 'uc-media-positioning' ) || ! image.contains( event.target ) ) {
				return;
			}

			event.preventDefault();
			dragging = image;
			start    = { x: event.clientX, y: event.clientY };
			origin   = { x: current.x, y: current.y };
			scope.classList.add( 'is-dragging' );

			if ( image.setPointerCapture ) {
				try {
					image.setPointerCapture( event.pointerId );
				} catch ( error ) {
					// Capture is a nicety: dragging still works without it.
				}
			}
		} );

		window.addEventListener( 'pointermove', function ( event ) {
			if ( ! dragging ) {
				return;
			}

			const room = travel();
			const dx   = ( event.clientX - start.x ) / room.x * -100;
			const dy   = ( event.clientY - start.y ) / room.y * -100;

			current = {
				x: clamp( Math.round( origin.x + dx ) ),
				y: clamp( Math.round( origin.y + dy ) )
			};

			apply();
		} );

		function release( event ) {
			if ( ! dragging ) {
				return;
			}

			const image = dragging;
			dragging  = null;
			scope.classList.remove( 'is-dragging' );

			if ( image.releasePointerCapture && event && event.pointerId !== undefined ) {
				try {
					image.releasePointerCapture( event.pointerId );
				} catch ( error ) {
					// Already released.
				}
			}

			save();
		}

		window.addEventListener( 'pointerup', release );
		window.addEventListener( 'pointercancel', release );
	}

	function initMediaEdit() {
		if ( ! data.ajaxUrl ) {
			return;
		}

		qsa( '[data-uc-media-edit]' ).forEach( function ( button ) {
			if ( button.dataset.ucMediaBound ) {
				return;
			}
			button.dataset.ucMediaBound = '1';

			const type = button.getAttribute( 'data-uc-media-edit' ) || 'avatar';

			// The reposition control does not upload anything: it only lets the
			// member move the photo that is already there.
			if ( 'cover-position' === type ) {
				bindCoverPosition( button );
				return;
			}

			button.addEventListener( 'click', function ( event ) {
				event.preventDefault();

				const input = document.createElement( 'input' );
				input.type = 'file';
				input.accept = 'image/*';
				input.addEventListener( 'change', function () {
					const file = input.files && input.files[0];
					if ( file ) {
						uploadMedia( type, file, button );
					}
				} );
				input.click();
			} );
		} );
	}

	/* ------------------------------------------------- username availability */

	function initUsernameCheck() {
		qsa( '[data-uc-form] input[name="usercraft_fields[user_login]"]' ).forEach( bindUsernameCheck );
	}

	function bindUsernameCheck( field ) {
		if ( ! field || ! data.ajaxUrl || field.dataset.ucUsernameBound ) {
			return;
		}
		field.dataset.ucUsernameBound = '1';

		const wrapper = field.closest( '.uc-field' );
		if ( ! wrapper ) {
			return;
		}

		const control = qs( '.uc-field-control', wrapper ) || wrapper;
		let timer      = null;
		let last       = '';
		let controller = null;

		function span( className, attrs ) {
			let node = qs( '.' + className, control );
			if ( ! node ) {
				node = document.createElement( 'span' );
				node.className = className;
				Object.keys( attrs || {} ).forEach( function ( key ) {
					node.setAttribute( key, attrs[ key ] );
				} );
				control.appendChild( node );
			}
			return node;
		}

		function hint( state, message ) {
			wrapper.classList.toggle( 'has-error', state === 'error' );
			wrapper.classList.toggle( 'is-valid', state === 'ok' );
			wrapper.classList.toggle( 'is-checking', state === 'checking' );
			field.setAttribute( 'aria-invalid', state === 'error' ? 'true' : 'false' );

			const error   = qs( '.uc-field-error', control );
			const ok      = qs( '.uc-field-hint-ok', control );
			const neutral = qs( '.uc-field-hint-check', control );

			// Only one of the three messages is ever written at a time.
			[ error, ok, neutral ].forEach( function ( node ) {
				if ( node ) {
					node.textContent = '';
				}
			} );

			if ( state === 'ok' ) {
				// role=status so a screen reader hears the answer the colours give.
				span( 'uc-field-hint-ok', { role: 'status' } ).textContent = message;
				return;
			}

			if ( state === 'error' ) {
				span( 'uc-field-error', { role: 'alert' } ).textContent = message;
				return;
			}

			if ( message ) {
				span( 'uc-field-hint-check', { role: 'status' } ).textContent = message;
			}
		}

		function check() {
			const login = field.value.trim();
			if ( login.length < 3 || login === last ) {
				return;
			}
			last = login;

			// A question about an older value is not worth an answer.
			if ( controller ) {
				controller.abort();
			}
			controller = 'AbortController' in window ? new window.AbortController() : null;

			const body = new URLSearchParams();
			body.append( 'action', 'usercraft_check_username' );
			body.append( 'nonce', data.nonce );
			body.append( 'login', login );

			window.fetch( data.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString(),
				signal: controller ? controller.signal : undefined
			} )
				.then( function ( response ) {
					return response.json();
				} )
				.then( function ( payload ) {
					// A slower answer for an older value must not overwrite the
					// result of what is in the box now.
					if ( ! payload || field.value.trim() !== login ) {
						return;
					}

					if ( ! payload.success ) {
						// The endpoint can refuse the check (too many in a row). Say so
						// in the neutral hint: the form still validates on submit.
						if ( payload.data && payload.data.message ) {
							hint( '', payload.data.message );
						}
						return;
					}
					if ( payload.data.available ) {
						hint( 'ok', t( 'usernameAvailable', 'This username is available.' ) );
					} else {
						hint( 'error', payload.data.message || t( 'usernameTaken', 'This username is already taken.' ) );
					}
				} )
				.catch( function ( error ) {
					if ( error && error.name === 'AbortError' ) {
						return;
					}
					// The answer to the question that was asked is unknown, and
					// the box says so rather than claiming the name is free: the
					// form still checks the name when it is submitted, which is
					// the only answer the account is created from.
					if ( field.value.trim() !== login ) {
						return;
					}
					hint( '', t( 'usernameUnknown', 'We could not check this username right now. It will be checked when you submit the form.' ) );
				} );
		}

		// Typing replaces the answer about the text that is gone: the old
		// message is cleared at once, and the request in flight is dropped, so a
		// result for an earlier value can never sit under a newer one.
		field.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			last = '';
			hint( '', '' );

			if ( controller ) {
				controller.abort();
				controller = null;
			}

			if ( field.value.trim().length < 3 ) {
				return;
			}

			timer = window.setTimeout( function () {
				hint( 'checking', t( 'usernameChecking', 'Checking…' ) );
				check();
			}, 400 );
		} );

		// Leaving the box asks the site about a name long enough to have an
		// answer; a shorter one is reported by the form itself on submit.
		field.addEventListener( 'blur', function () {
			if ( field.value.trim().length >= 3 ) {
				check();
			}
		} );
	}

	/* --------------------------------------------------- social link handles */

	function initSocialHandles() {
		qsa( '.uc-repeater-social' ).forEach( function ( repeater ) {
			let bases = {};
			let logos = {};

			try {
				bases = JSON.parse( repeater.getAttribute( 'data-uc-social-bases' ) || '{}' );
				logos = JSON.parse( repeater.getAttribute( 'data-uc-social-logos' ) || '{}' );
			} catch ( error ) {
				bases = {};
				logos = {};
			}

			// A username may contain a dot, so a dotted value is only read as a
			// pasted address when it carries a path or is a network's own host.
			function looksLikeAddress( handle ) {
				if ( ! /^[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(\/.*)?$/i.test( handle ) ) {
					return false;
				}
				if ( handle.indexOf( '/' ) !== -1 ) {
					return true;
				}
				const host = handle.toLowerCase();
				let known = false;

				Object.keys( bases ).forEach( function ( slug ) {
					if ( known || ! bases[ slug ] ) {
						return;
					}
					try {
						if ( new URL( bases[ slug ] ).hostname.replace( /^www\./i, '' ) === host ) {
							known = true;
						}
					} catch ( error ) {
						known = false;
					}
				} );

				return known;
			}

			function expand( base, value ) {
				const raw = ( value || '' ).trim();
				if ( ! raw ) {
					return '';
				}
				if ( /^(https?:)?\/\//i.test( raw ) ) {
					return raw;
				}
				const handle = raw.replace( /^[@/\s]+/, '' ).replace( /^www\./i, '' );
				if ( ! base ) {
					return 'https://' + handle;
				}
				if ( looksLikeAddress( handle ) ) {
					return 'https://' + handle;
				}
				return base + handle;
			}

			function refreshRow( row ) {
				const select    = qs( '[data-uc-network-select]', row );
				const input     = qs( '[data-uc-handle]', row );
				const mark      = qs( '[data-uc-network-mark]', row );
				const preview   = qs( '[data-uc-handle-preview]', row );

				if ( ! select || ! input ) {
					return;
				}

				const slug    = select.value;
				const option  = select.options[ select.selectedIndex ];
				const base    = ( option && option.getAttribute( 'data-uc-base' ) ) || bases[ slug ] || '';
				const logo    = slug ? logos[ slug ] : '';
				// The visible text of the option is the last resort: it is the
				// network's own name, and it is what the member just picked from
				// the list. Losing it left the preview as a bare address.
				const label   = ( option && option.getAttribute( 'data-uc-label' ) ) || ( option && slug ? option.textContent.trim() : '' );

				if ( mark ) {
					// The network's own logo, or a plus while nothing is picked.
					if ( logo ) {
						mark.innerHTML = logo;
					} else {
						mark.textContent = '+';
					}
					mark.classList.toggle( 'is-known', !! logo );
				}
				row.classList.toggle( 'is-set', !! slug );
				input.placeholder = base ? '@username' : 'https://example.com/you';

				if ( ! preview ) {
					return;
				}

				preview.textContent = '';
				const raw = input.value.trim();
				const url = expand( base, input.value );

				if ( ! url ) {
					delete preview.dataset.ucUrl;
					return;
				}

				// The preview names the network and shows the handle as plain text.
				// It used to show the finished address as an anchor, which turned a
				// dotted username (john.doe) into a link that looked like a second
				// network of its own. The address is kept in the tooltip instead.
				preview.dataset.ucUrl = url;
				preview.title = url;

				const network = document.createElement( 'span' );
				network.className = 'uc-handle-network';
				network.textContent = label || t( 'network', 'Network' );
				preview.appendChild( network );

				const handle = document.createElement( 'span' );
			handle.className = 'uc-handle-user';
				handle.textContent = raw.replace( /^[@/\s]+/, '' ).replace( /^www\./i, '' );
				preview.appendChild( document.createTextNode( ' · ' ) );
				preview.appendChild( handle );

				if ( ! label ) {
					// Nothing was picked from the list: a tooltip would only repeat
					// the address the member is still typing.
					preview.removeAttribute( 'title' );
				}
			}

			function sync() {
				qsa( '.uc-social-row', repeater ).forEach( function ( row ) {
					if ( row.dataset.ucSocialBound ) {
						return;
					}
					row.dataset.ucSocialBound = '1';

					const select = qs( '[data-uc-network-select]', row );
					const input  = qs( '[data-uc-handle]', row );

					if ( select ) {
						select.addEventListener( 'change', function () {
							refreshRow( row );
						} );
					}
					if ( input ) {
						input.addEventListener( 'input', function () {
							refreshRow( row );
						} );
					}

					refreshRow( row );
				} );
			}

			sync();

			// Rows added through “+ Add a network” are bound on the fly.
			const add = qs( '[data-uc-repeater-add]', repeater );
			if ( add ) {
				add.addEventListener( 'click', function () {
					window.setTimeout( sync, 0 );
				} );
			}
		} );
	}

	/* ------------------------------------------------------- tab switching
	 *
	 * Profile and account tabs are plain links to real URLs, so they keep
	 * working with JavaScript off, after a reload, and when the address is
	 * shared. With JavaScript on, only the tab's own markup is fetched and
	 * swapped in, and the address bar is set to the very URL a full load would
	 * have shown. Anything unexpected falls back to that full load.
	 */

	function loadTab( nav, link, fromHistory ) {
		const scope = nav.closest( '[data-uc-tab-scope]' );
		const panel = scope ? qs( '[data-uc-tab-panel]', scope ) : null;
		const tab   = link.getAttribute( 'data-uc-tab' );

		if ( ! scope || ! panel || ! tab || ! data.ajaxUrl ) {
			window.location.href = link.href;
			return;
		}

		const body = new FormData();
		body.append( 'action', 'usercraft_tab' );
		body.append( 'nonce', data.nonce );
		body.append( 'context', scope.getAttribute( 'data-uc-tab-scope' ) || '' );
		body.append( 'tab', tab );
		body.append( 'user', scope.getAttribute( 'data-uc-tab-user' ) || '0' );

		panel.classList.add( 'uc-is-loading' );
		panel.setAttribute( 'aria-busy', 'true' );

		// The panel keeps its shape while the tab is fetched: a skeleton card
		// says “still loading”, where the old dimmed content said “broken” to
		// anyone who looked away for a moment. It is the panel's last child,
		// so the swap below removes it with the old markup.
		const skeleton = document.createElement( 'div' );
		skeleton.className = 'uc-tab-skeleton';
		skeleton.setAttribute( 'aria-hidden', 'true' );
		skeleton.innerHTML = '<div class="uc-skeleton-card"><div class="uc-skeleton-row"><span class="uc-skeleton uc-skeleton-avatar"></span><span class="uc-skeleton uc-skeleton-line" style="flex:1"></span></div><div class="uc-skeleton uc-skeleton-line is-title"></div><div class="uc-skeleton uc-skeleton-line"></div><div class="uc-skeleton uc-skeleton-line is-short"></div></div>';
		panel.appendChild( skeleton );

		window.fetch( data.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( payload ) {
				if ( ! payload || ! payload.success || ! payload.data || typeof payload.data.html !== 'string' ) {
					window.location.href = link.href;
					return;
				}

				panel.innerHTML = payload.data.html;

				qsa( 'a[data-uc-tab]', nav ).forEach( function ( item ) {
					const active = item.getAttribute( 'data-uc-tab' ) === payload.data.tab;
					const holder = item.closest( 'li' );

					if ( holder ) {
						holder.classList.toggle( 'is-active', active );
					}

					if ( active ) {
						item.setAttribute( 'aria-current', 'page' );
					} else {
						item.removeAttribute( 'aria-current' );
					}
				} );

				if ( ! fromHistory && window.history && window.history.pushState ) {
					window.history.pushState( { ucTab: payload.data.tab }, '', link.href );
				}

				reinit( panel );
			} )
			.catch( function () {
				window.location.href = link.href;
			} )
			.finally( function () {
				panel.classList.remove( 'uc-is-loading' );
				panel.removeAttribute( 'aria-busy' );

				if ( skeleton.parentNode ) {
					skeleton.parentNode.removeChild( skeleton );
				}
			} );
	}

	function initTabs() {
		qsa( '[data-uc-tab-nav]' ).forEach( function ( nav ) {
			if ( nav.dataset.ucTabsBound ) {
				return;
			}
			nav.dataset.ucTabsBound = '1';

			nav.addEventListener( 'click', function ( event ) {
				// A new tab, a download or a middle click keeps its normal meaning.
				if ( event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0 ) {
					return;
				}

				const link = event.target.closest( 'a[data-uc-tab]' );

				if ( ! link || ! nav.contains( link ) ) {
					return;
				}

				event.preventDefault();
				loadTab( nav, link, false );
			} );
		} );

		window.addEventListener( 'popstate', function () {
			const nav = qs( '[data-uc-tab-nav]' );

			if ( ! nav ) {
				return;
			}

			const current = window.location.href;
			let match   = null;

			qsa( 'a[data-uc-tab]', nav ).forEach( function ( link ) {
				if ( link.href === current ) {
					match = link;
				}
			} );

			if ( match ) {
				loadTab( nav, match, true );
			} else {
				// Another page (or a tab that no longer exists): let the browser
				// load it the normal way.
				window.location.reload();
			}
		} );
	}

	/**
	 * Bind everything inside freshly injected markup.
	 *
	 * Each of these keeps its own "already bound" flag, so running them again
	 * only touches the new controls.
	 *
	 * @param {Element} scope Newly added container.
	 */
	function reinit( scope ) {
		initConditionalFields( scope );
		initUploads( scope );
		initRepeaters();
		initBookmarks();
		initRatings();
		initValidation( scope );
		initAboutAdd();
		initMediaEdit();
		initCoverFocus();
		initUsernameCheck();
		initSocialHandles();
		initPasswordToggles();
		initPasswordRules( scope );
	}

	onReady( function () {
		initConfirms();
		initPasswordToggles();
		initPasswordRules();
		initConditionalFields();
		initUploads();
		initRepeaters();
		initBookmarks();
		initRatings();
		initValidation();
		initDirectory();
		initAboutAdd();
		initMediaEdit();
		initCoverFocus();
		initUsernameCheck();
		initSocialHandles();
		initTabs();
	} );
} )();
