/**
 * WOWStudio Image Hotspots — behaviour for the `wow-hotspots` atomic element.
 *
 * Registered through Elementor's atomic front-end handlers (window.registerElementorElement), so it
 * runs on the live site and inside the editor canvas, and re-runs whenever the element re-renders.
 */
( function () {
	'use strict';

	const TYPE = 'wow-hotspots';
	const CHILD_TYPES = [ 'wow-hotspot', 'wow-hotspot-pin', 'wow-hotspot-card' ];
	const SELECTED = 'e--selected';
	const MOBILE = window.matchMedia( '(max-width: 767px)' );
	const i18n = Object.assign(
		{ close: 'Close', next: 'Next', back: 'Back', done: 'Done', step: 'Step %1$s of %2$s', pin: 'Hotspot %s' },
		window.wowHotspotsI18n || {}
	);

	const format = ( text, ...args ) =>
		args.reduce( ( out, value, i ) => out.replace( `%${ i + 1 }$s`, value ).replace( '%s', value ), text );

	const isEditor = () => document.body.classList.contains( 'elementor-editor-active' );

	function hotspots( root ) {
		return Array.from( root.querySelectorAll( '.wow-hs-item' ) ).filter(
			( item ) => item.closest( '.wow-hs' ) === root
		);
	}

	const parts = ( item ) => ( {
		pin: item.querySelector( ':scope > .wow-hs-pin' ) || item.querySelector( '.wow-hs-pin' ),
		card: item.querySelector( ':scope > .wow-hs-card' ) || item.querySelector( '.wow-hs-card' ),
	} );

	/**
	 * Accessible wiring: ids, aria-controls, names, tour labels.
	 */
	function wire( root ) {
		const items = hotspots( root );

		items.forEach( ( item, index ) => {
			const { pin, card } = parts( item );

			if ( ! pin || ! card ) {
				return;
			}

			const key = item.dataset.id || `${ root.dataset.id || 'hs' }-${ index }`;
			card.id = card.id || `wow-hs-card-${ key }`;
			pin.setAttribute( 'aria-controls', card.id );
			pin.setAttribute( 'aria-expanded', item.classList.contains( 'is-open' ) ? 'true' : 'false' );

			const heading = card.querySelector( 'h1, h2, h3, h4, h5, h6' );
			const visibleText = pin.querySelector( '.wow-hs-pin__text' )?.textContent.trim();
			const name =
				item.dataset.label ||
				heading?.textContent.trim() ||
				visibleText ||
				format( i18n.pin, String( index + 1 ) );

			pin.setAttribute( 'aria-label', name );
			card.setAttribute( 'aria-label', name );

			const close = card.querySelector( '[data-wow-close]' );
			close?.setAttribute( 'aria-label', i18n.close );

			const step = card.querySelector( '[data-wow-step]' );
			const prev = card.querySelector( '[data-wow-prev]' );
			const next = card.querySelector( '[data-wow-next]' );

			if ( step ) {
				step.textContent = format( i18n.step, String( index + 1 ), String( items.length ) );
			}

			if ( prev ) {
				prev.textContent = i18n.back;
				prev.hidden = index === 0;
			}

			if ( next ) {
				next.textContent = index === items.length - 1 ? i18n.done : i18n.next;
			}
		} );

		return items;
	}

	/**
	 * Pick the side with the most room ("auto"), then nudge the card so it stays inside the image
	 * and the viewport.
	 */
	function place( root, item ) {
		const { card } = parts( item );

		if ( ! card ) {
			return;
		}

		if ( MOBILE.matches && root.dataset.mobile === 'sheet' && ! isEditor() ) {
			item.dataset.placement = 'sheet';
			card.style.setProperty( '--wow-shift', '0px' );
			return;
		}

		const side = item.dataset.side || 'auto';
		const bounds = root.getBoundingClientRect();
		const point = item.getBoundingClientRect();
		const width = card.offsetWidth;
		const height = card.offsetHeight;
		const gap = 30;
		let placement = side;

		if ( side === 'auto' ) {
			const room = {
				top: point.top - Math.max( bounds.top, 0 ),
				bottom: Math.min( bounds.bottom, window.innerHeight ) - point.top,
				left: point.left - bounds.left,
				right: bounds.right - point.left,
			};

			if ( room.top >= height + gap ) {
				placement = 'top';
			} else if ( room.bottom >= height + gap ) {
				placement = 'bottom';
			} else if ( room.right >= width + gap ) {
				placement = 'right';
			} else if ( room.left >= width + gap ) {
				placement = 'left';
			} else {
				placement = room.top > room.bottom ? 'top' : 'bottom';
			}
		}

		item.dataset.placement = placement;

		let shift = 0;
		const pad = 8;

		if ( placement === 'top' || placement === 'bottom' ) {
			const minLeft = Math.max( bounds.left, 0 ) + pad;
			const maxRight = Math.min( bounds.right, document.documentElement.clientWidth ) - pad;
			const left = point.left - width / 2;
			const right = point.left + width / 2;

			if ( left < minLeft ) {
				shift = minLeft - left;
			} else if ( right > maxRight ) {
				shift = maxRight - right;
			}
		} else {
			const minTop = Math.max( bounds.top, 0 ) + pad;
			const maxBottom = Math.min( bounds.bottom, window.innerHeight ) - pad;
			const top = point.top - height / 2;
			const bottom = point.top + height / 2;

			if ( top < minTop ) {
				shift = minTop - top;
			} else if ( bottom > maxBottom ) {
				shift = maxBottom - bottom;
			}
		}

		card.style.setProperty( '--wow-shift', `${ Math.round( shift ) }px` );
	}

	function setOpen( item, open ) {
		const { pin } = parts( item );
		item.classList.toggle( 'is-open', open );
		pin?.classList.toggle( SELECTED, open );
		pin?.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	function init( root, signal ) {
		const settings = ( () => {
			try {
				return JSON.parse( root.getAttribute( 'data-e-settings' ) || '{}' );
			} catch ( e ) {
				return {};
			}
		} )();

		const hover = ( settings.trigger || root.dataset.trigger ) === 'hover';
		const inEditor = isEditor();
		let items = wire( root );
		let hoverTimer = 0;

		const openItem = ( item, { focusCard = false } = {} ) => {
			items.forEach( ( other ) => other !== item && setOpen( other, false ) );
			setOpen( item, true );
			place( root, item );

			if ( focusCard ) {
				parts( item ).card?.focus( { preventScroll: true } );
			}
		};

		const closeItem = ( item, { returnFocus = false } = {} ) => {
			setOpen( item, false );

			if ( returnFocus ) {
				parts( item ).pin?.focus();
			}
		};

		const closeAll = () => items.forEach( ( item ) => setOpen( item, false ) );
		const openOne = () => items.find( ( item ) => item.classList.contains( 'is-open' ) );

		root.addEventListener(
			'click',
			( event ) => {
				const target = event.target;
				const pin = target.closest( '.wow-hs-pin' );
				const item = target.closest( '.wow-hs-item' );

				if ( ! item || item.closest( '.wow-hs' ) !== root ) {
					return;
				}

				if ( target.closest( '[data-wow-close]' ) ) {
					closeItem( item, { returnFocus: true } );
					return;
				}

				const step = target.closest( '[data-wow-next], [data-wow-prev]' );

				if ( step ) {
					const index = items.indexOf( item );
					const nextIndex = index + ( step.hasAttribute( 'data-wow-next' ) ? 1 : -1 );

					if ( nextIndex >= items.length ) {
						closeItem( item, { returnFocus: true } );
					} else if ( nextIndex >= 0 ) {
						openItem( items[ nextIndex ], { focusCard: true } );
					}
					return;
				}

				if ( pin && ! inEditor ) {
					if ( item.classList.contains( 'is-open' ) && ! hover ) {
						closeItem( item );
					} else {
						// Keyboard activation (detail === 0) moves focus into the card.
						openItem( item, { focusCard: event.detail === 0 } );
					}
				}
			},
			{ signal }
		);

		if ( hover && ! inEditor ) {
			root.addEventListener(
				'pointerover',
				( event ) => {
					if ( event.pointerType !== 'mouse' ) {
						return;
					}

					const item = event.target.closest( '.wow-hs-item' );

					if ( item && item.closest( '.wow-hs' ) === root ) {
						clearTimeout( hoverTimer );

						if ( ! item.classList.contains( 'is-open' ) ) {
							openItem( item );
						}
					}
				},
				{ signal }
			);

			root.addEventListener(
				'pointerout',
				( event ) => {
					if ( event.pointerType !== 'mouse' ) {
						return;
					}

					const from = event.target.closest( '.wow-hs-item' );
					const to = event.relatedTarget?.closest?.( '.wow-hs-item' );

					if ( from && from !== to ) {
						clearTimeout( hoverTimer );
						hoverTimer = setTimeout( () => {
							if ( ! from.contains( document.activeElement ) ) {
								closeItem( from );
							}
						}, 180 );
					}
				},
				{ signal }
			);
		}

		root.addEventListener(
			'keydown',
			( event ) => {
				if ( event.key !== 'Escape' ) {
					return;
				}

				const item = openOne();

				if ( item ) {
					event.stopPropagation();
					closeItem( item, { returnFocus: true } );
				}
			},
			{ signal }
		);

		if ( ! inEditor ) {
			document.addEventListener(
				'pointerdown',
				( event ) => {
					const item = openOne();

					if ( item && ! item.contains( event.target ) && ! event.target.closest?.( '.wow-hs-pin' ) ) {
						closeItem( item );
					}
				},
				{ signal }
			);

			const initial = items.find( ( item ) => item.hasAttribute( 'data-open-default' ) );

			if ( initial ) {
				openItem( initial );
			}
		}

		const reposition = () => {
			if ( inEditor ) {
				// In the editor, cards open when their hotspot is selected, so place every one.
				items.forEach( ( item ) => place( root, item ) );
				return;
			}

			const item = openOne();

			if ( item ) {
				place( root, item );
			}
		};

		window.addEventListener( 'resize', reposition, { signal, passive: true } );
		window.addEventListener( 'scroll', reposition, { signal, passive: true } );

		if ( inEditor ) {
			requestAnimationFrame( reposition );
		}

		return {
			refresh() {
				items = wire( root );
				reposition();
			},
		};
	}

	const registry = window.registerElementorElement;

	if ( typeof registry === 'function' ) {
		registry( {
			elementType: TYPE,
			id: 'wowstudio-hotspots',
			callback: ( { element, signal, listenToChildren } ) => {
				const api = init( element, signal );
				let frame = 0;

				// Child pins/cards re-render on their own in the editor: rewire and re-place.
				listenToChildren?.( CHILD_TYPES ).render( () => {
					cancelAnimationFrame( frame );
					frame = requestAnimationFrame( () => api.refresh() );
				} );
			},
		} );
	} else {
		// Fallback for environments without the atomic handlers registry.
		const boot = () =>
			document.querySelectorAll( '[data-e-type="' + TYPE + '"]' ).forEach( ( el ) => init( el, new AbortController().signal ) );

		if ( document.readyState === 'loading' ) {
			document.addEventListener( 'DOMContentLoaded', boot );
		} else {
			boot();
		}
	}
} )();
