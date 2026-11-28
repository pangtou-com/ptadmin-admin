<?php

declare(strict_types=1);

use PTAdmin\Core\Updates\ApplicationPackageBuilder;
use Symfony\Component\Process\Process;

require dirname(__DIR__).'/vendor/autoload.php';

$options = getopt('', ['version:', 'output:', 'from:', 'previous:', 'composer:']);
if (!isset($options['version'], $options['output'], $options['from'])) {
    fwrite(STDERR, "用法：php scripts/build-release.php --version=X.Y.Z --output=/发行目录 --from='>=X.Y.Z <A.B.C' [--previous=/旧完整包解压目录] [--composer=/composer.phar]\n");
    exit(1);
}
$root = dirname(__DIR__);
$workspace = sys_get_temp_dir().'/ptadmin-build-'.bin2hex(random_bytes(8));
mkdir($workspace, 0700);
try {
    $run = static function (array $command, string $cwd) use ($workspace): string {
        $process = new Process($command, $cwd, ['COMPOSER_HOME' => $workspace.'/composer-home', 'COMPOSER_NO_INTERACTION' => '1']);
        $process->setTimeout(1800)->mustRun();
        return trim($process->getOutput());
    };
    if ($run(['git', 'status', '--porcelain'], $root) !== '') {
        throw new RuntimeException('正式发行必须来自干净提交。');
    }
    $commit = $run(['git', 'rev-parse', 'HEAD'], $root);
    if ($run(['git', 'rev-parse', 'v'.$options['version'].'^{commit}'], $root) !== $commit) {
        throw new RuntimeException('版本标签与当前提交不一致。');
    }
    $run(['git', 'archive', '--format=zip', '--output='.$workspace.'/source.zip', 'HEAD'], $root);
    $zip = new ZipArchive();
    $zip->open($workspace.'/source.zip');
    $zip->extractTo($workspace.'/project');
    $zip->close();
    $composer = isset($options['composer']) ? [PHP_BINARY, $options['composer']] : ['composer'];
    $run([...$composer, 'install', '--no-dev', '--prefer-dist', '--no-scripts', '--no-plugins', '--no-interaction'], $workspace.'/project');
    $run([...$composer, 'check-platform-reqs', '--no-dev'], $workspace.'/project');
    $report = (new ApplicationPackageBuilder())->build($workspace.'/project', $options['output'], $options['version'], $commit, $options['from'], $options['previous'] ?? null);
    echo '已生成构建 '.$report['target']['build_id'].'，发行目录：'.$options['output']."\n";
} finally {
    (new Illuminate\Filesystem\Filesystem())->deleteDirectory($workspace);
}
