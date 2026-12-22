<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = Database::getConnection();

$anFilters = [
    'date_from' => trim((string)($_GET['date_from'] ?? '')),
    'date_to'   => trim((string)($_GET['date_to'] ?? '')),
    'category'  => (string)((int)($_GET['category'] ?? 0)),
    'status'    => (string)((int)($_GET['status'] ?? 0)),
    'priority'  => (string)((int)($_GET['priority'] ?? 0)),
];

$statuses   = Status::getAll($pdo);
$priorities = Priority::getAll($pdo);
$categories = Category::getAll($pdo);

$summary        = Task::getSummaryStats($pdo, $anFilters);
$statusCounts   = Status::getTaskCounts($pdo, $anFilters);
$priorityCounts = Priority::getTaskCounts($pdo, $anFilters);
$categoryCounts = Category::getTaskCounts($pdo, $anFilters);
$tagCounts      = Tag::getTaskCounts($pdo, $anFilters);
$monthlyData    = Task::getMonthlyProductivity($pdo, $anFilters);

$jsonFlags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

$chartPayload = [
    'status' => [
        'labels' => array_map(fn($r) => $r['labelStatus'], $statusCounts),
        'values' => array_map(fn($r) => (int)$r['total'], $statusCounts),
    ],
    'priority' => [
        'labels' => array_map(fn($r) => $r['labelPriority'], $priorityCounts),
        'values' => array_map(fn($r) => (int)$r['total'], $priorityCounts),
    ],
    'category' => [
        'labels' => array_map(fn($r) => $r['labelCategory'], $categoryCounts),
        'values' => array_map(fn($r) => (int)$r['total'], $categoryCounts),
    ],
    'monthly' => [
        'labels'    => array_map(fn($r) => $r['month_key'], $monthlyData),
        'created'   => array_map(fn($r) => (int)$r['created_count'], $monthlyData),
        'completed' => array_map(fn($r) => (int)$r['completed_count'], $monthlyData),
    ],
];

$pageTitle  = 'Analytics & Charts';
$activePage = 'analytics';
require __DIR__ . '/includes/header.php';
?>

<section class="panel" aria-label="Analytics Filters">
  <div class="panel-header">
    <div>
      <h2 class="panel-title">Interactive Reporting &amp; SQL Analytics</h2>
      <p style="font-size: 0.85rem; color: var(--muted);">
        All aggregations are calculated in MySQL via PDO prepared statements and rendered with Chart.js.
      </p>
    </div>
    <a href="analytics.php" class="btn btn-secondary btn-sm">Reset Report Filters</a>
  </div>

  <form method="get" action="analytics.php" class="filter-form">
    <div class="field-group">
      <label for="an-from">Start Date From</label>
      <input type="date" id="an-from" name="date_from" value="<?= e($anFilters['date_from']) ?>">
    </div>
    <div class="field-group">
      <label for="an-to">Start Date To</label>
      <input type="date" id="an-to" name="date_to" value="<?= e($anFilters['date_to']) ?>">
    </div>
    <div class="field-group">
      <label for="an-cat">Category</label>
      <select id="an-cat" name="category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c->getId() ?>" <?= (int)$anFilters['category'] === $c->getId() ? 'selected' : '' ?>>
            <?= e($c->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field-group">
      <label for="an-status">Status</label>
      <select id="an-status" name="status">
        <option value="0">All Statuses</option>
        <?php foreach ($statuses as $s): ?>
          <option value="<?= $s->getId() ?>" <?= (int)$anFilters['status'] === $s->getId() ? 'selected' : '' ?>>
            <?= e($s->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field-group">
      <label for="an-prio">Priority</label>
      <select id="an-prio" name="priority">
        <option value="0">All Priorities</option>
        <?php foreach ($priorities as $p): ?>
          <option value="<?= $p->getId() ?>" <?= (int)$anFilters['priority'] === $p->getId() ? 'selected' : '' ?>>
            <?= e($p->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="filter-actions">
      <button type="submit" class="btn">Generate Filtered Report</button>
    </div>
  </form>
</section>

<section aria-label="Filtered Summary Indicators">
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-value"><?= $summary['total'] ?></div>
      <div class="stat-label">Matching Active Tasks</div>
    </div>
    <div class="stat-card stat-completed">
      <div class="stat-value"><?= $summary['completed'] ?></div>
      <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card stat-overdue">
      <div class="stat-value"><?= $summary['overdue'] ?></div>
      <div class="stat-label">Overdue</div>
    </div>
    <div class="stat-card stat-upcoming">
      <div class="stat-value"><?= $summary['high_priority'] ?></div>
      <div class="stat-label">High Priority (Top 2)</div>
    </div>
    <div class="stat-card stat-rate">
      <div class="stat-value"><?= $summary['completion_rate'] ?>%</div>
      <div class="stat-label">Completion Rate</div>
      <div class="progress-bar-wrap" aria-hidden="true">
        <div class="progress-bar-fill" style="width: <?= min(100, max(0, (float)$summary['completion_rate'])) ?>%;"></div>
      </div>
    </div>
  </div>
</section>

<section class="charts-grid" aria-label="Statistical Charts">
  <div class="chart-card">
    <h3>Tasks by Status</h3>
    <div class="chart-box"><canvas id="statusChart"></canvas></div>
  </div>
  <div class="chart-card">
    <h3>Tasks by Priority</h3>
    <div class="chart-box"><canvas id="priorityChart"></canvas></div>
  </div>
  <div class="chart-card">
    <h3>Tasks by Category (Many-to-Many)</h3>
    <div class="chart-box"><canvas id="categoryChart"></canvas></div>
  </div>
  <div class="chart-card">
    <h3>Monthly Productivity (Created vs. Completed)</h3>
    <div class="chart-box"><canvas id="monthlyChart"></canvas></div>
  </div>
</section>

<section class="panel" aria-label="Tag Usage Breakdown">
  <h2 class="panel-title" style="margin-bottom: 0.9rem;">Tag Distribution (Many-to-Many SQL Aggregation)</h2>
  <div class="badge-list" style="gap: 0.6rem;">
    <?php foreach ($tagCounts as $row): ?>
      <span class="badge badge-tag" style="background-color: <?= e($row['colorTag']) ?>; font-size: 0.88rem; padding: 0.4rem 0.85rem;">
        #<?= e($row['labelTag']) ?> &mdash; <?= (int)$row['total'] ?> task(s)
      </span>
    <?php endforeach; ?>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
  const reportData = <?= json_encode($chartPayload, $jsonFlags) ?>;

  new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
      labels: reportData.status.labels,
      datasets: [{
        data: reportData.status.values,
        backgroundColor: ['#f59e0b', '#2563eb', '#16a34a', '#94a3b8'],
        borderWidth: 2
      }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
  });

  new Chart(document.getElementById('priorityChart'), {
    type: 'bar',
    data: {
      labels: reportData.priority.labels,
      datasets: [{
        label: 'Tasks',
        data: reportData.priority.values,
        backgroundColor: ['#dc2626', '#ea580c', '#eab308', '#3b82f6', '#16a34a'],
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });

  new Chart(document.getElementById('categoryChart'), {
    type: 'bar',
    data: {
      labels: reportData.category.labels,
      datasets: [{
        label: 'Assigned Tasks',
        data: reportData.category.values,
        backgroundColor: '#4a6fa5',
        borderRadius: 6
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });

  new Chart(document.getElementById('monthlyChart'), {
    type: 'bar',
    data: {
      labels: reportData.monthly.labels,
      datasets: [
        { label: 'Created', data: reportData.monthly.created, backgroundColor: '#6b8cbc', borderRadius: 5 },
        { label: 'Completed', data: reportData.monthly.completed, backgroundColor: '#16a34a', borderRadius: 5 }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
