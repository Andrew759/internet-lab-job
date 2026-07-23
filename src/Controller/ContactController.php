<?php declare(strict_types=1);

namespace App\Controller;

use App\Request\ContactRequest;
use App\Response\ContactResponse;
use App\Service\ContactHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ContactController
{
    #[Route('/api/contact', methods: ['POST'])]
    public function __invoke(
        ContactRequest $contactRequest,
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
