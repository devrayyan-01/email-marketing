<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\CampaignReadinessController;
use PHPUnit\Framework\TestCase;

final class CampaignReadinessContentTest extends TestCase
{
    public function test_reports_missing_content_and_unsafe_links_without_claiming_external_validation(): void
    {
        $result = CampaignReadinessController::contentChecks(' ', '<a href="javascript:alert(1)">Click</a><a href="https://example.com">Open</a>');

        self::assertFalse($result['subject_present']);
        self::assertTrue($result['body_present']);
        self::assertSame(2, $result['links_checked']);
        self::assertSame(1, $result['unsafe_links']);
        self::assertStringContainsString('Not checked', $result['broken_links']);
    }

    public function test_detects_empty_body(): void
    {
        $result = CampaignReadinessController::contentChecks('Hello', '<div><br></div>');

        self::assertFalse($result['body_present']);
        self::assertSame(0, $result['links_checked']);
    }
}
