<?php
/* KMS Anfrageformular: nimmt die Anfrage der Website (JSON) entgegen und schickt sie per E-Mail.
   Empfänger und Absender hier anpassen. Der Absender muss ein Postfach der eigenen Domain sein,
   sonst lehnt der Strato-Mailserver den Versand ab. */
$EMPFAENGER = 'info@kms.koeln';
$ABSENDER   = 'info@kms.koeln';

header('Content-Type: application/json; charset=utf-8');

function antwort($code, $ok) {
  http_response_code($code);
  echo json_encode(['ok' => $ok]);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') antwort(405, false);

$data = json_decode(file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($data)) antwort(400, false);

$labels = [
  'objekt' => 'Objektart', 'einheiten' => 'Anzahl Einheiten', 'standort' => 'Standort',
  'verwaltung' => 'Aktuelle Verwaltung', 'zeitpunkt' => 'Gewünschter Start', 'name' => 'Name',
  'telefon' => 'Telefon', 'email' => 'E-Mail', 'nachricht' => 'Nachricht', 'einwilligung' => 'Einwilligung Datenschutz',
];
$f = [];
foreach ($labels as $k => $label) {
  $v = isset($data[$k]) && is_string($data[$k]) ? trim($data[$k]) : '';
  $f[$k] = mb_substr($v, 0, $k === 'nachricht' ? 5000 : 200);
}

// Pflichtfelder wie im Formular
$email = filter_var($f['email'], FILTER_VALIDATE_EMAIL);
if ($f['name'] === '' || !$email || $f['einwilligung'] !== 'ja') antwort(422, false);

$name = $f['name'] = preg_replace('/[\r\n]+/', ' ', $f['name']);
$body = "Neue Anfrage über kms.koeln\n\n";
foreach ($labels as $k => $label) {
  if ($f[$k] !== '') $body .= $label . ': ' . $f[$k] . "\n";
}
$body .= "\nGesendet am " . date('d.m.Y \u\m H:i') . " Uhr";

$subject = mb_encode_mimeheader('Anfrage Immobilienverwaltung: ' . $name, 'UTF-8');
$headers = implode("\r\n", [
  'From: KMS Website <' . $ABSENDER . '>',
  'Reply-To: ' . $email,
  'MIME-Version: 1.0',
  'Content-Type: text/plain; charset=UTF-8',
  'Content-Transfer-Encoding: 8bit',
]);

$ok = mail($EMPFAENGER, $subject, $body, $headers, '-f' . $ABSENDER);
antwort($ok ? 200 : 500, $ok);
