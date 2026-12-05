@if (isset($errors) && $errors->any())
    @php
        $items = [];
        foreach ($errors->messages() as $field => $messages) {
            if ($field === 'confirm_duplicate') {
                continue;
            }
            foreach (array_unique($messages) as $message) {
                $items[] = ['field' => (string) $field, 'message' => $message];
            }
        }
    @endphp
    <div id="resumen-errores" role="alert" tabindex="-1" class="mb-6 rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-rose-950">
        <h2 class="text-base font-semibold">
            {{ count($items) === 1 ? 'Hay 1 error que corregir' : 'Hay '.count($items).' errores que corregir' }}
        </h2>
        <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
            @foreach ($items as $item)
                <li>
                    <a href="#{{ $item['field'] }}" class="font-medium underline underline-offset-2">{{ $item['message'] }}</a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
