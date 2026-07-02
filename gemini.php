<?php
require_once __DIR__ . '/config/app.php';

echo '<h3>Clé utilisée : </h3>';
echo defined('GEMINI_API_KEY') ? htmlspecialchars(GEMINI_API_KEY) : 'AUCUNE CLÉ DÉFINIE';

$url  = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . GEMINI_API_KEY;
$body = json_encode([
    'contents' => [['parts' => [['text' => 'Réponds juste: ça marche']]]],
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 12,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => $body,
    CURLOPT_SSL_VERIFYPEER => true,
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$err  = curl_error($ch);
curl_close($ch);

echo '<h3>Code HTTP : </h3>' . $code;
echo '<h3>Erreur cURL (si vide = pas d\'erreur réseau) : </h3>' . htmlspecialchars($err ?: '(aucune)');
echo '<h3>Réponse brute de Google : </h3><pre>' . htmlspecialchars($resp ?: '(vide)') . '</pre>';