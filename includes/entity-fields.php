<?php
/**
 * The Watchlist page is defined in PHP:
 *
 * - Fields: the Entity Fields API (WordPress 7.2, in Gutenberg today) with
 *   wp_register_entity_fields(). Fields are plain data; ids are REST paths
 *   (`meta.year`, `title.raw`) that DataViews reads without any JavaScript.
 *   What can't be data (the cover's `render`) comes from the
 *   `@movies-demo/watchlist-fields` script module registered with them.
 *   Served at /wp/v2/entity-fields?kind=postType&name=movie.
 * - View: the view config API (WordPress 7.1) with the
 *   `get_entity_view_config_posttype_movie` filter: default view, layouts
 *   and the list of views shown as tabs.
 *   Served at /wp/v2/view-config?kind=postType&name=movie.
 *
 * The Watched movies page does the same thing with fields defined in JS,
 * see src/watched-fields.tsx.
 *
 * @package MoviesDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MOVIES_DEMO_FIELDS_MODULE = '@movies-demo/watchlist-fields';

/**
 * Labels of IMDb title types.
 *
 * @return array<string, string>
 */
function movies_demo_title_type_labels() {
	return array(
		'movie'        => __( 'Movie', 'movies-demo' ),
		'tvSeries'     => __( 'TV series', 'movies-demo' ),
		'tvMiniSeries' => __( 'TV mini series', 'movies-demo' ),
		'tvMovie'      => __( 'TV movie', 'movies-demo' ),
		'tvSpecial'    => __( 'TV special', 'movies-demo' ),
		'tvEpisode'    => __( 'TV episode', 'movies-demo' ),
		'short'        => __( 'Short', 'movies-demo' ),
		'video'        => __( 'Video', 'movies-demo' ),
		'videoGame'    => __( 'Video game', 'movies-demo' ),
		'musicVideo'   => __( 'Music video', 'movies-demo' ),
	);
}

/**
 * Distinct values of a meta key among movies, as DataViews elements.
 *
 * @param string                $key    Meta key.
 * @param array<string, string> $labels Optional labels by value.
 * @return array[]
 */
function movies_demo_meta_elements( $key, $labels = array() ) {
	global $wpdb;
	$cache_key = 'elements_' . $key;
	$values    = wp_cache_get( $cache_key, 'movies-demo' );
	if ( false === $values ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$values = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm
				INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				WHERE p.post_type = %s AND p.post_status = 'publish' AND pm.meta_key = %s AND pm.meta_value != ''
				ORDER BY pm.meta_value",
				MOVIES_DEMO_POST_TYPE,
				$key
			)
		);
		wp_cache_set( $cache_key, $values, 'movies-demo' );
	}
	return array_map(
		static function ( $value ) use ( $labels ) {
			return array(
				'value' => $value,
				'label' => $labels[ $value ] ?? $value,
			);
		},
		$values
	);
}

add_action( 'wp_entity_fields_api_init', 'movies_demo_register_entity_fields' );

/**
 * Register the fields of the `movie` post type.
 */
function movies_demo_register_entity_fields() {
	// Replace the fields core derives from the post type supports with ours,
	// except the featured image: core's field, with its media picker, edits
	// the poster in the editor's sidebar.
	$core_fields = wp_list_pluck( wp_get_registered_entity_fields( 'postType', MOVIES_DEMO_POST_TYPE ), 'id' );
	wp_unregister_entity_fields(
		'postType',
		MOVIES_DEMO_POST_TYPE,
		array_values( array_diff( $core_fields, array( 'featured_media' ) ) )
	);
	wp_update_entity_fields(
		'movies-demo',
		'postType',
		MOVIES_DEMO_POST_TYPE,
		array(
			array(
				'id'          => 'featured_media',
				'label'       => __( 'Poster', 'movies-demo' ),
				'placeholder' => __( 'Set poster', 'movies-demo' ),
			),
		)
	);

	$genres         = get_terms(
		array(
			'taxonomy'   => MOVIES_DEMO_TAXONOMY,
			'hide_empty' => false,
		)
	);
	$genre_elements = is_wp_error( $genres ) ? array() : array_map(
		static function ( $term ) {
			return array(
				'value' => $term->term_id,
				'label' => $term->name,
			);
		},
		$genres
	);

	$number_operators = array( 'greaterThanOrEqual', 'lessThanOrEqual', 'between' );

	wp_register_entity_fields(
		'movies-demo',
		'postType',
		MOVIES_DEMO_POST_TYPE,
		array(
			array(
				// `render` comes from the script module.
				'id'            => 'cover',
				'type'          => 'media',
				'label'         => __( 'Cover', 'movies-demo' ),
				'enableHiding'  => false,
				'enableSorting' => false,
				'filterBy'      => false,
			),
			array(
				'id'                 => 'title.raw',
				'type'               => 'text',
				'label'              => __( 'Title', 'movies-demo' ),
				'enableHiding'       => false,
				'enableGlobalSearch' => true,
				'filterBy'           => false,
			),
			array(
				'id'            => 'excerpt.raw',
				'type'          => 'text',
				'label'         => __( 'Plot', 'movies-demo' ),
				'enableSorting' => false,
				'filterBy'      => false,
			),
			array(
				'id'            => 'genres',
				'type'          => 'array',
				'label'         => __( 'Genres', 'movies-demo' ),
				'elements'      => $genre_elements,
				'enableSorting' => false,
				'filterBy'      => array( 'operators' => array( 'isAny', 'isAll', 'isNone' ) ),
			),
			array(
				'id'            => 'meta.title_type',
				'type'          => 'text',
				'label'         => __( 'Type', 'movies-demo' ),
				'elements'      => movies_demo_meta_elements( 'title_type', movies_demo_title_type_labels() ),
				'enableSorting' => false,
				'filterBy'      => array( 'operators' => array( 'isAny', 'isNone' ) ),
			),
			array(
				'id'       => 'meta.year',
				'type'     => 'integer',
				'label'    => __( 'Year', 'movies-demo' ),
				'format'   => array( 'separatorThousand' => '' ),
				'filterBy' => array( 'operators' => $number_operators ),
			),
			array(
				'id'       => 'meta.runtime',
				'type'     => 'integer',
				'label'    => __( 'Runtime (min)', 'movies-demo' ),
				'filterBy' => array( 'operators' => $number_operators ),
			),
			array(
				'id'       => 'meta.imdb_rating',
				'type'     => 'number',
				'label'    => __( 'IMDb rating', 'movies-demo' ),
				'filterBy' => array( 'operators' => $number_operators ),
			),
			array(
				'id'       => 'meta.metascore',
				'type'     => 'integer',
				'label'    => __( 'Metascore', 'movies-demo' ),
				'filterBy' => array( 'operators' => $number_operators ),
			),
			array(
				'id'            => 'meta.certificate',
				'type'          => 'text',
				'label'         => __( 'Certificate', 'movies-demo' ),
				'elements'      => movies_demo_meta_elements( 'certificate' ),
				'enableSorting' => false,
				'filterBy'      => array( 'operators' => array( 'isAny', 'isNone' ) ),
			),
			array(
				'id'            => 'meta.directors',
				'type'          => 'array',
				'label'         => __( 'Directors', 'movies-demo' ),
				'enableSorting' => false,
				'filterBy'      => false,
			),
			array(
				'id'       => 'meta.watchlist_position',
				'type'     => 'integer',
				'label'    => __( 'Watchlist order', 'movies-demo' ),
				'filterBy' => false,
			),
			// Edited in the block editor's sidebar (see the `form` of the
			// view config below). Every watchlist movie is in the same list
			// and unrated, so the Watchlist page doesn't sort or filter by them.
			array(
				'id'            => 'meta.list',
				'type'          => 'text',
				'label'         => __( 'List', 'movies-demo' ),
				'elements'      => array(
					array(
						'value' => 'watched',
						'label' => __( 'Watched', 'movies-demo' ),
					),
					array(
						'value' => 'watchlist',
						'label' => __( 'Watchlist', 'movies-demo' ),
					),
				),
				'enableSorting' => false,
				'filterBy'      => false,
			),
			array(
				// `render` and `isVisible` come from the script module.
				'id'            => 'meta.my_rating',
				'type'          => 'integer',
				'label'         => __( 'My rating', 'movies-demo' ),
				'elements'      => array_map(
					static function ( $rating ) {
						return array(
							'value' => $rating,
							'label' => (string) $rating,
						);
					},
					range( 10, 1 )
				),
				'enableSorting' => false,
				'filterBy'      => false,
			),
			array(
				'id'            => 'meta.rated_at',
				'type'          => 'date',
				'label'         => __( 'Rated on', 'movies-demo' ),
				'enableSorting' => false,
				'filterBy'      => false,
			),
		),
		MOVIES_DEMO_FIELDS_MODULE
	);
}

add_filter( 'get_entity_view_config_posttype_' . MOVIES_DEMO_POST_TYPE, 'movies_demo_view_config' );

/**
 * View config of the `movie` post type, used by the Watchlist page.
 *
 * @param WP_View_Config_Data $data The view configuration container.
 * @return WP_View_Config_Data
 */
function movies_demo_view_config( $data ) {
	$settings = movies_demo_get_settings();

	$default_layouts = array(
		'grid'  => array(),
		'table' => array(),
	);

	$default_view = array(
		'type'             => $settings['default_layout'],
		'perPage'          => (int) $settings['per_page'],
		'sort'             => array(
			'field'     => 'meta.watchlist_position',
			'direction' => 'asc',
		),
		'titleField'       => 'title.raw',
		'mediaField'       => 'cover',
		'descriptionField' => $settings['show_plot'] ? 'excerpt.raw' : null,
		'fields'           => array( 'meta.imdb_rating', 'meta.year', 'genres', 'meta.runtime' ),
		'filters'          => array(),
		'layout'           => $default_layouts[ $settings['default_layout'] ]['layout'] ?? array(),
	);

	$view_list = array(
		array(
			'title' => __( 'Movies', 'movies-demo' ),
			'slug'  => 'movies',
			'view'  => array(
				'filters' => array(
					array(
						'field'    => 'meta.title_type',
						'operator' => 'isAny',
						'value'    => array( 'movie', 'tvMovie' ),
						'isLocked' => true,
					),
				),
			),
		),
		array(
			'title' => __( 'Series', 'movies-demo' ),
			'slug'  => 'series',
			'view'  => array(
				'filters' => array(
					array(
						'field'    => 'meta.title_type',
						'operator' => 'isAny',
						'value'    => array( 'tvSeries', 'tvMiniSeries' ),
						'isLocked' => true,
					),
				),
			),
		),
		array(
			'title' => __( 'Highly rated', 'movies-demo' ),
			'slug'  => 'highly-rated',
			'view'  => array(
				'sort'    => array(
					'field'     => 'meta.imdb_rating',
					'direction' => 'desc',
				),
				'filters' => array(
					array(
						'field'    => 'meta.imdb_rating',
						'operator' => 'greaterThanOrEqual',
						'value'    => 8,
						'isLocked' => true,
					),
				),
			),
		),
		array(
			'title' => __( 'Short watch', 'movies-demo' ),
			'slug'  => 'short-watch',
			'view'  => array(
				'filters' => array(
					array(
						'field'    => 'meta.runtime',
						'operator' => 'lessThanOrEqual',
						'value'    => 100,
						'isLocked' => true,
					),
				),
			),
		),
	);

	// The block editor's sidebar renders this form with DataForm, from the
	// same fields. Core's default form lists post fields (status, date,
	// slug…) that movies don't register; this replaces it with movie info.
	$form = array(
		'layout' => array( 'type' => 'panel' ),
		'fields' => array(
			// Core's field, shown as core's post form does.
			array(
				'id'     => 'featured_media',
				'layout' => array(
					'type'          => 'regular',
					'labelPosition' => 'none',
				),
			),
			array(
				'id'     => 'excerpt.raw',
				'layout' => array(
					'type'                   => 'panel',
					'labelPosition'          => 'top',
					'showPlaceholderIfEmpty' => true,
				),
			),
			'meta.list',
			'meta.my_rating',
			'meta.rated_at',
			'meta.title_type',
			'meta.year',
			'meta.runtime',
			'meta.certificate',
			'meta.imdb_rating',
			'meta.metascore',
			'meta.directors',
			// Added by the editor.
			'revisions',
		),
	);

	$data->set(
		array(
			'default_view'    => $default_view,
			'default_layouts' => $default_layouts,
			'form'            => $form,
		),
		1
	);
	// Keep the base "All movies" view first.
	$data->merge( array( 'view_list' => $view_list ), 1 );

	return $data;
}
