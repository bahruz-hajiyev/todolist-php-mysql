<?php
declare(strict_types=1);

class Status
{
    private int $id;
    private string $label;

    public function __construct(int $id, string $label)
    {
        $this->id = $id;
        $this->label = $label;
    }

    public function getId(): int { return $this->id; }
    public function getLabel(): string { return $this->label; }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idStatus, labelStatus FROM statuses WHERE validStatus = 1 ORDER BY idStatus ASC');
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new self((int)$row['idStatus'], $row['labelStatus']);
        }
        return $items;
    }

    public static function getTaskCounts(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $extra = Task::buildAnalyticsJoinConditions($filters, $params);
        $sql = "SELECT s.idStatus, s.labelStatus, COUNT(t.idTask) AS total
                FROM statuses s
                LEFT JOIN tasks t ON t.idStatus = s.idStatus AND t.isArchivedTask = 0 {$extra}
                WHERE s.validStatus = 1
                GROUP BY s.idStatus, s.labelStatus
                ORDER BY s.idStatus ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
