<?php

class ReplyRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $commentId, string $author, string $content): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO replies (comment_id, author, content, created_at) VALUES (?, ?, ?, NOW())'
        );
        $stmt->execute([$commentId, $author, $content]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findByCommentIds(array $commentIds): array
    {
        if ($commentIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($commentIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, comment_id, author, content, created_at
             FROM replies
             WHERE comment_id IN ($placeholders)
             ORDER BY created_at ASC, id ASC"
        );
        $stmt->execute($commentIds);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
