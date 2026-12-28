<?php
// Primer contacto desde child-abduction-poland-lawyer.com: avisa al despacho, con el plazo ya calculado, y contesta a quien escribe en su idioma.
// No guarda nada en el servidor. Compatible con PHP 7.2.
declare(strict_types=1);
mb_internal_encoding('UTF-8'); date_default_timezone_set('Europe/Warsaw');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
const DESPACHO = ['j.a.godoy@abogadosenpolonia.com']; // para que llegue a alguien más, añadir aquí su dirección
const REMITENTE = 'info@abogadosenpolonia.com';
const WEB = 'https://www.child-abduction-poland-lawyer.com';

function fin(int $c, bool $ok): void { http_response_code($c); echo json_encode(['ok' => $ok]); exit; }
function linea(string $s, int $max): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]+/u', ' ', $s) ?? ''), 0, $max); }
function texto(string $s, int $max): string { return mb_substr(trim(preg_replace('/[^\P{C}\n]+/u', '', str_replace("\r", '', $s)) ?? ''), 0, $max); }
function campo(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) && mb_check_encoding($v, 'UTF-8') ? $v : ''; }
function cab(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }
function correo(string $para, string $asunto, string $texto, string $de, array $extra): bool {
    $a = implode("\r\n ", array_map('cab', preg_split('/(?<=\G.{20})(?=.)/us', $asunto) ?: [$asunto]));
    return mail($para, $a, chunk_split(base64_encode($texto)), array_merge(['From' => cab($de) . ' <' . REMITENTE . '>', 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'], $extra), '-f' . REMITENTE);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Allow: POST'); fin(405, false); }
$origen = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origen !== '' && parse_url($origen, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')) fin(403, false);
if (campo('web') !== '' || (int) campo('t') < 3) fin(200, true); // robots

$idioma = in_array(campo('idioma'), ['en', 'es', 'fr', 'it', 'pt', 'de', 'pl'], true) ? campo('idioma') : 'en';
$nombre = linea(campo('nombre'), 100); $email = trim(campo('email')); $otro = linea(campo('otro'), 100); $tel = linea(campo('telefono'), 40);
if ($nombre === '' || campo('acepta') !== '1' || preg_match('~https?:|www\.|://~i', $nombre) || strlen($email) > 200 || !filter_var($email, FILTER_VALIDATE_EMAIL)) fin(422, false);

$dir = sys_get_temp_dir() . '/menores-form'; if (!is_dir($dir)) @mkdir($dir, 0700);
$cupo = function (string $clave, int $max, int $seg) use ($dir): bool { // solo se guarda una huella, no la dirección
    $h = @fopen($dir . '/' . hash('sha256', $clave . __FILE__), 'c+'); if (!$h) return true;
    flock($h, LOCK_EX);
    $v = array_filter(explode(',', (string) stream_get_contents($h)), function ($x) use ($seg) { return (int) $x > time() - $seg; });
    $si = count($v) < $max; if ($si) $v[] = (string) time();
    ftruncate($h, 0); rewind($h); fwrite($h, implode(',', $v)); fclose($h); return $si;
};
if (!$cupo('ip' . ($_SERVER['REMOTE_ADDR'] ?? ''), 5, 3600)) fin(429, false);

// Respuestas del comprobador. Se traducen aquí: el aviso llega siempre en español
$el = function (string $k, array $o): string { $v = campo($k); return $v !== '' && ctype_digit($v) && isset($o[(int) $v]) ? $o[(int) $v] : ''; };
$desde = linea(campo('c_de'), 60); $donde = $el('c_a', ['Polonia', 'España', 'Otro sitio, o no lo sabe']); $edad = $el('c_ed', ['Menos de 16 años', '16 o más']);
$acuerdo = $el('c_ac', ['Nada: no dio permiso', 'Solo una visita o vacaciones', 'ACEPTÓ el traslado', 'No está seguro']);
$derechos = $el('c_dr', ['Patria potestad compartida', 'Los reconoce una sentencia', 'SOLO visitas', 'No lo sabe']);
$norma = ['eu' => 'Convenio de La Haya de 1980 y Reglamento (UE) 2019/1111', 'h' => 'Convenio de La Haya de 1980', 'x' => 'COMPROBAR si el Convenio está en vigor entre los dos países', 'o' => 'El menor no está en Polonia ni en España, o no se sabe', 's' => 'NO es internacional: el menor está en el país donde vivía'][campo('c_via')] ?? '';
$dias = null; $limite = null; $f = DateTimeImmutable::createFromFormat('!Y-m-d', campo('c_fe'));
if ($f && $f->format('Y-m-d') === campo('c_fe') && $f <= new DateTimeImmutable('today') && $f->format('Y') >= '2005') {
    $limite = $f->modify('+1 year'); $dias = (int) (new DateTimeImmutable('today'))->diff($limite)->format('%r%a');
}
$usado = $desde !== '' && $donde !== ''; $cubre = $usado && $edad !== '16 o más' && campo('c_via') !== 's';
$prio = !$cubre || $dias === null ? '' : ($dias <= 0 ? 'Más de un año' : ($dias <= 60 ? "URGENTE, quedan $dias días" : ($dias >= 335 ? 'URGENTE, reciente' : "quedan $dias días")));

$L = "Nombre: $nombre\nCorreo: $email\nTeléfono: " . ($tel ?: '(no lo ha dado)') . "\nIdioma: " . strtoupper($idioma) . "\nOtro progenitor: " . ($otro ?: '(no lo ha dado: pedirlo antes de estudiar el caso)');
if ($usado) $L .= "\n\nCASO\nVivía en: $desde\nEstá en: $donde\nEdad: $edad\nTraslado, o fecha en que debía volver: " . ($f && $limite ? $f->format('d.m.Y') : '(sin fecha válida)')
    . "\nAcuerdo previo: $acuerdo\nDerechos: $derechos\nNormas: $norma"
    . ($cubre && $limite ? "\n\nPLAZO DE UN AÑO (art. 12 del Convenio): " . ($dias > 0 ? 'presentar en el tribunal antes del ' . $limite->format('d.m.Y') . ". Quedan $dias días." : 'pasó el ' . $limite->format('d.m.Y') . '. La otra parte podrá alegar la integración del menor.') : '');
else $L .= "\n\nCASO\n(no ha usado el comprobador, o ha preferido no enviar las respuestas)";
$L .= "\n\nMENSAJE\n" . (texto(campo('mensaje'), 4000) ?: '(sin mensaje)')
    . "\n\nANTES DE CONTESTAR\n1. Comprobar que no hay conflicto de intereses con el otro progenitor.\n2. El plazo sale de lo que ha contestado el cliente: confirmarlo con él.\n3. Ya ha recibido un acuse de recibo con la lista de documentos.\n\n--\nEnviado desde child-abduction-poland-lawyer.com. Al responder, el correo va directamente al cliente.\n";
$as = '[Menores] ' . ($prio !== '' ? "$prio · " : '') . ($usado ? "$desde a $donde · " : '') . $nombre; $ok = false;
foreach (DESPACHO as $d) $ok = correo($d, $as, $L, 'Web de sustracción de menores', ['Reply-To' => $email] + (strpos($prio, 'URGENTE') === 0 ? ['X-Priority' => '1', 'Importance' => 'high'] : [])) || $ok;
if (!$ok) fin(500, false);

$T = [
 'en' => ['We have received your message', "Dear $nombre,", 'we have received your message. We will read it, check that we have no conflict of interest and reply to this address.',
  'According to the date you gave us, the application should reach the court before %s. Please check that date and tell us if it is not correct.', 'According to the date you gave us, more than a year has passed. It is still possible to apply, but it is important not to wait any longer.',
  "Meanwhile, these are the documents worth gathering:\n- the child's birth certificate\n- your passport or identity card\n- any court decision or agreement on custody or contact\n- proof of where the child lived: school, doctor, address\n- tickets and messages about the trip and the agreed return", 'Please do not send them yet: we will ask you for them once we have confirmed that we can act. And do not agree in writing to the child staying without talking to a lawyer.', 'You can see the full list and the first steps here: ',
  'If the child has just been taken, or you have any questions, please call +48 884 098 620.', 'Yours sincerely,', 'This is an automatic acknowledgement. It is not legal advice and does not mean that we have accepted the case. If you did not write to us, please ignore it.', '/first-steps/'],
 'es' => ['Hemos recibido su mensaje', "Estimado/a $nombre,", 'hemos recibido su mensaje. Lo leeremos, comprobaremos que no tenemos un conflicto de intereses y le contestaremos a esta misma dirección.',
  'Según la fecha que nos ha dado, la solicitud debería llegar al tribunal antes del %s. Compruebe la fecha y díganos si no es correcta.', 'Según la fecha que nos ha dado, ha pasado más de un año. Todavía se puede pedir el regreso, pero es importante no esperar más.',
  "Mientras tanto, estos son los documentos que conviene reunir:\n- el certificado de nacimiento del niño\n- su DNI o pasaporte\n- cualquier sentencia o acuerdo sobre custodia o visitas\n- pruebas de dónde vivía el niño: colegio, médico, empadronamiento\n- billetes y mensajes sobre el viaje y la vuelta acordada", 'No nos los mande todavía: se los pediremos cuando le confirmemos que podemos llevar el caso. Y no acepte por escrito que el niño se quede sin hablar con un abogado.', 'La lista completa y los primeros pasos están aquí: ',
  'Si acaban de llevarse al niño, o en caso de dudas o preguntas, quedamos a su disposición en el teléfono +34 636 111 444.', 'Atentamente,', 'Este correo es un acuse de recibo automático. No contiene asesoramiento jurídico ni supone la aceptación del caso. Si usted no nos ha escrito, puede ignorarlo.', '/espanol/primeros-pasos/'],
 'fr' => ['Nous avons bien reçu votre message', 'Madame, Monsieur,', "nous avons bien reçu votre message. Nous le lirons, nous vérifierons que nous n'avons pas de conflit d'intérêts et nous vous répondrons à cette adresse.",
  "D'après la date que vous avez indiquée, la demande devrait parvenir au tribunal avant le %s. Vérifiez cette date et dites-nous si elle n'est pas exacte.", "D'après la date que vous avez indiquée, plus d'un an s'est écoulé. Il est encore possible de demander le retour, mais il est important de ne plus attendre.",
  "En attendant, voici les documents à réunir :\n- l'acte de naissance de l'enfant\n- votre passeport ou carte d'identité\n- toute décision ou tout accord sur la garde ou les visites\n- des preuves du lieu où vivait l'enfant : école, médecin, domicile\n- les billets et messages sur le voyage et le retour prévu", "Ne nous les envoyez pas encore : nous vous les demanderons après avoir confirmé que nous pouvons agir. Et n'acceptez pas par écrit que l'enfant reste sans parler à un avocat.", 'La liste complète et les premières démarches sont ici : ',
  "Si l'enfant vient d'être emmené, ou pour toute question, appelez-nous au +48 884 098 620.", 'Cordialement,', "Ceci est un accusé de réception automatique. Il ne contient pas de conseil juridique et ne vaut pas acceptation de l'affaire. Si vous ne nous avez pas écrit, ignorez ce message.", '/francais/premieres-demarches/'],
 'it' => ['Abbiamo ricevuto il suo messaggio', "Gentile $nombre,", 'abbiamo ricevuto il suo messaggio. Lo leggeremo, verificheremo che non ci sia un conflitto di interessi e le risponderemo a questo indirizzo.',
  'In base alla data che ci ha indicato, la domanda dovrebbe arrivare al tribunale prima di questa data: %s. Controlli la data e ci dica se non è corretta.', 'In base alla data che ci ha indicato, è passato più di un anno. Si può ancora chiedere il ritorno, ma è importante non aspettare oltre.',
  "Nel frattempo, questi sono i documenti da raccogliere:\n- il certificato di nascita del bambino\n- il suo passaporto o la carta d'identità\n- ogni decisione o accordo su affidamento o visite\n- prove di dove viveva il bambino: scuola, medico, residenza\n- biglietti e messaggi sul viaggio e sul ritorno concordato", 'Non ce li invii ancora: glieli chiederemo dopo averle confermato che possiamo assisterla. E non accetti per iscritto che il bambino resti senza parlare con un avvocato.', "L'elenco completo e i primi passi sono qui: ",
  'Se il bambino è appena stato portato via, o per qualsiasi domanda, ci chiami al +48 884 098 620 (inglese, spagnolo, francese o polacco).', 'Cordiali saluti,', 'Questa è una conferma automatica di ricezione. Non contiene consulenza legale e non significa che abbiamo accettato il caso. Se non ci ha scritto lei, la ignori.', '/italiano/primi-passi/'],
 'pt' => ['Recebemos a sua mensagem', "Caro/a $nombre,", 'recebemos a sua mensagem. Vamos lê-la, verificar que não temos um conflito de interesses e responder para este endereço.',
  'De acordo com a data que nos indicou, o pedido deveria chegar ao tribunal antes de %s. Verifique a data e diga-nos se não estiver correta.', 'De acordo com a data que nos indicou, já passou mais de um ano. Ainda é possível pedir o regresso, mas é importante não esperar mais.',
  "Entretanto, estes são os documentos que convém reunir:\n- a certidão de nascimento da criança\n- o seu passaporte ou cartão de cidadão\n- qualquer decisão ou acordo sobre guarda ou visitas\n- provas de onde vivia a criança: escola, médico, morada\n- bilhetes e mensagens sobre a viagem e o regresso combinado", 'Ainda não os envie: pedi-los-emos quando confirmarmos que podemos aceitar o caso. E não aceite por escrito que a criança fique sem falar com um advogado.', 'A lista completa e os primeiros passos estão aqui: ',
  'Se acabaram de levar a criança, ou se tiver dúvidas, ligue-nos para +48 884 098 620 (espanhol, inglês, francês ou polaco).', 'Com os melhores cumprimentos,', 'Este e-mail é um aviso de receção automático. Não contém aconselhamento jurídico nem significa que aceitámos o caso. Se não nos escreveu, pode ignorá-lo.', '/portugues/primeiros-passos/'],
 'de' => ['Wir haben Ihre Nachricht erhalten', "Guten Tag $nombre,", 'wir haben Ihre Nachricht erhalten. Wir lesen sie, stellen sicher, dass kein Interessenkonflikt besteht, und antworten Ihnen an diese Adresse.',
  'Nach dem Datum, das Sie angegeben haben, sollte der Antrag vor dem %s bei Gericht eingehen. Bitte prüfen Sie das Datum und sagen Sie uns, wenn es nicht stimmt.', 'Nach dem Datum, das Sie angegeben haben, ist mehr als ein Jahr vergangen. Die Rückgabe kann noch beantragt werden, aber Sie sollten nicht länger warten.',
  "In der Zwischenzeit sollten Sie diese Unterlagen zusammenstellen:\n- die Geburtsurkunde des Kindes\n- Ihren Reisepass oder Personalausweis\n- alle Entscheidungen oder Vereinbarungen zu Sorgerecht oder Umgang\n- Nachweise, wo das Kind gelebt hat: Schule, Arzt, Meldebescheinigung\n- Tickets und Nachrichten über die Reise und die vereinbarte Rückkehr", 'Bitte schicken Sie sie noch nicht: Wir bitten Sie darum, sobald wir bestätigt haben, dass wir den Fall übernehmen können. Und stimmen Sie nicht schriftlich zu, dass das Kind bleibt, ohne mit einem Anwalt zu sprechen.', 'Die vollständige Liste und die ersten Schritte finden Sie hier: ',
  'Wurde das Kind gerade erst mitgenommen oder haben Sie Fragen, rufen Sie uns bitte an: +48 884 098 620 (Englisch, Spanisch, Französisch oder Polnisch).', 'Mit freundlichen Grüßen', 'Dies ist eine automatische Eingangsbestätigung. Sie enthält keine Rechtsberatung und bedeutet nicht, dass wir den Fall angenommen haben. Wenn Sie uns nicht geschrieben haben, können Sie sie ignorieren.', '/deutsch/erste-schritte/'],
 'pl' => ['Otrzymaliśmy Państwa wiadomość', 'Szanowni Państwo,', 'otrzymaliśmy wiadomość. Przeczytamy ją, sprawdzimy, czy nie ma konfliktu interesów, i odpowiemy na ten adres.',
  'Według podanej daty wniosek powinien trafić do sądu przed dniem %s. Prosimy sprawdzić tę datę i dać nam znać, jeżeli jest inna.', 'Według podanej daty minął ponad rok. Nadal można wystąpić o powrót dziecka, ale nie należy dłużej czekać.',
  "Tymczasem warto zebrać:\n- akt urodzenia dziecka\n- paszport lub dowód osobisty\n- orzeczenia i porozumienia o opiece lub kontaktach\n- potwierdzenie, gdzie dziecko mieszkało: szkoła, lekarz, zameldowanie\n- bilety i wiadomości o wyjeździe i uzgodnionym powrocie", 'Prosimy jeszcze ich nie wysyłać: poprosimy o nie, gdy potwierdzimy, że możemy poprowadzić sprawę. Prosimy też nie zgadzać się na piśmie na pozostanie dziecka bez rozmowy z adwokatem.', 'Pełna lista i pierwsze kroki: ',
  'Jeżeli dziecko wywieziono przed chwilą, a także w razie pytań lub wątpliwości, pozostajemy do dyspozycji pod numerem telefonu +48 884 098 620.', 'Z poważaniem', 'To automatyczne potwierdzenie odbioru. Nie zawiera porady prawnej i nie oznacza przyjęcia sprawy. Jeżeli to nie Państwo do nas pisali, prosimy zignorować tę wiadomość.', '/polski/pierwsze-kroki/'],
][$idioma];
if ($cupo('mail' . strtolower($email), 2, 86400) && $cupo('total', 60, 3600)) {
    $p = [$T[1], $T[2]]; if ($cubre && $limite) $p[] = $dias > 0 ? sprintf($T[3], $limite->format($idioma === 'en' ? 'j F Y' : 'd.m.Y')) : $T[4];
    array_push($p, $T[5], $T[6], $T[7] . WEB . $T[11], $T[8], $T[9] . "\n\nVarés & Asociados\nwww.child-abduction-poland-lawyer.com", $T[10]);
    correo($email, $T[0], implode("\n\n", $p) . "\n", 'Varés & Asociados', ['Reply-To' => REMITENTE, 'Auto-Submitted' => 'auto-replied', 'X-Auto-Response-Suppress' => 'All']);
}
fin(200, true);
