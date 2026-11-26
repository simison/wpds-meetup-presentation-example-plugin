import { resolveSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import { notFound } from '@wordpress/route';
import { __, sprintf } from '@wordpress/i18n';
import { POST_TYPE } from '../../src/constants';
import { getMovieTitle, type MovieRouteContext } from '../../src/movie-route';

/**
 * `/movies/$movieId/edit`: the block editor inside WP Boot. A canvas that is
 * not a preview takes over the whole screen; the editor's back button returns
 * to the previous route.
 */
export const route = {
	beforeLoad: async ( { params }: MovieRouteContext ) => {
		const movie = await resolveSelect( coreStore ).getEntityRecord(
			'postType',
			POST_TYPE,
			params.movieId
		);
		if ( ! movie ) {
			throw notFound();
		}
	},
	canvas: async ( { params }: MovieRouteContext ) => ( {
		postType: POST_TYPE,
		postId: params.movieId,
		isPreview: false,
	} ),
	title: async ( { params }: MovieRouteContext ) =>
		sprintf(
			/* translators: %s: movie title. */
			__( 'Edit: %s', 'movies-demo' ),
			await getMovieTitle( params.movieId )
		),
};
