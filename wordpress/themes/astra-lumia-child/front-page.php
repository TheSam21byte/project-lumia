<?php
/**
 * Portada de Lumia Tech (front-page.php).
 *
 * Inspirada en la estructura editorial y limpia de e-commerce tecnológico:
 * - Hero principal full-width configurable con producto real de WooCommerce
 * - Banners secundarios (Laptops y gaming / Smartphones) hacia categorías reales
 * - Novedades (productos ordenados por fecha)
 * - Colecciones dinámicas (solo categorías reales con productos visibles)
 * - Marcas (solo si existen términos reales en product_brand / pa_marca / pa_brand)
 * - Ofertas (solo si existen productos con precio promocional real)
 * - Asesoría inteligente (abre el widget existente de Lumia Chat)
 * - Ubicación y contacto configurable (atención en línea o mapa diferido si verificado)
 * - Beneficios reales y verificables
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$shop_url        = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$hero            = astra_lumia_get_hero_config();
$new_arrivals    = astra_lumia_query_catalog_products( array( 'posts_per_page' => 8, 'orderby' => 'date', 'order' => 'DESC' ) );
$brands          = astra_lumia_get_visible_brands();
$payment_methods = astra_lumia_get_enabled_payment_titles();
$shipping_zones  = astra_lumia_get_configured_shipping_zones();
$location        = astra_lumia_get_location_config();
$wa_number       = astra_lumia_get_whatsapp_number();

// Banners secundarios hacia categorías reales
$laptop_cat = get_term_by( 'slug', 'computacion', 'product_cat' ) ?: get_term_by( 'slug', 'laptops', 'product_cat' );
$phone_cat  = get_term_by( 'slug', 'smartphones', 'product_cat' ) ?: get_term_by( 'slug', 'celulares', 'product_cat' );

$secondary_banners = array();
if ( $laptop_cat instanceof WP_Term && astra_lumia_count_visible_products_in_term( 'product_cat', (int) $laptop_cat->term_id ) > 0 ) {
	$link = get_term_link( $laptop_cat );
	if ( ! is_wp_error( $link ) ) {
		$secondary_banners[] = array(
			'kicker' => __( 'Rendimiento portátil', 'astra-lumia-child' ),
			'title'  => __( 'Laptops y gaming', 'astra-lumia-child' ),
			'desc'   => __( 'Equipos para productividad, estudio exigente y videojuegos.', 'astra-lumia-child' ),
			'url'    => $link,
			'image'  => astra_lumia_get_category_sample_image( $laptop_cat->slug ),
			'tone'   => 'dark',
		);
	}
}
if ( $phone_cat instanceof WP_Term && astra_lumia_count_visible_products_in_term( 'product_cat', (int) $phone_cat->term_id ) > 0 ) {
	$link = get_term_link( $phone_cat );
	if ( ! is_wp_error( $link ) ) {
		$secondary_banners[] = array(
			'kicker' => __( 'Conectividad diaria', 'astra-lumia-child' ),
			'title'  => __( 'Smartphones', 'astra-lumia-child' ),
			'desc'   => __( 'Modelos recientes en stock con precios transparentes en soles.', 'astra-lumia-child' ),
			'url'    => $link,
			'image'  => astra_lumia_get_category_sample_image( $phone_cat->slug ),
			'tone'   => 'light',
		);
	}
}

// Colecciones priorizadas: solo las que tienen productos publicados y visibles (sin duplicar padre/hijo)
$priority_collections = array(
	'smartphones'     => __( 'Teléfonos inteligentes disponibles en catálogo.', 'astra-lumia-child' ),
	'laptops'         => __( 'Portátiles diseñadas para trabajo y estudio.', 'astra-lumia-child' ),
	'laptops-gamer'   => __( 'Potencia gráfica y procesamiento para gaming.', 'astra-lumia-child' ),
	'tablets-android' => __( 'Tablets versátiles para lectura, notas y entretenimiento.', 'astra-lumia-child' ),
	'almacenamiento'  => __( 'Unidades SSD y soluciones rápidas de almacenamiento.', 'astra-lumia-child' ),
	'audio'           => __( 'Audífonos y accesorios de audio.', 'astra-lumia-child' ),
);

$active_collections = array();
$shown_ids          = array();

foreach ( $priority_collections as $slug => $desc ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! ( $term instanceof WP_Term ) ) {
		continue;
	}
	$products = astra_lumia_query_catalog_products(
		array(
			'posts_per_page' => 4,
			'post__not_in'   => $shown_ids,
			'tax_query'      => array(
				array(
					'taxonomy'         => 'product_cat',
					'field'            => 'term_id',
					'terms'            => array( (int) $term->term_id ),
					'include_children' => true,
				),
			),
		)
	);
	if ( empty( $products ) ) {
		continue;
	}
	$term_link = get_term_link( $term );
	if ( is_wp_error( $term_link ) ) {
		continue;
	}
	foreach ( $products as $p ) {
		$shown_ids[] = $p->get_id();
	}
	$active_collections[] = array(
		'name'     => $term->name,
		'desc'     => $desc,
		'url'      => $term_link,
		'products' => $products,
	);
}

// Ofertas vigentes reales (solo si existen productos con precio promocional real)
$sale_ids      = function_exists( 'wc_get_product_ids_on_sale' ) ? array_values( array_filter( array_map( 'intval', wc_get_product_ids_on_sale() ) ) ) : array();
$sale_products = ! empty( $sale_ids )
	? astra_lumia_query_catalog_products(
		array(
			'posts_per_page' => 4,
			'post__in'       => $sale_ids,
		)
	)
	: array();
?>

<main id="primary" class="lumia-home-main" role="main">

	<!-- 3. HERO PRINCIPAL -->
	<section class="lumia-hero-v2" aria-labelledby="lumia-hero-title">
		<div class="lumia-container lumia-hero-v2__grid">
			<div class="lumia-hero-v2__copy">
				<span class="lumia-hero-v2__kicker"><?php echo esc_html( (string) $hero['kicker'] ); ?></span>
				<h1 id="lumia-hero-title" class="lumia-hero-v2__title"><?php echo esc_html( (string) $hero['title'] ); ?></h1>
				<p class="lumia-hero-v2__subtitle"><?php echo esc_html( (string) $hero['subtitle'] ); ?></p>
				<div class="lumia-hero-v2__actions">
					<a class="lumia-cta-primary" href="<?php echo esc_url( (string) $hero['primary_url'] ); ?>">
						<?php echo esc_html( (string) $hero['primary_label'] ); ?>
					</a>
					<?php if ( ! empty( $hero['secondary_url'] ) && ! empty( $hero['secondary_label'] ) ) : ?>
						<a class="lumia-cta-outline" href="<?php echo esc_url( (string) $hero['secondary_url'] ); ?>">
							<?php echo esc_html( (string) $hero['secondary_label'] ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>

			<div class="lumia-hero-v2__visual">
				<div class="lumia-hero-v2__stage">
					<?php if ( ! empty( $hero['image_url'] ) ) : ?>
						<img
							class="lumia-hero-v2__img"
							src="<?php echo esc_url( (string) $hero['image_url'] ); ?>"
							alt="<?php echo esc_attr( (string) $hero['image_alt'] ); ?>"
							fetchpriority="high"
							decoding="async"
						/>
					<?php else : ?>
						<img
							class="lumia-hero-v2__img"
							src="<?php echo esc_url( LUMIA_CHILD_URI . '/assets/img/hero-tech.svg' ); ?>"
							alt="<?php echo esc_attr( (string) $hero['image_alt'] ); ?>"
							fetchpriority="high"
							decoding="async"
						/>
					<?php endif; ?>
					<?php if ( ! empty( $hero['product_name'] ) ) : ?>
						<div class="lumia-hero-v2__caption">
							<span class="lumia-hero-v2__caption-name"><?php echo esc_html( (string) $hero['product_name'] ); ?></span>
							<?php if ( ! empty( $hero['product_price'] ) ) : ?>
								<span class="lumia-hero-v2__caption-price"><?php echo wp_kses_post( (string) $hero['product_price'] ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<!-- 4. BANNERS SECUNDARIOS (Laptops y gaming / Smartphones) -->
	<?php if ( ! empty( $secondary_banners ) ) : ?>
		<section class="lumia-home-section lumia-home-section--compact" aria-label="<?php esc_attr_e( 'Colecciones destacadas', 'astra-lumia-child' ); ?>">
			<div class="lumia-container">
				<div class="lumia-banners-grid">
					<?php foreach ( $secondary_banners as $banner ) : ?>
						<a class="lumia-promo-banner lumia-promo-banner--<?php echo esc_attr( $banner['tone'] ); ?>" href="<?php echo esc_url( $banner['url'] ); ?>">
							<div class="lumia-promo-banner__copy">
								<span class="lumia-promo-banner__kicker"><?php echo esc_html( $banner['kicker'] ); ?></span>
								<h2 class="lumia-promo-banner__title"><?php echo esc_html( $banner['title'] ); ?></h2>
								<p class="lumia-promo-banner__desc"><?php echo esc_html( $banner['desc'] ); ?></p>
								<span class="lumia-promo-banner__cta"><?php esc_html_e( 'Explorar categoría →', 'astra-lumia-child' ); ?></span>
							</div>
							<?php if ( ! empty( $banner['image'] ) ) : ?>
								<div class="lumia-promo-banner__media">
									<img src="<?php echo esc_url( $banner['image'] ); ?>" alt="<?php echo esc_attr( $banner['title'] ); ?>" loading="lazy" decoding="async" />
								</div>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 5. NOVEDADES -->
	<?php if ( ! empty( $new_arrivals ) ) : ?>
		<section id="lumia-novedades" class="lumia-home-section" aria-labelledby="lumia-novedades-heading">
			<div class="lumia-container">
				<div class="lumia-section-head">
					<div>
						<span class="lumia-kicker"><?php esc_html_e( 'Recién llegados', 'astra-lumia-child' ); ?></span>
						<h2 id="lumia-novedades-heading" class="lumia-heading"><?php esc_html_e( 'Novedades', 'astra-lumia-child' ); ?></h2>
					</div>
					<a class="lumia-link-arrow" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Ver todo →', 'astra-lumia-child' ); ?></a>
				</div>
				<div class="lumia-products-grid">
					<?php foreach ( $new_arrivals as $product ) : ?>
						<?php astra_lumia_render_product_card( $product ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 6. COLECCIONES DE PRODUCTOS (dinámicas, solo categorías reales con stock/publicados) -->
	<?php foreach ( $active_collections as $idx => $col ) : ?>
		<section class="lumia-home-section<?php echo 0 === $idx % 2 ? ' lumia-home-section--tinted' : ''; ?>" aria-labelledby="lumia-col-<?php echo esc_attr( (string) $idx ); ?>">
			<div class="lumia-container">
				<div class="lumia-section-head">
					<div>
						<span class="lumia-kicker"><?php esc_html_e( 'Colección', 'astra-lumia-child' ); ?></span>
						<h2 id="lumia-col-<?php echo esc_attr( (string) $idx ); ?>" class="lumia-heading"><?php echo esc_html( $col['name'] ); ?></h2>
						<p class="lumia-section-desc"><?php echo esc_html( $col['desc'] ); ?></p>
					</div>
					<a class="lumia-link-arrow" href="<?php echo esc_url( $col['url'] ); ?>"><?php esc_html_e( 'Ver todo →', 'astra-lumia-child' ); ?></a>
				</div>
				<div class="lumia-products-grid">
					<?php foreach ( $col['products'] as $product ) : ?>
						<?php astra_lumia_render_product_card( $product ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endforeach; ?>

	<!-- 7. MARCAS (solo si existen términos reales en product_brand / pa_marca / pa_brand) -->
	<?php if ( ! empty( $brands ) ) : ?>
		<section class="lumia-home-section lumia-brands-section" aria-labelledby="lumia-brands-heading">
			<div class="lumia-container">
				<div class="lumia-section-head">
					<div>
						<span class="lumia-kicker"><?php esc_html_e( 'Catálogo', 'astra-lumia-child' ); ?></span>
						<h2 id="lumia-brands-heading" class="lumia-heading"><?php esc_html_e( 'Marcas disponibles', 'astra-lumia-child' ); ?></h2>
					</div>
				</div>
				<div class="lumia-brands-row">
					<?php foreach ( $brands as $brand ) : ?>
						<a class="lumia-brand-pill" href="<?php echo esc_url( $brand['url'] ); ?>">
							<?php echo esc_html( $brand['name'] ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 8. OFERTAS (solo si existen productos con precio promocional real) -->
	<?php if ( ! empty( $sale_products ) ) : ?>
		<section class="lumia-home-section lumia-home-section--sale" aria-labelledby="lumia-ofertas-heading">
			<div class="lumia-container">
				<div class="lumia-section-head">
					<div>
						<span class="lumia-kicker lumia-kicker--sale"><?php esc_html_e( 'Precios promocionales vigentes', 'astra-lumia-child' ); ?></span>
						<h2 id="lumia-ofertas-heading" class="lumia-heading"><?php esc_html_e( 'Ofertas', 'astra-lumia-child' ); ?></h2>
					</div>
					<a class="lumia-link-arrow" href="<?php echo esc_url( add_query_arg( 'lumia_sale', '1', $shop_url ) ); ?>">
						<?php esc_html_e( 'Ver todas las ofertas →', 'astra-lumia-child' ); ?>
					</a>
				</div>
				<div class="lumia-products-grid">
					<?php foreach ( $sale_products as $product ) : ?>
						<?php astra_lumia_render_product_card( $product ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- 9. ASESORÍA INTELIGENTE (abre el widget existente de Lumia Chat) -->
	<section class="lumia-home-section" aria-labelledby="lumia-ai-heading">
		<div class="lumia-container">
			<div class="lumia-ai-banner">
				<div class="lumia-ai-banner__copy">
					<span class="lumia-hero-v2__kicker"><?php esc_html_e( 'Asesoría inteligente', 'astra-lumia-child' ); ?></span>
					<h2 id="lumia-ai-heading" class="lumia-ai-banner__title"><?php esc_html_e( '¿No sabes qué equipo elegir?', 'astra-lumia-child' ); ?></h2>
					<p class="lumia-ai-banner__text">
						<?php esc_html_e( 'Nuestro asistente inteligente puede ayudarte a encontrar productos según tus necesidades, consultar precios vigentes y verificar disponibilidad real.', 'astra-lumia-child' ); ?>
					</p>
				</div>
				<div class="lumia-ai-banner__action">
					<button type="button" class="lumia-cta-primary" data-lumia-open-chat>
						<?php esc_html_e( 'Consultar a Lumia IA', 'astra-lumia-child' ); ?>
					</button>
				</div>
			</div>
		</div>
	</section>

	<!-- 10. UBICACIÓN Y CONTACTO (configurable, sin coordenadas inventadas) -->
	<section class="lumia-home-section lumia-home-section--tinted" aria-labelledby="lumia-location-heading">
		<div class="lumia-container">
			<div class="lumia-location-grid">
				<div class="lumia-location-info">
					<span class="lumia-kicker"><?php esc_html_e( 'Ubicación y contacto', 'astra-lumia-child' ); ?></span>
					<h2 id="lumia-location-heading" class="lumia-heading">
						<?php echo $location['verified'] ? esc_html__( 'Visítanos o contáctanos', 'astra-lumia-child' ) : esc_html__( 'Atención en línea', 'astra-lumia-child' ); ?>
					</h2>

					<?php if ( $location['verified'] ) : ?>
						<p class="lumia-location-text"><strong><?php esc_html_e( 'Dirección:', 'astra-lumia-child' ); ?></strong> <?php echo esc_html( (string) $location['address'] ); ?></p>
						<?php if ( ! empty( $location['area'] ) ) : ?>
							<p class="lumia-location-text"><?php echo esc_html( (string) $location['area'] ); ?>, Perú</p>
						<?php endif; ?>
						<?php if ( ! empty( $location['hours'] ) ) : ?>
							<p class="lumia-location-text"><strong><?php esc_html_e( 'Horario:', 'astra-lumia-child' ); ?></strong> <?php echo esc_html( (string) $location['hours'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $location['directions_url'] ) ) : ?>
							<p class="lumia-location-cta">
								<a class="lumia-cta-primary" href="<?php echo esc_url( (string) $location['directions_url'] ); ?>" target="_blank" rel="noopener noreferrer">
									<?php esc_html_e( 'Cómo llegar', 'astra-lumia-child' ); ?>
								</a>
							</p>
						<?php endif; ?>
					<?php else : ?>
						<p class="lumia-location-text">
							<?php esc_html_e( 'Atendemos pedidos y consultas en línea a través de nuestra tienda WooCommerce y Lumia IA.', 'astra-lumia-child' ); ?>
						</p>
						<?php if ( ! empty( $location['area'] ) ) : ?>
							<p class="lumia-location-text">
								<strong><?php esc_html_e( 'Área general de atención:', 'astra-lumia-child' ); ?></strong>
								<?php echo esc_html( (string) $location['area'] ); ?>, Perú
							</p>
						<?php endif; ?>
						<?php if ( ! empty( $shipping_zones ) ) : ?>
							<p class="lumia-location-text">
								<strong><?php esc_html_e( 'Cobertura de envío configurada:', 'astra-lumia-child' ); ?></strong>
								<?php echo esc_html( implode( ' · ', $shipping_zones ) ); ?>
							</p>
						<?php endif; ?>
					<?php endif; ?>
				</div>

				<div class="lumia-location-map">
					<?php if ( $location['verified'] && ! empty( $location['map_embed_url'] ) ) : ?>
						<iframe
							class="lumia-map-frame"
							src="<?php echo esc_url( (string) $location['map_embed_url'] ); ?>"
							title="<?php esc_attr_e( 'Mapa de ubicación de Lumia Tech', 'astra-lumia-child' ); ?>"
							loading="lazy"
							referrerpolicy="strict-origin-when-cross-origin"
							allowfullscreen
						></iframe>
					<?php else : ?>
						<div class="lumia-map-placeholder" role="status">
							<p class="lumia-map-placeholder__badge"><?php esc_html_e( 'Atención en línea', 'astra-lumia-child' ); ?></p>
							<p class="lumia-map-placeholder__title">
								<?php
								echo ! empty( $location['area'] )
									? esc_html( sprintf( __( 'Referencia geográfica: %s, Perú', 'astra-lumia-child' ), (string) $location['area'] ) )
									: esc_html__( 'Ubicación física pendiente de confirmación', 'astra-lumia-child' );
								?>
							</p>
							<p class="lumia-map-placeholder__note">
								<?php esc_html_e( 'Cuando se confirme una dirección física verificada, el mapa interactivo se mostrará aquí automáticamente.', 'astra-lumia-child' ); ?>
							</p>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>

	<!-- 11. BENEFICIOS (solo información comercial real y verificable) -->
	<section class="lumia-home-section" aria-labelledby="lumia-benefits-heading">
		<div class="lumia-container">
			<div class="lumia-section-head">
				<div>
					<span class="lumia-kicker"><?php esc_html_e( 'Compra informada', 'astra-lumia-child' ); ?></span>
					<h2 id="lumia-benefits-heading" class="lumia-heading"><?php esc_html_e( 'Cómo te atendemos', 'astra-lumia-child' ); ?></h2>
				</div>
			</div>

			<div class="lumia-benefits-grid">
				<article class="lumia-benefit-item">
					<h3><?php esc_html_e( 'Atención con Lumia IA', 'astra-lumia-child' ); ?></h3>
					<p><?php esc_html_e( 'Consulta precios vigentes, descuentos y disponibilidad real del catálogo en segundos.', 'astra-lumia-child' ); ?></p>
				</article>

				<article class="lumia-benefit-item">
					<h3><?php esc_html_e( 'Consultas por WhatsApp', 'astra-lumia-child' ); ?></h3>
					<p>
						<?php
						echo '' !== $wa_number
							? esc_html__( 'Canal directo disponible desde el botón flotante de WhatsApp.', 'astra-lumia-child' )
							: esc_html__( 'Soporte directo configurable para atención personalizada antes y después de tu compra.', 'astra-lumia-child' );
						?>
					</p>
				</article>

				<article class="lumia-benefit-item">
					<h3><?php esc_html_e( 'Métodos de pago disponibles', 'astra-lumia-child' ); ?></h3>
					<p>
						<?php
						echo ! empty( $payment_methods )
							? esc_html( sprintf( __( 'Opciones activas en checkout: %s.', 'astra-lumia-child' ), implode( ', ', $payment_methods ) ) )
							: esc_html__( 'Opciones de pago gestionadas directamente en el checkout oficial de WooCommerce.', 'astra-lumia-child' );
						?>
					</p>
				</article>

				<article class="lumia-benefit-item">
					<h3><?php esc_html_e( 'Envíos configurados', 'astra-lumia-child' ); ?></h3>
					<p>
						<?php
						echo ! empty( $shipping_zones )
							? esc_html( sprintf( __( 'Cobertura configurada para: %s.', 'astra-lumia-child' ), implode( ', ', $shipping_zones ) ) )
							: esc_html__( 'Tarifas y zonas de envío calculadas automáticamente en el carrito y checkout.', 'astra-lumia-child' );
						?>
					</p>
				</article>
			</div>
		</div>
	</section>

</main>

<?php
get_footer();
