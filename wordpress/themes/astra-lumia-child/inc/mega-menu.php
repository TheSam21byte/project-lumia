<?php
/**
 * Navegación principal dinámica de Tienda Lumia:
 * Celulares | Computación | Tablets | Shop | Cart | My account
 *
 * - Desplegables independientes para Celulares, Computación y Tablets desde `product_cat`.
 * - Shop enlaza directamente al catálogo completo de WooCommerce; Cart y My account usan sus URLs nativas.
 * - Oculta Checkout, Sample Page, Audio, GGG, Uncategorized y cualquier categoría sin productos visibles.
 * - Mantiene el orden definido e incorpora automáticamente nuevas subcategorías futuras con productos.
 * - Accesible por teclado, ARIA, Escape, clic fuera y acordeón en móvil.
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
 * Cuenta productos únicos publicados y visibles en catálogo para una taxonomía y término dado
 * (incluyendo descendientes sin duplicar productos).
 *
 * @param string $taxonomy Taxonomía (ej: product_cat).
 * @param int    $term_id  ID del término.
 * @return int
 */
function astra_lumia_count_visible_products_in_term( string $taxonomy, int $term_id ): int {
	static $counts = array();
	$cache_key     = $taxonomy . ':' . $term_id;
	if ( isset( $counts[ $cache_key ] ) ) {
		return $counts[ $cache_key ];
	}

	$tax_query = array(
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
	);

	if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
		$tax_query[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'outofstock' ),
			'operator' => 'NOT IN',
		);
	}

	$query = new WP_Query(
		array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
			'tax_query'              => $tax_query,
		)
	);

	$counts[ $cache_key ] = (int) $query->found_posts;
	return $counts[ $cache_key ];
}

/**
 * Construye el árbol real de categorías `product_cat` que tienen productos publicados y visibles.
 * Reutilizado por el navbar y los filtros laterales del catálogo.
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
			foreach ( $sub_items as $orphan ) {
				$parents[ $orphan['id'] ] = $orphan + array( 'children' => array() );
			}
		}
	}

	$cached = array_values( $parents );
	return $cached;
}

/**
 * Devuelve las categorías principales configuradas para el navbar en su orden exacto:
 * Celulares, Computación, Tablets (excluyendo Audio, GGG, Uncategorized y vacías),
 * ordenando sus subcategorías según el orden definido e incorporando nuevas automáticamente.
 *
 * @return array<int, array<string, mixed>>
 */
function astra_lumia_get_navbar_categories(): array {
	$schema = (array) apply_filters(
		'astra_lumia_navbar_category_schema',
		array(
			'celulares'   => array( 'apple', 'samsung', 'xiaomi', 'smartphones' ),
			'computacion' => array( 'laptops', 'laptops-gamer', 'almacenamiento', 'perifericos' ),
			'tablets'     => array( 'tablets-android', 'ipad' ),
		)
	);

	$tree    = astra_lumia_get_visible_category_tree();
	$by_slug = array();
	foreach ( $tree as $node ) {
		$by_slug[ $node['slug'] ] = $node;
	}

	$ordered_nav = array();
	foreach ( $schema as $parent_slug => $child_order ) {
		if ( ! isset( $by_slug[ $parent_slug ] ) ) {
			continue;
		}
		$parent   = $by_slug[ $parent_slug ];
		$children = isset( $parent['children'] ) && is_array( $parent['children'] ) ? $parent['children'] : array();

		// Ordenar subcategorías según el orden definido; nuevas subcategorías futuras se añaden al final
		if ( ! empty( $children ) && ! empty( $child_order ) ) {
			$order_map = array_flip( $child_order );
			usort(
				$children,
				static function ( array $a, array $b ) use ( $order_map ): int {
					$pos_a = $order_map[ $a['slug'] ] ?? 999;
					$pos_b = $order_map[ $b['slug'] ] ?? 999;
					if ( $pos_a === $pos_b ) {
						return strcasecmp( $a['name'], $b['name'] );
					}
					return $pos_a <=> $pos_b;
				}
			);
		}

		$parent['children'] = $children;
		$ordered_nav[]      = $parent;
	}

	return $ordered_nav;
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
 * Renderiza el panel desplegable independiente para una categoría principal del navbar.
 *
 * @param array<string, mixed> $cat      Nodo de categoría con sus subcategorías reales visibles.
 * @param string               $panel_id ID único ARIA.
 * @return string
 */
function astra_lumia_render_category_dropdown_panel( array $cat, string $panel_id ): string {
	$children = isset( $cat['children'] ) && is_array( $cat['children'] ) ? $cat['children'] : array();
	ob_start();
	?>
	<div
		id="<?php echo esc_attr( $panel_id ); ?>"
		class="lumia-mega-panel lumia-mega-panel--category"
		role="region"
		aria-label="<?php echo esc_attr( sprintf( __( 'Subcategorías de %s', 'astra-lumia-child' ), (string) $cat['name'] ) ); ?>"
		hidden
	>
		<div class="lumia-mega-panel__inner">
			<div class="lumia-mega-cat-head">
				<span class="lumia-mega-cat-head__title"><?php echo esc_html( (string) $cat['name'] ); ?></span>
				<span class="lumia-mega-count"><?php echo esc_html( (string) $cat['count'] ); ?></span>
			</div>

			<?php if ( ! empty( $children ) ) : ?>
				<ul class="lumia-mega-list lumia-mega-list--cols">
					<?php foreach ( $children as $child ) : ?>
						<li>
							<a href="<?php echo esc_url( (string) $child['url'] ); ?>">
								<span><?php echo esc_html( (string) $child['name'] ); ?></span>
								<span class="lumia-mega-count"><?php echo esc_html( (string) $child['count'] ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<div class="lumia-mega-footer">
				<a class="lumia-mega-all" href="<?php echo esc_url( (string) $cat['url'] ); ?>">
					<?php echo esc_html( sprintf( __( 'Ver todo en %s →', 'astra-lumia-child' ), (string) $cat['name'] ) ); ?>
				</a>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Conservada por compatibilidad con integraciones previas: panel consolidado de categorías.
 *
 * @param string $panel_id ID único ARIA.
 * @return string
 */
function astra_lumia_render_shop_mega_panel( string $panel_id ): string {
	$shop_url   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
	$categories = astra_lumia_get_navbar_categories();

	ob_start();
	?>
	<div id="<?php echo esc_attr( $panel_id ); ?>" class="lumia-mega-panel" role="region" aria-label="<?php esc_attr_e( 'Categorías de la tienda', 'astra-lumia-child' ); ?>" hidden>
		<div class="lumia-mega-panel__inner">
			<div class="lumia-mega-grid">
				<?php foreach ( $categories as $cat ) : ?>
					<div class="lumia-mega-col">
						<a class="lumia-mega-col__title" href="<?php echo esc_url( (string) $cat['url'] ); ?>">
							<span><?php echo esc_html( (string) $cat['name'] ); ?></span>
							<span class="lumia-mega-count"><?php echo esc_html( (string) $cat['count'] ); ?></span>
						</a>
						<?php if ( ! empty( $cat['children'] ) ) : ?>
							<ul class="lumia-mega-list">
								<?php foreach ( $cat['children'] as $child ) : ?>
									<li>
										<a href="<?php echo esc_url( (string) $child['url'] ); ?>">
											<span><?php echo esc_html( (string) $child['name'] ); ?></span>
											<span class="lumia-mega-count"><?php echo esc_html( (string) $child['count'] ); ?></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="lumia-mega-footer">
				<a class="lumia-mega-all" href="<?php echo esc_url( $shop_url ); ?>"><?php esc_html_e( 'Ver todo el catálogo →', 'astra-lumia-child' ); ?></a>
			</div>
		</div>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Comprueba si la vista actual pertenece a una categoría principal o alguna de sus hijas.
 *
 * @param array<string, mixed> $cat Nodo de categoría.
 */
function astra_lumia_is_current_nav_category( array $cat ): bool {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
		return false;
	}
	$queried = get_queried_object();
	if ( ! ( $queried instanceof WP_Term ) ) {
		return false;
	}
	if ( (int) $queried->term_id === (int) $cat['id'] ) {
		return true;
	}
	foreach ( $cat['children'] ?? array() as $child ) {
		if ( (int) $queried->term_id === (int) $child['id'] ) {
			return true;
		}
	}
	return false;
}

/**
 * Renderiza el navbar en el orden exacto:
 * Celulares | Computación | Tablets | Shop | Cart | My account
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

	$is_shop    = function_exists( 'is_shop' ) && is_shop();
	$is_cart    = function_exists( 'is_cart' ) && is_cart();
	$is_account = function_exists( 'is_account_page' ) && is_account_page();

	$nav_categories = astra_lumia_get_navbar_categories();
	$id_attr        = '' !== $menu_id ? ' id="' . esc_attr( $menu_id ) . '"' : '';

	ob_start();
	?>
	<ul<?php echo $id_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr( trim( $menu_class . ' lumia-nav-menu' ) ); ?>">
		<?php foreach ( $nav_categories as $cat ) : ?>
			<?php
			$has_children = ! empty( $cat['children'] );
			$is_current   = astra_lumia_is_current_nav_category( $cat );
			$panel_id     = 'lumia-mega-' . sanitize_html_class( (string) $cat['slug'] ) . '-' . $instance_counter;
			?>
			<li class="menu-item lumia-nav-item<?php echo $has_children ? ' lumia-has-mega' : ''; ?><?php echo $is_current ? ' current-menu-item' : ''; ?>">
				<div class="lumia-nav-cat-wrap">
					<a class="menu-link lumia-cat-link" href="<?php echo esc_url( (string) $cat['url'] ); ?>">
						<?php echo esc_html( (string) $cat['name'] ); ?>
					</a>
					<?php if ( $has_children ) : ?>
						<button
							type="button"
							class="lumia-mega-toggle"
							aria-expanded="false"
							aria-controls="<?php echo esc_attr( $panel_id ); ?>"
							aria-haspopup="true"
							aria-label="<?php echo esc_attr( sprintf( __( 'Desplegar subcategorías de %s', 'astra-lumia-child' ), (string) $cat['name'] ) ); ?>"
						>
							<svg viewBox="0 0 16 16" width="13" height="13" aria-hidden="true" focusable="false">
								<path fill="currentColor" d="M3.2 5.7a.75.75 0 0 1 1.06 0L8 9.44l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L3.2 6.76a.75.75 0 0 1 0-1.06z"/>
							</svg>
						</button>
					<?php endif; ?>
				</div>
				<?php
				if ( $has_children ) {
					echo astra_lumia_render_category_dropdown_panel( $cat, $panel_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</li>
		<?php endforeach; ?>

		<li class="menu-item lumia-nav-item<?php echo $is_shop ? ' current-menu-item' : ''; ?>">
			<a class="menu-link" href="<?php echo esc_url( $shop_url ); ?>">
				<?php esc_html_e( 'Shop', 'astra-lumia-child' ); ?>
			</a>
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
 * Intercepta el menú principal y móvil de Astra (sin duplicar menús).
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
 * Intercepta el fallback `wp_page_menu` de Astra cuando no hay menú asignado.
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
