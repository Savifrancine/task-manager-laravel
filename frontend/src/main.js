// Point d'entrée de l'interface : on crée l'application Vue,
// on lui branche le routeur (la navigation entre les pages), puis on l'affiche.
import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import './style.css'

createApp(App).use(router).mount('#app')
