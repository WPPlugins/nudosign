(function ($) {
	'use strict';

	function formatMoney(val) {
		var symbol = (window.nudoSignAdmin && nudoSignAdmin.currencySymbol) ? nudoSignAdmin.currencySymbol : 'R$';
		var num = isNaN(val) ? 0 : Number(val);
		return symbol + ' ' + num.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	}

	function reindexItems() {
		$('#ns-items-body .ns-item-row').each(function (idx) {
			$(this).find('[name]').each(function () {
				var name = $(this).attr('name');
				if (name) {
					$(this).attr('name', name.replace(/items\[\d+\]/, 'items[' + idx + ']'));
				}
			});
		});
	}

	function recalcTotals() {
		var subtotal = 0;
		$('#ns-items-body .ns-item-row').each(function () {
			var $row = $(this);
			var qty = parseFloat($row.find('.js-ns-qty').val()) || 0;
			var price = parseFloat($row.find('.js-ns-price').val()) || 0;
			var line = Math.max(0, qty * price);
			$row.find('.js-ns-line-total').text(formatMoney(line));

			var itype = $row.find('.js-ns-item-type').val() || 'required';
			var isSel = $row.find('.js-ns-item-sel').length ? $row.find('.js-ns-item-sel').is(':checked') : true;
			if (itype === 'required' || isSel) {
				subtotal += line;
			}
		});

		var discType = $('#ns-discount-type').val() || 'fixed';
		var discVal = parseFloat($('#ns-discount-value').val()) || 0;
		var discAmount = 0;

		if (discType === 'percent') {
			discAmount = subtotal * (Math.min(100, Math.max(0, discVal)) / 100);
		} else {
			discAmount = Math.min(subtotal, Math.max(0, discVal));
		}

		var total = Math.max(0, subtotal - discAmount);

		$('#ns-summary-subtotal').text(formatMoney(subtotal));
		$('#ns-summary-discount').text('- ' + formatMoney(discAmount));
		$('#ns-summary-total').text(formatMoney(total));
	}

	function buildItemRow(idx, item, isProposalEditor) {
		var name = (item && item.name) ? item.name : '';
		var desc = (item && item.description) ? item.description : '';
		var qty = (item && item.qty) ? item.qty : 1;
		var price = (item && item.unit_price) ? item.unit_price : 0;
		var itype = (item && item.item_type) ? item.item_type : 'required';
		var isel = (item && typeof item.selected !== 'undefined') ? Number(item.selected) === 1 : true;

		var html = '<tr class="ns-item-row">'
			+ '<td>'
			+ '<input type="text" name="items[' + idx + '][name]" class="ns-input ns-item-name" placeholder="Nome do serviço ou plano">'
			+ '<textarea name="items[' + idx + '][description]" rows="2" class="ns-input ns-item-desc" placeholder="Detalhes breves do item (opcional)"></textarea>'
			+ '</td>';

		if (isProposalEditor) {
			html += '<td>'
				+ '<select name="items[' + idx + '][item_type]" class="ns-input js-ns-item-type">'
				+ '<option value="required">Obrigatório</option>'
				+ '<option value="optional">Opcional (Checkbox)</option>'
				+ '<option value="package">Pacote (Escolha 1)</option>'
				+ '</select>'
				+ '<label class="ns-check-label" style="margin-top:6px;font-size:11.5px;">'
				+ '<input type="checkbox" name="items[' + idx + '][selected]" value="1" class="js-ns-item-sel"> Pré-selecionado'
				+ '</label></td>';
		}

		html += '<td><input type="number" step="0.01" min="0.01" name="items[' + idx + '][qty]" class="ns-input js-ns-qty"></td>'
			+ '<td><input type="number" step="0.01" min="0" name="items[' + idx + '][unit_price]" class="ns-input js-ns-price"></td>';

		if (isProposalEditor) {
			html += '<td class="ns-item-subtotal-cell"><strong class="js-ns-line-total"></strong></td>';
		}

		html += '<td><button type="button" class="ns-icon-btn ns-icon-danger js-ns-remove-item" title="Remover item">&times;</button></td></tr>';

		var $row = $(html);
		$row.find('.ns-item-name').val(name);
		$row.find('.ns-item-desc').val(desc);
		$row.find('.js-ns-qty').val(qty);
		$row.find('.js-ns-price').val(price);
		if (isProposalEditor) {
			$row.find('.js-ns-item-type').val(itype);
			$row.find('.js-ns-item-sel').prop('checked', isel);
		}
		return $row;
	}

	$(document).ready(function () {
		var isProposalEditor = $('#ns-proposal-form').length > 0;

		if ($('#ns-items-table').length) {
			recalcTotals();
		}

		$('#ns-add-item').on('click', function () {
			var $body = $('#ns-items-body');
			var idx = $body.find('.ns-item-row').length;
			$body.append(buildItemRow(idx, null, isProposalEditor));
			recalcTotals();
		});

		// Inserir item direto do Catálogo.
		$('#ns-insert-catalog').on('click', function () {
			var catId = $('#ns-catalog-select').val();
			if (!catId || !window.nudoSignAdmin || !nudoSignAdmin.catalog || !nudoSignAdmin.catalog[catId]) {
				return;
			}
			var item = nudoSignAdmin.catalog[catId];
			var $body = $('#ns-items-body');
			var $first = $body.find('.ns-item-row').first();
			// Se houver apenas 1 linha vazia, preenche ela.
			if ($body.find('.ns-item-row').length === 1 && !$first.find('.ns-item-name').val()) {
				$first.find('.ns-item-name').val(item.name);
				$first.find('.ns-item-desc').val(item.description || '');
				$first.find('.js-ns-qty').val(1);
				$first.find('.js-ns-price').val(item.unit_price || 0);
			} else {
				var idx = $body.find('.ns-item-row').length;
				$body.append(buildItemRow(idx, {
					name: item.name,
					description: item.description,
					qty: 1,
					unit_price: item.unit_price,
					item_type: 'required',
					selected: 1
				}, isProposalEditor));
			}
			$('#ns-catalog-select').val('');
			recalcTotals();
		});

		$(document).on('click', '.js-ns-remove-item', function () {
			var $rows = $('#ns-items-body .ns-item-row');
			if ($rows.length <= 1) {
				$rows.find('input[type="text"], textarea').val('');
				$rows.find('.js-ns-qty').val(1);
				$rows.find('.js-ns-price').val(0);
			} else {
				$(this).closest('.ns-item-row').remove();
			}
			reindexItems();
			recalcTotals();
		});

		$(document).on('input change', '.js-ns-qty, .js-ns-price, .js-ns-item-type, .js-ns-item-sel, #ns-discount-type, #ns-discount-value', recalcTotals);

		// Repeaters: Cronograma, Anexos e Depoimentos.
		$('#ns-add-timeline').on('click', function () {
			var idx = $('#ns-timeline-list .ns-timeline-row').length;
			$('#ns-timeline-list').append(
				'<div class="ns-repeater-row ns-timeline-row">'
				+ '<input type="text" name="timeline[' + idx + '][title]" class="ns-input" placeholder="Ex: Fase ' + (idx + 1) + ' — Execução">'
				+ '<input type="text" name="timeline[' + idx + '][duration]" class="ns-input" placeholder="Ex: Semana ' + (idx + 1) + '">'
				+ '<input type="text" name="timeline[' + idx + '][description]" class="ns-input" placeholder="Breve descrição da etapa">'
				+ '<button type="button" class="ns-icon-btn ns-icon-danger js-ns-remove-rep">&times;</button>'
				+ '</div>'
			);
		});

		$('#ns-add-attachment').on('click', function (e) {
			e.preventDefault();
			var frame = wp.media({
				title: 'Selecionar Anexo para a Proposta',
				button: { text: 'Anexar à Proposta' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				var idx = $('#ns-attachments-list .ns-att-row').length;
				var $row = $(
					'<div class="ns-repeater-row ns-att-row">'
					+ '<input type="text" name="attachments[' + idx + '][name]" class="ns-input" placeholder="Nome do arquivo">'
					+ '<input type="url" name="attachments[' + idx + '][url]" class="ns-input" placeholder="https://...">'
					+ '<button type="button" class="ns-icon-btn ns-icon-danger js-ns-remove-rep">&times;</button>'
					+ '</div>'
				);
				$row.find('input[type="text"]').val(att.title || att.filename || 'Documento Anexo');
				$row.find('input[type="url"]').val(att.url);
				$('#ns-attachments-list').append($row);
			});
			frame.open();
		});

		$('#ns-add-testimonial').on('click', function () {
			var idx = $('#ns-testimonials-list .ns-tm-row').length;
			$('#ns-testimonials-list').append(
				'<div class="ns-repeater-row ns-tm-row">'
				+ '<input type="text" name="testimonials[' + idx + '][author]" class="ns-input" placeholder="Nome do cliente">'
				+ '<input type="text" name="testimonials[' + idx + '][company]" class="ns-input" placeholder="Empresa / Cargo">'
				+ '<input type="text" name="testimonials[' + idx + '][text]" class="ns-input" placeholder="Depoimento curto...">'
				+ '<button type="button" class="ns-icon-btn ns-icon-danger js-ns-remove-rep">&times;</button>'
				+ '</div>'
			);
		});

		$(document).on('click', '.js-ns-remove-rep', function () {
			$(this).closest('.ns-repeater-row').remove();
		});

		// Aplicar template via AJAX.
		$('#ns-apply-template').on('click', function () {
			var tplId = $('#ns-template-select').val();
			if (!tplId) return;
			var $btn = $(this);
			$btn.prop('disabled', true).text('Aplicando...');

			$.post(nudoSignAdmin.ajaxUrl, {
				action: 'nudosign_get_template',
				nonce: nudoSignAdmin.nonce,
				template_id: tplId
			}).done(function (res) {
				if (!res || !res.success) {
					alert((res && res.data && res.data.message) || 'Erro ao carregar template.');
					return;
				}
				var d = res.data;
				$('#ns-intro-text').val(d.intro_text || '');
				$('#ns-scope-text').val(d.scope_text || '');
				$('#ns-payment-terms').val(d.payment_terms || '');
				$('#ns-delivery-time').val(d.delivery_time || '');
				if (d.terms_text) $('#ns-terms-text').val(d.terms_text);

				if (Array.isArray(d.items) && d.items.length) {
					var $body = $('#ns-items-body').empty();
					d.items.forEach(function (item, idx) {
						$body.append(buildItemRow(idx, item, isProposalEditor));
					});
					recalcTotals();
				}
			}).always(function () {
				$btn.prop('disabled', false).text('Aplicar');
			});
		});

		// Copiar link público.
		$(document).on('click', '.js-ns-copy', function () {
			var text = $(this).data('copy');
			var $btn = $(this);
			var orig = $btn.html();
			function done() {
				$btn.text('✓');
				setTimeout(function () { $btn.html(orig); }, 1400);
			}
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(text).then(done);
			} else {
				var $tmp = $('<input>').val(text).appendTo('body').select();
				document.execCommand('copy');
				$tmp.remove();
				done();
			}
		});

		// Media Uploads nas Configurações.
		function bindMedia(btnSel, inputSel, title) {
			$(btnSel).on('click', function (e) {
				e.preventDefault();
				var frame = wp.media({ title: title, button: { text: 'Selecionar' }, multiple: false });
				frame.on('select', function () {
					var attachment = frame.state().get('selection').first().toJSON();
					$(inputSel).val(attachment.url);
				});
				frame.open();
			});
		}
		bindMedia('#ns-upload-logo', '#ns-logo-url', 'Selecionar Logo da Empresa');
		bindMedia('#ns-upload-cover', '#ns-cover-url', 'Selecionar Imagem de Capa');
		bindMedia('#ns-upload-issuer-sig', '#ns-issuer-sig-url', 'Selecionar Imagem da Assinatura do Emissor');

		$('#ns-issuer-sig-type').on('change', function () {
			var isImg = $(this).val() === 'image';
			$('#ns-issuer-sig-text-wrap').toggle(!isImg);
			$('#ns-issuer-sig-url-wrap').toggle(isImg);
		});

		// Botão Testar Envio de E-mail (SMTP).
		$('#ns-send-test-email').on('click', function () {
			var $btn = $(this);
			var $res = $('#ns-test-email-result');
			var to = $('#ns-test-email-input').val();
			if (!to) return;

			$btn.prop('disabled', true).text('Enviando teste...');
			$res.html('');

			$.post(nudoSignAdmin.ajaxUrl, {
				action: 'nudosign_test_email',
				nonce: nudoSignAdmin.nonce,
				test_email: to
			}).done(function (r) {
				if (r && r.success) {
					$res.html('<span style="color:#15803d;font-weight:600;">&#10003; ' + r.data.message + '</span>');
				} else {
					$res.html('<span style="color:#dc2626;font-weight:600;">&times; ' + ((r && r.data && r.data.message) || 'Falha ao enviar.') + '</span>');
				}
			}).fail(function () {
				$res.html('<span style="color:#dc2626;font-weight:600;">&times; Erro de comunicação com o servidor.</span>');
			}).always(function () {
				$btn.prop('disabled', false).text('Enviar E-mail de Teste');
			});
		});

		// Assistente de Configuração Inicial (Setup Wizard).
		if ($('.ns-wizard-pane').length) {
			function goWizardStep(n) {
				$('.ns-wizard-pane').each(function () {
					$(this).toggleClass('is-active', String($(this).attr('data-pane')) === String(n));
				});
				$('.ns-wstep').each(function () {
					var idx = parseInt($(this).attr('data-step'), 10);
					$(this).toggleClass('is-active', idx === Number(n));
					$(this).toggleClass('is-done', idx < Number(n));
				});
			}
			$(document).on('click', '.js-ns-wiz-next', function () {
				goWizardStep($(this).attr('data-next'));
			});
			$('#ns-wiz-primary').on('input', function () {
				$('#ns-wiz-preview').css('background', $(this).val());
			});
			$('#ns-wiz-accent').on('input', function () {
				$('#ns-wiz-prev-btn').css('background', $(this).val());
			});
			$('#ns-wiz-company').on('input', function () {
				$('#ns-wiz-prev-name').text($(this).val() || 'Sua Empresa');
			});
		}
	});
})(jQuery);
