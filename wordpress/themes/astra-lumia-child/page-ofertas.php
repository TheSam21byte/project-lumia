<?php
/**
 * Template Name: Lumia — Ofertas
 * Description: Plantilla lista para reutilizar Sample Page como página de "Ofertas" con productos reales en promoción.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>

<main id="primary" class="lumia-home-main" role="main">
	<section class="lumia-ofertas-banner">
		<div class="lumia-container">
			<span class="lumia-kicker">Promociones vigentes</span>
			<h1 class="lumia-heading">Ofertas en Tienda Lumia</h1>
			<p class="lumia-section-subtitle">Descuentos reales y actualizados directamente desde nuestro catálogo de WooCommerce.</p>
		</div>
	</section>

	<section class="lumia-home-section">
		<div class="lumia-container">
			<?php
			if ( class_exists( 'WooCommerce' ) ) {
				$sale_html = do_shortcode( '[sale_products limit="12" columns="4"]' );
				if ( false !== strpos( $sale_html, 'product' ) ) {
					echo $sale_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} else {
					echo '<p class="lumia-empty-note">' . esc_html__( 'Por el momento no hay promociones activas. Explora nuestro catálogo completo.', 'astra-lumia-child' ) . '</p>';
					echo '<p><a class="lumia-cta-primary" href="' . esc_url( $shop_url ) . '">' . esc_html__( 'Ir a la tienda', 'astra-lumia-child' ) . '</a></p>';
				}
			}
			?>
		</div>
	</section>
</main>

<?php
get_footer();
