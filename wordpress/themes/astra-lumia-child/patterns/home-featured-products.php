<?php
/**
 * Patrón de bloques: Productos Destacados (bloques nativos de WooCommerce, sin datos demo).
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"anchor":"lumia-destacados","className":"lumia-section","layout":{"type":"constrained"}} -->
<div id="lumia-destacados" class="wp-block-group lumia-section">
	<!-- wp:group {"className":"lumia-section-header","layout":{"type":"constrained"}} -->
	<div class="wp-block-group lumia-section-header">
		<!-- wp:paragraph {"className":"lumia-section-kicker"} -->
		<p class="lumia-section-kicker">Catálogo en vivo</p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":2,"className":"lumia-section-title"} -->
		<h2 class="wp-block-heading lumia-section-title">Productos destacados</h2>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"lumia-section-subtitle"} -->
		<p class="lumia-section-subtitle">Selección directa desde nuestro inventario real de WooCommerce.</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:woocommerce/product-new {"columns":4,"rows":1} /-->

	<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"1.5rem"}}}} -->
	<div class="wp-block-buttons" style="margin-top:1.5rem">
		<!-- wp:button {"className":"lumia-btn-primary"} -->
		<div class="wp-block-button lumia-btn-primary"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( $shop_url ); ?>">Ver todos los productos</a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
