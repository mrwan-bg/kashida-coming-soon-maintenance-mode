/**
 * Kashida background effects engine.
 * One isolated rendering layer, no dependencies. Used by the public page,
 * the Live Preview (updated through postMessage) and the admin gallery thumbnails.
 * Every effect is self-styled and driven by requestAnimationFrame, so it does not
 * depend on the stylesheet being loaded or on CSS keyframes.
 */
(function (w, d) {
	'use strict';

	var TYPES = ['network', 'floating', 'spotlight', 'aurora', 'gradient'];
	var mqRM = w.matchMedia ? w.matchMedia('(prefers-reduced-motion: reduce)') : null;
	var mqNoHover = w.matchMedia ? w.matchMedia('(any-hover: none)') : null;
	var FILL = 'position:absolute;top:0;left:0;width:100%;height:100%;display:block;pointer-events:none;';

	function clamp(v, a, b) { return v < a ? a : (v > b ? b : v); }
	function num(v, def) { v = parseFloat(v); return isNaN(v) ? def : v; }
	function rgb(h) {
		h = String(h || '').replace('#', '');
		if (h.length === 3) { h = h.replace(/./g, '$&$&'); }
		var n = parseInt(h, 16);
		return (h.length !== 6 || isNaN(n)) ? [255, 255, 255] : [(n >> 16) & 255, (n >> 8) & 255, n & 255];
	}
	function rgba(c, a) { return 'rgba(' + c[0] + ',' + c[1] + ',' + c[2] + ',' + a + ')'; }
	function mixc(a, b, t) { return [Math.round(a[0] + (b[0] - a[0]) * t), Math.round(a[1] + (b[1] - a[1]) * t), Math.round(a[2] + (b[2] - a[2]) * t)]; }
	function css(c) { return 'rgb(' + c[0] + ',' + c[1] + ',' + c[2] + ')'; }
	function flag(v, def) { return (v === undefined || v === null || v === '') ? def : (v === true || String(v) === '1'); }

	function normalize(c) {
		c = c || {};
		var type = TYPES.indexOf(c.type) !== -1 ? c.type : 'none';
		var on = flag(c.enabled, false) && type !== 'none';
		return {
			on: on, type: on ? type : 'none',
			c1: rgb(c.color || '#FFFFFF'), c2: rgb(c.color2 || '#F05C41'),
			density: clamp(num(c.density, 50), 1, 100), speed: clamp(num(c.speed, 50), 1, 100),
			opacity: clamp(num(c.opacity, 60), 0, 100), size: clamp(num(c.size, 3), 1, 10),
			mouse: flag(c.mouse, true), strength: clamp(num(c.strength, 50), 0, 100),
			spot: clamp(num(c.spot, 400), 100, 900), respectRm: flag(c.rm, true)
		};
	}

	function Inst(host, opts) {
		this.host = host; this.opts = opts || {};
		this.cfg = normalize({}); this.key = ''; this.fx = null;
		this.raf = 0; this.gen = 0; this.last = 0; this.w = 0; this.h = 0; this.dpr = 1;
		this.canvas = null; this.ctx = null; this.mouse = { x: 0, y: 0, active: false };
		this.listeners = []; this.mouseBound = false; this.ro = null; this.io = null;
		this.inView = true; this.dead = false; this.t = 0;
		var self = this;
		this.tick = function (t) { self.raf = 0; self.step(t); };
		this.onRM = function () { if (self.key) { var c = self.rawCfg; self.teardown(); self.key = ''; self.set(c); } };
		if (mqRM) { if (mqRM.addEventListener) { mqRM.addEventListener('change', this.onRM); } else if (mqRM.addListener) { mqRM.addListener(this.onRM); } }
	}
	var P = Inst.prototype;

	P.rm = function () { return !!(mqRM && mqRM.matches) && this.cfg.respectRm && !this.opts.thumb; };
	P.on = function (t, ev, fn, o) { t.addEventListener(ev, fn, o || false); this.listeners.push([t, ev, fn, o || false]); };
	P.offAll = function () {
		this.listeners.forEach(function (l) { l[0].removeEventListener(l[1], l[2], l[3]); });
		this.listeners = []; this.mouseBound = false;
	};

	P.set = function (raw) {
		if (this.dead) { return; }
		this.rawCfg = raw;
		var cfg = normalize(raw), key = cfg.on ? cfg.type : '';
		this.cfg = cfg;
		if (key !== this.key) {
			this.teardown();
			this.key = key;
			if (key) { this.build(); }
		} else if (this.fx) {
			this.applyLayer(); this.syncMouse();
			if (this.fx.update) { this.fx.update(); }
			this.start();
		}
	};

	P.applyLayer = function () { this.host.style.opacity = String(this.cfg.opacity / 100); };
	P.speed = function () { return (this.cfg.speed / 50) * (this.rm() ? 0.6 : 1); };

	P.build = function () {
		var self = this;
		this.host.setAttribute('data-kcsmm-active', this.key);
		this.applyLayer();
		this.fx = new Effects[this.key](this);
		this.fx.mount();
		if (this.fx.canvas) { this.initCanvas(); }
		this.syncMouse();
		this.on(d, 'visibilitychange', function () { if (d.hidden) { self.stop(); } else { self.start(); } });
		if (this.opts.observe && w.IntersectionObserver) {
			this.io = new IntersectionObserver(function (en) {
				self.inView = en[0].isIntersecting;
				if (self.inView) { self.start(); } else { self.stop(); }
			});
			this.io.observe(this.host);
		}
		this.start();
	};

	P.teardown = function () {
		this.gen++; this.stop(); this.offAll();
		if (this.ro) { this.ro.disconnect(); this.ro = null; }
		if (this.io) { this.io.disconnect(); this.io = null; }
		if (this.fx && this.fx.unmount) { this.fx.unmount(); }
		this.fx = null; this.canvas = null; this.ctx = null;
		this.mouse.active = false; this.inView = true; this.w = 0; this.h = 0;
		while (this.host.firstChild) { this.host.removeChild(this.host.firstChild); }
		this.host.removeAttribute('data-kcsmm-active');
		this.host.style.opacity = '';
	};

	P.destroy = function () {
		this.teardown(); this.dead = true; this.key = '';
		if (mqRM) { if (mqRM.removeEventListener) { mqRM.removeEventListener('change', this.onRM); } else if (mqRM.removeListener) { mqRM.removeListener(this.onRM); } }
	};

	P.initCanvas = function () {
		var self = this;
		this.canvas = d.createElement('canvas');
		this.canvas.className = 'kcsmm-fx-canvas';
		this.canvas.setAttribute('aria-hidden', 'true');
		this.canvas.style.cssText = FILL;
		this.ctx = this.canvas.getContext('2d');
		this.host.appendChild(this.canvas);
		this.resize();
		if (w.ResizeObserver) { this.ro = new ResizeObserver(function () { self.resize(); }); this.ro.observe(this.host); }
		else { this.on(w, 'resize', function () { self.resize(); }); }
	};

	P.measure = function () {
		var r = this.host.getBoundingClientRect();
		return [this.host.clientWidth || Math.round(r.width), this.host.clientHeight || Math.round(r.height)];
	};

	P.resize = function () {
		if (!this.canvas) { return; }
		var m = this.measure(), cw = m[0], ch = m[1];
		if (!cw || !ch) { return; }
		var dpr = Math.min(w.devicePixelRatio || 1, 2), ow = this.w, oh = this.h;
		this.w = cw; this.h = ch; this.dpr = dpr;
		this.canvas.width = Math.round(cw * dpr); this.canvas.height = Math.round(ch * dpr);
		this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
		if (this.fx && this.fx.resize) { this.fx.resize(ow, oh); }
		this.start();
	};

	P.mouseAllowed = function () {
		if (this.opts.virtual) { return false; }
		return this.cfg.mouse && !(mqNoHover && mqNoHover.matches);
	};
	P.strength = function () { return this.opts.virtual ? 1 : (this.cfg.strength / 50) * (this.rm() ? 0.6 : 1); };

	P.syncMouse = function () {
		var self = this, want = !!(this.fx && this.fx.usesMouse && this.mouseAllowed());
		if (want && !this.mouseBound) {
			this.mouseBound = true;
			var mv = function (e) {
				if (e.pointerType === 'touch') { return; }
				var r = self.host.getBoundingClientRect();
				self.mouse.x = e.clientX - r.left; self.mouse.y = e.clientY - r.top;
				self.mouse.active = true; self.start();
			};
			this.on(d, 'pointermove', mv, { passive: true });
			this.on(d, 'mousemove', function (e) { mv({ pointerType: 'mouse', clientX: e.clientX, clientY: e.clientY }); }, { passive: true });
			this.on(d.documentElement, 'mouseleave', function () { self.mouse.active = false; self.start(); }, { passive: true });
		} else if (!want && this.mouseBound) {
			this.listeners = this.listeners.filter(function (l) {
				var mine = (l[1] === 'pointermove' || l[1] === 'mousemove' || l[1] === 'mouseleave');
				if (mine) { l[0].removeEventListener(l[1], l[2], l[3]); }
				return !mine;
			});
			this.mouseBound = false; this.mouse.active = false;
		}
	};

	P.start = function () {
		if (this.raf || !this.fx || d.hidden || !this.inView || this.dead) { return; }
		if (this.fx.canvas && !this.w) { return; }
		this.last = 0;
		this.raf = w.requestAnimationFrame(this.tick);
	};
	P.stop = function () { if (this.raf) { w.cancelAnimationFrame(this.raf); this.raf = 0; } };

	P.step = function (t) {
		var gen = this.gen;
		if (!this.fx) { return; }
		var dt = this.last ? Math.min((t - this.last) / 1000, 0.05) : 0.016;
		this.last = t;
		this.t += dt * 1000;
		if (this.opts.virtual) {
			this.mouse.x = this.w * (0.5 + 0.34 * Math.sin(t / 900));
			this.mouse.y = this.h * (0.5 + 0.3 * Math.sin(t / 650 + 1));
			this.mouse.active = true;
		}
		var more = this.fx.frame(dt, t);
		if (gen !== this.gen) { return; }
		if (more !== false) { this.raf = w.requestAnimationFrame(this.tick); }
	};

	P.mouseOn = function () { return this.mouse.active && (this.opts.virtual || this.mouseAllowed()); };

	P.budget = function (perArea, cap) {
		var f = 1, hc = w.navigator.hardwareConcurrency, mem = w.navigator.deviceMemory;
		if (this.opts.thumb) { perArea *= 0.12; cap = 40; }
		else {
			if (this.w < 768) { f *= 0.55; }
			if (hc && hc <= 4) { f *= 0.75; }
			if (mem && mem <= 2) { f *= 0.6; }
			if (this.rm()) { f *= 0.7; }
		}
		var n = (this.w * this.h) / perArea * (this.cfg.density / 50) * f;
		return Math.max(6, Math.min(Math.round(cap * f), Math.round(n)));
	};

	var Effects = {};

	/* A. Network particles */
	Effects.network = function (i) { this.i = i; this.canvas = true; this.usesMouse = true; this.p = []; };
	Effects.network.prototype = {
		mount: function () {},
		spawn: function () {
			var a = Math.random() * 6.2832, v = 0.25 + Math.random() * 0.35, i = this.i;
			return { x: Math.random() * i.w, y: Math.random() * i.h, bx: Math.cos(a) * v, by: Math.sin(a) * v, vx: 0, vy: 0, k: 0.6 + Math.random() * 0.8 };
		},
		fit: function () {
			var n = this.i.budget(14000, 150);
			while (this.p.length < n) { this.p.push(this.spawn()); }
			if (this.p.length > n) { this.p.length = n; }
		},
		resize: function (ow, oh) {
			var i = this.i;
			if (ow && oh) { this.p.forEach(function (p) { p.x *= i.w / ow; p.y *= i.h / oh; }); }
			this.fit();
		},
		update: function () { this.fit(); },
		frame: function (dt) {
			var i = this.i, c = i.cfg, ctx = i.ctx, W = i.w, H = i.h, p = this.p, k = dt * 60, sp = i.speed(),
				thumb = i.opts.thumb, L = thumb ? 48 : (W < 768 ? 95 : 130), L2 = L * L,
				R = thumb ? 55 : (W < 768 ? 110 : 170), st = i.strength(),
				m = i.mouse, mOn = i.mouseOn(), n = p.length, a, b, dx, dy, d2, dd, f, j;
			ctx.clearRect(0, 0, W, H);
			for (a = 0; a < n; a++) {
				b = p[a];
				if (mOn) {
					dx = b.x - m.x; dy = b.y - m.y; d2 = dx * dx + dy * dy;
					if (d2 < R * R && d2 > 0.01) {
						dd = Math.sqrt(d2); f = (1 - dd / R) * st * 1.1;
						b.vx += dx / dd * f * k; b.vy += dy / dd * f * k;
					}
				}
				b.vx += (b.bx * sp * b.k - b.vx) * 0.04 * k;
				b.vy += (b.by * sp * b.k - b.vy) * 0.04 * k;
				b.vx = clamp(b.vx, -6, 6); b.vy = clamp(b.vy, -6, 6);
				b.x += b.vx * k; b.y += b.vy * k;
				if (b.x < -10) { b.x = W + 10; } else if (b.x > W + 10) { b.x = -10; }
				if (b.y < -10) { b.y = H + 10; } else if (b.y > H + 10) { b.y = -10; }
			}
			var paths = [new Path2D(), new Path2D(), new Path2D(), new Path2D()];
			for (a = 0; a < n; a++) {
				for (j = a + 1; j < n; j++) {
					dx = p[a].x - p[j].x;
					if (dx > L || dx < -L) { continue; }
					dy = p[a].y - p[j].y; d2 = dx * dx + dy * dy;
					if (d2 < L2) {
						f = Math.min(3, Math.floor((1 - d2 / L2) * 4));
						paths[f].moveTo(p[a].x, p[a].y); paths[f].lineTo(p[j].x, p[j].y);
					}
				}
			}
			ctx.lineWidth = thumb ? 0.8 : 1;
			for (f = 0; f < 4; f++) { ctx.strokeStyle = rgba(c.c1, (f + 1) * 0.16); ctx.stroke(paths[f]); }
			var r = c.size * (thumb ? 0.45 : 0.5) + 0.5;
			ctx.fillStyle = rgba(c.c1, 0.95);
			ctx.beginPath();
			for (a = 0; a < n; a++) { ctx.moveTo(p[a].x + r, p[a].y); ctx.arc(p[a].x, p[a].y, r, 0, 6.2832); }
			ctx.fill();
			if (mOn) {
				ctx.lineWidth = thumb ? 0.8 : 1.4;
				for (a = 0; a < n; a++) {
					dx = p[a].x - m.x; dy = p[a].y - m.y; d2 = dx * dx + dy * dy;
					if (d2 < R * R * 1.5) {
						ctx.strokeStyle = rgba(c.c2, clamp((1 - Math.sqrt(d2) / (R * 1.22)) * 0.95, 0.05, 1));
						ctx.beginPath(); ctx.moveTo(p[a].x, p[a].y); ctx.lineTo(m.x, m.y); ctx.stroke();
					}
				}
				ctx.fillStyle = rgba(c.c2, 0.95);
				ctx.beginPath(); ctx.arc(m.x, m.y, r + 1.5, 0, 6.2832); ctx.fill();
			}
			return true;
		}
	};

	/* B. Floating particles */
	function sprite(c) {
		var s = 64, cv = d.createElement('canvas'), x;
		cv.width = cv.height = s;
		x = cv.getContext('2d');
		var g = x.createRadialGradient(s / 2, s / 2, 0, s / 2, s / 2, s / 2);
		g.addColorStop(0, rgba(mixc(c, [255, 255, 255], 0.5), 1));
		g.addColorStop(0.25, rgba(c, 0.7));
		g.addColorStop(1, rgba(c, 0));
		x.fillStyle = g; x.fillRect(0, 0, s, s);
		return cv;
	}
	Effects.floating = function (i) { this.i = i; this.canvas = true; this.usesMouse = true; this.p = []; this.ox = 0; this.oy = 0; };
	Effects.floating.prototype = {
		mount: function () { this.sp = [sprite(this.i.cfg.c1), sprite(this.i.cfg.c2)]; this.sig = this.sigOf(); },
		sigOf: function () { var c = this.i.cfg; return c.c1.join() + '|' + c.c2.join(); },
		spawn: function (init) {
			var i = this.i, z = 0.25 + Math.random() * 0.75;
			return { x: Math.random() * i.w, y: init ? Math.random() * i.h : i.h + 30, z: z, ph: Math.random() * 6.28, vy: 0.12 + Math.random() * 0.3, dx: (Math.random() - 0.5) * 0.25, c: Math.random() < 0.65 ? 0 : 1, ex: 0, ey: 0, tw: 0.5 + Math.random() };
		},
		fit: function () {
			var n = this.i.budget(11000, 130);
			while (this.p.length < n) { this.p.push(this.spawn(true)); }
			if (this.p.length > n) { this.p.length = n; }
		},
		resize: function (ow, oh) {
			var i = this.i;
			if (ow && oh) { this.p.forEach(function (p) { p.x *= i.w / ow; p.y *= i.h / oh; }); }
			this.fit();
		},
		update: function () {
			if (this.sig !== this.sigOf()) { this.sp = [sprite(this.i.cfg.c1), sprite(this.i.cfg.c2)]; this.sig = this.sigOf(); }
			this.fit();
		},
		frame: function (dt, t) {
			var i = this.i, c = i.cfg, ctx = i.ctx, W = i.w, H = i.h, k = dt * 60, sp = i.speed(), thumb = i.opts.thumb,
				m = i.mouse, mOn = i.mouseOn(), st = i.strength(),
				R = thumb ? 50 : 170, tx = 0, ty = 0, p = this.p, n = p.length, q, s, x, y, dx, dy, d2, dd, f, a;
			if (mOn) { tx = (m.x / W - 0.5) * -46 * st; ty = (m.y / H - 0.5) * -46 * st; }
			this.ox += (tx - this.ox) * 0.06 * k; this.oy += (ty - this.oy) * 0.06 * k;
			ctx.clearRect(0, 0, W, H);
			for (a = 0; a < n; a++) {
				q = p[a];
				q.y -= q.vy * (0.4 + q.z) * sp * 1.6 * k;
				q.x += (Math.sin(t * 0.0006 * sp + q.ph) * 0.25 + q.dx) * q.z * sp * k;
				s = c.size * (0.6 + q.z * 1.4) * (thumb ? 0.55 : 1) * 2.6;
				if (q.y < -s * 2) { q.y = H + s * 2; q.x = Math.random() * W; }
				if (q.x < -s * 2) { q.x = W + s * 2; } else if (q.x > W + s * 2) { q.x = -s * 2; }
				x = q.x + this.ox * q.z + q.ex; y = q.y + this.oy * q.z + q.ey;
				if (mOn) {
					dx = x - m.x; dy = y - m.y; d2 = dx * dx + dy * dy;
					if (d2 < R * R && d2 > 0.01) { dd = Math.sqrt(d2); f = (1 - dd / R) * st * 3 * k; q.ex += dx / dd * f; q.ey += dy / dd * f; }
				}
				q.ex *= 1 - 0.05 * k; q.ey *= 1 - 0.05 * k;
				ctx.globalAlpha = clamp((0.35 + q.z * 0.65) * (0.7 + 0.3 * Math.sin(t * 0.0015 * q.tw * (sp + 0.3) + q.ph)), 0, 1);
				ctx.drawImage(this.sp[q.c], x - s, y - s, s * 2, s * 2);
			}
			ctx.globalAlpha = 1;
			return true;
		}
	};

	/* C. Mouse spotlight */
	Effects.spotlight = function (i) { this.i = i; this.usesMouse = true; this.x = 0; this.y = 0; this.init = false; };
	Effects.spotlight.prototype = {
		mount: function () {
			this.el = d.createElement('div');
			this.el.className = 'kcsmm-fx-spot';
			this.i.host.appendChild(this.el);
			this.update();
		},
		size: function () { return Math.round(this.i.opts.thumb ? 120 : this.i.cfg.spot); },
		update: function () {
			var c = this.i.cfg, s = this.size();
			this.el.style.cssText = 'position:absolute;top:0;left:0;border-radius:50%;pointer-events:none;will-change:transform;width:' + s + 'px;height:' + s + 'px;' +
				'background:radial-gradient(circle closest-side,' + rgba(c.c1, 0.95) + ' 0%,' + rgba(c.c1, 0.5) + ' 38%,' + rgba(c.c1, 0.14) + ' 68%,' + rgba(c.c1, 0) + ' 100%);' +
				'transform:translate3d(' + (this.x - s / 2).toFixed(1) + 'px,' + (this.y - s / 2).toFixed(1) + 'px,0)';
		},
		frame: function (dt, t) {
			var i = this.i, c = i.cfg, m = i.mouse, M = i.measure(), W = M[0], H = M[1], s = this.size(),
				mOn = i.mouseOn(), tx, ty, ease, k = dt * 60, sp = i.speed();
			if (mOn) { tx = m.x; ty = m.y; }
			else { tx = W * (0.5 + 0.28 * Math.sin(t * 0.00035 * sp)); ty = H * (0.5 + 0.22 * Math.cos(t * 0.00028 * sp)); }
			if (!this.init) { this.x = tx; this.y = ty; this.init = true; }
			ease = 1 - Math.pow(1 - (0.04 + (c.speed / 100) * 0.16), k);
			this.x += (tx - this.x) * ease; this.y += (ty - this.y) * ease;
			this.el.style.transform = 'translate3d(' + (this.x - s / 2).toFixed(1) + 'px,' + (this.y - s / 2).toFixed(1) + 'px,0)';
			if (mOn && Math.abs(tx - this.x) < 0.3 && Math.abs(ty - this.y) < 0.3) { return false; }
			return true;
		}
	};

	/* D. Aurora: blended light bands moved by requestAnimationFrame (no CSS keyframes) */
	Effects.aurora = function (i) { this.i = i; this.b = []; this.ph = 0; };
	Effects.aurora.prototype = {
		mount: function () {
			var root = d.createElement('div');
			root.className = 'kcsmm-fx-aurora';
			root.style.cssText = FILL + 'overflow:hidden;';
			this.root = root;
			for (var n = 0; n < 4; n++) {
				var e = d.createElement('i');
				e.style.cssText = 'position:absolute;display:block;pointer-events:none;border-radius:50%;mix-blend-mode:screen;will-change:transform,opacity;left:-25%;width:150%;';
				root.appendChild(e); this.b.push(e);
			}
			this.i.host.appendChild(root);
			this.update();
		},
		update: function () {
			var c = this.i.cfg, c3 = mixc(c.c1, c.c2, 0.5), b = this.b,
				blob = function (col) { return 'radial-gradient(ellipse closest-side,' + css(col) + ',' + rgba(col, 0) + ')'; };
			b[0].style.background = blob(c.c1); b[0].style.top = '-18%'; b[0].style.height = '62%';
			b[1].style.background = blob(c.c2); b[1].style.top = '18%'; b[1].style.height = '62%';
			b[2].style.background = blob(c3); b[2].style.top = '42%'; b[2].style.height = '62%';
			b[3].style.background = 'linear-gradient(90deg,' + rgba(c.c1, 0) + ',' + css(c.c1) + ',' + css(c.c2) + ',' + rgba(c.c2, 0) + ')';
			b[3].style.top = '-5%'; b[3].style.height = '45%'; b[3].style.borderRadius = '0';
		},
		frame: function (dt) {
			this.ph += dt * this.i.speed() * 0.35;
			var p = this.ph, b = this.b, S = Math.sin, C = Math.cos;
			b[0].style.transform = 'translate3d(' + (S(p * 0.9) * 10) + '%,' + (S(p * 0.7 + 1) * 14 + 6) + '%,0) rotate(' + (S(p * 0.8) * 6) + 'deg) scaleY(' + (1.12 + S(p * 0.6) * 0.25) + ')';
			b[0].style.opacity = String(0.78 + S(p * 0.5) * 0.22);
			b[1].style.transform = 'translate3d(' + (C(p * 0.65 + 2) * 13) + '%,' + (S(p * 0.55) * 9) + '%,0) rotate(' + (C(p * 0.7) * 6) + 'deg) scaleX(' + (1.1 + S(p * 0.45 + 1) * 0.12) + ')';
			b[1].style.opacity = String(0.8 + C(p * 0.4) * 0.2);
			b[2].style.transform = 'translate3d(' + (S(p * 0.5 + 3) * 10) + '%,' + (C(p * 0.6) * 10) + '%,0) rotate(' + (S(p * 0.9 + 2) * 4) + 'deg) scaleY(' + (1.02 + C(p * 0.5) * 0.18) + ')';
			b[2].style.opacity = String(0.8 + S(p * 0.35 + 1) * 0.2);
			b[3].style.transform = 'translate3d(' + (S(p * 0.4) * 14) + '%,' + (S(p * 0.3 + 1) * 9 + 9) + '%,0) skewX(' + (S(p * 0.55) * 16) + 'deg) scaleY(' + (1.05 + S(p * 0.7) * 0.25) + ')';
			b[3].style.opacity = String(0.45 + S(p * 0.5 + 2) * 0.2);
			return true;
		}
	};

	/* E. Animated gradient: an oversized gradient sheet slid by requestAnimationFrame */
	Effects.gradient = function (i) { this.i = i; this.ph = 0; };
	Effects.gradient.prototype = {
		mount: function () {
			var root = d.createElement('div');
			root.className = 'kcsmm-fx-gradient';
			root.style.cssText = FILL + 'overflow:hidden;';
			this.sheet = d.createElement('div');
			this.sheet.style.cssText = 'position:absolute;pointer-events:none;left:-50%;top:-50%;width:200%;height:200%;will-change:transform;';
			root.appendChild(this.sheet);
			this.i.host.appendChild(root);
			this.update();
		},
		update: function () {
			var c = this.i.cfg, c3 = mixc(c.c1, c.c2, 0.5);
			this.sheet.style.background = 'linear-gradient(120deg,' + css(c.c1) + ',' + css(c.c2) + ',' + css(c3) + ',' + css(c.c2) + ',' + css(c.c1) + ')';
		},
		frame: function (dt) {
			this.ph += dt * this.i.speed() * 0.3;
			var p = this.ph;
			this.sheet.style.transform = 'translate3d(' + (Math.sin(p) * 22) + '%,' + (Math.cos(p * 0.7) * 16) + '%,0) rotate(' + (Math.sin(p * 0.5) * 12) + 'deg)';
			return true;
		}
	};

	var api = {
		mount: function (host, cfg, opts) { var i = new Inst(host, opts); i.set(cfg); return i; },
		normalize: normalize,
		boot: function () {
			var host = d.getElementById('kcsmm-fx');
			if (!host || host.__kcsmmFx) { return; }
			if (!host.style.position) {
				host.style.cssText += ';position:fixed;top:0;right:0;bottom:0;left:0;z-index:2;overflow:hidden;pointer-events:none;';
			}
			var cfg = {};
			try { cfg = JSON.parse(host.getAttribute('data-fx') || '{}'); } catch (e) { cfg = {}; }
			var inst = api.mount(host, cfg);
			host.__kcsmmFx = inst;
			if (host.getAttribute('data-preview') === '1') {
				w.addEventListener('message', function (e) {
					if (e.origin !== w.location.origin || e.source !== w.parent || !e.data || e.data.kcsmmFx !== 1) { return; }
					inst.set(e.data.cfg || {});
				});
			}
		}
	};
	w.KcsmmFx = api;
	if (d.readyState === 'loading') { d.addEventListener('DOMContentLoaded', api.boot); } else { api.boot(); }
})(window, document);
