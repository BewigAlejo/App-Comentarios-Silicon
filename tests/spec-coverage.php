<?php

$root = dirname(__DIR__);
$mapPath = $root . '/tests/spec-map.json';
$resultsPath = $root . '/tests/results/latest.json';
$maxAgeSeconds = 3600;

foreach ($argv as $argument) {
    if (strpos($argument, '--map=') === 0) {
        $mapPath = substr($argument, 6);
    }
    if (strpos($argument, '--results=') === 0) {
        $resultsPath = substr($argument, 10);
    }
    if (strpos($argument, '--max-age-seconds=') === 0) {
        $maxAgeSeconds = (int) substr($argument, 18);
    }
}

function relative_path(string $root, string $path): string
{
    $normalizedRoot = rtrim(str_replace('\\', '/', $root), '/');
    $normalizedPath = str_replace('\\', '/', $path);

    if (strpos($normalizedPath, $normalizedRoot . '/') === 0) {
        return substr($normalizedPath, strlen($normalizedRoot) + 1);
    }

    return $normalizedPath;
}

function canonical_identifiers(): array
{
    $identifiers = [];

    for ($i = 1; $i <= 12; $i++) {
        $identifiers[] = 'RN-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
    }

    $identifiers[] = 'F-RES-001';
    for ($i = 1; $i <= 5; $i++) {
        $identifiers[] = 'F-RES-001-CA-' . $i;
    }

    $identifiers[] = 'F-COM-003';
    for ($i = 1; $i <= 6; $i++) {
        $identifiers[] = 'F-COM-003-CA-' . $i;
    }

    $identifiers[] = 'F-DEN-001';
    for ($i = 1; $i <= 5; $i++) {
        $identifiers[] = 'F-DEN-001-CA-' . $i;
    }

    for ($i = 1; $i <= 6; $i++) {
        $identifiers[] = 'D-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
    }

    for ($i = 1; $i <= 7; $i++) {
        $identifiers[] = 'SEC-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT);
    }

    return $identifiers;
}

$errors = [];
$validStatuses = [
    'automated',
    'partial',
    'manual_evidence',
    'pending_test',
    'pending_implementation',
    'not_applicable',
];

echo "== Cobertura de especificación — línea base Semana 11 ==\n";
echo 'Mapa: ' . relative_path($root, $mapPath) . "\n";
echo 'Evidencia de ejecución: ' . relative_path($root, $resultsPath) . "\n\n";

if (!is_file($mapPath)) {
    fwrite(STDERR, "No existe el mapa de especificación: " . relative_path($root, $mapPath) . "\n");
    exit(2);
}

$map = json_decode((string) file_get_contents($mapPath), true);
if (!is_array($map) || !isset($map['requirements']) || !is_array($map['requirements'])) {
    fwrite(STDERR, "El mapa de especificación no tiene una sección requirements válida.\n");
    exit(2);
}

$requirements = $map['requirements'];
$canonical = canonical_identifiers();
$canonicalLookup = array_fill_keys($canonical, true);

$catalog = [];
foreach (glob($root . '/tests/unit/*Test.php') ?: [] as $testFile) {
    $source = (string) file_get_contents($testFile);
    if (preg_match_all("/test_case\(\s*'([^']+)'/", $source, $matches)) {
        foreach ($matches[1] as $testId) {
            $catalog[$testId] = true;
        }
    }
}

$results = null;
$resultsMeta = [
    'run_id' => '',
    'generated_at' => '',
    'age_seconds' => null,
];

if (!is_file($resultsPath)) {
    $errors[] = 'No hay evidencia de ejecución en ' . relative_path($root, $resultsPath)
        . '. Ejecute php tests/run.php antes de la cobertura.';
} else {
    $decoded = json_decode((string) file_get_contents($resultsPath), true);
    if (!is_array($decoded) || !isset($decoded['tests']) || !is_array($decoded['tests'])) {
        $errors[] = 'La evidencia de ejecución no tiene una estructura válida.';
    } else {
        $results = [];
        foreach ($decoded['tests'] as $testResult) {
            if (isset($testResult['id'])) {
                $results[$testResult['id']] = $testResult;
            }
        }

        $resultsMeta['run_id'] = is_string($decoded['run_id'] ?? null) ? $decoded['run_id'] : '';
        $resultsMeta['generated_at'] = is_string($decoded['generated_at'] ?? null) ? $decoded['generated_at'] : '';

        if ($resultsMeta['run_id'] === '') {
            $errors[] = 'La evidencia de ejecución no incluye run_id; no puede demostrarse que sea de una ejecución actual.';
        }

        if (($decoded['self_check'] ?? true) !== false) {
            $errors[] = 'La evidencia latest.json proviene del self-check y no de la suite normal.';
        }

        $generatedTimestamp = $resultsMeta['generated_at'] !== ''
            ? strtotime($resultsMeta['generated_at'])
            : false;
        if ($generatedTimestamp === false) {
            $errors[] = 'La evidencia de ejecución no incluye un generated_at válido.';
        } else {
            $age = time() - $generatedTimestamp;
            $resultsMeta['age_seconds'] = $age;
            if ($age < -300) {
                $errors[] = 'La evidencia de ejecución tiene una fecha futura no razonable.';
            } elseif ($age > $maxAgeSeconds) {
                $errors[] = 'La evidencia de ejecución está obsoleta (' . $age
                    . ' s; máximo ' . $maxAgeSeconds . ' s). Ejecute php tests/run.php nuevamente.';
            }
        }

        $declaredTotal = $decoded['total'] ?? null;
        $declaredPassed = $decoded['passed'] ?? null;
        $declaredFailed = $decoded['failed'] ?? null;
        if (!is_int($declaredTotal) || $declaredTotal <= 0) {
            $errors[] = 'La evidencia de ejecución no declara un total de pruebas válido.';
        } elseif ($declaredTotal !== count($decoded['tests'])) {
            $errors[] = 'El total declarado no coincide con la cantidad de resultados de pruebas.';
        }
        if (!is_int($declaredPassed) || !is_int($declaredFailed)) {
            $errors[] = 'La evidencia de ejecución no declara passed/failed válidos.';
        } elseif ($declaredFailed !== 0 || $declaredPassed !== $declaredTotal) {
            $errors[] = 'La ejecución registrada no está completamente en PASS.';
        }

        foreach ($decoded['tests'] as $testResult) {
            if (($testResult['status'] ?? '') !== 'PASS') {
                $errors[] = 'La prueba ' . ($testResult['id'] ?? '(sin id)') . ' no está en PASS.';
            }
        }

        $missingExecuted = array_diff(array_keys($catalog), array_keys($results));
        if ($missingExecuted !== []) {
            $errors[] = 'Pruebas del catálogo sin evidencia de ejecución actual: '
                . implode(', ', $missingExecuted) . '.';
        }

        $extraExecuted = array_diff(array_keys($results), array_keys($catalog));
        if ($extraExecuted !== []) {
            $errors[] = 'La evidencia contiene pruebas no declaradas en el catálogo: '
                . implode(', ', $extraExecuted) . '.';
        }
    }
}

$missing = [];
$invented = [];
foreach ($canonical as $identifier) {
    if (!array_key_exists($identifier, $requirements)) {
        $missing[] = $identifier;
    }
}
foreach (array_keys($requirements) as $identifier) {
    if (!isset($canonicalLookup[$identifier])) {
        $invented[] = $identifier;
    }
}

if ($missing !== []) {
    $errors[] = 'Identificadores ausentes del mapa: ' . implode(', ', $missing);
}
if ($invented !== []) {
    $errors[] = 'Identificadores inventados o no canónicos: ' . implode(', ', $invented);
}

$statusGroups = [
    'automated' => [],
    'partial' => [],
    'manual_evidence' => [],
    'pending_test' => [],
    'pending_implementation' => [],
    'not_applicable' => [],
];

$manualEvidenceIds = [];
$executedIds = [];

foreach ($requirements as $identifier => $entry) {
    if (!is_array($entry)) {
        $errors[] = $identifier . ': la entrada del mapa no es un objeto.';
        continue;
    }

    $status = $entry['status'] ?? '';
    if (!in_array($status, $validStatuses, true)) {
        $errors[] = $identifier . ': estado inválido "' . $status . '".';
        continue;
    }

    $statusGroups[$status][] = $identifier;
    $tests = $entry['tests'] ?? [];
    if (!is_array($tests)) {
        $errors[] = $identifier . ': el campo tests debe ser una lista.';
        continue;
    }

    if (in_array($status, ['automated', 'partial'], true)) {
        if ($tests === []) {
            $errors[] = $identifier . ': mapeo vacío para un estado ' . $status . '.';
        }

        foreach ($tests as $testId) {
            if (!isset($catalog[$testId])) {
                $errors[] = $identifier . ': declara la prueba inexistente ' . $testId . '.';
                continue;
            }

            if ($results !== null) {
                $executedIds[$testId] = true;
                if (!isset($results[$testId])) {
                    $errors[] = $identifier . ': la prueba ' . $testId . ' no tiene evidencia de ejecución.';
                    continue;
                }
                if (($results[$testId]['status'] ?? '') !== 'PASS') {
                    $errors[] = $identifier . ': la prueba ' . $testId . ' no está en PASS.';
                }
            }
        }
    }

    $manualEvidence = $entry['manual_evidence'] ?? null;
    if ($manualEvidence !== null) {
        if (!is_array($manualEvidence) || $manualEvidence === []) {
            $errors[] = $identifier . ': manual_evidence debe ser una lista no vacía.';
        } else {
            foreach ($manualEvidence as $evidencePath) {
                if (!is_string($evidencePath) || trim($evidencePath) === '') {
                    $errors[] = $identifier . ': manual_evidence contiene una ruta vacía.';
                    continue;
                }
                if (preg_match('/^([A-Za-z]:[\\\\\/]|\\\\|\/)/', $evidencePath)) {
                    $errors[] = $identifier . ': manual_evidence debe usar rutas relativas.';
                    continue;
                }
                if (!is_file($root . '/' . ltrim($evidencePath, '/'))) {
                    $errors[] = $identifier . ': la evidencia manual no existe: ' . $evidencePath;
                    continue;
                }
                $manualEvidenceIds[$identifier] = true;
            }
        }
    }

    if ($status === 'partial') {
        if (trim((string) ($entry['justification'] ?? '')) === '') {
            $errors[] = $identifier . ': estado partial sin justificación de la brecha.';
        }
    }

    if ($status === 'manual_evidence') {
        $hasEvidence = trim((string) ($entry['evidence'] ?? '')) !== ''
            || (is_array($manualEvidence) && $manualEvidence !== []);
        if (!$hasEvidence) {
            $errors[] = $identifier . ': estado manual_evidence sin referencia de evidencia.';
        }
    }

    if (in_array($status, ['pending_test', 'pending_implementation', 'not_applicable'], true)) {
        if (trim((string) ($entry['justification'] ?? '')) === '') {
            $errors[] = $identifier . ': estado ' . $status . ' sin justificación.';
        }
    }
}

$totalExecuted = $results === null ? 0 : count($results);
$totalPassed = 0;
$totalFailed = 0;
if ($results !== null) {
    foreach ($results as $testResult) {
        if (($testResult['status'] ?? '') === 'PASS') {
            $totalPassed++;
        } else {
            $totalFailed++;
        }
    }
}

echo "-- Ejecución evaluada --\n";
echo '  Run ID: ' . ($resultsMeta['run_id'] !== '' ? $resultsMeta['run_id'] : '(ausente)') . "\n";
echo '  Generado: ' . ($resultsMeta['generated_at'] !== '' ? $resultsMeta['generated_at'] : '(ausente)');
if ($resultsMeta['age_seconds'] !== null) {
    echo ' | antigüedad: ' . $resultsMeta['age_seconds'] . ' s';
}
echo "\n";
echo '  Pruebas registradas: ' . $totalExecuted . ' | PASS: ' . $totalPassed . ' | FAIL: ' . $totalFailed . "\n\n";

echo "-- Cobertura real --\n";
echo '  Automatizado: ' . count($statusGroups['automated']) . ' (' . implode(', ', $statusGroups['automated']) . ")\n";
echo '  Parcial: ' . count($statusGroups['partial']) . ' (' . implode(', ', $statusGroups['partial']) . ")\n";
echo '  Evidencia manual histórica: ' . count($statusGroups['manual_evidence']);
if ($statusGroups['manual_evidence'] !== []) {
    echo ' (' . implode(', ', $statusGroups['manual_evidence']) . ')';
}
echo "\n";
echo '  Evidencia manual complementaria: ' . count($manualEvidenceIds);
if ($manualEvidenceIds !== []) {
    echo ' (' . implode(', ', array_keys($manualEvidenceIds)) . ')';
}
echo "\n\n";

echo "-- Pendientes declarados --\n";
echo '  Pendiente de prueba: ' . count($statusGroups['pending_test']);
if ($statusGroups['pending_test'] !== []) {
    echo ' (' . implode(', ', $statusGroups['pending_test']) . ')';
}
echo "\n";
echo '  Pendiente de implementación: ' . count($statusGroups['pending_implementation']);
if ($statusGroups['pending_implementation'] !== []) {
    echo ' (' . implode(', ', $statusGroups['pending_implementation']) . ')';
}
echo "\n";
echo '  No aplicable: ' . count($statusGroups['not_applicable']);
if ($statusGroups['not_applicable'] !== []) {
    echo ' (' . implode(', ', $statusGroups['not_applicable']) . ')';
}
echo "\n\n";

echo '  Pruebas usadas por el mapa: ' . count($executedIds) . "\n\n";

if ($errors !== []) {
    echo "-- Errores de trazabilidad --\n";
    foreach ($errors as $error) {
        echo '  - ' . $error . "\n";
    }
    echo "\nResultado: FAIL\n";
    exit(1);
}

echo "Resultado: PASS estructural\n";
echo "Nota: un PASS de trazabilidad no demuestra cobertura funcional completa; las brechas declaradas siguen abiertas.\n";
exit(0);
