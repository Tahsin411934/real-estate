<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = config('database.connections.mysql');
if (config('database.default') !== 'mysql') {
    throw new RuntimeException('Production deployments require the configured MySQL database.');
}
$directory = '/var/www/real-estate/shared/backups';
if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
    throw new RuntimeException('Cannot create database backup directory.');
}
chmod($directory, 0700);
$credentials = tempnam(sys_get_temp_dir(), 'real-estate-mysql-');
chmod($credentials, 0600);
$quote = fn ($value) => '"'.str_replace(["\\", '"', "\n", "\r"], ["\\\\", '\\"', '\\n', '\\r'], (string) $value).'"';
file_put_contents($credentials, "[client]\nhost=".$quote($db['host'])."\nport=".$quote($db['port'])
    ."\nuser=".$quote($db['username'])."\npassword=".$quote($db['password'])."\n");
$destination = $directory.'/'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(4)).'.sql';
try {
    $process = proc_open(['mysqldump', '--defaults-extra-file='.$credentials, '--single-transaction',
        '--no-tablespaces', '--set-gtid-purged=OFF', '--hex-blob', $db['database']],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $destination, 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Cannot start database backup.');
    stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) {
        @unlink($destination);
        throw new RuntimeException('Database backup failed. Deployment stopped before migrations.');
    }
    chmod($destination, 0600);
    echo "Database backup completed.\n";
} finally {
    @unlink($credentials);
}
