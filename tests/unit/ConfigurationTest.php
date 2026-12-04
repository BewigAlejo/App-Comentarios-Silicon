<?php

function run_config_child(array $environment, string $code): array
{
    $command = [PHP_BINARY, '-d', 'display_errors=1', '-r', $code];
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $process = proc_open($command, $descriptors, $pipes, TEST_ROOT, $environment);
    if (!is_resource($process)) {
        throw new RuntimeException('No se pudo iniciar el proceso PHP hijo');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return ['stdout' => $stdout, 'stderr' => $stderr, 'exit_code' => $exitCode];
}

function base_test_environment(): array
{
    $environment = [];

    foreach (['SystemRoot', 'SYSTEMROOT', 'TEMP', 'TMP', 'COMSPEC', 'PATHEXT', 'WINDIR'] as $name) {
        $value = getenv($name);
        if ($value !== false) {
            $environment[$name] = $value;
        }
    }

    return $environment;
}

function config_child_code(): string
{
    $configPath = var_export(TEST_ROOT . '/config.php', true);

    return 'require ' . $configPath . ';'
        . 'echo json_encode(['
        . '"host" => DB_HOST,'
        . '"name" => DB_NAME,'
        . '"user" => DB_USER,'
        . '"pass" => DB_PASS'
        . '], JSON_UNESCAPED_UNICODE);';
}

test_case(
    'CFG-001',
    'SEC-004',
    'Configuración mediante variables de entorno sintéticas',
    'DB_HOST, DB_NAME, DB_USER y DB_PASS sintéticos',
    'config.php carga exactamente los valores del entorno',
    function (): void {
        $environment = base_test_environment() + [
            'DB_HOST' => '127.0.0.1',
            'DB_NAME' => 'app_comentarios_sintetica',
            'DB_USER' => 'usuario_sintetico',
            'DB_PASS' => 'clave_sintetica_no_real',
        ];

        $result = run_config_child($environment, config_child_code());
        assert_same(0, $result['exit_code'], 'La configuración completa debe cargar sin error');
        $data = json_decode($result['stdout'], true);
        assert_true(is_array($data), 'La salida del proceso hijo debe ser JSON válido');
        assert_same('127.0.0.1', $data['host']);
        assert_same('app_comentarios_sintetica', $data['name']);
        assert_same('usuario_sintetico', $data['user']);
        assert_same('clave_sintetica_no_real', $data['pass']);
    }
);

test_case(
    'CFG-002',
    'SEC-004',
    'Rechazo controlado de configuración incompleta',
    'variables obligatorias sin DB_NAME',
    'salida distinta de cero y error controlado que nombra DB_NAME',
    function (): void {
        $environment = base_test_environment() + [
            'DB_HOST' => '127.0.0.1',
            'DB_USER' => 'usuario_sintetico',
            'DB_PASS' => 'clave_sintetica_no_real',
        ];

        $result = run_config_child($environment, config_child_code());
        assert_same(1, $result['exit_code'], 'La configuración incompleta debe terminar con código 1');
        assert_true(
            strpos($result['stderr'], 'DB_NAME') !== false,
            'El error debe identificar la variable faltante DB_NAME'
        );
        assert_true(
            stripos($result['stderr'], 'incompleta') !== false,
            'El error debe indicar configuración incompleta'
        );
        assert_same('', trim($result['stdout']), 'No debe producirse salida de configuración válida');
    }
);

test_case(
    'CFG-003',
    'SEC-004',
    'Ausencia de valores privilegiados predeterminados',
    'config.php y .env.example sin credenciales reales',
    'DB_USER obligatorio, DB_PASS vacío por defecto y sin usuario root embebido',
    function (): void {
        $source = file_get_contents(TEST_ROOT . '/config.php');
        assert_true(is_string($source), 'Debe poder leerse config.php');
        assert_false((bool) preg_match("/['\"]root['\"]/i", $source), 'No debe existir un usuario root embebido');
        assert_true(
            strpos($source, "app_config_required('DB_USER')") !== false,
            'DB_USER debe ser obligatorio'
        );
        assert_true(
            strpos($source, "app_config_optional('DB_PASS')") !== false,
            'DB_PASS debe ser opcional, sin valor privilegiado por defecto'
        );

        $envExample = file_get_contents(TEST_ROOT . '/.env.example');
        assert_true(is_string($envExample), 'Debe poder leerse .env.example');
        assert_true((bool) preg_match('/^DB_USER=\s*$/m', $envExample), 'DB_USER debe estar vacío en la plantilla');
        assert_true((bool) preg_match('/^DB_PASS=\s*$/m', $envExample), 'DB_PASS debe estar vacío en la plantilla');

        $environment = base_test_environment() + [
            'DB_HOST' => '127.0.0.1',
            'DB_NAME' => 'app_comentarios_sintetica',
            'DB_USER' => 'usuario_sintetico',
        ];

        $result = run_config_child($environment, config_child_code());
        assert_same(0, $result['exit_code'], 'La ausencia de DB_PASS no debe impedir la carga');
        $data = json_decode($result['stdout'], true);
        assert_true(is_array($data), 'La salida del proceso hijo debe ser JSON válido');
        assert_same('', $data['pass'], 'DB_PASS debe quedar vacío cuando no se define');
    }
);
