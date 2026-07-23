<?php declare(strict_types=1);

namespace App\Request;

use Misd\PhoneNumberBundle\Validator\Constraints\PhoneNumber;
use Symfony\Component\Validator\Constraints as Assert;
use OpenApi\Attributes as OA;

readonly class ContactRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Имя обязательно для заполнения.')]
        #[Assert\Length(min: 2, max: 100, minMessage: 'Имя слишком короткое.', maxMessage: 'Имя слишком длинное.')]
        #[OA\Property(description: "Имя пользователя", example: "Андрей")]
        public string $name,

        #[Assert\NotBlank(message: 'Телефон обязателен.')]
        #[PhoneNumber(
            type: PhoneNumber::MOBILE,
            defaultRegion: 'RU',
            message: 'Введен некорректный мобильный номер.'
        )]
        #[OA\Property(description: "Номер телефона в международном формате", example: "+79634823344")]
        public string $phone,

        #[Assert\NotBlank(message: 'Email обязателен для заполнения.')]
        #[Assert\Email(message: 'Неверный формат email.')]
        #[OA\Property(description: "Email для обратной связи", example: "andreyvelkov@example.com")]
        public string $email,

        #[Assert\NotBlank(message: 'Комментарий не может быть пустым.')]
        #[Assert\Length(max: 1000, maxMessage: 'Комментарий не должен превышать 1000 символов.')]
        #[OA\Property(description: "Текст обращения для анализа ИИ", example: "Мне очень нравится ваш сервис!")]
        public ?string $comment = null,
    ) {}
}