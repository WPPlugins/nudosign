<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transactional HTML mailer for NudoSign Core (Free).
 */
class NudoSign_Mailer {

	public static function get_headers() {
		$settings = NudoSign::get_settings();
		$from     = ! empty( $settings['company_email'] ) ? $settings['company_email'] : get_option( 'admin_email' );
		$name     = ! empty( $settings['company_name'] ) ? $settings['company_name'] : get_bloginfo( 'name' );

		return array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . wp_specialchars_decode( $name, ENT_QUOTES ) . ' <' . sanitize_email( $from ) . '>',
			'Reply-To: ' . sanitize_email( $from ),
		);
	}

	public static function wrap_html( $title, $body_html ) {
		$settings = NudoSign::get_settings();
		$primary  = esc_attr( $settings['primary_color'] );
		$company  = esc_html( $settings['company_name'] );
		$logo     = ! empty( $settings['logo_url'] )
			? '<img src="' . esc_url( $settings['logo_url'] ) . '" alt="' . $company . '" style="max-height:42px;width:auto;display:block;margin:0 auto 12px;">'
			: '<div style="font-size:20px;font-weight:700;color:#ffffff;letter-spacing:-0.02em;">' . $company . '</div>';

		$branding = apply_filters( 'nudosign_show_branding', false )
			? '<div style="margin-top:8px;font-size:11px;color:#94a3b8;">Powered by NudoSign</div>'
			: '';

		return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"></head>'
			. '<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;">'
			. '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">'
			. '<tr><td align="center">'
			. '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(15,23,42,0.06);">'
			. '<tr><td style="background:' . $primary . ';padding:28px 32px;text-align:center;">'
			. $logo
			. '<div style="color:rgba(255,255,255,0.85);font-size:13px;margin-top:6px;">' . esc_html( $title ) . '</div>'
			. '</td></tr>'
			. '<tr><td style="padding:32px;font-size:15px;line-height:1.65;color:#334155;">'
			. $body_html
			. '</td></tr>'
			. '<tr><td style="background:#f8fafc;padding:20px 32px;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;color:#64748b;">'
			. $company
			. ( ! empty( $settings['company_document'] ) ? ' &middot; ' . esc_html( $settings['company_document'] ) : '' )
			. ( ! empty( $settings['company_phone'] ) ? '<br>' . esc_html( $settings['company_phone'] ) : '' )
			. $branding
			. '</td></tr>'
			. '</table></td></tr></table></body></html>';
	}

	public static function send_proposal_to_client( $proposal, $custom_message = '' ) {
		if ( empty( $proposal->client_email ) || ! is_email( $proposal->client_email ) ) {
			return new WP_Error( 'invalid_email', __( 'E-mail do cliente inválido ou não informado.', 'nudosign' ) );
		}

		$settings = NudoSign::get_settings();
		$accent   = esc_attr( $settings['accent_color'] );
		$url      = NudoSign::get_proposal_url( $proposal->token );

		$subject = str_replace(
			array( '{titulo}', '{empresa}', '{cliente}', '{codigo}' ),
			array( $proposal->title, $settings['company_name'], $proposal->client_name, $proposal->code ),
			$settings['email_subject']
		);

		$greeting = ! empty( $proposal->client_name ) ? 'Olá, <strong>' . esc_html( $proposal->client_name ) . '</strong>!' : 'Olá!';
		$extra    = ! empty( $custom_message ) ? '<p>' . nl2br( esc_html( $custom_message ) ) . '</p>' : '<p>Preparamos a sua proposta comercial para avaliação e assinatura digital diretamente online.</p>';
		$validity = ! empty( $proposal->valid_until ) ? date_i18n( 'd/m/Y', strtotime( $proposal->valid_until ) ) : 'Consulte na proposta';

		$body = '<p style="margin-top:0;">' . $greeting . '</p>'
			. $extra
			. '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:18px 20px;margin:22px 0;">'
			. '<div style="font-size:12px;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:6px;">Resumo da Proposta</div>'
			. '<div style="font-size:17px;font-weight:700;color:#0f172a;margin-bottom:8px;">' . esc_html( $proposal->title ) . '</div>'
			. '<div style="font-size:14px;color:#475569;">Código: <strong>' . esc_html( $proposal->code ) . '</strong> &nbsp;|&nbsp; Investimento: <strong>' . esc_html( NudoSign::format_money( $proposal->total ) ) . '</strong> &nbsp;|&nbsp; Validade: <strong>' . esc_html( $validity ) . '</strong></div>'
			. '</div>'
			. '<div style="text-align:center;margin:28px 0;">'
			. '<a href="' . esc_url( $url ) . '" style="display:inline-block;background:' . $accent . ';color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:14px 28px;border-radius:8px;">Visualizar e Assinar Proposta</a>'
			. '</div>'
			. '<p style="font-size:13px;color:#64748b;">Se o botão acima não funcionar, copie e cole este link no navegador:<br><a href="' . esc_url( $url ) . '" style="color:' . $accent . ';word-break:break-all;">' . esc_html( $url ) . '</a></p>';

		$sent = wp_mail( $proposal->client_email, $subject, self::wrap_html( 'Proposta Comercial ' . $proposal->code, $body ), self::get_headers() );
		return $sent ? true : new WP_Error( 'mail_failed', __( 'O WordPress não conseguiu enviar o e-mail. Verifique seu SMTP.', 'nudosign' ) );
	}

	public static function send_signed_notifications( $proposal ) {
		$settings   = NudoSign::get_settings();
		$accent     = esc_attr( $settings['accent_color'] );
		$url        = NudoSign::get_proposal_url( $proposal->token );
		$print_url  = add_query_arg( 'print', '1', $url );
		$extra_html = (string) apply_filters( 'nudosign_signed_mail_audit_extra', '', $proposal );
		$extra_btns = (string) apply_filters( 'nudosign_signed_mail_buttons_extra', '', $proposal );

		$audit_box = '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:18px 20px;margin:20px 0;">'
			. '<div style="font-size:13px;font-weight:700;color:#166534;margin-bottom:8px;">&#10003; Assinatura Eletrônica Registrada</div>'
			. '<div style="font-size:13px;color:#1e293b;line-height:1.7;">'
			. '<strong>Proposta:</strong> ' . esc_html( $proposal->code . ' — ' . $proposal->title ) . '<br>'
			. '<strong>Valor Aprovado:</strong> ' . esc_html( NudoSign::format_money( $proposal->total ) ) . '<br>'
			. ( $extra_html ?: '<strong>Signatário:</strong> ' . esc_html( $proposal->signer_name ) . ' (' . esc_html( $proposal->signer_document ) . ')<br><strong>Data/Hora:</strong> ' . esc_html( date_i18n( 'd/m/Y H:i:s', strtotime( $proposal->signed_at ) ) ) . ' &middot; <strong>IP:</strong> ' . esc_html( $proposal->signer_ip ) )
			. '<div style="margin-top:10px;"><strong>Hash SHA-256:</strong><br><code style="font-size:11px;word-break:break-all;">' . esc_html( $proposal->document_hash ) . '</code></div>'
			. '</div></div>';

		$buttons = '<div style="text-align:center;margin:24px 0;">'
			. '<a href="' . esc_url( $print_url ) . '" style="display:inline-block;background:' . $accent . ';color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:12px 22px;border-radius:8px;margin:4px;">Baixar / Imprimir PDF Assinado</a> '
			. $extra_btns
			. '</div>';

		$attachments = (array) apply_filters( 'nudosign_signed_mail_attachments', array(), $proposal );
		$recipients  = (array) apply_filters( 'nudosign_signed_mail_recipients', array(), $proposal );

		if ( empty( $recipients ) ) {
			$client_to = ! empty( $proposal->signer_email ) ? $proposal->signer_email : $proposal->client_email;
			if ( is_email( $client_to ) ) {
				$recipients[ strtolower( $client_to ) ] = $proposal->signer_name;
			}
		}

		foreach ( $recipients as $to_email => $to_name ) {
			$body_client = '<p style="margin-top:0;">Olá, <strong>' . esc_html( $to_name ) . '</strong>!</p>'
				. '<p>Confirmamos o recebimento da assinatura digital na proposta comercial <strong>' . esc_html( $proposal->title ) . '</strong>.</p>'
				. $audit_box . $buttons;

			wp_mail(
				$to_email,
				'Comprovante de Assinatura: ' . $proposal->title . ' (' . $proposal->code . ')',
				self::wrap_html( 'Comprovante de Assinatura Digital', $body_client ),
				self::get_headers(),
				$attachments
			);
		}

		if ( '1' === (string) $settings['notify_on_sign'] && is_email( $settings['company_email'] ) ) {
			$body_admin = '<p style="margin-top:0;">A proposta <strong>' . esc_html( $proposal->title ) . '</strong> acabou de ser aprovada e assinada digitalmente.</p>'
				. $audit_box . $buttons;

			wp_mail(
				$settings['company_email'],
				'[ASSINADA] Proposta ' . $proposal->code . ' — ' . $proposal->client_name,
				self::wrap_html( 'Nova Proposta Assinada!', $body_admin ),
				self::get_headers(),
				$attachments
			);
		}

		do_action( 'nudosign_after_signed_mail', $proposal, $attachments );
	}

	public static function notify_admin_viewed( $proposal ) {
		$settings = NudoSign::get_settings();
		if ( ! is_email( $settings['company_email'] ) ) {
			return;
		}
		$admin_url = admin_url( 'admin.php?page=nudosign-editor&id=' . (int) $proposal->id );
		$body      = '<p style="margin-top:0;">O cliente <strong>' . esc_html( $proposal->client_name ?: $proposal->client_company ) . '</strong> acabou de abrir a proposta <strong>' . esc_html( $proposal->title ) . '</strong> (' . esc_html( $proposal->code ) . ').</p>'
			. '<p><strong>Valor:</strong> ' . esc_html( NudoSign::format_money( $proposal->total ) ) . '</p>'
			. '<p><a href="' . esc_url( $admin_url ) . '">Abrir proposta no painel &rarr;</a></p>';

		wp_mail(
			$settings['company_email'],
			'[VISUALIZADA] Proposta ' . $proposal->code,
			self::wrap_html( 'Alerta de Visualização', $body ),
			self::get_headers()
		);
	}

	public static function notify_admin_feedback( $proposal, $action_type, $message ) {
		$settings = NudoSign::get_settings();
		if ( ! is_email( $settings['company_email'] ) ) {
			return;
		}
		$label     = ( 'declined' === $action_type ) ? 'Recusada' : 'Ajuste Solicitado';
		$admin_url = admin_url( 'admin.php?page=nudosign-editor&id=' . (int) $proposal->id );
		$body      = '<p style="margin-top:0;">O cliente enviou uma resposta para a proposta <strong>' . esc_html( $proposal->title ) . '</strong> (' . esc_html( $proposal->code ) . ').</p>'
			. '<p><strong>Status:</strong> ' . esc_html( $label ) . '</p>'
			. '<div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:14px 16px;margin:16px 0;">' . nl2br( esc_html( $message ) ) . '</div>'
			. '<p><a href="' . esc_url( $admin_url ) . '">Revisar proposta no painel &rarr;</a></p>';

		wp_mail(
			$settings['company_email'],
			'[' . strtoupper( $label ) . '] Proposta ' . $proposal->code,
			self::wrap_html( 'Resposta do Cliente', $body ),
			self::get_headers()
		);
	}

	public static function send_test_email( $to_email ) {
		if ( ! is_email( $to_email ) ) {
			return new WP_Error( 'invalid_email', __( 'Informe um e-mail válido.', 'nudosign' ) );
		}
		$last_error = '';
		$catcher    = function ( $wp_error ) use ( &$last_error ) {
			if ( is_wp_error( $wp_error ) ) {
				$last_error = $wp_error->get_error_message();
			}
		};
		add_action( 'wp_mail_failed', $catcher );

		$body = '<p style="margin-top:0;"><strong>Tudo certo!</strong> O envio de e-mails do <strong>NudoSign</strong> está funcionando perfeitamente neste servidor WordPress.</p>'
			. '<p>Data/Hora: <code>' . esc_html( current_time( 'd/m/Y H:i:s' ) ) . '</code></p>';

		$sent = wp_mail( $to_email, 'Teste de SMTP — NudoSign', self::wrap_html( 'Teste de Configuração de E-mail', $body ), self::get_headers() );
		remove_action( 'wp_mail_failed', $catcher );

		return $sent ? true : new WP_Error( 'mail_failed', $last_error ?: __( 'Falha ao enviar e-mail. Verifique seu plugin de SMTP.', 'nudosign' ) );
	}
}
