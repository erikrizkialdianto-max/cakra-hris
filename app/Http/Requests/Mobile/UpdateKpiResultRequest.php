<?php

namespace App\Http\Requests\Mobile;

class UpdateKpiResultRequest extends MobileFormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'kpi_result' => ['required', 'string', 'max:2000'],
            'kpi_achievement_pct' => ['nullable', 'integer', 'between:0,100'],
        ];
    }
}
