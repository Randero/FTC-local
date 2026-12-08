@php($canUpload = auth()->user()->can('patients.medical_edit'))
<x-section title="Documents" icon="folder-open" subtitle="Entry medical report, lab results, hospital letters, immunisation cards and scanned forms">
    @if($canUpload)<x-slot:actions><x-btn size="sm" icon="upload" @click="$dispatch('open-modal', 'upload-document')">Upload document</x-btn></x-slot:actions> @endif
    @if($attachments->isEmpty())
        <x-empty icon="file-plus" title="No documents uploaded"/>
    @else
        <ul class="divide-y divide-slate-100">
            @foreach($attachments as $d)
                <li class="flex items-center gap-4 py-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$d->isImage() ? 'image' : 'file-text'" class="h-5 w-5"/></span>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('patients.attachments.show', $d) }}" target="_blank" class="block truncate text-sm font-semibold text-slate-800 hover:text-brand-600">{{ $d->title }}</a>
                        <p class="truncate text-xs text-slate-500">{{ \App\Support\Lists::attachmentCategories()[$d->category] ?? $d->category }} · {{ $d->sizeLabel() }} · {{ $d->created_at->format('d M Y') }}@if($d->uploader) · {{ $d->uploader->name }}@endif</p>
                    </div>
                    <x-btn :href="route('patients.attachments.show', $d)" target="_blank" size="xs" variant="soft" icon="external-link">Open</x-btn>
                    @if($canUpload)<form method="POST" action="{{ route('patients.attachments.destroy', $d) }}" data-confirm="Remove “{{ $d->title }}”? It stays in the archive." data-confirm-label="Remove">@csrf @method('DELETE')<button class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600" aria-label="Remove"><x-icon name="trash-2" class="h-4 w-4"/></button></form>@endif
                </li>
            @endforeach
        </ul>
    @endif
</x-section>

@if($canUpload)
<x-modal name="upload-document" title="Upload a document" icon="upload">
    <form method="POST" action="{{ route('patients.attachments.store', $patient) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf <input type="hidden" name="_modal" value="upload-document">
        <x-field label="Document type" name="category" type="select" :options="\App\Support\Lists::attachmentCategories()" required/>
        <x-field label="Title" name="title" placeholder="e.g. Entry medical report 2026" required/>
        <x-field label="File" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required hint="PDF, photo or Word document, up to 10 MB"/>
        <div class="flex justify-end gap-2"><x-btn variant="secondary" @click="$dispatch('close-modal')">Cancel</x-btn><x-btn type="submit" icon="upload">Upload</x-btn></div>
    </form>
</x-modal>
@endif
