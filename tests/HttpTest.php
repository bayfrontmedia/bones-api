<?php

namespace App\Tests;

use PDO;

class HttpTest extends AppTestCase
{

    public function testServerStatus(): void
    {

        $result = $this->runHttp('/api/v1/server/status');

        $this->assertSame(0, $result['code'], $result['output']);
        $this->assertStringContainsString('"status":"OK"', $result['output']);

    }

    public function testResponseHeaders(): void
    {

        $this->writeFile($this->dir . '/resources/bootstrap.php', $this->readFile($this->dir . '/resources/bootstrap.php') . '
            register_shutdown_function(function () use ($container) {
                echo json_encode($container->get("response")->getHeaders());
            });
        ');

        $output = $this->runHttp('/api/v1/server/status')['output'];

        $this->assertStringContainsString('"X-Application":"Bones"', $output);
        $this->assertStringNotContainsString('X-Application-Version', $output);

    }

    public function testNotFoundUsesApiError(): void
    {

        $this->setEnv('APP_DEBUG', 'false');

        $output = $this->runHttp('/missing')['output'];

        $this->assertJson($output);
        $this->assertStringContainsString('"status":404', $output);
        $this->assertStringContainsString('docs\/404', $output);

    }

    public function testServerErrorMessageIsHidden(): void
    {

        $this->setEnv('APP_DEBUG', 'false');

        $this->writeFile($this->dir . '/resources/bootstrap.php', '<?php throw new Exception("Sensitive");');

        $output = $this->runHttp()['output'];

        $this->assertJson($output);
        $this->assertStringContainsString('"status":500', $output);
        $this->assertStringNotContainsString('Sensitive', $output);

    }

    public function testMaintenanceMode(): void
    {

        $this->setEnv('APP_DEBUG', 'false');

        $this->assertSame(0, $this->runCli(['down', '--message=Back soon'])['code']);

        $output = $this->runHttp('/api/v1/server/status')['output'];

        $this->assertStringContainsString('"status":503', $output);
        $this->assertStringContainsString('Back soon', $output);

        $this->assertSame(0, $this->runCli(['up'])['code']);
        $this->assertStringNotContainsString('503', $this->runHttp('/api/v1/server/status')['output']);

    }

    /**
     * Forwarded headers can be set by any client, so they must only be used when sent by a trusted proxy.
     */
    public function testMaintenanceModeAllowListOnlyTrustsConfiguredProxies(): void
    {

        $this->setEnv('APP_DEBUG', 'false');

        $this->assertSame(0, $this->runCli(['down', '--allow=1.1.1.1'])['code']);

        $path = '/api/v1/server/status';
        $forwarded = ['HTTP_X_FORWARDED_FOR' => '1.1.1.1'];

        // No trusted proxies (default)

        $this->assertStringContainsString('"status":"OK"', $this->runHttp($path, ['REMOTE_ADDR' => '1.1.1.1'])['output']);
        $this->assertStringContainsString('"status":503', $this->runHttp($path, $forwarded)['output']);

        // Trusted proxy

        $this->setConfig('app', ['request' => ['trusted_proxies' => ['10.0.0.0/8']]]);

        $this->assertStringContainsString('"status":"OK"', $this->runHttp($path, $forwarded)['output']);
        $this->assertStringContainsString('"status":503', $this->runHttp($path, $forwarded + ['REMOTE_ADDR' => '2.2.2.2'])['output']);

    }

    /**
     * HTTPS is required in production, so a proxy which terminates HTTPS must be trusted.
     */
    public function testForwardedHttpsRequiresTrustedProxy(): void
    {

        $this->setEnv('APP_DEBUG', 'false');
        $this->setEnv('APP_ENVIRONMENT', 'prod');

        $this->setConfig('api', ['rate_limit' => ['public' => 0]]); // Rate limits require a MySQL database

        $path = '/api/v1/server/status';
        $forwarded = [
            'HTTP_X_FORWARDED_FOR' => '1.1.1.1',
            'HTTP_X_FORWARDED_PROTO' => 'https'
        ];

        $this->assertStringContainsString('"status":406', $this->runHttp($path, $forwarded)['output']);

        $this->setConfig('app', ['request' => ['trusted_proxies' => ['10.0.0.0/8']]]);

        $this->assertStringContainsString('"status":"OK"', $this->runHttp($path, $forwarded)['output']);

    }

    public function testRequestIsLogged(): void
    {

        $this->runHttp('/api/v1/server/status');

        $statement = $this->getDatabase()->query('SELECT context, extra FROM logs');

        $logs = $statement ? $statement->fetchAll(PDO::FETCH_NUM) : [];

        $this->assertNotEmpty($logs);

        $log = (string)json_encode($logs[0]);

        // Information is added by separate processors

        foreach (['status', 'env', 'version', 'id', 'method', '10.0.0.1'] as $value) {
            $this->assertStringContainsString($value, $log);
        }

    }

}
