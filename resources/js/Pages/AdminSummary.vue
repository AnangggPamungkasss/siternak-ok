<script setup>
import { computed, ref } from 'vue'
import { QBtn, QLinearProgress, QBadge } from 'quasar'
import Glyph from './Glyph.vue'

const props = defineProps({ data: Object })
const area = ref(0)
const rows = computed(() =>
    props.data.regions
        .filter((r) => !area.value || r.id === area.value)
        .map((r) => ({ ...r, active: r.stages.reduce((a, b) => a + b, 0) })),
)
const sum = (key) => rows.value.reduce((n, r) => n + r[key], 0)
const portions = computed(() => [0, 1, 2].map((i) => rows.value.reduce((n, r) => n + r.stages[i], 0)))
const gradient = computed(() => {
    const n = sum('active')
    if (!n) return '#e3ebe8'
    const a = (100 * portions.value[0]) / n
    const b = a + (100 * portions.value[1]) / n
    return `conic-gradient(#006b52 ${a}%,#56bca0 ${a}% ${b}%,#ffb74e ${b}%)`
})
const ratio = (r) => (r.ib ? r.active / r.ib : 0)
const ranked = computed(() => [...rows.value].sort((a, b) => ratio(b) - ratio(a)))
const fmt = (n) => n.toLocaleString('id-ID')
function confirmUrl(id) {
    const url = new URL(props.data.links.Konfirmasi)
    if (id) url.searchParams.set('regency_id', id)
    return url.href
}
</script>

<template>
    <main class="admin">
        <div class="line heading">
            <div>
                <p>
                    {{ rows.length === 1 ? rows[0].name : 'Provinsi Gorontalo' }} ·
                    {{ new Date(data.today + 'T12:00').toLocaleDateString('id-ID', { dateStyle: 'long' }) }}
                </p>
                <h1>{{ data.tab === 'region' ? 'Data wilayah' : 'Ringkasan ternak' }}</h1>
            </div>
            <select v-if="data.regions.length > 1" v-model="area" aria-label="Wilayah">
                <option :value="0">Seluruh provinsi</option>
                <option v-for="r in data.regions" :key="r.id" :value="r.id">{{ r.name }}</option>
            </select>
        </div>
        <div class="overview">
            <div class="box metrics">
                <div
                    v-for="(label, key) in {
                        ib: 'Sapi pernah di-IB',
                        active: 'Bunting aktif',
                        calves: 'Pedet lahir',
                    }"
                    :key="key"
                >
                    <span>{{ label }}</span
                    ><strong>{{ fmt(sum(key)) }}</strong>
                </div>
            </div>
            <QBtn class="priority" no-caps flat :href="confirmUrl(area)">
                <Glyph k="schedule" /><span
                    ><b>{{ fmt(sum('due')) }} konfirmasi</b>Perlu ditindaklanjuti</span
                ><Glyph k="next" />
            </QBtn>
        </div>
        <div v-if="data.tab === 'home'" class="graphs">
            <div class="box pad">
                <h2>{{ rows.length === 1 ? 'Proporsi bunting aktif' : 'Perbandingan wilayah' }}</h2>
                <p>Persentase bunting aktif dari sapi yang pernah di-IB</p>
                <button v-for="r in ranked" :key="r.id" class="barrow" @click="area = area ? 0 : r.id">
                    <span>{{ r.name.replace(/^Kabupaten /i, 'Kab. ') }}</span>
                    <QLinearProgress
                        rounded
                        size="12px"
                        :value="ratio(r)"
                        color="primary"
                        track-color="teal-2"
                    />
                    <b>{{
                        r.ib
                            ? ratio(r).toLocaleString('id-ID', { style: 'percent', maximumFractionDigits: 1 })
                            : '—'
                    }}</b>
                </button>
            </div>
            <div class="box pad">
                <h2>Tahap kebuntingan</h2>
                <div class="ring" :style="{ '--chart': gradient }">
                    <b>{{ fmt(sum('active')) }}</b
                    ><small>Bunting aktif</small>
                </div>
                <div
                    v-for="(s, i) in ['PKB 90 hari', 'Siap melahirkan', 'Fase melahirkan']"
                    :key="s"
                    class="legend"
                >
                    <i></i>{{ s }}<b>{{ fmt(portions[i]) }}</b>
                </div>
            </div>
        </div>
        <div class="box pad">
            <div class="line">
                <h2>Konfirmasi per wilayah</h2>
                <QBtn no-caps flat color="primary" :href="confirmUrl(area)">Jadwal<Glyph k="next" /></QBtn>
            </div>
            <div class="grid caption">
                <span>Wilayah</span><span>Pernah IB</span><span>Bunting</span><span>Pedet</span
                ><span>Perlu konfirmasi</span>
            </div>
            <a class="grid" v-for="r in rows" :key="r.id" :href="confirmUrl(r.id)">
                <span>{{ r.name }}</span
                ><span>{{ fmt(r.ib) }}</span
                ><span>{{ fmt(r.active) }}</span
                ><span>{{ fmt(r.calves) }}</span>
                <span
                    ><QBadge rounded color="orange-2" text-color="brown-10">{{ fmt(r.due) }}</QBadge></span
                >
            </a>
            <p v-if="!rows.length">Belum ada wilayah.</p>
        </div>
    </main>
</template>
