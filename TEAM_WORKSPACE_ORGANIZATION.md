# Team Workspace Organization

## 🎯 **Current Branch: Real-time Queue Implementation**

This branch focuses on **real-time queue functionality** using MQTT, WebSockets, and live updates.

### **Files for Real-time Queue Team:**

#### **Controllers**
- `app/Http/Controllers/ScheduleController.php` - Queue and schedule display logic
- `app/Http/Controllers/QueueService.php` - Queue business logic
- `app/Http/Controllers/QueueMqttService.php` - MQTT integration for queue events

#### **Services (Real-time)**
- `app/Services/MqttService.php` - MQTT broker communication
- `app/Services/QueueService.php` - Core queue management
- `app/Services/QueueMqttService.php` - Queue MQTT events
- `app/Services/FcmService.php` - Push notifications

#### **JavaScript (Real-time)**
- `resources/js/mqtt-client.js` - MQTT client implementation
- `resources/js/mqtt-manager.js` - MQTT UI management
- `resources/js/schedule-interactions.js` - Real-time schedule interactions
- `resources/js/calendar-modal.js` - Calendar functionality

#### **Views (Real-time)**
- `resources/views/queue-and-schedule.blade.php` - Main schedule interface
- `resources/views/bookings/cancelled.blade.php` - Cancelled bookings view

#### **Models (Queue-related)**
- `app/Models/QueueEntry.php` - Queue entries
- `app/Models/Notification.php` - Notifications
- `app/Models/FcmDeviceToken.php` - FCM tokens

#### **Events & Jobs (Real-time)**
- `app/Events/QueueUpdated.php` - Queue update events
- `app/Events/CustomerCalled.php` - Customer call events
- `app/Events/CustomerCancelled.php` - Customer cancellation events
- `app/Events/PositionChanged.php` - Position change events
- `app/Jobs/ProcessQueuePosition.php` - Queue position processing
- `app/Jobs/SendQueueNotification.php` - Queue notifications

#### **Configuration (Real-time)**
- `config/mqtt.php` - MQTT configuration
- `config/firebase.php` - Firebase/FCM configuration
- `config/broadcasting.php` - WebSocket configuration

---

## 📅 **Next Sprint: Booking Features**

### **Files for Booking Team:**

#### **Controllers**
- `app/Http/Controllers/BookingController.php` - CRUD operations for bookings
- `app/Http/Controllers/BookingService.php` - Booking business logic (to be created)

#### **Views (Booking)**
- `resources/views/bookings/index.blade.php` - Booking list
- `resources/views/bookings/show.blade.php` - Booking details
- `resources/views/bookings/edit.blade.php` - Edit booking
- `resources/views/bookings/create.blade.php` - Create booking

#### **Models (Booking)**
- `app/Models/Booking.php` - Booking model
- `app/Models/Barber.php` - Barber model
- `app/Models/Service.php` - Service model
- `app/Models/Location.php` - Location model
- `app/Models/Customer.php` - Customer model

#### **Factories & Seeders (Booking)**
- `database/factories/BookingFactory.php` - Booking factory
- `database/seeders/BookingSeeder.php` - Booking seeder

---

## 🔄 **Shared Files (Both Teams)**

### **Core Application**
- `app/Providers/AppServiceProvider.php` - Service providers
- `app/Orchestrators/QueueEventOrchestrator.php` - Event orchestration

### **Database**
- `database/migrations/` - All migration files
- `database/seeders/DatabaseSeeder.php` - Main seeder

### **Configuration**
- `config/app.php` - App configuration
- `config/database.php` - Database configuration
- `config/queue.php` - Queue configuration

### **Routes**
- `routes/web.php` - Main routes
- `routes/admin-panel.php` - Admin panel routes

### **Views (Shared)**
- `resources/views/layouts/` - Layout templates
- `resources/views/components/` - Reusable components

---

## 📁 **Recommended File Organization**

### **Create Feature Directories:**

```
app/
├── Http/Controllers/
│   ├── Queue/              # Real-time queue team
│   │   ├── ScheduleController.php
│   │   └── QueueController.php (if needed)
│   └── Booking/            # Booking team
│       ├── BookingController.php
│       └── BookingService.php
├── Services/
│   ├── Queue/              # Real-time queue team
│   │   ├── MqttService.php
│   │   ├── QueueService.php
│   │   └── QueueMqttService.php
│   └── Booking/            # Booking team
│       └── BookingService.php
└── Events/
    ├── Queue/              # Real-time queue team
    │   ├── QueueUpdated.php
    │   ├── CustomerCalled.php
    │   └── PositionChanged.php
    └── Booking/            # Booking team
        └── BookingCreated.php (if needed)
```

### **JavaScript Organization:**

```
resources/js/
├── queue/                  # Real-time queue team
│   ├── mqtt-client.js
│   ├── mqtt-manager.js
│   └── schedule-interactions.js
├── booking/                # Booking team
│   ├── booking-form.js
│   └── booking-validation.js
└── shared/                 # Both teams
    ├── calendar-modal.js
    └── common-utils.js
```

---

## 🚀 **Development Workflow**

### **For Real-time Queue Team:**
1. Work on MQTT integration
2. Implement real-time updates
3. Focus on queue management
4. Test WebSocket connections

### **For Booking Team:**
1. Work on booking CRUD operations
2. Implement booking validation
3. Focus on booking management
4. Test booking workflows

### **Integration Points:**
- Both teams should coordinate on the `Booking` model
- Queue events should trigger when bookings are created/updated
- MQTT events should be published for booking changes

---

## 📋 **Next Steps**

1. **Create feature branches** for each team
2. **Set up separate development environments** if needed
3. **Define API contracts** between queue and booking systems
4. **Create integration tests** for cross-feature functionality
5. **Document shared interfaces** and data models

---

## 🔧 **Testing Strategy**

### **Real-time Queue Team:**
- Test MQTT connections
- Test WebSocket functionality
- Test queue event publishing
- Test real-time UI updates

### **Booking Team:**
- Test booking CRUD operations
- Test booking validation
- Test booking status changes
- Test booking workflows

### **Integration Testing:**
- Test booking creation triggers queue events
- Test queue updates affect booking display
- Test end-to-end booking and queue flow

