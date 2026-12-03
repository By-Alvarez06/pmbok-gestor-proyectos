@props(['id', 'title'])

<dialog
    id="{{ $id }}"
    aria-labelledby="{{ $id }}-title"
    class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 text-slate-900 shadow-xl"
>
    <h2 id="{{ $id }}-title" class="text-lg font-bold text-slate-950">{{ $title }}</h2>
    <p data-confirm-message class="mt-2 text-sm text-slate-700">¿Confirmas esta acción?</p>

    <form method="dialog" class="mt-6 flex flex-wrap justify-end gap-3">
        <button type="submit" value="cancel" autofocus
                class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-900 hover:bg-slate-100">
            Cancelar
        </button>
        <button type="submit" value="confirm" data-confirm-accept
                class="inline-flex min-h-11 items-center rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">
            Confirmar
        </button>
    </form>
</dialog>
