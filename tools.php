<?php
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/ui.php';

renderHeader('🧰 IP Tools — NetVault', 'tools.php');
?>

<div class="page-title">🧰 IP Tools</div>
<div class="page-sub">Network calculators and lookup utilities</div>

<!-- Tab strip -->
<div class="tools-tabs" id="toolTabs">
  <button class="ttab active" data-tool="subnet">📐 Subnet Calc</button>
  <button class="ttab" data-tool="ispinfo">🌍 ISP / IP Info</button>
  <button class="ttab" data-tool="vlanusage">📊 VLAN Dashboard</button>
  <button class="ttab" data-tool="iprange">📋 IP Range Gen</button>
</div>

<!-- ── 1. SUBNET CALCULATOR ─────────────────────────── -->
<div class="tool-panel active" id="tool-subnet">
  <div class="box">
    <h3>📐 Subnet Calculator</h3>
    <p class="tool-desc">Enter a CIDR address to compute network details — network address, broadcast, host range, mask, and more.</p>
    <div class="form-grid" style="grid-template-columns:1fr auto;margin-top:14px">
      <div class="form-group">
        <label>IP / CIDR (e.g. 192.168.1.0/24)</label>
        <input id="subnetInput" placeholder="192.168.1.0/24" oninput="calcSubnet()" autocomplete="off">
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button class="btn btn-primary" onclick="calcSubnet()">⚡ Calculate</button>
      </div>
    </div>
    <div id="subnetOut" style="display:none;margin-top:18px">
      <div class="subnet-grid" id="subnetGrid"></div>
      <div style="margin-top:12px;display:flex;gap:10px">
        <button class="btn btn-success btn-sm" onclick="downloadSubnetResult()">⬇ Download Result</button>
      </div>
    </div>
  </div>
</div>

<!-- ── 2. ISP / IP INFO ──────────────────────────────── -->
<div class="tool-panel" id="tool-ispinfo">
  <div class="box">
    <h3>🌍 ISP / IP Information Checker</h3>
    <p class="tool-desc">Look up geolocation, ISP, ASN, timezone and other metadata for any public IP address. Leave blank to check your own IP.</p>
    <div class="form-grid" style="grid-template-columns:1fr auto;margin-top:14px">
      <div class="form-group">
        <label>IP Address (leave blank for your IP)</label>
        <input id="ispHost" placeholder="e.g. 8.8.8.8 (blank = my IP)" autocomplete="off">
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button class="btn btn-primary" onclick="runIspInfo()">🔎 Lookup</button>
      </div>
    </div>
    <div class="tool-output" id="ispOut" style="display:none"></div>
    <div id="ispActions" style="display:none;margin-top:12px;display:flex;gap:10px">
      <button class="btn btn-success btn-sm" onclick="downloadIspResult()">⬇ Download Result</button>
    </div>
  </div>
</div>

<!-- ── 3. VLAN / IP USAGE DASHBOARD ─────────────────── -->
<div class="tool-panel" id="tool-vlanusage">
  <div class="box">
    <h3>📊 VLAN / IP Usage Dashboard</h3>
    <p class="tool-desc">Live view of IP utilisation across all VLANs in your inventory — showing free, reserved and static counts per VLAN.</p>
    <?php
    $allVlans = getVlanData();
    $allIps   = getIpData();
    // Group IPs by location+zone+vlan
    $usage = [];
    foreach ($allIps as $ip) {
        $key = $ip['location'].'|'.$ip['zone'].'|'.$ip['vlan'];
        if (!isset($usage[$key])) $usage[$key] = ['free'=>0,'reserved'=>0,'static'=>0,'total'=>0];
        $usage[$key]['total']++;
        $s = strtolower((string)$ip['status']);
        if (isset($usage[$key][$s])) $usage[$key][$s]++;
    }
    $totalIps = count($allIps);
    $freeCount = count(array_filter($allIps, fn($r) => $r['status']==='Free'));
    $resCount  = count(array_filter($allIps, fn($r) => $r['status']==='Reserved'));
    $staCount  = count(array_filter($allIps, fn($r) => $r['status']==='Static'));
    ?>
    <!-- Summary bar -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px;margin-top:14px">
      <?php
      $sum = [
        ['Total IPs', $totalIps, '#60a5fa','🌐'],
        ['Free',      $freeCount,'#34d399','🟢'],
        ['Reserved',  $resCount, '#fbbf24','🟡'],
        ['Static',    $staCount, '#a78bfa','🟣'],
      ];
      foreach ($sum as [$label,$val,$color,$icon]):
      ?>
      <div style="background:#0f172a;border:1px solid rgba(99,179,237,.12);border-radius:10px;padding:14px;text-align:center">
        <div style="font-size:20px"><?= $icon ?></div>
        <div style="font-size:24px;font-weight:800;color:<?= $color ?>;line-height:1.2"><?= $val ?></div>
        <div style="font-size:11px;color:#64748b;text-transform:uppercase;letter-spacing:.7px"><?= $label ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if (!$allVlans): ?>
      <div class="empty"><div class="empty-icon">📂</div><p>No VLANs configured yet. Go to Inventory to create VLANs.</p></div>
    <?php else: ?>
    <div class="table-scroll" style="max-height:500px">
      <table>
        <thead>
          <tr>
            <th>Location</th><th>Zone</th><th>VLAN ID</th><th>VLAN Name</th>
            <th>VLAN Status</th><th>Total IPs</th><th>Free</th><th>Reserved</th><th>Static</th><th>Usage %</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($allVlans as $v):
            $key  = $v['location'].'|'.$v['zone'].'|'.$v['vlan_id'];
            $u    = $usage[$key] ?? ['free'=>0,'reserved'=>0,'static'=>0,'total'=>0];
            $pct  = $u['total'] > 0 ? round((($u['reserved']+$u['static'])/$u['total'])*100) : 0;
            $barC = $pct > 80 ? '#f87171' : ($pct > 50 ? '#fbbf24' : '#34d399');
          ?>
            <tr>
              <td><?= htmlspecialchars($v['location']) ?></td>
              <td><?= htmlspecialchars($v['zone']) ?></td>
              <td><strong style="color:#60a5fa"><?= htmlspecialchars($v['vlan_id']) ?></strong></td>
              <td><?= htmlspecialchars($v['vlan_name'] ?? '') ?></td>
              <td><?= statusBadge($v['status']) ?></td>
              <td><?= $u['total'] ?></td>
              <td style="color:#34d399"><?= $u['free'] ?></td>
              <td style="color:#fbbf24"><?= $u['reserved'] ?></td>
              <td style="color:#a78bfa"><?= $u['static'] ?></td>
              <td style="min-width:120px">
                <div style="display:flex;align-items:center;gap:8px">
                  <div style="flex:1;height:7px;background:#0f172a;border-radius:4px;overflow:hidden">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $barC ?>;border-radius:4px;transition:width .4s ease"></div>
                  </div>
                  <span style="font-size:11px;color:#64748b;min-width:32px"><?= $pct ?>%</span>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div style="margin-top:12px">
      <button class="btn btn-success btn-sm" onclick="downloadVlanDashboard()">⬇ Download Dashboard Data</button>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- ── 4. IP RANGE GENERATOR ─────────────────────────── -->
<div class="tool-panel" id="tool-iprange">
  <div class="box">
    <h3>📋 IP Range Generator</h3>
    <p class="tool-desc">Generate a list of all IP addresses between a start and end address, or from a CIDR block. Export as CSV.</p>
    <div class="form-grid" style="margin-top:14px">
      <div class="form-group">
        <label>Mode</label>
        <select id="rangeMode" onchange="toggleRangeMode()">
          <option value="range">Start–End Range</option>
          <option value="cidr">CIDR Block</option>
        </select>
      </div>
      <div class="form-group" id="rangeStartGroup">
        <label>Start IP</label>
        <input id="rangeStart" placeholder="e.g. 192.168.1.1">
      </div>
      <div class="form-group" id="rangeEndGroup">
        <label>End IP</label>
        <input id="rangeEnd" placeholder="e.g. 192.168.1.50">
      </div>
      <div class="form-group" id="rangeCidrGroup" style="display:none">
        <label>CIDR</label>
        <input id="rangeCidr" placeholder="e.g. 10.0.0.0/28">
      </div>
      <div class="form-group" style="justify-content:flex-end">
        <button class="btn btn-primary" onclick="runRangeGen()">⚡ Generate</button>
      </div>
    </div>
    <div id="rangeOut" style="display:none;margin-top:16px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
        <span id="rangeMeta" style="font-size:13px;color:#64748b"></span>
        <button class="btn btn-success btn-sm" onclick="exportRangeCsv()">⬇ Export CSV</button>
      </div>
      <div class="table-scroll" style="max-height:360px">
        <table>
          <thead><tr><th>#</th><th>IP Address</th><th>Octet 1</th><th>Octet 2</th><th>Octet 3</th><th>Octet 4</th></tr></thead>
          <tbody id="rangeTable"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════ STYLES ═══════════════════════ -->
<style>
.tools-tabs{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:22px}
.ttab{
  padding:8px 16px;border-radius:9px;border:1px solid rgba(99,179,237,.15);
  background:rgba(30,41,59,.8);color:#64748b;font-size:12px;font-weight:600;
  cursor:pointer;font-family:inherit;transition:all .15s ease;white-space:nowrap;
}
.ttab:hover{background:rgba(99,179,237,.1);color:#e2e8f0;border-color:rgba(99,179,237,.3)}
.ttab.active{background:linear-gradient(135deg,rgba(37,99,235,.4),rgba(99,102,241,.25));color:#fff;border-color:rgba(99,179,237,.4);box-shadow:0 0 12px rgba(37,99,235,.2)}
.tool-panel{display:none}
.tool-panel.active{display:block}
.tool-desc{font-size:13px;color:#64748b;margin-bottom:4px}
.tool-output{
  margin-top:18px;padding:16px;border-radius:10px;
  background:#0f172a;border:1px solid rgba(99,179,237,.1);
  font-family:'Cascadia Code','Consolas',monospace;font-size:13px;
  line-height:1.7;white-space:pre-wrap;word-break:break-word;
  max-height:420px;overflow-y:auto;
}
.tool-output::-webkit-scrollbar{width:6px}
.tool-output::-webkit-scrollbar-track{background:#0f172a}
.tool-output::-webkit-scrollbar-thumb{background:#334155;border-radius:3px}
.tout-ok{color:#34d399}
.tout-warn{color:#fbbf24}
.tout-err{color:#f87171}
.tout-info{color:#60a5fa}
.tout-dim{color:#475569}
.spin{display:inline-block;animation:spin .7s linear infinite}
@keyframes spin{to{transform:rotate(360deg)}}

/* Subnet result grid - FIXED LAYOUT */
.subnet-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(280px,1fr));
  gap:10px;
}
.sn-row{
  background:#0f172a;
  border:1px solid rgba(99,179,237,.1);
  border-radius:9px;
  padding:12px 16px;
  display:flex;
  flex-direction:column;
  gap:4px;
}
.sn-label{
  font-size:10px;
  font-weight:700;
  text-transform:uppercase;
  letter-spacing:.8px;
  color:#64748b;
}
.sn-value{
  font-family:'Cascadia Code','Consolas',monospace;
  font-size:14px;
  color:#e2e8f0;
  font-weight:600;
  word-break:break-all;
  overflow-wrap:break-word;
}
.sn-value.hi{color:#60a5fa}

/* ISP info grid */
.isp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;margin-top:14px}
.isp-row{background:#0f172a;border:1px solid rgba(99,179,237,.1);border-radius:9px;padding:12px 16px}
.isp-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#64748b;margin-bottom:4px}
.isp-value{font-size:14px;color:#e2e8f0;font-weight:600;word-break:break-word}
</style>

<!-- ═══════════════════════ SCRIPTS ═══════════════════════ -->
<script>
/* ── Global storage for download ──────────────────────────── */
let _subnetRawOutput = '';
let _ispRawOutput = '';

/* ── Tab navigation ──────────────────────────────────── */
document.querySelectorAll('.ttab').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.ttab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tool-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tool-' + btn.dataset.tool).classList.add('active');
  });
});

/* ── Helpers ─────────────────────────────────────────── */
function show(id) { const el = document.getElementById(id); el.style.display = ''; return el; }
function hide(id) { document.getElementById(id).style.display = 'none'; }
function html(id, h) { document.getElementById(id).innerHTML = h; }
function val(id)  { return document.getElementById(id).value.trim(); }
function ipToLong(ip) {
  const p = ip.split('.').map(Number);
  if (p.length !== 4 || p.some(x => isNaN(x)||x<0||x>255)) return null;
  return (p[0]*16777216 + p[1]*65536 + p[2]*256 + p[3]) >>> 0;
}
function longToIp(n) {
  return [n>>>24&255,(n>>>16)&255,(n>>>8)&255,n&255].join('.');
}
function loading(id, msg) {
  show(id).innerHTML = `<span class="tout-info"><span class="spin">⏳</span> ${msg}</span>`;
}
function downloadFile(filename, content) {
  const a = document.createElement('a');
  a.href = URL.createObjectURL(new Blob([content], {type:'text/plain;charset=utf-8'}));
  a.download = filename;
  a.click();
}
function getTimestamp() {
  const now = new Date();
  const pad = n => String(n).padStart(2, '0');
  return `${pad(now.getMonth()+1)}/${pad(now.getDate())}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
}
function escapeHtml(text) {
  const div = document.createElement('div');
  div.textContent = text;
  return div.innerHTML;
}

/* ════════════════════════════════════════════════════════
   1. SUBNET CALCULATOR — pure client-side math
════════════════════════════════════════════════════════ */
function calcSubnet() {
  const raw = val('subnetInput');
  if (!raw) return;
  const out = document.getElementById('subnetOut');
  if (!raw.includes('/')) { out.style.display='none'; return; }

  const [ipStr, prefStr] = raw.split('/');
  const prefix = parseInt(prefStr, 10);
  if (isNaN(prefix) || prefix < 0 || prefix > 32) { out.style.display='none'; return; }
  const parts = ipStr.split('.').map(Number);
  if (parts.length !== 4 || parts.some(p => isNaN(p)||p<0||p>255)) { out.style.display='none'; return; }

  const ipLong   = ipToLong(ipStr);
  const mask     = prefix === 0 ? 0 : (0xFFFFFFFF << (32-prefix)) >>> 0;
  const network  = (ipLong & mask) >>> 0;
  const bcast    = (network | (~mask >>> 0)) >>> 0;
  const first    = prefix >= 31 ? network : (network+1)>>>0;
  const last     = prefix >= 31 ? bcast   : (bcast-1)>>>0;
  const total    = Math.pow(2, 32-prefix);
  const usable   = prefix >= 31 ? 0 : Math.max(0, total-2);

  const b2d = n => [(n>>>24)&255,(n>>>16)&255,(n>>>8)&255,n&255].join('.');
  const toWild = n => [~n>>>24&255,~n>>>16&255,~n>>>8&255,~n&255].join('.');
  const toBin  = n => ('00000000000000000000000000000000'+n.toString(2)).slice(-32).match(/.{8}/g).join('.');
  const iclass = parts[0]<128?'A':parts[0]<192?'B':parts[0]<224?'C':parts[0]<240?'D (Multicast)':'E (Reserved)';
  const isPriv = (parts[0]===10)||(parts[0]===172&&parts[1]>=16&&parts[1]<=31)||(parts[0]===192&&parts[1]===168);

  const rows = [
    ['Network Address',  b2d(network),          'hi'],
    ['Broadcast Address',b2d(bcast),             'hi'],
    ['Subnet Mask',      b2d(mask),              ''],
    ['Wildcard Mask',    toWild(mask),            ''],
    ['First Host',       prefix>=31?'N/A':b2d(first), ''],
    ['Last Host',        prefix>=31?'N/A':b2d(last),  ''],
    ['CIDR Prefix',      '/'+prefix,             ''],
    ['Total Addresses',  total.toLocaleString(), ''],
    ['Usable Hosts',     usable.toLocaleString(),''],
    ['IP Class',         iclass,                 ''],
    ['Address Type',     isPriv?'Private (RFC1918)':'Public', ''],
    ['Binary Mask',      toBin(mask),            ''],
  ];

  html('subnetGrid', rows.map(([l,v,c]) => `
    <div class="sn-row">
      <div class="sn-label">${l}</div>
      <div class="sn-value ${c}">${escapeHtml(v)}</div>
    </div>`).join(''));
  
  // Store for download
  _subnetRawOutput = `Subnet Calculator Result\n`;
  _subnetRawOutput += `Input: ${raw}\n`;
  _subnetRawOutput += `Timestamp: ${getTimestamp()}\n`;
  _subnetRawOutput += `${'='.repeat(70)}\n\n`;
  rows.forEach(([l,v]) => {
    _subnetRawOutput += `${l.padEnd(20)}: ${v}\n`;
  });
  
  out.style.display = '';
}

function downloadSubnetResult() {
  if (!_subnetRawOutput) return;
  const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, -5).replace('T', '_');
  downloadFile(`Subnet_Calc_${timestamp}.txt`, _subnetRawOutput);
}

/* ════════════════════════════════════════════════════════
   2. ISP / IP INFO  — ipinfo.io (no key needed for basic)
════════════════════════════════════════════════════════ */
async function runIspInfo() {
  const host = val('ispHost') || '';
  hide('ispActions');
  loading('ispOut', 'Fetching IP information…');
  show('ispOut');
  
  try {
    const url = host ? `https://ipinfo.io/${encodeURIComponent(host)}/json` : 'https://ipinfo.io/json';
    const r = await fetch(url);
    if (!r.ok) throw new Error(`HTTP ${r.status}`);
    const d = await r.json();
    if (d.error) throw new Error(d.error.message || 'Lookup failed');

    const fields = [
      ['IP Address', d.ip],
      ['Hostname',   d.hostname || '—'],
      ['City',       d.city || '—'],
      ['Region',     d.region || '—'],
      ['Country',    d.country || '—'],
      ['Location',   d.loc || '—'],
      ['ISP / Org',  d.org || '—'],
      ['ASN',        d.org ? d.org.split(' ')[0] : '—'],
      ['Timezone',   d.timezone || '—'],
      ['Postal',     d.postal || '—'],
    ];
    
    document.getElementById('ispOut').innerHTML =
      `<div class="isp-grid">` +
      fields.map(([l,v])=>`<div class="isp-row"><div class="isp-label">${escapeHtml(l)}</div><div class="isp-value">${escapeHtml(v)}</div></div>`).join('') +
      `</div>`;
    
    // Store for download
    _ispRawOutput = `ISP / IP Information Lookup\n`;
    _ispRawOutput += `Query: ${host || 'My IP'}\n`;
    _ispRawOutput += `Timestamp: ${getTimestamp()}\n`;
    _ispRawOutput += `${'='.repeat(70)}\n\n`;
    fields.forEach(([l,v]) => {
      _ispRawOutput += `${l.padEnd(15)}: ${v}\n`;
    });
    
    show('ispActions');
  } catch(e) {
    html('ispOut', `<span class="tout-err">Error: ${escapeHtml(e.message)}</span>`);
  }
}

function downloadIspResult() {
  if (!_ispRawOutput) return;
  const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, -5).replace('T', '_');
  downloadFile(`IP_Info_${timestamp}.txt`, _ispRawOutput);
}

/* ════════════════════════════════════════════════════════
   3. VLAN DASHBOARD DOWNLOAD
════════════════════════════════════════════════════════ */
function downloadVlanDashboard() {
  const table = document.querySelector('#tool-vlanusage table');
  if (!table) return;
  
  let output = `VLAN / IP Usage Dashboard\n`;
  output += `Timestamp: ${getTimestamp()}\n`;
  output += `${'='.repeat(70)}\n\n`;
  
  // Summary
  const summary = document.querySelectorAll('#tool-vlanusage > div > div > div');
  output += `Summary:\n`;
  summary.forEach(card => {
    const label = card.querySelector('div:nth-child(3)').textContent;
    const value = card.querySelector('div:nth-child(2)').textContent;
    output += `  ${label}: ${value}\n`;
  });
  output += `\n`;
  
  // Table data
  const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.textContent.trim());
  output += headers.join('\t') + '\n';
  output += `${'-'.repeat(100)}\n`;
  
  table.querySelectorAll('tbody tr').forEach(row => {
    const cells = Array.from(row.querySelectorAll('td')).map(td => {
      // Skip the usage bar column, get text content only
      return td.textContent.trim().replace(/\s+/g, ' ');
    });
    output += cells.join('\t') + '\n';
  });
  
  const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, -5).replace('T', '_');
  downloadFile(`VLAN_Dashboard_${timestamp}.txt`, output);
}

/* ════════════════════════════════════════════════════════
   4. IP RANGE GENERATOR — pure client-side
════════════════════════════════════════════════════════ */
let _rangeIPs = [];

function toggleRangeMode() {
  const m = document.getElementById('rangeMode').value;
  document.getElementById('rangeStartGroup').style.display = m==='range'?'':'none';
  document.getElementById('rangeEndGroup').style.display   = m==='range'?'':'none';
  document.getElementById('rangeCidrGroup').style.display  = m==='cidr' ?'':'none';
}

function runRangeGen() {
  const mode = document.getElementById('rangeMode').value;
  _rangeIPs = [];
  let err = null;

  if (mode === 'range') {
    const start = ipToLong(val('rangeStart'));
    const end   = ipToLong(val('rangeEnd'));
    if (start === null || end === null) { err = 'Invalid IP address.'; }
    else if (end < start) { err = 'End IP must be ≥ Start IP.'; }
    else if (end - start > 65535) { err = 'Range too large (max 65,536 IPs).'; }
    else {
      for (let n = start; n <= end; n++) _rangeIPs.push(longToIp(n));
    }
  } else {
    const cidr = val('rangeCidr');
    if (!cidr.includes('/')) { err = 'Enter CIDR like 192.168.1.0/24'; }
    else {
      const [ipStr, prefStr] = cidr.split('/');
      const prefix = parseInt(prefStr, 10);
      if (isNaN(prefix) || prefix < 0 || prefix > 32) { err = 'Invalid prefix.'; }
      else if (32-prefix > 16) { err = 'Prefix too small (max /16).'; }
      else {
        const base = ipToLong(ipStr);
        if (base === null) { err = 'Invalid IP.'; }
        else {
          const mask    = prefix===0 ? 0 : (0xFFFFFFFF<<(32-prefix))>>>0;
          const network = (base & mask) >>> 0;
          const count   = Math.pow(2, 32-prefix);
          for (let i = 0; i < count; i++) _rangeIPs.push(longToIp((network+i)>>>0));
        }
      }
    }
  }

  if (err) { alert(err); return; }

  document.getElementById('rangeMeta').textContent = `${_rangeIPs.length.toLocaleString()} addresses generated`;
  const tbody = document.getElementById('rangeTable');
  tbody.innerHTML = _rangeIPs.slice(0, 500).map((ip, i) => {
    const p = ip.split('.');
    return `<tr>
      <td style="color:#475569;font-size:11px">${i+1}</td>
      <td style="font-family:monospace;color:#60a5fa;font-weight:600">${ip}</td>
      <td style="color:#94a3b8">${p[0]}</td>
      <td style="color:#94a3b8">${p[1]}</td>
      <td style="color:#94a3b8">${p[2]}</td>
      <td style="color:#94a3b8">${p[3]}</td>
    </tr>`;
  }).join('') + (_rangeIPs.length > 500 ? `<tr><td colspan="6" style="text-align:center;color:#64748b;padding:12px">… and ${(_rangeIPs.length-500).toLocaleString()} more (export CSV to see all)</td></tr>` : '');
  document.getElementById('rangeOut').style.display = '';
}

function exportRangeCsv() {
  if (!_rangeIPs.length) return;
  const csv = 'Index,IP Address,Octet1,Octet2,Octet3,Octet4\n' +
    _rangeIPs.map((ip,i) => { const p=ip.split('.'); return `${i+1},${ip},${p[0]},${p[1]},${p[2]},${p[3]}`; }).join('\n');
  const timestamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, -5).replace('T', '_');
  downloadFile(`IP_Range_${timestamp}.csv`, csv);
}
</script>

<?php renderFooter(); ?>
