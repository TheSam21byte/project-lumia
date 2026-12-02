<?php
/**
 * Filtros nativos de catálogo WooCommerce y layout 25% / 75% para Tienda Lumia.
 *
 * - No reemplaza la consulta principal de WooCommerce: la extiende de forma segura con `pre_get_posts`.
 * - Conserva ordenamiento, paginación, búsqueda y archivos de categoría nativos.
 * - Soporta filtros combinables persistidos en la URL:
 *   Disponibilidad (`lumia_stock`), Precio mínimo/máximo (`min_price`, `max_price`),
 *   Categoría (`lumia_cat[]`), Marca (`lumia_brand[]` cuando existe taxonomía real) y Ofertas (`lumia_sale=1`).
 * - Oculta automáticamente cualquier opción sin productos publicados y visibles.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determina si estamos en una vista de catálogo WooCommerce (Shop, categoría, marca o búsqueda de productos).
 */
function astra_lumia_is_catalog_view(): bool {
	if ( ! function_exists( 'is_shop' ) ) {
		return false;
	}
	return is_shop() || is_product_taxonomy();
}

/**
 * Obtiene y sanitiza los filtros activos desde la URL ($_GET).
 *
 * @return array<string, mixed>
 */
function astra_lumia_get_active_filters(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$stock = isset( $_GET['lumia_stock'] ) ? sanitize_key( wp_unslash( $_GET['lumia_stock'] ) ) : '';
	if ( ! in_array( $stock, array( 'instock', 'outofstock' ), true ) ) {
		$stock = '';
	}

	$min_price = '';
	$raw_min   = isset( $_GET['lumia_min_price'] ) ? $_GET['lumia_min_price'] : ( $_GET['min_price'] ?? '' );
	if ( '' !== trim( (string) $raw_min ) ) {
		$val = (float) wc_clean( wp_unslash( (string) $raw_min ) );
		if ( $val >= 0 ) {
			$min_price = $val;
		}
	}

	$max_price = '';
	$raw_max   = isset( $_GET['lumia_max_price'] ) ? $_GET['lumia_max_price'] : ( $_GET['max_price'] ?? '' );
	if ( '' !== trim( (string) $raw_max ) ) {
		$val = (float) wc_clean( wp_unslash( (string) $raw_max ) );
		if ( $val >= 0 ) {
			$max_price = $val;
		}
	}

	$cats = array();
	if ( isset( $_GET['lumia_cat'] ) ) {
		$raw_cats = is_array( $_GET['lumia_cat'] ) ? wp_unslash( $_GET['lumia_cat'] ) : array( wp_unslash( $_GET['lumia_cat'] ) );
		foreach ( $raw_cats as $slug ) {
			$clean = sanitize_title( (string) $slug );
			if ( '' !== $clean ) {
				$cats[] = $clean;
			}
		}
		$cats = array_values( array_unique( $cats ) );
	}

	$brands = array();
	if ( isset( $_GET['lumia_brand'] ) ) {
		$raw_brands = is_array( $_GET['lumia_brand'] ) ? wp_unslash( $_GET['lumia_brand'] ) : array( wp_unslash( $_GET['lumia_brand'] ) );
		foreach ( $raw_brands as $slug ) {
			$clean = sanitize_title( (string) $slug );
			if ( '' !== $clean ) {
				$brands[] = $clean;
			}
		}
		$brands = array_values( array_unique( $brands ) );
	}

	$on_sale = isset( $_GET['lumia_sale'] ) && '1' === (string) wp_unslash( $_GET['lumia_sale'] );
	$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : '';
	$search  = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	// phpcs:enable

	return array(
		'stock'     => $stock,
		'min_price' => $min_price,
		'max_price' => $max_price,
		'cats'      => $cats,
		'brands'    => $brands,
		'on_sale'   => $on_sale,
		'orderby'   => $orderby,
		'search'    => $search,
	);
}

/**
 * Comprueba si hay al menos un filtro activo.
 *
 * @param array<string, mixed> $filters Filtros activos.
 */
function astra_lumia_has_active_filters( array $filters ): bool {
	return '' !== $filters['stock']
		|| '' !== $filters['min_price']
		|| '' !== $filters['max_price']
		|| ! empty( $filters['cats'] )
		|| ! empty( $filters['brands'] )
		|| ! empty( $filters['on_sale'] );
}

/**
 * Obtiene estadísticas reales de precios y stock de los productos publicados y visibles.
 *
 * @return array<string, mixed>
 */
function astra_lumia_get_catalog_stats(): array {
	static $stats = null;
	if ( null !== $stats ) {
		return $stats;
	}

	$ids = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => -1,
			'return' => 'ids',
		)
	);

	$min_price   = null;
	$max_price   = null;
	$instock     = 0;
	$outofstock  = 0;
	$on_sale_cnt = 0;

	foreach ( $ids as $pid ) {
		$product = wc_get_product( $pid );
		if ( ! $product || 'hidden' === $product->get_catalog_visibility() ) {
			continue;
		}
		$price = $product->get_price();
		if ( '' !== $price && is_numeric( $price ) ) {
			$p_float   = (float) $price;
			$min_price = null === $min_price ? $p_float : min( $min_price, $p_float );
			$max_price = null === $max_price ? $p_float : max( $max_price, $p_float );
		}
		if ( $product->is_in_stock() ) {
			++$instock;
		} else {
			++$outofstock;
		}
		if ( $product->is_on_sale() ) {
			++$on_sale_cnt;
		}
	}

	$stats = array(
		'min_price'  => null !== $min_price ? floor( $min_price ) : 0,
		'max_price'  => null !== $max_price ? ceil( $max_price ) : 0,
		'instock'    => $instock,
		'outofstock' => $outofstock,
		'on_sale'    => $on_sale_cnt,
	);
	return $stats;
}

/**
 * Aplica los filtros sobre la consulta principal nativa de WooCommerce (sin reemplazarla).
 *
 * @param WP_Query $query Consulta principal de WordPress.
 */
function astra_lumia_apply_catalog_filters( WP_Query $query ): void {
	if ( is_admin() ) {
		return;
	}

	$filters = astra_lumia_get_active_filters();
	if ( ! astra_lumia_has_active_filters( $filters ) ) {
		return;
	}

	$tax_query  = (array) $query->get( 'tax_query' );
	$meta_query = (array) $query->get( 'meta_query' );

	// 1. Filtro por categoría (`lumia_cat[]`)
	if ( ! empty( $filters['cats'] ) ) {
		$tax_query[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'slug',
			'terms'            => $filters['cats'],
			'operator'         => 'IN',
			'include_children' => true,
		);
	}

	// 2. Filtro por marca (`lumia_brand[]`), solo si existe taxonomía real con términos
	if ( ! empty( $filters['brands'] ) ) {
		$brand_tax = astra_lumia_detect_brand_taxonomy();
		if ( '' !== $brand_tax ) {
			$tax_query[] = array(
				'taxonomy' => $brand_tax,
				'field'    => 'slug',
				'terms'    => $filters['brands'],
				'operator' => 'IN',
			);
		}
	}

	// 3. Filtro por disponibilidad (`lumia_stock`)
	if ( '' !== $filters['stock'] ) {
		$meta_query[] = array(
			'key'     => '_stock_status',
			'value'   => $filters['stock'],
			'compare' => '=',
		);
	}

	// 4. Filtro por rango de precios (`min_price` / `max_price`)
	if ( '' !== $filters['min_price'] && '' !== $filters['max_price'] ) {
		$low  = min( (float) $filters['min_price'], (float) $filters['max_price'] );
		$high = max( (float) $filters['min_price'], (float) $filters['max_price'] );
		$meta_query[] = array(
			'key'     => '_price',
			'value'   => array( $low, $high ),
			'compare' => 'BETWEEN',
			'type'    => 'DECIMAL(10,2)',
		);
	} elseif ( '' !== $filters['min_price'] ) {
		$meta_query[] = array(
			'key'     => '_price',
			'value'   => (float) $filters['min_price'],
			'compare' => '>=',
			'type'    => 'DECIMAL(10,2)',
		);
	} elseif ( '' !== $filters['max_price'] ) {
		$meta_query[] = array(
			'key'     => '_price',
			'value'   => (float) $filters['max_price'],
			'compare' => '<=',
			'type'    => 'DECIMAL(10,2)',
		);
	}

	// 5. Filtro por ofertas reales (`lumia_sale=1`)
	if ( ! empty( $filters['on_sale'] ) && function_exists( 'wc_get_product_ids_on_sale' ) ) {
		$sale_ids = array_values( array_filter( array_map( 'intval', wc_get_product_ids_on_sale() ) ) );
		if ( empty( $sale_ids ) ) {
			$sale_ids = array( 0 );
		}
		$existing_in = (array) $query->get( 'post__in' );
		if ( ! empty( $existing_in ) ) {
			$sale_ids = array_values( array_intersect( $existing_in, $sale_ids ) );
			if ( empty( $sale_ids ) ) {
				$sale_ids = array( 0 );
			}
		}
		$query->set( 'post__in', $sale_ids );
	}

	if ( ! empty( $tax_query ) ) {
		$query->set( 'tax_query', $tax_query );
	}
	if ( ! empty( $meta_query ) ) {
		$query->set( 'meta_query', $meta_query );
	}
}
add_action( 'woocommerce_product_query', 'astra_lumia_apply_catalog_filters', 20 );

/**
 * URL base del archivo actual (Shop o categoría actual) sin parámetros de filtro.
 */
function astra_lumia_get_catalog_base_url(): string {
	if ( is_product_taxonomy() ) {
		$queried = get_queried_object();
		if ( $queried instanceof WP_Term ) {
			$link = get_term_link( $queried );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
}

/**
 * Renderiza la columna izquierda de filtros reales (25%) y el panel desplegable móvil.
 */
function astra_lumia_render_catalog_sidebar(): void {
	$filters    = astra_lumia_get_active_filters();
	$has_active = astra_lumia_has_active_filters( $filters );
	$stats      = astra_lumia_get_catalog_stats();
	$categories = astra_lumia_get_visible_category_tree();
	$brands     = astra_lumia_get_visible_brands();
	$action_url = astra_lumia_get_catalog_base_url();
	$clear_url  = $action_url;
	if ( '' !== $filters['search'] ) {
		$clear_url = add_query_arg( 's', $filters['search'], $clear_url );
	}
	?>
	<div class="lumia-mobile-filter-bar">
		<button
			type="button"
			class="lumia-mobile-filter-trigger"
			aria-expanded="false"
			aria-controls="lumia-filter-drawer"
		>
			<svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">
				<path fill="currentColor" d="M3 4.5A1.5 1.5 0 0 1 4.5 3h11A1.5 1.5 0 0 1 17 4.5v1.38a1.5 1.5 0 0 1-.44 1.06l-4.06 4.06v4.5a1 1 0 0 1-.55.89l-2 1A1 1 0 0 1 8.5 16.5v-5.5L4.44 6.94A1.5 1.5 0 0 1 4 5.88V4.5z"/>
			</svg>
			<span><?php esc_html_e( 'Filtros', 'astra-lumia-child' ); ?></span>
			<?php if ( $has_active ) : ?>
				<span class="lumia-filter-dot" aria-hidden="true"></span>
			<?php endif; ?>
		</button>
		<?php if ( $has_active ) : ?>
			<a class="lumia-clear-inline" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Limpiar filtros', 'astra-lumia-child' ); ?></a>
		<?php endif; ?>
	</div>

	<div class="lumia-filter-backdrop" hidden></div>

	<aside id="lumia-filter-drawer" class="lumia-catalog-sidebar" aria-label="<?php esc_attr_e( 'Filtros del catálogo', 'astra-lumia-child' ); ?>">
		<div class="lumia-sidebar-head">
			<h2 class="lumia-sidebar-title"><?php esc_html_e( 'Filtrar productos', 'astra-lumia-child' ); ?></h2>
			<button type="button" class="lumia-sidebar-close" aria-label="<?php esc_attr_e( 'Cerrar panel de filtros', 'astra-lumia-child' ); ?>">&times;</button>
		</div>

		<form class="lumia-filter-form" method="get" action="<?php echo esc_url( $action_url ); ?>">
			<?php if ( '' !== $filters['orderby'] ) : ?>
				<input type="hidden" name="orderby" value="<?php echo esc_attr( $filters['orderby'] ); ?>" />
			<?php endif; ?>
			<?php if ( '' !== $filters['search'] ) : ?>
				<input type="hidden" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" />
				<input type="hidden" name="post_type" value="product" />
			<?php endif; ?>

			<!-- 1. Disponibilidad (solo muestra opciones con productos reales) -->
			<?php if ( $stats['instock'] > 0 || $stats['outofstock'] > 0 ) : ?>
				<fieldset class="lumia-filter-group">
					<legend class="lumia-filter-legend"><?php esc_html_e( 'Disponibilidad', 'astra-lumia-child' ); ?></legend>
					<label class="lumia-filter-option">
						<input type="radio" name="lumia_stock" value="" <?php checked( '', $filters['stock'] ); ?> />
						<span><?php esc_html_e( 'Todos', 'astra-lumia-child' ); ?></span>
					</label>
					<?php if ( $stats['instock'] > 0 ) : ?>
						<label class="lumia-filter-option">
							<input type="radio" name="lumia_stock" value="instock" <?php checked( 'instock', $filters['stock'] ); ?> />
							<span><?php esc_html_e( 'En stock', 'astra-lumia-child' ); ?></span>
							<span class="lumia-filter-count"><?php echo esc_html( (string) $stats['instock'] ); ?></span>
						</label>
					<?php endif; ?>
					<?php if ( $stats['outofstock'] > 0 ) : ?>
						<label class="lumia-filter-option">
							<input type="radio" name="lumia_stock" value="outofstock" <?php checked( 'outofstock', $filters['stock'] ); ?> />
							<span><?php esc_html_e( 'Agotado', 'astra-lumia-child' ); ?></span>
							<span class="lumia-filter-count"><?php echo esc_html( (string) $stats['outofstock'] ); ?></span>
						</label>
					<?php endif; ?>
				</fieldset>
			<?php endif; ?>

			<!-- 2. Precio mínimo / máximo en PEN -->
			<?php if ( $stats['max_price'] > 0 ) : ?>
				<fieldset class="lumia-filter-group">
					<legend class="lumia-filter-legend"><?php esc_html_e( 'Precio (S/)', 'astra-lumia-child' ); ?></legend>
					<div class="lumia-price-inputs">
						<label class="lumia-price-field">
							<span><?php esc_html_e( 'Mín.', 'astra-lumia-child' ); ?></span>
							<input
								type="number"
								name="lumia_min_price"
								min="0"
								step="1"
								placeholder="<?php echo esc_attr( (string) $stats['min_price'] ); ?>"
								value="<?php echo '' !== $filters['min_price'] ? esc_attr( (string) $filters['min_price'] ) : ''; ?>"
							/>
						</label>
						<label class="lumia-price-field">
							<span><?php esc_html_e( 'Máx.', 'astra-lumia-child' ); ?></span>
							<input
								type="number"
								name="lumia_max_price"
								min="0"
								step="1"
								placeholder="<?php echo esc_attr( (string) $stats['max_price'] ); ?>"
								value="<?php echo '' !== $filters['max_price'] ? esc_attr( (string) $filters['max_price'] ) : ''; ?>"
							/>
						</label>
					</div>
				</fieldset>
			<?php endif; ?>

			<!-- 3. Categorías reales con productos -->
			<?php if ( ! empty( $categories ) ) : ?>
				<fieldset class="lumia-filter-group">
					<legend class="lumia-filter-legend"><?php esc_html_e( 'Categoría', 'astra-lumia-child' ); ?></legend>
					<div class="lumia-filter-list">
						<?php foreach ( $categories as $cat ) : ?>
							<label class="lumia-filter-option lumia-filter-option--parent">
								<input
									type="checkbox"
									name="lumia_cat[]"
									value="<?php echo esc_attr( $cat['slug'] ); ?>"
									<?php checked( in_array( $cat['slug'], $filters['cats'], true ) ); ?>
								/>
								<span><?php echo esc_html( $cat['name'] ); ?></span>
								<span class="lumia-filter-count"><?php echo esc_html( (string) $cat['count'] ); ?></span>
							</label>
							<?php if ( ! empty( $cat['children'] ) ) : ?>
								<?php foreach ( $cat['children'] as $child ) : ?>
									<label class="lumia-filter-option lumia-filter-option--child">
										<input
											type="checkbox"
											name="lumia_cat[]"
											value="<?php echo esc_attr( $child['slug'] ); ?>"
											<?php checked( in_array( $child['slug'], $filters['cats'], true ) ); ?>
										/>
										<span><?php echo esc_html( $child['name'] ); ?></span>
										<span class="lumia-filter-count"><?php echo esc_html( (string) $child['count'] ); ?></span>
									</label>
								<?php endforeach; ?>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<!-- 4. Marca (solo se renderiza si existen marcas reales con productos publicados) -->
			<?php if ( ! empty( $brands ) ) : ?>
				<fieldset class="lumia-filter-group">
					<legend class="lumia-filter-legend"><?php esc_html_e( 'Marca', 'astra-lumia-child' ); ?></legend>
					<div class="lumia-filter-list">
						<?php foreach ( $brands as $brand ) : ?>
							<label class="lumia-filter-option">
								<input
									type="checkbox"
									name="lumia_brand[]"
									value="<?php echo esc_attr( $brand['slug'] ); ?>"
									<?php checked( in_array( $brand['slug'], $filters['brands'], true ) ); ?>
								/>
								<span><?php echo esc_html( $brand['name'] ); ?></span>
								<span class="lumia-filter-count"><?php echo esc_html( (string) $brand['count'] ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<!-- 5. Ofertas (solo se muestra si existen productos reales en oferta) -->
			<?php if ( $stats['on_sale'] > 0 ) : ?>
				<fieldset class="lumia-filter-group">
					<legend class="lumia-filter-legend"><?php esc_html_e( 'Promociones', 'astra-lumia-child' ); ?></legend>
					<label class="lumia-filter-option">
						<input type="checkbox" name="lumia_sale" value="1" <?php checked( true, $filters['on_sale'] ); ?> />
						<span><?php esc_html_e( 'Solo productos en oferta', 'astra-lumia-child' ); ?></span>
						<span class="lumia-filter-count"><?php echo esc_html( (string) $stats['on_sale'] ); ?></span>
					</label>
				</fieldset>
			<?php endif; ?>

			<div class="lumia-filter-actions">
				<button type="submit" class="lumia-filter-submit"><?php esc_html_e( 'Aplicar filtros', 'astra-lumia-child' ); ?></button>
				<?php if ( $has_active ) : ?>
					<a class="lumia-filter-clear" href="<?php echo esc_url( $clear_url ); ?>"><?php esc_html_e( 'Limpiar filtros', 'astra-lumia-child' ); ?></a>
				<?php endif; ?>
			</div>
		</form>
	</aside>
	<?php
}

/**
 * Abre el contenedor 25% / 75% en la vista de catálogo antes del loop de productos.
 */
function astra_lumia_open_catalog_layout(): void {
	if ( ! astra_lumia_is_catalog_view() ) {
		return;
	}
	static $opened = false;
	if ( $opened ) {
		return;
	}
	$opened = true;

	echo '<div class="lumia-catalog-layout">';
	astra_lumia_render_catalog_sidebar();
	echo '<div class="lumia-catalog-main">';
}
add_action( 'woocommerce_before_shop_loop', 'astra_lumia_open_catalog_layout', 5 );
add_action( 'woocommerce_no_products_found', 'astra_lumia_open_catalog_layout', 5 );

/**
 * Cierra el contenedor 25% / 75% después del loop de productos (o del aviso sin resultados).
 */
function astra_lumia_close_catalog_layout(): void {
	if ( ! astra_lumia_is_catalog_view() ) {
		return;
	}
	static $closed = false;
	if ( $closed ) {
		return;
	}
	$closed = true;

	echo '</div></div>';
}
add_action( 'woocommerce_after_shop_loop', 'astra_lumia_close_catalog_layout', 99 );
add_action( 'woocommerce_no_products_found', 'astra_lumia_close_catalog_layout', 99 );

/**
 * Reemplaza la etiqueta genérica de oferta por el porcentaje real de descuento (-X%).
 *
 * @param string     $html    HTML por defecto del badge.
 * @param WP_Post    $post    Post actual.
 * @param WC_Product $product Producto WooCommerce.
 * @return string
 */
function astra_lumia_real_discount_badge( string $html, $post, $product ): string {
	if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return $html;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular > 0 && $sale > 0 && $sale < $regular ) {
		$pct = (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
		if ( $pct > 0 ) {
			return '<span class="onsale lumia-discount-badge">-' . esc_html( (string) $pct ) . '%</span>';
		}
	}
	return '<span class="onsale lumia-discount-badge">' . esc_html__( 'Oferta', 'astra-lumia-child' ) . '</span>';
}
add_filter( 'woocommerce_sale_flash', 'astra_lumia_real_discount_badge', 20, 3 );

/**
 * Muestra etiqueta real de disponibilidad (En stock / Agotado) en las tarjetas del catálogo.
 */
function astra_lumia_loop_stock_badge(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	if ( $product->is_in_stock() ) {
		$qty   = $product->get_stock_quantity();
		$label = is_numeric( $qty ) && $qty > 0
			? sprintf( __( 'Disponible (%d)', 'astra-lumia-child' ), (int) $qty )
			: __( 'Disponible', 'astra-lumia-child' );
		echo '<span class="lumia-card-stock lumia-card-stock--in">' . esc_html( $label ) . '</span>';
	} else {
		echo '<span class="lumia-card-stock lumia-card-stock--out">' . esc_html__( 'Agotado', 'astra-lumia-child' ) . '</span>';
	}
}
add_action( 'woocommerce_after_shop_loop_item_title', 'astra_lumia_loop_stock_badge', 12 );
