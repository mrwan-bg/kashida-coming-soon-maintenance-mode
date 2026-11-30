<?php
/**
 * Frontend request handling: access checks, 503 response and Custom Page mode.
 *
 * @package Kashida_Coming_Soon_Maintenance_Mode
 */

defined( 'ABSPATH' ) || exit;

class Kcsmm_Request {

	private static $force_503 = false;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'handle_token' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'handle' ), 0 );
		add_filter( 'rest_authentication_errors', array( __CLASS__, 'restrict_rest_api' ), 99 );
		add_filter( 'rest_post_dispatch', array( __CLASS__, 'rest_maintenance_headers' ), 10, 3 );
		add_filter( 'status_header', array( __CLASS__, 'keep_503' ), 9999, 4 );
	}

	public static function is_enabled() {
		return (bool) Kcsmm_Settings::get( 'enabled' );
	}

	public static function can_bypass() {
		$cap = apply_filters( 'kcsmm_bypass_capability', 'manage_options' );
		return is_user_logged_in() && current_user_can( $cap );
	}

	/** Blocks public REST API access while maintenance is active, but preserves administrator and client-preview access. */
	public static function restrict_rest_api( $result ) {
		if ( ! self::is_enabled() || is_customize_preview() || apply_filters( 'kcsmm_skip_maintenance', false ) ) {
			return $result;
		}

		// Do not replace authentication errors raised by WordPress or another plugin.
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( is_admin() || self::can_bypass() ) {
			return $result;
		}

		if ( Kcsmm_Access::has_valid_session() ) {
			self::no_cache();
			return $result;
		}

		$retry_after = (int) apply_filters( 'kcsmm_retry_after', 3600 );
		return new WP_Error(
			'kcsmm_maintenance',
			__( 'Service temporarily unavailable.', 'kashida-coming-soon-maintenance-mode' ),
			array(
				'status'      => 503,
				'retry_after' => max( 60, $retry_after ),
			)
		);
	}

	/** Adds temporary-outage headers to the REST error response. */
	public static function rest_maintenance_headers( $response, $server, $request ) {
		if ( $response instanceof WP_REST_Response ) {
			$data = $response->get_data();
			if ( is_array( $data ) && isset( $data['code'] ) && 'kcsmm_maintenance' === $data['code'] ) {
				$response->header( 'Retry-After', (string) max( 60, (int) apply_filters( 'kcsmm_retry_after', 3600 ) ) );
				$response->header( 'Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private' );
				$response->header( 'X-Robots-Tag', 'noindex, nofollow, noarchive' );
			}
		}
		return $response;
	}

	private static function is_frontend_request() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		return true;
	}

	private static function no_cache() {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin integration constant.
		}
		if ( ! defined( 'DONOTCACHEOBJECT' ) ) {
			define( 'DONOTCACHEOBJECT', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin integration constant.
		}
		if ( ! defined( 'DONOTCACHEDB' ) ) {
			define( 'DONOTCACHEDB', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin integration constant.
		}
		if ( ! defined( 'DONOTMINIFY' ) ) {
			define( 'DONOTMINIFY', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin integration constant.
		}
		if ( ! defined( 'DONOTCDN' ) ) {
			define( 'DONOTCDN', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Standard cache-plugin integration constant.
		}
		nocache_headers();
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
		header( 'Vary: Cookie', false );
	}

	/** Exchanges a valid secret link for a session and removes the token from the URL. */
	public static function handle_token() {
		if ( ! self::is_frontend_request() || ! self::is_enabled() ) {
			return;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : 'GET';
		if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}
		if ( ! isset( $_GET[ Kcsmm_Access::PARAM ] ) || ! is_string( $_GET[ Kcsmm_Access::PARAM ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the secret token is the credential.
			return;
		}
		$token = sanitize_text_field( wp_unslash( $_GET[ Kcsmm_Access::PARAM ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'kcsmm_fail_' . md5( $ip );
		$bad = (int) get_transient( $key );
		if ( $bad >= 10 ) {
			return; // Too many invalid attempts from this address; ignore the token for a while.
		}
		if ( ! Kcsmm_Access::verify_token( $token ) ) {
			set_transient( $key, $bad + 1, 15 * MINUTE_IN_SECONDS );
			return;
		}
		delete_transient( $key );
		Kcsmm_Access::issue_session();
		self::no_cache();

		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$uri  = remove_query_arg( Kcsmm_Access::PARAM, $uri );
		$home = wp_parse_url( home_url( '/' ) );
		$base = $home['scheme'] . '://' . $home['host'] . ( ! empty( $home['port'] ) ? ':' . $home['port'] : '' );
		if ( 0 !== strpos( $uri, '/' ) ) {
			$uri = '/' . $uri;
		}
		wp_safe_redirect( $base . $uri, 302 );
		exit;
	}

	public static function handle() {
		if ( ! self::is_frontend_request() || ! self::is_enabled() ) {
			return;
		}
		if ( is_customize_preview() || apply_filters( 'kcsmm_skip_maintenance', false ) ) {
			return;
		}
		if ( self::can_bypass() ) {
			return;
		}
		if ( Kcsmm_Access::has_valid_session() ) {
			self::no_cache();
			return;
		}
		self::serve_maintenance();
	}

	private static function send_503_headers() {
		self::$force_503 = true;
		status_header( 503 );
		self::no_cache();
		header( 'Retry-After: ' . (int) apply_filters( 'kcsmm_retry_after', 3600 ) );
	}

	public static function keep_503( $header, $code, $description, $protocol ) {
		if ( self::$force_503 ) {
			return $protocol . ' 503 Service Unavailable';
		}
		return $header;
	}

	private static function serve_maintenance() {
		self::send_503_headers();

		if ( is_feed() ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html__( 'Service temporarily unavailable.', 'kashida-coming-soon-maintenance-mode' );
			exit;
		}

		$s = Kcsmm_Settings::all();
		if ( 'custom' === $s['design_mode'] && self::custom_page_ok( $s['custom_page_id'] ) ) {
			self::prepare_custom_page( (int) $s['custom_page_id'] );
			return; // WordPress continues with the normal template for the page.
		}

		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		Kcsmm_Renderer::output( $s );
		exit;
	}

	public static function custom_page_ok( $id ) {
		return $id && 'page' === get_post_type( $id ) && 'publish' === get_post_status( $id );
	}

	/** Replaces the main query with the selected page so the theme/builder renders it natively. */
	private static function prepare_custom_page( $id ) {
		global $wp_query;
		remove_action( 'template_redirect', 'redirect_canonical' );
		remove_action( 'template_redirect', 'wp_old_slug_redirect' );
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );

		$wp_query->query(
			array(
				'page_id'        => $id,
				'post_type'      => 'page',
				'post_status'    => 'publish',
				'no_found_rows'  => true,
			)
		);
		$wp_query->is_404 = false;
		status_header( 503 );
	}
}
