<?php
declare(strict_types=1);

class Tag
{
    private int $id;
    private string $label;
    private string $color;

    public function __construct(int $id, string $label, string $color = '#4a6fa5')
    {
        $this->id = $id;
        $this->label = $label;
        $this->color = $color;
    }

    public function getId(): int { return $this->id; }
    public function getLabel(): string { return $this->label; }
    public function getColor(): string { return $this->color; }

    public static function getAll(PDO $pdo): array
    {
        $stmt = $pdo->query('SELECT idTag, labelTag, colorTag FROM tags WHERE validTag = 1 ORDER BY labelTag ASC');
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new self((int)$row['idTag'], $row['labelTag'], $row['colorTag']);
        }
        return $items;
    }

    public static function getTaskCounts(PDO $pdo, array $filters = []): array
    {
        $params = [];
        $extra = Task::buildAnalyticsJoinConditions($filters, $params);
        $sql = "SELECT tg.idTag, tg.labelTag, tg.colorTag, COUNT(DISTINCT t.idTask) AS total
                FROM tags tg
                LEFT JOIN tasks_tags tt ON tt.idTag = tg.idTag
                LEFT JOIN tasks t ON t.idTask = tt.idTask AND t.isArchivedTask = 0 {$extra}
                WHERE tg.validTag = 1
                GROUP BY tg.idTag, tg.labelTag, tg.colorTag
                ORDER BY total DESC, tg.labelTag ASC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
