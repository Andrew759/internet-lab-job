<?php declare(strict_types=1);

namespace App\Dto;

final readonly class AIResponse
{
    public function __construct(
        public string $sentiment = 'Нейтральный',
        public ?string $aiResponse = null,
    ) {}

    public static function fromArray(array $content): self
    {
        return new self(
            sentiment: $content['sentiment'] ?? 'Нейтральный',
            aiResponse: $content['ai_response'] ?? null,
        );
    }
}
