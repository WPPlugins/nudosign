(function () {
	'use strict';

	var cfg = window.nudoSignPublic || {};
	var sigMode = 'draw';
	var hasDrawn = false;

	function formatMoney(val) {
		var symbol = cfg.currencySymbol || 'R$';
		var num = isNaN(val) ? 0 : Number(val);
		return symbol + ' ' + num.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
	}

	// Recálculo interativo para Pacotes Selecionáveis e Itens Opcionais (Upsell).
	function getSelectedInteractiveIndices() {
		var ids = [];
		document.querySelectorAll('.js-ns-interactive-item').forEach(function (el) {
			if (el.checked) {
				ids.push(parseInt(el.getAttribute('data-idx'), 10));
			}
		});
		return ids;
	}

	function recalcInteractiveTotals() {
		var interactive = document.querySelectorAll('.js-ns-interactive-item');
		if (!interactive.length) return;

		var subtotal = 0;
		document.querySelectorAll('.js-ns-required-row').forEach(function (tr) {
			subtotal += parseFloat(tr.getAttribute('data-subtotal')) || 0;
		});

		interactive.forEach(function (el) {
			var card = el.closest('.ns-pkg-card, .ns-opt-row');
			if (card) {
				card.classList.toggle('is-selected', !!el.checked);
			}
			if (el.checked) {
				subtotal += parseFloat(el.getAttribute('data-subtotal')) || 0;
			}
		});

		var discVal = parseFloat(cfg.discountValue) || 0;
		var discAmount = 0;
		if (cfg.discountType === 'percent') {
			discAmount = subtotal * (Math.min(100, Math.max(0, discVal)) / 100);
		} else {
			discAmount = Math.min(subtotal, Math.max(0, discVal));
		}

		var total = Math.max(0, subtotal - discAmount);

		var subEl = document.getElementById('ns-live-subtotal');
		if (subEl) subEl.textContent = formatMoney(subtotal);

		var discRow = document.getElementById('ns-live-discount-row');
		var discEl = document.getElementById('ns-live-discount');
		if (discRow && discEl) {
			discRow.style.display = discAmount > 0 ? 'flex' : 'none';
			discEl.textContent = '- ' + formatMoney(discAmount);
		}

		document.querySelectorAll('.js-ns-live-total').forEach(function (el) {
			el.textContent = formatMoney(total);
		});
	}

	document.querySelectorAll('.js-ns-interactive-item').forEach(function (el) {
		el.addEventListener('change', recalcInteractiveTotals);
	});

	// Máscara automática de CPF / CNPJ.
	function formatCpfCnpj(val) {
		var d = val.replace(/\D/g, '').slice(0, 14);
		if (d.length <= 11) {
			d = d.replace(/(\d{3})(\d)/, '$1.$2');
			d = d.replace(/(\d{3})(\d)/, '$1.$2');
			d = d.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
		} else {
			d = d.replace(/^(\d{2})(\d)/, '$1.$2');
			d = d.replace(/^(\d{2})\.(\d{3})(\d)/, '$1.$2.$3');
			d = d.replace(/\.(\d{3})(\d)/, '.$1/$2');
			d = d.replace(/(\d{4})(\d)/, '$1-$2');
		}
		return d;
	}

	function showAlert(el, msg, type) {
		if (!el) return;
		el.textContent = msg;
		el.className = 'ns-form-alert ' + (type === 'success' ? 'is-success' : 'is-error');
		el.style.display = 'block';
		el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
	}

	// Inicializa Signature Pad HTML5 com suporte a Mouse, Touch e Retina/DPI.
	var canvas = document.getElementById('ns-signature-canvas');
	var ctx = null;
	var drawing = false;

	function resizeCanvas() {
		if (!canvas) return;
		var ratio = Math.max(window.devicePixelRatio || 1, 1);
		var rect = canvas.getBoundingClientRect();
		if (rect.width === 0) return;

		var backup = hasDrawn ? canvas.toDataURL('image/png') : null;
		canvas.width = Math.floor(rect.width * ratio);
		canvas.height = Math.floor(rect.height * ratio);

		ctx = canvas.getContext('2d');
		ctx.scale(ratio, ratio);
		ctx.lineWidth = 2.4;
		ctx.lineCap = 'round';
		ctx.lineJoin = 'round';
		ctx.strokeStyle = '#0f172a';

		if (backup) {
			var img = new Image();
			img.onload = function () {
				ctx.drawImage(img, 0, 0, rect.width, rect.height);
			};
			img.src = backup;
		}
	}

	function getPoint(e) {
		var rect = canvas.getBoundingClientRect();
		var src = e.touches && e.touches.length ? e.touches[0] : e;
		return {
			x: src.clientX - rect.left,
			y: src.clientY - rect.top
		};
	}

	if (canvas) {
		resizeCanvas();
		window.addEventListener('resize', resizeCanvas);

		function startDraw(e) {
			e.preventDefault();
			drawing = true;
			hasDrawn = true;
			var p = getPoint(e);
			ctx.beginPath();
			ctx.moveTo(p.x, p.y);
		}

		function moveDraw(e) {
			if (!drawing) return;
			e.preventDefault();
			var p = getPoint(e);
			ctx.lineTo(p.x, p.y);
			ctx.stroke();
		}

		function endDraw() {
			if (!drawing) return;
			drawing = false;
			ctx.closePath();
		}

		canvas.addEventListener('mousedown', startDraw);
		canvas.addEventListener('mousemove', moveDraw);
		window.addEventListener('mouseup', endDraw);

		canvas.addEventListener('touchstart', startDraw, { passive: false });
		canvas.addEventListener('touchmove', moveDraw, { passive: false });
		window.addEventListener('touchend', endDraw);

		var clearBtn = document.getElementById('ns-clear-canvas');
		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				var rect = canvas.getBoundingClientRect();
				ctx.clearRect(0, 0, rect.width, rect.height);
				hasDrawn = false;
			});
		}
	}

	// Abas Desenhar / Digitar assinatura.
	var tabs = document.querySelectorAll('.ns-sig-tab');
	var drawPanel = document.getElementById('ns-sig-draw-panel');
	var typedPanel = document.getElementById('ns-sig-typed-panel');
	var typedInput = document.getElementById('ns-typed-input');
	var typedPreview = document.getElementById('ns-typed-preview');

	tabs.forEach(function (tab) {
		tab.addEventListener('click', function () {
			sigMode = tab.getAttribute('data-mode') || 'draw';
			tabs.forEach(function (t) { t.classList.remove('is-active'); });
			tab.classList.add('is-active');
			if (sigMode === 'draw') {
				drawPanel.style.display = 'block';
				typedPanel.style.display = 'none';
				resizeCanvas();
			} else {
				drawPanel.style.display = 'none';
				typedPanel.style.display = 'block';
			}
		});
	});

	if (typedInput && typedPreview) {
		typedInput.addEventListener('input', function () {
			typedPreview.textContent = typedInput.value || 'Sua Assinatura';
		});
	}

	var docInput = document.getElementById('signer_document');
	if (docInput) {
		docInput.addEventListener('input', function () {
			docInput.value = formatCpfCnpj(docInput.value);
		});
	}

	// Envio de Código 2FA/OTP por e-mail.
	var sendOtpBtn = document.getElementById('ns-send-otp-btn');
	var otpStatus = document.getElementById('ns-otp-status');
	var otpCooldown = 0;

	if (sendOtpBtn) {
		sendOtpBtn.addEventListener('click', function () {
			if (otpCooldown > 0) return;
			var email = (document.getElementById('signer_email').value || '').trim();
			var name = (document.getElementById('signer_name').value || '').trim();

			if (!email || email.indexOf('@') === -1) {
				otpStatus.textContent = 'Preencha um e-mail válido acima antes de solicitar o código.';
				otpStatus.className = 'ns-otp-status is-err';
				otpStatus.style.display = 'block';
				return;
			}

			sendOtpBtn.disabled = true;
			sendOtpBtn.textContent = 'Enviando...';

			var body = new URLSearchParams();
			body.append('action', 'nudosign_send_otp');
			body.append('nonce', cfg.nonce);
			body.append('token', cfg.token);
			body.append('signer_email', email);
			body.append('signer_name', name);

			fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success) {
						otpStatus.textContent = res.data.message;
						otpStatus.className = 'ns-otp-status is-ok';
						otpStatus.style.display = 'block';

						otpCooldown = 45;
						var timer = setInterval(function () {
							otpCooldown--;
							if (otpCooldown <= 0) {
								clearInterval(timer);
								sendOtpBtn.disabled = false;
								sendOtpBtn.textContent = 'Reenviar Código';
							} else {
								sendOtpBtn.textContent = 'Reenviar (' + otpCooldown + 's)';
							}
						}, 1000);
					} else {
						otpStatus.textContent = (res && res.data && res.data.message) || 'Não foi possível enviar o código.';
						otpStatus.className = 'ns-otp-status is-err';
						otpStatus.style.display = 'block';
						sendOtpBtn.disabled = false;
						sendOtpBtn.textContent = 'Enviar Código';
					}
				})
				.catch(function () {
					otpStatus.textContent = 'Erro de conexão ao enviar o código.';
					otpStatus.className = 'ns-otp-status is-err';
					otpStatus.style.display = 'block';
					sendOtpBtn.disabled = false;
					sendOtpBtn.textContent = 'Enviar Código';
				});
		});
	}

	// Envio da Assinatura Digital.
	var signForm = document.getElementById('ns-sign-form');
	if (signForm) {
		signForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var alertEl = document.getElementById('ns-sign-alert');
			var submitBtn = document.getElementById('ns-submit-sign');

			var name = (document.getElementById('signer_name').value || '').trim();
			var doc = (document.getElementById('signer_document').value || '').trim();
			var email = (document.getElementById('signer_email').value || '').trim();
			var role = (document.getElementById('signer_role').value || '').trim();
			var kindEl = document.getElementById('signer_kind');
			var kind = kindEl ? kindEl.value : 'contractor';
			var otpEl = document.getElementById('otp_code');
			var otpCode = otpEl ? (otpEl.value || '').replace(/\D/g, '') : '';
			var accepted = document.getElementById('accepted_terms').checked;

			if (name.length < 3) {
				return showAlert(alertEl, 'Por favor, informe seu nome completo.', 'error');
			}
			if (doc.replace(/\D/g, '').length !== 11 && doc.replace(/\D/g, '').length !== 14) {
				return showAlert(alertEl, 'Informe um CPF (11 dígitos) ou CNPJ (14 dígitos) válido.', 'error');
			}
			if (!email || email.indexOf('@') === -1) {
				return showAlert(alertEl, 'Informe um e-mail válido para receber o comprovante.', 'error');
			}
			if (cfg.requireOtp && otpCode.length !== 6) {
				return showAlert(alertEl, 'Informe o código de verificação de 6 dígitos enviado para o seu e-mail.', 'error');
			}

			var sigData = '';
			if (sigMode === 'draw') {
				if (!hasDrawn) {
					return showAlert(alertEl, 'Por favor, desenhe sua assinatura no quadro acima.', 'error');
				}
				sigData = canvas.toDataURL('image/png');
			} else {
				sigData = (typedInput.value || '').trim();
				if (sigData.length < 2) {
					return showAlert(alertEl, 'Digite sua assinatura antes de continuar.', 'error');
				}
			}

			if (!accepted) {
				return showAlert(alertEl, 'Marque a caixa de concordância com os termos para concluir a assinatura.', 'error');
			}

			submitBtn.disabled = true;
			submitBtn.textContent = 'Registrando assinatura...';

			var body = new URLSearchParams();
			body.append('action', 'nudosign_sign');
			body.append('nonce', cfg.nonce);
			body.append('token', cfg.token);
			body.append('signer_name', name);
			body.append('signer_document', doc);
			body.append('signer_email', email);
			body.append('signer_role', role);
			body.append('signer_kind', kind);
			body.append('otp_code', otpCode);
			body.append('signature_type', sigMode);
			body.append('signature_data', sigData);
			body.append('accepted_terms', '1');
			if (document.querySelectorAll('.js-ns-interactive-item').length) {
				body.append('selected_items', JSON.stringify(getSelectedInteractiveIndices()));
			}

			fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success) {
						showAlert(alertEl, res.data.message || 'Proposta assinada com sucesso!', 'success');
						setTimeout(function () { window.location.reload(); }, 1100);
					} else {
						showAlert(alertEl, (res && res.data && res.data.message) || 'Erro ao assinar. Tente novamente.', 'error');
						submitBtn.disabled = false;
						submitBtn.innerHTML = '&#10003; Aprovar e Assinar Proposta';
					}
				})
				.catch(function () {
					showAlert(alertEl, 'Erro de conexão. Tente novamente.', 'error');
					submitBtn.disabled = false;
					submitBtn.innerHTML = '&#10003; Aprovar e Assinar Proposta';
				});
		});
	}

	// Modal de Ajuste / Recusa.
	var modal = document.getElementById('ns-feedback-modal');
	var feedbackForm = document.getElementById('ns-feedback-form');
	var feedbackType = document.getElementById('ns-feedback-type');
	var feedbackTitle = document.getElementById('ns-feedback-title');
	var feedbackLabel = document.getElementById('ns-feedback-label');
	var feedbackMsg = document.getElementById('ns-feedback-message');
	var feedbackAlert = document.getElementById('ns-feedback-alert');

	function openModal(type) {
		if (!modal) return;
		feedbackType.value = type;
		feedbackAlert.style.display = 'none';
		if (type === 'declined') {
			feedbackTitle.textContent = 'Recusar Proposta';
			feedbackLabel.textContent = 'Poderia nos informar brevemente o motivo da recusa?';
		} else {
			feedbackTitle.textContent = 'Solicitar Ajuste na Proposta';
			feedbackLabel.textContent = 'Quais pontos você gostaria de ajustar ou revisar?';
		}
		modal.style.display = 'flex';
		feedbackMsg.focus();
	}

	function closeModal() {
		if (modal) modal.style.display = 'none';
	}

	document.querySelectorAll('.js-ns-open-feedback').forEach(function (btn) {
		btn.addEventListener('click', function () {
			openModal(btn.getAttribute('data-type') || 'revision');
		});
	});

	var closeBtn = document.getElementById('ns-close-modal');
	var cancelBtn = document.getElementById('ns-cancel-modal');
	if (closeBtn) closeBtn.addEventListener('click', closeModal);
	if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
	if (modal) {
		modal.querySelector('.ns-modal-backdrop').addEventListener('click', closeModal);
	}

	if (feedbackForm) {
		feedbackForm.addEventListener('submit', function (e) {
			e.preventDefault();
			var submitBtn = document.getElementById('ns-submit-feedback');
			var msg = (feedbackMsg.value || '').trim();
			if (msg.length < 5) {
				return showAlert(feedbackAlert, 'Escreva uma mensagem com pelo menos 5 caracteres.', 'error');
			}

			submitBtn.disabled = true;
			submitBtn.textContent = 'Enviando...';

			var body = new URLSearchParams();
			body.append('action', 'nudosign_feedback');
			body.append('nonce', cfg.nonce);
			body.append('token', cfg.token);
			body.append('feedback_type', feedbackType.value);
			body.append('feedback_message', msg);

			fetch(cfg.ajaxUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: body.toString()
			})
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (res && res.success) {
						showAlert(feedbackAlert, res.data.message, 'success');
						setTimeout(function () { window.location.reload(); }, 1000);
					} else {
						showAlert(feedbackAlert, (res && res.data && res.data.message) || 'Erro ao enviar.', 'error');
						submitBtn.disabled = false;
						submitBtn.textContent = 'Enviar Mensagem';
					}
				})
				.catch(function () {
					showAlert(feedbackAlert, 'Erro de conexão.', 'error');
					submitBtn.disabled = false;
					submitBtn.textContent = 'Enviar Mensagem';
				});
		});
	}
})();
