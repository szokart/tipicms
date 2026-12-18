<?php

declare(strict_types=1);

namespace Tipi\Module\Forms;

final class InquiryMailer
{
    public function __construct(private readonly string $sender)
    {
    }

    public function __invoke(string $recipient, string $body): bool
    {
        return \Wind::sendMail($this->message($recipient, $body));
    }

    /** @return array<string,string> */
    public function message(string $recipient, string $body): array
    {
        return [
            'nadawca' => $this->sender,
            'odbiorca' => $recipient,
            'tytul' => 'Zapytanie ofertowe',
            'tresc' => nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false),
            'body_text' => $body,
        ];
    }
}
