<?php

namespace App\Tests;

use PDO;

class ConsoleTest extends AppTestCase
{

    public function testAboutIncludesApiVersion(): void
    {

        $result = $this->runCli(['about:bones', '--json']);

        $this->assertSame(0, $result['code'], $result['output']);
        $this->assertStringContainsString('"API version":"1.0.0"', $result['output']);

    }

    public function testInstallKey(): void
    {

        $this->assertStringContainsString('APP_KEY=SECURE_APP_KEY', $this->readFile($this->dir . '/.env'));

        $this->assertSame(0, $this->runCli(['install:key'])['code']);

        $this->assertStringNotContainsString('SECURE_APP_KEY', $this->readFile($this->dir . '/.env'));

    }

    public function testDevEventsOnlySubscribeInDevEnvironment(): void
    {

        $this->assertStringContainsString('DevEvents', $this->runCli(['event:list', '--json'])['output']);

        $this->setEnv('APP_ENVIRONMENT', 'prod');

        $output = $this->runCli(['event:list', '--json'])['output'];

        $this->assertStringContainsString('BootstrapEvents', $output);
        $this->assertStringNotContainsString('DevEvents', $output);

    }

    public function testSecureTransport(): void
    {

        $this->setEnv('DB_SECURE_TRANSPORT', 'true');

        $result = $this->runCli(['about:bones']);

        $this->assertSame(0, $result['code'], $result['output']);

    }

    public function testScheduledJobs(): void
    {

        $result = $this->runCli(['schedule:list', '--json']);

        $this->assertSame(0, $result['code'], $result['output']);
        $this->assertStringContainsString('delete-expired-buckets', $result['output']);

    }

    public function testMaintenanceModeIsLogged(): void
    {

        $this->assertSame(0, $this->runCli(['down', '--message=Back soon'])['code']);
        $this->assertSame(0, $this->runCli(['up'])['code']);

        $statement = $this->getDatabase()->query('SELECT message, context, extra FROM logs');

        $logs = json_encode($statement ? $statement->fetchAll(PDO::FETCH_NUM) : []);

        $this->assertStringContainsString('Bones down', (string)$logs);
        $this->assertStringContainsString('Back soon', (string)$logs);
        $this->assertStringContainsString('Bones up', (string)$logs);

    }

    /**
     * @dataProvider deployments
     * @param array<int, string> $expected
     */
    public function testDeployApp(string $fail, int $code, array $expected): void
    {

        // Replace all executables, so only their usage is logged

        foreach (['composer', 'git', 'php'] as $name) {

            $file = $this->dir . '/bin/' . $name;

            $this->writeFile($file, implode("\n", [
                '#!/bin/sh',
                'echo "' . $name . ' $*" >> "$TEST_LOG"',
                'case "' . $name . ' $*" in "$TEST_FAIL"*) exit 1;; esac'
            ]));

            chmod($file, 0755);

        }

        $result = $this->runCli(['deploy:app', 'v1.0.0; echo injected'], [
            'PATH' => $this->dir . '/bin',
            'TEST_LOG' => $this->dir . '/commands.log',
            'TEST_FAIL' => $fail
        ]);

        $this->assertSame($code, $result['code'], $result['output']);
        $this->assertSame($expected, explode("\n", trim($this->readFile($this->dir . '/commands.log'))));

    }

    /**
     * @return array<string, array{string, int, array<int, string>}>
     */
    public function deployments(): array
    {

        $commands = [
            'git fetch --all',
            'git rev-parse --verify --quiet v1.0.0; echo injected^{commit}',
            'php bones down --message=Update in progress. Check back in a few minutes.',
            'php bones cache:clear',
            'git reset --hard v1.0.0; echo injected',
            'composer install --no-dev --no-interaction --optimize-autoloader',
            'php bones migrate:up --force',
            'php bones cache:save',
            'php bones up'
        ];

        return [
            'success' => ['none', 0, $commands],
            'invalid target is not taken offline' => ['git rev-parse', 1, array_slice($commands, 0, 2)],
            'failure is not brought online' => ['composer install', 1, array_slice($commands, 0, 6)]
        ];

    }

}
