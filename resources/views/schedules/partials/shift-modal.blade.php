<dialog id="shiftModal"
        class="w-full max-w-2xl rounded-xl p-0"
        data-show-tmpl="{{ route('schedule.show', ['schedule' => '___ID___']) }}"
        data-edit-tmpl="{{ route('schedule.edit', ['schedule' => '___ID___']) }}"
        data-update-tmpl="{{ route('schedule.update', ['schedule' => '___ID___']) }}"
        data-delete-tmpl="{{ route('schedule.destroy', ['schedule' => '___ID___']) }}">
    <style>
        dialog:not([open]){ display:none !important; pointer-events:none !important; }
        dialog::backdrop{ background:rgba(0,0,0,.45); }
    </style>

    <div class="flex items-center justify-between border-b px-4 py-3">
        <h3 class="text-lg font-semibold" id="shiftModalTitle">Shift</h3>
        <button type="button" data-close class="rounded p-1 text-gray-500 hover:text-gray-700">&times;</button>
    </div>

    <div id="shiftModalBody" class="px-4 py-4"></div>

    <div class="flex items-center justify-between gap-2 border-t px-4 py-3">
        <div class="text-xs text-gray-500" id="shiftModalMeta"></div>
        <div class="flex gap-2">
            <button type="button" id="shiftDeleteBtn"
                    class="rounded-xl px-3 py-2 text-sm bg-red-900 text-white hover:bg-red-950">Delete</button>
            <button type="button" id="shiftEditBtn"
                    class="rounded-xl px-3 py-2 text-sm bg-blue-600 text-white hover:bg-blue-700">Edit</button>
            <button type="button" id="shiftCancelBtn"
                    class="rounded-xl px-3 py-2 text-sm bg-red-700 hover:bg-red-600 hidden">Cancel</button>
            <button type="button" id="shiftSaveBtn"
                    class="rounded-xl px-3 py-2 text-sm bg-emerald-600 text-white hover:bg-emerald-700 hidden">Save</button>
            <button type="button" data-close
                    class="rounded-xl px-3 py-2 text-sm bg-gray-200 hover:bg-gray-300">Close</button>
        </div>
    </div>
</dialog>
