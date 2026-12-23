import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

// Le site compilé est servi par Laravel à l'adresse /admin/.
export default defineConfig({
  base: '/admin/',
  plugins: [react()],
  build: { outDir: '../public/admin', emptyOutDir: true },
  server: { proxy: { '/api': 'http://127.0.0.1:8000' } },
  test: { environment: 'jsdom' },
})
