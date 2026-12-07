<?php
// Embudo del quiz de VIVO Food (Laura, 2026-12-07): cuenta cuántos entran, empiezan, responden cada pregunta y terminan.
// Solo suma números por día, paso y origen (utm_source / invitación). No guarda correos, nombres, IP ni cookies.
// Lo llama la página con sendBeacon: {"e":"visita|empezo|p1..p4|termino","f":"origen"}.
// Guarda en <algo>/privado/embudo/AAAA-MM-DD.json (al lado de public_html, no adentro). Lo lee api/embudo.php.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

const EVENTOS = ['visita', 'empezo', 'p1', 'p2', 'p3', 'p4', 'termino'];
const MAX_ORIGENES = 40;          // por día; los demás van a "otro"
const MAX_POR_IP_DIA = 40;        // un visitante real manda 7 como mucho

function fin(int $estado, array $cuerpo): void { http_response_code($estado); echo json_encode($cuerpo); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') fin(405, ['ok' => false]);
$crudo = (string)file_get_contents('php://input', false, null, 0, 600);
$d = json_decode($crudo, true);
if (!is_array($d)) fin(400, ['ok' => false]);
$e = (string)($d['e'] ?? '');
if (!in_array($e, EVENTOS, true)) fin(400, ['ok' => false]);
$f = strtolower(preg_replace('/[^A-Za-z0-9_.-]/', '', (string)($d['f'] ?? '')) ?? '');
$f = substr($f, 0, 30) ?: 'directo';

// privado/: subiendo carpetas desde aquí, como api/lista.php.
$privado = '';
$dir = __DIR__;
for ($n = 0; $n < 5 && $privado === ''; $n++) { $dir = dirname($dir); if (is_dir("$dir/privado")) $privado = "$dir/privado"; }
if ($privado === '') fin(500, ['ok' => false]);
$carpeta = "$privado/embudo";
if (!is_dir($carpeta) && !mkdir($carpeta, 0750, true) && !is_dir($carpeta)) fin(500, ['ok' => false]);

$hoy = (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d');
$archivo = "$carpeta/$hoy.json";
$fh = fopen($archivo, 'c+');
if (!$fh || !flock($fh, LOCK_EX)) fin(500, ['ok' => false]);
$datos = json_decode((string)stream_get_contents($fh), true);
if (!is_array($datos)) $datos = ['pasos' => [], 'ip' => []];

// Tope por visitante: huella de la IP con sal del día (no se puede volver a la IP y cambia cada día).
$huella = substr(hash('sha256', $hoy . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . __FILE__), 0, 16);
$veces = (int)($datos['ip'][$huella] ?? 0);
if ($veces >= MAX_POR_IP_DIA) { flock($fh, LOCK_UN); fclose($fh); fin(200, ['ok' => true]); }
$datos['ip'][$huella] = $veces + 1;

$origenes = [];
foreach ($datos['pasos'] as $porOrigen) foreach (array_keys($porOrigen) as $o) $origenes[$o] = true;
if (!isset($origenes[$f]) && count($origenes) >= MAX_ORIGENES) $f = 'otro';
$datos['pasos'][$e][$f] = (int)($datos['pasos'][$e][$f] ?? 0) + 1;

ftruncate($fh, 0); rewind($fh);
fwrite($fh, json_encode($datos, JSON_UNESCAPED_UNICODE));
fflush($fh); flock($fh, LOCK_UN); fclose($fh);
fin(200, ['ok' => true]);
