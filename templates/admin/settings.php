<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$notice = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
?>
<div class="wrap ns-wrap">
	<div class="ns-header">
		<div>
			<h1 class="ns-title">Configurações do NudoSign</h1>
			<p class="ns-subtitle">Personalize os dados da sua empresa, identidade visual e e-mails automáticos.</p>
		</div>
		<div class="ns-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign-wizard' ) ); ?>" class="ns-btn ns-btn-secondary">Executar Assistente (Wizard)</a>
		</div>
	</div>

	<?php if ( 'settings_saved' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Configurações salvas com sucesso!</div>
	<?php elseif ( 'sandbox_reset' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Ambiente Sandbox resetado com sucesso!</div>
	<?php endif; ?>

	<form method="post" class="ns-settings-form">
		<?php wp_nonce_field( 'nudosign_save_settings' ); ?>
		<input type="hidden" name="nudosign_action" value="save_settings">

		<div class="ns-card">
			<h2 class="ns-card-title">Identidade Visual e Dados da Empresa</h2>
			<div class="ns-form-grid">
				<div class="ns-field">
					<label>Nome da Empresa *</label>
					<input type="text" name="company_name" class="ns-input" required value="<?php echo esc_attr( $settings['company_name'] ); ?>">
				</div>
				<div class="ns-field">
					<label>CNPJ / CPF do Emissor</label>
					<input type="text" name="company_document" class="ns-input" value="<?php echo esc_attr( $settings['company_document'] ); ?>">
				</div>
				<div class="ns-field">
					<label>E-mail Comercial (remetente e alertas) *</label>
					<input type="email" name="company_email" class="ns-input" required value="<?php echo esc_attr( $settings['company_email'] ); ?>">
				</div>
				<div class="ns-field">
					<label>Telefone / WhatsApp</label>
					<input type="text" name="company_phone" class="ns-input" value="<?php echo esc_attr( $settings['company_phone'] ); ?>">
				</div>
				<div class="ns-field ns-col-2">
					<label>Endereço</label>
					<input type="text" name="company_address" class="ns-input" value="<?php echo esc_attr( $settings['company_address'] ); ?>">
				</div>
				<div class="ns-field">
					<label>Site da Empresa</label>
					<input type="url" name="company_website" class="ns-input" value="<?php echo esc_attr( $settings['company_website'] ); ?>">
				</div>
				<div class="ns-field">
					<label>Logo da Empresa (URL)</label>
					<div class="ns-media-row">
						<input type="url" name="logo_url" id="ns-logo-url" class="ns-input" value="<?php echo esc_attr( $settings['logo_url'] ); ?>">
						<button type="button" id="ns-upload-logo" class="ns-btn ns-btn-secondary">Escolher Logo</button>
					</div>
				</div>
				<div class="ns-field" style="display:flex;gap:18px;">
					<div>
						<label>Cor Primária</label>
						<input type="color" name="primary_color" class="ns-color-input" value="<?php echo esc_attr( $settings['primary_color'] ); ?>">
					</div>
					<div>
						<label>Cor de Destaque</label>
						<input type="color" name="accent_color" class="ns-color-input" value="<?php echo esc_attr( $settings['accent_color'] ); ?>">
					</div>
				</div>
				<?php do_action( 'nudosign_settings_appearance_fields', $settings ); ?>
			</div>
		</div>

		<div class="ns-card">
			<h2 class="ns-card-title">Padrões Comerciais, E-mail e Teste SMTP</h2>
			<div class="ns-form-grid">
				<div class="ns-field">
					<label>Símbolo da Moeda</label>
					<input type="text" name="currency_symbol" class="ns-input" value="<?php echo esc_attr( $settings['currency_symbol'] ); ?>">
				</div>
				<div class="ns-field">
					<label>Validade Padrão (dias)</label>
					<input type="number" min="1" name="default_validity" class="ns-input" value="<?php echo esc_attr( (int) $settings['default_validity'] ); ?>">
				</div>
				<div class="ns-field ns-col-2">
					<label>Assunto Padrão do E-mail</label>
					<input type="text" name="email_subject" class="ns-input" value="<?php echo esc_attr( $settings['email_subject'] ); ?>">
				</div>
				<div class="ns-field ns-col-2">
					<label>Mensagem Padrão de WhatsApp</label>
					<textarea name="whatsapp_template" rows="3" class="ns-input"><?php echo esc_textarea( $settings['whatsapp_template'] ); ?></textarea>
				</div>
				<div class="ns-field ns-col-2">
					<label>Termos e Condições Padrão</label>
					<textarea name="default_terms" rows="5" class="ns-input"><?php echo esc_textarea( $settings['default_terms'] ); ?></textarea>
				</div>
				<div class="ns-field ns-col-2">
					<label>Testar Envio de E-mail (SMTP)</label>
					<div class="ns-media-row">
						<input type="email" id="ns-test-email-input" class="ns-input" value="<?php echo esc_attr( $settings['company_email'] ); ?>">
						<button type="button" id="ns-send-test-email" class="ns-btn ns-btn-secondary">Enviar E-mail de Teste</button>
					</div>
					<div id="ns-test-email-result" style="margin-top:8px;font-size:13px;"></div>
				</div>
			</div>

			<div class="ns-checks">
				<label class="ns-check-label">
					<input type="checkbox" name="notify_on_view" value="1" <?php checked( $settings['notify_on_view'], '1' ); ?>>
					Receber alerta por e-mail quando o cliente visualizar a proposta pela primeira vez
				</label>
				<label class="ns-check-label">
					<input type="checkbox" name="notify_on_sign" value="1" <?php checked( $settings['notify_on_sign'], '1' ); ?>>
					Receber notificação por e-mail assim que uma proposta for assinada
				</label>
				<?php do_action( 'nudosign_settings_notification_checks', $settings ); ?>
			</div>
		</div>

		<?php do_action( 'nudosign_after_settings_cards', $settings ); ?>

		<button type="submit" class="ns-btn ns-btn-primary">Salvar Configurações</button>
	</form>
</div>
