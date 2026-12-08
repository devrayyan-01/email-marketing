<?php

declare(strict_types=1);

namespace App\Outreach;

interface DnsTxtResolver
{
    /** @return list<string> */
    public function txt(string $host): array;
}
