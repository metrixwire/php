<?php
/**
 * Request + database query tracing.
 *
 * @package MetrixWire\APM
 */

declare(strict_types=1);

namespace MetrixWire\APM;

use MetrixWire\MetrixWire;

defined( 'ABSPATH' ) || exit;

/**
 * Opens a trace as early as `plugins_loaded` allows, harvests $wpdb->queries
 * (populated only when SAVEQUERIES is on) and flushes on `shutdown`.
 */
final class Tracer {

	private Connection $connection;

	public function __construct( Connection $connection ) {
		$this->connection = $connection;
	}

	/**
	 * Turn on WordPress's query log for this request.
	 *
	 * WordPress never defines SAVEQUERIES itself, so a plugin that loads early
	 * can — and the log then covers every query from here on. Only when this
	 * site is actually tracing and the administrator hasn't opted out, and never
	 * over a wp-config.php that already decided either way.
	 */
	public static function enable_query_capture( Connection $connection ): void {
		if ( defined( 'SAVEQUERIES' ) || ! $connection->is_tracing() || ! $connection->capture_queries() ) {
			return;
		}

		define( 'SAVEQUERIES', true );
	}

	/**
	 * Where query capture stands: `on`, `off` (switched off in Settings) or
	 * `blocked` (wp-config.php, or another plugin, set SAVEQUERIES to false).
	 */
	public static function capture_state( Connection $connection ): string {
		if ( defined( 'SAVEQUERIES' ) ) {
			return SAVEQUERIES ? 'on' : 'blocked';
		}

		return $connection->capture_queries() && $connection->is_tracing() ? 'on' : 'off';
	}

	/** The environment this site reports: wp-config constant, then env var, then WordPress's own environment type. */
	private static function environment(): string {
		if ( defined( 'METRIXWIRE_ENVIRONMENT' ) ) {
			return (string) METRIXWIRE_ENVIRONMENT;
		}

		$from_env = getenv( 'METRIXWIRE_ENVIRONMENT' );

		return is_string( $from_env ) && '' !== $from_env ? $from_env : wp_get_environment_type();
	}

	public function register(): void {
		// Every value comes from Connection, which already resolves wp-config.php
		// constants over saved options — so a constant-configured site and a
		// plugin-connected one trace identically.
		MetrixWire::init(
			array(
				'apiKey'   => $this->connection->api_key(),
				'endpoint' => $this->connection->endpoint(),
				'enabled'  => $this->connection->is_tracing(),
				// A staging copy that sets WP_ENVIRONMENT_TYPE (or METRIXWIRE_ENVIRONMENT) reports as such.
				'environment' => self::environment(),
			)
		);

		if ( ! MetrixWire::isEnabled() ) {
			return;
		}

		$method = $this->request_method();
		MetrixWire::startTrace( $method . ' ' . $this->request_path(), $method );

		add_action( 'shutdown', $this->flush( ... ), PHP_INT_MAX );
	}

	public function flush(): void {
		global $wpdb;

		if ( isset( $wpdb->queries ) && is_array( $wpdb->queries ) ) {
			foreach ( $wpdb->queries as $query ) {
				// $query = [ sql, duration_seconds, caller, ... ].
				$sql = isset( $query[0] ) ? (string) $query[0] : '';

				if ( '' !== $sql ) {
					MetrixWire::addSpan( 'db_query', $sql, isset( $query[1] ) ? (float) $query[1] * 1000 : 0.0 );
				}
			}
		}

		// A fatal error ends the request in WordPress's own error handler; the
		// last error is the only place it is still visible.
		$error = error_get_last();
		if ( null !== $error && in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ), true ) ) {
			MetrixWire::captureFatalError( $error );
			MetrixWire::endTrace( 500 );
		} else {
			MetrixWire::endTrace();
		}
		MetrixWire::flush();
	}

	private function request_method(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request metadata, not form input.
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'get';

		return '' !== $method ? strtoupper( $method ) : 'GET';
	}

	private function request_path(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request metadata, not form input.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';

		return (string) ( wp_parse_url( $uri, PHP_URL_PATH ) ?: '/' );
	}
}
