<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\EmailService;

final class MailboxReadiness
{
    public function inspect(object $mailbox): array
    {
        $service = EmailService::query()->where('workspace_id', $mailbox->workspace_id)->find($mailbox->email_service_id);
        $settings = $service?->settings ?? [];
        if (!is_array($settings)) $settings = [];
        $smtp = !empty($settings['host']) && !empty($settings['port'])
            && !empty($settings['username']) && !empty($settings['password'])
            && in_array(strtolower((string) ($settings['encryption'] ?? '')), ['tls', 'starttls', 'ssl', 'smtps', 'oauth2'], true);
        $imap = $mailbox->imap_host && $mailbox->imap_port && $mailbox->imap_tls;
        $oauth = strtolower((string) ($settings['encryption'] ?? '')) !== 'oauth2' ? 'not used'
            : ($mailbox->oauth_profile && ($settings['password'] ?? null) === $mailbox->oauth_profile ? 'profile referenced' : 'profile mismatch');
        $renewal = 'not available';
        if ($oauth === 'profile referenced') {
            $path = dirname(config('delivery.policy')).'/smtp-'.$mailbox->workspace_id.'-'.$mailbox->oauth_profile.'.token.status.json';
            $status = json_decode((string) @file_get_contents($path), true);
            if (is_array($status) && in_array($status['state'] ?? null, ['ready', 'retrying', 'renewal_required'], true)) {
                $renewal = $status['state'];
                if ($renewal === 'ready' && !empty($status['expires_at'])) {
                    try {
                        if (new \DateTimeImmutable($status['expires_at']) <= new \DateTimeImmutable('now')) $renewal = 'expired';
                    } catch (\Exception) { $renewal = 'status invalid'; }
                }
            }
        }
        $sender = DB::table('outreach_senders')->where('workspace_id', $mailbox->workspace_id)
            ->where('email', $mailbox->address)->first();
        $dns = $sender ? implode(' / ', [$sender->spf_status, $sender->dkim_status, $sender->dmarc_status]) : 'not checked';

        return ['smtp' => $smtp ? 'settings present' : 'settings incomplete',
            'imap' => $imap ? 'settings present' : 'not configured',
            'oauth' => $oauth, 'renewal' => $renewal, 'dns' => $dns,
            'expiry' => $mailbox->credential_expires_at && now('UTC')->greaterThanOrEqualTo($mailbox->credential_expires_at)
                ? 'expired' : ($mailbox->credential_expires_at ? 'date recorded' : 'not recorded')];
    }
}
