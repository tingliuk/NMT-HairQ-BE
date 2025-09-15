@props(['value' => null])

<div class="space-y-4">
    <h4 class="text-sm font-medium text-charcoal">Opening Hours</h4>
    
    @php
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];    
        $currentHours = $value?->opening_hours ?? App\Models\Location::getDefaultOpeningHours();
    @endphp

    @foreach($days as $day)
        @php
            $dayHours = $currentHours[$day] ?? ['open' => '', 'close' => '', 'closed' => false];
            $isClosed = old("opening_hours.{$day}.closed", $dayHours['closed'] ?? false);
            $openTime = old("opening_hours.{$day}.open", $dayHours['open'] ?? '');
            $closeTime = old("opening_hours.{$day}.close", $dayHours['close']?? '');
        @endphp
        
        <div class="flex items-center space-x-6 p-3 bg-gray-100 rounded-lg">
            <div class="w-20 text-sm font-medium text-charcoal">
                {{ $day }}
            </div>
            
            <!-- Opening Hours Inputs -->
            <div class="flex items-center space-x-2 {{ $isClosed ? 'opacity-50' : '' }}">
                <input type="time" 
                       name="opening_hours[{{ $day }}][open]" 
                       value="{{ $openTime }}"
                       class="border-gray-300 rounded-md text-sm focus:ring-lemon focus:border-lemon"
                       {{ $isClosed ? 'disabled' : '' }}>
                <span class="text-gray-500">to</span>
                <input type="time" 
                       name="opening_hours[{{ $day }}][close]" 
                       value="{{ $closeTime }}"
                       class="border-gray-300 rounded-md text-sm focus:ring-lemon focus:border-lemon"
                       {{ $isClosed ? 'disabled' : '' }}>
            </div>

            <!-- Closed Toggle -->
            <div class="flex items-center space-x-2">
                <input type="checkbox" 
                       id="{{ $day }}_closed" 
                       name="opening_hours[{{ $day }}][closed]" 
                       value="1"
                       class="rounded border-gray-300 text-lemon focus:ring-lemon"
                       {{ $isClosed ? 'checked' : '' }}>
                <label for="{{ $day }}_closed" class="text-sm text-gray-600">Closed</label>
            </div>
        </div>
    @endforeach
    
    <!-- Help Text -->
    <p class="text-xs text-gray-500">
        Set opening and closing times for each day. Check "Closed" if the location is not open on that day.
    </p>
</div>
