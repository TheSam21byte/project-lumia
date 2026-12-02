<?php
/**
 * Footer único institucional para Lumia Tech.
 *
 * - Desactiva limpiamente la salida predeterminada del footer de Astra mediante sus hooks oficiales
 *   (sin ocultarlo por CSS y preservando wp_footer(), mobile_popup y mobile_cart_flyout).
 * - Renderiza un único elemento <footer> con landmark contentinfo en todas las páginas.
 * - Muestra exclusivamente enlaces hacia páginas existentes y publicadas.
 * - Elimina "Powered by Astra WordPress Theme" y mantiene un único copyright dinámico.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Desactiva el marcado del footer predeterminado de Astra y registra el footer único de Lumia Tech.
 */
function astra_lumia_setup_unified_footer(): void {
	// Desactivar Footer Builder de Astra (Astra 3.x / 4.x) sin afectar popups móviles
	if ( class_exists( 'Astra_Builder_Footer' ) ) {
		remove_action( 'astra_footer', array( Astra_Builder_Footer::get_instance(), 'footer_markup' ), 10 );
	}
	// Desactivar también el hook clásico por compatibilidad
	remove_action( 'astra_footer', 'astra_footer_markup', 10 );

	add_action( 'astra_footer', 'astra_lumia_render_unified_footer', 20 );
}
add_action( 'wp', 'astra_lumia_setup_unified_footer', 20 );

/**
 * Devuelve la URL de una página solo si existe y está publicada (`publish`).
 *
 * @param int|string $page_ref ID de página o slug.
 * @return string URL o cadena vacía si no está publicada.
 */
function astra_lumia_get_published_page_url( $page_ref ): string {
	$post = null;
	if ( is_int( $page_ref ) && $page_ref > 0 ) {
		$post = get_post( $page_ref );
	} elseif ( is_string( $page_ref ) && '' !== $page_ref ) {
		$post = get_page_by_path( $page_ref );
	}

	if ( $post instanceof WP_Post && 'publish' === $post->post_status ) {
		$url = get_permalink( $post->ID );
		return is_string( $url ) ? $url : '';
	}

	return '';
}

/**
 * Renderiza el único <footer> institucional de Lumia Tech.
 */
function astra_lumia_render_unified_footer(): void {
	if ( is_admin() ) {
		return;
	}

	$shop_id    = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'shop' ) : 0;
	$cart_id    = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'cart' ) : 0;
	$account_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'myaccount' ) : 0;
	$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );

	$shop_url    = astra_lumia_get_published_page_url( $shop_id );
	$cart_url    = astra_lumia_get_published_page_url( $cart_id );
	$account_url = astra_lumia_get_published_page_url( $account_id );

	$contact_url = astra_lumia_get_published_page_url( 'contacto' );
	$faq_url     = astra_lumia_get_published_page_url( 'preguntas-frecuentes' ) ?: astra_lumia_get_published_page_url( 'ayuda' );
	$privacy_url = astra_lumia_get_published_page_url( $privacy_id );
	$refund_url  = astra_lumia_get_published_page_url( 'refund_returns' ) ?: astra_lumia_get_published_page_url( 'refund-and-returns-policy' );

	$payment_methods = function_exists( 'astra_lumia_get_enabled_payment_titles' ) ? astra_lumia_get_enabled_payment_titles() : array();
	$wa_number       = function_exists( 'astra_lumia_get_whatsapp_number' ) ? astra_lumia_get_whatsapp_number() : '';
	$location        = function_exists( 'astra_lumia_get_location_config' ) ? astra_lumia_get_location_config() : array();

	$help_links = array();
	if ( '' !== $contact_url ) {
		$help_links[] = array( 'label' => __( 'Contacto', 'astra-lumia-child' ), 'url' => $contact_url );
	}
	if ( '' !== $faq_url ) {
		$help_links[] = array( 'label' => __( 'Ayuda y preguntas frecuentes', 'astra-lumia-child' ), 'url' => $faq_url );
	}
	if ( '' !== $privacy_url ) {
		$help_links[] = array( 'label' => __( 'Política de privacidad', 'astra-lumia-child' ), 'url' => $privacy_url );
	}
	if ( '' !== $refund_url ) {
		$help_links[] = array( 'label' => __( 'Política de devoluciones', 'astra-lumia-child' ), 'url' => $refund_url );
	}
	?>
	<footer id="colophon" class="site-footer lumia-site-footer" role="contentinfo">
		<div class="lumia-container">
			<div class="lumia-site-footer__grid">
				<!-- Columna 1: Identidad Lumia Tech -->
				<div class="lumia-site-footer__col">
					<p class="lumia-site-footer__brand">Lumia Tech</p>
					<p class="lumia-site-footer__desc">
						<?php esc_html_e( 'Tienda especializada en tecnología: laptops, smartphones, tablets y componentes con inventario actualizado en tiempo real.', 'astra-lumia-child' ); ?>
					</p>
					<?php if ( ! empty( $location['area'] ) ) : ?>
						<p class="lumia-site-footer__meta">
							<?php echo esc_html( sprintf( __( 'Atención desde %s, Perú.', 'astra-lumia-child' ), (string) $location['area'] ) ); ?>
						</p>
					<?php endif; ?>
				</div>

				<!-- Columna 2: Tienda -->
				<div class="lumia-site-footer__col">
					<h2 class="lumia-site-footer__heading"><?php esc_html_e( 'Tienda', 'astra-lumia-child' ); ?></h2>
					<ul class="lumia-site-footer__list">
						<?php if ( '' !== $shop_url ) : ?>
							<li><a href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Shop', 'astra-lumia-child' ); ?></a></li>
						<?php endif; ?>
						<?php if ( '' !== $cart_url ) : ?>
							<li><a href="<?php echo esc_url( $cart_url ); ?>"><?php esc_html_e( 'Cart', 'astra-lumia-child' ); ?></a></li>
						<?php endif; ?>
						<?php if ( '' !== $account_url ) : ?>
							<li><a href="<?php echo esc_url( $account_url ); ?>"><?php esc_html_e( 'My account', 'astra-lumia-child' ); ?></a></li>
						<?php endif; ?>
					</ul>
				</div>

				<!-- Columna 3: Ayuda y Legales (solo páginas publicadas + canales reales) -->
				<div class="lumia-site-footer__col">
					<h2 class="lumia-site-footer__heading"><?php esc_html_e( 'Ayuda y Políticas', 'astra-lumia-child' ); ?></h2>
					<ul class="lumia-site-footer__list">
						<?php foreach ( $help_links as $link ) : ?>
							<li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
						<?php endforeach; ?>
						<?php if ( '' !== $wa_number ) : ?>
							<li>
								<a href="<?php echo esc_url( 'https://wa.me/' . rawurlencode( $wa_number ) ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'WhatsApp de atención', 'astra-lumia-child' ); ?>
								</a>
							</li>
						<?php endif; ?>
						<li>
							<button type="button" class="lumia-footer-chat-link" data-lumia-open-chat>
								<?php esc_html_e( 'Consultar a Lumia IA', 'astra-lumia-child' ); ?>
							</button>
						</li>
					</ul>
				</div>

				<!-- Columna 4: Métodos de pago disponibles (reales de WooCommerce) -->
				<div class="lumia-site-footer__col">
					<h2 class="lumia-site-footer__heading"><?php esc_html_e( 'Métodos de pago', 'astra-lumia-child' ); ?></h2>
					<?php if ( ! empty( $payment_methods ) ) : ?>
						<ul class="lumia-site-footer__badges">
							<?php foreach ( $payment_methods as $method_title ) : ?>
								<li><?php echo esc_html( $method_title ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="lumia-site-footer__meta">
							<?php esc_html_e( 'Métodos de pago disponibles en el checkout oficial de WooCommerce.', 'astra-lumia-child' ); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>

			<div class="lumia-site-footer__bottom">
				<p class="lumia-site-footer__copy">
					&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> Lumia Tech.
				</p>
				<p class="lumia-site-footer__currency">
					<?php esc_html_e( 'Precios expresados en soles (PEN)', 'astra-lumia-child' ); ?>
				</p>
			</div>
		</div>
	</footer>
	<?php
}
