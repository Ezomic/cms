(function () {
  if (window.__gnLoaded) return;
  window.__gnLoaded = true;

  var doc = document.documentElement;
  var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---------- the network ---------- */
  var canvas = document.createElement('canvas');
  canvas.id = 'gn-canvas';
  canvas.setAttribute('aria-hidden', 'true');
  document.body.insertBefore(canvas, document.body.firstChild);
  var ctx = canvas.getContext('2d');
  if (!ctx) return;

  var W = 0, H = 0, dpr = 1, nodes = [], packets = [], linkDist = 150;
  var mouse = { x: -9999, y: -9999, active: false };
  var LABELS = ['API', 'ERP', 'CRM', 'DB', 'SSO', 'PIM', 'Queue', 'Webhook', 'Cache', 'Go', 'Laravel', '.NET'];
  var COLORS = ['69,230,207', '166,158,255', '255,155,98'];
  var stats = { hops: 0 };

  /* The network dims behind the page headline, its lead paragraph and long-form copy so lines never cross the text.
     Rects are measured on resize and scroll only, then tested per line with plain arithmetic. */
  var TEXT_SEL = '.hero h1,.hero .sub,.page-header h1,.page-header .intro,.page-header .lead,.cs-hero h1,.body-content,.prose,.nf h1,.nf p';
  var TEXT_DIM = 0.12, TEXT_PAD = 14;
  var textEls = document.querySelectorAll(TEXT_SEL);
  var textRects = [];

  function measureText() {
    textRects.length = 0;
    for (var i = 0; i < textEls.length; i++) {
      var r = textEls[i].getBoundingClientRect();
      if (r.bottom < -TEXT_PAD || r.top > H + TEXT_PAD || !r.width) continue;
      textRects.push([r.left - TEXT_PAD, r.top - TEXT_PAD, r.right + TEXT_PAD, r.bottom + TEXT_PAD]);
    }
  }

  function dimAt(x, y) {
    for (var i = 0; i < textRects.length; i++) {
      var t = textRects[i];
      if (x > t[0] && x < t[2] && y > t[1] && y < t[3]) return TEXT_DIM;
    }
    return 1;
  }

  function rand(a, b) { return a + Math.random() * (b - a); }

  function build() {
    var mobile = window.innerWidth < 700;
    dpr = Math.min(window.devicePixelRatio || 1, mobile ? 1.25 : 1.5);
    W = window.innerWidth; H = window.innerHeight;
    canvas.width = Math.round(W * dpr); canvas.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.font = '500 10px "IBM Plex Mono", ui-monospace, monospace';
    linkDist = mobile ? 115 : 165;
    var count = mobile ? 34 : Math.max(50, Math.min(110, Math.round(W * H / 13000)));
    nodes = [];
    for (var i = 0; i < count; i++) {
      var hub = i < (mobile ? 4 : 9);
      nodes.push({
        x: rand(0, W), y: rand(0, H), vx: rand(-.18, .18), vy: rand(-.18, .18),
        r: hub ? rand(2.6, 3.6) : rand(1, 2), hub: hub, label: hub ? LABELS[i % LABELS.length] : null,
        flash: 0, nb: []
      });
    }
    packets = [];
    neighbours();
    measureText();
  }

  function neighbours() {
    var d2max = linkDist * linkDist;
    for (var i = 0; i < nodes.length; i++) nodes[i].nb.length = 0;
    for (i = 0; i < nodes.length; i++) {
      var a = nodes[i];
      for (var j = i + 1; j < nodes.length; j++) {
        var b = nodes[j], dx = a.x - b.x, dy = a.y - b.y;
        if (dx * dx + dy * dy < d2max) { a.nb.push(j); b.nb.push(i); }
      }
    }
  }

  function spawnPacket(fromIndex, color) {
    if (packets.length >= (W < 700 ? 14 : 36)) return;
    var a = nodes[fromIndex];
    if (!a || !a.nb.length) return;
    packets.push({ from: fromIndex, to: a.nb[(Math.random() * a.nb.length) | 0], t: 0,
      speed: rand(.012, .026), hops: (Math.random() * 5 + 2) | 0, c: color || COLORS[(Math.random() < .12) ? 2 : (Math.random() < .55 ? 0 : 1)] });
  }

  function step() {
    for (var i = 0; i < nodes.length; i++) {
      var n = nodes[i];
      if (mouse.active) {
        var dx = mouse.x - n.x, dy = mouse.y - n.y, d = Math.sqrt(dx * dx + dy * dy);
        if (d < 200 && d > 1) { var f = (200 - d) / 200 * .012; n.vx += dx / d * f; n.vy += dy / d * f; }
      }
      n.vx *= .992; n.vy *= .992;
      if (Math.abs(n.vx) + Math.abs(n.vy) < .12) { n.vx += rand(-.02, .02); n.vy += rand(-.02, .02); }
      n.x += n.vx; n.y += n.vy;
      if (n.x < -20) n.x = W + 20; else if (n.x > W + 20) n.x = -20;
      if (n.y < -20) n.y = H + 20; else if (n.y > H + 20) n.y = -20;
      if (n.flash > 0) n.flash -= .03;
    }
    neighbours();
    if (Math.random() < (W < 700 ? .05 : .11)) spawnPacket((Math.random() * nodes.length) | 0);
    for (i = packets.length - 1; i >= 0; i--) {
      var p = packets[i];
      p.t += p.speed;
      if (p.t >= 1) {
        var arrived = nodes[p.to];
        arrived.flash = 1; stats.hops++;
        p.hops--;
        var next = arrived.nb.filter(function (k) { return k !== p.from; });
        if (p.hops <= 0 || !next.length) { packets.splice(i, 1); continue; }
        p.from = p.to; p.to = next[(Math.random() * next.length) | 0]; p.t = 0;
      }
    }
  }

  function intensity() {
    var y = window.scrollY, vh = H || 800;
    if (y < vh * .5) return 1;
    return Math.max(.38, 1 - (y - vh * .5) / (vh * 1.1) * .62);
  }

  function draw() {
    ctx.clearRect(0, 0, W, H);
    var k = intensity();
    var d2max = linkDist * linkDist;
    var i, n;
    ctx.lineWidth = 1;
    for (i = 0; i < nodes.length; i++) {
      var a = nodes[i];
      for (var m = 0; m < a.nb.length; m++) {
        var j = a.nb[m]; if (j < i) continue;
        var b = nodes[j], dx = a.x - b.x, dy = a.y - b.y, d2 = dx * dx + dy * dy;
        var al = (1 - d2 / d2max) * .32 * k * dimAt((a.x + b.x) / 2, (a.y + b.y) / 2);
        ctx.strokeStyle = 'rgba(150,140,255,' + al.toFixed(3) + ')';
        ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
      }
    }
    if (mouse.active) {
      for (i = 0; i < nodes.length; i++) {
        n = nodes[i];
        var mx = n.x - mouse.x, my = n.y - mouse.y, md = mx * mx + my * my;
        if (md < 220 * 220) {
          var ml = (1 - md / (220 * 220)) * .55 * k * dimAt((n.x + mouse.x) / 2, (n.y + mouse.y) / 2);
          ctx.strokeStyle = 'rgba(69,230,207,' + ml.toFixed(3) + ')';
          ctx.beginPath(); ctx.moveTo(mouse.x, mouse.y); ctx.lineTo(n.x, n.y); ctx.stroke();
        }
      }
    }
    for (i = 0; i < nodes.length; i++) {
      n = nodes[i];
      var nk = k * dimAt(n.x, n.y);
      var glow = n.flash > 0 ? n.flash : 0;
      if (glow > 0 || n.hub) {
        ctx.fillStyle = 'rgba(106,92,255,' + ((n.hub ? .16 : 0) + glow * .35) * nk + ')';
        ctx.beginPath(); ctx.arc(n.x, n.y, n.r * 4 + glow * 8, 0, 6.283); ctx.fill();
      }
      ctx.fillStyle = glow > .2 ? 'rgba(220,255,250,' + (.6 + glow * .4) * nk + ')' : 'rgba(190,184,255,' + (n.hub ? .95 : .7) * nk + ')';
      ctx.beginPath(); ctx.arc(n.x, n.y, n.r + glow * 1.5, 0, 6.283); ctx.fill();
      if (n.label && W >= 700) {
        ctx.fillStyle = 'rgba(160,154,210,' + (.55 * k * dimAt(n.x + 20, n.y - 10)) + ')';
        ctx.fillText(n.label, n.x + 8, n.y - 7);
      }
    }
    ctx.globalCompositeOperation = 'lighter';
    for (i = 0; i < packets.length; i++) {
      var p = packets[i], A = nodes[p.from], B = nodes[p.to];
      var x = A.x + (B.x - A.x) * p.t, y = A.y + (B.y - A.y) * p.t;
      var tx = A.x + (B.x - A.x) * Math.max(0, p.t - .35), ty = A.y + (B.y - A.y) * Math.max(0, p.t - .35);
      var pk = k * dimAt(x, y);
      var g = ctx.createLinearGradient(tx, ty, x, y);
      g.addColorStop(0, 'rgba(' + p.c + ',0)'); g.addColorStop(1, 'rgba(' + p.c + ',' + .9 * pk + ')');
      ctx.strokeStyle = g; ctx.lineWidth = 2;
      ctx.beginPath(); ctx.moveTo(tx, ty); ctx.lineTo(x, y); ctx.stroke();
      ctx.fillStyle = 'rgba(' + p.c + ',' + .25 * pk + ')';
      ctx.beginPath(); ctx.arc(x, y, 6, 0, 6.283); ctx.fill();
      ctx.fillStyle = 'rgba(255,255,255,' + .95 * pk + ')';
      ctx.beginPath(); ctx.arc(x, y, 1.6, 0, 6.283); ctx.fill();
    }
    ctx.globalCompositeOperation = 'source-over';
    ctx.lineWidth = 1;
  }

  var running = false, raf = 0;
  function frame() {
    if (!running) return;
    step(); draw();
    raf = requestAnimationFrame(frame);
  }
  function start() { if (reduced || running || document.hidden) return; running = true; raf = requestAnimationFrame(frame); }
  function stop() { running = false; cancelAnimationFrame(raf); }

  build();
  if (reduced) {
    draw();
  } else {
    for (var w = 0; w < 6; w++) spawnPacket((Math.random() * nodes.length) | 0);
    start();
  }

  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function () {
      if (Math.abs(window.innerWidth - W) < 2 && Math.abs(window.innerHeight - H) < 120) { measureText(); return; }
      build(); if (reduced) draw();
    }, 150);
  });
  var measureQueued = false;
  window.addEventListener('scroll', function () {
    if (measureQueued) return;
    measureQueued = true;
    requestAnimationFrame(function () {
      measureQueued = false;
      measureText();
      if (reduced) draw();
    });
  }, { passive: true });
  /* web fonts change the headline's wrap after first paint */
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { measureText(); if (reduced) draw(); });
  document.addEventListener('visibilitychange', function () { if (document.hidden) stop(); else start(); });

  if (finePointer && !reduced) {
    window.addEventListener('pointermove', function (e) { mouse.x = e.clientX; mouse.y = e.clientY; mouse.active = true; }, { passive: true });
    document.addEventListener('pointerleave', function () { mouse.active = false; });
  }
  if (!reduced) {
    window.addEventListener('pointerdown', function (e) {
      var best = -1, bd = Infinity;
      for (var i = 0; i < nodes.length; i++) {
        var dx = nodes[i].x - e.clientX, dy = nodes[i].y - e.clientY, d = dx * dx + dy * dy;
        if (d < bd) { bd = d; best = i; }
      }
      if (best < 0) return;
      nodes[best].flash = 1;
      for (var k = 0; k < 6; k++) spawnPacket(best, COLORS[k % 2]);
    }, { passive: true });
  }

  /* ---------- hero readout ---------- */
  var hero = document.querySelector('.hero');
  if (hero && !reduced) {
    var hud = document.createElement('div');
    hud.className = 'gn-hud'; hud.setAttribute('aria-hidden', 'true');
    hud.innerHTML = '<span>nodes <b data-k="n">0</b></span><span>packets <b data-k="p">0</b></span><span>hops <b data-k="h">0</b></span>';
    hero.appendChild(hud);
    var hn = hud.querySelector('[data-k="n"]'), hp = hud.querySelector('[data-k="p"]'), hh = hud.querySelector('[data-k="h"]');
    setInterval(function () {
      if (document.hidden) return;
      hn.textContent = nodes.length; hp.textContent = packets.length + ' live'; hh.textContent = stats.hops.toLocaleString('en');
    }, 250);
  }

  if (reduced) return;
  doc.classList.add('gn-anim');
  /* smooth anchor jumps here instead of with CSS, so programmatic scrolls stay instant and reveals never lag */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href*="#"]');
    if (!a || a.pathname !== location.pathname || !a.hash) return;
    var target = document.getElementById(a.hash.slice(1));
    if (!target) return;
    e.preventDefault();
    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    history.pushState(null, '', a.hash);
  });

  /* ---------- reveal and decode on enter ---------- */
  var revealSel = '.section-head,.pcard,.sc,.stack-col,.step,.ai-note,.hero-card,.facts,.details,.related-card,.cover,.outcome-callout,.meta-box,.testi,.areas li,.gallery .shot,.work-group h2';
  var revealEls = document.querySelectorAll(revealSel);
  var GLYPHS = '01<>/{}[]#*+=';
  function decode(el) {
    var target = el.textContent, len = target.length, f = 0, total = 18;
    if (!len || len > 60) return;
    var iv = setInterval(function () {
      f++;
      var out = '';
      for (var i = 0; i < len; i++) {
        var ch = target[i];
        out += (ch === ' ' || i < (f / total) * len) ? ch : GLYPHS[(Math.random() * GLYPHS.length) | 0];
      }
      el.textContent = out;
      if (f >= total) { clearInterval(iv); el.textContent = target; }
    }, 38);
  }
  var pending = [];
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) { if (en.isIntersecting) reveal(en.target); });
  }, { threshold: .12, rootMargin: '0px 0px -40px 0px' });
  function reveal(el) {
    if (el.__gnDone) return;
    el.__gnDone = true;
    var sibs = el.parentElement ? Array.prototype.indexOf.call(el.parentElement.children, el) : 0;
    el.style.transitionDelay = Math.min(sibs, 5) * 70 + 'ms';
    el.classList.add('gn-in');
    setTimeout(function () { el.style.transitionDelay = ''; el.classList.remove('gn-rv', 'gn-in'); }, 1300);
    el.querySelectorAll('.eyebrow,.num,.stack-col > h3,.k').forEach(decode);
    io.unobserve(el);
  }
  revealEls.forEach(function (el) { el.classList.add('gn-rv'); io.observe(el); pending.push(el); });
  /* anchor jumps and fast scrolls can skip past an element; reveal everything above the fold line */
  var sweepQueued = false;
  window.addEventListener('scroll', function () {
    if (sweepQueued || !pending.length) return;
    sweepQueued = true;
    requestAnimationFrame(function () {
      sweepQueued = false;
      var line = window.innerHeight;
      pending = pending.filter(function (el) {
        if (el.__gnDone) return false;
        if (el.getBoundingClientRect().top < line) { reveal(el); return false; }
        return true;
      });
    });
  }, { passive: true });
  document.querySelectorAll('.hero .eyebrow,.page-header .eyebrow,.cs-hero .eyebrow').forEach(decode);

  if (!finePointer) return;

  /* ---------- tilt and spotlight ---------- */
  document.querySelectorAll('.pcard,.sc,.stack-col,.hero-card,.facts,.details,.related-card,.ai-note,.meta-box').forEach(function (el) {
    el.classList.add('gn-tilt');
    var max = el.matches('.hero-card,.ai-note,.meta-box') ? 4 : 8;
    el.addEventListener('pointermove', function (e) {
      var r = el.getBoundingClientRect();
      var px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
      el.classList.add('gn-live');
      el.style.setProperty('--ry', ((px - .5) * max * 2).toFixed(2) + 'deg');
      el.style.setProperty('--rx', ((.5 - py) * max * 2).toFixed(2) + 'deg');
      el.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
      el.style.setProperty('--my', (py * 100).toFixed(1) + '%');
    });
    el.addEventListener('pointerleave', function () {
      el.classList.remove('gn-live');
      el.style.setProperty('--rx', '0deg'); el.style.setProperty('--ry', '0deg');
    });
  });

  /* ---------- magnetic buttons ---------- */
  document.querySelectorAll('.btn').forEach(function (btn) {
    var pull = btn.matches('.pri') ? .32 : .2;
    btn.addEventListener('pointermove', function (e) {
      var r = btn.getBoundingClientRect();
      var x = e.clientX - (r.left + r.width / 2), y = e.clientY - (r.top + r.height / 2);
      btn.style.transform = 'translate(' + (x * pull).toFixed(1) + 'px,' + (y * pull * 1.2).toFixed(1) + 'px)';
    });
    btn.addEventListener('pointerleave', function () { btn.style.transform = ''; });
  });
})();
