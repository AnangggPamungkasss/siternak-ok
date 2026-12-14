<script setup>
import { computed, reactive, ref } from 'vue'
import axios from 'axios'

const props = defineProps({ tanggal: String, action: String, regions: Array, rows: Array })
const date = ref(props.tanggal)
const dateLabel = computed(() => new Date(date.value + 'T12:00:00').toLocaleDateString('id-ID', { dateStyle: 'full' }))
const activity = new URLSearchParams(window.location.search).get('kegiatan')?.trim() || ''
const form = reactive({ nama_kegiatan: activity, nama: '', kabupaten: '', nip: '' })
const activities = computed(() => [...new Set(props.rows.map(row => row.nama_kegiatan))])
const selected = ref('')
const participants = computed(() => selected.value
    ? props.rows.filter(row => row.nama_kegiatan === selected.value)
    : props.rows)
const shareUrl = computed(() => {
    const url = new URL(props.action, window.location.origin)
    url.searchParams.set('kegiatan', form.nama_kegiatan)
    return url.href
})
const canvas = ref(null)
const busy = ref(false)
const success = ref(false)
const error = ref('')
const strokes = []
let pointer = null

function start(event) {
    if (busy.value || pointer !== null || event.button !== 0) return
    pointer = event.pointerId
    canvas.value.setPointerCapture(pointer)
    strokes.push([])
    draw(event)
}

function draw(event) {
    if (pointer !== event.pointerId) return
    const pad = canvas.value
    const rect = pad.getBoundingClientRect()
    const x = Math.round(Math.min(1, Math.max(0, (event.clientX - rect.left) / rect.width)) * pad.width)
    const y = Math.round(Math.min(1, Math.max(0, (event.clientY - rect.top) / rect.height)) * pad.height)
    const line = strokes.at(-1)
    const prev = line.at(-1)
    if (prev && prev[0] === x && prev[1] === y) return
    line.push([x, y])
    if (!prev) return
    const ctx = pad.getContext('2d')
    ctx.lineCap = 'round'
    ctx.strokeStyle = '#152842'
    ctx.lineWidth = 5
    ctx.beginPath()
    ctx.moveTo(...prev)
    ctx.lineTo(x, y)
    ctx.stroke()
}

function stop(event) {
    if (pointer === event.pointerId) pointer = null
}

function clearPad() {
    pointer = null
    strokes.length = 0
    const pad = canvas.value
    pad.getContext('2d').clearRect(0, 0, pad.width, pad.height)
}

async function submit() {
    if (busy.value) return
    if (!strokes.some(line => line.length > 1)) {
        error.value = 'Silakan bubuhkan tanda tangan Anda.'
        return
    }
    busy.value = true
    error.value = ''
    try {
        const result = await axios.post(props.action, { ...form, tanda_tangan: JSON.stringify(strokes) },
            { headers: { Accept: 'application/json' } })
        if (result.status !== 201) throw new Error()
        date.value = result.data.tanggal
        clearPad()
        Object.assign(form, { nama: '', kabupaten: '', nip: '' })
        success.value = true
    } catch (e) {
        const response = e.response
        error.value = Object.values(response?.data?.errors ?? {}).flat()[0]
            || ({ 419: 'Sesi habis. Muat ulang halaman dan isi kembali.', 429: 'Tunggu satu menit sebelum mengirim kembali.' })[response?.status]
            || 'Kehadiran belum terkonfirmasi. Periksa koneksi dan coba lagi.'
    } finally {
        busy.value = false
    }
}

function printReport() {
    window.print()
}
</script>

<template>
    <main :class="{ report: rows }">
        <header><img :src="'/icon-siternak.png'" alt="" width="36" height="36"> SiTernak-OK</header>
        <section>
            <h1>{{ rows ? selected || 'Rekap kehadiran' : activity || 'Daftar hadir kegiatan' }}</h1>
            <p class="date">{{ dateLabel }} · WITA</p>
            <template v-if="rows">
                <div class="filters">
                    <form class="filters">
                        <input type="date" name="tanggal" aria-label="Tanggal rekap" :value="tanggal" required>
                        <button>Tampilkan tanggal</button>
                    </form>
                    <select v-model="selected" aria-label="Filter kegiatan">
                        <option value="">Semua kegiatan</option>
                        <option v-for="name in activities" :key="name">{{ name }}</option>
                    </select>
                    <button type="button" class="secondary" @click="printReport">Cetak / PDF</button>
                </div>
                <p>{{ participants.length }} kehadiran</p>
                <div class="scroll" v-if="participants.length">
                    <table>
                        <thead><tr><th>No.</th><th v-if="!selected">Kegiatan</th><th>Nama</th><th>Kabupaten/Kota</th><th>NIP</th><th>Tanda tangan</th></tr></thead>
                        <tbody>
                            <tr v-for="(row, index) in participants" :key="row.id">
                                <td>{{ index + 1 }}</td><td v-if="!selected">{{ row.nama_kegiatan }}</td>
                                <td>{{ row.nama }}</td><td>{{ row.kabupaten }}</td><td class="nip">{{ row.nip }}</td>
                                <td>
                                    <svg viewBox="0 0 900 360" fill="none" stroke="#152842" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline v-for="(line, i) in row.strokes" :key="i" :points="line.flat().join(' ')" />
                                    </svg>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <div v-else-if="success" role="status">
                <h2>Kehadiran berhasil disimpan.</h2>
                <button @click="success = false">Isi untuk peserta berikutnya</button>
            </div>
            <form v-else @submit.prevent="submit" autocomplete="off">
                <fieldset :disabled="busy">
                    <template v-if="!activity">
                        <label>Nama kegiatan
                            <input v-model.trim="form.nama_kegiatan" required maxlength="150" placeholder="Contoh: Rapat koordinasi">
                        </label>
                        <details v-if="form.nama_kegiatan">
                            <summary>Bagikan tautan kegiatan</summary>
                            <small>Salin tautan ini agar peserta tidak perlu mengetik nama kegiatan.</small>
                            <input readonly aria-label="Tautan kegiatan" :value="shareUrl" @click="$event.target.select()">
                        </details>
                    </template>
                    <label>Nama lengkap
                        <input v-model.trim="form.nama" required maxlength="150" placeholder="Nama sesuai identitas">
                    </label>
                    <label>Kabupaten/Kota
                        <input v-model.trim="form.kabupaten" required maxlength="100" list="regions" placeholder="Pilih atau ketik wilayah">
                    </label>
                    <datalist id="regions"><option v-for="region in regions" :key="region" :value="region" /></datalist>
                    <label>NIP
                        <input v-model.trim="form.nip" required inputmode="numeric" pattern="[0-9]{18}" maxlength="18" placeholder="18 angka tanpa spasi">
                    </label>
                    <div class="tools"><strong>Tanda tangan</strong><button type="button" class="secondary" @click="clearPad">Hapus</button></div>
                    <canvas ref="canvas" width="900" height="360" aria-label="Tanda tangan"
                        @pointerdown="start" @pointermove="draw" @pointerup="stop" @pointercancel="stop" @lostpointercapture="stop" />
                    <small>Gunakan jari, pena digital, atau mouse di kotak di atas.</small>
                    <p v-if="error" role="alert">{{ error }}</p>
                    <button class="save">{{ busy ? 'Menyimpan…' : 'Simpan kehadiran' }}</button>
                </fieldset>
            </form>
        </section>
    </main>
</template>

<style scoped>
:global(body) { margin: 0; background: #f1f5f9; color: #0f172a; font: 16px/1.45 system-ui, sans-serif }
* { box-sizing: border-box }
main { max-width: 574px; padding: 20px 14px 32px; margin: auto }
header, .tools, .filters { display: flex; align-items: center; gap: 10px; flex-wrap: wrap }
header { color: #047857; font-weight: 800; margin-bottom: 16px }
section { background: white; border: 1px solid #dde5ee; border-top: 4px solid #047857; border-radius: 16px; padding: clamp(16px, 4vw, 30px) }
h1 { margin: 0; font-size: 1.55rem; letter-spacing: -.03em }
.date { margin: 4px 0 20px; color: #047857; font-weight: 600 }
fieldset { border: 0; padding: 0; margin: 0; min-width: 0 }
label { display: block; font-weight: 600; margin-bottom: 14px }
h1 { overflow-wrap: anywhere }
details { margin-bottom: 16px }
summary { cursor: pointer; text-decoration: underline }
details input { width: 100%; margin-top: 8px }
input, button, select { font: inherit; border-radius: 8px; padding: 10px 12px; min-height: 46px; max-width: 100% }
input { border: 1px solid #94a3b8; background: white; color: #0f172a; font-weight: 400 }
label input { display: block; width: 100%; margin-top: 5px }
button { cursor: pointer; background: #047857; color: white; border: none; font-weight: 700 }
button:disabled { opacity: .65 }
.secondary { background: #ecfdf5; color: #065f46 }
.tools { justify-content: space-between; margin-bottom: 8px }
canvas { display: block; width: 100%; background: white; outline: 1px dashed #64748b; border-radius: 8px; touch-action: none; cursor: crosshair }
small { display: block; color: #475569; margin-top: 8px }
.save { margin-top: 20px; width: 100% }
[role=alert] { color: #be123c }
.report { max-width: 1100px }
.scroll { overflow-x: auto }
table { border-collapse: collapse; width: 100%; font-size: .9rem }
td, th { text-align: left; padding: 8px; border: 1px solid #cbd5e1; overflow-wrap: anywhere }
.nip { white-space: nowrap }
svg { display: block; width: 145px; background: white }
@media (prefers-color-scheme: dark) {
    :global(body) { background: #020617; color: #f8fafc }
    section, input { background: #0f172a; color: #f8fafc; color-scheme: dark }
    header, .date { color: #6ee7b7 }
    small { color: #cbd5e1 }
    [role=alert] { color: #fda4af }
}
@media print {
    .filters { display: none }
    :global(body), section, header, .date { background: white; color: black }
    section, main { padding: 0; border: none }
    .scroll { overflow: visible }
    tr { break-inside: avoid }
    table { font-size: 10pt }
    svg { width: 32mm }
}
</style>
