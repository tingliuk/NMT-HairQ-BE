<x-app-layout title="Barber Schedules">
    <x-slot:header>
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">My Schedule</h1>
        </div>
    </x-slot:header>

    <section class="bg-white rounded-2xl shadow-sm ring-1 ring-slate-200 p-4">
        <div id="calendar"
             class="min-h-[720px]"
             data-events-url="{{ route('schedule.feed') }}"
             data-is-self="1"
             data-locale="en-au"
             data-timezone="Australia/Perth">
        </div>
    </section>

    <x-slot:scripts>
        @vite('resources/js/pages/schedules/schedules-calendar.js')
    </x-slot:scripts>

</x-app-layout>
