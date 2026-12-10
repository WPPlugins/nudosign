<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_edit   = ! empty( $proposal );
$is_locked = $is_edit && in_array( $proposal->status, array( 'signed', 'partially_signed' ), true );
$notice    = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
$err_msg   = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';

$items = array();
if ( $is_edit && ! empty( $proposal->items_json ) ) {
	$decoded = json_decode( (string) $proposal->items_json, true );
	if ( is_array( $decoded ) ) {
		$items = $decoded;
	}
}
if ( empty( $items ) ) {
	$items = array(
		array( 'name' => '', 'description' => '', 'qty' => 1, 'unit_price' => 0, 'item_type' => 'required', 'selected' => 1 ),
	);
}

$default_validity = gmdate( 'Y-m-d', strtotime( '+' . (int) $settings['default_validity'] . ' days' ) );
$public_url       = $is_edit ? NudoSign::get_proposal_url( $proposal->token ) : '';
$print_url        = $is_edit ? add_query_arg( 'print', '1', $public_url ) : '';
$badge            = $is_edit ? NudoSign::get_status_meta( $proposal->status ) : NudoSign::get_status_meta( 'draft' );
?>
<div class="wrap ns-wrap">
	<div class="ns-header">
		<div>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign' ) ); ?>" class="ns-back-link">&larr; Voltar para propostas</a>
			<h1 class="ns-title">
				<?php echo $is_edit ? esc_html( $proposal->code . ' — ' . $proposal->title ) : esc_html__( 'Nova Proposta Comercial', 'nudosign' ); ?>
				<span class="ns-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
			</h1>
		</div>
		<?php if ( $is_edit ) : ?>
			<div class="ns-header-actions">
				<button type="button" class="ns-btn ns-btn-secondary js-ns-copy" data-copy="<?php echo esc_attr( $public_url ); ?>">Copiar Link</button>
				<a href="<?php echo esc_url( add_query_arg( 'preview', '1', $public_url ) ); ?>" target="_blank" rel="noopener" class="ns-btn ns-btn-secondary">Visualizar</a>
				<a href="<?php echo esc_url( $print_url ); ?>" target="_blank" rel="noopener" class="ns-btn ns-btn-secondary">PDF / Imprimir</a>
			</div>
		<?php endif; ?>
	</div>

	<?php if ( 'saved' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Proposta salva com sucesso.</div>
	<?php elseif ( 'sent' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Proposta salva e enviada por e-mail para o cliente!</div>
	<?php elseif ( 'saved_mail_error' === $notice ) : ?>
		<div class="ns-alert ns-alert-warning">Proposta salva, mas não foi possível enviar o e-mail (verifique o SMTP). Você pode copiar o link e enviar via WhatsApp.</div>
	<?php elseif ( 'cloned' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Proposta duplicada com sucesso!</div>
	<?php elseif ( 'error' === $notice && $err_msg ) : ?>
		<div class="ns-alert ns-alert-danger"><?php echo esc_html( $err_msg ); ?></div>
	<?php endif; ?>

	<?php if ( $is_locked ) : ?>
		<div class="ns-alert ns-alert-info">
			<strong>Documento Assinado e Bloqueado:</strong> Para preservar a integridade jurídica (Hash SHA-256), edições estão bloqueadas. Duplique a proposta caso precise de uma nova versão.
		</div>
	<?php endif; ?>

	<?php if ( $is_edit && ! empty( $proposal->client_feedback ) ) : ?>
		<div class="ns-alert ns-alert-warning">
			<strong>Mensagem do cliente (<?php echo esc_html( $badge['label'] ); ?>):</strong><br>
			<?php echo nl2br( esc_html( $proposal->client_feedback ) ); ?>
		</div>
	<?php endif; ?>

	<form method="post" id="ns-proposal-form" class="ns-editor-grid">
		<?php wp_nonce_field( 'nudosign_save_proposal' ); ?>
		<input type="hidden" name="nudosign_action" value="save_proposal">
		<input type="hidden" name="proposal_id" value="<?php echo esc_attr( $is_edit ? (int) $proposal->id : 0 ); ?>">

		<div class="ns-editor-main">
			<?php if ( ! $is_locked && ! empty( $templates ) ) : ?>
				<div class="ns-card ns-template-bar">
					<div class="ns-template-bar-info">
						<strong>Aplicar Template Pronto</strong>
						<span>Preencha escopo, itens e termos automaticamente em 1 clique.</span>
					</div>
					<div class="ns-template-bar-controls">
						<select id="ns-template-select" class="ns-input">
							<option value="">Selecione um modelo...</option>
							<?php foreach ( $templates as $tpl ) : ?>
								<option value="<?php echo esc_attr( (int) $tpl->id ); ?>"><?php echo esc_html( $tpl->name . ' (' . $tpl->category . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
						<button type="button" id="ns-apply-template" class="ns-btn ns-btn-secondary">Aplicar</button>
					</div>
				</div>
			<?php endif; ?>

			<div class="ns-card">
				<h2 class="ns-card-title">1. Informações Gerais e Cliente</h2>
				<div class="ns-form-grid">
					<div class="ns-field ns-col-2">
						<label>Título da Proposta *</label>
						<input type="text" name="title" class="ns-input" required <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->title : '' ); ?>" placeholder="Ex: Desenvolvimento de Site Institucional">
					</div>
					<div class="ns-field">
						<label>Nome do Contato (Cliente) *</label>
						<input type="text" name="client_name" class="ns-input" required <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->client_name : '' ); ?>">
					</div>
					<div class="ns-field">
						<label>Empresa do Cliente</label>
						<input type="text" name="client_company" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->client_company : '' ); ?>">
					</div>
					<div class="ns-field">
						<label>E-mail do Cliente</label>
						<input type="email" name="client_email" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->client_email : '' ); ?>">
					</div>
					<div class="ns-field">
						<label>WhatsApp / Telefone (com DDD)</label>
						<input type="text" name="client_phone" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->client_phone : '' ); ?>" placeholder="5511999999999">
					</div>
					<div class="ns-field">
						<label>CPF / CNPJ do Cliente</label>
						<input type="text" name="client_document" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->client_document : '' ); ?>">
					</div>
					<div class="ns-field">
						<label>Válida até</label>
						<input type="date" name="valid_until" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit && $proposal->valid_until ? $proposal->valid_until : $default_validity ); ?>">
					</div>
				</div>
			</div>

			<div class="ns-card">
				<h2 class="ns-card-title">2. Apresentação e Escopo</h2>
				<div class="ns-field">
					<label>Introdução / Carta de Apresentação</label>
					<textarea name="intro_text" id="ns-intro-text" rows="4" class="ns-input" <?php disabled( $is_locked ); ?>><?php echo esc_textarea( $is_edit ? $proposal->intro_text : '' ); ?></textarea>
				</div>
				<?php do_action( 'nudosign_editor_after_intro', $proposal, $meta, $is_locked ); ?>
				<div class="ns-field">
					<label>Escopo e Entregáveis</label>
					<textarea name="scope_text" id="ns-scope-text" rows="6" class="ns-input" <?php disabled( $is_locked ); ?>><?php echo esc_textarea( $is_edit ? $proposal->scope_text : '' ); ?></textarea>
				</div>
			</div>

			<div class="ns-card">
				<div class="ns-card-head-row" style="flex-wrap:wrap;gap:10px;">
					<h2 class="ns-card-title">3. Itens e Investimento</h2>
					<?php if ( ! $is_locked ) : ?>
						<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
							<?php do_action( 'nudosign_editor_items_toolbar', $proposal, $meta ); ?>
							<button type="button" id="ns-add-item" class="ns-btn ns-btn-primary ns-btn-sm">+ Novo Item</button>
						</div>
					<?php endif; ?>
				</div>

				<div class="ns-items-table-wrap">
					<table class="ns-items-table" id="ns-items-table">
						<thead>
							<tr>
								<th style="width:38%;">Serviço / Descrição</th>
								<th style="width:20%;">Tipo (Opcional / Pacote)</th>
								<th style="width:10%;">Qtd</th>
								<th style="width:16%;">Unitário (<?php echo esc_html( $settings['currency_symbol'] ); ?>)</th>
								<th style="width:12%;">Subtotal</th>
								<th style="width:4%;"></th>
							</tr>
						</thead>
						<tbody id="ns-items-body">
							<?php foreach ( $items as $idx => $item ) : ?>
								<?php
								$itype = $item['item_type'] ?? 'required';
								$isel  = isset( $item['selected'] ) ? (int) $item['selected'] : 1;
								?>
								<tr class="ns-item-row">
									<td>
										<input type="text" name="items[<?php echo (int) $idx; ?>][name]" class="ns-input ns-item-name" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $item['name'] ?? '' ); ?>" placeholder="Nome do serviço">
										<textarea name="items[<?php echo (int) $idx; ?>][description]" rows="2" class="ns-input ns-item-desc" <?php disabled( $is_locked ); ?> placeholder="Detalhes breves (opcional)"><?php echo esc_textarea( $item['description'] ?? '' ); ?></textarea>
									</td>
									<td>
										<select name="items[<?php echo (int) $idx; ?>][item_type]" class="ns-input js-ns-item-type" <?php disabled( $is_locked ); ?>>
											<option value="required" <?php selected( $itype, 'required' ); ?>>Obrigatório</option>
											<option value="optional" <?php selected( $itype, 'optional' ); ?>>Opcional (Checkbox)</option>
											<option value="package" <?php selected( $itype, 'package' ); ?>>Pacote (Escolha 1)</option>
										</select>
										<label class="ns-check-label" style="margin-top:6px;font-size:11.5px;">
											<input type="checkbox" name="items[<?php echo (int) $idx; ?>][selected]" value="1" class="js-ns-item-sel" <?php checked( $isel, 1 ); ?> <?php disabled( $is_locked ); ?>>
											Pré-selecionado
										</label>
									</td>
									<td><input type="number" step="0.01" min="0.01" name="items[<?php echo (int) $idx; ?>][qty]" class="ns-input js-ns-qty" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $item['qty'] ?? 1 ); ?>"></td>
									<td><input type="number" step="0.01" min="0" name="items[<?php echo (int) $idx; ?>][unit_price]" class="ns-input js-ns-price" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $item['unit_price'] ?? 0 ); ?>"></td>
									<td class="ns-item-subtotal-cell"><strong class="js-ns-line-total"><?php echo esc_html( NudoSign::format_money( ( (float) ( $item['qty'] ?? 1 ) ) * ( (float) ( $item['unit_price'] ?? 0 ) ) ) ); ?></strong></td>
									<td><?php if ( ! $is_locked ) : ?><button type="button" class="ns-icon-btn ns-icon-danger js-ns-remove-item">&times;</button><?php endif; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="ns-totals-box">
					<div class="ns-discount-controls">
						<label>Desconto</label>
						<div class="ns-discount-row">
							<select name="discount_type" id="ns-discount-type" class="ns-input" <?php disabled( $is_locked ); ?>>
								<option value="fixed" <?php selected( $is_edit ? $proposal->discount_type : 'fixed', 'fixed' ); ?>>Valor Fixo (<?php echo esc_html( $settings['currency_symbol'] ); ?>)</option>
								<option value="percent" <?php selected( $is_edit ? $proposal->discount_type : 'fixed', 'percent' ); ?>>Percentual (%)</option>
							</select>
							<input type="number" step="0.01" min="0" name="discount_value" id="ns-discount-value" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->discount_value : '0' ); ?>">
						</div>
					</div>
					<div class="ns-totals-summary">
						<div class="ns-total-line"><span>Subtotal</span><strong id="ns-summary-subtotal"><?php echo esc_html( NudoSign::format_money( $is_edit ? $proposal->subtotal : 0 ) ); ?></strong></div>
						<div class="ns-total-line ns-total-discount"><span>Desconto</span><strong id="ns-summary-discount">- <?php echo esc_html( NudoSign::format_money( 0 ) ); ?></strong></div>
						<div class="ns-total-line ns-total-grand"><span>Total</span><strong id="ns-summary-total"><?php echo esc_html( NudoSign::format_money( $is_edit ? $proposal->total : 0 ) ); ?></strong></div>
					</div>
				</div>
			</div>

			<?php do_action( 'nudosign_editor_extra_cards', $proposal, $meta, $is_locked ); ?>

			<div class="ns-card">
				<h2 class="ns-card-title">Condições Comerciais e Termos</h2>
				<div class="ns-form-grid">
					<div class="ns-field">
						<label>Prazo de Entrega / Início</label>
						<input type="text" name="delivery_time" id="ns-delivery-time" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->delivery_time : '' ); ?>">
					</div>
					<div class="ns-field">
						<label>Condições de Pagamento</label>
						<input type="text" name="payment_terms" id="ns-payment-terms" class="ns-input" <?php disabled( $is_locked ); ?> value="<?php echo esc_attr( $is_edit ? $proposal->payment_terms : '' ); ?>">
					</div>
				</div>
				<div class="ns-field" style="margin-top:14px;">
					<label>Termos e Condições</label>
					<textarea name="terms_text" id="ns-terms-text" rows="5" class="ns-input" <?php disabled( $is_locked ); ?>><?php echo esc_textarea( $is_edit ? $proposal->terms_text : $settings['default_terms'] ); ?></textarea>
				</div>
			</div>
		</div>

		<div class="ns-editor-side">
			<div class="ns-card">
				<h3 class="ns-card-title">Ações</h3>
				<?php if ( ! $is_locked ) : ?>
					<div class="ns-field">
						<label>Status</label>
						<select name="status" class="ns-input">
							<?php
							$statuses = array( 'draft' => 'Rascunho', 'sent' => 'Enviada', 'viewed' => 'Visualizada', 'revision' => 'Ajuste Solicitado', 'declined' => 'Recusada', 'expired' => 'Expirada' );
							$curr_st  = $is_edit ? $proposal->status : 'draft';
							foreach ( $statuses as $k => $lbl ) :
								?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $curr_st, $k ); ?>><?php echo esc_html( $lbl ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<button type="submit" class="ns-btn ns-btn-primary ns-btn-block">Salvar Proposta</button>
					<button type="submit" name="save_and_send" value="1" class="ns-btn ns-btn-accent ns-btn-block" style="margin-top:8px;">Salvar e Enviar por E-mail</button>
				<?php else : ?>
					<a href="<?php echo esc_url( $print_url ); ?>" target="_blank" rel="noopener" class="ns-btn ns-btn-primary ns-btn-block">Baixar PDF Assinado</a>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=nudosign&action=clone&id=' . (int) $proposal->id ), 'nudosign_clone_' . (int) $proposal->id ) ); ?>" class="ns-btn ns-btn-secondary ns-btn-block" style="margin-top:8px;">Duplicar Proposta</a>
				<?php endif; ?>

				<?php if ( $is_edit ) : ?>
					<hr class="ns-divider">
					<div class="ns-field">
						<label>Link Público para o Cliente</label>
						<input type="text" readonly class="ns-input ns-input-mono" value="<?php echo esc_attr( $public_url ); ?>" onclick="this.select();">
					</div>
					<?php
					$wa_msg = str_replace( array( '{cliente}', '{titulo}', '{link}', '{codigo}' ), array( $proposal->client_name ?: 'cliente', $proposal->title, $public_url, $proposal->code ), $settings['whatsapp_template'] );
					$wa_url = 'https://wa.me/' . preg_replace( '/\D+/', '', (string) $proposal->client_phone ) . '?text=' . rawurlencode( $wa_msg );
					?>
					<div class="ns-side-btn-row">
						<button type="button" class="ns-btn ns-btn-secondary ns-btn-sm js-ns-copy" data-copy="<?php echo esc_attr( $public_url ); ?>">Copiar Link</button>
						<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" class="ns-btn ns-btn-whatsapp ns-btn-sm">WhatsApp</a>
					</div>
				<?php endif; ?>
			</div>

			<?php do_action( 'nudosign_editor_sidebar_cards', $proposal, $meta, $is_locked ); ?>

			<?php if ( $is_locked ) : ?>
				<div class="ns-card ns-audit-card">
					<h3 class="ns-card-title">Certificado de Assinatura</h3>
					<dl class="ns-audit-dl">
						<dt>Signatário</dt>
						<dd><?php echo esc_html( $proposal->signer_name ); ?> (<?php echo esc_html( $proposal->signer_document ); ?>)</dd>
						<dt>Data/Hora &amp; IP</dt>
						<dd><?php echo esc_html( date_i18n( 'd/m/Y H:i:s', strtotime( $proposal->signed_at ) ) ); ?> &middot; <?php echo esc_html( $proposal->signer_ip ); ?></dd>
						<dt>Hash SHA-256</dt>
						<dd><code class="ns-hash"><?php echo esc_html( $proposal->document_hash ); ?></code></dd>
					</dl>
				</div>
			<?php endif; ?>

			<?php if ( $is_edit && ! empty( $events ) ) : ?>
				<div class="ns-card">
					<h3 class="ns-card-title">Histórico e Auditoria</h3>
					<ul class="ns-timeline">
						<?php foreach ( $events as $ev ) : ?>
							<li>
								<div class="ns-timeline-desc"><?php echo esc_html( $ev->description ); ?></div>
								<div class="ns-timeline-meta"><?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $ev->created_at ) ) ); ?><?php echo $ev->ip_address ? ' &middot; IP ' . esc_html( $ev->ip_address ) : ''; ?></div>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</form>
</div>
