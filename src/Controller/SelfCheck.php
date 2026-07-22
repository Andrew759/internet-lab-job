<?php declare(strict_types=1);

namespace App\Controller;

use App\Response\SuccessResponse;
use App\Service\SelfCheckService;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/health', methods: ['GET'])]
final readonly class SelfCheck
{
    public function __invoke(SelfCheckService $service): SuccessResponse
    {
        $service->do();

        return new SuccessResponse();
    }
}
