<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('../index.php');
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('error', 'Invalid security token. Please try again.');
    redirect_to('../index.php');
}

$pdo    = Database::getConnection();
$action = (string)($_POST['action'] ?? '');

function is_valid_date_ymd(string $value): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $value);
    return $dt !== false && $dt->format('Y-m-d') === $value;
}

function validate_task_payload(PDO $pdo, array $post): array
{
    $errors = [];

    $title       = trim((string)($post['title'] ?? ''));
    $description = trim((string)($post['description'] ?? ''));
    $start       = trim((string)($post['start'] ?? ''));
    $end         = trim((string)($post['end'] ?? ''));
    $priority    = (int)($post['priority'] ?? 0);
    $status      = (int)($post['status'] ?? 0);
    $difficulty  = (int)($post['difficulty'] ?? 0);
    $categories  = isset($post['categories']) && is_array($post['categories']) ? $post['categories'] : [];
    $tags        = isset($post['tags']) && is_array($post['tags']) ? $post['tags'] : [];

    if ($title === '') {
        $errors[] = 'Task title is required.';
    } elseif (mb_strlen($title) > 100) {
        $errors[] = 'Task title cannot exceed 100 characters.';
    }

    if ($start === '' || !is_valid_date_ymd($start)) {
        $errors[] = 'A valid start date is required.';
    }

    if ($end !== '') {
        if (!is_valid_date_ymd($end)) {
            $errors[] = 'Due date must be a valid date.';
        } elseif ($start !== '' && is_valid_date_ymd($start) && $end < $start) {
            $errors[] = 'Due date cannot be earlier than the start date.';
        }
    }

    $validPriorities   = array_map(fn($p) => $p->getId(), Priority::getAll($pdo));
    $validStatuses     = array_map(fn($s) => $s->getId(), Status::getAll($pdo));
    $validDifficulties = array_map(fn($d) => $d->getId(), Difficulty::getAll($pdo));
    $validCategories   = array_map(fn($c) => $c->getId(), Category::getAll($pdo));
    $validTags         = array_map(fn($t) => $t->getId(), Tag::getAll($pdo));

    if (!in_array($priority, $validPriorities, true)) {
        $errors[] = 'Please select a valid priority.';
    }
    if (!in_array($status, $validStatuses, true)) {
        $errors[] = 'Please select a valid status.';
    }
    if (!in_array($difficulty, $validDifficulties, true)) {
        $errors[] = 'Please select a valid difficulty level.';
    }

    $cleanCategories = array_values(array_intersect(array_map('intval', $categories), $validCategories));
    if (empty($cleanCategories)) {
        $errors[] = 'Please select at least one category.';
    }

    $cleanTags = array_values(array_intersect(array_map('intval', $tags), $validTags));

    return [
        'errors' => $errors,
        'data'   => [
            'title'       => $title,
            'description' => $description !== '' ? $description : null,
            'start'       => $start,
            'end'         => $end !== '' ? $end : null,
            'priority'    => $priority,
            'status'      => $status,
            'difficulty'  => $difficulty,
        ],
        'categories' => $cleanCategories,
        'tags'       => $cleanTags,
    ];
}

try {
    switch ($action) {
        case 'create':
            $check = validate_task_payload($pdo, $_POST);
            if (!empty($check['errors'])) {
                $_SESSION['form_errors'] = $check['errors'];
                $_SESSION['old_input']   = $_POST;
                redirect_to('../task_form.php');
            }
            Task::create($pdo, $check['data'], $check['categories'], $check['tags']);
            set_flash('success', 'Task created successfully.');
            redirect_to('../index.php');

        case 'update':
            $taskId = (int)($_POST['idTask'] ?? 0);
            if ($taskId <= 0 || Task::findById($pdo, $taskId) === null) {
                set_flash('error', 'Task not found.');
                redirect_to('../index.php');
            }
            $check = validate_task_payload($pdo, $_POST);
            if (!empty($check['errors'])) {
                $_SESSION['form_errors'] = $check['errors'];
                $_SESSION['old_input']   = $_POST;
                redirect_to('../task_form.php?id=' . $taskId);
            }
            Task::update($pdo, $taskId, $check['data'], $check['categories'], $check['tags']);
            set_flash('success', 'Task updated successfully.');
            redirect_to('../index.php');

        case 'status':
            $taskId   = (int)($_POST['idTask'] ?? 0);
            $statusId = (int)($_POST['idStatus'] ?? 0);
            $validStatuses = array_map(fn($s) => $s->getId(), Status::getAll($pdo));
            if ($taskId > 0 && in_array($statusId, $validStatuses, true)) {
                Task::updateStatus($pdo, $taskId, $statusId);
                set_flash('success', 'Task status updated.');
            } else {
                set_flash('error', 'Invalid task or status.');
            }
            redirect_to('../index.php');

        case 'archive':
            $taskId = (int)($_POST['idTask'] ?? 0);
            if ($taskId > 0) {
                Task::setArchived($pdo, $taskId, true);
                set_flash('info', 'Task moved to archive.');
            }
            redirect_to('../index.php');

        case 'unarchive':
            $taskId = (int)($_POST['idTask'] ?? 0);
            if ($taskId > 0) {
                Task::setArchived($pdo, $taskId, false);
                set_flash('success', 'Task restored from archive.');
            }
            redirect_to('../index.php?archived=1');

        case 'delete':
            $taskId = (int)($_POST['idTask'] ?? 0);
            if ($taskId > 0) {
                Task::delete($pdo, $taskId);
                set_flash('success', 'Task permanently deleted.');
            }
            redirect_to('../index.php');

        case 'clear_filters':
            unset($_SESSION['task_filters']);
            set_flash('info', 'All dashboard filters have been cleared.');
            redirect_to('../index.php');

        default:
            set_flash('error', 'Unknown action.');
            redirect_to('../index.php');
    }
} catch (Throwable $e) {
    error_log('Task action error: ' . $e->getMessage());
    set_flash('error', 'An unexpected database error occurred.');
    redirect_to('../index.php');
}
