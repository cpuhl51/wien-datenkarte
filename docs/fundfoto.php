<?php
/* Fundtier-Fotos über den eigenen Server ausliefern.
   Grund: GitHub (nächtliches Daten-Update) erreicht den Bildserver der Stadt Wien nicht mehr.
   Aufruf: fundfoto.php?b=87027  (Nummer aus dem Fundtier-Feed der Stadt Wien)
   Das Foto wird einmal von wien.gv.at geholt und hier zwischengespeichert; das Handy lädt nichts von fremden Servern. */
$b = isset($_GET['b']) ? $_GET['b'] : '';
if (!preg_match('/^\d{1,9}$/', $b)) { http_response_code(400); exit; }
$dir = __DIR__ . '/fundfotos-cache';
if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
$f = $dir . '/' . $b . '.jpg';
if (!is_file($f) || filesize($f) < 200) {
    $ch = curl_init('https://www.wien.gv.at/fundundvergabetiere/internet/Bild/Thumbnail/' . $b);
    curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 15,
        CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; wien-live; +https://app.wien-live-daten.puhl.ch)'));
    $data = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code !== 200 || !is_string($data) || substr($data, 0, 2) !== "\xFF\xD8") {
        header('Cache-Control: no-store'); http_response_code(404); exit;
    }
    @file_put_contents($f, $data, LOCK_EX);
    /* gelegentlich aufräumen: Fotos älter als 60 Tage löschen */
    if (mt_rand(1, 50) === 1) {
        foreach (glob($dir . '/*.jpg') as $old) { if (filemtime($old) < time() - 60 * 86400) { @unlink($old); } }
    }
    header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=2592000'); echo $data; exit;
}
header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=2592000');
readfile($f);
