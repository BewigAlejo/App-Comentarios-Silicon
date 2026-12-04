<?php

function validate_comment_input($input): array
{
    if (empty($input['author']) || empty($input['content'])) {
        return [
            'ok' => false,
            'error' => 'Nombre y contenido son requeridos',
        ];
    }

    $author = trim($input['author']);
    $content = trim($input['content']);

    if (strlen($author) > 100 || strlen($content) > 1000) {
        return [
            'ok' => false,
            'error' => 'Datos exceden el límite permitido',
        ];
    }

    return [
        'ok' => true,
        'author' => $author,
        'content' => $content,
    ];
}
