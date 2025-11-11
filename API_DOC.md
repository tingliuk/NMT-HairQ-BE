# NMT HairQ API Documentation

## Table of Contents

### Auth Endpoints

- [Register User](#register-user)
- [Login](#login)
- [Logout](#logout-protected)
- [Get Current User](#get-current-user-protected)
- [Get Last Visit](#get-last-visit-protected)

### Location Endpoints

- [List All Locations](#list-all-locations)
- [Get Location by ID](#get-location-by-id)

### Queue Endpoints

- [Get Queues for Location](#get-queues-for-location)
- [Join Queue (Create Queue Entry)](#join-queue-create-queue-entry)
- [Get Queue Entry by ID](#get-queue-entry-by-id)
- [Cancel Queue Entry](#cancel-queue-entry)

### Reference

- [API Response Format](#api-response-format)
- [Error Responses](#error-responses)
- [Tips on testing via Postman](#tips-on-testing-via-postman)

---

## Auth Endpoints

### Register User

**POST** `/api/auth/register`

**Request Body:**

```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "phone": "+61412345678"
}
```

**Response (201):**

```json
{
    "success": true,
    "message": "User registered successfully",
    "data": {
        "token": "1|abc123...",
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com",
            "phone": "+61412345678",
            "status": true
        }
    }
}
```

---

### Login

**POST** `/api/auth/login`

**Request Body:**

```json
{
    "email": "john@example.com",
    "password": "password123",
    "device_name": "nmt-hairq-ma"
}
```

**Response (200):**

```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "token": "1|abc123...",
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com",
            "phone": "+61412345678",
            "status": true
        }
    }
}
```

---

### Logout (Protected)

**POST** `/api/auth/logout`

**Headers:**

```
Authorization: Bearer {token}
```

**Response (200):**

```json
{
    "success": true,
    "message": "Logged out",
    "data": null
}
```

---

### Get Current User (Protected)

**GET** `/api/auth/me`

**Headers:**

```
Authorization: Bearer {token}
```

**Response (200):**

```json
{
    "success": true,
    "message": "User retrieved successfully",
    "data": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "phone": "+61412345678",
        "status": true,
        "email_verified_at": null,
        "created_at": "2025-01-01T00:00:00.000000Z",
        "updated_at": "2025-01-01T00:00:00.000000Z"
    }
}
```

---

### Get Last Visit (Protected)

**GET** `/api/auth/me/last-visit`

**Headers:**

```
Authorization: Bearer {token}
```

**Response (200):**

```json
{
    "success": true,
    "message": "Last visit retrieved successfully",
    "data": {
        "lastVisitTime": "3 weeks ago",
        "barberName": "Alex",
        "services": ["Haircut", "Beard Trim"]
    }
}
```

If no visits found:

```json
{
    "success": true,
    "message": "No previous visits found",
    "data": null
}
```

---

## Location Endpoints

### List All Locations

**GET** `/api/locations`

**Response (200):**

```json
{
  "success": true,
  "message": "Locations retrieved successfully",
  "data": [
    {
      "id": 1,
      "name": "Burswood",
      "address": "123 Main St",
      "phone": "+61812345678",
      "email": "burswood@hairq.com",
      "opening_hours": {
        "Monday": {"open": "09:00", "close": "18:00", "closed": false},
        "Tuesday": {"open": "09:00", "close": "18:00", "closed": false},
        ...
      },
      "status": "active",
      "is_open": true,
      "barbers_count": 5,
      "current_wait_time": 45
    }
  ]
}
```

---

### Get Location by ID

**GET** `/api/locations/{location}`

**Example:** `GET /api/locations/1`

**Response (200):**

```json
{
  "success": true,
  "message": "Data retrieved successfully",
  "data": {
    "id": 1,
    "name": "Burswood",
    "address": "123 Main St",
    "phone": "+61812345678",
    "email": "burswood@hairq.com",
    "opening_hours": {
      "Monday": {"open": "09:00", "close": "18:00", "closed": false},
      ...
    },
    "status": "active",
    "is_open": true,
    "barbers_count": 5,
    "current_wait_time": 45
  }
}
```

---

## Queue Endpoints

### Get Queues for Location

**GET** `/api/locations/{location}/queues`

**Example:** `GET /api/locations/1/queues`

**Response (200):**

```json
{
    "success": true,
    "message": "Data retrieved successfully",
    "data": {
        "entries": [
            {
                "id": 1,
                "position": 1,
                "status": "waiting",
                "customer_name": "Jane D",
                "barber_name": "Alex",
                "services": ["Haircut"],
                "estimated_wait_time": 0
            },
            {
                "id": 2,
                "position": 2,
                "status": "waiting",
                "customer_name": "John S",
                "barber_name": "Greg",
                "services": ["Haircut", "Beard Trim"],
                "estimated_wait_time": 30
            }
        ],
        "summary": {
            "location_id": 1,
            "current_length": 5,
            "estimated_wait_time": 120,
            "max_capacity": 50,
            "is_accepting_walk_ins": true,
            "is_accepting_appointments": true,
            "is_operating": true
        }
    }
}
```

---

### Join Queue (Create Queue Entry)

**POST** `/api/locations/{location}/queues`

**Example:** `POST /api/locations/1/queues`

**Request Body (Unauthenticated):**

```json
{
    "customer_name": "Jane Doe",
    "customer_phone": "+61412345678",
    "customer_email": "jane@example.com",
    "services": [
        {
            "id": 1,
            "name": "Haircut",
            "duration_minutes": 30,
            "price": 25.0
        }
    ],
    "barber_id": null,
    "type": "walk_in"
}
```

**Request Body (Authenticated):**

```json
{
    "services": [
        {
            "id": 1,
            "name": "Haircut",
            "duration_minutes": 30,
            "price": 25.0
        }
    ],
    "barber_id": 2,
    "type": "walk_in"
}
```

**Headers (if authenticated):**

```
Authorization: Bearer {token}
```

**Response (201):**

```json
{
    "success": true,
    "message": "Queue entry created",
    "data": {
        "id": 10,
        "position": 5,
        "status": "waiting",
        "estimated_wait_time": 120
    }
}
```

---

### Get Queue Entry by ID

**GET** `/api/queues/{queueEntry}`

**Example:** `GET /api/queues/10`

**Response (200):**

```json
{
    "success": true,
    "message": "Data retrieved successfully",
    "data": {
        "id": 10,
        "position": 5,
        "status": "waiting",
        "customer_name": "Jane Doe",
        "customer_phone": "+61412345678",
        "customer_email": "jane@example.com",
        "barber_name": "Alex",
        "services": ["Haircut"],
        "estimated_wait_time": 120,
        "estimated_start_time": "2025-01-01T14:30:00Z",
        "estimated_end_time": "2025-01-01T15:00:00Z",
        "location": {
            "id": 1,
            "name": "Burswood"
        }
    }
}
```

---

### Cancel Queue Entry

**POST** `/api/queue/{queueEntry}/cancel`

**Example:** `POST /api/queue/10/cancel`

**Request Body: optional**

```json
{
    "reason": "Changed my mind"
}
```

**Response (200):**

```json
{
    "success": true,
    "message": "Queue entry cancelled",
    "data": {
        "id": 10,
        "status": "cancelled"
    }
}
```

---

## API Response Format

All endpoints return responses in the following format:

```json
{
  "success": true,
  "message": "Resource retrieved successfully",
  "data": {...}
}
```

## Error Responses

All endpoints return errors in the following format:

**422 Validation Error:**

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "email": ["The email field is required."],
        "password": ["The password must be at least 8 characters."]
    }
}
```

**401 Unauthorized:**

```json
{
    "message": "Unauthenticated."
}
```

**404 Not Found:**

```json
{
    "message": "No query results for model [App\\Models\\Location] 999"
}
```

## Tips on testing via Postman

1. Create an environment variable `base_url` = `http://nmt-hairq-be.test/api`
2. Save the `token` from login/register response as an environment variable
3. Use `{{token}}` in Authorization header for protected endpoints
4. Set `Content-Type: application/json` for all POST requests
