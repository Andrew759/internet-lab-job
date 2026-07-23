<?php declare(strict_types=1);

namespace App\Response;

use OpenApi\Attributes as OA;

final readonly class ContactResponse
{
    public function __construct(
        #[OA\Property(example: "Александр")]
        public string $name,
        #[OA\Property(example: "+79634823344")]
        public string $phone,
        #[OA\Property(example: "andreyvelkov@example.com")]
        public string $email,
        #[OA\Property(example: "Мне очень нравится ваш сервис!")]
        public string $comment,
        #[OA\Property(example: "Позитивный")]
        public string $sentiment
    ) {}
}
