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
| `customer.added` | `location.{id}`, `customer.{id}` | New customer joined queue |
| `customer.notified` | `location.{id}`, `customer.{id}` | Customer called by barber |
| `customer.confirmed` | `location.{id}`, `customer.{id}` | Customer confirmed they're ready |
| `customer.in_progress` | `location.{id}`, `customer.{id}` | Service started |
| `customer.completed` | `location.{id}`, `customer.{id}` | Service completed |
| `customer.cancelled` | `location.{id}`, `customer.{id}` | Customer cancelled |
| `customer.no_show` | `location.{id}`, `customer.{id}` | Customer did not show up |
| `position.changed` | `location.{id}`, `customer.{id}` | Position in queue changed |
| `barber.availability_changed` | `location.{id}`, `barber.{id}` | Barber availability changed |
| `queue.status_updated` | `location.{id}` | General queue status changes |

## FCM Notifications 

### **Critical Customer-Facing Events (FCM Enabled)**
- **CustomerNotified** - Customer called by barber (essential)
- **CustomerCancelled** - Customer cancelled by staff/system (important)
- **PositionChanged** - Customer is next in line (important)

### **Staff-Only Events (WebSocket Only)**
- **CustomerAdded** - New customer joined (staff notification)
- **CustomerConfirmed** - Customer confirmed ready (status update)
- **CustomerInProgress** - Service started (status update)
- **CustomerCompleted** - Service completed (status update)
- **CustomerCancelled** - Customer cancelled by themselves (status update)
- **CustomerNoShow** - Customer no-show (status update)
- **BarberAvailabilityChanged** - Barber status changed (status update)
- **QueueStatusUpdated** - General queue updates (status update)

## Background Jobs

### ProcessQueuePosition
- **Purpose:** Updates queue positions after changes
- **Triggers:** Customer added, completed, cancelled, or no-show
- **Location:** `app/Jobs/ProcessQueuePosition.php`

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