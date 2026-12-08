/**
 * «Print the schedule» button of the printable list. No dependencies.
 */
( function () {
	document.addEventListener( 'click', function ( e ) {
		var b = e.target && e.target.closest ? e.target.closest( '.pso-print-button' ) : null;
		if ( b ) {
			window.print();
		}
	} );
} )();
