(function () {
	'use strict';

	var root = document.getElementById('shanes-builder-root');
	if (!root) return;

	var outputEl = document.getElementById('shanes-live-output');
	var canvasEl = document.getElementById('shanes-email-canvas');
	var statusEl = document.getElementById('shanes-copy-status');

	var FONT_STACKS = {
		sans: 'Arial, Helvetica, sans-serif',
		georgia: 'Georgia, "Times New Roman", serif',
		verdana: 'Verdana, Geneva, sans-serif',
		tahoma: 'Tahoma, Geneva, sans-serif'
	};

	function esc(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function val(id) {
		var el = document.getElementById(id);
		return el ? el.value.trim() : '';
	}

	function buildHtml(isPreview) {
		var layout = val('shanes_layout') || 'classic-horizontal';
		var font = FONT_STACKS[val('shanes_font_family')] || FONT_STACKS.sans;
		var accent = val('shanes_accent_color') || '#a8640a';
		var textCol = val('shanes_text_color') || '#1e293b';
		var mutedCol = val('shanes_muted_color') || '#64748b';

		var name = val('shanes_full_name');
		var role = val('shanes_job_title');
		var company = val('shanes_company');
		var phone = val('shanes_phone');
		var mobile = val('shanes_mobile');
		var email = val('shanes_email');
		var website = val('shanes_website');
		var address = val('shanes_address');

		var logoUrl = val('shanes_logo_url');
		var logoW = Math.max(32, Math.min(220, parseInt(val('shanes_logo_width') || '84', 10) || 84));
		var bannerUrl = val('shanes_banner_url');
		var bannerLink = val('shanes_banner_link');
		var disclaimer = val('shanes_disclaimer');

		if (!isPreview) {
			var dynCb = document.querySelector('input[name="ses_pro[dynamic_live_banner]"]');
			if (dynCb && dynCb.checked && dynCb.dataset.liveImg && bannerUrl) {
				bannerUrl = dynCb.dataset.liveImg;
				if (dynCb.dataset.liveClick) {
					bannerLink = dynCb.dataset.liveClick;
				}
			}
		}

		if (isPreview && typeof shanesAdminData !== 'undefined') {
			if (!logoUrl && shanesAdminData.placeholderHeadshot) logoUrl = shanesAdminData.placeholderHeadshot;
			if (!bannerUrl && shanesAdminData.placeholderBanner) bannerUrl = shanesAdminData.placeholderBanner;
		}

		var contactParts = [];
		if (phone) contactParts.push('<span' + (isPreview ? ' data-shanes-role="muted"' : '') + ' style="color:' + esc(mutedCol) + ';">P:</span> <a' + (isPreview ? ' data-shanes-role="text"' : '') + ' href="tel:' + esc(phone.replace(/[^0-9+\-]/g, '')) + '" style="color:' + esc(textCol) + ';text-decoration:none;">' + esc(phone) + '</a>');
		if (mobile) contactParts.push('<span' + (isPreview ? ' data-shanes-role="muted"' : '') + ' style="color:' + esc(mutedCol) + ';">M:</span> <a' + (isPreview ? ' data-shanes-role="text"' : '') + ' href="tel:' + esc(mobile.replace(/[^0-9+\-]/g, '')) + '" style="color:' + esc(textCol) + ';text-decoration:none;">' + esc(mobile) + '</a>');

		var webParts = [];
		if (email) webParts.push('<a' + (isPreview ? ' data-shanes-role="accent"' : '') + ' href="mailto:' + esc(email) + '" style="color:' + esc(accent) + ';text-decoration:none;">' + esc(email) + '</a>');
		if (website) webParts.push('<a' + (isPreview ? ' data-shanes-role="accent"' : '') + ' href="' + esc(website) + '" style="color:' + esc(accent) + ';text-decoration:none;">' + esc(website.replace(/^https?:\/\//i, '').replace(/\/+$/, '')) + '</a>');

		var socials = [];
		[['shanes_linkedin', 'LinkedIn'], ['shanes_instagram', 'Instagram'], ['shanes_x_url', 'X'], ['shanes_facebook', 'Facebook']].forEach(function (pair) {
			var u = val(pair[0]);
			if (u) socials.push('<a' + (isPreview ? ' data-shanes-role="accent"' : '') + ' href="' + esc(u) + '" style="color:' + esc(accent) + ';text-decoration:none;font-weight:600;font-size:12px;">' + pair[1] + '</a>');
		});

		var details = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' + font + ';font-size:13px;line-height:1.45;color:' + esc(textCol) + ';">';
		if (name) details += '<tr><td' + (isPreview ? ' data-shanes-role="text"' : '') + ' style="padding:0 0 2px 0;font-size:16px;font-weight:700;color:' + esc(textCol) + ';line-height:1.25;">' + esc(name) + '</td></tr>';
		if (role || company) {
			var sub = (role ? esc(role) : '') + (role && company ? ' &bull; ' : '') + (company ? esc(company) : '');
			details += '<tr><td' + (isPreview ? ' data-shanes-role="accent"' : '') + ' style="padding:0 0 8px 0;font-size:13px;font-weight:600;color:' + esc(accent) + ';line-height:1.3;">' + sub + '</td></tr>';
		}
		if (contactParts.length) {
			var contactSpans = contactParts.map(function (part, idx) {
				var pad = idx < contactParts.length - 1 ? 'padding-right:12px;' : '';
				return '<span style="display:inline-block;white-space:nowrap;' + pad + '">' + part + '</span>';
			});
			details += '<tr><td' + (isPreview ? ' data-shanes-role="text"' : '') + ' style="padding:0 0 2px 0;font-size:12.5px;color:' + esc(textCol) + ';">' + contactSpans.join(' ') + '</td></tr>';
		}
		if (webParts.length) {
			var webSpans = webParts.map(function (part, idx) {
				var pad = idx < webParts.length - 1 ? 'padding-right:12px;' : '';
				return '<span style="display:inline-block;white-space:nowrap;' + pad + '">' + part + '</span>';
			});
			details += '<tr><td style="padding:0 0 2px 0;font-size:12.5px;">' + webSpans.join(' ') + '</td></tr>';
		}
		if (address) details += '<tr><td' + (isPreview ? ' data-shanes-role="muted"' : '') + ' style="padding:2px 0 0 0;font-size:12px;color:' + esc(mutedCol) + ';">' + esc(address) + '</td></tr>';
		if (socials.length) details += '<tr><td style="padding:8px 0 0 0;font-size:12px;">' + socials.join(' &nbsp;&middot;&nbsp; ') + '</td></tr>';
		details += '</table>';

		var logoImg = logoUrl
			? '<img src="' + esc(logoUrl) + '" alt="' + esc(company || name) + '" width="' + logoW + '" style="display:block;width:' + logoW + 'px;max-width:100%;height:auto;border:0;outline:none;text-decoration:none;border-radius:6px;" />'
			: '';

		var body = '';
		if (layout === 'stacked-minimal') {
			body += '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' + font + ';">';
			if (logoImg) body += '<tr><td style="padding:0 0 10px 0;">' + logoImg + '</td></tr>';
			body += '<tr><td style="border-top:2px solid ' + esc(accent) + ';padding-top:10px;">' + details + '</td></tr></table>';
		} else if (layout === 'compact-left-bar') {
			body += '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' + font + ';"><tr>';
			body += '<td style="border-left:3px solid ' + esc(accent) + ';padding:2px 0 2px 14px;vertical-align:top;">';
			if (logoImg) body += '<div style="margin-bottom:8px;">' + logoImg + '</div>';
			body += details + '</td></tr></table>';
		} else if (layout === 'executive-card') {
			body += '<table' + (isPreview ? ' data-shanes-role="card"' : '') + ' role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' + font + ';border:1px solid #e2e8f0;border-top:3px solid ' + esc(accent) + ';border-radius:8px;background-color:#ffffff;"><tr>';
			if (logoImg) {
				body += '<td style="padding:14px 14px 14px 16px;vertical-align:top;">' + logoImg + '</td>';
				body += '<td style="padding:14px 18px 14px 4px;vertical-align:top;">' + details + '</td>';
			} else {
				body += '<td style="padding:14px 18px;vertical-align:top;">' + details + '</td>';
			}
			body += '</tr></table>';
		} else {
			body += '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' + font + ';"><tr>';
			if (logoImg) {
				body += '<td style="padding:0 16px 0 0;vertical-align:top;">' + logoImg + '</td>';
				body += '<td style="border-left:2px solid ' + esc(accent) + ';padding:0 0 0 16px;vertical-align:top;">' + details + '</td>';
			} else {
				body += '<td style="vertical-align:top;">' + details + '</td>';
			}
			body += '</tr></table>';
		}

		var out = '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="font-family:' + font + ';width:100%;max-width:460px;">';
		out += '<tr><td>' + body + '</td></tr>';
		if (bannerUrl) {
			var bImg = '<img src="' + esc(bannerUrl) + '" alt="Announcement" width="460" style="display:block;width:460px;max-width:100%;height:auto;border:0;border-radius:6px;" />';
			if (bannerLink) bImg = '<a href="' + esc(bannerLink) + '" style="text-decoration:none;">' + bImg + '</a>';
			out += '<tr><td style="padding:12px 0 0 0;">' + bImg + '</td></tr>';
		}
		if (disclaimer) {
			out += '<tr><td' + (isPreview ? ' data-shanes-role="muted"' : '') + ' style="padding:10px 0 0 0;font-size:11px;line-height:1.4;color:' + esc(mutedCol) + ';">' + esc(disclaimer) + '</td></tr>';
		}
		out += '</table>';

		if (layout === 'studio-badge-card') {
			out = '<table' + (isPreview ? ' data-shanes-role="card"' : '') + ' role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:460px;background-color:#fef8eb;border:1px solid #fde68a;border-left:4px solid ' + esc(accent) + ';border-radius:8px;"><tr><td style="padding:14px 16px;">' + out + '</td></tr></table>';
		} else if (layout === 'compact-divider-box') {
			out = '<table' + (isPreview ? ' data-shanes-role="card"' : '') + ' role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:460px;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:8px;"><tr><td style="padding:14px 16px;">' + out + '</td></tr></table>';
		} else if (layout === 'modern-split-pill') {
			out = '<table' + (isPreview ? ' data-shanes-role="card"' : '') + ' role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:460px;background-color:#ffffff;border:1px solid #cbd5e1;border-top:4px solid ' + esc(accent) + ';border-bottom:2px solid #0f172a;border-radius:8px;"><tr><td style="padding:14px 16px;">' + out + '</td></tr></table>';
		} else if (layout === 'minimal-monogram-strip') {
			out = '<table' + (isPreview ? ' data-shanes-role="card"' : '') + ' role="presentation" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:460px;background-color:#faf7f2;border:1px solid #e5dfd5;border-top:3px solid #0f172a;border-radius:8px;"><tr><td style="padding:14px 16px;">' + out + '</td></tr></table>';
		}

		return out;
	}

	function renderLive() {
		outputEl.innerHTML = buildHtml(true);
	}

	root.querySelectorAll('[data-shanes-live]').forEach(function (el) {
		el.addEventListener('input', renderLive);
		el.addEventListener('change', renderLive);
	});

	root.querySelectorAll('[data-shanes-mode]').forEach(function (btn) {
		btn.addEventListener('click', function () {
			root.querySelectorAll('[data-shanes-mode]').forEach(function (b) { b.classList.remove('is-active'); });
			btn.classList.add('is-active');
			var mode = btn.getAttribute('data-shanes-mode');
			canvasEl.classList.toggle('is-mobile', mode === 'mobile');
			canvasEl.classList.toggle('is-dark', mode === 'dark');
		});
	});

	// WordPress Media Library picker
	root.querySelectorAll('.shanes-media-btn').forEach(function (btn) {
		btn.addEventListener('click', function () {
			if (typeof wp === 'undefined' || !wp.media) return;
			var target = document.getElementById(btn.getAttribute('data-target'));
			var frame = wp.media({ title: 'Select Image', button: { text: 'Use Image' }, multiple: false });
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				if (target && att.url) {
					target.value = att.url;
					renderLive();
				}
			});
			frame.open();
		});
	});

	function showStatus(msg) {
		statusEl.textContent = msg;
		setTimeout(function () {
			if (statusEl.textContent === msg) statusEl.textContent = '';
		}, 3500);
	}

	document.getElementById('shanes-copy-rich').addEventListener('click', function () {
		var html = buildHtml(false);
		if (navigator.clipboard && window.ClipboardItem) {
			var tmp = document.createElement('div');
			tmp.innerHTML = html;
			var blob = new Blob([html], { type: 'text/html' });
			var txt = new Blob([tmp.innerText || outputEl.innerText], { type: 'text/plain' });
			navigator.clipboard.write([new ClipboardItem({ 'text/html': blob, 'text/plain': txt })])
				.then(function () { showStatus('Copied rich signature — paste directly into Gmail, Outlook, or Apple Mail!'); })
				.catch(function () { fallbackCopyHtml(html); });
		} else {
			fallbackCopyHtml(html);
		}
	});

	function fallbackCopyHtml(html) {
		var off = document.createElement('div');
		off.style.position = 'fixed';
		off.style.left = '-9999px';
		off.innerHTML = html;
		document.body.appendChild(off);
		var range = document.createRange();
		range.selectNodeContents(off);
		var sel = window.getSelection();
		sel.removeAllRanges();
		sel.addRange(range);
		document.execCommand('copy');
		sel.removeAllRanges();
		document.body.removeChild(off);
		showStatus('Copied signature — paste directly into your email client!');
	}

	document.getElementById('shanes-copy-raw').addEventListener('click', function () {
		navigator.clipboard.writeText(buildHtml(false)).then(function () {
			showStatus('Copied raw table HTML to clipboard.');
		});
	});

	document.getElementById('shanes-download-html').addEventListener('click', function () {
		var doc = '<!doctype html><html><head><meta charset="utf-8"></head><body>' + buildHtml(false) + '</body></html>';
		var blob = new Blob([doc], { type: 'text/html;charset=utf-8' });
		var a = document.createElement('a');
		a.href = URL.createObjectURL(blob);
		a.download = 'email-signature.html';
		a.click();
		URL.revokeObjectURL(a.href);
		showStatus('Downloaded email-signature.html.');
	});
})();
