@php
    $record = $getRecord();
    $payload = is_array($record->payload) ? $record->payload : [];
    $signature = null;

    foreach ($payload as $val) {
        if (\App\Models\Survey::isImageDataUri($val)) {
            $signature = $val;
            break;
        }
    }
@endphp

@if ($signature)
    <div class="inline-flex items-center justify-center rounded-md border border-gray-200 bg-white p-1 shadow-2xs">
        <img
            src="{{ $signature }}"
            alt="TTD"
            class="h-9 w-20 object-contain"
        />
    </div>
@else
    <span class="text-xs text-gray-400">-</span>
@endif
