#!/bin/bash

echo "Generating SSL certificates for MQTT broker..."

# Create CA private key
openssl genrsa -out ca-key.pem 2048

# Create CA certificate
openssl req -new -x509 -days 365 -key ca-key.pem -out ca-cert.pem -subj "/C=AU/ST=WA/L=Perth/O=HairQ/OU=IT/CN=HairQ-CA"

# Create server private key
openssl genrsa -out server-key.pem 2048

# Create server certificate signing request
openssl req -new -key server-key.pem -out server.csr -subj "/C=AU/ST=WA/L=Perth/O=HairQ/OU=IT/CN=localhost"

# Create server certificate signed by CA
openssl x509 -req -in server.csr -CA ca-cert.pem -CAkey ca-key.pem -CAcreateserial -out server-cert.pem -days 365

# Create client private key
openssl genrsa -out client-key.pem 2048

# Create client certificate signing request
openssl req -new -key client-key.pem -out client.csr -subj "/C=AU/ST=WA/L=Perth/O=HairQ/OU=IT/CN=client"

# Create client certificate signed by CA
openssl x509 -req -in client.csr -CA ca-cert.pem -CAkey ca-key.pem -CAcreateserial -out client-cert.pem -days 365

# Clean up CSR files
rm server.csr client.csr

echo ""
echo "SSL certificates generated successfully!"
echo ""
echo "Files created:"
echo "- ca-cert.pem (CA certificate)"
echo "- ca-key.pem (CA private key)"
echo "- server-cert.pem (Server certificate)"
echo "- server-key.pem (Server private key)"
echo "- client-cert.pem (Client certificate)"
echo "- client-key.pem (Client private key)"
echo ""
echo "For production, replace these with real certificates from a trusted CA."
echo ""
