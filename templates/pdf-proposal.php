<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$primary         = esc_attr( $settings['primary_color'] );
$accent          = esc_attr( $settings['accent_color'] );
$is_signed       = in_array( $proposal->status, array( 'signed', 'partially_signed' ), true );
$discount_amount = max( 0, (float) $proposal->subtotal - (float) $proposal->total );

$pdf_css = '
@page { size: A4; margin: 14mm 15mm; }
* { box-sizing: border-box; }
body { margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; font-size: 12px; line-height: 1.55; background: #f1f5f9; }
.ns-print-toolbar { position: sticky; top: 0; background: #0f172a; color: #fff; padding: 12px 24px; display: flex; align-items: center; justify-content: space-between; z-index: 100; }
.ns-print-btn { background: ' . $accent . '; color: #fff; border: 0; padding: 9px 18px; border-radius: 7px; font-weight: 600; cursor: pointer; font-size: 13px; }
.ns-sheet { max-width: 210mm; margin: 24px auto; background: #fff; padding: 16mm; box-shadow: 0 4px 24px rgba(15,23,42,0.08); }
.ns-pdf-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid ' . $primary . '; padding-bottom: 14px; margin-bottom: 18px; }
.ns-pdf-logo { max-height: 44px; width: auto; }
.ns-pdf-company { font-size: 18px; font-weight: 700; color: ' . $primary . '; }
.ns-pdf-code { text-align: right; font-size: 11px; color: #475569; }
.ns-pdf-code strong { display: block; font-size: 14px; color: #0f172a; }
h1 { font-size: 20px; margin: 0 0 14px; color: #0f172a; }
h2 { font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: ' . $primary . '; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin: 20px 0 10px; }
.ns-pdf-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; background: #f8fafc; padding: 12px 14px; border-radius: 6px; margin-bottom: 16px; }
.ns-pdf-grid span { display: block; font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 600; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th { text-align: left; background: #f8fafc; border-bottom: 1px solid #cbd5e1; padding: 8px; font-size: 11px; color: #475569; }
td { border-bottom: 1px solid #e2e8f0; padding: 8px; vertical-align: top; }
.num { text-align: right; white-space: nowrap; }
.totals { width: 260px; margin-left: auto; margin-top: 12px; }
.totals-row { display: flex; justify-content: space-between; padding: 4px 0; }
.totals-grand { border-top: 2px solid #0f172a; margin-top: 6px; padding-top: 8px; font-size: 15px; font-weight: 700; }
.sig-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 12px; }
.sig-card { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; background: #fff; page-break-inside: avoid; }
.sig-card-label { font-size: 10px; text-transform: uppercase; color: #64748b; font-weight: 700; margin-bottom: 6px; }
.cert { border: 1.5px solid #16a34a; background: #f0fdf4; border-radius: 8px; padding: 14px; margin-top: 20px; page-break-inside: avoid; }
.cert-title { font-weight: 700; color: #166534; font-size: 12.5px; margin-bottom: 10px; }
.cert-flex { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; margin-top: 12px; padding-top: 10px; border-top: 1px solid #bbf7d0; }
.sig-img { max-height: 62px; margin-bottom: 6px; display: block; }
.sig-typed { font-family: Georgia, serif; font-style: italic; font-size: 24px; color: #0f172a; line-height: 1.2; margin-bottom: 6px; }
.hash { font-family: monospace; font-size: 9.5px; word-break: break-all; background: #fff; padding: 4px 6px; border-radius: 4px; display: block; margin-top: 3px; border: 1px solid #dcfce7; }
@media print {
	body { background: #fff; }
	.ns-print-toolbar { display: none !important; }
	.ns-sheet { margin: 0; padding: 0; box-shadow: none; max-width: 100%; }
}
';
wp_register_style( 'nudosign-pdf', false, array(), NUDOSIGN_VERSION );
wp_add_inline_style( 'nudosign-pdf', $pdf_css );
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
	<meta charset="UTF-8">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $proposal->code . ' — ' . $proposal->title ); ?></title>
	<?php wp_print_styles( array( 'nudosign-pdf' ) ); ?>
</head>
<body>
	<div class="ns-print-toolbar">
		<div><strong><?php echo esc_html( $proposal->code ); ?></strong> &mdash; Use "Salvar como PDF" na janela de impressão</div>
		<button type="button" class="ns-print-btn" onclick="window.print();">Imprimir / Salvar PDF</button>
	</div>

	<div class="ns-sheet">
		<div class="ns-pdf-head">
			<div>
				<?php if ( ! empty( $settings['logo_url'] ) ) : ?>
					<img src="<?php echo esc_url( $settings['logo_url'] ); ?>" alt="" class="ns-pdf-logo">
				<?php else : ?>
					<div class="ns-pdf-company"><?php echo esc_html( $settings['company_name'] ); ?></div>
				<?php endif; ?>
				<div style="font-size:11px;color:#475569;margin-top:4px;">
					<?php echo esc_html( $settings['company_name'] ); ?>
					<?php echo ! empty( $settings['company_document'] ) ? ' &middot; ' . esc_html( $settings['company_document'] ) : ''; ?>
					<?php echo ! empty( $settings['company_email'] ) ? '<br>' . esc_html( $settings['company_email'] ) : ''; ?>
					<?php echo ! empty( $settings['company_phone'] ) ? ' &middot; ' . esc_html( $settings['company_phone'] ) : ''; ?>
				</div>
			</div>
			<div class="ns-pdf-code">
				<strong><?php echo esc_html( $proposal->code ); ?></strong>
				Emissão: <?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $proposal->created_at ) ) ); ?><br>
				<?php if ( ! empty( $proposal->valid_until ) ) : ?>
					Validade: <?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $proposal->valid_until ) ) ); ?>
				<?php endif; ?>
			</div>
		</div>

		<h1><?php echo esc_html( $proposal->title ); ?></h1>

		<div class="ns-pdf-grid">
			<div>
				<span>Cliente</span>
				<strong><?php echo esc_html( $proposal->client_company ?: $proposal->client_name ); ?></strong><br>
				<?php echo ! empty( $proposal->client_document ) ? 'Doc: ' . esc_html( $proposal->client_document ) . '<br>' : ''; ?>
				<?php echo esc_html( $proposal->client_email ); ?>
			</div>
			<div>
				<span>Condições</span>
				<?php echo ! empty( $proposal->delivery_time ) ? '<strong>Prazo:</strong> ' . esc_html( $proposal->delivery_time ) . '<br>' : ''; ?>
				<?php echo ! empty( $proposal->payment_terms ) ? '<strong>Pagamento:</strong> ' . esc_html( NudoSign::render_text( $proposal->payment_terms, $proposal, $settings ) ) : ''; ?>
			</div>
		</div>

		<?php if ( ! empty( trim( (string) $proposal->intro_text ) ) ) : ?>
			<h2>Apresentação</h2>
			<div><?php echo wp_kses_post( wpautop( NudoSign::render_text( $proposal->intro_text, $proposal, $settings ) ) ); ?></div>
		<?php endif; ?>

		<?php if ( ! empty( trim( (string) $proposal->scope_text ) ) ) : ?>
			<h2>Escopo e Entregáveis</h2>
			<div><?php echo wp_kses_post( wpautop( NudoSign::render_text( $proposal->scope_text, $proposal, $settings ) ) ); ?></div>
		<?php endif; ?>

		<h2>Investimento</h2>
		<table>
			<thead><tr><th>Serviço / Descrição</th><th class="num">Qtd</th><th class="num">Unitário</th><th class="num">Subtotal</th></tr></thead>
			<tbody>
				<?php foreach ( $items as $item ) : ?>
					<?php
					$itype = $item['item_type'] ?? 'required';
					$isel  = isset( $item['selected'] ) ? (int) $item['selected'] : 1;
					if ( 'required' !== $itype && 1 !== $isel ) {
						continue;
					}
					$qty   = (float) ( $item['qty'] ?? 1 );
					$price = (float) ( $item['unit_price'] ?? 0 );
					?>
					<tr>
						<td><strong><?php echo esc_html( $item['name'] ?? '' ); ?></strong><?php echo ! empty( $item['description'] ) ? '<div style="color:#475569;font-size:11px;">' . nl2br( esc_html( $item['description'] ) ) . '</div>' : ''; ?></td>
						<td class="num"><?php echo esc_html( rtrim( rtrim( number_format( $qty, 2, ',', '.' ), '0' ), ',' ) ); ?></td>
						<td class="num"><?php echo esc_html( NudoSign::format_money( $price ) ); ?></td>
						<td class="num"><strong><?php echo esc_html( NudoSign::format_money( $qty * $price ) ); ?></strong></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="totals">
			<div class="totals-row"><span>Subtotal</span><span><?php echo esc_html( NudoSign::format_money( $proposal->subtotal ) ); ?></span></div>
			<?php if ( $discount_amount > 0 ) : ?>
				<div class="totals-row" style="color:#b91c1c;"><span>Desconto</span><span>- <?php echo esc_html( NudoSign::format_money( $discount_amount ) ); ?></span></div>
			<?php endif; ?>
			<div class="totals-row totals-grand"><span>Total</span><span><?php echo esc_html( NudoSign::format_money( $proposal->total ) ); ?></span></div>
		</div>

		<?php if ( ! empty( trim( (string) $proposal->terms_text ) ) ) : ?>
			<h2>Termos e Condições</h2>
			<div style="font-size:11px;color:#334155;"><?php echo nl2br( esc_html( NudoSign::render_text( $proposal->terms_text, $proposal, $settings ) ) ); ?></div>
		<?php endif; ?>

		<?php
		$custom_pdf_cert = apply_filters( 'nudosign_render_pdf_certificate', false, $proposal, $meta, $settings );
		if ( ! $custom_pdf_cert && $is_signed ) :
			?>
			<div class="cert">
				<div class="cert-title">&#10003; CERTIFICADO DE ASSINATURA ELETRÔNICA (MP 2.200-2/2001 &amp; LEI 14.063/2020)</div>
				<?php if ( 'draw' === $proposal->signature_type && 0 === strpos( (string) $proposal->signature_data, 'data:image/png;base64,' ) ) : ?>
					<img src="<?php echo esc_attr( $proposal->signature_data ); ?>" alt="Assinatura" class="sig-img">
				<?php else : ?>
					<div class="sig-typed"><?php echo esc_html( $proposal->signature_data ); ?></div>
				<?php endif; ?>
				<div><strong>Signatário:</strong> <?php echo esc_html( $proposal->signer_name ); ?> &middot; <strong>CPF/CNPJ:</strong> <?php echo esc_html( $proposal->signer_document ); ?></div>
				<div><strong>Data/Hora:</strong> <?php echo esc_html( date_i18n( 'd/m/Y H:i:s', strtotime( $proposal->signed_at ) ) ); ?> &middot; <strong>IP:</strong> <?php echo esc_html( $proposal->signer_ip ); ?></div>
				<div style="margin-top:6px;"><strong>Hash SHA-256:</strong><code class="hash"><?php echo esc_html( $proposal->document_hash ); ?></code></div>
			</div>
		<?php endif; ?>
	</div>
</body>
</html>
