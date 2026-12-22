<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo     = Database::getConnection();
$filters = $_SESSION['task_filters'] ?? ['archived' => '0'];
$tasks   = Task::getFiltered($pdo, $filters);
$stats   = Task::getSummaryStats($pdo);

$pageTitle  = 'Printable Summary';
$activePage = 'print';
require __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <div class="panel-header">
    <div>
      <h2 class="panel-title">Printable Task Summary Report</h2>
      <p style="font-size: 0.85rem; color: var(--muted);">
        Generated on <?= e(date('F d, Y \a\t H:i')) ?> &bull; Showing <?= count($tasks) ?> task(s) matching current dashboard filters
      </p>
    </div>
    <div class="no-print" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
      <button type="button" class="btn" onclick="window.print()">Print / Save PDF</button>
      <a href="export_csv.php" class="btn btn-success">Download CSV</a>
      <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
    </div>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-value"><?= $stats['total'] ?></div>
      <div class="stat-label">Active Tasks</div>
    </div>
    <div class="stat-card stat-completed">
      <div class="stat-value"><?= $stats['completed'] ?></div>
      <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card stat-overdue">
      <div class="stat-value"><?= $stats['overdue'] ?></div>
      <div class="stat-label">Overdue</div>
    </div>
    <div class="stat-card stat-rate">
      <div class="stat-value"><?= $stats['completion_rate'] ?>%</div>
      <div class="stat-label">Completion Rate</div>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Task</th>
          <th>Categories &amp; Tags</th>
          <th>Dates</th>
          <th>Priority</th>
          <th>Difficulty</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tasks)): ?>
          <tr>
            <td colspan="7" class="empty-state">No tasks match the current filters.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($tasks as $t): ?>
            <tr class="row-priority-<?= $t->idPriority ?>">
              <td><?= $t->idTask ?></td>
              <td>
                <div class="task-title"><?= e($t->titleTask) ?></div>
                <?php if ($t->descriptionTask !== null): ?>
                  <div class="task-desc"><?= e($t->descriptionTask) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <div class="badge-list">
                  <?php foreach ($t->categories as $c): ?>
                    <span class="badge badge-cat"><?= e($c['label']) ?></span>
                  <?php endforeach; ?>
                  <?php foreach ($t->tags as $tg): ?>
                    <span class="badge badge-tag" style="background: <?= e($tg['color']) ?>;"><?= e($tg['label']) ?></span>
                  <?php endforeach; ?>
                </div>
              </td>
              <td>
                <div>Start: <?= e(format_date_human($t->startTask)) ?></div>
                <div>Due: <?= e(format_date_human($t->endTask)) ?></div>
                <?php if ($t->isOverdue()): ?>
                  <span class="badge badge-overdue">Overdue</span>
                <?php endif; ?>
              </td>
              <td class="priority-text-<?= $t->idPriority ?>"><?= e($t->labelPriority) ?></td>
              <td class="difficulty-<?= $t->idDifficulty ?>"><?= e($t->labelDifficulty) ?></td>
              <td><span class="badge status-badge-<?= $t->idStatus ?>"><?= e($t->labelStatus) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
