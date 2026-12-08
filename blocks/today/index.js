/**
 * Editor side of candela-parohiei-schedule/today. Plain ES5 with WordPress globals: no build step needed.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'candela-parohiei-schedule/today', {
		edit: function ( props ) {
			var a = props.attributes;
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Settings', 'candela-parohiei-schedule' ) },
						el( wp.components.ToggleControl, {
							label: __( 'Show the fast', 'candela-parohiei-schedule' ),
							checked: !! a.showFast,
							onChange: function ( v ) {
								props.setAttributes( { showFast: v } );
							},
						} ),
						el( wp.components.ToggleControl, {
							label: __( 'Show the next service', 'candela-parohiei-schedule' ),
							checked: !! a.showNext,
							onChange: function ( v ) {
								props.setAttributes( { showNext: v } );
							},
						} )
					)
				),
				el( wp.serverSideRender, {
					block: 'candela-parohiei-schedule/today',
					attributes: a,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
