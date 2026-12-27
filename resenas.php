<?php
// Envía peticiones de reseña a clientes del despacho. Solo acepta textos firmados con la clave del despacho,
// con uno de los dos enlaces de reseña y ningún otro, y una sola vez por persona. Deja copia en el buzón de Juan Antonio.
declare(strict_types=1);
mb_internal_encoding('UTF-8');
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow'); header('Referrer-Policy: no-referrer');
const CLAVE = '9WrWVdPzmo009RdjlO1+TUlDEzmY6EzJ0PQEZD13KtU='; // clave pública: comprueba la firma, no permite firmar
const BUZON = 'j.a.godoy@abogadosenpolonia.com';
const ENLACES = ['https://g.page/r/CTxfoICMCvJ2EBM/review', 'https://g.page/r/CUMRuiS8cXUWEBM/review'];
const FIRMA = "\n\nJuan Antonio Godoy\nAbogado del Ilustre Colegio de Madrid\nCzłonek Izby Adwokackiej w Warszawie\n\nVarés & Asociados\nAbogados en Polonia | Adwokaci w Hiszpanii\nabogadosenpolonia.com\n";
const MAX_DIA = 6;

function fin(int $c, string $t): void { http_response_code($c); header('Content-Type: text/plain; charset=utf-8'); echo $t, "\n"; exit; }
function campo(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(str_replace(["\r\n", "\r"], "\n", $v)) : ''; }
function cab(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }
function asunto(string $s): string { return implode("\r\n ", array_map('cab', preg_split('/(?<=\G.{20})(?=.)/us', $s) ?: [$s])); }
function envia(string $para, string $as, string $t): bool {
    return mail($para, asunto($as), chunk_split(base64_encode($t)), ['From' => cab('Juan Antonio Godoy Varés') . ' <' . BUZON . '>', 'Reply-To' => BUZON,
        'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'], '-f' . BUZON);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Content-Type: text/html; charset=utf-8');
    exit('<!DOCTYPE html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Uso interno</title><form method="post" autocomplete="off"><p><label>Para <input name="para" size="50"></label><p><label>Asunto <input name="asunto" size="70"></label><p><label>Sello <input name="sello"></label><p><label>Texto<br><textarea name="texto" rows="22" cols="90"></textarea></label><p><label>Firma <input name="firma" size="100"></label><p><button>Enviar</button></form></html>');
}
if (!function_exists('sodium_crypto_sign_verify_detached')) fin(500, 'falta sodium en el servidor');
$para = strtolower(campo('para')); $as = campo('asunto'); $t = campo('texto'); $sello = campo('sello');
$f = base64_decode(strtr(campo('firma'), '-_', '+/'), true);
if (!is_string($f) || strlen($f) !== SODIUM_CRYPTO_SIGN_BYTES || !sodium_crypto_sign_verify_detached($f, "resena1\n$para\n$as\n$sello\n$t", base64_decode(CLAVE))) fin(403, 'firma no válida: algún dato no coincide');
if (!ctype_digit($sello) || abs(time() - (int) $sello) > 7200) fin(403, 'firma caducada');
if (!filter_var($para, FILTER_VALIDATE_EMAIL) || preg_match('/\n/', $as) || $as === '' || mb_strlen($as) > 120 || mb_strlen($t) < 80 || mb_strlen($t) > 2500) fin(422, 'datos no válidos');
preg_match_all('~(?:https?://|www\.)\S+~iu', $t, $m);
if (count($m[0]) !== 1 || !in_array($m[0][0], ENLACES, true)) fin(422, 'solo se admite un enlace de reseña');

$dir = __DIR__ . '/.estado/resenas'; if (!is_dir($dir) && !@mkdir($dir, 0700, true)) fin(500, 'no se puede llevar el registro');
$l = fopen("$dir/turno", 'c'); if (!$l || !flock($l, LOCK_EX)) fin(500, 'no se puede llevar el registro');
$prueba = $para === BUZON; $marca = "$dir/" . hash('sha256', 'resena|' . $para);
if (!$prueba) {
    if (is_file($marca)) fin(409, 'ya se le había enviado');
    $hoy = count(array_filter(glob("$dir/*") ?: [], function ($x) { return basename($x) !== 'turno' && filemtime($x) > time() - 86400; }));
    if ($hoy >= MAX_DIA) fin(429, 'límite diario alcanzado');
    if (file_put_contents($marca, gmdate('c')) === false) fin(500, 'no se puede llevar el registro');
}
if (!envia($para, $as, $t . FIRMA)) { if (!$prueba) @unlink($marca); fin(500, 'el servidor no ha aceptado el correo'); }
$copia = $prueba || envia(BUZON, '[Copia] ' . $as, "Enviado a $para\n\n" . $t . FIRMA);
fin(200, 'enviado' . ($copia ? '' : ', sin copia'));
