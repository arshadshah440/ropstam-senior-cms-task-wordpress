/**
 * Block editor UI for `rsa/services-calculator`.
 *
 * Written against the global `wp.*` packages (declared as script
 * dependencies in PHP) so the plugin ships without a build step.
 * Metadata (title, attributes, supports) comes from block.json via the
 * server-side registration, so only `edit` is defined here.
 *
 * @package RSA\ServiceAddons
 */
( function ( wp, settings ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var be = wp.blockEditor;
	var c = wp.components;
	var ServerSideRender = wp.serverSideRender;

	var defaultAddons = ( settings && settings.defaultAddons ) || [];

	/**
	 * Strip editor-only keys and coerce types before saving to attributes.
	 *
	 * @param {Array} addons Add-ons.
	 * @return {Array} Clean add-ons.
	 */
	function cleanAddons( addons ) {
		return addons.map( function ( a ) {
			return {
				id: String( a.id || '' ),
				label: String( a.label || '' ),
				price: Math.max( 0, parseFloat( a.price ) || 0 ),
				days: parseInt( a.days, 10 ) || 0,
			};
		} );
	}

	function AddonsPanel( props ) {
		var addons = props.addons;
		var onChange = props.onChange;
		var isCustom = props.isCustom;

		function update( index, key, value ) {
			var next = addons.slice();
			var patch = {};
			patch[ key ] = value;
			next[ index ] = Object.assign( {}, next[ index ], patch );
			onChange( cleanAddons( next ) );
		}

		function remove( index ) {
			onChange( cleanAddons( addons.filter( function ( _a, i ) {
				return i !== index;
			} ) ) );
		}

		function add() {
			onChange( cleanAddons( addons.concat( [ { id: 'addon-' + Date.now().toString( 36 ), label: __( 'New add-on', 'rsa-service-addons' ), price: 10, days: 0 } ] ) ) );
		}

		return el(
			c.PanelBody,
			{ title: __( 'Add-ons', 'rsa-service-addons' ), initialOpen: false },
			addons.map( function ( addon, index ) {
				return el(
					'div',
					{ key: addon.id + index, className: 'rsa-sa-editor-addon', style: { borderBottom: '1px solid #ddd', marginBottom: '12px', paddingBottom: '4px' } },
					el( c.TextControl, {
						label: __( 'Label', 'rsa-service-addons' ),
						value: addon.label,
						onChange: function ( v ) {
							update( index, 'label', v );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( c.TextControl, {
						label: __( 'Price', 'rsa-service-addons' ),
						type: 'number',
						min: 0,
						step: 0.01,
						value: addon.price,
						onChange: function ( v ) {
							update( index, 'price', v );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( c.TextControl, {
						label: __( 'Delivery change (days, negative = faster)', 'rsa-service-addons' ),
						type: 'number',
						step: 1,
						value: addon.days,
						onChange: function ( v ) {
							update( index, 'days', v );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( c.Button, {
						variant: 'link',
						isDestructive: true,
						onClick: function () {
							remove( index );
						},
						/* translators: %s: add-on label. */
						'aria-label': sprintf( __( 'Remove add-on %s', 'rsa-service-addons' ), addon.label ),
					}, __( 'Remove', 'rsa-service-addons' ) )
				);
			} ),
			el(
				c.Flex,
				{ justify: 'flex-start' },
				el( c.Button, { variant: 'secondary', onClick: add }, __( 'Add add-on', 'rsa-service-addons' ) ),
				isCustom && el( c.Button, { variant: 'tertiary', onClick: props.onReset }, __( 'Reset to defaults', 'rsa-service-addons' ) )
			)
		);
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var isCustom = Array.isArray( attributes.addons );
		var addons = isCustom ? attributes.addons : defaultAddons;
		var blockProps = be.useBlockProps();

		return el(
			Fragment,
			null,
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Settings', 'rsa-service-addons' ) },
					el( c.TextControl, {
						label: __( 'Heading', 'rsa-service-addons' ),
						value: attributes.heading,
						onChange: function ( v ) {
							setAttributes( { heading: v } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( c.RangeControl, {
						label: __( 'Number of services', 'rsa-service-addons' ),
						help: __( 'Most recently updated services are shown first.', 'rsa-service-addons' ),
						min: 1,
						max: 12,
						value: attributes.count,
						onChange: function ( v ) {
							setAttributes( { count: v || 3 } );
						},
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} ),
					el( c.ToggleControl, {
						label: __( 'Show delivery estimate', 'rsa-service-addons' ),
						checked: !! attributes.showDelivery,
						onChange: function ( v ) {
							setAttributes( { showDelivery: v } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					settings && settings.postTypeUrl && el(
						c.ExternalLink,
						{ href: settings.postTypeUrl },
						__( 'Manage services', 'rsa-service-addons' )
					)
				),
				el( AddonsPanel, {
					addons: addons,
					isCustom: isCustom,
					onChange: function ( next ) {
						setAttributes( { addons: next } );
					},
					onReset: function () {
						setAttributes( { addons: undefined } );
					},
				} )
			),
			el(
				'div',
				blockProps,
				el(
					c.Disabled,
					null,
					el( ServerSideRender, {
						block: 'rsa/services-calculator',
						attributes: attributes,
						skipBlockSupportAttributes: true,
					} )
				)
			)
		);
	}

	wp.blocks.registerBlockType( 'rsa/services-calculator', {
		edit: Edit,
		save: function () {
			return null; // Dynamic block: rendered in PHP.
		},
	} );
} )( window.wp, window.rsaServiceAddons );
