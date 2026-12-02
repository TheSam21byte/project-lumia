<?php
/**
 * Navegación principal (Shop, Cart, My account) y Mega Menú dinámico para Tienda Lumia.
 *
 * - Muestra exclusivamente Shop, Cart y My account en ese orden.
 * - Oculta Checkout y Sample Page de la navegación sin eliminar ninguna página.
 * - Genera columnas automáticamente a partir de `product_cat` con productos publicados y visibles.
 * - Incluye marcas reales (`product_brand`, `pa_marca` o `pa_brand`) solo cuando existen con productos.
 * - Accesible por teclado, ARIA, tecla Escape, clic fuera y acordeón en móvil.
 *
 * @package Astra_Lumia_Child
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detecta la taxonomía de marca disponible con términos que tengan productos publicados.
 *
 * @return string Nombre de taxonomía o cadena vacía si no hay marcas asignadas.
 */
function astra_lumia_detect_brand_taxonomy(): string {
	$candidates = array( 'product_brand', 'pa_marca', 'pa_brand' );
	foreach ( $candidates as $tax ) {
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => $tax,
				'hide_empty' => true,
				'number'     => 1,
			)
		);
		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			return $tax;
		}
	}
	return '';
}

/**
 * Cuenta productos publicados y visibles en catálogo para una taxonomía y término dado.
 *
 * @param string $taxonomy Taxonomía (ej: product_cat).
 * @param int    $term_id  ID del término.
 * @return int
 */
function astra_lumia_count_visible_products_in_term( string $taxonomy, int $term_id ): int {
	$query = new WP_Query(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => array(
				'relation' => 'AND',
				array(
					'taxonomy'         => $taxonomy,
					'field'            => 'term_id',
					'terms'            => array( $term_id ),
					'include_children' => true,
				),
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog' ),
					'operator' => 'NOT IN',
				),
			),
		)
	);
	return (int) $query->found_posts;
}

/**
 * Construye el árbol real de categorías `product_cat` que tienen productos publicados y visibles.
 *
 * @return array<int, array<string, mixed>>
 */
function astra_lumia_get_visible_category_tree(): array {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}

	if ( ! taxonomy_exists( 'product_cat' ) ) {
		$cached = array();
		return $cached;
	}

	$all_terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $all_terms ) || empty( $all_terms ) ) {
		$cached = array();
		return $cached;
	}

	$parents  = array();
	$children = array();

	foreach ( $all_terms as $term ) {
		if ( in_array( $term->slug, array( 'uncategorized', 'sin-categorizar' ), true ) ) {
			continue;
		}
		$visible_count = astra_lumia_count_visible_products_in_term( 'product_cat', (int) $term->term_id );
		if ( $visible_count <= 0 ) {
			continue;
		}
		$term_link = get_term_link( $term );
		if ( is_wp_error( $term_link ) ) {
			continue;
		}

		$node = array(
			'id'    => (int) $term->term_id,
			'name'  => $term->name,
			'slug'  => $term->slug,
			'url'   => $term_link,
			'count' => $visible_count,
		);

		if ( 0 === (int) $term->parent ) {
			$parents[ $node['id'] ] = $node + array( 'children' => array() );
		} else {
			$children[ (int) $term->parent ][] = $node;
		}
	}

	foreach ( $children as $parent_id => $sub_items ) {
		if ( isset( $parents[ $parent_id ] ) ) {
			$parents[ $parent_id ]['children'] = $sub_items;
		} else {
			// Si un padre fue excluido pero un hijo tiene productos, promover al nivel superior
			foreach ( $sub_items as $orphan ) {
				$parents[ $orphan['id'] ] = $orphan + array( 'children' => array() );
			}
		}
	}

	$cached = array_values( $parents );
	return $cached;
}

/**
 * Devuelve términos reales de marca que tengan productos publicados y visibles.
 *
 * @return array<int, array<string, mixed>>
 */
function astra_lumia_get_visible_brands(): array {
	static $cached = null;
	if ( null !== $cached ) {
		return $cached;
	}

	$brand_tax = astra_lumia_detect_brand_taxonomy();
	if ( '' === $brand_tax ) {
		$cached = array();
		return $cached;
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $brand_tax,
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		$cached = array();
		return $cached;
	}

	$result = array();
	foreach ( $terms as $term ) {
		$count = astra_lumia_count_visible_products_in_term( $brand_tax, (int) $term->term_id );
		if ( $count <= 0 ) {
			continue;
		}
		$url = get_term_link( $term );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$result[] = array(
			'id'    => (int) $term->term_id,
			'name'  => $term->name,
			'slug'  => $term->slug,
			'url'   => $url,
			'count' => $count,
		);
	}

	$cached = $result;
	return $cached;
}

/**
 * Renderiza el HTML del panel desplegable Mega Menú de Shop.
 *
 * @param string $panel_id ID único ARIA para desktop o móvil.
 * @return string
 */
function astra_lumia_render_shop_mega_panel( string $panel_id ): string {
	$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$categories = astra_lumia_get_visible_category_tree();
	$brands     = astra_lumia_get_visible_brands();
	$sale_ids   = function_exists( 'wc_get_product_ids_on_sale' ) ? array_filter( wc_get_product_ids_on_sale() ) : array();

	ob_start();
	?>
	<div id="<?php echo esc_attr( $panel_id ); ?>" class="lumia-mega-panel" role="region" aria-label="<?php esc_attr_e( 'Categorías de la tienda', 'astra-lumia-child' ); ?>" hidden>
		<div class="lumia-mega-panel__inner">
			<div class="lumia-mega-grid">
				<?php foreach ( $categories as $cat ) : ?>
					<div class="lumia-mega-col">
						<a class="lumia-mega-col__title" href="<?php echo esc_url( $cat['url'] ); ?>">
							<span><?php echo esc_html( $cat['name'] ); ?></span>
							<span class="lumia-mega-count"><?php echo esc_html( (string) $cat['count'] ); ?></span>
						</a>
						<?php if ( ! empty( $cat['children'] ) ) : ?>
							<ul class="lumia-mega-list">
								<?php foreach ( $cat['children'] as $child ) : ?>
									<li>
										<a href="<?php echo esc_url( $child['url'] ); ?>">
											<span><?php echo esc_html( $child['name'] ); ?></span>
											<span class="lumia-mega-count"><?php echo esc_html( (string) $child['count'] ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<?php if ( ! empty( $brands ) ) : ?>
					<div class="lumia-mega-col lumia-mega-col--brands">
						<span class="lumia-mega-col__heading"><?php esc_html_e( 'Marcas', 'astra-lumia-child' ); ?></span>
						<ul class="lumia-mega-list">
							<?php foreach ( $brands as $brand ) : ?>
								<li>
									<a href="<?php echo esc_url( $brand['url'] ); ?>">
										<span><?php echo esc_html( $brand['name'] ); ?></span>
										<span class="lumia-mega-count"><?php echo esc_html( (string) $brand['count'] ); ?></span>
									</a>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>

			<div class="lumia-mega-footer">
				<a class="lumia-mega-all" href="<?php echo esc_url( $shop_url ); ?>">
					<?php esc_html_e( 'Ver todo el catálogo →', 'astra-lumia-child' ); ?>
				</a>
				<?php if ( ! empty( $sale_ids ) ) : ?>
					<a class="lumia-mega-sale" href="<?php echo esc_url( add_query_arg( 'lumia_sale', '1', $shop_url ) ); ?>">
						<?php esc_html_e( 'Ver ofertas activas', 'astra-lumia-child' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Renderiza la lista estricta de navegación: Shop (con Mega Menú), Cart, My account.
 *
 * @param string $menu_class Clases CSS del <ul>.
 * @param string $menu_id    ID del <ul>.
 * @return string
 */
function astra_lumia_build_primary_nav_html( string $menu_class, string $menu_id = '' ): string {
	static $instance_counter = 0;
	++$instance_counter;

	$shop_url    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$cart_url    = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/cart/' );
	$account_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );

	$is_shop    = function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product() );
	$is_cart    = function_exists( 'is_cart' ) && is_cart();
	$is_account = function_exists( 'is_account_page' ) && is_account_page();

	$categories = astra_lumia_get_visible_category_tree();
	$has_mega   = ! empty( $categories );
	$panel_id   = 'lumia-mega-shop-' . $instance_counter;
	$id_attr    = '' !== $menu_id ? ' id="' . esc_attr( $menu_id ) . '"' : '';

	ob_start();
	?>
	<ul<?php echo $id_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr( trim( $menu_class . ' lumia-nav-menu' ) ); ?>">
		<li class="menu-item lumia-nav-item<?php echo $has_mega ? ' lumia-has-mega' : ''; ?><?php echo $is_shop ? ' current-menu-item' : ''; ?>">
			<div class="lumia-nav-shop-wrap">
				<a class="menu-link lumia-shop-link" href="<?php echo esc_url( $shop_url ); ?>">
					<?php esc_html_e( 'Shop', 'astra-lumia-child' ); ?>
				</a>
				<?php if ( $has_mega ) : ?>
					<button
						type="button"
						class="lumia-mega-toggle"
						aria-expanded="false"
						aria-controls="<?php echo esc_attr( $panel_id ); ?>"
						aria-haspopup="true"
						aria-label="<?php esc_attr_e( 'Desplegar categorías de Shop', 'astra-lumia-child' ); ?>"
					>
						<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false">
							<path fill="currentColor" d="M3.2 5.7a.75.75 0 0 1 1.06 0L8 9.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L3.2 6.76a.75.75 0 0 1 0-1.06z"/>
						</svg>
					</button>
				<?php endif; ?>
			</div>
			<?php
			if ( $has_mega ) {
				echo astra_lumia_render_shop_mega_panel( $panel_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</li>

		<li class="menu-item lumia-nav-item<?php echo $is_cart ? ' current-menu-item' : ''; ?>">
			<a class="menu-link" href="<?php echo esc_url( $cart_url ); ?>">
				<?php esc_html_e( 'Cart', 'astra-lumia-child' ); ?>
			</a>
		</li>

		<li class="menu-item lumia-nav-item<?php echo $is_account ? ' current-menu-item' : ''; ?>">
			<a class="menu-link" href="<?php echo esc_url( $account_url ); ?>">
				<?php esc_html_e( 'My account', 'astra-lumia-child' ); ?>
			</a>
		</li>
	</ul>
	<?php
	return (string) ob_get_clean();
}

/**
 * Intercepta el menú principal y móvil de Astra para garantizar:
 * - Exclusivamente Shop, Cart, My account en ese orden.
 * - Eliminación de Checkout y Sample Page de la navegación.
 * - Presencia del Mega Menú dinámico en escritorio y acordeón en móvil.
 *
 * @param string|null $output Salida previa.
 * @param stdClass    $args   Argumentos de wp_nav_menu.
 * @return string|null
 */
function astra_lumia_override_primary_nav( $output, $args ) {
	if ( is_admin() ) {
		return $output;
	}

	$location = isset( $args->theme_location ) ? (string) $args->theme_location : '';
	if ( ! in_array( $location, array( 'primary', 'mobile_menu' ), true ) ) {
		return $output;
	}

	$menu_class = ! empty( $args->menu_class ) ? (string) $args->menu_class : 'main-header-menu ast-nav-menu ast-flex submenu-with-border stack-on-mobile';
	$menu_id    = ! empty( $args->menu_id ) ? (string) $args->menu_id : '';
	$nav_list   = astra_lumia_build_primary_nav_html( $menu_class, $menu_id );

	$container       = isset( $args->container ) ? (string) $args->container : 'div';
	$container_id    = ! empty( $args->container_id ) ? ' id="' . esc_attr( (string) $args->container_id ) . '"' : '';
	$container_class = ! empty( $args->container_class ) ? ' class="' . esc_attr( (string) $args->container_class ) . '"' : '';

	if ( '' !== $container && 'false' !== $container ) {
		$html = '<' . tag_escape( $container ) . $container_id . $container_class . '>' . $nav_list . '</' . tag_escape( $container ) . '>';
	} else {
		$html = $nav_list;
	}

	if ( isset( $args->echo ) && $args->echo ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return '';
	}

	return $html;
}
add_filter( 'pre_wp_nav_menu', 'astra_lumia_override_primary_nav', 20, 2 );

/**
 * Cuando no existe un menú asignado en WordPress, Astra 4.x invoca `wp_page_menu`
 * directamente como fallback. Interceptamos ese fallback para mantener exclusivamente
 * Shop (con Mega Menú), Cart y My account en escritorio y móvil.
 *
 * @param string $menu HTML generado por wp_page_menu.
 * @param array  $args Argumentos de wp_page_menu.
 * @return string
 */
function astra_lumia_override_page_menu_fallback( string $menu, array $args ): string {
	if ( is_admin() ) {
		return $menu;
	}
	$menu_class = ! empty( $args['menu_class'] ) ? (string) $args['menu_class'] : 'main-header-menu ast-nav-menu ast-flex submenu-with-border stack-on-mobile';
	$menu_id    = ! empty( $args['menu_id'] ) ? (string) $args['menu_id'] : '';
	$nav_list   = astra_lumia_build_primary_nav_html( $menu_class, $menu_id );

	$container_class = ! empty( $args['container_class'] ) ? ' class="' . esc_attr( (string) $args['container_class'] ) . '"' : ' class="main-navigation ast-inline-flex"';
	$container_id    = ! empty( $args['container_id'] ) ? ' id="' . esc_attr( (string) $args['container_id'] ) . '"' : '';

	return '<div' . $container_id . $container_class . '>' . $nav_list . '</div>';
}
add_filter( 'wp_page_menu', 'astra_lumia_override_page_menu_fallback', 20, 2 );
