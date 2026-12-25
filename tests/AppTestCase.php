<?php

namespace App\Tests;

use FilesystemIterator;
use PDO;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/**
 * Creates a copy of the app in a temporary directory for each test.
 */
abstract class AppTestCase extends TestCase
{

    protected string $dir;

    protected function setUp(): void
    {

        $root = dirname(__DIR__);

        $this->dir = sys_get_temp_dir() . '/bones-api-tests-' . bin2hex(random_bytes(6));

        mkdir($this->dir);

        foreach (['app', 'config', 'public', 'resources'] as $dir) {
            $this->copyDir($root . '/' . $dir, $this->dir . '/' . $dir);
        }

        copy($root . '/bones', $this->dir . '/bones');
        copy($root . '/.env.example', $this->dir . '/.env');

        $this->writeFile($this->dir . '/vendor/autoload.php', '<?php return require ' . var_export($root . '/vendor/autoload.php', true) . ';');

        // Use an SQLite database, so a database server is not required

        $this->setEnv('DB_ADAPTER', SqliteAdapter::class);
        $this->setEnv('DB_DATABASE', $this->dir . '/database.sqlite');
        $this->setEnv('ROUTER_HOST', 'localhost');

        $this->getDatabase()->exec('CREATE TABLE logs (channel, level, level_name, message, context, extra, created_at)');

    }

    protected function tearDown(): void
    {
        $this->removeDir($this->dir);
    }

    protected function getDatabase(): PDO
    {
        return new PDO('sqlite:' . $this->dir . '/database.sqlite');
    }

    /**
     * Run a PHP file of the app in its own process.
     *
     * @param array<int, string> $args
     * @param array<string, string> $env
     * @return array{code: int, output: string}
     */
    private function runFile(string $file, array $args = [], array $env = []): array
    {

        $process = proc_open(
            array_merge([PHP_BINARY, $this->dir . $file], $args),
            [
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w']
            ],
            $pipes,
            sys_get_temp_dir(),
            array_merge(getenv(), $env)
        );

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start process');
        }

        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);

        fclose($pipes[1]);
        fclose($pipes[2]);

        return [
            'code' => proc_close($process),
            'output' => $output
        ];

    }

    /**
     * @param array<string, string> $env
     * @return array{code: int, output: string}
     */
    protected function runHttp(string $path = '/', array $env = []): array
    {
        return $this->runFile('/public/index.php', [], array_merge([
            'REQUEST_METHOD' => 'GET',
            'HTTP_HOST' => 'localhost',
            'HTTP_ACCEPT' => 'application/json',
            'REQUEST_URI' => $path,
            'REMOTE_ADDR' => '10.0.0.1'
        ], $env));
    }

    /**
     * @param array<int, string> $args
     * @param array<string, string> $env
     * @return array{code: int, output: string}
     */
    protected function runCli(array $args, array $env = []): array
    {
        return $this->runFile('/bones', $args, $env);
    }

    /**
     * Replace the value of an environment variable in the .env file.
     */
    protected function setEnv(string $key, string $value): void
    {
        $this->writeFile($this->dir . '/.env', (string)preg_replace('/^' . $key . '=.*$/m', addcslashes($key . '=' . $value, '\\$'), $this->readFile($this->dir . '/.env')));
    }

    /**
     * Override values of a config file.
     *
     * @param array<string, mixed> $values
     */
    protected function setConfig(string $name, array $values): void
    {

        $file = $this->dir . '/config/' . $name . '.php';
        $original = $this->dir . '/config-' . bin2hex(random_bytes(6)) . '.php';

        rename($file, $original);

        $this->writeFile($file, '<?php return array_replace_recursive(require ' . var_export($original, true) . ', ' . var_export($values, true) . ');');

    }

    protected function readFile(string $file): string
    {
        return is_file($file) ? (string)file_get_contents($file) : '';
    }

    protected function writeFile(string $file, string $contents): void
    {

        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0755, true);
        }

        file_put_contents($file, $contents);

    }

    private function copyDir(string $src, string $dest): void
    {

        mkdir($dest);

        /** @var SplFileInfo $item */
        foreach (new FilesystemIterator($src, FilesystemIterator::SKIP_DOTS) as $item) {

            if ($item->isLink()) {
                continue;
            }

            $path = $dest . '/' . $item->getFilename();

            $item->isDir() ? $this->copyDir($item->getPathname(), $path) : copy($item->getPathname(), $path);

        }

    }

    private function removeDir(string $dir): void
    {

        $list = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        /** @var SplFileInfo $item */
        foreach ($list as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);

    }

}
