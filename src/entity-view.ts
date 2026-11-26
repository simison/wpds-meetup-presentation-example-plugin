import apiFetch from '@wordpress/api-fetch';
import { addQueryArgs } from '@wordpress/url';
import type { Field, View } from '@wordpress/dataviews';

/**
 * Loads what PHP declares about an entity's DataViews:
 *
 * - its fields, from the Entity Fields API (/wp/v2/entity-fields), with the
 *   JavaScript parts of each field merged in from the script modules
 *   registered along with them, the same way the editor does;
 * - its view config (/wp/v2/view-config): default view, layouts and the
 *   list of views.
 */

type FieldsConfig = {
	fields: Array< { id: string } & Record< string, unknown > >;
	script_modules: Array< { id: string; fields: string[] } >;
};

export type ViewConfig = {
	default_view: View;
	default_layouts: Record< string, unknown >;
	view_list: Array< { title: string; slug: string; view?: Partial< View > } >;
};

export type EntityView< Item > = {
	fields: Field< Item >[];
	viewConfig: ViewConfig;
};

/**
 * Merge the JS parts of fields from their script modules into the field
 * definitions. Mirrors resolveFieldsConfig() in the `@wordpress/editor` package.
 *
 * @param config Response of /wp/v2/entity-fields.
 * @return Complete DataViews fields.
 */
async function resolveFields< Item >(
	config: FieldsConfig
): Promise< Field< Item >[] > {
	const parts = new Map< string, Record< string, unknown > >();

	await Promise.all(
		( config.script_modules ?? [] ).map( async ( { id, fields } ) => {
			try {
				// The module ID is resolved by the import map: the page adds
				// it as a boot dependency (includes/admin-page.php).
				const module = await import( /* @vite-ignore */ id );
				const extensions = module.default ?? {};
				for ( const fieldId of fields ) {
					if ( extensions[ fieldId ] ) {
						parts.set( fieldId, {
							...parts.get( fieldId ),
							...extensions[ fieldId ],
						} );
					}
				}
			} catch ( error ) {
				// eslint-disable-next-line no-console
				console.warn( `Could not load fields module ${ id }`, error );
			}
		} )
	);

	return ( config.fields ?? [] ).map(
		( field ) => ( { ...field, ...parts.get( field.id ) } ) as Field< Item >
	);
}

const cache = new Map< string, Promise< EntityView< any > > >();

/**
 * Load the fields and view config of an entity. Cached, so a route loader
 * can start it and the screen reuses the result.
 *
 * @param kind Entity kind, e.g. `postType`.
 * @param name Entity name, e.g. `movie`.
 */
export function loadEntityView< Item >(
	kind: string,
	name: string
): Promise< EntityView< Item > > {
	const key = `${ kind }/${ name }`;
	if ( ! cache.has( key ) ) {
		const promise = Promise.all( [
			apiFetch< FieldsConfig >( {
				path: addQueryArgs( '/wp/v2/entity-fields', { kind, name } ),
			} ).then( resolveFields< Item > ),
			apiFetch< ViewConfig >( {
				path: addQueryArgs( '/wp/v2/view-config', { kind, name } ),
			} ),
		] ).then( ( [ fields, viewConfig ] ) => ( { fields, viewConfig } ) );
		// Let a failed load be retried.
		promise.catch( () => cache.delete( key ) );
		cache.set( key, promise );
	}
	return cache.get( key )!;
}
