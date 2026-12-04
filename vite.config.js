import { defineConfig } from 'vite';

export default defineConfig({
  // './' hace que el build funcione también si se sube a una subcarpeta
  base: './',
  build: {
    // las fotos pesan más que el límite por defecto (4 KB): que sigan siendo archivos aparte
    assetsInlineLimit: 0
  }
  // Todo lo que está en public/ (api, auth, admin, config, sql, img) se copia tal cual a dist/
});
