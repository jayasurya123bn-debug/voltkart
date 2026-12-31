<?php
/**
 * VoltKart - Dynamic Technical Multi-Angle SVG Generator
 * Generates crisp product-specific Bottom PCB View, Side Profile Dimensions,
 * Authentic Pinout Diagram, and In-Context Application Schematic.
 * Works natively on ProFreeHost with zero external dependencies.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$slug = trim((string)($_GET['slug'] ?? ''));
$angle = trim((string)($_GET['angle'] ?? 'pinout'));
$allowed = ['bottom', 'side', 'pinout', 'context'];
if (!in_array($angle, $allowed, true)) {
    $angle = 'pinout';
}

$stmt = get_db()->prepare('SELECT name, sku, brand, dimensions_mm, pcb_color, specs_json, pinout_json FROM products WHERE slug = ? LIMIT 1');
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    $product = [
        'name' => 'ECE Hardware Module',
        'sku' => 'VK-LAB-000',
        'brand' => 'VoltKart Lab',
        'dimensions_mm' => '50 × 30 × 12 mm',
        'pcb_color' => '#0d567a',
        'specs_json' => '{"Operating Voltage":"5V DC","Interface":"GPIO / UART / I2C"}',
        'pinout_json' => '[{"pin":"VCC","type":"POWER","desc":"Supply input"},{"pin":"GND","type":"GND","desc":"Common ground"},{"pin":"SIG","type":"COMM","desc":"Signal I/O"}]',
    ];
}

function sx(string $v): string {
    return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

$name = mb_strimwidth((string)$product['name'], 0, 42, '…');
$sku = (string)$product['sku'];
$dims = (string)($product['dimensions_mm'] ?: '50 × 30 × 12 mm');
$pcb = (string)($product['pcb_color'] ?: '#0d567a');
$specs = json_decode((string)$product['specs_json'], true) ?: [];
$pins = json_decode((string)$product['pinout_json'], true) ?: [];
$voltage = $specs['Operating Voltage'] ?? ($specs['Motor Supply (VS)'] ?? ($specs['DC Voltage'] ?? '3.3V / 5V DC'));

header('Content-Type: image/svg+xml; charset=utf-8');
header('Cache-Control: public, max-age=86400');

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" width="800" height="600">
  <defs>
    <radialGradient id="bg" cx="50%" cy="45%" r="70%">
      <stop offset="0%" stop-color="#132035"/>
      <stop offset="100%" stop-color="#070d19"/>
    </radialGradient>
    <pattern id="dots" width="24" height="24" patternUnits="userSpaceOnUse">
      <circle cx="2" cy="2" r="1" fill="#38bdf8" fill-opacity="0.12"/>
    </pattern>
  </defs>
  <rect width="800" height="600" fill="url(#bg)"/>
  <rect width="800" height="600" fill="url(#dots)"/>

  <!-- Header Technical Strip -->
  <rect x="28" y="24" width="744" height="48" rx="10" fill="#0b1222" fill-opacity="0.88" stroke="#38bdf8" stroke-opacity="0.22"/>
  <text x="48" y="54" fill="#38bdf8" font-family="monospace" font-size="13" font-weight="bold" letter-spacing="1.8"><?= sx(strtoupper($angle === 'context' ? 'IN-CONTEXT USAGE SCHEMATIC' : ($angle === 'side' ? 'SIDE PROFILE · DIMENSIONS' : ($angle === 'bottom' ? 'BOTTOM VIEW · PCB & SILKSCREEN' : 'PINOUT DIAGRAM · INTERFACE MAP')))) ?></text>
  <text x="752" y="54" fill="#94a3b8" font-family="monospace" font-size="13" text-anchor="end"><?= sx($sku) ?></text>

<?php if ($angle === 'bottom'): ?>
  <!-- Bottom PCB Copper Trace View -->
  <rect x="166" y="138" width="468" height="314" rx="18" fill="#000" fill-opacity="0.45"/>
  <rect x="160" y="130" width="480" height="320" rx="16" fill="<?= sx($pcb) ?>" stroke="#38bdf8" stroke-opacity="0.55" stroke-width="2"/>
  <rect x="176" y="146" width="448" height="288" rx="10" fill="none" stroke="#bae6fd" stroke-opacity="0.18" stroke-dasharray="6 4"/>
  <!-- Corner mounting pads -->
  <circle cx="192" cy="162" r="14" fill="#070d19" stroke="#eab308" stroke-width="4"/>
  <circle cx="608" cy="162" r="14" fill="#070d19" stroke="#eab308" stroke-width="4"/>
  <circle cx="192" cy="418" r="14" fill="#070d19" stroke="#eab308" stroke-width="4"/>
  <circle cx="608" cy="418" r="14" fill="#070d19" stroke="#eab308" stroke-width="4"/>
  <!-- Copper routing traces -->
  <g stroke="#38bdf8" stroke-opacity="0.32" stroke-width="2.5" fill="none">
    <path d="M230 200 H340 L370 230 H520"/>
    <path d="M230 230 H310 L340 260 H540"/>
    <path d="M230 350 H360 L390 320 H560"/>
    <path d="M230 380 H410 L440 350 H570"/>
    <path d="M280 180 V280 L300 300 V400"/>
    <path d="M480 180 V240 L510 270 V390"/>
  </g>
  <!-- Bottom solder pad rows -->
  <g fill="#eab308">
    <?php for ($i = 0; $i < 12; $i++): $px = 232 + $i * 30; ?>
      <circle cx="<?= $px ?>" cy="168" r="5"/><circle cx="<?= $px ?>" cy="168" r="2" fill="#070d19"/>
      <circle cx="<?= $px ?>" cy="412" r="5"/><circle cx="<?= $px ?>" cy="412" r="2" fill="#070d19"/>
    <?php endfor; ?>
  </g>
  <!-- Silkscreen info block -->
  <rect x="275" y="242" width="250" height="96" rx="8" fill="#070d19" fill-opacity="0.45" stroke="#e2e8f0" stroke-opacity="0.3"/>
  <text x="400" y="274" fill="#f8fafc" font-family="monospace" font-size="16" font-weight="bold" text-anchor="middle"><?= sx($sku) ?></text>
  <text x="400" y="298" fill="#7dd3fc" font-family="monospace" font-size="12" text-anchor="middle">RoHS · LEAD-FREE · QC PASSED</text>
  <text x="400" y="320" fill="#cbd5e1" font-family="monospace" font-size="11" text-anchor="middle">REV 2.4 · 1.6MM FR-4 PCB</text>
  <!-- QC Sticker -->
  <circle cx="565" cy="290" r="26" fill="#10b981" fill-opacity="0.22" stroke="#10b981" stroke-width="2"/>
  <text x="565" y="286" fill="#6ee7b7" font-family="monospace" font-size="10" font-weight="bold" text-anchor="middle">ESD</text>
  <text x="565" y="300" fill="#6ee7b7" font-family="monospace" font-size="10" font-weight="bold" text-anchor="middle">OK</text>

<?php elseif ($angle === 'side'): ?>
  <!-- Side Profile Elevation & Dimension Callouts -->
  <line x1="80" y1="362" x2="720" y2="362" stroke="#334155" stroke-width="2" stroke-dasharray="6 6"/>
  <!-- Module Side Silhouette -->
  <rect x="170" y="298" width="460" height="22" rx="3" fill="<?= sx($pcb) ?>" stroke="#38bdf8" stroke-width="2"/>
  <!-- Header Pins -->
  <g fill="#eab308">
    <?php for ($i = 0; $i < 10; $i++): $hx = 215 + $i * 41; ?>
      <rect x="<?= $hx ?>" y="320" width="6" height="42" rx="1"/>
      <rect x="<?= $hx - 4 ?>" y="280" width="14" height="18" rx="2" fill="#0f172a" stroke="#475569"/>
    <?php endfor; ?>
  </g>
  <!-- Tall components (USB / heatsink / IC) -->
  <rect x="178" y="220" width="76" height="78" rx="6" fill="#94a3b8" stroke="#cbd5e1" stroke-width="2"/>
  <rect x="188" y="242" width="38" height="34" rx="3" fill="#0f172a"/>
  <rect x="330" y="256" width="130" height="42" rx="5" fill="#1e293b" stroke="#475569" stroke-width="2"/>
  <rect x="515" y="244" width="68" height="54" rx="5" fill="#0284c7" stroke="#38bdf8" stroke-width="1.5"/>
  <!-- Horizontal dimension line -->
  <line x1="170" y1="422" x2="630" y2="422" stroke="#38bdf8" stroke-width="2"/>
  <line x1="170" y1="406" x2="170" y2="438" stroke="#38bdf8" stroke-width="2"/>
  <line x1="630" y1="406" x2="630" y2="438" stroke="#38bdf8" stroke-width="2"/>
  <rect x="285" y="406" width="230" height="32" rx="16" fill="#0b1222" stroke="#38bdf8" stroke-opacity="0.5"/>
  <text x="400" y="427" fill="#e0f2fe" font-family="monospace" font-size="13" font-weight="bold" text-anchor="middle"><?= sx($dims) ?></text>
  <!-- Vertical height dimension -->
  <line x1="126" y1="220" x2="126" y2="362" stroke="#38bdf8" stroke-width="2"/>
  <line x1="112" y1="220" x2="140" y2="220" stroke="#38bdf8" stroke-width="2"/>
  <line x1="112" y1="362" x2="140" y2="362" stroke="#38bdf8" stroke-width="2"/>
  <text x="104" y="295" fill="#7dd3fc" font-family="monospace" font-size="12" text-anchor="end">HEIGHT</text>
  <!-- PCB Thickness badge -->
  <text x="652" y="313" fill="#bae6fd" font-family="monospace" font-size="12">1.6 mm PCB</text>
  <text x="400" y="486" fill="#94a3b8" font-family="sans-serif" font-size="14" text-anchor="middle">Standard 2.54 mm (0.1 in) breadboard-friendly pin pitch</text>

<?php elseif ($angle === 'pinout'): ?>
  <!-- Authentic Color-Coded Pinout Diagram -->
  <?php
    $colorMap = [
        'POWER'  => '#ef4444',
        'GND'    => '#64748b',
        'ANALOG' => '#10b981',
        'COMM'   => '#38bdf8',
        'PWM'    => '#f59e0b',
        'CTRL'   => '#e879f9',
    ];
    $pinList = array_slice($pins, 0, 8);
    if (!$pinList) {
        $pinList = [['pin' => 'VCC', 'type' => 'POWER', 'desc' => $voltage], ['pin' => 'GND', 'type' => 'GND', 'desc' => 'Ground']];
    }
    $count = count($pinList);
    $startY = max(136, 300 - ($count * 22));
    $rowGap = min(46, (int)(320 / max($count, 1)));
  ?>
  <!-- Central IC / Board block -->
  <rect x="292" y="114" width="216" height="356" rx="18" fill="<?= sx($pcb) ?>" stroke="#38bdf8" stroke-width="2.5"/>
  <rect x="314" y="148" width="172" height="288" rx="10" fill="#070d19" fill-opacity="0.55" stroke="#bae6fd" stroke-opacity="0.2"/>
  <text x="400" y="276" fill="#f8fafc" font-family="monospace" font-size="15" font-weight="bold" text-anchor="middle"><?= sx($sku) ?></text>
  <text x="400" y="302" fill="#38bdf8" font-family="monospace" font-size="11" text-anchor="middle"><?= sx(mb_strimwidth($voltage, 0, 22, '…')) ?></text>
  <circle cx="400" cy="340" r="18" fill="none" stroke="#38bdf8" stroke-opacity="0.4" stroke-width="2"/>
  <circle cx="400" cy="340" r="6" fill="#38bdf8"/>

  <?php foreach ($pinList as $idx => $p):
    $leftSide = ($idx % 2 === 0);
    $slot = intdiv($idx, 2);
    $cy = 164 + $slot * 84;
    $pType = strtoupper((string)($p['type'] ?? 'COMM'));
    $pColor = $colorMap[$pType] ?? '#38bdf8';
    $pName = mb_strimwidth((string)($p['pin'] ?? 'PIN'), 0, 14, '…');
    $pDesc = mb_strimwidth((string)($p['desc'] ?? ''), 0, 26, '…');
  ?>
    <?php if ($leftSide): ?>
      <circle cx="292" cy="<?= $cy ?>" r="8" fill="#eab308" stroke="#070d19" stroke-width="2"/>
      <line x1="284" y1="<?= $cy ?>" x2="246" y2="<?= $cy ?>" stroke="<?= $pColor ?>" stroke-width="3"/>
      <rect x="34" y="<?= $cy - 24 ?>" width="212" height="48" rx="9" fill="#0b1222" stroke="<?= $pColor ?>" stroke-opacity="0.7" stroke-width="1.6"/>
      <text x="50" y="<?= $cy - 4 ?>" fill="<?= $pColor ?>" font-family="monospace" font-size="13" font-weight="bold"><?= sx($pName) ?></text>
      <text x="50" y="<?= $cy + 14 ?>" fill="#cbd5e1" font-family="sans-serif" font-size="11"><?= sx($pDesc) ?></text>
    <?php else: ?>
      <circle cx="508" cy="<?= $cy ?>" r="8" fill="#eab308" stroke="#070d19" stroke-width="2"/>
      <line x1="516" y1="<?= $cy ?>" x2="554" y2="<?= $cy ?>" stroke="<?= $pColor ?>" stroke-width="3"/>
      <rect x="554" y="<?= $cy - 24 ?>" width="212" height="48" rx="9" fill="#0b1222" stroke="<?= $pColor ?>" stroke-opacity="0.7" stroke-width="1.6"/>
      <text x="570" y="<?= $cy - 4 ?>" fill="<?= $pColor ?>" font-family="monospace" font-size="13" font-weight="bold"><?= sx($pName) ?></text>
      <text x="570" y="<?= $cy + 14 ?>" fill="#cbd5e1" font-family="sans-serif" font-size="11"><?= sx($pDesc) ?></text>
    <?php endif; ?>
  <?php endforeach; ?>

  <!-- Legend -->
  <g transform="translate(155, 502)" font-family="monospace" font-size="11" fill="#cbd5e1">
    <circle cx="0" cy="-4" r="5" fill="#ef4444"/><text x="11" y="0">POWER</text>
    <circle cx="88" cy="-4" r="5" fill="#64748b"/><text x="99" y="0">GND</text>
    <circle cx="164" cy="-4" r="5" fill="#38bdf8"/><text x="175" y="0">COMM</text>
    <circle cx="250" cy="-4" r="5" fill="#10b981"/><text x="261" y="0">ANALOG</text>
    <circle cx="348" cy="-4" r="5" fill="#f59e0b"/><text x="359" y="0">PWM</text>
    <circle cx="424" cy="-4" r="5" fill="#e879f9"/><text x="435" y="0">CTRL</text>
  </g>

<?php else: ?>
  <!-- In-Context Application Wiring Block Diagram -->
  <!-- Power Supply Block -->
  <rect x="58" y="218" width="164" height="128" rx="14" fill="#0b1222" stroke="#ef4444" stroke-opacity="0.65" stroke-width="2"/>
  <text x="140" y="264" fill="#fca5a5" font-family="monospace" font-size="12" font-weight="bold" text-anchor="middle">POWER RAIL</text>
  <text x="140" y="292" fill="#f8fafc" font-family="sans-serif" font-size="14" font-weight="bold" text-anchor="middle"><?= sx(mb_strimwidth($voltage, 0, 16, '…')) ?></text>
  <text x="140" y="316" fill="#94a3b8" font-family="monospace" font-size="11" text-anchor="middle">USB / LiPo / SMPS</text>

  <!-- Center Target Product Block -->
  <rect x="294" y="182" width="212" height="200" rx="18" fill="<?= sx($pcb) ?>" stroke="#38bdf8" stroke-width="3"/>
  <text x="400" y="248" fill="#e0f2fe" font-family="monospace" font-size="12" text-anchor="middle">TARGET MODULE</text>
  <text x="400" y="280" fill="#fff" font-family="sans-serif" font-size="16" font-weight="bold" text-anchor="middle"><?= sx($sku) ?></text>
  <text x="400" y="308" fill="#bae6fd" font-family="sans-serif" font-size="11.5" text-anchor="middle"><?= sx(mb_strimwidth((string)$product['brand'], 0, 22, '…')) ?></text>
  <rect x="332" y="330" width="136" height="28" rx="14" fill="#070d19" fill-opacity="0.7"/>
  <text x="400" y="348" fill="#38bdf8" font-family="monospace" font-size="11" text-anchor="middle">LAB READY</text>

  <!-- Output / Cloud Block -->
  <rect x="578" y="218" width="164" height="128" rx="14" fill="#0b1222" stroke="#10b981" stroke-opacity="0.65" stroke-width="2"/>
  <text x="660" y="264" fill="#6ee7b7" font-family="monospace" font-size="12" font-weight="bold" text-anchor="middle">OUTPUT / LAB</text>
  <text x="660" y="292" fill="#f8fafc" font-family="sans-serif" font-size="14" font-weight="bold" text-anchor="middle">Project Prototype</text>
  <text x="660" y="316" fill="#94a3b8" font-family="monospace" font-size="11" text-anchor="middle">Serial / IoT / Actuators</text>

  <!-- Wires -->
  <g stroke-width="3" fill="none">
    <path d="M222 256 H294" stroke="#ef4444"/>
    <path d="M222 308 H294" stroke="#64748b"/>
    <path d="M506 256 H578" stroke="#38bdf8"/>
    <path d="M506 308 H578" stroke="#10b981"/>
  </g>
  <text x="258" y="246" fill="#fca5a5" font-family="monospace" font-size="11" text-anchor="middle">VCC</text>
  <text x="258" y="328" fill="#cbd5e1" font-family="monospace" font-size="11" text-anchor="middle">GND</text>
  <text x="542" y="246" fill="#7dd3fc" font-family="monospace" font-size="11" text-anchor="middle">DATA</text>
  <text x="542" y="328" fill="#6ee7b7" font-family="monospace" font-size="11" text-anchor="middle">PWM/IO</text>

  <rect x="130" y="424" width="540" height="58" rx="12" fill="#0b1222" stroke="#38bdf8" stroke-opacity="0.25"/>
  <text x="400" y="449" fill="#e2e8f0" font-family="sans-serif" font-size="13" font-weight="bold" text-anchor="middle">Recommended Lab Setup: Breadboard + 20cm Dupont Wires</text>
  <text x="400" y="469" fill="#94a3b8" font-family="sans-serif" font-size="12" text-anchor="middle">Double-check logic voltage (3.3V vs 5V) before powering on your prototype.</text>
<?php endif; ?>

  <!-- Footer Product Name -->
  <text x="400" y="566" fill="#94a3b8" font-family="sans-serif" font-size="13.5" text-anchor="middle"><?= sx($name) ?> · VoltKart Engineering Specs</text>
</svg>
