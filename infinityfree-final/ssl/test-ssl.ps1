# ========================================
# Script de Prueba SSL
# Sistema de Gestion de Vacaciones
# ========================================

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Prueba de Conexion SSL" -ForegroundColor Cyan
Write-Host "========================================`n" -ForegroundColor Cyan

$url = "https://localhost/infinityfree-final/"

Write-Host "Probando conexion a: $url" -ForegroundColor Yellow
Write-Host ""

try {
    # Ignorar errores de certificado para testing
    [System.Net.ServicePointManager]::ServerCertificateValidationCallback = {$true}
    
    $response = Invoke-WebRequest -Uri $url -UseBasicParsing -TimeoutSec 10
    
    Write-Host "[OK] Conexion exitosa!" -ForegroundColor Green
    Write-Host "Codigo de estado: $($response.StatusCode)" -ForegroundColor Green
    Write-Host ""
    
    Write-Host "Headers de Seguridad:" -ForegroundColor Yellow
    
    $securityHeaders = @(
        "Strict-Transport-Security",
        "X-Frame-Options",
        "X-Content-Type-Options",
        "X-XSS-Protection",
        "Content-Security-Policy"
    )
    
    foreach ($header in $securityHeaders) {
        if ($response.Headers[$header]) {
            Write-Host "  [OK] $header : $($response.Headers[$header])" -ForegroundColor Green
        } else {
            Write-Host "  [FALTA] $header" -ForegroundColor Yellow
        }
    }
    
} catch {
    Write-Host "[ERROR] No se pudo conectar" -ForegroundColor Red
    Write-Host "Error: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host ""
    Write-Host "Posibles causas:" -ForegroundColor Yellow
    Write-Host "1. Apache no esta ejecutandose"
    Write-Host "2. SSL no esta configurado correctamente"
    Write-Host "3. Puerto 443 no esta disponible"
    Write-Host ""
    Write-Host "Verificar:" -ForegroundColor Yellow
    Write-Host "- XAMPP Control Panel -> Apache debe estar en verde"
    Write-Host "- Puerto 443 debe estar en la lista de puertos"
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Prueba completada" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
