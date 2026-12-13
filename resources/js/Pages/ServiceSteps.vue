<script setup>
import { ref, watchEffect, onMounted, onUnmounted } from 'vue'
import { QBtn, QLinearProgress } from 'quasar'

const props = defineProps({ form: HTMLFormElement, expanded: Boolean })
const labels = ['Wilayah', 'Peternak', 'Sapi', 'Inseminasi']
const sections = Array.from(props.form.querySelectorAll(':scope > .form-section'))
const all = ref(props.expanded || sections.length !== labels.length)
const current = ref(0)
const actions = props.form.querySelector(':scope > .flex-row:last-child')
const notes = props.form.querySelector('#create-notes')?.parentElement
const controls = document.createElement('div')
actions.before(controls)
watchEffect(() => {
    sections.forEach((section, i) => (section.hidden = !all.value && current.value !== i))
    actions.hidden = !all.value && current.value !== sections.length - 1
    if (notes) notes.hidden = actions.hidden
})
function move(index) {
    if (index > current.value) {
        const fields = sections[current.value].querySelectorAll('select,input,textarea')
        for (const field of fields) {
            if (field.willValidate && !field.reportValidity()) return
        }
    }
    current.value = index
    props.form.scrollIntoView({ block: 'start' })
}
function stopEarly(event) {
    if (!all.value && current.value < sections.length - 1) {
        event.preventDefault()
        move(current.value + 1)
    }
}
function reveal(event) {
    if (event.target.closest('[hidden]')) all.value = true
}
onMounted(() => {
    props.form.addEventListener('invalid', reveal, true)
    props.form.addEventListener('submit', stopEarly)
})
onUnmounted(() => {
    props.form.removeEventListener('invalid', reveal, true)
    props.form.removeEventListener('submit', stopEarly)
    controls.remove()
})
</script>
<template>
    <div class="st-step-head">
        <strong aria-live="polite">{{
            all ? 'Semua kolom' : 'Langkah ' + (current + 1) + ' dari 4 · ' + labels[current]
        }}</strong>
        <QBtn no-caps flat class="st-toggle" rounded @click="all = !all">{{
            all ? 'Per langkah' : 'Lihat semua'
        }}</QBtn>
    </div>
    <QLinearProgress
        v-if="!all"
        color="primary"
        track-color="teal-2"
        rounded
        size="7px"
        :value="(current + 1) / 4"
    />
    <Teleport :to="controls">
        <div v-if="!all" class="st-step-head">
            <QBtn no-caps flat rounded :disable="!current" @click="move(current - 1)">Kembali</QBtn>
            <QBtn v-if="current < 3" no-caps unelevated rounded color="primary" @click="move(current + 1)"
                >Lanjut ke {{ labels[current + 1] }}</QBtn
            >
        </div>
    </Teleport>
</template>
