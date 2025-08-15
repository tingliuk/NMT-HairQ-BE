@props(['name' => 'opening_hours', 'value' => null])

<div class="space-y-4">
    <h4 class="text-sm font-medium text-charcoal">Opening Hours</h4>
    
    @php
        $days = [
            'monday' => 'Monday',
            'tuesday' => 'Tuesday', 
            'wednesday' => 'Wednesday',
            'thursday' => 'Thursday',
            'friday' => 'Friday',
            'saturday' => 'Saturday',
            'sunday' => 'Sunday'
        ];
        
        $currentHours = $value?->opening_hours ?? App\Models\Location::getDefaultOpeningHours();
    @endphp

    @foreach($days as $dayKey => $dayName)
        @php
            $dayHours = $currentHours[$dayKey] ?? ['open' => '', 'close' => '', 'closed' => false];
            $isClosed = old("opening_hours.{$dayKey}.closed", $dayHours['closed'] ?? false);
        @endphp
        
        <div class="flex items-center space-x-4 p-3 bg-gray-50 rounded-lg">
            <div class="w-20 text-sm font-medium text-charcoal">
                {{ $dayName }}
            </div>
            
            <!-- Closed Toggle -->
            <div class="flex items-center space-x-2">
                <input type="checkbox" 
                       id="{{ $dayKey }}_closed" 
                       name="opening_hours[{{ $dayKey }}][closed]" 
                       value="1"
                       class="rounded border-gray-300 text-lemon focus:ring-lemon"
                       {{ $isClosed ? 'checked' : '' }}>
                <label for="{{ $dayKey }}_closed" class="text-sm text-gray-600">Closed</label>
            </div>
            
            <!-- Opening Hours Inputs -->
            <div class="flex items-center space-x-2 {{ $isClosed ? 'opacity-50' : '' }}">
                <input type="time" 
                       name="opening_hours[{{ $dayKey }}][open]" 
                       value="{{ old('opening_hours.{$dayKey}.open', ($dayHours['open']) ?? '') }}"
                       class="border-gray-300 rounded-md text-sm focus:ring-lemon focus:border-lemon"
                       {{ $isClosed ? 'disabled' : '' }}>
                <span class="text-gray-500">to</span>
                <input type="time" 
                       name="opening_hours[{{ $dayKey }}][close]" 
                       value="{{ old('opening_hours.{$dayKey}.close', ($dayHours['close']) ?? '') }}"
                       class="border-gray-300 rounded-md text-sm focus:ring-lemon focus:border-lemon"
                       {{ $isClosed ? 'disabled' : '' }}>
            </div>
        </div>
    @endforeach
    
    <!-- Help Text -->
    <p class="text-xs text-gray-500">
        Set opening and closing times for each day. Check "Closed" if the location is not open on that day.
    </p>
</div>
