# Terral: sitio (Vite) + backend (PHP/MySQL) en un solo proyecto

## Cómo está organizado
```
terral/
├─ index.html · src/ · img-originales/ · scripts/   ← sitio público (Vite)
├─ public/                                          ← backend + imágenes; Vite lo copia tal cual a dist/
│  ├─ api/     POST reservas.php y suscriptores.php (JSON)
│  ├─ auth/    login, registro, instalar (primer admin), logout
│  ├─ admin/   panel: dashboard, reservas, estancias, habitaciones, experiencias, suscriptores
│  ├─ config/  configuración, base de datos, helpers (protegida con .htaccess)
│  ├─ sql/     terral.sql (protegida con .htaccess)
│  └─ img/     fotos WebP que usa el panel
└─ dist/                                            ← resultado de `npm run build`: TODO listo para publicar
```

## Instalar en XAMPP (sin necesidad de Node)
1. Copia **el contenido de `dist/`** dentro de `C:\xampp\htdocs\terral\` (la carpeta debe llamarse `terral`).
2. Arranca **Apache** y **MySQL** en el XAMPP Control Panel.
3. En http://localhost/phpmyadmin → **Importar** → `terral/sql/terral.sql`.
   (Si ya importaste una versión anterior, ejecuta `sql/migracion-habitacion.sql` en vez de reimportar.)
4. Abre http://localhost/terral/auth/instalar.php y crea el **primer administrador**.
5. Sitio: http://localhost/terral/ · Panel: http://localhost/terral/admin/

## Si quieres modificar el sitio (con Node 20.19+)
```bash
npm install
npm run dev       # http://localhost:5173 con recarga en vivo; usa la API de Apache en http://localhost/terral/api/
npm run build     # regenera dist/ (incluye el backend de public/); vuelve a copiarlo a htdocs/terral
npm run imagenes  # convierte img-originales/*.jpg a src/img/*.webp
```
Para que el panel muestre las fotos nuevas, copia también los `.webp` nuevos a `public/img/`.

## Cómo se conectan
- El sitio publicado llama a `api/reservas.php` y `api/suscriptores.php` con rutas relativas (mismo origen, sin CORS).
  En `npm run dev` llama a `http://localhost/terral/api/` (cambia `API` al inicio de `src/main.js` si tu carpeta se llama distinto).
- "Arma tu viaje" guarda la reserva como **pendiente** (con la habitación elegida si vienes de una); aparece en `admin/reservas.php`.
- "Cartas desde los cerros" guarda el correo en `admin/suscriptores.php`.
- El total lo calcula el servidor con los precios de la base de datos; el del sitio es una vista previa.
- Los precios y los ids de habitación (`cuartos` en `src/main.js`) deben coincidir con la base de datos (habitaciones 1 a 6 en el orden de `terral.sql`).

## Modo WhatsApp (sin servidor)
Al inicio de `src/main.js` está `CONFIG`:
- `modo: 'api'` (por defecto) guarda las consultas en la base de datos. Si el servidor no responde, el sitio ofrece enviar la misma consulta por WhatsApp.
- `modo: 'whatsapp'` abre WhatsApp con la consulta ya escrita, útil para mostrar el sitio sin PHP/MySQL.
- Cambia `whatsapp` por tu número real (con código de país) y vuelve a ejecutar `npm run build`.
  El número y el correo del pie de página están en `index.html`.

## Roles
- **admin**: todo el panel · **staff**: dashboard y reservas · **huesped**: solo cuenta (registro público).
  Para volver staff a alguien: phpMyAdmin → tabla `usuarios` → columna `rol`.

## Si tu XAMPP es distinto
Copia `config/config.example.php` como `config/config.local.php` y cambia usuario, contraseña de MySQL o `BASE_URL`.
