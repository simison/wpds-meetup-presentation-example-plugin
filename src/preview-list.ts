import type { View } from '@wordpress/dataviews';

// The only layout offered while a movie is previewed.
const LIST_LAYOUTS = { list: {} };

type Options = {
	view: View;
	setView: ( view: View ) => void;
	defaultLayouts: Record< string, unknown >;
	movieId?: string;
	openMovie: ( id: string ) => void;
};

/**
 * DataViews props of a movie list, which narrows to a column beside the
 * preview canvas while a movie is open (`/watched/$movieId`,
 * `/watchlist/$movieId`). There it switches to the list layout, with the
 * previewed movie selected, and selecting another movie previews it.
 *
 * The layout the user picked is kept, and comes back when the preview closes.
 *
 * @param options                Options.
 * @param options.view           The view, in whatever layout the user picked.
 * @param options.setView        Updates the view.
 * @param options.defaultLayouts Layouts offered when no movie is previewed.
 * @param options.movieId        The previewed movie, if any.
 * @param options.openMovie      Opens a movie in the preview canvas.
 * @return Props to spread on DataViews.
 */
export function getListProps( {
	view,
	setView,
	defaultLayouts,
	movieId,
	openMovie,
}: Options ) {
	if ( ! movieId ) {
		return {
			view,
			onChangeView: setView,
			defaultLayouts,
			isItemClickable: () => true,
			onClickItem: ( item: { id: number } ) =>
				openMovie( String( item.id ) ),
		};
	}

	return {
		view: { ...view, type: 'list', layout: undefined } as View,
		// Keep the picked layout under the list one.
		onChangeView: ( next: View ) =>
			setView( {
				...next,
				type: view.type,
				layout: view.layout,
			} as View ),
		defaultLayouts: LIST_LAYOUTS,
		selection: [ movieId ],
		onChangeSelection: ( ids: string[] ) => {
			if ( ids[ 0 ] && ids[ 0 ] !== movieId ) {
				openMovie( ids[ 0 ] );
			}
		},
	};
}
