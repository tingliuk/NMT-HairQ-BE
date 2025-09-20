@echo off
echo Installing OpenSSL for Windows...

REM Download OpenSSL for Windows
echo Downloading OpenSSL...
powershell -Command "Invoke-WebRequest -Uri 'https://slproweb.com/download/Win64OpenSSL_Light-3_1_4.exe' -OutFile 'openssl-installer.exe'"

REM Install OpenSSL silently
echo Installing OpenSSL...
openssl-installer.exe /VERYSILENT /NORESTART

REM Add OpenSSL to PATH for current session
set PATH=%PATH%;C:\Program Files\OpenSSL-Win64\bin

REM Clean up installer
del openssl-installer.exe

echo.
echo OpenSSL installed successfully!
echo You can now run generate-certs.bat
echo.
pause
