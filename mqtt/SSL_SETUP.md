# MQTT SSL/TLS Setup Guide

This guide explains how to set up SSL/TLS encryption for the MQTT broker in both development and production environments.

## Development Setup (Self-Signed Certificates)

### 1. Generate Self-Signed Certificates

Run the certificate generation script:

**Windows:**

```bash
cd mqtt/certs
generate-certs.bat
```

**Linux/macOS:**

```bash
cd mqtt/certs
chmod +x generate-certs.sh
./generate-certs.sh
```

This will create:

- `ca-cert.pem` - Certificate Authority certificate
- `ca-key.pem` - Certificate Authority private key
- `server-cert.pem` - Server certificate
- `server-key.pem` - Server private key
- `client-cert.pem` - Client certificate
- `client-key.pem` - Client private key

### 2. Start the MQTT Broker

```bash
docker-compose down mqtt
docker-compose up -d mqtt
```

### 3. Test the Connection

The broker will now support:

- **Port 1883**: MQTT over TCP (unencrypted)
- **Port 8883**: MQTT over TLS (encrypted)
- **Port 9002**: MQTT over WebSocket (HTTP)
- **Port 9003**: MQTT over WebSocket Secure (HTTPS)

## Production Setup (Real Certificates)

### 1. Obtain SSL Certificates

For production, you need real SSL certificates from a trusted Certificate Authority (CA):

**Option A: Let's Encrypt (Free)**

```bash
# Install certbot
sudo apt-get install certbot

# Generate certificate
sudo certbot certonly --standalone -d your-domain.com

# Certificates will be in /etc/letsencrypt/live/your-domain.com/
```

### 2. Update Certificate Paths

Update your `.env` file:

```env
MQTT_HOST=your-mqtt-broker.com
MQTT_PORT=8883
MQTT_TLS_ENABLED=true
MQTT_TLS_CA_FILE=/path/to/ca-cert.pem
MQTT_TLS_CERT_FILE=/path/to/server-cert.pem
MQTT_TLS_KEY_FILE=/path/to/server-key.pem
MQTT_TLS_VERIFY_PEER=true
MQTT_TLS_VERIFY_PEER_NAME=true
MQTT_TLS_ALLOW_SELF_SIGNED=false
```

### 3. Update Mosquitto Configuration

For production, update `mqtt/config/mosquitto.conf`:

```conf
# Disable anonymous connections
allow_anonymous false

# Require client certificates
require_certificate true
use_identity_as_username true

# Add password file
password_file /mosquitto/config/passwd

# Add ACL file
acl_file /mosquitto/config/acl
```

### 4. Create User Accounts

Create a password file:

```bash
# Install mosquitto_passwd
sudo apt-get install mosquitto-clients

# Create password file
mosquitto_passwd -c /path/to/mqtt/config/passwd username
```

### 5. Create Access Control List

Create `mqtt/config/acl`:

```
# Allow read access to queue topics
user username
topic read {location_id}/queue/+
topic write {location_id}/queue/+

# Allow read access to customer topics
topic read customer/{customer_id}/queue/+
```

## Troubleshooting

### Common Issues

**1. Certificate Verification Failed**

```
Error: certificate verify failed
```

- Check certificate paths
- Verify certificate validity
- Ensure CA certificate is correct

**2. Connection Refused**

```
Error: connect ECONNREFUSED
```

- Check if MQTT broker is running
- Verify port configuration
- Check firewall settings

**3. WebSocket Connection Failed**

```
Error: WebSocket connection failed
```

- Check if WSS port is open
- Verify certificate configuration
- Check browser console for details

## Port Configuration

| Port | Protocol | Description      | Use Case           |
| ---- | -------- | ---------------- | ------------------ |
| 1883 | MQTT     | Unencrypted MQTT | Development only   |
| 8883 | MQTTS    | MQTT over TLS    | Production backend |
| 9002 | WS       | WebSocket        | HTTP frontend      |
| 9003 | WSS      | WebSocket Secure | HTTPS frontend     |

## Environment Variables

| Variable             | Description             | Default   | Required       |
| -------------------- | ----------------------- | --------- | -------------- |
| `MQTT_HOST`          | MQTT broker hostname    | localhost | Yes            |
| `MQTT_PORT`          | MQTT broker port        | 1883      | Yes            |
| `MQTT_TLS_ENABLED`   | Enable TLS encryption   | false     | No             |
| `MQTT_TLS_CA_FILE`   | CA certificate path     | -         | If TLS enabled |
| `MQTT_TLS_CERT_FILE` | Client certificate path | -         | If TLS enabled |
| `MQTT_TLS_KEY_FILE`  | Client private key path | -         | If TLS enabled |
