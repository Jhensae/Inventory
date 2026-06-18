<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customers - Palag</title>
  <link rel="stylesheet" href="Cust_stylesheet.css">
  <link rel="stylesheet" href="../admin-theme.css">
  <style>
    .metric-tile-link{
      display: block;
      text-decoration: none;
      cursor: pointer;
      position: relative;
      overflow: hidden;
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .metric-tile-link:hover,
    .metric-tile-link:focus-visible{
      transform: none;
      border-color: rgba(212, 175, 55, 0.35);
      box-shadow: none;
    }

    /* Disable hover behavior for Recent Orders tile (no link) */
    #customerOverview-recent-orders-link:hover,
    #customerOverview-recent-orders-link:focus-visible{
      border-color: inherit;
      box-shadow: none;
      transform: none;
      cursor: default;
    }

    #customerOverview-recent-orders-link{
      text-decoration: none;
    }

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
      transform: translate(-50%, -46%) scale(0.96);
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
    /* Tighten customer table spacing and ensure action buttons are visible */
    .table-shell {
      overflow-x: auto;
      width: 100%;
    }
    .table-shell .customer-table {
      width: 100%;
      min-width: 900px;
      border-collapse: collapse;
      table-layout: fixed;
    }
    .table-shell .customer-table th,
    .table-shell .customer-table td {
      padding: .5rem .6rem;
      vertical-align: middle;
      font-size: 13px;
      line-height: 1.2;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .table-shell .customer-table td.action-cell {
      width: 120px;
      min-width: 100px;
      overflow: visible;
    }
    .table-shell .customer-table th:nth-child(5),
    .table-shell .customer-table td:nth-child(5),
    .table-shell .customer-table th:nth-child(6),
    .table-shell .customer-table td:nth-child(6) {
      width: 140px;
      min-width: 120px;
    }
    .action-buttons {
      display: flex;
      gap: .25rem;
      justify-content: flex-end;
      align-items: center;
      white-space: nowrap;
    }
    .action-buttons .btn {
      display: inline-flex !important;
      align-items: center;
      justify-content: center;
      width: 34px;
      height: 34px;
      padding: 0 !important;
      min-width: 34px;
      min-height: 34px;
      border-radius: 50% !important;
      font-size: 0 !important;
      line-height: 0;
    }
    .action-buttons .btn svg {
      width: 16px;
      height: 16px;
    }
    .action-buttons .btn.btn-icon {
      padding: 0 !important;
    }
    .customer-table td.name-cell,
    .customer-table td.location-cell,
    .customer-table td.contact-cell,
    .customer-table td.email-cell,
    .customer-table td.purchased-cell,
    .customer-table td.quantity-cell {
      white-space: nowrap;
    }

    .action-buttons {
      flex-wrap: wrap;
      gap: .2rem;
    }

    .customer-table thead th {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .03em;
    }

    .customer-table td.action-cell button {
      min-width: 28px;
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
    .archive-drawer-list {
      padding: 1rem;
    }

    .archive-drawer-table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .archive-drawer-table th,
    .archive-drawer-table td {
      padding: .6rem 0.5rem;
      border-bottom: 1px solid rgba(215, 183, 116, 0.12);
      vertical-align: middle;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .archive-drawer-table th:nth-child(1),
    .archive-drawer-table td:nth-child(1) {
      width: 50px;
      text-align: center;
    }

    .archive-drawer-table th:nth-child(7),
    .archive-drawer-table td:nth-child(7) {
      width: 220px;
    }

    .archive-drawer-table th {
      text-align: left;
      font-weight: 600;
    }
    .archive-drawer-table td > button {
      margin-right: .4rem;
    }
    .archive-empty-state {
      padding: 2rem;
      text-align: center;
      color: var(--text-soft);
    }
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
  <script>
// Display current user
    function initializeUserDisplay() {
      const user = <?php echo json_encode($_SESSION['loggedInUser'] ?? 'Admin'); ?>;
      const role = <?php echo json_encode($_SESSION['role'] ?? 'admin'); ?>;
      
      const currentUserElem = document.getElementById('currentUser');
      const currentRoleElem = document.getElementById('currentRole');

      if (currentUserElem) {
        currentUserElem.textContent = user || 'User';
      }
      if (currentRoleElem) {
        currentRoleElem.textContent = role ? role.toUpperCase() : 'User';
      }
    }

    // Handle logout
    function handleLogout() {
      window.location.href = '../Login/logout.php';
    }

    // Log activity helper (DB)
    function logActivity(action, details = '') {
      const user = <?php echo json_encode($_SESSION['loggedInUser'] ?? 'Admin'); ?>;
      const role = <?php echo json_encode($_SESSION['role'] ?? 'admin'); ?>;

      fetch('../Logs Records/Logrecords.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
          action: 'log_activity',
          module: 'Customers',
          action_type: action,
          details: details,
          user: user,
          role: role
        })
      }).catch(error => console.error('Error logging activity:', error));
    }

    // Customer data management
    function initializeCustomerData() {
      // Customer records are loaded from MySQL through /EME/api/customers.php.
    }

    function getCustomers() {
      return currentCustomers;
    }

    function updateCustomerOverviewMetrics() {
      const customers = getCustomers();

      const activeCustomersEl = document.getElementById('metric-active-customers');
      if (activeCustomersEl) activeCustomersEl.textContent = customers.length;

      const recentOrdersEl = document.querySelector('#customerOverview-metric-recent-orders');
      const pendingFollowUpEl = document.querySelector('#customerOverview-metric-pending-followup');
      const archivedProfilesEl = document.querySelector('#customerOverview-metric-archived-profiles');

      const recentOrders = customers.filter(customer => Number(customer.quantity || 0) > 0).length;
      const pendingFollowUp = customers.filter(customer => Number(customer.quantity || 0) === 0).length;
      const archivedProfiles = currentArchivedCustomers.length;

      if (recentOrdersEl) recentOrdersEl.textContent = recentOrders;
      if (pendingFollowUpEl) pendingFollowUpEl.textContent = String(pendingFollowUp).padStart(2, '0');
      if (archivedProfilesEl) archivedProfilesEl.textContent = archivedProfiles;
    }

    // Initialize on page load
    window.addEventListener('DOMContentLoaded', async function() {
      console.log('Page loaded, initializing...');
      initializeCustomerData();

      try {
        initializeUserDisplay();
      } catch (error) {
        console.error('initializeUserDisplay error:', error);
      }

      // Add small delay to ensure session is ready
      setTimeout(async function() {
        console.log('Loading customers...');
        await loadCustomers();
      }, 100);
    });

    // Update when Orders page syncs to localStorage
    window.addEventListener('storage', function() {
      updateCustomerOverviewMetrics();
    });

    // Also load on page visibility change (when user returns to tab)
    document.addEventListener('visibilitychange', function() {
      if (!document.hidden) {
        console.log('Page became visible, refreshing...');
        loadCustomers();
      }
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
              <a href="../Inventory/Inventory.php" class="sidebar-link">
                <span class="sidebar-link-title">Inventory</span>
                <small>Products, quantities, and stock actions</small>
              </a>
              <a href="../Machines/Machine.php" class="sidebar-link">
                <span class="sidebar-link-title">Machines</span>
                <small>Equipment allocation and service status</small>
              </a>
              <a href="../Customer/Customer.php" class="sidebar-link active">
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
            <button type="button" class="btn btn-soft-danger btn-sm w-100 mt-3 rounded-pill" onclick="handleLogout()">Log Out</button>
          </div>
          </div>
        </aside>

      <main class="col-12 col-xl-9 col-xxl-10 main-panel">
        <div class="d-flex flex-column gap-4">
          <section class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
            <div class="page-title">
              <h2>Customer Records</h2>
              <p>Maintain customer profiles, contact details, and purchased items while keeping inactive accounts archived for traceability.</p>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12">
              <article class="card hero-card surface-card h-100">
                <div class="card-body p-4 p-lg-5">
                  <h3 class="h4 mb-3">Customer Overview</h3>
                  <p class="mb-4">Use this page to keep buyer information current, track purchased units, and preserve customer history for future follow-ups.</p>

                  <div class="row g-3">
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Active Customers</span>
                        <strong class="metric-value" id="metric-active-customers">0</strong>
                      </div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="metric-tile" id="customerOverview-recent-orders-link" aria-label="Recent Orders" role="presentation" style="cursor: default; pointer-events: none;">
                        <span class="metric-label">Recent Orders</span>
                        <strong class="metric-value" id="customerOverview-metric-recent-orders">0</strong>
                      </div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Pending Follow-Up</span>
                        <strong class="metric-value" id="customerOverview-metric-pending-followup">0</strong>
                      </div>
                    </div>
                    <div class="col-12 col-md-3">
                      <div class="metric-tile">
                        <span class="metric-label">Archived Profiles</span>
                        <strong class="metric-value" id="customerOverview-metric-archived-profiles">0</strong>
                      </div>
                    </div>
                  </div>
                </div>
              </article>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12">
              <article class="card surface-card h-100" id="customerSection">
                <div class="card-body p-4">
                  <div class="card-title-row mb-4">
                    <div>
                      <h3 class="section-heading">Customer List</h3>
                      <p class="section-subtitle">Editable customer profiles with contact information and purchased units.</p>
                    </div>

                    <div class="d-flex flex-wrap gap-2 responsive-stack">
                      <button type="button" class="btn btn-brand rounded-pill px-4" onclick="addCustomer()">Add Customer</button>
                      <button type="button" class="btn btn-soft-warning rounded-pill px-4" onclick="showArchive()">View Archive</button>
                    </div>
                  </div>

                  <div class="mb-4">
                    <input id="customerSearchInput" type="search" class="form-control form-control-sm" placeholder="Search by customer name" oninput="renderCustomerRows()">
                  </div>

                  <div class="table-shell">
                    <table class="table align-middle customer-table">
                      <thead>
                        <tr>
                          <th>ID</th>
                          <th>Name</th>
                          <th>Location</th>
                          <th>Date</th>
                          <th>Contact</th>
                          <th>Email</th>
                          <th>Unit Purchased</th>
                          <th>Quantity</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody id="customerTableBody"></tbody>
                    </table>
                  </div>
                </div>
              </article>
            </div>
          </section>

          <section class="row">
            <div class="col-12">
  <style>
    /* Center modal for Archived Customers */
    #archiveDrawer.archive-drawer,
    .archive-drawer#archiveDrawer {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%) scale(0.96);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.2s ease, transform 0.2s ease;
      max-height: min(82vh, 720px);
      overflow-y: auto;
      width: min(760px, calc(100% - 2rem));
      z-index: 1050;
    }
    #archiveDrawer.archive-drawer.active,
    #archiveDrawer.active {
      transform: translate(-50%, -50%) scale(1);
      opacity: 1;
      pointer-events: auto;
    }
    #archiveOverlay.archive-overlay,
    .archive-overlay#archiveOverlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.68);
      opacity: 0;
      transition: opacity 0.25s ease;
      z-index: 1040;
      pointer-events: none;
    }
    #archiveOverlay.archive-overlay.active,
    #archiveOverlay.active {
      opacity: 1;
      pointer-events: auto;
    }
  </style>

  <div class="archive-overlay" id="archiveOverlay" onclick="closeArchiveDrawer()"></div>
  <div class="archive-drawer" id="archiveDrawer">
                <div class="archive-drawer-header">
                  <div>
                    <h3 class="section-heading">Archived Customers</h3>
                    <p class="section-subtitle">Inactive customer profiles that can be restored or permanently deleted.</p>
                  </div>
                  <button class="archive-drawer-close" type="button" onclick="closeArchiveDrawer()">x</button>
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
              <div style="display:none;">
                <table>
                  <tbody id="archiveTableBody"></tbody>
                </table>
              </div>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <script>
    const customerTableBody = document.getElementById('customerTableBody');
    const customerArchiveTableBody = document.getElementById('archiveTableBody');
    const customerSection = document.getElementById('customerSection');
    const archiveDrawer = document.getElementById('archiveDrawer');
    const archiveOverlay = document.getElementById('archiveOverlay');
    const archiveDrawerList = document.getElementById('archiveDrawerList');
    const archiveSelectAll = document.getElementById('archiveSelectAll');
    let currentCustomers = [];
    let currentArchivedCustomers = [];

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

    function createInput(value, type) {
      return '<input type="' + type + '" class="form-control form-control-sm table-editor" value="' + escapeHtml(value) + '">';
    }

    function createSelect(value) {
      const options = [
        'Snack Vendo / Drink Vendo Machine',
        'E-loading and Bills Payment Vendo Machine',
        'Footwear & HeadGear Sanitizing Vendo Machine',
        'Carwash Vendo Machine'
      ];
      const selectedValue = value || '';
      return '<select class="form-control form-control-sm table-editor">' +
        '<option value="" disabled' + (selectedValue === '' ? ' selected' : '') + '>Select Machine</option>' +
        options.map(function(option) {
          return '<option value="' + escapeHtml(option) + '"' + (option === selectedValue ? ' selected' : '') + '>' + escapeHtml(option) + '</option>';
        }).join('') +
        '</select>';
    }

    function renderEmptyCustomerRow(message) {
      customerTableBody.innerHTML = '<tr><td colspan="9" class="text-center">' + escapeHtml(message) + '</td></tr>';
    }

    function getCustomerSearchTerm() {
      return document.getElementById('customerSearchInput')?.value.trim().toLowerCase() || '';
    }

    function getFilteredCustomers() {
      const searchTerm = getCustomerSearchTerm();
      if (!searchTerm) return currentCustomers;
      return currentCustomers.filter(function(customer) {
        return String(customer.name || '').toLowerCase().includes(searchTerm);
      });
    }

    function assertCustomerId(id, actionName) {
      if (!id || id < 1) {
        alert('Unable to ' + actionName + '. Invalid customer ID.');
        return false;
      }
      return true;
    }

    function renderActiveActions(cell) {
      cell.innerHTML =
        '<div class="action-buttons">' +
          '<button type="button" class="btn btn-soft-brand btn-sm btn-icon" title="Edit" onclick="editRow(this)">' +
            '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z" fill="currentColor"/><path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z" fill="currentColor"/></svg>' +
          '</button>' +
          '<button type="button" class="btn btn-soft-warning btn-sm btn-icon" title="Archive" onclick="archiveRow(this)">' +
            '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20 7H4v13a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7z" fill="currentColor"/><path d="M9 3h6v4H9V3z" fill="currentColor"/></svg>' +
          '</button>' +
        '</div>';
    }

    function renderEditingActions(cell) {
      cell.innerHTML =
        '<div class="action-buttons">' +
          '<button type="button" class="btn btn-soft-danger btn-sm btn-icon" title="Cancel" onclick="cancelEdit(this)">' +
            '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M18.3 5.71L12 12l6.3 6.29-1.41 1.42L10.59 13.41 4.29 19.71 2.88 18.3 9.18 12 2.88 5.71 4.29 4.29 10.59 10.59 16.88 4.29z" fill="currentColor"/></svg>' +
          '</button>' +
          '<button type="button" class="btn btn-brand btn-sm btn-icon" title="Save" onclick="saveRow(this)">' +
            '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 16.17L4.83 12 3.41 13.41 9 19l12-12L19.59 5 9 16.17z" fill="currentColor"/></svg>' +
          '</button>' +
        '</div>';
    }

    function renderArchiveActions(cell) {
      cell.innerHTML =
        '<div class="action-buttons">' +
          '<button type="button" class="btn btn-soft-success btn-sm btn-icon" title="Restore" onclick="unarchiveRow(this)">' +
            '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 5V2L8 6l4 4V7c3.31 0 6 2.69 6 6 0 .46-.06.9-.17 1.33l1.53.37C19.9 14.66 20 13.35 20 12c0-4.42-3.58-8-8-8z" fill="currentColor"/></svg>' +
          '</button>' +
          '<button type="button" class="btn btn-soft-danger btn-sm btn-icon" title="Delete" onclick="deleteArchivedCustomer(this)">' +
            '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6 19a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z" fill="currentColor"/></svg>' +
          '</button>' +
        '</div>';
    }

    async function loadCustomers() {
      try {
        const activeUrl = '/EME/api/customers.php?archived=0';
        const archivedUrl = '/EME/api/customers.php?archived=1';
        
        console.log('Loading customers from:', activeUrl, archivedUrl);

        const [activeResponse, archivedResponse] = await Promise.all([
          fetch(activeUrl, { 
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store'
          }),
          fetch(archivedUrl, { 
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store'
          })
        ]);

        console.log('Active response status:', activeResponse.status);
        console.log('Archived response status:', archivedResponse.status);
        

        if (activeResponse.status === 401 || archivedResponse.status === 401) {
          console.log('Session expired, redirecting to login');
          window.location.href = '../Login/login.php';
          return;
        }

        const activeText = await activeResponse.text();
        const archivedText = await archivedResponse.text();

        console.log('Active response text:', activeText);
        console.log('Archived response text:', archivedText);

        let activeResult, archivedResult;
        
        try {
          activeResult = JSON.parse(activeText);
        } catch (e) {
          console.error('Failed to parse active response:', e);
          activeResult = { success: false, message: 'Invalid response from server' };
        }

        try {
          archivedResult = JSON.parse(archivedText);
        } catch (e) {
          console.error('Failed to parse archived response:', e);
          archivedResult = { success: false, message: 'Invalid response from server' };
        }

        console.log('Active result:', activeResult);
        console.log('Archived result:', archivedResult);

        if (!activeResult.success || !archivedResult.success) {
          const errorMessage = activeResult.message || archivedResult.message || 'Unable to load customer records.';
          console.error('API Error:', errorMessage);
          renderEmptyCustomerRow(errorMessage);
          archiveDrawerList.innerHTML = '<div class="archive-empty-state"><p>' + escapeHtml(errorMessage) + '</p></div>';
          currentCustomers = [];
          currentArchivedCustomers = [];
          updateCustomerOverviewMetrics();
          return;
        }

        currentCustomers = Array.isArray(activeResult.customers) ? activeResult.customers : [];
        currentArchivedCustomers = Array.isArray(archivedResult.customers) ? archivedResult.customers : [];
        
        console.log('Successfully loaded customers:', currentCustomers);
        console.log('Successfully loaded archived customers:', currentArchivedCustomers);
      } catch (error) {
        console.error('Error loading customers:', error);
        renderEmptyCustomerRow('Unable to load customers. Please refresh the page. Error: ' + error.message);
        archiveDrawerList.innerHTML = '<div class="archive-empty-state"><p>Unable to load archived customers.</p></div>';
        currentCustomers = [];
        currentArchivedCustomers = [];
        updateCustomerOverviewMetrics();
        return;
      }

      renderCustomerRows();
      renderHiddenArchiveRows();
      updateCustomerOverviewMetrics();
    }

    function customerRowHtml(customer, index, archived = false) {
      return (
        '<tr data-customer-id="' + escapeHtml(customer.id || '') + '">' +
          '<td>' + (index + 1) + '</td>' +
          '<td class="' + (archived ? 'name-cell' : 'editable name-cell') + '">' + escapeHtml(customer.name || '') + '</td>' +
          '<td class="' + (archived ? 'location-cell' : 'editable location-cell') + '">' + escapeHtml(customer.location || '') + '</td>' +
          '<td class="' + (archived ? 'date-cell' : 'editable date-cell') + '">' + escapeHtml(customer.date || '') + '</td>' +
          '<td class="' + (archived ? 'contact-cell' : 'editable contact-cell') + '">' + escapeHtml(customer.phone || '') + '</td>' +
          '<td class="' + (archived ? 'email-cell' : 'editable email-cell') + '">' + escapeHtml(customer.email || '') + '</td>' +
          '<td class="' + (archived ? 'purchased-cell' : 'editable purchased-cell') + '">' + escapeHtml(customer.purchasedUnit || '') + '</td>' +
          '<td class="' + (archived ? 'quantity-cell' : 'editable quantity-cell') + '">' + escapeHtml(customer.quantity || 0) + '</td>' +
          '<td class="action-cell"></td>' +
        '</tr>'
      );
    }

    function renderCustomerRows() {
      const filteredCustomers = getFilteredCustomers();
      const searchTerm = getCustomerSearchTerm();

      if (!filteredCustomers.length) {
        if (searchTerm) {
          renderEmptyCustomerRow('No customers found matching "' + escapeHtml(searchTerm) + '".');
        } else {
          renderEmptyCustomerRow('No active customers found.');
        }
        return;
      }

      customerTableBody.innerHTML = filteredCustomers.map(function(customer, index) {
        return customerRowHtml(customer, index, false);
      }).join('');
      Array.from(customerTableBody.querySelectorAll('.action-cell')).forEach(renderActiveActions);
    }

    function renderHiddenArchiveRows() {
      customerArchiveTableBody.innerHTML = currentArchivedCustomers.map(function(customer, index) {
        return customerRowHtml(customer, index, true);
      }).join('');
      Array.from(customerArchiveTableBody.querySelectorAll('.action-cell')).forEach(renderArchiveActions);
    }

    async function deleteArchivedCustomer(button) {
      if (!confirm('Are you sure you want to permanently delete this archived customer?')) return;
      
      try {
        await deleteArchiveRow(button.closest('tr'));
        if (archiveSelectAll) {
          archiveSelectAll.checked = false;
        }
        await loadCustomers();
        populateArchiveDrawer();
      } catch (error) {
        console.error('Error deleting archived customer:', error);
      }
    }

    function closeArchiveDrawer() {
      archiveDrawer.classList.remove('active');
      archiveOverlay.classList.remove('active');
      if (archiveSelectAll) {
        archiveSelectAll.checked = false;
      }
    }

    function showArchive() {
      populateArchiveDrawer();
      archiveDrawer.classList.add('active');
      archiveOverlay.classList.add('active');
    }

    function showCustomers() {
      closeArchiveDrawer();
    }

    function populateArchiveDrawer() {
      const rows = currentArchivedCustomers;
      if (rows.length === 0) {
        archiveDrawerList.innerHTML = '<div class="archive-empty-state"><p>No archived customers yet.</p></div>';
        if (archiveSelectAll) {
          archiveSelectAll.checked = false;
          archiveSelectAll.disabled = true;
        }
        return;
      }

      if (archiveSelectAll) {
        archiveSelectAll.checked = false;
        archiveSelectAll.disabled = false;
      }

      archiveDrawerList.innerHTML = `
        <table class="archive-drawer-table">
          <thead>
            <tr>
              <th></th>
              <th>Name</th>
              <th>Location</th>
              <th>Date</th>
              <th>Contact</th>
              <th>Email</th>
              <th>Unit Purchased</th>
              <th>Quantity</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            ${rows.map(function(customer, index) {
              return `
                <tr data-customer-id="${escapeHtml(customer.id)}">
                  <td><input type="checkbox" class="archive-item-checkbox" data-customer-id="${escapeHtml(customer.id)}" onchange="updateArchiveSelectAllState()"></td>
                  <td>${escapeHtml(customer.name || '')}</td>
                  <td>${escapeHtml(customer.location || '')}</td>
                  <td>${escapeHtml(customer.date || '')}</td>
                  <td>${escapeHtml(customer.phone || '')}</td>
                  <td>${escapeHtml(customer.email || '')}</td>
                  <td>${escapeHtml(customer.purchasedUnit || '')}</td>
                  <td>${escapeHtml(customer.quantity || 0)}</td>
                  <td>
                    <div class="action-buttons">
                      <button type="button" class="btn btn-soft-success btn-sm rounded-pill px-3" onclick="restoreArchiveDrawerRow(this)">Restore</button>
                      <button type="button" class="btn btn-soft-danger btn-sm rounded-pill px-3" onclick="deleteArchiveDrawerRow(this)">Delete</button>
                    </div>
                  </td>
                </tr>
              `;
            }).join('')}
          </tbody>
        </table>
      `;
    }

    function updateArchiveSelectAllState() {
      const checkboxes = Array.from(document.querySelectorAll('.archive-item-checkbox'));
      const checked = checkboxes.filter(function(input) { return input.checked; });
      if (archiveSelectAll) {
        archiveSelectAll.checked = checkboxes.length > 0 && checked.length === checkboxes.length;
      }
    }

    function toggleSelectAllArchived(source) {
      Array.from(document.querySelectorAll('.archive-item-checkbox')).forEach(function(input) {
        input.checked = source.checked;
      });
    }

    function getSelectedArchiveIds() {
      return Array.from(document.querySelectorAll('.archive-item-checkbox:checked')).map(function(input) {
        return Number(input.dataset.customerId);
      });
    }

    async function restoreSelectedArchived() {
      const selected = getSelectedArchiveIds();
      if (!selected.length) {
        alert('Please select at least one archived customer to restore.');
        return;
      }

      try {
        const promises = selected.map(id =>
          fetch('/EME/api/customers.php?action=archive', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, archived: 0 })
          }).then(r => r.json())
        );

        const results = await Promise.all(promises);
        console.log('Restore results:', results);

        const allSuccess = results.every(r => r.success);
        if (!allSuccess) {
          alert('Some customers could not be restored.');
          return;
        }

        await loadCustomers();
        closeArchiveDrawer();
        populateArchiveDrawer();
        alert('Selected archived customers have been restored.');
      } catch (error) {
        console.error('Error restoring customers:', error);
        alert('An error occurred while restoring customers.');
      }
    }

    async function deleteSelectedArchived() {
      const selected = getSelectedArchiveIds();
      if (!selected.length) {
        alert('Please select at least one archived customer to delete.');
        return;
      }
      if (!confirm('Are you sure you want to permanently delete the selected archived customers?')) return;

      try {
        const promises = selected.map(id =>
          fetch('/EME/api/customers.php?action=delete', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
          }).then(r => r.json())
        );

        const results = await Promise.all(promises);
        console.log('Delete results:', results);

        const allSuccess = results.every(r => r.success);
        if (!allSuccess) {
          alert('Some customers could not be deleted.');
          return;
        }

        await loadCustomers();
        closeArchiveDrawer();
        populateArchiveDrawer();
        alert('Selected archived customers have been deleted.');
      } catch (error) {
        console.error('Error deleting customers:', error);
        alert('An error occurred while deleting customers.');
      }
    }

    async function restoreArchiveDrawerRow(button) {
      const id = Number(button.closest('tr').dataset.customerId);
      if (!assertCustomerId(id, 'restore this customer')) return;

      try {
        const response = await fetch('/EME/api/customers.php?action=archive', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, archived: 0 })
        });

        const result = await response.json();
        console.log('Restore response:', result);

        if (!result.success) {
          alert(result.message || 'Could not restore customer.');
          return;
        }

        await loadCustomers();
        populateArchiveDrawer();
        alert('Customer restored successfully!');
      } catch (error) {
        console.error('Error restoring customer:', error);
        alert('An error occurred while restoring the customer.');
      }
    }

    async function deleteArchiveDrawerRow(button) {
      if (!confirm('Are you sure you want to permanently delete this archived customer?')) return;
      const id = Number(button.closest('tr').dataset.customerId);
      if (!assertCustomerId(id, 'delete this customer')) return;

      try {
        const response = await fetch('/EME/api/customers.php?action=delete', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id })
        });

        const result = await response.json();
        console.log('Delete response:', result);

        if (!result.success) {
          alert(result.message || 'Could not delete customer.');
          return;
        }

        await loadCustomers();
        populateArchiveDrawer();
        alert('Archived customer deleted successfully.');
      } catch (error) {
        console.error('Error deleting customer:', error);
        alert('An error occurred while deleting the customer.');
      }
    }

    async function restoreArchiveRow(archiveRow) {
      const id = Number(archiveRow.dataset.customerId);
      if (!assertCustomerId(id, 'restore this customer')) return;

      const response = await fetch('/EME/api/customers.php?action=archive', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, archived: 0 })
      });

      const result = await response.json();
      if (!result.success) {
        throw new Error(result.message || 'Failed to restore archived customer.');
      }

      logActivity('RESTORE_CUSTOMER', 'Restored archived customer ID: ' + id);
    }

    async function deleteArchiveRow(archiveRow) {
      const id = Number(archiveRow.dataset.customerId);
      if (!assertCustomerId(id, 'delete this customer')) return;

      const response = await fetch('/EME/api/customers.php?action=delete', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });

      const result = await response.json();
      if (!result.success) {
        throw new Error(result.message || 'Failed to delete archived customer.');
      }
    }

    function getDisplayValues(row) {
      return Array.from(row.querySelectorAll('td.editable')).map(function(cell) {
        return cell.textContent.trim();
      });
    }

    function getEditorValues(row) {
      return Array.from(row.querySelectorAll('td.editable')).map(function(cell) {
        const input = cell.querySelector('input, select');
        return input ? input.value.trim() : cell.textContent.trim();
      });
    }

    function addCustomer() {
      showCustomers();

      if (customerTableBody.querySelector('tr.editing')) {
        alert('Please save or cancel the current edit first.');
        return;
      }

      const nextId = customerTableBody.querySelectorAll('tr').length + 1;
      const row = document.createElement('tr');
      row.id = 'row-' + nextId;
      row.classList.add('editing');
      row.dataset.new = 'true';
      row.dataset.customerId = '0';

      row.innerHTML =
        '<td>' + nextId + '</td>' +
        '<td class="editable name-cell">' + createInput('', 'text') + '</td>' +
        '<td class="editable location-cell">' + createInput('', 'text') + '</td>' +
        '<td class="editable date-cell">' + createInput('', 'date') + '</td>' +
        '<td class="editable contact-cell">' + createInput('', 'text') + '</td>' +
        '<td class="editable email-cell">' + createInput('', 'email') + '</td>' +
        '<td class="editable purchased-cell">' + createSelect('') + '</td>' +
        '<td class="editable quantity-cell">' + createInput('', 'number') + '</td>' +
        '<td class="action-cell"></td>';

      customerTableBody.appendChild(row);
      renderEditingActions(row.querySelector('.action-cell'));
      customerSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
      row.querySelector('input').focus();
    }

    function editRow(button) {
      const row = button.closest('tr');
      const currentEditingRow = customerTableBody.querySelector('tr.editing');

      if (currentEditingRow && currentEditingRow !== row) {
        alert('Please save or cancel the current edit first.');
        return;
      }

      row.dataset.originalValues = JSON.stringify(getDisplayValues(row));
      row.classList.add('editing');

      const values = JSON.parse(row.dataset.originalValues);
      const editableCells = row.querySelectorAll('td.editable');

      editableCells[0].innerHTML = createInput(values[0], 'text');
      editableCells[1].innerHTML = createInput(values[1], 'text');
      editableCells[2].innerHTML = createInput(values[2], 'date');
      editableCells[3].innerHTML = createInput(values[3], 'text');
      editableCells[4].innerHTML = createInput(values[4], 'email');
      editableCells[5].innerHTML = createSelect(values[5]);
      editableCells[6].innerHTML = createInput(values[6], 'number');

      renderEditingActions(row.querySelector('.action-cell'));
    }

    function cancelEdit(button) {
      const row = button.closest('tr');

      if (row.dataset.new === 'true') {
        row.remove();
        return;
      }

      applyValuesToRow(row, JSON.parse(row.dataset.originalValues || '[]'));
    }

    async function saveRow(button) {
      const row = button.closest('tr');
      const values = getEditorValues(row);

      if (!values[0]) {
        alert('Customer name is required.');
        return;
      }

      const isNew = row.dataset.new === 'true';
      const customerName = values[0];
      const customerId = row.querySelector('td:first-child').textContent;
      
      try {
        const payload = {
          id: Number(row.dataset.customerId || 0),
          name: values[0],
          location: values[1],
          date: values[2],
          phone: values[3],
          email: values[4],
          purchasedUnit: values[5],
          quantity: Number(values[6]) || 0
        };

        console.log('Saving customer with payload:', payload);

        const response = await fetch('/EME/api/customers.php?action=save', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });

        if (response.status === 401) {
          window.location.href = '../Login/login.php';
          return;
        }

        const result = await response.json();
        console.log('Save response:', result);

        if (!result.success) {
          alert(result.message || 'Customer could not be saved.');
          return;
        }

        await loadCustomers();
        
        if (isNew) {
          logActivity('ADD_CUSTOMER', `Added new customer: ${customerName} (ID: ${customerId})`);
          alert('Customer added successfully!');
        } else {
          logActivity('EDIT_CUSTOMER', `Updated customer: ${customerName} (ID: ${customerId})`);
          alert('Customer updated successfully!');
        }
      } catch (error) {
        console.error('Error saving customer:', error);
        alert('An error occurred while saving the customer.');
      }
    }

    function applyValuesToRow(row, values) {
      row.querySelectorAll('td.editable').forEach(function(cell, index) {
        cell.textContent = values[index];
      });

      row.classList.remove('editing');
      renderActiveActions(row.querySelector('.action-cell'));
      delete row.dataset.new;
      delete row.dataset.originalValues;
    }

    async function archiveRow(button) {
  const row = button.closest('tr');
  const customerId = Number(row.dataset.customerId || 0);

  try {
    const response = await fetch('/EME/api/customers.php?action=archive', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        id: customerId,
        archived: 1
      })
    });

    const text = await response.text();

    console.log("RAW RESPONSE:");
    console.log(text);

    const result = JSON.parse(text);

    console.log(result);

  } catch (error) {
    console.error(error);
  }
}

    async function unarchiveRow(button) {
      const archiveRow = button.closest('tr');
      const id = Number(archiveRow.dataset.customerId || 0);

      try {
        const response = await fetch('/EME/api/customers.php?action=archive', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id, archived: 0 })
        });

        const result = await response.json();
        console.log('Unarchive response:', result);

        if (!result.success) {
          alert(result.message || 'Could not restore customer.');
          return;
        }

        await loadCustomers();
        logActivity('RESTORE_CUSTOMER', `Restored archived customer ID: ${id}`);
        showCustomers();
        alert('Customer restored successfully!');
      } catch (error) {
        console.error('Error restoring customer:', error);
        alert('An error occurred while restoring the customer.');
      }
    }
  </script>
</body>
</html>


