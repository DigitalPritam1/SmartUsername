/* SmartUsername: show the "Change username" link next to the Username field. Without JavaScript it stays in its own section. */
( function () {
	'use strict';

	var link = document.getElementById( 'smartusername-profile-link' );
	var field = document.getElementById( 'user_login' );
	if ( ! link || ! field || ! field.parentNode ) {
		return;
	}

	var holder = document.createElement( 'p' );
	holder.className = 'smartusername-profile-inline';
	holder.appendChild( link );
	field.parentNode.appendChild( holder );

	var heading = document.getElementById( 'smartusername-profile-section' );
	var table = document.getElementById( 'smartusername-profile-table' );
	if ( heading ) {
		heading.hidden = true;
	}
	if ( table ) {
		table.hidden = true;
	}
}() );
