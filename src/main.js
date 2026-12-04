// Fuentes
import '@fontsource/fira-mono/400.css';
import '@fontsource/fira-mono/500.css';
import '@fontsource/lato/300.css';
import '@fontsource/lato/400.css';
import '@fontsource/lato/700.css';

// Librerías
import Swiper from 'swiper';
import { Navigation, Pagination, Keyboard } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/navigation';
import 'swiper/css/pagination';
import flatpickr from 'flatpickr';
import { Spanish } from 'flatpickr/dist/l10n/es.js';
import 'flatpickr/dist/flatpickr.min.css';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import iconoMarcador from 'leaflet/dist/images/marker-icon.png';
import iconoMarcador2x from 'leaflet/dist/images/marker-icon-2x.png';
import sombraMarcador from 'leaflet/dist/images/marker-shadow.png';

// Estilos propios (después de los de las librerías)
import './styles/tokens.css';
import './styles/estilos.css';

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({ iconUrl: iconoMarcador, iconRetinaUrl: iconoMarcador2x, shadowUrl: sombraMarcador });

const fotos = import.meta.glob('./img/*.webp', { eager: true, query: '?url', import: 'default' });
const imagen = (nombre) => fotos[`./img/${nombre}.webp`];

const $ = (id) => document.getElementById(id);
const todos = (s) => document.querySelectorAll(s);
const quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;

// Dónde está la API. En el sitio publicado vive junto a index.html (api/…).
// Con `npm run dev` se usa Apache de XAMPP; ajusta la carpeta si no se llama «terral».
const API = import.meta.env.DEV ? 'http://localhost/terral/api/' : 'api/';
const CONFIG = {
  // 'api' = guarda en la base de datos (PHP) · 'whatsapp' = abre WhatsApp con la consulta (sin servidor)
  modo: 'api',
  whatsapp: '51900000000', // con código de país, sin + ni espacios
  tiempoMax: 15000         // ms antes de dar el envío por fallido
};
const urlWhatsApp = (lineas) => `https://wa.me/${CONFIG.whatsapp}?text=${encodeURIComponent(lineas.join('\n'))}`;
async function enviar(endpoint, datos) {
  const ctl = new AbortController();
  const reloj = setTimeout(() => ctl.abort(), CONFIG.tiempoMax);
  try {
    const r = await fetch(API + endpoint, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(datos), signal: ctl.signal });
    return await r.json();
  } catch (e) {
    const tardo = e.name === 'AbortError';
    return { ok: false, red: true, error: tardo ? 'El servidor tardó demasiado. Inténtalo de nuevo.' : 'No pudimos conectar con el servidor. Revisa tu conexión (y que Apache y MySQL estén encendidos).' };
  } finally {
    clearTimeout(reloj);
  }
}
let temporizador;
function aviso(texto) {
  const t = $('toast');
  t.textContent = texto;
  t.classList.add('ver');
  clearTimeout(temporizador);
  temporizador = setTimeout(() => t.classList.remove('ver'), 4200);
}
const fmt = (isoFecha) => new Date(`${isoFecha}T00:00`).toLocaleDateString('es-PE', { day: 'numeric', month: 'short' });

/* ================= DATOS DE EJEMPLO (edita aquí) ================= */
const lugares = [
  {
    nombre: 'Refugio Cumbaza', lugar: 'Tarapoto, San Martín', precio: 140, max: 4, img: 'piscina',
    alt: 'Piscina larga con tumbonas junto al bosque',
    texto: 'Para flotar, leer a la sombra y olvidarte del reloj.',
    desc: 'Sombra de palmeras y una piscina larga al borde del bosque. Las mañanas empiezan con frutas de la zona y los días se pasan entre hamacas, caminatas cortas y atardeceres sin prisa.',
    puntos: ['Piscina larga', 'Bosque propio', 'Desayuno de mercado'],
    coords: [-6.4889, -76.3606], como: 'A 15 min del aeropuerto de Tarapoto.'
  },
  {
    nombre: 'Quinta Urubamba', lugar: 'Valle Sagrado, Cusco', precio: 210, max: 4, img: 'terrazas',
    alt: 'Casa con ventanales frente a laderas con terrazas',
    texto: 'Para despertar frente a las laderas y respirar hondo.',
    desc: 'Ventanales abiertos a las laderas y tardes de luz dorada. Desde aquí salen caminatas guiadas por terrazas agrícolas, y al volver te espera la mesa de mercado con productos del valle.',
    puntos: ['Vista a las terrazas', 'Caminatas guiadas', 'Jardín y huerta'],
    coords: [-13.305, -72.1167], como: 'A 1 h 30 min del aeropuerto de Cusco.'
  },
  {
    nombre: 'Casona Sillar', lugar: 'Centro histórico, Arequipa', precio: 125, max: 3, img: 'salon',
    alt: 'Salón de madera con chimenea central',
    texto: 'Para conversar junto al fuego cuando cae la tarde.',
    desc: 'Madera, sofás hondos y una chimenea en el centro del salón. Una casona de piedra volcánica a pasos de la plaza, con patio interior, spa y cenas largas junto al fuego.',
    puntos: ['Chimenea central', 'Patio interior', 'Spa'],
    coords: [-16.3989, -71.535], como: 'A 20 min del aeropuerto de Arequipa.'
  }
];

const horas = [
  ['07:00', 'terrazas', 'La neblina se levanta sobre las laderas.', 'none'],
  ['11:00', 'piscina', 'Un chapuzón y una tumbona a la sombra.', 'none'],
  ['17:00', 'techos', 'Las nubes bajan y los cerros cambian de color.', 'sepia(.25)'],
  ['20:00', 'salon', 'La chimenea reúne a todos en el salón.', 'brightness(.85)'],
  ['22:00', 'pasillo', 'Luces bajas. Hora de volver a la habitación.', 'none']
];

const cuartos = [
  { id: 1, lugar: 0, nombre: 'Cabaña Palmera', img: 'piscina', pos: 'center', m2: 32, cama: 'King', pers: 2, precio: 140, texto: 'Terraza privada con vista a la piscina larga.' },
  { id: 2, lugar: 0, nombre: 'Suite Bosque', img: 'techos', pos: 'center', m2: 48, cama: 'King + sofá cama', pers: 4, precio: 190, texto: 'Sala aparte y ventanales al bosque.' },
  { id: 3, lugar: 1, nombre: 'Habitación Ladera', img: 'terrazas', pos: 'top', m2: 30, cama: 'Queen', pers: 2, precio: 210, texto: 'Ventanales abiertos a las terrazas del valle.' },
  { id: 4, lugar: 1, nombre: 'Casa Quinta', img: 'techos', pos: 'bottom', m2: 70, cama: '2 King', pers: 4, precio: 320, texto: 'Casa completa con cocina y jardín propio.' },
  { id: 5, lugar: 2, nombre: 'Doble Sillar', img: 'pasillo', pos: 'center', m2: 26, cama: 'Queen', pers: 2, precio: 125, texto: 'Muros de piedra volcánica y luz cálida.' },
  { id: 6, lugar: 2, nombre: 'Suite Chimenea', img: 'salon', pos: 'center', m2: 44, cama: 'King', pers: 3, precio: 185, texto: 'Chimenea propia y balcón al patio.' }
];

// [icono, título, texto, etiqueta, color 1, color 2]
const servicios = [
  ['🥐', 'Desayuno de mercado', 'Frutas, panes y café de productores de la zona.', 'Incluido', '#ffb347', '#ff6b6b'],
  ['📶', 'Wi‑Fi de fibra', 'En habitaciones, salón y jardines.', 'Incluido', '#4facfe', '#00f2c3'],
  ['🏊', 'Piscina y terrazas', 'Abiertas de 7:00 a 21:00.', 'Incluido', '#43e97b', '#38f9d7'],
  ['🛎️', 'Recepción 24 h', 'Equipaje, llaves y ayuda a cualquier hora.', 'Incluido', '#a18cd1', '#fbc2eb'],
  ['🚐', 'Traslado desde el aeropuerto', 'Chofer con tu nombre al aterrizar.', 'Con costo', '#f6d365', '#fda085'],
  ['💆', 'Spa y masajes', 'Sesiones de 60 minutos con reserva previa.', 'Con costo', '#84fab0', '#8fd3f4'],
  ['🧺', 'Lavandería', 'Entrega en el día si la pides antes de las 10:00.', 'Con costo', '#fccb90', '#d57eeb'],
  ['🐾', 'Mascotas y niños', 'Habitaciones familiares y camas para mascotas.', 'Pídelo al reservar', '#ff9a9e', '#fad0c4']
];

const galeria = [
  ['pasillo', 'Huésped con maleta en un pasillo de luz cálida'],
  ['techos', 'Techos de tejas frente a cerros nublados'],
  ['recepcion', 'Entrega de la llave en recepción'],
  ['salon', 'Salón de madera con chimenea'],
  ['piscina', 'Piscina junto al bosque'],
  ['terrazas', 'Casa frente a laderas con terrazas']
];
/* ================================================================= */

function cambiarImagen(img, nombre, alt) {
  img.src = imagen(nombre);
  img.alt = alt;
  img.classList.remove('entra');
  void img.offsetWidth;
  img.classList.add('entra');
}

// ---- Tema (claro/oscuro): respeta el sistema y recuerda la elección ----
const raiz = document.documentElement;
function aplicarTema(noche, guardar) {
  raiz.classList.toggle('noche', noche);
  $('tema').setAttribute('aria-pressed', noche);
  $('tema').textContent = noche ? 'Modo día' : 'Modo noche';
  if (guardar) { try { localStorage.setItem('tema', noche ? 'noche' : 'dia'); } catch { /* sin almacenamiento */ } }
}
let guardado = null;
try { guardado = localStorage.getItem('tema'); } catch { /* sin almacenamiento */ }
aplicarTema(guardado ? guardado === 'noche' : matchMedia('(prefers-color-scheme: dark)').matches, false);
$('tema').addEventListener('click', () => aplicarTema(!raiz.classList.contains('noche'), true));

$('subir').addEventListener('click', () => scrollTo({ top: 0, behavior: quieto ? 'auto' : 'smooth' }));

// ---- Resalta en el menú la sección que estás viendo ----
if ('IntersectionObserver' in window) {
  const enlaces = new Map([...todos('.barra nav a[href^="#"]')].map((a) => [a.getAttribute('href').slice(1), a]));
  const espia = new IntersectionObserver((es) => es.forEach((e) => {
    if (e.isIntersecting && enlaces.has(e.target.id)) {
      enlaces.forEach((a) => a.removeAttribute('aria-current'));
      enlaces.get(e.target.id).setAttribute('aria-current', 'true');
    }
  }), { rootMargin: '-45% 0px -50% 0px' });
  enlaces.forEach((_, id) => { const el = document.getElementById(id); if (el) espia.observe(el); });
}

// ---- Barra y profundidad de la portada ----
function alDesplazar() {
  $('barra').classList.toggle('solida', scrollY > 60);
  const alto = document.documentElement.scrollHeight - innerHeight;
  $('progreso').style.transform = `scaleX(${alto > 0 ? scrollY / alto : 0})`;
  $('subir').hidden = scrollY < innerHeight;
  if (!quieto && scrollY < innerHeight) $('fondo').style.transform = `translateY(${scrollY * -0.12}px)`;
}
addEventListener('scroll', alDesplazar, { passive: true });
alDesplazar();

// ---- Estancias (generadas desde `lugares`) ----
$('estancias-lista').innerHTML = lugares.map((l, i) => `
  <article class="ficha">
    <div class="ficha-img"><img src="${imagen(l.img)}" alt="${l.alt}" loading="lazy" decoding="async"></div>
    <div class="ficha-txt">
      <p class="etiqueta">${l.lugar}</p>
      <h3>${l.nombre}</h3>
      <p>${l.desc}</p>
      <ul class="datos">${l.puntos.map((p) => `<li>${p}</li>`).join('')}</ul>
      <p class="precio">Desde US$ ${l.precio} / noche</p>
      <button type="button" class="boton" data-elegir="${i}">Reservar ↗</button>
    </div>
  </article>`).join('');

// ---- Servicios ----
$('servicios-lista').innerHTML = servicios.map(([ico, t, txt, tag, c1, c2]) => `
  <div class="serv" style="--c1:${c1};--c2:${c2}">
    <div class="icono" aria-hidden="true">${ico}</div>
    <h3>${t}</h3><p>${txt}</p><span class="etiqueta">${tag}</span>
  </div>`).join('');

// ---- Buscador por ánimo ----
let ritmo = 0;
function mostrarRitmo(i) {
  ritmo = i;
  const l = lugares[i];
  cambiarImagen($('ritmo-img'), l.img, l.alt);
  $('ritmo-nombre').textContent = l.nombre;
  $('ritmo-lugar').textContent = l.lugar;
  $('ritmo-texto').textContent = l.texto + ' ' + l.desc;
  $('ritmo-datos').innerHTML = l.puntos.map((p) => `<li>${p}</li>`).join('');
  $('ritmo-precio').textContent = `Desde US$ ${l.precio} / noche`;
  todos('[data-ritmo]').forEach((b) => b.setAttribute('aria-pressed', Number(b.dataset.ritmo) === i));
}
todos('[data-ritmo]').forEach((b) => b.addEventListener('click', () => mostrarRitmo(Number(b.dataset.ritmo))));
$('ritmo-reservar').addEventListener('click', () => elegir(ritmo));

// ---- Planificador ----
const iso = (d) => d.toLocaleDateString('sv');
const sumarDias = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x; };
const hoy = new Date();
const desde = sumarDias(hoy, 14);
const hasta = sumarDias(hoy, 17);

$('lugar').innerHTML = lugares.map((l, i) => `<option value="${i}">${l.nombre}</option>`).join('');
$('llegada').value = iso(desde);
$('salida').value = iso(hasta);
$('llegada').min = iso(hoy);
$('salida').min = iso(hoy);

let precioActual = null; // precio de la habitación elegida (si viene de una)
let salaActual = '';
let salaId = null;
let capacidad = null; // null = la capacidad de la estancia (lugares[i].max)
const noches = () => Math.round((Date.parse($('salida').value) - Date.parse($('llegada').value)) / 86400000);
const campos = ['llegada', 'salida', 'huespedes', 'experiencias', 'nombre', 'correo', 'telefono'];
function errores(mapa = {}) {
  campos.forEach((c) => {
    const span = document.querySelector(`[data-error="${c}"]`);
    if (span) span.textContent = mapa[c] || '';
    const input = $(c);
    if (input) input.setAttribute('aria-invalid', mapa[c] ? 'true' : 'false');
  });
}

function boleto() {
  const l = lugares[$('lugar').value];
  const base = precioActual ?? l.precio;
  const n = noches();
  // La habitación elegida limita cuántos huéspedes caben
  const cap = capacidad ?? l.max;
  Array.from($('huespedes').options).forEach((o) => { o.disabled = Number(o.value) > cap; });
  if (Number($('huespedes').value) > cap) $('huespedes').value = cap;
  const personas = Number($('huespedes').value);
  const filas = [];
  let total = 0;
  if (n > 0) {
    total = n * base;
    filas.push([`${n} ${n === 1 ? 'noche' : 'noches'} × US$ ${base}`, total]);
    todos('.extra input:checked').forEach((x) => {
      const costo = Number(x.value) * personas;
      total += costo;
      filas.push([`${x.dataset.nombre} × ${personas}`, costo]);
    });
  }
  $('b-lugar').textContent = salaActual ? `${l.nombre} · ${salaActual}` : l.nombre;
  $('b-fechas').textContent = n > 0 ? `${fmt($('llegada').value)} → ${fmt($('salida').value)} · ${personas} ${personas === 1 ? 'huésped' : 'huéspedes'}` : '';
  $('b-detalle').replaceChildren(...filas.map(([a, b]) => {
    const li = document.createElement('li');
    const s1 = document.createElement('span'); s1.textContent = a;
    const s2 = document.createElement('span'); s2.textContent = `US$ ${b}`;
    li.append(s1, s2);
    return li;
  }));
  $('b-total').textContent = n > 0 ? `US$ ${total}` : 'Revisa las fechas';
  $('aviso').textContent = '';
}

function elegir(i, precio = null, sala = '', id = null, cap = null) {
  $('lugar').value = i;
  precioActual = precio;
  salaActual = sala;
  salaId = id;
  capacidad = cap;
  boleto();
  $('viaje').scrollIntoView();
}
document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-elegir]');
  if (b) elegir(Number(b.dataset.elegir), b.dataset.precio ? Number(b.dataset.precio) : null, b.dataset.sala || '', b.dataset.id ? Number(b.dataset.id) : null, b.dataset.cap ? Number(b.dataset.cap) : null);
});

// Fechas coherentes: la llegada no es pasada y la salida siempre es posterior
function ajustarFechas(origen) {
  const h = iso(new Date());
  $('llegada').min = h;
  if ($('llegada').value < h) $('llegada').value = h;
  if (!$('salida').value || $('salida').value <= $('llegada').value) $('salida').value = iso(sumarDias(fecha($('llegada').value), origen === 'salida' ? 1 : 3));
  $('salida').min = iso(sumarDias(fecha($('llegada').value), 1));
  if (window.__fp) window.__fp.setDate([fecha($('llegada').value), fecha($('salida').value)], false);
}
$('llegada').addEventListener('change', () => ajustarFechas('llegada'));
$('salida').addEventListener('change', () => ajustarFechas('salida'));

$('form').addEventListener('input', (e) => {
  if (e.target.id === 'lugar') { precioActual = null; salaActual = ''; salaId = null; capacidad = null; }
  if (e.target.getAttribute?.('aria-invalid') === 'true') {
    e.target.setAttribute('aria-invalid', 'false');
    const sp = document.querySelector(`[data-error="${e.target.id}"]`);
    if (sp) sp.textContent = '';
  }
  boleto();
});

function validar() {
  const mapa = {};
  if (noches() < 1) mapa.salida = 'La salida debe ser posterior a la llegada.';
  else if (noches() > 30) mapa.salida = 'La estancia máxima es de 30 noches.';
  if ($('nombre').value.trim().length < 2) mapa.nombre = 'Escribe tu nombre.';
  if (!/^\S+@\S+\.\S+$/.test($('correo').value.trim())) mapa.correo = 'Escribe un correo válido.';
  const t = $('telefono').value.trim();
  if (t && !/^[0-9 +().-]{6,25}$/.test(t)) mapa.telefono = 'Usa solo dígitos, espacios, + ( ) . -';
  return mapa;
}

let enviandoReserva = false;
$('form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const mapa = validar();
  errores(mapa);
  if (Object.keys(mapa).length) {
    $('aviso').textContent = 'Revisa los campos marcados.';
    document.querySelector('[aria-invalid="true"]')?.focus();
    return;
  }
  if (enviandoReserva) return;
  const lineasWa = [
    'Hola Terral, quiero consultar disponibilidad:',
    `• Alojamiento: ${salaActual ? `${lugares[$('lugar').value].nombre} · ${salaActual}` : lugares[$('lugar').value].nombre}`,
    `• Llegada: ${$('llegada').value}`,
    `• Salida: ${$('salida').value} (${noches()} noches)`,
    `• Huéspedes: ${$('huespedes').value}`,
    `• Experiencias: ${[...todos('.extra input:checked')].map((x) => x.dataset.nombre).join(', ') || 'ninguna'}`,
    `• Total estimado: ${$('b-total').textContent}`,
    `• Nombre: ${$('nombre').value.trim()}`, `• Correo: ${$('correo').value.trim()}`,
    $('telefono').value.trim() ? `• Teléfono: ${$('telefono').value.trim()}` : null
  ].filter(Boolean);
  if (CONFIG.modo === 'whatsapp') {
    window.open(urlWhatsApp(lineasWa), '_blank', 'noopener');
    $('aviso').textContent = 'Se abrió WhatsApp con tu consulta. Envía el mensaje para completarla.';
    return;
  }
  enviandoReserva = true;
  const btn = $('enviar');
  btn.disabled = true; btn.textContent = 'Enviando…'; $('aviso').textContent = '';
  const j = await enviar('reservas.php', {
    estancia_id: Number($('lugar').value) + 1,
    habitacion_id: salaId,
    llegada: $('llegada').value, salida: $('salida').value,
    huespedes: Number($('huespedes').value),
    nombre: $('nombre').value.trim(), correo: $('correo').value.trim(), telefono: $('telefono').value.trim(),
    experiencias: [...todos('.extra input:checked')].map((x) => x.dataset.nombre),
    web: $('web').value
  });
  enviandoReserva = false;
  btn.disabled = false; btn.textContent = 'Consultar fechas';
  if (j.ok) { mostrarExito(j.datos); return; }
  errores(j.errores || {});
  $('aviso').textContent = j.errores?.estancia_id || j.errores?.habitacion_id || j.error || 'No se pudo enviar. Inténtalo de nuevo.';
  if (j.red) {
    // Sin conexión con el servidor: ofrece enviar la misma consulta por WhatsApp
    const a = document.createElement('a');
    a.href = urlWhatsApp(lineasWa); a.target = '_blank'; a.rel = 'noopener'; a.textContent = 'Envíala por WhatsApp';
    $('aviso').append(' ', a);
  }
});

function mostrarExito(d) {
  $('x-titulo').textContent = `Reserva n.º ${d.id} recibida`;
  $('x-texto').textContent = d.mensaje;
  const filas = [
    ['Alojamiento', d.habitacion ? `${d.estancia} · ${d.habitacion}` : d.estancia],
    ['Fechas', `${fmt(d.llegada)} → ${fmt(d.salida)} (${d.noches} ${d.noches === 1 ? 'noche' : 'noches'})`],
    ['Huéspedes', d.huespedes], ['Experiencias', d.experiencias.length ? d.experiencias.join(', ') : 'Ninguna'],
    ['Total estimado', `US$ ${Number(d.total).toFixed(2)}`], ['Estado', d.estado]
  ];
  $('x-datos').replaceChildren(...filas.flatMap(([k, v]) => {
    const dt = document.createElement('dt'); dt.className = 'etiqueta'; dt.textContent = k;
    const dd = document.createElement('dd'); dd.textContent = v;
    return [dt, dd];
  }));
  $('form').hidden = true; document.querySelector('.boleto').hidden = true;
  $('exito').hidden = false; $('exito').focus();
  $('viaje').scrollIntoView();
  aviso('¡Consulta enviada!');
}
$('x-nueva').addEventListener('click', () => {
  $('exito').hidden = true; $('form').hidden = false; document.querySelector('.boleto').hidden = false;
  $('form').reset(); precioActual = null; salaActual = ''; salaId = null; capacidad = null;
  ajustarFechas('llegada'); boleto();
  $('nombre').focus();
});

// ---- Un día en Terral ----
$('marcas').innerHTML = horas.map(([h], i) => `<button type="button" data-h="${i}" aria-label="Ir a las ${h}">${h}</button>`).join('');
function mostrarHora() {
  const i = Number($('reloj').value);
  const [hora, img, texto, filtro] = horas[i];
  cambiarImagen($('dia-img'), img, texto);
  $('dia-img').style.filter = filtro;
  $('dia-hora').textContent = hora;
  $('dia-texto').textContent = texto;
  $('reloj').setAttribute('aria-valuetext', hora);
  $('reloj').style.setProperty('--pn', i / (horas.length - 1));
  todos('#marcas button').forEach((b, k) => b.setAttribute('aria-current', k === i));
}
$('reloj').addEventListener('input', mostrarHora);
$('marcas').addEventListener('click', (e) => {
  const b = e.target.closest('[data-h]');
  if (b) { $('reloj').value = b.dataset.h; mostrarHora(); }
});

// ---- Habitaciones ----
let swCuartos;
function pintarCuartos(f) {
  const lista = cuartos.filter((c) => f < 0 || c.lugar === f);
  $('cuartos-lista').innerHTML = lista.map((c) => `
    <article class="swiper-slide cuarto">
      <img src="${imagen(c.img)}" alt="${c.nombre}" style="object-position:${c.pos}" loading="lazy" decoding="async">
      <div>
        <p class="etiqueta">${lugares[c.lugar].nombre}</p>
        <h3>${c.nombre}</h3>
        <p>${c.texto}</p>
        <ul class="datos"><li>${c.m2} m²</li><li>${c.cama}</li><li>${c.pers} pers.</li></ul>
        <p class="precio">Desde US$ ${c.precio} / noche</p>
        <button type="button" class="boton" data-elegir="${c.lugar}" data-precio="${c.precio}" data-sala="${c.nombre}" data-id="${c.id}" data-cap="${c.pers}">Reservar ↗</button>
      </div>
    </article>`).join('');
  if (swCuartos) { swCuartos.update(); swCuartos.slideTo(0); }
}
swCuartos = new Swiper('#cuartos', { modules: [Navigation], slidesPerView: 'auto', spaceBetween: 16, navigation: { prevEl: '#c-prev', nextEl: '#c-next' } });
todos('[data-f]').forEach((b) => b.addEventListener('click', () => {
  todos('[data-f]').forEach((x) => x.setAttribute('aria-pressed', x === b));
  pintarCuartos(Number(b.dataset.f));
}));

// ---- Opiniones: 1 tarjeta en móvil, 2 en tableta, 3 en escritorio (ninguna queda cortada) ----
new Swiper('#opiniones', {
  modules: [Pagination],
  slidesPerView: 1, spaceBetween: 20,
  breakpoints: { 700: { slidesPerView: 2 }, 1040: { slidesPerView: 3 } },
  pagination: { el: '#opiniones .swiper-pagination', clickable: true }
});

// ---- Galería con carrusel ampliado ----
$('galeria').innerHTML = galeria.map(([n, alt], i) =>
  `<button type="button" data-foto="${i}" aria-label="Ampliar: ${alt}"><img src="${imagen(n)}" alt="${alt}" loading="lazy" decoding="async"></button>`).join('');
$('visor-lista').innerHTML = galeria.map(([n, alt]) =>
  `<div class="swiper-slide"><img src="${imagen(n)}" alt="${alt}" decoding="async"></div>`).join('');

let swVisor;
$('galeria').addEventListener('click', (e) => {
  const b = e.target.closest('[data-foto]');
  if (!b) return;
  $('visor').showModal();
  swVisor = new Swiper('#visor-swiper', {
    modules: [Navigation, Pagination, Keyboard],
    initialSlide: Number(b.dataset.foto), loop: false, keyboard: { enabled: true },
    navigation: { prevEl: '#v-prev', nextEl: '#v-next' },
    pagination: { el: '#visor .swiper-pagination', type: 'fraction' }
  });
});
$('visor').addEventListener('close', () => { if (swVisor) { swVisor.destroy(true, true); swVisor = null; } });
$('visor').addEventListener('click', (e) => { if (e.target === $('visor')) $('visor').close(); });

// ---- Fechas del hero (Flatpickr, un solo mes) sincronizadas con el planificador ----
const fecha = (v) => new Date(`${v}T00:00`);
const fp = window.__fp = flatpickr('#rango', {
  mode: 'range', locale: Spanish, minDate: 'today', dateFormat: 'd M', showMonths: 1,
  defaultDate: [desde, hasta],
  onChange: (f) => {
    if (f.length === 2) { $('llegada').value = iso(f[0]); $('salida').value = iso(f[1]); ajustarFechas('salida'); boleto(); }
  }
});
['llegada', 'salida'].forEach((id) => $(id).addEventListener('change', () => {
  if (noches() > 0) fp.setDate([fecha($('llegada').value), fecha($('salida').value)], false);
}));
$('rapida').addEventListener('submit', (e) => {
  e.preventDefault();
  $('huespedes').value = $('r-huespedes').value;
  boleto();
  $('viaje').scrollIntoView();
});

// ---- Mapa (OpenStreetMap, sin clave de API) ----
// El zoom va abajo a la derecha para no tapar el buscador
const mapaLeaflet = L.map('mapa', { scrollWheelZoom: false, zoomControl: false }).setView([-11, -75], 5);
L.control.zoom({ position: 'bottomright' }).addTo(mapaLeaflet);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(mapaLeaflet);

function elegirSede(i, mover) {
  todos('.sede').forEach((b, k) => b.setAttribute('aria-pressed', k === i));
  if (mover) mapaLeaflet.flyTo(lugares[i].coords, 12);
}
$('sedes').innerHTML = lugares.map((l, i) =>
  `<button type="button" class="sede" data-sede="${i}" aria-pressed="${i === 0}"><span class="etiqueta">${l.lugar}</span><h3>${l.nombre}</h3><p>${l.como}</p></button>`).join('');
todos('.sede').forEach((b) => b.addEventListener('click', () => elegirSede(Number(b.dataset.sede), true)));
lugares.forEach((l, i) => L.marker(l.coords).addTo(mapaLeaflet).bindPopup(l.nombre).on('click', () => elegirSede(i, false)));

// Buscador de direcciones (Nominatim de OpenStreetMap; busca al enviar, no mientras escribes)
let marcaBusqueda = null;
function irA(r) {
  const punto = [Number(r.lat), Number(r.lon)];
  if (marcaBusqueda) mapaLeaflet.removeLayer(marcaBusqueda);
  const texto = document.createElement('span');
  texto.textContent = r.display_name;
  marcaBusqueda = L.marker(punto).addTo(mapaLeaflet).bindPopup(texto).openPopup();
  mapaLeaflet.flyTo(punto, 14);
  $('resultados').hidden = true;
}
$('buscador').addEventListener('submit', async (e) => {
  e.preventDefault();
  const q = $('q').value.trim();
  if (!q) return;
  $('mapa-aviso').textContent = 'Buscando…';
  $('resultados').hidden = true;
  try {
    const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&accept-language=es&countrycodes=pe&q=${encodeURIComponent(q)}`;
    const datos = await (await fetch(url)).json();
    if (!datos.length) { $('mapa-aviso').textContent = 'Sin resultados. Prueba con otra dirección o ciudad.'; return; }
    $('mapa-aviso').textContent = '';
    if (datos.length === 1) { irA(datos[0]); return; }
    $('resultados').replaceChildren(...datos.map((r) => {
      const li = document.createElement('li');
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = r.display_name;
      b.addEventListener('click', () => irA(r));
      li.append(b);
      return li;
    }));
    $('resultados').hidden = false;
  } catch {
    $('mapa-aviso').textContent = 'No se pudo buscar. Revisa tu conexión.';
  }
});
$('q').addEventListener('keydown', (e) => { if (e.key === 'Escape') { $('resultados').hidden = true; } });

// ---- Menú móvil y boletín ----
$('menu').addEventListener('click', () => {
  const abierto = $('barra').classList.toggle('abierto');
  $('menu').setAttribute('aria-expanded', abierto);
});
todos('.barra nav a').forEach((a) => a.addEventListener('click', () => { $('barra').classList.remove('abierto'); $('menu').setAttribute('aria-expanded', false); }));
addEventListener('keydown', (e) => { if (e.key === 'Escape' && $('barra').classList.contains('abierto')) { $('menu').click(); $('menu').focus(); } });
$('boletin').addEventListener('submit', async (e) => {
  e.preventDefault();
  const correo = $('b-correo').value.trim();
  if (!/^\S+@\S+\.\S+$/.test(correo)) {
    $('b-aviso').textContent = 'Escribe un correo válido.';
    $('b-correo').setAttribute('aria-invalid', 'true'); $('b-correo').focus();
    return;
  }
  $('b-correo').setAttribute('aria-invalid', 'false');
  if (CONFIG.modo === 'whatsapp') {
    window.open(urlWhatsApp([`Hola Terral, quiero recibir «Cartas desde los cerros» en: ${correo}`]), '_blank', 'noopener');
    $('b-aviso').textContent = 'Se abrió WhatsApp. Envía el mensaje para completar tu suscripción.';
    return;
  }
  if ($('b-enviar').disabled) return;
  $('b-enviar').disabled = true; $('b-enviar').textContent = 'Enviando…';
  const j = await enviar('suscriptores.php', { correo, web: $('b-web').value });
  $('b-enviar').disabled = false; $('b-enviar').textContent = 'Suscribirme';
  $('b-aviso').textContent = j.ok ? j.datos.mensaje : (j.errores?.correo || j.error);
  if (j.ok) { $('b-correo').value = ''; aviso('Suscripción confirmada'); }
});

// ---- Inicio ----
pintarCuartos(-1);
mostrarRitmo(0);
mostrarHora();
ajustarFechas('llegada');
boleto();

// Aparición suave al bajar (al final, cuando todo el contenido ya existe)
if (!quieto && 'IntersectionObserver' in window) {
  const ojo = new IntersectionObserver((entradas) => entradas.forEach((e) => {
    if (e.isIntersecting) { e.target.classList.replace('oculto', 'visible'); ojo.unobserve(e.target); }
  }));
  todos('.bloque h2, .ritmo, .pila, .viaje, .galeria, .servicios, .mapa-caja').forEach((el) => { el.classList.add('oculto'); ojo.observe(el); });
}