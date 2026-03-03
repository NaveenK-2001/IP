<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/ui.php';

$stats = getStats();
$loc   = getLocationStats();

/* ── SVG donut slice helper ── */
function donutSlice(float $cx, float $cy, float $rO, float $rI, float $start, float $end, string $fill): string
{
    $lg = ($end - $start) > M_PI ? 1 : 0;
    [$x1o,$y1o] = [$cx + $rO*cos($start), $cy + $rO*sin($start)];
    [$x2o,$y2o] = [$cx + $rO*cos($end),   $cy + $rO*sin($end)];
    [$x2i,$y2i] = [$cx + $rI*cos($end),   $cy + $rI*sin($end)];
    [$x1i,$y1i] = [$cx + $rI*cos($start), $cy + $rI*sin($start)];
    return sprintf(
        '<path d="M %.2f %.2f A %.2f %.2f 0 %d 1 %.2f %.2f L %.2f %.2f A %.2f %.2f 0 %d 0 %.2f %.2f Z" fill="url(#%s)"/>',
        $x1o,$y1o, $rO,$rO, $lg, $x2o,$y2o,
        $x2i,$y2i, $rI,$rI, $lg, $x1i,$y1i, $fill
    );
}

$values = [
    'Free'     => (int)$stats['free'],
    'Reserved' => (int)$stats['reserved'],
    'Static'   => (int)$stats['static'],
];
$colors = ['Free'=>'#10b981','Reserved'=>'#f59e0b','Static'=>'#8b5cf6'];
$grads  = ['Free'=>'gFree','Reserved'=>'gRes','Static'=>'gStat'];
$total  = max(1, array_sum($values));

renderHeader('📊 Dashboard — NetVault', 'index.php');
?>

<div class="page-title">📊 Dashboard</div>
<div class="page-sub">IP address inventory overview</div>

<!-- Stat cards -->
<div class="stat-grid">
  <a class="stat-card blue" href="status.php?type=total">
    <div class="stat-icon">🌐</div>
    <div class="stat-label">Total IPs</div>
    <div class="stat-value"><?= $stats['totalIPs'] ?></div>
  </a>
  <a class="stat-card green" href="status.php?type=free">
    <div class="stat-icon">🟢</div>
    <div class="stat-label">Free</div>
    <div class="stat-value"><?= $stats['free'] ?></div>
  </a>
  <a class="stat-card amber" href="status.php?type=reserved">
    <div class="stat-icon">🟡</div>
    <div class="stat-label">Reserved</div>
    <div class="stat-value"><?= $stats['reserved'] ?></div>
  </a>
  <a class="stat-card purple" href="status.php?type=static">
    <div class="stat-icon">🟣</div>
    <div class="stat-label">Static</div>
    <div class="stat-value"><?= $stats['static'] ?></div>
  </a>
</div>

<!-- Charts -->
<div class="charts">
  <!-- Donut chart -->
  <div class="chart-box">
    <h3>🍩 Status Distribution</h3>
    <div style="display:flex;justify-content:center">
      <svg width="220" height="220" viewBox="0 0 220 220">
        <defs>
          <linearGradient id="gFree"  x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#34d399"/><stop offset="100%" stop-color="#059669"/></linearGradient>
          <linearGradient id="gRes"   x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#fcd34d"/><stop offset="100%" stop-color="#f59e0b"/></linearGradient>
          <linearGradient id="gStat"  x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#c4b5fd"/><stop offset="100%" stop-color="#7c3aed"/></linearGradient>
          <filter id="dshadow"><feDropShadow dx="0" dy="3" stdDeviation="4" flood-color="#000" flood-opacity=".3"/></filter>
        </defs>
        <?php
        $s = -M_PI / 2;
        foreach ($values as $label => $val) {
            if ($val === 0) { $s += 0; continue; }
            $angle = (2 * M_PI * $val) / $total;
            echo '<g filter="url(#dshadow)">' . donutSlice(110, 110, 90, 48, $s, $s + $angle, $grads[$label]) . '</g>';
            $s += $angle;
        }
        ?>
        <circle cx="110" cy="110" r="40" fill="#1e293b"/>
        <text x="110" y="106" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b">TOTAL</text>
        <text x="110" y="128" text-anchor="middle" font-size="26" font-weight="800" fill="#f1f5f9"><?= $stats['totalIPs'] ?></text>
      </svg>
    </div>
    <div class="legend">
      <?php foreach ($values as $label => $val): ?>
        <div class="legend-item">
          <div class="legend-dot" style="background:<?= $colors[$label] ?>"></div>
          <?= $label ?>: <strong><?= $val ?></strong>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Bar chart -->
  <div class="chart-box">
    <h3>📊 Status Count</h3>
    <div style="display:flex;justify-content:center">
      <svg width="280" height="220" viewBox="0 0 280 220">
        <defs>
          <linearGradient id="bFree" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#34d399"/><stop offset="100%" stop-color="#059669"/></linearGradient>
          <linearGradient id="bRes"  x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#fcd34d"/><stop offset="100%" stop-color="#f59e0b"/></linearGradient>
          <linearGradient id="bStat" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#c4b5fd"/><stop offset="100%" stop-color="#7c3aed"/></linearGradient>
          <filter id="bshadow"><feDropShadow dx="0" dy="3" stdDeviation="3" flood-color="#000" flood-opacity=".25"/></filter>
        </defs>
        <line x1="30" y1="185" x2="270" y2="185" stroke="rgba(99,179,237,.15)" stroke-width="1"/>
        <?php
        $max     = max(1, ...array_values($values));
        $fills   = ['Free'=>'url(#bFree)','Reserved'=>'url(#bRes)','Static'=>'url(#bStat)'];
        $xpos    = [50, 130, 210];
        $i       = 0;
        foreach ($values as $label => $val):
            $h = (int)round(($val / $max) * 140);
            $x = $xpos[$i];
            $y = 185 - $h;
        ?>
          <rect x="<?= $x - 25 ?>" y="<?= $y ?>" width="50" height="<?= $h ?>" rx="8" fill="<?= $fills[$label] ?>" filter="url(#bshadow)"/>
          <text x="<?= $x ?>" y="<?= $y - 8 ?>" text-anchor="middle" font-size="14" font-weight="700" fill="<?= $colors[$label] ?>"><?= $val ?></text>
          <text x="<?= $x ?>" y="202" text-anchor="middle" font-size="11" fill="#64748b"><?= $label ?></text>
        <?php $i++; endforeach; ?>
      </svg>
    </div>
  </div>
</div>

<!-- Location table -->
<div class="box">
  <h3>📍 Location Summary</h3>
  <?php if (!$loc): ?>
    <div class="empty"><div class="empty-icon">📭</div><p>No IP records yet</p></div>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Location</th><th>Total</th><th>Free</th><th>Reserved</th><th>Static</th></tr></thead>
        <tbody>
          <?php foreach ($loc as $row): ?>
            <tr>
              <td><strong><?= htmlspecialchars((string)$row['location']) ?></strong></td>
              <td><?= (int)$row['total'] ?></td>
              <td style="color:#34d399"><?= (int)$row['free'] ?></td>
              <td style="color:#fbbf24"><?= (int)$row['reserved'] ?></td>
              <td style="color:#a78bfa"><?= (int)$row['static'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php renderFooter(); ?>
