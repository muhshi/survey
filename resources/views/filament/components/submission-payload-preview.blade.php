@php
    /** @var \App\Models\JawabanResponden $record */
    $record = $getRecord();
    $payload = is_array($record->payload) ? $record->payload : [];
    $parsed = $record->survey?->getParsedSchema() ?? ['fields' => [], 'choices' => [], 'types' => []];
    $fieldsMap = $parsed['fields'] ?? [];
    $choicesMap = $parsed['choices'] ?? [];

    $orderedKeys = array_values(array_unique(array_merge(array_keys($fieldsMap), array_keys($payload))));
@endphp

<div class="space-y-3">
    @forelse ($orderedKeys as $key)
        @if (! array_key_exists($key, $payload))
            @continue
        @endif

        @php
            $label = $fieldsMap[$key] ?? ucwords(str_replace('_', ' ', (string) $key));
            $val = $payload[$key];
            $isImage = \App\Models\Survey::isImageDataUri($val);
        @endphp

        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/60">
            <div class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                {{ $label }}
            </div>

            @if ($isImage)
                <div class="mt-2 inline-block rounded-lg border border-gray-200 bg-white p-2 shadow-xs">
                    <img
                        src="{{ $val }}"
                        alt="Tanda Tangan {{ $label }}"
                        class="max-h-36 w-auto max-w-full object-contain"
                    />
                </div>
            @elseif (is_bool($val))
                <div class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                    {{ $val ? 'Ya' : 'Tidak' }}
                </div>
            @elseif (is_array($val))
                @php
                    $items = array_map(function ($item) use ($choicesMap, $key) {
                        if (is_array($item) || is_object($item)) {
                            return json_encode($item, JSON_UNESCAPED_UNICODE);
                        }

                        return $choicesMap[$key][$item] ?? (string) $item;
                    }, $val);
                @endphp
                <div class="mt-1 text-sm font-medium text-gray-900 dark:text-gray-100">
                    {{ implode(', ', $items) ?: '-' }}
                </div>
            @elseif ($val === null || $val === '')
                <div class="mt-1 text-sm italic text-gray-400">-</div>
            @else
                @php
                    $displayVal = (is_scalar($val) && isset($choicesMap[$key][$val]))
                        ? $choicesMap[$key][$val]
                        : (string) $val;
                @endphp
                <div class="mt-1 whitespace-pre-line text-sm font-medium text-gray-900 dark:text-gray-100">{{ html_entity_decode($displayVal, ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</div>
            @endif
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-gray-300 p-4 text-center text-sm text-gray-500 dark:border-gray-700">
            Belum ada data jawaban.
        </div>
    @endforelse
</div>
