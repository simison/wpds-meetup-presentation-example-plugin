import { __ } from '@wordpress/i18n';

export const POST_TYPE = 'movie';

export const TITLE_TYPES = [
	{ value: 'movie', label: __( 'Movie', 'movies-demo' ) },
	{ value: 'tvSeries', label: __( 'TV series', 'movies-demo' ) },
	{ value: 'tvMiniSeries', label: __( 'TV mini series', 'movies-demo' ) },
	{ value: 'tvMovie', label: __( 'TV movie', 'movies-demo' ) },
	{ value: 'tvSpecial', label: __( 'TV special', 'movies-demo' ) },
	{ value: 'tvEpisode', label: __( 'TV episode', 'movies-demo' ) },
	{ value: 'short', label: __( 'Short', 'movies-demo' ) },
	{ value: 'video', label: __( 'Video', 'movies-demo' ) },
	{ value: 'videoGame', label: __( 'Video game', 'movies-demo' ) },
	{ value: 'musicVideo', label: __( 'Music video', 'movies-demo' ) },
];

export const LAYOUTS = [
	{ value: 'grid', label: __( 'Grid', 'movies-demo' ) },
	{ value: 'table', label: __( 'Table', 'movies-demo' ) },
];

// Both lists offer a grid (default) and a table.
export const DEFAULT_LAYOUTS = { grid: {}, table: {} };

export type Movie = {
	id: number;
	title: { raw?: string; rendered: string };
	excerpt: { raw?: string; rendered: string };
	genres: number[];
	cover: { url: string; width: number; height: number } | null;
	meta: {
		list: 'watched' | 'watchlist';
		imdb_id: string;
		original_title: string;
		title_type: string;
		year: number;
		release_date: string;
		runtime: number;
		certificate: string;
		imdb_rating: number;
		imdb_votes: number;
		metascore: number;
		my_rating: number;
		rated_at: string;
		watchlist_position: number;
		directors: string[];
		stars: string[];
	};
};
