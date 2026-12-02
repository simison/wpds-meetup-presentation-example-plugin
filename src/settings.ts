import {
	useSelect,
	useDispatch,
	useRegistry,
	resolveSelect,
} from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';

export type MoviesSettings = {
	default_layout: 'grid' | 'table';
	per_page: number;
	show_plot: boolean;
	min_rating: number;
};

// Mirrors movies_demo_default_settings() in includes/settings.php.
export const DEFAULT_SETTINGS: MoviesSettings = {
	default_layout: 'grid',
	per_page: 24,
	show_plot: false,
	min_rating: 1,
};

const OPTION = 'movies_demo_settings';

/**
 * Preload site settings, for use in route loaders so screens render with
 * real settings right away.
 */
export function preloadSettings() {
	return resolveSelect( coreStore ).getEntityRecord( 'root', 'site' );
}

/**
 * Read and edit the plugin settings through the core-data `site` entity
 * (/wp/v2/settings), where `movies_demo_settings` is registered.
 */
export function useMoviesSettings() {
	const { settings, hasEdits, isSaving } = useSelect( ( select ) => {
		const store = select( coreStore ) as any;
		const site = store.getEditedEntityRecord( 'root', 'site' );
		return {
			settings: {
				...DEFAULT_SETTINGS,
				...( site?.[ OPTION ] ?? {} ),
			} as MoviesSettings,
			hasEdits: store.hasEditsForEntityRecord( 'root', 'site' ),
			isSaving: store.isSavingEntityRecord( 'root', 'site' ),
		};
	}, [] );

	const { editEntityRecord, saveEditedEntityRecord } = useDispatch(
		coreStore
	) as any;
	const registry = useRegistry();

	return {
		settings,
		hasEdits,
		isSaving,
		edit: ( edits: Partial< MoviesSettings > ) =>
			editEntityRecord( 'root', 'site', undefined, {
				[ OPTION ]: { ...settings, ...edits },
			} ),
		save: () =>
			saveEditedEntityRecord( 'root', 'site', undefined, {
				throwOnError: true,
			} ),
		// Editing back to the saved value removes the edit.
		discard: () => {
			const saved = registry
				.select( coreStore )
				.getEntityRecord( 'root', 'site' ) as Record< string, unknown >;
			editEntityRecord(
				'root',
				'site',
				undefined,
				{ [ OPTION ]: saved?.[ OPTION ] },
				{ undoIgnore: true }
			);
		},
	};
}
