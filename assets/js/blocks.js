/**
 * Usercraft block editor script.
 *
 * Registers one dynamic block (`usercraft/form`) plus a variation per form
 * type, so an editor can pick “Login form”, “Registration form”, … and then
 * choose exactly which form record to show.
 *
 * Every title carries the plugin name and the block is filed under the
 * “Usercraft” category, so the plugin's blocks sit together in the inserter
 * and are easy to tell apart from a theme's own blocks.
 *
 * The wording is not translated here: the server hands over the strings from
 * the plugin's own catalogue (`UsercraftBlocks.i18n`), which keeps the block
 * editor translated on a translated site.
 */
( function ( blocks, element, components, i18n, serverSideRender ) {
	'use strict';

	const el = element.createElement;
	const registerBlockType = blocks.registerBlockType;
	const registerBlockVariation = blocks.registerBlockVariation;

	const data = window.UsercraftBlocks || { forms: [], modes: {}, i18n: {} };
	const forms = Array.isArray( data.forms ) ? data.forms : [];
	const modes = data.modes || {};
	const strings = data.i18n || {};

	function s( key, fallback ) {
		return strings[ key ] || fallback || '';
	}

	function formsForMode( mode ) {
		if ( ! mode ) {
			return forms;
		}
		return forms.filter( function ( form ) {
			return form.mode === mode;
		} );
	}

	function Edit( props ) {
		const attributes = props.attributes;
		const setAttributes = props.setAttributes;
		const options = formsForMode( attributes.mode ).map( function ( form ) {
			const modeLabel = modes[ form.mode ] ? ' — ' + modes[ form.mode ] : '';
			return { value: form.id, label: form.title + modeLabel };
		} );

		options.unshift( { value: 0, label: s( 'select', '— Select a form —' ) } );

		return el(
			'div',
			{ className: 'uc-block-usercraft-form' },
			el(
				components.Placeholder,
				{
					label: s( 'title', 'UserCraft: Form' ),
					instructions: options.length > 1
						? s( 'instructions', 'Pick the form to show here, then preview it below.' )
						: s( 'noForm', 'No form of this type exists yet. Create one under UserCraft → Forms.' )
				},
				el( components.SelectControl, {
					value: attributes.formId,
					options: options,
					onChange: function ( value ) {
						setAttributes( { formId: parseInt( value, 10 ) || 0 } );
					},
					__nextHasNoMarginBottom: true
				} ),
				el( components.TextControl, {
					label: s( 'heading', 'Heading (optional)' ),
					value: attributes.title,
					onChange: function ( value ) {
						setAttributes( { title: value } );
					},
					__nextHasNoMarginBottom: true
				} )
			),
			attributes.formId
				? ( serverSideRender
					? el( serverSideRender, { block: 'usercraft/form', attributes: attributes } )
					: el( 'p', {}, s( 'rendered', 'The selected form is rendered on the published page.' ) ) )
				: null
		);
	}

	registerBlockType( 'usercraft/form', {
		apiVersion: 2,
		title: s( 'title', 'UserCraft: Form' ),
		description: s( 'description', 'Show any Usercraft form — login, registration, profile, password reset, post or recipe submission.' ),
		icon: 'groups',
		category: 'usercraft',
		keywords: [ 'usercraft', 'یوزرکرافت', 'form', 'login', 'register' ],
		attributes: {
			formId: { type: 'number', default: 0 },
			mode: { type: 'string', default: '' },
			title: { type: 'string', default: '' }
		},
		supports: { html: false, multiple: true },
		edit: Edit,
		save: function () {
			return null;
		}
	} );

	if ( ! registerBlockVariation ) {
		return;
	}

	const icon = function ( mode ) {
		const icons = {
			login: 'lock',
			register: 'admin-users',
			profile: 'id',
			password: 'key',
			post: 'edit',
			recipe: 'food'
		};
		return icons[ mode ] || 'groups';
	};

	Object.keys( modes ).forEach( function ( mode ) {
		registerBlockVariation( 'usercraft/form', {
			name: 'usercraft-' + mode,
			title: i18n.sprintf( s( 'variation', 'UserCraft: %s' ), modes[ mode ] ),
			description: i18n.sprintf( s( 'variationDescription', 'Show a %s form.' ), modes[ mode ] ),
			icon: icon( mode ),
			attributes: { mode: mode },
			isActive: [ 'mode' ]
		} );
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
