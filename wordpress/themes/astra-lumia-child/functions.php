<?php
/**
 * Astra Lumia Child — Funciones principales del tema hijo para Lumia Tech.
 *
 * Arquitectura modular:
 * - inc/mega-menu.php       -> Navbar estricto (Shop, Cart, My account) + Mega Menú dinámico.
 * - inc/catalog-filters.php -> Sidebar izquierda (25%) con filtros nativos de WooCommerce.
 * - inc/home-sections.php   -> Helpers de datos reales y configuración de portada.
 * - inc/footer.php          -> Footer institucional único (desactiva el footer por defecto de Astra).
 *
 * No altera WordPress Core, Astra padre, pagos, pedidos, impuestos ni Lumia Chat.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LUMIA_CHILD_VERSION', '1.3.0' );
define( 'LUMIA_CHILD_DIR', get_stylesheet_directory() );
define( 'LUMIA_CHILD_URI', get_stylesheet_directory_uri() );

require_once LUMIA_CHILD_DIR . '/inc/mega-menu.php';
require_once LUMIA_CHILD_DIR . '/inc/catalog-filters.php';
require_once LUMIA_CHILD_DIR . '/inc/home-sections.php';
require_once LUMIA_CHILD_DIR . '/inc/footer.php';

/**
 * Versión basada en filemtime para cache busting seguro.
 */
function astra_lumia_asset_version( string $relative_path ): string {
	$full_path = LUMIA_CHILD_DIR . '/' . ltrim( $relative_path, '/' );
	return file_exists( $full_path ) ? (string) filemtime( $full_path ) : LUMIA_CHILD_VERSION;
}

/**
 * Registra opciones en Apariencia -> Personalizar -> Lumia Tech: WhatsApp.
 *
 * @param WP_Customize_Manager $wp_customize Instancia del Personalizador.
 */
function astra_lumia_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section(
		'lumia_whatsapp_section',
		array(
			'title'       => __( 'Lumia Tech: WhatsApp', 'astra-lumia-child' ),
			'description' => __( 'Configura el número de teléfono (con código de país, ej: 51987654321) y el mensaje inicial del botón de WhatsApp.', 'astra-lumia-child' ),
			'priority'    => 160,
		)
	);

	$wp_customize->add_setting(
		'lumia_whatsapp_number',
		array(
			'default'           => '',
			'sanitize_callback' => static fn( $value ) => preg_replace( '/\D+/', '', (string) $value ) ?: '',
		)
	);

	$wp_customize->add_control(
		'lumia_whatsapp_number',
		array(
			'label'       => __( 'Número de WhatsApp (solo dígitos, con código de país)', 'astra-lumia-child' ),
			'description' => __( 'Ejemplo para Perú: 51987654321 (sin + ni espacios).', 'astra-lumia-child' ),
			'section'     => 'lumia_whatsapp_section',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'lumia_whatsapp_message',
		array(
			'default'           => __( 'Hola Lumia Tech, quiero consultar sobre sus productos tecnológicos.', 'astra-lumia-child' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);

	$wp_customize->add_control(
		'lumia_whatsapp_message',
		array(
			'label'   => __( 'Mensaje inicial de WhatsApp', 'astra-lumia-child' ),
			'section' => 'lumia_whatsapp_section',
			'type'    => 'text',
		)
	);
}
add_action( 'customize_register', 'astra_lumia_customize_register' );

/**
 * Número de WhatsApp configurable (Personalizador > Constante > Env > Filtro).
 */
function astra_lumia_get_whatsapp_number(): string {
	$customizer_num = trim( (string) get_theme_mod( 'lumia_whatsapp_number', '' ) );
	if ( '' !== $customizer_num ) {
		$number = $customizer_num;
	} elseif ( defined( 'LUMIA_WHATSAPP_NUMBER' ) && is_string( LUMIA_WHATSAPP_NUMBER ) && '' !== trim( LUMIA_WHATSAPP_NUMBER ) ) {
		$number = LUMIA_WHATSAPP_NUMBER;
	} elseif ( is_string( getenv( 'LUMIA_WHATSAPP_NUMBER' ) ) && '' !== trim( (string) getenv( 'LUMIA_WHATSAPP_NUMBER' ) ) ) {
		$number = (string) getenv( 'LUMIA_WHATSAPP_NUMBER' );
	} else {
		// Valor de respaldo para pruebas locales; configúralo en Apariencia -> Personalizar -> Lumia Tech: WhatsApp
		$number = '51900000000';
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
 * Top bar superior compacta con información comercial real y verificable.
 */
function astra_lumia_render_top_bar(): void {
	if ( is_admin() ) {
		return;
	}

	$parts = array( __( 'Lumia Tech · Precios en soles (PEN)', 'astra-lumia-child' ) );
	$zones = astra_lumia_get_configured_shipping_zones();
	if ( ! empty( $zones ) ) {
		$parts[] = sprintf( __( 'Envíos configurados: %s', 'astra-lumia-child' ), implode( ', ', $zones ) );
	}
	$parts[] = __( 'Asesoría inmediata con Lumia IA', 'astra-lumia-child' );

	$promo_text = (string) apply_filters( 'astra_lumia_topbar_text', implode( ' · ', $parts ) );
	?>
	<div class="lumia-topbar" role="region" aria-label="<?php esc_attr_e( 'Información comercial', 'astra-lumia-child' ); ?>">
		<div class="lumia-topbar__inner">
			<span class="lumia-topbar__dot" aria-hidden="true"></span>
			<p class="lumia-topbar__text"><?php echo esc_html( $promo_text ); ?></p>
		</div>
	</div>
	<?php
}
add_action( 'wp_body_open', 'astra_lumia_render_top_bar', 5 );

/**
 * Botón flotante de WhatsApp (ubicado en la esquina inferior izquierda).
 * Solo se muestra cuando existe un número real configurado y nunca en Checkout.
 */
function astra_lumia_render_whatsapp_button(): void {
	if ( is_admin() || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
		return;
	}

	$number = astra_lumia_get_whatsapp_number();
	if ( '' === $number ) {
		return;
	}

	$default_msg = trim( (string) get_theme_mod( 'lumia_whatsapp_message', '' ) );
	if ( '' === $default_msg ) {
		$default_msg = __( 'Hola Lumia Tech, quiero consultar sobre sus productos tecnológicos.', 'astra-lumia-child' );
	}
	$wa_url = 'https://wa.me/' . rawurlencode( $number ) . '?text=' . rawurlencode( (string) apply_filters( 'astra_lumia_whatsapp_message', $default_msg ) );
	?>
	<a
		class="lumia-whatsapp-fab"
		href="<?php echo esc_url( $wa_url ); ?>"
		target="_blank"
		rel="noopener noreferrer"
		aria-label="<?php esc_attr_e( 'Chatear por WhatsApp con Lumia Tech', 'astra-lumia-child' ); ?>"
	>
		<svg class="lumia-whatsapp-fab__icon" viewBox="0 0 32 32" width="22" height="22" aria-hidden="true" focusable="false">
			<path fill="currentColor" d="M16.04 3C8.86 3 3.04 8.82 3.04 16c0 2.29.6 4.53 1.74 6.5L3 29l6.67-1.75A12.94 12.94 0 0 0 16.04 29C23.22 29 29.04 23.18 29.04 16S23.22 3 16.04 3zm0 23.62c-2.06 0-4.08-.55-5.84-1.6l-.42-.25-3.96 1.04 1.06-3.86-.27-.44a10.57 10.57 0 0 1-1.62-5.51c0-5.84 4.75-10.59 10.6-10.59 2.83 0 5.49 1.1 7.49 3.1a10.52 10.52 0 0 1 3.1 7.49c0 5.85-4.76 10.62-10.14 10.62zm5.81-7.93c-.32-.16-1.88-.93-2.17-1.03-.29-.11-.5-.16-.71.16-.21.32-.82 1.03-1 1.24-.18.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.18-.32-.02-.49.14-.65.14-.14.32-.37.48-.55.16-.18.21-.32.32-.53.11-.21.05-.4-.03-.55-.08-.16-.71-1.72-.98-2.36-.26-.62-.52-.54-.71-.55h-.61c-.21 0-.55.08-.84.4-.29.32-1.11 1.08-1.11 2.64s1.14 3.06 1.3 3.27c.16.21 2.24 3.42 5.43 4.8.76.33 1.35.52 1.81.67.76.24 1.45.21 2 .13.61-.09 1.88-.77 2.14-1.51.26-.74.26-1.38.18-1.51-.08-.13-.29-.21-.61-.37z"/>
		</svg>
		<span class="lumia-whatsapp-fab__label">WhatsApp</span>
	</a>
	<?php
}
add_action( 'wp_footer', 'astra_lumia_render_whatsapp_button', 25 );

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
