<?php
/**
 * AI abilities (core Abilities API, WordPress 6.9+) for the Movies app.
 *
 * Exposed via REST at /wp-json/wp-abilities/v1/abilities so AI agents (for
 * example through the MCP adapter) can list, read, add, edit and delete
 * movies, and read and change the plugin settings.
 *
 * @package MoviesDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_abilities_api_categories_init', 'movies_demo_register_ability_category' );

/**
 * Register the ability category. Categories must exist before abilities.
 */
function movies_demo_register_ability_category() {
	wp_register_ability_category(
		'movies-demo',
		array(
			'label'       => __( 'Movies', 'movies-demo' ),
			'description' => __( 'Read and manage watched movies, the watchlist and Movies app settings.', 'movies-demo' ),
		)
	);
}

/**
 * JSON schema of a movie as returned by the abilities.
 *
 * @return array
 */
function movies_demo_movie_schema() {
	$properties = array(
		'id'     => array( 'type' => 'integer' ),
		'title'  => array( 'type' => 'string' ),
		'plot'   => array( 'type' => 'string' ),
		'genres' => array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		),
		'cover'  => array(
			'type'   => array( 'string', 'null' ),
			'format' => 'uri',
		),
		'link'   => array( 'type' => 'string' ),
	);
	foreach ( movies_demo_meta_schema() as $key => $schema ) {
		unset( $schema['default'] );
		$properties[ $key ] = $schema;
	}
	return array(
		'type'       => 'object',
		'properties' => $properties,
	);
}

/**
 * Shape a movie post for ability output.
 *
 * @param WP_Post $post Movie.
 * @return array
 */
function movies_demo_format_movie( $post ) {
	$movie = array(
		'id'     => $post->ID,
		'title'  => get_the_title( $post ),
		'plot'   => $post->post_excerpt,
		'genres' => wp_get_post_terms( $post->ID, MOVIES_DEMO_TAXONOMY, array( 'fields' => 'names' ) ),
		'cover'  => get_the_post_thumbnail_url( $post, 'full' ) ? get_the_post_thumbnail_url( $post, 'full' ) : null,
		'link'   => admin_url( 'admin.php?page=movies&p=' . rawurlencode( '/movies/' . $post->ID ) ),
	);
	foreach ( array_keys( movies_demo_meta_schema() ) as $key ) {
		$movie[ $key ] = get_post_meta( $post->ID, $key, true );
	}
	return $movie;
}

/**
 * Get a movie by ID, or an error.
 *
 * @param int $id Movie ID.
 * @return WP_Post|WP_Error
 */
function movies_demo_get_movie_post( $id ) {
	$post = get_post( (int) $id );
	if ( ! $post || MOVIES_DEMO_POST_TYPE !== $post->post_type ) {
		return new WP_Error( 'movies_demo_not_found', __( 'Movie not found.', 'movies-demo' ), array( 'status' => 404 ) );
	}
	return $post;
}

/**
 * Editable movie properties.
 *
 * @return array
 */
function movies_demo_movie_input_properties() {
	return array(
		'title'     => array( 'type' => 'string' ),
		'plot'      => array( 'type' => 'string' ),
		'list'      => array(
			'type'        => 'string',
			'enum'        => MOVIES_DEMO_LISTS,
			'description' => __( 'Move between the watchlist and watched movies.', 'movies-demo' ),
		),
		'my_rating' => array(
			'type'        => 'integer',
			'minimum'     => 1,
			'maximum'     => 10,
			'description' => __( 'My rating, 1–10. Rating a movie also moves it to watched movies.', 'movies-demo' ),
		),
		'rated_at'  => array(
			'type'        => 'string',
			'pattern'     => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
			'description' => __( 'When I rated it (YYYY-MM-DD). Defaults to today when rating.', 'movies-demo' ),
		),
		'year'      => array( 'type' => 'integer' ),
		'genres'    => array(
			'type'  => 'array',
			'items' => array( 'type' => 'string' ),
		),
	);
}

/**
 * Term IDs of genres by name. Only people who can manage genres may add new
 * ones, as in the REST API; anyone else gets an error for an unknown genre.
 *
 * @param string[] $names Genre names.
 * @return int[]|WP_Error
 */
function movies_demo_genre_ids( $names ) {
	$taxonomy = get_taxonomy( MOVIES_DEMO_TAXONOMY );
	$ids      = array();
	foreach ( (array) $names as $name ) {
		$name = sanitize_text_field( (string) $name );
		if ( '' === $name ) {
			continue;
		}
		$term = get_term_by( 'name', $name, MOVIES_DEMO_TAXONOMY );
		if ( $term ) {
			$ids[] = (int) $term->term_id;
			continue;
		}
		if ( ! current_user_can( $taxonomy->cap->edit_terms ) ) {
			return new WP_Error(
				'movies_demo_unknown_genre',
				/* translators: %s: genre name. */
				sprintf( __( 'There is no genre called "%s".', 'movies-demo' ), $name ),
				array( 'status' => 400 )
			);
		}
		$created = wp_insert_term( $name, MOVIES_DEMO_TAXONOMY );
		if ( is_wp_error( $created ) ) {
			return $created;
		}
		$ids[] = (int) $created['term_id'];
	}
	return $ids;
}

/**
 * Save ability input onto a movie.
 *
 * @param int   $post_id Movie ID, or 0 to create one.
 * @param array $input   Ability input.
 * @return int|WP_Error
 */
function movies_demo_save_movie_input( $post_id, $input ) {
	$postarr = array(
		'ID'         => $post_id,
		'post_type'  => MOVIES_DEMO_POST_TYPE,
		'meta_input' => array(),
	);
	if ( ! $post_id ) {
		// Like the editor: people who can't publish submit for review.
		$post_type              = get_post_type_object( MOVIES_DEMO_POST_TYPE );
		$postarr['post_status'] = current_user_can( $post_type->cap->publish_posts ) ? 'publish' : 'pending';
	}

	$genres = null;
	if ( isset( $input['genres'] ) ) {
		$genres = movies_demo_genre_ids( $input['genres'] );
		if ( is_wp_error( $genres ) ) {
			return $genres;
		}
	}
	if ( isset( $input['title'] ) ) {
		$postarr['post_title'] = $input['title'];
	}
	if ( isset( $input['plot'] ) ) {
		$postarr['post_excerpt'] = $input['plot'];
	}
	foreach ( array( 'list', 'year', 'rated_at' ) as $key ) {
		if ( isset( $input[ $key ] ) ) {
			$postarr['meta_input'][ $key ] = $input[ $key ];
		}
	}
	if ( isset( $input['my_rating'] ) ) {
		$postarr['meta_input']['my_rating'] = $input['my_rating'];
		$postarr['meta_input']['list']      = 'watched';
		if ( ! isset( $input['rated_at'] ) ) {
			$postarr['meta_input']['rated_at'] = current_time( 'Y-m-d' );
		}
	}

	$result = $post_id ? wp_update_post( $postarr, true ) : wp_insert_post( $postarr, true );
	if ( ! is_wp_error( $result ) && null !== $genres ) {
		wp_set_object_terms( $result, $genres, MOVIES_DEMO_TAXONOMY );
	}
	return $result;
}

add_action( 'wp_abilities_api_init', 'movies_demo_register_abilities' );

/**
 * Register the abilities.
 */
function movies_demo_register_abilities() {
	$can_edit_movies = static function () {
		return current_user_can( get_post_type_object( MOVIES_DEMO_POST_TYPE )->cap->edit_posts );
	};

	$can_manage_settings = static function () {
		return current_user_can( 'manage_options' );
	};

	$id_property = array(
		'id' => array(
			'type'        => 'integer',
			'description' => __( 'Movie ID.', 'movies-demo' ),
		),
	);

	wp_register_ability(
		'movies-demo/list-movies',
		array(
			'label'               => __( 'List movies', 'movies-demo' ),
			'description'         => __( 'Lists watched movies or the watchlist, optionally filtered by search term, genre, my minimum rating or year.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array(
					'list'       => array(
						'type' => 'string',
						'enum' => MOVIES_DEMO_LISTS,
					),
					'search'     => array( 'type' => 'string' ),
					'genre'      => array( 'type' => 'string' ),
					'min_rating' => array(
						'type'        => 'integer',
						'minimum'     => 1,
						'maximum'     => 10,
						'description' => __( 'Only movies I rated at least this.', 'movies-demo' ),
					),
					'year'       => array( 'type' => 'integer' ),
					'orderby'    => array(
						'type'    => 'string',
						'enum'    => array( 'title', 'my_rating', 'imdb_rating', 'year', 'rated_at', 'watchlist_position' ),
						'default' => 'title',
					),
					'order'      => array(
						'type'    => 'string',
						'enum'    => array( 'asc', 'desc' ),
						'default' => 'asc',
					),
					'per_page'   => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 100,
						'default' => 20,
					),
				),
			),
			'output_schema'       => array(
				'type'  => 'array',
				'items' => movies_demo_movie_schema(),
			),
			'execute_callback'    => static function ( $input = array() ) {
				$input   = (array) $input;
				$filters = array();
				if ( ! empty( $input['list'] ) ) {
					$filters[] = array(
						'field'    => 'list',
						'operator' => 'is',
						'value'    => $input['list'],
					);
				}
				if ( ! empty( $input['min_rating'] ) ) {
					$filters[] = array(
						'field'    => 'my_rating',
						'operator' => 'greaterThanOrEqual',
						'value'    => $input['min_rating'],
					);
				}
				if ( ! empty( $input['year'] ) ) {
					$filters[] = array(
						'field'    => 'year',
						'operator' => 'is',
						'value'    => $input['year'],
					);
				}
				$args = movies_demo_apply_view_filters(
					array(
						'post_type'      => MOVIES_DEMO_POST_TYPE,
						'posts_per_page' => $input['per_page'] ?? 20,
						's'              => $input['search'] ?? '',
						'order'          => $input['order'] ?? 'asc',
					),
					$filters
				);
				if ( ! empty( $input['genre'] ) ) {
					$args['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						'taxonomy' => MOVIES_DEMO_TAXONOMY,
						'field'    => 'name',
						'terms'    => $input['genre'],
					);
				}
				$orderby = $input['orderby'] ?? 'title';
				if ( 'title' === $orderby ) {
					$args['orderby'] = 'title';
				} else {
					$args['meta_key'] = $orderby; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					$args['orderby']  = 'rated_at' === $orderby ? 'meta_value' : 'meta_value_num';
				}
				return array_map( 'movies_demo_format_movie', get_posts( $args ) );
			},
			'permission_callback' => $can_edit_movies,
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'   => true,
					'idempotent' => true,
				),
			),
		)
	);

	wp_register_ability(
		'movies-demo/get-movie',
		array(
			'label'               => __( 'Get movie', 'movies-demo' ),
			'description'         => __( 'Returns a movie with its IMDb details, my rating and when I rated it.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => $id_property,
				'required'   => array( 'id' ),
			),
			'output_schema'       => movies_demo_movie_schema(),
			'execute_callback'    => static function ( $input ) {
				$post = movies_demo_get_movie_post( $input['id'] );
				return is_wp_error( $post ) ? $post : movies_demo_format_movie( $post );
			},
			// Drafts, private and trashed movies of others need more than edit_posts.
			'permission_callback' => static function ( $input ) use ( $can_edit_movies ) {
				return $can_edit_movies() && current_user_can( 'read_post', (int) ( $input['id'] ?? 0 ) );
			},
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'   => true,
					'idempotent' => true,
				),
			),
		)
	);

	wp_register_ability(
		'movies-demo/add-to-watchlist',
		array(
			'label'               => __( 'Add to watchlist', 'movies-demo' ),
			'description'         => __( 'Adds a movie to the watchlist, or to watched movies when given my_rating.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => movies_demo_movie_input_properties(),
				'required'   => array( 'title' ),
			),
			'output_schema'       => movies_demo_movie_schema(),
			'execute_callback'    => static function ( $input ) {
				$input['list'] = $input['list'] ?? 'watchlist';
				$id            = movies_demo_save_movie_input( 0, $input );
				return is_wp_error( $id ) ? $id : movies_demo_format_movie( get_post( $id ) );
			},
			'permission_callback' => $can_edit_movies,
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => false,
				),
			),
		)
	);

	wp_register_ability(
		'movies-demo/update-movie',
		array(
			'label'               => __( 'Update movie', 'movies-demo' ),
			'description'         => __( 'Rates a movie, moves it between lists, or edits its details. Only the given properties change.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array_merge( $id_property, movies_demo_movie_input_properties() ),
				'required'   => array( 'id' ),
			),
			'output_schema'       => movies_demo_movie_schema(),
			'execute_callback'    => static function ( $input ) {
				$post = movies_demo_get_movie_post( $input['id'] );
				if ( is_wp_error( $post ) ) {
					return $post;
				}
				$result = movies_demo_save_movie_input( $post->ID, $input );
				return is_wp_error( $result ) ? $result : movies_demo_format_movie( get_post( $post->ID ) );
			},
			'permission_callback' => static function ( $input ) {
				return current_user_can( 'edit_post', (int) ( $input['id'] ?? 0 ) );
			},
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		)
	);

	wp_register_ability(
		'movies-demo/delete-movie',
		array(
			'label'               => __( 'Delete movie', 'movies-demo' ),
			'description'         => __( 'Moves a movie to the trash, or deletes it permanently when force is true.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'input_schema'        => array(
				'type'       => 'object',
				'properties' => array_merge(
					$id_property,
					array(
						'force' => array(
							'type'        => 'boolean',
							'default'     => false,
							'description' => __( 'Delete permanently instead of moving to the trash.', 'movies-demo' ),
						),
					)
				),
				'required'   => array( 'id' ),
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'id'      => array( 'type' => 'integer' ),
					'deleted' => array( 'type' => 'boolean' ),
					'trashed' => array( 'type' => 'boolean' ),
				),
			),
			'execute_callback'    => static function ( $input ) {
				$post = movies_demo_get_movie_post( $input['id'] );
				if ( is_wp_error( $post ) ) {
					return $post;
				}
				$force  = ! empty( $input['force'] );
				$result = $force ? wp_delete_post( $post->ID, true ) : wp_trash_post( $post->ID );
				return array(
					'id'      => $post->ID,
					'deleted' => $force && (bool) $result,
					'trashed' => ! $force && (bool) $result,
				);
			},
			'permission_callback' => static function ( $input ) {
				return current_user_can( 'delete_post', (int) ( $input['id'] ?? 0 ) );
			},
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'    => false,
					'destructive' => true,
					'idempotent'  => true,
				),
			),
		)
	);

	wp_register_ability(
		'movies-demo/get-settings',
		array(
			'label'               => __( 'Get Movies settings', 'movies-demo' ),
			'description'         => __( 'Lists all Movies app settings with their current values.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'output_schema'       => movies_demo_settings_schema(),
			'execute_callback'    => static function () {
				return movies_demo_get_settings();
			},
			'permission_callback' => $can_manage_settings,
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'   => true,
					'idempotent' => true,
				),
			),
		)
	);

	wp_register_ability(
		'movies-demo/update-settings',
		array(
			'label'               => __( 'Update Movies settings', 'movies-demo' ),
			'description'         => __( 'Changes one or more Movies app settings. Settings not given keep their value. Returns all settings.', 'movies-demo' ),
			'category'            => 'movies-demo',
			'input_schema'        => movies_demo_settings_schema(),
			'output_schema'       => movies_demo_settings_schema(),
			'execute_callback'    => static function ( $input ) {
				$settings = array_merge(
					movies_demo_get_settings(),
					array_intersect_key( (array) $input, movies_demo_default_settings() )
				);
				update_option( MOVIES_DEMO_SETTINGS_OPTION, $settings );
				return movies_demo_get_settings();
			},
			'permission_callback' => $can_manage_settings,
			'meta'                => array(
				'show_in_rest' => true,
				'annotations'  => array(
					'readonly'    => false,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		)
	);
}
