# MQTT Usage Guide

## **Architecture: Two Files**

### **1. `mqtt-client.js` - Core MQTT System**

- Handles MQTT connections, subscriptions, publishing and message routing
- Includes notifications, topic management and event handling
- Full featured system with hooks, error handling, reconnection logic
- **Auto-initializes** when DOM is ready

### **2. `mqtt-manager.js` - UI Manager**

- **Handles UI updates** based on MQTT messages and data attributes
- **Covers all backend events**: customer.added, customer.left, customer.status_changed, queue.updated
- **Automatic UI updates** for queue length, wait time, position, and status

## **Topic Structure**

### **Location-Specific Topics**

- `{location_id}/queue/add` - Customer joins queue
- `{location_id}/queue/leave` - Customer leaves queue
- `{location_id}/queue/status` - General queue status updates

### **Customer-Specific Topics**

- `customer/{customer_id}/queue/join` - Personal queue join notification
- `customer/{customer_id}/queue/leave` - Personal queue leave notification
- `customer/{customer_id}/queue/status` - Personal status updates

## **How to Use in a Blade View**

### **Step 1: Files are Already Included**

MQTT files are automatically loaded globally via `app.js`, so any view using `<x-app-layout>` already has access to MQTT functionality.

### **Step 2: Add UI Elements with Standard Data Attributes**

| Attribute                 | Purpose              | Example                                     |
| ------------------------- | -------------------- | ------------------------------------------- |
| `data-queue-length`       | Current queue length | `<span data-queue-length>0</span>`          |
| `data-wait-time`          | Estimated wait time  | `<span data-wait-time>0</span>`             |
| `data-position`           | Customer position    | `<span data-position>0</span>`              |
| `data-customer-status`    | Customer status      | `<span data-customer-status>waiting</span>` |
| `data-personal-wait-time` | Personal wait time   | `<span data-personal-wait-time>0</span>`    |
| `data-personal-position`  | Personal position    | `<span data-personal-position>0</span>`     |

### **Step 3: Use MqttManager**

```javascript
// Minimal js per Blade view
document.addEventListener('DOMContentLoaded', function() {
    new MqttManager({
        locationId: {{ $location->id ?? 1 }},
        customerId: {{ auth()->id() ?? 'null' }},
        // Automatically updates all detected UI elements
    });
});
```

## **Status Color Coding**

The system automatically applies color coding to customer status:

- **`waiting`** - Yellow (text-yellow-600 bg-yellow-100)
- **`notified`** - Blue (text-blue-600 bg-blue-100)
- **`confirmed`** - Green (text-green-600 bg-green-100)
- **`in_progress`** - Purple (text-purple-600 bg-purple-100)
- **`completed`** - Gray (text-gray-600 bg-gray-100)
- **`cancelled`** - Red (text-red-600 bg-red-100)
- **`no_show`** - Orange (text-orange-600 bg-orange-100)

## **Environment Variables**

```bash
MQTT_HOST=localhost
MQTT_PORT=1883
MQTT_CLIENT_ID=
MQTT_TLS_ENABLED=false
MQTT_TLS_CA_FILE=/path/to/ca-cert.pem
MQTT_TLS_CERT_FILE=/path/to/server-cert.pem
MQTT_TLS_KEY_FILE=/path/to/server-key.pem
MQTT_TLS_VERIFY_PEER=false
MQTT_TLS_VERIFY_PEER_NAME=false
MQTT_TLS_ALLOW_SELF_SIGNED=true
```

## **Update host address in resources/js/mqtt-config.js**
