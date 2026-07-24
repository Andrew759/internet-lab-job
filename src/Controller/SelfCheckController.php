<?php declare(strict_types=1);

namespace App\Controller;

use App\Response\SuccessResponse;
use Nelmio\ApiDocBundle\Attribute\Model;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

#[Route('/api/health', methods: ['GET'])]
final readonly class SelfCheckController
{
    #[OA\Response(
        response: 200,
        description: 'Сервис находится в рабочем состоянии',
        content: new OA\JsonContent(ref: new Model(type: SuccessResponse::class))
    )]
    public function __invoke(): SuccessResponse
    {
        return new SuccessResponse("service is healthy");
    }
}
