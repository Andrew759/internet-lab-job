<?php declare(strict_types=1);

namespace App\Service;

use App\Request\ContactRequest;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Throwable;

final readonly class ContactHandler
{
    public function __construct(
        #[Target('contact_api_limiter')]
        private RateLimiterFactoryInterface $rateLimiter,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private GroqService $groqService,
        #[Autowire(env: 'SITE_EMAIL')]
        private string $siteEmail,
        #[Autowire(env: 'OWNER_EMAIL')]
        private string $ownerEmail
    ) {}

    public function handle(ContactRequest $contactRequest, ?string $clientIp): string
    {
        $this->logger->info('Contact form submitted', [
            'name' => $contactRequest->name,
            'email' => $contactRequest->email,
            'phone' => $contactRequest->phone
        ]);

        $this->checkRateLimit($clientIp);

        $aiData = $this->getAiResult($contactRequest);

        $this->sendEmails($contactRequest, $aiData['sentiment'], $aiData['body']);

        return $aiData['sentiment'];
    }

    private function checkRateLimit(?string $clientIp): void
    {
        $limiter = $this->rateLimiter->create($clientIp);
        if (false === $limiter->consume()->isAccepted()) {
            $this->logger->warning('Превышен лимит запросов к API контактов', ['ip' => $clientIp]);
            throw new TooManyRequestsHttpException(retryAfter: 60, message: 'Too many requests');
        }
    }

    /**
     * @return array{sentiment: string, body: string}
     */
    private function getAiResult(ContactRequest $contactRequest): array
    {
        $sentiment = 'Не определён (AI недоступен)';
        $fallbackUsed = false;
        $userMailBody = null;

        try {
            $aiResult = $this->groqService->doGroqAnalyze($contactRequest->comment, $contactRequest->name);

            $sentiment = $aiResult->sentiment;
            $userMailBody = $aiResult->aiResponse;
        } catch (Throwable $e) {
            $this->logger->error('Ошибка при обращении к Groq Service: ' . $e->getMessage(), ['exception' => $e]);
            $fallbackUsed = true;
        }

        if ($userMailBody === null) {
            $userMailBody = sprintf(
                "Здравствуйте, %s!\nМы получили ваше сообщение.\n\nВаш комментарий:\n%s",
                $contactRequest->name, $contactRequest->comment
            );
            $fallbackUsed = true;
        }

        $this->logger->info('AI Анализ завершен', ['sentiment' => $sentiment, 'fallback_used' => $fallbackUsed]);

        return ['sentiment' => $sentiment, 'body' => $userMailBody];
    }

    private function sendEmails(ContactRequest $contactRequest, string $sentiment, string $userMailBody): void
    {
        $ownerEmailMessage = new Email()
            ->from($this->siteEmail)
            ->to($this->ownerEmail)
            ->subject('Новая заявка с формы обратной связи')
            ->text(sprintf(
                "Имя: %s\nТелефон: %s\nEmail: %s\nТональность (AI): %s\n\nКомментарий:\n%s",
                $contactRequest->name, $contactRequest->phone, $contactRequest->email, $sentiment, $contactRequest->comment
            ));

        $userEmailMessage = new Email()
            ->from($this->siteEmail)
            ->to($contactRequest->email)
            ->subject('Ваше обращение принято')
            ->text($userMailBody);

        try {
            $this->mailer->send($ownerEmailMessage);
            $this->mailer->send($userEmailMessage);
        } catch (TransportExceptionInterface $e) {
            $this->logger->critical('транспортная ошибка Mailer: ' . $e->getMessage(), [
                'exception' => $e,
                'email_to_owner' => $this->ownerEmail,
                'email_to_user' => $contactRequest->email
            ]);

            throw new ServiceUnavailableHttpException(message: "В данный момент отправка уведомлений недоступна", previous: $e);
        }
    }
}
