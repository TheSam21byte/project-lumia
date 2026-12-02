<?php
/**
 * Helpers de datos reales de WooCommerce y configuración de secciones para la portada Lumia Tech.
 *
 * - Usa exclusivamente productos, categorías, marcas, precios, pagos y envíos reales de WooCommerce.
 * - Oculta automáticamente cualquier colección, marca u oferta sin productos visibles.
 * - No inventa garantías, envíos gratis, marcas ni coordenadas físicas.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Devuelve la configuración del producto protagonista del Hero.
 * Permite alternar el producto mediante la constante LUMIA_HERO_PRODUCT_ID o el filtro `astra_lumia_hero_config`.
 *
 * @return array<string, mixed>
 */
function astra_lumia_get_hero_config(): array {
	$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$hero_id  = defined( 'LUMIA_HERO_PRODUCT_ID' ) ? (int) LUMIA_HERO_PRODUCT_ID : 0;
	$product  = null;

	if ( $hero_id > 0 && function_exists( 'wc_get_product' ) ) {
		$candidate = wc_get_product( $hero_id );
		if ( $candidate instanceof WC_Product && 'publish' === $candidate->get_status() ) {
			$product = $candidate;
		}
	}

	if ( ! $product && function_exists( 'wc_get_products' ) ) {
		$recent = wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'catalog',
				'limit'      => 6,
				'orderby'    => 'date',
				'order'      => 'DESC',
			)
		);
		foreach ( $recent as $item ) {
			if ( $item->get_image_id() ) {
				$product = $item;
				break;
			}
		}
	}

	$image_url   = '';
	$image_alt   = __( 'Tecnología destacada en Lumia Tech', 'astra-lumia-child' );
	$product_url = $shop_url;
	$kicker      = __( 'Lumia Tech · Catálogo Tecnológico', 'astra-lumia-child' );

	if ( $product instanceof WC_Product ) {
		$img = wp_get_attachment_image_url( $product->get_image_id(), 'large' );
		if ( $img ) {
			$image_url = $img;
			$image_alt = $product->get_name();
		}
		$product_url = $product->get_permalink();
		$kicker      = $product->is_on_sale()
			? __( 'Destacado con precio promocional', 'astra-lumia-child' )
			: __( 'Destacado en catálogo', 'astra-lumia-child' );
	}

	$config = array(
		'kicker'           => $kicker,
		'title'            => __( 'Tecnología seleccionada para trabajar, estudiar y crear.', 'astra-lumia-child' ),
		'subtitle'         => __( 'Explora laptops, smartphones, tablets y almacenamiento con stock y precios actualizados en soles.', 'astra-lumia-child' ),
		'primary_label'    => __( 'Explorar productos', 'astra-lumia-child' ),
		'primary_url'      => $shop_url,
		'secondary_label'  => $product ? __( 'Ver destacado', 'astra-lumia-child' ) : __( 'Ver novedades', 'astra-lumia-child' ),
		'secondary_url'    => $product ? $product_url : '#lumia-novedades',
		'image_url'        => $image_url,
		'image_alt'        => $image_alt,
		'product_name'     => $product ? $product->get_name() : '',
		'product_price'    => $product ? $product->get_price_html() : '',
	);

	return (array) apply_filters( 'astra_lumia_hero_config', $config );
}

/**
 * Consulta productos publicados y visibles respetando la configuración de WooCommerce
 * (incluyendo `woocommerce_hide_out_of_stock_items` y `exclude-from-catalog`).
 *
 * @param array<string, mixed> $args Argumentos adicionales para WP_Query.
 * @return WC_Product[]
 */
function astra_lumia_query_catalog_products( array $args = array() ): array {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return array();
	}

	$tax_query = array(
		array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-catalog' ),
			'operator' => 'NOT IN',
		),
	);

	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'outofstock' ),
			'operator' => 'NOT IN',
		);
	}

	if ( ! empty( $args['tax_query'] ) && is_array( $args['tax_query'] ) ) {
		$tax_query = array_merge( array( 'relation' => 'AND' ), $tax_query, $args['tax_query'] );
		unset( $args['tax_query'] );
	}

	$query_args = wp_parse_args(
		$args,
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 8,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'tax_query'      => $tax_query,
		)
	);

	$q        = new WP_Query( $query_args );
	$products = array();

	foreach ( $q->posts as $post_obj ) {
		$product = wc_get_product( $post_obj->ID );
		if ( $product instanceof WC_Product ) {
			$products[] = $product;
		}
	}

	return $products;
}

/**
 * Obtiene la primera imagen real de producto disponible en una categoría para usar en banners secundarios.
 *
 * @param string $category_slug Slug de `product_cat`.
 * @return string URL de imagen o cadena vacía.
 */
function astra_lumia_get_category_sample_image( string $category_slug ): string {
	$items = astra_lumia_query_catalog_products(
		array(
			'posts_per_page' => 3,
			'tax_query'      => array(
				array(
					'taxonomy'         => 'product_cat',
					'field'            => 'slug',
					'terms'            => array( $category_slug ),
					'include_children' => true,
				),
			),
		)
	);
	foreach ( $items as $p ) {
		$img = wp_get_attachment_image_url( $p->get_image_id(), 'medium_large' );
		if ( $img ) {
			return $img;
		}
	}
	return '';
}

/**
 * Devuelve los nombres reales de los métodos de pago habilitados en WooCommerce.
 *
 * @return string[]
 */
function astra_lumia_get_enabled_payment_titles(): array {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$titles = array();
	if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
		foreach ( WC()->payment_gateways()->get_available_payment_gateways() as $gw ) {
			$title = trim( wp_strip_all_tags( (string) $gw->get_title() ) );
			if ( '' !== $title ) {
				$titles[] = $title;
			}
		}
	}
	$cached = array_values( array_unique( $titles ) );
	return $cached;
}

/**
 * Devuelve las zonas de envío reales configuradas en WooCommerce.
 *
 * @return string[]
 */
function astra_lumia_get_configured_shipping_zones(): array {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}
	$zones = array();
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
			if ( empty( $zone['shipping_methods'] ) ) {
				continue;
			}
			$has_enabled = false;
			foreach ( $zone['shipping_methods'] as $method ) {
				if ( method_exists( $method, 'is_enabled' ) && $method->is_enabled() ) {
					$has_enabled = true;
					break;
				}
			}
			if ( $has_enabled && ! empty( $zone['zone_name'] ) ) {
				$zones[] = (string) $zone['zone_name'];
			}
		}
	}
	$cached = $zones;
	return $cached;
}

/**
 * Valida una URL de mapa embebido (solo OpenStreetMap o Google Maps Embed sobre HTTPS).
 *
 * @param string $url URL a validar.
 * @return string URL segura o cadena vacía si no es válida.
 */
function astra_lumia_validate_map_embed_url( string $url ): string {
	$url = trim( $url );
	if ( '' === $url ) {
		return '';
	}
	$parsed = wp_parse_url( $url );
	if ( ! is_array( $parsed ) || empty( $parsed['scheme'] ) || 'https' !== strtolower( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
		return '';
	}
	$host = strtolower( $parsed['host'] );
	$path = isset( $parsed['path'] ) ? (string) $parsed['path'] : '';

	$is_osm    = ( 'www.openstreetmap.org' === $host || 'openstreetmap.org' === $host ) && 0 === strpos( $path, '/export/embed.html' );
	$is_gmaps  = ( 'www.google.com' === $host || 'maps.google.com' === $host ) && 0 === strpos( $path, '/maps/embed' );

	return ( $is_osm || $is_gmaps ) ? esc_url_raw( $url ) : '';
}

/**
 * Configuración de ubicación y contacto.
 * - Solo muestra dirección física y mapa si `verified` es true (mediante constante o filtro).
 * - Si no hay ubicación física verificada, muestra atención en línea + área general confirmada en WooCommerce.
 *
 * @return array<string, mixed>
 */
function astra_lumia_get_location_config(): array {
	$default_embed = 'https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d1376.6167437503689!2d-69.19671199915959!3d-12.604636103745447!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1ses!2spe!4v1796193881573!5m2!1ses!2spe';
	$default_dir   = 'https://www.google.com/maps/search/?api=1&query=-12.6046361,-69.1967120';

	$woo_address  = trim( (string) get_option( 'woocommerce_store_address', '' ) );
	$woo_city     = trim( (string) get_option( 'woocommerce_store_city', '' ) );
	$address      = defined( 'LUMIA_LOCATION_ADDRESS' ) ? trim( (string) LUMIA_LOCATION_ADDRESS ) : $woo_address;
	$hours        = defined( 'LUMIA_LOCATION_HOURS' ) ? trim( (string) LUMIA_LOCATION_HOURS ) : '';
	$raw_embed    = defined( 'LUMIA_MAP_EMBED_URL' ) ? (string) LUMIA_MAP_EMBED_URL : $default_embed;
	$embed_url    = astra_lumia_validate_map_embed_url( $raw_embed );
	$directions   = defined( 'LUMIA_MAP_DIRECTIONS_URL' ) ? esc_url_raw( trim( (string) LUMIA_MAP_DIRECTIONS_URL ) ) : $default_dir;
	$verified     = defined( 'LUMIA_LOCATION_VERIFIED' ) ? (bool) LUMIA_LOCATION_VERIFIED : ( '' !== $address && '' !== $embed_url );
	$contact_mail = sanitize_email( (string) get_option( 'admin_email', '' ) );

	$config = array(
		'verified'       => $verified && '' !== $address,
		'address'        => $address,
		'area'           => $woo_city,
		'hours'          => $hours,
		'map_embed_url'  => $embed_url,
		'directions_url' => $directions,
		'email'          => $contact_mail,
	);

	return (array) apply_filters( 'astra_lumia_location_config', $config );
}

/**
 * Renderiza una tarjeta uniforme de producto real de WooCommerce para las secciones de portada.
 *
 * @param WC_Product $product Producto WooCommerce.
 */
function astra_lumia_render_product_card( WC_Product $product ): void {
	$permalink = $product->get_permalink();
	$name      = $product->get_name();
	$image_id  = $product->get_image_id();
	$regular   = (float) $product->get_regular_price();
	$sale      = (float) $product->get_sale_price();
	$is_sale   = $product->is_on_sale() && $regular > 0 && $sale > 0 && $sale < $regular;
	$discount  = $is_sale ? (int) round( ( ( $regular - $sale ) / $regular ) * 100 ) : 0;
	$in_stock  = $product->is_in_stock();
	$stock_qty = $product->get_stock_quantity();
	?>
	<article class="lumia-pcard">
		<a class="lumia-pcard__media" href="<?php echo esc_url( $permalink ); ?>" aria-label="<?php echo esc_attr( $name ); ?>">
			<?php if ( $is_sale && $discount > 0 ) : ?>
				<span class="lumia-pcard__badge">-<?php echo esc_html( (string) $discount ); ?>%</span>
			<?php elseif ( $product->is_on_sale() ) : ?>
				<span class="lumia-pcard__badge"><?php esc_html_e( 'Oferta', 'astra-lumia-child' ); ?></span>
			<?php endif; ?>

			<?php
			if ( $image_id ) {
				echo wp_get_attachment_image(
					$image_id,
					'woocommerce_thumbnail',
					false,
					array(
						'class'    => 'lumia-pcard__img',
						'loading'  => 'lazy',
						'decoding' => 'async',
						'alt'      => $name,
					)
				);
			} else {
				echo wc_placeholder_img( 'woocommerce_thumbnail', array( 'class' => 'lumia-pcard__img', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</a>

		<div class="lumia-pcard__body">
			<h3 class="lumia-pcard__title">
				<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $name ); ?></a>
			</h3>

			<div class="lumia-pcard__price">
				<?php echo wp_kses_post( $product->get_price_html() ); ?>
			</div>

			<div class="lumia-pcard__meta">
				<?php if ( $in_stock ) : ?>
					<span class="lumia-pcard__stock lumia-pcard__stock--in">
						<?php
						echo esc_html(
							is_numeric( $stock_qty ) && $stock_qty > 0
								? sprintf( __( 'En stock (%d)', 'astra-lumia-child' ), (int) $stock_qty )
								: __( 'Disponible', 'astra-lumia-child' )
						);
						?>
					</span>
				<?php else : ?>
					<span class="lumia-pcard__stock lumia-pcard__stock--out"><?php esc_html_e( 'Agotado', 'astra-lumia-child' ); ?></span>
				<?php endif; ?>
			</div>

			<a class="lumia-pcard__cta" href="<?php echo esc_url( $permalink ); ?>">
				<?php esc_html_e( 'Ver producto', 'astra-lumia-child' ); ?>
			</a>
		</div>
	</article>
	<?php
}
