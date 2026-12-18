<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji — {{ $payroll->employee?->full_name }} — {{ $payroll->period?->label }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-slate-100 p-6">
<div class="mx-auto max-w-3xl">
    <div class="no-print mb-4 flex items-center justify-between">
        <a href="{{ url()->previous() }}" class="btn-secondary btn-sm">← Kembali</a>
        <button onclick="window.print()" class="btn-primary btn-sm">Cetak / Simpan PDF</button>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-start justify-between border-b border-slate-200 bg-slate-900 px-8 py-6 text-white">
            <div>
                <div class="text-xs uppercase tracking-widest text-slate-400">Slip Gaji</div>
                <div class="mt-1 text-xl font-bold">{{ $payroll->period?->company?->name }}</div>
                <div class="mt-1 max-w-sm text-[11px] text-slate-400">{{ $payroll->period?->company?->address }}, {{ $payroll->period?->company?->city }}</div>
            </div>
            <div class="text-right">
                <div class="text-xs uppercase tracking-widest text-slate-400">Periode</div>
                <div class="text-lg font-bold">{{ $payroll->period?->label }}</div>
            </div>
        </div>

        <div class="grid gap-4 border-b border-slate-100 px-8 py-5 sm:grid-cols-2">
            <div>
                <div class="text-[11px] uppercase text-slate-400">Karyawan</div>
                <div class="text-base font-bold text-slate-900">{{ $payroll->employee?->full_name }}</div>
                <div class="text-xs text-slate-500">{{ $payroll->employee?->code }} · {{ $payroll->employee?->position?->name }}</div>
            </div>
            <div class="sm:text-right">
                <div class="text-[11px] uppercase text-slate-400">Penempatan</div>
                <div class="text-sm font-medium">{{ $payroll->employee?->branch?->name }}</div>
                <div class="text-xs text-slate-500">{{ $payroll->employee?->department?->name }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase text-slate-400">Status PTKP</div>
                <div class="text-sm">{{ $payroll->employee?->tax_status }}</div>
            </div>
            <div class="sm:text-right">
                <div class="text-[11px] uppercase text-slate-400">Rekening</div>
                <div class="text-sm">{{ $payroll->employee?->bank_name }} · {{ $payroll->employee?->bank_account }}</div>
            </div>
        </div>

        <div class="px-8 py-6">
            <h3 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Pendapatan</h3>
            <table class="w-full text-sm">
                @foreach($payroll->details->where('kind', 'earning') as $row)
                    <tr class="border-b border-slate-100">
                        <td class="py-2 text-slate-600">{{ $row->label }}</td>
                        <td class="py-2 text-right font-medium">Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <tr class="border-b-2 border-slate-200">
                    <td class="py-2 font-semibold">Total bruto</td>
                    <td class="py-2 text-right font-bold">Rp {{ number_format($payroll->gross, 0, ',', '.') }}</td>
                </tr>
            </table>

            <h3 class="mb-3 mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">Potongan karyawan</h3>
            <table class="w-full text-sm">
                @foreach($payroll->details->where('kind', 'deduction') as $row)
                    <tr class="border-b border-slate-100">
                        <td class="py-2 text-slate-600">{{ $row->label }}</td>
                        <td class="py-2 text-right font-medium text-rose-600">- Rp {{ number_format($row->amount, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </table>

            <div class="mt-5 flex items-center justify-between rounded-xl bg-emerald-50 px-5 py-4">
                <div>
                    <div class="text-[11px] uppercase tracking-wide text-emerald-700">Gaji bersih (take home pay)</div>
                    <div class="text-xs text-emerald-600">Ditransfer ke rekening terdaftar</div>
                </div>
                <div class="text-2xl font-black text-emerald-800">Rp {{ number_format($payroll->net, 0, ',', '.') }}</div>
            </div>

            <h3 class="mb-3 mt-6 text-xs font-bold uppercase tracking-wider text-slate-500">Kontribusi perusahaan</h3>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach($payroll->details->where('kind', 'company_cost') as $row)
                    <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-xs">
                        <span class="text-slate-600">{{ $row->label }}</span>
                        <span class="font-semibold">Rp {{ number_format($row->amount, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-xs">
                <span class="font-semibold text-slate-700">Total beban perusahaan</span>
                <span class="font-bold">Rp {{ number_format($payroll->total_company_cost, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="flex items-start justify-between border-t border-slate-100 px-8 py-5 text-[11px] text-slate-500">
            <div>Slip ini dihasilkan otomatis oleh CakraHR dan sah tanpa tanda tangan basah.</div>
            <div class="text-right">
                <div>Diproses oleh</div>
                <div class="mt-6 font-semibold text-slate-700">{{ $payroll->period?->processed_by ?? 'Administrator' }}</div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
