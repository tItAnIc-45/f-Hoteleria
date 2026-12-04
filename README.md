# Terral

> Este proyecto incluye también el backend (PHP/MySQL). Mira **INSTALACION.md** para publicarlo en XAMPP.

Plantilla web de hotelería con Vite. Swiper, Flatpickr, Leaflet y las fuentes se instalan con npm (sin CDN).

## Requisitos
Node 20.19 o superior.

## Primera vez
```bash
npm install
# copia tus 6 JPG originales a la carpeta img-originales/
npm run imagenes
```
`npm run imagenes` convierte las fotos a WebP en `src/img/` y muestra cuánto se ahorró. Si no llega al 50 %, baja la calidad: `npm run imagenes -- 65 1600`.

## Comandos
| Comando | Qué hace |
|---|---|
| `npm run dev` | Servidor de desarrollo con recarga en vivo |
| `npm run build` | Genera el sitio optimizado en `dist/` |
| `npm run preview` | Sirve `dist/` para probar el build |
| `npm run imagenes` | Convierte `img-originales/` a WebP |

## Estructura
```
index.html            Página (solo marcado)
src/main.js           Lógica e imports de librerías
src/styles/           tokens.css (diseño) y estilos.css
public/               Backend (api, auth, admin, config, sql) e img/ del panel; se copia a dist/
src/img/              Fotos WebP
img-originales/       JPG de origen (no se publican)
scripts/              Conversión de imágenes
```

## Notas
- La portada carga la foto de inmediato; el resto usa `loading="lazy"`.
- El mapa pide los mosaicos a CARTO por internet (son datos, no una librería).
