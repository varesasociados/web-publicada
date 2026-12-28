<?php
// Formulario de contacto: entrega el mensaje al despacho y contesta al cliente en su idioma.
// No guarda los mensajes en el servidor.
declare(strict_types=1);
mb_internal_encoding('UTF-8');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

const DESPACHO  = ['j.a.godoy@abogadosenpolonia.com']; // info@ es un alias de este buzón
const REMITENTE = 'info@abogadosenpolonia.com';

function fin(int $codigo, bool $ok): void { http_response_code($codigo); echo json_encode(['ok' => $ok]); exit; }
function linea(string $s, int $max): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $s) ?? ''), 0, $max); }
function campo(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) && mb_check_encoding($v, 'UTF-8') ? $v : ''; }
function cab(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }
function correo(string $para, string $asunto, string $texto, array $extra): bool {
    $c = array_merge(['From' => cab('Varés & Asociados') . ' <' . REMITENTE . '>', 'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'], $extra);
    // El asunto se parte en trozos cortos para respetar el límite de las cabeceras
    $a = implode("\r\n ", array_map('cab', preg_split('/(?<=\G.{20})(?=.)/us', $asunto) ?: [$asunto]));
    return mail($para, $a, chunk_split(base64_encode($texto)), $c, '-f' . REMITENTE);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); fin(405, false); }
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && parse_url($origen, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) fin(403, false);

// Trampas para robots: casilla invisible y envío en menos de tres segundos
if (campo('web') !== '' || (int) campo('t') < 3) fin(200, true);

$idioma  = in_array(campo('idioma'), ['es', 'pl', 'en'], true) ? campo('idioma') : 'es';
$nombre  = linea(campo('nombre'), 100);
$email   = trim(campo('email'));
$telefono = linea(campo('telefono'), 40);
if (!preg_match('/^[0-9+()\s.\/-]{6,40}$/', $telefono)) $telefono = ''; // opcional: si no parece un teléfono, se ignora
$mensaje = mb_substr(trim(str_replace("\0", '', campo('mensaje'))), 0, 10000);
if (preg_match('~https?:|www\.|://~i', $nombre)) fin(422, false);
if ($nombre === '' || $mensaje === '' || campo('acepta') !== '1' || strlen($email) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL)) fin(422, false);

// Límite: cinco envíos por hora desde la misma conexión (solo se guarda una huella, no la dirección)
$dir = sys_get_temp_dir() . '/vares-form';
if (!is_dir($dir)) @mkdir($dir, 0700);
$cupo = function (string $clave, int $max, int $seg) use ($dir): bool {
    $h = @fopen($dir . '/' . hash('sha256', $clave . __FILE__), 'c+'); if (!$h) return true;
    flock($h, LOCK_EX);
    $v = array_filter(explode(',', (string) stream_get_contents($h)), function ($x) use ($seg) { return (int) $x > time() - $seg; });
    $si = count($v) < $max; if ($si) $v[] = (string) time();
    ftruncate($h, 0); rewind($h); fwrite($h, implode(',', $v)); fclose($h); return $si;
};
if (!$cupo('ip' . ($_SERVER['REMOTE_ADDR'] ?? ''), 5, 3600)) fin(429, false);

// Asunto detectado: solo cambia una frase de la respuesta
$m = mb_strtolower($mensaje);
$tema = 'general';
foreach ([
    'detencion' => '/\bdeteni|\bdetuv|arrest|calabozo|euroorden|extradi|orden europea|zatrzyman|aresztowa|w areszcie|\bena\b|ekstradyc|detained|in custody|\bjail/u',
    'menores'   => '/sustracci[oó]n|(se ha llevado|se llev[oó]) a m[ií]s? hij|uprowadz|child abduct|abducted|porwan[iaey]+ (rodzicielsk|dzieck)/u',
    'inmueble'  => '/vivienda|inmueble|\bpiso\b|apartament|mieszkani|nieruchomo|\bdom(u|em)?\b|property|real estate|\bflat\b|\bhouse\b/u',
    'herencia'  => '/herencia|heredero|testament|spad(ek|ku|kow)|dziedzic|inherit|\bestate of\b/u',
    'deuda'     => '/impag|deuda|nos deben|me debe|factur|dłu(g|ż)|wierzytel|zapłat|unpaid|debt|invoice/u',
] as $k => $re) if (preg_match($re, $m)) { $tema = $k; break; }

$T = [
 'es' => ['tel' => '+34 636 111 444', 'as' => 'Hemos recibido su mensaje', 'sal' => "Estimado/a $nombre,",
  'ini' => 'gracias por escribirnos. Su mensaje ha llegado bien y lo leerá un abogado del despacho, que le contestará personalmente a esta misma dirección.',
  'docs' => 'Si tiene documentos relacionados con el asunto, puede enviarlos respondiendo a este correo.',
  'urg' => 'Si hay un plazo que vence pronto, díganoslo respondiendo a este correo e indique la fecha.',
  'fin' => 'En caso de dudas o preguntas, quedamos a su disposición en el teléfono %s.', 'des' => 'Atentamente,',
  'nota' => 'Este correo es un acuse de recibo automático y no contiene asesoramiento jurídico. Si usted no nos ha escrito, puede ignorarlo.',
  'detencion' => 'Por lo que nos cuenta, puede tratarse de una detención o de una orden de detención. En esos casos el tiempo cuenta: no espere a nuestra respuesta por escrito y llámenos ahora al %s.',
  'menores' => 'Por lo que nos cuenta, puede tratarse de un traslado de menores a otro país. En esos casos el tiempo cuenta: si es así, llámenos al %s.',
  'inmueble' => 'Vemos que su consulta tiene que ver con un inmueble. Si tiene prevista una firma o el pago de una señal, díganos la fecha.',
  'herencia' => 'Vemos que su consulta tiene que ver con una herencia. Nos ayudará saber la fecha del fallecimiento, el país en que residía la persona y dónde están los bienes.',
  'deuda' => 'Vemos que su consulta tiene que ver con una deuda. Nos ayudará conocer el importe, la fecha de vencimiento y los datos del deudor.'],
 'pl' => ['tel' => '+48 884 098 620', 'as' => 'Otrzymaliśmy Państwa wiadomość', 'sal' => 'Szanowni Państwo,',
  'ini' => 'dziękujemy za kontakt. Potwierdzamy otrzymanie wiadomości. Zapoznamy się z nią i odpowiemy osobiście na ten adres e-mail.',
  'docs' => 'Dokumenty dotyczące sprawy można przesłać w odpowiedzi na tę wiadomość.',
  'urg' => 'Jeżeli w sprawie biegnie termin, prosimy o podanie jego daty w odpowiedzi na tę wiadomość.',
  'fin' => 'W razie pytań lub wątpliwości pozostajemy do dyspozycji pod numerem telefonu %s.', 'des' => 'Z poważaniem',
  'nota' => 'Ta wiadomość jest automatycznym potwierdzeniem odbioru i nie stanowi porady prawnej. Jeżeli nie pisali Państwo do nas, prosimy ją zignorować.',
  'detencion' => 'Z treści wiadomości wynika, że sprawa może dotyczyć zatrzymania lub nakazu aresztowania. W takich sprawach liczy się czas: prosimy nie czekać na odpowiedź pisemną i od razu zadzwonić pod numer %s.',
  'menores' => 'Z treści wiadomości wynika, że sprawa może dotyczyć wywiezienia dziecka za granicę. W takich sprawach liczy się czas: jeżeli tak jest, prosimy o telefon pod numer %s.',
  'inmueble' => 'Widzimy, że sprawa dotyczy nieruchomości. Jeżeli planowane jest podpisanie umowy lub wpłata zadatku, prosimy o podanie daty.',
  'herencia' => 'Widzimy, że sprawa dotyczy spadku. Pomocne będą: data śmierci, kraj zamieszkania zmarłej osoby oraz miejsce położenia majątku.',
  'deuda' => 'Widzimy, że sprawa dotyczy należności. Pomocne będą: kwota, termin płatności oraz dane dłużnika.'],
 'en' => ['tel' => '+48 884 098 620', 'as' => 'We have received your message', 'sal' => "Dear $nombre,",
  'ini' => 'thank you for writing to us. Your message has arrived safely. A lawyer from the firm will read it and reply to you personally at this address.',
  'docs' => 'If you have any documents about the matter, you can send them by replying to this email.',
  'urg' => 'If a deadline is approaching, please reply to this email and tell us the date.',
  'fin' => 'If you have any questions, you can reach us by phone on %s.', 'des' => 'Yours sincerely,',
  'nota' => 'This email is an automatic acknowledgement and does not contain legal advice. If you did not write to us, please ignore it.',
  'detencion' => 'From what you tell us, this may involve an arrest or an arrest warrant. Time matters in these cases: please do not wait for our written reply and call us now on %s.',
  'menores' => 'From what you tell us, this may involve a child being taken to another country. Time matters in these cases: if so, please call us on %s.',
  'inmueble' => 'We see that your enquiry concerns a property. If a signing or a deposit payment is planned, please tell us the date.',
  'herencia' => 'We see that your enquiry concerns an inheritance. It will help us to know the date of death, the country where the person lived and where the assets are.',
  'deuda' => 'We see that your enquiry concerns a debt. It will help us to know the amount, the due date and the details of the debtor.'],
][$idioma];

$urgente = $tema === 'detencion' || $tema === 'menores';
$etq = ['general' => 'Consulta', 'detencion' => 'URGENTE: posible detención', 'menores' => 'URGENTE: posible sustracción de menores', 'inmueble' => 'Inmueble', 'herencia' => 'Herencia', 'deuda' => 'Deuda'][$tema];
$cuerpo = "Nombre: $nombre\nCorreo: $email\n" . ($telefono !== '' ? "Teléfono: $telefono\n" : '') . "Idioma de la página: " . strtoupper($idioma) . "\nTema detectado: $etq\n\n$mensaje\n\n--\nEnviado desde el formulario de abogadosenpolonia.com. Al responder, el correo va directamente al cliente.\n";
$entregado = false;
foreach (DESPACHO as $d)
    $entregado = correo($d, "[Web] $etq: $nombre", $cuerpo, ['Reply-To' => $email] + ($urgente ? ['X-Priority' => '1'] : [])) || $entregado;
if (!$entregado) fin(500, false);

// Respuesta al cliente: como mucho dos al día a la misma dirección, y nunca repite su mensaje
if ($cupo('mail' . strtolower($email), 2, 86400) && $cupo('total', 60, 3600)) {
    $p = [$T['sal'], $T['ini']];
    if ($tema !== 'general') $p[] = sprintf($T[$tema], $T['tel']);
    if (!$urgente) { $p[] = $T['docs']; $p[] = $T['urg']; }
    $p[] = sprintf($T['fin'], $T['tel']);
    $p[] = $T['des'] . "\n\nVarés & Asociados\nwww.abogadosenpolonia.com";
    $p[] = $T['nota'];
    correo($email, $T['as'], implode("\n\n", $p) . "\n", ['Reply-To' => 'j.a.godoy@abogadosenpolonia.com', 'Auto-Submitted' => 'auto-replied', 'X-Auto-Response-Suppress' => 'All']);
}
fin(200, true);
