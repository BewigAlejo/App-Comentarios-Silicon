<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

if (!defined('TEST_ROOT')) {
    define('TEST_ROOT', dirname(__DIR__));
}

require_once TEST_ROOT . '/src/modules/persistence/CommentRepository.php';
require_once TEST_ROOT . '/src/modules/persistence/ReplyRepository.php';
require_once TEST_ROOT . '/src/modules/replies/ReplyService.php';
require_once TEST_ROOT . '/src/modules/comments/CommentInputValidator.php';

final class TestAssertionError extends RuntimeException
{
}

$GLOBALS['__TEST_CASES'] = [];

function test_case(
    string $id,
    string $requirement,
    string $description,
    string $input,
    string $expected,
    callable $run
): void {
    $GLOBALS['__TEST_CASES'][] = [
        'id' => $id,
        'requirement' => $requirement,
        'description' => $description,
        'input' => $input,
        'expected' => $expected,
        'run' => $run,
    ];
}

function assert_true($condition, string $message = ''): void
{
    if ($condition !== true) {
        throw new TestAssertionError($message !== '' ? $message : 'Se esperaba true');
    }
}

function assert_false($condition, string $message = ''): void
{
    if ($condition !== false) {
        throw new TestAssertionError($message !== '' ? $message : 'Se esperaba false');
    }
}

function assert_same($expected, $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $detail = 'esperado=' . var_export($expected, true) . ' obtenido=' . var_export($actual, true);
        throw new TestAssertionError($message !== '' ? $message . ': ' . $detail : $detail);
    }
}

function test_unicode_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    preg_match_all('/./us', $value, $characters);

    return count($characters[0]);
}

function assert_throws(callable $fn, string $class, ?string $messagePart = null): Throwable
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!($e instanceof $class)) {
            throw new TestAssertionError(
                'Se esperaba ' . $class . ' y se obtuvo ' . get_class($e) . ': ' . $e->getMessage()
            );
        }

        if ($messagePart !== null && strpos($e->getMessage(), $messagePart) === false) {
            throw new TestAssertionError('Mensaje inesperado: ' . $e->getMessage());
        }

        return $e;
    }

    throw new TestAssertionError('No se lanzó la excepción esperada: ' . $class);
}
