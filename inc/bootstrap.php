<?php
/**
 * Núcleo de Gas Don Miguel: configuración, usuarios, sesión, pedidos y respaldos.
 * Los datos viven FUERA de public_html, en la carpeta gasjr-data (hermana de public_html),
 * para que un deploy de GitHub o una reinstalación no borre la configuración del panel.
 */
declare(strict_types=1);

if (!defined('GASJR_DATA')) {
    $envData = getenv('GASJR_DATA');
    define('GASJR_DATA', $envData ? rtrim($envData, '/') : dirname(__DIR__, 2) . '/gasjr-data');
}
const GJ_KG             = ['5', '11', '15', '45'];
const GJ_FOTOS         = [
    'cil5' => 'Cilindro 5 kg', 'cil11' => 'Cilindro 11 kg', 'cil15' => 'Cilindro 15 kg', 'cil45' => 'Cilindro 45 kg',
    'local' => 'Fachada del local principal', 'local2' => 'Fachada del segundo local',
    'camion' => 'Foto del camión (sección Reparto)', 'gasco_logo' => 'Logo Gasco',
];
const GJ_ESTADOS        = ['nuevo' => 'Nuevo', 'confirmado' => 'Confirmado', 'en_camino' => 'En camino', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];

date_default_timezone_set('America/Santiago');

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function gj_clp($n): string { return '$' . number_format((int)$n, 0, ',', '.'); }

/* ---------- Archivos ---------- */
function gj_ensure_data(): void {
    foreach ([GASJR_DATA, GASJR_DATA . '/respaldos'] as $d) {
        if (!is_dir($d) && !@mkdir($d, 0750, true)) {
            throw new RuntimeException('No se pudo crear la carpeta de datos: ' . $d . '. Créala a mano junto a public_html.');
        }
    }
    if (!is_file(GASJR_DATA . '/.htaccess')) @file_put_contents(GASJR_DATA . '/.htaccess', "Require all denied\n");
}

function gj_write_php(string $file, array $data): void {
    gj_ensure_data();
    $code = "<?php\n// Generado por el panel de Gas Don Miguel el " . date('Y-m-d H:i:s') . ". No lo borres.\nreturn " . var_export($data, true) . ";\n";
    $tmp = $file . '.tmp' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, $code, LOCK_EX) === false) throw new RuntimeException('No se pudo escribir ' . basename($file));
    @chmod($tmp, 0640);
    if (!rename($tmp, $file)) { @unlink($tmp); throw new RuntimeException('No se pudo guardar ' . basename($file)); }
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
}

function gj_read_php(string $file): array {
    if (!is_file($file)) return [];
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    $d = include $file;
    return is_array($d) ? $d : [];
}

/* ---------- Configuración del sitio ---------- */
function gj_defaults(): array { return require __DIR__ . '/defaults.php'; }

function gj_merge(array $def, array $cur): array {
    foreach ($def as $k => $v) {
        if (!array_key_exists($k, $cur)) $cur[$k] = $v;
        elseif (is_array($v) && is_array($cur[$k]) && $v && !array_is_list($v)) $cur[$k] = gj_merge($v, $cur[$k]);
    }
    return $cur;
}

function gj_config(bool $fresh = false): array {
    static $c = null;
    if ($c !== null && !$fresh) return $c;
    $cur = gj_read_php(GASJR_DATA . '/config.php');
    // Migración: antes cada cilindro tenía un solo precio por entrega (que era el precio con descuento).
    foreach (($cur['precios']['items'] ?? []) as $kg => $it) {
        if (is_array($it) && !array_key_exists('domicilio_qr', $it)) {
            $cur['precios']['items'][$kg] = $it = ['domicilio' => null, 'domicilio_qr' => $it['domicilio'] ?? null, 'local' => null, 'local_qr' => $it['local'] ?? null];
        }
        if (is_array($it) && !array_key_exists('qr_activo', $it)) {
            $cur['precios']['items'][$kg]['qr_activo'] = ($it['domicilio_qr'] ?? null) !== null || ($it['local_qr'] ?? null) !== null;
        }
    }
    $c = gj_merge(gj_defaults(), $cur);
    try { $c = gj_mm_aplicar_precios($c); } catch (Throwable $e) {}
    return $c;
}

function gj_save_config(array $c, string $quien, string $que): void {
    unset($c['_precios_mm'], $c['horario_mm'], $c['_locales_mm']);
    $f = GASJR_DATA . '/config.php';
    gj_ensure_data();
    if (is_file($f)) {
        @copy($f, GASJR_DATA . '/respaldos/config-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.php');
        gj_prune_backups();
    }
    gj_write_php($f, $c);
    gj_config(true);
    gj_log($quien, $que);
}

function gj_backups(): array {
    $l = glob(GASJR_DATA . '/respaldos/config-*.php') ?: [];
    rsort($l);
    return $l;
}
function gj_prune_backups(int $keep = 40): void { foreach (array_slice(gj_backups(), $keep) as $f) @unlink($f); }

/* ---------- Registro de actividad ---------- */
function gj_log(string $quien, string $que): void {
    gj_ensure_data();
    $line = json_encode(['t' => date('Y-m-d H:i:s'), 'u' => $quien, 'a' => $que, 'ip' => gj_ip()], JSON_UNESCAPED_UNICODE) . "\n";
    @file_put_contents(GASJR_DATA . '/actividad.log', $line, FILE_APPEND | LOCK_EX);
}
function gj_read_log(int $n = 60): array {
    $f = GASJR_DATA . '/actividad.log';
    if (!is_file($f)) return [];
    $lines = array_slice(file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -$n);
    return array_reverse(array_filter(array_map(fn($l) => json_decode($l, true), $lines)));
}
function gj_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45); }

/* ---------- Usuarios ---------- */
function gj_users(): array {
    // Los usuarios se crean con instalar.php (no está en GitHub). Aquí nunca hay claves por defecto.
    return gj_read_php(GASJR_DATA . '/usuarios.php');
}
function gj_hay_admin(): bool { foreach (gj_users() as $u) if (($u['rol'] ?? '') === 'admin') return true; return false; }
function gj_save_users(array $u): void { gj_write_php(GASJR_DATA . '/usuarios.php', $u); }

/* ---------- Sesión y seguridad ---------- */
function gj_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('gasjr_panel');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
    session_start();
}
function gj_csrf(): string {
    gj_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function gj_csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(gj_csrf()) . '">'; }
function gj_check_csrf(): bool { return hash_equals(gj_csrf(), (string)($_POST['csrf'] ?? '')); }

function gj_attempts(): array { return gj_read_php(GASJR_DATA . '/intentos.php'); }
function gj_blocked(): int {
    $a = gj_attempts()[gj_ip()] ?? null;
    if (!$a || $a['n'] < 5) return 0;
    $left = $a['t'] + 900 - time();
    return max(0, $left);
}
function gj_fail(): void {
    $all = gj_attempts(); $ip = gj_ip(); $now = time();
    foreach ($all as $k => $v) if ($v['t'] + 900 < $now) unset($all[$k]);
    $all[$ip] = ['n' => ($all[$ip]['n'] ?? 0) + 1, 't' => $now];
    gj_write_php(GASJR_DATA . '/intentos.php', $all);
}
function gj_clear_fail(): void { $all = gj_attempts(); unset($all[gj_ip()]); gj_write_php(GASJR_DATA . '/intentos.php', $all); }

function gj_login(string $user, string $pass): bool {
    $users = gj_users();
    $u = $users[$user] ?? null;
    if (!$u || !password_verify($pass, $u['hash'])) { gj_fail(); gj_log($user ?: '?', 'Intento de acceso fallido'); return false; }
    gj_clear_fail();
    session_regenerate_id(true);
    $_SESSION['u'] = $user; $_SESSION['t'] = time();
    if (password_needs_rehash($u['hash'], PASSWORD_DEFAULT)) { $users[$user]['hash'] = password_hash($pass, PASSWORD_DEFAULT); gj_save_users($users); }
    gj_log($user, 'Inició sesión');
    return true;
}
function gj_user(): ?array {
    gj_session();
    if (empty($_SESSION['u'])) return null;
    if (time() - (int)($_SESSION['t'] ?? 0) > 7200) { gj_logout(); return null; }
    $_SESSION['t'] = time();
    $u = gj_users()[$_SESSION['u']] ?? null;
    return $u ? $u + ['usuario' => $_SESSION['u']] : null;
}
function gj_logout(): void {
    gj_session(); $_SESSION = [];
    if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 3600, $p['path'], '', $p['secure'], $p['httponly']); }
    session_destroy();
}

/* ---------- Pedidos ---------- */
function gj_pedidos_file(): string { return GASJR_DATA . '/pedidos.json'; }
function gj_pedidos(): array {
    $f = gj_pedidos_file();
    if (!is_file($f)) return [];
    $d = json_decode((string)file_get_contents($f), true);
    return is_array($d) ? $d : [];
}
/** Modifica la lista de pedidos con bloqueo de archivo para evitar choques. */
function gj_pedidos_update(callable $fn) {
    gj_ensure_data();
    $h = fopen(gj_pedidos_file(), 'c+');
    if (!$h) throw new RuntimeException('No se pudo abrir pedidos.json');
    flock($h, LOCK_EX);
    $raw = stream_get_contents($h);
    $list = json_decode($raw ?: '[]', true) ?: [];
    $res = $fn($list);
    ftruncate($h, 0); rewind($h);
    fwrite($h, json_encode(array_values($list), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    fflush($h); flock($h, LOCK_UN); fclose($h);
    return $res;
}

/* ---------- Horario estructurado ---------- */
/** Convierte "9:00 a 19:30" en [540, 1170] (minutos). "Cerrado" o texto sin horas → null. */
function gj_rango(string $t): ?array {
    if (!preg_match('/(\d{1,2})[:.](\d{2})\s*(?:a|-|–|—|hasta)\s*(\d{1,2})[:.](\d{2})/iu', $t, $m)) return null;
    $a = (int)$m[1] * 60 + (int)$m[2]; $b = (int)$m[3] * 60 + (int)$m[4];
    return ($b > $a && $b <= 1440) ? [$a, $b] : null;
}
/** Filas del horario para mostrar: [[días, horas], …]. Con MrMatriz conectado, las de MrMatriz. */
function gj_horario_filas(array $c): array {
    if (!empty($c['horario_mm']['filas'])) return $c['horario_mm']['filas'];
    $h = $c['horario'];
    return [[$h['semana_dias'], $h['semana_horas']], [$h['domingo_dias'], $h['domingo_horas']]];
}
/** ¿Este local está marcado en el panel como «Cerrado los domingos»? */
function gj_cierra_domingo(array $c, array $x): bool { return in_array(gj_pos_clave((string)$x['direccion'], (string)($x['comuna'] ?? '')), (array)($c['cerrado_domingo'] ?? []), true); }
/** Horario de un local: el general, pero con el domingo cerrado si así se marcó en el panel. */
function gj_horario_local(array $c, array $x): array {
    $f = gj_horario_filas($c);
    if (!gj_cierra_domingo($c, $x)) return $f;
    [$dias, $horas] = array_pop($f);
    $f[] = ['Domingo', 'Cerrado'];
    $otros = trim(preg_replace('/^\s*domingos?\s*(?:,|y|e)?\s*/iu', '', $dias));   // «Domingos y festivos»: los festivos siguen con su horario
    if ($otros !== '' && $horas !== '') $f[] = [mb_strtoupper(mb_substr($otros, 0, 1)) . mb_substr($otros, 1), $horas];
    return $f;
}
/** Cierre por feriado activo en MrMatriz: ['motivo', 'msg', 'abre'] o null. */
function gj_cierre(array $c): ?array {
    $z = $c['horario_mm']['cierre'] ?? null;
    return $z ? $z + ['abre' => (string)($c['horario_mm']['abre'] ?? '')] : null;
}
/** Horario para el «Abierto ahora / Cerrado» de la página: rango por día de la semana (0 = domingo). */
function gj_horario_js(array $c): ?array {
    if (!empty($c['horario_mm']['dias'])) {
        $d = $c['horario_mm']['dias'];
        return ['dias' => $d, 'feriado' => $d[0], 'feriados' => [], 'cierre' => gj_cierre($c)];
    }
    $h = $c['horario']; $sem = gj_rango($h['semana_horas']);
    if (!$sem) return null; // sin un horario legible no se muestra “abierto/cerrado”
    $dom = gj_rango($h['domingo_horas']);
    return ['dias' => [$dom, $sem, $sem, $sem, $sem, $sem, $sem], 'feriado' => $dom, 'feriados' => array_values($h['feriados'] ?? []), 'cierre' => null];
}

/* ---------- Fotos ---------- */
function gj_foto_url(array $c, string $slot): ?string {
    $f = $c['fotos'][$slot] ?? null;
    if (!$f || !is_file(GASJR_DATA . '/fotos/' . $f['archivo'])) return null;
    return 'foto.php?f=' . rawurlencode($slot) . '&v=' . (int)$f['v'];
}
function gj_fotos_cilindros(array $c): array {
    $o = [];
    foreach (GJ_KG as $kg) $o[$kg] = gj_foto_url($c, 'cil' . $kg) ?? ('img/cil-' . $kg . '.webp');
    return $o;
}

/* ---------- Precios ---------- */
/** Precio normal y precio QR de un cilindro. 'final' es el que se cobra/estima: QR si los descuentos están activos y hay precio QR. */
function gj_precio_info(array $c, string $kg, string $modo): array {
    $it = $c['precios']['items'][$kg] ?? [];
    $n = $it[$modo] ?? null; $q = $it[$modo . '_qr'] ?? null;
    $desc = !empty($c['precios']['descuento']) && !empty($it['qr_activo']);
    if ($desc && $q !== null) return ['normal' => $n, 'qr' => $q, 'final' => $q];
    return ['normal' => $n ?? $q, 'qr' => null, 'final' => $n ?? $q];
}
/** Descuento QR vigente por cilindro: precio normal menos precio con QR. Ej: ['11' => 2000, '15' => 3000]. Sin ambos precios, no aparece. */
function gj_descuentos_qr(array $c, string $modo = 'local'): array {
    $r = [];
    foreach (GJ_KG as $kg) { $p = gj_precio_info($c, $kg, $modo); if ($p['qr'] !== null && $p['normal'] !== null && $p['normal'] > $p['qr']) $r[$kg] = (int)$p['normal'] - (int)$p['qr']; }
    return $r;
}
function gj_precio(array $c, string $kg, string $modo): ?int { $f = gj_precio_info($c, $kg, $modo)['final']; return $f === null ? null : (int)$f; }

/* ---------- Datos públicos para la página ---------- */
function gj_wa_digits(string $n): string { return preg_replace('/\D/', '', $n); }

function gj_public(array $c): array {
    $p = ['domicilio' => [], 'local' => []];
    $info = ['domicilio' => [], 'local' => []];
    foreach (GJ_KG as $kg) foreach (['domicilio', 'local'] as $m) {
        $i = gj_precio_info($c, $kg, $m); $p[$m][$kg] = $i['final'];
        $info[$m][$kg] = ['n' => $i['normal'], 'q' => $i['qr']];
    }
    $locales = array_map(fn($l) => ['n' => $l['nombre'], 'd' => $l['direccion']], gj_locales($c));
    $t = $c['pagos']['transferencia'];
    return [
        'telefono'  => $c['contacto']['telefono'],
        'whatsapp'  => gj_wa_digits($c['contacto']['whatsapp'] ?: $c['contacto']['telefono']),
        'redes'     => $c['redes'],
        'precios'   => $p,
        'comunas'   => gj_comunas($c),
        'locales'   => $locales,
        'pagos'     => array_values($c['pagos']['medios']),
        'notas'     => [
            'domicilio' => 'Precio a domicilio en ' . $c['reparto']['resumen'] . '. Pide por WhatsApp, llamada o con el asistente.',
            'local'     => count($locales) > 1 ? 'Precio especial retirando en cualquiera de nuestros locales.' : 'Precio especial retirando en nuestro local, ' . ($locales[0]['d'] ?? $c['local']['direccion']) . '.',
        ],
        'transferencia' => ($t['activo'] && $t['numero']) ? array_intersect_key($t, array_flip(['banco', 'tipo', 'numero', 'titular', 'rut', 'email'])) : null,
        'registrar' => (bool)$c['pedidos']['registrar'],
        'descuento' => !empty($c['precios']['descuento']),
        'pinfo'     => $info,
        'texto_qr'  => $c['precios']['texto_qr'] ?: 'con el uso de descuento QR',
        'horario'   => gj_horario_js($c),
        'fotos'     => gj_fotos_cilindros($c),
    ];
}

/* ---------- Locales y mapa de portada ---------- */
function gj_comunas_rm(): array { static $r = null; return $r ??= require __DIR__ . '/comunas-rm.php'; }
function gj_en_rm($lat, $lng): bool { return is_numeric($lat) && is_numeric($lng) && $lat > -34.30 && $lat < -32.91 && $lng > -71.73 && $lng < -69.76; }
function gj_pos_clave(string $dir, string $comuna): string { return trim($dir) . '|' . trim($comuna); }
function gj_centro_comuna(string $comuna): array {
    $n = fn($t) => strtr(mb_strtolower(trim($t)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', '-' => ' ']);
    foreach (gj_comunas_rm() as $k => $p) if ($n($k) === $n($comuna) || str_replace(' ', '', $n($k)) === str_replace(' ', '', $n($comuna))) return $p;
    return gj_comunas_rm()['Santiago'];
}
/** Todos los locales que se muestran, con su punto en el mapa. 'aprox' = no se encontró la dirección: va al centro de la comuna. */
function gj_locales(array $c): array {
    if (!empty($c['_locales_mm'])) return gj_locales_ubicar(gj_mm_locales($c));   // los del QR 2 de MrMatriz
    return gj_locales_ubicar(gj_locales_panel($c));
}
/** Locales escritos en este panel. */
function gj_locales_panel(array $c): array {
    $l = [['k' => 'l1', 'foto' => 'local'] + $c['local']];
    if ($c['local2']['activo'] && trim($c['local2']['direccion']) !== '') $l[] = ['k' => 'l2', 'foto' => 'local2'] + $c['local2'];
    foreach (array_values($c['locales_extra'] ?? []) as $i => $x) if (trim($x['direccion'] ?? '') !== '') $l[] = ['k' => 'x' . $i, 'foto' => ''] + $x;
    return $l;
}
function gj_locales_ubicar(array $l): array {
    $vistos = [];
    foreach ($l as &$x) {
        $x['nombre'] = trim($x['nombre'] ?? '') ?: 'Local'; $x['comuna'] = trim($x['comuna'] ?? '');
        $x['aprox'] = !gj_en_rm($x['lat'] ?? null, $x['lng'] ?? null) || ($x['pos_de'] ?? '') !== gj_pos_clave($x['direccion'], $x['comuna']);
        if ($x['aprox']) {
            [$x['lat'], $x['lng']] = gj_centro_comuna($x['comuna']);
            $n = $vistos[$x['lat'] . ',' . $x['lng']] ?? 0; $vistos[$x['lat'] . ',' . $x['lng']] = $n + 1;
            if ($n) { $x['lat'] += .004 * sin($n * 2.4); $x['lng'] += .005 * cos($n * 2.4); }   // para que no queden uno encima del otro
        }
    }
    return $l;
}
/** Lo que usa mapa-rm.js. */
function gj_locales_mapa(array $c): array {
    $l = array_values(array_filter(gj_locales($c), fn($x) => empty($x['fuera'])));   // el mapa es solo de la Región Metropolitana
    return array_map(fn($x) => ['k' => $x['k'], 'n' => $x['nombre'], 'd' => $x['direccion'], 'c' => $x['comuna'], 'lat' => round((float)$x['lat'], 5), 'lng' => round((float)$x['lng'], 5), 'u' => gj_maps_url($x['direccion'], $x['comuna'], $x['gm'] ?? '')], $l);
}
/** Busca una dirección en OpenStreetMap (Nominatim). Devuelve [lat, lng], [] si no la encontró, o null si el servicio no respondió. */
function gj_geocodificar(string $dir, string $comuna): ?array {
    static $ultima = 0.0;
    $espera = 1.1 - (microtime(true) - $ultima); if ($ultima && $espera > 0) usleep((int)($espera * 1e6));   // máximo 1 búsqueda por segundo
    $u = 'https://nominatim.openstreetmap.org/search?' . http_build_query(['format' => 'json', 'limit' => 1, 'countrycodes' => 'cl', 'viewbox' => '-71.73,-32.91,-69.76,-34.30', 'bounded' => 1, 'q' => trim($dir . ', ' . ($comuna ?: 'Santiago') . ', Chile')]);
    [$code, $j] = gj_http_json('GET', $u, null, 6); $ultima = microtime(true);
    if ($code !== 200 || !is_array($j)) return null;
    $p = $j[0] ?? null;
    return $p && gj_en_rm($p['lat'] ?? null, $p['lon'] ?? null) ? [round((float)$p['lat'], 5), round((float)$p['lon'], 5)] : [];
}
/** Punto de un local al guardar: el marcado a mano en el mapa, el que ya tenía, o el que se encuentre por la dirección. */
function gj_posicion(array $nuevo, array $viejo, string $marcado, bool &$servicio): array {
    $k = gj_pos_clave($nuevo['direccion'], $nuevo['comuna']); $sin = ['lat' => null, 'lng' => null, 'pos_de' => ''];
    if (trim($nuevo['direccion']) === '') return $nuevo + $sin;
    $m = array_map('trim', explode(',', $marcado));
    if (count($m) === 2 && gj_en_rm($m[0], $m[1])) return $nuevo + ['lat' => round((float)$m[0], 5), 'lng' => round((float)$m[1], 5), 'pos_de' => $k];
    if (($viejo['pos_de'] ?? '') === $k && gj_en_rm($viejo['lat'] ?? null, $viejo['lng'] ?? null)) return $nuevo + ['lat' => $viejo['lat'], 'lng' => $viejo['lng'], 'pos_de' => $k];
    if ($servicio) {
        $p = gj_geocodificar($nuevo['direccion'], $nuevo['comuna']);
        if ($p === null) $servicio = false;
        elseif ($p) return $nuevo + ['lat' => $p[0], 'lng' => $p[1], 'pos_de' => $k];
    }
    return $nuevo + $sin;
}
/** $gm = coordenadas «lat,lng» de MrMatriz, para locales sin dirección o sin comuna. */
function gj_maps_url(string $dir, string $comuna, string $gm = ''): string {
    if ($gm !== '') return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($gm);
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(trim($dir . ', ' . ($comuna ?: 'Santiago') . ', Chile'));
}
function gj_maps_embed(string $dir, string $comuna, string $gm = ''): string {
    if ($gm !== '') return 'https://www.google.com/maps?q=' . rawurlencode($gm) . '&output=embed';
    return 'https://www.google.com/maps?q=' . rawurlencode(trim($dir . ', ' . ($comuna ?: 'Santiago') . ', Chile')) . '&output=embed';
}

/* ---------- Procesar fotos subidas ---------- */
/** Valida, endereza, achica y guarda la imagen como WebP en gasjr-data/fotos. Devuelve el nombre del archivo. */
function gj_procesar_foto(string $tmp, string $slot): string {
    if (!isset(GJ_FOTOS[$slot])) throw new RuntimeException('Espacio de foto no válido.');
    $info = @getimagesize($tmp);
    $tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($tipos[$info[2]])) throw new RuntimeException('El archivo debe ser una foto JPG, PNG o WebP.');
    if ($info[0] * $info[1] > 40_000_000) throw new RuntimeException('La foto es demasiado grande.');
    gj_ensure_data();
    $dir = GASJR_DATA . '/fotos';
    if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException('No se pudo crear la carpeta de fotos.');
    foreach (glob($dir . '/' . $slot . '.*') ?: [] as $viejo) @unlink($viejo);

    if (!function_exists('imagecreatetruecolor')) { // sin GD: se guarda tal cual
        $nombre = $slot . '.' . $tipos[$info[2]];
        if (!move_uploaded_file($tmp, $dir . '/' . $nombre) && !copy($tmp, $dir . '/' . $nombre)) throw new RuntimeException('No se pudo guardar la foto.');
        return $nombre;
    }
    $img = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp), IMAGETYPE_PNG => @imagecreatefrompng($tmp), IMAGETYPE_WEBP => @imagecreatefromwebp($tmp) };
    if (!$img) throw new RuntimeException('No se pudo leer la foto.');
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { // fotos de celular giradas
        $o = (int)(@exif_read_data($tmp)['Orientation'] ?? 1);
        if ($o === 3) $img = imagerotate($img, 180, 0); elseif ($o === 6) $img = imagerotate($img, -90, 0); elseif ($o === 8) $img = imagerotate($img, 90, 0);
    }
    $w = imagesx($img); $h = imagesy($img);
    $esCil = str_starts_with($slot, 'cil') || $slot === 'gasco_logo';
    $max = $esCil ? 700 : 1600; // alto máximo para cilindros, ancho máximo para locales
    $k = $esCil ? min(1, $max / $h) : min(1, $max / $w);
    $nw = max(1, (int)round($w * $k)); $nh = max(1, (int)round($h * $k));
    $out = imagecreatetruecolor($nw, $nh);
    imagealphablending($out, false); imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if (function_exists('imagewebp')) { $nombre = $slot . '.webp'; $ok = imagewebp($out, $dir . '/' . $nombre, 82); }
    else { $nombre = $slot . '.png'; $ok = imagepng($out, $dir . '/' . $nombre, 7); }
    imagedestroy($img); imagedestroy($out);
    if (!$ok) throw new RuntimeException('No se pudo guardar la foto.');
    @chmod($dir . '/' . $nombre, 0640);
    return $nombre;
}


/* ---------- Teléfonos adicionales ---------- */
function gj_tel_href(string $n): string {
    $d = preg_replace('/\D/', '', $n);
    return 'tel:' . (str_starts_with(trim($n), '+') ? '+' : '') . $d;
}
/** Lista HTML de números adicionales (para pie de página y tarjetas de local). */
function gj_extras_html(array $c, string $clase = 'tels'): string {
    $ex = array_filter($c['contacto']['extras'] ?? [], fn($x) => trim($x['numero'] ?? '') !== '');
    if (!$ex) return '';
    $ic = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>';
    $wa = '<svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm4.5 12.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2c0 1.3.9 2.5 1 2.7.1.2 1.8 2.8 4.5 3.9 1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3z"/></svg>';
    $h = '<ul class="' . e($clase) . '">';
    foreach ($ex as $x) {
        $tipo = ($x['tipo'] ?? '') === 'fijo' ? 'Fijo' : 'Celular';
        $h .= '<li><span class="tl">' . e(($x['etiqueta'] ?? '') ?: $tipo) . '</span><a class="tn" href="' . e(gj_tel_href($x['numero'])) . '">' . $ic . e($x['numero']) . '</a>';
        if (!empty($x['wa']) && $tipo === 'Celular') $h .= '<a class="tw" href="https://wa.me/' . e(gj_wa_digits($x['numero'])) . '" target="_blank" rel="noopener" aria-label="WhatsApp ' . e($x['numero']) . '">' . $wa . '</a>';
        $h .= '</li>';
    }
    return $h . '</ul>';
}


/* ---------- Conexión con MrMatriz ----------
 * MrMatriz recibe pedidos web en su API pública: api/index.php?a=pw_pedir (POST JSON, encabezado X-MRGas: 1)
 * y entrega su configuración en ?a=pw_info (sectores, cilindros, si el pedido online está activo).
 * Gas Don Miguel le reenvía cada pedido A DOMICILIO desde el servidor. Los de retiro en local quedan solo en este panel. */
function gj_mm_activo(array $c): bool { return !empty($c['mrmatriz']['activo']) && gj_mm_api($c) !== ''; }
/** Dirección de la API a partir de lo que pegó el usuario (https://dominio.cl, .../pedir/, .../api/...). */
function gj_mm_api(array $c): string {
    $u = trim((string)($c['mrmatriz']['url'] ?? ''));
    if ($u === '') return '';
    if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    $p = parse_url($u);
    if (empty($p['host'])) return '';
    $path = (string)($p['path'] ?? '');
    $path = preg_replace('~/(pedir|api|app|repartidores|dueno|local|distribucion)(/.*)?$~i', '', $path);
    $path = preg_replace('~/(index\.html?|index\.php)$~i', '', $path);
    return strtolower($p['scheme'] ?? 'https') . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '') . rtrim($path, '/') . '/api/index.php';
}
/** Petición HTTP con JSON. Sigue redirecciones (http→https, con o sin www). Devuelve [código, arreglo|null, texto de error]. */
function gj_http_json(string $metodo, string $url, ?array $body = null, int $timeout = 10): array {
    $hdr = ['Accept: application/json', 'X-MRGas: 1', 'User-Agent: Mozilla/5.0 (compatible; GasJR-Web/1.1)'];
    $data = $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE);
    if ($data !== null) $hdr[] = 'Content-Type: application/json';
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $metodo, CURLOPT_HTTPHEADER => $hdr,
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4,
            CURLOPT_POSTREDIR => 7, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS]);
        if ($data !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $err = curl_error($ch); curl_close($ch);
        if ($raw === false) return [0, null, 'No se pudo conectar' . ($err ? " ($err)" : '')];
    } else {
        $ctx = stream_context_create(['http' => ['method' => $metodo, 'header' => implode("\r\n", $hdr), 'content' => $data ?? '', 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => 1, 'max_redirects' => 4]]);
        $raw = @file_get_contents($url, false, $ctx); $code = 0;
        foreach ($http_response_header ?? [] as $h) if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) $code = (int)$m[1];
        if ($raw === false) return [0, null, 'No se pudo conectar'];
    }
    $raw = (string)$raw;
    if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) $raw = substr($raw, 3);
    $j = json_decode(trim($raw), true);
    if (is_array($j)) return [$code, $j, ''];
    $txt = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($raw))), 0, 90);
    return [$code, null, "Respuesta no válida (código $code)" . ($txt !== '' ? ": $txt" : '') . '. Revisa que la dirección sea la de MrMatriz.'];
}
/** Cuál QR de MrMatriz usa la página: '2' (desde MrMatriz v398) o '1'. */
function gj_mm_qr(array $c): string { return ($c['mrmatriz']['qr'] ?? '2') === '1' ? '1' : '2'; }
/** Locales de retiro que entrega pw_info. */
function gj_mm_leer_locales(array $j): array {
    $r = $j['retiro'] ?? null; if (!is_array($r)) return [];
    $o = [];
    foreach (is_array($r['locales'] ?? null) && $r['locales'] ? $r['locales'] : [$r] as $x) {
        if (!is_array($x)) continue;
        $g = $x['geo'] ?? null; $g = is_array($g) && count($g) === 2 && is_numeric($g[0]) && is_numeric($g[1]) ? [round((float)$g[0], 6), round((float)$g[1], 6)] : null;
        $d = mb_substr(trim((string)($x['dir'] ?? '')), 0, 160);
        if ($d !== '' || $g) $o[] = ['nombre' => mb_substr(trim((string)($x['nombre'] ?? '')), 0, 60), 'dir' => $d, 'ref' => mb_substr(trim((string)($x['ref'] ?? '')), 0, 120), 'geo' => $g];
    }
    return $o;
}
function gj_norm(string $t): string { return trim(preg_replace('/[^a-z0-9]+/', ' ', strtr(mb_strtolower($t), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']))); }
/** Separa «Calle 123, Recoleta» en [calle, comuna]. Si la dirección no trae comuna, la busca en el nombre del local. */
function gj_dir_comuna(string $dir, string $nombre = ''): array {
    $com = []; foreach (gj_comunas_rm() as $k => $_) $com[gj_norm($k)] = $k;
    $p = array_values(array_filter(array_map('trim', explode(',', $dir)), fn($x) => $x !== ''));
    while (count($p) > 1 && (in_array($n = gj_norm(end($p)), ['chile', 'rm', 'region metropolitana', 'region metropolitana de santiago'], true) || ($n === 'santiago' && isset($com[gj_norm($p[count($p) - 2])])))) array_pop($p);
    if (count($p) > 1 && isset($com[$n = gj_norm(preg_replace('/^\d{7}\s+/', '', end($p)))])) { array_pop($p); return [implode(', ', $p), $com[$n]]; }
    $s = ' ' . gj_norm($nombre) . ' ';
    foreach ($com as $n => $k) if (str_contains($s, " $n ")) return [implode(', ', $p), $k];
    return [implode(', ', $p), ''];
}
/** Puntos del mapa de los locales del QR 2: marcados a mano en el panel o encontrados por la dirección. */
function gj_mm_puntos(?array $guardar = null): array {
    $f = GASJR_DATA . '/locales-qr2.json';
    if ($guardar !== null) { gj_ensure_data(); @file_put_contents($f, json_encode($guardar, JSON_UNESCAPED_UNICODE), LOCK_EX); return $guardar; }
    $j = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
    return is_array($j) ? $j : [];
}
/** Locales del QR 2 listos para la página. Si uno ya está en el panel con la misma dirección, aprovecha su foto y su punto. */
function gj_mm_locales(array $c): array {
    $pts = gj_mm_puntos(); $panel = []; $o = [];
    foreach (gj_locales_panel($c) as $x) $panel[gj_norm((string)$x['direccion'])] ??= $x;
    foreach ($c['_locales_mm'] as $x) {
        [$d, $com] = gj_dir_comuna($x['dir'], $x['nombre']);
        $v = $d !== '' ? ($panel[gj_norm($d)] ?? null) : null;
        if ($v && $com === '') $com = trim($v['comuna'] ?? '');
        $g = $x['geo']; $dir = $d ?: ($x['ref'] ?: ($x['nombre'] ?: 'Ver en el mapa'));
        $k = gj_pos_clave($dir, $com); $p = $pts[$k] ?? null; $pos = null;
        if (!empty($p['mano'])) $pos = [$p['lat'], $p['lng']];
        elseif ($g) $pos = $g;
        elseif ($v && ($v['pos_de'] ?? '') === gj_pos_clave($v['direccion'], $v['comuna'] ?? '') && gj_norm($v['comuna'] ?? '') === gj_norm($com)) $pos = [$v['lat'], $v['lng']];
        elseif (isset($p['lat'])) $pos = [$p['lat'], $p['lng']];
        $o[] = ['k' => 'q' . substr(md5($k), 0, 8), 'foto' => $v['foto'] ?? '', 'nombre' => $x['nombre'] ?: 'Local', 'direccion' => $dir, 'comuna' => $com,
            'lat' => $pos[0] ?? null, 'lng' => $pos[1] ?? null, 'pos_de' => $pos ? $k : '', 'gm' => $g && ($d === '' || $com === '') ? $g[0] . ',' . $g[1] : '', 'fuera' => $g && !gj_en_rm($g[0], $g[1])];
    }
    usort($o, fn($a, $b) => $a['fuera'] <=> $b['fuera']);   // los de otra región al final, así los números calzan con el mapa
    return $o;
}
/** Busca en el mapa los locales del QR 2 que aún no tienen punto. Los que no se encuentran se reintentan al día siguiente. */
function gj_mm_ubicar(array $c, int $max): void {
    if (empty($c['_locales_mm'])) return;
    $pts = gj_mm_puntos(); $n = 0;
    foreach (gj_mm_locales($c) as $x) {
        $k = gj_pos_clave($x['direccion'], $x['comuna']);
        if ($x['pos_de'] !== '' || $x['fuera'] || (isset($pts[$k]) && time() - (int)($pts[$k]['t'] ?? 0) < 86400)) continue;
        if ($n++ >= $max) break;
        $p = gj_geocodificar($x['direccion'], $x['comuna']);
        $pts[$k] = ($p ? ['lat' => $p[0], 'lng' => $p[1]] : []) + ['t' => $p === null ? time() - 86400 + 600 : time()];   // servicio caído: en 10 minutos
        gj_mm_puntos($pts);
        if ($p === null) break;
    }
}
/** Configuración pública de MrMatriz (pw_info): sectores, horario y precios del QR.
 *  Se guarda 1 minuto. Si MrMatriz no responde, se usa la última copia buena y se reintenta al minuto. */
function gj_mm_info(array $c, bool $fresco = false): array {
    $api = gj_mm_api($c); if ($api === '') return ['ok' => false, 'error' => 'Falta la dirección de MrMatriz.'];
    $f = GASJR_DATA . '/mrmatriz-info.json'; $qr = gj_mm_qr($c);
    $old = is_file($f) ? json_decode((string)@file_get_contents($f), true) : null;
    if (!is_array($old) || ($old['api'] ?? '') !== $api || ($old['qr'] ?? '') !== $qr) $old = null;
    if (!$fresco && $old) {
        $edad = time() - (int)($old['ts'] ?? 0);
        if ($edad < 60 || time() - (int)($old['falla_ts'] ?? 0) < 60) return $old;
    }
    [$code, $j, $err] = gj_http_json('GET', $api . '?a=pw_info&o=link' . ($qr === '2' ? '&q=2' : ''), null, 8);
    if (!$j || !empty($j['error'])) {
        $e = $j ? (string)$j['error'] : ($err ?: "Error $code");
        if ($old && !empty($old['ok'])) { $old['falla'] = $e; $old['falla_ts'] = time(); @file_put_contents($f, json_encode($old, JSON_UNESCAPED_UNICODE), LOCK_EX); return $old; }
        return ['ok' => false, 'error' => $e, 'api' => $api];
    }
    $fm = fn($x) => ['id' => (string)($x['id'] ?? ''), 'base' => (string)($x['base'] ?? ''), 'nom' => (string)($x['nom'] ?? ''), 'g' => !empty($x['g']), 'precio' => (int)($x['precio'] ?? 0), 'dqr' => max(0, (int)($x['dqr'] ?? 0))];
    $ret = is_array($j['retiro'] ?? null) ? $j['retiro'] : null;
    // Si el QR 2 está apagado, MrMatriz contesta con los datos del QR 1: se comparan para no mostrar locales que no corresponden
    $loc = gj_mm_leer_locales($j); $q2 = false; $q2loc = false;
    if ($qr === '2') {
        [, $j1] = gj_http_json('GET', $api . '?a=pw_info&o=link', null, 8);
        if (is_array($j1) && empty($j1['error'])) { $q2loc = $loc && $loc !== gj_mm_leer_locales($j1); $q2 = $q2loc || ($j['nombre'] ?? '') !== ($j1['nombre'] ?? '') || ($j['fono'] ?? '') !== ($j1['fono'] ?? ''); }
        elseif ($old) { $q2 = !empty($old['q2']); $q2loc = !empty($old['q2loc']); if ($q2loc && !$loc) $q2loc = false; }
    }
    $r = ['ok' => true, 'qr' => $qr, 'q2' => $q2, 'q2loc' => $q2loc, 'locales' => $loc, 'fono' => mb_substr(trim((string)($j['fono'] ?? '')), 0, 30), 'on' => !empty($j['on']), 'nombre' => (string)($j['nombre'] ?? ''), 'abierto' => !empty($j['abierto']), 'horario' => (string)($j['horario'] ?? ''),
        'sectores' => array_values(array_filter(array_map('strval', (array)($j['sectores'] ?? [])))),
        'formatos' => array_map($fm, (array)($j['formatos'] ?? [])),
        'retiro' => $ret ? array_map($fm, (array)($ret['formatos'] ?? [])) : [],
        'pagos' => array_map(fn($x) => (string)($x['id'] ?? ''), (array)($j['pagos'] ?? [])),
        // Horario de MrMatriz (a domicilio; si el pedido online está apagado, el del local) y cierre por feriado
        'semana' => array_values(array_filter(array_map(fn($x) => is_array($x) && count($x) >= 2 ? [(string)$x[0], (string)$x[1]] : null, (array)($j['semana'] ?? ($ret['semana'] ?? []))))),
        'abre' => (string)($j['abre'] ?? ($ret['abre'] ?? '')),
        'cierre' => is_array($j['cierre'] ?? null) ? ['motivo' => mb_substr((string)($j['cierre']['motivo'] ?? 'Cerrado'), 0, 40), 'msg' => mb_substr((string)($j['cierre']['msg'] ?? ''), 0, 200)] : null,
        'api' => $api, 't' => date('Y-m-d H:i:s'), 'ts' => time()];
    try { gj_ensure_data(); @file_put_contents($f, json_encode($r, JSON_UNESCAPED_UNICODE), LOCK_EX); } catch (Throwable $e) {}
    return $r;
}
/** Precio de MrMatriz para un kg: elige el cilindro Gasco si hay varias marcas. Devuelve [precio, precio con QR|null] o null. */
function gj_mm_kg(array $lista, string $kg): ?array {
    $cand = array_values(array_filter($lista, fn($f) => $f['base'] === 'c' . $kg && $f['precio'] > 0));
    if (!$cand) return null;
    $g = array_values(array_filter($cand, fn($f) => $f['g'])); $x = $g[0] ?? $cand[0];
    return [$x['precio'], $x['dqr'] > 0 ? max(0, $x['precio'] - $x['dqr']) : null];
}
/** Pone en la configuración los precios del QR de MrMatriz (domicilio = Precio Domicilio; local = precios de Retiro en local). */
function gj_mm_aplicar_precios(array $c): array {
    if (!gj_mm_activo($c)) return $c;
    $i = gj_mm_info($c);
    if (empty($i['ok'])) return $c;              // sin conexión: quedan los últimos precios guardados en el panel
    $hayQR = false;
    foreach (GJ_KG as $kg) {
        $it = $c['precios']['items'][$kg] ?? [];
        $d = gj_mm_kg($i['formatos'], $kg); $l = gj_mm_kg($i['retiro'], $kg);
        if ($d) { $it['domicilio'] = $d[0]; $it['domicilio_qr'] = $d[1]; }
        if ($l) { $it['local'] = $l[0]; $it['local_qr'] = $l[1]; }
        if ($d || $l) { $it['qr_activo'] = ($d && $d[1] !== null) || ($l && $l[1] !== null); $hayQR = $hayQR || $it['qr_activo']; }
        $c['precios']['items'][$kg] = $it;
    }
    if ($i['formatos'] || $i['retiro']) $c['precios']['descuento'] = $hayQR;
    $c['_precios_mm'] = true;
    if (!empty($c['mrmatriz']['locales']) && !empty($i['q2loc'])) $c['_locales_mm'] = $i['locales'];
    // Horario: si MrMatriz lo informa, manda el de MrMatriz (Lunes a viernes / Sábado / Domingo) y su cierre por feriado
    $dias = []; $filas = [];
    foreach (array_slice($i['semana'] ?? [], 0, 3) as $n => [$t, $hrs]) {
        $r = gj_rango($hrs); foreach ([[1, 2, 3, 4, 5], [6], [0]][$n] as $d) $dias[$d] = $r;
        $filas[] = [$t, $hrs];
    }
    if (count($filas) === 3) {
        // si lunes a viernes y sábado tienen el mismo horario, se muestra como «Lunes a sábado»
        if ($filas[0][1] === $filas[1][1]) array_splice($filas, 0, 2, [['Lunes a sábado', $filas[0][1]]]);
        ksort($dias);
        $c['horario_mm'] = ['filas' => $filas, 'dias' => array_values($dias), 'cierre' => $i['cierre'] ?? null, 'abre' => (string)($i['abre'] ?? '')];
    }
    return $c;
}
/** Comunas del asistente: si MrMatriz tiene sectores, se usan esos (MrMatriz rechaza los que no conoce). */
function gj_comunas(array $c): array {
    if (gj_mm_activo($c)) { $i = gj_mm_info($c); if (!empty($i['ok']) && !empty($i['sectores'])) return $i['sectores']; }
    return array_values($c['reparto']['comunas']);
}
/** Envía un pedido a domicilio a MrMatriz. Devuelve ['ok'=>bool, 'id'=>N°, 'error'=>texto]. */
function gj_mm_enviar(array $c, array $p): array {
    if (!gj_mm_activo($c)) return ['ok' => false, 'error' => 'Conexión apagada'];
    if (($p['modo'] ?? '') !== 'domicilio') return ['ok' => false, 'error' => 'Retiro en local: no se envía'];
    $info = gj_mm_info($c);
    $forms = !empty($info['ok']) ? $info['formatos'] : [];
    $items = [];
    foreach ($p['items'] as $kg => $q) {
        $base = 'c' . $kg; $id = $base;
        $cand = array_values(array_filter($forms, fn($f) => $f['base'] === $base));
        if ($cand) { $g = array_values(array_filter($cand, fn($f) => $f['g'])); $id = ($g[0] ?? $cand[0])['id']; }
        $items[$id] = (int)$q;
    }
    $medio = ['Efectivo' => 'efectivo', 'Transferencia' => 'transferencia', 'Débito' => 'tarjeta', 'Crédito' => 'tarjeta'][$p['pago'] ?? ''] ?? 'efectivo';
    $ref = trim(implode(' · ', array_filter([(string)($p['ref'] ?? ''), in_array($p['pago'] ?? '', ['Débito', 'Crédito'], true) ? 'Paga con ' . $p['pago'] : '', 'Web Gas Don Miguel #' . $p['id']])));
    $calle = (string)($p['calle'] ?? ''); $num = (string)($p['num'] ?? '');
    if ($calle === '' || $num === '') { // pedidos antiguos con la dirección en una sola línea
        if (preg_match('/^(.*?)[\s#,]+(\d+[a-z]?)\b(.*)$/iu', (string)($p['dir'] ?? ''), $m)) {
            $calle = trim($m[1]); $num = $m[2]; $resto = trim($m[3], ' ,.');
            if (empty($p['depto']) && preg_match('/\b(?:depto|dpto|dep|departamento|casa|of|oficina)\.?\s*(?:n[°º]?\s*)?([a-z0-9-]{1,10})\b/iu', $resto, $d)) { $p['depto'] = $d[1]; $resto = trim(str_replace($d[0], '', $resto), ' ,.'); }
            $ref = trim($resto . ' · ' . $ref, ' ·');
        }
        else { $calle = (string)($p['dir'] ?? ''); $num = 's/n'; }
    }
    $body = ['q' => gj_mm_qr($c) === '2' ? '2' : '', 'items' => $items, 'nombre' => (string)($p['nombre'] ?? '') ?: 'Cliente web Gas Don Miguel', 'fono' => (string)($p['fono'] ?? ''),
        'calle' => mb_substr($calle, 0, 120), 'num' => mb_substr($num, 0, 12), 'depto' => mb_substr((string)($p['depto'] ?? ''), 0, 20), 'block' => '',
        'sector' => (string)($p['comuna'] ?? ''), 'ref' => mb_substr($ref, 0, 120), 'medio' => $medio, 'o' => 'link'];
    [$code, $j, $err] = gj_http_json('POST', gj_mm_api($c) . '?a=pw_pedir', $body, 12);
    if ($j && !empty($j['ok']) && !empty($j['id'])) return ['ok' => true, 'id' => (string)$j['id']];
    return ['ok' => false, 'error' => $j['error'] ?? ($err ?: "Error $code")];
}
/** Guarda en el pedido el resultado del envío a MrMatriz. */
function gj_mm_marcar(string $id, array $r): void {
    gj_pedidos_update(function (array &$l) use ($id, $r) {
        foreach ($l as &$p) if (($p['id'] ?? '') === $id) {
            $p['mm'] = $r['ok'] ? ['id' => $r['id'], 't' => date('Y-m-d H:i:s')] : ['error' => mb_substr((string)$r['error'], 0, 200), 't' => date('Y-m-d H:i:s')];
        }
    });
}
/** Link de la página «Pide tu gas» de MrMatriz (la misma del QR), para los botones «Hacer pedido». '' si no está conectado. */
function gj_pedir_url(array $c): string {
    if (!gj_mm_activo($c)) return '';
    return preg_replace('~/api/index\.php$~', '', gj_mm_api($c)) . '/pedir/?o=link' . (gj_mm_qr($c) === '2' ? '&q=2' : '');
}
