<?php

require_once __DIR__ . '/bootstrap.php';

$selfCheck = in_array('--self-check', $argv, true);
$runId = bin2hex(random_bytes(16));

$resultsDir = __DIR__ . '/results';
$resultsFile = $resultsDir . ($selfCheck ? '/self-check.json' : '/latest.json');
if (is_file($resultsFile)) {
    unlink($resultsFile);
}

$unitFiles = glob(__DIR__ . '/unit/*Test.php') ?: [];
sort($unitFiles);
foreach ($unitFiles as $file) {
    require_once $file;
}

$cases = $GLOBALS['__TEST_CASES'];

if ($selfCheck) {
    $cases[] = [
        'id' => 'SELF-CHECK-01',
        'requirement' => 'Runner',
        'description' => 'Fallo sintético aislado para verificar la detección de FAIL',
        'input' => 'assert_true(false)',
        'expected' => 'FAIL detectado y salida distinta de cero',
        'run' => function (): void {
            assert_true(false, 'Fallo sintético intencional del self-check');
        },
    ];
}

if ($cases === []) {
    fwrite(STDERR, "No se ejecutó ninguna prueba.\n");
    exit(2);
}

$startedAt = microtime(true);
$results = [];
$passed = 0;
$failed = 0;

echo "== Runner de pruebas — App de Comentarios ==\n";
echo 'PHP: ' . PHP_VERSION . ' | Casos: ' . count($cases)
    . ($selfCheck ? ' (incluye self-check)' : '') . "\n\n";

foreach ($cases as $case) {
    $status = 'PASS';
    $obtained = 'OK';
    $caseStart = microtime(true);

    try {
        ($case['run'])();
    } catch (TestAssertionError $e) {
        $status = 'FAIL';
        $obtained = $e->getMessage();
    } catch (Throwable $e) {
        $status = 'FAIL';
        $obtained = get_class($e) . ': ' . $e->getMessage();
    }

    $durationMs = (microtime(true) - $caseStart) * 1000;

    if ($status === 'PASS') {
        $passed++;
    } else {
        $failed++;
    }

    $results[] = [
        'id' => $case['id'],
        'requirement' => $case['requirement'],
        'description' => $case['description'],
        'status' => $status,
        'obtained' => $obtained,
        'duration_ms' => round($durationMs, 3),
    ];

    echo '[' . $status . '] ' . $case['id'] . ' | Requisito: ' . $case['requirement'] . "\n";
    echo '       Caso: ' . $case['description'] . "\n";
    echo '       Entrada: ' . $case['input'] . "\n";
    echo '       Esperado: ' . $case['expected'] . "\n";
    echo '       Obtenido: ' . $obtained . "\n";
}

$total = count($cases);
$elapsedMs = round((microtime(true) - $startedAt) * 1000, 3);

echo "\n== Resumen ==\n";
echo 'Total: ' . $total . ' | PASS: ' . $passed . ' | FAIL: ' . $failed
    . ' | Tiempo: ' . $elapsedMs . " ms\n";
echo 'Run ID: ' . $runId . "\n";

if (!is_dir($resultsDir)) {
    mkdir($resultsDir, 0777, true);
}

$payload = [
    'run_id' => $runId,
    'generated_at' => gmdate('c'),
    'php_version' => PHP_VERSION,
    'self_check' => $selfCheck,
    'total' => $total,
    'passed' => $passed,
    'failed' => $failed,
    'tests' => $results,
];
file_put_contents(
    $resultsFile,
    json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL
);

$relativeResults = str_replace(
    [TEST_ROOT . DIRECTORY_SEPARATOR, TEST_ROOT . '/'],
    '',
    $resultsFile
);
echo 'Evidencia: ' . $relativeResults . "\n";

if ($failed > 0) {
    exit(1);
}

if ($total === 0) {
    exit(2);
}

exit(0);
