import tailwindcss from '@tailwindcss/vite'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue(), tailwindcss()],
  server: {
    // TODO: Remove once development moves into WSL. Docker Desktop doesn't
    // forward Windows file-change events into bind mounts, so the dev
    // container polls instead (VITE_USE_POLLING is set in
    // deployment/dev/compose.demo.yml).
    watch: process.env.VITE_USE_POLLING ? { usePolling: true, interval: 300 } : undefined,
  },
})
