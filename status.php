<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/ui.php';

$type   = strtolower(trim((string)($_GET['type'] ?? 'total')));
$filter = in_array($type, ['free', 'reserved', 'static'], true) ? ucfirst($type) : '';

try {
    $rows = getIpData();
    if ($filter !== '')
        $rows = array_values(array_filter($rows, fn($r) => (string)($r['status'] ?? '') === $filter));
} catch (Throwable $e) {
    $rows = [];
}

$tabs = [
    'total'    => ['label' => 'All',      'color' => '#60a5fa'],
    'free'     => ['label' => 'Free',     'color' => '#34d399'],
    'reserved' => ['label' => 'Reserved', 'color' => '#fbbf24'],
    'static'   => ['label' => 'Static',   'color' => '#a78bfa'],
];

renderHeader('📌 Status View — NetVault', 'status.php');
?>

<div class="page-title">📌 Status View</div>
<div class="page-sub">Filter all IPs by their current status</div>

<!-- Tab pills -->
<div style="display:flex;gap:10px;margin-bottom:22px;flex-wrap:wrap">
  <?php foreach ($tabs as $key => $tab): ?>
    <a href="status.php?type=<?= $key ?>"
       class="pill <?= $type === $key ? 'active' : '' ?>"
       style="<?= $type === $key ? "border-color:{$tab['color']};color:{$tab['color']}" : '' ?>">
      <?= $tab['label'] ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Table -->
<div class="box">
  <h3>
    <?= $filter === '' ? 'All IPs' : htmlspecialchars($filter) . ' IPs' ?>
    <span style="font-size:13px;font-weight:400;color:#64748b;margin-left:8px">(<?= count($rows) ?> records)</span>
  </h3>
  <?php if (!$rows): ?>
    <div class="empty"><div class="empty-icon">📭</div><p>No records found</p></div>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>IP</th><th>Hostname</th><th>Location</th><th>Zone</th>
            <th>VLAN</th><th>Device</th><th>OS</th><th>Status</th>
            <th>Owner</th><th>Remarks</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td class="ip"><?= htmlspecialchars((string)($r['ip']       ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['hostname'] ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['location'] ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['zone']     ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['vlan']     ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['device']   ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['os']       ?? '')) ?></td>
              <td><?= statusBadge((string)($r['status'] ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($r['owner']    ?? '')) ?></td>
              <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars((string)($r['remarks'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php renderFooter(); ?>
