<dialog
    id="quickAddModal"
    class="rounded-2xl p-0 w-full max-w-lg"
    data-barbers-url-template="{{ route('locations.barbers', ['location' => '___ID___']) }}">
    <form method="dialog" class="bg-white rounded-2xl overflow-hidden ring-1 ring-slate-200">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="text-base font-semibold">Create shift</h2>
            <button class="px-2 py-1 text-slate-500 hover:text-slate-700">✕</button>
        </div>
        <div class="p-5 space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <label class="text-sm">Start
                    <input id="qa_start" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300" required>
                </label>
                <label class="text-sm">End
                    <input id="qa_end" type="datetime-local" class="mt-1 w-full rounded-lg border-slate-300" required>
                </label>
            </div>

            <label class="text-sm">Location
                <select id="qa_location_id" class="mt-1 w-full rounded-lg border-slate-300">
                    <option value="" selected disabled>Location</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->name }}</option>
                    @endforeach
                </select>
            </label>

            <div id="qa_barber_block" class="text-sm hidden">
                <label class="text-sm">Barber
                    <select id="qa_barber_id" class="mt-1 w-full rounded-lg border-slate-300">
                        <option value="" selected disabled>Barber</option>
                    </select>
                </label>
            </div>

            <label class="text-sm">Note
                <input id="qa_note" type="text" class="mt-1 w-full rounded-lg border-slate-300" placeholder="Optional">
            </label>
        </div>
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex justify-end gap-2">
            <button class="px-3 py-2 rounded-lg border border-slate-300 bg-white">Cancel</button>
            <button id="qa_save" type="button" class="px-3 py-2 rounded-lg bg-blue-600 text-white">Save</button>
        </div>
    </form>
</dialog>
