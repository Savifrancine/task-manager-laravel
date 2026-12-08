import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

/*
| Vite = l'outil qui lance l'interface en développement (npm run dev)
| et qui prépare la version finale (npm run build).
|
| Le "proxy" : l'interface tourne sur http://localhost:5173 et l'API sur
| un autre port (8000 avec XAMPP, 8080 avec Docker). Pour le navigateur,
| ce sont deux sites différents, et il bloquerait les requêtes (CORS).
| Avec le proxy, l'interface appelle simplement "/api/..." et Vite fait
| suivre la requête vers l'API. Pour le navigateur, tout vient du même site.
|
| Pour viser l'API de Docker : créer un fichier frontend/.env.local contenant
|   API_URL=http://127.0.0.1:8080
*/
export default defineConfig(({ mode }) => {
  const env = loadEnv(mode, process.cwd(), '')

  return {
    plugins: [vue(), tailwindcss()],
    server: {
      port: 5173,
      proxy: {
        '/api': {
          target: env.API_URL || 'http://127.0.0.1:8000',
          changeOrigin: true,
        },
      },
    },
  }
})
