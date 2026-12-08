<?php

declare(strict_types=1);

namespace Seteban\Mail;

final readonly class EmailMessage
{
    public function __construct(
        public string $toEmail,
        public string $toName,
        public string $subject,
        public string $htmlBody,
        public string $textBody,
        public ?string $replyToEmail = null,
        public ?string $replyToName = null,
    ) {
    }
}
