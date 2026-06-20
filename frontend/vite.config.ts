import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import path from 'path'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
  server: {
    host: '0.0.0.0',
    port: 5173,
    hmr: { host: 'localhost' },
    proxy: {
      '/api': {
        target: process.env.VITE_API_URL ?? 'http://php:9000',
        changeOrigin: true,
      },
    },
  },
  build: {
    outDir: 'dist',
    sourcemap: false,
    rollupOptions: {
      output: {
        manualChunks: {
          vendor:  ['vue', 'vue-router', 'pinia'],
          charts:  ['chart.js', 'vue-chartjs'],
          ui:      ['@headlessui/vue', '@heroicons/vue'],
          utils:   ['axios', 'date-fns', 'zod'],
        },
      },
    },
  },
})
