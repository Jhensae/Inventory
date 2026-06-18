<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
requireRole(['admin']); // Admin-only page
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory Management - Palag</title>
  <link rel="stylesheet" href="Inv_stylesheet.css">
  <link rel="stylesheet" href="../admin-theme.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body class="system-body">
  <script>
    let machineInventoryItems = [];
    let archivedMachineInventoryItems = [];
    let availableMachineItems = [];
    let archivedAvailableMachineItems = [];
    let currentMachineInventoryFilter = 'all';

    // Initialize inventory data structure
    function initializeInventoryData() {
      if (!localStorage.getItem('inventory')) {
        localStorage.setItem('inventory', JSON.stringify([]));
      }
    }

    function setMachineInventoryFilter(value) {
      currentMachineInventoryFilter = value;
      loadMachineInventory();
    }

    async function fetchMachineInventoryData() {
      try {
        const response = await fetch('../api/machine_inventory.php');
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.message || `Failed to load machine inventory from the database (${response.status}).`);
        }

        machineInventoryItems = data.machineInventory || [];
        availableMachineItems = data.availableMachines || [];

        try {
          const archivedResponse = await fetch('../api/machine_inventory.php?archived=1');
          const archivedData = await archivedResponse.json();
          archivedMachineInventoryItems = archivedData.success ? (archivedData.machineInventory || []) : [];
          archivedAvailableMachineItems = archivedData.success ? (archivedData.availableMachines || []) : [];
        } catch (archivedError) {
          console.warn('Archived inventory could not be loaded:', archivedError);
          archivedMachineInventoryItems = [];
          archivedAvailableMachineItems = [];
        }

        try {
          loadMachineInventory();
          updateMachineInventoryGrandTotal();
          updateInventoryMetrics();
        } catch (renderError) {
          console.error('Inventory render failed after loading data:', renderError);
          throw new Error(renderError.message || 'Inventory data loaded, but the page could not render it.');
        }
      } catch (error) {
        console.error('Unable to load machine inventory:', error);
        alert(error.message || 'Could not load machine inventory from database.');
      }
    }

    function getMachineInventoryItems() {
      return machineInventoryItems;
    }

    function getAvailableMachineNames() {
      const defaults = [
        'Footwear & Headgear Sanitizing Vendo Machine',
        'Carwash Vendo Machine',
        'E-Loading and Bills Payment Vendo Machine',
        'Snack Vendo Machine/Drink Vendo Machine'
      ];

      const dbNames = availableMachineItems.map(machine => machine.machineName).filter(Boolean);
      const materialNames = machineInventoryItems.map(item => item.machineType).filter(Boolean);

      return Array.from(new Set(defaults.concat(dbNames, materialNames)));
    }

    function renderMachineTypeOptions(selectedMachine = '') {
      return getAvailableMachineNames().map(machine => {
        const selected = machine === selectedMachine ? 'selected' : '';
        return `<option ${selected}>${escapeHtml(machine)}</option>`;
      }).join('');
    }

    function renderMachineInventoryFilterOptions() {
      const filter = document.getElementById('machineInventoryFilter');
      if (!filter) return;

      const selected = currentMachineInventoryFilter || 'all';
      const machineOptions = getAvailableMachineNames().map(machine => {
        const isSelected = machine === selected ? 'selected' : '';
        return `<option value="${escapeHtml(machine)}" ${isSelected}>${escapeHtml(machine)}</option>`;
      }).join('');

      filter.innerHTML = '<option value="all">All Machine Types</option>' + machineOptions;
      filter.value = getAvailableMachineNames().includes(selected) ? selected : 'all';
      currentMachineInventoryFilter = filter.value;
    }

    async function saveMachineInventoryData(items) {
      machineInventoryItems = items;
      try {
        const response = await fetch('../api/machine_inventory.php?action=save', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ items })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.message || 'Failed to save machine inventory to the database.');
        }
        machineInventoryItems = data.machineInventory || machineInventoryItems;
        availableMachineItems = data.availableMachines || availableMachineItems;
        renderMachineInventoryFilterOptions();
        loadMachineInventory();
        localStorage.setItem('machineInventoryLastUpdate', Date.now().toString());
      } catch (error) {
        console.error('Unable to save machine inventory:', error);
        alert('Could not save machine inventory to database.');
      }
    }

    function saveMachineInventoryFromTable() {
      const rows = Array.from(document.querySelectorAll('#machineInventoryTableBody tr:not(.editing)'))
        .filter(row => !row.querySelector('td[colspan]'));
      const items = rows.map(row => {
        const cells = row.querySelectorAll('td');
        return {
          id: Number(row.dataset.inventoryId || 0),
          rawMaterial: cells[0].textContent.trim(),
          quantity: parseInt(cells[1].textContent.trim(), 10),
          unit: 'pcs',
          machineType: cells[2].textContent.trim(),
          cost: parseFloat(cells[3].textContent.replace('₱', '').replace(/,/g, '').trim())
        };
      });
      saveMachineInventoryData(items);
    }

    // Load machine inventory into table
    function loadMachineInventory() {
      const items = getMachineInventoryItems();
      const tbody = document.getElementById('machineInventoryTableBody');
      renderMachineInventoryFilterOptions();
      const filter = currentMachineInventoryFilter;
      const visibleItems = filter === 'all'
        ? items
        : items.filter(item => item.machineType === filter);

      tbody.innerHTML = '';

        if (visibleItems.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No inventory items found for the selected machine type.</td></tr>';
        const grandEl = document.getElementById('machineInventoryGrandTotal');
        if (grandEl) grandEl.textContent = '₱0';
        renderAvailableMachineList();
        return;
      }

      visibleItems.forEach((item) => {
        const total = item.quantity * item.cost;
        const status = item.quantity === 0 ? 'Out of Stock' : (item.quantity <= 25 ? 'Low Stock' : 'Available');
        const statusClass = item.quantity === 0 ? 'out-stock' : (item.quantity <= 25 ? 'low-stock' : 'in-stock');

        const row = document.createElement('tr');
        row.dataset.inventoryId = item.id || 0;
        row.innerHTML = `
          <td>${escapeHtml(item.rawMaterial)}</td>
          <td>${item.quantity} pcs</td>
          <td>${escapeHtml(item.machineType)}</td>
          <td>₱${item.cost.toLocaleString()}</td>
          <td>₱${total.toLocaleString()}</td>
          <td><span class="status-badge ${statusClass}">${escapeHtml(status)}</span></td>
          <td class="action-cell">
            <div class="action-buttons">
              <button type="button" class="btn btn-soft-brand btn-sm rounded-pill px-3" onclick="editMachineRow(this)">Edit</button>
              <button type="button" class="btn btn-soft-warning btn-sm rounded-pill px-3" onclick="archiveMachineInventoryItem(this)">Archive</button>
            </div>
          </td>
        `;
        tbody.appendChild(row);
      });

      updateMachineInventoryGrandTotal(visibleItems);
      renderAvailableMachineList();
    }

    function renderAvailableMachineList() {
      const tbody = document.getElementById('availableMachineTableBody');
      if (!tbody) return;

      const machines = (availableMachineItems || []).map((machine) => {
        const totalQuantity = Number(machine.totalQuantity ?? machine.totalRawMaterials ?? 0);
        const totalValue = Number(machine.totalValue ?? machine.totalMaterialValue ?? 0);
        return {
          id: machine.id || 0,
          machineType: machine.machineName || machine.machineType || 'Unassigned Machine',
          totalQuantity,
          totalValue,
          hasLowStock: totalQuantity > 0 && totalQuantity <= 25,
          hasOutOfStock: totalQuantity === 0,
        };
      });

      if (!machines.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No available machines found.</td></tr>';
        return;
      }

      tbody.innerHTML = machines.map((machine) => {
        const totalQuantity = Number(machine.totalQuantity || 0);
        let status = 'Available';
        let statusClass = 'in-stock';

        if (totalQuantity === 0) {
          status = 'Out of Stock';
          statusClass = 'out-stock';
        } else if (totalQuantity <= 3) {
          status = 'Low Stock';
          statusClass = 'low-stock';
        }

        return `
          <tr>
            <td>${escapeHtml(machine.machineType)}</td>
            <td>${totalQuantity.toLocaleString()}</td>
            <td>₱${machine.totalValue.toLocaleString()}</td>
            <td><span class="status-badge ${statusClass}">${escapeHtml(status)}</span></td>
            <td class="action-cell">

              <div class="action-buttons">
                <button type="button" class="btn btn-soft-warning btn-sm rounded-pill px-3" onclick="archiveAvailableMachine(${Number(machine.id || 0)}, '${escapeHtml(escapeJsString(machine.machineType))}')">Archive</button>
              </div>
            </td>
          </tr>
        `;
      }).join('');
    }

    function initializeUserDisplay() {
      const user = <?php echo json_encode($_SESSION['loggedInUser'] ?? 'Admin'); ?>;
      const role = <?php echo json_encode($_SESSION['role'] ?? 'admin'); ?>;
      document.getElementById('currentUser').textContent = user || 'User';
      document.getElementById('currentRole').textContent = role ? role.toUpperCase() : 'User';
    }

    function handleLogout() {
      window.location.href = '../Login/logout.php';
    }

    async function loadInventoryDashboardMetrics() {
      try {
        const res = await fetch('../api/inventory_dashboard.php');
        const payload = await res.json();
        if (!res.ok || !payload.success) {
          throw new Error(payload.message || 'Failed to load inventory dashboard metrics');
        }

        const totalValue = payload.totalInventoryValue ?? 0;
        const totalQty = payload.totalQuantity ?? 0;
        const lowStockCount = payload.inventoryMetrics?.lowStockCount ?? 0;
        const outOfStockCount = payload.inventoryMetrics?.outOfStockCount ?? 0;

        const vEl = document.getElementById('inventoryTotalValue');
        const qEl = document.getElementById('inventoryTotalQty');
        const lowEl = document.getElementById('inventoryLowStockCount');
        const outEl = document.getElementById('inventoryOutOfStockCount');

        if (vEl) vEl.textContent = '₱' + Number(totalValue).toLocaleString();
        if (qEl) qEl.textContent = Number(totalQty).toLocaleString();
        if (lowEl) lowEl.textContent = Number(lowStockCount).toLocaleString();
        if (outEl) outEl.textContent = Number(outOfStockCount).toLocaleString();
      } catch (err) {
        console.error('Unable to load inventory dashboard metrics:', err);
        // Keep existing fallback values
      }
    }

    window.addEventListener('DOMContentLoaded', function() {
      initializeInventoryData();
      initializeUserDisplay();
      fetchMachineInventoryData();
      loadInventoryDashboardMetrics();
    });
  </script>

  <div class="container-fluid">
    <div class="row g-0 min-vh-100">
      <aside class="col-12 col-xl-3 col-xxl-2 sidebar-panel">
        <div class="sidebar-shell d-flex flex-column p-3 p-lg-4 gap-4">
          <div class="sidebar-brand logo-only"><img src="../Login/palag-logo-transparent-v2.png" alt="The Palag Group Inc. logo" class="brand-logo"></div>
          <div>
            <div class="sidebar-label">Navigation</div>
            <nav class="d-grid gap-2">
              <a href="../Dashboard/Dashboard.php" class="sidebar-link">
                <span class="sidebar-link-title">Dashboard</span>
                <small>System overview and activity summary</small>
              </a>
              <a href="../Inventory/Inventory.php" class="sidebar-link active">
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
              <a href="../Logs Records/Logrecords.php" class="sidebar-link">
                <span class="sidebar-link-title">Activity Records</span>
                <small>Audit trail and admin actions</small>
              </a>
            </nav>
          </div>
          <div class="border-top pt-3">
            <div class="d-flex gap-2 align-items-center">
              <div class="flex-grow-1">
                <p class="mb-1 fw-semibold" id="currentUser">Admin</p>
                <small class="text-secondary" id="currentRole">admin</small>
              </div>
            </div>
            <button type="button" class="btn btn-soft-danger btn-sm w-100 mt-3 rounded-pill" onclick="handleLogout()">Log Out</button>
          </div>
        </div>
      </aside>

      <main class="col-12 col-xl-9 col-xxl-10 main-panel">
        <div class="d-flex flex-column gap-4">
          <!-- Page Title -->
          <section class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
            <div class="page-title">
              <h2>Inventory Management</h2>
              <p>Monitor inventory levels, track stock movement, and optimize stock to avoid stockouts and overstock.</p>
            </div>
          </section>

          <!-- Key Metrics -->
          <section class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3">
            <div class="col">
              <article class="card metric-card surface-card h-100">
                <div class="card-body p-4">
                  <p class="metric-label">Total Inventory Value</p>
                  <strong class="metric-value" id="inventoryTotalValue">₱0</strong>
                  <small class="text-secondary d-block mt-2">Total value of all items</small>
                </div>
              </article>
            </div>
            <div class="col">
              <article class="card metric-card surface-card h-100">
                <div class="card-body p-4">
                  <p class="metric-label">Total Quantity</p>
                  <strong class="metric-value" id="inventoryTotalQty">0</strong>
                  <small class="text-secondary d-block mt-2">Total units in stock</small>
                </div>
              </article>
            </div>
            <div class="col">
              <article class="card metric-card surface-card h-100">
                <div class="card-body p-4">
                  <p class="metric-label">Low Stock Items</p>
                  <strong class="metric-value warning" id="inventoryLowStockCount">0</strong>
                  <small class="text-secondary d-block mt-2">Need restock soon</small>
                </div>
              </article>
            </div>
            <div class="col">
              <article class="card metric-card surface-card h-100">
                <div class="card-body p-4">
                  <p class="metric-label">Out of Stock</p>
                  <strong class="metric-value danger" id="inventoryOutOfStockCount">0</strong>
                  <small class="text-secondary d-block mt-2">Urgent restocking</small>
                </div>
              </article>
            </div>
          </section>
        
          <div class="machine-inventory">

<section class="row g-4 mt-1" id="top-machine-sales">
  <div class="col-12">
    <article class="card surface-card h-100">
      <div class="card-body p-4">
        <div class="card-title-row mb-4">
          <div>
            <h4 class="section-heading mb-0">Total Raw Materials Per Machine</h4>
            <p class="section-subtitle">View total raw materials and values grouped by machine.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-soft-warning rounded-pill px-4" onclick="showAvailableMachineArchive()">View Archive</button>
          </div>
        </div>

        <div class="table-responsive table-shell">
          <table class="table align-middle">
            <thead>
              <tr>
                <th>Machine</th>
                <th>Total Raw Materials</th>
                <th>Total Material Value</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="availableMachineTableBody">
              <tr>
                <td colspan="6" class="text-center text-muted">Loading available machines...</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </article>
  </div>
</section>  

 <!-- Raw Materials per Machine Table -->
<section class="row g-4">
  <div class="col-12">
    <article class="card surface-card h-100">
      <div class="card-body p-4">
        <div class="card-title-row mb-4">
          <div>
            <h4 class="section-heading mb-0">Raw Materials per Machine</h4>
            <p class="section-subtitle">Track raw materials, quantities, unit costs, and total inventory value.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-soft-warning rounded-pill px-4" onclick="showMachineInventoryArchive()">View Archive</button>
            <button type="button" class="btn btn-brand rounded-pill px-4" onclick="addMachineInventoryRow()">Add Raw Material</button>
          </div>
        </div>

        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
          <div class="d-flex gap-2 align-items-center">
            <label for="machineInventoryFilter" class="mb-0 text-secondary">Show:</label>
            <select id="machineInventoryFilter" class="form-select form-select-sm" onchange="setMachineInventoryFilter(this.value)">
              <option value="all">All Machine Types</option>
              <option value="Footwear & Headgear Sanitizing Vendo Machine">Footwear & Headgear Sanitizing Vendo Machine</option>
              <option value="Carwash Vendo Machine">Carwash Vendo Machine</option>
              <option value="E-Loading and Bills Payment Vendo Machine">E-Loading and Bills Payment Vendo Machine</option>
              <option value="Snack Vendo Machine/Drink Vendo Machine">Snack Vendo Machine/Drink Vendo Machine</option>

            </select>
          </div>
        </div>

        <div class="table-responsive table-shell">
          <table class="table align-middle">
           
        <thead>
  <tr>
    <th>Raw Material</th>
    <th>Stock Quantity</th>
    <th>Machine Type</th>
    <th>Cost Per Unit</th>
    <th>Total Value</th>
    <th>Status</th>
    <th>Action</th>
  </tr>
</thead>

<tbody id="machineInventoryTableBody"></tbody>


          
          </table>
        </div>
      </div>
    </article>
  </div>
</section>

<div class="archive-overlay" id="machineInventoryArchiveOverlay" onclick="closeMachineInventoryArchive()"></div>
<div class="archive-drawer" id="machineInventoryArchiveDrawer">
  <div class="archive-drawer-header">
    <div>
      <h3 class="section-heading">Archived Raw Materials</h3>
      <p class="section-subtitle">Inactive raw materials that can be restored or permanently deleted.</p>
    </div>
    <button class="archive-drawer-close" type="button" onclick="closeMachineInventoryArchive()">×</button>
  </div>
  <div class="archive-drawer-actions">
    <label class="d-flex align-items-center gap-2 mb-0">
      <input id="machineInventoryArchiveSelectAll" type="checkbox" onchange="toggleSelectAllMachineInventoryArchived(this)">
      Select All
    </label>
    <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="restoreSelectedMachineInventoryArchived()">Restore Selected</button>
    <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="deleteSelectedMachineInventoryArchived()">Delete Selected</button>
  </div>
  <div class="archive-drawer-list" id="machineInventoryArchiveDrawerList"></div>
</div>

<div class="archive-overlay" id="availableMachineArchiveOverlay" onclick="closeAvailableMachineArchive()"></div>
<div class="archive-drawer" id="availableMachineArchiveDrawer">
  <div class="archive-drawer-header">
    <div>
      <h3 class="section-heading">Archived Machines</h3>
      <p class="section-subtitle">Inactive machines that can be restored or permanently deleted.</p>
    </div>
    <button class="archive-drawer-close" type="button" onclick="closeAvailableMachineArchive()">×</button>
  </div>
  <div class="archive-drawer-actions">
    <label class="d-flex align-items-center gap-2 mb-0">
      <input id="availableMachineArchiveSelectAll" type="checkbox" onchange="toggleSelectAllAvailableMachineArchived(this)">
      Select All
    </label>
    <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="restoreSelectedAvailableMachineArchived()">Restore Selected</button>
    <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="deleteSelectedAvailableMachineArchived()">Delete Selected</button>
  </div>
  <div class="archive-drawer-list" id="availableMachineArchiveDrawerList"></div>
</div>

<script>
const machineInventoryArchiveDrawer = document.getElementById('machineInventoryArchiveDrawer');
const machineInventoryArchiveOverlay = document.getElementById('machineInventoryArchiveOverlay');
const machineInventoryArchiveDrawerList = document.getElementById('machineInventoryArchiveDrawerList');
const machineInventoryArchiveSelectAll = document.getElementById('machineInventoryArchiveSelectAll');
const availableMachineArchiveDrawer = document.getElementById('availableMachineArchiveDrawer');
const availableMachineArchiveOverlay = document.getElementById('availableMachineArchiveOverlay');
const availableMachineArchiveDrawerList = document.getElementById('availableMachineArchiveDrawerList');
const availableMachineArchiveSelectAll = document.getElementById('availableMachineArchiveSelectAll');

async function refreshMachineArchiveData() {
  const response = await fetch('../api/machine_inventory.php?archived=1');
  const data = await response.json();
  archivedMachineInventoryItems = data.success ? (data.machineInventory || []) : [];
  archivedAvailableMachineItems = data.success ? (data.availableMachines || []) : [];
}

async function postMachineInventoryAction(action, payload) {
  const response = await fetch('../api/machine_inventory.php?action=' + encodeURIComponent(action), {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload || {})
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.message || 'Archive action failed.');
  }
  return data;
}

async function archiveMachineInventoryItem(button) {
  const row = button.closest('tr');
  const id = Number(row.dataset.inventoryId || 0);
  const name = row.cells[0].textContent.trim();
  if (!id) {
    alert('Please save this raw material before archiving it.');
    return;
  }
  if (!confirm('Archive this raw material?')) return;

  try {
    await postMachineInventoryAction('archive_item', { id, archived: 1 });
    logInventoryActivity('ARCHIVE_RAW_MATERIAL', 'Archived raw material: ' + name);
    await fetchMachineInventoryData();
    alert('Raw material archived successfully!');
  } catch (error) {
    console.error('Unable to archive raw material:', error);
    alert(error.message || 'Could not archive raw material.');
  }
}

async function archiveAvailableMachine(machineId, machineName) {
  if (!confirm('Archive this machine?')) return;

  try {
    await postMachineInventoryAction('archive_machine', { machineId, machineName, archived: 1 });
    logInventoryActivity('ARCHIVE_MACHINE', 'Archived machine: ' + machineName);
    await fetchMachineInventoryData();
    alert('Machine archived successfully!');
  } catch (error) {
    console.error('Unable to archive machine:', error);
    alert(error.message || 'Could not archive machine.');
  }
}

async function showMachineInventoryArchive() {
  await refreshMachineArchiveData();
  populateMachineInventoryArchiveDrawer();
  machineInventoryArchiveDrawer.classList.add('active');
  machineInventoryArchiveOverlay.classList.add('active');
}

function closeMachineInventoryArchive() {
  machineInventoryArchiveDrawer.classList.remove('active');
  machineInventoryArchiveOverlay.classList.remove('active');
  if (machineInventoryArchiveSelectAll) machineInventoryArchiveSelectAll.checked = false;
}

function populateMachineInventoryArchiveDrawer() {
  const items = archivedMachineInventoryItems || [];
  if (!items.length) {
    machineInventoryArchiveDrawerList.innerHTML = '<div class="archive-empty-state"><p>No archived raw materials yet.</p></div>';
    machineInventoryArchiveSelectAll.checked = false;
    machineInventoryArchiveSelectAll.disabled = true;
    return;
  }

  machineInventoryArchiveSelectAll.checked = false;
  machineInventoryArchiveSelectAll.disabled = false;
  machineInventoryArchiveDrawerList.innerHTML = `
    <table class="archive-drawer-table">
      <thead>
        <tr>
          <th></th>
          <th>Raw Material</th>
          <th>Qty</th>
          <th>Unit</th>
          <th>Machine</th>
          <th>Cost</th>
        </tr>
      </thead>
      <tbody>
        ${items.map(item => `
          <tr>
            <td><input type="checkbox" class="machine-inventory-archive-checkbox" data-id="${Number(item.id || 0)}" onchange="updateMachineInventoryArchiveSelectAllState()"></td>
            <td>${escapeHtml(item.rawMaterial || '')}</td>
            <td>${Number(item.quantity || 0).toLocaleString()}</td>
            <td>${escapeHtml(item.unit || '')}</td>
            <td>${escapeHtml(item.machineType || '')}</td>
            <td>₱${Number(item.cost || 0).toLocaleString()}</td>
          </tr>
        `).join('')}
      </tbody>
    </table>
  `;
}

function updateMachineInventoryArchiveSelectAllState() {
  const checkboxes = Array.from(document.querySelectorAll('.machine-inventory-archive-checkbox'));
  const checked = checkboxes.filter(input => input.checked);
  machineInventoryArchiveSelectAll.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
}

function toggleSelectAllMachineInventoryArchived(source) {
  Array.from(document.querySelectorAll('.machine-inventory-archive-checkbox')).forEach(input => input.checked = source.checked);
}

function getSelectedMachineInventoryArchiveIds() {
  return Array.from(document.querySelectorAll('.machine-inventory-archive-checkbox:checked')).map(input => Number(input.dataset.id));
}

async function restoreMachineInventoryArchived(id) {
  await postMachineInventoryAction('archive_item', { id, archived: 0 });
  logInventoryActivity('RESTORE_RAW_MATERIAL', 'Restored archived raw material ID: ' + id);
  await fetchMachineInventoryData();
  await refreshMachineArchiveData();
  populateMachineInventoryArchiveDrawer();
}

async function deleteMachineInventoryArchived(id) {
  if (!confirm('Are you sure you want to permanently delete this archived raw material?')) return;
  await postMachineInventoryAction('delete_item', { id });
  logInventoryActivity('DELETE_ARCHIVED_RAW_MATERIAL', 'Deleted archived raw material ID: ' + id);
  await refreshMachineArchiveData();
  populateMachineInventoryArchiveDrawer();
}

async function restoreSelectedMachineInventoryArchived() {
  const ids = getSelectedMachineInventoryArchiveIds();
  if (!ids.length) {
    alert('Please select at least one archived raw material to restore.');
    return;
  }
  await Promise.all(ids.map(id => postMachineInventoryAction('archive_item', { id, archived: 0 })));
  logInventoryActivity('RESTORE_RAW_MATERIALS', 'Restored selected archived raw materials: ' + ids.join(', '));
  closeMachineInventoryArchive();
  await fetchMachineInventoryData();
  alert('Selected raw materials have been restored.');
}

async function deleteSelectedMachineInventoryArchived() {
  const ids = getSelectedMachineInventoryArchiveIds();
  if (!ids.length) {
    alert('Please select at least one archived raw material to delete.');
    return;
  }
  if (!confirm('Are you sure you want to permanently delete the selected archived raw materials?')) return;
  await Promise.all(ids.map(id => postMachineInventoryAction('delete_item', { id })));
  logInventoryActivity('DELETE_ARCHIVED_RAW_MATERIALS', 'Deleted selected archived raw materials: ' + ids.join(', '));
  closeMachineInventoryArchive();
  await fetchMachineInventoryData();
  alert('Selected archived raw materials have been deleted.');
}

async function showAvailableMachineArchive() {
  await refreshMachineArchiveData();
  populateAvailableMachineArchiveDrawer();
  availableMachineArchiveDrawer.classList.add('active');
  availableMachineArchiveOverlay.classList.add('active');
}

function closeAvailableMachineArchive() {
  availableMachineArchiveDrawer.classList.remove('active');
  availableMachineArchiveOverlay.classList.remove('active');
  if (availableMachineArchiveSelectAll) availableMachineArchiveSelectAll.checked = false;
}

function populateAvailableMachineArchiveDrawer() {
  const items = archivedAvailableMachineItems || [];
  if (!items.length) {
    availableMachineArchiveDrawerList.innerHTML = '<div class="archive-empty-state"><p>No archived machines yet.</p></div>';
    availableMachineArchiveSelectAll.checked = false;
    availableMachineArchiveSelectAll.disabled = true;
    return;
  }

  availableMachineArchiveSelectAll.checked = false;
  availableMachineArchiveSelectAll.disabled = false;
  availableMachineArchiveDrawerList.innerHTML = `
    <table class="archive-drawer-table">
      <thead>
        <tr>
          <th></th>
          <th>Machine</th>
        </tr>
      </thead>
      <tbody>
        ${items.map(machine => `
          <tr>
            <td><input type="checkbox" class="available-machine-archive-checkbox" data-id="${Number(machine.id || 0)}" data-name="${escapeHtml(machine.machineName || '')}" onchange="updateAvailableMachineArchiveSelectAllState()"></td>
            <td>${escapeHtml(machine.machineName || '')}</td>
          </tr>
        `).join('')}
      </tbody>
    </table>
  `;
}

function updateAvailableMachineArchiveSelectAllState() {
  const checkboxes = Array.from(document.querySelectorAll('.available-machine-archive-checkbox'));
  const checked = checkboxes.filter(input => input.checked);
  availableMachineArchiveSelectAll.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
}

function toggleSelectAllAvailableMachineArchived(source) {
  Array.from(document.querySelectorAll('.available-machine-archive-checkbox')).forEach(input => input.checked = source.checked);
}

function getSelectedAvailableMachineArchiveItems() {
  return Array.from(document.querySelectorAll('.available-machine-archive-checkbox:checked')).map(input => ({
    machineId: Number(input.dataset.id || 0),
    machineName: input.dataset.name || ''
  }));
}

async function restoreAvailableMachineArchived(machineId, machineName) {
  await postMachineInventoryAction('archive_machine', { machineId, machineName, archived: 0 });
  logInventoryActivity('RESTORE_MACHINE', 'Restored archived machine: ' + machineName);
  await fetchMachineInventoryData();
  await refreshMachineArchiveData();
  populateAvailableMachineArchiveDrawer();
}

async function deleteAvailableMachineArchived(machineId, machineName) {
  if (!confirm('Are you sure you want to permanently delete this archived machine?')) return;
  await postMachineInventoryAction('delete_machine', { machineId, machineName });
  logInventoryActivity('DELETE_ARCHIVED_MACHINE', 'Deleted archived machine: ' + machineName);
  await refreshMachineArchiveData();
  populateAvailableMachineArchiveDrawer();
}

async function restoreSelectedAvailableMachineArchived() {
  const items = getSelectedAvailableMachineArchiveItems();
  if (!items.length) {
    alert('Please select at least one archived machine to restore.');
    return;
  }
  await Promise.all(items.map(item => postMachineInventoryAction('archive_machine', { ...item, archived: 0 })));
  logInventoryActivity('RESTORE_MACHINES', 'Restored selected archived machines.');
  closeAvailableMachineArchive();
  await fetchMachineInventoryData();
  alert('Selected machines have been restored.');
}

async function deleteSelectedAvailableMachineArchived() {
  const items = getSelectedAvailableMachineArchiveItems();
  if (!items.length) {
    alert('Please select at least one archived machine to delete.');
    return;
  }
  if (!confirm('Are you sure you want to permanently delete the selected archived machines?')) return;
  await Promise.all(items.map(item => postMachineInventoryAction('delete_machine', item)));
  logInventoryActivity('DELETE_ARCHIVED_MACHINES', 'Deleted selected archived machines.');
  closeAvailableMachineArchive();
  await fetchMachineInventoryData();
  alert('Selected archived machines have been deleted.');
}

function toggleCustomUnit(select) {
  const customInput = select.closest('td').querySelector('.custom-unit-input');
  if (!customInput) return;
  if (select.value === '__custom__') {
    customInput.style.display = 'block';
    customInput.focus();
  } else {
    customInput.style.display = 'none';
    customInput.value = '';
  }
}

function editMachineRow(button) {
  const row = button.closest('tr');
  const cells = row.querySelectorAll('td');

  const rawMaterial = cells[0].textContent.trim();
  const quantity = parseInt(cells[1].textContent.trim(), 10);
  const machineType = cells[2].textContent.trim();
  const cost = cells[3].textContent.replace('₱', '').replace(',', '').trim();

  row.dataset.original = JSON.stringify({ rawMaterial, quantity, machineType, cost });

  cells[0].innerHTML = `<input class="form-control form-control-sm" value="${rawMaterial}">`;
  cells[1].innerHTML = `<input type="number" class="form-control form-control-sm" value="${quantity}">`;

  cells[2].innerHTML = `
    <select class="form-control form-control-sm">
      ${renderMachineTypeOptions(machineType)}
    </select>
  `;

  cells[3].innerHTML = `<input type="number" class="form-control form-control-sm" value="${cost}">`;

  // Action column is index 6 (after Raw Material, Qty, Machine Type, Cost, Total Value, Status)
  // Ensure buttons render in the Action cell and do NOT overwrite the Status cell.
  cells[6].innerHTML = `
    <div class="action-buttons">
      <button type="button" class="btn btn-brand btn-sm rounded-pill px-3" onclick="saveMachineRow(this)">Save</button>
      <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="cancelMachineEdit(this)">Cancel</button>
    </div>
  `;
}

function addNewMachine() {
  const tbody = document.getElementById('availableMachineTableBody');
  if (!tbody) return;

  if (tbody.querySelector('tr.editing')) {
    alert('Please save or cancel the current machine row first.');
    return;
  }

  tbody.querySelectorAll('td[colspan]').forEach(cell => cell.closest('tr').remove());

  const row = document.createElement('tr');
  row.classList.add('editing');
  row.innerHTML = `
    <td><input class="form-control form-control-sm" placeholder="Machine name"></td>
    <td>0</td>
    <td>0</td>
    <td>₱0</td>
    <td><span class="status-badge out-stock">Out of Stock</span></td>
    <td class="action-cell">
      <button type="button" class="btn btn-brand btn-sm rounded-pill px-3" onclick="saveAvailableMachineRow(this)">Save</button>
      <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="cancelAvailableMachineRow(this)">Cancel</button>
    </td>
  `;

  tbody.prepend(row);
  row.querySelector('input').focus();
}

async function saveAvailableMachineRow(button) {
  const row = button.closest('tr');
  const input = row.querySelector('input');
  const machineName = input ? input.value.trim() : '';

  if (!machineName) {
    alert('Please enter a machine name.');
    return;
  }

  try {
    const response = await fetch('../api/machine_inventory.php?action=add_machine', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ machineName })
    });
    const data = await response.json();

    if (!response.ok || !data.success) {
      throw new Error(data.message || 'Could not save available machine.');
    }

    availableMachineItems = data.availableMachines || [];
    renderMachineInventoryFilterOptions();
    renderAvailableMachineList();
  } catch (error) {
    console.error('Unable to add available machine:', error);
    alert('Could not add available machine to database.');
  }
}

function cancelAvailableMachineRow(button) {
  button.closest('tr').remove();
  renderAvailableMachineList();
}

function editAvailableMachineRow(button, machineId, machineName) {
  const tbody = document.getElementById('availableMachineTableBody');
  if (tbody && tbody.querySelector('tr.editing')) {
    alert('Please save or cancel the current machine row first.');
    return;
  }

  const row = button.closest('tr');
  const cells = row.querySelectorAll('td');
  row.classList.add('editing');

  // Keep original values for cancel
  row.dataset.machineId = String(machineId || 0);
  row.dataset.oldMachineName = machineName;
  row.dataset.oldTotalQuantity = String(cells[1]?.textContent?.trim() || '0');
  row.dataset.oldTotalValue = String(cells[2]?.textContent?.trim() || '0');

  // Column indexes after removing Raw Materials column:
  // 0 Machine, 1 Total Raw Materials, 2 Total Material Value, 3 Status, 4 Action

  const currentQtyText = (cells[1]?.textContent || '').trim();
  const currentValueText = (cells[2]?.textContent || '').trim();
  const currentStatusText = (cells[3]?.textContent || '').trim();

  cells[0].innerHTML = `<input class="form-control form-control-sm" value="${escapeHtml(machineName)}">`;
  cells[1].innerHTML = `<input type="number" min="0" class="form-control form-control-sm" value="${escapeHtml(currentQtyText.replace(/,/g,''))}">`;
  cells[2].innerHTML = `<input type="number" min="0" step="0.01" class="form-control form-control-sm" value="${escapeHtml(currentValueText.replace(/[₱,]/g,''))}">`;

  // Remove status text editing (optional). Keep it as-is.
  cells[3].textContent = currentStatusText;

  cells[4].innerHTML = `
    <div class="action-buttons">
      <button type="button" class="btn btn-brand btn-sm rounded-pill px-3" onclick="saveEditedAvailableMachineRow(this)">Save</button>
      <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="cancelEditedAvailableMachineRow(this)">Cancel</button>
    </div>
  `;

  cells[0].querySelector('input').focus();
}

async function saveEditedAvailableMachineRow(button) {
  const row = button.closest('tr');

  const inputs = row.querySelectorAll('input');
  const machineNameInput = inputs[0];
  const machineName = machineNameInput ? machineNameInput.value.trim() : '';

  if (!machineName) {
    alert('Please enter a machine name.');
    return;
  }

  // qty/value inputs are currently only UI-edit fields; backend update is not supported
  // by current API for aggregated machine totals. So we simply save machine name.

  try {
    const response = await fetch('../api/machine_inventory.php?action=update_machine', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        machineId: Number(row.dataset.machineId || 0),
        oldMachineName: row.dataset.oldMachineName || '',
        machineName
      })
    });
    const data = await response.json();

    if (!response.ok || !data.success) {
      throw new Error(data.message || 'Could not update available machine.');
    }

    machineInventoryItems = data.machineInventory || machineInventoryItems;
    availableMachineItems = data.availableMachines || availableMachineItems;
    renderMachineInventoryFilterOptions();
    loadMachineInventory();
  } catch (error) {
    console.error('Unable to update available machine:', error);
    alert('Could not update available machine in database.');
  }
}

function cancelEditedAvailableMachineRow(button) {
  const row = button.closest('tr');
  row.classList.remove('editing');
  renderAvailableMachineList();
}

function addMachineInventoryRow(machineName = '') {
  if (document.querySelector('#machineInventoryTableBody tr.editing')) {
    alert('Please save or cancel the current row before adding a new item.');
    return;
  }

  const row = document.createElement('tr');
  row.classList.add('editing');
  row.dataset.new = 'true';
  row.innerHTML = `
    <td><input class="form-control form-control-sm" placeholder="Raw Material"></td>
    <td><input type="number" class="form-control form-control-sm" min="0" placeholder="Quantity"></td>
    <td>
      <select class="form-control form-control-sm">
        ${renderMachineTypeOptions(machineName || 'Footwear & Headgear Sanitizing Vendo Machine')}
      </select>
    </td>
    <td><input type="number" class="form-control form-control-sm" min="0" placeholder="Cost"></td>
    <td>₱0</td>
    <td class="action-cell">
      <button type="button" class="btn btn-brand btn-sm rounded-pill px-3" onclick="saveMachineRow(this)">Save</button>
      <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="cancelMachineEdit(this)">Cancel</button>
    </td>
  `;

  const tbody = document.getElementById('machineInventoryTableBody');
  tbody.querySelectorAll('td[colspan]').forEach(cell => cell.closest('tr').remove());
  tbody.prepend(row);
  row.querySelector('input').focus();
}

async function postMachineInventoryAction(action, payload) {
  const response = await fetch('../api/machine_inventory.php?action=' + encodeURIComponent(action), {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload || {})
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.message || 'Request failed.');
  }
  return data;
}

async function saveMachineRow(button) {
  const row = button.closest('tr');
  const cells = row.querySelectorAll('td');

  const rawMaterial = cells[0].querySelector('input').value.trim();
  const quantity = Number(cells[1].querySelector('input').value);
  const machineType = cells[2].querySelector('select').value;
  const cost = Number(cells[3].querySelector('input').value);

  if (!rawMaterial || quantity < 0 || cost < 0) {
    alert('Please enter valid raw material, quantity, and cost values.');
    return;
  }

  // New row (add) uses table-level save endpoint.
  if (row.dataset.new === 'true') {
    // Use existing whole-table save to support insert.
    // It reads visible non-edit rows, so we must temporarily remove editing state.
    row.dataset.new = 'false';
    // Convert UI inputs into display cells to match saveMachineInventoryFromTable expectations.
    cells[0].textContent = rawMaterial;
    cells[1].textContent = `${quantity} pcs`;
    cells[2].textContent = machineType;
    cells[3].textContent = `₱${cost.toLocaleString()}`;
    cells[4].textContent = `₱${(quantity * cost).toLocaleString()}`;

    // Persist whole-table (this will insert the new row).
    // Important: the save reads only rows NOT having `.editing` class.
    // So we must remove editing state first.
    row.classList.remove('editing');
    delete row.dataset.new;

    await saveMachineInventoryFromTable();
    await fetchMachineInventoryData();
    updateMachineInventoryGrandTotal();

    alert('Added successfully!');
    return;
  }

  const original = row.dataset.original ? JSON.parse(row.dataset.original) : null;
  // Important: inventory row id is stored in `row.dataset.inventoryId`.
  const id = Number(row.dataset.inventoryId || 0);

  try {
    const data = await postMachineInventoryAction('update_item', {
      id,
      rawMaterial,
      quantity,
      unit: 'pcs',
      machineType,
      usedFor: original?.usedFor || '',
      cost,
      archived: 0
    });

    // Update local in-memory + refresh UI from DB for correctness
    machineInventoryItems = data.machineInventory || machineInventoryItems;
    availableMachineItems = data.availableMachines || availableMachineItems;
    renderMachineInventoryFilterOptions();
    loadMachineInventory();
    updateMachineInventoryGrandTotal();
    alert('Saved successfully!');
  } catch (error) {
    console.error('Unable to save machine inventory row:', error);
    alert(error.message || 'Could not save.');
  }
}

function cancelMachineEdit(button) {
  const row = button.closest('tr');

  if (row.dataset.new === 'true') {
    row.remove();
    updateMachineInventoryGrandTotal();
    return;
  }

  const original = row.dataset.original ? JSON.parse(row.dataset.original) : null;
  if (!original) {
    renderMachineInventoryFilterOptions();
    loadMachineInventory();
    return;
  }

  // Re-render to guarantee correct computed values (Total/Status)
  loadMachineInventory();
}

function updateMachineInventoryGrandTotal() {
  let total = 0;

  document.querySelectorAll('#machineInventoryTableBody tr').forEach(row => {
    if (row.querySelector('td[colspan]')) return;
    const value = row.children[4].textContent.replace('₱', '').replace(/,/g, '').trim();
    total += Number(value || 0);
  });

  const grandEl = document.getElementById('machineInventoryGrandTotal');
  if (grandEl) grandEl.textContent = `₱${total.toLocaleString()}`;
  renderAvailableMachineList();
}


function updateLowStockFromMachineInventory() {
  const machineRows = Array.from(document.querySelectorAll('#machineInventoryTableBody tr:not(.editing)'));
  const lowStockRows = Array.from(document.querySelectorAll('#inventoryAlertTableBody tr'));

  // Clear existing machine-related low stock items
  lowStockRows.forEach(row => {
    const itemName = row.cells[1].textContent.trim();
    const isMachineItem = machineRows.some(machineRow =>
      machineRow.cells[0].textContent.trim() === itemName
    );
    if (isMachineItem) {
      row.remove();
    }
  });

  // Auto low stock alerts disabled (status is shown directly in the table).
  // Intentionally no insertion to #inventoryAlertTableBody.

  // Clear existing machine-related low stock alerts
  const tbody = document.getElementById('inventoryAlertTableBody');
  if (tbody) tbody.innerHTML = '';

  // Update dashboard metrics
  updateInventoryMetrics();
}

function updateInventoryMetrics() {
  const lowStockCount = document.querySelectorAll('#inventoryAlertTableBody tr .status-badge.low-stock').length;
  const outOfStockCount = document.querySelectorAll('#inventoryAlertTableBody tr .status-badge.out-stock').length;

  // Update the metric tiles if they exist
  const lowStockEl = document.querySelector('[data-metric="inventory-alerts"]');
  if (lowStockEl) {
    lowStockEl.textContent = lowStockCount;
  }

  const outOfStockEl = document.querySelector('[data-metric="out-of-stock"]');
  if (outOfStockEl) {
    outOfStockEl.textContent = outOfStockCount;
  }
}
</script>



          <!-- Low Stock Items Table (removed per request) -->

          <section class="row">
            <div class="col-12">
              <div class="archive-overlay" id="inventoryArchiveOverlay" onclick="closeInventoryArchive()"></div>
              <div class="archive-drawer" id="inventoryArchiveDrawer">
                <div class="archive-drawer-header">
                  <div>
                    <h3 class="section-heading">Archived Inventory Alerts</h3>
                    <p class="section-subtitle">Resolved or inactive stock alerts that can be restored or permanently deleted.</p>
                  </div>
                  <button class="archive-drawer-close" type="button" onclick="closeInventoryArchive()">×</button>
                </div>
                <div class="archive-drawer-actions">
                  <label class="d-flex align-items-center gap-2 mb-0">
                    <input id="inventoryArchiveSelectAll" type="checkbox" onchange="toggleSelectAllInventoryArchived(this)">
                    Select All
                  </label>
                  <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="restoreSelectedInventoryArchived()">Restore Selected</button>
                  <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="deleteSelectedInventoryArchived()">Delete Selected</button>
                </div>
                <div class="archive-drawer-list" id="inventoryArchiveDrawerList"></div>
                <div style="display:none;">
                  <table>
                    <tbody id="inventoryArchiveTableBody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <script>
    const inventoryAlertTableBody = document.getElementById('inventoryAlertTableBody');
    const inventoryArchiveTableBody = document.getElementById('inventoryArchiveTableBody');
    const inventoryArchiveDrawer = document.getElementById('inventoryArchiveDrawer');
    const inventoryArchiveOverlay = document.getElementById('inventoryArchiveOverlay');
    const inventoryArchiveDrawerList = document.getElementById('inventoryArchiveDrawerList');
    const inventoryArchiveSelectAll = document.getElementById('inventoryArchiveSelectAll');

    function escapeHtml(value) {
      return String(value).replace(/[&<>"']/g, function(char) {
        return {
          '&': '&amp;',
          '<': '&lt;',
          '>': '&gt;',
          '"': '&quot;',
          "'": '&#39;'
        }[char];
      });
    }

    function escapeJsString(value) {
      return String(value)
        .replace(/\\/g, '\\\\')
        .replace(/'/g, "\\'")
        .replace(/"/g, '\\"')
        .replace(/\r?\n/g, ' ');
    }

    function getInventoryRowValues(row) {
      const cells = row.querySelectorAll('td');
      return {
        code: cells[0].textContent.trim(),
        name: cells[1].textContent.trim(),
        currentStock: cells[2].textContent.trim(),
        status: cells[3].textContent.trim(),
        reorderLevel: cells[3].textContent.trim() // For compatibility with existing archive functions
      };
    }

    function createInventoryAlertRow(values) {
      const row = document.createElement('tr');
      const statusClass = values.status === 'Out of Stock' ? 'out-stock' : 'low-stock';
      row.innerHTML =
        '<td>' + escapeHtml(values.code) + '</td>' +
        '<td>' + escapeHtml(values.name) + '</td>' +
        '<td>' + escapeHtml(values.currentStock) + '</td>' +
        '<td><span class="status-badge ' + statusClass + '">' + escapeHtml(values.status) + '</span></td>' +
        '<td><button type="button" class="btn btn-soft-warning btn-sm rounded-pill px-3" onclick="archiveInventoryRow(this)">Archive</button></td>';
      return row;
    }

    function createInventoryArchiveRow(values) {
      const row = document.createElement('tr');
      row.innerHTML =
        '<td>' + escapeHtml(values.code) + '</td>' +
        '<td>' + escapeHtml(values.name) + '</td>' +
        '<td>' + escapeHtml(values.currentStock) + '</td>' +
        '<td>' + escapeHtml(values.status) + '</td>' +
        '<td class="action-cell">' +
          '<button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="restoreInventoryArchiveRow(this)">Restore</button> ' +
          '<button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="deleteInventoryArchiveRow(this)">Delete</button>' +
        '</td>';
      return row;
    }

    function archiveInventoryRow(button) {
      const row = button.closest('tr');
      const values = getInventoryRowValues(row);
      inventoryArchiveTableBody.appendChild(createInventoryArchiveRow(values));
      row.remove();
      logInventoryActivity('ARCHIVE_INVENTORY_ALERT', `Archived inventory alert: ${values.name}`);
      alert('Inventory alert archived successfully!');
    }

    function showInventoryArchive() {
      populateInventoryArchiveDrawer();
      inventoryArchiveDrawer.classList.add('active');
      inventoryArchiveOverlay.classList.add('active');
    }

    function closeInventoryArchive() {
      inventoryArchiveDrawer.classList.remove('active');
      inventoryArchiveOverlay.classList.remove('active');
      if (inventoryArchiveSelectAll) {
        inventoryArchiveSelectAll.checked = false;
      }
    }

    function populateInventoryArchiveDrawer() {
      const rows = Array.from(inventoryArchiveTableBody.querySelectorAll('tr'));
      if (rows.length === 0) {
        inventoryArchiveDrawerList.innerHTML = '<div class="archive-empty-state"><p>No archived inventory alerts yet.</p></div>';
        if (inventoryArchiveSelectAll) {
          inventoryArchiveSelectAll.checked = false;
          inventoryArchiveSelectAll.disabled = true;
        }
        return;
      }

      if (inventoryArchiveSelectAll) {
        inventoryArchiveSelectAll.checked = false;
        inventoryArchiveSelectAll.disabled = false;
      }

      inventoryArchiveDrawerList.innerHTML = `
        <table class="archive-drawer-table">
          <thead>
            <tr>
              <th></th>
              <th>Code</th>
              <th>Item</th>
              <th>Stock</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            ${rows.map(function(row, index) {
              const cells = row.querySelectorAll('td');
              return `
                <tr data-archive-index="${index}">
                  <td><input type="checkbox" class="inventory-archive-item-checkbox" data-archive-index="${index}" onchange="updateInventoryArchiveSelectAllState()"></td>
                  <td>${escapeHtml(cells[0].textContent.trim())}</td>
                  <td>${escapeHtml(cells[1].textContent.trim())}</td>
                  <td>${escapeHtml(cells[2].textContent.trim())}</td>
                  <td>${escapeHtml(cells[3].textContent.trim())}</td>
                  <td></td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      `;
    }

    function updateInventoryArchiveSelectAllState() {
      const checkboxes = Array.from(document.querySelectorAll('.inventory-archive-item-checkbox'));
      const checked = checkboxes.filter(function(input) { return input.checked; });
      if (inventoryArchiveSelectAll) {
        inventoryArchiveSelectAll.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
      }
    }

    function toggleSelectAllInventoryArchived(source) {
      Array.from(document.querySelectorAll('.inventory-archive-item-checkbox')).forEach(function(input) {
        input.checked = source.checked;
      });
    }

    function getSelectedInventoryArchiveIndexes() {
      return Array.from(document.querySelectorAll('.inventory-archive-item-checkbox:checked')).map(function(input) {
        return Number(input.dataset.archiveIndex);
      });
    }

    function restoreInventoryArchiveRow(button) {
      restoreInventoryArchiveTableRow(button.closest('tr'));
      closeInventoryArchive();
      alert('Inventory alert restored successfully!');
    }

    function deleteInventoryArchiveRow(button) {
      if (!confirm('Are you sure you want to permanently delete this archived inventory alert?')) return;
      const row = button.closest('tr');
      const values = getInventoryArchiveValues(row);
      row.remove();
      logInventoryActivity('DELETE_ARCHIVED_INVENTORY_ALERT', `Deleted archived inventory alert: ${values.name}`);
    }

    function getInventoryArchiveValues(row) {
      const cells = row.querySelectorAll('td');
      return {
        code: cells[0].textContent.trim(),
        name: cells[1].textContent.trim(),
        currentStock: cells[2].textContent.trim(),
        reorderLevel: cells[3].textContent.trim(),
        status: cells[4].textContent.trim()
      };
    }

    function restoreInventoryArchiveTableRow(row) {
      const values = getInventoryArchiveValues(row);
      inventoryAlertTableBody.appendChild(createInventoryAlertRow(values));
      row.remove();
      logInventoryActivity('RESTORE_INVENTORY_ALERT', `Restored inventory alert: ${values.name}`);
    }

    function restoreInventoryArchiveDrawerRow(button) {
      const index = Number(button.closest('tr').dataset.archiveIndex);
      const row = inventoryArchiveTableBody.querySelectorAll('tr')[index];
      if (row) {
        restoreInventoryArchiveTableRow(row);
        populateInventoryArchiveDrawer();
      }
    }

    function deleteInventoryArchiveDrawerRow(button) {
      if (!confirm('Are you sure you want to permanently delete this archived inventory alert?')) return;
      const index = Number(button.closest('tr').dataset.archiveIndex);
      const row = inventoryArchiveTableBody.querySelectorAll('tr')[index];
      if (row) {
        const values = getInventoryArchiveValues(row);
        row.remove();
        logInventoryActivity('DELETE_ARCHIVED_INVENTORY_ALERT', `Deleted archived inventory alert: ${values.name}`);
        populateInventoryArchiveDrawer();
      }
    }

    function restoreSelectedInventoryArchived() {
      const selected = getSelectedInventoryArchiveIndexes().sort(function(a, b) { return b - a; });
      if (!selected.length) {
        alert('Please select at least one archived inventory alert to restore.');
        return;
      }
      selected.forEach(function(index) {
        const row = inventoryArchiveTableBody.querySelectorAll('tr')[index];
        if (row) {
          restoreInventoryArchiveTableRow(row);
        }
      });
      closeInventoryArchive();
      alert('Selected archived inventory alerts have been restored.');
    }

    function deleteSelectedInventoryArchived() {
      const selected = getSelectedInventoryArchiveIndexes().sort(function(a, b) { return b - a; });
      if (!selected.length) {
        alert('Please select at least one archived inventory alert to delete.');
        return;
      }
      if (!confirm('Are you sure you want to permanently delete the selected archived inventory alerts?')) return;
      selected.forEach(function(index) {
        const row = inventoryArchiveTableBody.querySelectorAll('tr')[index];
        if (row) {
          const values = getInventoryArchiveValues(row);
          row.remove();
          logInventoryActivity('DELETE_ARCHIVED_INVENTORY_ALERT', `Deleted archived inventory alert: ${values.name}`);
        }
      });
      closeInventoryArchive();
      alert('Selected archived inventory alerts have been deleted.');
    }

    function logInventoryActivity(action, details) {
      const user = <?php echo json_encode($_SESSION['loggedInUser'] ?? 'Admin'); ?>;
      const role = <?php echo json_encode($_SESSION['role'] ?? 'admin'); ?>;
      
      fetch('../Logs Records/Logrecords.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
          action: 'log_activity',
          action_type: action,
          details: details,
          user: user,
          role: role
        })
      }).catch(error => console.error('Error logging activity:', error));
    }

    // Chart.js color scheme
    const colors = {
      primary: '#4fd5f0',
      success: '#57c49d',
      warning: '#f4b84e',
      danger: '#e9726d',
      info: '#2f5f9d',
      dark: '#070912'
    };

    function formatPesoShort(value) {
      const amount = Number(value) || 0;
      if (Math.abs(amount) >= 1000000) return '₱' + (amount / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
      if (Math.abs(amount) >= 1000) return '₱' + (amount / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
      return '₱' + amount.toLocaleString('en-PH');
    }

    function formatPesoFull(value) {
      return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        maximumFractionDigits: 2
      }).format(Number(value) || 0);
    }

    // Inventory Value Chart
    const ctx1 = document.getElementById('inventoryValueChart').getContext('2d');
    new Chart(ctx1, {
      type: 'line',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [{
          label: 'Inventory Value',
          data: [4500000, 5200000, 6100000, 5800000, 7400000, 12456000],
          borderColor: colors.primary,
          backgroundColor: 'rgba(79, 213, 240, 0.1)',
          borderWidth: 3,
          fill: true,
          tension: 0.4,
          pointRadius: 5,
          pointBackgroundColor: colors.primary
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
          ,
          tooltip: {
            callbacks: {
              label: (context) => 'Inventory Value: ' + formatPesoFull(context.parsed.y)
            }
          }
        },
        scales: {
          y: {
            ticks: { color: '#b9c2d9', callback: formatPesoShort },
            grid: { color: 'rgba(79, 213, 240, 0.1)' }
          },
          x: { ticks: { color: '#b9c2d9' }, grid: { display: false } }
        }
      }
    });

    // Category Chart
    const ctx2 = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx2, {
      type: 'doughnut',
      data: {
        labels: ['Raw Materials', 'Finished Goods', 'WIP', 'MICS', 'Packaging'],
        datasets: [{
          data: [34, 25, 18, 15, 8],
          backgroundColor: [colors.primary, colors.success, colors.warning, colors.danger, colors.info]
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#b9c2d9' } } }
      }
    });

    // Status Chart
    const ctx3 = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx3, {
      type: 'doughnut',
      data: {
        labels: ['In Stock', 'Low Stock', 'Out of Stock', 'On Order'],
        datasets: [{
          data: [69, 18, 8, 5],
          backgroundColor: [colors.success, colors.warning, colors.danger, colors.info]
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#b9c2d9' } } }
      }
    });

    // Top Items Chart
    const ctx4 = document.getElementById('topItemsChart').getContext('2d');
    new Chart(ctx4, {
      type: 'bar',
      data: {
        labels: ['Item 1', 'Item 2', 'Item 3', 'Item 4', 'Item 5', 'Item 6', 'Item 7', 'Item 8', 'Item 9', 'Item 10'],
        datasets: [{
          label: 'Value',
          data: [4000000, 3200000, 2800000, 2400000, 1800000, 1500000, 1200000, 1000000, 800000, 600000],
          backgroundColor: colors.primary
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (context) => 'Value: ' + formatPesoFull(context.parsed.x)
            }
          }
        },
        scales: {
          x: {
            ticks: { color: '#b9c2d9', callback: formatPesoShort },
            grid: { color: 'rgba(79, 213, 240, 0.1)' }
          },
          y: { ticks: { color: '#b9c2d9' }, grid: { display: false } }
        }
      }
    });

    // Movement Chart
    const ctx5 = document.getElementById('movementChart').getContext('2d');
    new Chart(ctx5, {
      type: 'bar',
      data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        datasets: [
          {
            label: 'In',
            data: [5000, 3500, 4200, 6100, 5800, 7400],
            backgroundColor: colors.success
          },
          {
            label: 'Out',
            data: [3000, 2200, 3100, 4500, 3900, 5100],
            backgroundColor: colors.danger
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#b9c2d9' } } },
        scales: {
          y: { ticks: { color: '#b9c2d9' }, grid: { color: 'rgba(79, 213, 240, 0.1)' } },
          x: { ticks: { color: '#b9c2d9' }, grid: { display: false } }
        }
      }
    });
  </script>
</body>
</html>
