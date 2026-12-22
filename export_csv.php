<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$pdo     = Database::getConnection();
$filters = $_SESSION['task_filters'] ?? ['archived' => '0'];
$tasks   = Task::getFiltered($pdo, $filters);

$filename = 'tasks_export_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'ID', 'Title', 'Description', 'Start Date', 'Due Date',
    'Priority', 'Status', 'Difficulty', 'Categories', 'Tags',
    'Archived', 'Created At', 'Last Updated'
], ',', '"', '');

foreach ($tasks as $t) {
    $catLabels = implode('; ', array_map(fn($c) => $c['label'], $t->categories));
    $tagLabels = implode('; ', array_map(fn($tg) => $tg['label'], $t->tags));
    fputcsv($out, [
        $t->idTask,
        $t->titleTask,
        $t->descriptionTask ?? '',
        $t->startTask,
        $t->endTask ?? '',
        $t->labelPriority,
        $t->labelStatus,
        $t->labelDifficulty,
        $catLabels,
        $tagLabels,
        $t->isArchivedTask ? 'Yes' : 'No',
        $t->createdAtTask,
        $t->updatedAtTask,
    ], ',', '"', '');
}

fclose($out);
exit;
