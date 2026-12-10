<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$notice  = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
$err_msg = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';

$items = array();
if ( $editing && ! empty( $editing->items_json ) ) {
	$decoded = json_decode( (string) $editing->items_json, true );
	if ( is_array( $decoded ) ) {
		$items = $decoded;
	}
}
if ( empty( $items ) ) {
	$items = array( array( 'name' => '', 'description' => '', 'qty' => 1, 'unit_price' => 0 ) );
}
?>
<div class="wrap ns-wrap">
	<div class="ns-header">
		<div>
			<h1 class="ns-title">Templates de Proposta</h1>
			<p class="ns-subtitle">Crie modelos reutilizáveis para preencher propostas em 1 clique.</p>
		</div>
		<div class="ns-header-actions">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign' ) ); ?>" class="ns-btn ns-btn-secondary">Ver Propostas</a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign-templates' ) ); ?>" class="ns-btn ns-btn-primary">+ Novo Template</a>
		</div>
	</div>

	<?php if ( 'tpl_saved' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Template salvo com sucesso!</div>
	<?php elseif ( 'tpl_deleted' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Template excluído.</div>
	<?php elseif ( 'error' === $notice && $err_msg ) : ?>
		<div class="ns-alert ns-alert-warning"><?php echo esc_html( $err_msg ); ?></div>
	<?php endif; ?>

	<div class="ns-templates-grid">
		<div class="ns-card">
			<h2 class="ns-card-title">Modelos Salvos (<?php echo esc_html( (string) count( $templates ) ); ?>)</h2>
			<?php if ( empty( $templates ) ) : ?>
				<p class="ns-subtitle">Nenhum template cadastrado.</p>
			<?php else : ?>
				<ul class="ns-tpl-list">
					<?php foreach ( $templates as $tpl ) : ?>
						<li class="ns-tpl-item <?php echo ( $editing && (int) $editing->id === (int) $tpl->id ) ? 'is-active' : ''; ?>">
							<div>
								<strong><?php echo esc_html( $tpl->name ); ?></strong>
								<div class="ns-row-meta"><?php echo esc_html( $tpl->category ); ?></div>
							</div>
							<div class="ns-actions">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign-templates&edit_tpl=' . (int) $tpl->id ) ); ?>" class="ns-icon-btn" title="Editar">✏️</a>
								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=nudosign-templates&action=delete_tpl&id=' . (int) $tpl->id ), 'nudosign_delete_tpl_' . (int) $tpl->id ) ); ?>" class="ns-icon-btn ns-icon-danger" onclick="return confirm('Excluir este template?');" title="Excluir">🗑️</a>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="ns-card">
			<div class="ns-card-head-row" style="margin-bottom:16px;">
				<h2 class="ns-card-title">
					<?php echo $editing ? 'Editar Template: ' . esc_html( $editing->name ) : 'Criar Novo Template'; ?>
				</h2>
			</div>

			<form method="post">
				<?php wp_nonce_field( 'nudosign_save_template' ); ?>
				<input type="hidden" name="nudosign_action" value="save_template">
				<input type="hidden" name="template_id" value="<?php echo esc_attr( $editing ? (int) $editing->id : 0 ); ?>">

				<div class="ns-form-grid">
					<div class="ns-field">
						<label>Nome do Template *</label>
						<input type="text" name="name" class="ns-input" required value="<?php echo esc_attr( $editing ? $editing->name : '' ); ?>" placeholder="Ex: Consultoria Estratégica">
					</div>
					<div class="ns-field">
						<label>Categoria</label>
						<input type="text" name="category" class="ns-input" value="<?php echo esc_attr( $editing ? $editing->category : 'Serviços' ); ?>">
					</div>
				</div>
				<div class="ns-field" style="margin-top:14px;">
					<label>Introdução Padrão</label>
					<textarea name="intro_text" rows="3" class="ns-input"><?php echo esc_textarea( $editing ? $editing->intro_text : '' ); ?></textarea>
				</div>
				<div class="ns-field">
					<label>Escopo Padrão</label>
					<textarea name="scope_text" rows="4" class="ns-input"><?php echo esc_textarea( $editing ? $editing->scope_text : '' ); ?></textarea>
				</div>

				<div class="ns-card-head-row" style="margin-top:14px;">
					<label style="font-weight:600;">Itens Padrão</label>
					<button type="button" id="ns-add-item" class="ns-btn ns-btn-secondary ns-btn-sm">+ Adicionar Item</button>
				</div>
				<div class="ns-items-table-wrap">
					<table class="ns-items-table" id="ns-items-table">
						<thead><tr><th style="width:52%;">Serviço</th><th style="width:15%;">Qtd</th><th style="width:25%;">Valor</th><th style="width:8%;"></th></tr></thead>
						<tbody id="ns-items-body">
							<?php foreach ( $items as $idx => $item ) : ?>
								<tr class="ns-item-row">
									<td>
										<input type="text" name="items[<?php echo (int) $idx; ?>][name]" class="ns-input ns-item-name" value="<?php echo esc_attr( $item['name'] ?? '' ); ?>">
										<textarea name="items[<?php echo (int) $idx; ?>][description]" rows="2" class="ns-input ns-item-desc"><?php echo esc_textarea( $item['description'] ?? '' ); ?></textarea>
									</td>
									<td><input type="number" step="0.01" min="0.01" name="items[<?php echo (int) $idx; ?>][qty]" class="ns-input js-ns-qty" value="<?php echo esc_attr( $item['qty'] ?? 1 ); ?>"></td>
									<td><input type="number" step="0.01" min="0" name="items[<?php echo (int) $idx; ?>][unit_price]" class="ns-input js-ns-price" value="<?php echo esc_attr( $item['unit_price'] ?? 0 ); ?>"></td>
									<td><button type="button" class="ns-icon-btn ns-icon-danger js-ns-remove-item">&times;</button></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<div class="ns-form-grid" style="margin-top:14px;">
					<div class="ns-field"><label>Prazo Padrão</label><input type="text" name="delivery_time" class="ns-input" value="<?php echo esc_attr( $editing ? $editing->delivery_time : '' ); ?>"></div>
					<div class="ns-field"><label>Pagamento Padrão</label><input type="text" name="payment_terms" class="ns-input" value="<?php echo esc_attr( $editing ? $editing->payment_terms : '' ); ?>"></div>
				</div>
				<div class="ns-field" style="margin-top:14px;">
					<label>Termos e Condições</label>
					<textarea name="terms_text" rows="4" class="ns-input"><?php echo esc_textarea( $editing ? $editing->terms_text : $settings['default_terms'] ); ?></textarea>
				</div>

				<button type="submit" class="ns-btn ns-btn-primary">Salvar Template</button>
			</form>
		</div>
	</div>
</div>
