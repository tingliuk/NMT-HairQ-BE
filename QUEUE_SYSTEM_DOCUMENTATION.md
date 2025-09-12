# Queue System Documentation

## Overview
The queue system uses a **hybrid approach** for web applications:

- **FCM (Firebase Cloud Messaging)**: Web push notifications that wake up users even when the browser is closed
- **WebSockets**: Real-time in-app updates while the user is actively using the web app

## Architecture

### Core Components
- **QueueService** - Business logic for queue operations
- **QueueController** - HTTP endpoints for queue management
- **QueueEventOrchestrator** - Coordinates events, jobs, and notifications
- **Events** - Real-time WebSocket broadcasting
- **Jobs** - Background processing for queue updates and notifications

### Data Flow
```
User Action → Frontend → QueueController → QueueService → Database
                                    ↓
                              QueueEventOrchestrator → Events → WebSockets → Frontend Listeners → UI Updates
                                    ↓
                              Jobs → FCM Notifications → Frontend FCM → Browser Notifications
```

## Real-time Events

### Channels
- `location.{location_id}` - Location-wide updates
- `customer.{customer_id}` - Customer-specific updates

### Events
| Event | Channels | Description |
|-------|----------|-------------|
| `queue.updated` | `location.{id}` | General queue status changes |
| `customer.added` | `location.{id}` | New customer joined |
| `customer.cancelled` | `location.{id}` | Customer cancelled |
| `customer.completed` | `location.{id}` | Service completed |
| `customer.called` | `location.{id}`, `customer.{id}` | Customer called by barber |
| `position.changed` | `location.{id}`, `customer.{id}` | Position in queue changed |

## Background Jobs

### ProcessQueuePosition
- **Purpose:** Updates queue positions after changes
- **Triggers:** Customer added, completed, or cancelled
- **Location:** `app/Jobs/ProcessQueuePosition.php`

### SendQueueNotification
- **Purpose:** Sends FCM push notifications
- **Triggers:** Customer called, position changed
- **Location:** `app/Jobs/SendQueueNotification.php`

## Configuration

### Environment Variables
```env
# Pusher Configuration
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_pusher_app_id
PUSHER_APP_KEY=your_pusher_app_key
PUSHER_APP_SECRET=your_pusher_app_secret
PUSHER_APP_CLUSTER=ap1
PUSHER_HOST=api-ap1.pusher.com
PUSHER_PORT=443

# Firebase Configuration
FIREBASE_PROJECT_ID=your_firebase_project_id
FIREBASE_PRIVATE_KEY_ID=your_private_key_id
FIREBASE_PRIVATE_KEY="-----BEGIN PRIVATE KEY-----\nyour_private_key_here\n-----END PRIVATE KEY-----\n"
FIREBASE_CLIENT_EMAIL=your_service_account_email
FIREBASE_CLIENT_ID=your_client_id
FIREBASE_AUTH_URI=https://accounts.google.com/o/oauth2/auth
FIREBASE_TOKEN_URI=https://oauth2.googleapis.com/token
FIREBASE_AUTH_PROVIDER_X509_CERT_URL=https://www.googleapis.com/oauth2/v1/certs
FIREBASE_CLIENT_X509_CERT_URL=your_client_x509_cert_url

# Frontend Variables
VITE_PUSHER_APP_KEY=
VITE_PUSHER_APP_CLUSTER=
VITE_FIREBASE_PROJECT_ID=
VITE_FIREBASE_API_KEY=
VITE_FIREBASE_AUTH_DOMAIN=
VITE_FIREBASE_STORAGE_BUCKET=
VITE_FIREBASE_MESSAGING_SENDER_ID=
VITE_FIREBASE_APP_ID=
VITE_FIREBASE_MEASUREMENT_ID=
```

### Getting Credentials

#### **Pusher Setup:**
1. Go to [Pusher Dashboard](https://dashboard.pusher.com/)
2. Create a new app or use existing
3. Copy credentials from **App Keys** tab

#### **Firebase Setup:**
1. Go to [Firebase Console](https://console.firebase.google.com/)
2. Select your project → **Project Settings** → **Service Accounts**
3. Click **"Generate new private key"**
4. Download JSON file and extract values

#### **Team Access:**
- **Development**: Please create your own account (free tiers available as detailed above)
- **Production values**: Use GitHub Secrets or deployment platform secrets

### Required Services
- **Pusher** - WebSocket connections
- **Firebase** - Push notifications
- **Laravel Queue** - Background job processing

## Common Tasks

### Adding a Customer to Queue
```php
$queueService = app(QueueService::class);
$queueEntry = $queueService->addQueueEntry([
    'location_id' => 1,
    'customer_id' => 123, // optional
    'services' => [['service_id' => 1, 'name' => 'Haircut', 'duration_minutes' => 30, 'price' => 25.00]],
    'customer_name' => 'John Doe',
    'customer_phone' => '1234567890',
    'customer_email' => 'john@example.com',
    'type' => 'walk_in'
    'customer_notes' => 'Special requests'
]);
```

### Calling Next Customer
```php
$queueService = app(QueueService::class);
$nextCustomer = $queueService->callNextQueueEntry(1, $barberId);
```

### Getting Queue Status
```php
$queueService = app(QueueService::class);
$status = $queueService->getQueueStatusByLocation(1);
// Returns: current_length, estimated_wait_time, max_capacity, etc.
```

## Frontend Integration

### WebSocket Setup
```javascript
// Listen to location updates
window.Echo.channel('location.1')
    .listen('QueueUpdated', (e) => {
        // Update queue display
    });
```

## Troubleshooting

### Queue Not Processing
1. Check if queue worker is running: `php artisan queue:work`
2. Check failed jobs: `php artisan queue:failed`
3. Check logs: `storage/logs/laravel.log`

### WebSocket Not Working
1. Verify Pusher credentials in `.env`
2. Check broadcasting configuration in `config/broadcasting.php`
3. Ensure frontend assets are built: `npm run build`

### FCM Not Working
1. Verify Firebase credentials in `.env`
2. Check FCM service configuration in `config/firebase.php`