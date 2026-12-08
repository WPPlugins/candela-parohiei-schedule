/**
 * Editor side of candela-parohiei-schedule/schedule. Plain ES5 with WordPress globals: no build step needed.
 */
( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'candela-parohiei-schedule/schedule', {
		edit: function ( props ) {
			var a = props.attributes;
			var controls = [
				el( wp.components.SelectControl, {
					key: 'view',
					label: __( 'View', 'candela-parohiei-schedule' ),
					value: a.view,
					options: [
						{ label: __( 'Next days (cards)', 'candela-parohiei-schedule' ), value: 'days' },
						{ label: __( 'Next days (list by day)', 'candela-parohiei-schedule' ), value: 'days-list' },
						{ label: __( 'Month calendar', 'candela-parohiei-schedule' ), value: 'month' },
						{ label: __( 'Printable list', 'candela-parohiei-schedule' ), value: 'list' },
						{ label: __( 'Next service (one line)', 'candela-parohiei-schedule' ), value: 'next' },
						{ label: __( 'Usual week (summary)', 'candela-parohiei-schedule' ), value: 'week' },
					],
					onChange: function ( v ) {
						props.setAttributes( { view: v } );
					},
				} ),
			];
			if ( 'days' === a.view || 'days-list' === a.view || 'list' === a.view ) {
				controls.push(
					el( wp.components.RangeControl, {
						key: 'days',
						label: __( 'Days shown', 'candela-parohiei-schedule' ),
						min: 1,
						max: 62,
						value: a.days,
						onChange: function ( v ) {
							props.setAttributes( { days: v } );
						},
					} )
				);
			}
			if ( 'days-list' === a.view ) {
				controls.push(
					el( wp.components.ToggleControl, {
						key: 'patron',
						label: __( 'Up to the patron feast (7 to 14 days)', 'candela-parohiei-schedule' ),
						checked: !! a.untilPatron,
						onChange: function ( v ) {
							props.setAttributes( { untilPatron: v } );
						},
					} )
				);
			}
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el( wp.components.PanelBody, { title: __( 'Settings', 'candela-parohiei-schedule' ) }, controls )
				),
				el( wp.serverSideRender, {
					block: 'candela-parohiei-schedule/schedule',
					attributes: a,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
