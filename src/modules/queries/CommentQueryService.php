<?php

class CommentQueryService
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

    public function getComments(): array
    {
        $comments = $this->commentRepository->findAll();
        $commentIds = array_column($comments, 'id');
        $repliesByComment = [];

        foreach ($this->replyRepository->findByCommentIds($commentIds) as $reply) {
            $repliesByComment[$reply['comment_id']][] = $reply;
        }

        foreach ($comments as &$comment) {
            $comment['replies'] = $repliesByComment[$comment['id']] ?? [];
        }
        unset($comment);

        return $comments;
    }
}
