<?php declare(strict_types=1);

namespace App\Request;

final readonly class DummyRequest
{
    public function __construct(
        public int $id,
        public ?string $name = null,
    ) {}
}