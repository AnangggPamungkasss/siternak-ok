import { createApp } from 'vue'
import { Quasar } from 'quasar'
import Alpine from 'alpinejs'
import flatpickr from 'flatpickr'
import { Indonesian } from 'flatpickr/dist/l10n/id.js'
import 'flatpickr/dist/flatpickr.min.css'
import '@fortawesome/fontawesome-free/css/all.min.css'
import '../css/modules.css'
import Navigation from './Pages/Navigation.vue'
import FilterBar from './Pages/FilterBar.vue'
import ServiceSteps from './Pages/ServiceSteps.vue'
import RegionSearch from './Pages/RegionSearch.vue'
import UserRolePicker from './Pages/UserRolePicker.vue'

window.Alpine = Alpine
window.flatpickr = flatpickr
flatpickr.l10ns.id = Indonesian
Alpine.start()

const root = document.getElementById('st-navigation')
const options = { config: { brand: { primary: '#006b52' } } }
createApp(Navigation, { data: JSON.parse(root.dataset.navigation) })
    .use(Quasar, options)
    .mount(root)

document.querySelectorAll('form[data-workspace-filters]').forEach((form, index) => {
    form.id ||= 'st-filter-' + index
    const host = document.createElement('div')
    form.before(host)
    createApp(FilterBar, { form }).use(Quasar, options).mount(host)
})

const steps = document.querySelector('[data-ib-steps]')
if (steps) {
    createApp(ServiceSteps, { form: steps.closest('form'), expanded: steps.dataset.expanded === '1' })
        .use(Quasar, options)
        .mount(steps)
}
const directory = document.querySelector('[data-region-search]')
if (directory) createApp(RegionSearch).mount(directory)

document.querySelectorAll('[data-user-role-picker]').forEach((element) => {
    createApp(UserRolePicker, {
        pickerId: element.dataset.pickerId,
        inputName: element.dataset.inputName,
        initialRoles: JSON.parse(element.dataset.initialRoles),
        options: JSON.parse(element.dataset.roleOptions),
    }).mount(element)
})

const meetings = document.getElementById('meetings')
if (meetings) {
    import('./Pages/Meetings.vue').then(({ default: Meetings }) => {
        createApp(Meetings, JSON.parse(meetings.dataset.props)).mount(meetings)
    })
}

const stock = document.getElementById('straw-workspace')
if (stock) {
    import('./Pages/StrawWorkspace.vue').then(({ default: StrawWorkspace }) => {
        createApp(StrawWorkspace, { data: JSON.parse(stock.dataset.props) }).mount(stock)
    })
}
