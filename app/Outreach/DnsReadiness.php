<?php

declare(strict_types=1);

namespace App\Outreach;

use Throwable;

final class DnsReadiness
{
    private DnsTxtResolver $resolver;

    public function __construct(?DnsTxtResolver $resolver = null)
    {
        $this->resolver = $resolver ?? new SystemDnsTxtResolver();
    }

    /** @return array{spf:string,dkim:string,dmarc:string,error:?string} */
    public function check(string $domain, ?string $selector): array
    {
        $result = ['spf' => 'unchecked', 'dkim' => 'unchecked', 'dmarc' => 'unchecked', 'error' => null];
        try {
            $result['spf'] = $this->present($this->resolver->txt($domain), '/^v=spf1(?:\s|$)/i');
        } catch (Throwable $e) {
            $result['spf'] = 'error';
            $result['error'] = 'SPF lookup failed';
        }

        if ($selector !== null && $selector !== '') {
            try {
                $result['dkim'] = $this->present(
                    $this->resolver->txt($selector . '._domainkey.' . $domain),
                    '/(?:^|\s)v=DKIM1(?:;|\s|$).*\bp=[A-Za-z0-9+\/=]+/i'
                );
            } catch (Throwable $e) {
                $result['dkim'] = 'error';
                $result['error'] = trim(($result['error'] ? $result['error'] . '; ' : '') . 'DKIM lookup failed');
            }
        }

        try {
            $result['dmarc'] = $this->dmarcPolicy($this->resolver->txt('_dmarc.' . $domain));
        } catch (Throwable $e) {
            $result['dmarc'] = 'error';
            $result['error'] = trim(($result['error'] ? $result['error'] . '; ' : '') . 'DMARC lookup failed');
        }

        return $result;
    }

    /** @param list<string> $records */
    private function present(array $records, string $pattern): string
    {
        foreach ($records as $record) {
            if (preg_match($pattern, trim($record)) === 1) {
                return 'present';
            }
        }

        return 'missing';
    }

    /** @param list<string> $records */
    private function dmarcPolicy(array $records): string
    {
        foreach ($records as $record) {
            if (preg_match('/^v=DMARC1\s*;/i', trim($record)) !== 1) {
                continue;
            }
            if (preg_match('/(?:^|;)\s*p=(none|quarantine|reject)(?:;|\s|$)/i', $record, $match) === 1) {
                return strtolower($match[1]);
            }
            return 'invalid';
        }

        return 'missing';
    }
}
