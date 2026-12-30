@php
    $file = $slot['file'];
    $held = $file instanceof \App\Models\CrmDocument;
    $person = $person ?? null;
@endphp
<div class="px-5 py-3 border-b border-gray-100 last:border-0" x-data="{ adding: false }">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
            <p class="text-sm text-gray-800">{{ $slot['label'] }}</p>
            @if($file)
                <p class="text-xs mt-0.5">
                    <span class="font-semibold text-green-700">On file</span>
                    <a class="text-blue-600 hover:underline ml-1"
                       href="{{ $held ? route('tenant.docs.pack.held', [$tenant->slug, $file->id]) : route('tenant.docs.company.download', [$tenant->slug, $file->id]) }}">{{ $file->file_name }}</a>
                    @if($held)<span class="text-gray-400 ml-1">held by Blue Arrow</span>@endif
                    @if($file->expiry_date)
                        <span class="ml-1 {{ $file->isExpired() ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
                            {{ $file->isExpired() ? 'Expired' : 'Expires' }} {{ $file->expiry_date->format('d M Y') }}</span>
                    @endif
                </p>
            @else
                <p class="text-xs mt-0.5 text-amber-600 font-semibold">{{ $declaration ? 'Signed copy not uploaded' : 'Missing' }}</p>
            @endif
        </div>
        <div class="flex items-center gap-3 text-xs font-semibold">
            @if($declaration)
                <a class="text-blue-600 hover:underline"
                   href="{{ route('tenant.docs.pack.declaration', array_filter(['slug' => $tenant->slug, 'type' => $key, 'person' => $person])) }}">Download form</a>
            @endif
            <button type="button" class="text-blue-600 hover:underline" @click="adding = !adding">
                {{ $file ? 'Replace' : ($declaration ? 'Upload signed copy' : 'Upload') }}</button>
            @if($file && ! $held)
                <form method="POST" action="{{ route('tenant.docs.company.delete', [$tenant->slug, $file->id]) }}"
                      onsubmit="return confirm('Delete this file?')">
                    @csrf @method('DELETE')
                    <button class="text-red-600 hover:underline">Delete</button>
                </form>
            @endif
        </div>
    </div>
    <form x-show="adding" x-cloak method="POST" enctype="multipart/form-data"
          action="{{ route('tenant.docs.pack.upload', $tenant->slug) }}" class="mt-2 flex flex-wrap items-center gap-3">
        @csrf
        <input type="hidden" name="document_type" value="{{ $key }}">
        @if($person)<input type="hidden" name="person" value="{{ $person }}">@endif
        <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png" class="text-xs text-gray-600">
        @unless($declaration)
            <label class="text-xs text-gray-500">Expiry (if any)
                <input type="date" name="expiry_date" class="ml-1 px-2 py-1 text-xs border border-gray-200 rounded-lg">
            </label>
        @endunless
        <button class="px-3 py-1.5 text-xs font-semibold text-white bg-blue-600 rounded-lg hover:bg-blue-700">Save</button>
    </form>
</div>
