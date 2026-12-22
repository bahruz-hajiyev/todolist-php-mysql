<?php
declare(strict_types=1);

class Category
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
        $stmt = $pdo->query('SELECT idCategory, labelCategory FROM categories WHERE validCategory = 1 ORDER BY idCategory ASC');
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new self((int)$row['idCategory'], $row['labelCategory']);
        }
        return $items;
    }

    public static function getTaskCounts(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $extra = Task::buildAnalyticsJoinConditions($filters, $params);
        $sql = "SELECT c.idCategory, c.labelCategory, COUNT(DISTINCT t.idTask) AS total
                FROM categories c
                LEFT JOIN tasks_categories tc ON tc.idCategory = c.idCategory
                LEFT JOIN tasks t ON t.idTask = tc.idTask AND t.isArchivedTask = 0 {$extra}
                WHERE c.validCategory = 1
                GROUP BY c.idCategory, c.labelCategory
                ORDER BY total DESC, c.labelCategory ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
