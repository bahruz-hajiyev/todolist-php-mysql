<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo = Database::getConnection();

$defaultFilters = [
    'search'         => '',
    'status'         => '0',
    'priority'       => '0',
    'difficulty'     => '0',
    'category'       => '0',
    'tag'            => '0',
    'date_from'      => '',
    'date_to'        => '',
    'due_state'      => '',
    'archived'       => '0',
    'hide_completed' => '0',
    'sort_by'        => 'priority',
    'sort_dir'       => 'ASC',
];

if (isset($_GET['apply'])) {
    $filters = [
        'search'         => trim((string)($_GET['search'] ?? '')),
        'status'         => (string)((int)($_GET['status'] ?? 0)),
        'priority'       => (string)((int)($_GET['priority'] ?? 0)),
        'difficulty'     => (string)((int)($_GET['difficulty'] ?? 0)),
        'category'       => (string)((int)($_GET['category'] ?? 0)),
        'tag'            => (string)((int)($_GET['tag'] ?? 0)),
        'date_from'      => trim((string)($_GET['date_from'] ?? '')),
        'date_to'        => trim((string)($_GET['date_to'] ?? '')),
        'due_state'      => in_array($_GET['due_state'] ?? '', ['', 'overdue', 'upcoming'], true) ? (string)$_GET['due_state'] : '',
        'archived'       => in_array($_GET['archived'] ?? '0', ['0', '1', 'all'], true) ? (string)$_GET['archived'] : '0',
        'hide_completed' => isset($_GET['hide_completed']) ? '1' : '0',
        'sort_by'        => (string)($_GET['sort_by'] ?? 'priority'),
        'sort_dir'       => strtoupper((string)($_GET['sort_dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC',
    ];
    $_SESSION['task_filters'] = $filters;
} elseif (isset($_GET['due_state']) || isset($_GET['archived'])) {
    $filters = $defaultFilters;
    if (isset($_GET['due_state']) && in_array($_GET['due_state'], ['overdue', 'upcoming'], true)) {
        $filters['due_state'] = (string)$_GET['due_state'];
    }
    if (isset($_GET['archived']) && in_array($_GET['archived'], ['0', '1', 'all'], true)) {
        $filters['archived'] = (string)$_GET['archived'];
    }
    $_SESSION['task_filters'] = $filters;
} else {
    $filters = array_merge($defaultFilters, $_SESSION['task_filters'] ?? []);
    $_SESSION['task_filters'] = $filters;
}

$stats        = Task::getSummaryStats($pdo);
$tasks        = Task::getFiltered($pdo, $filters);
$statuses     = Status::getAll($pdo);
$priorities   = Priority::getAll($pdo);
$difficulties = Difficulty::getAll($pdo);
$categories   = Category::getAll($pdo);
$tags         = Tag::getAll($pdo);

$pageTitle  = 'Task Summary Dashboard';
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<?php if ($stats['overdue'] > 0): ?>
  <div class="alert alert-warning" role="alert">
    <span><strong>Due Date Alert:</strong> You have <strong><?= $stats['overdue'] ?></strong> overdue task(s) requiring attention.</span>
    <a href="index.php?due_state=overdue" class="btn btn-warning btn-sm">View Overdue</a>
  </div>
<?php endif; ?>

<?php if ($stats['upcoming'] > 0): ?>
  <div class="alert alert-info" role="status">
    <span><strong>Upcoming Deadlines:</strong> <strong><?= $stats['upcoming'] ?></strong> active task(s) are due within the next 7 days.</span>
    <a href="index.php?due_state=upcoming" class="btn btn-outline btn-sm">View Upcoming</a>
  </div>
<?php endif; ?>

<section aria-label="Key Productivity Metrics">
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-value"><?= $stats['total'] ?></div>
      <div class="stat-label">Active Tasks</div>
    </div>
    <div class="stat-card stat-pending">
      <div class="stat-value"><?= $stats['pending'] ?></div>
      <div class="stat-label">Pending</div>
    </div>
    <div class="stat-card stat-progress">
      <div class="stat-value"><?= $stats['in_progress'] ?></div>
      <div class="stat-label">In Progress</div>
    </div>
    <div class="stat-card stat-completed">
      <div class="stat-value"><?= $stats['completed'] ?></div>
      <div class="stat-label">Completed</div>
    </div>
    <div class="stat-card stat-overdue">
      <div class="stat-value"><?= $stats['overdue'] ?></div>
      <div class="stat-label">Overdue</div>
    </div>
    <div class="stat-card stat-upcoming">
      <div class="stat-value"><?= $stats['upcoming'] ?></div>
      <div class="stat-label">Due in 7 Days</div>
    </div>
    <div class="stat-card stat-rate">
      <div class="stat-value"><?= $stats['completion_rate'] ?>%</div>
      <div class="stat-label">Completion Rate</div>
      <div class="progress-bar-wrap" aria-hidden="true">
        <div class="progress-bar-fill" style="width: <?= min(100, max(0, (float)$stats['completion_rate'])) ?>%;"></div>
      </div>
    </div>
  </div>
</section>

<section class="panel" aria-label="Search and Filter Tasks">
  <div class="panel-header">
    <h2 class="panel-title">Search, Filter &amp; Sort (PHP + SQL)</h2>
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
      <a href="export_csv.php" class="btn btn-success btn-sm">Export CSV</a>
      <a href="print_summary.php" class="btn btn-outline btn-sm">Printable View</a>
      <a href="index.php?archived=1" class="btn btn-secondary btn-sm">Archive (<?= $stats['archived'] ?>)</a>
    </div>
  </div>

  <form method="get" action="index.php" class="filter-form">
    <input type="hidden" name="apply" value="1">

    <div class="field-group">
      <label for="f-search">Search Keyword</label>
      <input type="text" id="f-search" name="search" value="<?= e($filters['search']) ?>" placeholder="Title or description...">
    </div>

    <div class="field-group">
      <label for="f-status">Status</label>
      <select id="f-status" name="status">
        <option value="0">All Statuses</option>
        <?php foreach ($statuses as $s): ?>
          <option value="<?= $s->getId() ?>" <?= (int)$filters['status'] === $s->getId() ? 'selected' : '' ?>>
            <?= e($s->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field-group">
      <label for="f-priority">Priority</label>
      <select id="f-priority" name="priority">
        <option value="0">All Priorities</option>
        <?php foreach ($priorities as $p): ?>
          <option value="<?= $p->getId() ?>" <?= (int)$filters['priority'] === $p->getId() ? 'selected' : '' ?>>
            <?= e($p->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field-group">
      <label for="f-category">Category</label>
      <select id="f-category" name="category">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= $c->getId() ?>" <?= (int)$filters['category'] === $c->getId() ? 'selected' : '' ?>>
            <?= e($c->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field-group">
      <label for="f-tag">Tag</label>
      <select id="f-tag" name="tag">
        <option value="0">All Tags</option>
        <?php foreach ($tags as $tg): ?>
          <option value="<?= $tg->getId() ?>" <?= (int)$filters['tag'] === $tg->getId() ? 'selected' : '' ?>>
            <?= e($tg->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field-group">
      <label for="f-difficulty">Difficulty</label>
      <select id="f-difficulty" name="difficulty">
        <option value="0">All Difficulties</option>
        <?php foreach ($difficulties as $d): ?>
          <option value="<?= $d->getId() ?>" <?= (int)$filters['difficulty'] === $d->getId() ? 'selected' : '' ?>>
            <?= e($d->getLabel()) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field-group">
      <label for="f-date-from">Start From</label>
      <input type="date" id="f-date-from" name="date_from" value="<?= e($filters['date_from']) ?>">
    </div>

    <div class="field-group">
      <label for="f-date-to">Start To</label>
      <input type="date" id="f-date-to" name="date_to" value="<?= e($filters['date_to']) ?>">
    </div>

    <div class="field-group">
      <label for="f-due-state">Deadline State</label>
      <select id="f-due-state" name="due_state">
        <option value="" <?= $filters['due_state'] === '' ? 'selected' : '' ?>>Any Deadline</option>
        <option value="overdue" <?= $filters['due_state'] === 'overdue' ? 'selected' : '' ?>>Overdue Only</option>
        <option value="upcoming" <?= $filters['due_state'] === 'upcoming' ? 'selected' : '' ?>>Upcoming (7 Days)</option>
      </select>
    </div>

    <div class="field-group">
      <label for="f-archived">Archive Scope</label>
      <select id="f-archived" name="archived">
        <option value="0" <?= $filters['archived'] === '0' ? 'selected' : '' ?>>Active Tasks</option>
        <option value="1" <?= $filters['archived'] === '1' ? 'selected' : '' ?>>Archived Tasks</option>
        <option value="all" <?= $filters['archived'] === 'all' ? 'selected' : '' ?>>Active + Archived</option>
      </select>
    </div>

    <div class="field-group">
      <label for="f-sort-by">Sort By</label>
      <select id="f-sort-by" name="sort_by">
        <option value="priority" <?= $filters['sort_by'] === 'priority' ? 'selected' : '' ?>>Priority</option>
        <option value="due" <?= $filters['sort_by'] === 'due' ? 'selected' : '' ?>>Due Date</option>
        <option value="start" <?= $filters['sort_by'] === 'start' ? 'selected' : '' ?>>Start Date</option>
        <option value="title" <?= $filters['sort_by'] === 'title' ? 'selected' : '' ?>>Title (A-Z)</option>
        <option value="status" <?= $filters['sort_by'] === 'status' ? 'selected' : '' ?>>Status</option>
        <option value="updated" <?= $filters['sort_by'] === 'updated' ? 'selected' : '' ?>>Last Modified</option>
        <option value="created" <?= $filters['sort_by'] === 'created' ? 'selected' : '' ?>>Creation Date</option>
      </select>
    </div>

    <div class="field-group">
      <label for="f-sort-dir">Direction</label>
      <select id="f-sort-dir" name="sort_dir">
        <option value="ASC" <?= $filters['sort_dir'] === 'ASC' ? 'selected' : '' ?>>Ascending</option>
        <option value="DESC" <?= $filters['sort_dir'] === 'DESC' ? 'selected' : '' ?>>Descending</option>
      </select>
    </div>

    <div class="filter-actions">
      <label class="checkbox-inline" for="f-hide-completed">
        <input type="checkbox" id="f-hide-completed" name="hide_completed" value="1" <?= $filters['hide_completed'] === '1' ? 'checked' : '' ?>>
        Hide Completed Tasks
      </label>
      <button type="submit" class="btn">Apply Filters</button>
      <button type="submit" form="clear-filters-form" class="btn btn-secondary">Clear Filters</button>
    </div>
  </form>

  <form id="clear-filters-form" method="post" action="actions/task_actions.php" style="display:none;">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="clear_filters">
  </form>
</section>

<section class="panel" aria-label="Task List">
  <div class="panel-header">
    <h2 class="panel-title">
      <?= $filters['archived'] === '1' ? 'Archived Tasks' : 'Task Summary List' ?>
      (<?= count($tasks) ?> shown)
    </h2>
    <a href="task_form.php" class="btn btn-success">+ Add New Task</a>
  </div>

  <?php if (empty($tasks)): ?>
    <div class="empty-state">
      <h3>No matching tasks found</h3>
      <p style="margin: 0.5rem 0 1rem;">Try adjusting your filters or create a new task.</p>
      <a href="task_form.php" class="btn">Create New Task</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Task &amp; Details</th>
            <th>Categories &amp; Tags</th>
            <th>Timeline</th>
            <th>Priority &amp; Difficulty</th>
            <th>Status</th>
            <th>Direct Status Update</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tasks as $t): ?>
            <tr class="row-priority-<?= $t->idPriority ?>">
              <td><strong><?= $t->idTask ?></strong></td>
              <td>
                <div class="task-title">
                  <?= e($t->titleTask) ?>
                  <?php if ($t->isArchivedTask): ?>
                    <span class="badge badge-archived">Archived</span>
                  <?php elseif ($t->isOverdue()): ?>
                    <span class="badge badge-overdue">Overdue</span>
                  <?php elseif ($t->isUpcoming()): ?>
                    <span class="badge badge-upcoming">Upcoming</span>
                  <?php endif; ?>
                </div>
                <?php if ($t->descriptionTask !== null): ?>
                  <div class="task-desc"><?= e($t->descriptionTask) ?></div>
                <?php endif; ?>
                <div class="task-meta">
                  Created: <?= e(date('M d, Y H:i', strtotime($t->createdAtTask))) ?> &bull;
                  Updated: <?= e(date('M d, Y H:i', strtotime($t->updatedAtTask))) ?>
                </div>
              </td>
              <td>
                <div class="badge-list">
                  <?php foreach ($t->categories as $c): ?>
                    <span class="badge badge-cat"><?= e($c['label']) ?></span>
                  <?php endforeach; ?>
                </div>
                <?php if (!empty($t->tags)): ?>
                  <div class="badge-list">
                    <?php foreach ($t->tags as $tg): ?>
                      <span class="badge badge-tag" style="background-color: <?= e($tg['color']) ?>;">#<?= e($tg['label']) ?></span>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td style="white-space: nowrap;">
                <div><strong>Start:</strong> <?= e(format_date_human($t->startTask)) ?></div>
                <div><strong>Due:</strong> <?= e(format_date_human($t->endTask)) ?></div>
              </td>
              <td style="white-space: nowrap;">
                <div class="priority-text-<?= $t->idPriority ?>"><?= e($t->labelPriority) ?></div>
                <div class="difficulty-<?= $t->idDifficulty ?>" style="font-size: 0.82rem;"><?= e($t->labelDifficulty) ?></div>
              </td>
              <td>
                <span class="badge status-badge-<?= $t->idStatus ?>"><?= e($t->labelStatus) ?></span>
              </td>
              <td>
                <div class="status-form-group">
                  <?php foreach ($statuses as $s): ?>
                    <form method="post" action="actions/task_actions.php" style="display: inline;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="status">
                      <input type="hidden" name="idTask" value="<?= $t->idTask ?>">
                      <input type="hidden" name="idStatus" value="<?= $s->getId() ?>">
                      <button type="submit"
                              class="status-quick-btn <?= $t->idStatus === $s->getId() ? 'is-current' : '' ?>"
                              <?= $t->idStatus === $s->getId() ? 'disabled' : '' ?>>
                        <?= e($s->getLabel()) ?>
                      </button>
                    </form>
                  <?php endforeach; ?>
                </div>
              </td>
              <td>
                <div class="action-stack">
                  <a href="task_form.php?id=<?= $t->idTask ?>" class="btn btn-warning btn-sm">Edit</a>

                  <form method="post" action="actions/task_actions.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="<?= $t->isArchivedTask ? 'unarchive' : 'archive' ?>">
                    <input type="hidden" name="idTask" value="<?= $t->idTask ?>">
                    <button type="submit" class="btn btn-secondary btn-sm">
                      <?= $t->isArchivedTask ? 'Restore' : 'Archive' ?>
                    </button>
                  </form>

                  <form method="post" action="actions/task_actions.php" style="display: inline;"
                        onsubmit="return confirm('Permanently delete this task?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="idTask" value="<?= $t->idTask ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
