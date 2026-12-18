@php($attendance = $myAttendance ?? null)
<div class="card mb-4">
    <div class="card-body flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-xl">⏱️</div>
            <div>
                <div class="text-sm font-semibold text-slate-800">
                    Absensi mandiri &mdash; {{ now()->isoFormat('dddd, D MMMM Y') }}
                </div>
                <div class="text-xs text-slate-500">
                    @if($attendance?->check_in)
                        Masuk <span class="font-semibold text-slate-700">{{ $attendance->check_in }}</span>
                        @if($attendance->check_out)
                            &middot; Pulang <span class="font-semibold text-slate-700">{{ $attendance->check_out }}</span>
                        @endif
                        &middot; Status: <span class="font-semibold text-slate-700">{{ $attendance->status_label }}</span>
                    @else
                        Anda belum absen masuk hari ini.
                    @endif
                </div>
            </div>
        </div>
        <div class="flex flex-col items-end gap-1">
            <a href="{{ route('mobile.attendance') }}" class="btn-primary btn-sm">📱 Absensi Mobile</a>
            <span class="text-[10px] text-slate-400">Wajib GPS + selfie + KPI</span>
        </div>
    </div>
</div>
