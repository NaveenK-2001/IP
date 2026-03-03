<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/ui.php';

$locations = getAllowedLocations();
$zones     = getAllowedZones();

/* ── POST handling ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = (string)($_POST['action'] ?? '');
    try {
        if ($a === 'delete_ip')   deleteIp((int)($_POST['id']   ?? 0));
        if ($a === 'update_ip')   updateIp((int)($_POST['id']   ?? 0), $_POST);
        if ($a === 'delete_vlan') deleteVlan((int)($_POST['id'] ?? 0));
        if ($a === 'update_vlan') updateVlan((int)($_POST['id'] ?? 0), $_POST);
        // FIX: preserve filter params on redirect
        $qs = http_build_query(array_filter([
            'search'   => $_POST['_search']   ?? '',
            'status'   => $_POST['_status']   ?? '',
            'location' => $_POST['_location'] ?? '',
            'zone'     => $_POST['_zone']     ?? '',
        ]));
        redirectWithMessage('manage.php' . ($qs ? '?'.$qs : ''), 'Updated successfully.');
    } catch (Throwable $e) {
        redirectWithMessage('manage.php', $e->getMessage(), 'error');
    }
}

/* ── Filters ── */
$search         = strtolower(trim((string)($_GET['search']   ?? '')));
$statusFilter   = trim((string)($_GET['status']   ?? ''));
$locationFilter = strtoupper(trim((string)($_GET['location'] ?? '')));
$zoneFilter     = strtoupper(trim((string)($_GET['zone']     ?? '')));

/* ── Data ── */
$ips   = getIpData();
$vlans = getVlanData();

$ipFiltered = array_values(array_filter($ips, function(array $r) use ($search, $statusFilter, $locationFilter, $zoneFilter): bool {
    $okSearch = $search === ''
        || str_contains(strtolower((string)($r['ip']       ?? '')), $search)
        || str_contains(strtolower((string)($r['device']   ?? '')), $search)
        || str_contains(strtolower((string)($r['hostname'] ?? '')), $search)
        || str_contains(strtolower((string)($r['owner']    ?? '')), $search);
    $okStatus = $statusFilter   === '' || (string)($r['status']   ?? '') === $statusFilter;
    $okLoc    = $locationFilter === '' || (string)($r['location']  ?? '') === $locationFilter;
    $okZone   = $zoneFilter     === '' || (string)($r['zone']      ?? '') === $zoneFilter;
    return $okSearch && $okStatus && $okLoc && $okZone;
}));

/* ── Edit records (inline) ── */
$editIpId   = (int)($_GET['edit_ip']   ?? 0);
$editVlanId = (int)($_GET['edit_vlan'] ?? 0);
$ipRecord   = null; foreach ($ips   as $r) if ((int)$r['id'] === $editIpId)   { $ipRecord   = $r; break; }
$vlanRecord = null; foreach ($vlans as $r) if ((int)$r['id'] === $editVlanId) { $vlanRecord  = $r; break; }

// VLANs for the scope of the IP being edited
$scopeForEdit = $ipRecord ? getVlansForScope((string)$ipRecord['location'], (string)$ipRecord['zone']) : [];

renderHeader('🛠 Manage — NetVault', 'manage.php');

/* ── Current filter query string (for back links) ── */
$filterQs = http_build_query(array_filter([
    'search'   => $search,
    'status'   => $statusFilter,
    'location' => $locationFilter,
    'zone'     => $zoneFilter,
]));
$filterBack = 'manage.php' . ($filterQs ? '?'.$filterQs : '');
?>

<div class="page-title">🛠 Manage</div>
<div class="page-sub">Search, edit and delete IP & VLAN records</div>

<!-- Filter form -->
<div class="box">
  <h3>🔍 Filter</h3>
  <form method="get">
    <div class="form-grid">
      <div class="form-group">
        <label>Search</label>
        <input name="search" value="<?= htmlspecialchars($search) ?>" placeholder="IP, device, hostname, owner…">
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <option value="">All Status</option>
          <?php foreach (['Free','Reserved','Static'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Location</label>
        <select name="location">
          <option value="">All Locations</option>
          <?php foreach ($locations as $l): ?>
            <option value="<?= $l ?>" <?= $locationFilter === $l ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Zone</label>
        <select name="zone">
          <option value="">All Zones</option>
          <?php foreach ($zones as $z): ?>
            <option value="<?= $z ?>" <?= $zoneFilter === $z ? 'selected' : '' ?>><?= $z ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button type="submit" class="btn btn-primary">Apply Filter</button>
      </div>
    </div>
  </form>
</div>

<!-- Edit IP (inline) -->
<?php if ($ipRecord): ?>
<div class="box" style="border-color:rgba(59,130,246,.35)">
  <h3>✏️ Edit IP #<?= (int)$ipRecord['id'] ?></h3>
  <form method="post">
    <input type="hidden" name="action"    value="update_ip">
    <input type="hidden" name="id"        value="<?= (int)$ipRecord['id'] ?>">
    <!-- Pass filter params back through POST -->
    <input type="hidden" name="_search"   value="<?= htmlspecialchars($search) ?>">
    <input type="hidden" name="_status"   value="<?= htmlspecialchars($statusFilter) ?>">
    <input type="hidden" name="_location" value="<?= htmlspecialchars($locationFilter) ?>">
    <input type="hidden" name="_zone"     value="<?= htmlspecialchars($zoneFilter) ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>IP Address *</label>
        <input name="ip" value="<?= htmlspecialchars((string)$ipRecord['ip']) ?>" required>
      </div>
      <div class="form-group">
        <label>Hostname</label>
        <input name="hostname" value="<?= htmlspecialchars((string)($ipRecord['hostname'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label>Location</label>
        <select name="location">
          <?php foreach ($locations as $l): ?>
            <option value="<?= $l ?>" <?= (string)$ipRecord['location'] === $l ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Zone</label>
        <select name="zone">
          <?php foreach ($zones as $z): ?>
            <option value="<?= $z ?>" <?= (string)$ipRecord['zone'] === $z ? 'selected' : '' ?>><?= $z ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>VLAN *</label>
        <select name="vlan" required>
          <?php foreach ($scopeForEdit as $v): ?>
            <option value="<?= htmlspecialchars((string)$v['vlan_id']) ?>"
              <?= (string)$ipRecord['vlan'] === (string)$v['vlan_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars((string)$v['vlan_id'] . ($v['vlan_name'] ? ' — '.$v['vlan_name'] : '')) ?>
            </option>
          <?php endforeach; ?>
          <?php if (!$scopeForEdit): ?>
            <option value="">No VLANs in this scope</option>
          <?php endif; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <?php foreach (['Free','Reserved','Static'] as $s): ?>
            <option value="<?= $s ?>" <?= (string)$ipRecord['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Device</label>
        <input name="device" value="<?= htmlspecialchars((string)($ipRecord['device'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label>OS</label>
        <input name="os" value="<?= htmlspecialchars((string)($ipRecord['os'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label>Owner</label>
        <input name="owner" value="<?= htmlspecialchars((string)($ipRecord['owner'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label>Remarks</label>
        <input name="remarks" value="<?= htmlspecialchars((string)($ipRecord['remarks'] ?? '')) ?>">
      </div>
    </div>
    <div style="margin-top:14px;display:flex;gap:10px">
      <button type="submit" class="btn btn-primary">Save Changes</button>
      <a class="btn btn-ghost" href="<?= htmlspecialchars($filterBack) ?>">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- Edit VLAN (inline) -->
<?php if ($vlanRecord): ?>
<div class="box" style="border-color:rgba(16,185,129,.35)">
  <h3>✏️ Edit VLAN #<?= (int)$vlanRecord['id'] ?></h3>
  <form method="post">
    <input type="hidden" name="action" value="update_vlan">
    <input type="hidden" name="id"     value="<?= (int)$vlanRecord['id'] ?>">
    <div class="form-grid">
      <div class="form-group">
        <label>VLAN ID *</label>
        <input name="vlan_id" value="<?= htmlspecialchars((string)$vlanRecord['vlan_id']) ?>" required>
      </div>
      <div class="form-group">
        <label>VLAN Name</label>
        <input name="vlan_name" value="<?= htmlspecialchars((string)($vlanRecord['vlan_name'] ?? '')) ?>">
      </div>
      <div class="form-group">
        <label>Location</label>
        <select name="location">
          <?php foreach ($locations as $l): ?>
            <option value="<?= $l ?>" <?= (string)$vlanRecord['location'] === $l ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Zone</label>
        <select name="zone">
          <?php foreach ($zones as $z): ?>
            <option value="<?= $z ?>" <?= (string)$vlanRecord['zone'] === $z ? 'selected' : '' ?>><?= $z ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Status</label>
        <select name="status">
          <option value="Active"   <?= (string)$vlanRecord['status'] === 'Active'   ? 'selected' : '' ?>>Active</option>
          <option value="Inactive" <?= (string)$vlanRecord['status'] === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
      </div>
    </div>
    <div style="margin-top:14px;display:flex;gap:10px">
      <button type="submit" class="btn btn-primary">Save VLAN</button>
      <a class="btn btn-ghost" href="<?= htmlspecialchars($filterBack) ?>">Cancel</a>
    </div>
  </form>
</div>
<?php endif; ?>

<!-- IP Records table -->
<div class="box">
  <h3>
    IP Records
    <span style="font-size:13px;font-weight:400;color:#64748b;margin-left:8px">(<?= count($ipFiltered) ?> records)</span>
    <?php if ($search || $statusFilter || $locationFilter || $zoneFilter): ?>
      <a href="manage.php" class="btn btn-ghost btn-xs" style="margin-left:10px">✕ Clear filter</a>
    <?php endif; ?>
  </h3>
  <?php if (!$ipFiltered): ?>
    <div class="empty"><div class="empty-icon">🔍</div><p>No records match your filter</p></div>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead>
          <tr>
            <th>IP</th><th>Hostname</th><th>Location</th><th>Zone</th>
            <th>VLAN</th><th>Device</th><th>OS</th><th>Status</th>
            <th>Owner</th><th>Remarks</th><th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($ipFiltered as $ip): ?>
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
              <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars((string)($ip['remarks'] ?? '')) ?></td>
              <td>
                <div class="act-wrap">
                  <button class="act-btn" data-act-toggle>
                    ⚙ Actions <span class="chevron">▼</span>
                  </button>
                  <div class="act-menu">
                    <a class="act-edit" href="manage.php?edit_ip=<?= (int)$ip['id'] ?>&<?= $filterQs ?>">
                      ✏️ Edit
                    </a>
                    <div class="act-divider"></div>
                    <form method="post" onsubmit="return confirm('Delete IP <?= htmlspecialchars((string)$ip['ip'], ENT_QUOTES) ?>?')">
                      <input type="hidden" name="action"    value="delete_ip">
                      <input type="hidden" name="id"        value="<?= (int)$ip['id'] ?>">
                      <input type="hidden" name="_search"   value="<?= htmlspecialchars($search) ?>">
                      <input type="hidden" name="_status"   value="<?= htmlspecialchars($statusFilter) ?>">
                      <input type="hidden" name="_location" value="<?= htmlspecialchars($locationFilter) ?>">
                      <input type="hidden" name="_zone"     value="<?= htmlspecialchars($zoneFilter) ?>">
                      <button type="submit" class="act-del">🗑️ Delete</button>
                    </form>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- VLAN Records table -->
<div class="box">
  <h3>🗂 VLAN Records <span style="font-size:13px;font-weight:400;color:#64748b;margin-left:8px">(<?= count($vlans) ?>)</span></h3>
  <?php if (!$vlans): ?>
    <div class="empty"><div class="empty-icon">📂</div><p>No VLANs yet</p></div>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Location</th><th>Zone</th><th>VLAN ID</th><th>Name</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($vlans as $v): ?>
            <tr>
              <td><?= htmlspecialchars((string)$v['location']) ?></td>
              <td><?= htmlspecialchars((string)$v['zone']) ?></td>
              <td><strong><?= htmlspecialchars((string)$v['vlan_id']) ?></strong></td>
              <td><?= htmlspecialchars((string)($v['vlan_name'] ?? '')) ?></td>
              <td><?= statusBadge((string)$v['status']) ?></td>
              <td>
                <div class="act-wrap">
                  <button class="act-btn" data-act-toggle>
                    ⚙ Actions <span class="chevron">▼</span>
                  </button>
                  <div class="act-menu">
                    <a class="act-edit" href="manage.php?edit_vlan=<?= (int)$v['id'] ?>&<?= $filterQs ?>">
                      ✏️ Edit
                    </a>
                    <div class="act-divider"></div>
                    <form method="post" onsubmit="return confirm('Delete VLAN <?= htmlspecialchars((string)$v['vlan_id'], ENT_QUOTES) ?> and all its IPs?')">
                      <input type="hidden" name="action" value="delete_vlan">
                      <input type="hidden" name="id"     value="<?= (int)$v['id'] ?>">
                      <button type="submit" class="act-del">🗑️ Delete</button>
                    </form>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php renderFooter(); ?>
