<?php declare(strict_types=1);

namespace App\Response;

use OpenApi\Attributes as OA;

final readonly class SuccessResponse
{
    public function __construct(
        #[OA\Property(example: "service is healthy")]
        public string $message = "ok",
    ) {}
}
