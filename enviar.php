<?php
// Caso enviado desde tuexequatur.com: lo entrega al despacho con los documentos adjuntos y confirma al cliente.
// No guarda nada en el servidor.
declare(strict_types=1);
mb_internal_encoding('UTF-8');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
const DESPACHO = 'j.a.godoy@abogadosenpolonia.com';
const INTERNO  = 'info@abogadosenpolonia.com'; // remite el aviso interno; mismo servidor de correo
const PUBLICO  = 'info@tuexequatur.com';       // remite la confirmación al cliente
const TIPOS = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'heic' => 'image/heic', 'heif' => 'image/heif', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

function fin(int $c, bool $ok): void { http_response_code($c); echo json_encode(['ok' => $ok]); exit; }
function linea(string $s, int $max): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $s) ?? ''), 0, $max); }
function texto(string $s, int $max): string { return mb_substr(trim(preg_replace('/[^\P{C}\n]+/u', '', str_replace("\r", '', $s)) ?? ''), 0, $max); }
function campo(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) && mb_check_encoding($v, 'UTF-8') ? $v : ''; }
function cab(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }
function asunto(string $s): string { return implode("\r\n ", array_map('cab', preg_split('/(?<=\G.{20})(?=.)/us', $s) ?: [$s])); }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); fin(405, false); }
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && parse_url($origen, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) fin(403, false);
if (campo('web') !== '' || (campo('t') !== '' && (int) campo('t') < 3)) fin(200, true);

$idioma = in_array(campo('idioma'), ['es', 'en', 'fr', 'de', 'ru'], true) ? campo('idioma') : 'es';
$nombre = linea(campo('nombre'), 100); $email = trim(campo('email')); $otra = linea(campo('otra'), 100);
if ($nombre === '' || $otra === '' || campo('acepta') !== '1' || preg_match('~https?:|www\.|://~i', $nombre) || strlen($email) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL)) fin(422, false);

$dir = sys_get_temp_dir() . '/exq-form'; if (!is_dir($dir)) @mkdir($dir, 0700);
$cupo = function (string $clave, int $max, int $seg) use ($dir): bool {
    $h = @fopen($dir . '/' . hash('sha256', $clave . __FILE__), 'c+'); if (!$h) return true;
    flock($h, LOCK_EX);
    $v = array_filter(explode(',', (string) stream_get_contents($h)), function ($x) use ($seg) { return (int) $x > time() - $seg; });
    $si = count($v) < $max; if ($si) $v[] = (string) time();
    ftruncate($h, 0); rewind($h); fwrite($h, implode(',', $v)); fclose($h); return $si;
};
if (!$cupo('ip' . ($_SERVER['REMOTE_ADDR'] ?? ''), 6, 3600)) fin(429, false);

// Documentos: si uno falla no se pierde el envío, pero se avisa al despacho y al cliente
$adj = []; $mal = []; $peso = 0; $d = $_FILES['doc'] ?? null;
if (is_array($d) && is_array($d['name'])) foreach ($d['name'] as $i => $n) {
    if (count($adj) >= 20) break;
    $n = linea((string) $n, 90); $n = preg_replace('~[\\\\/:*?"<>|]+~u', '-', $n); $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
    if ($d['error'][$i] !== UPLOAD_ERR_OK || !isset(TIPOS[$ext]) || !is_uploaded_file($d['tmp_name'][$i]) || ($peso += $d['size'][$i]) > 20 * 1048576) { $mal[] = $n; continue; }
    $adj[] = [$n, TIPOS[$ext], $d['tmp_name'][$i]];
}
$L = "Nombre: $nombre\nCorreo: $email\nTeléfono: " . (linea(campo('telefono'), 40) ?: '(no lo ha dado)') . "\nOtra parte: $otra\nIdioma: " . strtoupper($idioma)
   . "\n\nRESPUESTAS DEL COMPROBADOR\n" . (texto(campo('caso'), 1500) ?: '(no lo ha usado)') . "\n\nMENSAJE\n" . (texto(campo('mensaje'), 4000) ?: '(sin mensaje)')
   . "\n\nDOCUMENTOS: " . count($adj) . "\n" . implode("\n", array_map(function ($a) { return '- ' . $a[0]; }, $adj))
   . ($mal ? "\n\nNO HAN LLEGADO, hay que pedírselos:\n- " . implode("\n- ", $mal) : '')
   . "\n\n--\nEnviado desde tuexequatur.com. Al responder, el correo va directamente al cliente.\n";
$b = 'exq' . bin2hex(random_bytes(12));
$m = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($L));
foreach ($adj as $a) $m .= "--$b\r\nContent-Type: {$a[1]}\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment;\r\n filename*=UTF-8''" . rawurlencode($a[0]) . "\r\n\r\n" . chunk_split(base64_encode((string) file_get_contents($a[2])));
$m .= "--$b--\r\n";
if (!mail(DESPACHO, asunto("[Exequátur] $nombre"), $m, ['From' => cab('tuexequatur.com') . ' <' . INTERNO . '>', 'Reply-To' => $email, 'MIME-Version' => '1.0', 'Content-Type' => "multipart/mixed; boundary=\"$b\""], '-f' . INTERNO)) fin(500, false);
unset($m);

$T = [
 'es' => ['Hemos recibido su caso', "Estimado/a $nombre,", 'hemos recibido su solicitud sobre el reconocimiento en España de su resolución extranjera. La revisaremos y le contestaremos a esta misma dirección.', 'Nos han llegado %d documentos.', 'Estos archivos no han llegado bien: %s. Puede mandarlos respondiendo a este correo.', 'Si le falta algún documento, puede enviarlo respondiendo a este correo.', 'En caso de dudas o preguntas, quedamos a su disposición en el teléfono +34 636 111 444.', 'Atentamente,', 'Este correo es un acuse de recibo automático. No supone la aceptación del encargo ni contiene asesoramiento jurídico. Si usted no nos ha escrito, puede ignorarlo.'],
 'en' => ['We have received your case', "Dear $nombre,", 'we have received your request about the recognition of your foreign decision in Spain. We will review it and reply to this address.', 'Documents received: %d.', 'These files did not arrive properly: %s. You can send them by replying to this email.', 'If any document is missing, you can send it by replying to this email.', 'If you have any questions, please call us on +34 636 111 444.', 'Yours sincerely,', 'This is an automatic acknowledgement. It does not mean that we have accepted the case and does not contain legal advice. If you did not write to us, please ignore it.'],
 'fr' => ['Nous avons bien reçu votre dossier', 'Madame, Monsieur,', "nous avons bien reçu votre demande concernant la reconnaissance de votre décision étrangère en Espagne. Nous l'examinerons et vous répondrons à cette adresse.", 'Documents reçus : %d.', "Ces fichiers ne sont pas bien arrivés : %s. Vous pouvez les envoyer en répondant à cet e-mail.", "S'il manque un document, vous pouvez l'envoyer en répondant à cet e-mail.", 'Pour toute question, vous pouvez nous appeler au +34 636 111 444.', 'Cordialement,', "Ceci est un accusé de réception automatique. Il ne vaut pas acceptation du dossier et ne contient pas de conseil juridique. Si vous ne nous avez pas écrit, ignorez ce message."],
 'de' => ['Wir haben Ihren Fall erhalten', "Guten Tag, $nombre,", 'wir haben Ihre Anfrage zur Anerkennung Ihrer ausländischen Entscheidung in Spanien erhalten. Wir prüfen sie und antworten an diese Adresse.', 'Erhaltene Unterlagen: %d.', 'Diese Dateien sind nicht richtig angekommen: %s. Sie können sie als Antwort auf diese E-Mail schicken.', 'Falls noch Unterlagen fehlen, können Sie sie als Antwort auf diese E-Mail schicken.', 'Bei Fragen erreichen Sie uns telefonisch unter +34 636 111 444.', 'Mit freundlichen Grüßen', 'Dies ist eine automatische Eingangsbestätigung. Sie bedeutet nicht, dass wir das Mandat angenommen haben, und enthält keine Rechtsberatung. Falls Sie uns nicht geschrieben haben, ignorieren Sie diese Nachricht bitte.'],
 'ru' => ['Мы получили ваше дело', "Здравствуйте, $nombre!", 'Мы получили ваш запрос о признании в Испании иностранного решения. Мы изучим его и ответим на этот адрес.', 'Получено документов: %d.', 'Эти файлы не дошли: %s. Вы можете прислать их в ответ на это письмо.', 'Если какого-то документа не хватает, пришлите его в ответ на это письмо.', 'Если у вас есть вопросы, звоните по телефону +34 636 111 444.', 'С уважением,', 'Это автоматическое подтверждение получения. Оно не означает, что мы приняли дело, и не содержит юридической консультации. Если вы нам не писали, не обращайте внимания на это письмо.'],
][$idioma];
if ($cupo('mail' . strtolower($email), 2, 86400) && $cupo('total', 60, 3600)) {
    $p = [$T[1], $T[2]]; if ($adj) $p[] = sprintf($T[3], count($adj)); $p[] = $mal ? sprintf($T[4], implode(', ', $mal)) : $T[5];
    $p[] = $T[6]; $p[] = $T[7] . "\n\nVarés & Asociados\nwww.tuexequatur.com"; $p[] = $T[8];
    mail($email, asunto($T[0]), chunk_split(base64_encode(implode("\n\n", $p) . "\n")), ['From' => cab('Varés & Asociados') . ' <' . PUBLICO . '>', 'Reply-To' => PUBLICO, 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64', 'Auto-Submitted' => 'auto-replied', 'X-Auto-Response-Suppress' => 'All'], '-f' . PUBLICO);
}
fin(200, true);
