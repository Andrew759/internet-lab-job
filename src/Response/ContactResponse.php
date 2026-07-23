<?php declare(strict_types=1);

namespace App\Response;

final readonly class ContactResponse
{
    public function __construct(
        public string $name,
        public string $phone,
        public string $email,
        public string $comment,
        public string $sentiment
    ) {}
}
