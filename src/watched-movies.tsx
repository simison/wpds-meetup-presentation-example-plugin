import { useMemo, useState } from '@wordpress/element';
import { useEntityRecords } from '@wordpress/core-data';
import { __, sprintf } from '@wordpress/i18n';
import { useNavigate, useParams } from '@wordpress/route';
import { Page } from '@wordpress/admin-ui';
import { DataViews, filterSortAndPaginate } from '@wordpress/dataviews';
import type { View } from '@wordpress/dataviews';
import { Icon } from '@wordpress/ui';
import { movieIcon } from '@movies-demo/components';
import { DEFAULT_LAYOUTS, POST_TYPE, type Movie } from './constants';
import { useMoviesSettings } from './settings';
import { useWatchedFields } from './watched-fields';
import { useMovieActions } from './movie-actions';
import { getListProps } from './preview-list';
import { LoadingBar } from './loading-bar';

const BASE_PATH = '/watched';

// Everything the list needs; the editor fetches full records itself.
const QUERY = {
	list: 'watched',
	per_page: -1,
	_fields: 'id,title,excerpt,genres,cover,meta',
};

/**
 * Watched movies: a client-side SPA.
 *
 * All watched movies are fetched once over the REST API, then DataViews
 * filters, sorts, searches and paginates them in the browser with
 * filterSortAndPaginate(). Fields are defined in JS (./watched-fields).
 */
export function WatchedMovies() {
	const navigate = useNavigate();
	const { movieId } = useParams( { strict: false } ) as {
		movieId?: string;
	};
	const { settings } = useMoviesSettings();

	const { records: movies, isResolving } = useEntityRecords< Movie >(
		'postType',
		POST_TYPE,
		QUERY
	);
	const { records: genres } = useEntityRecords< {
		id: number;
		name: string;
	} >( 'taxonomy', 'genre', { per_page: -1, _fields: 'id,name' } );

	const isLoading = isResolving && ! movies?.length;
	const fields = useWatchedFields( movies ?? [], genres ?? [] );
	const actions = useMovieActions( BASE_PATH, movieId );

	const [ view, setView ] = useState< View >( () => ( {
		type: settings.default_layout,
		perPage: settings.per_page,
		page: 1,
		search: '',
		sort: { field: 'rated_at', direction: 'desc' },
		titleField: 'title',
		mediaField: 'cover',
		descriptionField: settings.show_plot ? 'plot' : undefined,
		fields: [ 'my_rating', 'year', 'genres', 'rated_at' ],
		filters:
			settings.min_rating > 1
				? [
						{
							field: 'my_rating',
							operator: 'greaterThanOrEqual',
							value: settings.min_rating,
						},
					]
				: [],
	} ) );

	const { data, paginationInfo } = useMemo(
		() => filterSortAndPaginate( movies ?? [], view, fields ),
		[ movies, view, fields ]
	);

	return (
		<Page
			title={ __( 'Watched movies', 'movies-demo' ) }
			subTitle={ sprintf(
				/* translators: %d: number of movies. */
				__(
					'%d movies I have rated. Filtered and sorted in the browser.',
					'movies-demo'
				),
				movies?.length ?? 0
			) }
			visual={ <Icon icon={ movieIcon } /> }
			hasPadding={ false }
		>
			<DataViews< Movie >
				data={ data }
				fields={ fields }
				actions={ actions }
				isLoading={ isLoading }
				empty={ isLoading ? <LoadingBar /> : undefined }
				paginationInfo={ paginationInfo }
				getItemId={ ( item ) => String( item.id ) }
				{ ...getListProps( {
					view,
					setView,
					defaultLayouts: DEFAULT_LAYOUTS,
					movieId,
					openMovie: ( id ) =>
						navigate( { to: `${ BASE_PATH }/${ id }` } ),
				} ) }
			/>
		</Page>
	);
}
