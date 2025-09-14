# Schedule Interactions JavaScript

## Overview
The schedule interactions module handles all the interactive functionality for the queue-and-schedule page, including date navigation, booking management, drag-and-drop, and status changes.

## Files
- `resources/js/schedule-interactions.js` - Main JavaScript class for schedule functionality
- `resources/views/queue-and-schedule.blade.php` - HTML structure and integration

## Features

### Date Navigation
- **Today Button**: Navigate to current date
- **+1 Week Button**: Navigate to date 7 days from current
- **+1 Month Button**: Navigate to date 1 month from current
- **Previous/Next Day**: Navigate to previous or next day

### Booking Interactions
- **Double-click Booking**: Navigate to customer's page
- **Double-click Empty Slot**: Create new booking
- **Status Menu**: Change booking status with visual feedback
- **Delete/Cancel**: Cancel bookings with API confirmation

### Drag and Drop
- **Drag Bookings**: Move bookings between time slots
- **Visual Feedback**: Highlight drop zones during drag
- **Position Updates**: Update booking data attributes after drop

### Modal Management
- **Cancelled Bookings**: Toggle cancelled bookings modal
- **Filter Functions**: Apply and reset filters (placeholder)

### Polling
- **Queue Updates**: Periodic refresh of queue data (placeholder)

## Technical Details

### Class Structure
- **ScheduleInteractions Class**: Main class containing all functionality
- **Modular Methods**: Each feature has its own setup method
- **Error Handling**: Safety checks for all DOM elements
- **Data Attributes**: Uses data attributes to pass configuration

### Configuration
- **Current Date**: Passed via `data-current-date` attribute
- **Location ID**: Passed via `data-location-id` attribute
- **Base URL**: Automatically detected from window.location

### Event Handling
- **DOM Ready**: Automatically initializes when DOM is ready
- **Event Delegation**: Efficient event handling for dynamic content
- **Cleanup**: Proper cleanup of drag-and-drop state

## Integration
The schedule interactions are automatically included via Vite and initialize when the page loads. No additional setup is required.

## Dependencies
- Modern browser with ES6 class support
- DOM API support
- Fetch API for AJAX requests
