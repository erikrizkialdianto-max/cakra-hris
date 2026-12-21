<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompanySwitchController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
        ]);

        abort_unless(in_array((int) $data['company_id'], $request->user()->accessibleCompanyIds(), true), 403, 'Perusahaan di luar akses Anda.');

        $request->session()->put('active_company_id', (int) $data['company_id']);

        $company = Company::findOrFail($data['company_id']);
        ActivityLogger::log('update', 'company', $company->id, 'Beralih ke perusahaan aktif '.$company->name);

        return back()->with('success', 'Perusahaan aktif: '.$company->name);
    }
}
