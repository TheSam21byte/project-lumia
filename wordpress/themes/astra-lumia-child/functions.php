<?php
/**
 * Astra Lumia Child — Funciones principales del tema hijo para Tienda Lumia.
 *
 * Arquitectura modular:
 * - inc/mega-menu.php       -> Navbar estricto (Shop, Cart, My account) + Mega Menú dinámico.
 * - inc/catalog-filters.php -> Sidebar izquierda (25%) con filtros nativos de WooCommerce.
 * - assets/css/*            -> Tokens, Layout, Home, Mega Menú, Catálogo, WooCommerce y Chatbot.
 * - assets/js/*             -> Interacción accesible de Mega Menú, drawer de filtros y chips Lumia.
 *
 * No altera WordPress Core, Astra padre, pagos (Mercado Pago/Yape), impuestos ni Lumia Chat.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LUMIA_CHILD_VERSION', '1.2.0' );
define( 'LUMIA_CHILD_DIR', get_stylesheet_directory() );
define( 'LUMIA_CHILD_URI', get_stylesheet_directory_uri() );

require_once LUMIA_CHILD_DIR . '/inc/mega-menu.php';
require_once LUMIA_CHILD_DIR . '/inc/catalog-filters.php';

/**
 * Versión basada en filemtime para cache busting seguro.
 */
function astra_lumia_asset_version( string $relative_path ): string {
	$full_path = LUMIA_CHILD_DIR . '/' . ltrim( $relative_path, '/' );
	return file_exists( $full_path ) ? (string) filemtime( $full_path ) : LUMIA_CHILD_VERSION;
}

/**
 * Número de WhatsApp configurable (constante, variable de entorno o filtro).
 */
function astra_lumia_get_whatsapp_number(): string {
	$number = '';
	if ( defined( 'LUMIA_WHATSAPP_NUMBER' ) && is_string( LUMIA_WHATSAPP_NUMBER ) ) {
		$number = LUMIA_WHATSAPP_NUMBER;
	} elseif ( is_string( getenv( 'LUMIA_WHATSAPP_NUMBER' ) ) && '' !== getenv( 'LUMIA_WHATSAPP_NUMBER' ) ) {
		$number = (string) getenv( 'LUMIA_WHATSAPP_NUMBER' );
	} else {
		$number = '51999999999';
	}

	$number = (string) apply_filters( 'astra_lumia_whatsapp_number', $number );
	return preg_replace( '/\D+/', '', $number ) ?: '';
}

/**
 * Carga modular de hojas de estilo y scripts en frontend.
 */
function astra_lumia_enqueue_assets(): void {
	$parent_deps = wp_style_is( 'astra-theme-css', 'registered' ) ? array( 'astra-theme-css' ) : array();

	wp_enqueue_style(
		'astra-lumia-tokens',
		LUMIA_CHILD_URI . '/assets/css/tokens.css',
		$parent_deps,
		astra_lumia_asset_version( 'assets/css/tokens.css' )
	);

	wp_enqueue_style(
		'astra-lumia-layout',
		LUMIA_CHILD_URI . '/assets/css/layout.css',
		array( 'astra-lumia-tokens' ),
		astra_lumia_asset_version( 'assets/css/layout.css' )
	);

	wp_enqueue_style(
		'astra-lumia-mega-menu',
		LUMIA_CHILD_URI . '/assets/css/mega-menu.css',
		array( 'astra-lumia-layout' ),
		astra_lumia_asset_version( 'assets/css/mega-menu.css' )
	);

	if ( is_front_page() || is_page_template( 'page-ofertas.php' ) ) {
		wp_enqueue_style(
			'astra-lumia-home',
			LUMIA_CHILD_URI . '/assets/css/home.css',
			array( 'astra-lumia-layout' ),
			astra_lumia_asset_version( 'assets/css/home.css' )
		);
	}

	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_style(
			'astra-lumia-woocommerce',
			LUMIA_CHILD_URI . '/assets/css/woocommerce.css',
			array( 'astra-lumia-layout' ),
			astra_lumia_asset_version( 'assets/css/woocommerce.css' )
		);

		if ( astra_lumia_is_catalog_view() ) {
			wp_enqueue_style(
				'astra-lumia-catalog',
				LUMIA_CHILD_URI . '/assets/css/catalog.css',
				array( 'astra-lumia-woocommerce' ),
				astra_lumia_asset_version( 'assets/css/catalog.css' )
			);
		}
	}

	$chat_deps = wp_style_is( 'lumia-chat-style', 'registered' )
		? array( 'astra-lumia-tokens', 'lumia-chat-style' )
		: array( 'astra-lumia-tokens' );

	wp_enqueue_style(
		'astra-lumia-chatbot',
		LUMIA_CHILD_URI . '/assets/css/chatbot.css',
		$chat_deps,
		astra_lumia_asset_version( 'assets/css/chatbot.css' )
	);

	wp_enqueue_script(
		'astra-lumia-nav-filters',
		LUMIA_CHILD_URI . '/assets/js/lumia-nav-filters.js',
		array(),
		astra_lumia_asset_version( 'assets/js/lumia-nav-filters.js' ),
		true
	);

	wp_enqueue_script(
		'astra-lumia-ui',
		LUMIA_CHILD_URI . '/assets/js/lumia-ui.js',
		array(),
		astra_lumia_asset_version( 'assets/js/lumia-ui.js' ),
		true
	);

	wp_localize_script(
		'astra-lumia-ui',
		'AstraLumiaUI',
		array(
			'placeholder' => __( 'Pregunta por ASUS, Samsung, iPhone, precios o stock...', 'astra-lumia-child' ),
			'suggestions' => array(
				__( 'Laptops ASUS', 'astra-lumia-child' ),
				__( 'Samsung en stock', 'astra-lumia-child' ),
				__( 'Precio del iPhone 16', 'astra-lumia-child' ),
				__( 'SSD 1 TB', 'astra-lumia-child' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'astra_lumia_enqueue_assets', 30 );

/**
 * Carga tokens y layout en el Editor de Bloques.
 */
function astra_lumia_enqueue_editor_assets(): void {
	wp_enqueue_style(
		'astra-lumia-editor-tokens',
		LUMIA_CHILD_URI . '/assets/css/tokens.css',
		array(),
		astra_lumia_asset_version( 'assets/css/tokens.css' )
	);
	wp_enqueue_style(
		'astra-lumia-editor-layout',
		LUMIA_CHILD_URI . '/assets/css/layout.css',
		array( 'astra-lumia-editor-tokens' ),
		astra_lumia_asset_version( 'assets/css/layout.css' )
	);
}
add_action( 'enqueue_block_editor_assets', 'astra_lumia_enqueue_editor_assets' );

/**
 * Top bar superior oscura con mensaje promocional.
 */
function astra_lumia_render_top_bar(): void {
	if ( is_admin() ) {
		return;
	}
	$promo_text = apply_filters(
		'astra_lumia_topbar_text',
		__( 'Envíos a todo el Perú · Paga seguro con Mercado Pago y Yape · Tecnología 100% original con garantía', 'astra-lumia-child' )
	);
	?>
	<div class="lumia-topbar" role="region" aria-label="<?php esc_attr_e( 'Aviso promocional', 'astra-lumia-child' ); ?>">
		<div class="lumia-topbar__inner">
			<span class="lumia-topbar__dot" aria-hidden="true"></span>
			<p class="lumia-topbar__text"><?php echo esc_html( (string) $promo_text ); ?></p>
		</div>
	</div>
	<?php
}
add_action( 'wp_body_open', 'astra_lumia_render_top_bar', 5 );

/**
 * Botón flotante de WhatsApp (se oculta en Checkout para evitar distracciones en el pago).
 */
function astra_lumia_render_whatsapp_button(): void {
	if ( is_admin() || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		return;
	}

	$number = astra_lumia_get_whatsapp_number();
	if ( '' === $number ) {
		return;
	}

	$default_msg = __( 'Hola Tienda Lumia, quiero consultar sobre sus productos tecnológicos.', 'astra-lumia-child' );
	$wa_url      = 'https://wa.me/' . rawurlencode( $number ) . '?text=' . rawurlencode( (string) apply_filters( 'astra_lumia_whatsapp_message', $default_msg ) );
	?>
	<a
		class="lumia-whatsapp-fab"
		href="<?php echo esc_url( $wa_url ); ?>"
		target="_blank"
		rel="noopener noreferrer"
		aria-label="<?php esc_attr_e( 'Chatear por WhatsApp con Tienda Lumia', 'astra-lumia-child' ); ?>"
	>
		<svg class="lumia-whatsapp-fab__icon" viewBox="0 0 32 32" width="24" height="24" aria-hidden="true" focusable="false">
			<path fill="currentColor" d="M16.04 3C8.86 3 3.04 8.82 3.04 16c0 2.29.6 4.53 1.74 6.5L3 29l6.67-1.75A12.94 12.94 0 0 0 16.04 29C23.22 29 29.04 23.18 29.04 16S23.22 3 16.04 3zm0 23.62c-2.06 0-4.08-.55-5.84-1.6l-.42-.25-3.96 1.04 1.06-3.86-.27-.44a10.57 10.57 0 0 1-1.62-5.51c0-5.84 4.75-10.59 10.6-10.59 2.83 0 5.49 1.1 7.49 3.1a10.52 10.52 0 0 1 3.1 7.49c0 5.85-4.76 10.62-10.14 10.62zm5.81-7.93c-.32-.16-1.88-.93-2.17-1.03-.29-.11-.5-.16-.71.16-.21.32-.82 1.03-1 1.24-.18.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.18-.32-.02-.49.14-.65.14-.14.32-.37.48-.55.16-.18.21-.32.32-.53.11-.21.05-.4-.03-.55-.08-.16-.71-1.72-.98-2.36-.26-.62-.52-.54-.71-.55h-.61c-.21 0-.55.08-.84.4-.29.32-1.11 1.08-1.11 2.64s1.14 3.06 1.3 3.27c.16.21 2.24 3.42 5.43 4.8.76.33 1.35.52 1.81.67.76.24 1.45.21 2 .13.61-.09 1.88-.77 2.14-1.51.26-.74.26-1.38.18-1.51-.08-.13-.29-.21-.61-.37z"/>
		</svg>
		<span class="lumia-whatsapp-fab__label">WhatsApp</span>
	</a>
	<?php
}
add_action( 'wp_footer', 'astra_lumia_render_whatsapp_button', 25 );

/**
 * Footer legal de solo texto con enlaces dinámicos a Política de privacidad
 * y Refund and Returns Policy.
 */
function astra_lumia_render_legal_footer(): void {
	if ( is_admin() ) {
		return;
	}

	$privacy_id  = (int) get_option( 'wp_page_for_privacy_policy' );
	$privacy_url = $privacy_id > 0 ? get_permalink( $privacy_id ) : home_url( '/privacy-policy/' );

	$refund_page = get_page_by_path( 'refund_returns' );
	if ( ! $refund_page ) {
		$refund_page = get_page_by_path( 'refund-and-returns-policy' );
	}
	$refund_url = $refund_page instanceof WP_Post ? get_permalink( $refund_page->ID ) : home_url( '/refund_returns/' );
	?>
	<div class="lumia-legal-footer" role="contentinfo" aria-label="<?php esc_attr_e( 'Enlaces legales', 'astra-lumia-child' ); ?>">
		<div class="lumia-container lumia-legal-footer__inner">
			<a href="<?php echo esc_url( (string) $privacy_url ); ?>"><?php esc_html_e( 'Política de privacidad', 'astra-lumia-child' ); ?></a>
			<span class="lumia-legal-footer__sep" aria-hidden="true">·</span>
			<a href="<?php echo esc_url( (string) $refund_url ); ?>"><?php esc_html_e( 'Refund and Returns Policy', 'astra-lumia-child' ); ?></a>
		</div>
	</div>
	<?php
}
add_action( 'astra_footer_before', 'astra_lumia_render_legal_footer', 10 );

/**
 * Registra los patrones de bloques reutilizables.
 */
function astra_lumia_register_block_patterns(): void {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'lumia-tech',
			array( 'label' => __( 'Lumia Tech', 'astra-lumia-child' ) )
		);
	}
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}
	$pattern_files = array(
		'home-hero'              => __( 'Lumia — Hero Tecnológico', 'astra-lumia-child' ),
		'home-categories'        => __( 'Lumia — Categorías Tecnológicas', 'astra-lumia-child' ),
		'home-featured-products' => __( 'Lumia — Productos Destacados (WooCommerce)', 'astra-lumia-child' ),
		'home-benefits'          => __( 'Lumia — Ventajas de la Tienda', 'astra-lumia-child' ),
		'home-full-landing'      => __( 'Lumia — Portada Completa', 'astra-lumia-child' ),
		'footer-lumia'           => __( 'Lumia — Footer Institucional', 'astra-lumia-child' ),
	);
	foreach ( $pattern_files as $slug => $title ) {
		$file = LUMIA_CHILD_DIR . '/patterns/' . $slug . '.php';
		if ( ! file_exists( $file ) ) {
			continue;
		}
		ob_start();
		include $file;
		$content = trim( (string) ob_get_clean() );
		if ( '' !== $content ) {
			register_block_pattern(
				'astra-lumia/' . $slug,
				array(
					'title'      => $title,
					'categories' => array( 'lumia-tech' ),
					'content'    => $content,
				)
			);
		}
	}
}
add_action( 'init', 'astra_lumia_register_block_patterns' );

/**
 * Clases auxiliares en <body>.
 */
function astra_lumia_body_classes( array $classes ): array {
	$classes[] = 'lumia-tech-theme';
	if ( is_front_page() ) {
		$classes[] = 'lumia-front-page';
	}
	if ( astra_lumia_is_catalog_view() ) {
		$classes[] = 'lumia-catalog-page';
	}
	return $classes;
}
add_filter( 'body_class', 'astra_lumia_body_classes' );
