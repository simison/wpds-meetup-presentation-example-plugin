import { resolveSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { __ } from '@wordpress/i18n';
import { POST_TYPE } from './constants';

export type MovieRouteContext = { params: { movieId: string } };

/**
 * The title of a movie, for route titles.
 *
 * @param movieId Movie ID.
 */
export async function getMovieTitle( movieId: string ) {
	const movie: any = await resolveSelect( coreStore ).getEntityRecord(
		'postType',
		POST_TYPE,
		movieId
	);
	return movie?.title?.raw || __( 'Movie', 'movies-demo' );
}

/**
 * Route config of a list with a movie previewed next to it: WP Boot renders
 * the movie in a read-only editor canvas. Clicking it opens the editor (see
 * registerEntityLinks in packages/init).
 *
 * @param preload Route loader of the list.
 */
export function previewRoute( preload: () => unknown ) {
	return {
		loader: preload,
		canvas: async ( { params }: MovieRouteContext ) => ( {
			postType: POST_TYPE,
			postId: params.movieId,
			isPreview: true,
		} ),
		title: ( { params }: MovieRouteContext ) =>
			getMovieTitle( params.movieId ),
	};
}
