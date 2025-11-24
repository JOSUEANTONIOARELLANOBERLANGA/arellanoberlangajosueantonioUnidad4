# Certificados SSL/TLS y Balanceo de Cargas

##  Generados Exitosamente

Los siguientes archivos han sido creados en la carpeta `ssl/`:

### Archivos de Certificados
- **server.key** (1732 bytes) - Clave privada RSA 2048 bits
- **server.csr** (1030 bytes) - Certificate Signing Request
- **server.crt** (1254 bytes) - Certificado SSL autofirmado (válido por 1 año)
- **dhparam.pem** (436 bytes) - Parámetros Diffie-Hellman para seguridad adicional

### Archivos de Configuración
- **xampp-ssl-config.conf** - Configuración SSL para Apache/XAMPP
- **nginx-loadbalancer.conf** - Configuración completa de Load Balancer con Nginx
- **apache-loadbalancer.conf** - Configuración completa de Load Balancer con Apache
- **verificar-certificados.ps1** - Script de verificación de certificados

---

## Información del Certificado

```
Emisor: Sistema Vacaciones IT
País: ES (España)
Estado: Madrid
Ciudad: Madrid
Organización: Sistema Vacaciones
Unidad: IT
Nombre Común: localhost

Válido desde: 24 Nov 2025
Válido hasta: 24 Nov 2026 (365 días)
```

---

##  Configuración en XAMPP (Desarrollo Local)

### Opción 1: Configuración Automática

1. **Editar httpd.conf**
   ```
   C:\xampp\apache\conf\httpd.conf
   ```
   
   Agregar al final:
   ```apache
   Include "C:/xampp/htdocs/docker-vacaciones/infinityfree-final/ssl/xampp-ssl-config.conf"
   ```

2. **Habilitar módulo SSL**
   
   En `httpd.conf`, descomentar:
   ```apache
   LoadModule ssl_module modules/mod_ssl.so
   ```

3. **Reiniciar Apache**
   - Abrir XAMPP Control Panel
   - Detener Apache
   - Iniciar Apache
   - Verificar que el puerto 443 esté activo

4. **Acceder al sitio**
   El navegador mostrará una advertencia (normal para certificados autofirmados).
   Hacer clic en "Avanzado" → "Continuar de todos modos"

### Opción 2: Configuración Manual

1. **Editar httpd-ssl.conf**
   ```
   C:\xampp\apache\conf\extra\httpd-ssl.conf
   ```

2. **Modificar las rutas del certificado**
   ```apache
   SSLCertificateFile "C:/xampp/htdocs/docker-vacaciones/infinityfree-final/ssl/server.crt"
   SSLCertificateKeyFile "C:/xampp/htdocs/docker-vacaciones/infinityfree-final/ssl/server.key"
   ```

3. **Cambiar DocumentRoot**
   ```apache
   DocumentRoot "C:/xampp/htdocs/docker-vacaciones/infinityfree-final"
   ```

4. **Reiniciar Apache**

---

## Configuración de Balanceo de Cargas

### Escenario 1: Nginx como Load Balancer

1. **Instalar Nginx** (si no está instalado)
   ```bash
   # Windows: Descargar desde nginx.org
   ```

2. **Copiar configuración**
   ```bash
   cp nginx-loadbalancer.conf /etc/nginx/sites-available/vacaciones.conf
   ln -s /etc/nginx/sites-available/vacaciones.conf /etc/nginx/sites-enabled/
   ```

3. **Editar IPs de backend**
   
   En `nginx-loadbalancer.conf`, cambiar:
   ```nginx
   server 192.168.1.10:80 weight=3;  # Tu servidor 1
   server 192.168.1.11:80 weight=2;  # Tu servidor 2
   server 192.168.1.12:80 weight=1 backup;  # Tu servidor backup
   ```

4. **Probar y reiniciar**
   ```bash
   nginx -t
   systemctl restart nginx
   ```

### Escenario 2: Apache como Load Balancer

1. **Habilitar módulos**
   ```bash
   a2enmod proxy
   a2enmod proxy_http
   a2enmod proxy_balancer
   a2enmod lbmethod_byrequests
   a2enmod ssl
   a2enmod headers
   ```

2. **Copiar configuración**
   ```bash
   cp apache-loadbalancer.conf /etc/apache2/sites-available/vacaciones.conf
   a2ensite vacaciones
   ```

3. **Editar IPs de backend**
   
   En `apache-loadbalancer.conf`, cambiar:
   ```apache
   BalancerMember "http://192.168.1.10:80" route=node1
   BalancerMember "http://192.168.1.11:80" route=node2
   BalancerMember "http://192.168.1.12:80" route=node3
   ```

4. **Reiniciar Apache**
   ```bash
   systemctl restart apache2
   ```

### Escenario 3: Cloudflare (Más Fácil)

1. **Crear cuenta en Cloudflare**
   - Ir a https://www.cloudflare.com
   - Registrarse gratis

2. **Agregar dominio**
   - Agregar tu dominio
   - Cambiar nameservers en tu registrador

3. **Activar SSL**
   - SSL/TLS → Overview
   - Seleccionar "Full (strict)"
   - Certificado SSL activado automáticamente

4. **Configurar Load Balancing** (Opcional - Plan Pro)
   - Traffic → Load Balancing
   - Crear pool de servidores
   - Configurar health checks

---

## Verificación y Testing

### Verificar Certificados
```powershell
# Ejecutar script de verificación
powershell -ExecutionPolicy Bypass -File verificar-certificados.ps1
```

### Probar SSL en Navegador
```
https://localhost/infinityfree-final/
```

### Verificar Headers de Seguridad
```bash
curl -I https://localhost/infinityfree-final/
```

Deberías ver:
```
Strict-Transport-Security: max-age=31536000
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
```

### Test de Calidad SSL (Producción)
```
https://www.ssllabs.com/ssltest/
```

---

##  Seguridad

### Certificados Autofirmados (Desarrollo)
✅ **Usar para:** Desarrollo local, testing


### Certificados de Producción

Para producción, usar certificados de una CA confiable:

#### Let's Encrypt (Gratuito)
```bash
sudo apt-get install certbot python3-certbot-apache
sudo certbot --apache -d tudominio.com
```

---

##  Monitoreo

### Logs de Apache
```bash
# Errores SSL
tail -f C:\xampp\apache\logs\ssl_error.log

# Accesos SSL
tail -f C:\xampp\apache\logs\ssl_access.log
```

### Verificar Expiración
```bash
openssl x509 -in server.crt -noout -dates
```

### Renovación Automática (Let's Encrypt)
```bash
# Probar renovación
sudo certbot renew --dry-run

# Configurar cron job
0 0 * * * certbot renew --quiet
```

---
