<?php
/**
 * Built-in maintenance template renderer. Used by the public page and the Live Preview.
 *
 * @package Kashida_Coming_Soon_Maintenance_Mode
 */

defined( 'ABSPATH' ) || exit;

class Kcsmm_Renderer {

	public static function font_name( array $s ) {
		return '' !== $s['font_custom'] ? $s['font_custom'] : $s['font_family'];
	}

	public static function font_url( array $s ) {
		$name    = self::font_name( $s );
		$weights = array_unique( array_map( 'intval', array( $s['w_headline'], $s['w_body'], $s['w_button'] ) ) );
		sort( $weights );
		return 'https://fonts.googleapis.com/css2?family=' . rawurlencode( $name ) . ':wght@' . implode( ';', $weights ) . '&display=swap';
	}

	/** Registers and prints frontend styles through the WordPress enqueue system. */
	private static function print_styles( array $s ) {
		$font_name = self::font_name( $s );
		if ( '' !== $font_name ) {
			wp_register_style( 'kcsmm-google-font', self::font_url( $s ), array(), KCSMM_VERSION );
			wp_enqueue_style( 'kcsmm-google-font' );
		}

		$fx_deps = array();
		if ( self::fx_active( $s ) ) {
			wp_register_style( 'kcsmm-effects', KCSMM_URL . 'assets/css/effects.css', array(), KCSMM_VERSION );
			wp_enqueue_style( 'kcsmm-effects' );
			$fx_deps[] = 'kcsmm-effects';
		}

		wp_register_style( 'kcsmm-frontend', KCSMM_URL . 'assets/css/frontend.css', array(), KCSMM_VERSION );
		wp_enqueue_style( 'kcsmm-frontend' );
		wp_print_styles( array_merge( '' !== $font_name ? array( 'kcsmm-google-font' ) : array(), $fx_deps, array( 'kcsmm-frontend' ) ) );
	}

	private static $preview = false;

	/** Effects load on the public page only when enabled; the Live Preview always loads the engine. */
	private static function fx_active( array $s ) {
		return self::$preview || ( ! empty( $s['fx_enabled'] ) && 'none' !== $s['fx_type'] );
	}

	/** Effect configuration for the JavaScript engine (values are already sanitised). */
	public static function fx_config( array $s ) {
		return array(
			'enabled'  => ! empty( $s['fx_enabled'] ) ? 1 : 0,
			'type'     => $s['fx_type'],
			'color'    => $s['fx_color'],
			'color2'   => $s['fx_color2'],
			'density'  => (int) $s['fx_density'],
			'speed'    => (int) $s['fx_speed'],
			'opacity'  => (int) $s['fx_opacity'],
			'size'     => (int) $s['fx_size'],
			'mouse'    => ! empty( $s['fx_mouse'] ) ? 1 : 0,
			'strength' => (int) $s['fx_strength'],
			'spot'     => (int) $s['fx_spot'],
			'rm'       => ! empty( $s['fx_rm'] ) ? 1 : 0,
		);
	}

	private static function css_vars( array $s ) {
		$name = self::font_name( $s );
		$h    = (int) $s['s_headline'];
		$b    = (int) $s['s_body'];
		$v    = array(
			'--kt'    => $s['color_text'],
			'--kt2'   => $s['color_text_2'],
			'--kcard' => '' !== $s['color_card'] ? $s['color_card'] : 'transparent',
			'--kbtn'  => $s['color_button'],
			'--kbtnt' => $s['color_button_text'],
			'--ksocial' => $s['color_social'],
			'--kfont' => '"' . $name . '", system-ui, -apple-system, "Segoe UI", sans-serif',
			'--kwh'   => (int) $s['w_headline'],
			'--kwb'   => (int) $s['w_body'],
			'--kwbt'  => (int) $s['w_button'],
			'--ksh'   => 'clamp(' . max( 26, (int) round( $h * 0.55 ) ) . 'px, 8vw, ' . $h . 'px)',
			'--ksb'   => 'clamp(' . max( 14, (int) round( $b * 0.8 ) ) . 'px, 3.2vw, ' . $b . 'px)',
			'--ksbt'  => (int) $s['s_button'] . 'px',
			'--klogo' => (int) $s['logo_width'] . 'px',
		);
		$css  = '';
		foreach ( $v as $k => $val ) {
			$css .= $k . ':' . $val . ';';
		}
		// Values are whitelisted/validated hex colours, integers or a sanitised font name.
		return $css;
	}

	private static function bg_css( array $s ) {
		switch ( $s['bg_type'] ) {
			case 'gradient':
				return 'background:linear-gradient(' . $s['grad_dir'] . ',' . $s['grad_1'] . ',' . $s['grad_2'] . ');';
			case 'image':
				$url = $s['bg_image_id'] ? wp_get_attachment_image_url( $s['bg_image_id'], 'full' ) : '';
				return 'background-color:' . $s['bg_color'] . ';' . ( $url ? 'background-image:url(' . esc_url( $url ) . ');background-position:' . $s['bg_position'] . ';background-size:' . $s['bg_size'] . ';background-repeat:' . $s['bg_repeat'] . ';' : '' );
			case 'video':
				$pid = $s['video_poster_id'] ? $s['video_poster_id'] : $s['bg_image_id'];
				$url = $pid ? wp_get_attachment_image_url( $pid, 'full' ) : '';
				return 'background-color:' . $s['bg_color'] . ';' . ( $url ? 'background-image:url(' . esc_url( $url ) . ');background-position:center center;background-size:cover;background-repeat:no-repeat;' : '' );
		}
		return 'background:' . $s['bg_color'] . ';';
	}

	private static function video_markup( array $s ) {
		if ( 'video' !== $s['bg_type'] ) {
			return '';
		}
		$pid    = $s['video_poster_id'] ? $s['video_poster_id'] : $s['bg_image_id'];
		$poster = $pid ? wp_get_attachment_image_url( $pid, 'full' ) : '';
		if ( 'url' === $s['video_source'] && $s['video_url'] ) {
			$v = Kcsmm_Settings::parse_video( $s['video_url'] );
			if ( ! $v ) {
				return '';
			}
			if ( 'youtube' === $v['provider'] ) {
				$src = 'https://www.youtube-nocookie.com/embed/' . $v['id'] . '?autoplay=1&mute=1&loop=1&playlist=' . $v['id'] . '&controls=0&playsinline=1&modestbranding=1&rel=0&disablekb=1';
			} else {
				$src = 'https://player.vimeo.com/video/' . $v['id'] . '?background=1&autoplay=1&muted=1&loop=1&byline=0&title=0';
			}
			return '<div class="kcsmm-video" aria-hidden="true"><iframe title="' . esc_attr__( 'Background video', 'kashida-coming-soon-maintenance-mode' ) . '" data-src="' . esc_url( $src ) . '" allow="autoplay; encrypted-media" referrerpolicy="strict-origin-when-cross-origin" tabindex="-1" loading="lazy" sandbox="allow-scripts allow-same-origin"></iframe></div>';
		}
		if ( 'mp4' === $s['video_source'] && $s['video_mp4_id'] ) {
			$url = wp_get_attachment_url( $s['video_mp4_id'] );
			if ( $url ) {
				return '<div class="kcsmm-video" aria-hidden="true"><video muted loop playsinline preload="none" tabindex="-1"' . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . ' data-src="' . esc_url( $url ) . '"></video></div>';
			}
		}
		return '';
	}

	private static function contacts( array $s ) {
		$items = array();
		if ( '' !== $s['phone'] ) {
			$items[] = array( 'tel:' . preg_replace( '/[^0-9+]/', '', $s['phone'] ), __( 'Call', 'kashida-coming-soon-maintenance-mode' ), 'phone', false );
		}
		if ( '' !== $s['whatsapp'] ) {
			$digits = ltrim( preg_replace( '/\D/', '', $s['whatsapp'] ), '0' );
			if ( '' !== $digits ) {
				$items[] = array( 'https://wa.me/' . $digits, __( 'WhatsApp', 'kashida-coming-soon-maintenance-mode' ), 'whatsapp', true );
			}
		}
		if ( '' !== $s['email'] ) {
			$items[] = array( 'mailto:' . $s['email'], __( 'Email', 'kashida-coming-soon-maintenance-mode' ), 'email', false );
		}
		if ( '' !== $s['address'] ) {
			$items[] = array( 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $s['address'] ), __( 'Location', 'kashida-coming-soon-maintenance-mode' ), 'location', true );
		}
		return $items;
	}

	public static function html( array $s, $is_preview = false ) {
		self::$preview = (bool) $is_preview;
		$fx    = self::fx_active( $s );
		$logo  = $s['logo_id'] ? wp_get_attachment_image_url( $s['logo_id'], 'full' ) : '';
		$name  = self::font_name( $s );
		$title = get_bloginfo( 'name' ) . ' – ' . $s['headline'];

		ob_start();
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="referrer" content="no-referrer">
<title><?php echo esc_html( $title ); ?></title>
<?php if ( '' !== $name ) : ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<?php endif; ?>
<?php self::print_styles( $s ); ?>
</head>
<body class="kcsmm<?php echo $is_preview ? ' kcsmm-is-preview' : ''; ?><?php echo empty( $s['fx_rm'] ) ? ' kcsmm-full-motion' : ''; ?>" style="<?php echo esc_attr( self::css_vars( $s ) ); ?>">
<div class="kcsmm-bg" style="<?php echo esc_attr( self::bg_css( $s ) ); ?>"></div>
<?php echo self::video_markup( $s ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built. ?>
		<?php if ( in_array( $s['bg_type'], array( 'image', 'video' ), true ) ) : ?>
<div class="kcsmm-overlay" style="<?php echo esc_attr( 'background:' . $s['overlay_color'] . ';opacity:' . ( (int) $s['overlay_opacity'] / 100 ) ); ?>"></div>
<?php endif; ?>
<?php if ( $fx ) : ?>
<div class="kcsmm-fx" id="kcsmm-fx" aria-hidden="true" data-fx="<?php echo esc_attr( wp_json_encode( self::fx_config( $s ) ) ); ?>"<?php echo $is_preview ? ' data-preview="1"' : ''; ?>></div>
<?php endif; ?>
<main class="kcsmm-main">
	<div class="kcsmm-card">
		<?php if ( $logo ) : ?>
		<img class="kcsmm-logo" src="<?php echo esc_url( $logo ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
		<?php endif; ?>
		<h1 class="kcsmm-headline"><?php echo esc_html( $s['headline'] ); ?></h1>
		<?php if ( '' !== $s['description'] ) : ?>
		<div class="kcsmm-text"><?php echo wpautop( wp_kses_post( $s['description'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized with wp_kses_post. ?></div>
		<?php endif; ?>
		<?php $contacts = self::contacts( $s ); ?>
		<?php if ( $contacts ) : ?>
		<ul class="kcsmm-contacts" aria-label="<?php esc_attr_e( 'Contact', 'kashida-coming-soon-maintenance-mode' ); ?>">
			<?php foreach ( $contacts as $c ) : ?>
			<li><a href="<?php echo esc_url( $c[0] ); ?>"<?php echo $c[3] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
				<span class="kcsmm-ico"><?php echo Kcsmm_Icons::get( $c[2] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span class="kcsmm-lbl"><?php echo esc_html( $c[1] ); ?></span>
			</a></li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
		<?php
		$icons = array();
		foreach ( Kcsmm_Settings::socials() as $k => $label ) {
			if ( '' !== $s[ 'social_' . $k ] ) {
				$icons[] = array( $s[ 'social_' . $k ], $label, $k, true );
			}
		}
		foreach ( (array) $s['custom_links'] as $row ) {
			if ( is_array( $row ) && isset( $row['type'], $row['value'] ) ) {
				$row['label'] = isset( $row['label'] ) ? $row['label'] : '';
				$icons[]      = Kcsmm_Settings::link_data( $row );
			}
		}
		?>
		<?php if ( $icons ) : ?>
		<ul class="kcsmm-social" aria-label="<?php esc_attr_e( 'Social media', 'kashida-coming-soon-maintenance-mode' ); ?>">
			<?php foreach ( $icons as $ic ) : ?>
			<li><a href="<?php echo esc_url( $ic[0] ); ?>"<?php echo $ic[3] ? ' target="_blank" rel="noopener noreferrer nofollow"' : ''; ?> aria-label="<?php echo esc_attr( $ic[1] ); ?>" title="<?php echo esc_attr( $ic[1] ); ?>"><?php echo Kcsmm_Icons::get( $ic[2] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>
	</div>
</main>
<?php
if ( $fx ) {
	wp_register_script( 'kcsmm-effects', KCSMM_URL . 'assets/js/effects.js', array(), KCSMM_VERSION, true );
	wp_enqueue_script( 'kcsmm-effects' );
}
wp_register_script( 'kcsmm-video', KCSMM_URL . 'assets/js/video.js', array(), KCSMM_VERSION, true );
wp_enqueue_script( 'kcsmm-video' );
wp_print_scripts( array_filter( array( $fx ? 'kcsmm-effects' : '', 'kcsmm-video' ) ) );
?>
</body>
</html>
		<?php
		return ob_get_clean();
	}

	public static function output( array $s, $is_preview = false ) {
		echo self::html( $s, $is_preview ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes each value.
	}
}
