<?php
// Expedientes de polanddocuments.com: recibe la solicitud, avisa al despacho y al cliente, y guarda solo una ficha mínima.
// Las copias de pasaportes y los certificados se envían por correo y nunca se guardan en el servidor. Compatible con PHP 7.2.
declare(strict_types=1);
mb_internal_encoding('UTF-8'); date_default_timezone_set('Europe/Warsaw');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
define('DATOS', __DIR__ . '/.datos'); // Los datos de cobro están en cobro.json, que se sube a mano al servidor y nunca pasa por el almacén público.
define('COBRO', json_decode((string) @file_get_contents(__DIR__ . '/cobro.json'), true) ?: []); define('C', COBRO + json_decode((string) file_get_contents(__DIR__ . '/config.json'), true));
const REMITENTE = 'info@abogadosenpolonia.com';
const PASOS = ['recibida', 'pago', 'poder', 'presentado', 'listo', 'traduccion', 'enviado', 'cerrado'];

function fin(int $c, array $r): void { http_response_code($c); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
function no(int $c, string $m = ''): void { fin($c, ['ok' => false, 'error' => $m]); }
function linea($s, int $max = 160): string { return is_string($s) && mb_check_encoding($s, 'UTF-8') ? mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $s)), 0, $max) : ''; }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? $v : ''; }
function cab(string $s): string { $o = []; foreach (preg_split('/(?<=\G.{18})(?=.)/us', $s) ?: [$s] as $t) $o[] = '=?UTF-8?B?' . base64_encode($t) . '?='; return implode("\r\n ", $o); }
function correo(string $para, string $asunto, string $texto, array $adj = [], string $resp = REMITENTE, bool $auto = false): bool {
    $l = 'vd' . bin2hex(random_bytes(12));
    $c = ['From' => '=?UTF-8?B?' . base64_encode('Varés & Asociados') . '?= <' . REMITENTE . '>', 'Reply-To' => $resp, 'MIME-Version' => '1.0', 'Content-Type' => "multipart/mixed; boundary=\"$l\""];
    if ($auto) $c['Auto-Submitted'] = 'auto-generated';
    $b = "--$l\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texto . "\n"));
    foreach ($adj as $n => $a) $b .= "--$l\r\nContent-Type: {$a[0]}; name=\"$n\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"$n\"\r\n\r\n" . chunk_split(base64_encode($a[1]));
    return mail($para, cab($asunto), $b . "--$l--\r\n", $c, '-f' . REMITENTE);
}
function archivo(string $k, bool $soloPdf = false): ?array {
    $f = $_FILES[$k] ?? null; if (!$f || !is_string($f['tmp_name'] ?? null) || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 6000000 || !is_uploaded_file($f['tmp_name'])) return null;
    $d = (string) file_get_contents($f['tmp_name']);
    if (strncmp($d, '%PDF-', 5) === 0) return ['application/pdf', $d, 'pdf'];
    if ($soloPdf) return null;
    if (strncmp($d, "\xFF\xD8\xFF", 3) === 0) return ['image/jpeg', $d, 'jpg'];
    if (strncmp($d, "\x89PNG\r\n\x1A\n", 8) === 0) return ['image/png', $d, 'png'];
    return null;
}
function carpeta(): void { if (is_dir(DATOS)) return; mkdir(DATOS, 0700); file_put_contents(DATOS . '/.htaccess', "Require all denied\n"); }
function ruta(string $h): string { return DATOS . "/$h.json"; }
function lee(string $h): ?array { $r = preg_match('/^[0-9a-f]{64}$/', $h) ? @file_get_contents(ruta($h)) : false; return $r === false ? null : json_decode($r, true); }
function guarda(string $h, array $r): void { $t = ruta($h) . '.' . bin2hex(random_bytes(4)); if (file_put_contents($t, json_encode($r, JSON_UNESCAPED_UNICODE)) === false || !rename($t, ruta($h))) no(500, 'guardar'); chmod(ruta($h), 0600); }
function todos(): array { $o = []; foreach (glob(DATOS . '/*.json') ?: [] as $f) { $h = basename($f, '.json'); $r = lee($h); if ($r) $o[$h] = $r; } return $o; }
function borraFicha(string $h): void { @unlink(ruta($h)); @unlink(DATOS . "/$h.pdf"); }
function maestra(): string { $f = DATOS . '/maestra'; $l = fopen($f, 'c+'); flock($l, LOCK_EX); $k = trim((string) stream_get_contents($l)); if ($k === '') { $k = bin2hex(random_bytes(20)); fwrite($l, $k); fflush($l); chmod($f, 0600); } fclose($l); return $k; }
function cupo(string $clave, int $max, int $seg): bool {
    $h = @fopen(DATOS . '/cupo_' . hash('sha256', $clave), 'c+'); if (!$h) return true; flock($h, LOCK_EX);
    $v = array_filter(explode(',', (string) stream_get_contents($h)), function ($x) use ($seg) { return (int) $x > time() - $seg; });
    $si = count($v) < $max; if ($si) $v[] = (string) time(); ftruncate($h, 0); rewind($h); fwrite($h, implode(',', $v)); fclose($h); return $si;
}
function pon(string $t, array $o): string { return (string) preg_replace_callback('/\{(\w+)\}/', function ($m) use ($o) { return $o[$m[1]] ?? ''; }, $t); }
function base(): string { $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['SERVER_PORT'] ?? '') === '443' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; return C['web'] !== '' ? C['web'] : ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? ''); }
// Escribe al cliente en su idioma
function avisa(array $r, string $que, array $adj = [], string $falta = '', string $cola = ''): bool {
    $L = $r['lang']; $t = C['correos'][$L]; $p = $r['pago'] === 'revolut' ? '   ' . C['revolut'] : '   ' . C['titular'] . "\n   IBAN: " . C['iban'] . "\n   BIC: " . C['bic'];
    $o = ['ref' => $r['ref'], 'imp' => (string) $r['precio'], 'pago' => $p, 'dir' => C['direccion'], 'url' => base() . "/$L/" . 'expediente#' . $r['clave'], 'plazo' => $r['plazo'], 'destino' => $r['destino'], 'falta' => $falta, 'via' => $t[empty($r['mensajeria']) ? 'via_c' : 'via_m'], 'ape' => $r['apellidos'], 'nota' => ''];
    $krs = $r['servicio'] === 'krs'; if (($r['formato'] ?? '') === 'tra' && isset($t[$que . '_tra'])) $que .= '_tra'; elseif ($krs && isset($t[$que . '_krs'])) $que .= '_krs';
    return correo($r['email'], $t[$que][0] . ' (' . $r['ref'] . ')', ($krs ? $t['hola'] : pon($t[$r['sexo'] === 'm' ? 'sal_m' : 'sal_f'], $o)) . "\n\n" . pon($t[$que][1], $o) . "\n\n" . $t['pie'] . "\n\n" . $t['acuse'] . ($cola !== '' ? "\n\n----------\n\n" . $cola : ''), $adj, REMITENTE, true);
}
function publica(array $r): array { return ['ok' => true, 'ref' => $r['ref'], 'servicio' => $r['servicio'], 'formato' => $r['formato'] ?? '', 'precio' => $r['precio'], 'pago' => $r['pago'], 'trad' => $r['trad'], 'estados' => $r['estados'], 'escaneo' => $r['escaneo'], 'revolut' => C['revolut'], 'titular' => C['titular'], 'iban' => C['iban'], 'bic' => C['bic'], 'direccion' => C['direccion']]; }

// Aviso a la abogada de Varsovia, en polaco. Nunca lleva el precio ni el enlace de gestión, que lo muestra.
function varsovia(string $asunto, string $texto, array $adj = []): bool { return C['varsovia'] === '' || correo((string) base64_decode(C['varsovia']), "[Poland Documents] $asunto", $texto, $adj, C['despacho'][0], true); }
function resumen(array $d, bool $ap, bool $tr, bool $me): string {
    $e = ['empresa' => 'Podmiot', 'numKRS' => 'Numer KRS lub NIP', 'nombre' => 'Imiona', 'apellidos' => 'Nazwisko', 'apellidoNac' => 'Nazwisko rodowe', 'pesel' => 'PESEL', 'fecha' => 'Data urodzenia', 'sexo' => 'Płeć', 'lugar' => 'Miejsce urodzenia', 'paisNac' => 'Kraj urodzenia', 'nacionalidad' => 'Obywatelstwo', 'padre' => 'Imię ojca', 'madre' => 'Imię matki', 'madreNac' => 'Nazwisko rodowe matki', 'tipoDoc' => 'Rodzaj dokumentu', 'numero' => 'Numer dokumentu', 'paisDoc' => 'Kraj wydania dokumentu', 'autoridad' => 'Organ wydający', 'relacion' => 'Wnioskodawca jest', 'aNombre' => 'Osoba, której dotyczy akt', 'aConyuge' => 'Współmałżonek', 'aFecha' => 'Data zdarzenia', 'aLugar' => 'Miejsce zdarzenia', 'pais' => 'Kraj, w którym dokument będzie użyty', 'calle' => 'Ulica i numer', 'cp' => 'Kod pocztowy', 'ciudad' => 'Miejscowość', 'provincia' => 'Prowincja', 'paisRes' => 'Kraj zamieszkania', 'email' => 'E-mail', 'tel' => 'Telefon', 'lang' => 'Język klienta'];
    $v = ['tipoDoc' => ['pas' => 'paszport', 'dni' => 'dowód osobisty'], 'sexo' => ['m' => 'mężczyzna', 'f' => 'kobieta'], 'relacion' => ['tit' => 'osobą, której dotyczy akt', 'con' => 'współmałżonkiem', 'asc' => 'zstępnym (dzieckiem lub wnukiem)', 'des' => 'wstępnym (rodzicem lub dziadkiem)', 'her' => 'rodzeństwem'], 'lang' => ['es' => 'hiszpański', 'en' => 'angielski', 'pl' => 'polski', 'fr' => 'francuski', 'de' => 'niemiecki']];
    $krk = $d['servicio'] === 'krk'; $x = 'Dokument: ' . ($d['servicio'] === 'krs' ? 'papierowy odpis ' . ($d['formato'] === 'pel' ? 'pełny' : 'aktualny') . ' z KRS (z pieczęcią i podpisem)' : ($krk ? 'zaświadczenie z Krajowego Rejestru Karnego' : (['wie' => 'odpis skrócony wielojęzyczny', 'skr' => 'odpis skrócony', 'zup' => 'odpis zupełny'][$d['formato']] . ' aktu ' . ['nac' => 'urodzenia', 'mat' => 'małżeństwa', 'def' => 'zgonu'][$d['acto']]))) . "\nApostille: " . ($ap ? 'tak' : 'nie') . "\nTłumaczenie przysięgłe na hiszpański: " . ($tr ? 'tak' : 'nie') . "\nWysyłka: " . ($me ? 'KURIEREM' : 'przesyłką poleconą') . "\n\n";
    foreach ($e as $k => $n) if ($d[$k] !== '' && !($krk && $k === 'relacion')) $x .= "$n: " . ($v[$k][$d[$k]] ?? (strncmp($k, 'pais', 4) === 0 || $k === 'nacionalidad' ? (C['paises_pl'][$d[$k]] ?? $d[$k]) : $d[$k])) . "\n";
    return $x;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); no(405); }
$or = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($or !== '' && parse_url($or, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) no(403);
carpeta(); $a = is_string($_GET['a'] ?? null) ? $_GET['a'] : ''; $ip = $_SERVER['REMOTE_ADDR'] ?? '';

if ($a === 'apoderada') { if (!cupo("ap$ip", 60, 3600)) no(429); fin(200, json_decode((string) base64_decode(C['ap']), true)); }
if ($a === 'cobro') { // solo para adwokaciwhiszpanii.pl: se le pregunta a esa web si la petición es suya
    $n = post('n'); if (!preg_match('/^[0-9a-f]{32}$/', $n) || !cupo("cobro$ip", 30, 3600)) no(403);
    $c = curl_init('https://www.adwokaciwhiszpanii.pl/zamowienie.php?pase=' . $n); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]); $v = curl_exec($c); curl_close($c);
    if ($v !== 'si' || empty(COBRO['iban'])) no(403); fin(200, ['ok' => true, 'iban' => C['iban'], 'bic' => C['bic'], 'revolut' => C['revolut'], 'titular' => C['titular']]);
}
if ($a === 'nueva') {
    if (C['abierta'] && empty(C['iban'])) no(503, 'cobro');
    if (!C['abierta'] && !(C['prueba'] !== '' && hash_equals(C['prueba'], hash('sha256', post('prueba'))))) no(503, 'cerrada');
    if (post('web') !== '' || (int) post('t') < 5) no(422, 'robot');
    if (!cupo("nueva$ip", 6, 3600) || !cupo('nuevas', 80, 86400)) no(429);
    if (post('c1') !== '1' || post('c2') !== '1') no(422, 'condiciones');
    $e = json_decode(post('datos'), true); if (!is_array($e)) no(422, 'datos');
    $d = []; foreach (['lang', 'servicio', 'acto', 'formato', 'pais', 'nacionalidad', 'nombre', 'apellidos', 'apellidoNac', 'pesel', 'fecha', 'sexo', 'lugar', 'paisNac', 'padre', 'madre', 'madreNac', 'tipoDoc', 'numero', 'paisDoc', 'autoridad', 'relacion', 'aNombre', 'aConyuge', 'aFecha', 'aLugar', 'calle', 'cp', 'ciudad', 'provincia', 'paisRes', 'email', 'tel', 'pago', 'empresa', 'numKRS'] as $k) $d[$k] = linea($e[$k] ?? '');
    $krk = $d['servicio'] === 'krk'; $krs = $d['servicio'] === 'krs'; $tra = $krs && $d['formato'] === 'tra'; if ($tra) $d['pais'] = $d['paisRes']; $ap = !$tra && !empty($e['apostilla']); $tr = !$krs && !empty($e['trad']) && $d['pais'] === 'ES'; $me = !$tra && !empty($e['mens']) && in_array($d['paisRes'], C['ue'], true);
    $oblig = $krs ? ['nombre', 'apellidos', 'calle', 'cp', 'ciudad', 'tel', 'empresa'] : array_merge(['nombre', 'apellidos', 'fecha', 'lugar', 'numero', 'calle', 'cp', 'ciudad', 'tel'], $krk ? ['padre', 'madre', 'madreNac'] : ['aNombre', 'aFecha', 'aLugar']); foreach ($oblig as $k) if ($d[$k] === '') no(422, $k);
    foreach ($krs ? ['pais', 'paisRes'] : ['pais', 'nacionalidad', 'paisNac', 'paisDoc', 'paisRes'] as $k) if (!preg_match('/^[A-Z]{2}$/', $d[$k]) || $d[$k] === 'XX') no(422, $k);
    if (!isset(C['correos'][$d['lang']]) || !in_array($d['servicio'], ['krk', 'usc', 'krs'], true) || (!$krs && !in_array($d['sexo'], ['m', 'f'], true)) || !in_array($d['pago'], ['revolut', 'transferencia'], true) || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) no(422, 'valores');
    if ($krs && !in_array($d['formato'], ['akt', 'pel', 'tra'], true) || ($tra && $d['lang'] !== 'es')) no(422, 'tipo');
    if (!$krk && !$krs && (!in_array($d['acto'], ['nac', 'mat', 'def'], true) || !in_array($d['formato'], ['wie', 'skr', 'zup'], true) || !in_array($d['relacion'], ['tit', 'con', 'asc', 'des', 'her'], true))) no(422, 'acta');
    if (!$krs && (!preg_match('/^\d{4}-\d\d-\d\d$/', $d['fecha']) || $d['fecha'] > date('Y-m-d', strtotime('-18 years')))) no(422, 'edad');
    $of = $po = $id = null; if (!$krs) { $of = archivo('oficial', true); $po = archivo('poder', true); $id = archivo('d1'); } if (!$krs && (!$of || !$po || !$id)) no(422, 'archivos');
    $P = C['precio']; $precio = $tra ? $P['krs_tra'] : $P[$d['servicio']] + ($ap ? $P[$krs ? 'ap_krs' : 'apostilla'] : 0) + ($tr ? $P['trad'] : 0) + ($me ? $P['mens'] : 0) + (in_array($d['paisRes'], C['europa'], true) ? 0 : $P['lejos']);
    $clave = bin2hex(random_bytes(16)); $h = hash('sha256', $clave); $ref = strtoupper($d['servicio']) . date('-ymd-') . strtoupper(bin2hex(random_bytes(2)));
    $r = ['ref' => $ref, 'clave' => $clave, 'lang' => $d['lang'], 'sexo' => $d['sexo'], 'nombre' => $d['nombre'], 'apellidos' => $d['apellidos'], 'email' => $d['email'], 'servicio' => $d['servicio'], 'empresa' => $d['empresa'], 'numKRS' => $d['numKRS'], 'acto' => $d['acto'], 'formato' => $d['formato'], 'apostilla' => $ap, 'trad' => $tr, 'mensajeria' => $me, 'precio' => $precio, 'pago' => $d['pago'], 'plazo' => mb_strtolower(mb_substr(linea(post('plazo'), 200), 0, 1)) . mb_substr(linea(post('plazo'), 200), 1),
        'destino' => "{$d['nombre']} {$d['apellidos']}\n{$d['calle']}\n{$d['cp']} {$d['ciudad']}" . ($d['provincia'] !== '' ? " ({$d['provincia']})" : '') . "\n" . (C['paises'][$d['paisRes']] ?? $d['paisRes']), 'estados' => ['recibida' => time()] + ($krs ? ['poder' => time()] : []), 'cond' => C['cond_ver'], 'acepta' => time(), 'escaneo' => 0, 'avisos' => 0, 'creado' => time(), 'fin' => 0];
    guarda($h, $r); if ($po) { file_put_contents(DATOS . "/$h.pdf", $po[1]); chmod(DATOS . "/$h.pdf", 0600); }
    $N = "{$d['nombre']} {$d['apellidos']}"; $tasas = $krs ? '- ' . ($d['formato'] === 'pel' ? 60 : 30) . " PLN, Centralna Informacja KRS\n  Opłata za odpis z KRS, {$d['empresa']}" : ($krk ? "- 30 PLN, Ministerstwo Sprawiedliwości, 77 1010 1010 0400 1922 3100 0000\n  Opłata za wydanie zaświadczenia KRK, $N" : '- ' . ($d['formato'] === 'zup' ? 33 : 22) . " PLN, Centrum Obsługi Podatnika, 21 1030 1508 0000 0005 5000 0070\n  Opłata skarbowa za odpis aktu, {$d['aNombre']}");
    if (!$krs) $tasas .= "\n- 17 PLN, Centrum Obsługi Podatnika, 21 1030 1508 0000 0005 5000 0070\n  Opłata od pełnomocnictwa dla adw. " . json_decode((string) base64_decode(C['ap']), true)['gen'] . " od $N"; if ($ap) $tasas .= "\n- 60 PLN, Centrum Obsługi Podatnika, 21 1030 1508 0000 0005 5000 0070\n  Opłata za apostille, $N";
    $x = "Nueva solicitud $ref\n\nGestionar el expediente:\n" . base() . '/gestion#' . maestra() . ".$ref\n\nServicio: " . ($krs ? 'Registro mercantil (KRS), ' . ($tra ? 'PDF GRATUITO CON TRADUCCIÓN AL ESPAÑOL, por correo electrónico' : 'extracto en papel ' . ($d['formato'] === 'pel' ? 'completo' : 'actual')) : ($krk ? 'Antecedentes penales (KRK)' : "Registro Civil, {$d['acto']}, {$d['formato']}")) . "\nApostilla: " . ($ap ? 'sí' : 'no') . "\nTraducción jurada al español: " . ($tr ? 'sí' : 'no') . "\nEnvío: " . ($me ? 'MENSAJERÍA (60 EUR, incluidos en el precio)' : 'correo certificado') . "\nPrecio: $precio EUR, por {$d['pago']}\n\n";
    foreach ($d as $k => $v) if ($v !== '' && !in_array($k, ['servicio', 'pago', 'acto', 'formato'], true)) $x .= "$k: $v\n";
    $x .= "\nTasas:\n" . ($tra ? '- Ninguna' : $tasas) . "\n\n" . ($tra ? 'Cuando llegue el pago: descargar el extracto actual en https://wyszukiwarka-krs.ms.gov.pl/, traducirlo al español, revisarlo y adjuntarlo en un único PDF en la página de gestión. El cliente lo recibe al pulsar "Hecho". Para que Claude lo prepare, pásele esta referencia con el nombre o el número de la sociedad.' : ($krs ? 'No hacen falta poder ni documentos del cliente. Pedir el extracto en papel, con sello y firma, cuando esté el pago.' : "Adjuntos: impreso oficial listo para firmar, poder sin firmar y copias del cliente. No presentar hasta tener el pago y el original del poder."));
    $ad = $krs ? [] : ["{$ref}_impreso_oficial.pdf" => $of, "{$ref}_poder_sin_firmar.pdf" => $po]; foreach ($krs ? [] : ['d1', 'd2', 'd3'] as $i => $k) { $f = $k === 'd1' ? $id : archivo($k); if ($f) $ad["{$ref}_documento_" . ($i + 1) . ".{$f[2]}"] = $f; }
    $ok = false; foreach (C['despacho'] as $m) $ok = correo($m, "[Poland Documents] $ref: $N", $x, $ad, $d['email']) || $ok;
    if (!$ok) { borraFicha($h); no(500, 'correo'); }
    if (!$tra) varsovia("$ref: $N", "Nowe zlecenie $ref\n\nKlient złożył zamówienie na poniższy dokument.\n\n" . resumen($d, $ap, $tr, $me) . "\nOpłaty urzędowe:\n$tasas\n\n" . ($krs ? 'Pełnomocnictwo nie jest potrzebne. Prosimy poczekać na osobną wiadomość o wpływie płatności, a następnie wystąpić o odpis papierowy z pieczęcią i podpisem.' : "W załączeniu: gotowy formularz do podpisu, pełnomocnictwo (jeszcze niepodpisane) i kopie dokumentów klienta.\n\nProszę jeszcze nie składać wniosku. Osobna wiadomość przyjdzie, gdy oryginał pełnomocnictwa będzie na miejscu i sprawa będzie gotowa do złożenia."), $ad);
    $q = C['correos'][$d['lang']]; $s = $q['nom']; $li = '- ' . ($krk ? $s['krk'] : ($krs ? $s['krs'] : $s[$d['acto']]) . ': ' . $s[$d['formato']]); foreach (['apostilla' => $ap, 'trad' => $tr, 'mens' => $me] as $k => $v) if ($v) $li .= "\n- " . $s[$k];
    avisa($r, 'recibida', $po ? ["$ref.pdf" => $po] : [], '', pon($q['resumen'], ['lineas' => $li, 'imp' => (string) $precio, 'desis' => base() . $q['desis_url'], 'ver' => C['cond_ver']]) . $q['cond']);
    fin(200, ['ok' => true, 'clave' => $clave, 'ref' => $ref]);
}
if ($a === 'consulta' || $a === 'desistir') {
    if (post('web') !== '' || (int) post('t') < 3) no(422, 'robot'); if (!cupo("con$ip", 5, 3600) || !cupo('consultas', 60, 86400)) no(429);
    $L = isset(C['correos'][post('lang')]) ? post('lang') : 'en'; $n = linea(post('nombre')); $m = linea(post('email')); if ($n === '' || !filter_var($m, FILTER_VALIDATE_EMAIL)) no(422, 'valores');
    if ($a === 'consulta') {
        $x = mb_substr(trim(str_replace("\r", '', post('mensaje'))), 0, 4000); if ($x === '' || !mb_check_encoding($x, 'UTF-8')) no(422, 'mensaje'); $ok = false;
        foreach (C['despacho'] as $z) $ok = correo($z, '[Poland Documents] Consulta de ' . $n, "Página: " . linea(post('pagina')) . "\nIdioma: $L\nNombre: $n\nDespacho o empresa: " . linea(post('org')) . "\nCorreo: $m\n\n$x", [], $m) || $ok;
        if (!$ok) no(500); fin(200, ['ok' => true]);
    }
    $ref = strtoupper(linea(post('ref'), 30)); if ($ref === '') no(422, 'ref'); $cu = date('d.m.Y, H:i') . ' (Warszawa)'; $q = C['correos'][$L]; $nota = 'No coincide con ningún expediente: compruébelo a mano.'; $caso = null;
    foreach (todos() as $h => $r) if ($r['ref'] === $ref && strcasecmp($r['email'], $m) === 0) { $caso = $r; $r['desistido'] = $r['desistido'] ?? time(); guarda($h, $r); $nota = 'Pedido del ' . date('d.m.Y', $r['creado']) . '. El expediente queda parado en la página de gestión.'; }
    $ok = correo($m, $q['desis'][0] . " ($ref)", $q['hola'] . "\n\n" . pon($q['desis'][1], ['nom' => $n, 'ref' => $ref, 'cuando' => $cu]) . "\n\n" . $q['pie'], [], REMITENTE, true); $av = false;
    foreach (C['despacho'] as $z) $av = correo($z, "[Poland Documents] DESISTIMIENTO $ref", "$n ($m) desiste del contrato $ref. Recibido el $cu.\n$nota\n\nHay que contestar y devolver lo que corresponda en 14 días.", [], $m) || $av;
    if ($caso) varsovia("$ref: STOP", "Klient odstąpił od umowy $ref ($cu). Prosimy wstrzymać wszystkie czynności w tej sprawie do odwołania.");
    if (!$ok && !$av) no(500); fin(200, ['ok' => true]);
}
if ($a === 'ver' || $a === 'pdf' || $a === 'firmado') {
    if (!cupo("ver$ip", 200, 3600)) no(429);
    $h = hash('sha256', post('clave')); $r = lee($h); if (!$r) no(404);
    if ($a === 'ver') fin(200, publica($r));
    if ($a === 'pdf') { $f = DATOS . "/$h.pdf"; if (!is_file($f)) no(404); header('Content-Type: application/pdf'); readfile($f); exit; }
    if (!cupo("sube$h", 8, 86400)) no(429); $f = archivo('archivo'); if (!$f) no(422);
    $ok = false; foreach (C['despacho'] as $m) $ok = correo($m, "[Poland Documents] {$r['ref']}: autorización firmada (escaneo)", "{$r['nombre']} {$r['apellidos']} ha subido la autorización firmada. Falta el original por correo.\n\n" . base() . '/gestion#' . maestra() . ".{$r['ref']}", ["{$r['ref']}_poder_firmado.{$f[2]}" => $f], $r['email']) || $ok;
    varsovia("{$r['ref']}: skan pełnomocnictwa", "{$r['nombre']} {$r['apellidos']}: klient przesłał skan podpisanego pełnomocnictwa (w załączeniu). Czekamy jeszcze na oryginał.", ["{$r['ref']}_poder_firmado.{$f[2]}" => $f]);
    if (!$ok) no(500); $r['escaneo'] = time(); guarda($h, $r); fin(200, publica($r));
}
if ($a === 'lista' || $a === 'paso' || $a === 'reanudar') {
    if (!hash_equals(maestra(), post('maestra'))) { if (!cupo("mal$ip", 10, 3600)) no(429); no(403); }
    $t = todos();
    if ($a === 'reanudar') foreach ($t as $h => $r) if ($r['ref'] === post('ref')) { unset($r['desistido']); guarda($h, $r); $t[$h] = $r; }
    if ($a === 'paso') {
        $h = ''; foreach ($t as $k => $r) if ($r['ref'] === post('ref')) $h = $k; if ($h === '') no(404); $r = $t[$h]; $p = post('paso'); if (!empty($r['desistido'])) no(422, 'El cliente ha desistido: el expediente está parado.');
        if (!in_array($p, PASOS, true) || isset($r['estados'][$p]) || ($p === 'traduccion' && !$r['trad'])) no(422, 'paso');
        if (in_array($p, ['presentado', 'listo', 'traduccion', 'enviado', 'cerrado'], true) && !isset($r['estados']['pago'], $r['estados']['poder'])) no(422, 'Falta el pago o el original del poder.');
        $ad = []; if ($p === 'listo' || $p === 'traduccion') { $f = archivo('archivo', true); if (!$f) no(422, 'Adjunte el PDF.'); $ad["{$r['ref']}_$p.pdf"] = $f; }
        if (!avisa($r, $p, $ad)) no(500, 'No se ha podido enviar el correo.');
        if (($r['formato'] ?? '') !== 'tra' && (($p === 'pago' && isset($r['estados']['poder'])) || ($p === 'poder' && isset($r['estados']['pago'])))) varsovia("{$r['ref']}: można składać", "{$r['nombre']} {$r['apellidos']}: " . ($r['servicio'] === 'krs' ? 'płatność wpłynęła' : 'oryginał pełnomocnictwa już jest') . " i sprawa jest gotowa. Można składać wniosek {$r['ref']}" . ($r['apostilla'] ? ', a następnie wystąpić o apostille' : '') . '.');
        $r['estados'][$p] = time(); if ($p === 'cerrado') $r['fin'] = time(); if ($p === 'poder') @unlink(DATOS . "/$h.pdf"); guarda($h, $r); $t[$h] = $r;
    }
    $o = []; foreach ($t as $r) { unset($r['clave']); $o[] = $r; } usort($o, function ($x, $y) { return $y['creado'] <=> $x['creado']; });
    fin(200, ['ok' => true, 'lista' => $o]);
}
if ($a === 'tic') { // tareas automáticas: recordatorios a los 3 y 10 días, y borrado de fichas
    $l = fopen(DATOS . '/tic', 'c+'); if (!$l || !flock($l, LOCK_EX | LOCK_NB)) fin(200, ['ok' => true]); if (time() - (int) stream_get_contents($l) < 3600) fin(200, ['ok' => true]); ftruncate($l, 0); rewind($l); fwrite($l, (string) time()); fflush($l);
    foreach (todos() as $h => $r) {
        $dias = (time() - $r['creado']) / 86400; $pagado = isset($r['estados']['pago']);
        if (($r['fin'] && time() - $r['fin'] > 90 * 86400) || (!$pagado && $dias > 90) || (!empty($r['desistido']) && time() - $r['desistido'] > 90 * 86400)) { borraFicha($h); continue; }
        if (!empty($r['desistido'])) continue;
        $f = []; $q = C['correos'][$r['lang']]; if (!$pagado) $f[] = pon($q['falta_pago'], ['imp' => (string) $r['precio']]); if (!$r['escaneo'] && !isset($r['estados']['poder'])) $f[] = $q['falta_poder'];
        if ($f && $r['avisos'] < 2 && $dias >= ($r['avisos'] ? 10 : 3)) { $r['avisos']++; guarda($h, $r); avisa($r, 'recordatorio', [], implode("\n", $f)); }
    }
    foreach (glob(DATOS . '/cupo_*') ?: [] as $f) if (filemtime($f) < time() - 2 * 86400) @unlink($f);
    fin(200, ['ok' => true]);
}
no(404);
