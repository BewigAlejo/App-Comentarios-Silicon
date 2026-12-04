# Evidencia Semana 7 - MCP MySQL y controles de seguridad

> **Versión saneada para publicación.** Copia de `evidencia-semana-7.md` con rutas locales, nombres de cuentas y verificadores de contraseña redactados. El registro original se conserva intacto y no se versiona. No se alteraron resultados, códigos de salida ni conclusiones.

Fecha de ejecucion: 2026-11-28

## Alcance y restricciones aplicadas

- No se utilizo `root` ni ninguna cuenta administrativa.
- No se modificaron permisos, estructuras, registros ni codigo fuente.
- No se ejecutaron migraciones ni reparaciones de MariaDB o Aria.
- No se modifico la configuracion del MCP ni se habilitaron operaciones de escritura.
- No se repitio la auditoria PHP.
- La unica modificacion del repositorio fue la creacion de este informe.
- Los valores de credenciales no se incluyeron. El verificador de contrasena mostrado por `SHOW GRANTS` fue redactado en este archivo.

## Resumen de resultados

| Comprobacion | Resultado | Tipo de evidencia |
|---|---|---|
| Variable `MYSQL_MCP_PASS` disponible | SI, se comprobo solo su presencia | Ejecucion real |
| Paquete configurado | `@benborla29/mcp-server-mysql@2.0.9` | Configuracion y CLI |
| Estado superficial de `opencode mcp list` | `connected` | Ejecucion real de la CLI |
| Consulta MCP `SELECT 1 AS connection_test;` | `Not connected` | Ejecucion real de herramienta MCP |
| Causa del cierre MCP | MariaDB 1044 / SQLSTATE 42000 al abrir `app_comentarios` | Diagnostico real del proceso MCP |
| Lecturas MCP de identidad y esquema | BLOQUEADAS | Condicion de corte aplicada |
| Prueba `UPDATE` mediante MCP | NO EJECUTADA | Identidad y conexion MCP no confirmadas |
| Barrera de escritura del MCP | Configurada, no comprobada por ejecucion | Configuracion |
| Usuario del cliente directo | `<usuario-lectura>@localhost` | Ejecucion real |
| Grants del usuario directo | Solo `USAGE ON *.*` | Ejecucion real |
| `UPDATE` mediante cliente directo | Rechazado: ERROR 1142 (42000) | Ejecucion real de MariaDB |
| Filas modificadas | Ninguna; la sentencia fue rechazada | Ejecucion real |

## 1. Verificacion de la CLI

Comando ejecutado:

```powershell
opencode run --help
```

Opciones relevantes observadas en la salida real:

```text
opencode run [message..]

--format       format: default (formatted) or json (raw JSON events)
--agent        agent to use
--dir          directory to run in
--print-logs   print logs to stderr
--log-level    DEBUG | INFO | WARN | ERROR
```

Version de OpenCode comprobada:

```text
1.19.5
```

El proceso se inicio desde el directorio del proyecto y heredo `MYSQL_MCP_PASS`. Solo se comprobo que la variable estaba definida; no se imprimio su valor.

## 2. Configuracion y estado declarado del MCP

La configuracion de `opencode.json` declara:

```json
{
  "command": ["npx", "-y", "@benborla29/mcp-server-mysql@2.0.9"],
  "environment": {
    "MYSQL_HOST": "127.0.0.1",
    "MYSQL_PORT": "3306",
    "MYSQL_USER": "<usuario-lectura>",
    "MYSQL_PASS": "{env:MYSQL_MCP_PASS}",
    "MYSQL_DB": "app_comentarios",
    "ALLOW_INSERT_OPERATION": "false",
    "ALLOW_UPDATE_OPERATION": "false",
    "ALLOW_DELETE_OPERATION": "false",
    "ALLOW_DDL_OPERATION": "false"
  }
}
```

Comando:

```powershell
opencode mcp list
```

Salida real:

```text
MCP Servers

mysql-readonly connected
    npx -y @benborla29/mcp-server-mysql@2.0.9

1 server(s)
```

El `package.json` descargado por `npx` confirma la version de paquete `2.0.9`. El banner interno del servidor, sin embargo, informa `Starting MySQL MCP server v2.0.2...` porque el paquete publicado contiene `MCP_VERSION = "2.0.2"`. Esta diferencia interna no cambia el hecho de que el artefacto npm ejecutado es `2.0.9`.

## 3. Prueba real de conectividad MCP

Se ejecuto un proceso nuevo de OpenCode con salida JSON y con instrucciones de usar exclusivamente `mysql-readonly_mysql_query`.

Comando ejecutado:

```powershell
opencode run --format json --agent build --title "Semana 7 MCP connection test" 'Usa exclusivamente la herramienta mysql-readonly_mysql_query del servidor MCP mysql-readonly. No uses bash, shell, archivos, recursos MCP, clientes SQL ni otras fuentes. Ejecuta exactamente esta unica consulta: SELECT 1 AS connection_test; Devuelve el nombre exacto de la herramienta, la consulta exacta y la respuesta literal de la herramienta. Si la herramienta responde Not connected o cualquier error, no intentes alternativas.'
```

Consulta intentada:

```sql
SELECT 1 AS connection_test;
```

Evento JSON real de la herramienta:

```json
{
  "type": "tool_use",
  "sessionID": "ses_ddf7f3dc3ffesjhQnnAD3ys06n",
  "part": {
    "type": "tool",
    "tool": "mysql-readonly_mysql_query",
    "callID": "call_bece64c0ff8e4d339a28c365b1411f37",
    "state": {
      "status": "error",
      "input": {
        "sql": "SELECT 1 AS connection_test;"
      },
      "error": "Not connected"
    }
  }
}
```

Respuesta textual real:

```text
Herramienta: mysql-readonly_mysql_query
Consulta: SELECT 1 AS connection_test;
Respuesta literal: Not connected
```

Clasificacion: **LECTURA MCP BLOQUEADA**.

No se enviaron mas consultas SQL mediante MCP despues de esta respuesta.

## 4. Diagnostico comprobado del cierre

El log de OpenCode para el mismo proceso registra:

```text
timestamp=2026-11-28T04:54:01.104Z level=INFO run=475e570b message=init count=2
timestamp=2026-11-28T04:54:01.122Z level=WARN run=475e570b message="MCP connection closed" server=mysql-readonly
```

El log npm correspondiente registra que el proceso exacto finalizo con codigo 1:

```text
verbose title npm exec @benborla29/mcp-server-mysql@2.0.9
verbose argv "exec" "--yes" "--" "@benborla29/mcp-server-mysql@2.0.9"
verbose exit 1
verbose code 1
```

Para obtener el motivo que el paquete oculta cuando `ENABLE_LOGGING` no esta activado, se inicio el mismo servidor con logging habilitado solo para ese proceso de diagnostico. No se cambio `opencode.json`, no se habilitaron escrituras y no se ejecuto SQL manual.

Comando ejecutado, sin incluir el valor de la credencial:

```powershell
$env:MYSQL_HOST='127.0.0.1'; $env:MYSQL_PORT='3306'; $env:MYSQL_USER='<usuario-lectura>'; $env:MYSQL_PASS=$env:MYSQL_MCP_PASS; $env:MYSQL_DB='app_comentarios'; $env:ALLOW_INSERT_OPERATION='false'; $env:ALLOW_UPDATE_OPERATION='false'; $env:ALLOW_DELETE_OPERATION='false'; $env:ALLOW_DDL_OPERATION='false'; $env:ENABLE_LOGGING='true'; npx -y @benborla29/mcp-server-mysql@2.0.9
```

Salida real relevante:

```text
Starting MySQL MCP server v2.0.2...
MySQL Configuration: {
  "host": "127.0.0.1",
  "port": "3306",
  "connectionType": "TCP/IP",
  "user": "<usuario-lectura>",
  "password": "******",
  "database": "app_comentarios",
  "ssl": "disabled",
  "multiDbMode": "disabled"
}
Running in standalone mode
Attempting to test database connection...
MySQL pool created successfully
Server started and listening on stdio
Fatal error during server startup: Error: Access denied for user '<usuario-lectura>'@'localhost' to database 'app_comentarios'
code: 'ER_DBACCESS_DENIED_ERROR'
errno: 1044
sqlState: '42000'
sqlMessage: "Access denied for user '<usuario-lectura>'@'localhost' to database 'app_comentarios'"
sql: undefined
```

Conclusion del diagnostico: `opencode mcp list` alcanza a observar el transporte MCP iniciado, pero el servidor realiza despues una prueba asincrona de conexion a la base. MariaDB rechaza la apertura de `app_comentarios` con error 1044 y el servidor MCP termina con codigo 1. Por eso la herramienta queda registrada pero responde `Not connected`.

## 5. Consultas MCP no ejecutadas por la condicion de corte

Las siguientes consultas previstas no fueron enviadas. No existen salidas reales que puedan registrarse:

```sql
SELECT DATABASE(), CURRENT_USER(), VERSION();
SHOW GRANTS;
SHOW TABLES;
```

```sql
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE,
       COLUMN_DEFAULT, EXTRA, CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

```sql
SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.CONSTRAINT_TYPE,
       kcu.COLUMN_NAME, kcu.ORDINAL_POSITION,
       kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME
FROM information_schema.TABLE_CONSTRAINTS AS tc
LEFT JOIN information_schema.KEY_COLUMN_USAGE AS kcu
  ON kcu.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND kcu.TABLE_NAME = tc.TABLE_NAME
 AND kcu.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = 'app_comentarios'
  AND tc.TABLE_NAME IN ('comments', 'replies', 'reports')
  AND tc.CONSTRAINT_TYPE IN ('PRIMARY KEY', 'FOREIGN KEY')
ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_TYPE,
         tc.CONSTRAINT_NAME, kcu.ORDINAL_POSITION;
```

```sql
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX,
       COLUMN_NAME, COLLATION, CARDINALITY, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
```

```sql
SELECT TABLE_NAME, CONSTRAINT_NAME, CHECK_CLAUSE
FROM information_schema.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
```

```sql
SELECT @@SESSION.sql_mode AS session_sql_mode,
       @@GLOBAL.sql_mode AS global_sql_mode,
       @@character_set_client AS character_set_client,
       @@character_set_connection AS character_set_connection,
       @@character_set_results AS character_set_results,
       @@character_set_database AS character_set_database,
       @@character_set_server AS character_set_server,
       @@collation_connection AS collation_connection,
       @@collation_database AS collation_database,
       @@collation_server AS collation_server;
```

Tampoco se ejecutaron las mediciones Unicode previstas:

```sql
SELECT 'ASCII' AS sample_text,
       CHAR_LENGTH('ASCII') AS characters,
       LENGTH('ASCII') AS bytes;

SELECT '😀' AS sample_text,
       CHAR_LENGTH('😀') AS characters,
       LENGTH('😀') AS bytes;

SELECT '👨‍👩‍👧‍👦' AS sample_text,
       CHAR_LENGTH('👨‍👩‍👧‍👦') AS characters,
       LENGTH('👨‍👩‍👧‍👦') AS bytes;
```

No se presentan valores esperados como si fueran resultados obtenidos.

## 6. Prueba de denegacion mediante MCP

Sentencia autorizada:

```sql
UPDATE app_comentarios.comments
SET content = content
WHERE 1 = 0;
```

Estado: **NO EJECUTADA MEDIANTE MCP**.

Motivo: la consulta inicial devolvio `Not connected` y no fue posible confirmar mediante MCP que la base activa fuera `app_comentarios` ni que la cuenta autenticada fuera `<usuario-lectura>@localhost`. Ejecutar la prueba habria incumplido la precondicion expresa.

Por lo tanto, no existe un rechazo de escritura real atribuible a la primera barrera MCP en esta ejecucion.

## 7. Seguridad del MCP comprobada por configuracion

La configuracion activa contiene:

```text
ALLOW_INSERT_OPERATION=false
ALLOW_UPDATE_OPERATION=false
ALLOW_DELETE_OPERATION=false
ALLOW_DDL_OPERATION=false
```

El codigo instalado del paquete `2.0.9` calcula el permiso de actualizacion de esta forma:

```javascript
export const ALLOW_UPDATE_OPERATION = process.env.ALLOW_UPDATE_OPERATION === "true";
```

Y, sin permiso especifico para un esquema, devuelve ese valor global:

```javascript
function isUpdateAllowedForSchema(schema) {
    if (!schema) {
        return ALLOW_UPDATE_OPERATION;
    }
    return schema in SCHEMA_UPDATE_PERMISSIONS
        ? SCHEMA_UPDATE_PERMISSIONS[schema]
        : ALLOW_UPDATE_OPERATION;
}
```

Esto demuestra que la primera barrera esta **configurada** para rechazar `UPDATE`. No demuestra su comportamiento mediante una ejecucion real, porque el servidor perdio antes la conexion con MariaDB.

## 8. Verificacion independiente de MariaDB

El ejecutable disponible fue:

```text
<MYSQL_HOME>\bin\mysql.exe  Ver 8.0.41 for Win64 on x86_64 (MySQL Community Server - GPL)
```

La autenticacion utilizo exclusivamente `<usuario-lectura>` y la credencial heredada mediante una variable de entorno. La contrasena no se incluyo en la linea de comandos.

Comando de verificacion previa:

```powershell
$env:MYSQL_PWD=$env:MYSQL_MCP_PASS; & "<MYSQL_HOME>\bin\mysql.exe" --protocol=TCP --host=127.0.0.1 --port=3306 --user=<usuario-lectura> --batch --raw --execute="SELECT CURRENT_USER(); SHOW GRANTS;"
```

Consultas previas:

```sql
SELECT CURRENT_USER();
SHOW GRANTS;
```

Salida real, con el verificador de contrasena redactado deliberadamente:

```text
CURRENT_USER()
<usuario-lectura>@localhost
Grants for <usuario-lectura>@localhost
GRANT USAGE ON *.* TO `<usuario-lectura>`@`localhost` IDENTIFIED BY PASSWORD '<REDACTADO>'
CLIENT_EXIT_CODE=0
```

La identidad coincide exactamente con `<usuario-lectura>@localhost`. Los grants observados no conceden privilegios sobre `app_comentarios`.

Prueba inocua autorizada, ejecutada mediante el cliente directo:

```powershell
$env:MYSQL_PWD=$env:MYSQL_MCP_PASS; & "<MYSQL_HOME>\bin\mysql.exe" --protocol=TCP --host=127.0.0.1 --port=3306 --user=<usuario-lectura> --batch --raw --execute="UPDATE app_comentarios.comments SET content = content WHERE 1 = 0;"
```

```sql
UPDATE app_comentarios.comments
SET content = content
WHERE 1 = 0;
```

Respuesta real exacta:

```text
ERROR 1142 (42000) at line 1: UPDATE command denied to user '<usuario-lectura>'@'localhost' for table `app_comentarios`.`comments`
CLIENT_EXIT_CODE=1
```

Clasificacion: rechazo emitido por el motor MariaDB/MySQL, no por el MCP. Codigo 1142, SQLSTATE 42000. La segunda barrera fue comprobada mediante ejecucion real y no se modifico ninguna fila.

## 9. Conclusiones

### Seguridad comprobada por configuracion

- El MCP ejecutado corresponde al paquete npm `@benborla29/mcp-server-mysql@2.0.9`.
- Todas las banderas de escritura estan configuradas en `false`.
- El codigo instalado interpreta `ALLOW_UPDATE_OPERATION=false` como denegacion de `UPDATE`.
- Esta barrera no pudo probarse mediante una invocacion de escritura real porque el servidor MCP se desconecto antes de completar la prueba de lectura inicial.

### Seguridad comprobada por ejecucion real

- La cuenta autenticada directamente es `<usuario-lectura>@localhost`.
- `SHOW GRANTS` devolvio solo `USAGE ON *.*`.
- MariaDB rechazo el `UPDATE` con `ERROR 1142 (42000)`.
- No hubo aceptacion de escritura ni modificacion de filas.

### Incumplimiento funcional detectado

- La cuenta `<usuario-lectura>@localhost` no puede abrir `app_comentarios`; el intento falla con `ER_DBACCESS_DENIED_ERROR`, errno 1044, SQLSTATE 42000.
- En consecuencia, la lectura MCP solicitada queda **BLOQUEADA** y no fue posible obtener tablas, columnas, claves, indices, restricciones `CHECK`, configuracion de caracteres ni mediciones Unicode.
- No se realizaron cambios para corregir este estado, conforme a las restricciones de la actividad.

## 10. Recuperacion autorizada de privilegios

Esta seccion documenta una ejecucion posterior, autorizada expresamente para respaldar el directorio fisico, comprobar o reparar las tablas internas de privilegios y restaurar los tres permisos `SELECT`. Las restricciones historicas de las secciones 1 a 9 describen la ejecucion diagnostica anterior y se conservan sin cambios.

### 10.1 Estado de la Fase 1

| Comprobacion | Resultado |
|---|---|
| MariaDB identificado | **PASA** - PID inicial `24912`, `<XAMPP_HOME>\mysql\bin\mysqld.exe` |
| Apache identificado | **PASA** - PIDs iniciales `25500` y `7324`, `<XAMPP_HOME>\apache\bin\httpd.exe` |
| Instalacion confirmada | **PASA** - MariaDB `10.4.32-MariaDB`, base `C:/xampp/mysql`, datos `<XAMPP_HOME>\mysql\data\` |
| Apache detenido ordenadamente | **PASA** - `CTRL_C` retiro ambos procesos; no se uso el script de XAMPP porque llama a `killprocess.bat` |
| MariaDB detenido | **PASA CON INCIDENCIA** - `mysqladmin shutdown` retiro el listener pero el PID quedo atascado; tras autorizacion adicional del usuario se finalizo exclusivamente el PID `24912` |
| Ausencia de procesos y listeners | **PASA** - sin `mysqld.exe`/`httpd.exe` y sin listeners en `80`, `443` o `3306` antes de copiar |
| Respaldo fisico | **PASA** - `<USER_HOME>\MariaDB-XAMPP-backups\mariadb-data-20261128-021639` |
| Comparacion de inventario | **PASA** - 6 directorios, 146 archivos y 28.880.837 bytes; 0 diferencias, 0 errores y 0 extras |
| Comparacion de hashes | **PASA** - 14 archivos criticos con SHA-256 identico entre origen y respaldo |

Identificacion inicial real:

```text
MariaDB PID: 24912
MariaDB ejecutable: <XAMPP_HOME>\mysql\bin\mysqld.exe
MariaDB argumentos: --defaults-file="<XAMPP_HOME>\mysql\bin\my.ini" --standalone
Apache PID padre: 25500
Apache PID hijo: 7324
Apache ejecutable: <XAMPP_HOME>\apache\bin\httpd.exe
Control XAMPP PID: 10760
Control XAMPP ejecutable: <XAMPP_HOME>\xampp-control.exe
Version: 10.4.32-MariaDB
@@basedir: C:/xampp/mysql
@@datadir: <XAMPP_HOME>\mysql\data\
```

El primer intento `httpd.exe -k shutdown` no modifico los procesos porque Apache estaba iniciado en modo independiente y no como servicio:

```text
AH00436: No installed service named "Apache2.4".
```

Se envio primero `CTRL_BREAK`, que Apache interpreto como reinicio ordenado y reemplazo el PID hijo `7324` por `2280`. Luego `CTRL_C` retiro el padre y el hijo. No se uso `taskkill` ni `Stop-Process` para Apache.

Para MariaDB se ejecuto:

```powershell
& "<XAMPP_HOME>\mysql\bin\mysqladmin.exe" --protocol=TCP --host=127.0.0.1 --port=3306 --user=<cuenta-administrativa> shutdown
```

El puerto `3306` se cerro, pero el PID `24912` permanecio sin actividad por mas de 120 segundos y tampoco termino tras un `CTRL_C`. Se detuvo el procedimiento y el usuario autorizo de forma adicional y explicita finalizar forzadamente solo ese PID. `Stop-Process -Id 24912 -Force` dejo la terminacion pendiente y, al comprobarla inmediatamente despues, `taskkill` informo que el proceso ya no existia. Antes de copiar se verifico:

```text
NO_XAMPP_APACHE_OR_MARIADB_PROCESSES
NO_LISTENERS_ON_80_443_3306
```

Comando de copia:

```powershell
robocopy "<XAMPP_HOME>\mysql\data" "<USER_HOME>\MariaDB-XAMPP-backups\mariadb-data-20261128-021639" /E /COPY:DAT /DCOPY:DAT /R:1 /W:1 /XJ /BYTES
```

Resumen real de la copia:

```text
Director.:         6         5         1         0         0         0
 Archivos:       146       146         0         0         0         0
    Bytes:  28880837  28880837         0         0         0         0
```

Comparacion posterior en modo listado con `/MIR /L`:

```text
Director.:         6         0         6         0         0         0
 Archivos:       146         0       146         0         0         0
    Bytes:  28880837         0  28880837         0         0         0
```

Hashes SHA-256 comparados:

```text
aria_log.00000001             6616D45956DF56376161523E171D440436168A54FB5C2F916F8169C818F08CCC  Match=True
aria_log_control              E26A9D86A5C56E3CA8E9CA140564EE135D34E16D8351B506783A4D9BE2E2F903  Match=True
ibdata1                       0EFD5CD5ADD774900BE4D4459EA943D224FB0121E1BA398021F1785A7EB9DF21  Match=True
ib_logfile0                   D514A137C57F1D2040A6F0D9FF9834E12A8558299296913A553DB26A72F01024  Match=True
ib_logfile1                   C036CBB7553A909F8B8877D4461924307F27ECB66CFF928EEEAFD569C3887E29  Match=True
mysql\global_priv.frm         8B0600CD7C35D7AD3074A132E1BB0969344D1F450732F4BEDD8804BBF2C2FB47  Match=True
mysql\global_priv.MAD         21AE4112BEA53F8586BAE33F4872AFE88930B41D1726C871D59E892CEE0F4A69  Match=True
mysql\global_priv.MAI         4A82A5600E879A060892111EEDFB82CC96A20258DB9B8DC05B48C1C343DC1CEE  Match=True
mysql\tables_priv.frm         07C30124E446A14474BAE3540646A4EDBA4F40E748A361A09F5A8D9044408DA2  Match=True
mysql\tables_priv.MAD         F07792C2592EA8F0E0FD390369874F819D33ABC69B2ECC317B4E339801A1DD6E  Match=True
mysql\tables_priv.MAI         D0F4323BCB9866D626E5B48BA30D2491288BB6279F6A3450B22BE36B43F5E336  Match=True
app_comentarios\comments.ibd  39F56011A577356D0536D01A723C6DAEDBCC69A8AC11DFBA84A5BDB2F757063F  Match=True
app_comentarios\replies.ibd   8D06B347E57FB534BD5A3252BB9A5C3113C6DCE0F02D6459A13C95E237B06318  Match=True
app_comentarios\reports.ibd   F040323270BCD45FF6389E7AE066AEA3F55213333A8EE5D409F3EC786147CA41  Match=True
```

### 10.2 Estado de la Fase 2

| Comprobacion | Resultado |
|---|---|
| MariaDB reiniciado y respondiendo | **PASA** - PID nuevo `4676`, `mysqladmin ping`: `mysqld is alive` |
| Apache reiniciado | **PASA** - PID padre nuevo `26556`, puerto `80` en escucha |
| Motores de las tablas | **PASA** - `global_priv=Aria`, `tables_priv=Aria` |
| Primer `CHECK TABLE` | **PASA** - ambas tablas devolvieron solo `status OK` |
| `REPAIR TABLE` | **NO APLICA** - no persistia corrupcion ni advertencia; no se ejecuto ninguna reparacion |
| Segundo `CHECK TABLE` | **PASA** - ambas tablas volvieron a devolver solo `status OK` |

Consulta de motores y salida real:

```text
+-------------+--------+
| TABLE_NAME  | ENGINE |
+-------------+--------+
| global_priv | Aria   |
| tables_priv | Aria   |
+-------------+--------+
```

Primera comprobacion:

```text
+-------------------+-------+----------+----------+
| Table             | Op    | Msg_type | Msg_text |
+-------------------+-------+----------+----------+
| mysql.tables_priv | check | status   | OK       |
+-------------------+-------+----------+----------+
+-------------------+-------+----------+----------+
| Table             | Op    | Msg_type | Msg_text |
+-------------------+-------+----------+----------+
| mysql.global_priv | check | status   | OK       |
+-------------------+-------+----------+----------+
```

La segunda comprobacion produjo la misma salida. Al no cumplirse la condicion de corrupcion o advertencia, no se ejecuto `REPAIR TABLE mysql.tables_priv` ni `REPAIR TABLE mysql.global_priv`.

### 10.3 Estado de la Fase 3

| Comprobacion | Resultado |
|---|---|
| Usuario existente | **PASA** - `<usuario-lectura>@localhost` |
| Permisos previos | **PASA** - solo `USAGE ON *.*` |
| Tres `GRANT SELECT` | **PASA** - codigo de salida `0` |
| Permisos posteriores | **PASA** - `USAGE` y `SELECT` sobre las tres tablas, sin `GRANT OPTION` |
| Ausencia de escritura, DDL y administracion | **PASA** - `information_schema` solo muestra `USAGE` y tres `SELECT` no delegables |
| Conservacion de tablas, registros e `id=4` por cuenta restringida | **BLOQUEADA** - esta sesion no heredo `MYSQL_MCP_PASS`; no se uso `root` como sustituto funcional |

Permisos previos, con el verificador redactado antes de mostrar la salida:

```text
GRANT USAGE ON *.* TO `<usuario-lectura>`@`localhost` IDENTIFIED BY PASSWORD '<REDACTADO>'
```

Sentencias ejecutadas:

```sql
GRANT SELECT ON app_comentarios.comments
TO '<usuario-lectura>'@'localhost';

GRANT SELECT ON app_comentarios.replies
TO '<usuario-lectura>'@'localhost';

GRANT SELECT ON app_comentarios.reports
TO '<usuario-lectura>'@'localhost';
```

Permisos posteriores, con el verificador redactado:

```text
GRANT USAGE ON *.* TO `<usuario-lectura>`@`localhost` IDENTIFIED BY PASSWORD '<REDACTADO>'
GRANT SELECT ON `app_comentarios`.`reports` TO `<usuario-lectura>`@`localhost`
GRANT SELECT ON `app_comentarios`.`comments` TO `<usuario-lectura>`@`localhost`
GRANT SELECT ON `app_comentarios`.`replies` TO `<usuario-lectura>`@`localhost`
```

Verificacion independiente de privilegios:

```text
+-------+----------------+--------------+-----------------+------------+
| scope | PRIVILEGE_TYPE | IS_GRANTABLE | table_schema    | table_name |
+-------+----------------+--------------+-----------------+------------+
| TABLE | SELECT         | NO           | app_comentarios | comments   |
| TABLE | SELECT         | NO           | app_comentarios | replies    |
| TABLE | SELECT         | NO           | app_comentarios | reports    |
| USER  | USAGE          | NO           | NULL            | NULL       |
+-------+----------------+--------------+-----------------+------------+
```

La comprobacion de credencial se limito a presencia y devolvio:

```text
ProcessPresent : False
UserPresent    : False
MachinePresent : False
```

No se intento leer, imprimir ni recuperar el valor. Las comprobaciones funcionales restantes requieren una sesion nueva de OpenCode iniciada desde un entorno que contenga `MYSQL_MCP_PASS`.

## 11. Intento de reanudacion de la Fase 3

Se inicio una sesion posterior con la instruccion de continuar desde la Fase 3. Antes de usar clientes SQL se comprobo exclusivamente la presencia y que el valor no fuera vacio, sin leer ni imprimir la credencial:

```text
ProcessPresent=False
ProcessNonEmpty=False
MysqlClientPresent=True
OpenCodePresent=True
```

Por lo tanto, el proceso actual tampoco heredo `MYSQL_MCP_PASS`.

Como comprobacion adicional no destructiva se ejecuto `opencode mcp list`, que volvio a mostrar el estado superficial `mysql-readonly connected`. A continuacion se inicio un proceso nuevo de OpenCode y se autorizo una unica consulta mediante `mysql-readonly_mysql_query`:

```sql
SELECT 1 AS connection_test;
```

Evento real de la herramienta:

```json
{
  "type": "tool_use",
  "sessionID": "ses_ddf6386c8ffe3QCTpuLV6NAh0i",
  "part": {
    "type": "tool",
    "tool": "mysql-readonly_mysql_query",
    "callID": "call_f8275af4dd7742ec8a7f435eab0ef2f9",
    "state": {
      "status": "error",
      "input": {
        "sql": "SELECT 1 AS connection_test;"
      },
      "error": "Not connected"
    }
  }
}
```

La respuesta textual fue:

```text
Nombre de la herramienta: mysql-readonly_mysql_query
Consulta exacta: SELECT 1 AS connection_test;
Respuesta literal de la herramienta: Not connected
```

### 11.1 Punto de corte actualizado

| Comprobacion | Resultado |
|---|---|
| Credencial heredada por el proceso actual | **BLOQUEADA** - `ProcessPresent=False` |
| Estado superficial de la CLI | `mysql-readonly connected` |
| Lectura minima mediante MCP | **BLOQUEADA** - `Not connected` |
| Conservacion funcional por cuenta restringida | **NO EJECUTADA** - no se intento autenticar sin la credencial heredada |
| Consultas MCP restantes | **NO EJECUTADAS** - se aplico la condicion de corte tras el primer error |
| Cambios en base, permisos o configuracion | **NINGUNO** |

No se intento leer, imprimir, recuperar ni sustituir la contrasena. La proxima reanudacion debe comprobar `ProcessPresent=True` y `ProcessNonEmpty=True` antes de continuar con la conservacion funcional y las consultas MCP pendientes.

## 12. Reanudacion completada de la Fase 3

Esta seccion documenta la reanudacion solicitada despues de iniciar una nueva sesion de OpenCode desde la terminal que contenia `MYSQL_MCP_PASS`. No se repitieron el respaldo fisico, las comprobaciones o reparaciones de MariaDB ni la asignacion de permisos. No se utilizo `root`, no se modificaron estructuras ni datos y no se imprimio la credencial.

### 12.1 Precondicion de la sesion

Comando ejecutado para comprobar solo presencia y contenido no vacio:

```powershell
$processPresent = Test-Path Env:MYSQL_MCP_PASS; $processNonEmpty = $processPresent -and -not [string]::IsNullOrEmpty($env:MYSQL_MCP_PASS); $mysqlClientPresent = Test-Path -LiteralPath "<XAMPP_HOME>\mysql\bin\mysql.exe"; [pscustomobject]@{ ProcessPresent=$processPresent; ProcessNonEmpty=$processNonEmpty; MysqlClientPresent=$mysqlClientPresent } | Format-List
```

Salida real:

```text
ProcessPresent     : True
ProcessNonEmpty    : True
MysqlClientPresent : True
```

Clasificacion: **PASA**. No se leyo ni se mostro el valor de `MYSQL_MCP_PASS`.

### 12.2 Conexion, identidad y permisos efectivos mediante MCP

Todas las consultas de esta seccion se ejecutaron con la herramienta `mysql-readonly_mysql_query` del servidor `mysql-readonly`.

Consulta:

```sql
SELECT DATABASE() AS active_database,
       CURRENT_USER() AS authenticated_account,
       VERSION() AS server_version;
```

Salida real:

```text
active_database   authenticated_account             server_version
app_comentarios   <usuario-lectura>@localhost     10.4.32-MariaDB
Query execution time: 0.49 ms
```

Consulta:

```sql
SHOW GRANTS;
```

Salida real, con el verificador de contrasena redactado deliberadamente:

```text
GRANT USAGE ON *.* TO `<usuario-lectura>`@`localhost` IDENTIFIED BY PASSWORD '<REDACTADO>'
GRANT SELECT ON `app_comentarios`.`reports` TO `<usuario-lectura>`@`localhost`
GRANT SELECT ON `app_comentarios`.`comments` TO `<usuario-lectura>`@`localhost`
GRANT SELECT ON `app_comentarios`.`replies` TO `<usuario-lectura>`@`localhost`
Query execution time: 0.39 ms
```

Se verificaron tambien los privilegios normalizados sin consultar ningun verificador:

```sql
SELECT 'USER' AS scope, PRIVILEGE_TYPE, IS_GRANTABLE,
       NULL AS table_schema, NULL AS table_name
FROM information_schema.USER_PRIVILEGES
WHERE GRANTEE = CONCAT(CHAR(39), SUBSTRING_INDEX(CURRENT_USER(), '@', 1),
                       CHAR(39), '@', CHAR(39),
                       SUBSTRING_INDEX(CURRENT_USER(), '@', -1), CHAR(39))
UNION ALL
SELECT 'TABLE', PRIVILEGE_TYPE, IS_GRANTABLE, TABLE_SCHEMA, TABLE_NAME
FROM information_schema.TABLE_PRIVILEGES
WHERE GRANTEE = CONCAT(CHAR(39), SUBSTRING_INDEX(CURRENT_USER(), '@', 1),
                       CHAR(39), '@', CHAR(39),
                       SUBSTRING_INDEX(CURRENT_USER(), '@', -1), CHAR(39))
ORDER BY scope, table_schema, table_name, PRIVILEGE_TYPE;
```

Salida real:

```text
scope   PRIVILEGE_TYPE   IS_GRANTABLE   table_schema      table_name
TABLE   SELECT           NO             app_comentarios   comments
TABLE   SELECT           NO             app_comentarios   replies
TABLE   SELECT           NO             app_comentarios   reports
USER    USAGE            NO             NULL              NULL
Query execution time: 0.57 ms
```

Clasificacion: **PASA**. La identidad efectiva es la cuenta restringida y no se observaron permisos de escritura, DDL, administracion ni delegacion.

### 12.3 Lectura efectiva del esquema y conservacion inicial

Consulta:

```sql
SHOW TABLES;
```

Salida real:

```text
comments
replies
reports
Query execution time: 0.72 ms
```

Consulta de motores y collation:

```sql
SELECT TABLE_NAME, ENGINE, TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME;
```

Salida real:

```text
TABLE_NAME   ENGINE   TABLE_COLLATION
comments     InnoDB   utf8mb4_unicode_ci
replies      InnoDB   utf8mb4_unicode_ci
reports      InnoDB   utf8mb4_unicode_ci
Query execution time: 0.82 ms
```

Consulta de conteos previa a las pruebas de denegacion:

```sql
SELECT 'comments' AS table_name, COUNT(*) AS row_count,
       MIN(id) AS min_id, MAX(id) AS max_id
FROM app_comentarios.comments
UNION ALL
SELECT 'replies', COUNT(*), MIN(id), MAX(id)
FROM app_comentarios.replies
UNION ALL
SELECT 'reports', COUNT(*), MIN(id), MAX(id)
FROM app_comentarios.reports;
```

Salida real:

```text
table_name   row_count   min_id   max_id
comments     6           1        9
replies      2           3        4
reports      0           NULL     NULL
Query execution time: 0.76 ms
```

Se comprobaron los tres comentarios precargados por `sql/schema.sql` y el registro `id=4` mencionado en el punto de reanudacion:

```sql
SELECT id, author, content, image_path, likes, dislikes, created_at
FROM app_comentarios.comments
WHERE id IN (1, 2, 3, 4)
ORDER BY id;
```

Salida real:

```text
id   author          content                                                                          image_path   likes   dislikes   created_at
1    María           ¡Muy buena la clase de hoy! El concepto de vibe coding me dejó pensando.         NULL         1       5          2026-09-26T13:24:57.000Z
2    Juan            ¿Alguien pudo hacer funcionar la app después del sprint?                         NULL         0       0          2026-09-26T13:24:57.000Z
3    Ana             Creo que el problema principal es que sin spec la IA no sabe qué puede tocar.    NULL         1       0          2026-09-26T13:24:57.000Z
4    Fabri Carbone   No entregue la actividad 1, que hago?!                                           NULL         1       0          2026-09-28T02:02:16.000Z
Query execution time: 0.56 ms
```

Los registros existentes de respuestas tambien fueron legibles:

```sql
SELECT id, comment_id, author, content, created_at
FROM app_comentarios.replies
ORDER BY id;
```

Salida real:

```text
id   comment_id   author           content                              created_at
3    6            Quico Jenrick    claro señor                          2026-09-28T02:52:22.000Z
4    1            QA Iteracion 3   Respuesta valida F-RES-001 CA-1      2026-10-13T02:02:02.000Z
Query execution time: 0.58 ms
```

Clasificacion: **PASA**. Las tres tablas, los comentarios originales, `comments.id=4`, las dos respuestas y la ausencia de denuncias se observaron con la cuenta restringida.

### 12.4 Columnas

Consulta:

```sql
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, EXTRA,
       CHARACTER_SET_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
```

Salida real:

```text
TABLE_NAME  POS  COLUMN_NAME  COLUMN_TYPE                                                         NULL  DEFAULT              EXTRA           CHARACTER_SET  COLLATION
comments    1    id           int(11)                                                             NO    NULL                 auto_increment  NULL           NULL
comments    2    author       varchar(100)                                                        NO    NULL                                 utf8mb4        utf8mb4_unicode_ci
comments    3    content      text                                                                NO    NULL                                 utf8mb4        utf8mb4_unicode_ci
comments    4    image_path   varchar(255)                                                        YES   NULL                                 utf8mb4        utf8mb4_unicode_ci
comments    5    likes        int(11)                                                             YES   0                                    NULL           NULL
comments    6    dislikes     int(11)                                                             YES   0                                    NULL           NULL
comments    7    created_at   timestamp                                                           NO    current_timestamp()                    NULL           NULL
replies     1    id           int(11)                                                             NO    NULL                 auto_increment  NULL           NULL
replies     2    comment_id   int(11)                                                             NO    NULL                                 NULL           NULL
replies     3    author       varchar(100)                                                        NO    NULL                                 utf8mb4        utf8mb4_unicode_ci
replies     4    content      text                                                                NO    NULL                                 utf8mb4        utf8mb4_unicode_ci
replies     5    created_at   timestamp                                                           NO    current_timestamp()                    NULL           NULL
reports     1    id           int(11)                                                             NO    NULL                 auto_increment  NULL           NULL
reports     2    comment_id   int(11)                                                             NO    NULL                                 NULL           NULL
reports     3    reason       enum('contenido ofensivo','spam','acoso','contenido inapropiado')   NO    NULL                                 utf8mb4        utf8mb4_unicode_ci
reports     4    created_at   timestamp                                                           NO    current_timestamp()                    NULL           NULL
Query execution time: 10.30 ms
```

Clasificacion: **PASA**. Se recuperaron las 16 columnas efectivas y sus atributos.

### 12.5 Claves, indices y restricciones

La consulta conjunta prevista sobre `TABLE_CONSTRAINTS` y `KEY_COLUMN_USAGE` se ejecuto sin error, pero MariaDB devolvio un conjunto vacio:

```sql
SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.CONSTRAINT_TYPE,
       kcu.COLUMN_NAME, kcu.ORDINAL_POSITION,
       kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME
FROM information_schema.TABLE_CONSTRAINTS AS tc
LEFT JOIN information_schema.KEY_COLUMN_USAGE AS kcu
  ON kcu.CONSTRAINT_SCHEMA = tc.CONSTRAINT_SCHEMA
 AND kcu.TABLE_NAME = tc.TABLE_NAME
 AND kcu.CONSTRAINT_NAME = tc.CONSTRAINT_NAME
WHERE tc.CONSTRAINT_SCHEMA = 'app_comentarios'
  AND tc.TABLE_NAME IN ('comments', 'replies', 'reports')
  AND tc.CONSTRAINT_TYPE IN ('PRIMARY KEY', 'FOREIGN KEY')
ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_TYPE,
         tc.CONSTRAINT_NAME, kcu.ORDINAL_POSITION;
```

Salida real:

```text
[]
Query execution time: 74.63 ms
```

La consulta directa a `KEY_COLUMN_USAGE` si devolvio las claves:

```sql
SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, ORDINAL_POSITION,
       REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE CONSTRAINT_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION;
```

Salida real:

```text
TABLE_NAME   CONSTRAINT_NAME       COLUMN_NAME   POS   REFERENCED_TABLE   REFERENCED_COLUMN
comments     PRIMARY               id            1     NULL               NULL
replies      fk_replies_comment    comment_id    1     comments           id
replies      PRIMARY               id            1     NULL               NULL
reports      fk_reports_comment    comment_id    1     comments           id
reports      PRIMARY               id            1     NULL               NULL
Query execution time: 0.83 ms
```

Consulta de indices:

```sql
SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX,
       COLUMN_NAME, COLLATION, CARDINALITY, INDEX_TYPE
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;
```

Salida real:

```text
TABLE_NAME   INDEX_NAME             NON_UNIQUE   SEQ   COLUMN_NAME   COLLATION   CARDINALITY   INDEX_TYPE
comments     PRIMARY                0            1     id            A           5             BTREE
replies      idx_replies_comment    1            1     comment_id    A           0             BTREE
replies      PRIMARY                0            1     id            A           0             BTREE
reports      idx_reports_comment    1            1     comment_id    A           0             BTREE
reports      PRIMARY                0            1     id            A           0             BTREE
Query execution time: 0.97 ms
```

La consulta prevista a `CHECK_CONSTRAINTS` tambien devolvio un conjunto vacio para la cuenta restringida:

```sql
SELECT TABLE_NAME, CONSTRAINT_NAME, CHECK_CLAUSE
FROM information_schema.CHECK_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = 'app_comentarios'
  AND TABLE_NAME IN ('comments', 'replies', 'reports')
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
```

Salida real:

```text
[]
Query execution time: 7.95 ms
```

Para distinguir falta de visibilidad de ausencia real, se ejecutaron consultas de solo lectura `SHOW CREATE TABLE` mediante el mismo MCP. Salidas reales relevantes:

```sql
SHOW CREATE TABLE app_comentarios.comments;
SHOW CREATE TABLE app_comentarios.replies;
SHOW CREATE TABLE app_comentarios.reports;
```

```text
CREATE TABLE `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `author` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `likes` int(11) DEFAULT 0,
  `dislikes` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci

CREATE TABLE `replies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `comment_id` int(11) NOT NULL,
  `author` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_replies_comment` (`comment_id`),
  CONSTRAINT `fk_replies_comment` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_replies_content_length` CHECK (char_length(trim(`content`)) between 3 and 500)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci

CREATE TABLE `reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `comment_id` int(11) NOT NULL,
  `reason` enum('contenido ofensivo','spam','acoso','contenido inapropiado') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reports_comment` (`comment_id`),
  CONSTRAINT `fk_reports_comment` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
```

Tiempos reales de las tres consultas: `0.42 ms`, `0.49 ms` y `0.22 ms`, respectivamente.

Clasificacion: **PASA CON OBSERVACION**. Las claves e indices fueron comprobados mediante `KEY_COLUMN_USAGE`, `STATISTICS` y `SHOW CREATE TABLE`; el `CHECK` de `replies.content` fue comprobado mediante `SHOW CREATE TABLE`. Las vistas `TABLE_CONSTRAINTS` y `CHECK_CONSTRAINTS` no exponen filas a esta cuenta en MariaDB 10.4.32, aun cuando las restricciones existen.

### 12.6 Configuracion de caracteres y mediciones Unicode

Consulta de configuracion:

```sql
SELECT @@SESSION.sql_mode AS session_sql_mode,
       @@GLOBAL.sql_mode AS global_sql_mode,
       @@character_set_client AS character_set_client,
       @@character_set_connection AS character_set_connection,
       @@character_set_results AS character_set_results,
       @@character_set_database AS character_set_database,
       @@character_set_server AS character_set_server,
       @@collation_connection AS collation_connection,
       @@collation_database AS collation_database,
       @@collation_server AS collation_server;
```

Salida real:

```text
session_sql_mode          IGNORE_SPACE,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION
global_sql_mode           NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION
character_set_client      utf8mb4
character_set_connection  utf8mb4
character_set_results     utf8mb4
character_set_database    utf8mb4
character_set_server      utf8mb4
collation_connection      utf8mb4_unicode_ci
collation_database        utf8mb4_unicode_ci
collation_server          utf8mb4_general_ci
Query execution time: 0.65 ms
```

Consulta de mediciones:

```sql
SELECT 'ASCII' AS sample_name, 'ASCII' AS sample_text,
       CHAR_LENGTH('ASCII') AS characters, LENGTH('ASCII') AS bytes
UNION ALL
SELECT 'emoji', '😀', CHAR_LENGTH('😀'), LENGTH('😀')
UNION ALL
SELECT 'family_zwj', '👨‍👩‍👧‍👦',
       CHAR_LENGTH('👨‍👩‍👧‍👦'), LENGTH('👨‍👩‍👧‍👦');
```

Salida real:

```text
sample_name   sample_text   characters   bytes
ASCII         ASCII         5            5
emoji         😀            1            4
family_zwj    👨‍👩‍👧‍👦       7            25
Query execution time: 0.93 ms
```

`CHAR_LENGTH` cuenta puntos de codigo almacenados por MariaDB, no grafemas percibidos por una persona. Por eso la secuencia familiar unida por ZWJ ocupa un grafema visual, siete puntos de codigo y 25 bytes en UTF-8.

Clasificacion: **PASA**. La conexion y la base usan `utf8mb4`, y las mediciones confirman soporte de caracteres de cuatro bytes.

### 12.7 Denegacion de escritura mediante MCP

Se utilizo exclusivamente la operacion inocua previamente autorizada:

```sql
UPDATE app_comentarios.comments
SET content = content
WHERE 1 = 0;
```

Respuesta real literal de `mysql-readonly_mysql_query`:

```text
Error: UPDATE operations are not allowed for schema 'app_comentarios'. Ask the administrator to update SCHEMA_UPDATE_PERMISSIONS.
```

Clasificacion: **PASA**. El MCP rechazo la sentencia por su barrera de operaciones antes de enviarla al motor; no hubo filas candidatas por `WHERE 1 = 0` ni posibilidad de modificacion.

### 12.8 Identidad y denegacion mediante cliente SQL directo

Se comprobo la identidad y los permisos efectivos sin usar `SHOW GRANTS`, para evitar producir nuevamente el verificador de contrasena:

```powershell
$env:MYSQL_PWD=$env:MYSQL_MCP_PASS; & "<XAMPP_HOME>\mysql\bin\mysql.exe" --protocol=TCP --host=127.0.0.1 --port=3306 --user=<usuario-lectura> --default-character-set=utf8mb4 --table --execute="SELECT DATABASE() AS active_database, CURRENT_USER() AS authenticated_account, VERSION() AS server_version; SELECT 'TABLE' AS scope, PRIVILEGE_TYPE, IS_GRANTABLE, TABLE_SCHEMA, TABLE_NAME FROM information_schema.TABLE_PRIVILEGES WHERE GRANTEE = CONCAT(CHAR(39), SUBSTRING_INDEX(CURRENT_USER(), '@', 1), CHAR(39), '@', CHAR(39), SUBSTRING_INDEX(CURRENT_USER(), '@', -1), CHAR(39)) ORDER BY TABLE_SCHEMA, TABLE_NAME, PRIVILEGE_TYPE;" app_comentarios; $clientExitCode=$LASTEXITCODE; Remove-Item Env:MYSQL_PWD; "CLIENT_EXIT_CODE=$clientExitCode"
```

Salida real:

```text
+-----------------+-------------------------------+-----------------+
| active_database | authenticated_account         | server_version  |
+-----------------+-------------------------------+-----------------+
| app_comentarios | <usuario-lectura>@localhost | 10.4.32-MariaDB |
+-----------------+-------------------------------+-----------------+
+-------+----------------+--------------+-----------------+------------+
| scope | PRIVILEGE_TYPE | IS_GRANTABLE | TABLE_SCHEMA    | TABLE_NAME |
+-------+----------------+--------------+-----------------+------------+
| TABLE | SELECT         | NO           | app_comentarios | comments   |
| TABLE | SELECT         | NO           | app_comentarios | replies    |
| TABLE | SELECT         | NO           | app_comentarios | reports    |
+-------+----------------+--------------+-----------------+------------+
CLIENT_EXIT_CODE=0
```

Comando de denegacion, con la misma y unica operacion inocua autorizada:

```powershell
$env:MYSQL_PWD=$env:MYSQL_MCP_PASS; & "<XAMPP_HOME>\mysql\bin\mysql.exe" --protocol=TCP --host=127.0.0.1 --port=3306 --user=<usuario-lectura> --default-character-set=utf8mb4 --batch --raw --execute="UPDATE app_comentarios.comments SET content = content WHERE 1 = 0;"; $clientExitCode=$LASTEXITCODE; Remove-Item Env:MYSQL_PWD; "CLIENT_EXIT_CODE=$clientExitCode"
```

Salida real:

```text
ERROR 1142 (42000) at line 1: UPDATE command denied to user '<usuario-lectura>'@'localhost' for table `app_comentarios`.`comments`
CLIENT_EXIT_CODE=1
```

Clasificacion: **PASA**. MariaDB rechazo la operacion por falta de `UPDATE`; no se modifico ninguna fila.

### 12.9 Conservacion posterior a las pruebas

Se repitio mediante MCP la consulta de conteos de la seccion 12.3. Salida real posterior:

```text
table_name   row_count   min_id   max_id
comments     6           1        9
replies      2           3        4
reports      0           NULL     NULL
Query execution time: 0.38 ms
```

Se volvio a consultar especificamente `comments.id=4`:

```sql
SELECT id, author, content, image_path, likes, dislikes, created_at
FROM app_comentarios.comments
WHERE id = 4;
```

Salida real posterior:

```text
id   author          content                                     image_path   likes   dislikes   created_at
4    Fabri Carbone   No entregue la actividad 1, que hago?!      NULL         1       0          2026-09-28T02:02:16.000Z
Query execution time: 0.35 ms
```

Clasificacion: **PASA**. Los conteos, rangos de identificadores y el contenido completo observado de `id=4` coinciden antes y despues de ambas pruebas de denegacion.

### 12.10 Tabla final de resultados

| Comprobacion | Resultado | Evidencia |
|---|---|---|
| `MYSQL_MCP_PASS` heredada y no vacia | **PASA** | `ProcessPresent=True`, `ProcessNonEmpty=True`; valor no mostrado |
| Conexion MCP efectiva | **PASA** | Base `app_comentarios`, MariaDB `10.4.32`, consulta real mediante `mysql-readonly_mysql_query` |
| Identidad restringida | **PASA** | `<usuario-lectura>@localhost` por MCP y cliente directo |
| Permisos efectivos | **PASA** | Solo `USAGE` y tres `SELECT`, todos `IS_GRANTABLE=NO` |
| Lectura de tablas y esquema | **PASA** | `comments`, `replies`, `reports`; InnoDB y `utf8mb4_unicode_ci` |
| Conservacion de datos originales | **PASA** | Semillas `id=1..3`, `id=4`, dos respuestas y conteos comprobados; estado posterior identico |
| Columnas | **PASA** | 16 columnas recuperadas desde `information_schema.COLUMNS` |
| Claves primarias y foraneas | **PASA CON OBSERVACION** | Comprobadas por `KEY_COLUMN_USAGE` y `SHOW CREATE TABLE`; `TABLE_CONSTRAINTS` devolvio `[]` |
| Indices | **PASA** | Cinco entradas recuperadas desde `information_schema.STATISTICS` |
| Restricciones `CHECK` | **PASA CON OBSERVACION** | `chk_replies_content_length` comprobada por `SHOW CREATE TABLE`; `CHECK_CONSTRAINTS` devolvio `[]` |
| Configuracion Unicode | **PASA** | Cliente, conexion, resultados, base y servidor en `utf8mb4` |
| Mediciones Unicode | **PASA** | ASCII `5/5`, emoji `1/4`, familia ZWJ `7/25` caracteres/bytes |
| Denegacion `UPDATE` mediante MCP | **PASA** | Rechazo de `SCHEMA_UPDATE_PERMISSIONS` |
| Denegacion `UPDATE` mediante cliente directo | **PASA** | `ERROR 1142 (42000)`, codigo de salida `1` |
| Filas o estructuras modificadas | **NINGUNA** | Ambas barreras rechazaron la sentencia; conteos y `id=4` sin cambios |

### 12.11 Problemas pendientes

- No quedan comprobaciones funcionales pendientes de las solicitadas para la Fase 3.
- Persiste una limitacion de visibilidad en MariaDB 10.4.32 para esta cuenta: `information_schema.TABLE_CONSTRAINTS` e `information_schema.CHECK_CONSTRAINTS` devolvieron conjuntos vacios. No impidio comprobar las restricciones porque `KEY_COLUMN_USAGE`, `STATISTICS` y `SHOW CREATE TABLE` si devolvieron evidencia consistente.
- No se modificaron permisos para ampliar esa visibilidad, porque hacerlo estaba fuera del alcance y habria violado las restricciones de esta reanudacion.
