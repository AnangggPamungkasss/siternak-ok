<script setup>
import { ref, nextTick } from 'vue'
import axios from 'axios'
import AttendanceTable from './AttendanceTable.vue'

const props = defineProps({ meetings: Array, today: String, action: String, recap: String })
const draft = ref(null)
const editor = ref(null)
const busy = ref(false)
const error = ref('')
const copied = ref(null)
const manual = ref(null)
const item = ref(null)
const participants = ref([])
const loading = ref(false)
const loadError = ref('')
let pending

async function loadAttendance() {
    pending?.abort()
    participants.value = []
    loadError.value = ''
    loading.value = Boolean(item.value)
    if (!item.value) return

    const controller = new AbortController()
    pending = controller
    try {
        const { data } = await axios.get(item.value.rekap, {
            headers: { Accept: 'application/json' },
            signal: controller.signal,
        })
        if (!Array.isArray(data.rows)) throw new Error()
        if (controller.signal.aborted) return
        participants.value = data.rows
        item.value.jumlah = data.rows.length
    } catch {
        if (!controller.signal.aborted) loadError.value = 'Daftar kehadiran gagal dimuat. Muat ulang atau masuk kembali.'
    } finally {
        if (!controller.signal.aborted) loading.value = false
    }
}

function selectMeeting() {
    const url = new URL(window.location.href)
    if (item.value) url.searchParams.set('id', item.value.id)
    else url.searchParams.delete('id')
    window.history.replaceState(null, '', url)
    loadAttendance()
}

const initialId = new URLSearchParams(window.location.search).get('id')
item.value = props.meetings.find(meeting => String(meeting.id) === initialId) ?? null
if (item.value) loadAttendance()
const formatDate = date => new Date(date + 'T12:00:00').toLocaleDateString('id-ID', { dateStyle: 'long' })

async function edit(item) {
    error.value = ''
    draft.value = {
        id: item?.id, nama_kegiatan: item?.nama_kegiatan ?? '', tanggal: item?.tanggal ?? props.today,
        lokasi: item?.lokasi ?? '', dibuka: item ? Boolean(item.dibuka) : true,
        tampilkan_tanggal_ttd: Boolean(item?.tampilkan_tanggal_ttd ?? true),
        tampilkan_jam_ttd: Boolean(item?.tampilkan_jam_ttd ?? true),
        utama: Boolean(item?.utama), current: Boolean(item?.utama), locked: Number(item?.jumlah ?? 0) > 0,
    }
    await nextTick()
    editor.value.scrollIntoView({ block: 'center' })
    editor.value.querySelector('input:not(:disabled)')?.focus()
}

async function save() {
    if (busy.value) return
    busy.value = true
    error.value = ''
    const { id, nama_kegiatan, tanggal, lokasi, dibuka, utama, tampilkan_tanggal_ttd, tampilkan_jam_ttd } = draft.value
    try {
        const result = await axios({
            method: id ? 'put' : 'post', url: id ? props.action + '/' + id : props.action,
            data: { nama_kegiatan, tanggal, lokasi, dibuka, utama, tampilkan_tanggal_ttd, tampilkan_jam_ttd },
            headers: { Accept: 'application/json' },
        })
        if (result.status !== 204) throw new Error()
        window.location.reload()
    } catch (e) {
        error.value = Object.values(e.response?.data?.errors ?? {}).flat()[0] || 'Gagal menyimpan rapat. Periksa sesi dan koneksi Anda.'
        busy.value = false
    }
}

async function copy(item) {
    manual.value = copied.value = null
    try {
        await navigator.clipboard.writeText(item.link)
        copied.value = item.id
    } catch {
        manual.value = item.id
    }
}
</script>

<template>
    <div class="meetings">
        <div class="bar">
            <div>
                <h1>Rapat</h1>
                <p>Pilih rapat untuk melihat daftar kehadiran dan tanda tangan peserta.</p>
            </div>
            <div class="actions">
                <a class="btn btn-outline" :href="recap">Rekap harian</a>
                <button class="btn btn-primary" @click="edit()" :disabled="busy">+ Buat rapat</button>
            </div>
        </div>
        <form v-if="draft" ref="editor" @submit.prevent="save">
            <h2>{{ draft.id ? 'Pengaturan rapat' : 'Buat rapat' }}</h2>
            <fieldset :disabled="busy">
                <label>Nama kegiatan
                    <input class="form-control" v-model.trim="draft.nama_kegiatan" required maxlength="150" :disabled="draft.locked">
                </label>
                <div class="fields">
                    <label>Tanggal kegiatan
                        <input class="form-control" type="date" v-model="draft.tanggal" required :disabled="draft.locked">
                    </label>
                    <label>Lokasi (opsional)
                        <input class="form-control" v-model.trim="draft.lokasi" maxlength="255" placeholder="Nama tempat atau ruang rapat">
                    </label>
                </div>
                <p v-if="draft.locked">Nama dan tanggal terkunci karena sudah ada peserta.</p>
                <label><input type="checkbox" v-model="draft.dibuka"> Buka daftar hadir hingga ditutup manual</label>
                <label><input type="checkbox" v-model="draft.utama" :disabled="draft.current"> Tampilkan sebagai kegiatan utama di /kehadiran</label>
                <p v-if="draft.current">Untuk mengganti kegiatan utama, pilih rapat lain sebagai kegiatan utama.</p>
                <fieldset class="signature-settings">
                    <legend>Keterangan di bawah tanda tangan</legend>
                    <div class="fields">
                        <label><input type="checkbox" v-model="draft.tampilkan_tanggal_ttd"> Tampilkan tanggal</label>
                        <label><input type="checkbox" v-model="draft.tampilkan_jam_ttd"> Tampilkan jam (WITA)</label>
                    </div>
                    <p>Berlaku untuk daftar kehadiran, rekap harian, dan cetakan LPJ. Waktu pengisian tetap tersimpan.</p>
                </fieldset>
                <p v-if="error" role="alert">{{ error }}</p>
                <div class="actions">
                    <button class="btn btn-primary">{{ busy ? 'Menyimpan…' : 'Simpan rapat' }}</button>
                    <button type="button" class="btn btn-outline" @click="draft = null">Batal</button>
                </div>
            </fieldset>
        </form>
        <label v-if="meetings.length">Pilih rapat
            <select class="form-control" v-model="item" :disabled="Boolean(draft)" @change="selectMeeting">
                <option :value="null">Pilih nama kegiatan</option>
                <option v-for="meeting in meetings" :key="meeting.id" :value="meeting">
                    {{ meeting.nama_kegiatan }} · {{ formatDate(meeting.tanggal) }}
                </option>
            </select>
        </label>
        <p v-else>Belum ada rapat. Pilih Buat rapat untuk menambahkan kegiatan.</p>
        <article v-if="item" :key="item.id">
            <div class="actions">
                <strong v-if="item.utama">Kegiatan utama</strong>
                <span :class="{ active: item.dibuka }">{{ item.dibuka ? 'Terbuka' : 'Ditutup' }}</span>
                <b>{{ item.jumlah }} peserta</b>
            </div>
            <h2>{{ item.nama_kegiatan }}</h2>
            <p>{{ formatDate(item.tanggal) }}{{ item.lokasi ? ' · ' + item.lokasi : '' }}</p>
            <div class="actions">
                <button class="btn btn-primary" @click="copy(item)">{{ copied === item.id ? 'Tautan disalin' : 'Salin tautan' }}</button>
                <a class="btn btn-outline" :href="item.link" target="_blank" rel="noopener">Lihat formulir</a>
                <a class="btn btn-outline" :href="item.rekap" target="_blank" rel="noopener">Cetak LPJ / PDF</a>
                <button class="btn btn-outline" :disabled="busy" @click="edit(item)">Pengaturan</button>
            </div>
            <input v-if="manual === item.id" class="form-control" aria-label="Salin tautan secara manual"
                readonly :value="item.link" @click="$event.target.select()">
            <div class="bar">
                <h2>Daftar kehadiran</h2>
                <button class="btn btn-outline" :disabled="loading" @click="loadAttendance">Muat ulang</button>
            </div>
            <p v-if="loading" role="status">Memuat daftar kehadiran…</p>
            <p v-else-if="loadError" role="alert">{{ loadError }}</p>
            <p v-else-if="!participants.length" role="status">Belum ada peserta yang mengisi daftar hadir.</p>
            <AttendanceTable v-else :participants="participants" />
        </article>
    </div>
</template>

<style scoped>
.meetings, article, form, fieldset { display: grid; gap: 16px; min-width: 0 }
.bar, .actions, .fields { display: flex; align-items: center; flex-wrap: wrap; gap: 10px }
.bar { justify-content: space-between }
article, form { padding: clamp(16px, 3vw, 26px); background: var(--bg-surface); border: 1px solid var(--border); border-radius: 16px }
form { border-top: 4px solid var(--primary) }
fieldset { padding: 0; margin: 0; border: none }
.signature-settings { padding: 12px 16px; border: 1px solid var(--border); border-radius: 10px; gap: 8px }
.signature-settings legend { font-weight: 700; padding: 0 6px }
.fields label { flex: 1 1 225px; min-width: 0 }
label { font-weight: 600 }
.form-control { display: block; margin-top: 5px; width: 100% }
.meetings > label, select { min-width: 0; max-width: 100% }
input[type=checkbox] { width: 18px; height: 18px; vertical-align: middle; accent-color: var(--primary) }
h1, h2, p { margin: 0; overflow-wrap: anywhere }
h1 { font-size: 26px }
h2 { font-size: 19px }
p, b { color: var(--text-muted) }
strong, span { font-size: 13px; font-weight: 700; padding: 4px 10px; border-radius: 7px; background: var(--bg-muted) }
strong, .active { color: var(--primary-text); background: var(--primary-soft) }
.btn { min-height: 44px }
[role=alert] { color: #be123c }
</style>
