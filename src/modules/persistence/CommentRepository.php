<?php

class CommentRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function exists(int $commentId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM comments WHERE id = ?');
        $stmt->execute([$commentId]);

        return (bool) $stmt->fetchColumn();
    }

    public function findAll(): array
    {
        $stmt = $this->pdo->query(
            'SELECT id, author, content, created_at FROM comments ORDER BY created_at DESC'
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
