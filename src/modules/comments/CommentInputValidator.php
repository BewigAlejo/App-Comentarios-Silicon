<?php

function validate_comment_input($input): array
{
    if (!is_array($input)) {
        return comment_validation_error('Nombre y contenido son requeridos');
    }

    $authorInput = $input['author'] ?? null;
    $contentInput = $input['content'] ?? null;

    if (!is_string($authorInput) || !is_string($contentInput)) {
        return comment_validation_error('Nombre y contenido son requeridos');
    }

    if (!comment_is_valid_utf8($authorInput) || !comment_is_valid_utf8($contentInput)) {
        return comment_validation_error('Los datos contienen caracteres inválidos');
    }

    $author = comment_trim_unicode($authorInput);
    $content = comment_trim_unicode($contentInput);

    if (empty($author) || empty($content)) {
        return comment_validation_error('Nombre y contenido son requeridos');
    }

    if (comment_unicode_length($author) > 100) {
        return comment_validation_error('Datos exceden el límite permitido');
    }

    $contentLength = comment_unicode_length($content);

    if ($contentLength < 3) {
        return comment_validation_error('El contenido debe tener al menos 3 caracteres');
    }

    if ($contentLength > 500) {
        return comment_validation_error('El contenido no puede superar los 500 caracteres');
    }

    return [
        'ok' => true,
        'author' => $author,
        'content' => $content,
    ];
}

function comment_validation_error(string $message): array
{
    return [
        'ok' => false,
        'error' => $message,
    ];
}

function comment_is_valid_utf8(string $value): bool
{
    if (function_exists('mb_check_encoding')) {
        return mb_check_encoding($value, 'UTF-8');
    }

    return preg_match_all('/./us', $value, $characters) !== false;
}

function comment_trim_unicode(string $value): string
{
    $trimmed = preg_replace('/\A[\s\p{Z}\x{FEFF}]+|[\s\p{Z}\x{FEFF}]+\z/u', '', $value);

    return $trimmed === null ? $value : $trimmed;
}

function comment_unicode_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    preg_match_all('/./us', $value, $characters);

    return count($characters[0]);
}
