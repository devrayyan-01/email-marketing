<?php

require __DIR__.'/../vendor/autoload.php';

use App\Outreach\SequenceSchedule;

$enrollment = (object) ['started_at' => '2026-12-17 10:00:00'];
$future = (object) ['scheduled_at' => '2026-12-18 12:00:00', 'delay_hours' => 3];
$past = (object) ['scheduled_at' => '2026-12-17 09:00:00', 'delay_hours' => 3];
$relative = (object) ['scheduled_at' => null, 'delay_hours' => 3];
if (SequenceSchedule::dueAt($enrollment, $future, null)->format('Y-m-d H:i:s') !== '2026-12-18 12:00:00'
    || SequenceSchedule::dueAt($enrollment, $relative, null)->format('Y-m-d H:i:s') !== '2026-12-17 13:00:00'
    || SequenceSchedule::dueAt($enrollment, $relative, (object) ['sent_at' => '2026-12-18 12:00:00'])->format('Y-m-d H:i:s') !== '2026-12-18 15:00:00'
    || SequenceSchedule::nextEligible($enrollment, [$past, $future]) !== $future
    || SequenceSchedule::nextEligible($enrollment, [$past, $relative]) !== $relative
    || SequenceSchedule::nextEligible($enrollment, [$past]) !== null) {
    throw new RuntimeException('Calendar schedule check failed');
}
echo "Calendar schedule checks passed\n";
