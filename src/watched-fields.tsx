import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import type { Field } from '@wordpress/dataviews';
import {
	Cover,
	ElementLabels,
	RatingBadge,
	getCoverUrl,
} from '@movies-demo/components';
import { TITLE_TYPES, type Movie } from './constants';

const RATINGS = Array.from( { length: 10 }, ( _, i ) => ( {
	value: 10 - i,
	label: String( 10 - i ),
} ) );

const byLabel = ( a: { label: string }, b: { label: string } ) =>
	a.label.localeCompare( b.label );

/**
 * Fields of the Watched movies page, defined in JavaScript.
 *
 * Unlike the Watchlist page, whose fields come from PHP, these can compute
 * anything on the client: here the director and decade filters are built
 * from the movies loaded.
 *
 * @param movies All watched movies.
 * @param genres Genre terms.
 * @return DataViews fields.
 */
export function useWatchedFields(
	movies: Movie[],
	genres: Array< { id: number; name: string } >
): Field< Movie >[] {
	return useMemo( () => {
		const directors = [
			...new Set( movies.flatMap( ( m ) => m.meta?.directors ?? [] ) ),
		]
			.map( ( name ) => ( { value: name, label: name } ) )
			.sort( byLabel );

		const decades = [
			...new Set(
				movies
					.map(
						( m ) => Math.floor( ( m.meta?.year ?? 0 ) / 10 ) * 10
					)
					.filter( Boolean )
			),
		]
			.sort( ( a, b ) => b - a )
			.map( ( decade ) => ( { value: decade, label: `${ decade }s` } ) );

		return [
			{
				id: 'cover',
				label: __( 'Cover', 'movies-demo' ),
				type: 'media',
				getValue: ( { item } ) => getCoverUrl( item ),
				render: Cover,
				enableHiding: false,
				enableSorting: false,
			},
			{
				id: 'title',
				label: __( 'Title', 'movies-demo' ),
				type: 'text',
				getValue: ( { item } ) =>
					item.title?.raw || item.title?.rendered || '',
				enableHiding: false,
				enableGlobalSearch: true,
			},
			{
				id: 'plot',
				label: __( 'Plot', 'movies-demo' ),
				type: 'text',
				getValue: ( { item } ) => item.excerpt?.raw ?? '',
				enableSorting: false,
				enableGlobalSearch: true,
			},
			{
				id: 'my_rating',
				label: __( 'My rating', 'movies-demo' ),
				type: 'integer',
				getValue: ( { item } ) => item.meta?.my_rating,
				render: ( { item } ) => (
					<RatingBadge rating={ item.meta?.my_rating } />
				),
				elements: RATINGS,
				filterBy: {
					operators: [
						'isAny',
						'greaterThanOrEqual',
						'lessThanOrEqual',
					],
				},
			},
			{
				id: 'rated_at',
				label: __( 'Rated on', 'movies-demo' ),
				type: 'date',
				getValue: ( { item } ) => item.meta?.rated_at,
				filterBy: {
					operators: [ 'before', 'after', 'between', 'inThePast' ],
				},
			},
			{
				id: 'imdb_rating',
				label: __( 'IMDb rating', 'movies-demo' ),
				type: 'number',
				getValue: ( { item } ) => item.meta?.imdb_rating || undefined,
				filterBy: {
					operators: [
						'greaterThanOrEqual',
						'lessThanOrEqual',
						'between',
					],
				},
			},
			{
				id: 'year',
				label: __( 'Year', 'movies-demo' ),
				type: 'integer',
				getValue: ( { item } ) => item.meta?.year || undefined,
				format: { separatorThousand: '' },
				filterBy: { operators: [ 'between', 'is' ] },
			},
			{
				// Computed on the client from the year.
				id: 'decade',
				label: __( 'Decade', 'movies-demo' ),
				type: 'integer',
				getValue: ( { item } ) =>
					Math.floor( ( item.meta?.year ?? 0 ) / 10 ) * 10,
				elements: decades,
				format: { separatorThousand: '' },
				filterBy: { operators: [ 'isAny' ] },
			},
			{
				id: 'genres',
				label: __( 'Genres', 'movies-demo' ),
				type: 'array',
				getValue: ( { item } ) => item.genres ?? [],
				render: ElementLabels,
				elements: genres
					.map( ( g ) => ( { value: g.id, label: g.name } ) )
					.sort( byLabel ),
				filterBy: { operators: [ 'isAny', 'isAll', 'isNone' ] },
				enableSorting: false,
			},
			{
				id: 'directors',
				label: __( 'Directors', 'movies-demo' ),
				type: 'array',
				getValue: ( { item } ) => item.meta?.directors ?? [],
				elements: directors,
				filterBy: { operators: [ 'isAny' ] },
				enableSorting: false,
			},
			{
				id: 'title_type',
				label: __( 'Type', 'movies-demo' ),
				type: 'text',
				getValue: ( { item } ) => item.meta?.title_type,
				elements: TITLE_TYPES,
				filterBy: { operators: [ 'isAny', 'isNone' ] },
			},
			{
				id: 'runtime',
				label: __( 'Runtime (min)', 'movies-demo' ),
				type: 'integer',
				getValue: ( { item } ) => item.meta?.runtime || undefined,
				filterBy: {
					operators: [ 'lessThanOrEqual', 'greaterThanOrEqual' ],
				},
			},
		];
	}, [ movies, genres ] );
}
