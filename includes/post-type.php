<?php
/**
 * The `movie` post type, its `genre` taxonomy and IMDb meta.
 *
 * A movie is either on the "watched" list (rated) or the "watchlist".
 *
 * @package MoviesDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MOVIES_DEMO_POST_TYPE = 'movie';
const MOVIES_DEMO_TAXONOMY  = 'genre';
const MOVIES_DEMO_LISTS     = array( 'watched', 'watchlist' );

/**
 * Meta keys and their REST schema.
 *
 * @return array<string, array>
 */
function movies_demo_meta_schema() {
	$string_list = array(
		'type'  => 'array',
		'items' => array( 'type' => 'string' ),
	);
	return array(
		'list'               => array(
			'type'    => 'string',
			'enum'    => MOVIES_DEMO_LISTS,
			'default' => 'watchlist',
		),
		'imdb_id'            => array(
			'type'    => 'string',
			'pattern' => '^(tt[0-9]+)?$',
		),
		'original_title'     => array( 'type' => 'string' ),
		'title_type'         => array( 'type' => 'string' ),
		'year'               => array( 'type' => 'integer' ),
		'release_date'       => array(
			'type'    => 'string',
			'pattern' => '^([0-9]{4}(-[0-9]{2}(-[0-9]{2})?)?)?$',
		),
		'runtime'            => array( 'type' => 'integer' ),
		'certificate'        => array( 'type' => 'string' ),
		'imdb_rating'        => array( 'type' => 'number' ),
		'imdb_votes'         => array( 'type' => 'integer' ),
		'metascore'          => array( 'type' => 'integer' ),
		'my_rating'          => array(
			'type'    => 'integer',
			'minimum' => 0,
			'maximum' => 10,
		),
		'rated_at'           => array(
			'type'    => 'string',
			'pattern' => '^([0-9]{4}-[0-9]{2}-[0-9]{2})?$',
		),
		'watchlist_position' => array( 'type' => 'integer' ),
		'directors'          => $string_list,
		'stars'              => $string_list,
	);
}

/**
 * Meta keys that sort numerically.
 *
 * @return string[]
 */
function movies_demo_numeric_meta_keys() {
	return array( 'year', 'runtime', 'imdb_rating', 'imdb_votes', 'metascore', 'my_rating', 'watchlist_position' );
}

/**
 * Empty value of a meta type, used as the meta default.
 *
 * @param string $type Schema type.
 * @return mixed
 */
function movies_demo_meta_default( $type ) {
	$defaults = array(
		'array'   => array(),
		'integer' => 0,
		'number'  => 0.0,
		'string'  => '',
	);
	return $defaults[ $type ] ?? '';
}

add_action( 'init', 'movies_demo_register_post_type' );

/**
 * Register the post type, taxonomy and meta.
 */
function movies_demo_register_post_type() {
	register_post_type(
		MOVIES_DEMO_POST_TYPE,
		array(
			'labels'       => array(
				'name'          => __( 'Movies', 'movies-demo' ),
				'singular_name' => __( 'Movie', 'movies-demo' ),
				'all_items'     => __( 'All movies', 'movies-demo' ),
				'add_new_item'  => __( 'Add movie', 'movies-demo' ),
				'edit_item'     => __( 'Edit movie', 'movies-demo' ),
			),
			'public'       => false,
			'show_ui'      => true,
			// The Movies app replaces the classic list screen.
			'show_in_menu' => false,
			'show_in_rest' => true,
			'rest_base'    => 'movies',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
			'taxonomies'   => array( MOVIES_DEMO_TAXONOMY ),
			'map_meta_cap' => true,
		)
	);

	register_taxonomy(
		MOVIES_DEMO_TAXONOMY,
		MOVIES_DEMO_POST_TYPE,
		array(
			'labels'            => array(
				'name'          => __( 'Genres', 'movies-demo' ),
				'singular_name' => __( 'Genre', 'movies-demo' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'rest_base'         => 'genres',
			// Hierarchical like categories, so only people who can manage
			// genres (editors and up) can add them; with flat taxonomies
			// anyone who can assign terms may create new ones.
			'hierarchical'      => true,
			'show_admin_column' => false,
		)
	);

	foreach ( movies_demo_meta_schema() as $key => $schema ) {
		register_post_meta(
			MOVIES_DEMO_POST_TYPE,
			$key,
			array(
				'type'              => $schema['type'],
				'single'            => true,
				'default'           => $schema['default'] ?? movies_demo_meta_default( $schema['type'] ),
				'sanitize_callback' => 'movies_demo_sanitize_meta',
				'show_in_rest'      => array( 'schema' => $schema ),
			)
		);
	}
}

/**
 * Keep meta to plain text and its schema, whoever writes it: the REST API,
 * the abilities or the importer. React escapes it when it's shown, and this
 * keeps markup out of it in the first place.
 *
 * @param mixed  $value    Meta value.
 * @param string $meta_key Meta key.
 * @return mixed
 */
function movies_demo_sanitize_meta( $value, $meta_key ) {
	$schema = movies_demo_meta_schema()[ $meta_key ] ?? null;
	if ( ! $schema ) {
		return $value;
	}
	if ( 'array' === $schema['type'] ) {
		return array_values( array_map( 'sanitize_text_field', array_filter( (array) $value, 'is_scalar' ) ) );
	}
	if ( 'string' === $schema['type'] ) {
		$value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		$valid = true === rest_validate_value_from_schema( $value, $schema, $meta_key );
		return $valid ? $value : movies_demo_meta_default( 'string' );
	}
	return $value;
}

add_filter( 'rest_pre_dispatch', 'movies_demo_restrict_rest_access', 10, 3 );

/**
 * Movies and genres are private (`public` is false), but the REST API
 * serves published posts and terms of any post type to anyone. Only people
 * who can use the Movies app (edit_posts) may read them.
 *
 * @param mixed           $result  Response to replace the requested one with.
 * @param WP_REST_Server  $server  Server.
 * @param WP_REST_Request $request Request.
 * @return mixed
 */
function movies_demo_restrict_rest_access( $result, $server, $request ) {
	if ( null !== $result || ! preg_match( '#^/wp/v2/(movies|genres)(/|$)#', $request->get_route() ) ) {
		return $result;
	}
	$post_type = get_post_type_object( MOVIES_DEMO_POST_TYPE );
	if ( ! $post_type || ! current_user_can( $post_type->cap->edit_posts ) ) {
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to view movies.', 'movies-demo' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}
	return $result;
}

add_filter( 'rest_' . MOVIES_DEMO_POST_TYPE . '_collection_params', 'movies_demo_collection_params' );

/**
 * REST collection params: `list`, DataViews `filters`, and meta sort keys.
 *
 * - /wp/v2/movies?list=watchlist
 * - /wp/v2/movies?filters=[{"field":"year","operator":"between","value":[1990,1999]}]
 * - /wp/v2/movies?orderby=my_rating&order=desc
 *
 * @param array $params Collection params.
 * @return array
 */
function movies_demo_collection_params( $params ) {
	$params['list'] = array(
		'description' => __( 'Limit to movies on the given list.', 'movies-demo' ),
		'type'        => 'string',
		'enum'        => MOVIES_DEMO_LISTS,
	);

	$params['filters'] = array(
		'description' => __( 'DataViews filters, as a JSON-encoded array of { field, operator, value }.', 'movies-demo' ),
		'type'        => 'string',
	);

	$params['orderby']['enum'] = array_values(
		array_unique(
			array_merge(
				$params['orderby']['enum'],
				movies_demo_numeric_meta_keys(),
				array( 'rated_at', 'release_date' ),
				// Watchlist field ids are REST paths, e.g. `meta.year`.
				array_map(
					static function ( $key ) {
						return "meta.$key";
					},
					array_merge( movies_demo_numeric_meta_keys(), array( 'rated_at', 'release_date' ) )
				)
			)
		)
	);

	return $params;
}

add_filter( 'rest_' . MOVIES_DEMO_POST_TYPE . '_query', 'movies_demo_rest_query', 10, 2 );

/**
 * Translate the custom REST params into WP_Query args.
 *
 * @param array           $args    WP_Query args.
 * @param WP_REST_Request $request Request.
 * @return array
 */
function movies_demo_rest_query( $args, $request ) {
	$meta_query = array();

	$list = $request->get_param( 'list' );
	if ( $list ) {
		$meta_query[] = array(
			'key'   => 'list',
			'value' => $list,
		);
	}

	$filters = $request->get_param( 'filters' );
	if ( $filters ) {
		$args = movies_demo_apply_view_filters( $args, json_decode( $filters, true ) );
	}

	if ( $meta_query ) {
		$args['meta_query'] = array_merge( $args['meta_query'] ?? array(), $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}

	$orderby = preg_replace( '/^meta\./', '', (string) $request->get_param( 'orderby' ) );
	if ( in_array( $orderby, movies_demo_numeric_meta_keys(), true ) ) {
		$args['meta_key'] = $orderby; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$args['orderby']  = 'meta_value_num';
	} elseif ( in_array( $orderby, array( 'rated_at', 'release_date' ), true ) ) {
		$args['meta_key'] = $orderby; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		$args['orderby']  = 'meta_value';
	}

	return $args;
}

add_action( 'rest_api_init', 'movies_demo_register_rest_fields' );

/**
 * `cover` REST field: the featured image URL and size, so lists don't need
 * `_embed` to show covers.
 */
function movies_demo_register_rest_fields() {
	register_rest_field(
		MOVIES_DEMO_POST_TYPE,
		'cover',
		array(
			'get_callback' => static function ( $post ) {
				$image = wp_get_attachment_image_src( (int) get_post_thumbnail_id( $post['id'] ), 'full' );
				return $image ? array(
					'url'    => $image[0],
					'width'  => $image[1],
					'height' => $image[2],
				) : null;
			},
			'schema'       => array(
				'description' => __( 'Cover image.', 'movies-demo' ),
				'type'        => array( 'object', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
				'properties'  => array(
					'url'    => array( 'type' => 'string' ),
					'width'  => array( 'type' => 'integer' ),
					'height' => array( 'type' => 'integer' ),
				),
			),
		)
	);
}
