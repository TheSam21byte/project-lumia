<?php
/**
 * Patrón de bloques: Hero Tecnológico de Portada.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"className":"lumia-hero","layout":{"type":"constrained"}} -->
<div class="wp-block-group lumia-hero">
	<!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"2rem","top":"1.5rem"}}}} -->
	<div class="wp-block-columns are-vertically-aligned-center">
		<!-- wp:column {"verticalAlignment":"center","width":"64%"} -->
		<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:64%">
			<!-- wp:paragraph {"className":"lumia-hero-badge"} -->
			<p class="lumia-hero-badge">Lumia Tech · Tecnología Oficial</p>
			<!-- /wp:paragraph -->

			<!-- wp:heading {"level":1} -->
			<h1 class="wp-block-heading">Potencia tu día con tecnología original de alto rendimiento</h1>
			<!-- /wp:heading -->

			<!-- wp:paragraph -->
			<p>Laptops ASUS, smartphones Samsung y Apple, tablets y almacenamiento SSD con stock real, precios transparentes en soles y compra segura con Mercado Pago y Yape.</p>
			<!-- /wp:paragraph -->

			<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"1.5rem"}}}} -->
			<div class="wp-block-buttons" style="margin-top:1.5rem">
				<!-- wp:button {"className":"lumia-btn-primary"} -->
				<div class="wp-block-button lumia-btn-primary"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $shop_url ); ?>">Explorar catálogo</a></div>
				<!-- /wp:button -->

				<!-- wp:button {"className":"lumia-btn-secondary"} -->
				<div class="wp-block-button lumia-btn-secondary"><a class="wp-block-button__link wp-element-button" href="#lumia-destacados">Ver destacados</a></div>
				<!-- /wp:button -->
			</div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"verticalAlignment":"center","width":"36%"} -->
		<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:36%">
			<!-- wp:group {"className":"lumia-hero-stats","layout":{"type":"constrained"}} -->
			<div class="wp-block-group lumia-hero-stats">
				<!-- wp:paragraph -->
				<p><strong>100% Original</strong>Garantía oficial en marcas ASUS, Samsung y Apple.</p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph -->
				<p><strong>Stock en vivo</strong>Precios en soles (S/) e inventario actualizado en WooCommerce.</p>
				<!-- /wp:paragraph -->

				<!-- wp:paragraph -->
				<p><strong>Lumia Chat IA</strong>Consulta precios, ofertas y disponibilidad al instante.</p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
