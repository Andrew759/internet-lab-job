<?php declare(strict_types=1);

namespace App\Tests\TestCase\Controller;

use App\Controller\SelfCheckController;
use App\Tests\Infrastructure\ApiTestCase;

/**
 * @see SelfCheckController
 */
final class SelfCheckTest extends ApiTestCase
{
    public function test(): void
    {
        $this
            ->request('GET', '/api/health')
            ->expectedHeader('Content-Type', 'application/json')
            ->expectedCode(200)
            ->expectedJsonContent(
                <<<JSON
                 {
                    "message": "service is healthy"
                 }
                JSON
            );
    }
}
