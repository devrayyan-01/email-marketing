<?php

declare(strict_types=1);

namespace App\Outreach;

use RuntimeException;

final class SystemDnsTxtResolver implements DnsTxtResolver
{
    public function txt(string $host): array
    {
        $records = dns_get_record($host, DNS_TXT);
        if ($records === false) {
            throw new RuntimeException('DNS lookup failed');
        }

        return array_values(array_map(
            static fn (array $record): string => (string) ($record['txt'] ?? ''),
            $records
        ));
    }
}
