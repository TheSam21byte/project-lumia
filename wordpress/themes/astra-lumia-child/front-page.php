<?php
/**
 * Plantilla de Portada (front-page.php) — Tienda Lumia.
 *
 * Renderiza automáticamente una portada tecnológica moderna y minimalista por código:
 * 1. Hero full-width con visual tecnológico, título fuerte, subtítulo y CTA "Explorar"
 * 2. Categorías destacadas (reales de WooCommerce con respaldo curado)
 * 3. Productos destacados (reales del catálogo WooCommerce)
 * 4. Sección de marcas
 * 5. Sección de beneficios
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shop_url     = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$hero_img_uri = LUMIA_CHILD_URI . '/assets/img/hero-tech.svg';

// Intentar obtener categorías reales de WooCommerce (excluyendo "Sin categorizar")
$wc_categories = array();
if ( taxonomy_exists( 'product_cat' ) ) {
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'number'     => 4,
			'orderby'    => 'count',
			'order'      => 'DESC',
		)
	);
	if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( in_array( $term->slug, array( 'uncategorized', 'sin-categorizar' ), true ) ) {
				continue;
			}
			$wc_categories[] = $term;
		}
	}
}
?>

<main id="primary" class="lumia-home-main" role="main">

	<!-- 1. HERO FULL-WIDTH -->
	<section class="lumia-home-hero" aria-labelledby="lumia-hero-heading">
		<div class="lumia-home-hero__bg" style="background-image: url('<?php echo esc_url( $hero_img_uri ); ?>');" aria-hidden="true"></div>
		<div class="lumia-container lumia-home-hero__inner">
			<div class="lumia-home-hero__content">
				<span class="lumia-pill">Tienda Lumia · Tecnología Original</span>
				<h1 id="lumia-hero-heading" class="lumia-home-hero__title">
					Tecnología de precisión para estudiar, crear y rendir al máximo.
				</h1>
				<p class="lumia-home-hero__subtitle">
					Laptops, smartphones, tablets y SSD con stock real, precios en soles y pago seguro con Mercado Pago y Yape.
				</p>
				<div class="lumia-home-hero__actions">
					<a class="lumia-cta-primary" href="<?php echo esc_url( $shop_url ); ?>">Explorar</a>
					<a class="lumia-cta-ghost" href="#lumia-destacados">Ver destacados</a>
				</div>
			</div>
		</div>
	</section>

	<!-- 2. CATEGORÍAS DESTACADAS -->
	<section class="lumia-home-section" aria-labelledby="lumia-cat-heading">
		<div class="lumia-container">
			<div class="lumia-section-head">
				<div>
					<span class="lumia-kicker">Explora por categoría</span>
					<h2 id="lumia-cat-heading" class="lumia-heading">Categorías destacadas</h2>
				</div>
				<a class="lumia-link-arrow" href="<?php echo esc_url( $shop_url ); ?>">Ver toda la tienda →</a>
			</div>

			<div class="lumia-cat-grid">
				<?php if ( ! empty( $wc_categories ) ) : ?>
					<?php foreach ( $wc_categories as $cat ) : ?>
						<?php $cat_link = get_term_link( $cat ); ?>
						<?php if ( ! is_wp_error( $cat_link ) ) : ?>
							<a class="lumia-cat-tile" href="<?php echo esc_url( $cat_link ); ?>">
								<span class="lumia-cat-tile__count"><?php echo esc_html( sprintf( '%d productos', (int) $cat->count ) ); ?></span>
								<h3 class="lumia-cat-tile__title"><?php echo esc_html( $cat->name ); ?></h3>
								<span class="lumia-cat-tile__cta">Explorar →</span>
							</a>
						<?php endif; ?>
					<?php endforeach; ?>
				<?php else : ?>
					<?php
					$fallback_cats = array(
						array( 'title' => 'Laptops & Gaming', 'desc' => 'ASUS Vivobook y TUF Gaming', 'q' => 'ASUS' ),
						array( 'title' => 'Smartphones', 'desc' => 'Apple iPhone y Samsung Galaxy', 'q' => 'Samsung' ),
						array( 'title' => 'Tablets', 'desc' => 'Productividad portátil y estudio', 'q' => 'Tab' ),
						array( 'title' => 'Almacenamiento SSD', 'desc' => 'Velocidad NVMe M.2 de alto rendimiento', 'q' => 'SSD' ),
					);
					foreach ( $fallback_cats as $fc ) :
						?>
						<a class="lumia-cat-tile" href="<?php echo esc_url( add_query_arg( 's', $fc['q'], $shop_url ) ); ?>">
							<span class="lumia-cat-tile__count">Colección</span>
							<h3 class="lumia-cat-tile__title"><?php echo esc_html( $fc['title'] ); ?></h3>
							<p class="lumia-cat-tile__desc"><?php echo esc_html( $fc['desc'] ); ?></p>
							<span class="lumia-cat-tile__cta">Explorar →</span>
						</a>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<!-- 3. PRODUCTOS DESTACADOS (WooCommerce real) -->
	<section id="lumia-destacados" class="lumia-home-section lumia-home-section--tinted" aria-labelledby="lumia-prod-heading">
		<div class="lumia-container">
			<div class="lumia-section-head">
				<div>
					<span class="lumia-kicker">Catálogo en vivo</span>
					<h2 id="lumia-prod-heading" class="lumia-heading">Productos destacados</h2>
				</div>
				<a class="lumia-link-arrow" href="<?php echo esc_url( $shop_url ); ?>">Ver catálogo completo →</a>
			</div>

			<div class="lumia-featured-products">
				<?php
				if ( class_exists( 'WooCommerce' ) ) {
					echo do_shortcode( '[products limit="8" columns="4" orderby="date" order="DESC"]' );
				}
				?>
			</div>
		</div>
	</section>

	<!-- 4. MARCAS -->
	<section class="lumia-home-section lumia-brands-section" aria-labelledby="lumia-brands-heading">
		<div class="lumia-container">
			<p id="lumia-brands-heading" class="lumia-brands-label">Marcas disponibles en Tienda Lumia</p>
			<div class="lumia-brands-row">
				<?php
				$brands = array( 'ASUS', 'Samsung', 'Apple', 'Lenovo', 'Kingston', 'Logitech' );
				foreach ( $brands as $brand ) :
					?>
					<a class="lumia-brand-pill" href="<?php echo esc_url( add_query_arg( 's', $brand, $shop_url ) ); ?>">
						<?php echo esc_html( $brand ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<!-- 5. BENEFICIOS -->
	<section class="lumia-home-section" aria-labelledby="lumia-benefits-heading">
		<div class="lumia-container">
			<div class="lumia-section-head">
				<div>
					<span class="lumia-kicker">Experiencia Lumia</span>
					<h2 id="lumia-benefits-heading" class="lumia-heading">Compra con total confianza</h2>
				</div>
			</div>

			<div class="lumia-benefits-grid">
				<article class="lumia-benefit-item">
					<div class="lumia-benefit-item__icon" aria-hidden="true">✓</div>
					<h3>Garantía oficial</h3>
					<p>Equipos 100% originales con respaldo técnico y comprobante electrónico.</p>
				</article>
				<article class="lumia-benefit-item">
					<div class="lumia-benefit-item__icon" aria-hidden="true">⚡</div>
					<h3>Envíos a todo el Perú</h3>
					<p>Despachos rápidos a Lima y provincias con empaque seguro y trazable.</p>
				</article>
				<article class="lumia-benefit-item">
					<div class="lumia-benefit-item__icon" aria-hidden="true">🔒</div>
					<h3>Mercado Pago y Yape</h3>
					<p>Checkout protegido con cifrado HTTPS, tarjetas de crédito/débito y Yape.</p>
				</article>
				<article class="lumia-benefit-item">
					<div class="lumia-benefit-item__icon" aria-hidden="true">✦</div>
					<h3>Asistente IA Lumia</h3>
					<p>Consulta precios, ofertas y disponibilidad de stock real al instante.</p>
				</article>
			</div>
		</div>
	</section>

</main>

<?php
get_footer();
