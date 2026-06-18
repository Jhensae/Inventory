<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
require_once __DIR__ . '/../config/db.php';

function ensure_activity_logs_table(mysqli $conn): void {
  $conn->query("CREATE TABLE IF NOT EXISTS activity_records (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    `User` VARCHAR(255) NOT NULL,
    `Role` VARCHAR(100) NOT NULL,
    `Module` VARCHAR(100) NOT NULL,
    `Action` VARCHAR(200) NOT NULL,
    `Details` TEXT,
    `Timestamp` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

  $result = $conn->query("SHOW COLUMNS FROM activity_records LIKE 'Module'");
  if ($result && $result->num_rows === 0) {
    $conn->query("ALTER TABLE activity_records ADD COLUMN `Module` VARCHAR(100) NOT NULL AFTER `Role`");
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'log_activity') {
  header('Content-Type: application/json; charset=utf-8');

  if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Admin only.']);
    exit();
  }

  $user = $_SESSION['loggedInUser'] ?? 'Admin';
  $role = $_SESSION['role'] ?? 'admin';
  $module = trim((string) ($_POST['module'] ?? 'System')) ?: 'System';
  $actionType = trim((string) ($_POST['action_type'] ?? ''));
  $details = trim((string) ($_POST['details'] ?? ''));

  if ($actionType === '') {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Action type is required.']);
    exit();
  }

  ensure_activity_logs_table($conn);

  $stmt = $conn->prepare('INSERT INTO activity_records (`User`, `Role`, `Module`, `Action`, `Details`, `Timestamp`) VALUES (?, ?, ?, ?, ?, ?)');
  if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not prepare activity log statement.']);
    exit();
  }

  $timestamp = date('Y-m-d H:i:s');
  $stmt->bind_param('ssssss', $user, $role, $module, $actionType, $details, $timestamp);
  $stmt->execute();
  $stmt->close();

  echo json_encode(['success' => true]);
  exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activity Records - Palag</title>
  <link rel="stylesheet" href="Log rec_stylesheet.css">
  <link rel="stylesheet" href="../admin-theme.css">
  <style>
    /* ── Module Tabs ─────────────────────────────────────────────── */
    .module-tabs {
      display: flex;
      flex-wrap: wrap;
      gap: .5rem;
      border-bottom: 1px solid rgba(215,183,116,.18);
      padding-bottom: .75rem;
      margin-bottom: 1.5rem;
    }
    .module-tab {
      display: flex;
      align-items: center;
      gap: .45rem;
      padding: .45rem 1.1rem;
      border-radius: 2rem;
      font-size: .92rem;
      font-weight: 600;
      cursor: pointer;
      border: 1.5px solid rgba(215,183,116,.25);
      background: transparent;
      color: var(--text-soft, #b8a47a);
      transition: background .15s, color .15s, border-color .15s;
      white-space: nowrap;
    }
    .module-tab:hover { background: rgba(215,183,116,.1); color: #e8d5a3; }
    .module-tab.active {
      background: rgba(215,183,116,.18);
      border-color: rgba(215,183,116,.55);
      color: #f2cc72;
    }
    .module-tab .tab-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 1.35rem;
      height: 1.35rem;
      padding: 0 .3rem;
      border-radius: 1rem;
      font-size: .75rem;
      font-weight: 700;
      background: rgba(215,183,116,.22);
      color: #f2cc72;
    }
    .module-tab.active .tab-badge { background: rgba(215,183,116,.35); }

    /* ── Module Colour Pill ──────────────────────────────────────── */
    .module-pill {
      display: inline-block;
      padding: .18rem .65rem;
      border-radius: 1rem;
      font-size: .78rem;
      font-weight: 600;
      letter-spacing: .02em;
      white-space: nowrap;
    }
    .pill-inventory  { background: rgba(100,180,100,.18); color: #7ecb7e; }
    .pill-machines   { background: rgba(100,160,220,.18); color: #82b8e8; }
    .pill-customers  { background: rgba(180,130,220,.18); color: #c89ee8; }
    .pill-orders     { background: rgba(220,160,60,.18);  color: #e8c05a; }
    .pill-account    { background: rgba(220,80,80,.18);   color: #e88a8a; }
    .pill-system     { background: rgba(150,150,150,.18); color: #aaaaaa; }

    /* ── Search + Export row ─────────────────────────────────────── */
    .log-toolbar {
      display: flex;
      flex-wrap: nowrap;
      gap: .5rem;
      align-items: center;
      margin-bottom: 1.25rem;
      overflow: hidden;
    }
    .log-toolbar input[type="search"] {
      flex: 1 1 320px;
      min-width: 160px;
      max-width: 60%;
    }
    .log-toolbar input[type="date"] {
      flex: 0 0 160px;
      max-width: 160px;
      height: 38px;
      padding: .375rem .5rem;
    }
    .log-toolbar .btn, .log-toolbar #clearDate {
      height: 38px;
      padding: .35rem .8rem;
      white-space: nowrap;
    }

    /* ── Empty state ─────────────────────────────────────────────── */
    .log-empty {
      text-align: center;
      padding: 3rem 1rem;
      color: var(--text-soft, #8c7a5a);
    }
    .log-empty svg { opacity: .35; margin-bottom: .75rem; }
  </style>
</head>
<body class="system-body">
<div class="container-fluid">
  <div class="row g-0 min-vh-100">

    <!-- Sidebar -->
    <aside class="col-12 col-xl-3 col-xxl-2 sidebar-panel">
      <div class="sidebar-shell d-flex flex-column p-3 p-lg-4 gap-4">
        <div class="sidebar-brand logo-only">
          <img src="../Login/palag-logo-transparent-v2.png" alt="The Palag Group Inc. logo" class="brand-logo">
        </div>
        <div>
          <div class="sidebar-label">Navigation</div>
          <nav class="d-grid gap-2">
            <a href="../Dashboard/Dashboard.php" class="sidebar-link">
              <span class="sidebar-link-title">Dashboard</span>
              <small>System overview and activity summary</small>
            </a>
            <a href="../Inventory/Inventory.php" class="sidebar-link">
              <span class="sidebar-link-title">Inventory</span>
              <small>Products, quantities, and stock actions</small>
            </a>
            <a href="../Machines/Machine.php" class="sidebar-link">
              <span class="sidebar-link-title">Machines</span>
              <small>Equipment allocation and service status</small>
            </a>
            <a href="../Customer/Customer.php" class="sidebar-link">
              <span class="sidebar-link-title">Customers</span>
              <small>Client records and purchase details</small>
            </a>
            <a href="./Logrecords.php" class="sidebar-link active">
              <span class="sidebar-link-title">Activity Records</span>
              <small>Audit trail and admin actions</small>
            </a>
          </nav>
        </div>
        <div class="border-top pt-3">
            <button type="button" class="btn btn-soft-danger btn-sm w-100 mt-3 rounded-pill" onclick="handleLogout()">Log Out</button>
          </div>
      </div>
    </aside>

    <!-- Main -->
    <main class="col-12 col-xl-9 col-xxl-10 main-panel">
      <div class="d-flex flex-column gap-4">

        <!-- Page title -->
        <section class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
          <div class="page-title">
            <h2>Activity Records</h2>
            <p>Track all admin actions grouped by module — inventory, machines, orders, customers, and account events.</p>
          </div>
        </section>

        <!-- Metrics row -->
        <section class="row g-3">
          <div class="col-6 col-md-3">
            <div class="metric-tile">
              <span class="metric-label">Total Logs</span>
              <strong class="metric-value" id="metricTotal">—</strong>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="metric-tile">
              <span class="metric-label">Today</span>
              <strong class="metric-value" id="metricToday">—</strong>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="metric-tile">
              <span class="metric-label">This Month</span>
              <strong class="metric-value" id="metricMonth">—</strong>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div class="metric-tile">
              <span class="metric-label">Active Module</span>
              <strong class="metric-value" id="metricModule">Inventory</strong>
            </div>
          </div>
        </section>

        <!-- Log table card -->
        <section>
          <article class="card surface-card">
            <div class="card-body p-4">

              <!-- Module tabs -->
              <div class="module-tabs" id="moduleTabs">
                <!-- rendered by JS -->
              </div>

              <!-- Toolbar -->
              <div class="log-toolbar">
                <input type="search" id="searchInput" class="form-control table-editor" placeholder="Search module, action, details…">
                <input type="date" id="dateFilter" class="form-control" title="Filter by date">
                <button type="button" id="clearDate" class="btn btn-light rounded-pill">Clear</button>
                <button type="button" class="btn btn-brand rounded-pill px-4" onclick="exportCSV()">Export CSV</button>
              </div>

              <!-- Table -->
              <div class="table-responsive table-shell">
                <table class="table align-middle">
                  <thead>
                    <tr>
                      <th>#</th>
                      <th>Module</th>
                      <th>Action</th>
                      <th>Details</th>
                      <th>Date &amp; Time</th>
                    </tr>
                  </thead>
                  <tbody id="logTableBody">
                    <tr><td colspan="5" class="text-center text-secondary py-4">Loading…</td></tr>
                  </tbody>
                </table>
              </div>
            </div>
          </article>
        </section>

      </div>
    </main>
  </div>
</div>

<script>
// ── Config ──────────────────────────────────────────────────────────
const API = '../api/admin-activity-logs.php';

function isInventoryLog(log) {
  const module = String(log.module || '');
  const action = String(log.action || '').toUpperCase();
  if (module === 'Inventory') return /^(SAVE_MACHINE_INVENTORY|ARCHIVE_RAW_MATERIAL|RESTORE_RAW_MATERIAL|RESTORE_RAW_MATERIALS|DELETE_ARCHIVED_RAW_MATERIAL|DELETE_ARCHIVED_RAW_MATERIALS|ARCHIVE_INVENTORY_ALERT|RESTORE_INVENTORY_ALERT|DELETE_ARCHIVED_INVENTORY_ALERT)$/.test(action);
  if (module === 'System') return /^(SAVE_MACHINE_INVENTORY|ARCHIVE_RAW_MATERIAL|RESTORE_RAW_MATERIAL|RESTORE_RAW_MATERIALS|DELETE_ARCHIVED_RAW_MATERIAL|DELETE_ARCHIVED_RAW_MATERIALS|ARCHIVE_INVENTORY_ALERT|RESTORE_INVENTORY_ALERT|DELETE_ARCHIVED_INVENTORY_ALERT)$/.test(action);
  return false;
}

function isMachineLog(log) {
  const module = String(log.module || '');
  const action = String(log.action || '').toUpperCase();
  if (module === 'Machines') return /^(ADD_MACHINE|UPDATE_MACHINE|ARCHIVE_MACHINE|RESTORE_MACHINE|RESTORE_MACHINES|DELETE_ARCHIVED_MACHINE|DELETE_ARCHIVED_MACHINES)$/.test(action);
  if (module === 'System') return /^(ADD_MACHINE|UPDATE_MACHINE|ARCHIVE_MACHINE|RESTORE_MACHINE|RESTORE_MACHINES|DELETE_ARCHIVED_MACHINE|DELETE_ARCHIVED_MACHINES)$/.test(action);
  return false;
}

function isOrderLog(log) {
  const module = String(log.module || '');
  const action = String(log.action || '').toUpperCase();
  if (module === 'Orders') return /^(ORDER_STATUS_UPDATED|ARCHIVE_ORDER|RESTORE_ORDER|DELETE_ORDER|ADD_ORDER|EDIT_ORDER)$/.test(action);
  if (module === 'System') return /^(ORDER_STATUS_UPDATED|ARCHIVE_ORDER|RESTORE_ORDER|DELETE_ORDER|ADD_ORDER|EDIT_ORDER)$/.test(action);
  return false;
}

function isCustomerLog(log) {
  const module = String(log.module || '');
  const action = String(log.action || '').toUpperCase();
  if (module === 'Customers') return /^(ADD_CUSTOMER|EDIT_CUSTOMER|ARCHIVE_CUSTOMER|RESTORE_CUSTOMER|DELETE_CUSTOMER)$/.test(action);
  if (module === 'System') return /^(ADD_CUSTOMER|EDIT_CUSTOMER|ARCHIVE_CUSTOMER|RESTORE_CUSTOMER|DELETE_CUSTOMER)$/.test(action);
  return false;
}

function isAccountLog(log) {
  const module = String(log.module || '');
  const action = String(log.action || '').toUpperCase();
  return module === 'Account' || /^(TIME_IN|TIME_OUT|LOGIN|LOGOUT|ACCOUNT_|PASSWORD_)/.test(action);
}

function isSystemLog(log) {
  const module = String(log.module || 'System');
  if (module !== 'System') return false;
  return !isInventoryLog(log) && !isMachineLog(log) && !isOrderLog(log) && !isCustomerLog(log) && !isAccountLog(log);
}

function isAllLog(log) {
  return true;
}

const MODULES = [
  { key: 'All',       label: 'All',       icon: '📋', filter: isAllLog       },
  { key: 'Inventory', label: 'Inventory', icon: '📦', filter: isInventoryLog },
  { key: 'Machines',  label: 'Machines',  icon: '⚙️',  filter: isMachineLog  },
  { key: 'Orders',    label: 'Orders',    icon: '🛒',  filter: isOrderLog    },
  { key: 'Customers', label: 'Customers', icon: '👥',  filter: isCustomerLog },
  { key: 'Account',   label: 'Account',   icon: '🔑',  filter: isAccountLog  }
];

const PILL_CLASS = {
  Inventory: 'pill-inventory',
  Machines:  'pill-machines',
  Customers: 'pill-customers',
  Orders:    'pill-orders',
  Account:   'pill-account',
  System:    'pill-system',
};

// Infer module name from log content when stored module is missing or set to 'System'
function inferModule(log) {
  if (isInventoryLog(log)) return 'Inventory';
  if (isMachineLog(log))    return 'Machines';
  if (isOrderLog(log))      return 'Orders';
  if (isCustomerLog(log))   return 'Customers';
  if (isAccountLog(log))    return 'Account';
  return log.module || 'System';
}

// ── State ────────────────────────────────────────────────────────────
let allLogs       = [];   // all logs fetched
let activeModule  = 'All';
let searchText    = '';
let selectedDate  = '';

// ── Helpers ──────────────────────────────────────────────────────────
function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c =>
    ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c])
  );
}

function cleanAction(a) {
  let s = String(a ?? '');
  s = s.replace(/(?:raw[_\s]?materials?|inventory[_\s]?alert)/gi, '');
  s = s.replace(/[_-]+/g, ' ').replace(/\s+/g, ' ').trim();
  return s || '—';
}

function fmtDate(iso) {
  const d = new Date(iso);
  if (isNaN(d)) return '';
  return d.toLocaleString(undefined, {
    year:'numeric', month:'short', day:'numeric',
    hour:'2-digit', minute:'2-digit'
  });
}

function pillHtml(module) {
  const cls = PILL_CLASS[module] || 'pill-system';
  return `<span class="module-pill ${cls}">${esc(module)}</span>`;
}

// ── Fetch ────────────────────────────────────────────────────────────
async function fetchLogs() {
  try {
    const res  = await fetch(API + '?t=' + Date.now(), { cache: 'no-store' });
    const data = await res.json();
    allLogs = data.success ? (data.logs || []) : [];
  } catch (e) {
    console.error('fetchLogs failed', e);
    allLogs = [];
  }
}

// ── Filter ───────────────────────────────────────────────────────────
function filteredLogs() {
  const q = searchText.toLowerCase();
  return allLogs.filter(log => {
    const moduleDef = MODULES.find(m => m.key === activeModule);
    const modMatch  = moduleDef ? moduleDef.filter(log) : true;
    const txtMatch  = !q || [log.module, log.action, log.details]
                              .some(f => String(f ?? '').toLowerCase().includes(q));
    const dateMatch = !selectedDate || (new Date(log.timestamp).toISOString().slice(0,10) === selectedDate);
    return modMatch && txtMatch;
  });
}

// Count per module for badge
function countByModule(key) {
  const moduleDef = MODULES.find(m => m.key === key);
  if (!moduleDef) return 0;
  return allLogs.filter(moduleDef.filter).length;
}

// ── Render tabs ───────────────────────────────────────────────────────
function renderTabs() {
  const container = document.getElementById('moduleTabs');
  container.innerHTML = MODULES.map(m => {
    const cnt    = countByModule(m.key);
    const active = m.key === activeModule ? 'active' : '';
    return `
      <button type="button" class="module-tab ${active}" onclick="setModule('${m.key}')">
        <span>${m.icon}</span>
        ${esc(m.label)}
        <span class="tab-badge">${cnt}</span>
      </button>`;
  }).join('');
}

// ── Render table ─────────────────────────────────────────────────────
function renderTable() {
  const tbody = document.getElementById('logTableBody');
  const logs  = filteredLogs();   // already DESC from API

  // Update metrics
  const now      = new Date();
  const todayStr = now.toDateString();
  const mo       = now.getMonth(), yr = now.getFullYear();

  document.getElementById('metricTotal').textContent  = allLogs.length;
  document.getElementById('metricToday').textContent  =
    allLogs.filter(l => new Date(l.timestamp).toDateString() === todayStr).length;
  document.getElementById('metricMonth').textContent  =
    allLogs.filter(l => { const d=new Date(l.timestamp); return d.getMonth()===mo && d.getFullYear()===yr; }).length;
  document.getElementById('metricModule').textContent = activeModule;

  if (!logs.length) {
    tbody.innerHTML = `
      <tr>
        <td colspan="5">
          <div class="log-empty">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
              <path d="M9 12h6M9 16h4M5 4h14a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z"/>
            </svg>
            <p>No activity records found for <strong>${esc(activeModule)}</strong>.</p>
          </div>
        </td>
      </tr>`;
    return;
  }

  tbody.innerHTML = logs.map((log, i) => `
    <tr>
      <td class="text-secondary" style="font-size:.85rem;">${logs.length - i}</td>
      <td>${(() => { const m = inferModule(log); return pillHtml(m); })()}</td>
      <td><span style="font-weight:600;">${esc(cleanAction(log.action))}</span></td>
      <td style="max-width:340px;word-break:break-word;">${esc(log.details || '—')}</td>
      <td style="white-space:nowrap;font-size:.88rem;">${esc(fmtDate(log.timestamp))}</td>
    </tr>`
  ).join('');
}

// ── Set active module ────────────────────────────────────────────────
function setModule(key) {
  activeModule = key;
  renderTabs();
  renderTable();
}

// ── Export CSV ───────────────────────────────────────────────────────
function exportCSV() {
  const logs = filteredLogs();
  let csv = '#,Module,Action,Details,Date & Time\n';
  logs.forEach((log, i) => {
    const q = v => '"' + String(v ?? '').replace(/"/g, '""') + '"';
    const mod = inferModule(log);
    const act = cleanAction(log.action);
    csv += `${logs.length-i},${q(mod)},${q(act)},${q(log.details)},${q(fmtDate(log.timestamp))}\n`;
  });
  const blob = new Blob([csv], { type: 'text/csv' });
  const a = Object.assign(document.createElement('a'), {
    href: URL.createObjectURL(blob),
    download: `activity_records_${activeModule}_${new Date().toISOString().slice(0,10)}.csv`
  });
  a.click();
  URL.revokeObjectURL(a.href);
}

// ── Init ─────────────────────────────────────────────────────────────
document.getElementById('searchInput').addEventListener('input', function() {
  searchText = this.value.trim();
  renderTable();
});

document.getElementById('dateFilter').addEventListener('change', function() {
  selectedDate = this.value || '';
  renderTable();
});

document.getElementById('clearDate').addEventListener('click', function() {
  selectedDate = '';
  document.getElementById('dateFilter').value = '';
  renderTable();
});

(async function init() {
  renderTabs(); // show tabs immediately (counts will be 0 until loaded)
  await fetchLogs();
  renderTabs();
  renderTable();
})();
</script>
</body>
</html>
