<?php declare(strict_types=1);

namespace App\Service;

use App\Dto\AIResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final class GroqService
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire(env: 'GROQ_API_KEY')] private string $groqApiKey,
        #[Autowire(env: 'GROQ_API_VERSION')] private string $groqApiVersion,
    ) {}

    /**
     * Анализирует комментарий через Groq Cloud API и возвращает массив с тональностью и ответом.
     * При любой ошибке сети или таймауте возвращает null (Graceful fallback).
     */
    public function doGroqAnalyze(string $comment, string $userName): ?AIResponse
    {
        if (empty($this->groqApiKey)) {
            $this->logger->warning('Groq API ключ не задан или некорректен.');
            return null;
        }

        try {
            $response = $this->httpClient->request('POST', 'https://api.groq.com/openai/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->groqApiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => $this->groqApiVersion ?? "llama-3.3-70b-versatile",
                    'response_format' => ['type' => 'json_object'],
                    'max_tokens' => 500,
                    'temperature' => 0.5,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => "Ты — ИИ-помощник на сайте. Проанализируй комментарий пользователя. Ответь строго в формате JSON со следующими ключами: 'sentiment' (одно слово: Позитивный, Нейтральный или Негативный) и 'ai_response' (вежливый, краткий персонализированный ответ пользователю на русском языке, обращаясь по имени)."
                        ],
                        [
                            'role' => 'user',
                            'content' => "Имя пользователя: {$userName}.\nКомментарий: {$comment}"
                        ]
                    ],
                ],
                'timeout' => 15.0,
            ]);

            $data = $response->toArray();

            $rawJsonContent = $data['choices'][0]['message']['content'] ?? '{}';
            $content = json_decode($rawJsonContent, true);

            return AIResponse::fromArray($content);

        } catch (Throwable $e) {
            $this->logger->error('Ошибка при обращении к Groq API: ' . $e->getMessage(), [
                'exception' => $e
            ]);

            return null;
        }
    }
}
