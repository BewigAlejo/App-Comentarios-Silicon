<?php

class ReplyService
{
    private CommentRepository $commentRepository;
    private ReplyRepository $replyRepository;

    public function __construct(
        CommentRepository $commentRepository,
        ReplyRepository $replyRepository
    ) {
        $this->commentRepository = $commentRepository;
        $this->replyRepository = $replyRepository;
    }

    public function create($commentId, $author, $content): int
    {
        if (!is_int($commentId) && !(is_string($commentId) && ctype_digit($commentId))) {
            throw new InvalidArgumentException('El comentario indicado no es válido');
        }

        $commentId = (int) $commentId;
        if ($commentId <= 0) {
            throw new InvalidArgumentException('El comentario indicado no es válido');
        }

        if (!is_string($author) || trim($author) === '') {
            throw new InvalidArgumentException('El autor de la respuesta es requerido');
        }

        if (!is_string($content) || $this->isBlank($content)) {
            throw new InvalidArgumentException('La respuesta no puede estar vacía');
        }

        $length = $this->contentLength($content);
        if ($length < 3) {
            throw new InvalidArgumentException('La respuesta debe tener al menos 3 caracteres');
        }

        if ($length > 500) {
            throw new InvalidArgumentException('La respuesta no puede superar los 500 caracteres');
        }

        if (!$this->commentRepository->exists($commentId)) {
            throw new OutOfBoundsException('El comentario indicado no existe');
        }

        return $this->replyRepository->create($commentId, $author, $content);
    }

    private function isBlank(string $content): bool
    {
        $trimmed = preg_replace('/\A[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+\z/u', '', $content);

        return $trimmed === null || $trimmed === '';
    }

    private function contentLength(string $content): int
    {
        if (function_exists('mb_strlen')) {
            return mb_strlen($content, 'UTF-8');
        }

        preg_match_all('/./us', $content, $characters);

        return count($characters[0]);
    }
}
