<?php

function workflow_source(): string
{
    $source = file_get_contents(TEST_ROOT . '/.github/workflows/ci.yml');
    assert_true(is_string($source), 'Debe poder leerse el workflow de CI');

    return str_replace(["\r\n", "\r"], "\n", $source);
}

function assert_workflow_contains(string $needle, string $source, string $message): void
{
    assert_true(strpos($source, $needle) !== false, $message);
}

function assert_workflow_not_contains(string $needle, string $source, string $message): void
{
    assert_true(strpos($source, $needle) === false, $message);
}

test_case(
    'WF-001',
    'SEC-004',
    'Job de secretos con Gitleaks fijado y bloqueante',
    'workflow vigente',
    'Gitleaks 8.30.1 con checksum, historial completo, árbol candidato y redacción',
    function (): void {
        $source = workflow_source();
        assert_workflow_contains('secrets:', $source, 'Debe existir el job secrets');
        assert_workflow_contains('fetch-depth: 0', $source, 'El historial disponible debe descargarse completo');
        assert_workflow_contains('GITLEAKS_VERSION: "8.30.1"', $source, 'Debe fijarse Gitleaks 8.30.1');
        assert_workflow_contains(
            '551f6fc83ea457d62a0d98237cbad105af8d557003051f41f3e7ca7b3f2470eb',
            $source,
            'Debe verificarse el checksum oficial del binario Linux x64'
        );
        assert_workflow_contains(' git . --no-banner', $source, 'Debe escanearse el historial con gitleaks git');
        assert_workflow_contains(' dir . --no-banner', $source, 'Debe escanearse el árbol con gitleaks dir');
        assert_workflow_contains('--redact', $source, 'Los hallazgos deben redactarse');
        assert_workflow_contains('--exit-code 1', $source, 'Los hallazgos deben bloquear el job');
        assert_workflow_not_contains('continue-on-error', $source, 'No debe ocultarse ningún fallo');
    }
);

test_case(
    'WF-002',
    'SEC-006',
    'Dependency Review y detección de manifiestos de aplicación',
    'workflow vigente',
    'Dependency Review fijado por SHA, umbral high y control de manifiestos',
    function (): void {
        $source = workflow_source();
        assert_workflow_contains('dependencies:', $source, 'Debe existir el job dependencies');
        assert_workflow_contains(
            'actions/dependency-review-action@bbc44d14a204704ccc493733616cd1e93a0321ec',
            $source,
            'Dependency Review v5.0.1 debe estar fijado por SHA completo'
        );
        assert_workflow_contains('fail-on-severity: high', $source, 'Debe bloquear severidad high y critical');
        assert_workflow_contains('pull-requests: read', $source, 'Dependency Review requiere lectura de PR');
        assert_workflow_contains(
            "if: github.event_name == 'pull_request'",
            $source,
            'Dependency Review solo debe ejecutarse para pull requests'
        );
        assert_workflow_contains('composer.json', $source, 'Debe detectarse composer.json');
        assert_workflow_contains('package.json', $source, 'Debe detectarse package.json');
        assert_workflow_not_contains('hashFiles(', $source, 'No debe usarse hashFiles como condición de job');
    }
);

test_case(
    'WF-003',
    'SEC-006',
    'Acciones de GitHub fijadas por SHA completo',
    'todas las líneas uses del workflow',
    'Cada acción remota usa una referencia SHA de 40 caracteres',
    function (): void {
        $source = workflow_source();
        preg_match_all('/^\s*uses:\s*([^\s#]+)/m', $source, $matches);
        assert_true($matches[1] !== [], 'El workflow debe declarar acciones remotas');

        foreach ($matches[1] as $reference) {
            assert_true(
                (bool) preg_match('/@[0-9a-f]{40}$/', $reference),
                'La acción no está fijada por SHA completo: ' . $reference
            );
        }
    }
);

test_case(
    'WF-004',
    'SEC-004, SEC-006',
    'Auditoría semanal y ejecución manual',
    'workflow vigente',
    'Cron lunes 06:00 UTC y workflow_dispatch, conservando pull_request y push',
    function (): void {
        $source = workflow_source();
        assert_workflow_contains('schedule:', $source, 'Debe existir el disparador schedule');
        assert_workflow_contains('cron: "0 6 * * 1"', $source, 'El cron debe ser lunes a las 06:00 UTC');
        assert_workflow_contains('workflow_dispatch:', $source, 'Debe existir ejecución manual');
        assert_workflow_contains('pull_request:', $source, 'Debe conservarse pull_request');
        assert_workflow_contains('push:', $source, 'Debe conservarse push');
    }
);

test_case(
    'WF-005',
    'SEC-001',
    'Job SAST con Semgrep fijado y bloqueante',
    'workflow vigente',
    'Semgrep 1.188.0 con digest, reglas de seguridad, --error y métricas desactivadas',
    function (): void {
        $source = workflow_source();
        assert_workflow_contains('sast:', $source, 'Debe existir el job sast');
        assert_workflow_contains(
            'semgrep/semgrep:1.188.0@sha256:6b9720fe4840fd9469f9189ce61a8cfa5ff6200c786e7ef5a822c3ec58f880c8',
            $source,
            'La imagen oficial de Semgrep debe fijarse por versión y digest'
        );
        assert_workflow_contains('--config p/php', $source, 'Debe analizarse PHP');
        assert_workflow_contains('--config p/javascript', $source, 'Debe analizarse JavaScript');
        assert_workflow_contains('--config p/sql-injection', $source, 'Deben incluirse reglas SQLi');
        assert_workflow_contains('--config p/xss', $source, 'Deben incluirse reglas XSS');
        assert_workflow_contains('--config p/owasp-top-ten', $source, 'Deben incluirse patrones OWASP');
        assert_workflow_contains('--error', $source, 'Los hallazgos deben bloquear el job');
        assert_workflow_contains('--metrics=off', $source, 'Las métricas deben desactivarse');
        assert_workflow_contains('--disable-version-check', $source, 'Debe desactivarse el version check');
    }
);
