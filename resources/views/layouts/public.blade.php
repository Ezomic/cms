<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
@include('partials.icons')
@yield('head')
@include('partials.fonts')
<style>
  :root{
    --bg:#08071c; --raise:#141235;
    --card:linear-gradient(160deg,rgba(28,25,64,.94),rgba(13,12,36,.94));
    --ink:#f2f0fb; --muted:#b3b0cf; --faint:#8f8cb2; --line:rgba(164,156,255,.14); --line-strong:rgba(164,156,255,.3);
    --primary:#a69eff; --soft:rgba(75,63,208,.26); --deep:#d4cfff;
    --brand:#4b3fd0; --brand-hi:#6a5cff; --cyan:#45e6cf;
    --ok:#5fe3a8; --ok-soft:rgba(95,227,168,.12); --danger:#ff8a80;
    --geo:'Jost','Futura','Avenir Next',system-ui,sans-serif;
    --body:'Inter',system-ui,-apple-system,sans-serif;
    --mono:'IBM Plex Mono',ui-monospace,Menlo,monospace;
    --r:10px; --r-lg:16px; --wrap:1120px;
    color-scheme:dark;
  }
  *{margin:0;padding:0;box-sizing:border-box;}
  html{scroll-behavior:smooth;background:var(--bg);}
  html.gn-anim{scroll-behavior:auto;}
  @media (prefers-reduced-motion:reduce){html{scroll-behavior:auto;}*{transition-duration:.01ms !important;animation-duration:.01ms !important;}}
  body{color:var(--ink);font-family:var(--body);line-height:1.55;-webkit-font-smoothing:antialiased;overflow-x:clip;min-height:100vh;display:flex;flex-direction:column;}

  /* backdrop: night gradient, the network canvas (added by night-grid.js) and a vignette, all behind the page */
  html::before{content:"";position:fixed;inset:0;z-index:-3;pointer-events:none;background:radial-gradient(900px 600px at 78% 18%,rgba(75,63,208,.34),transparent 70%),radial-gradient(700px 520px at 8% 70%,rgba(69,230,207,.1),transparent 70%),radial-gradient(600px 400px at 50% 110%,rgba(255,155,98,.08),transparent 70%),var(--bg);}
  #gn-canvas{position:fixed;inset:0;width:100%;height:100%;z-index:-2;pointer-events:none;display:block;}
  body::after{content:"";position:fixed;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(120% 90% at 50% 30%,transparent 55%,rgba(5,4,18,.75) 100%);}
  main{flex:1 0 auto;position:relative;isolation:isolate;}

  a{color:inherit;text-decoration:none;}
  ::selection{background:var(--brand);color:#fff;}
  a:focus-visible,button:focus-visible,input:focus-visible,textarea:focus-visible,select:focus-visible{outline:2px solid var(--primary);outline-offset:2px;border-radius:3px;}
  h1,h2,h3,h4{font-family:var(--geo);font-weight:700;letter-spacing:-.02em;color:var(--ink);}
  section[id]{scroll-margin-top:78px;}
  .wrap{max-width:var(--wrap);margin:0 auto;padding:0 28px;}
  .eyebrow{font-family:var(--mono);font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--cyan);}
  .eyebrow::before{content:"> ";color:var(--primary);}
  .skip-link{position:absolute;left:-9999px;top:0;z-index:100;background:var(--brand);color:#fff;font-family:var(--mono);font-size:13px;padding:10px 16px;}
  .skip-link:focus{left:0;}
  .tag{font-family:var(--mono);font-size:11px;color:var(--muted);background:rgba(8,7,28,.5);border:1px solid var(--line-strong);border-radius:20px;padding:3px 10px;white-space:nowrap;}

  /* page headlines: a slow sheen, and a scrim so the network never fights the copy */
  .hero h1,.page-header h1,.cs-hero h1{background:linear-gradient(100deg,#fff 0%,#fff 38%,#c9c2ff 52%,#8ff3e3 64%,#fff 78%,#fff 100%);background-size:260% 100%;background-position:100% 0;-webkit-background-clip:text;background-clip:text;color:transparent;animation:gn-sheen 9s ease-in-out infinite;letter-spacing:-.03em;}
  @keyframes gn-sheen{0%,100%{background-position:100% 0;}50%{background-position:0 0;}}
  .hero .grid > div:first-child,.page-header,.cs-hero{position:relative;}
  .hero .grid > div:first-child::before,.page-header::before,.cs-hero::before{content:"";position:absolute;inset:-40px -16px;z-index:-1;pointer-events:none;background:radial-gradient(closest-side,rgba(8,7,28,.72),rgba(8,7,28,.4) 60%,transparent);}

  /* buttons: indigo stays the main action */
  .btn{font-family:var(--geo);font-weight:600;font-size:14px;border-radius:var(--r);padding:12px 20px;display:inline-flex;align-items:center;gap:8px;border:1.5px solid transparent;cursor:pointer;transition:background .15s,border-color .15s,color .15s,box-shadow .25s,transform .25s cubic-bezier(.2,.8,.2,1);}
  .btn.pri{position:relative;background:linear-gradient(135deg,var(--brand-hi),var(--brand) 55%,#3a2fb0);color:#fff;box-shadow:0 0 0 1px rgba(166,158,255,.45) inset,0 8px 30px -6px rgba(75,63,208,.85);}
  .btn.pri:hover{background:linear-gradient(135deg,#7a6dff,var(--brand-hi) 55%,var(--brand));box-shadow:0 0 0 1px rgba(200,194,255,.7) inset,0 10px 40px -4px rgba(106,92,255,1);}
  .btn.pri.book-call{animation:gn-ping 3.2s ease-out infinite;}
  @keyframes gn-ping{0%{box-shadow:0 0 0 1px rgba(166,158,255,.45) inset,0 8px 30px -6px rgba(75,63,208,.85),0 0 0 0 rgba(106,92,255,.55);}70%,100%{box-shadow:0 0 0 1px rgba(166,158,255,.45) inset,0 8px 30px -6px rgba(75,63,208,.85),0 0 0 10px rgba(106,92,255,0);}}
  .btn.sec{background:rgba(20,18,48,.75);color:var(--ink);border-color:var(--line-strong);}
  .btn.sec:hover{border-color:var(--cyan);color:#fff;box-shadow:0 0 24px -6px rgba(69,230,207,.6);}
  .btn.sm{padding:9px 15px;font-size:13px;}
  .book-call-wrap{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;}
  .book-call-note{font-size:13.5px;color:var(--muted);}
  @media (max-width:560px){.btn.pri.book-call{width:100%;justify-content:center;}}

  /* nav */
  nav.site{position:sticky;top:0;z-index:50;background:rgba(8,7,28,.78);backdrop-filter:blur(8px);border-bottom:1px solid var(--line);}
  nav.site .wrap{display:flex;align-items:center;justify-content:space-between;height:66px;}
  .logo{display:flex;align-items:center;}
  .logo img{display:block;height:28px;width:auto;}
  .nav-links{display:flex;align-items:center;gap:26px;}
  .nav-links a.link{font-family:var(--geo);font-weight:500;font-size:14.5px;color:var(--muted);transition:color .15s;}
  .nav-links a.link:hover,.nav-links a.link.on{color:var(--ink);}
  .nav-links a.link.on{text-shadow:0 0 18px rgba(166,158,255,.7);}
  .lang-toggle{font-family:var(--mono);font-size:12px;color:var(--muted);border:1px solid var(--line-strong);border-radius:7px;padding:4px 9px;transition:color .15s,border-color .15s;}
  .lang-toggle:hover{color:var(--ink);border-color:var(--ink);}
  .nav-burger{display:none;background:none;border:1px solid var(--line-strong);border-radius:8px;width:40px;height:40px;cursor:pointer;padding:0;flex-direction:column;align-items:center;justify-content:center;gap:4px;}
  .nav-burger span{display:block;width:16px;height:2px;background:var(--ink);transition:transform .2s,opacity .2s;}
  .nav-burger[aria-expanded="true"] span:nth-child(1){transform:translateY(6px) rotate(45deg);}
  .nav-burger[aria-expanded="true"] span:nth-child(2){opacity:0;}
  .nav-burger[aria-expanded="true"] span:nth-child(3){transform:translateY(-6px) rotate(-45deg);}
  .mobile-menu{display:none;border-top:1px solid var(--line);background:rgba(8,7,28,.96);}
  .mobile-menu.open{display:block;}
  .mobile-menu .wrap{display:block;height:auto;padding-top:6px;padding-bottom:10px;}
  .mobile-menu a{display:block;font-family:var(--geo);font-weight:500;font-size:15px;color:var(--ink);padding:13px 0;border-bottom:1px solid var(--line);}
  .mobile-menu a:last-child{border-bottom:none;color:var(--muted);}
  @media (max-width:900px){.nav-desktop{display:none;}.nav-burger{display:flex;}}

  /* generic section */
  section.block{padding:66px 0;border-bottom:1px solid var(--line);}
  section.block:nth-of-type(even):not(.contact):not(.cta){background:linear-gradient(180deg,rgba(8,7,28,.55),rgba(14,12,40,.72));}
  .section-head{margin-bottom:38px;}
  .section-head .eyebrow{display:block;margin-bottom:12px;}
  .section-head h2{position:relative;display:inline-block;font-size:clamp(1.5rem,3vw,2.1rem);}
  .section-head h2::after{content:"";position:absolute;left:0;bottom:-10px;height:2px;width:100%;background:linear-gradient(90deg,var(--cyan),var(--brand-hi) 60%,transparent);transform-origin:left;transition:transform 1.1s cubic-bezier(.2,.8,.2,1) .15s;}

  /* work / project cards */
  .card-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;}
  .pcard{display:flex;flex-direction:column;background:var(--card);border:1px solid var(--line);border-radius:var(--r-lg);overflow:hidden;transition:border-color .15s;}
  .pcard:hover{border-color:rgba(166,158,255,.55);}
  .pcard .thumb{height:auto;aspect-ratio:16/10;background:var(--soft);object-fit:cover;width:100%;display:block;}
  .pcard .thumb.ph{display:flex;align-items:flex-end;padding:12px;background:radial-gradient(circle at 30% 30%,rgba(106,92,255,.55),transparent 60%),linear-gradient(135deg,#1b1846,#0c0b24);}
  .pcard .thumb.ph .k{font-family:var(--mono);font-size:10.5px;color:var(--cyan);background:rgba(8,7,28,.85);border-radius:20px;padding:3px 9px;}
  .pcard .in{padding:16px 17px 18px;flex:1;display:flex;flex-direction:column;}
  .pcard h3{font-size:17px;}
  .pcard .meta{font-family:var(--mono);font-size:11px;color:var(--faint);margin-top:4px;}
  .pcard p{font-size:13.5px;color:var(--muted);margin-top:8px;}
  .pcard .outcome{font-size:14px;font-weight:600;line-height:1.4;color:var(--ink);margin-top:12px;padding-left:10px;border-left:3px solid var(--cyan);}
  .pcard .tags{display:flex;flex-wrap:wrap;gap:6px;margin-top:auto;padding-top:14px;}
  @media (max-width:820px){.card-grid{grid-template-columns:1fr 1fr;}}
  @media (max-width:560px){.card-grid{grid-template-columns:1fr;}}

  /* card tilt and spotlight, enabled by night-grid.js on fine pointers */
  .gn-tilt{position:relative;transform:perspective(900px) rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg)) translateZ(0);transition:transform .5s cubic-bezier(.2,.8,.2,1),border-color .2s,box-shadow .3s;transform-style:preserve-3d;}
  .gn-tilt.gn-live{transition:transform .08s linear,border-color .2s,box-shadow .3s;}
  .gn-tilt::after{content:"";position:absolute;inset:0;border-radius:inherit;pointer-events:none;opacity:0;transition:opacity .3s;background:radial-gradient(380px circle at var(--mx,50%) var(--my,50%),rgba(166,158,255,.18),transparent 45%);}
  .gn-tilt:hover::after{opacity:1;}
  .gn-tilt:hover{border-color:rgba(166,158,255,.55);box-shadow:0 24px 60px -24px rgba(75,63,208,.9),0 0 0 1px rgba(69,230,207,.12);}

  /* reveal on enter: night-grid.js adds gn-anim only when it runs and motion is allowed, so content never stays hidden */
  .gn-anim .gn-rv{opacity:0;transform:translateY(18px);transition:opacity .7s ease,transform .8s cubic-bezier(.2,.8,.2,1);}
  .gn-anim .gn-rv.gn-in{opacity:1;transform:none;}
  .gn-anim .gn-rv.gn-in.gn-tilt{transform:perspective(900px) rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg));}
  .gn-anim .section-head.gn-rv:not(.gn-in) h2::after{transform:scaleX(0);}

  /* process steps (.step lives in the page views): the top rule carries a travelling pulse */
  .step::before{content:"";position:absolute;top:-1px;left:0;height:2px;width:100%;background:linear-gradient(90deg,transparent,var(--cyan) 50%,transparent) no-repeat;background-size:40% 100%;animation:gn-flow 3.4s linear infinite;}
  .step:nth-child(2)::before{animation-delay:.85s;}
  .step:nth-child(3)::before{animation-delay:1.7s;}
  .step:nth-child(4)::before{animation-delay:2.55s;}
  @keyframes gn-flow{0%{background-position:-60% 0;}100%{background-position:160% 0;}}

  .gn-hud{position:absolute;right:28px;bottom:16px;font-family:var(--mono);font-size:11px;letter-spacing:.06em;color:var(--faint);display:flex;gap:18px;pointer-events:none;user-select:none;}
  .gn-hud b{color:var(--cyan);font-weight:500;font-variant-numeric:tabular-nums;}
  @media (max-width:820px){.gn-hud{display:none;}}

  @media (prefers-reduced-motion:reduce){
    .hero h1,.page-header h1,.cs-hero h1{animation:none;background-position:50% 0;}
    .btn.pri.book-call,.step::before{animation:none;}
    .gn-tilt{transform:none !important;}
  }

  /* footer */
  footer.site{padding:34px 0;background:rgba(6,5,20,.85);border-top:1px solid var(--line);}
  footer.site .wrap{display:flex;justify-content:space-between;flex-wrap:wrap;gap:12px;font-size:13px;color:var(--faint);}
  footer.site a:hover{color:var(--cyan);}
  footer.site .landing-links{flex-basis:100%;line-height:1.9;}
</style>
@stack('styles')
</head>
<body>

<a class="skip-link" href="#main">{{ __('site.skip_to_content') }}</a>

@include('partials.public-nav')

<main id="main" tabindex="-1">
@yield('content')
</main>

@include('partials.public-footer')

<script>
  (function(){
    var burger = document.querySelector('.nav-burger');
    var menu = document.getElementById('mobile-menu');
    if (!burger || !menu) return;
    burger.addEventListener('click', function(){
      var open = menu.classList.toggle('open');
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    menu.querySelectorAll('a').forEach(function(link){
      link.addEventListener('click', function(){
        menu.classList.remove('open');
        burger.setAttribute('aria-expanded', 'false');
      });
    });
  })();
</script>
@isset($pageViewToken)
{{-- Page views are counted here, not on the server (CMS-175): once, when the
     page is actually on screen. No cookie, and only the referring address is
     sent along, of which the server keeps the host. Clicks on the contact
     buttons (data-cta) are reported the same way (CMS-176). --}}
<script>
  (function(){
    if (navigator.webdriver || !window.fetch) return;
    var sent = false;
    function report(){
      if (sent || document.visibilityState !== 'visible') return;
      sent = true;
      try {
        fetch(@json(route('page-views.store', [], false)), {
          method: 'POST',
          keepalive: true,
          credentials: 'omit',
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: JSON.stringify({token: @json($pageViewToken), referrer: document.referrer})
        }).catch(function(){});
      } catch (e) {}
    }
    report();
    document.addEventListener('visibilitychange', report);

    // Clicks on the contact buttons (CMS-176). Reported alongside the click,
    // never in its way: nothing is prevented and nothing waits for an answer.
    document.addEventListener('click', function(event){
      var el = event.target && event.target.closest ? event.target.closest('[data-cta]') : null;
      if (!el) return;
      try {
        fetch(@json(route('cta-clicks.store', [], false)), {
          method: 'POST',
          keepalive: true,
          credentials: 'omit',
          headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
          body: JSON.stringify({token: @json($pageViewToken), button: el.getAttribute('data-cta')})
        }).catch(function(){});
      } catch (e) {}
    });
  })();
</script>
@endisset
<script src="/js/night-grid.js" defer></script>
@stack('scripts')

</body>
</html>
