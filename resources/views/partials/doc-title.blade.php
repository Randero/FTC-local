{{-- Title block under the letterhead: document name on the left, reference and date on the right --}}
<div class="doc-title">
    <div class="min-w-0">
        <h2>{{ $title }}</h2>
        @if(! empty($subtitle))<p class="doc-sub">{{ $subtitle }}</p>@endif
    </div>
    <dl class="doc-meta">
        @if(! empty($ref))<div><dt>Ref</dt><dd class="font-mono">{{ $ref }}</dd></div>@endif
        <div><dt>Date</dt><dd>{{ $date ?? now()->format('d F Y') }}</dd></div>
    </dl>
</div>
