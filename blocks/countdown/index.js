/**
 * Editor side of candela-parohiei-schedule/countdown. Plain ES5 with WordPress globals: no build step needed.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'candela-parohiei-schedule/countdown', {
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
						el( wp.components.SelectControl, {
							label: __( 'Count down to', 'candela-parohiei-schedule' ),
							value: a.target,
							options: [
								{ label: __( 'The next feast', 'candela-parohiei-schedule' ), value: 'feast' },
								{ label: __( 'The next great feast', 'candela-parohiei-schedule' ), value: 'great' },
								{ label: __( 'Pascha', 'candela-parohiei-schedule' ), value: 'pascha' },
								{ label: __( 'The patron feast', 'candela-parohiei-schedule' ), value: 'patron' },
							],
							onChange: function ( v ) {
								props.setAttributes( { target: v } );
							},
						} ),
						el( wp.components.TextControl, {
							label: __( 'Link (optional)', 'candela-parohiei-schedule' ),
							type: 'url',
							value: a.url,
							onChange: function ( v ) {
								props.setAttributes( { url: v } );
							},
						} )
					)
				),
				el( wp.serverSideRender, {
					block: 'candela-parohiei-schedule/countdown',
					attributes: a,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
