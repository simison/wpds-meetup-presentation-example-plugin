<?php
/**
 * Plugin settings, stored in a single option and exposed through
 * /wp/v2/settings so the Settings screen can read and save it with the
 * core-data package.
 *
 * @package MoviesDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const MOVIES_DEMO_SETTINGS_OPTION = 'movies_demo_settings';

/**
 * Settings schema, shared by register_setting() and the abilities.
 *
 * @return array
 */
function movies_demo_settings_schema() {
	return array(
		'type'                 => 'object',
		'additionalProperties' => false,
		'properties'           => array(
			'default_layout' => array(
				'type'        => 'string',
				'enum'        => array( 'grid', 'table' ),
				'description' => __( 'Layout both movie lists open in.', 'movies-demo' ),
			),
			'per_page'       => array(
				'type'        => 'integer',
				'minimum'     => 6,
				'maximum'     => 100,
				'description' => __( 'Movies shown per page.', 'movies-demo' ),
			),
			'show_plot'      => array(
				'type'        => 'boolean',
				'description' => __( 'Whether to show the plot under each title.', 'movies-demo' ),
			),
			'min_rating'     => array(
				'type'        => 'integer',
				'minimum'     => 1,
				'maximum'     => 10,
				'description' => __( 'Lowest rating the Watched movies list shows by default.', 'movies-demo' ),
			),
		),
	);
}

/**
 * Default settings.
 *
 * @return array
 */
function movies_demo_default_settings() {
	return array(
		'default_layout' => 'grid',
		'per_page'       => 24,
		'show_plot'      => false,
		'min_rating'     => 1,
	);
}

/**
 * Current settings merged with defaults.
 *
 * @return array
 */
function movies_demo_get_settings() {
	$saved = get_option( MOVIES_DEMO_SETTINGS_OPTION, array() );
	return array_merge( movies_demo_default_settings(), is_array( $saved ) ? $saved : array() );
}

add_action( 'init', 'movies_demo_register_settings' );

/**
 * Register the setting with a REST schema.
 */
function movies_demo_register_settings() {
	register_setting(
		'options',
		MOVIES_DEMO_SETTINGS_OPTION,
		array(
			'type'              => 'object',
			'default'           => movies_demo_default_settings(),
			'sanitize_callback' => 'movies_demo_sanitize_settings',
			'show_in_rest'      => array( 'schema' => movies_demo_settings_schema() ),
		)
	);
}

/**
 * Keep only known settings with valid values, whichever way they're saved
 * (REST, abilities or options.php). Invalid values fall back to the
 * current or default value.
 *
 * @param mixed $value Settings to save.
 * @return array
 */
function movies_demo_sanitize_settings( $value ) {
	$schema   = movies_demo_settings_schema()['properties'];
	$settings = movies_demo_get_settings();
	foreach ( (array) $value as $key => $setting ) {
		if ( ! isset( $schema[ $key ] ) ) {
			continue;
		}
		$setting = rest_sanitize_value_from_schema( $setting, $schema[ $key ], $key );
		if ( true === rest_validate_value_from_schema( $setting, $schema[ $key ], $key ) ) {
			$settings[ $key ] = $setting;
		}
	}
	return array_intersect_key( $settings, movies_demo_default_settings() );
}

add_filter( 'option_' . MOVIES_DEMO_SETTINGS_OPTION, 'movies_demo_fill_settings_defaults' );

/**
 * Keep partially saved settings complete for REST consumers.
 *
 * @param mixed $value Option value.
 * @return array
 */
function movies_demo_fill_settings_defaults( $value ) {
	return array_merge( movies_demo_default_settings(), is_array( $value ) ? $value : array() );
}
