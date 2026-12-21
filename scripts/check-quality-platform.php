<?php
/**
 * SmartLink Manager plugin for Craft CMS 5.x
 *
 * @link      https://lindemannrock.com
 * @copyright Copyright (c) 2026 LindemannRock
 */

declare(strict_types=1);

$packageRoot = dirname(__DIR__);
$vendorRoot = null;
foreach ([$packageRoot . '/vendor', dirname($packageRoot, 2) . '/vendor'] as $candidate) {
    $resolved = realpath($candidate);
    if ($resolved !== false && is_file($resolved . '/autoload.php') && is_file($resolved . '/bin/phpstan')) {
        $vendorRoot = $resolved;
        break;
    }
}
if ($vendorRoot === null) {
    fwrite(STDERR, "PHPStan is unavailable. Run composer install before committing.\n");
    exit(2);
}

$probePath = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
    . DIRECTORY_SEPARATOR . 'smartlink-manager-quality-platform-' . bin2hex(random_bytes(8)) . '.php';
$probeSource = <<<'PHP'
<?php
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(stdClass::class)]
#[CoversClass(RuntimeException::class)]
final class SmartLinkManagerRepeatableAttributeProbe
{
}
PHP;

$status = 1;
try {
    if (file_put_contents($probePath, $probeSource) === false) {
        throw new RuntimeException('Unable to create the temporary quality-platform probe.');
    }

    $process = proc_open([
        PHP_BINARY,
        $vendorRoot . '/bin/phpstan',
        'analyse',
        '--no-progress',
        '--no-ansi',
        '--error-format=raw',
        '--level=5',
        '--autoload-file=' . $vendorRoot . '/autoload.php',
        $probePath,
    ], [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['redirect', 1],
    ], $pipes, $packageRoot);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start the quality-platform probe.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $status = proc_close($process);

    if ($status === 0) {
        fwrite(STDOUT, 'Quality-tool probe passed under PHP ' . PHP_VERSION . ".\n");
    } else {
        fwrite(STDERR, 'The installed quality tools rejected the compatibility probe under PHP ' . PHP_VERSION . ".\n");
        fwrite(STDERR, (string) $output);
    }
} finally {
    if (is_file($probePath) && !unlink($probePath)) {
        fwrite(STDERR, "Unable to remove the temporary quality-platform probe.\n");
        $status = $status === 0 ? 1 : $status;
    }
}

// exit() inside the try block would skip finally and leave the probe behind.
exit($status);
