<?php
// Resolve only a unique room name on the correct floor; never guess from proximity.
function fcnflsFacilityNode(array $facility): ?array {
    $floor = (int) $facility['floor_no'];
    if ($floor < 1 || $floor > 4) return null;
    $path = __DIR__ . '/../navigation-update/data/floor-' . $floor . '-navigation.json';
    if (!is_readable($path)) return null;
    $graph = json_decode(file_get_contents($path), true);
    $normalize = static function ($value) {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower(trim((string)$value), 'UTF-8'));
    };
    $names = array_filter(array_map($normalize, [$facility['facility_name'], $facility['facility_name_ms']]));
    // Explicit aliases for known facility IDs and floor numbers.
    $aliases = [
        1 => [
            14 => 'MAKMAL KEJURUTERAAN 1',
            15 => 'MAKMAL KEJURUTERAAN 2',
            16 => 'MAKMAL KEJURUTERAAN 3',
        ],
        4 => [
            69 => 'Bilik Mensyuarat Utama',
        ],
    ];
    $alias = $aliases[$floor][(int)($facility['facility_id'] ?? 0)] ?? null;
    if ($alias !== null) {
        $names[] = $normalize($alias);
    }
    $matches = array_values(array_filter($graph['nodes'] ?? [], static function ($node) use ($normalize, $names) {
        return ($node['type'] ?? '') === 'door' && in_array($normalize($node['label'] ?? ''), $names, true);
    }));
    return count($matches) === 1 ? $matches[0] : null;
}
