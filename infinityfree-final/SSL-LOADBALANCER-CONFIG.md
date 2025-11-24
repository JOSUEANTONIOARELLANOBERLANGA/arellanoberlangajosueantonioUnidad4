# 🔐 Configuración SSL/TLS y Balanceo de Cargas

## Sistema de Gestión de Vacaciones - Configuración de Seguridad y Alta Disponibilidad

---

## 📋 Tabla de Contenidos

1. [Certificados SSL/TLS](#certificados-ssltls)
2. [Balanceo de Cargas](#balanceo-de-cargas)
3. [Configuración de Seguridad](#configuración-de-seguridad)
4. [Monitoreo y Logs](#monitoreo-y-logs)

---

## 🔒 Certificados SSL/TLS

### ¿Qué es SSL/TLS?

SSL (Secure Sockets Layer) y TLS (Transport Layer Security) son protocolos de seguridad que cifran la comunicación entre el navegador del usuario y el servidor.

### Implementación Actual

El sistema está configurado para:

✅ **Forzar HTTPS** - Todas las conexiones HTTP se redirigen automáticamente a HTTPS
✅ **HSTS** - HTTP Strict Transport Security activado (1 año)
✅ **Headers de Seguridad** - Protección contra XSS, clickjacking, MIME sniffing
✅ **Cookies Seguras** - Todas las cookies se envían solo por HTTPS

### Configuración en .htaccess

```apache
# Forzar HTTPS
RewriteCond %{HTTPS} off [OR]
RewriteCond %{HTTP:X-Forwarded-Proto} !https
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# HSTS Header
Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"
```

### Obtener Certificado SSL Gratuito

#### Opción 1: Let's Encrypt (Recomendado)

```bash
# Instalar Certbot
sudo apt-get update
sudo apt-get install certbot python3-certbot-apache

# Obtener certificado
sudo certbot --apache -d tudominio.com -d www.tudominio.com

# Renovación automática
sudo certbot renew --dry-run
```

#### Opción 2: Cloudflare (Más Fácil)

1. Crear cuenta en [Cloudflare](https://www.cloudflare.com)
2. Agregar tu dominio
3. Cambiar los nameservers de tu dominio
4. Activar SSL/TLS en modo "Full (strict)"
5. ✅ Certificado SSL activado automáticamente

#### Opción 3: InfinityFree

InfinityFree incluye SSL gratuito de Cloudflare:
1. Panel de control → SSL
2. Activar "Free SSL"
3. Esperar 5-10 minutos para activación

### Verificar SSL

```bash
# Verificar certificado
openssl s_client -connect tudominio.com:443 -servername tudominio.com

# Verificar headers de seguridad
curl -I https://tudominio.com
```

---

## ⚖️ Balanceo de Cargas

### ¿Qué es el Balanceo de Cargas?

El balanceo de cargas distribuye el tráfico entre múltiples servidores para:
- 🚀 Mejorar el rendimiento
- 📈 Aumentar la disponibilidad
- 🛡️ Prevenir sobrecarga de un solo servidor

### Implementación Actual

El sistema detecta automáticamente si está detrás de un balanceador:

```php
// Detectar balanceador de cargas
function isBehindLoadBalancer() {
    return !empty($_SERVER['HTTP_X_FORWARDED_FOR']) || 
           !empty($_SERVER['HTTP_X_REAL_IP']);
}

// Obtener IP real del cliente
function getRealClientIP() {
    // Verifica headers: X-Forwarded-For, X-Real-IP, CF-Connecting-IP
    // Retorna la IP real del cliente, no la del balanceador
}
```

### Configuración con Nginx (Load Balancer)

```nginx
upstream backend {
    # Algoritmo de balanceo: least_conn (menos conexiones)
    least_conn;
    
    # Servidores backend
    server 192.168.1.10:80 weight=3;
    server 192.168.1.11:80 weight=2;
    server 192.168.1.12:80 weight=1;
    
    # Health checks
    server 192.168.1.13:80 backup;
}

server {
    listen 443 ssl http2;
    server_name tudominio.com;
    
    # Certificados SSL
    ssl_certificate /etc/ssl/certs/tudominio.crt;
    ssl_certificate_key /etc/ssl/private/tudominio.key;
    
    # Configuración SSL moderna
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    ssl_prefer_server_ciphers on;
    
    # Headers para backend
    location / {
        proxy_pass http://backend;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        
        # Session affinity (sticky sessions)
        proxy_cookie_path / "/; HTTPOnly; Secure; SameSite=Strict";
    }
}
```

### Configuración con Apache (Load Balancer)

```apache
<Proxy "balancer://mycluster">
    BalancerMember "http://192.168.1.10:80" route=node1
    BalancerMember "http://192.168.1.11:80" route=node2
    BalancerMember "http://192.168.1.12:80" route=node3
    
    # Sticky sessions
    ProxySet stickysession=ROUTEID
    ProxySet lbmethod=byrequests
</Proxy>

<VirtualHost *:443>
    ServerName tudominio.com
    
    SSLEngine on
    SSLCertificateFile /etc/ssl/certs/tudominio.crt
    SSLCertificateKeyFile /etc/ssl/private/tudominio.key
    
    ProxyPreserveHost On
    ProxyPass "/" "balancer://mycluster/"
    ProxyPassReverse "/" "balancer://mycluster/"
    
    # Headers
    RequestHeader set X-Forwarded-Proto "https"
    RequestHeader set X-Forwarded-Port "443"
</VirtualHost>
```

### Configuración con Cloudflare (Más Fácil)

Cloudflare actúa como balanceador de cargas automáticamente:

1. **Load Balancing Básico** (Incluido gratis):
   - Distribución geográfica automática
   - CDN global
   - DDoS protection

2. **Load Balancing Avanzado** (Plan Pro+):
   - Health checks personalizados
   - Failover automático
   - Geo-steering

### Sticky Sessions (Sesiones Persistentes)

Para mantener al usuario en el mismo servidor:

```apache
# En .htaccess
Header add Set-Cookie "SERVERID=%{BALANCER_WORKER_ROUTE}e; path=/" env=BALANCER_ROUTE_CHANGED
```

```php
// En config.php - Sesiones en base de datos
// Ya implementado con DatabaseSessionHandler
// Esto permite que cualquier servidor acceda a la sesión
```

---

## 🛡️ Configuración de Seguridad

### Headers de Seguridad Implementados

| Header | Valor | Propósito |
|--------|-------|-----------|
| `Strict-Transport-Security` | `max-age=31536000` | Forzar HTTPS por 1 año |
| `X-Frame-Options` | `SAMEORIGIN` | Prevenir clickjacking |
| `X-Content-Type-Options` | `nosniff` | Prevenir MIME sniffing |
| `X-XSS-Protection` | `1; mode=block` | Protección XSS |
| `Content-Security-Policy` | Restrictivo | Prevenir inyección de código |
| `Referrer-Policy` | `strict-origin` | Controlar información de referrer |

### Protección contra Ataques

✅ **SQL Injection** - Prepared statements en todas las consultas
✅ **XSS** - Sanitización de inputs con `htmlspecialchars()`
✅ **CSRF** - Tokens de sesión y validación
✅ **Session Fixation** - `session_regenerate_id()` en login
✅ **Brute Force** - Logs de intentos fallidos
✅ **DDoS** - Rate limiting en .htaccess

### Configuración de Firewall

```bash
# UFW (Ubuntu)
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable

# Fail2Ban para protección contra brute force
sudo apt-get install fail2ban
```

---

## 📊 Monitoreo y Logs

### Logs de Actividad

El sistema registra automáticamente:

```php
// Cada login exitoso
logActivity($user_id, 'login', 'Inicio de sesión exitoso desde IP [Via Load Balancer] [SSL/TLS]');

// Cada login fallido
logActivity($user_id, 'login_failed', 'Intento fallido - contraseña incorrecta');
```

### Consultar Logs

```sql
-- Ver últimos logins
SELECT u.name, al.action, al.ip_address, al.created_at
FROM activity_logs al
JOIN users u ON al.user_id = u.id
WHERE al.action = 'login'
ORDER BY al.created_at DESC
LIMIT 50;

-- Detectar intentos sospechosos
SELECT ip_address, COUNT(*) as intentos
FROM activity_logs
WHERE action = 'login_failed'
AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
GROUP BY ip_address
HAVING intentos > 5;
```

### Monitoreo de SSL

```bash
# Verificar expiración del certificado
echo | openssl s_client -servername tudominio.com -connect tudominio.com:443 2>/dev/null | openssl x509 -noout -dates

# Test de seguridad SSL
curl https://www.ssllabs.com/ssltest/analyze.html?d=tudominio.com
```

### Herramientas de Monitoreo Recomendadas

1. **UptimeRobot** - Monitoreo de disponibilidad (gratuito)
2. **Cloudflare Analytics** - Tráfico y amenazas
3. **Google Search Console** - Problemas de seguridad
4. **SSL Labs** - Calificación de SSL

---

## 🚀 Checklist de Implementación

### Fase 1: SSL/TLS Básico
- [ ] Obtener certificado SSL (Let's Encrypt o Cloudflare)
- [ ] Configurar redirección HTTP → HTTPS
- [ ] Activar HSTS
- [ ] Verificar headers de seguridad
- [ ] Probar en SSL Labs (objetivo: A+)

### Fase 2: Optimización
- [ ] Activar compresión GZIP
- [ ] Configurar cache headers
- [ ] Optimizar imágenes
- [ ] Minificar CSS/JS
- [ ] Implementar CDN

### Fase 3: Balanceo de Cargas
- [ ] Configurar múltiples servidores backend
- [ ] Implementar load balancer (Nginx/Apache/Cloudflare)
- [ ] Configurar sticky sessions
- [ ] Migrar sesiones a base de datos
- [ ] Configurar health checks

### Fase 4: Monitoreo
- [ ] Configurar logs de actividad
- [ ] Implementar alertas de seguridad
- [ ] Monitoreo de uptime
- [ ] Backup automático
- [ ] Plan de recuperación ante desastres

---

## 📞 Soporte y Recursos

### Documentación Oficial
- [Let's Encrypt](https://letsencrypt.org/docs/)
- [Cloudflare SSL](https://developers.cloudflare.com/ssl/)
- [Apache mod_proxy_balancer](https://httpd.apache.org/docs/2.4/mod/mod_proxy_balancer.html)
- [Nginx Load Balancing](https://docs.nginx.com/nginx/admin-guide/load-balancer/)

### Herramientas de Testing
- [SSL Labs](https://www.ssllabs.com/ssltest/)
- [Security Headers](https://securityheaders.com/)
- [Mozilla Observatory](https://observatory.mozilla.org/)

---

## ✅ Estado Actual del Sistema

### Implementado ✅
- ✅ Forzar HTTPS con redirección automática
- ✅ Headers de seguridad SSL/TLS
- ✅ HSTS activado (1 año)
- ✅ Detección automática de balanceador de cargas
- ✅ Obtención de IP real del cliente
- ✅ Sesiones en base de datos (compatible con múltiples servidores)
- ✅ Cookies seguras (HttpOnly, Secure, SameSite)
- ✅ Logs de actividad con información de SSL y balanceador
- ✅ Protección contra ataques comunes
- ✅ Compresión GZIP
- ✅ Cache optimizado

### Pendiente (Requiere Configuración del Servidor)
- ⏳ Certificado SSL real (usar Let's Encrypt o Cloudflare)
- ⏳ Configuración de múltiples servidores backend
- ⏳ Load balancer físico (Nginx/Apache/Cloudflare)
- ⏳ Health checks automáticos
- ⏳ Monitoreo en tiempo real

---

**Última actualización:** Noviembre 2025
**Versión:** 2.0
**Autor:** Sistema de Gestión de Vacaciones
