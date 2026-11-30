<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
// LOCAL DEVELOPMENT ONLY: enforce your existing administrator authentication
// before enabling POST on a public server.
function reply($code, $body) {
    http_response_code($code);
    echo json_encode($body);
    exit;
}
$file = dirname(__DIR__) . '/data/floor-1-navigation.json';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!is_file($file)) reply(200, ['graph' => null]);
    $graph = json_decode(file_get_contents($file), true);
    if (!is_array($graph)) reply(500, ['error' => 'Saved JSON is unreadable.']);
    reply(200, ['graph' => $graph]);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405, ['error' => 'Method not allowed']);
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) reply(403, ['error' => 'Local testing only. Configure administrator authentication before deployment.']);
if (empty($_SESSION['navigation_token']) || !hash_equals($_SESSION['navigation_token'], $_SERVER['HTTP_X_NAVIGATION_TOKEN'] ?? '')) reply(403, ['error' => 'Invalid session token. Reload editor.']);
$raw = file_get_contents('php://input', false, null, 0, 2000001);
if (strlen($raw) > 2000000) reply(413, ['error' => 'Graph too large']);
$g = json_decode($raw, true);
if (!is_array($g) || ($g['floor'] ?? null) !== 1 || !is_array($g['nodes'] ?? null) || !is_array($g['edges'] ?? null) || !is_array($g['viewBox'] ?? null) || count($g['viewBox']) !== 4) reply(400, ['error' => 'Invalid graph']);
foreach ($g['viewBox'] as $v) if (!is_int($v) && !is_float($v)) reply(400, ['error' => 'Invalid viewBox']);
[$x,$y,$w,$h] = $g['viewBox'];
if ($w <= 0 || $h <= 0) reply(400, ['error' => 'Invalid viewBox dimensions']);
$ids = [];
foreach ($g['nodes'] as $n) {
    if (!is_array($n) || !is_string($n['id'] ?? null) || !preg_match('/^n[0-9]+$/D', $n['id']) || isset($ids[$n['id']]) || !in_array($n['type'] ?? null, ['corridor','door','stairs','lift'], true)) reply(400, ['error' => 'Invalid node']);
    foreach (['x','y'] as $k) if (!is_int($n[$k] ?? null) && !is_float($n[$k] ?? null)) reply(400, ['error' => 'Invalid coordinates']);
    if ($n['x'] < $x || $n['x'] > $x+$w || $n['y'] < $y || $n['y'] > $y+$h || !is_string($n['label'] ?? null) || (isset($n['svg_id']) && !is_string($n['svg_id']))) reply(400, ['error' => 'Invalid node data']);
    $ids[$n['id']] = true;
}
foreach ($g['edges'] as $e) {
    if (!is_array($e) || !is_string($e['from'] ?? null) || !is_string($e['to'] ?? null) || !isset($ids[$e['from']],$ids[$e['to']]) || $e['from'] === $e['to']) reply(400, ['error' => 'Invalid connection']);
}
if (!is_dir(dirname($file)) && !mkdir(dirname($file), 0755, true)) reply(500, ['error' => 'Cannot create data directory']);
$tmp = tempnam(dirname($file), 'graph-');
if ($tmp === false) reply(500, ['error' => 'Data directory is not writable']);
if (file_put_contents($tmp, json_encode($g, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false || !rename($tmp, $file)) { @unlink($tmp); reply(500, ['error' => 'Cannot save graph']); }
reply(200, ['saved' => true]);
clearstatcache(true, $file);

reply(200, [
    'saved' => true,
    'file_path' => $file,
    'file_exists' => file_exists($file),
    'saved_data' => json_decode(
        file_get_contents($file),
        true
    )
]);
