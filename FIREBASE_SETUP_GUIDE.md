# Firebase FCM Setup Guide

This guide will help you set up Firebase Cloud Messaging (FCM) for push notifications in the HairQ system.

## Prerequisites

- A Google account
- Access to Firebase Console

## Step 1: Create Firebase Project

1. Go to [Firebase Console](https://console.firebase.google.com/)
2. Click **"Create a project"**
3. Enter project name (e.g., "hairq-notifications")
4. Enable/disable Google Analytics (optional)
5. Click **"Create project"**

## Step 2: Enable Cloud Messaging

1. In your Firebase project, go to **"Cloud Messaging"** in the left sidebar
2. Click **"Get started"** if prompted
3. Your project is now ready for FCM

## Step 3: Generate Service Account Key

1. Go to **Project Settings** (gear icon) → **Service Accounts**
2. Click **"Generate new private key"**
3. Download the JSON file (keep it secure!)
4. **DO NOT** commit this file to version control

## Step 4: Extract Configuration Values

Open the downloaded JSON file and extract these values:

```json
{
  "type": "service_account",
  "project_id": "your-project-id",           // → FIREBASE_PROJECT_ID
  "private_key_id": "key-id",                // → FIREBASE_PRIVATE_KEY_ID
  "private_key": "-----BEGIN PRIVATE KEY-----\n...", // → FIREBASE_PRIVATE_KEY
  "client_email": "firebase-adminsdk-xxx@...", // → FIREBASE_CLIENT_EMAIL
  "client_id": "client-id",                  // → FIREBASE_CLIENT_ID
  "auth_uri": "https://accounts.google.com/o/oauth2/auth", // → FIREBASE_AUTH_URI
  "token_uri": "https://oauth2.googleapis.com/token",      // → FIREBASE_TOKEN_URI
  "auth_provider_x509_cert_url": "https://www.googleapis.com/oauth2/v1/certs", // → FIREBASE_AUTH_PROVIDER_X509_CERT_URL
  "client_x509_cert_url": "https://www.googleapis.com/robot/v1/metadata/x509/..." // → FIREBASE_CLIENT_X509_CERT_URL
}
```

## Step 5: Update Environment Variables

Add these variables to your `.env` file:

```env
# Firebase Cloud Messaging Configuration
FIREBASE_PROJECT_ID=your-project-id
FIREBASE_PRIVATE_KEY_ID=your-private-key-id
FIREBASE_CLIENT_ID=your-client-id
FIREBASE_AUTH_URI=https://accounts.google.com/o/oauth2/auth
FIREBASE_TOKEN_URI=https://oauth2.googleapis.com/token
FIREBASE_AUTH_PROVIDER_X509_CERT_URL=https://www.googleapis.com/oauth2/v1/certs
FIREBASE_CLIENT_X509_CERT_URL=https://www.googleapis.com/robot/v1/metadata/x509/firebase-adminsdk-xxxxx%40YOUR_PROJECT_ID.iam.gserviceaccount.com
FIREBASE_PRIVATE_KEY="-----BEGIN PRIVATE KEY-----\nYOUR_PRIVATE_KEY_HERE\n-----END PRIVATE KEY-----\n"
FIREBASE_CLIENT_EMAIL=firebase-adminsdk-xxxxx@YOUR_PROJECT_ID.iam.gserviceaccount.com
```

## Step 6: Test Configuration

Run this command to test your Firebase configuration:

```bash
php artisan tinker
```

Then in tinker:
```php
$fcmService = app(\App\Services\FcmService::class);
echo "FCM Service loaded successfully!";
```

## Step 7: Test Notifications

1. Add a customer to the queue
2. Click "Start" on the current customer
3. Check the logs: `tail -f storage/logs/laravel.log | grep FCM`
4. The next customer should receive a push notification

## Troubleshooting

### Common Issues:

1. **"Missing required configuration"**
   - Check that all Firebase variables are set in `.env`
   - Make sure private key includes proper line breaks (`\n`)

2. **"Invalid private key"**
   - Ensure the private key is properly formatted with quotes
   - Check that line breaks are represented as `\n`

3. **"Authentication failed"**
   - Verify the client email matches your service account
   - Check that the project ID is correct

### Logs to Check:

```bash
# Check FCM logs
tail -f storage/logs/laravel.log | grep FCM

# Check all Laravel logs
tail -f storage/logs/laravel.log
```

## Security Notes

- **Never commit** the service account JSON file to version control
- **Keep** your private key secure
- **Use** environment variables for all sensitive data
- **Rotate** keys periodically for security

## Next Steps

Once FCM is configured:
1. Test with a real customer device
2. Set up web push notifications (if needed)
3. Configure notification sounds and icons
4. Add notification analytics

---

For more information, see the [Firebase Cloud Messaging documentation](https://firebase.google.com/docs/cloud-messaging).

