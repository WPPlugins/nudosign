<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$primary         = esc_attr( $settings['primary_color'] );
$accent          = esc_attr( $settings['accent_color'] );
$badge           = NudoSign::get_status_meta( $proposal->status );
$is_signed       = ( 'signed' === $proposal->status );
$is_partial      = ( 'partially_signed' === $proposal->status );
$is_expired      = ( 'expired' === $proposal->status );
$print_url       = add_query_arg( 'print', '1', NudoSign::get_proposal_url( $proposal->token ) );
$pub_nonce       = wp_create_nonce( 'nudosign_public_' . $proposal->token );
$discount_amount = max( 0, (float) $proposal->subtotal - (float) $proposal->total );
$show_branding   = (bool) apply_filters( 'nudosign_show_branding', false );

$body_classes = (string) apply_filters( 'nudosign_public_body_classes', 'ns-public-body ns-theme-editorial', $settings, $proposal, $meta );
$hero_style   = (string) apply_filters( 'nudosign_public_hero_style', '', $settings, $proposal, $meta );
$hero_class   = (string) apply_filters( 'nudosign_public_hero_class', 'ns-doc-hero', $settings, $proposal, $meta );
$font_css_var = (string) apply_filters( 'nudosign_public_font_var', "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen-Sans, Ubuntu, Cantarell, sans-serif", $settings, $proposal, $meta );

wp_register_style( 'nudosign-frontend', NUDOSIGN_URL . 'assets/css/frontend.css', array(), NUDOSIGN_VERSION );
wp_add_inline_style(
	'nudosign-frontend',
	':root{--ns-primary:' . $primary . ';--ns-accent:' . $accent . ';--ns-font:' . esc_attr( $font_css_var ) . ';}body.ns-public-body{font-family:var(--ns-font);}'
);
wp_register_script( 'nudosign-frontend', NUDOSIGN_URL . 'assets/js/frontend.js', array(), NUDOSIGN_VERSION, true );
wp_localize_script(
	'nudosign-frontend',
	'nudoSignPublic',
	apply_filters(
		'nudosign_public_js_data',
		array(
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'token'          => $proposal->token,
			'nonce'          => $pub_nonce,
			'currencySymbol' => $settings['currency_symbol'],
			'discountType'   => $proposal->discount_type,
			'discountValue'  => (float) $proposal->discount_value,
		),
		$proposal,
		$meta
	)
);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $proposal->title . ' — ' . $settings['company_name'] ); ?></title>
	<?php
	if ( has_action( 'nudosign_public_head_fonts' ) ) {
		do_action( 'nudosign_public_head_fonts', $settings, $proposal, $meta );
	}
	wp_print_styles( array( 'nudosign-frontend' ) );
	?>
	<?php do_action( 'nudosign_public_head', $proposal, $settings ); ?>
</head>
<body class="<?php echo esc_attr( $body_classes ); ?>">

	<div class="ns-topbar">
		<div class="ns-container ns-topbar-inner">
			<div class="ns-topbar-brand">
				<?php if ( ! empty( $settings['logo_url'] ) ) : ?>
					<img src="<?php echo esc_url( $settings['logo_url'] ); ?>" alt="<?php echo esc_attr( $settings['company_name'] ); ?>" class="ns-logo">
				<?php else : ?>
					<span class="ns-brand-text"><?php echo esc_html( $settings['company_name'] ); ?></span>
				<?php endif; ?>
			</div>
			<div class="ns-topbar-actions">
				<span class="ns-pill <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
				<a href="<?php echo esc_url( $print_url ); ?>" target="_blank" rel="noopener" class="ns-pub-btn ns-pub-btn-ghost">Salvar PDF</a>
				<?php if ( ! $is_signed && ! $is_expired ) : ?>
					<a href="#assinatura" class="ns-pub-btn ns-pub-btn-accent">Assinar Proposta</a>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<main class="ns-container ns-main">

		<?php if ( $is_signed ) : ?>
			<div class="ns-status-banner ns-banner-signed">
				<div class="ns-banner-icon">&#10003;</div>
				<div>
					<strong>Proposta Aprovada e Assinada Digitalmente</strong>
					<p>Assinada em <?php echo esc_html( date_i18n( 'd/m/Y \à\s H:i:s', strtotime( $proposal->signed_at ) ) ); ?>. Documento protegido por Hash SHA-256.</p>
				</div>
				<a href="<?php echo esc_url( $print_url ); ?>" target="_blank" rel="noopener" class="ns-pub-btn ns-pub-btn-primary">Baixar PDF Assinado</a>
			</div>
		<?php elseif ( $is_partial ) : ?>
			<?php do_action( 'nudosign_public_partial_banner', $proposal, $meta ); ?>
		<?php elseif ( $is_expired ) : ?>
			<div class="ns-status-banner ns-banner-expired">
				<div class="ns-banner-icon">!</div>
				<div>
					<strong>Esta proposta expirou</strong>
					<p>A validade encerrou em <?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $proposal->valid_until ) ) ); ?>.</p>
				</div>
			</div>
		<?php elseif ( 'revision' === $proposal->status ) : ?>
			<div class="ns-status-banner ns-banner-warning">
				<div class="ns-banner-icon">&#9998;</div>
				<div>
					<strong>Solicitação de ajuste registrada</strong>
					<p>Nossa equipe já foi notificada e retornará em breve.</p>
				</div>
			</div>
		<?php elseif ( 'declined' === $proposal->status ) : ?>
			<div class="ns-status-banner ns-banner-declined">
				<div class="ns-banner-icon">&times;</div>
				<div>
					<strong>Proposta recusada</strong>
					<p>Registramos seu retorno.</p>
				</div>
			</div>
		<?php endif; ?>

		<article class="ns-doc">
			<header class="<?php echo esc_attr( $hero_class ); ?>" <?php echo $hero_style ? 'style="' . esc_attr( $hero_style ) . '"' : ''; ?>>
				<div class="ns-doc-hero-main">
					<div class="ns-doc-code">PROPOSTA COMERCIAL &middot; <?php echo esc_html( $proposal->code ); ?></div>
					<h1 class="ns-doc-title"><?php echo esc_html( $proposal->title ); ?></h1>
				</div>
				<div class="ns-doc-meta-row">
					<div><span>Emissão</span><strong><?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $proposal->created_at ) ) ); ?></strong></div>
					<?php if ( ! empty( $proposal->valid_until ) ) : ?>
						<div><span>Válida até</span><strong><?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $proposal->valid_until ) ) ); ?></strong></div>
					<?php endif; ?>
					<div><span>Investimento Total</span><strong class="js-ns-live-total"><?php echo esc_html( NudoSign::format_money( $proposal->total ) ); ?></strong></div>
				</div>
			</header>

			<div class="ns-doc-body-grid">
				<aside class="ns-parties">
					<div class="ns-party-box">
						<span class="ns-party-label">Preparada para</span>
						<strong><?php echo esc_html( $proposal->client_company ?: $proposal->client_name ); ?></strong>
						<?php if ( ! empty( $proposal->client_company ) && ! empty( $proposal->client_name ) ) : ?>
							<div>A/C: <?php echo esc_html( $proposal->client_name ); ?></div>
						<?php endif; ?>
						<?php if ( ! empty( $proposal->client_document ) ) : ?>
							<div>Doc: <?php echo esc_html( $proposal->client_document ); ?></div>
						<?php endif; ?>
						<?php if ( ! empty( $proposal->client_email ) ) : ?>
							<div><?php echo esc_html( $proposal->client_email ); ?></div>
						<?php endif; ?>
					</div>
					<div class="ns-party-box">
						<span class="ns-party-label">Emitida por</span>
						<strong><?php echo esc_html( $settings['company_name'] ); ?></strong>
						<?php if ( ! empty( $settings['company_document'] ) ) : ?>
							<div>Doc: <?php echo esc_html( $settings['company_document'] ); ?></div>
						<?php endif; ?>
						<?php if ( ! empty( $settings['company_email'] ) ) : ?>
							<div><?php echo esc_html( $settings['company_email'] ); ?></div>
						<?php endif; ?>
						<?php if ( ! empty( $settings['company_phone'] ) ) : ?>
							<div><?php echo esc_html( $settings['company_phone'] ); ?></div>
						<?php endif; ?>
					</div>
					<div class="ns-saas-side-summary">
						<span class="ns-party-label">Resumo Rápido</span>
						<div class="ns-saas-side-total js-ns-live-total"><?php echo esc_html( NudoSign::format_money( $proposal->total ) ); ?></div>
						<?php if ( ! empty( $proposal->valid_until ) ) : ?>
							<div class="ns-saas-side-meta">Válida até <?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $proposal->valid_until ) ) ); ?></div>
						<?php endif; ?>
						<?php if ( ! $is_signed && ! $is_expired ) : ?>
							<a href="#assinatura" class="ns-pub-btn ns-pub-btn-accent" style="width:100%;margin-top:12px;">Assinar Agora &rarr;</a>
						<?php else : ?>
							<a href="<?php echo esc_url( $print_url ); ?>" target="_blank" rel="noopener" class="ns-pub-btn ns-pub-btn-primary" style="width:100%;margin-top:12px;">Baixar PDF</a>
						<?php endif; ?>
					</div>
				</aside>

				<div class="ns-doc-sections">

			<?php if ( ! empty( trim( (string) $proposal->intro_text ) ) ) : ?>
				<section class="ns-section">
					<h2 class="ns-section-title">Apresentação</h2>
					<div class="ns-prose"><?php echo wp_kses_post( wpautop( NudoSign::render_text( $proposal->intro_text, $proposal, $settings ) ) ); ?></div>
				</section>
			<?php endif; ?>

			<?php do_action( 'nudosign_public_after_intro', $proposal, $meta, $settings ); ?>

			<?php if ( ! empty( trim( (string) $proposal->scope_text ) ) ) : ?>
				<section class="ns-section">
					<h2 class="ns-section-title">Escopo e Entregáveis</h2>
					<div class="ns-prose"><?php echo wp_kses_post( wpautop( NudoSign::render_text( $proposal->scope_text, $proposal, $settings ) ) ); ?></div>
				</section>
			<?php endif; ?>

			<?php do_action( 'nudosign_public_before_investment', $proposal, $meta, $settings ); ?>

			<section class="ns-section">
				<h2 class="ns-section-title">Investimento</h2>
				<?php
				$custom_investment = apply_filters( 'nudosign_render_investment_section', false, $proposal, $items, $meta, $settings );
				if ( ! $custom_investment ) :
					?>
					<div class="ns-pub-table-wrap">
						<table class="ns-pub-table">
							<thead><tr><th>Item / Serviço</th><th class="ns-num">Qtd</th><th class="ns-num">Unitário</th><th class="ns-num">Subtotal</th></tr></thead>
							<tbody>
								<?php foreach ( $items as $item ) : ?>
									<?php
									$qty   = isset( $item['qty'] ) ? (float) $item['qty'] : 1;
									$price = isset( $item['unit_price'] ) ? (float) $item['unit_price'] : 0;
									?>
									<tr>
										<td>
											<div class="ns-item-title"><?php echo esc_html( $item['name'] ?? '' ); ?></div>
											<?php if ( ! empty( $item['description'] ) ) : ?>
												<div class="ns-item-sub"><?php echo nl2br( esc_html( $item['description'] ) ); ?></div>
											<?php endif; ?>
										</td>
										<td class="ns-num"><?php echo esc_html( rtrim( rtrim( number_format( $qty, 2, ',', '.' ), '0' ), ',' ) ); ?></td>
										<td class="ns-num"><?php echo esc_html( NudoSign::format_money( $price ) ); ?></td>
										<td class="ns-num"><strong><?php echo esc_html( NudoSign::format_money( $qty * $price ) ); ?></strong></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>

				<div class="ns-pub-totals">
					<div class="ns-pub-total-row"><span>Subtotal</span><span id="ns-live-subtotal"><?php echo esc_html( NudoSign::format_money( $proposal->subtotal ) ); ?></span></div>
					<div class="ns-pub-total-row ns-pub-discount" id="ns-live-discount-row" style="<?php echo $discount_amount > 0 ? '' : 'display:none;'; ?>">
						<span>Desconto</span>
						<span id="ns-live-discount">- <?php echo esc_html( NudoSign::format_money( $discount_amount ) ); ?></span>
					</div>
					<div class="ns-pub-total-row ns-pub-grand"><span>Valor Total</span><strong class="js-ns-live-total"><?php echo esc_html( NudoSign::format_money( $proposal->total ) ); ?></strong></div>
				</div>
			</section>

			<?php do_action( 'nudosign_public_after_investment', $proposal, $meta, $settings ); ?>

			<?php if ( ! empty( $proposal->delivery_time ) || ! empty( $proposal->payment_terms ) ) : ?>
				<section class="ns-section ns-conditions-grid">
					<?php if ( ! empty( $proposal->delivery_time ) ) : ?>
						<div class="ns-cond-card"><span>Prazo de Entrega / Início</span><strong><?php echo esc_html( $proposal->delivery_time ); ?></strong></div>
					<?php endif; ?>
					<?php if ( ! empty( $proposal->payment_terms ) ) : ?>
						<div class="ns-cond-card"><span>Condições de Pagamento</span><strong><?php echo nl2br( esc_html( NudoSign::render_text( $proposal->payment_terms, $proposal, $settings ) ) ); ?></strong></div>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( trim( (string) $proposal->terms_text ) ) ) : ?>
				<section class="ns-section">
					<h2 class="ns-section-title">Termos e Condições</h2>
					<div class="ns-terms-box"><?php echo nl2br( esc_html( NudoSign::render_text( $proposal->terms_text, $proposal, $settings ) ) ); ?></div>
				</section>
			<?php endif; ?>

			<section class="ns-section ns-sign-section" id="assinatura">
				<?php do_action( 'nudosign_public_before_signature_block', $proposal, $meta, $settings ); ?>

				<?php if ( $is_signed || $is_partial ) : ?>
					<?php
					$custom_cert = apply_filters( 'nudosign_render_signed_certificate', false, $proposal, $meta, $settings );
					if ( ! $custom_cert ) :
						?>
						<h2 class="ns-section-title">Assinatura Eletrônica e Certificado de Autenticidade</h2>
						<div class="ns-certificate">
							<div class="ns-cert-sig-box">
								<?php if ( 'draw' === $proposal->signature_type && 0 === strpos( (string) $proposal->signature_data, 'data:image/png;base64,' ) ) : ?>
									<img src="<?php echo esc_attr( $proposal->signature_data ); ?>" alt="Assinatura digital" class="ns-cert-sig-img">
								<?php else : ?>
									<div class="ns-cert-sig-typed"><?php echo esc_html( $proposal->signature_data ); ?></div>
								<?php endif; ?>
								<div class="ns-cert-sig-caption">
									<strong><?php echo esc_html( $proposal->signer_name ); ?></strong>
									<span>CPF/CNPJ: <?php echo esc_html( $proposal->signer_document ); ?></span>
								</div>
							</div>
							<div class="ns-cert-audit">
								<div class="ns-cert-audit-title">Trilha de Auditoria (MP 2.200-2/2001 &amp; Lei 14.063/2020)</div>
								<div class="ns-cert-grid">
									<div><span>E-mail:</span> <strong><?php echo esc_html( $proposal->signer_email ); ?></strong></div>
									<div><span>Data/Hora:</span> <strong><?php echo esc_html( date_i18n( 'd/m/Y H:i:s', strtotime( $proposal->signed_at ) ) ); ?></strong></div>
									<div><span>IP:</span> <strong><?php echo esc_html( $proposal->signer_ip ); ?></strong></div>
									<div><span>UTC:</span> <strong><?php echo esc_html( $proposal->signed_at_utc ); ?> UTC</strong></div>
								</div>
								<div class="ns-cert-hashes">
									<div><span>Hash SHA-256 do Documento:</span> <code><?php echo esc_html( $proposal->document_hash ); ?></code></div>
								</div>
							</div>
						</div>
					<?php endif; ?>
				<?php endif; ?>

				<?php if ( ! $is_signed && ! $is_expired ) : ?>
					<h2 class="ns-section-title" style="<?php echo $is_partial ? 'margin-top:26px;' : ''; ?>">Aprovação e Assinatura Digital</h2>
					<p class="ns-sign-intro">Preencha seus dados abaixo e assine diretamente na tela para aprovar esta proposta.</p>

					<form id="ns-sign-form" class="ns-sign-form" novalidate>
						<div id="ns-sign-alert" class="ns-form-alert" style="display:none;"></div>

						<div class="ns-pub-form-grid">
							<div class="ns-pub-field">
								<label for="signer_name">Nome Completo *</label>
								<input type="text" id="signer_name" name="signer_name" required value="<?php echo esc_attr( $is_partial ? '' : $proposal->client_name ); ?>">
							</div>
							<div class="ns-pub-field">
								<label for="signer_document">CPF ou CNPJ *</label>
								<input type="text" id="signer_document" name="signer_document" required value="<?php echo esc_attr( $is_partial ? '' : $proposal->client_document ); ?>" placeholder="000.000.000-00">
							</div>
							<div class="ns-pub-field">
								<label for="signer_email">E-mail (comprovante) *</label>
								<input type="email" id="signer_email" name="signer_email" required value="<?php echo esc_attr( $is_partial ? '' : $proposal->client_email ); ?>">
							</div>
							<div class="ns-pub-field">
								<label for="signer_role">Cargo / Função (opcional)</label>
								<input type="text" id="signer_role" name="signer_role">
							</div>
							<?php do_action( 'nudosign_public_sign_form_fields', $proposal, $meta, $is_partial ); ?>
						</div>

						<?php do_action( 'nudosign_public_sign_form_before_pad', $proposal, $meta ); ?>

						<div class="ns-sig-pad-wrap">
							<div class="ns-sig-tabs">
								<button type="button" class="ns-sig-tab is-active" data-mode="draw">Desenhar Assinatura</button>
								<button type="button" class="ns-sig-tab" data-mode="typed">Digitar Assinatura</button>
							</div>
							<div id="ns-sig-draw-panel" class="ns-sig-panel">
								<canvas id="ns-signature-canvas" class="ns-sig-canvas"></canvas>
								<div class="ns-sig-canvas-footer">
									<span>Assine com o mouse ou o dedo no quadro acima</span>
									<button type="button" id="ns-clear-canvas" class="ns-link-btn">Limpar assinatura</button>
								</div>
							</div>
							<div id="ns-sig-typed-panel" class="ns-sig-panel" style="display:none;">
								<input type="text" id="ns-typed-input" class="ns-typed-input" value="<?php echo esc_attr( $is_partial ? '' : $proposal->client_name ); ?>" placeholder="Digite seu nome">
								<div class="ns-typed-preview" id="ns-typed-preview"><?php echo esc_html( $is_partial ? 'Sua Assinatura' : ( $proposal->client_name ?: 'Sua Assinatura' ) ); ?></div>
							</div>
						</div>

						<label class="ns-legal-check">
							<input type="checkbox" id="accepted_terms" name="accepted_terms" value="1">
							<span>Li, concordo com os termos desta proposta (<strong><?php echo esc_html( $proposal->code ); ?></strong>) no valor de <strong class="js-ns-live-total"><?php echo esc_html( NudoSign::format_money( $proposal->total ) ); ?></strong> e aceito o registro da assinatura eletrônica com coleta de IP, data/hora e hash SHA-256 (MP nº 2.200-2/2001 e Lei nº 14.063/2020).</span>
						</label>

						<div class="ns-sign-actions">
							<button type="submit" id="ns-submit-sign" class="ns-pub-btn ns-pub-btn-accent ns-pub-btn-lg">&#10003; Aprovar e Assinar Proposta</button>
							<?php if ( ! $is_partial ) : ?>
								<div class="ns-alt-actions">
									<button type="button" class="ns-pub-btn ns-pub-btn-ghost js-ns-open-feedback" data-type="revision">Solicitar Ajuste</button>
									<button type="button" class="ns-pub-btn ns-pub-btn-danger-ghost js-ns-open-feedback" data-type="declined">Recusar</button>
								</div>
							<?php endif; ?>
						</div>
					</form>
				<?php endif; ?>
			</section>
				</div><!-- .ns-doc-sections -->
			</div><!-- .ns-doc-body-grid -->
		</article>

		<footer class="ns-public-footer">
			<strong><?php echo esc_html( $settings['company_name'] ); ?></strong>
			<?php if ( ! empty( $settings['company_address'] ) ) : ?>
				&middot; <?php echo esc_html( $settings['company_address'] ); ?>
			<?php endif; ?>
			<?php if ( $show_branding ) : ?>
				<div style="margin-top:6px;font-size:11.5px;color:#94a3b8;">Powered by <strong>NudoSign</strong></div>
			<?php endif; ?>
		</footer>
	</main>

	<div id="ns-feedback-modal" class="ns-modal" style="display:none;" aria-hidden="true">
		<div class="ns-modal-backdrop"></div>
		<div class="ns-modal-card">
			<div class="ns-modal-head">
				<h3 id="ns-feedback-title">Solicitar Ajuste</h3>
				<button type="button" class="ns-modal-close" id="ns-close-modal">&times;</button>
			</div>
			<form id="ns-feedback-form">
				<input type="hidden" id="ns-feedback-type" value="revision">
				<div id="ns-feedback-alert" class="ns-form-alert" style="display:none;"></div>
				<div class="ns-pub-field">
					<label for="ns-feedback-message" id="ns-feedback-label">Mensagem:</label>
					<textarea id="ns-feedback-message" rows="4" required></textarea>
				</div>
				<div class="ns-modal-actions">
					<button type="button" class="ns-pub-btn ns-pub-btn-ghost" id="ns-cancel-modal">Cancelar</button>
					<button type="submit" id="ns-submit-feedback" class="ns-pub-btn ns-pub-btn-primary">Enviar Mensagem</button>
				</div>
			</form>
		</div>
	</div>

	<?php wp_print_scripts( array( 'nudosign-frontend' ) ); ?>
	<?php do_action( 'nudosign_public_footer_scripts', $proposal, $meta, $settings ); ?>
</body>
</html>
