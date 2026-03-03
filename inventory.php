<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/ui.php';

$locations = getAllowedLocations();
$zones     = getAllowedZones();

$location     = strtoupper(trim((string)($_GET['location'] ?? 'HYDE')));
$zone         = strtoupper(trim((string)($_GET['zone']     ?? 'ZONE1')));
$selectedVlan = trim((string)($_GET['vlan'] ?? ''));

if (!in_array($location, $locations, true)) $location = 'HYDE';
if (!in_array($zone,     $zones,     true)) $zone     = 'ZONE1';

/* ── POST handling ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    // FIX: read location/zone from POST so redirect goes back to correct scope
    $postLoc  = strtoupper(trim((string)($_POST['location'] ?? $location)));
    $postZone = strtoupper(trim((string)($_POST['zone']     ?? $zone)));
    $postVlan = trim((string)($_POST['vlan'] ?? $selectedVlan));
    $back     = 'inventory.php?location='.urlencode($postLoc).'&zone='.urlencode($postZone).'&vlan='.urlencode($postVlan);
    try {
        if ($action === 'add_vlan') addVlan($_POST);
        if ($action === 'add_ip')   addIp($_POST);
        redirectWithMessage($back, 'Saved successfully.');
    } catch (Throwable $e) {
        redirectWithMessage($back, $e->getMessage(), 'error');
    }
}

$allVlans   = getVlanData();
$scopeVlans = getVlansForScope($location, $zone);

// FIX: auto-select first VLAN only when none explicitly provided
if ($selectedVlan === '' && $scopeVlans)
    $selectedVlan = (string)$scopeVlans[0]['vlan_id'];

$ips      = getIpData();
$scopeIps = array_values(array_filter($ips, fn($r) =>
    (string)$r['location'] === $location
    && (string)$r['zone']  === $zone
    && ($selectedVlan === '' || (string)$r['vlan'] === $selectedVlan)
));

renderHeader('📋 Inventory — NetVault', 'inventory.php');
?>

<div class="page-title">📋 IP Inventory</div>
<div class="page-sub">Browse IPs by Location → Zone → VLAN</div>

<!-- Location pills -->
<div class="box">
  <div class="pill-label">📍 Location</div>
  <div class="pill-row">
    <?php foreach ($locations as $loc): ?>
      <a class="pill <?= $location === $loc ? 'active' : '' ?>"
         href="inventory.php?location=<?= urlencode($loc) ?>&zone=<?= urlencode($zone) ?>">
        <?= htmlspecialchars($loc) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="pill-label">🔲 Zone</div>
  <div class="pill-row">
    <?php foreach ($zones as $z): ?>
      <a class="pill <?= $zone === $z ? 'active' : '' ?>"
         href="inventory.php?location=<?= urlencode($location) ?>&zone=<?= urlencode($z) ?>">
        <?= htmlspecialchars($z) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="pill-label">🔗 VLANs — <?= htmlspecialchars($location) ?> / <?= htmlspecialchars($zone) ?></div>
  <?php if (!$scopeVlans): ?>
    <div class="vlan-empty">No VLANs in this scope. Create one below.</div>
  <?php else: ?>
    <div class="vlan-grid">
      <?php foreach ($scopeVlans as $v): $vid = (string)$v['vlan_id']; ?>
        <a class="vlan-card <?= $selectedVlan === $vid ? 'active' : '' ?>"
           href="inventory.php?location=<?= urlencode($location) ?>&zone=<?= urlencode($zone) ?>&vlan=<?= urlencode($vid) ?>">
          VLAN <?= htmlspecialchars($vid) ?>
          <?php if (!empty($v['vlan_name'])): ?>
            <div class="vlan-sub"><?= htmlspecialchars((string)$v['vlan_name']) ?></div>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- Add VLAN form -->
<div class="box">
  <h3>➕ Add VLAN</h3>
  <form method="post">
    <input type="hidden" name="action" value="add_vlan">
    <div class="form-grid">
      <div class="form-group">
        <label>Location</label>
        <select name="location">
          <?php foreach ($locations as $l): ?>
            <option value="<?= $l ?>" <?= $location === $l ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Zone</label>
        <select name="zone">
          <?php foreach ($zones as $z): ?>
            <option value="<?= $z ?>" <?= $zone === $z ? 'selected' : '' ?>><?= $z ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>VLAN ID *</label>
        <input name="vlan_id" placeholder="e.g. 10" required>
      </div>
      <div class="form-group">
        <label>VLAN Name *</label>
        <input name="vlan_name" placeholder="e.g. Management" required>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status"><option>Active</option><option>Inactive</option></select>
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button type="submit" class="btn btn-primary">Add VLAN</button>
      </div>
    </div>
  </form>
</div>

<!-- Add IP form -->
<div class="box">
  <h3>➕ Add IP — <?= htmlspecialchars($location) ?> / <?= htmlspecialchars($zone) ?><?= $selectedVlan ? ' / VLAN '.$selectedVlan : '' ?></h3>
  <?php if (!$scopeVlans): ?>
    <p style="color:#64748b;font-size:13px">Create a VLAN above before adding IPs.</p>
  <?php else: ?>
    <form method="post">
      <input type="hidden" name="action" value="add_ip">
      <input type="hidden" name="location" value="<?= htmlspecialchars($location) ?>">
      <input type="hidden" name="zone"     value="<?= htmlspecialchars($zone) ?>">
      <div class="form-grid">
        <div class="form-group">
          <label>IP Address *</label>
          <input name="ip" placeholder="e.g. 192.168.1.10" required>
        </div>
        <div class="form-group">
          <label>Hostname</label>
          <input name="hostname" placeholder="e.g. srv-01">
        </div>
        <div class="form-group">
          <label>VLAN *</label>
          <select name="vlan" required>
            <option value="">Select VLAN</option>
            <?php foreach ($scopeVlans as $v): $vid = (string)$v['vlan_id']; ?>
              <option value="<?= htmlspecialchars($vid) ?>" <?= $selectedVlan === $vid ? 'selected' : '' ?>>
                <?= htmlspecialchars($vid . ($v['vlan_name'] ? ' — '.$v['vlan_name'] : '')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Status</label>
          <select name="status">
            <option>Free</option><option>Reserved</option><option>Static</option>
          </select>
        </div>
        <div class="form-group">
          <label>Device</label>
          <input name="device" placeholder="e.g. Router">
        </div>
        <div class="form-group">
          <label>OS</label>
          <input name="os" placeholder="e.g. Linux">
        </div>
        <div class="form-group">
          <label>Owner</label>
          <input name="owner" placeholder="e.g. NetOps">
        </div>
        <div class="form-group">
          <label>Remarks</label>
          <input name="remarks" placeholder="Optional notes">
        </div>
      </div>
      <div style="margin-top:14px">
        <button type="submit" class="btn btn-success">Create IP</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<!-- IP table -->
<div class="box">
  <h3>
    IP Addresses —
    <?= htmlspecialchars($location) ?> / <?= htmlspecialchars($zone) ?>
    <?= $selectedVlan ? ' / VLAN '.htmlspecialchars($selectedVlan) : '' ?>
    <span style="font-size:13px;font-weight:400;color:#64748b;margin-left:8px">(<?= count($scopeIps) ?> records)</span>
  </h3>
  <?php if (!$scopeIps): ?>
    <div class="empty"><div class="empty-icon">📭</div><p>No IPs in this scope</p></div>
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
          <?php foreach ($scopeIps as $ip): ?>
            <tr>
              <td class="ip"><?= htmlspecialchars((string)$ip['ip']) ?></td>
              <td><?= htmlspecialchars((string)($ip['hostname'] ?? '')) ?></td>
              <td><?= htmlspecialchars((string)$ip['location']) ?></td>
              <td><?= htmlspecialchars((string)$ip['zone']) ?></td>
              <td><?= htmlspecialchars((string)$ip['vlan']) ?></td>
              <td><?= htmlspecialchars((string)($ip['device'] ?? '')) ?></td>
              <td><?= htmlspecialchars((string)($ip['os'] ?? '')) ?></td>
              <td><?= statusBadge((string)$ip['status']) ?></td>
              <td><?= htmlspecialchars((string)($ip['owner'] ?? '')) ?></td>
              <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars((string)($ip['remarks'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- All VLANs table -->
<div class="box">
  <h3>🗂 All VLANs</h3>
  <?php if (!$allVlans): ?>
    <div class="empty"><div class="empty-icon">📂</div><p>No VLANs yet</p></div>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Location</th><th>Zone</th><th>VLAN ID</th><th>Name</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($allVlans as $v): ?>
            <tr>
              <td><?= htmlspecialchars((string)$v['location']) ?></td>
              <td><?= htmlspecialchars((string)$v['zone']) ?></td>
              <td><strong><?= htmlspecialchars((string)$v['vlan_id']) ?></strong></td>
              <td><?= htmlspecialchars((string)($v['vlan_name'] ?? '')) ?></td>
              <td><?= statusBadge((string)$v['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php renderFooter(); ?>
