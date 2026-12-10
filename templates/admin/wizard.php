<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$skip_url = wp_nonce_url( admin_url( 'admin.php?page=nudosign-wizard&action=skip_wizard' ), 'nudosign_skip_wizard' );
?>
<div class="wrap ns-wrap ns-wizard-wrap">
	<div class="ns-wizard-card">
		<div class="ns-wizard-top">
			<div class="ns-wizard-brand">
				<img src="<?php echo esc_url( NUDOSIGN_URL . 'assets/images/nudo-icon.png' ); ?>" alt="Nudo Agency" style="width:40px;height:40px;border-radius:10px;display:block;">
				<div>
					<strong>Assistente de Configuração do NudoSign</strong>
					<span>Configure sua empresa em menos de 1 minuto</span>
				</div>
			</div>
			<a href="<?php echo esc_url( $skip_url ); ?>" class="ns-btn ns-btn-secondary ns-btn-sm">Pular e ir para Configurações &rarr;</a>
		</div>

		<div class="ns-wizard-steps" id="ns-wizard-steps">
			<div class="ns-wstep is-active" data-step="1"><span>1</span> Sua Empresa</div>
			<div class="ns-wstep" data-step="2"><span>2</span> Identidade Visual</div>
			<div class="ns-wstep" data-step="3"><span>3</span> Padrões Comerciais</div>
		</div>

		<form method="post" id="ns-wizard-form">
			<?php wp_nonce_field( 'nudosign_save_wizard' ); ?>
			<input type="hidden" name="nudosign_action" value="save_wizard">

			<!-- Passo 1 -->
			<div class="ns-wizard-pane is-active" data-pane="1">
				<h2>1. Dados da sua Empresa</h2>
				<p class="ns-subtitle" style="margin-bottom:18px;">Essas informações aparecem no cabeçalho das propostas, nos e-mails e no PDF assinado.</p>
				<div class="ns-form-grid">
					<div class="ns-field">
						<label>Nome da Empresa *</label>
						<input type="text" name="company_name" id="ns-wiz-company" class="ns-input" required value="<?php echo esc_attr( $settings['company_name'] ); ?>">
					</div>
					<div class="ns-field">
						<label>CNPJ ou CPF</label>
						<input type="text" name="company_document" class="ns-input" value="<?php echo esc_attr( $settings['company_document'] ); ?>" placeholder="00.000.000/0001-00">
					</div>
					<div class="ns-field">
						<label>E-mail Comercial (alertas e remetente) *</label>
						<input type="email" name="company_email" class="ns-input" required value="<?php echo esc_attr( $settings['company_email'] ); ?>">
					</div>
					<div class="ns-field">
						<label>WhatsApp / Telefone</label>
						<input type="text" name="company_phone" class="ns-input" value="<?php echo esc_attr( $settings['company_phone'] ); ?>" placeholder="(11) 99999-9999">
					</div>
				</div>
				<div class="ns-wizard-nav">
					<a href="<?php echo esc_url( $skip_url ); ?>" class="ns-back-link">Pular assistente</a>
					<button type="button" class="ns-btn ns-btn-primary js-ns-wiz-next" data-next="2">Próximo passo &rarr;</button>
				</div>
			</div>

			<!-- Passo 2 -->
			<div class="ns-wizard-pane" data-pane="2">
				<h2>2. Identidade Visual das Propostas</h2>
				<p class="ns-subtitle" style="margin-bottom:18px;">Personalize a logo e as cores da sua marca.</p>

				<div class="ns-wiz-preview" id="ns-wiz-preview" style="background:<?php echo esc_attr( $settings['primary_color'] ); ?>;">
					<div id="ns-wiz-prev-name"><?php echo esc_html( $settings['company_name'] ); ?></div>
					<span class="ns-wiz-prev-btn" id="ns-wiz-prev-btn" style="background:<?php echo esc_attr( $settings['accent_color'] ); ?>;">Assinar Proposta</span>
				</div>

				<div class="ns-form-grid">
					<div class="ns-field ns-col-2">
						<label>Logo da Empresa</label>
						<div class="ns-media-row">
							<input type="url" name="logo_url" id="ns-logo-url" class="ns-input" value="<?php echo esc_attr( $settings['logo_url'] ); ?>" placeholder="https://...">
							<button type="button" id="ns-upload-logo" class="ns-btn ns-btn-secondary">Escolher Logo</button>
						</div>
					</div>
					<div class="ns-field">
						<label>Cor Primária (Cabeçalho)</label>
						<input type="color" name="primary_color" id="ns-wiz-primary" class="ns-color-input" value="<?php echo esc_attr( $settings['primary_color'] ); ?>">
					</div>
					<div class="ns-field">
						<label>Cor de Destaque (Botões)</label>
						<input type="color" name="accent_color" id="ns-wiz-accent" class="ns-color-input" value="<?php echo esc_attr( $settings['accent_color'] ); ?>">
					</div>
					<?php do_action( 'nudosign_wizard_design_fields', $settings ); ?>
				</div>
				<div class="ns-wizard-nav">
					<button type="button" class="ns-btn ns-btn-secondary js-ns-wiz-next" data-next="1">&larr; Voltar</button>
					<button type="button" class="ns-btn ns-btn-primary js-ns-wiz-next" data-next="3">Próximo passo &rarr;</button>
				</div>
			</div>

			<!-- Passo 3 -->
			<div class="ns-wizard-pane" data-pane="3">
				<h2>3. Padrões Comerciais &amp; Conclusão</h2>
				<p class="ns-subtitle" style="margin-bottom:18px;">Defina validade e termos padrão — você poderá alterar tudo depois em Configurações.</p>
				<div class="ns-form-grid">
					<div class="ns-field">
						<label>Moeda</label>
						<input type="text" name="currency_symbol" class="ns-input" value="<?php echo esc_attr( $settings['currency_symbol'] ); ?>">
					</div>
					<div class="ns-field">
						<label>Validade Padrão (dias)</label>
						<input type="number" min="1" name="default_validity" class="ns-input" value="<?php echo esc_attr( (int) $settings['default_validity'] ); ?>">
					</div>
					<div class="ns-field ns-col-2">
						<label>Termos e Condições Padrão</label>
						<textarea name="default_terms" rows="4" class="ns-input"><?php echo esc_textarea( $settings['default_terms'] ); ?></textarea>
					</div>
				</div>
				<div class="ns-wizard-nav">
					<button type="button" class="ns-btn ns-btn-secondary js-ns-wiz-next" data-next="2">&larr; Voltar</button>
					<button type="submit" class="ns-btn ns-btn-accent">&#10003; Concluir e Começar a Usar</button>
				</div>
			</div>
		</form>
	</div>
</div>
