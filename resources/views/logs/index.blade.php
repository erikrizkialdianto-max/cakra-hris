@extends('layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Audit Log')
@section('subheading', 'Jejak aktivitas pengguna pada sistem')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap items-end gap-2">
        <div>
            <label class="label">Aksi</label>
            <select name="action" class="input w-36">
                <option value="">Semua</option>
                @foreach($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Entitas</label>
            <select name="entity" class="input w-40">
                <option value="">Semua</option>
                @foreach($entities as $entity)
                    <option value="{{ $entity }}" @selected(request('entity') === $entity)>{{ $entity }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Cari</label>
            <input name="q" value="{{ request('q') }}" class="input w-52" placeholder="Nama / detail">
        </div>
        <button class="btn-secondary">Filter</button>
    </form>

    <div class="card">
        <div class="card-header">
            <div class="card-title">Riwayat aktivitas</div>
            <span class="text-xs text-slate-500">{{ $logs->total() }} catatan</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>Detail</th><th>IP</th></tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap text-xs">
                            {{ $log->created_at?->format('d/m/Y H:i') }}
                            <div class="text-[10px] text-slate-400">{{ $log->created_at?->diffForHumans() }}</div>
                        </td>
                        <td class="font-medium">{{ $log->actor_name }}</td>
                        <td>
                            <span class="{{ $log->action === 'delete' || $log->action === 'reject' ? 'badge-rose' : ($log->action === 'create' || $log->action === 'approve' ? 'badge-green' : 'badge-slate') }}">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="text-xs">{{ $log->entity }}{{ $log->entity_id ? '#'.$log->entity_id : '' }}</td>
                        <td class="max-w-xs truncate text-xs text-slate-600">{{ $log->detail }}</td>
                        <td class="font-mono text-[11px] text-slate-400">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada aktivitas.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
    </div>
@endsection
