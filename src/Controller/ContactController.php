<?php declare(strict_types=1);

namespace App\Controller;

use App\Request\ContactRequest;
use App\Response\ContactResponse;
use App\Service\ContactHandler;
use Nelmio\ApiDocBundle\Attribute\Model;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

final class ContactController
{
    #[Route('/api/contact', methods: ['POST'])]
    #[OA\Post(
        path: '/api/contact',
        description: 'Принимает контактные данные, валидирует их, анализирует комментарий с помощью Groq AI и отправляет email-уведомления.',
        summary: 'Отправка обратной связи'
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref:  new Model(type: ContactRequest::class))
    )]
    #[OA\Response(
        response: 201,
        description: 'Форма успешно обработана',
        content: new OA\JsonContent(ref: new Model(type: ContactResponse::class))
    )]
    #[OA\Response(
        response: 422,
        description: 'Ошибка валидации входных данных (неверный формат email, телефона и т.д.)'
    )]
    #[OA\Response(
        response: 429,
        description: 'Превышен лимит запросов (Rate Limiting)'
    )]
    #[OA\Response(
        response: 503,
        description: 'Внешние сервисы (SMTP-транспорт или ИИ API) временно недоступны'
    )]
    public function __invoke(
        #[MapRequestPayload] ContactRequest $contactRequest,
        Request $request,
        ContactHandler $contactHandler
    ): ContactResponse {
        $sentiment = $contactHandler->handle($contactRequest, $request->getClientIp());

        return new ContactResponse(
            $contactRequest->name,
            $contactRequest->phone,
            $contactRequest->email,
            $contactRequest->comment,
            $sentiment
        );
    }
}
