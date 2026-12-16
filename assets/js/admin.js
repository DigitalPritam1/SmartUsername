/* SmartUsername admin screen. Everything here is an enhancement; the form works without it. */
( function () {
	'use strict';

	var settings = window.smartusernameAdmin;
	var form = document.querySelector( '.smartusername-form' );
	if ( ! settings || ! form ) {
		return;
	}

	var userSelect = document.getElementById( 'smartusername_user_id' );
	var field = document.getElementById( 'smartusername_new_username' );
	var status = document.getElementById( 'smartusername-status' );
	var currentLogin = document.getElementById( 'smartusername-current-login' );
	var currentSlug = document.getElementById( 'smartusername-current-slug' );
	var slugPreview = document.getElementById( 'smartusername-slug-preview' );
	var selfOnly = form.querySelector( '.smartusername-self-only' );
	var othersOnly = form.querySelector( '.smartusername-others-only' );
	var confirmBox = document.getElementById( 'smartusername_confirm_logout' );
	var trapBox = document.getElementById( 'smartusername_keep_trap' );
	var lastUser = userSelect ? userSelect.value : '';
	var allowed = /^[A-Za-z0-9 _.\-@]*$/;
	var timer = null;
	var request = 0;

	function setStatus( text, state ) {
		status.textContent = text;
		status.classList.toggle( 'is-valid', 'valid' === state );
		status.classList.toggle( 'is-invalid', 'invalid' === state );
		field.setAttribute( 'aria-invalid', 'invalid' === state ? 'true' : 'false' );
	}

	function counterText() {
		return settings.counter
			.replace( '%1$d', field.value.length )
			.replace( '%2$d', settings.maxLength );
	}

	function toggleSelf( isSelf ) {
		if ( othersOnly ) {
			othersOnly.hidden = isSelf;
		}
		selfOnly.hidden = ! isSelf;
		confirmBox.required = isSelf;
		if ( ! isSelf ) {
			confirmBox.checked = false;
		}
	}

	function check() {
		var id = ++request;
		var body = new URLSearchParams();
		body.append( 'action', 'smartusername_check' );
		body.append( 'nonce', settings.nonce );
		body.append( 'user_id', userSelect.value );
		body.append( 'username', field.value );

		if ( field.value.trim() ) {
			setStatus( settings.checking, '' );
		}

		window.fetch( settings.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		} )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( id !== request ) {
					return;
				}
				if ( ! json || ! json.success ) {
					setStatus( json && json.data && json.data.message ? json.data.message : settings.checkFailed, 'invalid' );
					return;
				}
				var data = json.data;
				if ( currentLogin ) {
					currentLogin.textContent = data.currentLogin;
				}
				if ( currentSlug ) {
					currentSlug.textContent = data.currentSlug;
				}
				toggleSelf( data.isSelf );
				if ( trapBox && userSelect.value !== lastUser ) {
					trapBox.checked = !! data.isRisky;
					lastUser = userSelect.value;
				}
				if ( slugPreview ) {
					slugPreview.textContent = data.valid && data.slug ? ' ' + data.slug : '';
				}

				if ( ! field.value.trim() ) {
					setStatus( '', '' );
				} else {
					setStatus( data.message + ( data.valid ? ' ' + counterText() : '' ), data.valid ? 'valid' : 'invalid' );
				}
			} )
			.catch( function () {
				if ( id === request ) {
					setStatus( settings.checkFailed, '' );
				}
			} );
	}

	function onInput() {
		var value = field.value;
		window.clearTimeout( timer );

		if ( ! allowed.test( value ) || value.length > settings.maxLength ) {
			// Ask the server for the exact message, without waiting.
			check();
			return;
		}
		if ( ! value.trim() ) {
			setStatus( '', '' );
			if ( slugPreview ) {
				slugPreview.textContent = '';
			}
			return;
		}
		setStatus( counterText(), '' );
		timer = window.setTimeout( check, 400 );
	}

	toggleSelf( '1' === selfOnly.getAttribute( 'data-self' ) );
	field.addEventListener( 'input', onInput );
	if ( 'SELECT' === userSelect.tagName ) {
		userSelect.addEventListener( 'change', check );
	}
	if ( field.value ) {
		check();
	}

	form.addEventListener( 'submit', function ( event ) {
		if ( ! selfOnly.hidden && ! confirmBox.checked ) {
			event.preventDefault();
			if ( confirmBox.reportValidity ) {
				confirmBox.reportValidity();
			}
			confirmBox.focus();
			return;
		}
		busy( form.querySelector( '[type="submit"]' ), settings.renaming );
	} );

	// Spinner and label on other forms on this screen.
	document.querySelectorAll( '.smartusername-wrap form' ).forEach( function ( f ) {
		if ( f === form || f.classList.contains( 'smartusername-clear-log' ) ) {
			return;
		}
		f.addEventListener( 'submit', function () {
			busy( f.querySelector( '[type="submit"]' ), settings.working );
		} );
	} );

	var clearForm = document.querySelector( '.smartusername-clear-log' );
	if ( clearForm ) {
		clearForm.addEventListener( 'submit', function ( event ) {
			if ( ! window.confirm( settings.confirmClear ) ) {
				event.preventDefault();
			}
		} );
	}

	function busy( btn, label ) {
		if ( ! btn ) {
			return;
		}
		btn.classList.add( 'smartusername-busy' );
		btn.setAttribute( 'aria-busy', 'true' );
		if ( 'INPUT' === btn.tagName ) {
			btn.value = label;
		} else {
			btn.textContent = label;
		}
		setTimeout( function () {
			btn.disabled = true;
		}, 0 );
	}
}() );
