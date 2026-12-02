<?php
/**
 * Patrón de bloques: Categorías Tecnológicas.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
?>
<!-- wp:group {"className":"lumia-section","layout":{"type":"constrained"}} -->
<div class="wp-block-group lumia-section">
	<!-- wp:group {"className":"lumia-section-header","layout":{"type":"constrained"}} -->
	<div class="wp-block-group lumia-section-header">
		<!-- wp:paragraph {"className":"lumia-section-kicker"} -->
		<p class="lumia-section-kicker">Explora por línea</p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":2,"className":"lumia-section-title"} -->
		<h2 class="wp-block-heading lumia-section-title">Categorías principales</h2>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"lumia-section-subtitle"} -->
		<p class="lumia-section-subtitle">Equipos seleccionados para productividad, gaming, estudio y movilidad.</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:columns {"style":{"spacing":{"blockGap":{"left":"1.25rem","top":"1.25rem"}}}} -->
	<div class="wp-block-columns">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"lumia-category-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group lumia-category-card">
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Laptops y Gaming</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>ASUS Vivobook, TUF Gaming y equipos potentes para estudio y trabajo profesional.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><a href="<?php echo esc_url( add_query_arg( 's', 'ASUS', $shop_url ) ); ?>">Ver laptops →</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"lumia-category-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group lumia-category-card">
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Smartphones</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>iPhone y Samsung Galaxy con garantía local, cámaras pro y conectividad 5G.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><a href="<?php echo esc_url( add_query_arg( 's', 'Samsung', $shop_url ) ); ?>">Ver smartphones →</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"lumia-category-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group lumia-category-card">
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Tablets</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>Productividad portátil para clases, diseño y entretenimiento en cualquier lugar.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><a href="<?php echo esc_url( add_query_arg( 's', 'Tab', $shop_url ) ); ?>">Ver tablets →</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->

		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:group {"className":"lumia-category-card","layout":{"type":"constrained"}} -->
			<div class="wp-block-group lumia-category-card">
				<!-- wp:heading {"level":3} -->
				<h3 class="wp-block-heading">Almacenamiento SSD</h3>
				<!-- /wp:heading -->
				<!-- wp:paragraph -->
				<p>Unidades NVMe M.2 de alta velocidad para acelerar tu laptop o PC al máximo.</p>
				<!-- /wp:paragraph -->
				<!-- wp:paragraph -->
				<p><a href="<?php echo esc_url( add_query_arg( 's', 'SSD', $shop_url ) ); ?>">Ver almacenamiento →</a></p>
				<!-- /wp:paragraph -->
			</div>
			<!-- /wp:group -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
