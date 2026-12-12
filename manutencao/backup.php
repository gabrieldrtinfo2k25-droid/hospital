<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

if ($argc < 2) {
    fwrite(STDERR, "Informe a pasta de destino do backup.\n");
    exit(1);
}

date_default_timezone_set('America/Fortaleza');
umask(0077);
$destino = rtrim($argv[1], '/\\') . DIRECTORY_SEPARATOR . date('Y-m-d_H-i-s');
if (!mkdir($destino, 0700, true)) {
    exit(1);
}

$programa = PHP_OS_FAMILY === 'Windows'
    ? dirname(PHP_BINARY, 2) . '/mysql/bin/mysqldump.exe'
    : 'mysqldump';
$comando = [$programa];
if (isset($argv[2])) {
    $comando[] = '--defaults-extra-file=' . $argv[2];
}
if (PHP_OS_FAMILY === 'Windows' && !isset($argv[2])) {
    $comando[] = '--user=root';
    $comando[] = '--host=127.0.0.1';
}
$parcial = $destino . '/banco.tmp';
$comando[] = '--single-transaction';
$comando[] = '--result-file=' . $parcial;
$comando[] = '--databases';
$comando[] = 'hospital_sga';

$processo = proc_open($comando, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes);
if (is_resource($processo) && proc_close($processo) === 0 && is_file($parcial)
    && filesize($parcial) > 0 && rename($parcial, $destino . '/banco.sql')) {
    echo "Backup salvo em $destino\n";
    exit;
}
if (is_file($parcial)) {
    unlink($parcial);
}
rmdir($destino);
fwrite(STDERR, "Falha ao exportar o banco.\n");
exit(1);
