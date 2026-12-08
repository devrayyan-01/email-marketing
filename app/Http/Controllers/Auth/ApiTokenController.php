<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiTokens\ApiTokenStoreRequest;
use App\Repositories\ApiTokenRepository;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Sendportal\Base\Facades\Sendportal;

class ApiTokenController extends Controller
{
    /** @var ApiTokenRepository */
    private $apiTokensRepo;

    public function __construct(ApiTokenRepository $apiTokensRepo)
    {
        $this->apiTokensRepo = $apiTokensRepo;
    }

    /**
     * @throws Exception
     */
    public function index(): View
    {
        $tokens = $this->apiTokensRepo->all(Sendportal::currentWorkspaceId());

        return view('api-tokens.index', compact('tokens'));
    }

    /**
     * @throws Exception
     */
    public function store(ApiTokenStoreRequest $request): RedirectResponse
    {
        $input = $request->validated();

        $newToken = Str::random(32);

        $this->apiTokensRepo->store(
            Sendportal::currentWorkspaceId(),
            ['api_token' => 'sha256:'.hash('sha256', $newToken), 'description' => $input['description'], 'created_by' => $request->user()->id]
        );

        return redirect()
            ->route('api-tokens.index')->with('issued_api_token', $newToken);
    }

    /**
     * @throws Exception
     */
    public function destroy(int $tokenId): RedirectResponse
    {
        $this->apiTokensRepo->destroy(Sendportal::currentWorkspaceId(), $tokenId);

        return redirect()->back();
    }
}
