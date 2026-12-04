<?php

final class StubCommentRepository extends CommentRepository
{
    private bool $existsResult;
    public int $existsCalls = 0;

    public function __construct(bool $existsResult = true)
    {
        $this->existsResult = $existsResult;
    }

    public function exists(int $commentId): bool
    {
        $this->existsCalls++;

        return $this->existsResult;
    }
}

final class RecordingReplyRepository extends ReplyRepository
{
    public array $created = [];

    public function __construct()
    {
    }

    public function create(int $commentId, string $author, string $content): int
    {
        $this->created[] = [
            'comment_id' => $commentId,
            'author' => $author,
            'content' => $content,
        ];

        return 1000 + count($this->created);
    }
}

function make_reply_service(bool $commentExists = true): array
{
    $comments = new StubCommentRepository($commentExists);
    $replies = new RecordingReplyRepository();
    $service = new ReplyService($comments, $replies);

    return [$service, $comments, $replies];
}

test_case(
    'RES-001',
    'RN-002, F-RES-001-CA-3',
    'Respuesta vacía rechazada',
    'content=""',
    'InvalidArgumentException y ninguna escritura',
    function (): void {
        [$service, , $replies] = make_reply_service();
        assert_throws(fn () => $service->create(1, 'Ana', ''), InvalidArgumentException::class, 'vacía');
        assert_same(0, count($replies->created), 'La respuesta inválida no debe llegar al repositorio');
    }
);

test_case(
    'RES-002',
    'RN-002, F-RES-001-CA-3',
    'Respuesta compuesta solo por espacios ASCII rechazada',
    'content="   " (tres espacios ASCII)',
    'InvalidArgumentException y ninguna escritura',
    function (): void {
        [$service, , $replies] = make_reply_service();
        assert_throws(fn () => $service->create(1, 'Ana', '   '), InvalidArgumentException::class, 'vacía');
        assert_same(0, count($replies->created));
    }
);

test_case(
    'RES-003',
    'RN-001, F-RES-001-CA-4',
    'Respuesta de dos caracteres rechazada',
    'content="ab"',
    'InvalidArgumentException por longitud mínima',
    function (): void {
        [$service, , $replies] = make_reply_service();
        assert_throws(fn () => $service->create(1, 'Ana', 'ab'), InvalidArgumentException::class, 'al menos 3');
        assert_same(0, count($replies->created));
    }
);

test_case(
    'RES-004',
    'RN-001, F-RES-001-CA-1',
    'Respuesta de tres caracteres aceptada',
    'content="abc"',
    'Respuesta delegada al repositorio',
    function (): void {
        [$service, , $replies] = make_reply_service();
        $id = $service->create(1, 'Ana', 'abc');
        assert_true($id > 0, 'El servicio debe devolver un identificador positivo');
        assert_same(1, count($replies->created));
        assert_same(1, $replies->created[0]['comment_id']);
        assert_same('Ana', $replies->created[0]['author']);
        assert_same('abc', $replies->created[0]['content']);
    }
);

test_case(
    'RES-005',
    'RN-001, F-RES-001-CA-1',
    'Respuesta de 500 caracteres aceptada',
    'content=500 caracteres ASCII',
    'Respuesta aceptada y delegada al repositorio',
    function (): void {
        [$service, , $replies] = make_reply_service();
        $content = str_repeat('a', 500);
        $service->create(1, 'Ana', $content);
        assert_same(1, count($replies->created));
        assert_same(500, strlen($replies->created[0]['content']));
    }
);

test_case(
    'RES-006',
    'RN-001, F-RES-001-CA-2',
    'Respuesta de 501 caracteres rechazada',
    'content=501 caracteres ASCII',
    'InvalidArgumentException con mensaje de límite',
    function (): void {
        [$service, , $replies] = make_reply_service();
        assert_throws(
            fn () => $service->create(1, 'Ana', str_repeat('a', 501)),
            InvalidArgumentException::class,
            'no puede superar los 500 caracteres'
        );
        assert_same(0, count($replies->created));
    }
);

test_case(
    'RES-007',
    'RN-001, F-RES-001-CA-1, SEC-001',
    'Respuesta de 500 caracteres Unicode multibyte aceptada',
    'content=500 caracteres "á" (1000 bytes UTF-8)',
    'Respuesta aceptada: la longitud se mide por caracteres, no por bytes',
    function (): void {
        [$service, , $replies] = make_reply_service();
        $content = str_repeat('á', 500);
        assert_same(500, test_unicode_length($content));
        assert_same(1000, strlen($content));
        $service->create(1, 'Ana', $content);
        assert_same(1, count($replies->created));
        assert_same($content, $replies->created[0]['content']);
    }
);

test_case(
    'RES-008',
    'RN-001, SEC-001',
    'Respuesta de 501 caracteres Unicode multibyte rechazada',
    'content=501 emojis',
    'InvalidArgumentException con mensaje de límite',
    function (): void {
        [$service, , $replies] = make_reply_service();
        $content = str_repeat('😀', 501);
        assert_same(501, test_unicode_length($content));
        assert_throws(
            fn () => $service->create(1, 'Ana', $content),
            InvalidArgumentException::class,
            'no puede superar los 500 caracteres'
        );
        assert_same(0, count($replies->created));
    }
);

test_case(
    'RES-009',
    'RN-004, D-02, F-RES-001-CA-1',
    'Respuesta rechazada cuando el comentario destino no existe',
    'comment_id=404 con contenido válido "Hola"',
    'OutOfBoundsException y ninguna escritura',
    function (): void {
        [$service, , $replies] = make_reply_service(false);
        assert_throws(fn () => $service->create(404, 'Ana', 'Hola'), OutOfBoundsException::class, 'no existe');
        assert_same(0, count($replies->created));
    }
);

test_case(
    'RES-010',
    'D-01, SEC-001',
    'Una respuesta inválida no llega al repositorio ni consulta la existencia',
    'content="", "   ", "ab", 501 caracteres',
    'Cuatro rechazos, cero escrituras y cero consultas de existencia',
    function (): void {
        [$service, $comments, $replies] = make_reply_service();
        foreach (['', '   ', 'ab', str_repeat('a', 501)] as $content) {
            assert_throws(fn () => $service->create(1, 'Ana', $content), InvalidArgumentException::class);
        }
        assert_same(0, count($replies->created));
        assert_same(0, $comments->existsCalls, 'La validación debe ocurrir antes de consultar la existencia');
    }
);

test_case(
    'RES-011',
    'RN-002, SEC-001, D-01',
    'Respuesta compuesta solo por NBSP rechazada',
    'content=3 NBSP (U+00A0)',
    'InvalidArgumentException y ninguna escritura',
    function (): void {
        [$service, , $replies] = make_reply_service();
        assert_throws(
            fn () => $service->create(1, 'Ana', str_repeat("\u{00A0}", 3)),
            InvalidArgumentException::class,
            'vacía'
        );
        assert_same(0, count($replies->created));
    }
);

test_case(
    'RES-012',
    'RN-002, SEC-001, D-01',
    'Respuesta compuesta solo por espacios Unicode mixtos rechazada',
    'content=NBSP, em space e ideographic space',
    'InvalidArgumentException y ninguna escritura',
    function (): void {
        [$service, , $replies] = make_reply_service();
        $content = "\u{00A0}\u{2003}\u{3000}";
        assert_throws(
            fn () => $service->create(1, 'Ana', $content),
            InvalidArgumentException::class,
            'vacía'
        );
        assert_same(0, count($replies->created));
    }
);
