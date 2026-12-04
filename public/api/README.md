# API de Terral

Base: `http://localhost/terral/api/` (ajusta si tu carpeta tiene otro nombre).
Todas las respuestas son JSON en UTF‑8.

```json
// éxito
{ "ok": true, "datos": { ... } }
// error
{ "ok": false, "error": "Mensaje general", "errores": { "campo": "Mensaje del campo" } }
```

Se acepta el cuerpo como **JSON** (`Content-Type: application/json`, recomendado) o como formulario normal.
Códigos: `201` creado · `200` correcto · `405` método no permitido · `422` datos no válidos · `500` error del servidor.

CORS: están permitidos `localhost` y `127.0.0.1` (puertos 80, 5173 y 4173), así que funciona con `npm run dev` y `npm run preview`.

---

## POST `api/reservas.php`

Crea una reserva en estado `pendiente`. El **total lo calcula el servidor** con los precios de la base de datos.

| Campo | Tipo | Obligatorio | Notas |
|---|---|---|---|
| `estancia_id` | número | sí | `1` Cumbaza, `2` Urubamba, `3` Sillar. Es el valor del `<select id="lugar">` **+ 1** |
| `llegada` | texto | sí | `AAAA-MM-DD`, hoy o futura |
| `salida` | texto | sí | `AAAA-MM-DD`, posterior a la llegada, máx. 30 noches |
| `habitacion_id` | número | no | `1` a `6` (ver `cuartos` en `src/main.js`). Si se envía, el precio y la capacidad son los de la habitación |
| `huespedes` | número | sí | de 1 hasta la capacidad de la estancia (4 por defecto) |
| `nombre` | texto | sí | 2 a 100 caracteres |
| `correo` | texto | sí | correo válido |
| `telefono` | texto | no | 6 a 25 caracteres: dígitos, espacios, `+ ( ) . -` |
| `experiencias` | lista | no | nombres (`"Mesa de mercado"`) o ids (`1`, `2`, `3`) |

> El formulario "Arma tu viaje" del sitio ya envía todos estos campos (más el campo antispam `web`).

Ejemplo:

```js
const r = await fetch('http://localhost/terral/api/reservas.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    estancia_id: Number($('lugar').value) + 1,
    llegada: '2026-12-10',
    salida: '2026-12-13',
    huespedes: 2,
    nombre: 'Lucía Ramos',
    correo: 'lucia@correo.com',
    telefono: '+51 999 888 777',
    experiencias: ['Mesa de mercado', 'Caminata con guía']
  })
});
const j = await r.json();
if (j.ok) { /* éxito: j.datos.mensaje */ } else { /* error: j.error y j.errores */ }
```

Respuesta `201`:

```json
{ "ok": true, "datos": {
  "id": 7, "estado": "pendiente", "estancia": "Refugio Cumbaza",
  "llegada": "2026-12-10", "salida": "2026-12-13", "noches": 3, "huespedes": 2,
  "experiencias": ["Mesa de mercado", "Caminata con guía"], "total": 590,
  "mensaje": "Recibimos tu consulta. Confirmaremos la disponibilidad antes de cualquier pago."
} }
```

Respuesta `422` (ejemplo):

```json
{ "ok": false, "error": "Revisa los datos de tu reserva.",
  "errores": { "salida": "La salida debe ser posterior a la llegada.", "correo": "Escribe un correo válido." } }
```

---

## POST `api/suscriptores.php`

| Campo | Tipo | Obligatorio |
|---|---|---|
| `correo` | texto | sí |

```js
const r = await fetch('http://localhost/terral/api/suscriptores.php', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ correo: 'lucia@correo.com' })
});
```

Respuesta `201` (nuevo): `{ "ok": true, "datos": { "correo": "...", "nuevo": true, "mensaje": "..." } }`
Respuesta `200` (ya existía): igual, con `"nuevo": false`. No es un error.
Respuesta `422`: `{ "ok": false, "error": "Escribe un correo válido.", "errores": { "correo": "..." } }`

---

## Antispam (opcional)

Si quieres, agrega un campo oculto `web` en los formularios. Si llega con contenido, la API finge éxito y no guarda nada.
