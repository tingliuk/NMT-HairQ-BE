<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Debugging Time Slots for Customer 'p' ===\n";

// Simulate the schedule controller time slot logic
$tz = config('app.timezone', 'Australia/Perth');
$workStart = \Carbon\Carbon::parse('2025-10-15 08:00:00', $tz);
$workEnd = \Carbon\Carbon::parse('2025-10-15 18:00:00', $tz);
$slotMinutes = 10;

$slotsCount = $workStart->diffInMinutes($workEnd) / $slotMinutes;
echo "Total time slots: {$slotsCount} (10-minute intervals)\n";
echo "Time range: {$workStart->format('H:i')} - {$workEnd->format('H:i')}\n";

// Customer 'p' times
$customerP = \App\Models\QueueEntry::where('customer_name', 'p')->first();
if ($customerP) {
    $start = \Carbon\Carbon::parse($customerP->actual_start_time, $tz);
    $end = \Carbon\Carbon::parse($customerP->actual_end_time, $tz);
    
    echo "\nCustomer 'p' times:\n";
    echo "Start: {$start->format('H:i:s')} ({$start->format('g:i A')})\n";
    echo "End: {$end->format('H:i:s')} ({$end->format('g:i A')})\n";
    
    // Calculate slot indices
    $slotIndex = function($time) use ($workStart, $slotMinutes) {
        return intval($workStart->diffInMinutes($time) / $slotMinutes);
    };
    
    $startSlot = $slotIndex($start);
    $endSlot = $slotIndex($end);
    $span = $endSlot - $startSlot;
    
    echo "\nSlot calculations:\n";
    echo "Start slot index: {$startSlot}\n";
    echo "End slot index: {$endSlot}\n";
    echo "Span: {$span} slots\n";
    
    // Check if slots are within bounds
    if ($startSlot >= 0 && $startSlot < $slotsCount && $endSlot >= 0 && $endSlot < $slotsCount) {
        echo "✅ Customer 'p' slots are within bounds\n";
        echo "   Should be visible in schedule grid\n";
    } else {
        echo "❌ Customer 'p' slots are OUT OF BOUNDS!\n";
        if ($startSlot < 0) echo "   Start slot is negative: {$startSlot}\n";
        if ($startSlot >= $slotsCount) echo "   Start slot exceeds max: {$startSlot} >= {$slotsCount}\n";
        if ($endSlot < 0) echo "   End slot is negative: {$endSlot}\n";
        if ($endSlot >= $slotsCount) echo "   End slot exceeds max: {$endSlot} >= {$slotsCount}\n";
    }
    
    // Show the actual time slots
    echo "\nTime slot mapping:\n";
    for ($i = max(0, $startSlot - 2); $i <= min($slotsCount - 1, $endSlot + 2); $i++) {
        $slotTime = $workStart->copy()->addMinutes($i * $slotMinutes);
        $marker = '';
        if ($i >= $startSlot && $i < $endSlot) $marker = ' ← Customer p';
        echo "Slot {$i}: {$slotTime->format('H:i')}{$marker}\n";
    }
}

