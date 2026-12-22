<?php
declare(strict_types=1);

class Priority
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
        $stmt = $pdo->query('SELECT idPriority, labelPriority FROM priorities WHERE validPriority = 1 ORDER BY idPriority ASC');
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new self((int)$row['idPriority'], $row['labelPriority']);
        }
        return $items;
    }

    public static function getTaskCounts(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $extra = Task::buildAnalyticsJoinConditions($filters, $params);
        $sql = "SELECT p.idPriority, p.labelPriority, COUNT(t.idTask) AS total
                FROM priorities p
                LEFT JOIN tasks t ON t.idPriority = p.idPriority AND t.isArchivedTask = 0 {$extra}
                WHERE p.validPriority = 1
                GROUP BY p.idPriority, p.labelPriority
                ORDER BY p.idPriority ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
