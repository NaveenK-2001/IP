<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/ui.php';

/* ── CSV Export ── */
if (($_GET['export'] ?? '') === 'ips') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ip-report-' . date('Ymd-His') . '.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, ['IP','Hostname','Location','Zone','VLAN','Device','OS','Status','Owner','Remarks']);
    foreach (getIpData() as $r)
        fputcsv($o, [
            $r['ip']       ?? '', $r['hostname'] ?? '', $r['location'] ?? '', $r['zone'] ?? '',
            $r['vlan']     ?? '', $r['device']   ?? '', $r['os']       ?? '', $r['status']   ?? '',
            $r['owner']    ?? '', $r['remarks']  ?? '',
        ]);
    fclose($o);
    exit;
}

/* ── CSV Import ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'import_csv') {
    try {
        if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK)
            throw new RuntimeException('Please upload a valid CSV file.');

        $fp = fopen($_FILES['csv']['tmp_name'], 'r');
        if (!$fp) throw new RuntimeException('Cannot open the uploaded file.');

        $count  = 0;
        $errors = [];
        fgetcsv($fp); // skip header row

        while (($row = fgetcsv($fp)) !== false) {
            if (!isset($row[0]) || trim((string)$row[0]) === '') continue;

            // Support both:
            //   Extended (10-col): IP,Hostname,Location,Zone,VLAN,Device,OS,Status,Owner,Remarks
            //   Legacy   (7-col):  IP,Location,Zone,VLAN,Device,Status,Remarks
            $ext = count($row) >= 10;
            try {
                addIp([
                    'ip'       => trim((string)($row[0] ?? '')),
                    'hostname' => $ext ? trim((string)($row[1] ?? '')) : '',
                    'location' => strtoupper(trim((string)($ext ? ($row[2] ?? 'HYDE') : ($row[1] ?? 'HYDE')))),
                    'zone'     => strtoupper(trim((string)($ext ? ($row[3] ?? 'ZONE1') : ($row[2] ?? 'ZONE1')))),
                    'vlan'     => trim((string)($ext ? ($row[4] ?? '') : ($row[3] ?? ''))),
                    'device'   => trim((string)($ext ? ($row[5] ?? '') : ($row[4] ?? ''))),
                    'os'       => $ext ? trim((string)($row[6] ?? '')) : '',
                    'status'   => trim((string)($ext ? ($row[7] ?? 'Free') : ($row[5] ?? 'Free'))),
                    'owner'    => $ext ? trim((string)($row[8] ?? '')) : '',
                    'remarks'  => trim((string)($ext ? ($row[9] ?? '') : ($row[6] ?? ''))),
                ]);
                $count++;
            } catch (Throwable $e) {
                $errors[] = 'Row ' . ($count + count($errors) + 2) . ': ' . $e->getMessage();
            }
        }
        fclose($fp);

        $msg = "Imported {$count} record(s).";
        if ($errors) $msg .= ' Skipped: ' . implode('; ', array_slice($errors, 0, 5));
        redirectWithMessage('reports.php', $msg, $errors ? 'warning' : 'success');
    } catch (Throwable $e) {
        redirectWithMessage('reports.php', $e->getMessage(), 'error');
    }
}

$stats = getStats();
$loc   = getLocationStats();

renderHeader('📄 Reports — NetVault', 'reports.php');
?>

<div class="page-title">📄 Reports</div>
<div class="page-sub">Export, import and review statistics</div>

<!-- Stats cards -->
<div class="stat-grid" style="margin-bottom:20px">
  <div class="stat-card blue">
    <div class="stat-icon">🌐</div>
    <div class="stat-label">Total IPs</div>
    <div class="stat-value"><?= $stats['totalIPs'] ?></div>
  </div>
  <div class="stat-card green">
    <div class="stat-icon">🟢</div>
    <div class="stat-label">Free</div>
    <div class="stat-value"><?= $stats['free'] ?></div>
  </div>
  <div class="stat-card amber">
    <div class="stat-icon">🟡</div>
    <div class="stat-label">Reserved</div>
    <div class="stat-value"><?= $stats['reserved'] ?></div>
  </div>
  <div class="stat-card purple">
    <div class="stat-icon">🟣</div>
    <div class="stat-label">Static</div>
    <div class="stat-value"><?= $stats['static'] ?></div>
  </div>
</div>

<!-- Export -->
<div class="box">
  <h3>⬇️ Export</h3>
  <a class="btn btn-success" href="reports.php?export=ips">
    ⬇ Download IP Report (CSV)
  </a>
  <p style="margin-top:10px;font-size:12px;color:#64748b">
    Format: IP, Hostname, Location, Zone, VLAN, Device, OS, Status, Owner, Remarks
  </p>
</div>

<!-- Import -->
<div class="box">
  <h3>⬆️ Import CSV</h3>
  <p style="font-size:13px;color:#64748b;margin-bottom:14px">
    <strong>Extended format (10 cols):</strong> IP, Hostname, Location, Zone, VLAN, Device, OS, Status, Owner, Remarks<br>
    <strong>Legacy format (7 cols):</strong> IP, Location, Zone, VLAN, Device, Status, Remarks<br>
    The VLAN must already exist in the specified Location/Zone scope.
  </p>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="import_csv">
    <div class="form-grid" style="grid-template-columns:1fr auto">
      <div class="form-group">
        <label>CSV File</label>
        <input type="file" name="csv" accept=".csv" required>
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button type="submit" class="btn btn-primary">⬆ Import</button>
      </div>
    </div>
  </form>
</div>

<!-- Location summary -->
<div class="box">
  <h3>📍 Location Summary</h3>
  <?php if (!$loc): ?>
    <div class="empty"><div class="empty-icon">📭</div><p>No data yet</p></div>
  <?php else: ?>
    <div class="table-scroll">
      <table>
        <thead><tr><th>Location</th><th>Total</th><th>Free</th><th>Reserved</th><th>Static</th></tr></thead>
        <tbody>
          <?php foreach ($loc as $r): ?>
            <tr>
              <td><strong><?= htmlspecialchars((string)$r['location']) ?></strong></td>
              <td><?= (int)$r['total'] ?></td>
              <td style="color:#34d399"><?= (int)$r['free'] ?></td>
              <td style="color:#fbbf24"><?= (int)$r['reserved'] ?></td>
              <td style="color:#a78bfa"><?= (int)$r['static'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php renderFooter(); ?>
