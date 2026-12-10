<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$notice  = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
$err_msg = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';
?>
<div class="wrap ns-wrap">
	<div class="ns-header">
		<div>
			<h1 class="ns-title" style="display:flex;align-items:center;gap:10px;">
				<img src="<?php echo esc_url( NUDOSIGN_URL . 'assets/images/nudo-icon.png' ); ?>" alt="Nudo Agency" style="width:30px;height:30px;border-radius:7px;">
				<span>NudoSign</span>
			</h1>
			<p class="ns-subtitle"><?php esc_html_e( 'Gerencie, envie e acompanhe assinaturas digitais diretamente no seu WordPress.', 'nudosign' ); ?></p>
		</div>
		<div class="ns-header-actions">
			<?php do_action( 'nudosign_dashboard_header_actions', $status, $search, $seller_id ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign-templates' ) ); ?>" class="ns-btn ns-btn-secondary"><?php esc_html_e( 'Templates', 'nudosign' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign-editor' ) ); ?>" class="ns-btn ns-btn-primary">+ <?php esc_html_e( 'Nova Proposta', 'nudosign' ); ?></a>
		</div>
	</div>

	<?php if ( 'deleted' === $notice ) : ?>
		<div class="ns-alert ns-alert-success"><?php esc_html_e( 'Proposta excluída com sucesso.', 'nudosign' ); ?></div>
	<?php elseif ( 'wizard_done' === $notice ) : ?>
		<div class="ns-alert ns-alert-success">Configuração inicial concluída! Seu NudoSign já está pronto para enviar propostas.</div>
	<?php elseif ( 'error' === $notice && $err_msg ) : ?>
		<div class="ns-alert ns-alert-danger"><?php echo esc_html( $err_msg ); ?></div>
	<?php endif; ?>

	<div class="ns-kpi-grid">
		<div class="ns-kpi-card">
			<span class="ns-kpi-label"><?php esc_html_e( 'Total de Propostas', 'nudosign' ); ?></span>
			<strong class="ns-kpi-value"><?php echo esc_html( (string) $stats['total_count'] ); ?></strong>
			<span class="ns-kpi-meta"><?php echo esc_html( (string) $stats['open_count'] ); ?> em negociação</span>
		</div>
		<div class="ns-kpi-card">
			<span class="ns-kpi-label"><?php esc_html_e( 'Em Aberto', 'nudosign' ); ?></span>
			<strong class="ns-kpi-value"><?php echo esc_html( NudoSign::format_money( $stats['open_value'] ) ); ?></strong>
			<span class="ns-kpi-meta"><?php esc_html_e( 'Aguardando assinatura', 'nudosign' ); ?></span>
		</div>
		<div class="ns-kpi-card ns-kpi-highlight">
			<span class="ns-kpi-label"><?php esc_html_e( 'Fechadas / Assinadas', 'nudosign' ); ?></span>
			<strong class="ns-kpi-value"><?php echo esc_html( NudoSign::format_money( $stats['signed_value'] ) ); ?></strong>
			<span class="ns-kpi-meta"><?php echo esc_html( (string) $stats['signed_count'] ); ?> propostas aprovadas</span>
		</div>
		<div class="ns-kpi-card">
			<span class="ns-kpi-label"><?php esc_html_e( 'Taxa de Conversão', 'nudosign' ); ?></span>
			<strong class="ns-kpi-value"><?php echo esc_html( number_format( $stats['conversion'], 1, ',', '.' ) ); ?>%</strong>
			<span class="ns-kpi-meta"><?php esc_html_e( 'Sobre propostas enviadas', 'nudosign' ); ?></span>
		</div>
	</div>

	<?php do_action( 'nudosign_dashboard_after_kpis', $is_manager, $seller_id ); ?>

	<div class="ns-card">
		<div class="ns-toolbar">
			<div class="ns-tabs">
				<?php
				$tabs = array(
					'all'              => 'Todas',
					'draft'            => 'Rascunhos',
					'sent'             => 'Enviadas',
					'viewed'           => 'Visualizadas',
					'partially_signed' => 'Parc. Assinadas',
					'signed'           => 'Assinadas',
					'revision'         => 'Ajustes',
					'declined'         => 'Recusadas',
				);
				foreach ( $tabs as $key => $label ) :
					$active = ( $status === $key ) ? 'is-active' : '';
					$url    = add_query_arg( array( 'page' => 'nudosign', 'status' => $key ), admin_url( 'admin.php' ) );
					?>
					<a href="<?php echo esc_url( $url ); ?>" class="ns-tab <?php echo esc_attr( $active ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</div>

			<form method="get" class="ns-search-form">
				<input type="hidden" name="page" value="nudosign">
				<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>">
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Buscar por cliente, empresa ou código..." class="ns-input">
				<button type="submit" class="ns-btn ns-btn-secondary">Buscar</button>
			</form>
		</div>

		<?php if ( empty( $proposals ) ) : ?>
			<div class="ns-empty">
				<div class="ns-empty-icon">📄</div>
				<h3>Nenhuma proposta encontrada</h3>
				<p>Crie sua primeira proposta comercial usando um template pronto ou do zero.</p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=nudosign-editor' ) ); ?>" class="ns-btn ns-btn-primary">+ Criar Primeira Proposta</a>
			</div>
		<?php else : ?>
			<div class="ns-table-wrap">
				<table class="ns-table">
					<thead>
						<tr>
							<th>Código &amp; Proposta</th>
							<th>Cliente</th>
							<th>Valor</th>
							<th>Status</th>
							<th>Visualizações</th>
							<th>Validade</th>
							<th class="ns-text-right">Ações</th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $proposals as $prop ) :
							$badge      = NudoSign::get_status_meta( $prop->status );
							$public_url = NudoSign::get_proposal_url( $prop->token );
							$print_url  = add_query_arg( 'print', '1', $public_url );
							$edit_url   = admin_url( 'admin.php?page=nudosign-editor&id=' . (int) $prop->id );
							$clone_url  = wp_nonce_url( admin_url( 'admin.php?page=nudosign&action=clone&id=' . (int) $prop->id ), 'nudosign_clone_' . (int) $prop->id );
							$delete_url = wp_nonce_url( admin_url( 'admin.php?page=nudosign&action=delete&id=' . (int) $prop->id ), 'nudosign_delete_' . (int) $prop->id );

							$wa_msg = str_replace(
								array( '{cliente}', '{titulo}', '{link}', '{codigo}' ),
								array( $prop->client_name ?: 'cliente', $prop->title, $public_url, $prop->code ),
								$settings['whatsapp_template']
							);
							$wa_phone = preg_replace( '/\D+/', '', (string) $prop->client_phone );
							$wa_url   = 'https://wa.me/' . $wa_phone . '?text=' . rawurlencode( $wa_msg );
							?>
							<tr>
								<td>
									<a href="<?php echo esc_url( $edit_url ); ?>" class="ns-row-title"><?php echo esc_html( $prop->title ); ?></a>
									<div class="ns-row-meta"><?php echo esc_html( $prop->code ); ?> &middot; Criada em <?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $prop->created_at ) ) ); ?></div>
								</td>
								<td>
									<div class="ns-client-name"><?php echo esc_html( $prop->client_name ?: '—' ); ?></div>
									<div class="ns-row-meta"><?php echo esc_html( $prop->client_company ?: $prop->client_email ); ?></div>
								</td>
								<td><strong class="ns-money"><?php echo esc_html( NudoSign::format_money( $prop->total ) ); ?></strong></td>
								<td>
									<span class="ns-badge <?php echo esc_attr( $badge['class'] ); ?>"><?php echo esc_html( $badge['label'] ); ?></span>
									<?php if ( 'signed' === $prop->status && ! empty( $prop->signed_at ) ) : ?>
										<div class="ns-row-meta"><?php echo esc_html( date_i18n( 'd/m/Y H:i', strtotime( $prop->signed_at ) ) ); ?></div>
									<?php endif; ?>
								</td>
								<td>
									<span><?php echo esc_html( (string) (int) $prop->views_count ); ?>x</span>
									<?php if ( ! empty( $prop->last_viewed_at ) ) : ?>
										<div class="ns-row-meta">Última: <?php echo esc_html( date_i18n( 'd/m H:i', strtotime( $prop->last_viewed_at ) ) ); ?></div>
									<?php endif; ?>
								</td>
								<td><?php echo ! empty( $prop->valid_until ) ? esc_html( date_i18n( 'd/m/Y', strtotime( $prop->valid_until ) ) ) : '—'; ?></td>
								<td class="ns-text-right">
									<div class="ns-actions">
										<button type="button" class="ns-icon-btn js-ns-copy" data-copy="<?php echo esc_attr( $public_url ); ?>" title="Copiar link">🔗</button>
										<a href="<?php echo esc_url( $wa_url ); ?>" target="_blank" rel="noopener" class="ns-icon-btn" title="WhatsApp">💬</a>
										<a href="<?php echo esc_url( add_query_arg( 'preview', '1', $public_url ) ); ?>" target="_blank" rel="noopener" class="ns-icon-btn" title="Visualizar">👁️</a>
										<a href="<?php echo esc_url( $print_url ); ?>" target="_blank" rel="noopener" class="ns-icon-btn" title="PDF / Imprimir">🖨️</a>
										<a href="<?php echo esc_url( $edit_url ); ?>" class="ns-icon-btn" title="Editar">✏️</a>
										<a href="<?php echo esc_url( $clone_url ); ?>" class="ns-icon-btn" title="Duplicar">📋</a>
										<a href="<?php echo esc_url( $delete_url ); ?>" class="ns-icon-btn ns-icon-danger" onclick="return confirm('Excluir esta proposta?');" title="Excluir">🗑️</a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>
