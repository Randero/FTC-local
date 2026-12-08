@extends('layouts.app')
@section('title', 'New requisition')

@section('content')
<x-page-header title="New purchase requisition" subtitle="List what the clinic needs. The bursar will approve or reject the request." :back="[route('requisitions.index'), 'All requisitions']"/>

<form method="POST" action="{{ route('requisitions.store') }}" x-data="reqForm({ items: @js($items), lines: @js($prefill) })" class="space-y-6">
    @csrf
    <x-section title="Request details" icon="clipboard-list">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-field label="Needed by" name="needed_by" type="date" :min="today()->toDateString()"/>
            <x-field class="sm:col-span-2" label="Justification" name="justification" placeholder="e.g. Malaria season, stock below reorder level"/>
        </div>
    </x-section>

    <x-section title="Items" icon="package" :padded="false">
        <div class="mt-4 overflow-x-auto"><table class="tbl tbl-compact min-w-[44rem]">
            <thead><tr><th class="w-[34%]">Item (pick from the catalogue or type a new one)</th><th>Description</th><th class="w-28">Quantity</th><th class="w-32">Est. unit cost ₦</th><th class="w-28 text-right">Total</th><th class="w-10"></th></tr></thead>
            <tbody>
            <template x-for="(l, i) in lines" :key="l.key">
                <tr class="align-top">
                    <td><select :name="`lines[${i}][item_id]`" x-model="l.item_id" @change="picked(l)" class="input"><option value="">Not in the catalogue</option><template x-for="it in items" :key="it.id"><option :value="it.id" x-text="it.name + ' (' + it.stock + ' in stock)'" :selected="it.id == l.item_id"></option></template></select></td>
                    <td><input :name="`lines[${i}][description]`" x-model="l.description" class="input" required></td>
                    <td><input type="number" step="0.01" min="0.01" :name="`lines[${i}][quantity]`" x-model.number="l.quantity" class="input tabular-nums" required></td>
                    <td><input type="number" step="0.01" min="0" :name="`lines[${i}][unit_cost]`" x-model.number="l.unit_cost" class="input tabular-nums"></td>
                    <td class="text-right font-semibold tabular-nums" x-text="'₦' + ((l.quantity || 0) * (l.unit_cost || 0)).toLocaleString()"></td>
                    <td><button type="button" @click="remove(i)" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></td>
                </tr>
            </template>
            </tbody>
        </table></div>
        <div class="flex items-center justify-between border-t border-slate-100 px-5 py-4"><x-btn variant="secondary" icon="plus" @click="add()">Add item</x-btn><p class="text-sm text-slate-500">Estimated total <b class="ml-1 text-lg tabular-nums text-slate-900" x-text="'₦' + total().toLocaleString()"></b></p></div>
    </x-section>

    <div class="flex flex-wrap justify-end gap-3">
        <x-btn type="submit" variant="secondary" icon="save">Save as draft</x-btn>
        <x-btn type="submit" icon="send" name="submit" value="1">Submit to the bursar</x-btn>
    </div>
</form>

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('reqForm', ({ items, lines }) => ({
            items, lines: [], n: 0,
            init() { (lines.length ? lines : [{}]).forEach((l) => this.add(l)); },
            add(l = {}) { this.lines.push({ key: ++this.n, item_id: l.item_id || '', description: l.description || '', quantity: l.quantity || '', unit_cost: l.unit_cost ?? '' }); },
            remove(i) { if (this.lines.length > 1) this.lines.splice(i, 1); },
            picked(l) { const it = this.items.find((x) => x.id == l.item_id); if (it) { l.description = it.name; l.unit_cost = it.cost; } },
            total() { return this.lines.reduce((s, l) => s + (l.quantity || 0) * (l.unit_cost || 0), 0); },
        }));
    });
</script>
@endpush
@endsection
