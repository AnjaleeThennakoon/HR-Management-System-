import axios from 'axios'
import { createApp, defineAsyncComponent } from 'vue'
import PrimeVue from 'primevue/config'
import { definePreset } from '@primeuix/themes'
import Aura from '@primeuix/themes/aura'
import App from './App.vue'
import './echo';

axios.defaults.withCredentials = true
axios.defaults.withXSRFToken = true
axios.defaults.headers.common['Accept'] = 'application/json'

const BluePreset = definePreset(Aura, {
    semantic: {
        primary: {
            50: '{blue.50}',
            100: '{blue.100}',
            200: '{blue.200}',
            300: '{blue.300}',
            400: '{blue.400}',
            500: '{blue.500}',
            600: '{blue.600}',
            700: '{blue.700}',
            800: '{blue.800}',
            900: '{blue.900}',
            950: '{blue.950}',
        },
    },
})

const appElement = document.getElementById('app')
const page = appElement.dataset.page
const adminOnly = appElement.dataset.adminOnly === 'true'
const user = (() => {
    try {
        return JSON.parse(localStorage.getItem('user') || 'null')
    } catch {
        return null
    }
})()
let pageComponent = null
let isAuthorized = true

if (page !== 'pages/Auth/LoginView' && !user) {
    isAuthorized = false
    window.location.replace('/login')
} else if (adminOnly && user?.role !== 'admin'
    && !(Array.isArray(user?.roles) && user.roles.some((role) => (role.name || role) === 'admin'))) {
    isAuthorized = false
    window.location.replace('/dashboard')
} else {
    const pageModules = import.meta.glob([
        './pages/**/*.vue',
        './views/**/*.vue',
    ])
    const pageLoader = pageModules[`./${page}.vue`]

    if (!pageLoader) {
        throw new Error(`No Vue page is registered for "${page}".`)
    }

    pageComponent = defineAsyncComponent(pageLoader)
}

const app = createApp(App, {
    pageComponent,
    requiresLayout: page !== 'pages/Auth/LoginView',
})
app.use(PrimeVue, {
    theme: {
        preset: BluePreset,
        options: {
            darkModeSelector: false,
        },
    },
})

if (isAuthorized) {
    app.mount('#app')
}
