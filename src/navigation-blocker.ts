import { useEffect, useState } from '@wordpress/element';

type HistoryBlocker = {
	blockerFn: () => Promise< boolean >;
	enableBeforeUnload: boolean;
};

type RouterHistory = {
	block: ( blocker: HistoryBlocker ) => () => void;
};

export type NavigationBlocker =
	| { status: 'idle' }
	| { status: 'blocked'; proceed: () => void; reset: () => void };

const IDLE: NavigationBlocker = { status: 'idle' };

/**
 * The history of the WP Boot router.
 *
 * `@wordpress/route` keeps TanStack Router's `useBlocker` in its private APIs,
 * which only core packages can unlock. TanStack Router puts the router on
 * `window.__TSR_ROUTER__`, and its history's `block()` is what `useBlocker`
 * uses, so this reads it from there.
 */
function getRouterHistory(): RouterHistory | undefined {
	const router = (
		window as { __TSR_ROUTER__?: { history?: RouterHistory } }
	 ).__TSR_ROUTER__;
	return typeof router?.history?.block === 'function'
		? router.history
		: undefined;
}

/**
 * Holds navigation inside the app while `shouldBlock` is true, like
 * TanStack Router's `useBlocker` with `withResolver`. A held navigation
 * reports `blocked`: `proceed()` continues it and `reset()` cancels it.
 * Leaving the app (reloading, closing the tab, following a link out) shows
 * the browser's own `beforeunload` warning.
 *
 * @param shouldBlock Whether navigating away would lose something.
 */
export function useNavigationBlocker( shouldBlock: boolean ) {
	const [ blocker, setBlocker ] = useState< NavigationBlocker >( IDLE );

	useEffect( () => {
		if ( ! shouldBlock ) {
			return;
		}

		const history = getRouterHistory();
		if ( ! history ) {
			const warn = ( event: BeforeUnloadEvent ) => {
				event.preventDefault();
			};
			window.addEventListener( 'beforeunload', warn );
			return () => window.removeEventListener( 'beforeunload', warn );
		}

		// Resolving with `true` cancels the navigation, `false` lets it go.
		return history.block( {
			enableBeforeUnload: true,
			blockerFn: () =>
				new Promise< boolean >( ( resolve ) => {
					const settle = ( shouldCancel: boolean ) => {
						setBlocker( IDLE );
						resolve( shouldCancel );
					};
					setBlocker( {
						status: 'blocked',
						proceed: () => settle( false ),
						reset: () => settle( true ),
					} );
				} ),
		} );
	}, [ shouldBlock ] );

	return blocker;
}
