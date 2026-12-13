<script setup>
import { computed, ref, watchEffect } from 'vue'
import { QBtn } from 'quasar'
import Glyph from './Glyph.vue'

const props = defineProps({ form: HTMLFormElement })
const input = props.form.querySelector(':scope > input[name=search]')
const params = new URLSearchParams(location.search)
const active = Array.from(props.form.elements).filter(
    (el) => el.name && params.get(el.name) && el.type !== 'hidden' && el.name !== 'search',
)
const open = ref(!input && active.length > 0)
const label = computed(() =>
    open.value
        ? 'Tutup filter'
        : (input ? 'Filter' : 'Filter periode dan wilayah') +
          (active.length ? ' (' + active.length + ')' : ''),
)
const query = ref(input?.value || '')
if (input) input.type = 'hidden'
watchEffect(() => {
    props.form.classList.toggle('st-collapsed', !open.value)
    if (input) input.value = query.value
})
</script>
<template>
    <div class="st-filters">
        <label v-if="input">
            <Glyph k="find" />
            <input
                type="search"
                v-model="query"
                :placeholder="input.placeholder.replace('...', '…')"
                :aria-label="input.placeholder"
                @keydown.enter.prevent="form.requestSubmit()"
            />
        </label>
        <QBtn v-if="input" no-caps flat rounded color="primary" @click="form.requestSubmit()">Cari</QBtn>
        <QBtn
            flat
            rounded
            no-caps
            class="st-toggle"
            :aria-expanded="open"
            :aria-controls="form.id"
            @click="open = !open"
        >
            <Glyph k="settings" />{{ label }}
        </QBtn>
        <a v-if="active.length || params.get('search')" :href="form.action">Reset</a>
    </div>
</template>
