<?php

/**
 * Publica la web por FTP. Versión reducida del publicar.php de Altura Running.
 *
 *   php deploy/publicar.php              sube lo que cambió (la primera vez, todo)
 *   php deploy/publicar.php --simular    muestra qué subiría, sin tocar nada
 *   php deploy/publicar.php --zip        arma deploy/sitio.zip para subir con el administrador de archivos
 *   php deploy/publicar.php --ya-subido  después del zip: registra lo subido y completa .env y base
 *   php deploy/publicar.php --fotos      además sube datos/fotos y muestra el link que las carga
 *
 * - Los datos del sitio están en deploy/sitios.ini (no va al repositorio).
 * - Sube también vendor/ (correr antes: composer install --no-dev).
 * - Si el sitio no tiene .env lo arma; si lo tiene, no lo toca.
 * - La primera vez sube una copia de la base local y muestra el link que la instala.
 * - Nunca toca las fotos cargadas desde el sitio (web/uploads).
 */

if (PHP_SAPI !== 'cli') {
    exit("Esto se corre desde la consola.\n");
}

const RAIZ = __DIR__ . '/..';

const EXCLUIR = [
    '#^(deploy|commands|datos|docs|runtime|web/assets)/#', '#^\.git#', '#(^|/)\.gitignore$#', '#^\.env#',
    '#^(README\.md|composer\.(json|lock)|yii|acceso-local\.txt)$#', '#^config/console\.php$#',
    '#^web/uploads/(?!\.htaccess$)#',
];

const EXCLUIR_VENDOR = [
    '#^vendor/yiisoft/yii2/messages/(?!es/)[^/]+/#', '#/(tests?|docs?|\.github)/#i', '#\.(md|markdown)$#i',
];

function salir(string $texto): never
{
    fwrite(STDERR, $texto . "\n");
    exit(1);
}

$simular = in_array('--simular', $argv, true);
$s = @parse_ini_file(__DIR__ . '/sitios.ini', false, INI_SCANNER_RAW)
    ?: salir('Falta deploy/sitios.ini (copiá sitios.example.ini y completalo).');

$lista = array_filter(explode("\n", (string) shell_exec('git -C ' . escapeshellarg(RAIZ) . ' ls-files')));
$vendor = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(RAIZ . '/vendor', FilesystemIterator::SKIP_DOTS));

foreach ($vendor as $f) {
    $lista[] = 'vendor/' . str_replace('\\', '/', $vendor->getSubPathname());
}

$archivos = [];

foreach ($lista as $r) {
    $patrones = str_starts_with($r, 'vendor/') ? EXCLUIR_VENDOR : EXCLUIR;

    if (array_filter($patrones, static fn ($p) => preg_match($p, $r)) || !is_file(RAIZ . "/$r")) {
        continue;
    }

    $archivos[$r] = md5_file(RAIZ . "/$r");
}

$estado = __DIR__ . '/estado.json';

if (in_array('--zip', $argv, true)) {
    $destino = __DIR__ . '/sitio.zip';
    @unlink($destino);
    $zip = new ZipArchive();
    $zip->open($destino, ZipArchive::CREATE) === true || salir('No se pudo crear el zip.');

    foreach (array_keys($archivos) as $r) {
        $zip->addFile(RAIZ . "/$r", $r);
    }

    $zip->close();
    printf("deploy/sitio.zip: %d archivos, %.1f MB.\n", count($archivos), filesize($destino) / 1048576);
    exit(0);
}

if (in_array('--ya-subido', $argv, true)) {
    file_put_contents($estado, json_encode($archivos));
}

$subidos = is_file($estado) ? json_decode(file_get_contents($estado), true) : [];
$cambiados = array_diff_assoc($archivos, $subidos);
echo count($archivos) . ' archivos, ' . count($cambiados) . " para subir.\n";

if ($simular) {
    exit(0);
}

foreach (['url', 'ftp_host', 'ftp_usuario', 'ftp_clave', 'ftp_carpeta', 'db_host', 'db_nombre', 'db_usuario', 'db_clave'] as $campo) {
    empty($s[$campo]) && salir("Falta completar «{$campo}» en deploy/sitios.ini.");
}

$carpetas = [];

function conectar(array $s): \FTP\Connection
{
    global $carpetas;
    $carpetas = [];
    $ftp = @ftp_connect($s['ftp_host'], 21, 30) ?: salir("No se pudo conectar a {$s['ftp_host']}.");
    @ftp_login($ftp, $s['ftp_usuario'], $s['ftp_clave']) || salir('Usuario o contraseña de FTP incorrectos.');
    ftp_pasv($ftp, true);

    return $ftp;
}

function crearCarpetas(\FTP\Connection $ftp, string $carpeta): void
{
    global $carpetas;
    $actual = '';

    foreach (explode('/', trim($carpeta, '/')) as $parte) {
        $actual .= '/' . $parte;

        if (!isset($carpetas[$actual])) {
            @ftp_mkdir($ftp, $actual); // si ya existe, falla sin problema
            $carpetas[$actual] = true;
        }
    }
}

$ftp = conectar($s);
$base = '/' . trim($s['ftp_carpeta'], '/') . '/';

function subir(\FTP\Connection &$ftp, array $s, string $local, string $remoto): bool
{
    for ($intento = 1; $intento <= 4; $intento++) {
        crearCarpetas($ftp, dirname($remoto));

        if (@ftp_put($ftp, $remoto, $local, FTP_BINARY)) {
            return true;
        }

        sleep($intento * 2); // InfinityFree a veces corta: se reconecta y reintenta
        @ftp_close($ftp);
        $ftp = conectar($s);
    }

    return false;
}

$n = 0;

foreach ($cambiados as $ruta => $hash) {
    subir($ftp, $s, RAIZ . '/' . $ruta, $base . $ruta)
        || salir("No se pudo subir $ruta. Volvé a correr el script: sigue desde donde quedó.");
    $subidos[$ruta] = $hash;

    if (++$n % 25 === 0 || $n === count($cambiados)) {
        file_put_contents($estado, json_encode($subidos));
        echo "  $n/" . count($cambiados) . "\n";
    }
}

crearCarpetas($ftp, $base . 'runtime');
crearCarpetas($ftp, $base . 'web/assets');

if (@ftp_size($ftp, $base . '.env') < 0) {
    $env = '';
    $mantenimiento = bin2hex(random_bytes(16));

    foreach ([
        'DB_HOST' => $s['db_host'], 'DB_NAME' => $s['db_nombre'], 'DB_USERNAME' => $s['db_usuario'],
        'DB_PASSWORD' => $s['db_clave'], 'DB_CHARSET' => 'utf8mb4', 'COOKIE_KEY' => bin2hex(random_bytes(24)),
        'MANTENIMIENTO_CLAVE' => $mantenimiento,
    ] as $clave => $valor) {
        $env .= "$clave = \"$valor\"\n";
    }

    $tmp = tempnam(sys_get_temp_dir(), 'env');
    file_put_contents($tmp, $env);
    $ok = subir($ftp, $s, $tmp, $base . '.env');
    unlink($tmp);
    $ok || salir('No se pudo crear el .env del sitio.');
    echo "Se creó el .env del sitio.\n";

    // Copia de la base local para instalar en el hosting (runtime/ no se puede abrir desde la web).
    $local = parse_ini_file(RAIZ . '/.env');
    $sql = tempnam(sys_get_temp_dir(), 'sql');
    putenv('MYSQL_PWD=' . $local['DB_PASSWORD']);
    $mysqldump = is_file('C:/xampp/mysql/bin/mysqldump.exe') ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump';
    exec(sprintf(
        '%s -h%s -u%s --default-character-set=utf8mb4 --result-file=%s %s',
        $mysqldump, escapeshellarg($local['DB_HOST']), escapeshellarg($local['DB_USERNAME']),
        escapeshellarg($sql), escapeshellarg($local['DB_NAME'])
    ), $salida, $error);
    $ok = $error === 0 && subir($ftp, $s, $sql, $base . 'runtime/instalar.sql');
    unlink($sql);
    $ok || salir('No se pudo copiar la base. ¿Está encendido MySQL en tu PC?');
}

// El link para instalar la base: InfinityFree no deja que lo abra un programa.
if (@ftp_size($ftp, $base . 'runtime/instalar.sql') >= 0) {
    $tmp = tempnam(sys_get_temp_dir(), 'env');
    ftp_get($ftp, $tmp, $base . '.env', FTP_BINARY);
    $remoto = parse_ini_file($tmp);
    unlink($tmp);
    echo "Para instalar la base, abrí en el navegador:\n  {$s['url']}?r=mantenimiento/instalar&clave={$remoto['MANTENIMIENTO_CLAVE']}\n";
}

if (in_array('--fotos', $argv, true)) {
    foreach (glob(RAIZ . '/datos/fotos/*.{jpg,png,webp,json}', GLOB_BRACE) as $foto) {
        subir($ftp, $s, $foto, $base . 'runtime/fotos/' . basename($foto)) || salir('No se pudo subir ' . basename($foto));
    }

    $tmp = tempnam(sys_get_temp_dir(), 'env');
    ftp_get($ftp, $tmp, $base . '.env', FTP_BINARY);
    $remoto = parse_ini_file($tmp);
    unlink($tmp);
    echo "Para cargar las fotos, abrí en el navegador:\n  {$s['url']}?r=mantenimiento/fotos&clave={$remoto['MANTENIMIENTO_CLAVE']}\n";
}

ftp_close($ftp);
echo "Publicado.\n";
