<?php
require __DIR__ . '/inc/bootstrap.php';
try { $c = gj_config(); } catch (Throwable $ex) { $c = gj_merge(gj_defaults(), []); }
$pub = gj_public($c);
$tel = $c['contacto']['telefono'];
$h = $c['horario'];
$hFilas = gj_horario_filas($c);              // con MrMatriz conectado, el horario viene de MrMatriz
$horaCorta = implode(' ', $hFilas[0]);
$horaLarga = implode(' · ', array_map(fn($f) => implode(' ', $f), $hFilas));
$cierre = gj_cierre($c);                      // «Cerrado por feriado» activado en MrMatriz
$L = $c['local']; $L2 = $c['local2']; $LOC = gj_locales($c);
$mapsUrl = gj_maps_url($L['direccion'], $L['comuna']);
$items = $c['precios']['items'];
$mp = (string)$c['precios']['mas_pedido'];
$fmt = fn($v) => $v === null || $v === '' ? null : number_format((int)$v, 0, ',', '.');
$tagKg = $mp && isset($items[$mp]) ? $mp : '11';
$tagL = gj_precio_info($c, $tagKg, 'local'); $tagD = gj_precio_info($c, $tagKg, 'domicilio');
$tagOp = array_filter([['l', $tagL], ['d', $tagD]], fn($x) => $x[1]['final'] !== null);
usort($tagOp, fn($a, $b) => $a[1]['final'] <=> $b[1]['final']);
$tagMin = $tagOp ? (int)$tagOp[0][1]['final'] : null;
$tagModo = $tagOp && $tagOp[0][0] === 'l' ? 'en local' : 'a domicilio';
$tagQr = $tagOp && $tagOp[0][1]['qr'] !== null;
$textoQr = $c['precios']['texto_qr'] ?: 'con el uso de descuento QR';
$CYL = ['5' => [166, 36], '11' => [188, 40], '15' => [218, 48], '45' => [336, 30]];
$redes = array_filter($c['redes']);
$desc = !empty($c['precios']['descuento']);
$pedirUrl = gj_pedir_url($c);   // página «Pide tu gas» de MrMatriz (la misma del QR)
$pedirAttr = $pedirUrl !== '' ? 'href="' . e($pedirUrl) . '"' : 'href="tel:' . e(preg_replace('/[^\d+]/', '', $c['contacto']['telefono'])) . '"';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate'); // los precios vienen de MrMatriz: que el navegador y la caché del hosting no muestren precios viejos
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($c['seo']['titulo']) ?></title>
<meta name="description" content="<?= e($c['seo']['descripcion']) ?>">
<meta name="theme-color" content="#01a0e1">
<meta property="og:title" content="<?= e($c['seo']['titulo']) ?>">
<meta property="og:description" content="<?= e($c['seo']['descripcion']) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="es_CL">
<meta property="og:site_name" content="Gas Don Miguel">
<meta property="og:url" content="https://gasdonmiguel.cl/">
<meta property="og:image" content="https://gasdonmiguel.cl/img/logo-link.jpg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:alt" content="Logo de Gas Don Miguel y cilindros de gas Gasco">
<meta property="og:image" content="https://gasdonmiguel.cl/img/logo-google.jpg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="1200">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="https://gasdonmiguel.cl/img/logo-link.jpg">
<meta name="robots" content="index,follow,max-image-preview:large">
<link rel="canonical" href="https://gasdonmiguel.cl/">
<?php // Datos para Google: nombre del sitio, logo, imagen principal y sucursales (salen del panel)
$u = 'https://gasdonmiguel.cl/'; $img = $u . 'img/logo-google.jpg';
$grafo = [
  ['@type' => 'WebSite', '@id' => $u . '#sitio', 'name' => 'Gas Don Miguel', 'alternateName' => ['Don Miguel', 'gasdonmiguel.cl'], 'url' => $u, 'inLanguage' => 'es-CL', 'publisher' => ['@id' => $u . '#empresa']],
  ['@type' => 'Organization', '@id' => $u . '#empresa', 'name' => 'Gas Don Miguel', 'url' => $u, 'logo' => $u . 'favicon-512.png', 'image' => $img, 'telephone' => $tel] + ($redes ? ['sameAs' => array_values($redes)] : []),
  ['@type' => 'WebPage', '@id' => $u . '#pagina', 'url' => $u, 'name' => $c['seo']['titulo'], 'description' => $c['seo']['descripcion'], 'isPartOf' => ['@id' => $u . '#sitio'], 'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $img, 'width' => 1200, 'height' => 1200]],
];
foreach ($LOC as $n => $x) $grafo[] = ['@type' => 'LocalBusiness', '@id' => $u . '#local' . ($n + 1), 'name' => 'Gas Don Miguel' . ($x['comuna'] ? ' ' . $x['comuna'] : ''), 'url' => $u . '#locales', 'image' => $img, 'telephone' => $tel, 'parentOrganization' => ['@id' => $u . '#empresa'], 'address' => ['@type' => 'PostalAddress', 'streetAddress' => $x['direccion'], 'addressLocality' => $x['comuna'], 'addressRegion' => 'Región Metropolitana', 'addressCountry' => 'CL']];
?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@graph' => $grafo], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<link rel="icon" href="/favicon.ico?v=8" sizes="48x48">
<link rel="icon" href="/favicon.svg?v=8" type="image/svg+xml">
<link rel="icon" href="/favicon-96.png?v=8" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=6">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
html{-webkit-text-size-adjust:100%}
:root{padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
body{margin:0}
img{max-width:100%}
[hidden]{display:none!important}
.mapa{margin-top:20px;border-radius:16px;overflow:hidden;border:1px solid var(--line);aspect-ratio:16/10;max-width:100%;background:var(--soft)}
.mapa iframe{display:block;width:100%;height:100%;border:0}
</style>
<style>
/* Layout: página blanca de catálogo; títulos serif azul marino, cilindros como fotografía de producto sobre un pedestal suave, líneas finas en vez de cajas. */
:root{
  --bg:#ffffff; --bg-2:#f8f8f8; --ink:#26282c; --brand:#01a0e1; --brand-2:#2fb6ee;
  --rojo:#ed2939; --celeste:#01a0e1; --celeste-osc:#0077a8;
  --muted:#5f6368; --line:#e3e4e6; --soft:#f4f5f6; --wa:#1fb855;
  --f-serif:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
  --f-sans:"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;
  --ease:cubic-bezier(.2,.8,.2,1);
}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{background:var(--bg);color:var(--ink);font-family:var(--f-sans);font-size:16px;line-height:1.65;-webkit-font-smoothing:antialiased}
h1,h2,h3{margin:0;font-weight:400;text-wrap:balance}
p{margin:0}
a{color:inherit}
.wrap{max-width:1180px;margin:0 auto;padding-left:max(20px,env(safe-area-inset-left,0px));padding-right:max(20px,env(safe-area-inset-right,0px))}
.eyebrow{display:inline-flex;align-items:center;gap:10px;font-size:12px;font-weight:600;letter-spacing:.22em;text-transform:uppercase;color:var(--brand)}
.eyebrow::before{content:"";width:22px;height:1px;background:currentColor}
.serif{font-family:var(--f-serif)}
.serif em{font-style:italic;color:var(--brand)}

.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;font:600 14.5px/1 var(--f-sans);letter-spacing:.01em;padding:16px 26px;border-radius:999px;border:1px solid transparent;cursor:pointer;text-decoration:none;transition:background .3s,color .3s,border-color .3s,transform .3s var(--ease)}
.btn:hover{transform:translateY(-2px)}
.btn:focus-visible,.copy:focus-visible,.fab:focus-visible,.contact:focus-visible,.social a:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}
.btn-dark{background:var(--rojo);color:#fff}
.btn-dark:hover{background:var(--brand)}
.btn-ghost{border-color:var(--line);color:var(--ink);background:#fff}
.btn-ghost:hover{border-color:var(--ink)}
.copy{font:600 13px var(--f-sans);padding:9px 16px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--ink);cursor:pointer;transition:border-color .3s}
.copy:hover{border-color:var(--ink)}

/* ---------- NAV ---------- */
.top{position:sticky;top:env(safe-area-inset-top,0px);z-index:15;background:#ffffffe6;backdrop-filter:saturate(1.4) blur(14px);border-bottom:1px solid transparent;transition:border-color .3s}
.top.scrolled{border-bottom-color:var(--line)}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);z-index:16;background:#fff}
.nav{display:flex;align-items:center;justify-content:space-between;gap:16px;padding-block:18px}
.logo{display:flex;align-items:center;gap:12px;text-decoration:none;font-weight:700;font-size:18px;letter-spacing:-.01em;color:var(--ink)}
.logo-mark{width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:var(--rojo);color:#fff;font-family:var(--f-serif);font-size:17px;letter-spacing:.02em}

/* ---------- HERO ---------- */
.hero{position:relative;overflow:hidden}
.hero-grid{display:grid;grid-template-columns:1fr 1.05fr;gap:40px;align-items:center;padding-block:56px 40px}
.hero-copy{display:flex;flex-direction:column;gap:26px;min-width:0}
.hero h1{font-family:var(--f-serif);font-weight:500;font-size:clamp(38px,4.6vw,64px);line-height:1.08;letter-spacing:-.015em}
.hero h1 em{font-style:italic;color:var(--brand)}
.contacts{display:grid;grid-template-columns:1fr 1fr;gap:12px;max-width:520px}
.contact{display:flex;align-items:center;gap:14px;padding:16px 18px;border-radius:18px;border:1px solid var(--line);background:#fff;text-decoration:none;transition:border-color .3s,box-shadow .3s,transform .3s var(--ease);min-width:0}
.contact:hover{border-color:transparent;box-shadow:0 18px 40px -22px #26282c55;transform:translateY(-3px)}
.contact .ic{flex:none;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;color:#fff;background:var(--rojo)}
.contact.wa .ic{background:var(--wa)}
.contact small{display:block;font-size:12px;color:var(--muted);letter-spacing:.04em}
.contact b{display:block;font-size:16px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.num-row{display:flex;flex-wrap:wrap;align-items:center;gap:14px;font-size:14px;color:var(--muted)}
.num-row .phone-num{font-weight:700;color:var(--ink);font-variant-numeric:tabular-nums;user-select:all}
.hero .lead{color:var(--muted);font-size:17px;max-width:30em;padding-top:20px;border-top:1px solid var(--line)}

/* Vitrina de cilindros */
.stage{position:relative;min-width:0;padding-top:30px}
.stage::before{content:"";position:absolute;left:50%;top:44%;width:94%;aspect-ratio:1;transform:translate(-50%,-50%);border-radius:50%;background:radial-gradient(circle at 50% 45%,#e3f5fd 0%,#f4fbfe 45%,#ffffff00 70%);z-index:0}
.lineup{position:relative;z-index:1;display:flex;align-items:flex-end;justify-content:center;gap:clamp(4px,1.2vw,14px)}
.unit{display:flex;flex-direction:column;align-items:center;gap:14px;min-width:0;animation:rise 1.1s var(--ease) both}
.unit:nth-child(1){animation-delay:.05s}.unit:nth-child(2){animation-delay:.15s}.unit:nth-child(3){animation-delay:.25s}.unit:nth-child(4){animation-delay:.35s}
@keyframes rise{from{transform:translateY(40px)}to{transform:none}}
.unit .cyl-svg{width:100%;transition:transform .5s var(--ease)}
.unit:hover .cyl-svg{transform:translateY(-8px)}
.unit svg{display:block;width:100%;height:auto}
.unit .lbl{font-family:var(--f-serif);font-size:clamp(20px,2vw,26px);line-height:1;color:var(--ink)}
.unit .lbl small{font-family:var(--f-sans);font-size:11px;font-weight:600;letter-spacing:.14em;color:var(--muted);margin-left:4px}
.u5{width:19%}.u11{width:20%}.u15{width:25.5%}.u45{width:20%}
.floor{position:relative;z-index:1;height:1px;margin:0 6% 0;background:linear-gradient(90deg,transparent,var(--line) 20%,var(--line) 80%,transparent)}

/* Franja de beneficios */
.perks{border-block:1px solid var(--line)}
.perks .wrap{display:grid;grid-template-columns:repeat(4,1fr)}
.perks div{display:flex;align-items:center;gap:14px;padding-block:22px;font-size:14.5px;font-weight:600;min-width:0}
.perks div + div{padding-left:24px;border-left:1px solid var(--line)}
.perks svg{flex:none;color:var(--brand)}

/* ---------- SECCIONES ---------- */
section.band{padding-block:110px}
.sec-head{display:flex;flex-direction:column;gap:16px;max-width:680px;margin-bottom:56px}
.sec-head h2{font-family:var(--f-serif);font-weight:500;font-size:clamp(32px,3.6vw,48px);line-height:1.12;letter-spacing:-.01em}
.sec-head h2 em{font-style:italic;color:var(--brand)}
.sec-head p{color:var(--muted);font-size:17px}
.reveal{animation:none}
@supports (animation-timeline: view()){
  .reveal{animation:fadeUp linear both;animation-timeline:view();animation-range:entry 0% entry 40%}
  @keyframes fadeUp{from{opacity:.25;transform:translateY(28px)}to{opacity:1;transform:none}}
}

/* Descuentos */
.deal{position:relative;overflow:hidden;display:grid;grid-template-columns:1fr 1.2fr;gap:48px;align-items:center;padding:56px;border-radius:28px;color:#fff;background:radial-gradient(600px 400px at 100% 0%,#2fb6ee 0%,transparent 60%),linear-gradient(140deg,#0077a8 0%,#0088c4 100%)}
.deal::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 40%,#ffffff14 50%,transparent 60%);background-size:250% 100%;animation:sheen 7s ease-in-out infinite;pointer-events:none}
@keyframes sheen{0%,60%{background-position:120% 0}100%{background-position:-120% 0}}
.deal-copy{position:relative;z-index:1;display:flex;flex-direction:column;align-items:flex-start;gap:18px;min-width:0}
.deal .eyebrow{color:#ffffff}
.deal h2{font-family:var(--f-serif);font-weight:500;font-size:clamp(30px,3.2vw,44px);line-height:1.12}
.deal h2 em{font-style:italic;color:#ffffff}
.deal-copy p{color:#ffffff;max-width:28em}
.deal .btn{background:#fff;color:var(--ink)}
.deal-items{position:relative;z-index:1;display:grid;grid-template-columns:1fr 1fr;gap:16px;min-width:0}
.offer{display:flex;align-items:flex-end;gap:16px;padding:24px 22px;border-radius:20px;background:#ffffff10;border:1px solid #ffffff22;min-width:0;transition:background .3s,transform .4s var(--ease)}
.offer:hover{background:#ffffff18;transform:translateY(-4px)}
.offer-pic{flex:none;width:30%;max-width:96px}
.offer-pic svg{display:block;width:100%;height:auto}
.offer-txt{display:flex;flex-direction:column;gap:4px;min-width:0;padding-bottom:4px}
.offer-kg{font-size:11.5px;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:#ffffff}
.offer-amt{font-family:var(--f-serif);font-weight:600;font-size:clamp(30px,2.8vw,40px);line-height:1;font-variant-numeric:tabular-nums;white-space:nowrap}
.offer-amt small{font-size:.55em;margin-right:3px;vertical-align:.45em}
.offer-lbl{font-size:13.5px;color:#ffffff}
.deal-note{margin-top:16px;font-size:13px;color:var(--muted)}

/* Cilindros */
.cyl-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:20px}
.cyl{position:relative;display:flex;flex-direction:column;align-items:center;gap:18px;min-width:0}
.cyl .pic{width:100%;aspect-ratio:4/5;max-width:100%;display:flex;align-items:flex-end;justify-content:center;padding:28px 0 26px;border-radius:22px;background:radial-gradient(80% 60% at 50% 35%,#ffffff 0%,#f4f5f6 70%,#e8e8e8 100%);overflow:hidden;transition:box-shadow .4s}
.cyl:hover .pic{box-shadow:0 30px 50px -36px #26282c88}
.cyl .pic > div{transition:transform .5s var(--ease)}
.cyl:hover .pic > div{transform:translateY(-8px) scale(1.02)}
.cyl .pic svg{display:block;width:100%;height:auto}
.cyl .meta{display:flex;align-items:baseline;justify-content:space-between;width:100%;padding-inline:4px;border-top:1px solid var(--line);padding-top:14px}
.cyl .kg{font-family:var(--f-serif);font-weight:500;font-size:34px;line-height:1}
.cyl .kg small{font-family:var(--f-sans);font-size:12px;font-weight:600;letter-spacing:.14em;color:var(--muted);margin-left:6px}
.cyl .use{font-size:12px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
.tag{position:absolute;top:16px;left:16px;z-index:2;font-size:10.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;padding:6px 11px;border-radius:999px;background:var(--rojo);color:#fff}

/* Locales */
.locales{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.local{display:grid;grid-template-columns:auto 1fr;gap:28px;padding:36px;border-radius:24px;border:1px solid var(--line);background:#fff;transition:box-shadow .4s,border-color .4s;min-width:0}
.local:hover{border-color:transparent;box-shadow:0 30px 60px -40px #26282c77}
.local .big{font-family:var(--f-serif);font-weight:500;font-size:60px;line-height:.85;color:var(--brand)}
.local h3{font-family:var(--f-serif);font-weight:500;font-size:28px;line-height:1.1;margin-bottom:18px}
.local dl{display:grid;grid-template-columns:auto 1fr;gap:12px 20px;margin:0;font-size:15px}
.local dt{font-size:11.5px;font-weight:600;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);padding-top:3px}
.local dd{margin:0}
.local > div{min-width:0}

/* Pasos */
.alt{background:var(--bg-2)}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:40px;position:relative}
.step{display:flex;flex-direction:column;gap:12px;padding-top:26px;border-top:1px solid #d9d9d9;position:relative}
.step::before{content:"";position:absolute;left:0;top:-1px;height:2px;width:48px;background:var(--brand)}
.step .k{font-family:var(--f-serif);font-weight:500;font-size:48px;line-height:1;color:var(--brand)}
.step h3{font-size:20px;font-weight:700;letter-spacing:-.01em}
.step p{color:var(--muted)}

/* Seguridad */
.safety{display:grid;grid-template-columns:.95fr 1.05fr;gap:72px;align-items:start}
.safety .sec-head{margin-bottom:0}
.emergency{margin-top:12px;padding:28px;border-radius:22px;background:var(--soft);display:flex;flex-direction:column;gap:12px}
.emergency b.q{font-family:var(--f-serif);font-weight:500;font-size:26px;line-height:1.1;color:var(--ink)}
.emergency p{color:var(--ink);font-size:15.5px}
.emergency .nums{display:flex;flex-wrap:wrap;gap:10px;margin-top:4px}
.emergency .nums span{display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;background:#fff;font-weight:700;font-size:14.5px;font-variant-numeric:tabular-nums}
.emergency .nums span.hot{background:var(--rojo);color:#fff}
.safety-list{list-style:none;margin:0;padding:0}
.safety-list li{display:grid;grid-template-columns:64px 1fr;gap:16px;padding:26px 0;border-bottom:1px solid var(--line)}
.safety-list li:first-child{border-top:1px solid var(--line)}
.safety-list .n{font-family:var(--f-serif);font-size:36px;line-height:1;color:var(--brand)}
.safety-list b{display:block;font-size:17.5px;margin-bottom:6px}
.safety-list span{color:var(--muted)}

/* CTA final */
.final{border-top:1px solid var(--line);background:radial-gradient(700px 360px at 90% 100%,#e3f5fd 0%,transparent 65%),#fff}
.final-grid{display:grid;grid-template-columns:1.15fr .85fr;gap:48px;align-items:center;padding-block:110px}
.final h2{font-family:var(--f-serif);font-weight:500;font-size:clamp(36px,4.4vw,60px);line-height:1.08}
.final h2 em{font-style:italic;color:var(--brand)}
.final p{color:var(--muted);font-size:18px;margin-top:20px}
.final-box{display:flex;flex-direction:column;gap:16px;padding:32px;border-radius:24px;border:1px solid var(--line);background:#fff;box-shadow:0 30px 60px -45px #26282c66;min-width:0}
.final-box small{font-size:11.5px;font-weight:600;letter-spacing:.18em;text-transform:uppercase;color:var(--muted)}
.final-box .phone-num{font-family:var(--f-serif);font-weight:500;font-size:clamp(28px,3vw,38px);line-height:1;font-variant-numeric:tabular-nums;user-select:all}
.final-box .row{display:flex;flex-wrap:wrap;gap:10px}

/* Footer */
footer{border-top:1px solid var(--line);background:var(--bg-2);color:var(--ink);font-size:15px}
.foot{display:grid;grid-template-columns:1.2fr 1.1fr 1fr .9fr;gap:44px;padding-block:72px 52px}
.foot > div{display:flex;flex-direction:column;gap:12px;min-width:0}
.foot h4{margin:0 0 6px;font-size:11.5px;font-weight:700;letter-spacing:.2em;text-transform:uppercase;color:var(--muted)}
.foot a{text-decoration:none;color:var(--ink);transition:color .3s}
.foot a:hover{color:var(--brand)}
.f-logo{display:flex;align-items:center;gap:12px;font-weight:700;font-size:22px}
.f-logo span{width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:var(--rojo);color:#fff;font-family:var(--f-serif);font-weight:400;font-size:20px}
.foot p,.social-note{color:var(--muted)}
.social-note{font-size:13px}
.foot .big{font-family:var(--f-serif);font-weight:500;font-size:24px;line-height:1.1;font-variant-numeric:tabular-nums}
.foot hr{width:100%;border:0;border-top:1px solid var(--line);margin:6px 0}
.social{display:flex;gap:10px;margin-top:6px}
.social a{width:46px;height:46px;border-radius:50%;display:grid;place-items:center;background:#fff;border:1px solid var(--line);transition:transform .3s var(--ease),border-color .3s}
.social a:hover{transform:translateY(-3px);border-color:var(--ink)}
.emg{display:inline-flex;align-items:center;gap:8px;align-self:flex-start;padding:9px 16px;border-radius:999px;background:var(--rojo);color:#fff;font-weight:700;font-variant-numeric:tabular-nums}
.hours{margin:0;display:flex;flex-direction:column;gap:2px}
.hours dt{color:var(--muted);font-size:14px}
.hours dd{margin:0 0 14px;font-family:var(--f-serif);font-weight:500;font-size:22px;line-height:1.15;font-variant-numeric:tabular-nums}
.foot-bottom{border-top:1px solid var(--line)}
.foot-bottom .wrap{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;padding-block:22px;font-size:13px;color:var(--muted)}

/* Flotantes */
.fab{position:fixed;right:calc(18px + env(safe-area-inset-right,0px));z-index:20;display:flex;align-items:center;gap:10px;text-decoration:none;font-weight:700;border-radius:999px;transition:transform .3s var(--ease)}
.fab:hover{transform:translateY(-3px)}
.fab-call{bottom:calc(18px + env(safe-area-inset-bottom,0px));padding:15px 22px;background:var(--rojo);color:#fff;box-shadow:0 16px 34px -14px #26282caa}
.fab-wa{bottom:calc(84px + env(safe-area-inset-bottom,0px));width:52px;height:52px;justify-content:center;background:var(--wa);color:#fff;box-shadow:0 14px 30px -12px #1fb855}
.fab-wa::after{content:"";position:absolute;inset:0;border-radius:50%;border:2px solid var(--wa);animation:ring 2.4s ease-out infinite}
@keyframes ring{0%{transform:scale(1);opacity:.7}100%{transform:scale(1.6);opacity:0}}
.toast{position:fixed;left:50%;bottom:calc(150px + env(safe-area-inset-bottom,0px));transform:translateX(-50%);background:var(--rojo);color:#fff;padding:10px 18px;border-radius:999px;font-size:14px;font-weight:600;z-index:30}

/* Responsivo */
@media (max-width:980px){
  .hero-grid,.safety,.final-grid,.deal{grid-template-columns:1fr}
  .stage{max-width:560px;width:100%;margin:0 auto}
  .cyl-grid{grid-template-columns:repeat(2,1fr)}
  .perks .wrap{grid-template-columns:1fr 1fr}
  .perks div:nth-child(3){padding-left:0;border-left:0}
  .perks div:nth-child(n+3){border-top:1px solid var(--line)}
  .locales,.steps{grid-template-columns:1fr}
  .steps{gap:32px}
  .deal{padding:40px 32px;gap:32px}
  .foot{grid-template-columns:1fr 1fr}
  .safety{gap:48px}
}
@media (max-width:560px){
  section.band{padding-block:80px}
  .hero-grid{padding-block:32px 24px}
  .contacts{grid-template-columns:1fr}
  .perks div{font-size:13px;gap:10px}
  .perks div + div{padding-left:14px}
  .deal{padding:30px 20px;border-radius:22px}
  .deal-items{grid-template-columns:1fr}
  .local{grid-template-columns:1fr;gap:12px;padding:28px}
  .local .big{font-size:52px}
  .foot{grid-template-columns:1fr;gap:36px;padding-block:56px 40px}
  .fab-call span{display:none}
  .fab-call{padding:15px}
  .cyl-grid{gap:14px}
  .cyl .kg{font-size:30px}
  .cyl .use{display:none}
}
@media (prefers-reduced-motion:reduce){
  *,*::before,*::after{animation:none!important;transition:none!important}
  html{scroll-behavior:auto}
}
h1,h2,h3,.serif{font-variant-numeric:lining-nums}
.unit .lbl,.cyl .kg,.offer-amt,.hours dd,.foot .big,.final-box .phone-num,.step .k,.local .big,.safety-list .n{font-variant-numeric:lining-nums tabular-nums}

/* Tipografía única: Plus Jakarta Sans */
h1,h2,h3,.serif,.unit .lbl,.cyl .kg,.offer-amt,.hours dd,.foot .big,.final-box .phone-num,.step .k,.local .big,.safety-list .n,.emergency b.q,.local h3{font-weight:700!important;letter-spacing:-.025em}
h1 em,h2 em{font-style:normal!important}
.hero h1{font-weight:800!important;font-size:clamp(36px,4.4vw,60px);line-height:1.08;letter-spacing:-.035em}
.sec-head h2,.deal h2{letter-spacing:-.03em}
.final h2{font-weight:800!important;letter-spacing:-.035em}
.logo-mark,.f-logo span{font-weight:800;font-size:14px;letter-spacing:0}
.f-logo span{font-size:16px}
.step .k,.local .big,.safety-list .n{font-weight:300!important;letter-spacing:-.04em}
.unit .lbl{font-size:clamp(18px,1.8vw,22px)}

.foto-cil{display:block;width:100%;height:auto;filter:drop-shadow(0 18px 18px #26282c2e)}
.cyl .pic .foto-cil{filter:drop-shadow(0 14px 14px #26282c26)}
.offer .foto-cil{filter:drop-shadow(0 12px 14px #26282c66)}
.deal-home{margin-top:20px;background:radial-gradient(600px 400px at 0% 100%,#2fb6ee 0%,transparent 60%),linear-gradient(220deg,#0077a8 0%,#0088c4 100%)}
.offer-qr{display:inline-flex;align-items:center;gap:6px;margin-top:6px;align-self:flex-start;font-size:12px;font-weight:600;color:#fff;padding:5px 10px;border-radius:999px;background:#ffffff1f;white-space:nowrap}

/* Zonas de reparto */
.zonas{padding-top:0}
.zonas-grid{display:grid;grid-template-columns:.9fr 1.1fr;gap:64px;align-items:start;padding:56px;border-radius:28px;background:linear-gradient(160deg,#f8f8f8,#f4f5f6)}
.zonas .sec-head{margin-bottom:0}
.zonas-cta{display:flex;flex-wrap:wrap;align-items:center;gap:14px;margin-top:10px;font-weight:600}
.comunas{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:12px;align-content:flex-start}
.comunas li{display:inline-flex;align-items:center;gap:10px;padding:14px 20px 14px 16px;border-radius:999px;background:#fff;border:1px solid var(--line);font-weight:600;font-size:15.5px;color:var(--ink);box-shadow:0 8px 20px -18px #26282c88;transition:transform .3s var(--ease),border-color .3s,box-shadow .3s}
.comunas li svg{color:var(--brand);flex:none}
.comunas li:hover{transform:translateY(-3px);border-color:var(--brand);box-shadow:0 14px 26px -18px #01a0e1aa}
@media (max-width:980px){.zonas-grid{grid-template-columns:1fr;gap:36px;padding:40px 32px}}
@media (max-width:560px){.zonas-grid{padding:30px 20px;border-radius:22px}.comunas{gap:8px}.comunas li{padding:11px 16px 11px 12px;font-size:14.5px}}

.addr{color:var(--ink);text-decoration:underline;text-decoration-color:#01a0e155;text-underline-offset:3px;transition:text-decoration-color .3s}
.addr:hover{text-decoration-color:var(--brand)}
.maps{display:inline-flex;align-items:center;gap:8px;margin-top:22px;padding:12px 18px;border-radius:999px;background:var(--rojo);color:#fff;font-weight:600;font-size:14px;text-decoration:none;transition:background .3s,transform .3s var(--ease)}
.maps:hover{background:var(--brand);transform:translateY(-2px)}
.maps:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}
#cilindros .sec-head{margin-bottom:0}
#cilindros{padding-bottom:48px}
#descuentos{padding-top:0}

/* ===== Asistente de pedidos ===== */
.order-cta{display:flex;align-items:center;gap:14px;max-width:520px;width:100%;padding:14px 18px;border-radius:18px;border:0;cursor:pointer;text-align:left;font:inherit;color:#fff;background:linear-gradient(120deg,#0077a8,#01a0e1);box-shadow:0 18px 36px -20px #01a0e1;transition:transform .3s var(--ease),box-shadow .3s}
.order-cta:hover{transform:translateY(-3px);box-shadow:0 24px 44px -20px #01a0e1}
.order-cta:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}
.oc-ic{flex:none;width:44px;height:44px;border-radius:50%;display:grid;place-items:center;background:#ffffff1f}
.oc-txt{flex:1;min-width:0}.oc-txt b{display:block;font-size:16px}.oc-txt small{display:block;font-size:13px;color:#ffffff}
.oc-arrow{font-size:20px;transition:transform .3s var(--ease)}
.order-cta:hover .oc-arrow{transform:translateX(4px)}
button.fab{border:0;cursor:pointer;font:inherit;font-weight:700}

.asst-back{position:fixed;inset:0;z-index:40;background:#26282c40;backdrop-filter:blur(2px)}
.asst{position:fixed;z-index:41;right:calc(20px + env(safe-area-inset-right,0px));bottom:calc(20px + env(safe-area-inset-bottom,0px));width:400px;max-width:calc(100vw - 32px);height:min(640px,calc(100vh - 40px));display:flex;flex-direction:column;background:#fff;border-radius:24px;box-shadow:0 40px 80px -30px #26282c99,0 0 0 1px #26282c14;overflow:hidden;animation:asstIn .35s var(--ease)}
@keyframes asstIn{from{transform:translateY(20px) scale(.98);opacity:0}to{transform:none;opacity:1}}
.asst-head{display:flex;align-items:center;gap:12px;padding:16px 16px 16px 18px;background:linear-gradient(120deg,#0077a8,#01a0e1);color:#fff}
.asst-av{flex:none;width:40px;height:40px;border-radius:50%;display:grid;place-items:center;background:#fff;color:var(--ink);font-weight:800;font-size:14px}
.asst-id{flex:1;min-width:0}.asst-id b{display:block;font-size:15.5px}
.asst-id small{display:flex;align-items:center;gap:6px;font-size:12.5px;color:#ffffff}
.dot-on{width:7px;height:7px;border-radius:50%;background:#3ddc84}
.asst-ico{width:36px;height:36px;border-radius:50%;border:0;background:#ffffff1a;color:#fff;display:grid;place-items:center;cursor:pointer}
.asst-ico:hover{background:#ffffff2e}
.asst-ico:focus-visible{outline:2px solid #fff;outline-offset:2px}
.asst-log{flex:1;overflow-y:auto;padding:18px 16px 8px;display:flex;flex-direction:column;gap:10px;background:#f8f8f8;overscroll-behavior:contain}
.msg{max-width:86%;padding:11px 14px;border-radius:18px;font-size:14.5px;line-height:1.5;animation:msgIn .3s var(--ease) both}
@keyframes msgIn{from{transform:translateY(6px);opacity:0}to{transform:none;opacity:1}}
.msg.bot{align-self:flex-start;background:#fff;color:var(--ink);border-bottom-left-radius:6px;box-shadow:0 4px 14px -10px #26282c66}
.msg.me{align-self:flex-end;background:var(--rojo);color:#fff;border-bottom-right-radius:6px}
.msg.bot small{display:block;color:var(--muted);font-size:12.5px;margin-top:4px}
.typing{align-self:flex-start;display:flex;gap:4px;padding:14px 16px;background:#fff;border-radius:18px;border-bottom-left-radius:6px}
.typing i{width:6px;height:6px;border-radius:50%;background:#9a9da1;animation:tp 1s infinite}
.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}
@keyframes tp{0%,60%,100%{transform:none;opacity:.5}30%{transform:translateY(-4px);opacity:1}}
.asst-ctl{padding:12px 14px calc(14px + env(safe-area-inset-bottom,0px));border-top:1px solid var(--line);background:#fff;display:flex;flex-direction:column;gap:10px;max-height:55%;overflow-y:auto}
.chips{display:flex;flex-wrap:wrap;gap:8px}
.chip{padding:10px 14px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--ink);font:600 14px var(--f-sans);cursor:pointer;transition:border-color .2s,background .2s}
.chip:hover{border-color:var(--brand);background:var(--soft)}
.chip:focus-visible,.qbtn:focus-visible,.go:focus-visible,.asst-in input:focus-visible{outline:2px solid var(--brand-2);outline-offset:2px}
.chip.big{flex:1 1 140px;display:flex;flex-direction:column;align-items:flex-start;gap:2px;border-radius:16px;padding:12px 14px;text-align:left}
.chip.big small{font-weight:500;color:var(--muted);font-size:12.5px}
.qty{display:flex;flex-direction:column;gap:6px}
.qrow{display:flex;align-items:center;gap:10px;padding:8px 10px 8px 14px;border:1px solid var(--line);border-radius:14px}
.qrow .qk{font-weight:700;width:52px}
.qrow .qp{flex:1;font-size:12.5px;color:var(--muted);min-width:0}
.qbtn{width:32px;height:32px;border-radius:50%;border:1px solid var(--line);background:#fff;font:700 18px/1 var(--f-sans);color:var(--ink);cursor:pointer}
.qbtn:hover{border-color:var(--ink)}
.qbtn:disabled{opacity:.35;cursor:default}
.qrow output{width:22px;text-align:center;font-weight:700;font-variant-numeric:tabular-nums}
.go{display:flex;align-items:center;justify-content:center;gap:8px;width:100%;padding:14px;border:0;border-radius:14px;background:var(--rojo);color:#fff;font:700 15px var(--f-sans);cursor:pointer;text-decoration:none;transition:background .2s}
.go:hover{background:var(--brand)}
.go:disabled{background:#b9bcc0;cursor:default}
.go.wa{background:var(--wa)}.go.wa:hover{background:#18a34a}
.go.ghost{background:#fff;color:var(--ink);border:1px solid var(--line)}
.asst-in{display:flex;gap:8px}
.asst-in input{flex:1;min-width:0;padding:13px 14px;border-radius:14px;border:1px solid var(--line);font:500 15px var(--f-sans);color:var(--ink)}
.asst-in .go{width:auto;padding:0 18px}
.sum{display:grid;grid-template-columns:auto 1fr;gap:6px 14px;margin-top:8px;font-size:13.5px}
.sum dt{color:var(--muted)}.sum dd{margin:0;font-weight:600}
.sum-total{margin-top:10px;padding-top:10px;border-top:1px dashed var(--line);display:flex;justify-content:space-between;font-weight:800;font-size:16px;font-variant-numeric:tabular-nums}
.hint{font-size:12.5px;color:var(--muted);text-align:center}
@media (max-width:560px){
  .asst{inset:0;width:100%;max-width:none;height:100%;border-radius:0;padding-top:env(safe-area-inset-top,0px);background:linear-gradient(120deg,#0077a8,#01a0e1)}
  .asst-head{padding-left:max(18px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
  .asst-log,.asst-ctl{padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
}

/* ===== Rediseño v2 ===== */
[hidden]{display:none!important}
.stage{padding-top:90px}
.logo{gap:10px}
.mark{display:block;flex:none}
.wm{font-weight:800;font-size:20px;letter-spacing:-.03em;color:var(--ink)}
.wm b{color:var(--brand);margin-left:3px;font-weight:800}
.f-logo .wm{font-size:24px}
.asst-av{background:none!important;width:40px;height:40px;padding:0}

.hero-grid{padding-block:64px 48px}
.hero h1{font-size:clamp(38px,5vw,68px)!important;line-height:1.04}
.hero h1 em{display:block}
.hero .lead{border-top:0;padding-top:0;font-size:18.5px;max-width:31em}
.hero-ctas{display:flex;flex-wrap:wrap;gap:10px;margin-top:4px}
.btn-primary{background:linear-gradient(120deg,#0077a8,#01a0e1);color:#fff;padding:18px 30px;font-size:15.5px;box-shadow:0 18px 36px -18px #01a0e1}
.btn-primary span{transition:transform .3s var(--ease)}
.btn-primary:hover span{transform:translateX(4px)}
.btn-soft{background:#fff;border-color:var(--line);color:var(--ink)}
.btn-soft:hover{border-color:var(--ink)}
.btn-soft.wa svg{color:var(--wa)}
.hero-meta{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:14px;color:var(--muted)}
.hero-meta b{color:var(--ink);font-variant-numeric:tabular-nums}
.price-tag{position:absolute;z-index:2;left:0;top:0;display:flex;flex-direction:column;padding:14px 18px;border-radius:18px;background:#fff;box-shadow:0 24px 50px -24px #26282c66;border:1px solid var(--line);animation:floaty 5s ease-in-out infinite}
.price-tag small{font-size:11.5px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--muted)}
.price-tag b{font-size:26px;font-weight:800;letter-spacing:-.03em;color:var(--brand);line-height:1.15}
.price-tag span{font-size:12.5px;color:var(--muted)}
@keyframes floaty{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}

.perks div{align-items:flex-start}
.perks div span{display:flex;flex-direction:column;min-width:0}
.perks b{font-size:14.5px}
.perks small{font-weight:500;font-size:12.5px;color:var(--muted)}

/* Precios */
#descuentos{padding-top:96px;position:relative}
.anchor{position:absolute;top:0}
.prices{position:relative;overflow:hidden;padding:52px;border-radius:30px;color:#fff;background:radial-gradient(700px 420px at 100% 0%,#2fb6ee 0%,transparent 60%),linear-gradient(150deg,#0077a8 0%,#0088c4 100%)}
.prices::after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 40%,#ffffff12 50%,transparent 60%);background-size:250% 100%;animation:sheen 8s ease-in-out infinite;pointer-events:none}
.prices-head{position:relative;z-index:1;display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:28px;margin-bottom:36px}
.ph-copy{display:flex;flex-direction:column;gap:14px;max-width:600px;min-width:0}
.prices .eyebrow{color:#ffffff}
.prices h2{font-size:clamp(30px,3.6vw,46px);font-weight:700;letter-spacing:-.03em;line-height:1.08}
.prices h2 em{font-style:normal;color:#ffffff}
.ph-copy p{color:#ffffff}
.seg{display:inline-flex;padding:5px;border-radius:999px;background:#ffffff14;border:1px solid #ffffff26}
.seg button{border:0;background:transparent;color:#ffffff;font:600 14px var(--f-sans);padding:11px 20px;border-radius:999px;cursor:pointer;transition:background .3s,color .3s}
.seg button.on{background:#fff;color:var(--ink)}
.seg button:focus-visible{outline:2px solid #fff;outline-offset:2px}
.pgrid{position:relative;z-index:1;display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.pcard{position:relative;display:flex;flex-direction:column;gap:14px;padding:18px;border-radius:22px;background:#ffffff0f;border:1px solid #ffffff22;min-width:0;transition:background .3s,transform .4s var(--ease)}
.pcard:hover{background:#ffffff17;transform:translateY(-4px)}
.pcard .tag{top:14px;left:14px;background:#fff;color:var(--ink)}
.pimg{height:200px;display:flex;align-items:flex-end;justify-content:center;border-radius:16px;background:radial-gradient(70% 60% at 50% 60%,#ffffff26,transparent 70%)}
.pimg > div{transition:transform .5s var(--ease)}
.pcard:hover .pimg > div{transform:translateY(-6px)}
.pinfo{display:flex;flex-direction:column;gap:2px;min-width:0}
.pkg{font-size:12px;font-weight:700;letter-spacing:.16em;text-transform:uppercase;color:#ffffff}
.pamt{font-size:clamp(28px,2.6vw,36px);font-weight:800;letter-spacing:-.03em;line-height:1.1;font-variant-numeric:tabular-nums;white-space:nowrap}
.pamt small{font-size:.55em;margin-right:2px;vertical-align:.45em;font-weight:600}
.pamt.consult{font-size:clamp(22px,2vw,26px);color:#ffffff}
.pamt.swap{animation:swapIn .45s var(--ease)}
@keyframes swapIn{from{opacity:.2;transform:translateY(8px)}to{opacity:1;transform:none}}
.plbl{font-size:13px;color:#ffffff}
.pcard .offer-qr{margin-top:6px}
.pbtn{margin-top:auto;border:0;border-radius:12px;padding:12px;background:#fff;color:var(--ink);font:700 14px var(--f-sans);cursor:pointer;transition:background .3s,transform .3s var(--ease)}
.pbtn:hover{background:#e3f5fd}
.pbtn:focus-visible{outline:2px solid #fff;outline-offset:2px}
.seg-note{position:relative;z-index:1;margin-top:22px;font-size:14px;color:#ffffff}

/* Locales */
.local.soon{border-style:dashed;background:var(--bg-2)}
.local.soon .big{color:#9a9da1}
.local.soon p{color:var(--muted);margin-top:4px}
.soon-tag{display:inline-block;margin-bottom:10px;font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;padding:5px 10px;border-radius:999px;background:var(--soft);color:var(--brand)}
.locales{align-items:start}

/* Barra fija en celular */
.mbar{display:none}
@media (max-width:980px){
  .pgrid{grid-template-columns:repeat(2,1fr)}
  .prices{padding:40px 32px}
}
@media (max-width:560px){
  .fab{display:none!important}
  .mbar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:30;gap:10px;padding:10px max(16px,env(safe-area-inset-right,0px)) calc(10px + env(safe-area-inset-bottom,0px)) max(16px,env(safe-area-inset-left,0px));background:#ffffffeb;backdrop-filter:blur(12px);border-top:1px solid var(--line)}
  .mbar > *{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;padding:14px;border-radius:14px;border:0;font:700 15px var(--f-sans);text-decoration:none;cursor:pointer}
  .mb-order{background:var(--rojo);color:#fff}
  .mb-wa{background:var(--wa);color:#fff}
  body{padding-bottom:calc(76px + env(safe-area-inset-bottom,0px))}
  .toast{bottom:calc(96px + env(safe-area-inset-bottom,0px))}
  .hero-grid{padding-block:28px 24px}
  .btn-primary{flex:1 1 100%}
  .btn-soft{flex:1}
  .prices{padding:28px 18px;border-radius:24px}
  .pgrid{gap:10px}
  .pcard{padding:12px;gap:10px}
  .pimg{height:140px}
  .pamt{font-size:26px}
  .pcard .offer-qr{font-size:11px;padding:4px 8px}
  .pbtn{padding:10px;font-size:13px}
  .seg{width:100%}.seg button{flex:1;padding:11px 10px}
  .price-tag{padding:10px 14px}.price-tag b{font-size:20px}
  .wm{font-size:18px}
  .nav .js-order{display:none}
  .pcard .offer-qr{white-space:normal;max-width:100%}
  .hero-meta{font-size:13px}
}
@media (prefers-reduced-motion:reduce){.price-tag,.prices::after{animation:none}}
.zonas-grid{grid-template-columns:1fr!important}
.zonas .sec-head{max-width:760px}

/* ===== Ajuste de espacios ===== */
section.band{padding-block:72px}
section.band#descuentos{padding-top:56px}
section.band#locales{padding-top:16px}
section.band.zonas{padding-top:0}
section.band#seguridad{padding-top:56px}
.sec-head{margin-bottom:36px}
.hero-grid{padding-block:48px 40px}
.safety .sec-head{margin-bottom:0}
.zonas-grid{padding:44px 52px}
.foot{padding-block:56px 40px}
.f-logo .wm{width:auto;height:auto;border-radius:0;background:none;display:inline;color:var(--ink);font-family:var(--f-sans);font-size:24px}
@media (max-width:980px){.zonas-grid{padding:36px 32px}}
@media (max-width:560px){
  section.band{padding-block:48px}
  section.band#descuentos{padding-top:32px}
  section.band#locales{padding-top:8px}
  section.band.zonas{padding-top:0}
  section.band#seguridad{padding-top:40px}
  .sec-head{margin-bottom:28px}
  .zonas-grid{padding:28px 20px}
  .foot{padding-block:44px 32px;gap:28px}
  .perks div{padding-block:16px}
}

/* ===== Animaciones ===== */
#progreso{position:fixed;left:0;right:0;top:env(safe-area-inset-top,0px);height:3px;z-index:20;transform-origin:0 50%;transform:scaleX(0);background:linear-gradient(90deg,#01a0e1,#6fcdf2,#1fb855);pointer-events:none}
.top .nav{transition:padding .35s var(--ease)}
.top.scrolled .nav{padding-block:10px}
.btn,.pbtn,.chip,.mb-order,.mb-wa{position:relative;overflow:hidden}
.ripple{position:absolute;border-radius:50%;transform:scale(0);background:currentColor;opacity:.25;pointer-events:none;animation:ripple .6s ease-out forwards}
@keyframes ripple{to{transform:scale(2.6);opacity:0}}
.seg{position:relative}
.seg button{position:relative;z-index:1;transition:color .35s}
.seg.has-ind button.on{background:transparent}
.seg-ind{position:absolute;top:5px;bottom:5px;left:0;width:0;border-radius:999px;background:#fff;box-shadow:0 6px 16px -8px #0008;transition:transform .45s var(--ease),width .45s var(--ease)}
@media (prefers-reduced-motion:no-preference){
  .hero-copy > *{animation:heroIn .9s var(--ease) both}
  .hero-copy > :nth-child(1){animation-delay:.05s}.hero-copy > :nth-child(2){animation-delay:.15s}.hero-copy > :nth-child(3){animation-delay:.28s}
  .hero-copy > :nth-child(4){animation-delay:.4s}.hero-copy > :nth-child(5){animation-delay:.52s}
  @keyframes heroIn{from{opacity:0;transform:translateY(26px)}to{opacity:1;transform:none}}
  .hero h1 em{background:linear-gradient(90deg,var(--brand) 0%,#6fcdf2 25%,var(--brand) 50%,#6fcdf2 75%,var(--brand) 100%);background-size:200% auto;-webkit-background-clip:text;background-clip:text;color:transparent;animation:brillo 7s linear infinite}
  @keyframes brillo{to{background-position:-200% 0}}
  .stage::before{animation:halo 8s ease-in-out infinite}
  @keyframes halo{0%,100%{transform:translate(-50%,-50%) scale(1)}50%{transform:translate(-50%,-50%) scale(1.06)}}
  .lineup{transition:transform .6s var(--ease);transform:translate3d(calc(var(--mx,0) * 14px),calc(var(--my,0) * 8px),0)}
  .unit .foto-cil{animation:flota 6s ease-in-out infinite}
  .unit:nth-child(2) .foto-cil{animation-delay:-1.5s}.unit:nth-child(3) .foto-cil{animation-delay:-3s}.unit:nth-child(4) .foto-cil{animation-delay:-4.5s}
  @keyframes flota{0%,100%{transform:translateY(0)}50%{transform:translateY(-7px)}}
  .btn-primary::after,.pbtn::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,#ffffff55 50%,transparent 70%);transform:translateX(-130%);animation:destello 5s ease-in-out 2s infinite;pointer-events:none}
  .pbtn::after{background:linear-gradient(110deg,transparent 30%,#01a0e122 50%,transparent 70%);animation-delay:3s}
  @keyframes destello{0%,70%{transform:translateX(-130%)}100%{transform:translateX(130%)}}
  .perks div:hover svg{animation:salto .6s var(--ease)}
  @keyframes salto{40%{transform:translateY(-5px) rotate(-6deg)}70%{transform:translateY(1px)}}
  .js-anim .reveal{animation:none!important}
  .js-anim .a-in{opacity:0;transform:translateY(28px) scale(.985);transition:opacity .8s var(--ease),transform .8s var(--ease);transition-delay:var(--d,0s)}
  .js-anim .a-in.a-on{opacity:1;transform:none}
  .comunas li,.pcard{will-change:transform}
  .mbar{animation:barra .6s var(--ease) .8s both}
  @keyframes barra{from{transform:translateY(110%)}to{transform:none}}
  .price-tag b{display:inline-block}
}

/* ===== Muestra: menos IA ===== */
.eyebrow{display:none!important}
.hero h1{font-size:clamp(38px,4.6vw,62px)!important;letter-spacing:-.03em}
.hero h1 em{display:inline!important;background:none!important;color:var(--brand)!important;-webkit-text-fill-color:currentColor;animation:none!important;position:relative;white-space:nowrap}
.trazo::after{content:"";position:absolute;left:-2%;right:-2%;bottom:-.12em;height:.32em;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 20' preserveAspectRatio='none'%3E%3Cpath d='M3 14 C 60 6, 120 4, 180 9 S 270 13, 297 6' fill='none' stroke='%23ed2939' stroke-width='6' stroke-linecap='round'/%3E%3C/svg%3E") no-repeat center/100% 100%;z-index:-1}
.hero h1 em::before{display:none}
.stage::before{animation:none!important;background:#f4f5f6!important;border-radius:24px!important;width:100%!important;aspect-ratio:auto!important;height:78%;top:58%!important}
.unit .foto-cil{animation:none!important}
.lineup{transform:none!important}
.btn-primary{background:var(--rojo)!important;box-shadow:none!important;border-radius:12px}
.btn,.btn-soft{border-radius:12px}
.btn-primary::after,.pbtn::after,.prices::after{display:none!important}
.price-tag{animation:none!important;border-radius:10px;box-shadow:none;border:2px solid var(--ink);transform:rotate(-2deg)}
.price-tag b{color:var(--ink)}
.prices{background:var(--rojo)!important;border-radius:16px!important}
.pcard{background:#ffffff0a!important;border-radius:12px!important;border-color:#ffffff1f}
.pcard:hover{transform:none!important}
.pimg{background:none!important}
.pcard .tag{background:#ed2939!important;color:var(--ink)!important;border-radius:6px}
.pbtn{border-radius:8px}
.seg{border-radius:10px}.seg-ind,.seg button{border-radius:7px!important}
.sec-head h2,.prices h2{letter-spacing:-.03em}
.local{border-radius:12px!important}
.local .big{font-weight:700!important;font-size:15px!important;color:var(--muted)!important;letter-spacing:.04em}
.zonas-grid{background:#fff!important;border:2px dashed #d9d9d9;border-radius:14px!important}
.emergency{border-radius:12px;background:#fff1f2!important}
.emergency .nums span.hot{background:#ed2939!important}
.perks{background:var(--rojo);border:0}
.perks div,.perks b{color:#fff}.perks small{color:#ffffff!important}.perks svg{color:#ed2939!important}
.perks div + div{border-left-color:#ffffff22!important}
.perks div:hover svg{animation:none!important}
.foot{border-top:0}
.pmodo{display:flex;flex-direction:column;gap:2px}.pmodo.swap{animation:swapIn .45s var(--ease)}.pnormal{margin-top:6px;font-size:12.5px;color:#ffffff}.pnormal s{color:#ffffff}.pcard .offer-qr{white-space:normal;line-height:1.3}
/* Cilindros con descuento QR destacados */
.pcard:has(.pmodo.conqr:not([hidden])){border:2px solid #ed2939!important;background:linear-gradient(180deg,#ed29391f,#ffffff08 55%)!important;box-shadow:0 0 0 4px #ed293922,0 22px 40px -22px #ed2939aa}
.qr-cinta{position:absolute;top:14px;right:-1px;padding:6px 12px 6px 14px;border-radius:8px 0 0 8px;background:#ed2939;color:#26282c;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;box-shadow:0 6px 14px -6px #0008}
.pmodo.conqr .pamt{color:#ed2939}
.pmodo.conqr .offer-qr{background:#ed2939!important;color:#26282c!important;font-weight:700}
.ahorro{align-self:flex-start;margin-top:6px;padding:4px 10px;border-radius:999px;background:#1fb855;color:#fff;font-size:12.5px;font-weight:800}
.pcard > .tag{display:none!important}
.pkg-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tag-inline{font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:3px 8px;border-radius:6px;background:#fff;color:#26282c}
.pcard:has(.tag) .qr-cinta{top:14px}
@media (max-width:560px){.pcard:has(.tag) .qr-cinta{top:12px}}
.ahorro{white-space:nowrap}
@media (max-width:560px){.qr-cinta{font-size:9.5px;padding:5px 8px;letter-spacing:.06em}.pcard .qr-cinta{top:12px}.ahorro{font-size:11.5px;padding:3px 8px}.pnormal{font-size:11.5px}}
@media (prefers-reduced-motion:no-preference){
  .pcard:has(.pmodo.conqr:not([hidden])) .qr-cinta{animation:cinta 2.4s ease-in-out infinite}
  @keyframes cinta{0%,100%{transform:translateX(0)}50%{transform:translateX(-4px)}}
}
.pmodo{display:flex;flex-direction:column;gap:2px}
.pmodo.swap{animation:swapIn .45s var(--ease)}
.pnormal{margin-top:6px;font-size:12.5px;color:#ffffff}
.pnormal s{color:#ffffff;text-decoration-thickness:1.5px}
.pcard .offer-qr{white-space:normal;line-height:1.3}
.foot-bottom a{color:inherit}
.msg.bot small a{color:var(--brand)}
/* Cómo funciona el descuento QR */
.qrinfo{padding-top:40px!important;padding-bottom:56px!important}
.qri{border:2px solid #ed2939;border-radius:16px;padding:36px;background:linear-gradient(180deg,#fff5f6,#fff 60%)}
.qri-head{display:flex;flex-direction:column;gap:10px;max-width:640px;margin-bottom:28px}
.qri-badge{align-self:flex-start;display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:8px;background:#ed2939;color:#26282c;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.qri h2{font-size:clamp(26px,3vw,38px);letter-spacing:-.03em;line-height:1.1}
.qri-head p{color:var(--muted);font-size:17px}
.qri-steps{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(4,1fr);gap:16px;counter-reset:q}
.qri-steps li{position:relative;display:flex;flex-direction:column;gap:6px;padding:20px;border-radius:12px;background:#fff;border:1px solid var(--line);counter-increment:q;min-width:0}
.qri-steps li::before{content:counter(q);position:absolute;top:16px;right:18px;font-size:34px;font-weight:800;color:#ed293955;line-height:1}
.qri-ic{width:48px;height:48px;border-radius:12px;display:grid;place-items:center;background:var(--rojo);color:#ed2939;margin-bottom:6px}
.qri-steps b{font-size:16.5px}
.qri-steps li > span:last-child{color:var(--muted);font-size:14.5px}
.qri-nota{display:flex;gap:10px;align-items:flex-start;margin-top:20px;padding:14px 16px;border-radius:10px;background:var(--rojo);color:#fff;font-size:15px}
.qri-nota svg{flex:none;color:#ed2939;margin-top:2px}
.qri-nota b{color:#ed2939}
@media (max-width:860px){.qri-steps{grid-template-columns:1fr}.qri{padding:24px 18px}}
.qr-link{color:#ed2939;font-weight:700;white-space:nowrap}
#como-qr{scroll-margin-top:80px}
.emergency .nums a{display:inline-flex;align-items:center;gap:8px;padding:11px 16px;border-radius:999px;background:#fff;color:var(--ink);font-weight:700;font-size:14.5px;text-decoration:none;font-variant-numeric:tabular-nums;border:1px solid var(--line);transition:transform .2s,box-shadow .2s}
.emergency .nums a.hot{background:#ed2939;color:#fff;border-color:#ed2939}
.emergency .nums a:hover{transform:translateY(-2px);box-shadow:0 10px 20px -12px #0008}
.foot a.emg{color:#fff;text-decoration:none}
.foot a.emg:hover{color:#fff;filter:brightness(1.15)}
.foot a.emg.bomb{background:#ed2939}
.emergency .nums a:focus-visible,.foot a.emg:focus-visible{outline:2px solid var(--brand-2);outline-offset:3px}

/* Sección Gasco */
.gasco{padding-block:24px 8px!important}
.gx{display:grid;grid-template-columns:.9fr 1.1fr;gap:48px;align-items:center}
.gx-foto{position:relative;border-radius:16px;overflow:hidden;max-width:100%;aspect-ratio:474/514;background:#eef0f1;box-shadow:0 30px 60px -36px #26282c99}
.gx-foto img{display:block;width:100%;height:100%;object-fit:cover}
.gx-copy{display:flex;flex-direction:column;gap:16px;align-items:flex-start;min-width:0}
.gx-logo{width:220px;max-width:70%;height:auto}
.gx-copy h2{font-size:clamp(30px,3.6vw,46px);letter-spacing:-.03em;line-height:1.08}
.gx-copy h2 em{font-style:normal;color:var(--brand)}
.gx-copy p{color:var(--muted);font-size:17px;max-width:34em}
.gx-copy p b{color:#ed2939}
.gx-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
.gx-list li{display:flex;gap:10px;align-items:center;font-weight:600}
.gx-list li::before{content:"";flex:none;width:20px;height:20px;border-radius:50%;background:#e3f5fd url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2301a0e1' stroke-width='3'%3E%3Cpath d='M5 12l5 5 9-10'/%3E%3C/svg%3E") center/12px no-repeat}
.foot .gx-sello{display:flex;align-items:center;gap:10px;margin-top:10px;font-size:13px;color:var(--muted)}
.foot .gx-sello img{height:28px;width:auto;mix-blend-mode:multiply}
@media (max-width:860px){.gx{grid-template-columns:1fr;gap:28px}.gx-foto{max-width:460px}}

/* Portada con foto de reparto Gasco */
.stage::before{display:none!important}
.stage{padding-top:0!important}
.hero-foto{margin:0;position:relative;border-radius:20px;overflow:hidden;aspect-ratio:474/514;max-width:100%;max-height:560px;margin-left:auto;background:#eef0f1;box-shadow:0 30px 60px -34px #26282cAA}
.hero-foto img{display:block;width:100%;height:100%;object-fit:cover}
.stage .price-tag{left:-22px!important;top:auto!important;bottom:36px;z-index:3;background:#fff}
.hero-marca{display:flex;align-items:center;gap:12px;font-size:14px;font-weight:600;color:var(--muted)}
.hero-marca img{height:40px;width:auto}
.hero-marca span{padding-left:12px;border-left:1px solid var(--line)}
/* Título grande que rota (frases del panel) */
.h1rot{display:grid}
.h1rot .fr{grid-area:1/1;opacity:0;transform:translateY(14px);transition:opacity .7s ease,transform .7s cubic-bezier(.2,.8,.2,1);pointer-events:none}
.h1rot .fr.on{opacity:1;transform:none;pointer-events:auto}
.h1rot .fr.sale{opacity:0;transform:translateY(-14px)}
.h1rot .fr em{display:inline-block;white-space:normal!important}
@media (prefers-reduced-motion:reduce){.h1rot .fr{transition:none}}
@media (max-width:980px){
  .hero-grid{gap:20px}
  .stage{order:0;max-width:none!important}
  .hero-foto{aspect-ratio:16/10;max-height:none;margin:0}
  .hero-foto img{object-position:center 35%}
  .stage .price-tag{left:12px!important;bottom:12px}
}
@media (max-width:560px){.hero-copy{gap:18px}.hero-foto{aspect-ratio:4/3;border-radius:16px}.hero-marca img{height:32px}.stage .price-tag{left:auto!important;right:10px;top:auto!important;bottom:10px;padding:7px 10px!important;transform:none}.stage .price-tag small{font-size:9.5px}.stage .price-tag b{font-size:16px!important}.stage .price-tag span{font-size:10.5px}.hero-grid{padding-top:16px!important}}

/* Reparto con foto del camión */
.zonas-grid{grid-template-columns:1fr 1.1fr!important;gap:40px!important;align-items:center!important;padding:0!important;background:#fff!important;border:2px dashed #d9d9d9;overflow:hidden}
.zonas-grid > .sec-head{padding:44px 0 44px 44px;margin:0}
.zonas-foto{margin:0;height:100%;min-height:340px;max-width:100%}
.zonas-foto img{display:block;width:100%;height:100%;object-fit:cover;object-position:40% 55%}
.zonas-datos{list-style:none;margin:8px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:12px 28px}
.zonas-datos li{display:flex;flex-direction:column;padding-left:12px;border-left:3px solid #ed2939}
.zonas-datos b{font-size:15px}.zonas-datos span{font-size:13px;color:var(--muted)}
@media (max-width:980px){.zonas-grid{grid-template-columns:1fr!important;gap:0!important}.zonas-grid > .sec-head{padding:28px 22px}.zonas-foto{order:-1;min-height:0;aspect-ratio:16/9}}
.qri-head p b{color:var(--ink)}
.qri-req{display:grid;grid-template-columns:1.4fr 1fr;gap:12px;margin-top:20px}
.qri-req > div{padding:14px 16px;border-radius:10px;font-size:14.5px;line-height:1.5}
.qri-req > div:first-child{background:#fff;border:1px solid var(--line);color:var(--ink)}
.qri-mes{background:var(--rojo);color:#fff}
.qri-mes b{color:#ed2939}
.qri-link{display:inline-block;margin-top:14px;font-size:14px;font-weight:700;color:var(--brand)}
@media (max-width:1100px){.qri-steps{grid-template-columns:repeat(2,1fr)!important}}
@media (max-width:620px){.qri-steps{grid-template-columns:1fr!important}.qri-req{grid-template-columns:1fr}}
.canje{display:block;margin-bottom:4px;color:#fff;font-weight:700}
.qri-top{display:flex;align-items:center;justify-content:space-between;gap:24px;margin-bottom:28px}
.qri-top .qri-head{margin-bottom:0}
.gc-logo{flex:none;width:200px;max-width:40%;height:auto}
@media (max-width:620px){.qri-top{flex-direction:column-reverse;align-items:flex-start;gap:12px}.gc-logo{width:150px;max-width:60%}}
.aviso{position:relative;z-index:16;padding:11px max(16px,env(safe-area-inset-right,0px)) 11px max(16px,env(safe-area-inset-left,0px));text-align:center;font-size:14px;font-weight:600;background:var(--rojo);color:#fff}
.aviso.alerta{background:#ed2939}.aviso.ok{background:#127a3e}
.foot a.staff{display:inline-flex;align-items:center;gap:7px;margin-top:8px;font-size:13.5px;color:var(--muted)}
.foot a.staff:hover{color:var(--brand)}
.local-foto{display:block;width:100%;aspect-ratio:16/10;max-width:100%;object-fit:cover;border-radius:14px;margin-bottom:18px;background:var(--soft)}
.hero-meta .estado{color:var(--ink)}
.hero-meta .estado:not([hidden]) + span{flex-basis:100%;padding-left:16px}
.dot-on.off{background:#e5484d}
.tels{list-style:none;margin:14px 0 0;padding:0;display:flex;flex-direction:column;gap:8px}
.tels li{display:flex;align-items:center;gap:10px;flex-wrap:wrap;font-size:14.5px}
.tels .tl{min-width:72px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--muted)}
.tels a{text-decoration:none}
.tels .tn{display:inline-flex;align-items:center;gap:7px;font-weight:700;color:var(--ink);font-variant-numeric:tabular-nums}
.tels .tn svg{color:var(--brand)}
.tels .tw{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:#1fb855;color:#fff}
.tels a:hover .tn,.tels .tn:hover{color:var(--brand)}
.local dd a.tn{color:var(--ink);text-decoration:none;font-weight:600}
.foot a.big{color:var(--ink)!important;text-decoration:none}
.foot .foot-tels{margin-top:4px}

/* Cilindros con descuento QR destacados */
.pcard:has(.pmodo.conqr:not([hidden])){border:2px solid #ed2939!important;background:linear-gradient(180deg,#ed29391f,#ffffff08 55%)!important;box-shadow:0 0 0 4px #ed293922,0 22px 40px -22px #ed2939aa}
.qr-cinta{position:absolute;top:14px;right:-1px;padding:6px 12px 6px 14px;border-radius:8px 0 0 8px;background:#ed2939;color:#26282c;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;box-shadow:0 6px 14px -6px #0008}
.pmodo.conqr .pamt{color:#ed2939}
.pmodo.conqr .offer-qr{background:#ed2939!important;color:#26282c!important;font-weight:700}
.ahorro{align-self:flex-start;margin-top:6px;padding:4px 10px;border-radius:999px;background:#1fb855;color:#fff;font-size:12.5px;font-weight:800}
.pcard > .tag{display:none!important}
.pkg-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tag-inline{font-size:10px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:3px 8px;border-radius:6px;background:#fff;color:#26282c}
.pcard:has(.tag) .qr-cinta{top:14px}
@media (max-width:560px){.pcard:has(.tag) .qr-cinta{top:12px}}
.ahorro{white-space:nowrap}
@media (max-width:560px){.qr-cinta{font-size:9.5px;padding:5px 8px;letter-spacing:.06em}.pcard .qr-cinta{top:12px}.ahorro{font-size:11.5px;padding:3px 8px}.pnormal{font-size:11.5px}}
@media (prefers-reduced-motion:no-preference){
  .pcard:has(.pmodo.conqr:not([hidden])) .qr-cinta{animation:cinta 2.4s ease-in-out infinite}
  @keyframes cinta{0%,100%{transform:translateX(0)}50%{transform:translateX(-4px)}}
}
.pmodo{display:flex;flex-direction:column;gap:2px}
.pmodo.swap{animation:swapIn .45s var(--ease)}
.pnormal{margin-top:6px;font-size:12.5px;color:#ffffff}
.pnormal s{color:#ffffff;text-decoration-thickness:1.5px}
.pcard .offer-qr{white-space:normal;line-height:1.3}
.foot-bottom a{color:inherit}
.msg.bot small a{color:var(--brand)}
/* Transición al ir a la página de pedidos (QR de MrMatriz) */
.ir{position:fixed;inset:0;z-index:100;display:grid;place-items:center;pointer-events:none;visibility:hidden}
.ir::before{content:"";position:absolute;inset:0;background:radial-gradient(120% 90% at 50% 100%,#01a0e1 0%,#0077a8 62%);clip-path:circle(0% at var(--x,50%) var(--y,90%));transition:clip-path .62s cubic-bezier(.7,0,.2,1)}
.ir-in{position:relative;display:grid;justify-items:center;gap:16px;color:#fff;text-align:center;padding:0 24px;opacity:0;transform:translateY(14px);transition:opacity .35s ease .28s,transform .5s cubic-bezier(.2,.8,.2,1) .28s}
.ir-in .mark{width:118px;height:72px;animation:irLate 1.4s ease-in-out infinite}
.ir-in b{font-size:20px;font-weight:700;letter-spacing:.01em}
.ir-in small{font-size:14px;color:#ffffff}
.ir-bar{width:150px;height:4px;border-radius:4px;background:#ffffff26;overflow:hidden}
.ir-bar i{display:block;height:100%;width:40%;border-radius:4px;background:linear-gradient(90deg,#bfe9fa,#fff);animation:irBar 1.1s ease-in-out infinite}
.ir.on{visibility:visible;pointer-events:auto}
.ir.on::before{clip-path:circle(150% at var(--x,50%) var(--y,90%))}
.ir.on .ir-in{opacity:1;transform:none}
@keyframes irBar{0%{transform:translateX(-110%)}100%{transform:translateX(260%)}}
@keyframes irLate{0%,100%{transform:scale(1)}50%{transform:scale(1.07)}}
@media (prefers-reduced-motion:reduce){.ir::before{transition:none}.ir-in{transition:opacity .2s}.ir-in .mark,.ir-bar i{animation:none}}
/* ===== Paleta Gasco: celeste #01a0e1, rojo #ed2939, blanco y gris #f8f8f8 ===== */
.wm,.f-logo .wm{color:#111;white-space:nowrap}
.eyebrow{color:var(--celeste-osc)}
.btn-primary:hover,.btn-dark:hover,.nav .js-order:hover,.mb-order:hover,.fab-call:hover,.pbtn:hover{background:#d01c2c!important}
.toast{background:var(--ink)}
.msg.me,.emg,.contact .ic,.maps{background:var(--celeste-osc)}
.price-tag{border-color:var(--celeste)!important}.price-tag b{color:var(--rojo)}
.qri-ic{background:var(--celeste);color:#fff}
.qri-nota,.qri-mes{background:var(--celeste-osc)}.qri-nota svg,.qri-nota b,.qri-mes b{color:#fff}
.qri-badge,.qr-cinta,.pcard .tag{color:#fff!important}
.qri a:not(.btn){color:var(--celeste-osc)}
.perks{background:#f8f8f8!important;border-top:5px solid var(--celeste)!important;border-bottom:1px solid var(--line)!important}
.perks div,.perks b{color:var(--ink)!important}.perks small{color:var(--muted)!important}.perks svg{color:var(--rojo)!important}
.perks div + div{border-left-color:var(--line)!important}
.prices{background:var(--celeste)!important}.prices p,.seg-note{font-weight:600}.prices .qr-link{color:#fff}
.seg{background:#ffffff33}.seg button{color:#fff}.seg button.on{color:var(--celeste-osc)}
.pcard,.pcard:hover,.pcard:has(.pmodo.conqr:not([hidden])){background:#fff!important;color:var(--ink)}
.pcard{border-color:#fff!important}
.pcard:has(.pmodo.conqr:not([hidden])){border-color:var(--rojo)!important;box-shadow:0 22px 40px -26px #26282c99!important}
.pkg{color:var(--celeste-osc)}.plbl,.pnormal,.pnormal s{color:var(--muted)}.pamt.consult{color:var(--ink)}
.tag-inline{background:var(--celeste-osc);color:#fff}
.pmodo.conqr .pamt{color:var(--rojo)}.pmodo.conqr .offer-qr{color:#fff!important}
.pbtn{background:var(--rojo);color:#fff;text-align:center;text-decoration:none}
.soon-tag{color:var(--celeste-osc)}
.ahorro{background:#e3f5fd;color:#00658f}
/* Mapa de la Región Metropolitana (portada y panel) */
.mapa-rm{position:relative;overflow:hidden;background:#eaf7fd;font-size:14px}
.rm-svg{display:block;position:absolute;inset:0;width:100%;height:100%;user-select:none;-webkit-user-select:none}
.rm-c{fill:#c3e8f8;stroke:#fff;transition:fill .2s}.rm-c:hover{fill:#a9def5}.rm-c.on{fill:#01a0e1}
.rm-t{fill:#1f4b5e;text-anchor:middle;font-weight:600;pointer-events:none}.rm-t{paint-order:stroke;stroke:#c3e8f8;stroke-width:.22em;stroke-linejoin:round}.rm-t.on{fill:#fff;stroke:#0077a8;font-weight:700}
.rm-pin{cursor:pointer;outline:0}.rm-gota{fill:#ed2939;stroke:#fff;stroke-width:2}.rm-ojo{fill:#fff}.rm-num{fill:#c81e2d;font-size:12px;font-weight:800;text-anchor:middle}
.rm-guia{stroke:#b81524;pointer-events:none}.rm-et{fill:#0077a8;stroke:#fff}.rm-lin{stroke:#0077a8}.rm-lin-p{fill:#0077a8;stroke:#fff}.rm-t.fuera{stroke:none!important;fill:#fff!important}.rm-sombra{fill:#26282c;opacity:.35;pointer-events:none}.rm-guia-p{fill:#b81524;stroke:#fff;pointer-events:none}
.rm-pin:hover .rm-gota,.rm-pin.sel .rm-gota{fill:#b81524}.rm-pin:focus-visible .rm-gota{stroke:#26282c;stroke-width:3}
.rm-ct,.rm-zm{position:absolute;z-index:2;display:flex;background:#fff;border-radius:10px;box-shadow:0 6px 18px -8px #26282c80;overflow:hidden}
.rm-ct{top:14px;right:14px}.rm-zm{right:14px;bottom:14px;flex-direction:column}
.rm-ct button,.rm-zm button{border:0;background:#fff;color:#26282c;font:700 13px/1 inherit;font-family:inherit;padding:12px 13px;min-height:40px;cursor:pointer}
.rm-zm button{width:40px;font-size:19px;padding:0}.rm-zm button + button{border-top:1px solid #e3e4e6}
.rm-ct button:hover,.rm-zm button:hover{background:#f4f5f6}.rm-ct button[aria-pressed=true]{background:#0077a8;color:#fff}
.rm-ct button:focus-visible,.rm-zm button:focus-visible{outline:2px solid #0077a8;outline-offset:-3px}
.rm-fi{position:absolute;z-index:3;left:14px;right:14px;top:66px;max-width:300px;display:flex;flex-direction:column;gap:3px;padding:14px 40px 14px 16px;background:#fff;border-radius:12px;box-shadow:0 14px 34px -14px #26282c99;font-size:14px;line-height:1.4;color:#26282c}
.rm-fi b{font-size:15.5px}.rm-fi span{color:#5f6368}.rm-fi a{color:#0077a8;font-weight:700;margin-top:4px}
.rm-x{position:absolute;top:4px;right:4px;width:36px;height:36px;border:0;background:none;font-size:22px;line-height:1;color:#5f6368;cursor:pointer}
.rm-ti{position:absolute;z-index:2;left:16px;top:14px;display:flex;flex-direction:column;font-size:12.5px;line-height:1.35;color:var(--muted);pointer-events:none}.rm-ti b{font-size:16px;color:var(--ink)}
.rm-no{position:absolute;inset:60px 16px auto;margin:0;padding-left:18px}
@media (max-width:980px){.hero-foto.mapa-rm{aspect-ratio:1/.9;max-height:620px;width:100%}}
@media (max-width:560px){.hero-foto.mapa-rm{aspect-ratio:1/1.12}.stage .price-tag{right:auto!important;left:10px!important}.rm-ti{left:12px;top:12px;font-size:11.5px}.rm-ti b{font-size:14.5px}.rm-ct{top:10px;right:10px}.rm-zm{right:10px;bottom:10px}}
/* Menú de dos pisos: arriba logo y pedido, abajo franja celeste */
.menu{display:flex;justify-content:center;background:var(--celeste-osc);font-size:14.5px;font-weight:600}
.menu a{padding:13px 22px;color:#fff;text-decoration:none;white-space:nowrap;transition:background .2s,box-shadow .2s}
.menu a:hover{background:#ffffff24}.menu a.on{box-shadow:inset 0 -3px #fff}
.menu a.menu-qr{background:#d81f30;font-weight:700}.menu a.menu-qr:hover{background:#bd1828}
.menu a:focus-visible{outline:2px solid #fff;outline-offset:-5px}
.top .nav{padding-block:14px}.top.scrolled .nav{padding-block:8px}
html{scroll-padding-top:138px}#como-qr{scroll-margin-top:0}
@media (max-width:760px){html{scroll-padding-top:122px}.menu{justify-content:flex-start;overflow-x:auto;scrollbar-width:none;font-size:14px}.menu::-webkit-scrollbar{display:none}.menu a{padding:12px 15px;flex:none}}
@media (max-width:560px){.top .nav{padding-block:9px}.top.scrolled .nav{padding-block:5px}}
.qri-hoy{list-style:none;display:flex;flex-wrap:wrap;gap:8px;margin:14px 0 0;padding:0}.qri-hoy li{padding:7px 13px;border-radius:99px;background:#eaf7fd;color:var(--ink);font-size:14.5px;font-weight:600}.qri-hoy b{color:#c81e2d;margin-left:3px}
/* Logo y nombre en celeste. El camión entra manejando, frena y cada 10 segundos da otra vuelta */
.logo-color{display:block;flex:none;width:79px;aspect-ratio:79/48;background-color:#01a0e1;-webkit-mask:url(img/logo.svg?v=5) center/contain no-repeat;mask:url(img/logo.svg?v=5) center/contain no-repeat}
.f-logo .logo-color{display:block;width:95px;height:auto;border-radius:0;background:#01a0e1}
.top .logo .wm,.f-logo .wm{color:#01a0e1!important}
.top{overflow:hidden;overflow:clip}.top .js-order{position:relative;z-index:2}
.top .logo{position:relative}
.humo,.viento,.quema,.marcas{display:none}.logo-caja{position:relative;display:flex;flex:none}
@media (prefers-reduced-motion:no-preference){
  .top .logo{animation:conducir 10s infinite;will-change:transform}
  .top .logo-color{transform-origin:35% 100%;animation:andar 10s infinite,brillo 10s infinite;background-image:linear-gradient(110deg,transparent 38%,#fff8 50%,transparent 62%);background-size:300% 100%;background-position:100% 0;background-repeat:no-repeat}
  .top .wm{display:inline-block;transform-origin:0 100%;animation:nombre 10s infinite}
  /* líneas de velocidad */
  .top .logo::before,.top .logo::after{content:"";position:absolute;left:calc(100% + 8px);top:50%;height:36px;margin-top:-18px;opacity:0;pointer-events:none;transform-origin:0 50%;background-repeat:no-repeat;-webkit-mask:linear-gradient(90deg,#000 20%,transparent);mask:linear-gradient(90deg,#000 20%,transparent)}
  .top .logo::before{width:210px;background-image:linear-gradient(#01a0e1,#01a0e1),linear-gradient(#01a0e1,#01a0e1),linear-gradient(#01a0e1,#01a0e1);background-size:65% 3px,100% 3px,50% 3px;background-position:0 2px,0 50%,0 33px;animation:rapido 10s linear infinite}
  .top .logo::after{width:150px;left:calc(100% + 26px);background-image:linear-gradient(#6fcdf2,#6fcdf2),linear-gradient(#ed2939,#ed2939);background-size:100% 2px,70% 2px;background-position:0 10px,0 25px;animation:rapido 10s linear -.07s infinite}
  /* humo */
  .humo{display:block;position:absolute;left:100%;bottom:2px;width:0;height:0;opacity:0;pointer-events:none;animation:enmarcha 10s linear infinite}
  .humo i{position:absolute;left:4px;bottom:0;width:13px;height:13px;border-radius:50%;background:#b9dcea;animation:puf .55s ease-out infinite}
  .humo i:nth-child(2){animation-delay:-.18s;background:#d3e9f2}.humo i:nth-child(3){animation-delay:-.36s}
  /* ruedas quemando asfalto: al frenar y, más fuerte, antes de salir */
  .quema{display:block;position:absolute;--h:48px;left:0;top:calc(50% - var(--h)/2);height:var(--h);width:calc(var(--h)*1.6458);overflow:visible;pointer-events:none}
  .efe{animation:quemando 10s ease-in-out infinite}
  .giro circle{fill:none;stroke:#fff;stroke-width:1.5;stroke-dasharray:3.4 5.8;animation:girar .16s linear infinite}
  .giro{animation:rodar 10s linear infinite}
  .hu{fill:#7f8a91;opacity:0;transform-box:fill-box;transform-origin:center;animation:quemar .68s ease-out infinite}
  .hu:nth-of-type(even){fill:#a9b3b9}
  .chi{stroke:#ff9d1c;stroke-width:1.4;stroke-linecap:round;fill:none;opacity:0;animation:chispa .33s linear infinite}
  .marcas{display:block;position:absolute;--h:48px;left:0;top:calc(50% + var(--h)*.44);width:calc(var(--h)*1.6458);height:3px;pointer-events:none;opacity:0;animation:marcar 10s linear infinite}
  .marcas::before,.marcas::after{content:"";position:absolute;top:0;left:19%;width:36%;height:3px;border-radius:3px;background:linear-gradient(90deg,#26282c,#26282cb0 55%,#26282c00);transform-origin:0 50%;animation:estirar 10s linear infinite}
  .marcas::after{left:71%}
  /* viento: rayitas chicas que chocan con la cabina y pasan por encima */
  .viento{display:block;position:absolute;--h:48px;top:calc(50% - var(--h)/2);left:calc(var(--h)*-.5417);height:var(--h);width:calc(var(--h)*1.25);overflow:visible;opacity:0;pointer-events:none;animation:enmarcha 10s linear infinite}
  .viento path{fill:none;stroke:#01a0e1;stroke-width:1.7;stroke-linecap:round;stroke-dasharray:var(--l) 100;animation:soplo .42s linear infinite}
  .viento path:nth-child(even){stroke:#6fcdf2;animation-duration:.34s}
}
@keyframes conducir{0%{transform:translateX(100vw);animation-timing-function:cubic-bezier(.2,.65,.3,1)}13%{transform:translateX(-10px);animation-timing-function:ease-in-out}16%{transform:translateX(3px)}18%,87%{transform:none;animation-timing-function:ease-in-out}91%{transform:translateX(12px);animation-timing-function:cubic-bezier(.6,0,.9,.5)}100%{transform:translateX(-85vw)}}
@keyframes andar{0%,3%,6%,9%{transform:none}1.5%,4.5%,7.5%{transform:translateY(-2.5px) rotate(1.6deg)}10.5%{transform:none}13%{transform:rotate(-6deg)}15.5%{transform:rotate(2.5deg)}17.5%{transform:rotate(-1deg)}19%,83%{transform:none}84%,86%,88%{transform:translateY(-1px) rotate(-1.2deg)}85%,87%,89%{transform:translateY(.6px) rotate(.4deg)}91%{transform:rotate(-2deg)}93%,100%{transform:rotate(6deg)}}
@keyframes nombre{0%,9%{transform:skewX(5deg)}13%{transform:skewX(-4deg)}16%{transform:skewX(1.5deg)}19%,88%{transform:none}91%{transform:skewX(-2deg)}94%,100%{transform:skewX(6deg)}}
@keyframes brillo{0%,20%{background-position:100% 0}52%,100%{background-position:0 0}}
@keyframes rapido{0%{opacity:1;transform:scaleX(1.2)}2%{transform:scaleX(.8)}4%{transform:scaleX(1.15)}6%{opacity:1;transform:scaleX(.75)}8%{transform:scaleX(.95)}10.5%{opacity:.8;transform:scaleX(.45)}13%,91%{opacity:0;transform:scaleX(0)}93%{opacity:1;transform:scaleX(.6)}100%{opacity:1;transform:scaleX(1.3)}}
@keyframes enmarcha{0%,10%{opacity:1}20%,86%{opacity:0}90%,100%{opacity:1}}
@keyframes puf{0%{transform:scale(.3);opacity:.95}100%{transform:translate(46px,-20px) scale(1.7);opacity:0}}
@keyframes girar{to{transform:rotate(-360deg)}}
@keyframes rodar{0%,13%{opacity:1}20%,82%{opacity:0}84%,100%{opacity:1}}
@keyframes quemando{0%,7%{opacity:0}10%,14%{opacity:1}18%{opacity:.55}26%,82%{opacity:0}85%,100%{opacity:1}}
@keyframes quemar{0%{transform:scale(.35);opacity:0}15%{opacity:.75}100%{transform:translate(26px,-13px) scale(2.3);opacity:0}}
@keyframes chispa{0%{transform:none;opacity:1}100%{transform:translate(var(--x),var(--y));opacity:0}}
@keyframes marcar{0%{opacity:.45}6%,83%{opacity:0}86%,98%{opacity:.8}100%{opacity:.45}}
@keyframes estirar{0%,6%{transform:none}7%,83%{transform:scaleX(.15)}91%,100%{transform:none}}
@keyframes soplo{from{stroke-dashoffset:var(--l)}to{stroke-dashoffset:-100}}
/* "Hacer pedido": saltito y brillo cada 4 segundos; se detiene al pasar el mouse o apretar */
@media (prefers-reduced-motion:no-preference){
  .top .js-order,.btn-primary.js-order,.mb-order,.fab-call{animation:saltito 4s ease-in-out 1.5s infinite;transform-origin:50% 100%}
  .top .js-order::before,.btn-primary.js-order::before,.mb-order::before{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(110deg,transparent 28%,#ffffff42 50%,transparent 72%);transform:translateX(-110%);animation:pasabrillo 9s ease-in-out 1.5s infinite}
  .btn-primary.js-order span{animation:flecha 4s ease-in-out 1.5s infinite}
  .js-order:hover,.js-order:active,.js-order:focus-visible{animation-play-state:paused!important}
  .js-order:active{animation:none!important;transform:scale(.96)}
}
@keyframes saltito{0%{transform:none}3%{transform:scale(1.03,.93)}8%{transform:translateY(-7px) scale(.98,1.04)}13%{transform:scale(1.03,.95)}17%{transform:translateY(-3px)}21%,100%{transform:none}}
@keyframes pasabrillo{0%,10%{transform:translateX(-110%)}40%,100%{transform:translateX(110%)}}
@keyframes flecha{0%,20%,44%,100%{transform:none}26%,38%{transform:translateX(5px)}32%{transform:translateX(1px)}}
.carr{display:none}
a,button{-webkit-tap-highlight-color:transparent;touch-action:manipulation}
/* ===== Celular ===== */
@media (max-width:560px){
  body{font-size:16px}
  /* portada */
  .top .viento,.top .quema,.top .marcas{--h:40px}.logo .mark{width:66px;height:auto}.logo .wm{font-size:18px}
  .hero-grid{padding-block:20px 24px!important;gap:26px!important}
  .hero-copy{gap:16px!important}
  .hero h1{font-size:clamp(32px,9.6vw,42px)!important;line-height:1.06!important}
  .hero .lead{font-size:16.5px;line-height:1.5}
  .hero-ctas{flex-wrap:nowrap}
  .hero-ctas .btn{min-height:54px;padding-inline:14px!important;font-size:16.5px}
  .hero-ctas .btn-primary{flex:1.7 1 0!important}.hero-ctas .btn-soft{flex:1 1 0!important}
  .hero-meta{font-size:14.5px!important}
  .hero-foto.mapa-rm{aspect-ratio:1/1.06}
  .rm-ti{font-size:13px!important}.rm-ti b{font-size:16px!important}
  .rm-ct button,.rm-zm button{min-height:44px}.rm-zm button{width:44px}
  .stage .price-tag{padding:10px 14px!important}.stage .price-tag small,.stage .price-tag span{font-size:12.5px!important;letter-spacing:0!important}.stage .price-tag b{font-size:22px!important}
  .perks .wrap{gap:0 14px}.perks div{padding-block:14px!important;font-size:15px!important}.perks b{line-height:1.25}.perks small{font-size:13.5px!important;line-height:1.35}
  /* precios: una fila por cilindro */
  section.band{padding-block:36px!important}section.band#descuentos{padding-top:28px!important}
  .prices{padding:24px 14px 18px!important;border-radius:20px!important}
  .prices-head{padding-inline:4px;gap:18px!important;margin-bottom:16px!important}
  .prices-head p{font-size:15.5px!important;line-height:1.5}
  .prices .qr-link{display:inline-block;padding-block:8px}
  .seg button{min-height:46px;font-size:15.5px!important}
  .pgrid{grid-template-columns:1fr!important;gap:10px!important}
  .pcard{display:grid!important;grid-template-columns:64px minmax(0,1fr) auto;align-items:center;gap:12px!important;padding:12px 14px 12px 10px!important}
  .pimg{height:92px!important}.pimg > div{width:auto!important;height:100%;display:flex;align-items:flex-end;justify-content:center}.pimg img{width:auto!important;height:auto!important;max-width:64px!important;max-height:92px!important;object-fit:contain}
  .pcard .qr-cinta{display:none}
  .pkg{font-size:14.5px;letter-spacing:.04em}.pkg-row{flex-wrap:nowrap!important;gap:6px!important;white-space:nowrap}.pkg{letter-spacing:0!important}.tag-inline{font-size:12px;letter-spacing:0;text-transform:none;padding:3px 6px}
  .pamt{font-size:28px!important}.pamt.consult{font-size:22px!important}.plbl{font-size:13.5px}
  .pcard .pmodo.conqr .offer-qr{margin:0!important;padding:0!important;border-radius:0;background:none!important;color:#c81e2d!important;font-size:13.5px!important;line-height:1.3}.pcard .offer-qr svg{display:none}
  .pnormal{font-size:13.5px!important;margin-top:2px!important;white-space:nowrap}.pcard .ahorro{font-size:13px!important;margin-top:4px}
  .pbtn{margin:0!important;min-height:48px;padding:0 18px!important;display:flex!important;align-items:center;font-size:16px!important;border-radius:12px!important}.pk{display:none}
  .seg-note,.deal-note{font-size:14px!important;line-height:1.5}
  /* descuento QR: pasos en lista compacta */
  .qri{padding:22px 16px!important}.qri-top{margin-bottom:20px!important}.qri-head p{font-size:16px!important}.qri-badge{display:none!important}
  .gc-logo{width:118px!important}
  .qri-steps{gap:0!important}
  .qri-steps li{display:grid!important;grid-template-columns:42px 1fr;gap:2px 14px!important;padding:14px 0!important;border:0!important;border-top:1px solid var(--line)!important;border-radius:0!important;background:none!important}
  .qri-steps li::before{position:static!important;grid-row:1/3;width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:var(--celeste-osc);color:#fff!important;font-size:17px!important}
  .qri-ic{display:none!important}.qri-steps b{font-size:16.5px!important}.qri-steps li > span:last-child{font-size:15px!important}
  .qri-req{margin-top:8px!important}.qri-req > div{font-size:15px!important}.qri-link{padding-block:10px;font-size:15px!important}
  /* locales: tarjetas que se deslizan */
  #locales .sec-head{margin-bottom:14px}
  .carr{display:flex;align-items:center;gap:8px;margin-bottom:14px;font-size:15px;font-weight:700}.carr-t{flex:1;font-weight:400;color:var(--muted);font-size:14.5px}
  .carr button{width:46px;height:46px;border-radius:50%;border:1px solid var(--line);background:#fff;color:var(--celeste-osc);font:600 26px/1 var(--f-sans);padding:0 0 4px;flex:none}.carr button:disabled{color:#b9bec4}
  .carr + .locales{display:flex!important;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;margin-inline:-20px;padding-inline:20px;scroll-padding-inline:20px;align-items:stretch}
  .carr + .locales::-webkit-scrollbar{display:none}
  .carr + .locales .local{flex:0 0 88%;scroll-snap-align:start}
  .local{padding:18px!important;gap:8px!important;align-content:start}.local.a-in{opacity:1!important;transform:none!important}
  .local > div{display:flex;flex-direction:column}
  .local .big{justify-self:start;min-width:34px;height:28px;padding:0 9px;border-radius:99px;display:grid;place-items:center;background:#d81f30;color:#fff!important;font-size:14px!important;line-height:1!important}
  .local h3{font-size:23px!important;margin-bottom:12px!important}
  .local dl{grid-template-columns:1fr!important;gap:0!important;font-size:16px!important}.local dt{font-size:13px!important;letter-spacing:0!important;text-transform:none!important;padding:0!important}.local dd{margin-bottom:8px!important}
  .local dd a{display:inline-block;padding-block:4px}
  .local .maps{margin-top:auto;justify-content:center;min-height:50px;padding-inline:10px;white-space:nowrap;font-size:15.5px!important;border-radius:12px!important}
  .local .mapa{margin-top:12px;aspect-ratio:auto;height:190px;flex:none}
  /* reparto, seguridad y pie */
  .zonas-grid .btn{min-height:52px;width:100%;justify-content:center;font-size:16px}
  .safety{gap:28px!important}.safety-list li{grid-template-columns:34px 1fr!important;gap:10px!important;padding:16px 0!important}.safety-list .n{font-size:26px!important}
  .emergency{padding:22px 18px!important}.emergency .nums{display:flex;flex-direction:column;gap:10px}.emergency .nums a{min-height:52px;justify-content:center;font-size:16.5px!important}
  .foot h4{font-size:13.5px!important;letter-spacing:.04em!important}
  .foot > div:last-child{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}.foot > div:last-child h4{grid-column:1/-1}.foot > div:last-child a{padding-block:11px;margin:0!important}
  .foot a.emg{min-height:46px;font-size:16px}.foot a.big{padding-block:6px}
  .foot-bottom a{display:inline-block;padding-block:10px}
  /* barra fija de abajo: aparece cuando ya no se ve el botón de la portada */
  .mbar{transition:opacity .25s,visibility .25s}.mbar.fuera{opacity:0!important;visibility:hidden;pointer-events:none}
  .mbar > *{min-height:52px;padding:0 14px!important;font-size:16.5px!important}.mb-order{flex:1.7!important}.mb-tel{background:#fff;color:var(--ink);border:1px solid #c9ccd1!important}
}
@media (max-width:350px){
  .rm-ct button{padding-left:9px!important;padding-right:9px!important;font-size:12.5px!important}.rm-ti b,.rm-ti strong{font-size:14.5px!important}.rm-ti span,.rm-ti small{display:none!important}.pcard{grid-template-columns:50px minmax(0,1fr)!important}.pbtn{grid-column:1/-1;justify-content:center}.pk{display:inline;white-space:pre}.hero-ctas .btn{font-size:15px;padding-inline:8px!important}.logo .wm{font-size:16px!important}}
/* ===== Portada: cartel rojo a la izquierda y mapa hasta el borde ===== */
.hero{background:#c3e8f8}
.hero .hero-grid{max-width:none!important;width:100%!important;margin:0!important;padding:0!important;gap:0!important;grid-template-columns:54% 46%!important;align-items:stretch!important}
.hero .hero-copy{background:#d81f30;color:#fff;clip-path:polygon(0 0,100% 0,calc(100% - 90px) 100%,0 100%);padding:48px 130px 48px max(24px,calc((100vw - 1140px)/2));justify-content:center;position:relative;z-index:3;margin-right:-90px;gap:22px!important}
.hero .hero-marca{background:#fff;color:#26282c;border-radius:10px;padding:8px 14px;align-self:flex-start}
.hero h1,.hero h1 .fr{color:#fff;text-transform:uppercase;letter-spacing:-.03em!important;text-wrap:balance}
.hero h1{font-size:clamp(34px,4.3vw,60px)!important;font-weight:800!important;line-height:1.07!important}
.hero h1 .fr{align-self:end}
.hero h1 em{color:#fff!important;white-space:normal!important}.hero h1 em::after{display:none!important}
.hero .lead{color:#fff;font-size:17.5px}
.hero .hero-meta,.hero .hero-meta b,.hero .hero-meta .estado{color:#fff!important}
.hero .hero-ctas .btn-primary{background:#fff!important;color:#d81f30}.hero .hero-ctas .btn-primary:hover{background:#ffe9eb!important}
.hero .hero-ctas .btn-soft{background:transparent;color:#fff;border-color:#ffffffb0}.hero .hero-ctas .btn-soft:hover{border-color:#fff;background:#ffffff1f}
.hero .hero-ctas .btn:focus-visible{outline-color:#fff}
.hero .hero-ctas .btn-primary::before{background:linear-gradient(110deg,transparent 35%,#ed293930 50%,transparent 65%)}
.hero .stage{max-width:none!important;padding:0!important;margin:0}
.hero .hero-foto{height:100%;min-height:610px;width:100%;max-height:none!important;aspect-ratio:auto!important;border-radius:0!important;box-shadow:none!important}
.hero .rm-ti{left:auto;right:16px;top:64px;text-align:right}
.hero .stage .price-tag{left:96px!important;bottom:24px;transform:none;background:#0077a8;border:0!important;color:#fff;border-radius:12px;padding:16px 22px}.hero .price-tag small,.hero .price-tag span{color:#fff}.hero .stage .price-tag b{color:#fff!important;font-size:32px}
.fab-call{transition:opacity .25s,visibility .25s}.fab-call.fuera{opacity:0;visibility:hidden;animation:none!important}
@media (max-width:980px){
  .hero .hero-grid{grid-template-columns:1fr!important}
  .hero .hero-copy{margin:0;clip-path:polygon(0 0,100% 0,100% calc(100% - 34px),0 100%);padding:24px 20px 58px}
  .hero .stage{margin-top:-34px}.hero .hero-foto{min-height:400px;height:400px}
  .hero .rm-ti{left:14px;right:auto;top:48px;text-align:left}.hero .rm-ct{top:44px}
  .hero .stage .price-tag{left:12px!important;bottom:12px}
}
@media (max-width:560px){.hero .hero-copy{gap:18px!important}.hero .lead{font-size:16px}.hero h1{font-size:clamp(28px,8.7vw,36px)!important}.hero .stage .price-tag b{font-size:24px!important}}
/* La portada completa cabe en la primera pantalla: el alto se ajusta a cada equipo (y el título, con encajar()) */
@media (min-width:981px){
  .hero .hero-grid{min-height:clamp(440px,calc(100svh - var(--cab,126px)),780px)}
  .hero .hero-copy{padding-block:26px!important;padding-right:112px;gap:clamp(12px,2.2vh,22px)!important}
  .hero .stage{position:relative;height:auto}.hero .hero-foto{position:absolute!important;inset:0;min-height:0!important;height:auto}
  .hero .hero-marca{padding:7px 13px}.hero .hero-marca img{height:34px}
  .hero h1{font-size:clamp(34px,min(3.5vw,8vh),58px)!important}
  .hero .lead{font-size:clamp(15.5px,2.3vh,17.5px);line-height:1.5;max-width:34em}
  .hero .hero-ctas{margin:0}
}
/* ===== Compacto: cada apartado cabe completo en una pantalla ===== */
.con{display:none}@media (max-width:560px){.con{display:inline}}.mas > summary{list-style:none}.mas > summary::-webkit-details-marker{display:none}
.carr{display:flex;align-items:center;gap:8px;font-size:15px;font-weight:700}.carr.todos{display:none}
.carr button{width:44px;height:44px;border-radius:50%;border:1px solid var(--line);background:#fff;color:var(--celeste-osc);font:600 25px/1 var(--f-sans);padding:0 0 4px;flex:none;cursor:pointer}.carr button:disabled{color:#b9bec4;cursor:default}.carr button:focus-visible{outline:2px solid var(--celeste-osc);outline-offset:2px}
.carr + .locales{display:flex!important;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;align-items:stretch}.carr + .locales::-webkit-scrollbar{display:none}
.carr + .locales .local{scroll-snap-align:start}.local.a-in{opacity:1!important;transform:none!important}
@media (min-width:561px){
  .mas > summary{pointer-events:none}.qri .mas > summary{display:none}
  html{scroll-padding-top:122px}
  .perks .wrap > div{padding-block:16px!important}
  section.band,section.band#descuentos,section.band#locales,section.band.zonas,section.band#seguridad{padding-block:14px!important}
  /* precios */
  .prices{padding:20px 28px 16px!important}
  .prices-head{margin-bottom:14px!important;gap:20px!important;align-items:center!important}.prices-head h2{font-size:32px!important;margin:0 0 4px!important}.prices-head p{font-size:14.5px!important;line-height:1.4!important;max-width:44em!important;margin:0!important}
  .pcard{padding:12px 14px 14px!important;gap:6px!important}
  .pimg{height:116px!important;min-height:0!important;margin:0!important;padding:0!important}.pimg > div{width:auto!important;height:100%;display:flex;align-items:flex-end;justify-content:center}.pimg img{width:auto!important;height:auto!important;max-height:114px!important;max-width:100%!important}
  .pamt{font-size:32px!important}.pbtn{padding-block:12px!important;margin-top:auto!important}
  .pcard .ahorro{margin-top:3px!important}.pnormal{margin-top:2px!important}
  .seg-note{margin:12px 0 0!important;font-size:13.5px!important}.deal-note{margin:8px 0 0!important;font-size:13px!important}
  /* descuento QR */
  .qri{padding:20px 26px!important}.qri-top{margin-bottom:14px!important}.qri-head h2{font-size:30px!important;margin:8px 0 4px!important}.qri-head p{font-size:15px!important;margin:0!important;max-width:none!important}.qri-hoy{margin-top:8px!important}
  .gc-logo{width:150px!important;height:auto!important}
  .qri-steps{gap:10px!important}.qri-steps li{padding:14px!important;gap:5px!important}.qri-ic{width:36px!important;height:36px!important}.qri-ic svg{width:20px;height:20px}
  .qri-steps li::before{top:12px!important;right:14px!important;font-size:26px!important}
  .qri-req{margin-top:10px!important;gap:10px!important}.qri-req > div{padding:11px 14px!important;font-size:13.5px!important;line-height:1.45!important}.qri-link{margin-top:10px!important;display:inline-block}
  /* locales */
  #locales .sec-head{margin-bottom:12px!important;gap:2px!important}#locales .sec-head h2{font-size:32px!important;margin:0!important}#locales .sec-head p{font-size:15px!important;margin:0!important}
  .carr{margin:-58px 0 14px;justify-content:flex-end;min-height:44px}.carr-t{display:none}
  .carr + .locales .local{flex:0 0 calc((100% - 12px)/2)}
  .local{padding:16px 18px!important;gap:10px!important;grid-template-columns:auto 1fr!important}
  .local h3{font-size:20px!important;margin:0 0 8px!important}
  .local dl{gap:3px 10px!important;font-size:14px!important;margin:0 0 10px!important;line-height:1.4}.local dt{font-size:12px!important;letter-spacing:0!important;text-transform:none!important}
  .local .maps{margin:0!important;padding:10px 16px!important;font-size:14px!important}
  .local .mapa{margin-top:10px!important;aspect-ratio:auto!important;height:clamp(130px,calc(100svh - 500px),250px)!important}
  .local-foto{max-height:110px!important;object-fit:cover}
  /* reparto */
  .zonas-grid > .sec-head{padding:22px 0 22px 30px!important}.zonas-foto{min-height:300px!important;max-height:420px}.zonas .sec-head h2{font-size:32px!important}.zonas .sec-head p{font-size:15.5px!important}
  /* seguridad */
  .safety{gap:36px!important;align-items:center!important}.safety .sec-head h2{font-size:32px!important}.safety .sec-head > p{font-size:15px!important}
  .emergency{padding:16px 20px!important;margin-top:12px!important}.emergency .q{font-size:20px!important}.emergency p{font-size:14.5px!important;line-height:1.5!important;margin-block:6px 10px!important}.emergency .nums a{padding-block:11px!important}
  .safety-list li{padding:13px 0!important}.safety-list .n{font-size:26px!important}
  .foot{padding-block:30px 22px!important}
}
@media (min-width:981px){.carr + .locales .local{flex:0 0 calc((100% - 24px)/3)}}
@media (min-width:981px) and (max-height:650px){
  .pimg{height:78px!important}.pimg img{max-height:76px!important}.prices{padding:14px 24px 12px!important}.prices-head{margin-bottom:10px!important}.deal-note{display:none}
  .qri-badge,.qri-ic{display:none!important}.gc-logo{width:112px!important}.qri{padding:14px 22px!important}.qri-head h2{font-size:26px!important;margin-top:0!important}
  .safety-list li{padding:9px 0!important}.emergency{padding:12px 18px!important}.zonas-foto{max-height:380px}
}
@media (max-width:560px){
  html{scroll-padding-top:104px}
  section.band,section.band#descuentos,section.band#locales,section.band.zonas,section.band#seguridad{padding-block:12px!important}
  .perks .wrap{padding-block:4px}.perks div{padding-block:9px!important}
  /* precios */
  .prices{padding:14px 12px 12px!important}.prices-head{gap:8px!important;margin-bottom:8px!important}.prices-head h2{font-size:26px!important;margin:0 0 2px!important}
  .prices-head p{font-size:0!important;line-height:0!important;margin:0!important}.prices-head p .canje{display:block;font-size:14px!important;line-height:1.3!important;margin:0!important}.prices .qr-link{display:none}
  .seg button{min-height:44px}
  .pgrid{gap:6px!important}.pcard{padding:6px 10px 6px 8px!important;grid-template-columns:52px minmax(0,1fr) auto;gap:10px!important}
  .pimg{height:62px!important}.pimg img{max-height:62px!important;max-width:52px!important}
  .pinfo{gap:0!important}.pkg{font-size:14px!important;line-height:1.2}.tag-inline{padding:1px 6px!important}.pamt{font-size:25px!important;line-height:1.08!important}.plbl{line-height:1.2;margin:0!important}
  .pcard .pmodo.conqr .offer-qr{font-size:13px!important;line-height:1.2!important;white-space:nowrap}.pnormal{font-size:13px!important;line-height:1.2!important;margin:0!important}.pcard .ahorro{display:none!important}
  .pbtn{min-height:46px}.seg-note{margin:10px 2px 0!important;font-size:13.5px!important;line-height:1.4!important}.deal-note{margin-top:8px!important;font-size:13px!important}
  /* descuento QR */
  .qri{padding:14px 14px 6px!important}.qri-top{margin-bottom:8px!important;position:relative;display:block!important}.gc-logo{position:absolute;right:0;top:0;width:78px!important;height:auto!important;margin:0!important}
  .qri-head h2{font-size:23px!important;line-height:1.12!important;padding-right:88px;margin:0 0 6px!important}.qri-head p{font-size:14.5px!important;line-height:1.38!important;margin:0!important}.qri-hoy{margin-top:7px!important;gap:6px!important}.qri-hoy li{padding:4px 11px!important;font-size:14px!important}
  .qri-steps li{padding:7px 0!important;grid-template-columns:30px 1fr!important;gap:0 11px!important}.qri-steps li::before{width:28px!important;height:28px!important;font-size:14.5px!important}.qri-steps b{font-size:15.5px!important;line-height:1.25!important}.qri-steps li > span:last-child{font-size:14px!important;line-height:1.32!important}
  .mas > summary{display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:44px;cursor:pointer}.mas > summary::after{content:"+";font:600 23px/1 var(--f-sans);color:var(--celeste-osc);flex:none}.mas[open] > summary::after{content:"−"}
  .mas > summary:focus-visible{outline:2px solid var(--celeste-osc);outline-offset:2px}
  .qri .mas{border-top:1px solid var(--line)}.qri .mas > summary{font-weight:700;font-size:15px}.qri-req{margin:2px 0 0!important}
  /* locales */
  #locales .sec-head{margin:0!important}#locales .sec-head h2{font-size:26px!important;margin:0!important;line-height:44px}#locales .sec-head p,.carr-t{display:none!important}
  .carr{margin:-44px 0 10px!important;justify-content:flex-end}.carr button{width:44px;height:44px}
  .local{padding:12px 14px 14px!important;gap:0!important;position:relative}.local .big{position:absolute;left:14px;top:13px}.local h3{font-size:20px!important;line-height:28px;margin:0 0 6px 46px!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
  .local dl{grid-template-columns:74px 1fr!important;font-size:15px!important;line-height:1.35!important;margin:0 0 8px!important}.local dt{line-height:1.55!important}.local dd{margin:0 0 3px!important}.local dd a{padding-block:2px!important}
  .local .maps{min-height:46px!important;margin-top:auto!important}.local .mapa{margin-top:10px!important;height:150px!important}.local-foto{max-height:90px;object-fit:cover}
  /* reparto */
  .zonas-foto{min-height:0!important;height:128px!important}.zonas-grid{gap:0!important}.zonas-grid > .sec-head{padding:14px 14px 16px!important;gap:8px!important}.zonas .sec-head h2{font-size:25px!important;margin:0!important}.zonas .sec-head p{font-size:15px!important;line-height:1.4!important;margin:0!important}
  .zonas-cta{gap:6px!important;margin:0!important}.zonas-grid .btn{min-height:48px!important}.zonas-datos{display:grid!important;grid-template-columns:1fr 1fr;gap:10px!important;margin:2px 0 0!important}.zonas-datos li{font-size:14px!important;padding-left:9px!important}
  /* seguridad */
  .safety{gap:6px!important}.safety .sec-head{gap:6px!important;margin:0!important}.safety .sec-head h2{font-size:25px!important;margin:0!important}.safety .sec-head > p{display:none}
  .emergency{padding:12px 14px!important;margin:0!important}.emergency .q{font-size:18px!important}.emergency p{font-size:14.5px!important;line-height:1.4!important;margin:4px 0 9px!important}
  .emergency .nums{flex-direction:row!important;gap:8px!important}.emergency .nums a{min-height:48px!important;font-size:14.5px!important;line-height:1.2;padding:6px 12px!important;flex:1 1 0}.emergency .nums a.hot{flex-grow:1.5}
  .safety-list li{padding:0!important;grid-template-columns:24px 1fr!important;align-items:start}.safety-list .n{font-size:18px!important;line-height:44px!important;font-weight:700}.safety-list summary b{font-size:15.5px!important}.safety-list details > span{display:block;padding-bottom:12px;font-size:15px}
  /* pie */
  .foot{padding-block:20px 12px!important;display:grid!important;grid-template-columns:1fr 1fr!important;gap:16px!important}.foot > div:first-child,.foot > div:last-child{grid-column:1/-1}.foot > div:first-child > p,.foot .social-note{margin:4px 0!important}
  .foot h4{margin-bottom:6px!important}.foot a.big{font-size:18px!important;white-space:nowrap}.foot hr{margin-block:8px!important}.foot .hours dd{font-size:17px!important;margin-bottom:6px!important}.foot > div:last-child a{padding-block:10px!important}
  .foot-bottom .wrap{gap:0!important;padding-block:8px!important}
}
/* ajustes finos del compacto */
@media (min-width:561px){
  .pimg{height:98px!important}.pimg img{max-height:96px!important}.pcard .qr-cinta{display:none!important}
  .prices{padding:16px 26px 14px!important}.prices-head h2{font-size:30px!important}.prices-head{margin-bottom:12px!important}
}
@media (min-width:981px) and (max-width:1200px){.qri-ic,.qri-badge{display:none!important}.gc-logo{width:112px!important}.qri{padding:16px 20px!important}.qri-head h2{margin-top:0!important}.prices .seg-note{margin-top:8px!important}}
@media (min-width:981px) and (max-height:650px){.pimg{height:60px!important}.pimg img{max-height:58px!important}.pcard{padding:8px 12px 10px!important;gap:3px!important}.pamt{font-size:28px!important}.prices-head h2{font-size:26px!important}.prices .seg-note{display:none}}
@media (max-width:560px){
  .prices{display:flex!important;flex-direction:column}.prices-head,.ph-copy{display:contents!important}
  .prices h2{order:1}.prices .seg{order:2;margin-bottom:8px}.pgrid{order:3}.prices .ph-copy > p{order:4;margin:10px 2px 0!important;font-size:0!important;line-height:0!important}.prices .seg-note{order:5;margin-top:6px!important}
  .prices .ph-copy > p .canje{display:block;font-size:14px!important;line-height:1.35!important}.prices .eyebrow{display:none!important}
  .prices .ph-copy > h2{font-size:25px!important;margin:0 2px 8px!important}
  .pcard{grid-template-columns:48px minmax(0,1fr) auto!important}.pbtn{grid-column:auto!important;padding-inline:16px!important}.pk{display:none!important}
  .uso{display:none}
  .zonas-foto{width:100%!important;aspect-ratio:auto!important}.zonas-foto img{width:100%!important;height:128px!important;object-fit:cover}
  .foot a.emg{white-space:nowrap;padding-inline:13px!important;font-size:15px!important}
}
@media (max-width:560px){.qri-head p{display:none}.qri-steps li{padding:5px 0!important}.qri-head h2{margin-bottom:10px!important}}
@media (min-width:561px) and (max-width:980px){.pimg{height:62px!important}.pimg img{max-height:60px!important}.pcard{gap:3px!important;padding-block:8px 10px!important}}
/* ===== Sucursales: mapa grande con la lista flotando ===== */
/* el mapa parte justo detrás del borde de la tarjeta, para no tapar los botones ni el logo de Google */
.suc{position:relative;border-radius:18px;overflow:hidden;background:#e8eaed;height:clamp(360px,calc(100svh - 236px),560px)}
.suc [hidden]{display:none!important}
.suc-mapa{position:absolute;inset:0 0 0 358px}.suc-mapa iframe{display:block;width:100%;height:100%;border:0}
.suc-fl{position:absolute;z-index:1;left:14px;top:14px;bottom:14px;width:352px;background:#fff;border-radius:14px;box-shadow:0 8px 30px #1b3a4a3d;display:flex;flex-direction:column;overflow:hidden}
.suc-li{flex:1;min-height:0;overflow-y:auto;display:flex;flex-direction:column;padding:6px 8px}
.suc-li button{flex:1 0 auto;min-height:40px;font:inherit;text-align:left;background:none;color:var(--ink);border:0;border-radius:9px;padding:2px 10px;display:grid;grid-template-columns:36px minmax(0,1fr);align-content:center;align-items:center;cursor:pointer;transition:background .2s}
.suc-li u{grid-row:1/3;text-decoration:none;width:26px;height:26px;border-radius:50%;background:#0077a8;color:#fff;display:grid;place-items:center;font-weight:800;font-size:14px;transition:background .2s}.suc-li b{font-size:16px;line-height:1.2;font-weight:700}.suc-li span{font-size:13.5px;line-height:1.25;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.suc-li button:hover{background:#eef8fd}.suc-li button[aria-selected=true]{background:#fdecee}.suc-li button[aria-selected=true] u{background:#d81f30}.suc-li button:focus-visible{outline:3px solid var(--celeste);outline-offset:-3px}
.suc-pie{border-top:1px solid var(--line);padding:9px 16px 13px;display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center}.suc-pie > img{width:76px;height:64px;object-fit:cover;border-radius:8px;flex:none}
.suc-tx{flex:1 1 calc(100% - 88px);min-width:0;font-size:14px;line-height:1.4}.suc-dir{display:none}.suc-tx p{margin:0;color:#4b4f54}.suc-tx p span{display:block}
.suc-ir{flex:1.5 1 0;padding:0 14px;display:flex;align-items:center;justify-content:center;min-height:44px;border-radius:10px;background:#d81f30;color:#fff;font-weight:700;text-decoration:none;white-space:nowrap}.suc-ir:hover{background:#b91828}.suc-ll{flex-grow:1;background:#fff;color:#0077a8;box-shadow:inset 0 0 0 2px #0077a8}.suc-ll:hover{background:#eef8fd}.suc-ir:focus-visible{outline:3px solid #26282c;outline-offset:2px}
@media (min-width:761px) and (max-height:690px){
  .suc-fl{left:8px;top:8px;bottom:8px;width:358px}.suc-li{padding:4px 6px}.suc-li button{min-height:28px;grid-template-columns:32px auto minmax(0,1fr);gap:0 8px;padding-block:0}.suc-li u{grid-row:auto;width:23px;height:23px;font-size:13px}.suc-li b{font-size:15px}.suc-li span{font-size:13px;text-align:right}
  .suc-pie{padding:6px 12px 9px;gap:6px 8px}.suc-pie > img{display:none}.suc-tx{font-size:13px;line-height:1.35}.suc-ir{min-height:40px;font-size:15px}
}
@media (max-width:760px){
  .suc{height:auto;display:flex;flex-direction:column;background:#fff;border:1px solid var(--line)}
  .suc-mapa{position:static;order:-1;height:clamp(112px,calc(100svh - 548px),260px)}
  .suc-fl{position:relative;inset:auto;width:auto;box-shadow:none;border-radius:0;overflow:visible}
  .suc-li{display:grid;grid-template-columns:1fr 1fr;gap:2px;padding:5px;overflow:visible}
  .suc-li button{min-height:44px;padding:3px 0 3px 5px;grid-template-columns:26px minmax(0,1fr)}.suc-li u{width:21px;height:21px;font-size:12.5px}.suc-li b{font-size:14.5px;letter-spacing:-.02em;white-space:nowrap}.suc-li span{font-size:12.5px;letter-spacing:-.025em}
  .suc-pie{padding:7px 10px 10px;gap:6px 12px}.suc-dir{display:block;color:var(--ink);font-weight:700;font-size:16px;text-decoration:none}#locales .sec-head h2{line-height:36px}
}
/* Mientras el camión espera, cada vuelta hace algo distinto: q1 motor encendido, q2 impaciente, q3 carga cilindros */
.cil,.esc{display:none;position:absolute;pointer-events:none}.top .logo-color{position:relative;z-index:1}.top .wm i{display:inline-block;white-space:pre;font-style:normal;transform-origin:50% 100%}
@media (prefers-reduced-motion:no-preference){
  .top .wm i{animation:luz 10s calc(var(--i)*.045s) infinite}
  .q1 .esc,.q3 .cil{display:block}
  .top .q1 .logo-color{transform-origin:75% 100%;animation:andar 10s infinite,brillo 10s infinite,tiembla .17s linear infinite,acelera 10s ease-in-out infinite}
  .top .q1 .wm i{animation:luz 10s calc(var(--i)*.045s) infinite}
  .esc{left:73px;top:calc(50% + 10px);z-index:2;animation:solo 10s infinite}.esc b{position:absolute;width:9px;height:9px;border-radius:50%;background:#a9cfdf;animation:sube .9s ease-out infinite}.esc b:nth-child(2){animation-delay:-.3s}.esc b:nth-child(3){animation-delay:-.6s}
  .top .q2 .logo-color{transform-origin:75% 100%;animation:andar 10s infinite,brillo 10s infinite,caballito 10s ease-in-out infinite}
  .top .q2 .wm i{animation:luz 10s calc(var(--i)*.045s) infinite,empuje 10s calc(var(--i)*.02s) ease-in-out infinite}
  .top .q3 .logo-color{animation:andar 10s infinite,brillo 10s infinite,recibe 10s ease-in-out infinite}
  .top .q3 .wm i{animation:luz 10s calc(var(--i)*.045s) infinite,pisa 10s calc((13 - var(--i))*.144s + .94s) ease-in-out infinite}
  .cil{--y:-5px;left:0;top:50%;width:10px;height:15px;margin-top:-23px;opacity:0;z-index:0;animation:carga 10s linear infinite}.cil.b{animation-name:carga2}.cil svg{display:block;width:100%;height:100%}
}
@media (max-width:560px){.esc{left:61px;top:calc(50% + 8px)}.cil{--y:-3px;margin-top:-20px;width:9px;height:13px}}
@keyframes luz{0%,26%,50%,100%{color:#01a0e1}38%{color:#38b6ee}}
@keyframes tiembla{0%,100%{translate:0 0}25%{translate:.5px -1.4px}50%{translate:-.4px .3px}75%{translate:.3px -1px}}
@keyframes acelera{0%,34%,46%,62%,74%,100%{rotate:0deg}36%,64%{rotate:4deg}38%,66%{rotate:-1.5deg}40%,68%{rotate:3.5deg}43%,71%{rotate:-1deg}}
@keyframes solo{0%,18%{opacity:0}21%,84%{opacity:1}88%,100%{opacity:0}}
@keyframes sube{0%{transform:scale(.4);opacity:.95}100%{transform:translate(11px,-24px) scale(1.7);opacity:0}}
@keyframes caballito{0%,21%{rotate:0deg;translate:0 0}25%{rotate:13deg;translate:3px 0}29%{rotate:10deg;translate:3px 0}32%{rotate:-3deg;translate:0 0}34%{rotate:0deg;translate:0 0}40%{translate:-9px 0;rotate:-3deg}43%{translate:7px 0;rotate:3deg}46%{translate:-7px 0;rotate:-3deg}49%{translate:7px 0;rotate:3deg}52%,60%{translate:0 0;rotate:0deg}64%{rotate:13deg;translate:3px 0}66%{rotate:9deg}68%{rotate:14deg;translate:3px 0}72%{rotate:-3deg;translate:0 0}75%,100%{rotate:0deg;translate:0 0}}
@keyframes empuje{0%,42%,54%,100%{translate:0 0}47%{translate:2px 0}}
@keyframes carga{0%,20%{left:103%;opacity:0;transform:translateY(var(--y))}21%{opacity:1}23%{left:93%;transform:translateY(0)}26%{transform:translateY(var(--y)) rotate(-14deg)}29%{left:77%;transform:none}32%{transform:translateY(var(--y)) rotate(12deg)}35%{left:61%;transform:none}38%{transform:translateY(var(--y)) rotate(-12deg)}41%{left:45%;transform:none;opacity:1}45%{left:29%;transform:translateY(var(--y)) rotate(-20deg);opacity:1}48%{left:24%;transform:translateY(10px);opacity:1}49%,100%{left:24%;transform:translateY(14px);opacity:0}}
@keyframes carga2{0%,45%{left:103%;opacity:0;transform:translateY(var(--y))}46%{opacity:1}48%{left:93%;transform:none}51%{transform:translateY(var(--y)) rotate(-14deg)}54%{left:77%;transform:none}57%{transform:translateY(var(--y)) rotate(12deg)}60%{left:61%;transform:none}63%{transform:translateY(var(--y)) rotate(-12deg)}66%{left:45%;transform:none;opacity:1}70%{left:29%;transform:translateY(var(--y)) rotate(-20deg);opacity:1}73%{left:24%;transform:translateY(10px);opacity:1}74%,100%{left:24%;transform:translateY(14px);opacity:0}}
@keyframes recibe{0%,47%{translate:0 0;scale:1}49%{translate:0 0;scale:1.06 .84}51.5%{scale:.97 1.05;translate:0 -3px}54%,72%{scale:1;translate:0 0}74%{translate:0 0;scale:1.06 .84}76.5%{scale:.97 1.05;translate:0 -3px}79%,100%{scale:1;translate:0 0}}
@keyframes pisa{0%,11%,18%,100%{scale:1}13.5%{scale:1.02 .9}}
/* Portada: el cuadro de Gasco da un saltito, le pasa un brillo y el logo late */
@media (prefers-reduced-motion:no-preference){
  .hero .hero-marca{position:relative;overflow:hidden;transform-origin:50% 100%;animation:heroIn .9s var(--ease) both,marcasalta 6s ease-in-out 1.2s infinite}
  .hero .hero-marca::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(110deg,transparent 28%,#01a0e124 43%,#ffffff99 50%,#01a0e124 57%,transparent 72%);transform:translateX(-110%);animation:marcabrillo 12s ease-in-out 1.2s infinite}
  .hero .hero-marca img{animation:marcalate 6s ease-in-out 1.2s infinite}
}
@keyframes marcasalta{0%,14%,100%{translate:0 0;scale:1}2%{translate:0 0;scale:1.03 .92}5.5%{translate:0 -9px;scale:.985 1.04}9%{translate:0 0;scale:1.03 .93}11.5%{translate:0 -3px;scale:1}}
@keyframes marcabrillo{0%,8%{transform:translateX(-110%)}32%,100%{transform:translateX(110%)}}
@keyframes marcalate{0%,52%,68%,100%{scale:1;rotate:0deg}55%{scale:1.09;rotate:-2deg}58%{scale:1;rotate:0deg}61%{scale:1.09;rotate:2deg}64%{scale:1;rotate:0deg}}
/* Precios y pasos del QR: se levantan de a uno, por turnos. Con el mouse encima se para el turno y se mueve solo el que se mira */
@media (prefers-reduced-motion:no-preference){
  .pcard,.qri-steps li{--t:0s;transition:translate .3s var(--ease),scale .3s var(--ease)}
  .pcard:nth-child(2){--t:1.6s}
  .pcard:nth-child(3){--t:3.2s}
  .pcard:nth-child(4){--t:4.8s}
  .qri-steps li:nth-child(2){--t:1.7s}
  .qri-steps li:nth-child(3){--t:3.4s}
  .qri-steps li:nth-child(4){--t:5.1s}
  .pcard{animation:turno 8s ease-in-out calc(1s + var(--t)) infinite}
  .pcard .foto-cil{transform-origin:50% 100%;animation:cilsalta 8s ease-in-out calc(1.12s + var(--t)) infinite}
  .pbtn{animation:pedirzoom 8s ease-in-out calc(1.3s + var(--t)) infinite}
  .qri-steps li{animation:turno 8.5s ease-in-out calc(1s + var(--t)) infinite}
  .qri-steps li::before{transform-origin:50% 50%;animation:pasonum 8.5s ease-in-out calc(1.1s + var(--t)) infinite}
  .qri-ic{animation:cilsalta 8.5s ease-in-out calc(1.12s + var(--t)) infinite}
  /* "Cómo llegar": saltito cada 4 segundos */
  .suc-ir:not(.suc-ll),.local .maps{transform-origin:50% 100%;animation:llegar 4s ease-in-out 1s infinite}
  .suc-ir:hover,.local .maps:hover,.suc-ir:active,.suc-ir:focus-visible{animation:none!important}.suc-ir:not(.suc-ll):active{transform:scale(.96)}
  @media (hover:hover){
    .pgrid:hover :is(.pcard,.foto-cil,.pbtn),.qri-steps:hover :is(li,.qri-ic){animation:none}
    .qri-steps:hover li::before{animation:none}
    .pgrid .pcard:hover,.qri-steps li:hover{translate:0 -5px;scale:1.02;z-index:1}
    .pgrid .pcard:hover .foto-cil,.qri-steps li:hover .qri-ic{animation:mirado .9s ease-in-out infinite}
    .pgrid .pcard:hover .pbtn{animation:latido .9s ease-in-out infinite}
    .pgrid .pcard .pbtn:hover{animation:none;scale:1.06}
  }
  .pbtn:active{animation:none!important;scale:.95}
}
@keyframes turno{0%,19%,100%{translate:0 0;scale:1}5%{translate:0 -6px;scale:1.02}7%,12%{translate:0 -5px;scale:1.018}}
@keyframes cilsalta{0%,17%,100%{translate:0 0;scale:1;rotate:0deg}2%{translate:0 0;scale:1.06 .92}5%{translate:0 -7px;scale:.98 1.04;rotate:-3deg}8%{translate:0 0;scale:1.05 .94;rotate:0deg}11%{translate:0 -4px;scale:1;rotate:3deg}14%{translate:0 0;scale:1.02 .98;rotate:0deg}}
@keyframes pedirzoom{0%,15%,100%{scale:1}4%{scale:1.09}7.5%{scale:.98}11%{scale:1.06}}
@keyframes pasonum{0%,18%,100%{scale:1}5%{scale:1.35}8%{scale:1.15}12%{scale:1.22}}
@keyframes llegar{0%,24%,100%{transform:none}3%{transform:scale(1.02,.94)}8%{transform:translateY(-4px) scale(1.03)}13%{transform:scale(1.02,.96)}18%{transform:translateY(-2px)}}
@keyframes mirado{0%,100%{translate:0 0;rotate:0deg}30%{translate:0 -5px;rotate:-3deg}65%{translate:0 -1px;rotate:3deg}}
@keyframes latido{0%,100%{scale:1}50%{scale:1.05}}
@media (max-width:560px){@keyframes turno{0%,19%,100%{translate:0 0;scale:1}5%{translate:0 -4px;scale:1.03}7%,12%{translate:0 -3px;scale:1.025}}}
</style>
</head>
<body>

<?php if ($cierre): $fer = preg_match('/feriad/i', $cierre['motivo']); ?>
<div class="aviso alerta cierre" role="status"><b><?= $fer ? '🎌 Hoy estamos cerrados por feriado' : '🚫 Hoy estamos cerrados · ' . e($cierre['motivo']) ?></b><?php if ($cierre['msg'] !== ''): ?> · <?= e($cierre['msg']) ?><?php endif; ?><?php if ($cierre['abre'] !== ''): ?> · Abrimos <?= e($cierre['abre']) ?><?php endif; ?></div>
<?php endif; ?>
<?php if ($c['aviso']['activo'] && trim($c['aviso']['texto']) !== ''): ?>
<div class="aviso <?= e($c['aviso']['tipo']) ?>" role="status"><?= e($c['aviso']['texto']) ?></div>
<?php endif; ?>
<header class="top" id="top">
  <div class="wrap nav">
    <span class="logo-caja"><span class="marcas" aria-hidden="true"></span><a class="logo q1" href="#inicio" aria-label="Gas Don Miguel, inicio"><span class="cil" aria-hidden="true"><svg viewBox="0 0 12 18"><path d="M4 0h4v2h1v2H3V2h1z" fill="#8f1420"/><rect y="4" width="12" height="13" rx="3" fill="#d81f30"/><rect y="9" width="12" height="3" fill="#fff"/><rect x="1.5" y="16" width="9" height="2" fill="#8f1420"/></svg></span><span class="cil b" aria-hidden="true"><svg viewBox="0 0 12 18"><path d="M4 0h4v2h1v2H3V2h1z" fill="#8f1420"/><rect y="4" width="12" height="13" rx="3" fill="#d81f30"/><rect y="9" width="12" height="3" fill="#fff"/><rect x="1.5" y="16" width="9" height="2" fill="#8f1420"/></svg></span><span class="mark logo-color" aria-hidden="true"></span><span class="esc" aria-hidden="true"><b></b><b></b><b></b></span><span class="wm" aria-hidden="true"><i style="--i:0">G</i><i style="--i:1">a</i><i style="--i:2">s</i><i style="--i:3"> </i><i style="--i:4">D</i><i style="--i:5">o</i><i style="--i:6">n</i><i style="--i:7"> </i><i style="--i:8">M</i><i style="--i:9">i</i><i style="--i:10">g</i><i style="--i:11">u</i><i style="--i:12">e</i><i style="--i:13">l</i></span><span class="humo" aria-hidden="true"><i></i><i></i><i></i></span><svg class="viento" viewBox="0 0 60 48" aria-hidden="true"><path pathLength="100" style="--l:38" d="M0 25C13 25 20 22 25 15S39 4 56 3"/><path pathLength="100" style="--l:30;animation-delay:-.2s" d="M5 16C15 16 19 13 24 8S37-1 50-2"/><path pathLength="100" style="--l:45;animation-delay:-.12s" d="M2 32H21"/><path pathLength="100" style="--l:45;animation-delay:-.27s" d="M7 39H21"/></svg><svg class="quema" viewBox="0 0 79 48" aria-hidden="true"><g transform="translate(18 41)"><g class="giro"><circle r="4.4"/></g><g class="efe"><circle class="hu" r="4.2" cx="3" cy="4" style="animation-delay:-0s"/><circle class="hu" r="5" cx="3" cy="4" style="animation-delay:-0.17s"/><circle class="hu" r="3.6" cx="3" cy="4" style="animation-delay:-0.34s"/><circle class="hu" r="4.6" cx="3" cy="4" style="animation-delay:-0.51s"/><path class="chi" d="M3 5l5 -1" style="--x:20px;--y:-7px;animation-delay:-0s"/><path class="chi" d="M3 5l5 -2.5" style="--x:15px;--y:-13px;animation-delay:-0.11s"/><path class="chi" d="M3 5l5 0" style="--x:24px;--y:-2px;animation-delay:-0.2s"/></g></g><g transform="translate(59 41)"><g class="giro"><circle r="4.4"/></g><g class="efe"><circle class="hu" r="4.2" cx="3" cy="4" style="animation-delay:-0.08s"/><circle class="hu" r="5" cx="3" cy="4" style="animation-delay:-0.25s"/><circle class="hu" r="3.6" cx="3" cy="4" style="animation-delay:-0.42000000000000004s"/><circle class="hu" r="4.6" cx="3" cy="4" style="animation-delay:-0.59s"/><path class="chi" d="M3 5l5 -1" style="--x:20px;--y:-7px;animation-delay:-0.08s"/><path class="chi" d="M3 5l5 -2.5" style="--x:15px;--y:-13px;animation-delay:-0.19s"/><path class="chi" d="M3 5l5 0" style="--x:24px;--y:-2px;animation-delay:-0.28s"/></g></g></svg></a></span>
    <a class="btn btn-dark js-order" <?= $pedirAttr ?> style="padding:12px 20px">Hacer pedido</a>
  </div>
    <nav class="menu" aria-label="Secciones">
      <a href="#descuentos">Precios</a>
<?php if ($desc): ?>      <a href="#como-qr" class="menu-qr">Descuento QR</a>
<?php endif; ?>      <a href="#locales">Locales</a>
      <a href="#reparto">Reparto</a>
      <a href="#seguridad">Seguridad</a>
      <a href="#contacto">Contacto</a>
    </nav>
</header>

<section class="hero" id="inicio">
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">Gas licuado · Región Metropolitana</span>
      <div class="hero-marca"><img class="gx-logo" src="<?= e(gj_foto_url($c, 'gasco_logo') ?? 'img/gasco-logo.webp') ?>" alt="Gasco" width="700" height="212"><span>Distribuidora de gas licuado</span></div>
      <?php
      // Título grande: si hay frases en el panel, van rotando. Lo que está entre *asteriscos* sale en azul subrayado.
      $FR = ($c['frases']['activo'] ?? false) ? array_values(array_filter($c['frases']['lista'] ?? [], 'strlen')) : [];
      $frH = fn(string $t) => preg_replace('~\*(.+?)\*~u', '<em class="trazo">$1</em>', e($t));
      if ($FR): ?>
      <h1 class="h1rot"<?= count($FR) > 1 ? ' data-seg="' . (int)$c['frases']['segundos'] . '"' : '' ?>><?php foreach ($FR as $i => $f): ?><span class="fr<?= $i ? '' : ' on' ?>"<?= $i ? ' aria-hidden="true"' : '' ?>><?= $frH($f) ?></span><?php endforeach; ?></h1>
      <?php else: ?>
      <h1>¿Se te acabó el gas? <em class="trazo">Te lo llevamos.</em></h1>
      <?php endif; ?>
      <p class="lead">Haz tu pedido en línea y síguelo hasta tu puerta: te avisamos cuando va en camino. Si pasas por <?= count($LOC) > 1 ? 'uno de nuestros ' . count($LOC) . ' locales' : 'el local en ' . e($L['direccion']) ?>, te sale más barato.</p>
      <div class="hero-ctas">
        <a class="btn btn-primary js-order" <?= $pedirAttr ?>>Hacer pedido <span aria-hidden="true">→</span></a>
        <a class="btn btn-soft js-tel" href="#contacto"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Llamar</a>
      </div>
      <p class="hero-meta"><span class="dot-on" id="estadoDot"></span><b class="estado" id="estadoHoy" hidden></b><span>Pedidos al <b class="js-num"><?= e($tel) ?></b> · <?= e($horaCorta) ?></span></p>
    </div>

    <div class="stage">
      <?php if ($tagMin !== null): ?><div class="price-tag"><small>Cilindro <?= e($tagKg) ?> kg</small><b>desde <?= e(gj_clp($tagMin)) ?></b><span><?= $tagQr ? 'con descuento QR ' : 'precio ' ?><?= e($tagModo) ?></span></div><?php endif; ?>
      <div class="hero-foto mapa-rm" id="mapaRM"><span class="rm-ti"><b><?= count($LOC) > 1 ? 'Nuestros locales' : 'Nuestro local' ?></b>Región Metropolitana</span><noscript><ul class="rm-no"><?php foreach ($LOC as $x): ?><li><?= e($x['nombre'] . ' · ' . $x['direccion'] . ($x['comuna'] ? ', ' . $x['comuna'] : '')) ?></li><?php endforeach; ?></ul></noscript></div>
    </div>
  </div>

  <div class="perks">
    <div class="wrap">
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 10l9-6 9 6v10H3z"/><path d="M9 20v-6h6v6"/></svg><span><b>Mismo local de siempre</b><small>Ahora con gas Gasco</small></span></div>
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg><span><b>Reparto a domicilio</b><small><?= e($c['reparto']['resumen']) ?></small></span></div>
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg><span><b>Todo medio de pago</b><small>Efectivo, tarjetas y transferencia</small></span></div>
      <div><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M9 12l2 2 4-4"/></svg><span><b>Cilindros sellados</b><small>Revisados antes de salir</small></span></div>
    </div>
  </div>
</section>
<script>
/* Achica el título lo justo para que la portada (computador) o el botón de pedir (celular) se vean sin bajar */
(function(){
  const h = document.querySelector(".hero"), g = h.querySelector(".hero-grid"), t = h.querySelector("h1"), c = h.querySelector(".hero-ctas"); let w = 0;
  function encajar(){
    const pc = innerWidth > 980, cab = h.offsetTop;
    document.documentElement.style.setProperty("--cab", cab + "px");
    t.style.removeProperty("font-size");
    let f = parseFloat(getComputedStyle(t).fontSize); const min = pc ? 28 : 24;
    const sobra = () => pc ? g.offsetHeight - Math.max(440, innerHeight - cab) : c.getBoundingClientRect().bottom - h.getBoundingClientRect().top + cab + 14 - innerHeight;
    while (sobra() > 0 && f > min) { f -= 1; t.style.setProperty("font-size", f + "px", "important"); }
    w = innerWidth;
  }
  encajar();
  addEventListener("resize", () => { if (innerWidth > 980 || innerWidth !== w) encajar(); });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(encajar);
})();
</script>

<main>
  <section class="band" id="descuentos">
    <span id="cilindros" class="anchor"></span>
    <div class="wrap reveal">
      <div class="prices">
        <div class="prices-head">
          <div class="ph-copy">
            <span class="eyebrow">Formatos y precios</span>
            <h2>Precios de hoy</h2>
            <p><b class="canje">¿Tienes cilindro de otro color? Te lo cambiamos por uno Gasco.</b> Recibimos cilindros de cualquier color: naranjo, blanco o amarillo.<?= $desc ? ' Precio con descuento escaneando el QR. <a class="qr-link" href="#como-qr">¿Cómo funciona?</a>' : '' ?></p>
          </div>
          <div class="seg" role="group" aria-label="Tipo de entrega">
            <button type="button" class="on" data-seg="domicilio" aria-pressed="true">A domicilio</button>
            <button type="button" data-seg="local" aria-pressed="false">Retiro en local</button>
          </div>
        </div>
        <div class="pgrid">
<?php foreach (GJ_KG as $kg): [$hh, $ww] = $CYL[$kg]; ?>
          <article class="pcard"><?php if ($kg === $mp): ?><span class="tag">Más pedido</span><?php endif; ?>
            <div class="pimg"><div class="js-cyl" data-h="<?= $hh ?>" style="width:<?= $ww ?>%"></div></div>
            <div class="pinfo"><span class="pkg-row"><span class="pkg"><?= e($kg) ?> kg</span><?php if ($kg === $mp): ?><span class="tag-inline">Más pedido</span><?php endif; ?></span>
            <?php foreach (['domicilio', 'local'] as $modoP): $pi = gj_precio_info($c, $kg, $modoP); ?>
              <div class="pmodo<?= $pi['qr'] !== null ? ' conqr' : '' ?>" data-modo="<?= $modoP ?>"<?= $modoP === 'local' ? ' hidden' : '' ?>><?php if ($pi['qr'] !== null): ?><span class="qr-cinta">Descuento QR</span><?php endif; ?>
              <?php if ($pi['final'] === null): ?><span class="pamt consult">Consultar</span><span class="plbl">precio del día</span>
              <?php elseif ($pi['qr'] !== null): ?><span class="pamt"><small>$</small><?= e($fmt($pi['qr'])) ?></span><span class="offer-qr"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/></svg><span><?= preg_replace('~^con el uso de ~iu', '<span class="uso">$0</span><span class="con">Con </span>', e($textoQr)) ?></span></span><?php if ($pi['normal'] !== null && $pi['normal'] > $pi['qr']): ?><span class="pnormal">Precio normal <s><?= e(gj_clp($pi['normal'])) ?></s></span><span class="ahorro">Ahorras <?= e(gj_clp($pi['normal'] - $pi['qr'])) ?></span><?php endif; ?>
              <?php else: ?><span class="pamt"><small>$</small><?= e($fmt($pi['final'])) ?></span><span class="plbl">por cilindro</span>
              <?php endif; ?>
              </div>
            <?php endforeach; ?></div>
            <a class="pbtn js-order" <?= $pedirAttr ?> data-kg="<?= e($kg) ?>" aria-label="Pedir <?= e($kg) ?> kg">Pedir<span class="pk"> <?= e($kg) ?> kg</span></a>
          </article>
<?php endforeach; ?>
        </div>
        <p class="seg-note" id="segNote"><?= e($pub['notas']['domicilio']) ?></p>
      </div>
      <p class="deal-note"><?= e($c['precios']['nota']) ?></p>
    </div>
  </section>

<?php if ($desc): ?>
  <section class="band qrinfo" id="como-qr">
    <div class="wrap">
      <div class="qri reveal">
        <div class="qri-top">
          <div class="qri-head">
          <span class="qri-badge"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM18 18h3v3h-3zM14 20h2M20 14v2"/></svg>Descuento QR</span>
          <h2>¿Cómo funciona el descuento QR?</h2>
          <?php $dq = gj_descuentos_qr($c); $enLocal = count($LOC) > 1 ? 'en cualquiera de nuestros locales' : 'en nuestro local'; ?>
          <p>Es el programa <b>Gas Contigo</b> de Gasco: <?php if ($dq): ?>ahorra <b><?= count(array_unique($dq)) > 1 ? 'hasta ' : '' ?><?= e(gj_clp(max($dq))) ?></b> retirando tu cilindro <?= $enLocal ?>.<?php else: ?>paga menos retirando tu cilindro <?= $enLocal ?>.<?php endif; ?></p>
          <?php if ($dq): ?><ul class="qri-hoy" aria-label="Descuento QR de hoy por cilindro"><?php foreach ($dq as $k => $v): ?><li><?= e($k) ?> kg <b>−<?= e(gj_clp($v)) ?></b></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
          <img class="gc-logo" src="img/gascontigo.webp" alt="Gas Contigo de Gasco" width="305" height="202" loading="lazy">
        </div>
        <ol class="qri-steps">
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V4h3M17 4h3v3M21 17v3h-3M7 20H4v-3"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4"/></svg></span><b>Pide el QR en nuestro local</b><span>Escanéalo con tu celular y registra tu número de teléfono.</span></li>
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><path d="m12 7 1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.3-2.4 1.3.5-2.6-1.9-1.8 2.6-.4z"/></svg></span><b>Elige “Retiro en local”</b><span>En la página de Gas Contigo, selecciona esa opción.</span></li>
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="6" width="10" height="15" rx="4"/><path d="M9 3h6v3H9zM12 11c-1.5 1.6-2 2.5-2 3.5a2 2 0 0 0 4 0c0-1-.5-1.9-2-3.5z"/></svg></span><b>Elige la carga</b><span>Selecciona el cilindro que quieres comprar.</span></li>
          <li><span class="qri-ic"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M10 9h4M10 12h4"/><path d="M11 18h2"/></svg></span><b>Recibe tu código</b><span>Te llega un código al teléfono. Muéstralo al retirar en el local y pagas con descuento.</span></li>
        </ol>
        <details class="mas" open><summary>Primera vez: trae tu celular y carnet</summary>
        <div class="qri-req">
          <div><b>La primera vez trae tu celular y tu carnet.</b> Te pediremos tu RUT y número de documento para habilitar el descuento. Este registro se hace <b>una sola vez</b>.</div>
          <div class="qri-mes"><b>Un descuento al mes por persona.</b> Monto, vigencia y stock según el distribuidor.</div>
        </div>
        <a class="qri-link" href="https://digital.gasco.cl/gascontigo/" target="_blank" rel="noopener">Más información en Gas Contigo (Gasco) →</a></details>
      </div>
    </div>
  </section>
<?php endif; ?>

  <section class="band" id="locales" style="padding-top:0">
    <div class="wrap">
      <div class="sec-head reveal">
        <span class="eyebrow">Locales</span>
        <h2>Dónde estamos</h2>
        <p>Pasa a buscar tu cilindro y paga menos que a domicilio.</p>
      </div>
      <?php if (count($LOC) > 1): ?>
      <div class="suc reveal" id="suc">
        <div class="suc-fl">
        <div class="suc-li" role="tablist" aria-label="Elige una sucursal">
          <?php foreach ($LOC as $n => $x): ?><button type="button" role="tab" id="suc-b<?= $n ?>" aria-controls="suc-p<?= $n ?>" aria-selected="<?= $n ? 'false' : 'true' ?>"<?= $n ? ' tabindex="-1"' : '' ?>><u><?= $n + 1 ?></u><b><?= e($x['comuna'] ?: $x['nombre']) ?></b><span><?= e($x['direccion']) ?></span></button>
          <?php endforeach; ?>
        </div>
        <?php foreach ($LOC as $n => $x): $mu = gj_maps_url($x['direccion'], $x['comuna']); $fs = $n ? ($x['foto'] ?? '') : 'local'; $fu = $fs !== '' ? gj_foto_url($c, $fs) : null; ?>
          <div class="suc-pie" role="tabpanel" id="suc-p<?= $n ?>" aria-labelledby="suc-b<?= $n ?>"<?= $n ? ' hidden' : '' ?>>
            <?php if ($fu): ?><img src="<?= e($fu) ?>" alt="Fachada de <?= e($x['nombre']) ?>" loading="lazy"><?php endif; ?>
            <div class="suc-tx"><a class="suc-dir" href="<?= e($mu) ?>" target="_blank" rel="noopener"><?= e($x['direccion']) ?><?= $x['comuna'] ? ', ' . e($x['comuna']) : '' ?></a>
              <p><?php foreach ($hFilas as [$fd, $fh]): ?><span><?= e($fd) ?> <?= e($fh) ?></span> <?php endforeach; ?></p></div>
            <a class="suc-ir" href="<?= e($mu) ?>" target="_blank" rel="noopener">Cómo llegar</a>
            <a class="suc-ir suc-ll js-tel" href="<?= e(gj_tel_href($tel)) ?>">Llamar</a>
          </div>
        <?php endforeach; ?>
        </div>
        <?php foreach ($LOC as $n => $x): ?><div class="suc-mapa"<?= $n ? ' hidden' : '' ?>><iframe title="Mapa de <?= e($x['nombre']) ?>, <?= e($x['direccion']) ?>" src="<?= e(gj_maps_embed($x['direccion'], $x['comuna'])) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="locales" id="listaLocales">
        <article class="local reveal"><span class="big">01</span><div><?php if ($fl = gj_foto_url($c, 'local')): ?><img class="local-foto" src="<?= e($fl) ?>" alt="Fachada de <?= e($L['nombre']) ?>" loading="lazy"><?php endif; ?><h3><?= e($L['nombre']) ?></h3>
          <dl><dt>Dirección</dt><dd><a class="addr" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><?= e($L['direccion']) ?><?= $L['comuna'] ? ', ' . e($L['comuna']) : '' ?></a></dd><dt>Horario</dt><dd><?= e($horaLarga) ?></dd><dt>Teléfono</dt><dd><a class="tn js-num" href="<?= e(gj_tel_href($tel)) ?>"><?= e($tel) ?></a></dd></dl><?= gj_extras_html($c, 'tels') ?>
          <a class="maps" href="<?= e($mapsUrl) ?>" target="_blank" rel="noopener"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>Cómo llegar en Google Maps</a>
          <div class="mapa"><iframe title="Mapa de <?= e($L['nombre']) ?>, <?= e($L['direccion']) ?>" src="<?= e(gj_maps_embed($L['direccion'], $L['comuna'])) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div></div></article>
        <article class="local soon reveal"><span class="big">02</span><div><span class="soon-tag">Próximamente</span><h3><?= e($L2['titulo_pronto']) ?></h3>
          <p><?= e($L2['texto_pronto']) ?></p></div></article>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="band zonas" id="reparto">
    <div class="wrap"><div class="zonas-grid">
      <div class="sec-head reveal">
        <span class="eyebrow">Zonas de reparto</span>
        <h2><?= e($c['reparto']['titulo']) ?><?php if (trim($c['reparto']['destacado']) !== ''): ?> <em><?= e($c['reparto']['destacado']) ?></em><?php endif; ?></h2>
        <p><?= e($c['reparto']['texto']) ?></p>
        <div class="zonas-cta">
          <span>¿Estás más lejos?</span>
          <a class="btn btn-dark js-wa" href="#contacto">Consúltanos por WhatsApp</a>
        </div>
        <ul class="zonas-datos">
          <li><b>Reparto en camión</b><span>Cilindros Gasco a tu puerta</span></li>
          <li><b>Lunes a domingo</b><span>Según horario de atención</span></li>
        </ul>
      </div>
      <figure class="zonas-foto reveal"><img class="gx-camion" src="<?= e(gj_foto_url($c, 'camion') ?? 'img/gasco-camion.webp') ?>" alt="Camión de reparto de gas Gasco" width="1100" height="733" loading="lazy"></figure>
    </div></div>
  </section>

  <section class="band" id="seguridad">
    <div class="wrap safety">
      <div class="sec-head reveal">
        <span class="eyebrow">Seguridad</span>
        <h2>Para usar tu gas tranquilo</h2>
        <p>Cuatro cosas que conviene revisar en la casa.</p>
        <div class="emergency">
          <b class="q">¿Siente olor a gas?</b>
          <p>Cierra la llave del cilindro. Si la válvula sigue soltando gas, coloca un paño mojado encima de ella. Abre puertas y ventanas, no prendas luces ni fósforos y llama al Fono Emergencia o a Bomberos.</p>
          <div class="nums"><a class="hot" href="tel:<?= e(gj_wa_digits($c['contacto']['emergencia'])) ?>" aria-label="Llamar al Fono Emergencia <?= e($c['contacto']['emergencia']) ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Fono Emergencia <?= e($c['contacto']['emergencia']) ?></a><a href="tel:132" aria-label="Llamar a Bomberos 132"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Bomberos 132</a></div>
        </div>
      </div>
      <ul class="safety-list reveal">
        <li><span class="n">1</span><details class="mas" open><summary><b>Revisa el sello</b></summary><span>Recibe solo cilindros con el sello de seguridad intacto.</span></details></li>
        <li><span class="n">2</span><details class="mas" open><summary><b>Siempre de pie</b></summary><span>Mantén el cilindro vertical y en un lugar ventilado.</span></details></li>
        <li><span class="n">3</span><details class="mas" open><summary><b>Cuida el regulador</b></summary><span>Cambia la manguera y el regulador si están gastados. Recuerda que los reguladores tienen fecha de vencimiento: revísala y cámbialo a tiempo.</span></details></li>
        <li><span class="n">4</span><details class="mas" open><summary><b>Prueba con agua y jabón</b></summary><span>Si salen burbujas en la conexión, hay una fuga. Nunca uses fuego.</span></details></li>
      </ul>
    </div>
  </section>

</main>

<footer id="contacto">
  <div class="wrap foot">
    <div>
      <div class="f-logo"><span class="mark logo-color" aria-hidden="true"></span><span class="wm">Gas Don Miguel</span></div>
      <p>Tu gas de barrio, con despacho a domicilio.</p>
      <div class="gx-sello"><img class="gx-logo-foot" src="<?= e(gj_foto_url($c, 'gasco_logo') ?? 'img/gasco-logo.webp') ?>" alt="Gasco" width="700" height="212"><span>Vendemos gas Gasco</span></div>
      <?php if ($redes): ?><div class="social" aria-label="Redes sociales">
        <?php if (!empty($redes['facebook'])): ?><a href="<?= e($redes['facebook']) ?>" target="_blank" rel="noopener" aria-label="Facebook de Gas Don Miguel"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path fill="#1877f2" d="M13.5 22v-8h2.7l.4-3.2h-3.1V8.8c0-.9.3-1.6 1.6-1.6h1.7V4.4c-.3 0-1.3-.1-2.4-.1-2.4 0-4.1 1.5-4.1 4.2v2.3H7.6V14h2.7v8z"/></svg></a><?php endif; ?>
        <?php if (!empty($redes['instagram'])): ?><a href="<?= e($redes['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram de Gas Don Miguel"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="igg" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#f9a33a"/><stop offset=".5" stop-color="#e1306c"/><stop offset="1" stop-color="#7a3cf0"/></linearGradient></defs><rect x="2.5" y="2.5" width="19" height="19" rx="5.5" fill="none" stroke="url(#igg)" stroke-width="2.2"/><circle cx="12" cy="12" r="4.3" fill="none" stroke="url(#igg)" stroke-width="2.2"/><circle cx="17.4" cy="6.6" r="1.3" fill="#e1306c"/></svg></a><?php endif; ?>
        <?php if (!empty($redes['tiktok'])): ?><a href="<?= e($redes['tiktok']) ?>" target="_blank" rel="noopener" aria-label="TikTok de Gas Don Miguel"><svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path fill="#25f4ee" transform="translate(-0.8 -0.6)" d="M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a7.6 7.6 0 0 0 4.4 1.4V6.7A4.4 4.4 0 0 1 16.6 2z"/><path fill="#fe2c55" transform="translate(0.8 0.6)" d="M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a7.6 7.6 0 0 0 4.4 1.4V6.7A4.4 4.4 0 0 1 16.6 2z"/><path fill="#111" d="M16.6 2h-3.3v13.3a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .9.1V9.1a6.3 6.3 0 1 0 5.3 6.2V8.6a7.6 7.6 0 0 0 4.4 1.4V6.7A4.4 4.4 0 0 1 16.6 2z"/></svg></a><?php endif; ?>
      </div>
      <?php else: ?><small class="social-note">Pronto en redes sociales</small><?php endif; ?>
    </div>
    <div>
      <h4>Atención al cliente</h4>
      <span>Pedidos de cilindros</span>
      <a class="big js-num" href="<?= e(gj_tel_href($tel)) ?>"><?= e($tel) ?></a><?= gj_extras_html($c, 'tels foot-tels') ?>
      <hr>
      <span>Fono emergencia</span>
      <a class="emg" href="tel:<?= e(gj_wa_digits($c['contacto']['emergencia'])) ?>" aria-label="Llamar al Fono Emergencia"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg><?= e($c['contacto']['emergencia']) ?></a>
      <a class="emg bomb" href="tel:132" aria-label="Llamar a Bomberos 132"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Bomberos 132</a>
    </div>
    <div>
      <h4>Horario de atención</h4>
      <dl class="hours">
        <?php foreach ($hFilas as [$fd, $fh]): ?><dt><?= e($fd) ?></dt><dd><?= e($fh) ?></dd><?php endforeach; ?>
      </dl>
    </div>
    <div>
      <h4>Encuéntranos</h4>
      <a href="#locales"><?= count($LOC) > 1 ? 'Nuestros locales' : 'Nuestro local' ?></a>
      <a href="#descuentos">Precios</a>
<?php if ($desc): ?>      <a href="#como-qr">Descuento QR</a>
<?php endif; ?>      <a href="#reparto">Zonas de reparto</a>
      <a href="#seguridad">Seguridad</a>
      <a href="#contacto">Hacer un pedido</a>
      <a class="staff" href="admin/"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>Área del personal</a>
    </div>
  </div>
  <div class="foot-bottom"><div class="wrap"><span>© <?= date('Y') ?> Gas Don Miguel · Distribución de gas licuado</span><span><a href="privacidad.php">Política de privacidad</a> · Hecho en Chile</span></div></div>
</footer>
<script>
/* En celular los detalles parten cerrados para que cada apartado quepa en la pantalla; en computador van siempre a la vista */
(function(){ const m = matchMedia("(max-width:560px)"), f = () => document.querySelectorAll("details.mas").forEach(d => { d.open = !m.matches; d.querySelector("summary").tabIndex = m.matches ? 0 : -1; });
  f(); m.addEventListener ? m.addEventListener("change", f) : m.addListener(f); })();
</script>

<a class="fab fab-call js-order" <?= $pedirAttr ?> aria-label="Hacer pedido">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>
  <span>Hacer pedido</span>
</a>
<nav class="mbar" aria-label="Pedir gas">
  <a class="mb-tel js-tel" href="<?= e(gj_tel_href($tel)) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>Llamar</a>
  <a class="mb-order js-order" <?= $pedirAttr ?>>Hacer pedido</a>
</nav>
<div class="ir" id="irPedido" aria-hidden="true"><div class="ir-in"><img class="mark" src="img/logo-blanco.svg" width="118" height="72" alt="">
<b>Abriendo tu pedido…</b><small>Elige tus cilindros y sigue tu pedido en línea</small><div class="ir-bar"><i></i></div></div></div>
<div class="toast" id="toast" hidden>Número copiado</div>

<script>
/* ==== CAMBIA AQUÍ EL NÚMERO CUANDO LO TENGAS ==== */
window.GASJR = <?= json_encode($pub, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const TELEFONO = GASJR.telefono;
/* ==== PEGA AQUÍ LOS LINKS CUANDO CREEN LAS CUENTAS ==== */
const INSTAGRAM = "";
const FACEBOOK  = "";
const TIKTOK    = "";

const TIENE_NUMERO = !!GASJR.whatsapp;
function link(sel, url){ document.querySelectorAll(sel).forEach(a => { a.href = url; a.target = "_blank"; a.rel = "noopener"; }); }
if (INSTAGRAM) link(".js-ig", INSTAGRAM);
if (FACEBOOK)  link(".js-fb", FACEBOOK);
if (TIKTOK)    link(".js-tt", TIKTOK);
document.querySelectorAll(".js-num").forEach(e => e.textContent = TELEFONO);
if (TIENE_NUMERO) {
  document.querySelectorAll(".js-tel").forEach(a => a.href = "tel:" + TELEFONO.replace(/\s/g, ""));
  link(".js-wa", "https://wa.me/" + GASJR.whatsapp);
}

/* Cilindro realista: cuerpo con hombros curvos, brillo especular, cordón de soldadura,
   asas, tapa de válvula verde, base con perforaciones y sombra al piso. */
let uid = 0;
function cylinder(H){
  const id = "c" + (uid++);
  const footTop = H - 22, y0 = 26, y1 = y0 + 26, y2 = footTop + 2;
  const weld = y1 + (y2 - y1) * 0.5;
  const logoY = y1 + Math.min(30, (y2 - y1) * 0.22);
  const holes = [22,38,62,78].map(x => `<ellipse cx="${x}" cy="${H-11}" rx="2.6" ry="2" fill="#2b3550"/><ellipse cx="${x}" cy="${H-10.2}" rx="2.6" ry="1" fill="#ffffff" opacity=".35"/>`).join("");
  return `<svg viewBox="0 -4 100 ${H+8}" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
  <defs>
    <linearGradient id="${id}m" x1="0" x2="1">
      <stop offset="0" stop-color="#9aa3b4"/><stop offset=".06" stop-color="#c9cfda"/><stop offset=".16" stop-color="#eef1f6"/>
      <stop offset=".27" stop-color="#ffffff"/><stop offset=".36" stop-color="#f7f8fb"/><stop offset=".6" stop-color="#e9edf3"/>
      <stop offset=".82" stop-color="#cdd3de"/><stop offset=".94" stop-color="#a9b1c1"/><stop offset="1" stop-color="#8e97a9"/>
    </linearGradient>
    <linearGradient id="${id}s" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="#ffffff" stop-opacity=".55"/><stop offset=".12" stop-color="#ffffff" stop-opacity="0"/>
      <stop offset=".85" stop-color="#7a849a" stop-opacity="0"/><stop offset="1" stop-color="#5c6680" stop-opacity=".35"/>
    </linearGradient>
    <linearGradient id="${id}v" x1="0" x2="1">
      <stop offset="0" stop-color="#14612f"/><stop offset=".35" stop-color="#3fbf6c"/><stop offset=".55" stop-color="#7fe3a2"/><stop offset="1" stop-color="#14612f"/>
    </linearGradient>
    <radialGradient id="${id}g" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#26282c" stop-opacity=".35"/><stop offset="1" stop-color="#26282c" stop-opacity="0"/></radialGradient>
    <filter id="${id}b" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="1.6"/></filter>
  </defs>
  <ellipse cx="50" cy="${H+1}" rx="50" ry="5" fill="url(#${id}g)"/>
  <!-- base -->
  <path d="M9 ${footTop} H91 V${H-3} q0 3 -3 3 H12 q-3 0 -3 -3 Z" fill="url(#${id}m)"/>
  <rect x="9" y="${footTop}" width="82" height="3" fill="#8e97a9" opacity=".45"/>
  ${holes}
  <!-- cuerpo -->
  <path d="M4 ${y1} C4 ${y0+6} 24 ${y0} 50 ${y0} C76 ${y0} 96 ${y0+6} 96 ${y1} L96 ${y2-10} C96 ${y2-2} 82 ${y2+2} 50 ${y2+2} C18 ${y2+2} 4 ${y2-2} 4 ${y2-10} Z" fill="url(#${id}m)"/>
  <path d="M4 ${y1} C4 ${y0+6} 24 ${y0} 50 ${y0} C76 ${y0} 96 ${y0+6} 96 ${y1} L96 ${y2-10} C96 ${y2-2} 82 ${y2+2} 50 ${y2+2} C18 ${y2+2} 4 ${y2-2} 4 ${y2-10} Z" fill="url(#${id}s)"/>
  <path d="M4.5 ${weld} Q50 ${weld+6} 95.5 ${weld}" stroke="#b7becb" stroke-width="1.8" fill="none"/>
  <path d="M4.5 ${weld+1.4} Q50 ${weld+7.4} 95.5 ${weld+1.4}" stroke="#ffffff" stroke-width=".9" fill="none" opacity=".9"/>
  <path d="M8 ${y1+2} Q50 ${y1-6} 92 ${y1+2}" stroke="#ffffff" stroke-width="1" fill="none" opacity=".7"/>
  <rect x="19" y="${y1-4}" width="6" height="${y2-y1-8}" rx="3" fill="#ffffff" opacity=".9" filter="url(#${id}b)"/>
  <rect x="80" y="${y1+6}" width="3" height="${y2-y1-24}" rx="1.5" fill="#ffffff" opacity=".35" filter="url(#${id}b)"/>
  <!-- logo impreso -->
  <g opacity=".95">
    <circle cx="30" cy="${logoY}" r="7.6" fill="none" stroke="#01a0e1" stroke-width="2"/>
    <text x="30" y="${logoY+2.6}" text-anchor="middle" font-family="Plus Jakarta Sans,Segoe UI,sans-serif" font-weight="800" font-size="8.2" fill="#01a0e1">DM</text>
    <text x="41.5" y="${logoY+4.4}" font-family="Plus Jakarta Sans,Segoe UI,sans-serif" font-weight="700" font-size="9.5" letter-spacing="-.3" fill="#01a0e1">don miguel</text>
  </g>
  <!-- collar y asas -->
  <path d="M26 30 V22 q0 -2 2 -2 H72 q2 0 2 2 V30 Z" fill="url(#${id}m)"/>
  <rect x="45" y="6" width="10" height="17" rx="1.5" fill="url(#${id}v)"/>
  <rect x="44" y="4" width="12" height="4" rx="1.5" fill="#2ea85a"/>
  <g stroke="#14612f" stroke-width=".6" opacity=".7">${[47,49,51,53].map(x=>`<line x1="${x}" y1="9" x2="${x}" y2="22"/>`).join("")}</g>
  <path d="M28 24 V3.5 q0 -3.5 3.5 -3.5 H38.5 q3.5 0 3.5 3.5 V24 Z" fill="url(#${id}m)"/>
  <path d="M58 24 V3.5 q0 -3.5 3.5 -3.5 H68.5 q3.5 0 3.5 3.5 V24 Z" fill="url(#${id}m)"/>
  <rect x="30.5" y="3" width="2.2" height="18" rx="1.1" fill="#ffffff" opacity=".9"/>
  <rect x="60.5" y="3" width="2.2" height="18" rx="1.1" fill="#ffffff" opacity=".9"/>
</svg>`;
}
const FOTOS = GASJR.fotos;
const KG_POR_ALTO = {166:"5",188:"11",218:"15",336:"45"};
document.querySelectorAll(".js-cyl").forEach(el => {
  const kg = KG_POR_ALTO[el.dataset.h];
  el.innerHTML = `<img src="${FOTOS[kg]}" alt="Cilindro de ${kg} kg" class="foto-cil" decoding="async" fetchpriority="high">`;
});

/* Barra superior con borde al hacer scroll */
const topBar = document.getElementById("top");
addEventListener("scroll", () => topBar.classList.toggle("scrolled", scrollY > 8), {passive:true});

/* Copiar número */
const toast = document.getElementById("toast");
let tt;
function showToast(m){ toast.textContent = m; toast.hidden = false; clearTimeout(tt); tt = setTimeout(() => toast.hidden = true, 1800); }
document.querySelectorAll(".js-copy").forEach(b => b.addEventListener("click", () => {
  const p = navigator.clipboard && navigator.clipboard.writeText(TELEFONO);
  if (p) p.then(() => showToast("Número copiado"), () => showToast("Mantén presionado el número para copiarlo"));
  else showToast("Mantén presionado el número para copiarlo");
}));
/* ===== Horario: abierto / cerrado (hora de Chile) ===== */
function gjEstado(){
  const H = GASJR.horario; if (!H) return null;
  let P;
  try { P = Object.fromEntries(new Intl.DateTimeFormat("en-US", {timeZone:"America/Santiago", year:"numeric", month:"2-digit", day:"2-digit", hour:"2-digit", minute:"2-digit", hourCycle:"h23"}).formatToParts(new Date()).map(p => [p.type, p.value])); } catch(_) { return null; }
  const base = Date.UTC(+P.year, +P.month - 1, +P.day), ahora = (+P.hour % 24) * 60 + (+P.minute);
  const hhmm = m => Math.floor(m / 60) + ":" + String(m % 60).padStart(2, "0");
  const DIAS = ["domingo","lunes","martes","miércoles","jueves","viernes","sábado"];
  // Cerrado por feriado (activado en MrMatriz)
  if (H.cierre) { const fer = /feriad/i.test(H.cierre.motivo); return {abierto:false, texto:(fer ? "Hoy cerrado por feriado" : "Hoy cerrado · " + H.cierre.motivo) + (H.cierre.abre ? " · abrimos " + H.cierre.abre : ""), cuando:H.cierre.abre}; }
  for (let i = 0; i < 8; i++) {
    const d = new Date(base + i * 864e5), ymd = d.toISOString().slice(0, 10), wd = d.getUTCDay();
    const r = (H.feriados || []).includes(ymd) ? H.feriado : H.dias[wd];
    if (!r) continue;
    if (i === 0 && ahora >= r[0] && ahora < r[1]) return {abierto:true, texto:"Abierto ahora · hasta las " + hhmm(r[1])};
    if (i === 0 && ahora < r[0]) return {abierto:false, texto:"Cerrado · abrimos hoy a las " + hhmm(r[0]), cuando:"hoy desde las " + hhmm(r[0])};
    if (i > 0) { const dia = i === 1 ? "mañana" : "el " + DIAS[wd]; return {abierto:false, texto:"Cerrado · abrimos " + dia + " a las " + hhmm(r[0]), cuando:dia + " desde las " + hhmm(r[0])}; }
  }
  return null;
}
(function(){
  const pintar = () => { const e = gjEstado(), el = document.getElementById("estadoHoy"), dot = document.getElementById("estadoDot");
    if (!e || !el) return; el.textContent = e.texto; el.hidden = false; if (dot) dot.classList.toggle("off", !e.abierto); };
  pintar(); setInterval(pintar, 60000);
})();

/* ===== Selector A domicilio / Retiro en local ===== */
(function(){
  const btns = document.querySelectorAll(".seg button"), note = document.getElementById("segNote");
  const NOTAS = GASJR.notas;
  btns.forEach(b => b.addEventListener("click", () => {
    const m = b.dataset.seg;
    btns.forEach(x => { const on = x === b; x.classList.toggle("on", on); x.setAttribute("aria-pressed", on); });
    document.querySelectorAll(".pmodo").forEach(el => { el.hidden = el.dataset.modo !== m; if (!el.hidden) { el.classList.remove("swap"); void el.offsetWidth; el.classList.add("swap"); } });
    document.querySelectorAll(".pbtn").forEach(p => p.dataset.modo = m);
    note.textContent = NOTAS[m];
  }));
})();

/* ===== Transición suave hacia la página de pedidos (QR de MrMatriz) ===== */
(function(){
  const ov = document.getElementById("irPedido"); if (!ov) return;
  const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;
  const links = [...document.querySelectorAll("a.js-order")].filter(a => /^https?:/.test(a.getAttribute("href") || ""));
  if (!links.length) return;
  let pre = false;   // precarga la página de pedidos para que abra más rápido
  const precargar = () => { if (pre) return; pre = true; const l = document.createElement("link"); l.rel = "prefetch"; l.href = links[0].href; document.head.appendChild(l); };
  setTimeout(precargar, 3000);
  links.forEach(a => {
    a.addEventListener("pointerenter", precargar, {once:true});
    a.addEventListener("touchstart", precargar, {once:true, passive:true});
    a.addEventListener("click", e => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button > 0) return; // pestaña nueva: sin animación
      e.preventDefault();
      const r = a.getBoundingClientRect();
      ov.style.setProperty("--x", (r.left + r.width / 2) + "px");
      ov.style.setProperty("--y", (r.top + r.height / 2) + "px");
      ov.classList.add("on"); ov.setAttribute("aria-hidden", "false");
      document.documentElement.style.overflow = "hidden";
      setTimeout(() => { location.href = a.href; }, reduce ? 150 : 720);
    });
  });
  // al volver con «atrás», quitar la pantalla de transición
  addEventListener("pageshow", () => { ov.classList.remove("on"); ov.setAttribute("aria-hidden", "true"); document.documentElement.style.overflow = ""; });
})();

/* ===== Título grande que rota (frases del panel) ===== */
(function(){
  const box = document.querySelector(".h1rot[data-seg]"); if (!box) return;
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return; // queda fija la primera
  const fr = [...box.children], ms = Math.max(3, +box.dataset.seg || 5) * 1000; let i = 0;
  setInterval(() => {
    if (document.hidden) return;
    const a = fr[i]; i = (i + 1) % fr.length; const b = fr[i];
    a.classList.remove("on"); a.classList.add("sale"); a.setAttribute("aria-hidden", "true");
    b.classList.remove("sale"); b.classList.add("on"); b.removeAttribute("aria-hidden");
    setTimeout(() => a.classList.remove("sale"), 650);
  }, ms);
})();

/* ===== Animaciones ===== */
(function(){
  const quieto = matchMedia("(prefers-reduced-motion: reduce)").matches;
  // Barra de progreso de lectura
  const bar = document.createElement("div"); bar.id = "progreso"; bar.setAttribute("aria-hidden", "true"); document.body.appendChild(bar);
  let pend = false;
  addEventListener("scroll", () => { if (pend) return; pend = true; requestAnimationFrame(() => {
    const h = document.documentElement.scrollHeight - innerHeight; bar.style.transform = "scaleX(" + (h > 0 ? scrollY / h : 0) + ")"; pend = false; }); }, {passive:true});
  // Onda al tocar botones
  document.addEventListener("pointerdown", e => {
    const b = null; if (!b) return;
    const r = b.getBoundingClientRect(), s = Math.max(r.width, r.height), o = document.createElement("span");
    o.className = "ripple"; o.style.cssText = `width:${s}px;height:${s}px;left:${e.clientX - r.left - s/2}px;top:${e.clientY - r.top - s/2}px`;
    b.appendChild(o); setTimeout(() => o.remove(), 650);
  });
  // Pastilla que se desliza en el selector de precios
  document.querySelectorAll(".seg").forEach(seg => {
    const ind = document.createElement("span"); ind.className = "seg-ind"; seg.prepend(ind); seg.classList.add("has-ind");
    const mover = () => { const on = seg.querySelector("button.on"); if (!on) return; ind.style.width = on.offsetWidth + "px"; ind.style.transform = `translateX(${on.offsetLeft}px)`; };
    seg.addEventListener("click", () => requestAnimationFrame(mover)); addEventListener("resize", mover); mover();
  });
  if (quieto) return;
  // Cilindros que siguen el mouse
  const stage = document.querySelector(".stage");
  if (stage && matchMedia("(hover: hover)").matches) {
    stage.addEventListener("pointermove", e => { const r = stage.getBoundingClientRect();
      stage.style.setProperty("--mx", ((e.clientX - r.left) / r.width - .5).toFixed(3)); stage.style.setProperty("--my", ((e.clientY - r.top) / r.height - .5).toFixed(3)); });
    stage.addEventListener("pointerleave", () => { stage.style.setProperty("--mx", 0); stage.style.setProperty("--my", 0); });
  }
  // Números que cuentan
  const fmt = n => n.toLocaleString("es-CL");
  function contar(el, pre){
    const t = el.textContent.trim(), m = t.match(/^(\D*)([\d.]+)(\D*)$/); if (!m) return;
    const fin = +m[2].replace(/\./g, ""); if (!fin) return;
    const t0 = performance.now(), dur = 1100;
    const paso = now => { const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      el.textContent = m[1] + fmt(Math.round(fin * e)) + m[3]; if (k < 1) requestAnimationFrame(paso); };
    requestAnimationFrame(paso);
  }
  // Aparición al bajar, en cascada
  document.documentElement.classList.add("js-anim");
  const grupos = [".sec-head", ".prices-head", ".pcard", ".perks .wrap > div", ".local", ".suc", ".zonas-grid", ".safety-list li", ".emergency", ".foot > div", ".deal-note"];
  const items = [];
  grupos.forEach(sel => document.querySelectorAll(sel).forEach(el => {
    if (el.closest(".hero-copy")) return;
    const hermanos = [...el.parentElement.children].filter(x => x.matches(sel));
    el.style.setProperty("--d", (Math.max(0, hermanos.indexOf(el)) * 0.09).toFixed(2) + "s");
    el.classList.add("a-in"); items.push(el);
  }));
  const ver = el => {
    el.classList.add("a-on");
    
  };
  if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { ver(en.target); io.unobserve(en.target); } }), {rootMargin:"0px 0px -8% 0px", threshold:.12});
    items.forEach(el => io.observe(el));
  } else items.forEach(ver);
  setTimeout(() => items.forEach(el => el.classList.add("a-on")), 4000); // red de seguridad
  
})();
</script>
<script src="mapa-rm.js?v=<?= @filemtime(__DIR__ . '/mapa-rm.js') ?: 1 ?>"></script>
<script>MapaRM(document.getElementById("mapaRM"), { inicio: "locales", corte: 90, locales: <?= json_encode(gj_locales_mapa($c), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?> });</script>
<script>
/* Menú: marca la sección que se está viendo */
(function(){
  const l = [...document.querySelectorAll(".menu a")].map(a => [a, document.querySelector(a.getAttribute("href"))]).filter(x => x[1]);
  const m = document.querySelector(".menu"); let t = 0, ult = null;
  const ver = () => { t = 0; let act = null, y = -1e9;
    const fin = innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
    l.forEach(([a, s]) => { const p = s.getBoundingClientRect().top; if ((p < innerHeight * .35 || (fin && p < innerHeight * .8)) && p >= y) { y = p; act = a; } });
    l.forEach(([a]) => { a.classList.toggle("on", a === act); a === act ? a.setAttribute("aria-current", "true") : a.removeAttribute("aria-current"); });
    if (act !== ult) { ult = act; if (m.scrollWidth > m.clientWidth) m.scrollTo({ left: act ? act.offsetLeft - (m.clientWidth - act.offsetWidth) / 2 : 0, behavior: "smooth" }); } };
  addEventListener("scroll", () => { if (!t) t = requestAnimationFrame(ver); }, { passive: true }); ver();
})();
</script>
<script>
/* Celular: barra de abajo y tarjetas de locales deslizables */
(function(){
  const bar = document.querySelector(".mbar"), cta = document.querySelector(".hero-ctas");
  if (bar && cta && window.IntersectionObserver) new IntersectionObserver(e => bar.classList.toggle("fuera", e[e.length - 1].isIntersecting)).observe(cta);
  // el botón flotante no tapa el mapa: aparece cuando la portada ya pasó
  const fab = document.querySelector(".fab-call"), mapa = document.querySelector(".hero");
  if (fab && mapa && window.IntersectionObserver) {
    // tampoco tapa los controles del mapa de Google en las sucursales
    const suc = document.getElementById("suc"), ve = new Map(), poner = () => fab.classList.toggle("fuera", [...ve.values()].some(Boolean));
    new IntersectionObserver(e => { ve.set("p", e[e.length - 1].isIntersecting); poner(); }).observe(mapa);
    if (suc) new IntersectionObserver(e => { ve.set("s", e[e.length - 1].intersectionRatio >= .5); poner(); }, { threshold: [0, .5] }).observe(suc);
  }
  // logo: al terminar cada vuelta (el camión ya salió de la pantalla) toca la siguiente animación de espera
  const lg = document.querySelector(".top .logo"); let q = 1;
  if (lg) lg.addEventListener("animationiteration", e => { if (e.target !== lg || e.animationName !== "conducir") return; lg.classList.remove("q" + q); q = q % 3 + 1; lg.classList.add("q" + q); });
  // sucursales: al tocar una de la lista cambia el mapa
  const bs = [...document.querySelectorAll("#suc [role=tab]")], ps = [...document.querySelectorAll("#suc [role=tabpanel]")], ms = [...document.querySelectorAll("#suc .suc-mapa")];
  const elegir = (k, foco) => { bs.forEach((b, i) => { b.setAttribute("aria-selected", i === k); b.tabIndex = i === k ? 0 : -1; ps[i].hidden = ms[i].hidden = i !== k; }); if (foco) bs[k].focus(); };
  bs.forEach((b, k) => { b.onclick = () => elegir(k); b.onkeydown = e => { const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key]; if (d) { e.preventDefault(); elegir((k + d + bs.length) % bs.length, true); } }; });
})();
</script>
</body>
</html>
