<?php
/**
 * Patrón de bloques: Footer Institucional Lumia Tech.
 * Incluye enlaces de Contacto, Garantías, Envíos y Preguntas Frecuentes.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
?>
<!-- wp:group {"className":"lumia-footer","layout":{"type":"constrained"}} -->
<div class="wp-block-group lumia-footer">
	<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"2rem","top":"1.5rem"}}}} -->
	<div class="wp-block-columns">
		<!-- wp:column {"width":"34%"} -->
		<div class="wp-block-column" style="flex-basis:34%">
			<!-- wp:heading {"level":3} -->
			<h3 class="wp-block-heading">Lumia Tech</h3>
			<!-- /wp:heading -->
			<!-- wp:paragraph -->
			<p>Tienda peruana especializada en laptops, smartphones, tablets y componentes de alto rendimiento con asesoría inteligente.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"22%"} -->
		<div class="wp-block-column" style="flex-basis:22%">
			<!-- wp:heading {"level":4} -->
			<h4 class="wp-block-heading">Tienda</h4>
			<!-- /wp:heading -->
			<!-- wp:list -->
			<ul>
				<li><a href="<?php echo esc_url( $shop_url ); ?>">Shop</a></li>
				<li><a href="<?php echo esc_url( $cart_url ); ?>">Cart</a></li>
				<li><a href="<?php echo esc_url( $account_url ); ?>">My account</a></li>
			</ul>
			<!-- /wp:list -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"22%"} -->
		<div class="wp-block-column" style="flex-basis:22%">
			<!-- wp:heading {"level":4} -->
			<h4 class="wp-block-heading">Atención y Políticas</h4>
			<!-- /wp:heading -->
			<!-- wp:list -->
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/contacto/' ) ); ?>">Contacto</a></li>
				<li><a href="<?php echo esc_url( home_url( '/garantias/' ) ); ?>">Garantías</a></li>
				<li><a href="<?php echo esc_url( home_url( '/envios/' ) ); ?>">Envíos</a></li>
				<li><a href="<?php echo esc_url( home_url( '/preguntas-frecuentes/' ) ); ?>">Preguntas frecuentes</a></li>
			</ul>
			<!-- /wp:list -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"22%"} -->
		<div class="wp-block-column" style="flex-basis:22%">
			<!-- wp:heading {"level":4} -->
			<h4 class="wp-block-heading">Pagos Seguros</h4>
			<!-- /wp:heading -->
			<!-- wp:paragraph -->
			<p>Pagos procesados de forma segura a través de Mercado Pago, tarjetas de crédito/débito y Yape.</p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->

	<!-- wp:group {"className":"lumia-footer-bottom","layout":{"type":"constrained"}} -->
	<div class="wp-block-group lumia-footer-bottom">
		<!-- wp:paragraph -->
		<p>© Lumia Tech — Todos los derechos reservados. Precios en soles (S/) incluyen IGV (18%).</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
