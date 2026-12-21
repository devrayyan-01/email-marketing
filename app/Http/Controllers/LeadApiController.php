<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\LeadApiResource;
use App\Services\LeadRepository;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Api\SubscribersController;
use Sendportal\Base\Http\Requests\Api\SubscriberStoreRequest;
use Sendportal\Base\Http\Requests\Api\SubscriberUpdateRequest;
use Sendportal\Base\Http\Resources\Subscriber as SubscriberResource;

final class LeadApiController extends SubscribersController
{
    public function index(): AnonymousResourceCollection
    {
        return LeadApiResource::collection($this->subscribers->paginate(Sendportal::currentWorkspaceId(), 'last_name'));
    }

    public function show(int $id): SubscriberResource
    {
        return new LeadApiResource(parent::show($id)->resource);
    }

    public function store(SubscriberStoreRequest $request): SubscriberResource
    {
        return DB::transaction(function () use ($request) {
            LeadRepository::validateLists(Sendportal::currentWorkspaceId(), $request->validated('tags'));
            return new LeadApiResource(parent::store($request)->resource);
        });
    }

    public function update(SubscriberUpdateRequest $request, int $id): SubscriberResource
    {
        return DB::transaction(function () use ($request, $id) {
            LeadRepository::validateLists(Sendportal::currentWorkspaceId(), $request->validated('tags'));
            return new LeadApiResource(parent::update($request, $id)->resource);
        });
    }
}
