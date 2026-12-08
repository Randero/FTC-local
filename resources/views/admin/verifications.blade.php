@extends('layouts.app')
@section('title', 'Issued documents')

@section('content')
<x-page-header title="Issued documents" subtitle="Every document printed with a verification QR code. Withdraw a document that was issued by mistake: anyone who scans it is then told not to rely on it."/>

<x-card :padded="false" x-data="{ r: {} }">
    <form method="GET" class="border-b border-slate-100 p-4"><div class="relative max-w-md"><x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"/><input name="q" value="{{ request('q') }}" placeholder="Code, reference, type or staff name" class="input !pl-10"></div></form>
    @if($rows->isEmpty())
        <x-empty icon="qr-code" title="No documents yet">Documents appear here as soon as one is printed.</x-empty>
    @else
        <div class="overflow-x-auto"><table class="tbl">
            <thead><tr><th>Code</th><th>Document</th><th>Reference</th><th>Concerning</th><th>Issued</th><th>Checked</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($rows as $v)
                <tr>
                    <td class="font-mono text-xs font-semibold text-slate-800">{{ $v->displayCode() }}</td>
                    <td><span class="font-medium text-slate-800">{{ $v->doc_type }}</span><span class="block max-w-xs truncate text-xs text-slate-500">{{ $v->title }}</span></td>
                    <td class="font-mono text-xs">{{ $v->doc_ref ?? '–' }}</td>
                    <td>{{ $v->subject ?? '–' }}</td>
                    <td class="whitespace-nowrap text-xs text-slate-600">{{ $v->issued_at->format('d M Y H:i') }}<span class="block text-slate-400">{{ $v->issued_by_name }}</span></td>
                    <td class="text-xs text-slate-500">{{ $v->checks }} time(s) @if($v->last_checked_at)<span class="block">{{ $v->last_checked_at->diffForHumans() }}</span>@endif</td>
                    <td>@if($v->isRevoked())<x-badge tone="red" dot>Withdrawn</x-badge>@else<x-badge tone="green" dot>Valid</x-badge>@endif</td>
                    <td class="text-right">
                        @if($v->isRevoked())
                            <form method="POST" action="{{ route('verifications.restore', $v) }}">@csrf<button class="text-xs font-semibold text-brand-600 hover:underline">Make valid again</button></form>
                        @else
                            <button type="button" class="text-xs font-semibold text-red-600 hover:underline" @click="r = { id: {{ $v->id }}, code: '{{ $v->displayCode() }}' }; $dispatch('open-modal', 'revoke')">Withdraw</button>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $rows->links() }}
    @endif

    <x-modal name="revoke" title="Withdraw this document" icon="triangle-alert">
        <form method="POST" :action="'{{ url('admin/documents') }}/' + r.id + '/revoke'" class="space-y-4">
            @csrf
            <p class="text-sm text-slate-600">Code <b class="font-mono" x-text="r.code"></b>. The paper copy cannot be recalled, but anyone who scans it will see that it was withdrawn.</p>
            <x-field label="Reason" name="reason" placeholder="For example issued in error" required/>
            <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" variant="danger" icon="ban">Withdraw</x-btn></div>
        </form>
    </x-modal>
</x-card>
@endsection
