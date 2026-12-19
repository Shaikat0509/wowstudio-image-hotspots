/**
 * WOWStudio Image Hotspots — editor canvas helpers (loaded only in the Elementor preview iframe).
 *
 * - Drag a pin to move its hotspot. The position is saved with `document/elements/settings`,
 *   the same command the atomic panel uses, so it gets undo/redo and dirty-state for free.
 * - Double-click the image to add a hotspot at that point.
 * - On the mobile preview, a hotspot with "Different position on phones" turned on saves to its
 *   phone position instead.
 */
( function () {
	'use strict';

	const editorWindow = window.parent;
	const DRAG_THRESHOLD = 4;
	const round = ( n ) => Math.round( Math.min( 100, Math.max( 0, n ) ) * 10 ) / 10;
	const num = ( value ) => ( { $$type: 'number', value } );

	const api = () => ( {
		elementor: editorWindow.elementor,
		$e: editorWindow.$e,
	} );

	const getContainer = ( id ) => {
		try {
			return api().elementor?.getContainer?.( id ) || null;
		} catch ( e ) {
			return null;
		}
	};

	const settingValue = ( container, key ) => {
		const raw = container?.settings?.get?.( key );
		return raw && typeof raw === 'object' && 'value' in raw ? raw.value : raw;
	};

	const isMobilePreview = () => {
		try {
			return api().elementor?.channels?.deviceMode?.request( 'currentMode' ) === 'mobile';
		} catch ( e ) {
			return false;
		}
	};

	const percentFrom = ( root, event ) => {
		const image = root.querySelector( '.wow-hs__image' ) || root;
		const rect = image.getBoundingClientRect();

		return {
			x: round( ( ( event.clientX - rect.left ) / rect.width ) * 100 ),
			y: round( ( ( event.clientY - rect.top ) / rect.height ) * 100 ),
		};
	};

	const save = ( container, position ) => {
		const useMobile = isMobilePreview() && settingValue( container, 'mobile_custom' ) === true;
		const settings = useMobile
			? { x_mobile: num( position.x ), y_mobile: num( position.y ) }
			: { x: num( position.x ), y: num( position.y ) };

		api().$e?.run( 'document/elements/settings', { container, settings } );
	};

	/* ---------- Drag to move ---------- */

	let drag = null;

	document.addEventListener(
		'pointerdown',
		( event ) => {
			if ( event.button !== 0 ) {
				return;
			}

			const pin = event.target.closest?.( '.wow-hs-pin' );
			const item = pin?.closest( '.wow-hs-item' );
			const root = item?.closest( '.wow-hs' );

			if ( ! pin || ! item || ! root ) {
				return;
			}

			drag = { pin, item, root, startX: event.clientX, startY: event.clientY, moved: false, pointerId: event.pointerId };
		},
		true
	);

	document.addEventListener(
		'pointermove',
		( event ) => {
			if ( ! drag || event.pointerId !== drag.pointerId ) {
				return;
			}

			if ( ! drag.moved ) {
				const distance = Math.hypot( event.clientX - drag.startX, event.clientY - drag.startY );

				if ( distance < DRAG_THRESHOLD ) {
					return;
				}

				drag.moved = true;
				drag.root.classList.add( 'wow-hs--dragging' );
				drag.item.classList.add( 'wow-hs-item--dragging' );

				try {
					drag.pin.setPointerCapture( event.pointerId );
				} catch ( e ) {}
			}

			event.preventDefault();

			const position = percentFrom( drag.root, event );
			const mobile = isMobilePreview() && drag.item.style.getPropertyValue( '--wow-xm' ) !== '';

			drag.position = position;
			drag.item.style.setProperty( mobile ? '--wow-xm' : '--wow-x', `${ position.x }%` );
			drag.item.style.setProperty( mobile ? '--wow-ym' : '--wow-y', `${ position.y }%` );
			drag.pin.setAttribute( 'data-wow-coords', `${ Math.round( position.x ) }%, ${ Math.round( position.y ) }%` );
		},
		true
	);

	const endDrag = ( event ) => {
		if ( ! drag || ( event && event.pointerId !== drag.pointerId ) ) {
			return;
		}

		const { moved, item, root, pin, position } = drag;
		drag = null;

		root.classList.remove( 'wow-hs--dragging' );
		item.classList.remove( 'wow-hs-item--dragging' );
		pin.removeAttribute( 'data-wow-coords' );

		if ( ! moved || ! position ) {
			return;
		}

		// Swallow the click that follows a drag so it doesn't count as a pin click.
		document.addEventListener(
			'click',
			( clickEvent ) => {
				clickEvent.stopPropagation();
				clickEvent.preventDefault();
			},
			{ capture: true, once: true }
		);

		const container = getContainer( item.dataset.id );

		if ( container ) {
			save( container, position );
		}
	};

	document.addEventListener( 'pointerup', endDrag, true );
	document.addEventListener( 'pointercancel', endDrag, true );

	/* ---------- Double-click the image to add a hotspot ---------- */

	document.addEventListener(
		'dblclick',
		( event ) => {
			const image = event.target.closest?.( '.wow-hs__image' );
			const root = image?.closest( '.wow-hs' );

			if ( ! root ) {
				return;
			}

			event.preventDefault();
			event.stopPropagation();

			const rootContainer = getContainer( root.dataset.id );
			const { $e } = api();

			if ( ! rootContainer || ! $e ) {
				return;
			}

			const position = percentFrom( root, event );
			const existing = rootContainer.children || [];
			const template = existing[ existing.length - 1 ];

			if ( template ) {
				// Duplicating keeps the pin and card structure (and any styling) of the last hotspot.
				$e.run( 'document/elements/duplicate', { container: template } );
			} else {
				$e.run( 'document/elements/create', {
					container: rootContainer,
					model: { elType: 'wow-hotspot' },
				} );
			}

			const children = rootContainer.children || [];
			const created = children[ children.length - 1 ];

			if ( created && created !== template ) {
				$e.run( 'document/elements/settings', {
					container: created,
					settings: { x: num( position.x ), y: num( position.y ), open_default: { $$type: 'boolean', value: false } },
				} );

				try {
					$e.run( 'document/elements/select', { container: created } );
				} catch ( e ) {}
			}
		},
		true
	);
} )();
