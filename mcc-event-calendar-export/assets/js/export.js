/**
 * MCC Event Calendar Export — dropdown interaction.
 *
 * Vanilla JS, no dependencies. Handles opening/closing the dropdown menu
 * and closes it when the user clicks outside or presses Escape.
 */
( function () {
	'use strict';

	/**
	 * Closes a specific dropdown by ID or all dropdowns when no ID is given.
	 *
	 * @param {string|null} exceptId - Keep this dropdown open.
	 */
	function closeDropdowns( exceptId ) {
		document.querySelectorAll( '.mccec-export-toggle[aria-expanded="true"]' ).forEach( function ( toggle ) {
			var menu = document.getElementById( toggle.getAttribute( 'aria-controls' ) );
			if ( menu && menu.id !== exceptId ) {
				toggle.setAttribute( 'aria-expanded', 'false' );
				menu.hidden = true;
			}
		} );
	}

	/**
	 * Toggles a single dropdown's open/closed state.
	 *
	 * @param {HTMLElement} toggle - The toggle button element.
	 */
	function toggleDropdown( toggle ) {
		var menuId   = toggle.getAttribute( 'aria-controls' );
		var menu     = document.getElementById( menuId );
		var expanded = toggle.getAttribute( 'aria-expanded' ) === 'true';

		if ( expanded ) {
			toggle.setAttribute( 'aria-expanded', 'false' );
			menu.hidden = true;
		} else {
			closeDropdowns( menuId );
			toggle.setAttribute( 'aria-expanded', 'true' );
			menu.hidden = false;

			// Focus first menu item for keyboard accessibility.
			var firstItem = menu.querySelector( '[role="menuitem"]' );
			if ( firstItem ) {
				firstItem.focus();
			}
		}
	}

	/**
	 * Handles keyboard navigation within an open dropdown menu.
	 *
	 * @param {KeyboardEvent} e
	 * @param {HTMLElement}   menu
	 */
	function handleMenuKeydown( e, menu ) {
		var items   = Array.from( menu.querySelectorAll( '[role="menuitem"]' ) );
		var focused = document.activeElement;
		var idx     = items.indexOf( focused );

		switch ( e.key ) {
			case 'ArrowDown':
				e.preventDefault();
				if ( idx < items.length - 1 ) {
					items[ idx + 1 ].focus();
				}
				break;

			case 'ArrowUp':
				e.preventDefault();
				if ( idx > 0 ) {
					items[ idx - 1 ].focus();
				}
				break;

			case 'Escape':
			case 'Tab':
				var toggleId = menu.id;
				var toggle   = document.querySelector( '[aria-controls="' + toggleId + '"]' );
				closeDropdowns();
				if ( toggle ) {
					toggle.focus();
				}
				break;
		}
	}

	/**
	 * Bootstraps all mccec dropdowns on the page.
	 */
	function init() {
		// Toggle buttons.
		document.querySelectorAll( '.mccec-export-toggle' ).forEach( function ( toggle ) {
			toggle.addEventListener( 'click', function () {
				toggleDropdown( toggle );
			} );
		} );

		// Keyboard navigation inside menus.
		document.querySelectorAll( '.mccec-dropdown-menu' ).forEach( function ( menu ) {
			menu.addEventListener( 'keydown', function ( e ) {
				handleMenuKeydown( e, menu );
			} );
		} );

		// Close on outside click.
		document.addEventListener( 'click', function ( e ) {
			if ( ! e.target.closest( '.mccec-dropdown-wrap' ) ) {
				closeDropdowns();
			}
		} );

		// Close on Escape anywhere on the page.
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				closeDropdowns();
			}
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
