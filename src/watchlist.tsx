import { useEffect, useMemo, useState } from '@wordpress/element';
import { useEntityRecords } from '@wordpress/core-data';
import { __ } from '@wordpress/i18n';
import { useNavigate, useParams } from '@wordpress/route';
import { Page } from '@wordpress/admin-ui';
import { DataViews } from '@wordpress/dataviews';
import type { View } from '@wordpress/dataviews';
import { Icon, Notice, Tabs } from '@wordpress/ui';
import { movieIcon } from '@movies-demo/components';
import { POST_TYPE, type Movie } from './constants';
import { loadEntityView, type EntityView } from './entity-view';
import { useMovieActions } from './movie-actions';
import { getListProps } from './preview-list';
import { LoadingBar } from './loading-bar';
import styles from './watchlist.module.css';

const BASE_PATH = '/watchlist';
const ALL = 'all';

/**
 * Build the view of a tab: the default view with the tab's view on top.
 *
 * @param entityView Fields and view config from PHP.
 * @param slug       Tab slug.
 */
function getTabView( entityView: EntityView< Movie >, slug: string ): View {
	const { default_view: defaultView, view_list: viewList } =
		entityView.viewConfig;
	const tab = viewList.find( ( item ) => item.slug === slug );
	return { ...defaultView, ...tab?.view, page: 1 } as View;
}

/**
 * Turn the view into a REST query. Filters go to the server as JSON and are
 * translated to WP_Query args in PHP (includes/view-filters.php).
 *
 * @param view DataViews view.
 */
function getQuery( view: View ) {
	const sortField = view.sort?.field;
	return {
		list: 'watchlist',
		per_page: view.perPage,
		page: view.page,
		search: view.search || undefined,
		orderby: sortField === 'title.raw' ? 'title' : sortField,
		order: view.sort?.direction,
		filters: view.filters?.length
			? JSON.stringify(
					view.filters.map( ( { field, operator, value } ) => ( {
						field,
						operator,
						value,
					} ) )
				)
			: undefined,
		_fields: 'id,title,excerpt,genres,cover,meta',
	};
}

/**
 * The list once fields and view config have loaded.
 *
 * @param props            Props.
 * @param props.entityView Fields and view config from PHP.
 */
function WatchlistViews( { entityView }: { entityView: EntityView< Movie > } ) {
	const navigate = useNavigate();
	const { movieId } = useParams( { strict: false } ) as {
		movieId?: string;
	};
	const actions = useMovieActions( BASE_PATH, movieId );

	// The first entry of view_list is core's "All movies".
	const tabs = entityView.viewConfig.view_list;
	const [ tab, setTab ] = useState( tabs[ 0 ]?.slug ?? ALL );
	const [ view, setView ] = useState< View >( () =>
		getTabView( entityView, tab )
	);

	const query = useMemo( () => getQuery( view ), [ view ] );
	const { records, isResolving, totalItems, totalPages } =
		useEntityRecords< Movie >( 'postType', POST_TYPE, query );

	return (
		<>
			<Tabs.Root
				value={ tab }
				onValueChange={ ( slug: string ) => {
					setTab( slug );
					setView( getTabView( entityView, slug ) );
				} }
				className={ styles.tabs }
			>
				<Tabs.List variant="minimal">
					{ tabs.map( ( item ) => (
						<Tabs.Tab key={ item.slug } value={ item.slug }>
							{ item.title }
						</Tabs.Tab>
					) ) }
				</Tabs.List>
			</Tabs.Root>
			<DataViews< Movie >
				data={ records ?? [] }
				fields={ entityView.fields }
				actions={ actions }
				isLoading={ isResolving }
				empty={ isResolving ? <LoadingBar /> : undefined }
				paginationInfo={ {
					totalItems: totalItems ?? 0,
					totalPages: totalPages ?? 0,
				} }
				getItemId={ ( item ) => String( item.id ) }
				{ ...getListProps( {
					view,
					setView,
					defaultLayouts: entityView.viewConfig.default_layouts,
					movieId,
					openMovie: ( id ) =>
						navigate( { to: `${ BASE_PATH }/${ id }` } ),
				} ) }
			/>
		</>
	);
}

/**
 * Watchlist: a DataViews page defined in PHP.
 *
 * Fields come from the Entity Fields API and the default view, layouts and
 * tabs from the view config API, both declared in
 * includes/entity-fields.php. Data is queried page by page from the REST
 * API, which filters and sorts on the server.
 */
export function Watchlist() {
	const [ entityView, setEntityView ] = useState< EntityView< Movie > >();
	const [ error, setError ] = useState< Error >();

	useEffect( () => {
		loadEntityView< Movie >( 'postType', POST_TYPE ).then(
			setEntityView,
			setError
		);
	}, [] );

	let content;
	if ( error ) {
		content = (
			<div className={ styles.message }>
				<Notice.Root intent="error">
					<Notice.Description>
						{ error.message ||
							__(
								'Could not load the fields of this page.',
								'movies-demo'
							) }
					</Notice.Description>
				</Notice.Root>
			</div>
		);
	} else if ( ! entityView ) {
		content = (
			<div className={ styles.message }>
				<LoadingBar />
			</div>
		);
	} else {
		content = <WatchlistViews entityView={ entityView } />;
	}

	return (
		<Page
			title={ __( 'Watchlist', 'movies-demo' ) }
			subTitle={ __(
				'Movies I want to watch. Fields and views defined in PHP, filtered on the server.',
				'movies-demo'
			) }
			visual={ <Icon icon={ movieIcon } /> }
			hasPadding={ false }
		>
			{ content }
		</Page>
	);
}
