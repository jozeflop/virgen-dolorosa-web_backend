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
