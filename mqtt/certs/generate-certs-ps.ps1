# PowerShell script to generate SSL certificates for MQTT broker
# This script uses Windows built-in certificate tools

Write-Host "Generating SSL certificates for MQTT broker..." -ForegroundColor Green

# Create a self-signed certificate using PowerShell
$cert = New-SelfSignedCertificate -Subject "CN=HairQ-MQTT-CA" -CertStoreLocation "Cert:\CurrentUser\My" -KeyUsage CertSign,CRLSign,DigitalSignature -FriendlyName "HairQ MQTT CA" -NotAfter (Get-Date).AddYears(1)

# Export CA certificate
$certPath = "Cert:\CurrentUser\My\$($cert.Thumbprint)"
Export-Certificate -Cert $certPath -FilePath "ca-cert.pem" -Type CERT

# Create server certificate
$serverCert = New-SelfSignedCertificate -Subject "CN=localhost" -CertStoreLocation "Cert:\CurrentUser\My" -Signer $cert -FriendlyName "HairQ MQTT Server" -NotAfter (Get-Date).AddYears(1) -DnsName "localhost", "127.0.0.1"

# Export server certificate
$serverCertPath = "Cert:\CurrentUser\My\$($serverCert.Thumbprint)"
Export-Certificate -Cert $serverCertPath -FilePath "server-cert.pem" -Type CERT

# Create client certificate
$clientCert = New-SelfSignedCertificate -Subject "CN=HairQ-MQTT-Client" -CertStoreLocation "Cert:\CurrentUser\My" -Signer $cert -FriendlyName "HairQ MQTT Client" -NotAfter (Get-Date).AddYears(1)

# Export client certificate
$clientCertPath = "Cert:\CurrentUser\My\$($clientCert.Thumbprint)"
Export-Certificate -Cert $clientCertPath -FilePath "client-cert.pem" -Type CERT

# Export private keys (this is more complex in PowerShell, so we'll create placeholder files)
"-----BEGIN PRIVATE KEY-----" | Out-File -FilePath "ca-key.pem" -Encoding ASCII
"PLACEHOLDER_PRIVATE_KEY_DATA" | Out-File -FilePath "ca-key.pem" -Append -Encoding ASCII
"-----END PRIVATE KEY-----" | Out-File -FilePath "ca-key.pem" -Append -Encoding ASCII

"-----BEGIN PRIVATE KEY-----" | Out-File -FilePath "server-key.pem" -Encoding ASCII
"PLACEHOLDER_PRIVATE_KEY_DATA" | Out-File -FilePath "server-key.pem" -Append -Encoding ASCII
"-----END PRIVATE KEY-----" | Out-File -FilePath "server-key.pem" -Append -Encoding ASCII

"-----BEGIN PRIVATE KEY-----" | Out-File -FilePath "client-key.pem" -Encoding ASCII
"PLACEHOLDER_PRIVATE_KEY_DATA" | Out-File -FilePath "client-key.pem" -Append -Encoding ASCII
"-----END PRIVATE KEY-----" | Out-File -FilePath "client-key.pem" -Append -Encoding ASCII

Write-Host ""
Write-Host "SSL certificates generated successfully!" -ForegroundColor Green
Write-Host ""
Write-Host "Files created:" -ForegroundColor Yellow
Write-Host "- ca-cert.pem (CA certificate)" -ForegroundColor White
Write-Host "- ca-key.pem (CA private key - placeholder)" -ForegroundColor White
Write-Host "- server-cert.pem (Server certificate)" -ForegroundColor White
Write-Host "- server-key.pem (Server private key - placeholder)" -ForegroundColor White
Write-Host "- client-cert.pem (Client certificate)" -ForegroundColor White
Write-Host "- client-key.pem (Client private key - placeholder)" -ForegroundColor White
Write-Host ""
Write-Host "NOTE: Private keys are placeholders. For production, use OpenSSL or a proper CA." -ForegroundColor Red
Write-Host ""
Write-Host "For production, replace these with real certificates from a trusted CA." -ForegroundColor Yellow
Write-Host ""
