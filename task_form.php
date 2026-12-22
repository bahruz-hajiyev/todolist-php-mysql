<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo          = Database::getConnection();
$priorities   = Priority::getAll($pdo);
$statuses     = Status::getAll($pdo);
$difficulties = Difficulty::getAll($pdo);
$categories   = Category::getAll($pdo);
$tags         = Tag::getAll($pdo);

$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$task   = $editId > 0 ? Task::findById($pdo, $editId) : null;

if ($editId > 0 && $task === null) {
    set_flash('error', 'Requested task was not found.');
    redirect_to('index.php');
}

$errors = $_SESSION['form_errors'] ?? [];
$old    = $_SESSION['old_input'] ?? null;
unset($_SESSION['form_errors'], $_SESSION['old_input']);

$isEdit = $task !== null;

$valTitle       = $old['title'] ?? ($isEdit ? $task->titleTask : '');
$valDescription = $old['description'] ?? ($isEdit ? ($task->descriptionTask ?? '') : '');
$valStart       = $old['start'] ?? ($isEdit ? $task->startTask : date('Y-m-d'));
$valEnd         = $old['end'] ?? ($isEdit ? ($task->endTask ?? '') : '');
$valPriority    = isset($old['priority']) ? (int)$old['priority'] : ($isEdit ? $task->idPriority : 2);
$valStatus      = isset($old['status']) ? (int)$old['status'] : ($isEdit ? $task->idStatus : 1);
$valDifficulty  = isset($old['difficulty']) ? (int)$old['difficulty'] : ($isEdit ? $task->idDifficulty : 2);

if (isset($old['categories']) && is_array($old['categories'])) {
    $selectedCats = array_map('intval', $old['categories']);
} elseif ($isEdit) {
    $selectedCats = array_map(fn($c) => (int)$c['id'], $task->categories);
} else {
    $selectedCats = [1];
}

if (isset($old['tags']) && is_array($old['tags'])) {
    $selectedTags = array_map('intval', $old['tags']);
} elseif ($isEdit) {
    $selectedTags = array_map(fn($t) => (int)$t['id'], $task->tags);
} else {
    $selectedTags = [];
}

$pageTitle  = $isEdit ? 'Edit Task #' . $task->idTask : 'Create New Task';
$activePage = 'form';
require __DIR__ . '/includes/header.php';
?>

<section class="panel">
  <div class="panel-header">
    <h2 class="panel-title"><?= $isEdit ? 'Edit Task #' . (int)$task->idTask : 'Create a New Task' ?></h2>
    <a href="index.php" class="btn btn-secondary">&larr; Back to Dashboard</a>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-error" role="alert">
      <div>
        <strong>Please fix the following validation errors:</strong>
        <ul style="margin: 0.4rem 0 0 1.25rem;">
          <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  <?php endif; ?>

  <form method="post" action="actions/task_actions.php" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
    <?php if ($isEdit): ?>
      <input type="hidden" name="idTask" value="<?= (int)$task->idTask ?>">
    <?php endif; ?>

    <div class="field-group" style="margin-bottom: 1rem;">
      <label for="task-title" class="required">Task Title</label>
      <input type="text" id="task-title" name="title" maxlength="100" required
             value="<?= e((string)$valTitle) ?>" placeholder="e.g. Complete PHP PDO Module">
    </div>

    <div class="field-group" style="margin-bottom: 1rem;">
      <label for="task-description">Description (Optional)</label>
      <textarea id="task-description" name="description"
                placeholder="Add notes, sub-steps, or references..."><?= e((string)$valDescription) ?></textarea>
    </div>

    <div class="form-grid-2" style="margin-bottom: 1rem;">
      <div class="field-group">
        <label for="task-start" class="required">Start Date</label>
        <input type="date" id="task-start" name="start" required value="<?= e((string)$valStart) ?>">
      </div>
      <div class="field-group">
        <label for="task-end">Due Date (Optional)</label>
        <input type="date" id="task-end" name="end" value="<?= e((string)$valEnd) ?>">
      </div>
    </div>

    <div class="form-grid-3" style="margin-bottom: 1rem;">
      <div class="field-group">
        <label for="task-priority" class="required">Priority</label>
        <select id="task-priority" name="priority" required>
          <?php foreach ($priorities as $p): ?>
            <option value="<?= $p->getId() ?>" <?= $valPriority === $p->getId() ? 'selected' : '' ?>>
              <?= e($p->getLabel()) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field-group">
        <label for="task-status" class="required">Status</label>
        <select id="task-status" name="status" required>
          <?php foreach ($statuses as $s): ?>
            <option value="<?= $s->getId() ?>" <?= $valStatus === $s->getId() ? 'selected' : '' ?>>
              <?= e($s->getLabel()) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field-group">
        <label for="task-difficulty" class="required">Difficulty</label>
        <select id="task-difficulty" name="difficulty" required>
          <?php foreach ($difficulties as $d): ?>
            <option value="<?= $d->getId() ?>" <?= $valDifficulty === $d->getId() ? 'selected' : '' ?>>
              <?= e($d->getLabel()) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="field-group" style="margin-bottom: 1rem;">
      <span style="font-size: 0.82rem; font-weight: 600;" class="required">Categories (Many-to-Many — choose 1 or more)</span>
      <div class="check-grid">
        <?php foreach ($categories as $c): ?>
          <label class="check-pill">
            <input type="checkbox" name="categories[]" value="<?= $c->getId() ?>"
                   <?= in_array($c->getId(), $selectedCats, true) ? 'checked' : '' ?>>
            <span><?= e($c->getLabel()) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="field-group" style="margin-bottom: 1.5rem;">
      <span style="font-size: 0.82rem; font-weight: 600;">Tags (Many-to-Many — Optional)</span>
      <div class="check-grid">
        <?php foreach ($tags as $tg): ?>
          <label class="check-pill" style="border-left: 4px solid <?= e($tg->getColor()) ?>;">
            <input type="checkbox" name="tags[]" value="<?= $tg->getId() ?>"
                   <?= in_array($tg->getId(), $selectedTags, true) ? 'checked' : '' ?>>
            <span><?= e($tg->getLabel()) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
      <button type="submit" class="btn btn-success">
        <?= $isEdit ? 'Save Changes' : 'Create Task' ?>
      </button>
      <a href="index.php" class="btn btn-secondary">Cancel</a>
    </div>
  </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
