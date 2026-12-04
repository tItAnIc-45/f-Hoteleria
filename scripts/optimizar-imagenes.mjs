// Convierte img-originales/*.jpg|jpeg|png a src/img/*.webp y muestra cuánto se ahorra.
// Uso: npm run imagenes            (calidad 75, ancho máximo 1920 px)
//      npm run imagenes -- 70 1600 (calidad 70, ancho máximo 1600 px)
import { readdir, mkdir, stat } from 'node:fs/promises';
import { extname, basename, join } from 'node:path';
import sharp from 'sharp';

const ENTRADA = 'img-originales';
const SALIDA = 'src/img';
const calidad = Number(process.argv[2]) || 75;
const anchoMax = Number(process.argv[3]) || 1920;

const kb = (bytes) => `${(bytes / 1024).toFixed(1)} KB`;

await mkdir(SALIDA, { recursive: true });
const archivos = (await readdir(ENTRADA)).filter((f) => /\.(jpe?g|png)$/i.test(f));
if (!archivos.length) {
  console.error(`No hay imágenes en ${ENTRADA}/. Copia ahí los JPG originales y vuelve a ejecutar.`);
  process.exit(1);
}

let antes = 0;
let despues = 0;
for (const archivo of archivos) {
  const origen = join(ENTRADA, archivo);
  const destino = join(SALIDA, `${basename(archivo, extname(archivo))}.webp`);
  await sharp(origen).rotate().resize({ width: anchoMax, withoutEnlargement: true }).webp({ quality: calidad }).toFile(destino);
  const a = (await stat(origen)).size;
  const d = (await stat(destino)).size;
  antes += a;
  despues += d;
  console.log(`${archivo.padEnd(20)} ${kb(a).padStart(10)} → ${kb(d).padStart(10)}  (${Math.round((1 - d / a) * 100)}% menos)`);
}

const ahorro = Math.round((1 - despues / antes) * 100);
console.log(`\nTotal: ${kb(antes)} → ${kb(despues)}  (${ahorro}% menos)`);
if (ahorro < 50) console.warn('Aún no baja a la mitad: prueba una calidad menor, p. ej. npm run imagenes -- 65 1600');
