(function ($) {
	'use strict';
	var i18n = (window.kcsmmAdmin && kcsmmAdmin.i18n) || {};
	var form = document.getElementById('kcsmm-form');
	var pf = document.getElementById('kcsmm-preview-form');
	var frame = document.getElementById('kcsmm-preview-frame');
	var stage = frame ? frame.parentNode : null;
	var vw = 1280, timer = null;

	function sync() {
		if (!pf) { return; }
		$(pf).find('.kcsmm-dyn').remove();
		if (!form) { return; }
		var fd = new FormData(form);
		fd.forEach(function (v, k) {
			if (k.indexOf('kcsmm_settings[') !== 0 || typeof v !== 'string') { return; }
			var i = document.createElement('input');
			i.type = 'hidden'; i.name = k; i.value = v; i.className = 'kcsmm-dyn';
			pf.appendChild(i);
		});
	}
	function refresh() {
		if (!frame) { return; }
		sync();
		pf.target = 'kcsmm-preview-frame';
		pf.submit();
	}
	function schedule() { clearTimeout(timer); timer = setTimeout(refresh, 350); }

	/* ---------- Background Effects: instant preview without reloading the frame ---------- */
	var fxSection = document.getElementById('kcsmm-fx-section');
	function isFx(el) { return !!(fxSection && el && fxSection.contains(el)); }
	function fxGet(fd, k) { var all = fd.getAll('kcsmm_settings[' + k + ']'); return all.length ? all[all.length - 1] : ''; }
	function fxCfg() {
		var fd = new FormData(form);
		return {
			enabled: fxGet(fd, 'fx_enabled'), type: fxGet(fd, 'fx_type'), color: fxGet(fd, 'fx_color'), color2: fxGet(fd, 'fx_color2'),
			density: fxGet(fd, 'fx_density'), speed: fxGet(fd, 'fx_speed'), opacity: fxGet(fd, 'fx_opacity'), size: fxGet(fd, 'fx_size'),
			mouse: fxGet(fd, 'fx_mouse'), strength: fxGet(fd, 'fx_strength'), spot: fxGet(fd, 'fx_spot'), rm: fxGet(fd, 'fx_rm')
		};
	}
	var fxThumbs = [];
	function thumbCfg(type) {
		var c = fxCfg();
		return { enabled: 1, type: type, color: c.color, color2: c.color2, density: 50, speed: 55, opacity: 100, size: 3, mouse: 1, strength: 60, spot: 120, rm: 0 };
	}
	function fxPanel() {
		var c = fxCfg();
		$('.kcsmm-fxcard').removeClass('is-active').has('input:checked').addClass('is-active');
		$('#kcsmm-fx-body').toggleClass('is-off', String(c.enabled) !== '1');
		$('#kcsmm-fxpanel').toggle(c.type !== 'none' && c.type !== '');
		$('.kcsmm-fxf').each(function () { $(this).toggle(String($(this).data('fx')).split(' ').indexOf(c.type) !== -1); });
	}
	function pushFx() {
		fxPanel();
		if (frame && frame.contentWindow) {
			frame.contentWindow.postMessage({ kcsmmFx: 1, cfg: fxCfg() }, window.location.origin);
		}
		fxThumbs.forEach(function (t) { t.inst.set(thumbCfg(t.type)); });
	}
	function changed(el) { if (isFx(el)) { pushFx(); } else { schedule(); } }
	function thumbsOn() {
		if (!window.KcsmmFx || fxThumbs.length) { return; }
		$('.kcsmm-fxthumb').each(function () {
			var t = String($(this).data('fx'));
			if (t === 'none') { return; }
			fxThumbs.push({ type: t, inst: KcsmmFx.mount(this, thumbCfg(t), { thumb: true, virtual: true, observe: true }) });
		});
	}
	function thumbsOff() { fxThumbs.forEach(function (t) { t.inst.destroy(); }); fxThumbs = []; }
	if (fxSection) {
		fxSection.addEventListener('toggle', function () { if (fxSection.open) { thumbsOn(); } else { thumbsOff(); } });
		if (fxSection.open) { thumbsOn(); }
		fxPanel();
		if (frame) { frame.addEventListener('load', pushFx); }
	}

	function fit() {
		if (!frame || !stage) { return; }
		var avail = stage.clientWidth, scale = Math.min(1, avail / vw), h = stage.clientHeight;
		frame.style.width = vw + 'px';
		frame.style.height = (h / scale) + 'px';
		frame.style.transform = 'scale(' + scale + ')';
		frame.style.transformOrigin = 'top left';
		frame.style.marginLeft = Math.max(0, (avail - vw * scale) / 2) + 'px';
	}

	$('.kcsmm-vp').on('click', function () {
		$('.kcsmm-vp').removeClass('is-active').attr('aria-pressed', 'false');
		$(this).addClass('is-active').attr('aria-pressed', 'true');
		vw = parseInt($(this).data('w'), 10) || 1280;
		fit();
	});
	$(window).on('resize', fit);

	$(document).on('click', '.kcsmm-fullpreview', function (e) {
		e.preventDefault();
		if (!pf) { return; }
		sync();
		pf.target = '_blank';
		pf.submit();
		pf.target = 'kcsmm-preview-frame';
	});

	$('.kcsmm-color').wpColorPicker({
		change: function (e, ui) { $(e.target).val(ui.color.toString()); changed(e.target); },
		clear: function () { var el = this.element ? this.element[0] : null; changed(el); }
	});

	$('.kcsmm-range input[type=range]').on('input change', function () {
		var out = $(this).siblings('.kcsmm-out');
		out.text(this.value + (out.data('unit') || ''));
		changed(this);
	});

	if (form) {
		$(form).on('input change', 'input:not(.wp-color-picker):not([type=search]), select, textarea', function () {
			if ($(this).hasClass('kcsmm-color')) { return; }
			changed(this);
		});
		$(form).on('input', '.kcsmm-color', function () { changed(this); });
	}

	/* Toggle active states and conditional sections */
	$('.kcsmm-mode input').on('change', function () {
		$('.kcsmm-mode').removeClass('is-active');
		$(this).closest('.kcsmm-mode').addClass('is-active');
		var pick = document.getElementById('kcsmm-custompick');
		if (pick) { pick.hidden = $('input[name="kcsmm_settings[design_mode]"]:checked').val() !== 'custom'; }
	});

	/* Custom links repeater */
	var linkIdx = 1000;
	var phs = { website: 'https://example.com', email: 'name@example.com', whatsapp: '+218 91 234 5678', phone: '+218 21 123 4567', link: 'https://' };
	$(document).on('change', '.kcsmm-link-type', function () {
		$(this).closest('.kcsmm-linkitem').find('.kcsmm-link-value').attr('placeholder', phs[this.value] || '');
	});
	$('#kcsmm-add-link').on('click', function () {
		var tpl = document.getElementById('kcsmm-link-tpl');
		if (!tpl) { return; }
		$('#kcsmm-links').append(tpl.innerHTML.replace(/__i__/g, String(linkIdx++)));
		$('#kcsmm-links .kcsmm-linkitem:last-child .kcsmm-link-type').trigger('change');
		schedule();
	});
	$(document).on('click', '.kcsmm-link-remove', function () {
		$(this).closest('.kcsmm-linkitem').remove();
		schedule();
	});
	function bgSections() {
		var t = $('input[name="kcsmm_settings[bg_type]"]:checked').val();
		$('.kcsmm-type').removeClass('is-active');
		$('input[name="kcsmm_settings[bg_type]"]:checked').closest('.kcsmm-type').addClass('is-active');
		$('.kcsmm-bgsec').each(function () {
			$(this).toggle(String($(this).data('type')).split(' ').indexOf(t) !== -1);
		});
		var src = $('#kcsmm-video-source').val();
		$('.kcsmm-vsec').each(function () { $(this).toggle($(this).data('src') === src); });
	}
	if ($('.kcsmm-bgsec').length) {
		$('input[name="kcsmm_settings[bg_type]"], #kcsmm-video-source').on('change', bgSections);
		bgSections();
	}

	/* Media pickers */
	$(document).on('click', '.kcsmm-media-pick', function (e) {
		e.preventDefault();
		var box = $(this).closest('.kcsmm-media'), type = $(this).data('type');
		var mf = wp.media({
			title: type === 'video' ? i18n.selectVid : i18n.selectImg,
			button: { text: i18n.use },
			library: { type: type === 'video' ? 'video/mp4' : 'image' },
			multiple: false
		});
		mf.on('select', function () {
			var a = mf.state().get('selection').first().toJSON();
			var thumb = box.find('.kcsmm-thumb');
			thumb.find('img').remove();
			if (type === 'image') {
				var u = (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url;
				thumb.prepend($('<img>', { src: u, alt: '' }));
				thumb.find('.kcsmm-thumb-name').text('');
			} else {
				thumb.find('.kcsmm-thumb-name').text(a.filename || a.title);
			}
			$(box.data('input')).val(a.id);
			schedule();
		});
		mf.open();
	});
	$(document).on('click', '.kcsmm-media-remove', function (e) {
		e.preventDefault();
		var box = $(this).closest('.kcsmm-media');
		box.find('.kcsmm-thumb img').remove();
		box.find('.kcsmm-thumb-name').text(i18n.none);
		$(box.data('input')).val('0');
		schedule();
	});

	/* Searchable page select */
	var sel = document.getElementById('kcsmm-custom-page-id'), flt = document.getElementById('kcsmm-page-filter');
	if (sel && flt) {
		var all = Array.prototype.map.call(sel.options, function (o) { return { v: o.value, t: o.text }; });
		flt.addEventListener('input', function () {
			var q = flt.value.toLowerCase(), cur = sel.value;
			sel.innerHTML = '';
			all.forEach(function (o) {
				if (o.v === '0' || o.v === cur || o.t.toLowerCase().indexOf(q) !== -1) {
					var op = document.createElement('option');
					op.value = o.v; op.text = o.t; op.selected = (o.v === cur);
					sel.appendChild(op);
				}
			});
		});
	}

	/* Copy / regenerate */
	$(document).on('click', '#kcsmm-copy', function () {
		var btn = this, input = document.getElementById('kcsmm-link');
		var link = input ? input.value : btn.getAttribute('data-link');
		function ok() { window.alert(i18n.copied); }
		function fail() {
			if (input) { input.focus(); input.select(); }
			window.alert(i18n.copyFail);
		}
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(link).then(ok, fail);
		} else if (input) {
			input.focus(); input.select();
			try { document.execCommand('copy') ? ok() : fail(); } catch (err) { fail(); }
		} else { fail(); }
	});
	$(document).on('click', '#kcsmm-regen-btn', function (e) {
		if (!window.confirm(i18n.confirm)) { e.preventDefault(); }
	});

	$(function () { fit(); refresh(); });
})(jQuery);
