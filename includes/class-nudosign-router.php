<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Public routing for NudoSign Core (Free) with extension hooks for Pro add-on.
 */
class NudoSign_Router {

	public static function init() {
		self::register_rewrite_rules();
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_request' ), 1 );
	}

	public static function register_rewrite_rules() {
		add_rewrite_rule(
			'^(?:proposta|orcamento|contrato)/([a-zA-Z0-9_-]+)/?$',
			'index.php?nudosign_proposal=$matches[1]',
			'top'
		);
		do_action( 'nudosign_register_rewrite_rules' );
	}

	public static function register_query_vars( $vars ) {
		$vars[] = 'nudosign_proposal';
		return (array) apply_filters( 'nudosign_query_vars', $vars );
	}

	public static function handle_request() {
		// Allows Pro add-on to handle custom routes (e.g. /verificar-proposta/ and /demo-propostas/).
		do_action( 'nudosign_before_handle_request' );

		$token = get_query_var( 'nudosign_proposal' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public proposal token query parameter.
		if ( empty( $token ) && isset( $_GET['nudosign_proposal'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public proposal token query parameter.
			$token = sanitize_text_field( wp_unslash( $_GET['nudosign_proposal'] ) );
		}

		if ( empty( $token ) ) {
			return;
		}

		$proposal = NudoSign_DB::get_proposal_by_token( $token );
		if ( ! $proposal ) {
			status_header( 404 );
			nocache_headers();
			wp_die(
				'<h1>' . esc_html__( 'Proposta não encontrada', 'nudosign' ) . '</h1><p>' . esc_html__( 'O link informado pode estar incorreto ou a proposta foi removida.', 'nudosign' ) . '</p>',
				esc_html__( 'Proposta não encontrada', 'nudosign' ),
				array( 'response' => 404 )
			);
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'X-LiteSpeed-Cache-Control: no-cache', true );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview flag.
		$is_preview = isset( $_GET['preview'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['preview'] ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only print flag.
		$is_print   = isset( $_GET['print'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['print'] ) );
		$settings   = NudoSign::get_settings();
		$meta       = NudoSign_DB::get_proposal_meta( $proposal );

		// Hook for Pro PIN Gate protection.
		do_action( 'nudosign_public_access_gate', $proposal, $meta, $settings, $is_preview );

		if (
			! empty( $proposal->valid_until ) &&
			in_array( $proposal->status, array( 'sent', 'viewed', 'revision', 'partially_signed' ), true )
		) {
			$today = current_time( 'Y-m-d' );
			if ( $today > $proposal->valid_until ) {
				global $wpdb;
				$wpdb->update(
					NudoSign_DB::table_proposals(),
					array(
						'status'     => 'expired',
						'updated_at' => current_time( 'mysql' ),
					),
					array( 'id' => (int) $proposal->id )
				);
				$proposal->status = 'expired';
			}
		}

		if ( ! $is_preview && ! $is_print && ! NudoSign::can_use() ) {
			self::track_view( $proposal );
		}

		$items = json_decode( (string) $proposal->items_json, true );
		if ( ! is_array( $items ) ) {
			$items = array();
		}
		$events = NudoSign_DB::get_events( $proposal->id );

		if ( $is_print ) {
			$tpl = apply_filters( 'nudosign_pdf_template_path', NUDOSIGN_DIR . 'templates/pdf-proposal.php', $proposal );
			include $tpl;
			exit;
		}

		$tpl = apply_filters( 'nudosign_single_template_path', NUDOSIGN_DIR . 'templates/single-proposal.php', $proposal );
		include $tpl;
		exit;
	}

	private static function track_view( &$proposal ) {
		global $wpdb;
		$now        = current_time( 'mysql' );
		$first_view = empty( $proposal->first_viewed_at );

		$update = array(
			'views_count'    => (int) $proposal->views_count + 1,
			'last_viewed_at' => $now,
		);

		if ( $first_view ) {
			$update['first_viewed_at'] = $now;
		}
		if ( 'sent' === $proposal->status ) {
			$update['status'] = 'viewed';
			$proposal->status = 'viewed';
		}

		$wpdb->update(
			NudoSign_DB::table_proposals(),
			$update,
			array( 'id' => (int) $proposal->id )
		);

		$proposal->views_count = (int) $proposal->views_count + 1;
		NudoSign_DB::log_event( $proposal->id, 'viewed', 'Proposta visualizada pelo cliente (acesso #' . $proposal->views_count . ').' );

		if ( $first_view ) {
			$settings = NudoSign::get_settings();
			if ( '1' === (string) $settings['notify_on_view'] ) {
				NudoSign_Mailer::notify_admin_viewed( $proposal );
			}
		}
	}
}
