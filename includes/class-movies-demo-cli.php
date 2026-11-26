<?php
/**
 * WP-CLI commands: import the IMDb dump in data/ into WordPress.
 *
 * @package MoviesDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage the Movies Demo data.
 */
class Movies_Demo_CLI {

	/**
	 * Imports movies from the IMDb dump, with their covers as featured images.
	 *
	 * Re-running updates the movies already imported (matched by IMDb id).
	 *
	 * ## OPTIONS
	 *
	 * [--file=<file>]
	 * : The dump to import. Covers are read relative to it. Defaults to
	 * data/movies.json in the plugin folder.
	 *
	 * [--list=<list>]
	 * : Only import one list.
	 * ---
	 * options:
	 *   - watched
	 *   - watchlist
	 * ---
	 *
	 * [--limit=<number>]
	 * : Import at most this many movies.
	 *
	 * [--skip-covers]
	 * : Don't add covers to the media library.
	 *
	 * ## EXAMPLES
	 *
	 *     wp movies-demo import
	 *     wp movies-demo import --list=watchlist --limit=50
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Options.
	 */
	public function import( $args, $assoc_args ) {
		$file = $assoc_args['file'] ?? MOVIES_DEMO_DIR . '/data/movies.json';
		if ( ! is_readable( $file ) ) {
			WP_CLI::error( "Can't read $file" );
		}

		$dump = json_decode( file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( ! is_array( $dump ) || empty( $dump['movies'] ) ) {
			WP_CLI::error( "No movies in $file" );
		}

		$movies = $dump['movies'];
		if ( ! empty( $assoc_args['list'] ) ) {
			$movies = array_values(
				array_filter(
					$movies,
					static function ( $movie ) use ( $assoc_args ) {
						return $movie['list'] === $assoc_args['list'];
					}
				)
			);
		}
		if ( ! empty( $assoc_args['limit'] ) ) {
			$movies = array_slice( $movies, 0, (int) $assoc_args['limit'] );
		}

		$covers_dir  = dirname( $file );
		$skip_covers = ! empty( $assoc_args['skip-covers'] );

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// Covers are small already: skip generating image sub-sizes, which
		// makes importing hundreds of them much faster.
		add_filter( 'intermediate_image_sizes_advanced', '__return_empty_array' );
		add_filter( 'big_image_size_threshold', '__return_false' );
		wp_defer_term_counting( true );

		$created  = 0;
		$updated  = 0;
		$covers   = 0;
		$progress = \WP_CLI\Utils\make_progress_bar( 'Importing movies', count( $movies ) );

		foreach ( $movies as $movie ) {
			$post_id = $this->find_movie( $movie['imdbId'] );
			$result  = $this->save_movie( $movie, $post_id );

			if ( is_wp_error( $result ) ) {
				WP_CLI::warning( "{$movie['imdbId']}: " . $result->get_error_message() );
				$progress->tick();
				continue;
			}

			if ( $post_id ) {
				++$updated;
			} else {
				++$created;
			}

			if ( ! $skip_covers && ! has_post_thumbnail( $result ) && ! empty( $movie['cover'] ) ) {
				if ( $this->attach_cover( $result, $covers_dir . '/' . $movie['cover'], $movie['title'] ) ) {
					++$covers;
				}
			}

			$progress->tick();
		}

		$progress->finish();
		wp_defer_term_counting( false );
		wp_cache_delete( 'elements_title_type', 'movies-demo' );
		wp_cache_delete( 'elements_certificate', 'movies-demo' );

		WP_CLI::success( sprintf( 'Imported %d movies (%d new, %d updated), %d covers.', $created + $updated, $created, $updated, $covers ) );
	}

	/**
	 * Deletes all movies, their covers and genres.
	 *
	 * ## OPTIONS
	 *
	 * [--yes]
	 * : Don't ask for confirmation.
	 *
	 * @param array $args       Positional args.
	 * @param array $assoc_args Options.
	 */
	public function clear( $args, $assoc_args ) {
		WP_CLI::confirm( 'Delete all movies, their covers and genres?', $assoc_args );

		$ids = get_posts(
			array(
				'post_type'      => MOVIES_DEMO_POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$thumbnail = get_post_thumbnail_id( $id );
			if ( $thumbnail ) {
				wp_delete_attachment( $thumbnail, true );
			}
			wp_delete_post( $id, true );
		}

		$terms = get_terms(
			array(
				'taxonomy'   => MOVIES_DEMO_TAXONOMY,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term_id ) {
			wp_delete_term( $term_id, MOVIES_DEMO_TAXONOMY );
		}

		WP_CLI::success( sprintf( 'Deleted %d movies.', count( $ids ) ) );
	}

	/**
	 * Find an imported movie by IMDb id.
	 *
	 * @param string $imdb_id IMDb id.
	 * @return int Post ID, or 0.
	 */
	private function find_movie( $imdb_id ) {
		$ids = get_posts(
			array(
				'post_type'      => MOVIES_DEMO_POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => 'imdb_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $imdb_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return $ids ? (int) $ids[0] : 0;
	}

	/**
	 * Create or update a movie post from a dump entry.
	 *
	 * @param array $movie   Dump entry.
	 * @param int   $post_id Existing post ID, or 0.
	 * @return int|WP_Error Post ID.
	 */
	private function save_movie( $movie, $post_id ) {
		$plot    = (string) ( $movie['plot'] ?? '' );
		$content = $plot ? "<!-- wp:paragraph -->\n<p>" . esc_html( $plot ) . "</p>\n<!-- /wp:paragraph -->" : '';

		$postarr = array(
			'ID'           => $post_id,
			'post_type'    => MOVIES_DEMO_POST_TYPE,
			'post_status'  => 'publish',
			'post_title'   => $movie['title'],
			'post_excerpt' => $plot,
			'post_content' => $content,
			'meta_input'   => array(
				'list'               => $movie['list'],
				'imdb_id'            => $movie['imdbId'],
				'original_title'     => (string) ( $movie['originalTitle'] ?? '' ),
				'title_type'         => (string) ( $movie['type'] ?? '' ),
				'year'               => (int) ( $movie['year'] ?? 0 ),
				'release_date'       => (string) ( $movie['releaseDate'] ?? '' ),
				'runtime'            => (int) ( $movie['runtimeMinutes'] ?? 0 ),
				'certificate'        => (string) ( $movie['certificate'] ?? '' ),
				'imdb_rating'        => (float) ( $movie['imdbRating'] ?? 0 ),
				'imdb_votes'         => (int) ( $movie['imdbVotes'] ?? 0 ),
				'metascore'          => (int) ( $movie['metascore'] ?? 0 ),
				'my_rating'          => (int) ( $movie['myRating'] ?? 0 ),
				'rated_at'           => (string) ( $movie['ratedAt'] ?? '' ),
				'watchlist_position' => (int) ( $movie['watchlistPosition'] ?? 0 ),
				'directors'          => array_values( (array) ( $movie['directors'] ?? array() ) ),
				'stars'              => array_values( (array) ( $movie['stars'] ?? array() ) ),
			),
		);

		// Watched movies are dated when I rated them.
		if ( ! empty( $movie['ratedAt'] ) ) {
			$postarr['post_date']     = $movie['ratedAt'] . ' 12:00:00';
			$postarr['post_date_gmt'] = $movie['ratedAt'] . ' 12:00:00';
		}

		$result = $post_id ? wp_update_post( $postarr, true ) : wp_insert_post( $postarr, true );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		wp_set_object_terms( $result, (array) ( $movie['genres'] ?? array() ), MOVIES_DEMO_TAXONOMY );

		return (int) $result;
	}

	/**
	 * Add a cover image to the media library and set it as featured image.
	 *
	 * @param int    $post_id Movie post ID.
	 * @param string $path    Cover file.
	 * @param string $title   Movie title.
	 * @return bool
	 */
	private function attach_cover( $post_id, $path, $title ) {
		if ( ! is_readable( $path ) ) {
			return false;
		}

		// media_handle_sideload() moves the file: give it a copy.
		$tmp = wp_tempnam( basename( $path ) );
		copy( $path, $tmp );

		$attachment_id = media_handle_sideload(
			array(
				'name'     => basename( $path ),
				'tmp_name' => $tmp,
			),
			$post_id,
			/* translators: %s: movie title. */
			sprintf( __( '%s cover', 'movies-demo' ), $title )
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $tmp );
			WP_CLI::warning( "$title: " . $attachment_id->get_error_message() );
			return false;
		}

		update_post_meta( $attachment_id, '_wp_attachment_image_alt', $title );
		set_post_thumbnail( $post_id, $attachment_id );
		return true;
	}
}

WP_CLI::add_command( 'movies-demo', 'Movies_Demo_CLI' );
