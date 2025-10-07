<x-app-layout title="Barber Schedules">
    <x-slot:header>
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">Barber Schedules</h1>
            <a id="newShiftBtn" href="{{ route('schedule.create') }}" class="inline-flex
            items-center px-3 py-2 rounded-xl
            border border-slate-300 bg-white hover:bg-slate-50
            text-sm font-medium">New Shift</a>
        </div>
    </x-slot:header>

    <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-4">
        <div id="calendar"
             class="min-h-[720px]"
             data-resources-url="{{ route('resources.barbers') }}"
             data-events-url="{{ route('schedule.feed') }}"
             data-create-url="{{ route('schedule.store') }}"
             data-locale="en-au"
             data-timezone="Australia/Perth"
             data-selected-barber-id="{{ $selectedBarberId }}"
             data-barbers='@json($barbers->map(fn($b)=>["id"=>$b->id,"name"=>$b->name])->values())'
             data-locations='@json($locations->map(fn($l)=>["id"=>$l->id,"name"=>$l->name])->values())'
             data-barbers-url-template="{{ route('locations.barbers', ['location' => '___ID___']) }}">
        </div>
    </section>

    <x-slot:modals>
        @include('schedules.partials.quick-add-modal', ['barbers' => $barbers ?? collect(),
                                                        'locations' => $locations ?? collect()])
        @include('schedules.partials.shift-modal')
    </x-slot:modals>

    <x-slot:scripts>
        @vite('resources/js/pages/schedules/schedules-calendar.js')
    </x-slot:scripts>

</x-app-layout>
