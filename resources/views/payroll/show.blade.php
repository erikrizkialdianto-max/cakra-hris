@extends('layouts.app')

@section('title', 'Payroll '.$period->label)
@section('heading', 'Payroll '.$period->label)
@section('subheading', $period->company?->name.' · '.$period->status_label)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('payroll.index') }}" class="btn-secondary btn-sm">← Semua periode</a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.payroll.csv', ['period' => $period->id]) }}" class="btn-secondary btn-sm">Export CSV</a>
            @if($period->status !== 'closed')
                <form method="POST" action="{{ route('payroll.process', $period) }}">
                    @csrf
                    <button class="btn-primary btn-sm" onclick="return confirm('Proses payroll periode ini? Data payroll sebelumnya akan dihitung ulang.')">
                        {{ $period->status === 'processed' ? 'Proses ulang' : 'Proses payroll' }}
                    </button>
                </form>
            @endif
            @if($period->status === 'processed')
                <form method="POST" action="{{ route('payroll.close', $period) }}">
                    @csrf
                    <button class="btn-warning btn-sm" onclick="return confirm('Tutup periode? Setelah ditutup tidak dapat diproses ulang.')">Tutup periode</button>
                </form>
            @endif
            @if($period->status === 'draft')
                <form method="POST" action="{{ route('payroll.destroy', $period) }}">
                    @csrf @method('DELETE')
                    <button class="btn-danger btn-sm" onclick="return confirm('Hapus periode draft ini?')">Hapus</button>
                </form>
            @endif
        </div>
    </div>

    @if($period->processed_at)
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs text-emerald-800">
            Diproses {{ $period->processed_at->format('d M Y H:i') }} oleh {{ $period->processed_by }}.
            @if($period->closed_at) Ditutup {{ $period->closed_at->format('d M Y H:i') }}. @endif
        </div>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="stat"><div class="stat-label">Karyawan</div><div class="stat-value">{{ $summary['count'] }}</div></div>
        <div class="stat"><div class="stat-label">Total bruto</div><div class="stat-value text-base">Rp {{ number_format($summary['gross'], 0, ',', '.') }}</div></div>
        <div class="stat"><div class="stat-label">Total netto</div><div class="stat-value text-base text-emerald-700">Rp {{ number_format($summary['net'], 0, ',', '.') }}</div></div>
        <div class="stat"><div class="stat-label">Beban perusahaan</div><div class="stat-value text-base">Rp {{ number_format($summary['company_cost'], 0, ',', '.') }}</div></div>
    </div>

    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        <div class="card p-4 text-xs text-slate-600">PPh 21: <b>Rp {{ number_format($summary['pph21'], 0, ',', '.') }}</b></div>
        <div class="card p-4 text-xs text-slate-600">BPJS karyawan: <b>Rp {{ number_format($summary['bpjs_employee'], 0, ',', '.') }}</b></div>
        <div class="card p-4 text-xs text-slate-600">BPJS perusahaan: <b>Rp {{ number_format($summary['bpjs_company'], 0, ',', '.') }}</b></div>
    </div>

    <div class="mt-6 card">
        <div class="card-header">
            <div class="card-title">Rincian payroll</div>
            <form method="GET" class="flex gap-2">
                <input name="q" value="{{ request('q') }}" class="input w-44" placeholder="Cari karyawan">
                <select name="branch" class="input w-40">
                    <option value="">Semua cabang</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(request('branch') == $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
                <button class="btn-secondary btn-sm">Filter</button>
            </form>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Karyawan</th><th class="text-right">Gaji pokok</th><th class="text-right">Tunjangan</th>
                    <th class="text-right">Lembur</th><th class="text-right">Bruto</th><th class="text-right">BPJS</th>
                    <th class="text-right">PPh 21</th><th class="text-right">Netto</th><th class="text-right">Slip</th>
                </tr>
                </thead>
                <tbody>
                @forelse($payrolls as $payroll)
                    <tr>
                        <td>
                            <div class="font-medium">{{ $payroll->employee?->full_name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $payroll->employee?->code }} · {{ $payroll->employee?->branch?->name }}</div>
                        </td>
                        <td class="text-right">{{ number_format($payroll->basic_salary, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($payroll->allowances, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($payroll->overtime_pay, 0, ',', '.') }}</td>
                        <td class="text-right font-medium">{{ number_format($payroll->gross, 0, ',', '.') }}</td>
                        <td class="text-right text-rose-600">{{ number_format($payroll->bpjs_kesehatan_employee + $payroll->bpjs_tk_employee, 0, ',', '.') }}</td>
                        <td class="text-right text-rose-600">{{ number_format($payroll->pph21, 0, ',', '.') }}</td>
                        <td class="text-right font-bold text-emerald-700">{{ number_format($payroll->net, 0, ',', '.') }}</td>
                        <td class="text-right">
                            <a href="{{ route('payroll.payslip', $payroll) }}" class="btn-secondary btn-sm">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-slate-500">
                        Belum ada data payroll. Klik <b>Proses payroll</b> untuk menghitung.
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
