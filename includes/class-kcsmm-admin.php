<?php
/**
 * Admin dashboard: menu, pages, Live Preview endpoint and actions.
 *
 * @package Kashida_Coming_Soon_Maintenance_Mode
 */

defined( 'ABSPATH' ) || exit;

class Kcsmm_Admin {

	const CAP = 'manage_options';

	public static function tabs() {
		return array(
			'kcsmm'            => array( __( 'General', 'kashida-coming-soon-maintenance-mode' ), 'general', 'admin-generic' ),
			'kcsmm-content'    => array( __( 'Content', 'kashida-coming-soon-maintenance-mode' ), 'content', 'edit' ),
			'kcsmm-design'     => array( __( 'Design', 'kashida-coming-soon-maintenance-mode' ), 'design', 'art' ),
			'kcsmm-help'       => array( __( 'Help', 'kashida-coming-soon-maintenance-mode' ), 'help', 'editor-help' ),
		);
	}

	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 100 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'bar_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'bar_assets' ) );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'register_kashida_parent_menu' ), 5 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 10 );
		add_action( 'admin_menu', function() {
			remove_submenu_page( 'kashida-dashboard', 'kashida-dashboard' );
		}, 9999 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_init', array( __CLASS__, 'activation_redirect' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_kcsmm_regenerate', array( __CLASS__, 'do_regenerate' ) );
		add_action( 'admin_post_kcsmm_create_page', array( __CLASS__, 'do_create_page' ) );
		add_action( 'admin_post_kcsmm_live_preview', array( __CLASS__, 'live_preview' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( KCSMM_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'kcsmm' ) ) . '">' . esc_html__( 'Settings', 'kashida-coming-soon-maintenance-mode' ) . '</a>' );
		return $links;
	}

	public static function url( $page = 'kcsmm', $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
	}

	/* ---------- Bar, menu, redirect ---------- */

	public static function admin_bar( $bar ) {
		if ( ! Kcsmm_Request::is_enabled() || ! current_user_can( self::CAP ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'kcsmm-status',
				'title' => '<span aria-hidden="true">●</span> ' . esc_html__( 'Maintenance Mode Active', 'kashida-coming-soon-maintenance-mode' ) . '<span class="screen-reader-text">' . esc_html__( 'Maintenance mode is active. Visitors cannot see your website.', 'kashida-coming-soon-maintenance-mode' ) . '</span>',
				'href'  => self::url( 'kcsmm' ),
				'meta'  => array( 'class' => 'kcsmm-bar-status' ),
			)
		);
	}

	public static function bar_assets() {
		if ( ! Kcsmm_Request::is_enabled() || ! current_user_can( self::CAP ) || ! is_admin_bar_showing() ) {
			return;
		}
		$path = KCSMM_PATH . 'assets/css/admin-bar.css';
		wp_enqueue_style( 'kcsmm-admin-bar', KCSMM_URL . 'assets/css/admin-bar.css', array(), file_exists( $path ) ? filemtime( $path ) : KCSMM_VERSION );
	}


	/**
	 * Register the shared Kashida parent only when no other Kashida plugin has.
	 */
	public static function register_kashida_parent_menu() {
		global $admin_page_hooks;
		if ( isset( $admin_page_hooks['kashida-dashboard'] ) ) {
			return;
		}
		add_menu_page(
			__( 'Kashida', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Kashida', 'kashida-coming-soon-maintenance-mode' ),
			'edit_posts',
			'kashida-dashboard',
			'__return_null',
			'none',
			58
		);
	}

	public static function menu() {
		// The Kashida parent is registered by the first active Kashida plugin.
		// Register this plugin's pages beneath that shared parent.
		foreach ( self::tabs() as $slug => $t ) {
			add_submenu_page(
				'kashida-dashboard',
				$t[0] . ' – ' . __( 'Kashida Coming Soon & Maintenance Mode', 'kashida-coming-soon-maintenance-mode' ),
				( 'kcsmm' === $slug ) ? __( 'Coming Soon', 'kashida-coming-soon-maintenance-mode' ) : $t[0],
				self::CAP,
				$slug,
				array( __CLASS__, 'page_' . $t[1] )
			);
		}
	}
	public static function activation_redirect() {
		$uid = get_transient( 'kcsmm_activation_redirect' );
		if ( false === $uid ) {
			return;
		}
		delete_transient( 'kcsmm_activation_redirect' );
		if ( wp_doing_ajax() || is_network_admin() || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( (int) $uid !== get_current_user_id() || ! current_user_can( self::CAP ) ) {
			return;
		}
		wp_safe_redirect( self::url( 'kcsmm' ) );
		exit;
	}

	public static function register() {
		register_setting(
			'kcsmm_group',
			Kcsmm_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Kcsmm_Settings', 'sanitize' ),
				'default'           => Kcsmm_Settings::defaults(),
			)
		);
	}

	private static function is_our_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return 0 === strpos( $page, 'kcsmm' );
	}

	public static function assets() {
		global $pagenow;
		if ( 'admin.php' !== $pagenow || ! self::is_our_screen() ) {
			return;
		}
		wp_enqueue_media();
		if ( 'kcsmm-content' === ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_enqueue_editor();
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'kcsmm-effects', KCSMM_URL . 'assets/css/effects.css', array(), filemtime( KCSMM_PATH . 'assets/css/effects.css' ) );
		wp_enqueue_script( 'kcsmm-effects', KCSMM_URL . 'assets/js/effects.js', array(), filemtime( KCSMM_PATH . 'assets/js/effects.js' ), true );
		wp_enqueue_style( 'kcsmm-admin', KCSMM_URL . 'assets/css/admin.css', array( 'wp-color-picker' ), filemtime( KCSMM_PATH . 'assets/css/admin.css' ) );
		wp_enqueue_script( 'kcsmm-admin', KCSMM_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker', 'kcsmm-effects' ), filemtime( KCSMM_PATH . 'assets/js/admin.js' ), true );
		wp_localize_script(
			'kcsmm-admin',
			'kcsmmAdmin',
			array(
				'i18n' => array(
					'copied'    => __( 'Link copied to clipboard.', 'kashida-coming-soon-maintenance-mode' ),
					'copyFail'  => __( 'Could not copy automatically. Please select the link and copy it manually.', 'kashida-coming-soon-maintenance-mode' ),
					'confirm'   => __( 'Regenerate the preview link? The current link and every active client session will stop working immediately.', 'kashida-coming-soon-maintenance-mode' ),
					'selectImg' => __( 'Select image', 'kashida-coming-soon-maintenance-mode' ),
					'selectVid' => __( 'Select MP4 video', 'kashida-coming-soon-maintenance-mode' ),
					'use'       => __( 'Use this file', 'kashida-coming-soon-maintenance-mode' ),
					'none'      => __( 'No file selected', 'kashida-coming-soon-maintenance-mode' ),
				),
			)
		);
	}

	/* ---------- Actions ---------- */

	public static function do_regenerate() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'kashida-coming-soon-maintenance-mode' ), 403 );
		}
		check_admin_referer( 'kcsmm_regenerate' );
		Kcsmm_Access::generate();
		wp_safe_redirect( self::url( 'kcsmm', array( 'kcsmm_notice' => 'regenerated' ) ) );
		exit;
	}

	public static function do_create_page() {
		if ( ! current_user_can( 'publish_pages' ) || ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'kashida-coming-soon-maintenance-mode' ), 403 );
		}
		check_admin_referer( 'kcsmm_create_page' );
		$h       = esc_html__( 'We’re Under Maintenance', 'kashida-coming-soon-maintenance-mode' );
		$p       = esc_html__( 'Our website is currently being updated to bring you a better experience. Please check back soon.', 'kashida-coming-soon-maintenance-mode' );
		$content = '<!-- wp:heading {"textAlign":"center","level":1} --><h1 class="wp-block-heading has-text-align-center">' . $h . '</h1><!-- /wp:heading -->' . "\n" . '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . $p . '</p><!-- /wp:paragraph -->';
		$id      = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => __( 'Maintenance', 'kashida-coming-soon-maintenance-mode' ),
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			wp_safe_redirect( self::url( 'kcsmm', array( 'kcsmm_notice' => 'create_failed' ) ) );
			exit;
		}
		$s                   = Kcsmm_Settings::all();
		$s['custom_page_id'] = (int) $id;
		update_option( Kcsmm_Settings::OPTION, $s );
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}

	/** Renders the real frontend template from (unsaved) posted settings. */
	public static function live_preview() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'kashida-coming-soon-maintenance-mode' ), 403 );
		}
		check_admin_referer( 'kcsmm_preview', 'kcsmm_nonce' );
		$in = ( isset( $_POST['kcsmm_settings'] ) && is_array( $_POST['kcsmm_settings'] ) ) ? wp_unslash( $_POST['kcsmm_settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Kcsmm_Settings.
		$s  = Kcsmm_Settings::sanitize_partial( $in, Kcsmm_Settings::all(), false );
		$builtin = ! empty( $_POST['kcsmm_builtin'] );
		if ( ! $builtin && 'custom' === $s['design_mode'] && Kcsmm_Request::custom_page_ok( $s['custom_page_id'] ) ) {
			wp_safe_redirect( get_permalink( $s['custom_page_id'] ) );
			exit;
		}
		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		Kcsmm_Renderer::output( $s, true );
		exit;
	}

	/* ---------- Layout helpers ---------- */

	private static function open( $slug, $with_preview, $builtin = true ) {
		$brand_icon = KCSMM_URL . 'assets/images/plugin-icon.png';
		?>
<div class="wrap kcsmm-admin" id="kcsmm-admin">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Kashida Coming Soon & Maintenance Mode', 'kashida-coming-soon-maintenance-mode' ); ?></h1>
	<header class="kcsmm-header">
		<div class="kcsmm-header-brand-icon"><img src="<?php echo esc_url( $brand_icon ); ?>" alt=""></div>
		<div class="kcsmm-header-text">
			<div class="kcsmm-header-title"><?php esc_html_e( 'Kashida Coming Soon & Maintenance Mode', 'kashida-coming-soon-maintenance-mode' ); ?></div>
		</div>
		<div class="kcsmm-header-company-logo"><a href="https://kashida.ly/" target="_blank" rel="noopener noreferrer" aria-label="Kashida Media Services"><img src="<?php echo esc_url( KCSMM_URL . 'assets/images/kashida-logo.svg' ); ?>" alt="Kashida Media Services"></a></div>
	</header>
	<section class="kcsmm-intro-panel" aria-label="<?php esc_attr_e( 'Plugin information', 'kashida-coming-soon-maintenance-mode' ); ?>">
		<div class="kcsmm-intro-meta"><span class="kcsmm-version">v<?php echo esc_html( KCSMM_VERSION ); ?></span><p><?php esc_html_e( 'Hide your website during development with a customizable coming soon or maintenance page.', 'kashida-coming-soon-maintenance-mode' ); ?></p></div>
	</section>
	<nav class="kcsmm-tabs" aria-label="<?php esc_attr_e( 'Plugin sections', 'kashida-coming-soon-maintenance-mode' ); ?>">
		<?php foreach ( self::tabs() as $s => $t ) : ?>
		<a href="<?php echo esc_url( self::url( $s ) ); ?>" class="kcsmm-tab<?php echo $s === $slug ? ' is-active' : ''; ?>"<?php echo $s === $slug ? ' aria-current="page"' : ''; ?>><span class="dashicons dashicons-<?php echo esc_attr( $t[2] ); ?>" aria-hidden="true"></span><?php echo esc_html( $t[0] ); ?></a>
		<?php endforeach; ?>
	</nav>
		<?php
		settings_errors();
		self::notices();
		echo '<div class="kcsmm-layout' . ( $with_preview ? ' has-preview' : '' ) . '">';
	}

	private static function notices() {
		$n = isset( $_GET['kcsmm_notice'] ) ? sanitize_key( wp_unslash( $_GET['kcsmm_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'regenerated' === $n ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'A new preview link was generated. The previous link and all earlier client sessions are now revoked.', 'kashida-coming-soon-maintenance-mode' ) . '</p></div>';
		} elseif ( 'create_failed' === $n ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'The maintenance page could not be created.', 'kashida-coming-soon-maintenance-mode' ) . '</p></div>';
		}
	}

	private static function close_page() {
		$footer_mark = KCSMM_URL . 'assets/images/kashida-footer-mark.svg';
		echo '</div><footer class="kcsmm-footer">';
		echo '<img class="kcsmm-footer-mark" src="' . esc_url( $footer_mark ) . '" alt="Kashida">';
		echo '<span><a href="https://kashida.ly/" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Kashida Media Services', 'kashida-coming-soon-maintenance-mode' ) . '</a> ' . esc_html__( 'by', 'kashida-coming-soon-maintenance-mode' ) . ' <a href="https://www.behance.net/Mrwan_elgobee" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Mrwan elGobee', 'kashida-coming-soon-maintenance-mode' ) . '</a></span>';
		echo '</footer></div>';
	}

	private static function form_open() {
		echo '<div class="kcsmm-main"><form method="post" action="options.php" id="kcsmm-form" class="kcsmm-form">';
		settings_fields( 'kcsmm_group' );
	}

	private static function form_close() {
		echo '<p class="kcsmm-save"><button type="submit" class="button button-primary kcsmm-btn">' . esc_html__( 'Save Changes', 'kashida-coming-soon-maintenance-mode' ) . '</button></p></form></div>';
	}

	private static function card( $title, $icon, $desc = '' ) {
		echo '<section class="kcsmm-card"><div class="kcsmm-card-head"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><div><h2>' . esc_html( $title ) . '</h2>';
		if ( $desc ) {
			echo '<p class="kcsmm-desc">' . esc_html( $desc ) . '</p>';
		}
		echo '</div></div><div class="kcsmm-card-body">';
	}

	private static function card_end() {
		echo '</div></section>';
	}

	private static function n( $k ) {
		return Kcsmm_Settings::OPTION . '[' . $k . ']';
	}

	private static function id( $k ) {
		return 'kcsmm-' . str_replace( '_', '-', $k );
	}

	private static function text( $k, $label, $type = 'text', $ph = '', $extra = '' ) {
		$s = Kcsmm_Settings::all();
		echo '<div class="kcsmm-field"><label for="' . esc_attr( self::id( $k ) ) . '">' . esc_html( $label ) . '</label><input type="' . esc_attr( $type ) . '" id="' . esc_attr( self::id( $k ) ) . '" name="' . esc_attr( self::n( $k ) ) . '" value="' . esc_attr( $s[ $k ] ) . '" placeholder="' . esc_attr( $ph ) . '" ' . $extra . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	private static function textarea( $k, $label ) {
		$s = Kcsmm_Settings::all();
		if ( 'description' === $k ) {
			echo '<div class="kcsmm-field kcsmm-richtext-field"><label for="' . esc_attr( self::id( $k ) ) . '">' . esc_html( $label ) . '</label>';
			wp_editor(
				$s[ $k ],
				self::id( $k ),
				array(
					'textarea_name' => self::n( $k ),
					'textarea_rows' => 7,
					'media_buttons' => true,
					'teeny'         => false,
					'tinymce'       => true,
					'quicktags'     => true,
				)
			);
			echo '</div>';
			return;
		}
		echo '<div class="kcsmm-field"><label for="' . esc_attr( self::id( $k ) ) . '">' . esc_html( $label ) . '</label><textarea rows="3" id="' . esc_attr( self::id( $k ) ) . '" name="' . esc_attr( self::n( $k ) ) . '">' . esc_textarea( $s[ $k ] ) . '</textarea></div>';
	}

	private static function select( $k, $label, $options ) {
		$s = Kcsmm_Settings::all();
		echo '<div class="kcsmm-field"><label for="' . esc_attr( self::id( $k ) ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( self::id( $k ) ) . '" name="' . esc_attr( self::n( $k ) ) . '">';
		foreach ( $options as $v => $l ) {
			echo '<option value="' . esc_attr( $v ) . '"' . selected( (string) $s[ $k ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></div>';
	}

	private static function color( $k, $label, $allow_empty = false ) {
		$s   = Kcsmm_Settings::all();
		$def = Kcsmm_Settings::defaults();
		echo '<div class="kcsmm-field kcsmm-field-color"><label for="' . esc_attr( self::id( $k ) ) . '">' . esc_html( $label ) . '</label><input type="text" class="kcsmm-color" id="' . esc_attr( self::id( $k ) ) . '" name="' . esc_attr( self::n( $k ) ) . '" value="' . esc_attr( $s[ $k ] ) . '" data-default-color="' . esc_attr( $def[ $k ] ) . '">';
		if ( $allow_empty ) {
			echo '<p class="kcsmm-hint">' . esc_html__( 'Leave empty (use Clear) for no card background.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		}
		echo '</div>';
	}

	private static function range( $k, $label, $min, $max, $unit = 'px' ) {
		$s = Kcsmm_Settings::all();
		echo '<div class="kcsmm-field kcsmm-field-range"><label for="' . esc_attr( self::id( $k ) ) . '">' . esc_html( $label ) . '</label><div class="kcsmm-range"><input type="range" id="' . esc_attr( self::id( $k ) ) . '" name="' . esc_attr( self::n( $k ) ) . '" min="' . (int) $min . '" max="' . (int) $max . '" value="' . (int) $s[ $k ] . '"><output class="kcsmm-out" for="' . esc_attr( self::id( $k ) ) . '" data-unit="' . esc_attr( $unit ) . '">' . (int) $s[ $k ] . esc_html( $unit ) . '</output></div></div>';
	}

	private static function media( $k, $label, $type, $btn ) {
		$s   = Kcsmm_Settings::all();
		$id  = (int) $s[ $k ];
		$url = ( $id && 'image' === $type ) ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		$nm  = ( $id && 'video' === $type ) ? basename( (string) get_attached_file( $id ) ) : '';
		?>
		<div class="kcsmm-field kcsmm-media" data-input="#<?php echo esc_attr( self::id( $k ) ); ?>">
			<span class="kcsmm-label"><?php echo esc_html( $label ); ?></span>
			<div class="kcsmm-media-row">
				<div class="kcsmm-thumb"><?php echo $url ? '<img src="' . esc_url( $url ) . '" alt="">' : ''; ?><span class="kcsmm-thumb-name"><?php echo esc_html( $nm ? $nm : ( $id ? '' : __( 'No file selected', 'kashida-coming-soon-maintenance-mode' ) ) ); ?></span></div>
				<div class="kcsmm-media-btns">
					<button type="button" class="button kcsmm-media-pick" data-type="<?php echo esc_attr( $type ); ?>"><?php echo esc_html( $btn ); ?></button>
					<button type="button" class="button kcsmm-media-remove"><?php esc_html_e( 'Remove', 'kashida-coming-soon-maintenance-mode' ); ?></button>
				</div>
			</div>
			<input type="hidden" id="<?php echo esc_attr( self::id( $k ) ); ?>" name="<?php echo esc_attr( self::n( $k ) ); ?>" value="<?php echo esc_attr( $id ); ?>">
		</div>
		<?php
	}

	private static function preview_panel( $builtin ) {
		?>
	<aside class="kcsmm-preview" id="kcsmm-preview" data-builtin="<?php echo $builtin ? '1' : '0'; ?>">
		<div class="kcsmm-preview-head">
			<h2><span class="dashicons dashicons-visibility" aria-hidden="true"></span> <?php esc_html_e( 'Live Preview', 'kashida-coming-soon-maintenance-mode' ); ?></h2>
			<button type="button" class="button-link kcsmm-fullpreview" title="<?php esc_attr_e( 'Open Full Preview', 'kashida-coming-soon-maintenance-mode' ); ?>"><span class="screen-reader-text"><?php esc_html_e( 'Open Full Preview', 'kashida-coming-soon-maintenance-mode' ); ?></span><span class="dashicons dashicons-external" aria-hidden="true"></span></button>
		</div>
		<div class="kcsmm-viewports" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'kashida-coming-soon-maintenance-mode' ); ?>">
			<button type="button" class="kcsmm-vp is-active" data-w="1280" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span><?php esc_html_e( 'Desktop', 'kashida-coming-soon-maintenance-mode' ); ?></button>
			<button type="button" class="kcsmm-vp" data-w="768" aria-pressed="false"><span class="dashicons dashicons-tablet" aria-hidden="true"></span><?php esc_html_e( 'Tablet', 'kashida-coming-soon-maintenance-mode' ); ?></button>
			<button type="button" class="kcsmm-vp" data-w="390" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span><?php esc_html_e( 'Mobile', 'kashida-coming-soon-maintenance-mode' ); ?></button>
		</div>
		<div class="kcsmm-stage"><iframe name="kcsmm-preview-frame" id="kcsmm-preview-frame" title="<?php esc_attr_e( 'Live Preview', 'kashida-coming-soon-maintenance-mode' ); ?>" referrerpolicy="no-referrer"></iframe></div>
		<p class="kcsmm-hint"><?php esc_html_e( 'The preview reflects unsaved changes and works even when Maintenance Mode is off.', 'kashida-coming-soon-maintenance-mode' ); ?></p>
		<form id="kcsmm-preview-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="kcsmm-preview-frame">
			<input type="hidden" name="action" value="kcsmm_live_preview">
			<input type="hidden" name="kcsmm_builtin" value="<?php echo $builtin ? '1' : '0'; ?>">
			<?php wp_nonce_field( 'kcsmm_preview', 'kcsmm_nonce' ); ?>
		</form>
	</aside>
		<?php
	}

	/* ---------- Pages ---------- */

	public static function page_general() {
		$s    = Kcsmm_Settings::all();
		$link = Kcsmm_Access::get_link();
		self::open( 'kcsmm', true );
		self::form_open();
		?>
		<section class="kcsmm-card kcsmm-status">
			<div class="kcsmm-status-row">
				<label class="kcsmm-switch" for="kcsmm-enabled">
					<input type="hidden" name="<?php echo esc_attr( self::n( 'enabled' ) ); ?>" value="0">
					<input type="checkbox" role="switch" id="kcsmm-enabled" name="<?php echo esc_attr( self::n( 'enabled' ) ); ?>" value="1" <?php checked( $s['enabled'], 1 ); ?>>
					<span class="kcsmm-slider"></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Enable Maintenance Mode', 'kashida-coming-soon-maintenance-mode' ); ?></span>
				</label>
				<div class="kcsmm-status-text">
					<h2><?php esc_html_e( 'Maintenance Mode', 'kashida-coming-soon-maintenance-mode' ); ?>
						<span class="kcsmm-badge <?php echo $s['enabled'] ? 'is-on' : 'is-off'; ?>" role="status"><?php echo $s['enabled'] ? esc_html__( 'Active', 'kashida-coming-soon-maintenance-mode' ) : esc_html__( 'Inactive', 'kashida-coming-soon-maintenance-mode' ); ?></span></h2>
					<p><?php echo $s['enabled'] ? esc_html__( 'Your website is currently hidden from the public and shows the maintenance page.', 'kashida-coming-soon-maintenance-mode' ) : esc_html__( 'Your website is publicly visible. Turn the switch on and save to show the maintenance page.', 'kashida-coming-soon-maintenance-mode' ); ?></p>
				</div>
			</div>
		</section>
		<?php
		self::card( __( 'Secret Client Preview Link', 'kashida-coming-soon-maintenance-mode' ), 'admin-links', __( 'Share this private link with your client to give them full access to the website.', 'kashida-coming-soon-maintenance-mode' ) );
		?>
		<div class="kcsmm-linkrow">
			<label class="screen-reader-text" for="kcsmm-link"><?php esc_html_e( 'Secret preview link', 'kashida-coming-soon-maintenance-mode' ); ?></label>
			<input type="text" readonly id="kcsmm-link" value="<?php echo esc_attr( $link ); ?>" autocomplete="off" spellcheck="false">
			<button type="button" class="button button-primary kcsmm-btn" id="kcsmm-copy"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span> <?php esc_html_e( 'Copy Link', 'kashida-coming-soon-maintenance-mode' ); ?></button>
		</div>
		<div class="kcsmm-regen">
			<button type="submit" form="kcsmm-regen-form" class="button kcsmm-btn-outline" id="kcsmm-regen-btn"><span class="dashicons dashicons-update" aria-hidden="true"></span> <?php esc_html_e( 'Regenerate Link', 'kashida-coming-soon-maintenance-mode' ); ?></button>
			<span class="kcsmm-hint"><?php esc_html_e( 'Regenerating a new link will immediately revoke all previous links and client sessions.', 'kashida-coming-soon-maintenance-mode' ); ?></span>
		</div>
		<?php
		self::select(
			'session_hours',
			__( 'Client session duration', 'kashida-coming-soon-maintenance-mode' ),
			array(
				12         => __( '12 Hours', 'kashida-coming-soon-maintenance-mode' ),
				24         => __( '24 Hours', 'kashida-coming-soon-maintenance-mode' ),
				72         => __( '3 Days', 'kashida-coming-soon-maintenance-mode' ),
				168        => __( '7 Days', 'kashida-coming-soon-maintenance-mode' ),
				'unlimited' => __( 'Unlimited', 'kashida-coming-soon-maintenance-mode' ),
			)
		);
		echo '<p class="kcsmm-hint">' . esc_html__( 'After opening the link, the client receives a secure session cookie and the token is removed from the address bar. Unlimited sessions have no plugin-set expiry and last until the browser session ends or the link is regenerated. Changing the duration affects new sessions only.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::card_end();

		self::card( __( 'Design Mode', 'kashida-coming-soon-maintenance-mode' ), 'layout', __( 'Choose how the maintenance page will be displayed.', 'kashida-coming-soon-maintenance-mode' ) );
		?>
		<div class="kcsmm-modes" role="radiogroup">
			<label class="kcsmm-mode<?php echo 'builtin' === $s['design_mode'] ? ' is-active' : ''; ?>">
				<input type="radio" name="<?php echo esc_attr( self::n( 'design_mode' ) ); ?>" value="builtin" <?php checked( $s['design_mode'], 'builtin' ); ?>>
				<strong><?php esc_html_e( 'Built-in Template', 'kashida-coming-soon-maintenance-mode' ); ?></strong>
				<span><?php esc_html_e( 'Use the built-in customizable template with full design and content options.', 'kashida-coming-soon-maintenance-mode' ); ?></span>
			</label>
			<label class="kcsmm-mode<?php echo 'custom' === $s['design_mode'] ? ' is-active' : ''; ?>">
				<input type="radio" name="<?php echo esc_attr( self::n( 'design_mode' ) ); ?>" value="custom" <?php checked( $s['design_mode'], 'custom' ); ?>>
				<strong><?php esc_html_e( 'Custom Page (Page Builder Mode)', 'kashida-coming-soon-maintenance-mode' ); ?></strong>
				<span><?php esc_html_e( 'Use any published page from your website (Elementor, Gutenberg, Bricks, Divi, etc.). Choose the page below.', 'kashida-coming-soon-maintenance-mode' ); ?></span>
			</label>
		</div>
		<?php
		self::custom_picker( $s );
		self::card_end();

		self::card( __( 'How It Works', 'kashida-coming-soon-maintenance-mode' ), 'info-outline' );
		echo '<ul class="kcsmm-checks"><li>' . esc_html__( 'Visitors see a professional maintenance page instead of your website.', 'kashida-coming-soon-maintenance-mode' ) . '</li><li>' . esc_html__( 'Clients use the secret preview link to browse the full website without any login or code.', 'kashida-coming-soon-maintenance-mode' ) . '</li><li>' . esc_html__( 'Logged-in administrators can access the website normally.', 'kashida-coming-soon-maintenance-mode' ) . '</li></ul>';
		self::card_end();
		self::form_close();
		self::preview_panel( false );
		self::regen_form();
		self::create_form();
		self::close_page();
	}

	private static function custom_picker( $s ) {
		$pages = get_pages( array( 'post_status' => 'publish', 'sort_column' => 'post_title', 'number' => 500 ) );
		?>
		<div class="kcsmm-custompick" id="kcsmm-custompick"<?php echo 'custom' === $s['design_mode'] ? '' : ' hidden'; ?>>
			<div class="kcsmm-field">
				<label for="kcsmm-page-filter"><?php esc_html_e( 'Search pages', 'kashida-coming-soon-maintenance-mode' ); ?></label>
				<input type="search" id="kcsmm-page-filter" placeholder="<?php esc_attr_e( 'Type to filter…', 'kashida-coming-soon-maintenance-mode' ); ?>" autocomplete="off">
			</div>
			<div class="kcsmm-field">
				<label for="kcsmm-custom-page-id"><?php esc_html_e( 'Maintenance page', 'kashida-coming-soon-maintenance-mode' ); ?></label>
				<select id="kcsmm-custom-page-id" name="<?php echo esc_attr( self::n( 'custom_page_id' ) ); ?>" size="6">
					<option value="0"><?php esc_html_e( '— Select a published page —', 'kashida-coming-soon-maintenance-mode' ); ?></option>
					<?php foreach ( $pages as $p ) : ?>
					<option value="<?php echo esc_attr( $p->ID ); ?>" <?php selected( (int) $s['custom_page_id'], (int) $p->ID ); ?>><?php echo esc_html( '' !== $p->post_title ? $p->post_title : __( '(no title)', 'kashida-coming-soon-maintenance-mode' ) . ' #' . $p->ID ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<?php
			if ( 'custom' === $s['design_mode'] && ! Kcsmm_Request::custom_page_ok( $s['custom_page_id'] ) ) {
				echo '<p class="kcsmm-warn">' . esc_html__( 'No published page is selected, so the built-in template is shown. If you created a draft page, publish it first.', 'kashida-coming-soon-maintenance-mode' );
				if ( $s['custom_page_id'] ) {
					echo ' <a href="' . esc_url( get_edit_post_link( $s['custom_page_id'], 'raw' ) ) . '">' . esc_html__( 'Edit page', 'kashida-coming-soon-maintenance-mode' ) . '</a>';
				}
				echo '</p>';
			}
			?>
			<p><button type="submit" form="kcsmm-create-form" class="button kcsmm-btn-outline"><?php esc_html_e( 'Create Maintenance Page', 'kashida-coming-soon-maintenance-mode' ); ?></button></p>
			<p class="kcsmm-hint"><?php esc_html_e( 'Creates a draft page with a headline and paragraph and opens the editor. Publish it, then select it here. No shortcode is needed. The public sees the page at every URL with HTTP 503; administrators and preview-link clients see the normal website. Test your page builder before launch.', 'kashida-coming-soon-maintenance-mode' ); ?></p>
		</div>
		<?php
	}

	private static function create_form() {
		echo '<form id="kcsmm-create-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="kcsmm_create_page">';
		wp_nonce_field( 'kcsmm_create_page' );
		echo '</form>';
	}

	private static function regen_form() {
		echo '<form id="kcsmm-regen-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="kcsmm_regenerate">';
		wp_nonce_field( 'kcsmm_regenerate' );
		echo '</form>';
	}

	public static function page_content() {
		self::open( 'kcsmm-content', true );
		self::form_open();
		self::card( __( 'Page Content', 'kashida-coming-soon-maintenance-mode' ), 'media-text', __( 'Set the logo, main message, contact details and social media for your maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		self::media( 'logo_id', __( 'Logo', 'kashida-coming-soon-maintenance-mode' ), 'image', __( 'Change Logo', 'kashida-coming-soon-maintenance-mode' ) );
		self::range( 'logo_width', __( 'Logo Width', 'kashida-coming-soon-maintenance-mode' ), 60, 600 );
		self::card_end();
		self::card( __( 'Main Message', 'kashida-coming-soon-maintenance-mode' ), 'editor-textcolor' );
		self::text( 'headline', __( 'Headline', 'kashida-coming-soon-maintenance-mode' ) );
		self::textarea( 'description', __( 'Description', 'kashida-coming-soon-maintenance-mode' ) );
		self::card_end();
		self::card( __( 'Contact Information (Optional)', 'kashida-coming-soon-maintenance-mode' ), 'phone', __( 'Only filled fields are displayed.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-grid2">';
		self::text( 'phone', __( 'Phone Number', 'kashida-coming-soon-maintenance-mode' ), 'tel', '+218 21 123 4567' );
		self::text( 'whatsapp', __( 'WhatsApp Number', 'kashida-coming-soon-maintenance-mode' ), 'tel', '+218 91 234 5678' );
		self::text( 'email', __( 'Email Address', 'kashida-coming-soon-maintenance-mode' ), 'email', 'info@yourdomain.com' );
		self::text( 'address', __( 'Physical Address', 'kashida-coming-soon-maintenance-mode' ), 'text', 'Tripoli, Libya' );
		echo '</div>';
		self::card_end();
		self::card( __( 'Social Media Links (Optional)', 'kashida-coming-soon-maintenance-mode' ), 'share', __( 'Only filled links are displayed. Use full https:// URLs.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-grid2">';
		$ph = array(
			'facebook'  => 'https://facebook.com/yourpage',
			'instagram' => 'https://instagram.com/yourpage',
			'x'         => 'https://x.com/yourpage',
			'linkedin'  => 'https://linkedin.com/company/yourpage',
			'youtube'   => 'https://youtube.com/@yourchannel',
			'tiktok'    => 'https://tiktok.com/@yourpage',
			'telegram'  => 'https://t.me/yourchannel',
		);
		foreach ( Kcsmm_Settings::socials() as $k => $label ) {
			self::text( 'social_' . $k, $label, 'url', $ph[ $k ] );
		}
		echo '</div>';
		self::card_end();
		self::links_card();
		self::form_close();
		self::preview_panel( true );
		self::close_page();
	}

	private static function link_row( $i, $row ) {
		$name = Kcsmm_Settings::OPTION . '[custom_links][' . $i . ']';
		?>
		<div class="kcsmm-linkitem">
			<select name="<?php echo esc_attr( $name ); ?>[type]" aria-label="<?php esc_attr_e( 'Link type', 'kashida-coming-soon-maintenance-mode' ); ?>" class="kcsmm-link-type">
				<?php foreach ( Kcsmm_Settings::link_types() as $k => $l ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $row['type'], $k ); ?>><?php echo esc_html( $l ); ?></option>
				<?php endforeach; ?>
			</select>
			<input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $row['label'] ); ?>" placeholder="<?php esc_attr_e( 'Label (e.g. Our website)', 'kashida-coming-soon-maintenance-mode' ); ?>" aria-label="<?php esc_attr_e( 'Label', 'kashida-coming-soon-maintenance-mode' ); ?>">
			<input type="text" name="<?php echo esc_attr( $name ); ?>[value]" value="<?php echo esc_attr( $row['value'] ); ?>" placeholder="https://" aria-label="<?php esc_attr_e( 'URL, email or number', 'kashida-coming-soon-maintenance-mode' ); ?>" class="kcsmm-link-value">
			<button type="button" class="button kcsmm-link-remove" aria-label="<?php esc_attr_e( 'Remove link', 'kashida-coming-soon-maintenance-mode' ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
		</div>
		<?php
	}

	private static function links_card() {
		$s = Kcsmm_Settings::all();
		self::card( __( 'Custom Links (Optional)', 'kashida-coming-soon-maintenance-mode' ), 'admin-links', __( 'Add any other links: website, email, WhatsApp, phone or any URL. They appear with the social icons.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<input type="hidden" name="' . esc_attr( Kcsmm_Settings::OPTION ) . '[custom_links][_]" value="1"><div id="kcsmm-links">';
		foreach ( array_values( (array) $s['custom_links'] ) as $i => $row ) {
			if ( is_array( $row ) ) {
				self::link_row( $i, $row );
			}
		}
		echo '</div><p><button type="button" class="button kcsmm-btn-outline" id="kcsmm-add-link"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add Link', 'kashida-coming-soon-maintenance-mode' ) . '</button></p><template id="kcsmm-link-tpl">';
		self::link_row( '__i__', array( 'type' => 'website', 'label' => '', 'value' => '' ) );
		echo '</template>';
		self::card_end();
	}

	/** Effect gallery definition: slug => name, description. */
	private static function fx_gallery() {
		return array(
			'none'      => array( __( 'None', 'kashida-coming-soon-maintenance-mode' ), __( 'No animated effect. The background stays clean.', 'kashida-coming-soon-maintenance-mode' ) ),
			'network'   => array( __( 'Network Particles', 'kashida-coming-soon-maintenance-mode' ), __( 'Connected particles that react to the cursor.', 'kashida-coming-soon-maintenance-mode' ) ),
			'floating'  => array( __( 'Floating Particles', 'kashida-coming-soon-maintenance-mode' ), __( 'Softly glowing particles drifting at different depths.', 'kashida-coming-soon-maintenance-mode' ) ),
			'spotlight' => array( __( 'Mouse Spotlight', 'kashida-coming-soon-maintenance-mode' ), __( 'A soft light that glides after the cursor.', 'kashida-coming-soon-maintenance-mode' ) ),
			'aurora'    => array( __( 'Aurora', 'kashida-coming-soon-maintenance-mode' ), __( 'Fluid, blended waves of light.', 'kashida-coming-soon-maintenance-mode' ) ),
			'gradient'  => array( __( 'Animated Gradient', 'kashida-coming-soon-maintenance-mode' ), __( 'Colors that flow smoothly and endlessly.', 'kashida-coming-soon-maintenance-mode' ) ),
		);
	}

	private static function fx_open( $types ) {
		echo '<div class="kcsmm-fxf" data-fx="' . esc_attr( $types ) . '">';
	}

	private static function fx_switch( $k, $label ) {
		$s = Kcsmm_Settings::all();
		echo '<div class="kcsmm-field kcsmm-fx-toggle"><label class="kcsmm-switch" for="' . esc_attr( self::id( $k ) ) . '"><input type="hidden" name="' . esc_attr( self::n( $k ) ) . '" value="0"><input type="checkbox" role="switch" id="' . esc_attr( self::id( $k ) ) . '" name="' . esc_attr( self::n( $k ) ) . '" value="1"' . checked( $s[ $k ], 1, false ) . '><span class="kcsmm-slider"></span></label><span class="kcsmm-fx-toggle-label">' . esc_html( $label ) . '</span></div>';
	}

	/** Background Effects section (inside Design). */
	private static function fx_section() {
		$s   = Kcsmm_Settings::all();
		$all = 'network floating spotlight aurora gradient';
		echo '<details class="kcsmm-design-section" id="kcsmm-fx-section"><summary>' . esc_html__( 'Background Effects', 'kashida-coming-soon-maintenance-mode' ) . '</summary><div class="kcsmm-design-section-body">';
		self::card( __( 'Background Effects', 'kashida-coming-soon-maintenance-mode' ), 'admin-customizer', __( 'Add a live animated layer above your background. It never blocks clicks and works with colors, gradients, images and video.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-fx-master"><label class="kcsmm-switch" for="kcsmm-fx-enabled"><input type="hidden" name="' . esc_attr( self::n( 'fx_enabled' ) ) . '" value="0"><input type="checkbox" role="switch" id="kcsmm-fx-enabled" name="' . esc_attr( self::n( 'fx_enabled' ) ) . '" value="1"' . checked( $s['fx_enabled'], 1, false ) . '><span class="kcsmm-slider"></span><span class="screen-reader-text">' . esc_html__( 'Enable background effects', 'kashida-coming-soon-maintenance-mode' ) . '</span></label><div><strong>' . esc_html__( 'Enable Background Effects', 'kashida-coming-soon-maintenance-mode' ) . '</strong><p class="kcsmm-hint">' . esc_html__( 'When off, no effect code is loaded on your public page.', 'kashida-coming-soon-maintenance-mode' ) . '</p></div></div>';
		echo '<div class="kcsmm-fx-body' . ( $s['fx_enabled'] ? '' : ' is-off' ) . '" id="kcsmm-fx-body"><div class="kcsmm-fxgrid" role="radiogroup" aria-label="' . esc_attr__( 'Effect', 'kashida-coming-soon-maintenance-mode' ) . '">';
		foreach ( self::fx_gallery() as $k => $g ) {
			echo '<label class="kcsmm-fxcard' . ( $s['fx_type'] === $k ? ' is-active' : '' ) . '"><input type="radio" name="' . esc_attr( self::n( 'fx_type' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $s['fx_type'], $k, false ) . '>';
			echo '<span class="kcsmm-fxthumb" data-fx="' . esc_attr( $k ) . '" aria-hidden="true">' . ( 'none' === $k ? '<span class="dashicons dashicons-hidden"></span>' : '' ) . '</span>';
			echo '<span class="kcsmm-fxname">' . esc_html( $g[0] ) . '</span><span class="kcsmm-fxdesc">' . esc_html( $g[1] ) . '</span><span class="kcsmm-fxcheck dashicons dashicons-yes-alt" aria-hidden="true"></span></label>';
		}
		echo '</div><div class="kcsmm-fxpanel" id="kcsmm-fxpanel"><h3>' . esc_html__( 'Effect Settings', 'kashida-coming-soon-maintenance-mode' ) . '</h3><div class="kcsmm-grid2">';
		self::fx_open( $all );
		self::color( 'fx_color', __( 'Effect Color', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div>';
		self::fx_open( 'network floating aurora gradient' );
		self::color( 'fx_color2', __( 'Secondary Color', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div></div><div class="kcsmm-grid2">';
		self::fx_open( 'network floating' );
		self::range( 'fx_density', __( 'Density', 'kashida-coming-soon-maintenance-mode' ), 1, 100, '%' );
		echo '</div>';
		self::fx_open( 'network floating' );
		self::range( 'fx_size', __( 'Particle Size', 'kashida-coming-soon-maintenance-mode' ), 1, 10, 'px' );
		echo '</div>';
		self::fx_open( 'spotlight' );
		self::range( 'fx_spot', __( 'Light Size', 'kashida-coming-soon-maintenance-mode' ), 100, 900, 'px' );
		echo '</div>';
		self::fx_open( $all );
		self::range( 'fx_speed', __( 'Animation Speed', 'kashida-coming-soon-maintenance-mode' ), 1, 100, '%' );
		echo '</div>';
		self::fx_open( $all );
		self::range( 'fx_opacity', __( 'Opacity / Intensity', 'kashida-coming-soon-maintenance-mode' ), 5, 100, '%' );
		echo '</div>';
		self::fx_open( 'network floating spotlight' );
		self::fx_switch( 'fx_mouse', __( 'Mouse interaction (desktop only)', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div>';
		self::fx_open( 'network floating' );
		self::range( 'fx_strength', __( 'Mouse Interaction Intensity', 'kashida-coming-soon-maintenance-mode' ), 0, 100, '%' );
		echo '</div>';
		self::fx_open( $all );
		self::fx_switch( 'fx_rm', __( 'Calm the effect for visitors who prefer reduced motion', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div></div>';
		echo '<p class="kcsmm-hint">' . esc_html__( 'Reduced motion gives a slower, lighter version of the effect and gentler hover effects (never frozen). Turn that option off to always show the full animation. Touch devices never track the mouse.', 'kashida-coming-soon-maintenance-mode' ) . '</p></div></div>';
		self::card_end();
		echo '</div></details>';
	}

	public static function page_design() {
		self::open( 'kcsmm-design', true );
		self::form_open();
		echo '<details class="kcsmm-design-section" open><summary>' . esc_html__( 'Appearance', 'kashida-coming-soon-maintenance-mode' ) . '</summary><div class="kcsmm-design-section-body">';
		self::card( __( 'Color Scheme', 'kashida-coming-soon-maintenance-mode' ), 'art', __( 'Customize the colors of the built-in maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-color-grid">';
		self::color( 'color_text', __( 'Primary Text Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_text_2', __( 'Secondary Text Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_card', __( 'Content Card Background', 'kashida-coming-soon-maintenance-mode' ), true );
		self::color( 'color_button', __( 'Button Background', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_button_text', __( 'Button Text Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_social', __( 'Social Icons Color', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div>';
		self::card_end();
		echo '</div></details>';
		echo '<details class="kcsmm-design-section"><summary>' . esc_html__( 'Background', 'kashida-coming-soon-maintenance-mode' ) . '</summary><div class="kcsmm-design-section-body">';
		$s = Kcsmm_Settings::all();
		self::card( __( 'Background Settings', 'kashida-coming-soon-maintenance-mode' ), 'format-image', __( 'Choose and customize the background for the maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		$types = array(
			'color'    => array( __( 'Solid Color', 'kashida-coming-soon-maintenance-mode' ), 'admin-appearance' ),
			'gradient' => array( __( 'Gradient', 'kashida-coming-soon-maintenance-mode' ), 'image-filter' ),
			'image'    => array( __( 'Image', 'kashida-coming-soon-maintenance-mode' ), 'format-image' ),
			'video'    => array( __( 'Video', 'kashida-coming-soon-maintenance-mode' ), 'format-video' ),
		);
		echo '<div class="kcsmm-types" role="radiogroup">';
		foreach ( $types as $k => $t ) {
			echo '<label class="kcsmm-type' . ( $s['bg_type'] === $k ? ' is-active' : '' ) . '"><input type="radio" name="' . esc_attr( self::n( 'bg_type' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $s['bg_type'], $k, false ) . '><span class="dashicons dashicons-' . esc_attr( $t[1] ) . '" aria-hidden="true"></span>' . esc_html( $t[0] ) . '</label>';
		}
		echo '</div>';
		self::card_end();

		echo '<div class="kcsmm-bgsec" data-type="color">';
		self::card( __( 'Solid Color', 'kashida-coming-soon-maintenance-mode' ), 'admin-appearance' );
		self::color( 'bg_color', __( 'Background Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::card_end();
		echo '</div><div class="kcsmm-bgsec" data-type="gradient">';
		self::card( __( 'Gradient', 'kashida-coming-soon-maintenance-mode' ), 'image-filter' );
		self::color( 'grad_1', __( 'First Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'grad_2', __( 'Second Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::select( 'grad_dir', __( 'Direction', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::directions() );
		self::card_end();
		echo '</div><div class="kcsmm-bgsec" data-type="image">';
		self::card( __( 'Image Background', 'kashida-coming-soon-maintenance-mode' ), 'format-image', __( 'Upload a background image and customize its display.', 'kashida-coming-soon-maintenance-mode' ) );
		self::media( 'bg_image_id', __( 'Background image', 'kashida-coming-soon-maintenance-mode' ), 'image', __( 'Change Image', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-grid3">';
		self::select( 'bg_position', __( 'Background Position', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::positions() );
		self::select( 'bg_size', __( 'Background Size', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::sizes() );
		self::select( 'bg_repeat', __( 'Background Repeat', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::repeats() );
		echo '</div><p class="kcsmm-tip"><strong>' . esc_html__( 'Tip:', 'kashida-coming-soon-maintenance-mode' ) . '</strong> ' . esc_html__( 'Use a high-quality, wide image (e.g. 1920 × 1080 px) for the best results on all devices.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::card_end();
		echo '</div><div class="kcsmm-bgsec" data-type="video">';
		self::card( __( 'Video Background', 'kashida-coming-soon-maintenance-mode' ), 'format-video', __( 'Autoplays muted and looped where the browser allows it. On mobile, slow connections and reduced-motion settings the fallback image is used instead.', 'kashida-coming-soon-maintenance-mode' ) );
		self::select( 'video_source', __( 'Video source', 'kashida-coming-soon-maintenance-mode' ), array( 'mp4' => __( 'MP4 file (Media Library)', 'kashida-coming-soon-maintenance-mode' ), 'url' => __( 'YouTube or Vimeo URL', 'kashida-coming-soon-maintenance-mode' ) ) );
		echo '<div class="kcsmm-vsec" data-src="mp4">';
		self::media( 'video_mp4_id', __( 'MP4 video', 'kashida-coming-soon-maintenance-mode' ), 'video', __( 'Select MP4', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div><div class="kcsmm-vsec" data-src="url">';
		self::text( 'video_url', __( 'YouTube or Vimeo URL', 'kashida-coming-soon-maintenance-mode' ), 'url', 'https://www.youtube.com/watch?v=…' );
		echo '</div>';
		self::media( 'video_poster_id', __( 'Fallback poster image', 'kashida-coming-soon-maintenance-mode' ), 'image', __( 'Change Image', 'kashida-coming-soon-maintenance-mode' ) );
		self::card_end();
		echo '</div>';

		echo '<div class="kcsmm-bgsec" data-type="image video">';
		self::card( __( 'Overlay (Optional)', 'kashida-coming-soon-maintenance-mode' ), 'layout', __( 'Add a colored overlay to improve text readability.', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'overlay_color', __( 'Overlay Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::range( 'overlay_opacity', __( 'Overlay Opacity', 'kashida-coming-soon-maintenance-mode' ), 0, 100, '%' );
		self::card_end();
		echo '</div>';
		echo '</div></details>';
		self::fx_section();
		echo '<details class="kcsmm-design-section"><summary>' . esc_html__( 'Typography', 'kashida-coming-soon-maintenance-mode' ) . '</summary><div class="kcsmm-design-section-body">';
		self::card( __( 'Typography Settings', 'kashida-coming-soon-maintenance-mode' ), 'editor-textcolor', __( 'Choose Google Fonts and customize the font sizes for the maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		$fonts = array();
		foreach ( Kcsmm_Settings::fonts() as $f ) {
			$fonts[ $f ] = in_array( $f, array( 'Cairo', 'Tajawal', 'IBM Plex Sans Arabic', 'Noto Sans Arabic' ), true ) ? $f . ' (' . __( 'Arabic & Latin', 'kashida-coming-soon-maintenance-mode' ) . ')' : $f;
		}
		self::select( 'font_family', __( 'Font Family (Google Fonts)', 'kashida-coming-soon-maintenance-mode' ), $fonts );
		self::text( 'font_custom', __( 'Or use a custom Google Font', 'kashida-coming-soon-maintenance-mode' ), 'text', 'e.g. Cairo, Poppins, IBM Plex Sans Arabic' );
		echo '<p class="kcsmm-hint">' . esc_html__( 'Type the exact Google Fonts family name. If filled, it replaces the font above. Only the selected font and the chosen weights are loaded. Fonts are loaded from Google Fonts (fonts.googleapis.com), an external service. The family must offer the selected weights.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::card_end();
		self::card( __( 'Font Weights', 'kashida-coming-soon-maintenance-mode' ), 'admin-generic', __( 'Choose the default weight (thickness) for text.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-grid3">';
		self::select( 'w_headline', __( 'Headline Weight', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::weights() );
		self::select( 'w_body', __( 'Body Text Weight', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::weights() );
		self::select( 'w_button', __( 'Button Text Weight', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::weights() );
		echo '</div>';
		self::card_end();
		self::card( __( 'Font Sizes', 'kashida-coming-soon-maintenance-mode' ), 'editor-expand', __( 'Maximum sizes on large screens. Text scales down automatically on smaller screens.', 'kashida-coming-soon-maintenance-mode' ) );
		self::range( 's_headline', __( 'Headline Size', 'kashida-coming-soon-maintenance-mode' ), 28, 96 );
		self::range( 's_body', __( 'Body Text Size', 'kashida-coming-soon-maintenance-mode' ), 14, 32 );
		self::range( 's_button', __( 'Button Text Size', 'kashida-coming-soon-maintenance-mode' ), 12, 24 );
		self::card_end();
		echo '</div></details>';
		self::form_close();
		self::preview_panel( true );
		self::close_page();
	}


	public static function page_appearance() {
		self::open( 'kcsmm-appearance', true );
		self::form_open();
		self::card( __( 'Color Scheme', 'kashida-coming-soon-maintenance-mode' ), 'art', __( 'Customize the colors of the built-in maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-color-grid">';
		self::color( 'color_text', __( 'Primary Text Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_text_2', __( 'Secondary Text Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_card', __( 'Content Card Background', 'kashida-coming-soon-maintenance-mode' ), true );
		self::color( 'color_button', __( 'Button Background', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_button_text', __( 'Button Text Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'color_social', __( 'Social Icons Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::card_end();
		echo '<p class="kcsmm-hint">' . esc_html__( 'Background and typography options are on their own tabs.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::form_close();
		self::preview_panel( true );
		self::close_page();
	}

	public static function page_background() {
		$s = Kcsmm_Settings::all();
		self::open( 'kcsmm-background', true );
		self::form_open();
		self::card( __( 'Background Settings', 'kashida-coming-soon-maintenance-mode' ), 'format-image', __( 'Choose and customize the background for the maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		$types = array(
			'color'    => array( __( 'Solid Color', 'kashida-coming-soon-maintenance-mode' ), 'admin-appearance' ),
			'gradient' => array( __( 'Gradient', 'kashida-coming-soon-maintenance-mode' ), 'image-filter' ),
			'image'    => array( __( 'Image', 'kashida-coming-soon-maintenance-mode' ), 'format-image' ),
			'video'    => array( __( 'Video', 'kashida-coming-soon-maintenance-mode' ), 'format-video' ),
		);
		echo '<div class="kcsmm-types" role="radiogroup">';
		foreach ( $types as $k => $t ) {
			echo '<label class="kcsmm-type' . ( $s['bg_type'] === $k ? ' is-active' : '' ) . '"><input type="radio" name="' . esc_attr( self::n( 'bg_type' ) ) . '" value="' . esc_attr( $k ) . '"' . checked( $s['bg_type'], $k, false ) . '><span class="dashicons dashicons-' . esc_attr( $t[1] ) . '" aria-hidden="true"></span>' . esc_html( $t[0] ) . '</label>';
		}
		echo '</div>';
		self::card_end();

		echo '<div class="kcsmm-bgsec" data-type="color">';
		self::card( __( 'Solid Color', 'kashida-coming-soon-maintenance-mode' ), 'admin-appearance' );
		self::color( 'bg_color', __( 'Background Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::card_end();
		echo '</div><div class="kcsmm-bgsec" data-type="gradient">';
		self::card( __( 'Gradient', 'kashida-coming-soon-maintenance-mode' ), 'image-filter' );
		self::color( 'grad_1', __( 'First Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'grad_2', __( 'Second Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::select( 'grad_dir', __( 'Direction', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::directions() );
		self::card_end();
		echo '</div><div class="kcsmm-bgsec" data-type="image">';
		self::card( __( 'Image Background', 'kashida-coming-soon-maintenance-mode' ), 'format-image', __( 'Upload a background image and customize its display.', 'kashida-coming-soon-maintenance-mode' ) );
		self::media( 'bg_image_id', __( 'Background image', 'kashida-coming-soon-maintenance-mode' ), 'image', __( 'Change Image', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-grid3">';
		self::select( 'bg_position', __( 'Background Position', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::positions() );
		self::select( 'bg_size', __( 'Background Size', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::sizes() );
		self::select( 'bg_repeat', __( 'Background Repeat', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::repeats() );
		echo '</div><p class="kcsmm-tip"><strong>' . esc_html__( 'Tip:', 'kashida-coming-soon-maintenance-mode' ) . '</strong> ' . esc_html__( 'Use a high-quality, wide image (e.g. 1920 × 1080 px) for the best results on all devices.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::card_end();
		echo '</div><div class="kcsmm-bgsec" data-type="video">';
		self::card( __( 'Video Background', 'kashida-coming-soon-maintenance-mode' ), 'format-video', __( 'Autoplays muted and looped where the browser allows it. On mobile, slow connections and reduced-motion settings the fallback image is used instead.', 'kashida-coming-soon-maintenance-mode' ) );
		self::select( 'video_source', __( 'Video source', 'kashida-coming-soon-maintenance-mode' ), array( 'mp4' => __( 'MP4 file (Media Library)', 'kashida-coming-soon-maintenance-mode' ), 'url' => __( 'YouTube or Vimeo URL', 'kashida-coming-soon-maintenance-mode' ) ) );
		echo '<div class="kcsmm-vsec" data-src="mp4">';
		self::media( 'video_mp4_id', __( 'MP4 video', 'kashida-coming-soon-maintenance-mode' ), 'video', __( 'Select MP4', 'kashida-coming-soon-maintenance-mode' ) );
		echo '</div><div class="kcsmm-vsec" data-src="url">';
		self::text( 'video_url', __( 'YouTube or Vimeo URL', 'kashida-coming-soon-maintenance-mode' ), 'url', 'https://www.youtube.com/watch?v=…' );
		echo '</div>';
		self::media( 'video_poster_id', __( 'Fallback poster image', 'kashida-coming-soon-maintenance-mode' ), 'image', __( 'Change Image', 'kashida-coming-soon-maintenance-mode' ) );
		self::card_end();
		echo '</div>';

		echo '<div class="kcsmm-bgsec" data-type="image video">';
		self::card( __( 'Overlay (Optional)', 'kashida-coming-soon-maintenance-mode' ), 'layout', __( 'Add a colored overlay to improve text readability.', 'kashida-coming-soon-maintenance-mode' ) );
		self::color( 'overlay_color', __( 'Overlay Color', 'kashida-coming-soon-maintenance-mode' ) );
		self::range( 'overlay_opacity', __( 'Overlay Opacity', 'kashida-coming-soon-maintenance-mode' ), 0, 100, '%' );
		self::card_end();
		echo '</div>';
		self::form_close();
		self::preview_panel( true );
		self::close_page();
	}

	public static function page_typography() {
		self::open( 'kcsmm-typography', true );
		self::form_open();
		self::card( __( 'Typography Settings', 'kashida-coming-soon-maintenance-mode' ), 'editor-textcolor', __( 'Choose Google Fonts and customize the font sizes for the maintenance page.', 'kashida-coming-soon-maintenance-mode' ) );
		$fonts = array();
		foreach ( Kcsmm_Settings::fonts() as $f ) {
			$fonts[ $f ] = in_array( $f, array( 'Cairo', 'Tajawal', 'IBM Plex Sans Arabic', 'Noto Sans Arabic' ), true ) ? $f . ' (' . __( 'Arabic & Latin', 'kashida-coming-soon-maintenance-mode' ) . ')' : $f;
		}
		self::select( 'font_family', __( 'Font Family (Google Fonts)', 'kashida-coming-soon-maintenance-mode' ), $fonts );
		self::text( 'font_custom', __( 'Or use a custom Google Font', 'kashida-coming-soon-maintenance-mode' ), 'text', 'e.g. Cairo, Poppins, IBM Plex Sans Arabic' );
		echo '<p class="kcsmm-hint">' . esc_html__( 'Type the exact Google Fonts family name. If filled, it replaces the font above. Only the selected font and the chosen weights are loaded. Fonts are loaded from Google Fonts (fonts.googleapis.com), an external service. The family must offer the selected weights.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::card_end();
		self::card( __( 'Font Weights', 'kashida-coming-soon-maintenance-mode' ), 'admin-generic', __( 'Choose the default weight (thickness) for text.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<div class="kcsmm-grid3">';
		self::select( 'w_headline', __( 'Headline Weight', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::weights() );
		self::select( 'w_body', __( 'Body Text Weight', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::weights() );
		self::select( 'w_button', __( 'Button Text Weight', 'kashida-coming-soon-maintenance-mode' ), Kcsmm_Settings::weights() );
		echo '</div>';
		self::card_end();
		self::card( __( 'Font Sizes', 'kashida-coming-soon-maintenance-mode' ), 'editor-expand', __( 'Maximum sizes on large screens. Text scales down automatically on smaller screens.', 'kashida-coming-soon-maintenance-mode' ) );
		self::range( 's_headline', __( 'Headline Size', 'kashida-coming-soon-maintenance-mode' ), 28, 96 );
		self::range( 's_body', __( 'Body Text Size', 'kashida-coming-soon-maintenance-mode' ), 14, 32 );
		self::range( 's_button', __( 'Button Text Size', 'kashida-coming-soon-maintenance-mode' ), 12, 24 );
		self::card_end();
		self::form_close();
		self::preview_panel( true );
		self::close_page();
	}

	private static function render_kashida_plugin_promo() {
		$cache_key = 'kcsmm_wporg_author_plugins';
		$plugins   = get_transient( $cache_key );
		if ( false === $plugins ) {
			$api_url = add_query_arg(
				array(
					'action'  => 'query_plugins',
					'request' => array(
						'author'      => 'mrwanbg',
						'per_page'    => 100,
						'page'        => 1,
						'fields'      => array( 'icons' => true, 'short_description' => false, 'description' => false ),
					),
				),
				'https://api.wordpress.org/plugins/info/1.2/'
			);
			$response = wp_remote_get( $api_url, array( 'timeout' => 5, 'redirection' => 2, 'headers' => array( 'Accept' => 'application/json' ) ) );
			if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				$data  = json_decode( wp_remote_retrieve_body( $response ), true );
				$fresh = array();
				if ( is_array( $data ) && ! empty( $data['plugins'] ) && is_array( $data['plugins'] ) ) {
					foreach ( $data['plugins'] as $item ) {
						if ( ! is_array( $item ) || empty( $item['slug'] ) || empty( $item['name'] ) ) {
							continue;
						}
					$slug = sanitize_title( (string) $item['slug'] );
					if ( ! $slug || 'kashida-coming-soon-maintenance-mode' === $slug ) {
						continue;
					}
					$icons = isset( $item['icons'] ) && is_array( $item['icons'] ) ? $item['icons'] : array();
					$icon  = '';
					foreach ( array( '2x', '1x', 'svg', 'default' ) as $size ) {
						if ( ! empty( $icons[ $size ] ) && is_string( $icons[ $size ] ) ) {
							$icon = esc_url_raw( $icons[ $size ], array( 'https', 'http' ) );
							if ( $icon ) {
								break;
							}
						}
					}
					$fresh[ $slug ] = array(
						'slug'     => $slug,
						'name'     => sanitize_text_field( (string) $item['name'] ),
						'icon_url' => $icon,
					);
					}
				}
				if ( ! empty( $fresh ) ) {
					$plugins = array_values( $fresh );
					set_transient( $cache_key, $plugins, DAY_IN_SECONDS );
					set_transient( $cache_key . '_stale', $plugins, 30 * DAY_IN_SECONDS );
				}
			}
			if ( false === $plugins || ! is_array( $plugins ) ) {
				$plugins = get_transient( $cache_key . '_stale' );
			}
		}
		if ( ! is_array( $plugins ) || empty( $plugins ) ) {
			$plugins = array(
				array( 'slug' => 'kashida-branch-locator', 'name' => 'Kashida Branch Locator', 'icon_url' => '' ),
				array( 'slug' => 'kashida-color-library', 'name' => 'Kashida Color Library', 'icon_url' => '' ),
				array( 'slug' => 'kashida-hide-my-theme', 'name' => 'Kashida Hide my theme', 'icon_url' => '' ),
				array( 'slug' => 'kashida-image-optimizer', 'name' => 'Kashida Image Optimizer', 'icon_url' => '' ),
				array( 'slug' => 'kashida-video-embed', 'name' => 'Kashida Video Embed', 'icon_url' => '' ),
			);
		}
		$plugins = array_values(
			array_filter(
				$plugins,
				static function ( $item ) {
					return is_array( $item ) && ! empty( $item['slug'] ) && 'kashida-coming-soon-maintenance-mode' !== sanitize_title( (string) $item['slug'] );
				}
			)
		);
		if ( empty( $plugins ) ) {
			return;
		}
		echo '<section class="kcsmm-plugin-promo" aria-label="' . esc_attr__( 'More from Kashida', 'kashida-coming-soon-maintenance-mode' ) . '"><div class="kcsmm-plugin-promo-head"><span>' . esc_html__( 'Explore our plugins', 'kashida-coming-soon-maintenance-mode' ) . '</span><strong>' . esc_html__( 'More from Kashida', 'kashida-coming-soon-maintenance-mode' ) . '</strong></div><div class="kcsmm-plugin-promo-list">';
		foreach ( $plugins as $plugin ) {
			$slug = sanitize_title( (string) $plugin['slug'] );
			$name = isset( $plugin['name'] ) ? sanitize_text_field( (string) $plugin['name'] ) : $slug;
			$icon = ! empty( $plugin['icon_url'] ) ? esc_url( (string) $plugin['icon_url'] ) : '';
			echo '<a class="kcsmm-plugin-promo-item" href="' . esc_url( 'https://wordpress.org/plugins/' . $slug . '/' ) . '" target="_blank" rel="noopener noreferrer">';
			if ( $icon ) {
				echo '<img src="' . esc_url( $icon ) . '" alt="" loading="lazy" decoding="async">';
			} else {
				echo '<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>';
			}
			echo '<span>' . esc_html( $name ) . '</span></a>';
		}
		echo '</div></section>';
	}

	public static function page_help() {
		self::open( 'kcsmm-help', false );
		echo '<div class="kcsmm-main">';
		self::card( __( 'Getting Started', 'kashida-coming-soon-maintenance-mode' ), 'controls-play', __( 'Set up the plugin in a few simple steps.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<ol class="kcsmm-steps"><li>' . esc_html__( 'Activate Maintenance Mode on the General tab and save.', 'kashida-coming-soon-maintenance-mode' ) . '</li><li>' . esc_html__( 'Add your logo, headline and contact details on the Content tab.', 'kashida-coming-soon-maintenance-mode' ) . '</li><li>' . esc_html__( 'Customize colors, background and fonts.', 'kashida-coming-soon-maintenance-mode' ) . '</li><li>' . esc_html__( 'Copy the secret preview link and share it with your client.', 'kashida-coming-soon-maintenance-mode' ) . '</li><li>' . esc_html__( 'Done. Your website is hidden from the public.', 'kashida-coming-soon-maintenance-mode' ) . '</li></ol>';
		self::card_end();
		self::card( __( 'Design Modes', 'kashida-coming-soon-maintenance-mode' ), 'layout' );
		echo '<p><strong>' . esc_html__( 'Built-in Template', 'kashida-coming-soon-maintenance-mode' ) . '</strong> – ' . esc_html__( 'A customizable page with logo, message, contact buttons, social icons, background and typography options.', 'kashida-coming-soon-maintenance-mode' ) . '</p><p><strong>' . esc_html__( 'Custom Page (Page Builder Mode)', 'kashida-coming-soon-maintenance-mode' ) . '</strong> – ' . esc_html__( 'Any published page from your site is shown to the public as the maintenance page, rendered by your theme or builder.', 'kashida-coming-soon-maintenance-mode' ) . '</p>';
		self::card_end();
		self::card( __( 'Key Features', 'kashida-coming-soon-maintenance-mode' ), 'star-filled' );
		echo '<ul class="kcsmm-checks">';
		foreach ( array(
			__( 'Hide your website with a professional page.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Private preview link for clients (no login, no code).', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Copy and regenerate the preview link anytime; regenerating revokes old sessions.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Logged-in administrators can access the site normally.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Background options: color, gradient, image or video.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Google Fonts with full typography control.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'SEO friendly: sends HTTP 503 with Retry-After and noindex directives.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Responsive layouts with RTL and LTR support.', 'kashida-coming-soon-maintenance-mode' ),
		) as $f ) {
			echo '<li>' . esc_html( $f ) . '</li>';
		}
		echo '</ul>';
		self::card_end();
		self::card( __( 'FAQs', 'kashida-coming-soon-maintenance-mode' ), 'editor-help' );
		$faq = array(
			__( 'How do I hide my website?', 'kashida-coming-soon-maintenance-mode' )                       => __( 'Go to the General tab, switch Maintenance Mode on and click Save Changes. Visitors will see the maintenance page while administrators see the normal website.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'How does the private preview link work?', 'kashida-coming-soon-maintenance-mode' )         => __( 'Opening the secret link creates a secure session cookie in the visitor’s browser and removes the token from the address bar. No login or code is needed. The session expires according to the selected duration; Unlimited has no plugin-set expiry and lasts until the browser session ends or the link is regenerated. Regenerating the link revokes the old link and all existing sessions.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Can clients access the complete website?', 'kashida-coming-soon-maintenance-mode' )        => __( 'Yes. While their session is valid, clients can browse every page without reusing the link. If they clear cookies or the session expires, they need the link again.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Will maintenance mode affect Google indexing?', 'kashida-coming-soon-maintenance-mode' )   => __( 'The plugin sends HTTP 503 with a Retry-After header and noindex directives, which tells search engines the downtime is temporary. Long outages can still affect crawling, so keep maintenance short.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Can I use Elementor or another page builder?', 'kashida-coming-soon-maintenance-mode' )    => __( 'Yes, choose Custom Page mode and select a published page. The page is rendered by WordPress with your theme and builder. Compatibility depends on the builder, so please test your own setup.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Does the plugin support caching plugins?', 'kashida-coming-soon-maintenance-mode' )        => __( 'The plugin sends no-cache headers and sets the standard DONOTCACHE constants. External caches and CDNs may need a bypass rule for the cookie kcsmm_preview_session and the query parameter kc. See the readme for details.', 'kashida-coming-soon-maintenance-mode' ),
			__( 'Does the plugin support RTL?', 'kashida-coming-soon-maintenance-mode' )                    => __( 'Yes. The maintenance page and the dashboard follow the site language direction. Arabic-capable Google Fonts such as Tajawal, Cairo, IBM Plex Sans Arabic and Noto Sans Arabic are included.', 'kashida-coming-soon-maintenance-mode' ),
		);
		foreach ( $faq as $q => $a ) {
			echo '<details class="kcsmm-faq"><summary>' . esc_html( $q ) . '</summary><p>' . esc_html( $a ) . '</p></details>';
		}
		self::card_end();
		self::card( __( 'Need Support?', 'kashida-coming-soon-maintenance-mode' ), 'sos', __( 'For technical support, questions or assistance with our services, visit Kashida Media Services or contact our team.', 'kashida-coming-soon-maintenance-mode' ) );
		echo '<p><a class="button button-primary kcsmm-btn" href="' . esc_url( apply_filters( 'kcsmm_support_url', 'https://kashida.ly/' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Visit Kashida Website', 'kashida-coming-soon-maintenance-mode' ) . '</a> <a class="button kcsmm-btn-outline" href="mailto:mrwan@kashida.ly">' . esc_html__( 'Contact Support', 'kashida-coming-soon-maintenance-mode' ) . '</a></p>';
		self::card_end();
		echo '</div>';
		echo '<form id="kcsmm-preview-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" target="_blank"><input type="hidden" name="action" value="kcsmm_live_preview"><input type="hidden" name="kcsmm_builtin" value="0">';
		wp_nonce_field( 'kcsmm_preview', 'kcsmm_nonce' );
		echo '</form>';
		self::regen_form();
		self::render_kashida_plugin_promo();
		self::close_page();
	}
}
