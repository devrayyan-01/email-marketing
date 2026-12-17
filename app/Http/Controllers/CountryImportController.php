<?php

namespace App\Http\Controllers;

use App\Services\LeadGeography;
use App\Services\LeadQualification;
use Illuminate\Validation\Rule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Rap2hpoutre\FastExcel\FastExcel;
use Sendportal\Base\Facades\Sendportal;
use Sendportal\Base\Http\Controllers\Subscribers\SubscribersImportController;
use Sendportal\Base\Http\Requests\SubscribersImportRequest;

final class CountryImportController extends SubscribersImportController
{
    public function store(SubscribersImportRequest $request): RedirectResponse
    {
        $workspace = Sendportal::currentWorkspaceId();
        $request->validate([
            'contact_type' => ['sometimes', 'required', 'string', 'in:prospect,subscribed'],
            'qualification' => ['sometimes', 'required', 'string', Rule::in(array_keys(LeadQualification::OPTIONS))],
        ]);
        $qualification = app(LeadQualification::class);
        $row = 1;
        $created = $updated = 0;
        $file = $request->file('file')->storeAs('imports', Str::uuid().'.csv', 'local');
        try {
            DB::transaction(function () use ($qualification, $file, $request, $workspace, &$row, &$created, &$updated) {
                $statusId = $qualification->beginImport(
                    $workspace, $request->input('qualification', 'qualified'), $request->input('contact_type', 'prospect') === 'prospect'
                );
                (new FastExcel())->configureCsv(',')->import(Storage::disk('local')->path($file), function (array $line) use ($statusId, $request, $workspace, &$row, &$created, &$updated) {
                    $row++;
                    $data = Arr::only($line, ['id', 'email', 'first_name', 'last_name']);
                    if (empty($data['id'])) unset($data['id']);
                    try {
                        $this->validateData($data);
                        $code = LeadGeography::validateCountry($line['country_code'] ?? $line['country'] ?? null);
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(['file' => "Row {$row}: ".implode(' ', Arr::flatten($e->errors()))]);
                    }
                    $data['tags'] = $request->input('tags', []);
                    $subscriber = $this->subscriberService->import($workspace, $data);
                    if ((int) $subscriber->workflow_status_id !== $statusId) {
                        DB::table('sendportal_subscribers')->where('workspace_id', $workspace)
                            ->where('id', $subscriber->id)->update(['workflow_status_id'=>$statusId]);
                    }
                    if ($code) LeadGeography::storeCountry($workspace, $data['email'], $code);
                    $subscriber->wasRecentlyCreated ? $created++ : $updated++;
                });
            });
        } finally {
            $qualification->endImport($workspace);
            Storage::disk('local')->delete($file);
        }
        return redirect()->route('sendportal.subscribers.index')->with('success', "Imported {$created} new leads and updated {$updated}.");
    }
}
