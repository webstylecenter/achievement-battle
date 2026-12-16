import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
export default defineConfig({
    plugins: [vue({ template: { transformAssetUrls: false } })],
    base: '/build/',
    publicDir: false,
    build: { outDir: 'public/build', emptyOutDir: true },
})
