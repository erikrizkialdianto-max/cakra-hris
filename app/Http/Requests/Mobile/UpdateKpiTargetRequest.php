<?php

namespace App\Http\Requests\Mobile;

class UpdateKpiTargetRequest extends MobileFormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'kpi_target' => ['required', 'string', 'max:2000'],
        ];
    }
}
