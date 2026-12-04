<?php

function validate_comment_content(string $content, string $author = 'Ana'): array
{
    return validate_comment_input([
        'author' => $author,
        'content' => $content,
    ]);
}

test_case(
    'VAL-001',
    'RN-001, D-01',
    'Comentario de tres caracteres aceptado',
    'content="abc"',
    'validate_comment_input devuelve ok=true con el contenido original',
    function (): void {
        $result = validate_comment_content('abc');
        assert_true($result['ok'], 'Tres caracteres deben ser válidos');
        assert_same('abc', $result['content']);
    }
);

test_case(
    'VAL-002',
    'RN-001, D-01',
    'Comentario de 500 caracteres ASCII aceptado',
    'content=500 caracteres ASCII',
    'validate_comment_input devuelve ok=true',
    function (): void {
        $content = str_repeat('a', 500);
        $result = validate_comment_content($content);
        assert_true($result['ok'], '500 caracteres deben ser válidos');
        assert_same(500, test_unicode_length($result['content']));
    }
);

test_case(
    'VAL-003',
    'RN-001, D-01',
    'Comentario de 501 caracteres ASCII rechazado',
    'content=501 caracteres ASCII',
    'validate_comment_input devuelve ok=false por máximo',
    function (): void {
        $result = validate_comment_content(str_repeat('a', 501));
        assert_false($result['ok'], '501 caracteres deben rechazarse');
    }
);

test_case(
    'VAL-004',
    'RN-001, SEC-001, D-01',
    'Comentario de 500 caracteres multibyte aceptado',
    'content=500 caracteres "á" (1000 bytes UTF-8)',
    'validate_comment_input mide caracteres Unicode y acepta',
    function (): void {
        $content = str_repeat('á', 500);
        assert_same(1000, strlen($content));
        $result = validate_comment_content($content);
        assert_true($result['ok'], '500 caracteres multibyte deben ser válidos');
        assert_same(500, test_unicode_length($result['content']));
    }
);

test_case(
    'VAL-005',
    'RN-001, SEC-001, D-01',
    'Comentario de 501 caracteres multibyte rechazado',
    'content=501 caracteres "á" (1002 bytes UTF-8)',
    'validate_comment_input devuelve ok=false por máximo de caracteres',
    function (): void {
        $result = validate_comment_content(str_repeat('á', 501));
        assert_false($result['ok'], '501 caracteres multibyte deben rechazarse');
    }
);

test_case(
    'VAL-006',
    'RN-002, D-01',
    'Comentario compuesto solo por espacios ASCII rechazado',
    'content="   " (tres espacios ASCII)',
    'validate_comment_input devuelve ok=false',
    function (): void {
        $result = validate_comment_content('   ');
        assert_false($result['ok'], 'Los espacios ASCII no constituyen contenido');
    }
);

test_case(
    'VAL-007',
    'RN-002, SEC-001, D-01',
    'Comentario compuesto solo por espacios Unicode rechazado',
    'content=NBSP, em space, ideographic space y otros separadores',
    'validate_comment_input devuelve ok=false',
    function (): void {
        $content = "\u{00A0}\u{2003}\u{3000}\u{2007}\u{202F}";
        $result = validate_comment_content($content);
        assert_false($result['ok'], 'Los espacios Unicode, incluido NBSP, no constituyen contenido');
    }
);

test_case(
    'VAL-008',
    'RN-002, SEC-001, D-01',
    'Entrada UTF-8 inválida rechazada de forma controlada',
    'content="\xC3\x28" y author="\xC3\x28"',
    'validate_comment_input devuelve ok=false sin aceptar bytes inválidos',
    function (): void {
        $invalid = "\xC3\x28";
        $result = validate_comment_content($invalid);
        assert_false($result['ok'], 'El contenido con UTF-8 inválido debe rechazarse');

        $authorResult = validate_comment_input([
            'author' => $invalid,
            'content' => 'abc',
        ]);
        assert_false($authorResult['ok'], 'El autor con UTF-8 inválido debe rechazarse');
    }
);

test_case(
    'VAL-009',
    'D-01, SEC-001',
    'Entradas incompletas o con tipos incorrectos rechazadas',
    'null, string, array vacío, author faltante y content faltante',
    'validate_comment_input devuelve ok=false en todos los casos',
    function (): void {
        foreach ([
            null,
            'texto',
            [],
            ['author' => 'Ana'],
            ['content' => 'abc'],
            ['author' => ['Ana'], 'content' => 'abc'],
            ['author' => 'Ana', 'content' => ['abc']],
        ] as $input) {
            $result = validate_comment_input($input);
            assert_false($result['ok'], 'La entrada inválida debe rechazarse');
        }
    }
);

test_case(
    'VAL-010',
    'D-01',
    'Validación existente del autor conservada',
    'author de 100 caracteres aceptado y author de 101 rechazado',
    'El máximo de autor sigue aplicándose junto con el contenido válido',
    function (): void {
        $accepted = validate_comment_content('abc', str_repeat('a', 100));
        assert_true($accepted['ok'], 'Un autor de 100 caracteres debe aceptarse');

        $rejected = validate_comment_content('abc', str_repeat('a', 101));
        assert_false($rejected['ok'], 'Un autor de 101 caracteres debe rechazarse');
    }
);

test_case(
    'VAL-011',
    'RN-001, RN-002, D-01',
    'Espacios Unicode periféricos recortados antes de medir',
    'content=NBSP + "abc" + NBSP + em space',
    'Se acepta y se devuelve "abc" sin espacios periféricos',
    function (): void {
        $content = "\u{00A0}abc\u{00A0}\u{2003}";
        $result = validate_comment_content($content, "\u{00A0}Ana\u{00A0}");
        assert_true($result['ok'], 'El contenido válido debe aceptarse tras recortar espacios Unicode');
        assert_same('abc', $result['content']);
        assert_same('Ana', $result['author']);
    }
);
