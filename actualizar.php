<?php
// Recoge la última versión de la web desde el almacén público y la instala en esta carpeta.
// No recibe datos ni usa contraseñas: siempre instala lo mismo, venga de quien venga la llamada.
declare(strict_types=1);
@set_time_limit(180); ignore_user_abort(true);
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
const REPO = 'varesasociados/web-publicada';
const CADA = 300; // segundos mínimos entre comprobaciones
const PHP_PERMITIDOS = ['enviar.php', 'actualizar.php'];

function baja(string $url): ?string {
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 4, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'web-vares']);
        $r = curl_exec($c); $ok = $r !== false && curl_getinfo($c, CURLINFO_HTTP_CODE) === 200; curl_close($c);
        return $ok ? (string) $r : null;
    }
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 120, 'user_agent' => 'web-vares']]));
    return $r === false ? null : $r;
}
function borra(string $d): void {
    if (!is_dir($d) || is_link($d)) return;
    foreach (array_diff((array) scandir($d), ['.', '..']) as $f) { $p = "$d/$f"; is_dir($p) && !is_link($p) ? borra($p) : @unlink($p); }
    @rmdir($d);
}
function lista(string $d, string $pre = ''): array {
    $o = []; if (!is_dir($d)) return $o;
    foreach (array_diff((array) scandir($d), ['.', '..']) as $f) { if (is_dir("$d/$f")) $o = array_merge($o, lista("$d/$f", "$pre$f/")); else $o[] = "$pre$f"; }
    return $o;
}

$raiz = __DIR__; $est = $raiz . '/.estado'; if (!is_dir($est)) mkdir($est, 0700);
$l = fopen("$est/turno", 'c+'); if (!$l || !flock($l, LOCK_EX | LOCK_NB)) exit("ocupado\n");
clearstatcache(); $ult = (int) stream_get_contents($l); if (time() - $ult < CADA) exit("al día\n");
ftruncate($l, 0); rewind($l); fwrite($l, (string) time()); fflush($l);

$v = baja('https://raw.githubusercontent.com/' . REPO . '/main/version.txt?t=' . time()); $v = trim((string) $v);
if (!preg_match('/^[0-9a-f]{12,64}$/', $v)) exit("sin conexión con el almacén\n");
if ($v === trim((string) @file_get_contents("$est/version"))) exit("al día $v\n");

$zip = baja('https://codeload.github.com/' . REPO . '/zip/refs/heads/main'); if ($zip === null) exit("no se ha podido descargar\n");
$tmp = $est . '/tmp'; borra($tmp); mkdir($tmp, 0700); file_put_contents("$tmp/w.zip", $zip); unset($zip);
$z = new ZipArchive(); if ($z->open("$tmp/w.zip") !== true) { borra($tmp); exit("descarga dañada\n"); }
$z->extractTo("$tmp/w"); $z->close();
$or = (glob("$tmp/w/*", GLOB_ONLYDIR) ?: [''])[0];
if (trim((string) @file_get_contents("$or/version.txt")) !== $v || !is_file("$or/paginas/es.html") || !is_file("$or/.htaccess")) { borra($tmp); exit("versión incompleta\n"); }
$hay = lista($or); $n = 0;
usort($hay, function ($a, $b) { return [strpos($a, 'assets/') !== 0, $a] <=> [strpos($b, 'assets/') !== 0, $b]; }); // primero estilos y fotos
foreach ($hay as $f) {
    if ($f === 'README.md' || strpos($f, '.git') === 0 || strpos($f, '.estado') === 0) continue;
    if (preg_match('/\.(php\d?|phtml|phar)$/i', $f) && !in_array($f, PHP_PERMITIDOS, true)) continue;
    $d = "$raiz/$f"; if (is_file($d) && filesize($d) === filesize("$or/$f") && md5_file($d) === md5_file("$or/$f")) continue;
    if (!is_dir(dirname($d))) mkdir(dirname($d), 0755, true);
    if (!copy("$or/$f", "$d.nuevo") || !chmod("$d.nuevo", 0644) || !rename("$d.nuevo", $d)) { borra($tmp); exit("no se ha podido escribir $f\n"); }
    $n++;
}
foreach (['paginas'] as $c) foreach (lista("$raiz/$c") as $f) if (!in_array("$c/$f", $hay, true)) @unlink("$raiz/$c/$f");
file_put_contents("$est/version", $v); borra($tmp);
echo "instalada $v, $n archivos\n";
