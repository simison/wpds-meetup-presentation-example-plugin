import {
	Cover,
	ElementLabels,
	RatingBadge,
	getCoverUrl,
} from '@movies-demo/components';

/**
 * The parts of the movie fields PHP can't declare (functions and
 * components), keyed by field id. Registered in PHP along with the fields
 * (includes/entity-fields.php) and listed by /wp/v2/entity-fields, which is
 * how the Watchlist page finds and imports this module.
 * @param key
 */
// Unknown numbers are stored as 0: show them as empty.
const unlessZero = ( key: string ) => ( {
	getValue: ( { item }: { item: any } ) => item.meta?.[ key ] || undefined,
} );

// Only watched movies have a rating.
const isWatched = ( item: any ) => item.meta?.list === 'watched';

/**
 * The parts of the movie fields PHP can't declare (functions and
 * components), keyed by field id. Registered in PHP along with the fields
 * (includes/entity-fields.php) and listed by /wp/v2/entity-fields, which is
 * how the Watchlist page finds and imports this module.
 */
const fields = {
	cover: {
		getValue: ( { item }: { item: any } ) => getCoverUrl( item ),
		render: Cover,
	},
	// Genre names instead of term IDs, from the elements PHP declares.
	genres: {
		render: ElementLabels,
	},
	'meta.year': unlessZero( 'year' ),
	'meta.runtime': unlessZero( 'runtime' ),
	'meta.metascore': unlessZero( 'metascore' ),
	'meta.imdb_rating': {
		...unlessZero( 'imdb_rating' ),
		render: ( { item }: { item: any } ) => (
			<RatingBadge rating={ item.meta?.imdb_rating } />
		),
	},

	// Edited in the block editor's sidebar, where DataForm shows these.
	// The editor's edited record has the raw excerpt as a plain string; REST
	// records have `{ raw, rendered }`.
	'excerpt.raw': {
		getValue: ( { item }: { item: any } ) =>
			typeof item.excerpt === 'string'
				? item.excerpt
				: ( item.excerpt?.raw ?? '' ),
		setValue: ( { value }: { value: string } ) => ( { excerpt: value } ),
		Edit: { control: 'textarea', rows: 6 },
	},
	'meta.my_rating': {
		...unlessZero( 'my_rating' ),
		render: ( { item }: { item: any } ) => (
			<RatingBadge rating={ item.meta?.my_rating } />
		),
		isVisible: isWatched,
	},
	'meta.rated_at': {
		getValue: ( { item }: { item: any } ) =>
			item.meta?.rated_at || undefined,
		isVisible: isWatched,
	},
};

export default fields;
