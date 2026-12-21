<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::with('employee')->orderBy('name')->get(),
            'employees' => Employee::active()->orderBy('full_name')->get(),
            'roles' => ['admin' => 'Administrator', 'hr' => 'HR / Payroll', 'manager' => 'Manager Cabang', 'employee' => 'Karyawan'],
            'permissionOptions' => config('hris.permissions'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'role' => ['required', Rule::in(['admin', 'hr', 'manager', 'employee'])],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'password' => ['required', 'string', 'min:8'],
            'active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(config('hris.permissions')))],
        ]);

        $data['active'] = $request->boolean('active', true);
        $data['permissions'] = $request->input('permissions');
        $user = User::create($data);

        ActivityLogger::log('create', 'user', $user->id, "Tambah akun {$user->email}");

        return back()->with('success', 'Akun pengguna dibuat.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'hr', 'manager', 'employee'])],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(config('hris.permissions')))],
        ]);

        $data['active'] = $request->boolean('active');
        $data['permissions'] = $request->input('permissions');

        if ($user->id === $request->user()->id && (! $data['active'] || $data['role'] !== 'admin')) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan atau menurunkan role akun sendiri.']);
        }

        $user->update($data);
        ActivityLogger::log('update', 'user', $user->id, "Ubah akun {$user->email}");

        return back()->with('success', 'Akun pengguna diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:8']]);
        $user->update(['password' => $data['password']]);

        ActivityLogger::log('update', 'user', $user->id, "Reset kata sandi {$user->email}");

        return back()->with('success', 'Kata sandi pengguna diperbarui.');
    }
}
