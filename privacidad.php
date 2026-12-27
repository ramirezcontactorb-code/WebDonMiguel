<?php
/** Política de privacidad de Gas Don Miguel. Los datos del negocio salen del panel. */
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
try { $c = gj_config(); } catch (Throwable $ex) { $c = gj_merge(gj_defaults(), []); }
$L = gj_locales($c)[0]; $tel = $c['contacto']['telefono'];
$actualizada = is_file(GASJR_DATA . '/config.php') ? date('d-m-Y', filemtime(__FILE__)) : date('d-m-Y');
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Política de privacidad · Gas Don Miguel</title>
<meta name="description" content="Cómo Gas Don Miguel usa y protege los datos de sus clientes.">
<link rel="icon" href="/favicon.ico?v=8" sizes="48x48">
<link rel="icon" href="/favicon.svg?v=8" type="image/svg+xml">
<link rel="icon" href="/favicon-96.png?v=8" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=6">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<style>
:root{--ink:#26282c;--brand:#0077a8;--muted:#5f6368;--line:#e3e4e6;--soft:#f4f5f6;--bg:#fff;color-scheme:light}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.7 "Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased}
.wrap{max-width:760px;margin:0 auto;padding:40px max(20px,env(safe-area-inset-right,0px)) 72px max(20px,env(safe-area-inset-left,0px))}
.top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:40px}
.brand{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;letter-spacing:-.03em;color:#01a0e1;text-decoration:none}
.brand span{white-space:nowrap;line-height:1.2}
@media (max-width:480px){.brand{font-size:17px;gap:8px}.brand .mark{width:56px;height:34px}.back{font-size:13px;text-align:right;line-height:1.3}}
.back{font-size:14px;font-weight:600;color:var(--brand);text-decoration:none}
h1{font-size:clamp(30px,5vw,42px);line-height:1.1;letter-spacing:-.03em;margin:0 0 8px}
.upd{color:var(--muted);font-size:14px;margin:0 0 32px}
h2{font-size:19px;letter-spacing:-.02em;margin:36px 0 8px}
p,li{color:#44474c}
ul{padding-left:20px}
.box{padding:18px 20px;border-radius:14px;background:var(--soft);margin:16px 0}
a{color:var(--brand)}
a:focus-visible{outline:2px solid var(--brand);outline-offset:2px}
</style>
</head>
<body>
<main class="wrap">
  <div class="top">
    <a class="brand" href="./"><img class="mark" src="img/logo.svg?v=5" width="69" height="42" alt=""><span>Gas Don Miguel</span></a>
    <a class="back" href="./">← Volver a la página</a>
  </div>

  <h1>Política de privacidad</h1>
  <p class="upd">Última actualización: <?= e($actualizada) ?></p>

  <div class="box">En simple: usamos tus datos <b>solo para entregarte tu pedido</b>. No los vendemos ni los compartimos con terceros para publicidad.</div>

  <h2>1. Quiénes somos</h2>
  <p><b><?= e($c['local']['nombre']) ?></b>, distribuidora de gas licuado ubicada en <?= e($L['direccion']) ?><?= $L['comuna'] ? ', ' . e($L['comuna']) : '' ?>. Contacto: <?= e($tel) ?> (teléfono y WhatsApp). Somos responsables de los datos que nos entregas a través de este sitio.</p>

  <h2>2. Qué datos recogemos</h2>
  <p>Los pedidos se hacen en nuestra página de pedidos en línea (la misma del código QR de los cilindros), que es parte de nuestro sistema de reparto. Ahí recogemos:</p>
  <ul>
    <li>Los cilindros que pides, la forma de entrega y el medio de pago.</li>
    <li>Tu comuna, dirección y teléfono, si pides a domicilio (el teléfono es para que el repartidor pueda ubicarte).</li>
    <li>Tu nombre.</li>
  </ul>
  <p><b>Descuento QR:</b> para habilitarlo te pedimos, una sola vez, tu <b>RUT</b> y el <b>número de documento</b> de tu carnet. Los usamos solo para verificar tu identidad y controlar que el descuento se use una vez al mes por persona. No los usamos para publicidad ni los compartimos con terceros. Puedes pedir que los eliminemos cuando quieras; en ese caso el descuento queda desactivado.</p>
  <p>Si nos escribes por WhatsApp, también recibimos tu número de teléfono a través de esa aplicación, que tiene su propia política de privacidad.</p>

  <h2>3. Para qué los usamos</h2>
  <ul>
    <li>Preparar, confirmar y entregar tu pedido, y mostrarte en qué estado va (aceptado, en camino, entregado).</li>
    <li>Contactarte si hay dudas con la dirección o el pedido.</li>
    <li>Habilitar y controlar el descuento QR (uno al mes por persona).</li>
    <li>Llevar estadísticas internas de ventas (por ejemplo, cuántos cilindros se venden por comuna), sin identificar a las personas.</li>
  </ul>
  <p>La base para usarlos es tu consentimiento, que entregas al enviar el pedido, y la necesidad de cumplir con la entrega que nos solicitas.</p>

  <h2>4. Cuánto tiempo los guardamos</h2>
  <p>Guardamos los datos del pedido solo el tiempo necesario para la entrega, la boleta y nuestras obligaciones legales. Puedes pedirnos que los eliminemos cuando quieras.</p>

  <h2>5. Con quién los compartimos</h2>
  <p>Solo con el personal de <?= e($c['local']['nombre']) ?> que gestiona y reparte los pedidos. El sistema de reparto asigna tu pedido a un camión y le muestra al chofer la dirección y el teléfono. El sitio está alojado en Hostinger, que actúa como proveedor de almacenamiento. No compartimos tus datos con otras empresas, salvo que la ley nos obligue.</p>

  <h2>6. Datos guardados en tu teléfono</h2>
  <p>La página de pedidos puede recordar tus datos en tu propio navegador (almacenamiento local) para que tu próximo pedido sea más rápido, y para mostrarte el estado del pedido que hiciste. Lo puedes borrar cuando quieras limpiando los datos del navegador. No usamos cookies de publicidad ni de seguimiento.</p>

  <h2>7. Tus derechos</h2>
  <p>De acuerdo con la Ley N° 19.628 sobre protección de la vida privada y sus modificaciones, puedes pedirnos en cualquier momento:</p>
  <ul>
    <li>Saber qué datos tuyos tenemos.</li>
    <li>Corregirlos si están mal.</li>
    <li>Eliminarlos.</li>
    <li>Oponerte a que los usemos.</li>
  </ul>
  <p>Escríbenos al <?= e($tel) ?> por WhatsApp o pasa por nuestro local. Respondemos en un plazo máximo de 15 días hábiles.</p>

  <h2>8. Seguridad</h2>
  <p>Los datos se guardan en una carpeta privada del servidor, fuera del acceso público, y solo el personal autorizado puede verlos con usuario y contraseña.</p>

  <h2>9. Cambios a esta política</h2>
  <p>Si cambiamos esta política, publicaremos la nueva versión en esta misma página con su fecha de actualización.</p>
</main>
</body>
</html>
