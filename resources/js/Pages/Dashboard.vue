<script setup>
import { computed } from 'vue'
import { usePage, router } from '@inertiajs/vue3'
import Navigation from './Navigation.vue'
import AdminSummary from './AdminSummary.vue'
import FieldAgenda from './FieldAgenda.vue'

defineOptions({ inheritAttrs: false })
const page = usePage()
const data = computed(() => page.props)
const csrf = document.querySelector('meta[name="csrf-token"]').content
function go(key) {
    router.get(data.value.dashboard, key === 'home' ? {} : { tab: key })
}
</script>

<template>
    <Navigation :data="data" inertia @go="go" />
    <div v-if="data.success || data.error" role="status" :class="['flash', { failure: data.error }]">
        {{ data.error || data.success }}
    </div>
    <div class="workspace">
        <AdminSummary v-if="data.admin" :data="data" />
        <FieldAgenda v-else :data="data" :csrf="csrf" @go="go" />
    </div>
</template>
