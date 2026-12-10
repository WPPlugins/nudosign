<?php
/**
 * Plugin Name: NudoSign — Commercial Proposals & Digital Signature
 * Plugin URI:  https://nudoagency.online/nudosign/
 * Description: Create, send, track, and collect legally auditable digital signatures for commercial proposals directly inside WordPress.
 * Version:     1.0.3
 * Author:      Nudo Agency
 * Author URI:  https://nudoagency.online/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: nudosign
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NUDOSIGN_VERSION', '1.0.3' );
define( 'NUDOSIGN_FILE', __FILE__ );
define( 'NUDOSIGN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NUDOSIGN_URL', plugin_dir_url( __FILE__ ) );

require_once NUDOSIGN_DIR . 'includes/class-nudosign-db.php';
require_once NUDOSIGN_DIR . 'includes/class-nudosign-router.php';
require_once NUDOSIGN_DIR . 'includes/class-nudosign-mailer.php';
require_once NUDOSIGN_DIR . 'includes/class-nudosign-admin.php';
require_once NUDOSIGN_DIR . 'includes/class-nudosign-ajax.php';

/**
 * Main NudoSign Core class.
 */
final class NudoSign {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ) );
	}

	public function on_plugins_loaded() {
		$installed_ver = get_option( 'nudosign_db_version' );
		if ( NUDOSIGN_VERSION !== $installed_ver ) {
			NudoSign_DB::install();
		}

		do_action( 'nudosign_loaded' );
	}

	public function init() {
		NudoSign_Router::init();
		NudoSign_Admin::init();
		NudoSign_Ajax::init();
		do_action( 'nudosign_init' );
	}

	public static function is_manager() {
		return (bool) apply_filters( 'nudosign_can_manage', current_user_can( 'manage_options' ) );
	}

	public static function can_use() {
		return (bool) apply_filters( 'nudosign_can_use', current_user_can( 'manage_options' ) );
	}

	public static function menu_capability() {
		return (string) apply_filters( 'nudosign_menu_capability', 'manage_options' );
	}

	public static function settings_capability() {
		return (string) apply_filters( 'nudosign_settings_capability', 'manage_options' );
	}

	public static function get_settings() {
		$defaults = array(
			'company_name'      => get_bloginfo( 'name' ),
			'company_document'  => '',
			'company_email'     => get_option( 'admin_email' ),
			'company_phone'     => '',
			'company_address'   => '',
			'company_website'   => home_url(),
			'logo_url'          => '',
			'primary_color'     => '#0F172A',
			'accent_color'      => '#2563EB',
			'currency_symbol'   => 'R$',
			'default_validity'  => 15,
			'default_terms'     => "1. Esta proposta comercial tem validade conforme a data informada acima.\n2. Os prazos de execução passam a contar após a aprovação formal e confirmação do pagamento inicial.\n3. Ao assinar eletronicamente este documento, as partes reconhecem a validade jurídica desta contratação nos termos da Medida Provisória nº 2.200-2/2001 e da Lei nº 14.063/2020.",
			'whatsapp_template' => "Olá {cliente}! Segue o link da sua proposta comercial \"{titulo}\" para avaliação e assinatura digital:\n\n{link}",
			'email_subject'     => 'Proposta Comercial: {titulo} — {empresa}',
			'notify_on_view'    => '1',
			'notify_on_sign'    => '1',
		);

		$defaults = apply_filters( 'nudosign_settings_defaults', $defaults );
		$saved    = get_option( 'nudosign_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	public static function format_money( $amount, $symbol = null ) {
		if ( null === $symbol ) {
			$settings = self::get_settings();
			$symbol   = $settings['currency_symbol'];
		}
		return trim( $symbol ) . ' ' . number_format( (float) $amount, 2, ',', '.' );
	}

	public static function get_status_meta( $status ) {
		$map = array(
			'draft'            => array( 'label' => __( 'Rascunho', 'nudosign' ), 'class' => 'ns-badge-draft' ),
			'sent'             => array( 'label' => __( 'Enviada', 'nudosign' ), 'class' => 'ns-badge-sent' ),
			'viewed'           => array( 'label' => __( 'Visualizada', 'nudosign' ), 'class' => 'ns-badge-viewed' ),
			'partially_signed' => array( 'label' => __( 'Parc. Assinada', 'nudosign' ), 'class' => 'ns-badge-partial' ),
			'signed'           => array( 'label' => __( 'Assinada', 'nudosign' ), 'class' => 'ns-badge-signed' ),
			'revision'         => array( 'label' => __( 'Ajuste Solicitado', 'nudosign' ), 'class' => 'ns-badge-revision' ),
			'declined'         => array( 'label' => __( 'Recusada', 'nudosign' ), 'class' => 'ns-badge-declined' ),
			'expired'          => array( 'label' => __( 'Expirada', 'nudosign' ), 'class' => 'ns-badge-expired' ),
		);

		$map = apply_filters( 'nudosign_status_map', $map );
		return isset( $map[ $status ] ) ? $map[ $status ] : $map['draft'];
	}

	public static function get_proposal_url( $token ) {
		$slug                = (string) apply_filters( 'nudosign_public_url_slug', 'proposta' );
		$permalink_structure = get_option( 'permalink_structure' );
		if ( ! empty( $permalink_structure ) ) {
			return home_url( '/' . sanitize_title( $slug ) . '/' . rawurlencode( $token ) . '/' );
		}
		return add_query_arg( 'nudosign_proposal', rawurlencode( $token ), home_url( '/' ) );
	}

	public static function render_text( $text, $proposal, $settings = null ) {
		if ( null === $settings ) {
			$settings = self::get_settings();
		}
		return (string) apply_filters( 'nudosign_render_text', (string) $text, $proposal, $settings );
	}

	/**
	 * Recursively sanitizes input arrays before passing to storage or extension hooks.
	 *
	 * @param mixed $value Raw input value.
	 * @return mixed Sanitized value.
	 */
	public static function sanitize_recursive( $value ) {
		if ( is_array( $value ) ) {
			$clean = array();
			foreach ( $value as $k => $v ) {
				$clean_key           = is_string( $k ) ? sanitize_key( $k ) : (int) $k;
				$clean[ $clean_key ] = self::sanitize_recursive( $v );
			}
			return $clean;
		}
		if ( is_scalar( $value ) ) {
			return sanitize_textarea_field( (string) $value );
		}
		return '';
	}
}

register_activation_hook( __FILE__, array( 'NudoSign_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'NudoSign_DB', 'deactivate' ) );

NudoSign::instance();
