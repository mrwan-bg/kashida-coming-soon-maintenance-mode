<?php
/**
 * Settings schema, defaults and sanitization.
 *
 * @package Kashida_Coming_Soon_Maintenance_Mode
 */

defined( 'ABSPATH' ) || exit;

class Kcsmm_Settings {

	const OPTION = 'kcsmm_settings';

	private static $cache = null;

	public static function fonts() {
		return array( 'Inter', 'Poppins', 'Roboto', 'Cairo', 'Tajawal', 'IBM Plex Sans Arabic', 'Noto Sans Arabic' );
	}

	public static function weights() {
		return array(
			300 => __( 'Light (300)', 'kashida-coming-soon-maintenance-mode' ),
			400 => __( 'Regular (400)', 'kashida-coming-soon-maintenance-mode' ),
			500 => __( 'Medium (500)', 'kashida-coming-soon-maintenance-mode' ),
			600 => __( 'Semi-Bold (600)', 'kashida-coming-soon-maintenance-mode' ),
			700 => __( 'Bold (700)', 'kashida-coming-soon-maintenance-mode' ),
			800 => __( 'Extra-Bold (800)', 'kashida-coming-soon-maintenance-mode' ),
		);
	}

	public static function positions() {
		return array(
			'center center' => __( 'Center Center', 'kashida-coming-soon-maintenance-mode' ),
			'center top'    => __( 'Center Top', 'kashida-coming-soon-maintenance-mode' ),
			'center bottom' => __( 'Center Bottom', 'kashida-coming-soon-maintenance-mode' ),
			'left center'   => __( 'Left Center', 'kashida-coming-soon-maintenance-mode' ),
			'right center'  => __( 'Right Center', 'kashida-coming-soon-maintenance-mode' ),
		);
	}

	public static function sizes() {
		return array(
			'cover'   => __( 'Cover (Fill)', 'kashida-coming-soon-maintenance-mode' ),
			'contain' => __( 'Contain', 'kashida-coming-soon-maintenance-mode' ),
			'auto'    => __( 'Auto', 'kashida-coming-soon-maintenance-mode' ),
		);
	}

	public static function repeats() {
		return array(
			'no-repeat' => __( 'No Repeat', 'kashida-coming-soon-maintenance-mode' ),
			'repeat'    => __( 'Repeat', 'kashida-coming-soon-maintenance-mode' ),
			'repeat-x'  => __( 'Repeat Horizontally', 'kashida-coming-soon-maintenance-mode' ),
			'repeat-y'  => __( 'Repeat Vertically', 'kashida-coming-soon-maintenance-mode' ),
		);
	}

	public static function directions() {
		return array(
			'to bottom'       => __( 'Top to Bottom', 'kashida-coming-soon-maintenance-mode' ),
			'to top'          => __( 'Bottom to Top', 'kashida-coming-soon-maintenance-mode' ),
			'to right'        => __( 'Left to Right', 'kashida-coming-soon-maintenance-mode' ),
			'to left'         => __( 'Right to Left', 'kashida-coming-soon-maintenance-mode' ),
			'to bottom right' => __( 'Diagonal (Top Left to Bottom Right)', 'kashida-coming-soon-maintenance-mode' ),
			'to bottom left'  => __( 'Diagonal (Top Right to Bottom Left)', 'kashida-coming-soon-maintenance-mode' ),
		);
	}

	/** Background effect types (the order is the gallery order). */
	public static function fx_types() {
		return array( 'none', 'network', 'floating', 'spotlight', 'aurora', 'gradient' );
	}

	public static function socials() {
		return array(
			'facebook'  => 'Facebook',
			'instagram' => 'Instagram',
			'x'         => 'X (Twitter)',
			'linkedin'  => 'LinkedIn',
			'youtube'   => 'YouTube',
			'tiktok'    => 'TikTok',
			'telegram'  => 'Telegram',
		);
	}

	public static function schema() {
		$s = array(
			'enabled'          => array( 't' => 'bool', 'd' => 0 ),
			'design_mode'      => array( 't' => 'enum', 'd' => 'builtin', 'o' => array( 'builtin', 'custom' ) ),
			'custom_page_id'   => array( 't' => 'page', 'd' => 0 ),
			'session_hours'    => array( 't' => 'enum', 'd' => 24, 'o' => array( 12, 24, 72, 168, 'unlimited' ) ),
			'logo_id'          => array( 't' => 'media', 'd' => 0, 'm' => 'image' ),
			'logo_width'       => array( 't' => 'int', 'd' => 280, 'min' => 60, 'max' => 600 ),
			'headline'         => array( 't' => 'text', 'd' => __( 'We’re Under Maintenance', 'kashida-coming-soon-maintenance-mode' ) ),
			'description'      => array( 't' => 'textarea', 'd' => __( 'Our website is currently being updated to bring you a better experience. Please check back soon.', 'kashida-coming-soon-maintenance-mode' ) ),
			'phone'            => array( 't' => 'phone', 'd' => '' ),
			'whatsapp'         => array( 't' => 'phone', 'd' => '' ),
			'email'            => array( 't' => 'email', 'd' => '' ),
			'address'          => array( 't' => 'text', 'd' => '' ),
			'color_text'       => array( 't' => 'color', 'd' => '#FFFFFF' ),
			'color_text_2'     => array( 't' => 'color', 'd' => '#F5F5F5' ),
			'color_card'       => array( 't' => 'color0', 'd' => '' ),
			'color_button'     => array( 't' => 'color', 'd' => '#F05C41' ),
			'color_button_text' => array( 't' => 'color', 'd' => '#FFFFFF' ),
			'color_social'     => array( 't' => 'color', 'd' => '#FFFFFF' ),
			'bg_type'          => array( 't' => 'enum', 'd' => 'color', 'o' => array( 'color', 'gradient', 'image', 'video' ) ),
			'bg_color'         => array( 't' => 'color', 'd' => '#404041' ),
			'grad_1'           => array( 't' => 'color', 'd' => '#F05C41' ),
			'grad_2'           => array( 't' => 'color', 'd' => '#404041' ),
			'grad_dir'         => array( 't' => 'enum', 'd' => 'to bottom right', 'o' => array_keys( self::directions() ) ),
			'bg_image_id'      => array( 't' => 'media', 'd' => 0, 'm' => 'image' ),
			'bg_position'      => array( 't' => 'enum', 'd' => 'center center', 'o' => array_keys( self::positions() ) ),
			'bg_size'          => array( 't' => 'enum', 'd' => 'cover', 'o' => array_keys( self::sizes() ) ),
			'bg_repeat'        => array( 't' => 'enum', 'd' => 'no-repeat', 'o' => array_keys( self::repeats() ) ),
			'overlay_color'    => array( 't' => 'color', 'd' => '#000000' ),
			'overlay_opacity'  => array( 't' => 'int', 'd' => 50, 'min' => 0, 'max' => 100 ),
			'video_source'     => array( 't' => 'enum', 'd' => 'mp4', 'o' => array( 'mp4', 'url' ) ),
			'video_mp4_id'     => array( 't' => 'media', 'd' => 0, 'm' => 'video' ),
			'video_url'        => array( 't' => 'video', 'd' => '', 'l' => __( 'Video URL', 'kashida-coming-soon-maintenance-mode' ) ),
			'video_poster_id'  => array( 't' => 'media', 'd' => 0, 'm' => 'image' ),
			'font_family'      => array( 't' => 'enum', 'd' => 'Tajawal', 'o' => self::fonts() ),
			'font_custom'      => array( 't' => 'font', 'd' => '' ),
			'w_headline'       => array( 't' => 'enum', 'd' => 700, 'o' => array( 300, 400, 500, 600, 700, 800 ) ),
			'w_body'           => array( 't' => 'enum', 'd' => 400, 'o' => array( 300, 400, 500, 600, 700, 800 ) ),
			'w_button'         => array( 't' => 'enum', 'd' => 500, 'o' => array( 300, 400, 500, 600, 700, 800 ) ),
			's_headline'       => array( 't' => 'int', 'd' => 56, 'min' => 28, 'max' => 96 ),
			's_body'           => array( 't' => 'int', 'd' => 20, 'min' => 14, 'max' => 32 ),
			's_button'         => array( 't' => 'int', 'd' => 16, 'min' => 12, 'max' => 24 ),
			'fx_enabled'       => array( 't' => 'bool', 'd' => 0 ),
			'fx_type'          => array( 't' => 'enum', 'd' => 'network', 'o' => self::fx_types() ),
			'fx_color'         => array( 't' => 'color', 'd' => '#FFFFFF' ),
			'fx_color2'        => array( 't' => 'color', 'd' => '#F05C41' ),
			'fx_density'       => array( 't' => 'int', 'd' => 50, 'min' => 1, 'max' => 100 ),
			'fx_speed'         => array( 't' => 'int', 'd' => 50, 'min' => 1, 'max' => 100 ),
			'fx_opacity'       => array( 't' => 'int', 'd' => 60, 'min' => 5, 'max' => 100 ),
			'fx_size'          => array( 't' => 'int', 'd' => 3, 'min' => 1, 'max' => 10 ),
			'fx_mouse'         => array( 't' => 'bool', 'd' => 1 ),
			'fx_strength'      => array( 't' => 'int', 'd' => 50, 'min' => 0, 'max' => 100 ),
			'fx_spot'          => array( 't' => 'int', 'd' => 400, 'min' => 100, 'max' => 900 ),
			'fx_rm'            => array( 't' => 'bool', 'd' => 1 ),
		);
		$s['custom_links'] = array( 't' => 'links', 'd' => array() );
		foreach ( self::socials() as $k => $label ) {
			$s[ 'social_' . $k ] = array( 't' => 'url', 'd' => '', 'l' => $label );
		}
		return $s;
	}

	public static function defaults() {
		$d = array();
		foreach ( self::schema() as $k => $def ) {
			$d[ $k ] = $def['d'];
		}
		return $d;
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved = get_option( self::OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();
			// Migrate the retired one-hour choice to the new 24-hour default.
			if ( isset( $saved['session_hours'] ) && 1 === (int) $saved['session_hours'] ) {
				$saved['session_hours'] = 24;
			}
			self::$cache = wp_parse_args( $saved, self::defaults() );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function reset_cache() {
		self::$cache = null;
	}

	/** Settings API callback: merges only the submitted keys into stored settings. */
	public static function sanitize( $input ) {
		$base = self::all();
		if ( ! is_array( $input ) ) {
			return $base;
		}
		return self::sanitize_partial( $input, $base, true );
	}

	public static function sanitize_partial( array $input, array $base, $report = true ) {
		$out = $base;
		foreach ( self::schema() as $key => $def ) {
			if ( 'links' === $def['t'] ) {
				if ( isset( $input[ $key ] ) && is_array( $input[ $key ] ) ) {
					$out[ $key ] = self::clean_links( $input[ $key ], $report );
				}
				continue;
			}
			if ( ! array_key_exists( $key, $input ) || ! is_scalar( $input[ $key ] ) ) {
				continue;
			}
			$out[ $key ] = self::clean( $key, $def, (string) $input[ $key ], $report );
		}
		return $out;
	}

	public static function link_types() {
		return array(
			'website'  => __( 'Website', 'kashida-coming-soon-maintenance-mode' ),
			'email'    => __( 'Email', 'kashida-coming-soon-maintenance-mode' ),
			'whatsapp' => __( 'WhatsApp', 'kashida-coming-soon-maintenance-mode' ),
			'phone'    => __( 'Phone', 'kashida-coming-soon-maintenance-mode' ),
			'link'     => __( 'Other link', 'kashida-coming-soon-maintenance-mode' ),
		);
	}

	private static function clean_links( array $rows, $report ) {
		$out   = array();
		$types = array_keys( self::link_types() );
		foreach ( $rows as $row ) {
			if ( count( $out ) >= 12 || ! is_array( $row ) || empty( $row['type'] ) || ! isset( $row['value'] ) || ! is_scalar( $row['value'] ) ) {
				continue;
			}
			$type  = (string) $row['type'];
			$value = trim( (string) $row['value'] );
			if ( ! in_array( $type, $types, true ) || '' === $value ) {
				continue;
			}
			$label = isset( $row['label'] ) && is_scalar( $row['label'] ) ? mb_substr( sanitize_text_field( (string) $row['label'] ), 0, 60 ) : '';
			if ( 'email' === $type ) {
				$value = sanitize_email( $value );
				$ok    = is_email( $value );
			} elseif ( in_array( $type, array( 'whatsapp', 'phone' ), true ) ) {
				$value = mb_substr( preg_replace( '/[^0-9+\-\s().]/', '', $value ), 0, 30 );
				$ok    = '' !== preg_replace( '/\D/', '', $value );
			} else {
				$value = esc_url_raw( $value, array( 'http', 'https' ) );
				$ok    = $value && false !== filter_var( $value, FILTER_VALIDATE_URL );
			}
			if ( ! $ok ) {
				self::error( 'custom_links', array( 'l' => __( 'Custom Links', 'kashida-coming-soon-maintenance-mode' ) ), $report );
				continue;
			}
			$out[] = array( 'type' => $type, 'label' => $label, 'value' => $value );
		}
		return $out;
	}

	/** Builds href, icon and target for a custom link row. */
	public static function link_data( array $r ) {
		$types = self::link_types();
		$label = '' !== $r['label'] ? $r['label'] : $types[ $r['type'] ];
		switch ( $r['type'] ) {
			case 'email':
				return array( 'mailto:' . $r['value'], $label, 'email', false );
			case 'phone':
				return array( 'tel:' . preg_replace( '/[^0-9+]/', '', $r['value'] ), $label, 'phone', false );
			case 'whatsapp':
				return array( 'https://wa.me/' . ltrim( preg_replace( '/\D/', '', $r['value'] ), '0' ), $label, 'whatsapp', true );
			case 'website':
				return array( $r['value'], $label, 'globe', true );
		}
		return array( $r['value'], $label, 'link', true );
	}

	private static function error( $key, $def, $report ) {
		if ( $report && function_exists( 'add_settings_error' ) ) {
			$label = isset( $def['l'] ) ? $def['l'] : $key;
			/* translators: %s: field name */
			add_settings_error( 'kcsmm_settings', 'kcsmm_' . $key, sprintf( __( 'The value entered for “%s” is not valid and was not saved.', 'kashida-coming-soon-maintenance-mode' ), $label ) );
		}
	}

	private static function clean( $key, $def, $v, $report ) {
		switch ( $def['t'] ) {
			case 'bool':
				return ( '1' === $v || 'on' === $v ) ? 1 : 0;
			case 'int':
				return max( $def['min'], min( $def['max'], (int) $v ) );
			case 'enum':
				foreach ( $def['o'] as $opt ) {
					if ( (string) $opt === $v ) {
						return $opt;
					}
				}
				return $def['d'];
			case 'text':
				return mb_substr( sanitize_text_field( $v ), 0, 200 );
			case 'textarea':
				if ( 'description' === $key ) {
					return mb_substr( wp_kses_post( $v ), 0, 3000 );
				}
				return mb_substr( sanitize_textarea_field( $v ), 0, 1000 );
			case 'color':
				$c = sanitize_hex_color( trim( $v ) );
				return $c ? strtoupper( $c ) : $def['d'];
			case 'color0':
				$c = sanitize_hex_color( trim( $v ) );
				return $c ? strtoupper( $c ) : '';
			case 'phone':
				return mb_substr( preg_replace( '/[^0-9+\-\s().]/', '', $v ), 0, 30 );
			case 'email':
				$e = sanitize_email( $v );
				return is_email( $e ) ? $e : '';
			case 'url':
				$v = trim( $v );
				if ( '' === $v ) {
					return '';
				}
				$u = esc_url_raw( $v, array( 'http', 'https' ) );
				if ( $u && false !== filter_var( $u, FILTER_VALIDATE_URL ) ) {
					return $u;
				}
				self::error( $key, $def, $report );
				return '';
			case 'video':
				$v = trim( $v );
				if ( '' === $v ) {
					return '';
				}
				if ( self::parse_video( $v ) ) {
					return esc_url_raw( $v, array( 'https', 'http' ) );
				}
				self::error( $key, $def, $report );
				return '';
			case 'font':
				$f = trim( preg_replace( '/\s+/', ' ', preg_replace( '/[^A-Za-z0-9 ]/', '', $v ) ) );
				return mb_substr( $f, 0, 60 );
			case 'media':
				$id = absint( $v );
				if ( ! $id ) {
					return 0;
				}
				if ( 'image' === $def['m'] ) {
					return wp_attachment_is_image( $id ) ? $id : 0;
				}
				return 'video/mp4' === get_post_mime_type( $id ) ? $id : 0;
			case 'page':
				$id = absint( $v );
				if ( $id && 'page' === get_post_type( $id ) && in_array( get_post_status( $id ), array( 'publish', 'draft' ), true ) ) {
					return $id;
				}
				return 0;
		}
		return $def['d'];
	}

	/** Strictly parses YouTube and Vimeo URLs. Returns provider and ID only. */
	public static function parse_video( $url ) {
		$p = wp_parse_url( trim( (string) $url ) );
		if ( empty( $p['host'] ) || empty( $p['scheme'] ) || ! in_array( strtolower( $p['scheme'] ), array( 'http', 'https' ), true ) ) {
			return null;
		}
		$host = strtolower( preg_replace( '/^www\./i', '', $p['host'] ) );
		$path = isset( $p['path'] ) ? $p['path'] : '';
		if ( in_array( $host, array( 'youtube.com', 'm.youtube.com', 'youtube-nocookie.com' ), true ) ) {
			if ( preg_match( '#^/(?:embed|shorts|live|v)/([A-Za-z0-9_-]{11})(?:/|$)#', $path, $m ) ) {
				return array( 'provider' => 'youtube', 'id' => $m[1] );
			}
			if ( '/watch' === $path && ! empty( $p['query'] ) ) {
				parse_str( $p['query'], $q );
				if ( isset( $q['v'] ) && is_string( $q['v'] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', $q['v'] ) ) {
					return array( 'provider' => 'youtube', 'id' => $q['v'] );
				}
			}
		} elseif ( 'youtu.be' === $host && preg_match( '#^/([A-Za-z0-9_-]{11})$#', $path, $m ) ) {
			return array( 'provider' => 'youtube', 'id' => $m[1] );
		} elseif ( in_array( $host, array( 'vimeo.com', 'player.vimeo.com' ), true ) && preg_match( '#^/(?:video/)?(\d{5,12})(?:/|$)#', $path, $m ) ) {
			return array( 'provider' => 'vimeo', 'id' => $m[1] );
		}
		return null;
	}
}
