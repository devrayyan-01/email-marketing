<?php

declare(strict_types=1);

namespace App\Mail;

use DomainException;
use Sendportal\Base\Factories\MailAdapterFactory;
use Sendportal\Base\Interfaces\MailAdapterInterface;
use Sendportal\Base\Models\EmailService;
use Sendportal\Base\Models\EmailServiceType;

final class WorkspaceMailFactory extends MailAdapterFactory
{
    public function adapter(EmailService $emailService): MailAdapterInterface
    {
        if (SendControl::paused((int) $emailService->workspace_id)) {
            throw new DomainException('Workspace sending is paused.');
        }
        if (!config('delivery.external')) {
            return parent::adapter($emailService);
        }
        if ((int) $emailService->type_id !== EmailServiceType::SMTP) {
            throw new DomainException('External delivery requires an approved SMTP service.');
        }

        // Derive tenancy from the persisted service, never from editable provider settings.
        return new SmtpAdapter($emailService->settings, (int) $emailService->workspace_id);
    }
}
