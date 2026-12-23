<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

use App\Automation\Schedule;
use Carbon\CarbonImmutable;

$flow = (object)['working_hours_only'=>true,'weekends_allowed'=>false,'workday_start'=>'09:00:00','workday_end'=>'17:00:00'];
$friday = CarbonImmutable::parse('2026-12-25 16:30:00','UTC');
$due = Schedule::wait($friday,60,true,$flow,'UTC');
if ($due->format('Y-m-d H:i') !== '2026-12-28 09:30') throw new RuntimeException('Working minute wait crossed closed days');
$due = Schedule::nextOpen(CarbonImmutable::parse('2026-12-27 12:00:00','UTC'),$flow,'Asia/Karachi');
if ($due->format('Y-m-d H:i') !== '2026-12-28 04:00') throw new RuntimeException('Lead time zone or weekend failed');
echo "Journey schedule passed\n";
