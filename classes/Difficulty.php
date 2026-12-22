<?php
declare(strict_types=1);

class Difficulty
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
        $stmt = $pdo->query('SELECT idDifficulty, labelDifficulty FROM difficulties WHERE validDifficulty = 1 ORDER BY idDifficulty ASC');
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[] = new self((int)$row['idDifficulty'], $row['labelDifficulty']);
        }
        return $items;
    }
}
