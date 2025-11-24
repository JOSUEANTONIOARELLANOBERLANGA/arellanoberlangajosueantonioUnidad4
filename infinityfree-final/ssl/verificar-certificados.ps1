# ========================================
# Script de Verificación de Certificados SSL
# Sistema de Gestión de Vacaciones
# ========================================

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Verificación de Certificados SSL/TLS" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

$sslPath = "C:\xampp\htdocs\docker-vacaciones\infinityfree-final\ssl"
$opensslPath = "C:\xampp\apache\bin\openssl.exe"

# Verificar que OpenSSL existe
if (-not (Test-Path $opensslPath)) {
    Write-Host "ERROR: OpenSSL no encontrado en $opensslPath" -ForegroundColor Red
    exit 1
}

# Verificar archivos generados
Write-Host "1. Verificando archivos generados..." -ForegroundColor Yellow
$files = @("server.key", "server.csr", "server.crt", "dhparam.pem")

foreach ($file in $files) {
    $filePath = Join-Path $sslPath $file
    if (Test-Path $filePath) {
        $size = (Get-Item $filePath).Length
        Write-Host "   [OK] $file ($size bytes)" -ForegroundColor Green
    } else {
        Write-Host "   [ERROR] $file NO ENCONTRADO" -ForegroundColor Red
    }
}

Write-Host "`n2. Información del Certificado:" -ForegroundColor Yellow
$env:OPENSSL_CONF = "C:\xampp\apache\conf\openssl.cnf"
& $opensslPath x509 -in "$sslPath\server.crt" -text -noout | Select-String "Subject:|Issuer:|Not Before|Not After"

Write-Host "`n3. Verificando validez del certificado:" -ForegroundColor Yellow
& $opensslPath x509 -in "$sslPath\server.crt" -noout -dates

Write-Host "`n4. Verificando clave privada:" -ForegroundColor Yellow
$keyCheck = & $opensslPath rsa -in "$sslPath\server.key" -check -noout 2>&1
if ($LASTEXITCODE -eq 0) {
    Write-Host "   [OK] Clave privada valida" -ForegroundColor Green
} else {
    Write-Host "   [ERROR] Error en clave privada" -ForegroundColor Red
}

Write-Host "`n5. Verificando coincidencia certificado-clave:" -ForegroundColor Yellow
$certMD5 = & $opensslPath x509 -noout -modulus -in "$sslPath\server.crt" | & $opensslPath md5
$keyMD5 = & $opensslPath rsa -noout -modulus -in "$sslPath\server.key" | & $opensslPath md5

if ($certMD5 -eq $keyMD5) {
    Write-Host "   [OK] Certificado y clave coinciden" -ForegroundColor Green
} else {
    Write-Host "   [ERROR] Certificado y clave NO coinciden" -ForegroundColor Red
}

Write-Host "`n========================================" -ForegroundColor Cyan
Write-Host "Verificación completada" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

Write-Host "PROXIMOS PASOS:" -ForegroundColor Yellow
Write-Host "1. Configurar Apache para usar SSL (ver xampp-ssl-config.conf)"
Write-Host "2. Reiniciar Apache desde el panel de XAMPP"
Write-Host "3. Acceder a: https://localhost/infinityfree-final/"
Write-Host "4. Aceptar el certificado autofirmado en el navegador"
Write-Host ""
