<?php
/**
 * Plugin Name: Lumia Chat (Asistente IA WooCommerce)
 * Description: Asistente conversacional de Project Lumia impulsado por Gemini, integrado mediante proxy REST interno seguro hacia FastAPI.
 * Version: 1.0.0
 * Author: Project Lumia
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Text Domain: lumia-chat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LUMIA_CHAT_VERSION', '1.0.0' );
define( 'LUMIA_CHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LUMIA_CHAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

final class Lumia_Chat_Plugin {

	const OPTION_ENABLED          = 'lumia_chat_enabled';
	const OPTION_HIDE_ON_CHECKOUT = 'lumia_chat_hide_on_checkout';
	const OPTION_WELCOME_MESSAGE  = 'lumia_chat_welcome_message';
	const OPTION_RATE_LIMIT       = 'lumia_chat_rate_limit_per_min';

	const DEFAULT_WELCOME = '¡Hola! Soy Lumia, tu asistente tecnológico. Pregúntame por productos, precios, ofertas o stock disponible.';

	private static ?Lumia_Chat_Plugin $instance = null;

	public static function instance(): Lumia_Chat_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_floating_widget' ) );
		add_shortcode( 'lumia_chat', array( $this, 'render_shortcode' ) );
	}

	/**
	 * Obtiene la URL interna de FastAPI desde variable de entorno o constante PHP.
	 */
	public function get_internal_api_url(): string {
		$env = getenv( 'LUMIA_API_INTERNAL_URL' );
		if ( is_string( $env ) && '' !== trim( $env ) ) {
			return untrailingslashit( trim( $env ) );
		}
		if ( defined( 'LUMIA_API_INTERNAL_URL' ) && is_string( LUMIA_API_INTERNAL_URL ) && '' !== trim( LUMIA_API_INTERNAL_URL ) ) {
			return untrailingslashit( trim( LUMIA_API_INTERNAL_URL ) );
		}
		return 'http://lumia-api:8000';
	}

	/**
	 * Obtiene el secreto compartido interno (nunca se expone a JS ni al HTML).
	 */
	private function get_internal_secret(): string {
		$env = getenv( 'LUMIA_INTERNAL_SECRET' );
		if ( is_string( $env ) && '' !== trim( $env ) ) {
			return trim( $env );
		}
		if ( defined( 'LUMIA_INTERNAL_SECRET' ) && is_string( LUMIA_INTERNAL_SECRET ) && '' !== trim( LUMIA_INTERNAL_SECRET ) ) {
			return trim( LUMIA_INTERNAL_SECRET );
		}
		return '';
	}

	public function is_chat_enabled(): bool {
		return (bool) get_option( self::OPTION_ENABLED, '1' );
	}

	public function should_hide_on_checkout(): bool {
		return (bool) get_option( self::OPTION_HIDE_ON_CHECKOUT, '1' );
	}

	public function get_welcome_message(): string {
		$msg = get_option( self::OPTION_WELCOME_MESSAGE, self::DEFAULT_WELCOME );
		return is_string( $msg ) && '' !== trim( $msg ) ? $msg : self::DEFAULT_WELCOME;
	}

	public function get_rate_limit_per_min(): int {
		$limit = (int) get_option( self::OPTION_RATE_LIMIT, 15 );
		return max( 5, min( $limit, 60 ) );
	}

	public function register_admin_menu(): void {
		add_options_page(
			'Lumia Chat',
			'Lumia Chat',
			'manage_options',
			'lumia-chat',
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings(): void {
		register_setting(
			'lumia_chat_settings',
			self::OPTION_ENABLED,
			array(
				'type'              => 'string',
				'sanitize_callback' => static fn( $v ) => ! empty( $v ) ? '1' : '0',
				'default'           => '1',
			)
		);
		register_setting(
			'lumia_chat_settings',
			self::OPTION_HIDE_ON_CHECKOUT,
			array(
				'type'              => 'string',
				'sanitize_callback' => static fn( $v ) => ! empty( $v ) ? '1' : '0',
				'default'           => '1',
			)
		);
		register_setting(
			'lumia_chat_settings',
			self::OPTION_WELCOME_MESSAGE,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_textarea_field',
				'default'           => self::DEFAULT_WELCOME,
			)
		);
		register_setting(
			'lumia_chat_settings',
			self::OPTION_RATE_LIMIT,
			array(
				'type'              => 'integer',
				'sanitize_callback' => static fn( $v ) => max( 5, min( (int) $v, 60 ) ),
				'default'           => 15,
			)
		);
	}

	public function render_settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$api_url    = $this->get_internal_api_url();
		$has_secret = '' !== $this->get_internal_secret();
		?>
		<div class="wrap">
			<h1>Lumia Chat — Configuración</h1>
			<p>Asistente virtual de Project Lumia conectado a WooCommerce y Gemini mediante el proxy REST interno <code>/wp-json/lumia/v1/chat</code>.</p>

			<div class="notice notice-info inline">
				<p>
					<strong>Estado de variables de entorno del servidor:</strong><br>
					<code>LUMIA_API_INTERNAL_URL</code>: <code><?php echo esc_html( $api_url ); ?></code><br>
					<code>LUMIA_INTERNAL_SECRET</code>: <?php echo $has_secret ? '<span style="color:#0a7d32;font-weight:600;">Configurado</span>' : '<span style="color:#b32d2e;font-weight:600;">No configurado (el chat rechazará solicitudes hasta configurarlo)</span>'; ?>
				</p>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'lumia_chat_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">Activar Lumia Chat</th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_ENABLED ); ?>" value="1" <?php checked( $this->is_chat_enabled() ); ?> />
								Mostrar el asistente Lumia en la tienda (widget flotante y shortcode <code>[lumia_chat]</code>)
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">Ocultar en Checkout</th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION_HIDE_ON_CHECKOUT ); ?>" value="1" <?php checked( $this->should_hide_on_checkout() ); ?> />
								Ocultar el botón flotante en la página de finalizar compra (recomendado para no distraer ni interferir con Mercado Pago)
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lumia_chat_welcome_message">Mensaje inicial de bienvenida</label></th>
						<td>
							<textarea id="lumia_chat_welcome_message" name="<?php echo esc_attr( self::OPTION_WELCOME_MESSAGE ); ?>" rows="3" class="large-text"><?php echo esc_textarea( $this->get_welcome_message() ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lumia_chat_rate_limit_per_min">Límite de mensajes por minuto (por visitante)</label></th>
						<td>
							<input id="lumia_chat_rate_limit_per_min" type="number" min="5" max="60" name="<?php echo esc_attr( self::OPTION_RATE_LIMIT ); ?>" value="<?php echo esc_attr( (string) $this->get_rate_limit_per_min() ); ?>" />
						</td>
					</tr>
				</table>
				<?php submit_button( 'Guardar cambios' ); ?>
			</form>
		</div>
		<?php
	}

	public function register_assets(): void {
		wp_register_style(
			'lumia-chat-style',
			LUMIA_CHAT_PLUGIN_URL . 'assets/lumia-chat.css',
			array(),
			LUMIA_CHAT_VERSION
		);
		wp_register_script(
			'lumia-chat-script',
			LUMIA_CHAT_PLUGIN_URL . 'assets/lumia-chat.js',
			array(),
			LUMIA_CHAT_VERSION,
			true
		);
	}

	private function enqueue_frontend_assets(): void {
		static $enqueued = false;
		if ( $enqueued ) {
			return;
		}
		$enqueued = true;

		wp_enqueue_style( 'lumia-chat-style' );
		wp_enqueue_script( 'lumia-chat-script' );

		wp_localize_script(
			'lumia-chat-script',
			'LumiaChatConfig',
			array(
				'endpoint'       => esc_url_raw( rest_url( 'lumia/v1/chat' ) ),
				'nonce'          => wp_create_nonce( 'wp_rest' ),
				'welcomeMessage' => $this->get_welcome_message(),
				'isLoggedIn'     => is_user_logged_in(),
				'storeName'      => get_bloginfo( 'name' ),
			)
		);
	}

	public function render_floating_widget(): void {
		if ( is_admin() || ! $this->is_chat_enabled() ) {
			return;
		}
		if ( $this->should_hide_on_checkout() && function_exists( 'is_checkout' ) && is_checkout() ) {
			return;
		}

		$this->enqueue_frontend_assets();
		?>
		<div class="lumia-chat-floating" data-lumia-widget="floating">
			<button
				type="button"
				class="lumia-chat-fab"
				aria-label="Abrir asistente virtual Lumia"
				aria-expanded="false"
				aria-controls="lumia-floating-panel"
			>
				<span class="lumia-chat-fab-icon" aria-hidden="true">💬</span>
				<span class="lumia-chat-fab-label">Lumia</span>
			</button>

			<section
				id="lumia-floating-panel"
				class="lumia-chat-panel"
				role="dialog"
				aria-modal="false"
				aria-label="Asistente virtual Lumia"
				hidden
			>
				<?php echo $this->get_chat_inner_markup( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</section>
		</div>
		<?php
	}

	public function render_shortcode( $atts = array() ): string {
		if ( ! $this->is_chat_enabled() ) {
			return '<div class="lumia-chat-disabled" role="status">El asistente virtual Lumia no está disponible en este momento.</div>';
		}

		$atts = shortcode_atts(
			array(
				'title' => 'Asistente Lumia',
			),
			$atts,
			'lumia_chat'
		);

		$this->enqueue_frontend_assets();

		ob_start();
		?>
		<section class="lumia-chat-inline" data-lumia-widget="inline" aria-label="<?php echo esc_attr( $atts['title'] ); ?>">
			<?php echo $this->get_chat_inner_markup( false, sanitize_text_field( $atts['title'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	private function get_chat_inner_markup( bool $closable, string $title = 'Asistente Lumia' ): string {
		ob_start();
		?>
		<header class="lumia-chat-header">
			<div class="lumia-chat-header-info">
				<span class="lumia-chat-avatar" aria-hidden="true">L</span>
				<div>
					<h2 class="lumia-chat-title"><?php echo esc_html( $title ); ?></h2>
					<p class="lumia-chat-subtitle">Consulta catálogo, precios y stock en tiempo real</p>
				</div>
			</div>
			<?php if ( $closable ) : ?>
				<button type="button" class="lumia-chat-close" aria-label="Cerrar chat">&times;</button>
			<?php endif; ?>
		</header>

		<div class="lumia-chat-messages" role="log" aria-live="polite" aria-relevant="additions"></div>

		<form class="lumia-chat-form" novalidate>
			<label class="lumia-sr-only" for="lumia-input-<?php echo $closable ? 'float' : 'inline'; ?>">Escribe tu consulta</label>
			<input
				id="lumia-input-<?php echo $closable ? 'float' : 'inline'; ?>"
				class="lumia-chat-input"
				type="text"
				maxlength="1000"
				autocomplete="off"
				placeholder="Ej: ¿Tienen laptops ASUS o iPhone 16?"
				required
			/>
			<button type="submit" class="lumia-chat-send" aria-label="Enviar mensaje">Enviar</button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	public function register_rest_routes(): void {
		register_rest_route(
			'lumia/v1',
			'/chat',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'handle_chat_request' ),
				'permission_callback' => array( $this, 'check_chat_permissions' ),
				'args'                => array(
					'session_id' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => static function ( $value ) {
							return is_string( $value ) && (bool) preg_match( '/^[a-zA-Z0-9_-]{4,128}$/', $value );
						},
					),
					'message'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_textarea_field',
						'validate_callback' => static function ( $value ) {
							if ( ! is_string( $value ) ) {
								return false;
							}
							$trimmed = trim( $value );
							$len     = function_exists( 'mb_strlen' ) ? mb_strlen( $trimmed ) : strlen( $trimmed );
							return $len >= 1 && $len <= 1000;
						},
					),
				),
			)
		);
	}

	/**
	 * Validación multicapa del endpoint público:
	 * no depende únicamente del nonce de WordPress (también valida origen, tipo de contenido y honeypot).
	 */
	public function check_chat_permissions( WP_REST_Request $request ) {
		if ( ! $this->is_chat_enabled() ) {
			return new WP_Error(
				'lumia_disabled',
				'El asistente virtual Lumia está desactivado actualmente.',
				array( 'status' => 503 )
			);
		}

		// 1. Verificar tipo de contenido JSON
		$content_type = (string) $request->get_header( 'content-type' );
		if ( false === stripos( $content_type, 'application/json' ) ) {
			return new WP_Error(
				'lumia_invalid_content_type',
				'Formato de solicitud no permitido.',
				array( 'status' => 415 )
			);
		}

		// 2. Verificar Origin / Referer del mismo sitio (bloquea abuso cross-site)
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$origin    = (string) $request->get_header( 'origin' );
		$referer   = (string) $request->get_header( 'referer' );
		if ( '' !== $origin ) {
			$origin_host = wp_parse_url( $origin, PHP_URL_HOST );
			if ( ! $origin_host || strtolower( $origin_host ) !== strtolower( (string) $site_host ) ) {
				return new WP_Error(
					'lumia_forbidden_origin',
					'Origen de solicitud no autorizado.',
					array( 'status' => 403 )
				);
			}
		} elseif ( '' !== $referer ) {
			$ref_host = wp_parse_url( $referer, PHP_URL_HOST );
			if ( ! $ref_host || strtolower( $ref_host ) !== strtolower( (string) $site_host ) ) {
				return new WP_Error(
					'lumia_forbidden_referer',
					'Referencia de solicitud no autorizada.',
					array( 'status' => 403 )
				);
			}
		}

		// 3. Control anti-bot (honeypot): si un bot rellena el campo oculto "website", rechazar
		$honeypot = $request->get_param( 'website' );
		if ( is_string( $honeypot ) && '' !== trim( $honeypot ) ) {
			return new WP_Error(
				'lumia_bot_detected',
				'Solicitud rechazada por control antiabuso.',
				array( 'status' => 400 )
			);
		}

		// 4. Nonce REST como capa adicional (no única)
		$nonce = $request->get_header( 'X-WP-Nonce' );
		if ( empty( $nonce ) || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new WP_Error(
				'lumia_invalid_nonce',
				'Sesión de página expirada o no autorizada. Recarga la página e intenta nuevamente.',
				array( 'status' => 403 )
			);
		}

		return true;
	}

	private function get_client_ip(): string {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return '' !== $remote ? $remote : 'unknown';
	}

	private function check_rate_limit( string $session_id ): bool {
		$limit = $this->get_rate_limit_per_min();
		$ip    = $this->get_client_ip();

		// Límite global por IP (evita evasión rotando session_id)
		$ip_key   = 'lumia_rl_ip_' . md5( $ip );
		$ip_count = (int) get_transient( $ip_key );
		if ( $ip_count >= ( $limit * 2 ) ) {
			return false;
		}

		// Límite por sesión + IP
		$sess_key   = 'lumia_rl_s_' . md5( $ip . '|' . $session_id );
		$sess_count = (int) get_transient( $sess_key );
		if ( $sess_count >= $limit ) {
			return false;
		}

		set_transient( $ip_key, $ip_count + 1, MINUTE_IN_SECONDS );
		set_transient( $sess_key, $sess_count + 1, MINUTE_IN_SECONDS );
		return true;
	}

	public function handle_chat_request( WP_REST_Request $request ) {
		$session_id = (string) $request->get_param( 'session_id' );
		$message    = trim( (string) $request->get_param( 'message' ) );

		if ( ! $this->check_rate_limit( $session_id ) ) {
			return new WP_Error(
				'lumia_rate_limited',
				'Has enviado demasiados mensajes en poco tiempo. Espera un minuto antes de continuar.',
				array( 'status' => 429 )
			);
		}

		$secret = $this->get_internal_secret();
		if ( '' === $secret ) {
			return new WP_Error(
				'lumia_not_configured',
				'El asistente Lumia no está configurado en el servidor todavía.',
				array( 'status' => 503 )
			);
		}

		$payload = array(
			'session_id' => $session_id,
			'message'    => $message,
		);

		$endpoint = $this->get_internal_api_url() . '/chat';
		$response = wp_remote_post(
			$endpoint,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type'   => 'application/json',
					'Accept'         => 'application/json',
					'X-Lumia-Secret' => $secret,
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'lumia_upstream_error',
				'No se pudo conectar con el asistente Lumia. Intenta nuevamente en unos segundos.',
				array( 'status' => 502 )
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$raw_body    = wp_remote_retrieve_body( $response );
		$decoded     = json_decode( $raw_body, true );

		if ( 429 === $status_code ) {
			return new WP_Error(
				'lumia_rate_limited',
				'Hay muchas consultas en curso. Espera un momento e intenta nuevamente.',
				array( 'status' => 429 )
			);
		}

		if ( $status_code < 200 || $status_code >= 300 || ! is_array( $decoded ) || ! isset( $decoded['reply'] ) ) {
			return new WP_Error(
				'lumia_bad_response',
				'El asistente no pudo responder en este momento. Intenta nuevamente más tarde.',
				array( 'status' => 502 )
			);
		}

		$products = array();
		if ( isset( $decoded['products'] ) && is_array( $decoded['products'] ) ) {
			foreach ( array_slice( $decoded['products'], 0, 6 ) as $p ) {
				if ( ! is_array( $p ) || empty( $p['nombre'] ) ) {
					continue;
				}
				$products[] = array(
					'id'                 => isset( $p['id'] ) ? (int) $p['id'] : 0,
					'nombre'             => sanitize_text_field( (string) $p['nombre'] ),
					'precio_pen'         => isset( $p['precio_pen'] ) ? sanitize_text_field( (string) $p['precio_pen'] ) : '',
					'precio_regular_pen' => isset( $p['precio_regular_pen'] ) ? sanitize_text_field( (string) $p['precio_regular_pen'] ) : '',
					'precio_oferta_pen'  => isset( $p['precio_oferta_pen'] ) ? sanitize_text_field( (string) $p['precio_oferta_pen'] ) : '',
					'en_oferta'          => ! empty( $p['en_oferta'] ),
					'en_stock'           => ! empty( $p['en_stock'] ),
					'stock'              => isset( $p['stock'] ) && is_numeric( $p['stock'] ) ? (int) $p['stock'] : null,
					'url'                => isset( $p['url'] ) ? esc_url_raw( (string) $p['url'] ) : '',
				);
			}
		}

		return rest_ensure_response(
			array(
				'reply'    => sanitize_textarea_field( (string) $decoded['reply'] ),
				'products' => $products,
			)
		);
	}
}

Lumia_Chat_Plugin::instance();
