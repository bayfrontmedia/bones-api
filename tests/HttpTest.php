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
