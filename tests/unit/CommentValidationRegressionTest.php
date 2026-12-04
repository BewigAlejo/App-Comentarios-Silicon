<?php

function regression_validate_content(string $content): array
{
    return validate_comment_input([
        'author' => 'Ana',
        'content' => $content,
    ]);
}

test_case(
    'REG-001',
    'RN-001, D-01',
    'Comentario de dos caracteres rechazado por mínimo de tres',
    'content="ab"',
    'validate_comment_input devuelve ok=false según RN-001',
    function (): void {
        $result = regression_validate_content('ab');
        assert_false(
            $result['ok'],
            'api/comments.php acepta un comentario de 2 caracteres; incumple el mínimo de 3 de RN-001'
        );
    }
);

test_case(
    'REG-002',
    'RN-001, D-01',
    'Comentario de 501 caracteres rechazado por máximo de 500',
    'content=501 caracteres ASCII',
    'validate_comment_input devuelve ok=false según RN-001',
    function (): void {
        $result = regression_validate_content(str_repeat('a', 501));
        assert_false(
            $result['ok'],
            'api/comments.php acepta 501 caracteres; incumple el máximo de 500 de RN-001'
        );
    }
);

test_case(
    'REG-003',
    'RN-002, D-01',
    'Comentario compuesto solo por espacios rechazado',
    'content="   " (tres espacios ASCII)',
    'validate_comment_input devuelve ok=false según RN-002',
    function (): void {
        $result = regression_validate_content('   ');
        assert_false(
            $result['ok'],
            'api/comments.php acepta contenido vacío después de trim(); incumple RN-002'
        );
    }
);

test_case(
    'REG-004',
    'D-01, SEC-001',
    'El endpoint de comentarios usa el validador probado',
    'api/comments.php',
    'createComment invoca validate_comment_input sobre la entrada recibida',
    function (): void {
        $source = (string) file_get_contents(TEST_ROOT . '/api/comments.php');
        assert_true(
            strpos($source, '$validation = validate_comment_input($input);') !== false,
            'El endpoint debe reutilizar validate_comment_input y no duplicar la validación'
        );
    }
);
