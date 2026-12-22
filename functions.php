<?php
/**
 * Theme setup.
 */

define( 'SLN_VERSION', '1.0.0-' . filemtime( get_template_directory() . '/style.css' ) );

if ( ! function_exists( 'tw_main_menu_args' ) ) {
	function tw_main_menu_args( $args = array() ) {
		$menu = wp_get_nav_menu_object( 'Main Menu' );
		if ( ! $menu ) {
			$menu = wp_get_nav_menu_object( 'main-menu' );
		}
		if ( $menu ) {
			$args['menu'] = (int) $menu->term_id;
		}
		return $args;
	}
}

require_once get_template_directory() . '/inc/section-defs.php';
require_once get_template_directory() . '/inc/template-functions.php';
require_once get_template_directory() . '/inc/customizer.php';
require_once get_template_directory() . '/inc/woocommerce.php';
require_once get_template_directory() . '/inc/service-products.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/maintenance.php';

/**
 * Child themes store Customizer values separately. Stockline-C should show
 * the parent theme's saved content, and later Customizer publishes should
 * update that same parent copy.
 */
function sln_child_reads_parent_theme_mods( $mods ) {
	if ( get_stylesheet() === get_template() ) {
		return $mods;
	}
	$parent_mods = get_option( 'theme_mods_' . get_template() );
	if ( ! is_array( $parent_mods ) ) {
		return $mods;
	}
	return $parent_mods;
}

function sln_child_saves_parent_theme_mods( $value ) {
	if ( get_stylesheet() !== get_template() ) {
		update_option( 'theme_mods_' . get_template(), $value );
	}
	return $value;
}

$sln_theme_mods_key = 'theme_mods_' . get_stylesheet();
add_filter( 'option_' . $sln_theme_mods_key, 'sln_child_reads_parent_theme_mods' );
add_filter( 'pre_update_option_' . $sln_theme_mods_key, 'sln_child_saves_parent_theme_mods' );

function sln_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce' );

	register_nav_menus(
		array(
			'primary'        => 'Primary Navigation',
			'footer_shop'    => 'Footer — Shop Column',
			'footer_company' => 'Footer — Company Column',
		)
	);
}
add_action( 'after_setup_theme', 'sln_setup' );

function sln_flush_permalinks_on_activation() {
	sln_ensure_pages();
	if ( '' === get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'sln_flush_permalinks_on_activation' );

function sln_ensure_pages_once() {
	if ( get_option( 'sln_pages_ready' ) ) {
		return;
	}
	sln_ensure_pages();
	update_option( 'sln_pages_ready', '1' );
}
add_action( 'admin_init', 'sln_ensure_pages_once' );

function sln_ensure_pages() {
	$pages = array(
		'service'   => 'Service',
		'financing' => 'Financing',
		'about'     => 'About',
		'contact'   => 'Contact',
		'brands'    => 'Brands',
	);
	foreach ( $pages as $slug => $title ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			continue;
		}
		wp_insert_post(
			array(
				'post_title'  => $title,
				'post_name'   => $slug,
				'post_status' => 'publish',
				'post_type'   => 'page',
			)
		);
	}
}

function sln_enqueue_assets() {
	$font = sln_mod( 'sln_font_family', 'Inter' );
	wp_enqueue_style( 'sln-fonts', sln_google_fonts_url( $font ), array(), null );
	wp_enqueue_style( 'sln-style', get_template_directory_uri() . '/style.css', array( 'sln-fonts' ), SLN_VERSION );
	if ( get_stylesheet() !== get_template() ) {
		wp_enqueue_style( 'sln-child-style', get_stylesheet_uri(), array( 'sln-style' ), wp_get_theme()->get( 'Version' ) );
	}
	$deps = ( function_exists( 'sln_ecommerce_enabled' ) && sln_ecommerce_enabled() ) ? array( 'jquery' ) : array();
	wp_enqueue_script( 'sln-frontend', get_template_directory_uri() . '/assets/js/frontend.js', $deps, SLN_VERSION, true );
	wp_localize_script(
		'sln-frontend',
		'slnSearch',
		array(
			'ajaxUrl'     => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'sln_search' ),
			'suggestions' => (bool) sln_mod( 'sln_header_search_suggestions', true ),
			'empty'       => 'No products match',
			'viewAll'     => 'View all results',
		)
	);
	wp_localize_script(
		'sln-frontend',
		'slnContactForm',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'sln_contact_message' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'sln_enqueue_assets' );

/**
 * Sends the contact page form. Home, service, and product forms stay as they are.
 */
function sln_submit_contact_message() {
	check_ajax_referer( 'sln_contact_message', 'nonce' );

	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$topic   = isset( $_POST['topic'] ) ? sanitize_text_field( wp_unslash( $_POST['topic'] ) ) : '';
	$model   = isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	if ( ! $name || ! is_email( $email ) || ! $message ) {
		wp_send_json_error( array( 'message' => 'Please complete the required fields.' ), 400 );
	}

	$recipient = sanitize_email( sln_field( 'contact', 'form_info', 'recipient_email' ) );
	if ( ! is_email( $recipient ) ) {
		$recipient = sanitize_email( get_option( 'admin_email' ) );
	}
	$sender_name  = sanitize_text_field( sln_field( 'contact', 'form_info', 'sender_name' ) );
	$sender_email = sanitize_email( sln_field( 'contact', 'form_info', 'sender_email' ) );
	if ( '' === $sender_name ) {
		$sender_name = get_bloginfo( 'name' );
	}
	if ( ! is_email( $sender_email ) ) {
		$sender_email = sanitize_email( get_option( 'admin_email' ) );
	}
	$subject = sanitize_text_field( sln_field( 'contact', 'form_info', 'subject' ) );
	if ( '' === $subject ) {
		$subject = 'New contact message';
	}
	$body = implode(
		"\n",
		array(
			'Name: ' . $name,
			'Email: ' . $email,
			'Topic: ' . ( $topic ? $topic : 'Not provided' ),
			'Model: ' . ( $model ? $model : 'Not provided' ),
			'',
			'Message:',
			$message,
		)
	);
	$from_email = static function () use ( $sender_email ) {
		return $sender_email;
	};
	$from_name = static function () use ( $sender_name ) {
		return $sender_name;
	};
	add_filter( 'wp_mail_from', $from_email );
	add_filter( 'wp_mail_from_name', $from_name );
	$sent = wp_mail(
		$recipient,
		$subject,
		$body,
		array(
			'Content-Type: text/plain; charset=UTF-8',
			'Reply-To: ' . $name . ' <' . $email . '>',
		)
	);
	remove_filter( 'wp_mail_from', $from_email );
	remove_filter( 'wp_mail_from_name', $from_name );

	if ( ! $sent ) {
		wp_send_json_error( array( 'message' => 'The message could not be sent.' ), 500 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_sln_contact_message', 'sln_submit_contact_message' );
add_action( 'wp_ajax_nopriv_sln_contact_message', 'sln_submit_contact_message' );

function sln_output_dynamic_styles() {
	$font  = sln_sanitize_font_family( sln_mod( 'sln_font_family', 'Inter' ) );
	$scale = sln_sanitize_font_scale( sln_mod( 'sln_font_scale', '100' ) );
	$vars  = array( '--sl-font' => "'" . str_replace( "'", '', $font ) . "', sans-serif" );
	foreach ( sln_color_vars() as $name => $value ) {
		if ( $value ) {
			$vars[ $name ] = $value;
		}
	}
	$top_bg   = sanitize_hex_color( sln_mod( 'sln_header_topbar_bg', '#080B12' ) );
	$top_text = sanitize_hex_color( sln_mod( 'sln_header_topbar_text', '#98A4B8' ) );
	if ( $top_bg ) {
		$vars['--sl-bar-bg'] = $top_bg;
	}
	if ( $top_text ) {
		$vars['--sl-bar-text'] = $top_text;
	}

	echo '<style id="sln-dynamic-styles">:root{';
	foreach ( $vars as $name => $value ) {
		echo $name . ':' . $value . ';';
	}
	echo '}html{font-size:calc(15px * ' . $scale . ' / 100);}</style>' . "\n";
}
add_action( 'wp_head', 'sln_output_dynamic_styles', 20 );

function sln_customize_preview_assets() {
	wp_enqueue_script(
		'sln-customizer-preview',
		get_template_directory_uri() . '/assets/js/customizer-preview.js',
		array( 'customize-preview' ),
		SLN_VERSION,
		true
	);
}
add_action( 'customize_preview_init', 'sln_customize_preview_assets' );

function sln_body_classes( $classes ) {
	$classes[] = 'sl-nav-' . sln_sanitize_nav_style( sln_mod( 'sln_nav_text_style', 'none' ) );
	if ( function_exists( 'sln_ecommerce_enabled' ) && sln_ecommerce_enabled() ) {
		$classes[] = 'sl-selling';
	}
	return $classes;
}
add_filter( 'body_class', 'sln_body_classes' );

function sln_woocommerce_missing_notice() {
	if ( class_exists( 'WooCommerce' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>' . esc_html( wp_get_theme()->get( 'Name' ) ) . '</strong> needs WooCommerce for the catalog. Product sections stay hidden until it is active. <a href="' . esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ) . '">Install WooCommerce</a>.</p></div>';
}
add_action( 'admin_notices', 'sln_woocommerce_missing_notice' );

function sln_output_gtm_head() {
	$gtm_id = sln_mod( 'sln_gtm_id', '' );
	if ( ! $gtm_id ) {
		return;
	}
	echo "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm_id ) . "');</script>\n";
}
add_action( 'wp_head', 'sln_output_gtm_head', 1 );

function sln_output_gtm_body() {
	$gtm_id = sln_mod( 'sln_gtm_id', '' );
	if ( ! $gtm_id ) {
		return;
	}
	echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $gtm_id ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
}
add_action( 'wp_body_open', 'sln_output_gtm_body' );

function sln_output_ga4() {
	$ga4_id = sln_mod( 'sln_ga4_id', '' );
	if ( ! $ga4_id ) {
		return;
	}
	echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr( $ga4_id ) . '"></script>';
	echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . esc_js( $ga4_id ) . "');</script>\n";
}
add_action( 'wp_head', 'sln_output_ga4' );

function sln_targetcrm_environments() {
	return array(
		'qa'         => array(
			'label' => 'QA',
			'url'   => 'https://targetcrmqa.z19.web.core.windows.net/widget.js',
		),
		'staging'    => array(
			'label' => 'Staging',
			'url'   => 'https://targetcrmstaging.z19.web.core.windows.net/widget.js',
		),
		'production' => array(
			'label' => 'Production',
			'url'   => 'https://app.constellationdealer.com/widget.js',
		),
	);
}

function sln_targetcrm_environment_choices() {
	$choices = array();
	foreach ( sln_targetcrm_environments() as $key => $env ) {
		$choices[ $key ] = $env['label'];
	}
	return $choices;
}

function sln_sanitize_targetcrm_environment( $value ) {
	$value = sanitize_key( $value );
	$envs  = sln_targetcrm_environments();
	return isset( $envs[ $value ] ) ? $value : 'production';
}

function sln_output_targetcrm_widget() {
	$client_id = sln_mod( 'sln_targetcrm_client_id', '' );
	if ( ! $client_id ) {
		return;
	}
	$envs = sln_targetcrm_environments();
	$env  = sln_sanitize_targetcrm_environment( sln_mod( 'sln_targetcrm_environment', 'production' ) );
	echo '<script src="' . esc_url( $envs[ $env ]['url'] ) . '" id="target-crm-widget" data-client-id="' . esc_attr( $client_id ) . '" defer></script>';
}
add_action( 'wp_footer', 'sln_output_targetcrm_widget' );
