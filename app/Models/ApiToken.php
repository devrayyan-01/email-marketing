<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\ApiTokenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Models\BaseModel;

/**
 * @property int $id
 * @property string $api_token
 * @property string $description
 * @property int $workspace_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 *
 * @method static ApiTokenFactory factory
 */
class ApiToken extends BaseModel
{
    use HasFactory;

    /** @var array */
    protected $guarded = [];

    /**
     * @var array
     */
    protected function casts(): array
    {
        return [
            'workspace_id' => 'integer',
        ];
    }

    public static function resolveWorkspaceId($rawHeaderValue): ?int
    {
        if (!is_string($rawHeaderValue) || $rawHeaderValue === '' || strlen($rawHeaderValue) > 255 || str_starts_with($rawHeaderValue, 'sha256:')) {
            return null;
        }
        $digest = 'sha256:'.hash('sha256', $rawHeaderValue);
        $apiTokenInstance = self::whereIn('api_token', [$digest, $rawHeaderValue])->first();
        if (! $apiTokenInstance) {
            return null;
        }
        if ($apiTokenInstance->api_token !== $digest) {
            self::whereKey($apiTokenInstance->id)->where('api_token', $rawHeaderValue)->update(['api_token' => $digest]);
        }

        // A token belongs to its creator. A former editor who becomes a reviewer
        // must not retain write access through a token minted before that change.
        if ($apiTokenInstance->created_by !== null) {
            $role = DB::table('workspace_users')
                ->where('workspace_id', $apiTokenInstance->workspace_id)
                ->where('user_id', $apiTokenInstance->created_by)
                ->value('role');
            return in_array($role, ['owner', 'member'], true) ? $apiTokenInstance->workspace_id : null;
        }

        // Existing tokens predate ownership tracking. If reviewers exist, there
        // is no safe way to prove they did not receive one of these shared tokens.
        $hasReviewer = DB::table('workspace_users')->where('workspace_id', $apiTokenInstance->workspace_id)
            ->where('role', 'reviewer')->exists();
        return $hasReviewer ? null : $apiTokenInstance->workspace_id;
    }
}
