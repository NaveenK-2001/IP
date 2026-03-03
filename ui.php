<?php

function flashTypeColor(string $type): string
{
    return match($type) {
        'error'   => '#dc2626',
        'warning' => '#d97706',
        default   => '#059669',
    };
}

function renderHeader(string $title, string $active): void
{
    $nav = [
        'index.php'     => ['icon' => '📊', 'label' => 'Dashboard'],
        'inventory.php' => ['icon' => '📋', 'label' => 'Inventory'],
        'manage.php'    => ['icon' => '🛠',  'label' => 'Manage'],
        'reports.php'   => ['icon' => '📄', 'label' => 'Reports'],
        'status.php'    => ['icon' => '📌', 'label' => 'Status'],
        'tools.php'     => ['icon' => '🧰', 'label' => 'IP Tools'],
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($title) ?></title>
<style>
/* ── Reset & Base ── */
*{box-sizing:border-box;margin:0;padding:0}
html{height:100%}
body{font-family:'Segoe UI',system-ui,sans-serif;background:#0f172a;color:#e2e8f0;min-height:100vh;display:flex;flex-direction:column}

/* ── Top header bar ── */
.topbar{
  background:linear-gradient(135deg,#1e3a5f 0%,#1e40af 40%,#1d4ed8 70%,#2563eb 100%);
  padding:0 32px;height:75px;display:flex;align-items:center;justify-content:space-between;
  border-bottom:1px solid rgba(99,179,237,.25);
  box-shadow:0 2px 20px rgba(0,0,0,.4);
  position:sticky;top:0;z-index:100;
}
.topbar-brand{display:flex;align-items:center;gap:14px}
.topbar-brand .logo{width:42px;height:42px;background:rgba(255,255,255,.15);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;backdrop-filter:blur(4px)}
.topbar-brand h1{font-size:20px;font-weight:700;color:#fff;letter-spacing:.4px}
.topbar-brand h1 span{font-weight:400;opacity:.8;font-size:15px;margin-left:8px}
.topbar-meta{font-size:12px;color:rgba(255,255,255,.5)}

/* ── Layout wrapper ── */
.layout{display:flex;flex:1;min-height:0}

/* ── Sidebar ── */
.sidebar{
  width:220px;min-width:220px;background:#1e293b;
  border-right:1px solid rgba(99,179,237,.12);
  padding:20px 12px;display:flex;flex-direction:column;gap:4px;
}
.sidebar a{
  display:flex;align-items:center;gap:10px;
  padding:10px 14px;border-radius:10px;
  text-decoration:none;color:#94a3b8;
  font-size:14px;font-weight:500;
  transition:all .18s ease;border:1px solid transparent;
}
.sidebar a:hover{background:rgba(99,179,237,.08);color:#e2e8f0;border-color:rgba(99,179,237,.12)}
.sidebar a.active{background:linear-gradient(135deg,rgba(37,99,235,.35),rgba(99,102,241,.2));color:#fff;font-weight:600;border-color:rgba(99,179,237,.3);box-shadow:0 0 12px rgba(37,99,235,.2)}
.sidebar a .nav-icon{font-size:16px;width:20px;text-align:center;flex-shrink:0}
.sidebar-section{font-size:10px;font-weight:700;letter-spacing:1.5px;color:#475569;text-transform:uppercase;padding:12px 14px 4px}

/* ── Main content ── */
.main{flex:1;padding:24px 28px;overflow-y:auto;background:#0f172a}

/* ── Flash message ── */
.flash{padding:14px 18px;border-radius:10px;border-left:4px solid;font-size:14px;font-weight:500;margin-bottom:20px;background:#1e293b}
.flash.success{border-color:#059669;color:#34d399;background:rgba(5,150,105,.08)}
.flash.error{border-color:#dc2626;color:#f87171;background:rgba(220,38,38,.08)}
.flash.warning{border-color:#d97706;color:#fbbf24;background:rgba(217,119,6,.08)}

/* ── Cards / Boxes ── */
.box{background:#1e293b;border:1px solid rgba(99,179,237,.12);border-radius:14px;padding:22px;margin-bottom:20px}
.box h2,.box h3{margin-bottom:16px;font-size:16px;font-weight:700;color:#f1f5f9}

/* ── Stat cards ── */
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:20px}
.stat-card{
  border-radius:14px;padding:20px;text-decoration:none;
  display:flex;flex-direction:column;gap:8px;
  background:#1e293b;border:1px solid rgba(99,179,237,.12);
  transition:transform .18s ease,box-shadow .18s ease;
  position:relative;overflow:hidden;
}
.stat-card::before{content:'';position:absolute;inset:0;opacity:0;transition:opacity .18s}
.stat-card:hover{transform:translateY(-3px)}
.stat-card .stat-icon{font-size:24px;line-height:1}
.stat-card .stat-label{font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.8px;opacity:.7}
.stat-card .stat-value{font-size:32px;font-weight:800;line-height:1;font-variant-numeric:tabular-nums}
.stat-card.blue{border-top:3px solid #3b82f6;color:#93c5fd}
.stat-card.blue .stat-value{color:#60a5fa}
.stat-card.blue:hover{box-shadow:0 8px 30px rgba(59,130,246,.25);border-color:rgba(59,130,246,.4)}
.stat-card.green{border-top:3px solid #10b981;color:#6ee7b7}
.stat-card.green .stat-value{color:#34d399}
.stat-card.green:hover{box-shadow:0 8px 30px rgba(16,185,129,.25);border-color:rgba(16,185,129,.4)}
.stat-card.amber{border-top:3px solid #f59e0b;color:#fcd34d}
.stat-card.amber .stat-value{color:#fbbf24}
.stat-card.amber:hover{box-shadow:0 8px 30px rgba(245,158,11,.25);border-color:rgba(245,158,11,.4)}
.stat-card.purple{border-top:3px solid #8b5cf6;color:#c4b5fd}
.stat-card.purple .stat-value{color:#a78bfa}
.stat-card.purple:hover{box-shadow:0 8px 30px rgba(139,92,246,.25);border-color:rgba(139,92,246,.4)}

/* ── Charts layout ── */
.charts{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px}
@media(max-width:900px){.charts{grid-template-columns:1fr}.sidebar{width:190px;min-width:190px}}
.chart-box{background:#1e293b;border:1px solid rgba(99,179,237,.12);border-radius:14px;padding:22px}
.chart-box h3{font-size:14px;font-weight:700;color:#f1f5f9;margin-bottom:16px}
.legend{display:flex;gap:16px;flex-wrap:wrap;margin-top:12px;justify-content:center}
.legend-item{display:flex;align-items:center;gap:6px;font-size:13px;color:#94a3b8}
.legend-dot{width:10px;height:10px;border-radius:50%;flex-shrink:0}

/* ── Tables ── */
.table-scroll{overflow-x:auto;overflow-y:auto;max-height:400px;border-radius:10px;border:1px solid rgba(99,179,237,.1)}
.table-scroll::-webkit-scrollbar{width:8px;height:8px}
.table-scroll::-webkit-scrollbar-track{background:#1e293b;border-radius:4px}
.table-scroll::-webkit-scrollbar-thumb{background:#334155;border-radius:4px}
.table-scroll::-webkit-scrollbar-thumb:hover{background:#475569}
table{width:100%;border-collapse:collapse;font-size:13px;min-width:700px}
thead{position:sticky;top:0;z-index:2}
thead tr{background:#0f172a}
th{padding:10px 14px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#64748b;border-bottom:1px solid rgba(99,179,237,.1);white-space:nowrap}
td{padding:11px 14px;border-bottom:1px solid rgba(99,179,237,.06);color:#cbd5e1;vertical-align:middle}
tbody tr:hover td{background:rgba(99,179,237,.04);color:#f1f5f9}
tbody tr:last-child td{border-bottom:none}
td.ip{font-family:'Cascadia Code','Consolas',monospace;color:#60a5fa;font-weight:600;font-size:13px}

/* ── Status badges ── */
.badge{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.3px}
.badge::before{content:'';width:5px;height:5px;border-radius:50%}
.badge-free{background:rgba(16,185,129,.12);color:#34d399;border:1px solid rgba(16,185,129,.25)}
.badge-free::before{background:#34d399;box-shadow:0 0 5px #34d399}
.badge-reserved{background:rgba(245,158,11,.12);color:#fbbf24;border:1px solid rgba(245,158,11,.25)}
.badge-reserved::before{background:#fbbf24;box-shadow:0 0 5px #fbbf24}
.badge-static{background:rgba(139,92,246,.12);color:#a78bfa;border:1px solid rgba(139,92,246,.25)}
.badge-static::before{background:#a78bfa;box-shadow:0 0 5px #a78bfa}
.badge-active{background:rgba(16,185,129,.12);color:#34d399;border:1px solid rgba(16,185,129,.25)}
.badge-active::before{background:#34d399}
.badge-inactive{background:rgba(239,68,68,.12);color:#f87171;border:1px solid rgba(239,68,68,.25)}
.badge-inactive::before{background:#f87171}

/* ── Forms ── */
.form-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-group label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.7px;color:#64748b}
input,select,textarea{
  padding:10px 13px;border-radius:9px;
  background:#0f172a;border:1px solid rgba(99,179,237,.18);
  color:#e2e8f0;font-size:13px;font-family:inherit;
  outline:none;transition:border-color .15s,box-shadow .15s;width:100%;
}
input:focus,select:focus,textarea:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.15)}
input::placeholder,textarea::placeholder{color:#475569}
select option{background:#1e293b}

/* ── Buttons ── */
.btn{
  display:inline-flex;align-items:center;gap:7px;
  padding:9px 18px;border-radius:9px;border:none;cursor:pointer;
  font-family:inherit;font-size:13px;font-weight:600;
  transition:all .18s ease;text-decoration:none;white-space:nowrap;
}
.btn-primary{background:linear-gradient(135deg,#2563eb,#3b82f6);color:#fff;box-shadow:0 2px 12px rgba(59,130,246,.3)}
.btn-primary:hover{background:linear-gradient(135deg,#1d4ed8,#2563eb);box-shadow:0 4px 20px rgba(59,130,246,.45);transform:translateY(-1px)}
.btn-success{background:linear-gradient(135deg,#059669,#10b981);color:#fff;box-shadow:0 2px 12px rgba(16,185,129,.3)}
.btn-success:hover{background:linear-gradient(135deg,#047857,#059669);box-shadow:0 4px 20px rgba(16,185,129,.45);transform:translateY(-1px)}
.btn-danger{background:linear-gradient(135deg,#dc2626,#ef4444);color:#fff;box-shadow:0 2px 12px rgba(220,38,38,.3)}
.btn-danger:hover{background:linear-gradient(135deg,#b91c1c,#dc2626);box-shadow:0 4px 20px rgba(220,38,38,.45);transform:translateY(-1px)}
.btn-ghost{background:rgba(99,179,237,.08);color:#94a3b8;border:1px solid rgba(99,179,237,.15)}
.btn-ghost:hover{background:rgba(99,179,237,.14);color:#e2e8f0}
.btn-sm{padding:6px 13px;font-size:12px;border-radius:7px}
.btn-xs{padding:4px 10px;font-size:11px;border-radius:6px}
.btn-full{width:100%;justify-content:center}
button[type=submit].btn-primary{background:linear-gradient(135deg,#2563eb,#3b82f6);color:#fff}

/* ── Pill nav (location/zone filters) ── */
.pill-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:18px}
.pill-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#64748b;margin-bottom:8px}
.pill{
  padding:8px 18px;border-radius:30px;
  text-decoration:none;font-size:13px;font-weight:600;
  background:rgba(99,179,237,.06);color:#64748b;
  border:1px solid rgba(99,179,237,.12);
  transition:all .15s ease;display:inline-block;
}
.pill:hover{background:rgba(99,179,237,.12);color:#e2e8f0}
.pill.active{background:linear-gradient(135deg,rgba(37,99,235,.4),rgba(99,102,241,.3));color:#fff;border-color:rgba(99,179,237,.4);box-shadow:0 0 12px rgba(37,99,235,.2)}

/* ── VLAN grid cards ── */
.vlan-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px;margin-bottom:18px}
.vlan-card{
  padding:14px;border-radius:11px;text-align:center;
  text-decoration:none;font-weight:700;font-size:14px;
  background:rgba(99,179,237,.06);color:#64748b;
  border:1px solid rgba(99,179,237,.12);
  transition:all .15s ease;
}
.vlan-card:hover{background:rgba(16,185,129,.1);color:#34d399;border-color:rgba(16,185,129,.25)}
.vlan-card.active{background:rgba(16,185,129,.15);color:#34d399;border-color:rgba(16,185,129,.35);box-shadow:0 0 12px rgba(16,185,129,.15)}
.vlan-card .vlan-sub{font-size:11px;font-weight:400;opacity:.6;margin-top:3px}
.vlan-empty{font-size:13px;color:#475569;padding:12px}

/* ── Actions dropdown ── */
.act-wrap{position:relative;display:inline-block}
.act-btn{
  display:inline-flex;align-items:center;gap:5px;
  padding:5px 12px;border-radius:8px;border:1px solid rgba(99,179,237,.22);
  background:rgba(30,41,59,.9);color:#94a3b8;
  font-size:12px;font-weight:600;cursor:pointer;
  font-family:inherit;transition:all .15s ease;white-space:nowrap;
  user-select:none;
}
.act-btn:hover{background:rgba(99,179,237,.1);color:#e2e8f0;border-color:rgba(99,179,237,.35)}
.act-btn .chevron{font-size:9px;opacity:.6;transition:transform .15s}
.act-wrap.open .act-btn .chevron{transform:rotate(180deg)}
.act-menu{
  display:none;position:absolute;right:0;top:calc(100% + 5px);z-index:200;
  background:#1e293b;border:1px solid rgba(99,179,237,.2);border-radius:10px;
  box-shadow:0 12px 36px rgba(0,0,0,.55);padding:5px;min-width:150px;
}
.act-wrap.open .act-menu{display:flex;flex-direction:column;gap:3px}
.act-menu a,.act-menu button{
  display:flex;align-items:center;gap:8px;
  width:100%;padding:8px 12px;border-radius:7px;
  font-size:12px;font-weight:600;cursor:pointer;
  border:none;background:transparent;font-family:inherit;
  text-decoration:none;transition:background .12s ease;text-align:left;
}
.act-menu a.act-edit,.act-menu button.act-edit{color:#60a5fa}
.act-menu a.act-edit:hover,.act-menu button.act-edit:hover{background:rgba(59,130,246,.12)}
.act-menu button.act-del{color:#f87171}
.act-menu button.act-del:hover{background:rgba(239,68,68,.12)}
.act-menu .act-divider{height:1px;background:rgba(99,179,237,.1);margin:3px 0}

/* ── Page title ── */
.page-title{font-size:20px;font-weight:800;color:#f1f5f9;margin-bottom:4px}
.page-sub{font-size:13px;color:#64748b;margin-bottom:22px}

/* ── Section divider ── */
.section-title{font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#64748b;margin-bottom:10px}

/* ── Empty state ── */
.empty{text-align:center;padding:50px 20px;color:#475569}
.empty .empty-icon{font-size:40px;margin-bottom:10px}

/* ── Scrollbar global ── */
html::-webkit-scrollbar{width:8px}
html::-webkit-scrollbar-track{background:#0f172a}
html::-webkit-scrollbar-thumb{background:#334155;border-radius:4px}
</style>
</head>
<body>

<div class="topbar">
  <div class="topbar-brand">
    <div class="logo">🌐</div>
    <h1>NetVault <span>IP Inventory</span></h1>
  </div>
</div>

<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-section">Navigation</div>
    <?php foreach ($nav as $file => $item): ?>
      <a href="<?= $file ?>" class="<?= $active === $file ? 'active' : '' ?>">
        <span class="nav-icon"><?= $item['icon'] ?></span>
        <?= htmlspecialchars($item['label']) ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="main">
    <?php if (!empty($_GET['msg'])): ?>
      <?php $t = (string)($_GET['type'] ?? 'success'); ?>
      <div class="flash <?= htmlspecialchars($t) ?>">
        <?= $t === 'error' ? '❌' : ($t === 'warning' ? '⚠️' : '✅') ?>
        <?= htmlspecialchars((string)$_GET['msg']) ?>
      </div>
    <?php endif; ?>
    <?php
}

function renderFooter(): void
{
    echo <<<'HTML'
<script>
// ── Actions dropdown toggle ──────────────────────────────
document.addEventListener('click', function(e) {
  const btn = e.target.closest('[data-act-toggle]');
  if (btn) {
    e.stopPropagation();
    const wrap = btn.closest('.act-wrap');
    const isOpen = wrap.classList.contains('open');
    document.querySelectorAll('.act-wrap.open').forEach(w => w.classList.remove('open'));
    if (!isOpen) wrap.classList.add('open');
    return;
  }
  // close all on outside click
  if (!e.target.closest('.act-wrap')) {
    document.querySelectorAll('.act-wrap.open').forEach(w => w.classList.remove('open'));
  }
});
// Close on Escape
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') document.querySelectorAll('.act-wrap.open').forEach(w => w.classList.remove('open'));
});
</script>
</main></div></body></html>
HTML;
}

/* ── Helper: render a status badge ── */
function statusBadge(string $status): string
{
    $map = [
        'Free'     => 'badge-free',
        'Reserved' => 'badge-reserved',
        'Static'   => 'badge-static',
        'Active'   => 'badge-active',
        'Inactive' => 'badge-inactive',
    ];
    $cls = $map[$status] ?? 'badge-free';
    return '<span class="badge ' . $cls . '">' . htmlspecialchars($status) . '</span>';
}
