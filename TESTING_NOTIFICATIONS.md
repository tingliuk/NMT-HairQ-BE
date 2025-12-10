# Testing Wait Time Notifications Guide

This guide explains how to physically test the wait time notification system.

## Prerequisites

1. **Docker running** (Docker or local)
2. **Mobile app running** (Flutter app connected to backend)
3. **Database seeded** (Remove seeded queue entries in the database using GUI if available for better testibility)

---

## Status Flow Explanation

**Queue Entry Statuses:**

- `waiting` - Customer is in queue, waiting for their turn
- `notified` - **Notification sent** (wait time < 30 min) - Customer received in-app notification
- `confirmed` - Customer **tapped "Confirm"** button in the notification dialog
- `in_progress` - Barber started the service
- `completed` - Service finished

**Note** When the command sends a notification, it changes status to `notified`. The customer needs to tap "Confirm" to change it to `confirmed`.

---

## Simple Test Steps

### Step 1: Join Queue via Mobile App

### Step 2: Check if Queue Now Section Updates

### Step 3: Run Notification Command (Only customers with wait time < 30 minutes get notified)

```bash
# for in-app notification
docker-compose exec php php artisan queue:check-wait-times
# for push notification
docker-compose exec php php artisan fcm:test --queue-id=enterQueueIdHere
```

### Step 4: Check Mobile App

1. **In-app dialog should appear** with:
    - Message:
        - If wait time = 0: "Your turn is now! Please confirm you're coming."
        - If wait time > 0: "Your turn is coming soon! You're next in approximately X minutes."
    - Two buttons: "Confirm" and "Withdraw"

### Step 5: Test Actions (Verify FCM Token Works)

**Test Confirm:**

1. Tap "Confirm" button
2. Should see success message: "Confirmed! We'll see you soon."
3. Queue entry status should change to `'confirmed'`

**Test Withdraw:**

1. Tap "Withdraw" button
2. Should see success message: "Withdrawn from queue."
3. Queue entry should be removed from local list

---

## Test with Scheduled Task

To test the scheduled task (runs every minute):

1. **Ensure scheduler is running**:

```bash
# In production, this should be in cron
# For testing, run manually:
docker-compose exec php php artisan schedule:run
```

2. **Or run continuously** (for development):

```bash
# This will run the scheduler every minute
while true; do docker-compose exec php php artisan schedule:run; sleep 60; done
```
