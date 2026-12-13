import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { Quasar } from 'quasar'
import 'quasar/dist/quasar.css'
import '../css/dashboard.css'
import Dashboard from './Pages/Dashboard.vue'

createInertiaApp({
    resolve: () => Dashboard,
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(Quasar, { config: { brand: { primary: '#006b52' } } })
            .mount(el)
    },
})
