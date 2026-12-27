<?php
/** Panel del personal de Gas Don Miguel. */
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$errorFatal = null;
try { gj_ensure_data(); } catch (Throwable $ex) { $errorFatal = $ex->getMessage(); }
$sinAdmin = !$errorFatal && !gj_hay_admin();
gj_session();

$SECCIONES = [
    'inicio'    => ['Resumen', '<path d="M3 10l9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
    'contacto'  => ['Contacto', '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>'],
    'locales'   => ['Locales y horario', '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>'],
    'fotos'     => ['Fotos', '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="m21 17-5-5-8 7"/>'],
    'reparto'   => ['Reparto', '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>'],
    'pagos'     => ['Medios de pago', '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>'],
    'redes'     => ['Redes sociales', '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>'],
    'frases'    => ['Título de portada', '<path d="M4 6h16M4 12h10M4 18h13"/>'],
    'aviso'     => ['Aviso en la página', '<path d="M3 11l18-7v16L3 13z"/><path d="M7 12v5a2 2 0 0 0 4 0v-3"/>'],
    'seo'       => ['Google (SEO)', '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>'],
    'mrmatriz'  => ['Conexión MrMatriz', '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>'],
    'usuarios'  => ['Usuarios', '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M17 11a3 3 0 1 0 0-6M22 21a6 6 0 0 0-4-5.7"/>'],
    'respaldos' => ['Respaldos', '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>'],
];

function flash(string $msg, string $tipo = 'ok'): void { $_SESSION['flash'] = [$msg, $tipo]; }
function ir(string $s, array $q = []): never { header('Location: ?' . http_build_query(['s' => $s] + $q)); exit; }
function post(string $k, int $max = 300): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function precio_in(string $v): ?int { $d = preg_replace('/\D/', '', $v); return $d === '' ? null : min((int)$d, 9999999); }
function url_ok(string $u): bool { return $u === '' || (bool)preg_match('~^https://[^\s<>"]+$~i', $u); }
function icon(string $p, int $s = 18): string { return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>'; }

/* ---------------- Acceso ---------------- */
$accion = $_POST['accion'] ?? '';
if ($accion === 'login' && !$errorFatal && !$sinAdmin) {
    if (!gj_check_csrf()) { flash('La sesión expiró. Intenta de nuevo.', 'error'); ir('login'); }
    if ($w = gj_blocked()) { flash('Demasiados intentos. Espera ' . ceil($w / 60) . ' minutos.', 'error'); ir('login'); }
    if (gj_login(post('usuario', 40), (string)($_POST['clave'] ?? ''))) ir('inicio');
    flash('Usuario o contraseña incorrectos.', 'error'); ir('login');
}
if (($_GET['s'] ?? '') === 'salir') { $u = gj_user(); if ($u) gj_log($u['usuario'], 'Cerró sesión'); gj_logout(); gj_session(); flash('Sesión cerrada.'); ir('login'); }

$yo = ($errorFatal || $sinAdmin) ? null : gj_user();
$seccion = $_GET['s'] ?? 'inicio';
if (!$yo) $seccion = 'login';
elseif (!isset($SECCIONES[$seccion])) $seccion = 'inicio';

/* ---------------- Guardar cambios ---------------- */
if ($yo && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('El archivo es demasiado pesado para el servidor. Usa una foto de menos de 8 MB.', 'error'); ir($seccion); }
    if (!gj_check_csrf()) { flash('La sesión expiró. Vuelve a intentarlo.', 'error'); ir($seccion); }
    $c = gj_config(); $quien = $yo['usuario']; $err = [];
    try {
        switch ($accion) {
            case 'contacto':
                $tel = post('telefono', 30); $wa = post('whatsapp', 30);
                if (strlen(gj_wa_digits($tel)) < 8) $err[] = 'El teléfono no parece válido.';
                if ($wa !== '' && strlen(gj_wa_digits($wa)) < 8) $err[] = 'El WhatsApp no parece válido.';
                if ($err) break;
                $ex = [];
                foreach ((array)($_POST['ex_num'] ?? []) as $i => $num) {
                    $num = mb_substr(trim((string)$num), 0, 30); if ($num === '') continue;
                    if (strlen(gj_wa_digits($num)) < 7) { $err[] = "El número “{$num}” no parece válido."; continue; }
                    $tipo = ($_POST['ex_tipo'][$i] ?? '') === 'fijo' ? 'fijo' : 'celular';
                    $ex[] = ['etiqueta' => mb_substr(trim((string)($_POST['ex_et'][$i] ?? '')), 0, 30), 'numero' => $num, 'tipo' => $tipo, 'wa' => $tipo === 'celular' && isset($_POST['ex_wa'][$i])];
                }
                if ($err) break;
                $c['contacto'] = ['telefono' => $tel, 'whatsapp' => $wa, 'emergencia' => post('emergencia', 30), 'extras' => $ex];
                gj_save_config($c, $quien, 'Actualizó datos de contacto'); flash('Datos de contacto guardados.'); ir('contacto');
            case 'locales':
                if (post('direccion') === '') { $err[] = 'La dirección del local principal no puede quedar vacía.'; break; }
                @set_time_limit(120);
                $antes = $c; $serv = true; $pos = array_map(fn($x) => is_string($x) ? $x : '', (array)($_POST['pos'] ?? []));
                $c['local'] = gj_posicion(['nombre' => post('nombre', 60) ?: 'Gas Don Miguel', 'direccion' => post('direccion', 120), 'comuna' => post('comuna', 60)], $antes['local'], $pos['l1'] ?? '', $serv);
                $ex = []; $exK = [];
                foreach (array_slice((array)($_POST['lx_dir'] ?? []), 0, 30, true) as $i => $dir) {
                    $t = fn($k, $m) => mb_substr(trim(is_string($_POST[$k][$i] ?? null) ? $_POST[$k][$i] : ''), 0, $m);
                    $n = ['nombre' => $t('lx_nombre', 60), 'direccion' => $t('lx_dir', 120), 'comuna' => $t('lx_com', 60)];
                    if ($n['direccion'] === '') { if ($n['nombre'] !== '') $err[] = 'Falta la dirección de “' . $n['nombre'] . '”.'; continue; }
                    $ex[] = gj_posicion(['nombre' => $n['nombre'] ?: 'Gas Don Miguel'] + $n, $antes['locales_extra'][$i] ?? [], $pos['x' . $i] ?? '', $serv);
                    $exK['x' . $i] = end($ex);
                }
                $c['locales_extra'] = $ex;
                if (!empty($c['_locales_mm'])) {   // puntos movidos a mano de los locales del QR 2
                    $pts = gj_mm_puntos(); $mov = false;
                    foreach (gj_mm_locales($antes) as $x) { $m = array_map('trim', explode(',', $pos[$x['k']] ?? ''));
                        if (count($m) === 2 && gj_en_rm($m[0], $m[1])) { $pts[gj_pos_clave($x['direccion'], $x['comuna'])] = ['lat' => round((float)$m[0], 5), 'lng' => round((float)$m[1], 5), 'mano' => 1, 't' => time()]; $mov = true; } }
                    if ($mov) gj_mm_puntos($pts);
                }
                $c['local2'] = gj_posicion(['activo' => isset($_POST['l2_activo']), 'nombre' => post('l2_nombre', 60), 'direccion' => post('l2_direccion', 120), 'comuna' => post('l2_comuna', 60),
                                'titulo_pronto' => post('l2_titulo', 80), 'texto_pronto' => post('l2_texto', 240)], $antes['local2'], $pos['l2'] ?? '', $serv);
                if ($c['local2']['activo'] && $c['local2']['direccion'] === '') { $err[] = 'Para mostrar el segundo local necesitas escribir su dirección.'; break; }
                // «Cerrado los domingos» por local. Si cambió la dirección, la marca sigue al local
                $dom = (array)($c['cerrado_domingo'] ?? []); $si = array_keys((array)($_POST['dom'] ?? [])); $vis = array_map('strval', (array)($_POST['dom_v'] ?? []));
                foreach (gj_locales($antes) as $x) { if (!in_array($x['k'], $vis, true)) continue;
                    $nv = str_starts_with($x['k'], 'q') ? $x : ($x['k'] === 'l1' ? $c['local'] : ($x['k'] === 'l2' ? $c['local2'] : ($exK[$x['k']] ?? null)));
                    $dom = array_diff($dom, [gj_pos_clave($x['direccion'], $x['comuna'])]);
                    if ($nv && in_array($x['k'], $si, true)) $dom[] = gj_pos_clave($nv['direccion'], $nv['comuna']); }
                $c['cerrado_domingo'] = array_values(array_unique($dom));
                $fer = [];
                foreach (preg_split('/[\r\n,;]+/', (string)($_POST['feriados'] ?? '')) as $l) {
                    $l = trim($l); if ($l === '') continue;
                    $d = DateTime::createFromFormat('!Y-m-d', $l) ?: DateTime::createFromFormat('!d-m-Y', $l) ?: DateTime::createFromFormat('!d/m/Y', $l);
                    if ($d) $fer[] = $d->format('Y-m-d'); else $err[] = "Fecha no válida: $l (usa 18-09-2027).";
                }
                if ($err) break;
                sort($fer);
                $c['horario'] = ['semana_dias' => post('h_sd', 40), 'semana_horas' => post('h_sh', 40), 'domingo_dias' => post('h_dd', 40), 'domingo_horas' => post('h_dh', 40), 'feriados' => array_values(array_unique($fer))];
                gj_save_config($c, $quien, 'Actualizó locales y horario'); $ap = array_column(array_filter(gj_locales($c), fn($x) => $x['aprox'] && empty($x['fuera'])), 'nombre');
                if ($ap) flash('Guardado. No pudimos ubicar bien en el mapa: ' . implode(', ', $ap) . '. Quedó al centro de su comuna. Márcalo a mano en «Mapa de la portada».', 'warn');
                else flash('Locales y horario guardados.');
                ir('locales');
            case 'reparto':
                $com = array_values(array_unique(array_filter(array_map(fn($l) => mb_substr(trim($l), 0, 40), preg_split('/\r?\n|,/', (string)($_POST['comunas'] ?? ''))))));
                $c['reparto'] = ['titulo' => post('titulo', 90), 'destacado' => post('destacado', 60), 'texto' => post('texto', 240), 'resumen' => post('resumen', 90), 'comunas' => array_slice($com, 0, 40)];
                gj_save_config($c, $quien, 'Actualizó zonas de reparto'); flash('Reparto guardado.'); ir('reparto');
            case 'pagos':
                $medios = array_values(array_intersect(['Efectivo', 'Débito', 'Crédito', 'Transferencia'], (array)($_POST['medios'] ?? [])));
                if (!$medios) { $err[] = 'Deja al menos un medio de pago.'; break; }
                $c['pagos'] = ['medios' => $medios, 'transferencia' => ['activo' => isset($_POST['t_activo']), 'banco' => post('t_banco', 60), 'tipo' => post('t_tipo', 40), 'numero' => post('t_numero', 40), 'titular' => post('t_titular', 80), 'rut' => post('t_rut', 20), 'email' => post('t_email', 80)]];
                gj_save_config($c, $quien, 'Actualizó medios de pago'); flash('Medios de pago guardados.'); ir('pagos');
            case 'redes':
                $r = ['facebook' => post('facebook', 200), 'instagram' => post('instagram', 200), 'tiktok' => post('tiktok', 200)];
                foreach ($r as $k => $v) if (!url_ok($v)) $err[] = ucfirst($k) . ': el link debe empezar con https://';
                if ($err) break;
                $c['redes'] = $r; gj_save_config($c, $quien, 'Actualizó redes sociales'); flash('Redes guardadas.'); ir('redes');
            case 'frases':
                $lista = [];
                foreach ((array)($_POST['frase'] ?? []) as $f) { $f = trim(mb_substr(trim((string)$f), 0, 70)); if ($f !== '') $lista[] = $f; }
                $seg = max(3, min(15, (int)($_POST['segundos'] ?? 5)));
                if (isset($_POST['activo']) && !$lista) { $err[] = 'Escribe al menos una frase.'; break; }
                $c['frases'] = ['activo' => isset($_POST['activo']), 'segundos' => $seg, 'lista' => array_slice($lista, 0, 5)];
                gj_save_config($c, $quien, 'Actualizó frases de portada'); flash('Frases guardadas.'); ir('frases');
            case 'aviso':
                $tipo = in_array($_POST['tipo'] ?? '', ['info', 'alerta', 'ok'], true) ? $_POST['tipo'] : 'info';
                $c['aviso'] = ['activo' => isset($_POST['activo']), 'tipo' => $tipo, 'texto' => post('texto', 200)];
                gj_save_config($c, $quien, $c['aviso']['activo'] ? 'Activó aviso: ' . $c['aviso']['texto'] : 'Desactivó aviso'); flash('Aviso guardado.'); ir('aviso');
            case 'seo':
                $c['seo'] = ['titulo' => post('titulo', 70) ?: 'Gas Don Miguel', 'descripcion' => post('descripcion', 170)];
                gj_save_config($c, $quien, 'Actualizó SEO y ajustes'); flash('Ajustes guardados.'); ir('seo');
            case 'mrmatriz':
                $url = post('mm_url', 200);
                if ($url !== '' && (preg_match('~[\s<>"]~', $url) || gj_mm_api(['mrmatriz' => ['url' => $url]]) === '')) { $err[] = 'La dirección de MrMatriz no es válida. Ejemplo: https://midominio.cl'; break; }
                $c['mrmatriz'] = ['activo' => isset($_POST['mm_activo']) && $url !== '', 'url' => $url, 'precios' => true, 'qr' => post('mm_qr', 1) === '1' ? '1' : '2', 'locales' => isset($_POST['mm_locales'])];
                gj_save_config($c, $quien, $c['mrmatriz']['activo'] ? 'Activó la conexión con MrMatriz' : 'Actualizó la conexión con MrMatriz');
                @unlink(GASJR_DATA . '/mrmatriz-info.json');
                if ($url !== '') { $i = gj_mm_info($c, true);
                    if (empty($i['ok'])) flash('Guardado, pero MrMatriz no respondió: ' . $i['error'], 'error');
                    elseif (!$i['on']) flash('Guardado. Ojo: en MrMatriz el «Pedido online» está apagado; actívalo en Configuraciones → Pedido online o rechazará los pedidos.', 'error');
                    elseif (gj_mm_qr($c) === '2' && empty($i['q2'])) flash('Guardado. Ojo: MrMatriz respondió con los datos del QR 1. Activa «Usar el QR 2» en MrMatriz → Configuraciones → Pedido online → QR 2.', 'warn');
                    else { @set_time_limit(120); gj_mm_ubicar(gj_config(true), 20); flash('Conexión guardada y probada. Los botones «Hacer pedido» ya llevan a la página del QR ' . gj_mm_qr($c) . '.'); }
                } else flash('Conexión guardada.');
                ir('mrmatriz');
            case 'foto_subir':
                $slot = (string)($_POST['slot'] ?? '');
                $fl = $_FILES['foto'] ?? null;
                if (!isset(GJ_FOTOS[$slot])) { $err[] = 'Espacio de foto no válido.'; break; }
                if (!$fl || $fl['error'] === UPLOAD_ERR_NO_FILE) { $err[] = 'Elige una foto primero.'; break; }
                if ($fl['error'] === UPLOAD_ERR_INI_SIZE || $fl['error'] === UPLOAD_ERR_FORM_SIZE || $fl['size'] > 8 * 1024 * 1024) { $err[] = 'La foto pesa más de 8 MB. Envíala por WhatsApp a tu computador o redúcela.'; break; }
                if ($fl['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fl['tmp_name'])) { $err[] = 'No se pudo subir la foto. Intenta otra vez.'; break; }
                $nombre = gj_procesar_foto($fl['tmp_name'], $slot);
                $c['fotos'][$slot] = ['archivo' => $nombre, 'v' => time()];
                gj_save_config($c, $quien, 'Subió foto: ' . GJ_FOTOS[$slot]); flash('Foto guardada: ' . GJ_FOTOS[$slot] . '.'); ir('fotos');
            case 'foto_borrar':
                $slot = (string)($_POST['slot'] ?? '');
                if (!isset(GJ_FOTOS[$slot], $c['fotos'][$slot])) break;
                @unlink(GASJR_DATA . '/fotos/' . basename($c['fotos'][$slot]['archivo']));
                unset($c['fotos'][$slot]);
                gj_save_config($c, $quien, 'Quitó foto: ' . GJ_FOTOS[$slot]); flash('Foto quitada. Se vuelve a usar la imagen original.'); ir('fotos');
            case 'usuario_nuevo':
                if (($yo['rol'] ?? '') !== 'admin') { $err[] = 'Solo un administrador puede crear usuarios.'; break; }
                $u = strtolower(post('u', 30)); $cl = (string)($_POST['clave'] ?? '');
                $users = gj_users();
                if (!preg_match('/^[a-z0-9._-]{3,30}$/', $u)) $err[] = 'El usuario debe tener 3 a 30 letras, números, punto o guion.';
                elseif (isset($users[$u])) $err[] = 'Ese usuario ya existe.';
                if (mb_strlen($cl) < 8) $err[] = 'La contraseña debe tener al menos 8 caracteres.';
                if ($err) break;
                $users[$u] = ['nombre' => post('nombre', 60) ?: $u, 'hash' => password_hash($cl, PASSWORD_DEFAULT), 'rol' => ($_POST['rol'] ?? '') === 'admin' ? 'admin' : 'personal', 'creado' => date('Y-m-d H:i')];
                gj_save_users($users); gj_log($quien, "Creó usuario $u"); flash("Usuario $u creado."); ir('usuarios');
            case 'usuario_borrar':
                $u = post('u', 30); $users = gj_users();
                if (($yo['rol'] ?? '') !== 'admin') $err[] = 'Solo un administrador puede eliminar usuarios.';
                elseif ($u === $yo['usuario']) $err[] = 'No puedes eliminar tu propio usuario.';
                elseif (!isset($users[$u])) $err[] = 'Ese usuario no existe.';
                if ($err) break;
                unset($users[$u]); gj_save_users($users); gj_log($quien, "Eliminó usuario $u"); flash("Usuario $u eliminado."); ir('usuarios');
            case 'clave':
                $users = gj_users(); $me = $users[$quien];
                $nueva = (string)($_POST['nueva'] ?? '');
                if (!password_verify((string)($_POST['actual'] ?? ''), $me['hash'])) $err[] = 'La contraseña actual no es correcta.';
                elseif (mb_strlen($nueva) < 8) $err[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
                elseif ($nueva !== ($_POST['repetir'] ?? '')) $err[] = 'Las contraseñas nuevas no coinciden.';
                if ($err) break;
                $users[$quien]['hash'] = password_hash($nueva, PASSWORD_DEFAULT);
                gj_save_users($users); gj_log($quien, 'Cambió su contraseña'); flash('Contraseña cambiada.'); ir('usuarios');
            case 'restaurar':
                $f = basename((string)($_POST['archivo'] ?? ''));
                $path = GASJR_DATA . '/respaldos/' . $f;
                if (!preg_match('/^config-[\d-]+-[a-f0-9]{4}\.php$/', $f) || !is_file($path)) { $err[] = 'Respaldo no encontrado.'; break; }
                $data = gj_read_php($path);
                if (!$data) { $err[] = 'El respaldo está vacío o dañado.'; break; }
                gj_save_config(gj_merge(gj_defaults(), $data), $quien, "Restauró respaldo $f"); flash('Configuración restaurada.'); ir('respaldos');
        }
    } catch (Throwable $ex) { $err[] = 'No se pudo guardar: ' . $ex->getMessage(); }
    if ($err) { flash(implode(' ', $err), 'error'); ir($seccion); }
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$c = $errorFatal ? gj_merge(gj_defaults(), []) : gj_config();
$users = $yo ? gj_users() : [];

function campo(string $label, string $name, $val, string $extra = '', string $ayuda = '', string $type = 'text'): string {
    return '<label class="f"><span>' . e($label) . '</span><input type="' . $type . '" name="' . e($name) . '" id="f-' . e(str_replace(['[', ']'], '-', $name)) . '" value="' . e($val ?? '') . '" ' . $extra . '>' . ($ayuda ? '<small>' . e($ayuda) . '</small>' : '') . '</label>';
}
$fmtN = fn($v) => $v === null ? '' : number_format((int)$v, 0, ',', '.');
$MARK = '<img class="mk" src="../img/logo.svg?v=5" width="72" height="44" alt=""><img class="mk-b" src="../img/logo-blanco.svg" width="72" height="44" alt="">';
?><!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>Panel Gas Don Miguel<?= $yo ? ' · ' . e($SECCIONES[$seccion][0] ?? '') : '' ?></title>
<link rel="icon" href="/favicon.ico?v=8" sizes="48x48">
<link rel="icon" href="/favicon.svg?v=8" type="image/svg+xml">
<link rel="icon" href="/favicon-96.png?v=8" type="image/png" sizes="96x96">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=6">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="panel.css?v=<?= @filemtime(__DIR__ . '/panel.css') ?: 1 ?>">
</head>
<body class="<?= $yo ? 'app' : 'auth' ?>">
<?php if ($errorFatal): ?>
<main class="login"><div class="card"><div class="brand"><?= $MARK ?><b>Gas Don Miguel</b></div>
  <h1>Falta la carpeta de datos</h1>
  <p class="msg error"><?= e($errorFatal) ?></p>
  <p class="muted">En el Administrador de archivos de Hostinger crea la carpeta <code>gasjr-data</code> al mismo nivel que <code>public_html</code> (no adentro) y dale permisos de escritura (755). Luego recarga esta página.</p>
  <p class="muted">Ruta esperada: <code><?= e(GASJR_DATA) ?></code></p>
</div></main>
<?php elseif ($sinAdmin): ?>
<main class="login"><div class="card"><div class="brand"><?= $MARK ?><b>Gas Don Miguel</b></div>
  <h1>Falta crear el administrador</h1>
  <p class="muted">El panel está instalado, pero todavía no hay ningún usuario.</p>
  <ol class="muted steps">
    <li>Sube el archivo <code>instalar.php</code> a la carpeta <code>public_html</code> con el Administrador de archivos de Hostinger.</li>
    <li>Abre <code>tudominio.cl/instalar.php</code> y crea tu usuario y contraseña.</li>
    <li>El instalador se borra solo al terminar.</li>
  </ol>
  <a class="back" href="../">← Volver a la página</a>
</div></main>
<?php elseif (!$yo): ?>
<main class="login">
  <form class="card" method="post" action="?s=login" autocomplete="on">
    <div class="brand"><?= $MARK ?><b>Gas Don Miguel</b></div>
    <h1>Área del personal</h1>
    <p class="muted">Ingresa para editar horarios, fotos, links y textos de la página.</p>
    <?php if ($flash): ?><p class="msg <?= e($flash[1]) ?>"><?= e($flash[0]) ?></p><?php endif; ?>
    <?= gj_csrf_field() ?><input type="hidden" name="accion" value="login">
    <label class="f"><span>Usuario</span><input name="usuario" id="usuario" autocomplete="username" required autofocus></label>
    <label class="f"><span>Contraseña</span><input name="clave" id="clave" type="password" autocomplete="current-password" required></label>
    <button class="btn wide" type="submit">Iniciar sesión</button>
    <a class="back" href="../">← Volver a la página</a>
  </form>
</main>
<?php else: ?>
<aside class="side" id="side">
  <div class="brand"><?= $MARK ?><b>Gas Don Miguel</b><span class="pill">Panel</span></div>
  <nav>
    <?php foreach ($SECCIONES as $k => [$t, $ic]): $nuevos = 0; ?>
      <a href="?s=<?= $k ?>" class="<?= $k === $seccion ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e($t) ?></span><?php if ($nuevos): ?><em><?= $nuevos ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="ver"><?= e(trim((string)strtok((string)@file_get_contents(__DIR__ . '/../VERSION.txt'), "\n"))) ?></div>
  <div class="me"><div><b><?= e($yo['nombre']) ?></b><small><?= e($yo['usuario']) ?> · <?= $yo['rol'] === 'admin' ? 'Administrador' : 'Personal' ?></small></div><a href="?s=salir" title="Cerrar sesión" aria-label="Cerrar sesión"><?= icon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') ?></a></div>
</aside>
<main class="main">
  <header class="topbar">
    <button class="menu" type="button" aria-controls="side" aria-expanded="false" onclick="const o=document.body.classList.toggle('open');this.setAttribute('aria-expanded',o)"><?= icon('<path d="M3 6h18M3 12h18M3 18h18"/>', 22) ?></button>
    <h1><?= e($SECCIONES[$seccion][0]) ?></h1>
    <a class="btn ghost" href="../" target="_blank" rel="noopener"><?= icon('<path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5"/>', 16) ?>Ver página</a>
  </header>
  <?php if ($flash): ?><p class="msg <?= e($flash[1]) ?>" role="status"><?= e($flash[0]) ?></p><?php endif; ?>

<?php switch ($seccion): case 'inicio': $pu = gj_pedir_url($c); $mmBase = $pu !== '' ? preg_replace('~/pedir/\?.*$~', '/', $pu) : ''; ?>
  <div class="grid2">
    <section class="card">
      <div class="card-h"><h2>Pedidos</h2><span class="pill <?= $pu ? 'on' : 'off' ?>"><?= $pu ? 'En MrMatriz' : 'Sin conectar' ?></span></div>
      <?php if ($pu): ?>
      <p>Los botones «Hacer pedido» de la página llevan a la página del QR de MrMatriz. Ahí el cliente pide y sigue su pedido (aceptado, en camino, entregado).</p>
      <p class="muted">Los pedidos se ven, aceptan y asignan en MrMatriz.</p>
      <div class="actions" style="justify-content:flex-start;flex-wrap:wrap"><a class="btn" href="<?= e($mmBase) ?>" target="_blank" rel="noopener">Abrir MrMatriz</a><a class="btn ghost" href="<?= e($pu) ?>" target="_blank" rel="noopener">Ver página de pedidos</a></div>
      <?php else: ?>
      <p class="mm err">Falta conectar MrMatriz. Mientras tanto, los botones «Hacer pedido» llaman por teléfono.</p>
      <div class="actions" style="justify-content:flex-start"><a class="btn" href="?s=mrmatriz">Conectar MrMatriz</a></div>
      <?php endif; ?>
    </section>
    <section class="card">
      <div class="card-h"><h2>Precios actuales</h2><a href="?s=mrmatriz">Se cambian en MrMatriz →</a></div>
      <table class="t"><thead><tr><th>Cilindro</th><th>Domicilio</th><th>Local</th></tr></thead><tbody>
      <?php $celda = function ($i) { if ($i['final'] === null) return '<span class="muted">Consultar</span>'; $h = '<b>' . e(gj_clp($i['final'])) . '</b>'; if ($i['qr'] !== null) $h .= ' <span class="pill on">QR</span>'; if ($i['qr'] !== null && $i['normal'] !== null) $h .= '<br><small class="muted">Normal ' . e(gj_clp($i['normal'])) . '</small>'; return $h; };
      foreach (GJ_KG as $kg): ?><tr><td><b><?= $kg ?> kg</b><?= $kg === $c['precios']['mas_pedido'] ? ' <span class="pill">Más pedido</span>' : '' ?></td><td><?= $celda(gj_precio_info($c, $kg, 'domicilio')) ?></td><td><?= $celda(gj_precio_info($c, $kg, 'local')) ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </section>
    <section class="card">
      <div class="card-h"><h2>Accesos rápidos</h2></div>
      <div class="quick">
        <a href="?s=aviso"><?= icon($SECCIONES['aviso'][1]) ?><span><b>Publicar un aviso</b><small><?= $c['aviso']['activo'] ? 'Activo: ' . e(mb_strimwidth($c['aviso']['texto'], 0, 40, '…')) : 'Ej: “Cerrado por feriado”' ?></small></span></a>
        <a href="?s=locales"><?= icon($SECCIONES['locales'][1]) ?><span><b>Horario</b><small><?= ($ci = gj_cierre($c)) ? 'Cerrado hoy (' . e($ci['motivo']) . ', desde MrMatriz)' : e(implode(' · ', array_map(fn($f) => $f[1], gj_horario_filas($c)))) ?></small></span></a>
        <a href="?s=contacto"><?= icon($SECCIONES['contacto'][1]) ?><span><b>Teléfono</b><small><?= e($c['contacto']['telefono']) ?></small></span></a>
        <a href="?s=redes"><?= icon($SECCIONES['redes'][1]) ?><span><b>Redes sociales</b><small><?= count(array_filter($c['redes'])) ?> de 3 configuradas</small></span></a>
      </div>
    </section>
    <section class="card">
      <div class="card-h"><h2>Actividad reciente</h2></div>
      <?php $log = gj_read_log(8); if (!$log): ?><p class="empty">Sin actividad todavía.</p><?php else: ?>
      <ul class="log"><?php foreach ($log as $l): ?><li><b><?= e($l['u']) ?></b> <?= e($l['a']) ?><small><?= e(date('d/m H:i', strtotime($l['t']))) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
<?php break; case 'contacto': ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="contacto">
    <div class="card-h"><h2>Teléfonos</h2></div>
    <div class="cols">
      <?= campo('Teléfono de pedidos', 'telefono', $c['contacto']['telefono'], 'required maxlength="30" inputmode="tel"', 'Se muestra en toda la página y en el botón Llamar.') ?>
      <?= campo('WhatsApp', 'whatsapp', $c['contacto']['whatsapp'], 'maxlength="30" inputmode="tel"', 'Si lo dejas vacío se usa el teléfono de pedidos. Con código de país: +56 9 ...') ?>
      <?= campo('Fono de emergencia', 'emergencia', $c['contacto']['emergencia'], 'maxlength="30"', 'Aparece en Seguridad y en el pie de página.') ?>
    </div>
    <div class="card-h" style="margin-top:12px"><h2>Otros números</h2></div>
    <p class="muted small">Celulares o teléfonos fijos adicionales. Aparecen en la tarjeta del local y en el pie de página, y al tocarlos se abre la llamada. Deja la fila vacía para no usarla.</p>
    <div class="extras">
      <div class="ex-h"><span>Nombre</span><span>Número</span><span>Tipo</span><span>WhatsApp</span></div>
      <?php $exs = array_values($c['contacto']['extras'] ?? []); for ($i = 0; $i < max(6, count($exs) + 2); $i++): $x = $exs[$i] ?? ['etiqueta' => '', 'numero' => '', 'tipo' => 'celular', 'wa' => false]; ?>
      <div class="ex-r">
        <input name="ex_et[<?= $i ?>]" id="ex_et-<?= $i ?>" value="<?= e($x['etiqueta']) ?>" maxlength="30" placeholder="Ej: Local, Reparto, Oficina" aria-label="Nombre del número <?= $i + 1 ?>">
        <input name="ex_num[<?= $i ?>]" id="ex_num-<?= $i ?>" value="<?= e($x['numero']) ?>" maxlength="30" inputmode="tel" placeholder="+56 9 1234 5678 o 2 2345 6789" aria-label="Número <?= $i + 1 ?>">
        <select name="ex_tipo[<?= $i ?>]" id="ex_tipo-<?= $i ?>" aria-label="Tipo del número <?= $i + 1 ?>"><option value="celular" <?= ($x['tipo'] ?? '') !== 'fijo' ? 'selected' : '' ?>>Celular</option><option value="fijo" <?= ($x['tipo'] ?? '') === 'fijo' ? 'selected' : '' ?>>Fijo</option></select>
        <label class="check sm"><input type="checkbox" name="ex_wa[<?= $i ?>]" id="ex_wa-<?= $i ?>" <?= !empty($x['wa']) ? 'checked' : '' ?>><span>Sí</span></label>
      </div>
      <?php endfor; ?>
    </div>
    <div class="actions"><button class="btn" type="submit">Guardar contacto</button></div>
  </form>
<?php break; case 'locales': $L = $c['local']; $L2 = $c['local2']; $H = $c['horario']; ?>
  <form class="stack" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="locales">
    <?php if (!empty($c['_locales_mm'])): ?><p class="mm-aviso"><b>La página muestra los <?= count($c['_locales_mm']) ?> locales del QR 2 de MrMatriz.</b> Se agregan, cambian o quitan en MrMatriz → Pedido online → QR 2. Los que están escritos aquí abajo quedan de respaldo. Para usar los de aquí, apaga «Mostrar los locales del QR 2» en <a href="?s=mrmatriz">Conexión MrMatriz</a>.</p><?php endif; ?>
    <section class="card"><div class="card-h"><h2>Local principal</h2><a href="<?= e(gj_maps_url($L['direccion'], $L['comuna'])) ?>" target="_blank" rel="noopener">Ver en Google Maps →</a></div>
      <div class="cols">
        <?= campo('Nombre', 'nombre', $L['nombre'], 'maxlength="60"') ?>
        <?= campo('Dirección', 'direccion', $L['direccion'], 'required maxlength="120"', 'Calle y número. Se usa para el mapa y el botón “Cómo llegar”.') ?>
        <?= campo('Comuna', 'comuna', $L['comuna'], 'maxlength="60" list="comunasRM"', 'Ayuda a ubicar el lugar exacto en los mapas.') ?>
      </div>
    </section>
    <section class="card"><div class="card-h"><h2>Mapa de la portada</h2></div>
      <p class="muted small">Cada local que guardes aquí aparece solo en el mapa de la Región Metropolitana. Al guardar se busca la dirección en OpenStreetMap. Si un punto no quedó bien, elige el local, acércate y toca el lugar correcto en el mapa. Después guarda.</p>
      <?php $LM = array_values(array_filter(gj_locales($c), fn($x) => empty($x['fuera']))); ?>
      <div class="mp-l" role="radiogroup" aria-label="Local que quieres mover"><?php foreach ($LM as $i => $x): ?><label><input type="radio" name="mp_sel" value="<?= $i ?>" <?= $i ? '' : 'checked' ?>><span><b><?= $i + 1 ?></b><?= e($x['nombre']) ?><small><?= e($x['direccion']) ?></small><?php if ($x['aprox']): ?><em>Ubicación aproximada</em><?php endif; ?></span></label><input type="hidden" name="pos[<?= e($x['k']) ?>]" id="pos-<?= $i ?>" value=""><?php endforeach; ?></div>
      <div class="mapa-rm" id="mapaPanel"></div>
      <p class="mp-ok" id="mpOk" role="status" hidden>Punto movido. Falta guardar los cambios.</p>
    </section>
    <?php $gen = gj_horario_filas($c); $genD = end($gen); ?>
    <section class="card" id="domingos"><div class="card-h"><h2>Domingos por local</h2></div>
      <p class="muted small">Todos los locales usan el horario general: <b><?= e(implode(' · ', array_map(fn($f) => implode(' ', $f), $gen))) ?></b>. Activa el botón solo en los locales que no abren el domingo.</p>
      <?php if (mb_strtolower(trim($genD[1])) === 'cerrado'): ?><p class="mm-aviso">El horario general ya dice que el domingo está cerrado, así que todos aparecen cerrados ese día.</p><?php endif; ?>
      <ul class="dom-l"><?php foreach (gj_locales($c) as $i => $x): ?><li><span><b><?= $i + 1 ?></b> <?= e($x['comuna'] ?: $x['nombre']) ?><small><?= e($x['direccion']) ?></small></span><input type="hidden" name="dom_v[]" value="<?= e($x['k']) ?>"><label class="switch"><input type="checkbox" name="dom[<?= e($x['k']) ?>]" value="1" aria-label="Cerrado los domingos: <?= e($x['nombre'] . ', ' . $x['direccion']) ?>" <?= gj_cierra_domingo($c, $x) ? 'checked' : '' ?>><span></span><b>Cerrado los domingos</b></label></li><?php endforeach; ?></ul>
    </section>
    <section class="card"><div class="card-h"><h2>Horario de atención</h2></div>
      <?php if (!empty($c['horario_mm'])): ?><p class="mm-aviso"><b>El horario de la página viene de MrMatriz:</b> <?= e(implode(' · ', array_map(fn($f) => implode(' ', $f), gj_horario_filas($c)))) ?>. Se cambia en MrMatriz → Pedido online, igual que el «Cerrado por feriado». Lo de abajo se usa solo si MrMatriz no responde.</p><?php endif; ?>
      <div class="cols">
        <?= campo('Días (semana)', 'h_sd', $H['semana_dias'], 'maxlength="40"') ?><?= campo('Horas', 'h_sh', $H['semana_horas'], 'maxlength="40"', 'Ej: 9:00 a 19:30') ?>
        <?= campo('Días (fin de semana)', 'h_dd', $H['domingo_dias'], 'maxlength="40"') ?><?= campo('Horas', 'h_dh', $H['domingo_horas'], 'maxlength="40"', 'Ej: 10:00 a 15:00 o Cerrado') ?>
      </div>
      <p class="muted small">Escribe las horas como <b>9:00 a 19:30</b>. Así la página muestra sola “Abierto ahora” o “Cerrado · abrimos mañana a las 9:00”, y el asistente avisa si piden fuera de horario. El primer horario es de lunes a sábado; el segundo, de domingos y feriados.</p>
      <label class="f"><span>Feriados (usan el horario de domingo)</span><textarea name="feriados" id="feriados" rows="4" placeholder="18-09-2027&#10;19-09-2027"><?= e(implode("\n", array_map(fn($d) => date('d-m-Y', strtotime($d)), $H['feriados'] ?? []))) ?></textarea><small>Una fecha por línea, por ejemplo 25-12-2026.</small></label>
    </section>
    <section class="card"><div class="card-h"><h2>Segundo local</h2></div>
      <label class="switch"><input type="checkbox" name="l2_activo" id="l2_activo" <?= $L2['activo'] ? 'checked' : '' ?>><span></span><b>Mostrar el segundo local con su dirección</b></label>
      <p class="muted small">Si está apagado, la página muestra la tarjeta “Próximamente” con los textos de abajo.</p>
      <div class="cols">
        <?= campo('Nombre', 'l2_nombre', $L2['nombre'], 'maxlength="60"') ?><?= campo('Dirección', 'l2_direccion', $L2['direccion'], 'maxlength="120"') ?><?= campo('Comuna', 'l2_comuna', $L2['comuna'], 'maxlength="60" list="comunasRM"') ?>
        <?= campo('Título “Próximamente”', 'l2_titulo', $L2['titulo_pronto'], 'maxlength="80"') ?><?= campo('Texto “Próximamente”', 'l2_texto', $L2['texto_pronto'], 'maxlength="240"') ?>
      </div>
    </section>
    <section class="card"><div class="card-h"><h2>Más locales</h2></div>
      <p class="muted small">Agrega aquí del tercer local en adelante, los que quieras. Las filas vacías no se muestran. Para quitar uno, borra su nombre y su dirección y guarda.</p>
      <?php $fila = fn($i, $x) => '<div class="cols lx">' . campo('Nombre', "lx_nombre[$i]", $x['nombre'] ?? '', 'maxlength="60"') . campo('Dirección', "lx_dir[$i]", $x['direccion'] ?? '', 'maxlength="120" placeholder="Calle y número"') . campo('Comuna', "lx_com[$i]", $x['comuna'] ?? '', 'maxlength="60" list="comunasRM"') . '</div>'; $LX = array_values($c['locales_extra'] ?? []); $LN = max(4, count($LX) + 1); /* con el principal y el segundo: 6 listos para llenar */ ?>
      <div id="lxs"><?php for ($i = 0; $i < $LN; $i++) echo $fila($i, $LX[$i] ?? []); ?></div>
      <template id="lxT"><?= $fila('__N__', []) ?></template>
      <button class="btn ghost" type="button" id="lxMas" data-n="<?= $LN ?>">+ Agregar otro local</button>
      <datalist id="comunasRM"><?php foreach (gj_comunas_rm() as $k => $_): ?><option value="<?= e($k) ?>"><?php endforeach; ?></datalist>
    </section>
    <div class="actions"><button class="btn" type="submit">Guardar locales y horario</button></div>
    <script src="../mapa-rm.js?v=<?= @filemtime(__DIR__ . '/../mapa-rm.js') ?: 1 ?>"></script>
    <script>
    (() => {
      const datos = <?= json_encode(gj_locales_mapa($c), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      const sel = () => +(document.querySelector('[name=mp_sel]:checked') || { value: -1 }).value;
      const m = MapaRM(document.getElementById('mapaPanel'), { locales: datos, editar: { sel,
        elegir: i => { const r = document.querySelector('[name=mp_sel][value="' + i + '"]'); if (r) { r.checked = true; m.pintar(); } },
        mover: (i, lat, lng) => { document.getElementById('pos-' + i).value = lat.toFixed(5) + ',' + lng.toFixed(5); document.getElementById('mpOk').hidden = false; } } });
      document.querySelectorAll('[name=mp_sel]').forEach(r => r.addEventListener('change', () => { m.pintar(); m.centrar(sel()); }));
      document.getElementById('lxMas').onclick = e => { const b = e.currentTarget, h = document.getElementById('lxT').innerHTML.replaceAll('__N__', b.dataset.n++); const d = document.getElementById('lxs'); d.insertAdjacentHTML('beforeend', h); d.lastElementChild.querySelector('input').focus(); };
    })();
    </script>
  </form>
<?php break; case 'reparto': $R = $c['reparto']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="reparto">
    <div class="card-h"><h2>Zona de reparto</h2></div>
    <div class="cols">
      <?= campo('Título', 'titulo', $R['titulo'], 'maxlength="90"') ?><?= campo('Parte destacada en azul (opcional)', 'destacado', $R['destacado'], 'maxlength="60"') ?>
      <?= campo('Texto', 'texto', $R['texto'], 'maxlength="240"') ?><?= campo('Resumen corto', 'resumen', $R['resumen'], 'maxlength="90"', 'Se usa en la franja de la portada y en la nota de precios.') ?>
    </div>
    <label class="f"><span>Comunas que aparecen en el asistente</span><textarea name="comunas" id="comunas" rows="8"><?= e(implode("\n", $R['comunas'])) ?></textarea><small>Una por línea. El cliente elige su comuna de esta lista al pedir a domicilio (siempre puede elegir “Otra comuna”).</small></label>
    <div class="actions"><button class="btn" type="submit">Guardar reparto</button></div>
  </form>
<?php break; case 'pagos': $P = $c['pagos']; $T = $P['transferencia']; ?>
  <form class="stack" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="pagos">
    <section class="card"><div class="card-h"><h2>Medios de pago aceptados</h2></div>
      <div class="checks"><?php foreach (['Efectivo', 'Débito', 'Crédito', 'Transferencia'] as $m): ?><label class="check"><input type="checkbox" name="medios[]" id="m-<?= e($m) ?>" value="<?= e($m) ?>" <?= in_array($m, $P['medios'], true) ? 'checked' : '' ?>><span><?= e($m) ?></span></label><?php endforeach; ?></div>
      <p class="muted small">Son las opciones que ve el cliente en el asistente.</p>
    </section>
    <section class="card"><div class="card-h"><h2>Datos de transferencia</h2></div>
      <label class="switch"><input type="checkbox" name="t_activo" id="t_activo" <?= $T['activo'] ? 'checked' : '' ?>><span></span><b>Mostrar estos datos cuando el cliente elige “Transferencia”</b></label>
      <div class="cols">
        <?= campo('Banco', 't_banco', $T['banco'], 'maxlength="60"') ?><?= campo('Tipo de cuenta', 't_tipo', $T['tipo'], 'maxlength="40"', 'Ej: Cuenta Vista, Cuenta Corriente') ?>
        <?= campo('Número de cuenta', 't_numero', $T['numero'], 'maxlength="40"') ?><?= campo('Titular', 't_titular', $T['titular'], 'maxlength="80"') ?>
        <?= campo('RUT', 't_rut', $T['rut'], 'maxlength="20"') ?><?= campo('Correo para el comprobante', 't_email', $T['email'], 'maxlength="80"', '', 'email') ?>
      </div>
    </section>
    <div class="actions"><button class="btn" type="submit">Guardar medios de pago</button></div>
  </form>
<?php break; case 'redes': $Rd = $c['redes']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="redes">
    <div class="card-h"><h2>Redes sociales</h2></div>
    <p class="muted">Pega el link completo de cada cuenta. Solo aparecen en el pie de página las que tengan link; si no hay ninguna, se muestra “Pronto en redes sociales”.</p>
    <div class="cols">
      <?= campo('Facebook', 'facebook', $Rd['facebook'], 'maxlength="200" placeholder="https://facebook.com/donmiguel"', '', 'url') ?>
      <?= campo('Instagram', 'instagram', $Rd['instagram'], 'maxlength="200" placeholder="https://instagram.com/donmiguel"', '', 'url') ?>
      <?= campo('TikTok', 'tiktok', $Rd['tiktok'], 'maxlength="200" placeholder="https://tiktok.com/@donmiguel"', '', 'url') ?>
    </div>
    <div class="actions"><button class="btn" type="submit">Guardar redes</button></div>
  </form>
<?php break; case 'frases': $F = $c['frases']; $FL = array_pad(array_slice($F['lista'], 0, 5), 5, ''); ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="frases">
    <div class="card-h"><h2>Título grande de la portada</h2><span class="pill <?= $F['activo'] ? 'on' : 'off' ?>"><?= $F['activo'] ? 'Visibles' : 'Ocultas' ?></span></div>
    <p class="muted">Son las letras grandes del inicio de la página. Van cambiando solas con un efecto suave; si dejas una sola, queda fija. Lo que escribas <b>*entre asteriscos*</b> sale en azul con la raya amarilla. Si las apagas, vuelve «¿Se te acabó el gas? Te lo llevamos.».</p>
    <label class="switch"><input type="checkbox" name="activo" id="activo" <?= $F['activo'] ? 'checked' : '' ?>><span></span><b>Usar estas frases en el título</b></label>
    <?php foreach ($FL as $i => $f): ?><?= campo('Frase ' . ($i + 1), 'frase[' . $i . ']', $f, 'maxlength="70"' . ($i === 0 ? ' placeholder="Ej: La marca cambió. *Nosotros no.*"' : ' placeholder="(opcional)"')) ?><?php endforeach; ?>
    <?= campo('Segundos que se ve cada frase', 'segundos', (string)$F['segundos'], 'min="3" max="15" inputmode="numeric"', 'Entre 3 y 15. Recomendado: 5.', 'number') ?>
    <div class="actions"><button class="btn" type="submit">Guardar frases</button></div>
  </form>
<?php break; case 'aviso': $A = $c['aviso']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="aviso">
    <div class="card-h"><h2>Aviso en la parte superior de la página</h2></div>
    <p class="muted">Útil para feriados, cortes de stock o promociones del día.</p>
    <label class="switch"><input type="checkbox" name="activo" id="activo" <?= $A['activo'] ? 'checked' : '' ?>><span></span><b>Mostrar aviso</b></label>
    <?= campo('Texto del aviso', 'texto', $A['texto'], 'maxlength="200" placeholder="Ej: Este 18 de septiembre atendemos de 10:00 a 14:00"') ?>
    <div class="checks"><?php foreach (['info' => 'Azul (información)', 'ok' => 'Verde (promoción)', 'alerta' => 'Rojo (importante)'] as $k => $t): ?><label class="check"><input type="radio" name="tipo" id="tipo-<?= $k ?>" value="<?= $k ?>" <?= $A['tipo'] === $k ? 'checked' : '' ?>><span><?= e($t) ?></span></label><?php endforeach; ?></div>
    <div class="preview aviso-<?= e($A['tipo']) ?>" id="avPrev"><?= e($A['texto'] ?: 'Así se verá el aviso') ?></div>
    <div class="actions"><button class="btn" type="submit">Guardar aviso</button></div>
  </form>
<?php break; case 'seo': $S = $c['seo']; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="seo">
    <div class="card-h"><h2>Cómo aparece en Google</h2></div>
    <?= campo('Título', 'titulo', $S['titulo'], 'maxlength="70"', 'Máximo 60–70 caracteres.') ?>
    <label class="f"><span>Descripción</span><textarea name="descripcion" id="descripcion" rows="3" maxlength="170"><?= e($S['descripcion']) ?></textarea><small>Máximo 160 caracteres. Es el texto bajo el título en Google y al compartir el link.</small></label>
    <div class="gprev"><small>Vista previa</small><b><?= e($S['titulo']) ?></b><span><?= e($S['descripcion']) ?></span></div>
    <div class="actions"><button class="btn" type="submit">Guardar</button></div>
  </form>
<?php break; case 'mrmatriz': $M = $c['mrmatriz'] + ['activo' => false, 'url' => '', 'precios' => true, 'locales' => true]; $info = $M['url'] !== '' ? gj_mm_info($c, true) : null; ?>
  <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="mrmatriz">
    <div class="card-h"><h2>Conexión con MrMatriz</h2><span class="pill <?= gj_mm_activo($c) ? 'on' : 'off' ?>"><?= gj_mm_activo($c) ? 'Conectado' : 'Apagado' ?></span></div>
    <p class="muted">Los botones «Hacer pedido» de la página llevan a la página del QR de MrMatriz («Pide tu gas»). Ahí el cliente pide a domicilio o retiro en local y ve el estado de su pedido. Los pedidos llegan a MrMatriz como «Link directo».</p>
    <?= campo('Dirección de MrMatriz', 'mm_url', $M['url'], 'maxlength="200" placeholder="https://tu-mrmatriz.cl" inputmode="url"', 'La misma dirección con que entras a MrMatriz. Sirve también el link de la página «Pide tu gas» (…/pedir/).') ?>
    <label class="switch"><input type="checkbox" name="mm_activo" id="mm_activo" <?= !empty($M['activo']) ? 'checked' : '' ?>><span></span><b>Conectar con MrMatriz</b></label>
    <label class="f"><span>QR que usa la página</span><select name="mm_qr" id="mm_qr"><option value="2" <?= gj_mm_qr($c) === '2' ? 'selected' : '' ?>>QR 2</option><option value="1" <?= gj_mm_qr($c) === '1' ? 'selected' : '' ?>>QR 1</option></select><small>De ese QR salen los precios y a ese QR llegan los pedidos.</small></label>
    <label class="switch"><input type="checkbox" name="mm_locales" id="mm_locales" <?= !empty($M['locales']) ? 'checked' : '' ?>><span></span><b>Mostrar los locales del QR 2</b></label>
    <p class="mm-aviso"><b>Los precios de la página vienen del QR de MrMatriz.</b> Se cambian solo en MrMatriz (Precio Domicilio, Venta Local y Descuento QR) y en 1 minuto se ven en toda la página: portada, tarjetas de precios y asistente.</p>
    <div class="actions"><button class="btn" type="submit">Guardar y probar</button></div>
  </form>
  <?php if ($info): ?>
  <section class="card">
    <div class="card-h"><h2>Estado</h2><?php if (!empty($info['t'])): ?><small class="muted">Revisado <?= e(date('d/m H:i', strtotime($info['t']))) ?></small><?php endif; ?></div>
    <?php if (empty($info['ok'])): ?><p class="mm err">MrMatriz no responde: <?= e($info['error']) ?><br><small>Dirección probada: <?= e($info['api'] ?? gj_mm_api($c)) ?></small></p>
    <?php else: ?>
      <ul class="mm-list">
        <li><b>Sistema:</b> <?= e($info['nombre'] ?: 'MrMatriz') ?> <small class="muted">(<?= e($info['api']) ?>)</small></li>
        <?php if (!empty($info['falla'])): ?><li><span class="mm err">Última consulta falló: <?= e($info['falla']) ?>. Se usan los datos del <?= e(date('d/m H:i', strtotime($info['t']))) ?>.</span></li><?php endif; ?>
        <li><b>QR en uso:</b> <?php if (gj_mm_qr($c) === '1'): ?>QR 1<?php elseif (!empty($info['q2'])): ?><span class="mm ok">QR 2</span><?php else: ?><span class="mm err">MrMatriz responde con los datos del QR 1: activa «Usar el QR 2» en MrMatriz → Configuraciones → Pedido online → QR 2</span><?php endif; ?></li>
        <?php if (gj_mm_qr($c) === '2'): $lq = $info['locales'] ?? []; ?><li><b>Locales:</b> <?php if (!empty($c['_locales_mm'])): ?><?= count($lq) ?> del QR 2<br><small class="muted"><?= e(implode(' · ', array_map(fn($x) => trim($x['nombre'] . ($x['dir'] !== '' ? ': ' . $x['dir'] : ''), ': '), $lq))) ?></small><?php elseif (!empty($info['q2loc'])): ?>El QR 2 tiene <?= count($lq) ?>, pero la página usa los de este panel<?php elseif (!$lq): ?>MrMatriz no entrega locales (activa «Retiro en local»). La página usa los de este panel<?php else: ?>El QR 2 no tiene locales propios. La página usa los de este panel<?php endif; ?></li><?php endif; ?>
        <?php if (($info['fono'] ?? '') !== '' && substr(gj_wa_digits($info['fono']), -8) !== substr(gj_wa_digits($c['contacto']['telefono']), -8)): ?><li><b>Teléfono:</b> <span class="mm err">El QR dice <?= e($info['fono']) ?> y esta página <?= e($c['contacto']['telefono']) ?></span><br><small class="muted">Si no es a propósito, cámbialo en <a href="?s=contacto">Contacto</a>.</small></li><?php endif; ?>
        <li><b>Precios del QR:</b>
          <table class="mm-tab"><tr><th></th><?php foreach (GJ_KG as $kg): ?><th><?= $kg ?> kg</th><?php endforeach; ?></tr>
          <?php foreach (['formatos' => 'Domicilio', 'retiro' => 'Retiro en local'] as $lk => $lt): ?><tr><th><?= $lt ?></th><?php foreach (GJ_KG as $kg): $x = gj_mm_kg($info[$lk] ?? [], $kg); ?><td><?= $x ? e(gj_clp($x[0])) . ($x[1] !== null ? '<br><small>QR ' . e(gj_clp($x[1])) . '</small>' : '') : '—' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
          </table></li>
        <li><b>Pedido online:</b> <?= $info['on'] ? '<span class="mm ok">Activo</span>' : '<span class="mm err">Apagado: actívalo en MrMatriz → Configuraciones → Pedido online</span>' ?></li>
        <?php if ($info['on']): ?><li><b>Horario de MrMatriz:</b> <?= e(implode(' · ', array_map(fn($f) => $f[0] . ' ' . $f[1], $info['semana'] ?? [])) ?: $info['horario']) ?> (<?= $info['abierto'] ? 'abierto ahora' : 'cerrado ahora' ?>)<br><small class="muted">La página usa este horario para «Abierto ahora / Cerrado».</small></li>
        <li><b>Cerrado por feriado:</b> <?= !empty($info['cierre']) ? '<span class="mm err">Activo: ' . e($info['cierre']['motivo']) . ($info['cierre']['msg'] !== '' ? ' · «' . e($info['cierre']['msg']) . '»' : '') . '</span><br><small class="muted">La página muestra arriba una franja roja con este aviso.</small>' : 'No (se activa en MrMatriz → Pedido online)' ?></li>
        <li><b>Cilindros:</b> <?= e(implode(', ', array_unique(array_map(fn($x) => $x['nom'], $info['formatos']))) ?: '—') ?></li>
        <li><b>Sectores:</b> <?= $info['sectores'] ? e(implode(', ', $info['sectores'])) . '<br><small class="muted">El asistente de la página muestra estos sectores en vez de la lista de comunas, porque MrMatriz rechaza los que no conoce.</small>' : 'Sin lista (acepta cualquier comuna)' ?></li><?php endif; ?>
      </ul>
    <?php endif; ?>
  </section>
  <?php endif; ?>
<?php break; case 'usuarios': ?>
  <div class="grid2">
    <form class="card" method="post"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="clave">
      <div class="card-h"><h2>Cambiar mi contraseña</h2></div>
      <?= campo('Contraseña actual', 'actual', '', 'required autocomplete="current-password"', '', 'password') ?>
      <?= campo('Nueva contraseña', 'nueva', '', 'required minlength="8" autocomplete="new-password"', 'Mínimo 8 caracteres.', 'password') ?>
      <?= campo('Repetir nueva contraseña', 'repetir', '', 'required minlength="8" autocomplete="new-password"', '', 'password') ?>
      <div class="actions"><button class="btn" type="submit">Cambiar contraseña</button></div>
    </form>
    <section class="card">
      <div class="card-h"><h2>Usuarios con acceso</h2></div>
      <ul class="users"><?php foreach ($users as $un => $u): ?>
        <li><div><b><?= e($u['nombre']) ?></b><small><?= e($un) ?> · <?= $u['rol'] === 'admin' ? 'Administrador' : 'Personal' ?></small></div>
        <?php if ($un !== $yo['usuario'] && $yo['rol'] === 'admin'): ?><form method="post" onsubmit="return confirmarForm(this,'¿Eliminar al usuario <?= e($un) ?>?')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="usuario_borrar"><input type="hidden" name="u" value="<?= e($un) ?>"><button class="icon-btn" aria-label="Eliminar usuario"><?= icon('<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>', 16) ?></button></form><?php endif; ?></li>
      <?php endforeach; ?></ul>
      <?php if ($yo['rol'] === 'admin'): ?>
      <form method="post" class="newuser"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="usuario_nuevo">
        <h3>Agregar usuario</h3>
        <div class="cols"><?= campo('Nombre', 'nombre', '', 'maxlength="60"') ?><?= campo('Usuario', 'u', '', 'required maxlength="30" autocomplete="off"') ?><?= campo('Contraseña', 'clave', '', 'required minlength="8" autocomplete="new-password"', '', 'password') ?>
        <label class="f"><span>Rol</span><select name="rol" id="rol"><option value="personal">Personal (contenido)</option><option value="admin">Administrador (también usuarios)</option></select></label></div>
        <div class="actions"><button class="btn" type="submit">Crear usuario</button></div>
      </form>
      <?php endif; ?>
    </section>
  </div>
<?php break; case 'respaldos': $bk = gj_backups(); ?>
  <div class="grid2">
    <section class="card">
      <div class="card-h"><h2>Respaldos automáticos</h2></div>
      <p class="muted small">Cada vez que guardas algo se crea una copia de la configuración anterior (se guardan las últimas 40). Están en <code><?= e(GASJR_DATA) ?>/respaldos</code>, fuera de public_html.</p>
      <?php if (!$bk): ?><p class="empty">Todavía no hay respaldos.</p><?php else: ?><ul class="users"><?php foreach (array_slice($bk, 0, 20) as $f): $n = basename($f); preg_match('/config-(\d{8})-(\d{6})/', $n, $m); ?>
        <li><div><b><?= e(DateTime::createFromFormat('Ymd His', $m[1] . ' ' . $m[2])->format('d/m/Y H:i:s')) ?></b><small><?= e($n) ?></small></div>
        <form method="post" onsubmit="return confirmarForm(this,'¿Volver a la configuración de esta fecha? Los cambios actuales quedan respaldados.')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="restaurar"><input type="hidden" name="archivo" value="<?= e($n) ?>"><button class="btn ghost sm">Restaurar</button></form></li>
      <?php endforeach; ?></ul><?php endif; ?>
    </section>
    <section class="card">
      <div class="card-h"><h2>Registro de actividad</h2></div>
      <?php $log = gj_read_log(40); if (!$log): ?><p class="empty">Sin actividad.</p><?php else: ?><ul class="log"><?php foreach ($log as $l): ?><li><b><?= e($l['u']) ?></b> <?= e($l['a']) ?><small><?= e(date('d/m/Y H:i', strtotime($l['t']))) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    </section>
  </div>
<?php break; case 'fotos': ?>
  <section class="card">
    <div class="card-h"><h2>Fotos de la página</h2></div>
    <p class="muted">Sube fotos propias para reemplazar las imágenes actuales. Se ajustan solas de tamaño y se guardan fuera de public_html, así que no se pierden al actualizar desde GitHub. Formatos: JPG, PNG o WebP de hasta 8 MB.</p>
    <div class="fotos">
    <?php foreach (GJ_FOTOS as $slot => $titulo):
      $url = gj_foto_url($c, $slot);
      $esCil = str_starts_with($slot, 'cil');
      $def = ['camion' => '../img/gasco-camion.webp', 'gasco_logo' => '../img/gasco-logo.webp'];
      $prev = $url ? '../' . $url : ($esCil ? '../img/cil-' . substr($slot, 3) . '.webp' : ($def[$slot] ?? null));
      $ayuda = $esCil ? 'De frente, con fondo blanco o transparente y el cilindro completo.' : ['local' => 'Fachada del local con el letrero, foto horizontal.', 'local2' => 'Se muestra cuando el segundo local está activo.', 'camion' => 'Foto horizontal del camión. Se muestra en la sección Reparto.', 'gasco_logo' => 'Logo oficial de Gasco (PNG con fondo transparente o blanco).'][$slot] ?? ''; ?>
      <article class="foto">
        <div class="fprev <?= ($esCil || $slot === 'gasco_logo') ? 'cil' : '' ?>"><?php if ($prev): ?><img src="<?= e($prev) ?>" alt="<?= e($titulo) ?>" loading="lazy"><?php else: ?><span>Sin foto</span><?php endif; ?></div>
        <div class="finfo"><b><?= e($titulo) ?></b><small><?= $url ? 'Foto propia · subida el ' . e(date('d/m/Y', (int)$c['fotos'][$slot]['v'])) : (($esCil || isset($def[$slot])) ? 'Usando la imagen original' : 'Sin foto (no se muestra)') ?></small><small class="muted"><?= e($ayuda) ?></small></div>
        <form method="post" enctype="multipart/form-data" class="fup"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="foto_subir"><input type="hidden" name="slot" value="<?= e($slot) ?>">
          <label class="btn ghost sm filebtn"><input type="file" name="foto" id="foto-<?= e($slot) ?>" accept="image/jpeg,image/png,image/webp" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"><?= $url ? 'Cambiar foto' : 'Subir foto' ?></label>
        </form>
        <?php if ($url): ?><form method="post" onsubmit="return confirmarForm(this,'¿Quitar esta foto?')"><?= gj_csrf_field() ?><input type="hidden" name="accion" value="foto_borrar"><input type="hidden" name="slot" value="<?= e($slot) ?>"><button class="linkbtn">Quitar</button></form><?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
  </section>
<?php break; endswitch; ?>
</main>
<div class="scrim" onclick="document.body.classList.remove('open')"></div>
<?php endif; ?>
<div class="confirm" id="confirm" hidden><div class="confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="confirmTxt"><p id="confirmTxt"></p><div><button class="btn ghost" type="button" id="cNo">Cancelar</button><button class="btn danger" type="button" id="cSi">Sí, continuar</button></div></div></div>
<script>
let pendiente = null;
function confirmarForm(form, txt){
  if (form.dataset.ok) return true;
  pendiente = form; document.getElementById('confirmTxt').textContent = txt;
  const d = document.getElementById('confirm'); d.hidden = false; document.getElementById('cNo').focus();
  return false;
}
document.getElementById('cNo').onclick = () => { document.getElementById('confirm').hidden = true; pendiente = null; };
document.getElementById('cSi').onclick = () => { if (pendiente) { pendiente.dataset.ok = 1; pendiente.requestSubmit ? pendiente.requestSubmit() : pendiente.submit(); } };
document.addEventListener('keydown', e => { if (e.key === 'Escape') { document.getElementById('confirm').hidden = true; document.body.classList.remove('open'); } });
document.querySelectorAll('.money input').forEach(i => i.addEventListener('input', () => {
  const d = i.value.replace(/\D/g, ''); i.value = d ? Number(d).toLocaleString('es-CL') : '';
}));
const av = document.getElementById('avPrev');
if (av) {
  const t = document.getElementById('f-texto');
  const sync = () => { const k = (document.querySelector('[name=tipo]:checked') || {}).value || 'info'; av.className = 'preview aviso-' + k; av.textContent = t.value || 'Así se verá el aviso'; };
  t.addEventListener('input', sync); document.querySelectorAll('[name=tipo]').forEach(r => r.addEventListener('change', sync));
}
document.querySelectorAll('.msg.ok').forEach(m => setTimeout(() => m.classList.add('fade'), 4000));
</script>
</body>
</html>
