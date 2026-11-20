/* Prop 65 Warning block: rendered on the server, previewed with ServerSideRender. */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	wp.blocks.registerBlockType( 'facilo-prop-65-hazard-notices/warning', {
		edit: function ( props ) {
			var a = props.attributes;
			var pid = a.productId || ( props.context && 'product' === props.context.postType ? props.context.postId : 0 );
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Warning', 'facilo-prop-65-hazard-notices' ) },
						el( c.TextControl, {
							label: __( 'Product ID (leave empty for the current product)', 'facilo-prop-65-hazard-notices' ),
							type: 'number',
							value: a.productId || '',
							onChange: function ( v ) { props.setAttributes( { productId: parseInt( v, 10 ) || 0 } ); }
						} ),
						el( c.SelectControl, {
							label: __( 'How it shows', 'facilo-prop-65-hazard-notices' ),
							value: a.display,
							options: [
								{ label: __( 'As set in Display settings', 'facilo-prop-65-hazard-notices' ), value: '' },
								{ label: __( 'Full warning', 'facilo-prop-65-hazard-notices' ), value: 'full' },
								{ label: __( 'WARNING link', 'facilo-prop-65-hazard-notices' ), value: 'link' }
							],
							onChange: function ( v ) { props.setAttributes( { display: v } ); }
						} )
					)
				),
				pid
					? el( wp.serverSideRender, { block: 'facilo-prop-65-hazard-notices/warning', attributes: { productId: pid, display: a.display } } )
					: el( 'p', { className: 'p65w-block-hint' }, __( 'Prop 65 Warning: shows the warning of the product on this page, if it has one.', 'facilo-prop-65-hazard-notices' ) )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
