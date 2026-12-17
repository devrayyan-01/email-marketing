<?php
// Self-contained, offline defensive checks. No application bootstrap, credentials or database.
declare(strict_types=1);

namespace Illuminate\Http {
    class Request {
        public function __construct(public int $workspace, public int $period = 6, public string $email = '') {}
        public function user(): self { return $this; }
        public function currentWorkspaceId(): int { return $this->workspace; }
        public function validate($rules): array { return ['recipient' => $this->email]; }
        public function query($key): ?string { return null; }
        public function integer($key, $default): int { return $this->period; }
    }
}
namespace Illuminate\Support\Facades {
    final class DB {
        public static int $version = 1;
        public static bool $snapshot = false;
        public static function transactionLevel(): int { return (int) self::$snapshot; }
        public static function table($name): self { return new self(); }
        public function where($column, $workspace): self { return $this; }
        public function value($field): int { return self::$version; }
    }
    final class Cache {
        public static array $values = [];
        public static function get($key) { return self::$values[$key] ?? null; }
        public static function put($key, $value, $ttl): void {
            if ($ttl > 60 || $ttl < 1) throw new \LogicException('Unbounded cache lifetime');
            self::$values[$key] = $value;
        }
    }
}
namespace Sendportal\Base\Http\Controllers { class DashboardController {} }
namespace App\Services {
    final class DashboardPerformance {
        public static int $calls = 0;
        public function data($id, $email, $period): array {
            self::$calls++;
            return ['current_month'=>now()->format('Y-m'), 'marker'=>[$id, $period, $email, \Illuminate\Support\Facades\DB::$version]];
        }
    }
}
namespace {
    use App\Http\Controllers\PerformanceDashboardController;
    use App\Services\DashboardPerformance;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Cache;
    use Illuminate\Support\Facades\DB;

    function app(string $class): object { return new $class(); }
    function now(): DateTimeImmutable { return new DateTimeImmutable('2026-12-17'); }
    require $argv[1];
    function checkView(int $workspace, int $period, string $address = ''): void {
        $data = (new PerformanceDashboardController())->dashboardData(new Request($workspace, $period, $address));
        if ($data['marker'] !== [$workspace, $period, $address, DB::$version]) {
            throw new LogicException('Dashboard data crossed a cache boundary');
        }
    }
    checkView(1, 6);
    checkView(1, 6);
    if (DashboardPerformance::$calls !== 1) throw new LogicException('Cache miss on identical request');
    checkView(2, 6);
    checkView(1, 3);
    checkView(1, 6);
    $prior = Cache::$values;
    checkView(1, 6, 'sample@example.test');
    DB::$snapshot = true;
    DB::$version++;
    checkView(1, 6);
    if (Cache::$values !== $prior) throw new LogicException('Filtered or transaction data was cached');
    DB::$snapshot = false;
    checkView(1, 6);
    if (count(Cache::$values) !== 3) throw new LogicException('Stale revision created another cache entry');
    echo "PASS two workspaces, periods, filtered recipient, transaction isolation, stale revision, TTL and bounded keys\n";
}
