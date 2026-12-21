<?php

declare(strict_types=1);

namespace App\Http;

use Sendportal\Base\Http\Requests\CampaignDispatchRequest;

final class TargetedDispatchRequest extends CampaignDispatchRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        if ($this->input('recipients') === 'picked') {
            $rules['tags'] = array_values(array_filter($rules['tags'], fn ($rule) =>
                !is_string($rule) || !str_starts_with($rule, 'required_unless:')));
        }
        return $rules;
    }
}
