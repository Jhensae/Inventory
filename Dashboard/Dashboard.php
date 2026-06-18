<?php
session_start();
require_once __DIR__ . '/../Includes/auth.php';
require_once __DIR__ . '/../config/db.php';

requireLogin();

if (!($conn instanceof mysqli) || $conn->connect_error) {
    die('Database connection failed: ' . ($conn->connect_error ?? 'Unknown error'));
}

$conn->set_charset('utf8mb4');

if (!isset($_SESSION['loggedInUser'])) {
    header('Location: ../Login/login.php');
    exit();
}

$activeCustomers = 0;
$result = $conn->query('SELECT COUNT(*) AS total FROM customers');
if ($result) {
    $row = $result->fetch_assoc();
    $activeCustomers = (int)($row['total'] ?? 0);
}

$machineSalesRows = [];
$machinesResult = $conn->query('SELECT Machine_Name, COALESCE(Completed_Units, 0) AS completed_units FROM machines ORDER BY completed_units DESC, Machine_Name ASC');
if ($machinesResult) {
    while ($machineRow = $machinesResult->fetch_assoc()) {
        $machineSalesRows[] = [
            'label' => (string)($machineRow['Machine_Name'] ?? ''),
            'quantity' => (int)($machineRow['completed_units'] ?? 0),
        ];
    }
}

usort($machineSalesRows, function ($a, $b) {
    if ($a['quantity'] === $b['quantity']) {
        return strcmp($a['label'], $b['label']);
    }
    return $b['quantity'] <=> $a['quantity'];
});

$machineSalesQuantities = array_column($machineSalesRows, 'quantity');
$maxSales = max(array_merge($machineSalesQuantities, [1]));
$topMachineLabel = !empty($machineSalesRows) && $machineSalesRows[0]['quantity'] > 0 ? $machineSalesRows[0]['label'] : 'No machines yet';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Palag Dashboard</title>
  <link rel="stylesheet" href="Db_stylesheet.css">
  <link rel="stylesheet" href="../admin-theme.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <style>
    .dashboard-metric-link{display:block;text-decoration:none;height:100%;border-radius:inherit;position:relative;overflow:hidden;}
    .dashboard-metric-link:hover,.dashboard-metric-link:focus-visible,.stat-card-link:hover,.stat-card-link:focus-visible{border:1px solid rgba(215,183,116,0.55);box-shadow:0 0 0 2px rgba(215,183,116,0.18),0 18px 55px rgba(215,183,116,0.08);}
    .dashboard-metric-link:hover .card-body,.dashboard-metric-link:focus-visible .card-body,.stat-card-link:hover .card-body,.stat-card-link:focus-visible .card-body{transform:translateY(-1px);transition:transform 0.2s ease;}
    .dashboard-chart{display:grid;gap:.9rem;margin-top:1rem;}
    .bar-item{display:grid;gap:.45rem;}
    .bar-track{height:10px;border-radius:999px;background:rgba(255,255,255,.08);overflow:hidden;}
    .bar-fill{height:100%;width:var(--bar-width,0%);background:linear-gradient(90deg,#d7b774,#f4d68b);border-radius:inherit;}
  </style>
</head>
<body class="system-body">
  <script>
    function handleLogout() { window.location.href = '/EME/Login/logout.php'; }
    function getRoleLabel(role) { if (!role) return 'Admin'; if (String(role).toLowerCase() === 'owner') return 'Owner'; return 'Admin'; }
  </script>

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
              <a href="./Dashboard.php" class="sidebar-link active"><span class="sidebar-link-title">Dashboard</span><small>System overview and activity summary</small></a>
              <a href="../Inventory/Inventory.php" class="sidebar-link"><span class="sidebar-link-title">Inventory</span><small>Products, quantities, and stock actions</small></a>
              <a href="../Machines/Machine.php" class="sidebar-link"><span class="sidebar-link-title">Machines</span><small>Equipment allocation and service status</small></a>
              <a href="../Customer/Customer.php" class="sidebar-link"><span class="sidebar-link-title">Customers</span><small>Client records and purchase details</small></a>
              <a href="../Logs Records/Logrecords.php" class="sidebar-link"><span class="sidebar-link-title">Activity Records</span><small>Audit trail and admin actions</small></a>
            </nav>
          </div>

          <?php if (!in_array(basename($_SERVER['PHP_SELF']), ['Dashboard.php', 'Machine.php', 'Logrecords.php'], true)): ?>
          <div>
            <div class="sidebar-label mb-2">Logged In As</div>
            <div class="d-flex gap-2 align-items-center">
              <div class="flex-grow-1">
                <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($_SESSION['loggedInUser'], ENT_QUOTES, 'UTF-8'); ?></p>
                <small class="text-secondary"><?php echo htmlspecialchars(strtoupper($_SESSION['role'] ?? 'admin'), ENT_QUOTES, 'UTF-8'); ?></small>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <div class="border-top pt-3">
            <button type="button" class="btn btn-soft-danger btn-sm w-100 mt-3 rounded-pill" onclick="handleLogout()">Log Out</button>
          </div>
        </div>
      </aside>

      <main class="col-12 col-xl-9 col-xxl-10 main-panel">
        <div class="d-flex flex-column gap-4">
          <section class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
            <div class="page-title">
              <h2>Operations Dashboard</h2>
              <p>Get a quick view of inventory health, machine readiness, customer activity, and recent system changes.</p>
            </div>
          </section>

          <section class="row row-cols-1 row-cols-md-3 g-4">
            <div class="col">
              <article class="card surface-card stat-card h-100">
                <a href="../Inventory/Inventory.php#low-stock-items" class="stat-card-link dashboard-metric-link" aria-label="Go to Low Stock Items">
                  <div class="card-body p-4">
                    <p class="stat-label">Inventory Alerts</p>
                    <strong class="stat-value" data-metric="inventory-alerts">0</strong>
                    <div class="delta-pill warning">Low stock items</div>
                  </div>
                </a>
              </article>
            </div>

            <div class="col">
              <article class="card surface-card stat-card h-100">
                <a href="../Machines/Machine.php" class="stat-card-link dashboard-metric-link" aria-label="Go to Machines">
                  <div class="card-body p-4">
                    <p class="stat-label">Machines Ready</p>
                    <strong class="stat-value" data-metric="machines-ready">0</strong>
                    <div class="delta-pill success">Deployment cleared</div>
                  </div>
                </a>
              </article>
            </div>

            <div class="col">
              <article class="card surface-card stat-card h-100">
                <a href="../Customer/Customer.php" class="dashboard-metric-link" aria-label="Go to Customer">
                  <div class="card-body p-4">
                    <p class="stat-label">Total Customers</p>
                    <strong class="stat-value" data-metric="total-customers"><?php echo htmlspecialchars((string)$activeCustomers, ENT_QUOTES, 'UTF-8'); ?></strong>
                    <div class="delta-pill success">Current records</div>
                  </div>
                </a>
              </article>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12">
              <article class="card surface-card h-100">
                <div class="card-body p-4 p-lg-5">
                  <div class="card-title-row">
                    <h3 class="h4 mb-0">Machine Completed Units</h3>
                    <a href="../Machines/Machine.php" class="page-chip text-decoration-none">View Machines</a>
                  </div>
                  <p class="mb-4 text-secondary">
                    Completed units by machine. Top machine:
                    <strong><?php echo htmlspecialchars($topMachineLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                  </p>
                  <div class="dashboard-chart">
                    <?php foreach ($machineSalesRows as $machineRow):
                        $label = $machineRow['label'];
                        $qty = $machineRow['quantity'];
                        $pct = $maxSales > 0 ? round(($qty / $maxSales) * 100) : 0;
                    ?>
                    <div class="bar-item">
                      <span class="bar-label"><?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                      <div class="bar-track"><div class="bar-fill" style="--bar-width: <?php echo $pct; ?>%;"></div></div>
                      <span class="bar-value"><?php echo number_format($qty); ?> unit<?php echo $qty !== 1 ? 's' : ''; ?></span>
                    </div>
                    <?php endforeach; ?>
                  </div>
                </div>
              </article>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12 col-lg-6">
              <article class="card surface-card h-100">
                <div class="card-body p-4">
                  <h4 class="section-heading mb-3">Inventory Value Over Time</h4>
                  <div style="position: relative; height: 280px;">
                    <canvas id="inventoryValueChart"></canvas>
                  </div>
                </div>
              </article>
            </div>
            <div class="col-12 col-lg-6">
              <article class="card surface-card h-100">
                <div class="card-body p-4">
                  <h4 class="section-heading mb-3">Stock by Category</h4>
                  <div style="position: relative; height: 280px;">
                    <canvas id="categoryChart"></canvas>
                  </div>
                </div>
              </article>
            </div>
          </section>

          <section class="row g-4">
            <div class="col-12">
              <article class="card surface-card h-100">
                <div class="card-body p-4">
                  <h4 class="section-heading mb-3">Stock Status Summary</h4>
                  <div style="position: relative; height: 280px;">
                    <canvas id="statusChart"></canvas>
                  </div>
                </div>
              </article>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <script>
    const colors = { primary: '#4fd5f0', success: '#57c49d', warning: '#f4b84e', danger: '#e9726d', info: '#2f5f9d' };

    function formatPesoShort(value) {
      const amount = Number(value) || 0;
      if (Math.abs(amount) >= 1000000) return '₱' + (amount / 1000000).toFixed(1).replace(/\.0$/, '') + 'M';
      if (Math.abs(amount) >= 1000) return '₱' + (amount / 1000).toFixed(1).replace(/\.0$/, '') + 'K';
      return '₱' + amount.toLocaleString('en-PH');
    }

    function formatPesoFull(value) {
      return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', maximumFractionDigits: 2 }).format(Number(value) || 0);
    }

    const inventoryValueCtx = document.getElementById('inventoryValueChart')?.getContext('2d');
    const categoryCtx = document.getElementById('categoryChart')?.getContext('2d');
    const statusCtx = document.getElementById('statusChart')?.getContext('2d');

    let inventoryValueChart;
    let categoryChart;
    let statusChart;

    if (inventoryValueCtx) {
      inventoryValueChart = new Chart(inventoryValueCtx, {
        type: 'line',
        data: { labels: [], datasets: [{ label: 'Inventory Value', data: [], borderColor: colors.primary, backgroundColor: 'rgba(79, 213, 240, 0.1)', borderWidth: 3, fill: true, tension: 0.4, pointRadius: 5, pointBackgroundColor: colors.primary }] },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: (context) => 'Inventory Value: ' + formatPesoFull(context.parsed.y) } } },
          scales: {
            y: { ticks: { color: '#b9c2d9', callback: formatPesoShort }, grid: { color: 'rgba(79, 213, 240, 0.1)' } },
            x: { ticks: { color: '#b9c2d9' }, grid: { display: false } }
          }
        }
      });
    }

    if (categoryCtx) {
      categoryChart = new Chart(categoryCtx, {
        type: 'doughnut',
        data: { labels: [], datasets: [{ data: [], backgroundColor: [colors.primary, colors.success, colors.warning, colors.danger, colors.info] }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: '#b9c2d9' } } } }
      });
    }

    if (statusCtx) {
      statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: { labels: [], datasets: [{ data: [], backgroundColor: [colors.success, colors.warning, colors.danger, colors.info] }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: '#b9c2d9' } } } }
      });
    }

    async function loadInventoryCharts() {
      try {
        const res = await fetch('../api/inventory_dashboard.php');
        const payload = await res.json();
        if (!res.ok || !payload.success) throw new Error(payload.message || 'Failed to load inventory dashboard data');

        if (inventoryValueChart) {
          const time = payload.inventoryValueOverTime || { labels: [], values: [] };
          inventoryValueChart.data.labels = time.labels;
          inventoryValueChart.data.datasets[0].data = time.values;
          inventoryValueChart.update();
        }

        if (categoryChart) {
          const cat = payload.charts?.category || { labels: [], values: [] };
          categoryChart.data.labels = cat.labels;
          categoryChart.data.datasets[0].data = cat.values;
          categoryChart.update();
        }

        if (statusChart) {
          const st = payload.charts?.status || { labels: [], values: [] };
          statusChart.data.labels = st.labels;
          statusChart.data.datasets[0].data = st.values;
          statusChart.update();
        }

        const lowStockCount = payload.inventoryMetrics?.lowStockCount ?? 0;
        const lowEl = document.querySelector('[data-metric="inventory-alerts"]');
        if (lowEl) lowEl.textContent = lowStockCount;
      } catch (e) {
        console.error('Inventory dashboard charts failed:', e);
      }
    }

    async function loadMachinesReadyMetric() {
      try {
        const res = await fetch('../api/machines.php?cache=' + Date.now(), { cache: 'no-store' });
        const payload = await res.json();
        if (!res.ok || !payload.success) throw new Error(payload.message || 'Failed to load machines data');

        const machines = Array.isArray(payload.machines) ? payload.machines : [];
        const machinesReady = machines.reduce((total, machine) => total + Number(machine.completedUnits || 0), 0);

        const readyEl = document.querySelector('[data-metric="machines-ready"]');
        if (readyEl) readyEl.textContent = machinesReady.toLocaleString();
      } catch (e) {
        console.error('Machines Ready metric failed:', e);
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      loadInventoryCharts();
      loadMachinesReadyMetric();
    });
  </script>
</body>
</html>