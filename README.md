# API web institucional Virgen Dolorosa

API REST PHP 8 + MySQL preparada para desplegarse en cPanel. La primera fase expone contenido público; la autenticación y escritura se conectarán al panel existente después de auditar sus tablas.

## Desarrollo

Configura `config/config.php` (o las variables `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) y sirve la carpeta `public` con Apache/PHP.

`GET /api.php?resource=health` comprueba la conexión. Recursos de lectura: `banners`, `news`, `events`, `gallery`, `pages`, `documents`.

## Despliegue en cPanel (carpeta /api/)

Estructura en el hosting (la API es autocontenida; el `config.php` se busca primero junto a `api.php`):

```
new.virgendolorosatarapoto.edu.pe/
  api/
    api.php
    .htaccess
    config/
      config.php        <- editar con la BD real
```

Pasos: crear BD y usuario en cPanel, importar `database/schema.sql` desde phpMyAdmin, subir `api/` y editar `api/config/config.php`. Verificar con `https://new.virgendolorosatarapoto.edu.pe/api/?resource=health` (debe responder `{"ok":true,...}`). Requiere PHP 8.1+ con PDO MySQL.

## Formulario de contacto

`POST /api/api.php?resource=contact` sends the contact form to `vdsecretaria@virgendolorosatarapoto.edu.pe` using PHP `mail()`. The visitor email is set as `Reply-To`, so Secretariat can reply directly. The endpoint accepts optional JPG, PNG, GIF, WebP, PDF, DOC, or DOCX attachments up to 5 MB. It validates fields, checks uploaded file types, uses a honeypot, and limits each IP to five submissions per hour.

Set `$contactTo` and `$contactFrom` in the private `config.php`, or set `CONTACT_TO` and `CONTACT_FROM` in the server environment. `CONTACT_FROM` must be an active mailbox on the school's domain; the example uses the Secretariat mailbox. cPanel must allow PHP `mail()` and the domain's email authentication (SPF/DKIM) should be configured. A successful response means the mail server accepted the message for delivery; also check spam/junk when confirming setup.

PHP upload limits must allow at least 5 MB per file and a larger `post_max_size` (for example `upload_max_filesize=6M`, `post_max_size=7M`).

## Desarrollo local del formulario

Run PHP from this backend directory:

```powershell
php -S 127.0.0.1:8080 -t public public/router.php
```

The Angular dev server proxies `/api` to that local PHP server. Local Windows PHP installations usually need a configured mail transport; without one, the form will show a sending error. The cPanel server is the intended delivery environment.