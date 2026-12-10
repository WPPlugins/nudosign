<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX endpoints for NudoSign Core (Free) with extension hooks for Pro add-on.
 */
class NudoSign_Ajax {

	public static function init() {
		add_action( 'wp_ajax_nudosign_get_template', array( __CLASS__, 'admin_get_template' ) );
		add_action( 'wp_ajax_nudosign_test_email', array( __CLASS__, 'admin_test_email' ) );

		add_action( 'wp_ajax_nudosign_sign', array( __CLASS__, 'public_sign_proposal' ) );
		add_action( 'wp_ajax_nopriv_nudosign_sign', array( __CLASS__, 'public_sign_proposal' ) );

		add_action( 'wp_ajax_nudosign_feedback', array( __CLASS__, 'public_feedback_proposal' ) );
		add_action( 'wp_ajax_nopriv_nudosign_feedback', array( __CLASS__, 'public_feedback_proposal' ) );
	}

	public static function admin_get_template() {
		check_ajax_referer( 'nudosign_admin_nonce', 'nonce' );
		if ( ! NudoSign::can_use() ) {
			wp_send_json_error( array( 'message' => __( 'Permissão negada.', 'nudosign' ) ), 403 );
		}
		$tpl_id = isset( $_POST['template_id'] ) ? (int) $_POST['template_id'] : 0;
		$tpl    = NudoSign_DB::get_template( $tpl_id );
		if ( ! $tpl ) {
			wp_send_json_error( array( 'message' => __( 'Template não encontrado.', 'nudosign' ) ) );
		}
		$items = json_decode( (string) $tpl->items_json, true );
		wp_send_json_success(
			array(
				'intro_text'    => $tpl->intro_text,
				'scope_text'    => $tpl->scope_text,
				'items'         => is_array( $items ) ? $items : array(),
				'payment_terms' => $tpl->payment_terms,
				'delivery_time' => $tpl->delivery_time,
				'terms_text'    => $tpl->terms_text,
			)
		);
	}

	public static function admin_test_email() {
		check_ajax_referer( 'nudosign_admin_nonce', 'nonce' );
		if ( ! NudoSign::is_manager() ) {
			wp_send_json_error( array( 'message' => __( 'Permissão negada.', 'nudosign' ) ), 403 );
		}
		$to  = isset( $_POST['test_email'] ) ? sanitize_email( wp_unslash( $_POST['test_email'] ) ) : '';
		$res = NudoSign_Mailer::send_test_email( $to );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ) );
		}
		wp_send_json_success(
			array(
				'message' => sprintf(
					/* translators: %s: recipient email address */
					__( 'E-mail de teste enviado com sucesso para %s!', 'nudosign' ),
					$to
				),
			)
		);
	}

	public static function public_sign_proposal() {
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( empty( $token ) || ! check_ajax_referer( 'nudosign_public_' . $token, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Sessão expirada. Atualize a página e tente novamente.', 'nudosign' ) ), 403 );
		}

		$proposal = NudoSign_DB::get_proposal_by_token( $token );
		if ( ! $proposal ) {
			wp_send_json_error( array( 'message' => __( 'Proposta não encontrada.', 'nudosign' ) ), 404 );
		}
		if ( 'signed' === $proposal->status ) {
			wp_send_json_error( array( 'message' => __( 'Esta proposta já foi assinada.', 'nudosign' ) ) );
		}
		if ( 'expired' === $proposal->status ) {
			wp_send_json_error( array( 'message' => __( 'Esta proposta expirou.', 'nudosign' ) ) );
		}

		$signer_name     = isset( $_POST['signer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['signer_name'] ) ) : '';
		$signer_document = isset( $_POST['signer_document'] ) ? sanitize_text_field( wp_unslash( $_POST['signer_document'] ) ) : '';
		$signer_email    = isset( $_POST['signer_email'] ) ? sanitize_email( wp_unslash( $_POST['signer_email'] ) ) : '';
		$signer_role     = isset( $_POST['signer_role'] ) ? sanitize_text_field( wp_unslash( $_POST['signer_role'] ) ) : '';
		$raw_sig_type   = isset( $_POST['signature_type'] ) ? sanitize_key( wp_unslash( $_POST['signature_type'] ) ) : 'draw';
		$signature_type = ( 'typed' === $raw_sig_type ) ? 'typed' : 'draw';
		$raw_sig_data   = isset( $_POST['signature_data'] ) ? sanitize_text_field( wp_unslash( $_POST['signature_data'] ) ) : '';
		$signature_data = ( 'draw' === $signature_type )
			? preg_replace( '#[^A-Za-z0-9+/=,:;]#', '', $raw_sig_data )
			: $raw_sig_data;
		$accepted_terms = isset( $_POST['accepted_terms'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['accepted_terms'] ) );

		if ( strlen( $signer_name ) < 3 ) {
			wp_send_json_error( array( 'message' => __( 'Informe seu nome completo.', 'nudosign' ) ) );
		}
		$digits = preg_replace( '/\D+/', '', $signer_document );
		if ( ! self::is_valid_cpf_or_cnpj( $digits ) ) {
			wp_send_json_error( array( 'message' => __( 'Informe um CPF ou CNPJ válido.', 'nudosign' ) ) );
		}
		if ( ! is_email( $signer_email ) ) {
			wp_send_json_error( array( 'message' => __( 'Informe um e-mail válido.', 'nudosign' ) ) );
		}
		if ( ! $accepted_terms ) {
			wp_send_json_error( array( 'message' => __( 'Você precisa concordar com os termos para concluir.', 'nudosign' ) ) );
		}

		if ( 'draw' === $signature_type ) {
			if ( 0 !== strpos( $signature_data, 'data:image/png;base64,' ) || strlen( $signature_data ) < 200 ) {
				wp_send_json_error( array( 'message' => __( 'Desenhe sua assinatura no quadro antes de confirmar.', 'nudosign' ) ) );
			}
			$clean_sig = preg_replace( '#[^A-Za-z0-9+/=,:;]#', '', $signature_data );
		} else {
			$clean_sig = sanitize_text_field( $signature_data );
			if ( strlen( $clean_sig ) < 2 ) {
				wp_send_json_error( array( 'message' => __( 'Digite sua assinatura antes de confirmar.', 'nudosign' ) ) );
			}
		}

		$sanitized_post                   = NudoSign::sanitize_recursive( wp_unslash( $_POST ) );
		$sanitized_post['signature_data'] = $clean_sig;

		// Hook for Pro validations (PIN check, 2FA/OTP verification, duplicate signer check, interactive upsell recalculation).
		$pro_check = apply_filters(
			'nudosign_before_sign_validate',
			array(
				'ok'              => true,
				'proposal'        => $proposal,
				'extra_fields'    => array(),
				'otp_verified'    => 0,
				'otp_verified_at' => null,
			),
			$proposal,
			$sanitized_post,
			$digits
		);

		if ( is_wp_error( $pro_check ) ) {
			wp_send_json_error( array( 'message' => $pro_check->get_error_message() ) );
		}

		$proposal     = $pro_check['proposal'];
		$extra_fields = is_array( $pro_check['extra_fields'] ) ? $pro_check['extra_fields'] : array();
		$otp_verified = ! empty( $pro_check['otp_verified'] ) ? 1 : 0;

		$signed_at     = current_time( 'mysql' );
		$signed_at_utc = gmdate( 'Y-m-d H:i:s' );
		$signer_ip     = NudoSign_DB::get_client_ip();
		$user_agent    = isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 250 ) : '';

		$document_hash  = ! empty( $proposal->document_hash ) ? $proposal->document_hash : NudoSign_DB::compute_document_hash( $proposal );
		$signature_hash = hash(
			'sha256',
			$document_hash . '|' . $signer_name . '|' . $digits . '|' . $signer_email . '|' . $signer_ip . '|' . $signed_at_utc . '|' . $otp_verified
		);

		$sign_context = array(
			'signer_name'       => $signer_name,
			'signer_document'   => $signer_document,
			'signer_email'      => $signer_email,
			'signer_role'       => $signer_role,
			'signer_ip'         => $signer_ip,
			'signer_user_agent' => $user_agent,
			'signature_type'    => $signature_type,
			'signature_data'    => $clean_sig,
			'document_hash'     => $document_hash,
			'signature_hash'    => $signature_hash,
			'signed_at'         => $signed_at,
			'signed_at_utc'     => $signed_at_utc,
			'otp_verified'      => $otp_verified,
			'otp_verified_at'   => $pro_check['otp_verified_at'] ?? null,
			'post'              => $sanitized_post,
		);

		// Allows Pro add-on to handle multi-signer recording and return status ('signed' or 'partially_signed').
		$sign_result = apply_filters(
			'nudosign_process_signature',
			array(
				'status'         => 'signed',
				'is_first'       => true,
				'is_complete'    => true,
				'message'        => __( 'Proposta assinada com sucesso! O comprovante foi enviado ao seu e-mail.', 'nudosign' ),
				'event_log'      => 'Proposta assinada digitalmente por ' . $signer_name . ' (' . $signer_document . ').',
			),
			$proposal,
			$sign_context
		);

		$update = array_merge(
			$extra_fields,
			array(
				'status'        => $sign_result['status'],
				'document_hash' => $document_hash,
				'updated_at'    => $signed_at,
			)
		);

		if ( ! empty( $sign_result['is_first'] ) ) {
			$update['signed_at']         = $signed_at;
			$update['signed_at_utc']     = $signed_at_utc;
			$update['signer_name']       = $signer_name;
			$update['signer_document']   = $signer_document;
			$update['signer_email']      = $signer_email;
			$update['signer_role']       = $signer_role;
			$update['signer_ip']         = $signer_ip;
			$update['signer_user_agent'] = $user_agent;
			$update['signature_type']    = $signature_type;
			$update['signature_data']    = $clean_sig;
			$update['signature_hash']    = $signature_hash;
		}

		global $wpdb;
		$wpdb->update( NudoSign_DB::table_proposals(), $update, array( 'id' => (int) $proposal->id ) );

		NudoSign_DB::log_event(
			$proposal->id,
			'signed',
			$sign_result['event_log'],
			array(
				'document_hash'  => $document_hash,
				'signature_hash' => $signature_hash,
			)
		);

		$fresh = NudoSign_DB::get_proposal( $proposal->id );
		if ( ! empty( $sign_result['is_complete'] ) ) {
			NudoSign_Mailer::send_signed_notifications( $fresh );
		}

		do_action( 'nudosign_after_signed', $fresh, $sign_context, $sign_result );

		wp_send_json_success(
			array(
				'message'        => $sign_result['message'],
				'document_hash'  => $document_hash,
				'signature_hash' => $signature_hash,
			)
		);
	}

	public static function public_feedback_proposal() {
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		if ( empty( $token ) || ! check_ajax_referer( 'nudosign_public_' . $token, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Sessão expirada. Atualize a página.', 'nudosign' ) ), 403 );
		}

		$proposal = NudoSign_DB::get_proposal_by_token( $token );
		if ( ! $proposal ) {
			wp_send_json_error( array( 'message' => __( 'Proposta não encontrada.', 'nudosign' ) ), 404 );
		}
		if ( in_array( $proposal->status, array( 'signed', 'partially_signed' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Esta proposta já possui assinaturas registradas.', 'nudosign' ) ) );
		}

		$action_type = ( isset( $_POST['feedback_type'] ) && 'declined' === $_POST['feedback_type'] ) ? 'declined' : 'revision';
		$message     = isset( $_POST['feedback_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['feedback_message'] ) ) : '';
		if ( strlen( trim( $message ) ) < 5 ) {
			wp_send_json_error( array( 'message' => __( 'Descreva o motivo ou os ajustes desejados.', 'nudosign' ) ) );
		}

		global $wpdb;
		$wpdb->update(
			NudoSign_DB::table_proposals(),
			array(
				'status'          => $action_type,
				'client_feedback' => $message,
				'updated_at'      => current_time( 'mysql' ),
			),
			array( 'id' => (int) $proposal->id )
		);

		$desc = ( 'declined' === $action_type ) ? 'Proposta recusada pelo cliente: ' . $message : 'Cliente solicitou ajustes: ' . $message;
		NudoSign_DB::log_event( $proposal->id, $action_type, $desc );
		NudoSign_Mailer::notify_admin_feedback( $proposal, $action_type, $message );

		wp_send_json_success(
			array(
				'message' => ( 'declined' === $action_type )
					? __( 'Sua resposta foi registrada. Obrigado pelo retorno!', 'nudosign' )
					: __( 'Solicitação de ajuste enviada! Nossa equipe entrará em contato em breve.', 'nudosign' ),
			)
		);
	}

	public static function is_valid_cpf_or_cnpj( $digits ) {
		if ( 11 === strlen( $digits ) ) {
			if ( preg_match( '/^(\d)\1{10}$/', $digits ) ) {
				return false;
			}
			for ( $t = 9; $t < 11; $t++ ) {
				$d = 0;
				for ( $c = 0; $c < $t; $c++ ) {
					$d += (int) $digits[ $c ] * ( ( $t + 1 ) - $c );
				}
				$d = ( ( 10 * $d ) % 11 ) % 10;
				if ( (int) $digits[ $c ] !== $d ) {
					return false;
				}
			}
			return true;
		}
		if ( 14 === strlen( $digits ) ) {
			if ( preg_match( '/^(\d)\1{13}$/', $digits ) ) {
				return false;
			}
			$w1  = array( 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2 );
			$w2  = array( 6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2 );
			$sum = 0;
			for ( $i = 0; $i < 12; $i++ ) {
				$sum += (int) $digits[ $i ] * $w1[ $i ];
			}
			$rem = $sum % 11;
			if ( (int) $digits[12] !== ( $rem < 2 ? 0 : 11 - $rem ) ) {
				return false;
			}
			$sum = 0;
			for ( $i = 0; $i < 13; $i++ ) {
				$sum += (int) $digits[ $i ] * $w2[ $i ];
			}
			$rem = $sum % 11;
			return (int) $digits[13] === ( $rem < 2 ? 0 : 11 - $rem );
		}
		return false;
	}
}
