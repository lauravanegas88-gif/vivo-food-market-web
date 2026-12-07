<?php
// Uso único (2026-12-07): pasa de /food-market-nuevo/ a /food-market/ el contador del embudo (index.html, api/paso.php,
// api/embudo.php) y la foto de productos girada (pedido de Sebastián). Respalda lo viejo en privado/. Token por huella; corre una vez.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
const HUELLA = '4d472813c47520569e57cc67048da3966c0f6d25d15f4a70abdfd0e55b317095';
if (!hash_equals(HUELLA, hash('sha256', (string)($_GET['t'] ?? '')))) { http_response_code(404); exit; }
$nuevo = dirname(__DIR__); $publico = dirname($nuevo); $privado = dirname($publico) . '/privado';
$candado = $privado . '/publicar-2026-12-07-embudo.hecho';
if (!is_dir($privado)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'sin privado']); exit; }
if (is_file($candado)) { echo json_encode(['ok'=>false,'error'=>'ya corrió']); exit; }
$resp = $privado . '/respaldo-food-market-2026-12-07-j'; if (!is_dir($resp)) mkdir($resp, 0755, true);
$hecho = [];
foreach (['img/temporada-productos-derecha.jpg', 'api/paso.php', 'api/embudo.php', 'index.html'] as $r) {
  $origen = "$nuevo/$r"; $destino = "$publico/food-market/$r";
  if (is_file($destino)) $hecho[] = (copy($destino, $resp . '/' . basename($destino)) ? 'respaldo ok ' : 'respaldo FALLÓ ') . $r;
  $hecho[] = (is_file($origen) && copy($origen, $destino) ? 'ok ' : 'FALLÓ ') . $r;
}
file_put_contents($candado, date('c'));
$fallos = count(array_filter($hecho, fn($h) => str_contains($h, 'FALLÓ')));
echo json_encode(['ok'=>$fallos===0,'hecho'=>$hecho], JSON_UNESCAPED_UNICODE);
