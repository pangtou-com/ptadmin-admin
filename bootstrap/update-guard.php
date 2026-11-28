<?php

declare(strict_types=1);

// 在 Composer 自动加载之前持有共享锁，覆盖 HTTP terminate 和 CLI 常驻进程的整个生命周期。
// 唯一免锁进程是由 Core 发起的更新协调器及其子命令；普通队列与调度不能设置此变量。
if (PHP_SAPI === 'cli' && getenv('PTADMIN_UPDATE_COORDINATOR') === '1') {
    return;
}

$framework = dirname(__DIR__).'/storage/framework';
$reject = static function (): never {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "应用正在更新，请稍后重试。\n");
    } else {
        http_response_code(503);
        header('Retry-After: 5');
        echo '应用正在更新，请稍后重试。';
    }
    exit(1);
};
if (is_file($framework.'/maintenance.php') || is_file($framework.'/down')) {
    $reject();
}
$runtimeLock = fopen($framework.'/ptadmin-runtime.lock', 'c+');
if ($runtimeLock === false || !flock($runtimeLock, LOCK_SH | LOCK_NB)) {
    $reject();
}
clearstatcache();
if (is_file($framework.'/maintenance.php') || is_file($framework.'/down')) {
    $reject();
}
register_shutdown_function(static function () use ($runtimeLock): void {
    flock($runtimeLock, LOCK_UN);
    fclose($runtimeLock);
});
