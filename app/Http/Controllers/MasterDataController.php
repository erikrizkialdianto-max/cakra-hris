<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\Shift;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class MasterDataController extends Controller
{
    private const MODELS = [
        'company' => Company::class,
        'branch' => Branch::class,
        'department' => Department::class,
        'position' => Position::class,
        'shift' => Shift::class,
        'leave-type' => LeaveType::class,
    ];

    public function index(): View
    {
        return view('master.index', [
            'companies' => Company::orderBy('name')->get(),
            'branches' => Branch::with('company')->orderBy('name')->get(),
            'departments' => Department::with('company')->orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
            'shifts' => Shift::orderBy('start_time')->get(),
            'leaveTypes' => LeaveType::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $model = $this->model($type);
        $data = $request->validate($this->rules($type));
        $row = $model::create($data);

        ActivityLogger::log('create', $type, $row->getKey(), 'Tambah data master '.$type);

        return back()->with('success', 'Data master berhasil ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $model = $this->model($type);
        /** @var Model $row */
        $row = $model::findOrFail($id);
        $row->update($request->validate($this->rules($type, $row)));

        ActivityLogger::log('update', $type, $row->getKey(), 'Ubah data master '.$type);

        return back()->with('success', 'Data master diperbarui.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $model = $this->model($type);
        $row = $model::findOrFail($id);

        try {
            $row->delete();
        } catch (\Throwable $exception) {
            return back()->withErrors(['master' => 'Data tidak dapat dihapus karena masih digunakan.']);
        }

        ActivityLogger::log('delete', $type, $id, 'Hapus data master '.$type);

        return back()->with('success', 'Data master dihapus.');
    }

    private function model(string $type): string
    {
        if (! isset(self::MODELS[$type])) {
            throw new InvalidArgumentException('Tipe data master tidak dikenal.');
        }

        return self::MODELS[$type];
    }

    private function rules(string $type, ?Model $row = null): array
    {
        return match ($type) {
            'company' => [
                'code' => ['required', 'string', 'max:20', Rule::unique('companies', 'code')->ignore($row)],
                'name' => ['required', 'string', 'max:160'],
                'address' => ['nullable', 'string', 'max:500'],
                'city' => ['nullable', 'string', 'max:80'],
                'npwp' => ['nullable', 'string', 'max:40'],
                'bpjs_kesehatan_no' => ['nullable', 'string', 'max:40'],
                'bpjs_tk_no' => ['nullable', 'string', 'max:40'],
            ],
            'branch' => [
                'company_id' => ['required', 'exists:companies,id'],
                'code' => ['required', 'string', 'max:20', Rule::unique('branches', 'code')->ignore($row)],
                'name' => ['required', 'string', 'max:120'],
                'city' => ['nullable', 'string', 'max:80'],
                'address' => ['nullable', 'string', 'max:500'],
            ],
            'department' => [
                'company_id' => ['required', 'exists:companies,id'],
                'code' => ['required', 'string', 'max:20'],
                'name' => ['required', 'string', 'max:120'],
            ],
            'position' => [
                'code' => ['required', 'string', 'max:20', Rule::unique('positions', 'code')->ignore($row)],
                'name' => ['required', 'string', 'max:120'],
                'level' => ['nullable', 'string', 'max:40'],
            ],
            'shift' => [
                'code' => ['required', 'string', 'max:20', Rule::unique('shifts', 'code')->ignore($row)],
                'name' => ['required', 'string', 'max:60'],
                'start_time' => ['required', 'date_format:H:i'],
                'end_time' => ['required', 'date_format:H:i'],
                'is_cross_day' => ['nullable', 'boolean'],
            ],
            'leave-type' => [
                'code' => ['required', 'string', 'max:20', Rule::unique('leave_types', 'code')->ignore($row)],
                'name' => ['required', 'string', 'max:80'],
                'deduct_balance' => ['nullable', 'boolean'],
                'paid' => ['nullable', 'boolean'],
            ],
        };
    }
}
