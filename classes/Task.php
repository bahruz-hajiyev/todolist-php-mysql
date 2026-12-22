<?php
declare(strict_types=1);

class Task
{
    public int $idTask;
    public string $titleTask;
    public ?string $descriptionTask;
    public string $startTask;
    public ?string $endTask;
    public string $createdAtTask;
    public string $updatedAtTask;
    public bool $isArchivedTask;
    public int $idStatus;
    public string $labelStatus;
    public int $idPriority;
    public string $labelPriority;
    public int $idDifficulty;
    public string $labelDifficulty;
    public array $categories = [];
    public array $tags = [];

    public static function fromRow(array $row): self
    {
        $task = new self();
        $task->idTask          = (int)$row['idTask'];
        $task->titleTask       = (string)$row['titleTask'];
        $task->descriptionTask = $row['descriptionTask'] !== null ? (string)$row['descriptionTask'] : null;
        $task->startTask       = (string)$row['startTask'];
        $task->endTask         = $row['endTask'] !== null ? (string)$row['endTask'] : null;
        $task->createdAtTask   = (string)$row['createdAtTask'];
        $task->updatedAtTask   = (string)$row['updatedAtTask'];
        $task->isArchivedTask  = ((int)$row['isArchivedTask']) === 1;
        $task->idStatus        = (int)$row['idStatus'];
        $task->labelStatus     = (string)($row['labelStatus'] ?? '');
        $task->idPriority      = (int)$row['idPriority'];
        $task->labelPriority   = (string)($row['labelPriority'] ?? '');
        $task->idDifficulty    = (int)$row['idDifficulty'];
        $task->labelDifficulty = (string)($row['labelDifficulty'] ?? '');
        return $task;
    }

    public function isOverdue(): bool
    {
        if ($this->endTask === null || $this->isArchivedTask) {
            return false;
        }
        return in_array($this->idStatus, [1, 2], true) && $this->endTask < date('Y-m-d');
    }

    public function isUpcoming(int $days = 7): bool
    {
        if ($this->endTask === null || $this->isArchivedTask) {
            return false;
        }
        $today = date('Y-m-d');
        $limit = date('Y-m-d', strtotime("+{$days} days"));
        return in_array($this->idStatus, [1, 2], true) && $this->endTask >= $today && $this->endTask <= $limit;
    }

    public static function buildAnalyticsJoinConditions(array $filters, array &$params): string
    {
        $parts = [];
        if (!empty($filters['date_from'])) {
            $parts[] = 't.startTask >= :an_date_from';
            $params[':an_date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $parts[] = 't.startTask <= :an_date_to';
            $params[':an_date_to'] = $filters['date_to'];
        }
        if (!empty($filters['status']) && (int)$filters['status'] > 0) {
            $parts[] = 't.idStatus = :an_status';
            $params[':an_status'] = (int)$filters['status'];
        }
        if (!empty($filters['priority']) && (int)$filters['priority'] > 0) {
            $parts[] = 't.idPriority = :an_priority';
            $params[':an_priority'] = (int)$filters['priority'];
        }
        if (!empty($filters['category']) && (int)$filters['category'] > 0) {
            $parts[] = 'EXISTS (SELECT 1 FROM tasks_categories tc_f WHERE tc_f.idTask = t.idTask AND tc_f.idCategory = :an_cat)';
            $params[':an_cat'] = (int)$filters['category'];
        }
        return empty($parts) ? '' : ' AND ' . implode(' AND ', $parts);
    }

    private static function buildWhere(array $filters, array &$params): string
    {
        $where = [];

        $archived = $filters['archived'] ?? '0';
        if ($archived === '0') {
            $where[] = 't.isArchivedTask = 0';
        } elseif ($archived === '1') {
            $where[] = 't.isArchivedTask = 1';
        }

        if (!empty($filters['search'])) {
            $like = '%' . trim((string)$filters['search']) . '%';
            $where[] = '(t.titleTask LIKE :search_title OR t.descriptionTask LIKE :search_desc)';
            $params[':search_title'] = $like;
            $params[':search_desc']  = $like;
        }
        if (!empty($filters['status']) && (int)$filters['status'] > 0) {
            $where[] = 't.idStatus = :f_status';
            $params[':f_status'] = (int)$filters['status'];
        }
        if (!empty($filters['hide_completed'])) {
            $where[] = 't.idStatus <> 3';
        }
        if (!empty($filters['priority']) && (int)$filters['priority'] > 0) {
            $where[] = 't.idPriority = :f_priority';
            $params[':f_priority'] = (int)$filters['priority'];
        }
        if (!empty($filters['difficulty']) && (int)$filters['difficulty'] > 0) {
            $where[] = 't.idDifficulty = :f_difficulty';
            $params[':f_difficulty'] = (int)$filters['difficulty'];
        }
        if (!empty($filters['category']) && (int)$filters['category'] > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM tasks_categories tc WHERE tc.idTask = t.idTask AND tc.idCategory = :f_category)';
            $params[':f_category'] = (int)$filters['category'];
        }
        if (!empty($filters['tag']) && (int)$filters['tag'] > 0) {
            $where[] = 'EXISTS (SELECT 1 FROM tasks_tags tt WHERE tt.idTask = t.idTask AND tt.idTag = :f_tag)';
            $params[':f_tag'] = (int)$filters['tag'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 't.startTask >= :f_date_from';
            $params[':f_date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 't.startTask <= :f_date_to';
            $params[':f_date_to'] = $filters['date_to'];
        }
        if (!empty($filters['due_state'])) {
            if ($filters['due_state'] === 'overdue') {
                $where[] = 't.endTask IS NOT NULL AND t.endTask < CURDATE() AND t.idStatus IN (1, 2)';
            } elseif ($filters['due_state'] === 'upcoming') {
                $where[] = 't.endTask IS NOT NULL AND t.endTask >= CURDATE() AND t.endTask <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND t.idStatus IN (1, 2)';
            }
        }

        return empty($where) ? '1=1' : implode(' AND ', $where);
    }

    public static function getFiltered(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $whereSql = self::buildWhere($filters, $params);

        $sortMap = [
            'priority' => 't.idPriority',
            'due'      => 'COALESCE(t.endTask, "9999-12-31")',
            'start'    => 't.startTask',
            'title'    => 't.titleTask',
            'status'   => 't.idStatus',
            'updated'  => 't.updatedAtTask',
            'created'  => 't.createdAtTask',
        ];
        $sortKey = $filters['sort_by'] ?? 'priority';
        $orderCol = $sortMap[$sortKey] ?? $sortMap['priority'];
        $dir = strtoupper((string)($filters['sort_dir'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $sql = "SELECT t.*, s.labelStatus, p.labelPriority, d.labelDifficulty
                FROM tasks t
                JOIN statuses s ON s.idStatus = t.idStatus
                JOIN priorities p ON p.idPriority = t.idPriority
                JOIN difficulties d ON d.idDifficulty = t.idDifficulty
                WHERE {$whereSql}
                ORDER BY {$orderCol} {$dir}, t.idTask DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $tasks = [];
        foreach ($rows as $row) {
            $tasks[] = self::fromRow($row);
        }

        self::attachRelations($pdo, $tasks);
        return $tasks;
    }

    private static function attachRelations(PDO $pdo, array $tasks): void
    {
        if (empty($tasks)) {
            return;
        }
        $byId = [];
        $ids = [];
        foreach ($tasks as $t) {
            $byId[$t->idTask] = $t;
            $ids[] = $t->idTask;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtCat = $pdo->prepare(
            "SELECT tc.idTask, c.idCategory, c.labelCategory
             FROM tasks_categories tc
             JOIN categories c ON c.idCategory = tc.idCategory
             WHERE tc.idTask IN ({$placeholders})
             ORDER BY c.labelCategory ASC"
        );
        $stmtCat->execute($ids);
        foreach ($stmtCat->fetchAll() as $row) {
            $byId[(int)$row['idTask']]->categories[] = [
                'id'    => (int)$row['idCategory'],
                'label' => $row['labelCategory'],
            ];
        }

        $stmtTag = $pdo->prepare(
            "SELECT tt.idTask, tg.idTag, tg.labelTag, tg.colorTag
             FROM tasks_tags tt
             JOIN tags tg ON tg.idTag = tt.idTag
             WHERE tt.idTask IN ({$placeholders})
             ORDER BY tg.labelTag ASC"
        );
        $stmtTag->execute($ids);
        foreach ($stmtTag->fetchAll() as $row) {
            $byId[(int)$row['idTask']]->tags[] = [
                'id'    => (int)$row['idTag'],
                'label' => $row['labelTag'],
                'color' => $row['colorTag'],
            ];
        }
    }

    public static function findById(PDO $pdo, int $id): ?self
    {
        $stmt = $pdo->prepare(
            "SELECT t.*, s.labelStatus, p.labelPriority, d.labelDifficulty
             FROM tasks t
             JOIN statuses s ON s.idStatus = t.idStatus
             JOIN priorities p ON p.idPriority = t.idPriority
             JOIN difficulties d ON d.idDifficulty = t.idDifficulty
             WHERE t.idTask = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $task = self::fromRow($row);
        self::attachRelations($pdo, [$task]);
        return $task;
    }

    public static function create(PDO $pdo, array $data, array $categoryIds, array $tagIds): int
    {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO tasks (titleTask, descriptionTask, startTask, endTask, idUser, idStatus, idDifficulty, idPriority)
                 VALUES (:title, :description, :start, :end, 1, :status, :difficulty, :priority)"
            );
            $stmt->execute([
                ':title'       => $data['title'],
                ':description' => $data['description'],
                ':start'       => $data['start'],
                ':end'         => $data['end'],
                ':status'      => $data['status'],
                ':difficulty'  => $data['difficulty'],
                ':priority'    => $data['priority'],
            ]);
            $taskId = (int)$pdo->lastInsertId();

            self::syncManyToMany($pdo, 'tasks_categories', 'idCategory', $taskId, $categoryIds);
            self::syncManyToMany($pdo, 'tasks_tags', 'idTag', $taskId, $tagIds);

            $pdo->commit();
            return $taskId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(PDO $pdo, int $id, array $data, array $categoryIds, array $tagIds): void
    {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "UPDATE tasks
                 SET titleTask = :title,
                     descriptionTask = :description,
                     startTask = :start,
                     endTask = :end,
                     idStatus = :status,
                     idDifficulty = :difficulty,
                     idPriority = :priority
                 WHERE idTask = :id"
            );
            $stmt->execute([
                ':title'       => $data['title'],
                ':description' => $data['description'],
                ':start'       => $data['start'],
                ':end'         => $data['end'],
                ':status'      => $data['status'],
                ':difficulty'  => $data['difficulty'],
                ':priority'    => $data['priority'],
                ':id'          => $id,
            ]);

            self::syncManyToMany($pdo, 'tasks_categories', 'idCategory', $id, $categoryIds);
            self::syncManyToMany($pdo, 'tasks_tags', 'idTag', $id, $tagIds);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function syncManyToMany(PDO $pdo, string $table, string $fkCol, int $taskId, array $ids): void
    {
        $del = $pdo->prepare("DELETE FROM {$table} WHERE idTask = :id");
        $del->execute([':id' => $taskId]);

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
        if (empty($cleanIds)) {
            return;
        }

        $ins = $pdo->prepare("INSERT INTO {$table} (idTask, {$fkCol}) VALUES (:taskId, :fkId)");
        foreach ($cleanIds as $fkId) {
            $ins->execute([':taskId' => $taskId, ':fkId' => $fkId]);
        }
    }

    public static function updateStatus(PDO $pdo, int $id, int $statusId): bool
    {
        $stmt = $pdo->prepare('UPDATE tasks SET idStatus = :status WHERE idTask = :id');
        return $stmt->execute([':status' => $statusId, ':id' => $id]);
    }

    public static function setArchived(PDO $pdo, int $id, bool $archived): bool
    {
        $stmt = $pdo->prepare('UPDATE tasks SET isArchivedTask = :arch WHERE idTask = :id');
        return $stmt->execute([':arch' => $archived ? 1 : 0, ':id' => $id]);
    }

    public static function delete(PDO $pdo, int $id): bool
    {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE idTask = :id');
        return $stmt->execute([':id' => $id]);
    }

    public static function getSummaryStats(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $extra = self::buildAnalyticsJoinConditions($filters, $params);
        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN t.idStatus = 1 THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN t.idStatus = 2 THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN t.idStatus = 3 THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN t.idStatus = 4 THEN 1 ELSE 0 END) AS cancelled,
                    SUM(CASE WHEN t.idPriority <= 2 THEN 1 ELSE 0 END) AS high_prio_count,
                    SUM(CASE WHEN t.endTask IS NOT NULL AND t.endTask < CURDATE() AND t.idStatus IN (1, 2) THEN 1 ELSE 0 END) AS overdue,
                    SUM(CASE WHEN t.endTask IS NOT NULL AND t.endTask >= CURDATE() AND t.endTask <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND t.idStatus IN (1, 2) THEN 1 ELSE 0 END) AS upcoming
                FROM tasks t
                WHERE t.isArchivedTask = 0 {$extra}";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        $archivedCount = (int)$pdo->query('SELECT COUNT(*) FROM tasks WHERE isArchivedTask = 1')->fetchColumn();

        $total     = (int)($row['total'] ?? 0);
        $completed = (int)($row['completed'] ?? 0);
        $cancelled = (int)($row['cancelled'] ?? 0);
        $effective = max(0, $total - $cancelled);

        return [
            'total'           => $total,
            'pending'         => (int)($row['pending'] ?? 0),
            'in_progress'     => (int)($row['in_progress'] ?? 0),
            'completed'       => $completed,
            'cancelled'       => $cancelled,
            'high_priority'   => (int)($row['high_prio_count'] ?? 0),
            'overdue'         => (int)($row['overdue'] ?? 0),
            'upcoming'        => (int)($row['upcoming'] ?? 0),
            'archived'        => $archivedCount,
            'completion_rate' => $effective > 0 ? round(($completed / $effective) * 100, 1) : 0.0,
        ];
    }

    public static function getMonthlyProductivity(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $extra = self::buildAnalyticsJoinConditions($filters, $params);
        $sql = "SELECT
                    DATE_FORMAT(t.startTask, '%Y-%m') AS month_key,
                    COUNT(*) AS created_count,
                    SUM(CASE WHEN t.idStatus = 3 THEN 1 ELSE 0 END) AS completed_count
                FROM tasks t
                WHERE t.isArchivedTask = 0 {$extra}
                GROUP BY month_key
                ORDER BY month_key ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
