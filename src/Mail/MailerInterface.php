<?php

declare(strict_types=1);

namespace Seteban\Mail;

interface MailerInterface
{
    /** @throws MailerException */
    public function send(EmailMessage $message): void;
}
