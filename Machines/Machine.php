<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Machines - Palag</title>
  <link rel="stylesheet" href="Mach_stylesheet.css">
  <link rel="stylesheet" href="../admin-theme.css">
  <style>
    .archive-drawer {
      position: fixed;
      top: 50%;
      left: 50%;
      width: min(760px, calc(100% - 2rem));
      max-height: min(82vh, 720px);
      background:
        linear-gradient(145deg, rgba(20, 35, 56, 0.72), rgba(5, 8, 13, 0.96)),
        rgba(5, 8, 13, 0.96);
      border: 1px solid rgba(215, 183, 116, 0.18);
      border-radius: 0.9rem;
      box-shadow: 0 28px 70px rgba(0, 0, 0, 0.48);
      transform: translate(-50%, -50%) scale(0.96);
      opacity: 0;
      transition: opacity 0.2s ease, transform 0.2s ease;
      z-index: 1050;
      overflow-y: auto;
      pointer-events: none;
    }
    .archive-drawer.active {
      transform: translate(-50%, -50%) scale(1);
      opacity: 1;
      pointer-events: auto;
    }
    .archive-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.68);
      opacity: 0;
      transition: opacity 0.25s ease;
      z-index: 1040;
      pointer-events: none;
    }
    .archive-overlay.active {
      opacity: 1;
      pointer-events: auto;
    }
    .archive-drawer-header,
    .archive-drawer-actions,
    .archive-drawer-footer {
      padding: 1rem;
      border-bottom: 1px solid rgba(215, 183, 116, 0.14);
    }
    .archive-drawer-header {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 1rem;
    }
    .archive-drawer-actions {
      display: flex;
      flex-wrap: wrap;
      gap: .75rem;
      align-items: center;
      background: rgba(215, 183, 116, 0.08);
    }
    .archive-drawer-list { padding: 1rem; }
    .archive-drawer-table { width: 100%; border-collapse: collapse; }
    .archive-drawer-table th,
    .archive-drawer-table td {
      padding: 1.05rem 0.95rem;
      font-size: 1.05rem;
      line-height: 1.4;
      border-bottom: 1px solid rgba(215, 183, 116, 0.12);
      vertical-align: middle;
    }
    .archive-drawer-table th { text-align: left; font-weight: 600; }
    .archive-drawer-table td > button { margin-right: .4rem; }
    .archive-empty-state { padding: 2rem; text-align: center; color: var(--text-soft); }
    .archive-drawer-close {
      border: none;
      background: transparent;
      font-size: 1.3rem;
      line-height: 1;
      color: var(--gold);
      cursor: pointer;
    }
  </style>
</head>
<body class="system-body">
  <div class="container-fluid">
    <div class="row g-0 min-vh-100">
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
              <a href="./Machine.php" class="sidebar-link active">
                <span class="sidebar-link-title">Machines</span>
                <small>Equipment allocation and service status</small>
              </a>
              <a href="../Customer/Customer.php" class="sidebar-link">
                <span class="sidebar-link-title">Customers</span>
                <small>Client records and purchase details</small>
              </a>
              <a href="../Logs Records/Logrecords.php" class="sidebar-link">
                <span class="sidebar-link-title">Log Records</span>
                <small>Audit trail and admin actions</small>
              </a>
            </nav>
          </div>
          <div class="border-top pt-3">
            <button type="button" class="btn btn-soft-danger btn-sm w-100 mt-3 rounded-pill" onclick="handleLogout()">Log Out</button>
          </div>
        </div>
      </aside>

      <main class="col-12 col-xl-9 col-xxl-10 main-panel">
        <div class="d-flex flex-column gap-4">
          <section class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
            <div class="page-title">
              <h2>Machine Registry</h2>
              <p>Monitor equipment condition, maintenance dates, and unit availability across active and archived records.</p>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12">
              <article class="card hero-card surface-card h-100">
                <div class="card-body p-4 p-lg-5">
                  <h3 class="h4 mb-3">Machine Operations</h3>
                  <p class="mb-4">Keep machine assignments clean, schedule service work on time, and flag units that are not ready for deployment.</p>
                  <div class="row g-3">
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Total Units</span>
                        <strong class="metric-value" id="totalUnitsCount">—</strong>
                      </div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Units in Production</span>
                        <strong class="metric-value" id="productionUnitsCount">—</strong>
                      </div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Completed Units</span>
                        <strong class="metric-value" id="completedUnitsCount">—</strong>
                      </div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Archived Units</span>
                        <strong class="metric-value" id="archivedUnitsCount">—</strong>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12">
              <article class="card surface-card h-100">
                <div class="card-body p-4">
                  <div class="card-title-row mb-4">
                    <div>
                      <h3 class="section-heading">Machine List</h3>
                      <p class="section-subtitle">Active equipment records with type, current status, and last maintenance date.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2 responsive-stack">
                      <button type="button" class="btn btn-soft-success rounded-pill px-4" onclick="addNewMachineRow()">+ Add Machine</button>
                      <button type="button" class="btn btn-soft-warning rounded-pill px-4" onclick="showArchive()">View Archive</button>
                    </div>
                  </div>

                  <div class="table-responsive table-shell">
                    <table class="table align-middle machine-table">
                      <thead>
                        <tr>
                          <th>ID</th>
                          <th>Machine Name</th>
                          <th>Total Stock Qty</th>
                          <th>In Production Units</th>
                          <th>Completed Units</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody id="machineTableBody">
                        <tr><td colspan="6" class="text-center text-secondary py-4">Loading machines…</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </article>
            </div>
          </section>
        </div>
      </main>
  <!-- Archive Drawer -->
  <div class="archive-overlay" id="archiveOverlay" onclick="closeArchiveDrawer()"></div>
  <div class="archive-drawer" id="archiveDrawer">
    <div class="archive-drawer-header">
      <div>
        <h3 class="section-heading">Archived Machines</h3>
        <p class="section-subtitle">Inactive equipment records stored for traceability and future restoration.</p>
      </div>
      <button class="archive-drawer-close" type="button" onclick="closeArchiveDrawer()">×</button>
    </div>
    <div class="archive-drawer-actions">
      <label class="d-flex align-items-center gap-2 mb-0">
        <input id="archiveSelectAll" type="checkbox" onchange="toggleSelectAllArchived(this)">
        Select All
      </label>
      <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="restoreSelectedArchived()">Restore Selected</button>
      <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="deleteSelectedArchived()">Delete Selected</button>
    </div>
    <div class="archive-drawer-list" id="archiveDrawerList"></div>
  </div>



  <script>
    const API = '../api/machines.php';
    const initialActiveMachines = [];
    const initialArchivedMachines = [];
    let activeMachines = initialActiveMachines;
    let archivedMachines = initialArchivedMachines;

    function escapeHtml(v) {
      return String(v).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function statusClass(status) {
      if (status === 'Pending') return 'table-warning';
      if (status === 'For Delivery') return 'table-info';
      return '';
    }

    function pad(n) { return String(n).padStart(2, '0'); }

    async function loadMachines() {
      try {
        const cacheBuster = `t=${Date.now()}`;
        const [activeRes, archiveRes] = await Promise.all([
          fetch(`${API}?${cacheBuster}`, { cache: 'no-store' }),
          fetch(`${API}?archived=1&${cacheBuster}`, { cache: 'no-store' })
        ]);
        const activeData  = await activeRes.json();
        const archiveData = await archiveRes.json();
        activeMachines   = activeData.success  ? activeData.machines  : [];
        archivedMachines = archiveData.success ? archiveData.machines : [];
        renderTable();
        updateMetrics();
      } catch (err) {
        console.error('Could not load machines:', err);
        document.getElementById('machineTableBody').innerHTML =
          '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load machines. Check your connection.</td></tr>';
      }
    }

    function renderTable() {
      const tbody = document.getElementById('machineTableBody');
      if (!activeMachines.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-4">No machines found. Click "Add Machine" to get started.</td></tr>';
        return;
      }
      tbody.innerHTML = activeMachines.map((m, i) => {
        return `
        <tr class="${escapeHtml(statusClass(m.status))}" id="row-${m.id}">
          <td>${m.id}</td>
          <td class="machine-name-cell" id="name-${m.id}">${escapeHtml(m.machineName)}</td>
          <td class="stock-qty-cell" id="stock-${m.id}">${m.stockQuantity || 0}</td>
          <td class="in-prod-cell" id="inprod-${m.id}">${m.inProductionUnits || 0}</td>
          <td class="completed-cell" id="completed-${m.id}">${m.completedUnits || 0}</td>
          <td class="action-cell">
            <div class="actions" id="actions-${m.id}">
              <button type="button" class="btn btn-soft-brand btn-sm rounded-pill px-3" onclick="enableEditRow(${m.id})">Edit</button>
              <button type="button" class="btn btn-soft-warning btn-sm rounded-pill px-3" onclick="archiveMachine(${m.id})">Archive</button>
            </div>
          </td>
        </tr>
      `;
      }).join('');
    }

    function updateMetrics() {
      const total        = activeMachines.reduce((sum, m) => sum + (m.stockQuantity || 0), 0);
      const inProduction = activeMachines.reduce((sum, m) => sum + (m.inProductionUnits || 0), 0);
      const completed    = activeMachines.reduce((sum, m) => sum + (m.completedUnits || 0), 0);
      const archived     = archivedMachines.length;
      document.getElementById('totalUnitsCount').textContent       = total;
      document.getElementById('productionUnitsCount').textContent  = inProduction;
      document.getElementById('completedUnitsCount').textContent   = completed;
      document.getElementById('archivedUnitsCount').textContent    = pad(archived);
    }

    // ── Inline Edit ────────────────────────────────────────────────
    function enableEditRow(id) {
      const m = activeMachines.find(x => x.id === id);
      if (!m && id !== 'new') return;
      
      const nameCell = document.getElementById(`name-${id}`);
      const stockCell = document.getElementById(`stock-${id}`);
      const inProdCell = document.getElementById(`inprod-${id}`);
      const completedCell = document.getElementById(`completed-${id}`);
      const actionsDiv = document.getElementById(`actions-${id}`);
      
      const currentName = id === 'new' ? '' : m.machineName;
      const currentStock = id === 'new' ? 0 : (m.stockQuantity || 0);
      const currentInProd = id === 'new' ? 0 : (m.inProductionUnits || 0);
      const currentCompleted = id === 'new' ? 0 : (m.completedUnits || 0);
      
      nameCell.innerHTML = `<input type="text" class="form-control form-control-sm" id="editName-${id}" value="${escapeHtml(currentName)}">`;
      stockCell.innerHTML = `<input type="number" class="form-control form-control-sm" id="editStock-${id}" value="${currentStock}" min="0">`;
      inProdCell.innerHTML = `<input type="number" class="form-control form-control-sm" id="editInProd-${id}" value="${currentInProd}" min="0">`;
      completedCell.innerHTML = `<input type="number" class="form-control form-control-sm" id="editCompleted-${id}" value="${currentCompleted}" min="0">`;
      
      if (id === 'new') {
        actionsDiv.innerHTML = `
          <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="saveEditRow('new')">Save</button>
          <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="cancelNewMachineRow()">Cancel</button>
        `;
      } else {
        actionsDiv.innerHTML = `
          <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="saveEditRow(${id})">Save</button>
          <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="cancelEditRow(${id})">Cancel</button>
        `;
      }
      document.getElementById(`editName-${id}`).focus();
    }

    async function saveEditRow(id) {
      const m = activeMachines.find(x => x.id === id);
      const isNewMachine = id === 'new';
      
      if (!isNewMachine && !m) return;
      
      const newName = document.getElementById(`editName-${id}`).value.trim();
      const newStock = document.getElementById(`editStock-${id}`).value;
      const newInProd = document.getElementById(`editInProd-${id}`).value;
      const newCompleted = document.getElementById(`editCompleted-${id}`).value;
      
      if (!newName) { alert('Machine name cannot be empty.'); return; }
      
      try {
        if (isNewMachine) {
          // Add new machine
          const res = await fetch(`${API}?action=add`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
              machineName: newName, 
              machineType: '', 
              status: 'Operational', 
              lastMaintenance: '',
              stockQuantity: parseInt(newStock) || 0,
              inProductionUnits: parseInt(newInProd) || 0,
              completedUnits: parseInt(newCompleted) || 0
            })
          });
          const data = await res.json();
          if (!data.success) { alert(data.message || 'Could not add machine.'); return; }
          await loadMachines();
          alert('Machine added successfully!');
        } else {
          // Update existing machine
          const res = await fetch(`${API}?action=update`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ 
              id, 
              machineName: newName, 
              machineType: m.machineType, 
              status: m.status, 
              lastMaintenance: m.lastMaintenance,
              stockQuantity: parseInt(newStock) || 0,
              inProductionUnits: parseInt(newInProd) || 0,
              completedUnits: parseInt(newCompleted) || 0
            })
          });
          const data = await res.json();
          if (!data.success) { alert(data.message || 'Could not save machine.'); return; }
          await loadMachines();
          alert('Machine updated successfully!');
        }
      } catch (err) {
        alert('An error occurred while saving. Please try again.');
      }
    }

    function cancelEditRow(id) {
      const m = activeMachines.find(x => x.id === id);
      if (!m) return;
      const nameCell = document.getElementById(`name-${id}`);
      const stockCell = document.getElementById(`stock-${id}`);
      const inProdCell = document.getElementById(`inprod-${id}`);
      const completedCell = document.getElementById(`completed-${id}`);
      const actionsDiv = document.getElementById(`actions-${id}`);
      
      nameCell.textContent = escapeHtml(m.machineName);
      stockCell.textContent = m.stockQuantity || 0;
      inProdCell.textContent = m.inProductionUnits || 0;
      completedCell.textContent = m.completedUnits || 0;
      actionsDiv.innerHTML = `
        <button type="button" class="btn btn-soft-brand btn-sm rounded-pill px-3" onclick="enableEditRow(${m.id})">Edit</button>
        <button type="button" class="btn btn-soft-warning btn-sm rounded-pill px-3" onclick="archiveMachine(${m.id})">Archive</button>
      `;
    }

    function addNewMachineRow() {
      const tbody = document.getElementById('machineTableBody');
      const newRow = document.createElement('tr');
      newRow.id = 'row-new';
      newRow.innerHTML = `
        <td>—</td>
        <td class="machine-name-cell" id="name-new"></td>
        <td class="stock-qty-cell" id="stock-new"></td>
        <td class="in-prod-cell" id="inprod-new"></td>
        <td class="completed-cell" id="completed-new"></td>
        <td class="action-cell">
          <div class="actions" id="actions-new"></div>
        </td>
      `;
      tbody.insertBefore(newRow, tbody.firstChild);
      enableEditRow('new');
    }

    function cancelNewMachineRow() {
      const row = document.getElementById('row-new');
      if (row) row.remove();
    }

    // ── Archive / Restore ────────────────────────────────────────────
    async function archiveMachine(id) {
      if (!confirm('Archive this machine?')) return;
      try {
        const res  = await fetch(`${API}?action=archive`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, archived: 1 })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'Could not archive machine.'); return; }
        await loadMachines();
        alert('Machine archived successfully!');
      } catch (err) {
        alert('An error occurred. Please try again.');
      }
    }

    async function restoreMachine(id) {
      try {
        const res  = await fetch(`${API}?action=archive`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, archived: 0 })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'Could not restore machine.'); return; }
        await loadMachines();
        return true;
      } catch (err) {
        alert('An error occurred. Please try again.');
        return false;
      }
    }

    async function deleteMachine(id) {
      if (!confirm('Permanently delete this archived machine?')) return false;
      try {
        const res  = await fetch(`${API}?action=delete`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });
        const data = await res.json();
        if (!data.success) { alert(data.message || 'Could not delete machine.'); return false; }
        await loadMachines();
        return true;
      } catch (err) {
        alert('An error occurred. Please try again.');
        return false;
      }
    }

    // ── Archive Drawer ───────────────────────────────────────────────
    function showArchive() {
      populateArchiveDrawer();
      document.getElementById('archiveDrawer').classList.add('active');
      document.getElementById('archiveOverlay').classList.add('active');
    }

    function closeArchiveDrawer() {
      document.getElementById('archiveDrawer').classList.remove('active');
      document.getElementById('archiveOverlay').classList.remove('active');
      document.getElementById('archiveSelectAll').checked = false;
    }

    function populateArchiveDrawer() {
      const list = document.getElementById('archiveDrawerList');
      const sel  = document.getElementById('archiveSelectAll');

      if (!archivedMachines.length) {
        list.innerHTML = '<div class="archive-empty-state"><p>No archived machines yet.</p></div>';
        sel.disabled = true; sel.checked = false;
        return;
      }

      sel.disabled = false; sel.checked = false;
      list.innerHTML = `
        <table class="archive-drawer-table">
          <thead>
            <tr>
              <th></th>
              <th>Machine Name</th>
              <th>Type</th>
              <th>Status</th>
              <th>Last Maintenance</th>
            </tr>
          </thead>
          <tbody>
            ${archivedMachines.map(m => `
              <tr>
                <td><input type="checkbox" class="archive-item-checkbox" data-id="${m.id}" onchange="updateArchiveSelectAllState()"></td>
                <td>${escapeHtml(m.machineName)}</td>
                <td>${escapeHtml(m.machineType || '—')}</td>
                <td>Archived</td>
                <td>${m.lastMaintenance ? escapeHtml(m.lastMaintenance) : '—'}</td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      `;
    }

    function updateArchiveSelectAllState() {
      const all     = document.querySelectorAll('.archive-item-checkbox');
      const checked = document.querySelectorAll('.archive-item-checkbox:checked');
      document.getElementById('archiveSelectAll').checked = all.length > 0 && all.length === checked.length;
    }

    function toggleSelectAllArchived(source) {
      document.querySelectorAll('.archive-item-checkbox').forEach(cb => cb.checked = source.checked);
    }

    function handleLogout() {
      window.location.href = '../Login/logout.php';
    }

    function getSelectedIds() {
      return Array.from(document.querySelectorAll('.archive-item-checkbox:checked'))
                  .map(cb => parseInt(cb.dataset.id));
    }

    async function restoreSelectedArchived() {
      const ids = getSelectedIds();
      if (!ids.length) { alert('Please select at least one machine to restore.'); return; }
      if (!confirm(`Restore ${ids.length} selected archived machine(s)?`)) return;
      for (const id of ids) {
        const restored = await restoreMachine(id);
        if (!restored) return;
      }
      populateArchiveDrawer();
      closeArchiveDrawer();
      alert('Selected machines restored successfully!');
    }

    async function deleteSelectedArchived() {
      const ids = getSelectedIds();
      if (!ids.length) { alert('Please select at least one machine to delete.'); return; }
      if (!confirm(`Permanently delete ${ids.length} archived machine(s)?`)) return;

      try {
        const res  = await fetch(`${API}?action=delete`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: ids })
        });
        const data = await res.json();
        if (!data.success) {
          alert(data.message || 'Could not delete archived machines.');
          return;
        }
      } catch (err) {
        alert('An error occurred while deleting. Please try again.');
        return;
      }

      archivedMachines = archivedMachines.filter(m => !ids.includes(m.id));
      updateMetrics();
      populateArchiveDrawer();
      closeArchiveDrawer();
      await loadMachines();
      alert('Selected machines deleted permanently.');
    }

    // ── Init ────────────────────────────────────────────────────────────
    loadMachines();
  </script>
</body>
</html>
