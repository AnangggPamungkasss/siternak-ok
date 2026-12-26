<script setup>
import { computed, onMounted, ref, nextTick } from 'vue'

const { data } = defineProps({ data: { type: Object, required: true } })
const csrf = document.querySelector('meta[name="csrf-token"]').content
const tabs = { master: 'Master', distribution: 'Distribusi', audit: 'Audit' }
const locations = { province: 'Provinsi', regency: 'Kabupaten/kota', inseminator: 'Inseminator' }
const actions = {
    create: 'Tambah master straw', edit: 'Edit master straw', damage: 'Catat straw rusak',
    restock: data.restockLabel, transfer: data.transfer?.title,
}
const movementNames = {
    opening: 'Saldo awal', restock: 'Tambah stok', correction: 'Koreksi', damage: 'Kerusakan',
    transfer: 'Penyaluran', usage: 'Pemakaian IB', historical_transfer: 'Penyaluran 2026',
    historical_usage: 'Pemakaian 2026', historical_usage_unmapped: 'Belum dipetakan',
}
const number = new Intl.NumberFormat('id-ID').format
const display = value => typeof value === 'boolean' ? (value ? 'Ya' : 'Tidak') : value ?? '—'
const scope = ref('')
const limit = ref(24)
const rows = computed(() => data.rows.filter(row => !scope.value || row.location_type === scope.value))
const totals = computed(() => Object.entries(locations).flatMap(([key, label]) => {
    const items = data.rows.filter(row => row.location_type === key)
    return items.length ? [{ key, label, total: items.reduce((sum, row) => sum + Number(row.quantity), 0) }] : []
}))
const dialog = ref(null)
const mode = ref('')
const item = ref(null)
const form = ref({})
const busy = ref(false)
const errors = ref(data.errors)
const transfer = data.transfer
const source = computed(() => transfer?.options.find(option => option.item_key === form.value.stock_item))
const endpoint = computed(() => {
    if (mode.value === 'create') return data.create
    if (mode.value === 'transfer') return transfer.url
    return item.value?.[mode.value]
})

async function open(action, row = null, old = {}) {
    mode.value = action
    item.value = row
    form.value = {
        breed: '', producer: 'BBIB Singosari', ...row, notes: row?.notes ?? '',
        stock: action === 'create' ? 1 : '', quantity: '', stock_item: '', regency_id: '', operator_id: '', ...old,
    }
    await nextTick()
    dialog.value.showModal()
}
onMounted(() => {
    const old = data.old
    const row = data.rows.find(entry => entry.id === Number(old.item_id))
    if (errors.value.length && ((old.intent === 'transfer' && transfer) ||
        (old.intent === 'damage' && row?.damage) ||
        (data.create && (old.intent === 'create' || (row && ['restock', 'edit'].includes(old.intent)))))) {
        open(old.intent, row, old)
    }
})
function submit(event) {
    if (busy.value) event.preventDefault()
    busy.value = true
}
</script>

<template>
    <section class="stock">
        <header class="line">
            <h1 class="page-header-title">Stok straw</h1>
            <button v-if="data.create" class="primary" @click="open('create')">+ Tambah master</button>
            <button v-if="transfer" class="primary" @click="open('transfer')">Salurkan stok</button>
        </header>
        <nav aria-label="Stok straw">
            <a v-for="(url, key) in data.links" :key="key" :href="url" :aria-current="data.page === key ? 'page' : null">{{ tabs[key] }}</a>
        </nav>
        <p v-if="errors.length && !mode" role="alert">{{ errors.join(' ') }}</p>
        <form v-if="data.page !== 'audit'" class="search" method="get">
            <input type="search" name="search" maxlength="100" :value="data.search" aria-label="Cari stok"
                :placeholder="data.page === 'master' ? 'Rumpun, kode bull atau batch' : 'Wilayah, petugas, rumpun atau batch'">
            <button class="primary">Cari</button>
            <a v-if="data.search" :href="data.links[data.page]">Reset</a>
        </form>
        <template v-if="data.page === 'master'">
            <details v-if="data.totals.length">
                <summary>Stok aktif per rumpun</summary>
                <div v-for="total in data.totals" :key="total.breed" class="line">
                    <span>{{ total.breed }}</span><strong>{{ number(total.total_stock) }} dosis</strong>
                </div>
            </details>
            <div class="cards">
                <article v-for="row in data.rows" :key="row.id">
                    <div class="line">
                        <h2>{{ row.breed }} · {{ row.kode_bull }}</h2>
                        <b>{{ number(row.stock) }} dosis</b>
                    </div>
                    <p>Batch {{ row.kode_batch || '—' }} {{ !row.is_active ? '· Nonaktif' : '' }}</p>
                    <small>{{ row.bull_name }} · {{ row.producer || '—' }}</small>
                    <div v-if="data.create" class="buttons">
                        <button class="primary" @click="open('restock', row)">{{ data.restockLabel }}</button>
                        <button @click="open('edit', row)">Edit</button>
                        <a :href="row.history">Riwayat</a>
                    </div>
                </article>
            </div>
        </template>
        <template v-else-if="data.page === 'distribution'">
            <div class="summary">
                <button v-for="total in totals" :key="total.key" :aria-pressed="scope === total.key"
                    @click="scope = scope === total.key ? '' : total.key; limit = 24">
                    {{ total.label }}<strong>{{ number(total.total) }} dosis</strong>
                </button>
            </div>
            <h2>{{ data.search ? 'Saldo hasil pencarian' : 'Saldo stok' }} · {{ rows.length }} baris</h2>
            <div class="cards">
                <article v-for="row in rows.slice(0, limit)" :key="row.owner_key + row.item_key">
                    <small>{{ row.location_label }}</small>
                    <div class="line">
                        <h2>{{ row.breed }}</h2>
                        <b :class="{ deficit: row.quantity < 0 }">{{ number(row.quantity) }} dosis</b>
                    </div>
                    <p>{{ row.batch_label }}</p>
                    <small v-if="row.quantity < 0" class="deficit">Defisit historis</small>
                    <button v-if="row.damage" @click="open('damage', row)">Catat rusak</button>
                </article>
            </div>
            <button v-if="rows.length > limit" @click="limit += 24">Tampilkan lebih banyak</button>
            <p v-if="!rows.length">Saldo tidak ditemukan.</p>
            <h2 id="riwayat">Riwayat transaksi</h2>
            <article v-for="entry in data.history" :key="entry.id">
                <div class="line"><strong>{{ movementNames[entry.type] || entry.type }}</strong><small>{{ entry.when }}</small></div>
                <p>{{ entry.from }} → {{ entry.to }}</p>
                <p>{{ entry.breed }} · {{ entry.batch }} · <strong>{{ number(entry.quantity) }} dosis</strong></p>
                <small>{{ entry.name }} {{ entry.notes ? '· ' + entry.notes : '' }}</small>
                <a v-if="entry.photo" :href="entry.photo" target="_blank" rel="noopener">Foto bukti</a>
            </article>
            <p v-if="!data.history.length">Belum ada transaksi.</p>
        </template>
        <template v-else>
            <a v-if="data.batch" :href="data.links.audit">Lihat semua batch</a>
            <article v-for="audit in data.rows" :key="audit.id">
                <div class="line"><h2>{{ audit.action }}</h2><small>{{ audit.when }}</small></div>
                <p>{{ audit.label }}</p><small>{{ audit.actor }}</small>
                <p v-if="audit.photo">{{ audit.damage }} · {{ audit.reason }} <a :href="audit.photo" target="_blank" rel="noopener">Foto bukti</a></p>
                <div v-for="(change, label) in audit.changes" :key="label" class="change">
                    <strong>{{ label }}</strong><span>{{ display(change.before) }} → {{ display(change.after) }}</span>
                </div>
            </article>
        </template>
        <p v-if="!data.rows.length && data.page !== 'distribution'">Belum ada data yang cocok.</p>

        <dialog ref="dialog" aria-labelledby="stock-title" @close="errors = []; mode = ''">
            <form v-if="mode" method="post" :action="endpoint" enctype="multipart/form-data" @submit="submit">
                <header class="line"><h2 id="stock-title">{{ actions[mode] }}</h2>
                    <button type="button" aria-label="Tutup" @click="dialog.close()">×</button>
                </header>
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="intent" :value="mode">
                <input v-if="item" type="hidden" name="item_id" :value="item.id">
                <input v-if="mode === 'edit' || mode === 'restock'" type="hidden" name="_method" :value="mode === 'edit' ? 'PUT' : 'PATCH'">
                <input v-if="item" type="hidden" name="original_stock" :value="item.stock ?? item.quantity">
                <p v-if="errors.length" role="alert">{{ errors.join(' ') }}</p>
                <p v-if="mode === 'damage'">{{ item.breed }} · {{ item.batch_label }} · Saldo saya {{ number(item.quantity) }} dosis</p>
                <p v-else-if="item">{{ item.breed }} · {{ item.kode_bull }} · {{ item.kode_batch || '—' }} · {{ number(item.stock) }} dosis</p>
                <template v-if="mode === 'transfer'">
                    <label>Tujuan
                        <select v-model="form[transfer.field]" :name="transfer.field" required>
                            <option value="">Pilih penerima</option>
                            <option v-for="target in transfer.destinations" :key="target.id" :value="target.id">{{ target.name }}</option>
                        </select>
                    </label>
                    <label>Stok asal
                        <select v-model="form.stock_item" name="stock_item" required>
                            <option value="">{{ transfer.options.length ? 'Pilih rumpun dan batch' : 'Stok belum tersedia' }}</option>
                            <option v-for="option in transfer.options" :key="option.item_key" :value="option.item_key">
                                {{ option.breed }} · {{ option.batch_label }} · {{ number(option.quantity) }} dosis
                            </option>
                        </select>
                    </label>
                    <label>Jumlah dosis<input v-model="form.quantity" name="quantity" type="number" inputmode="numeric" min="1" :max="Math.min(source?.quantity ?? 0, 1000000)" required></label>
                    <p v-if="source" aria-live="polite">Tersedia {{ number(source.quantity) }} · Sisa {{ number(source.quantity - (form.quantity || 0)) }} dosis</p>
                    <label>Catatan<textarea v-model="form.notes" name="notes" maxlength="500"></textarea></label>
                </template>
                <template v-else-if="mode === 'damage'">
                    <label>Jumlah rusak<input v-model="form.quantity" name="quantity" type="number" min="1" inputmode="numeric" :max="item.quantity" required></label>
                    <label>Keterangan kerusakan<textarea v-model="form.reason" name="reason" maxlength="500" required></textarea></label>
                    <label>Foto bukti (JPG, PNG, WebP hingga 5 MB)<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
                </template>
                <template v-else-if="mode === 'restock'">
                    <label>Tambahan dosis<input v-model="form.stock_to_add" name="stock_to_add" type="number" inputmode="numeric" min="1" :max="4294967295 - item.stock" required></label>
                    <p aria-live="polite">Stok setelah penambahan {{ number(item.stock + Number(form.stock_to_add || 0)) }} dosis</p>
                </template>
                <template v-else>
                    <label>Rumpun
                        <select v-model="form.breed" name="breed" required>
                            <option value="">Pilih rumpun</option>
                            <option v-for="breed in new Set([...data.breeds, item?.breed].filter(Boolean))" :key="breed">{{ breed }}</option>
                        </select>
                    </label>
                    <label>Kode bull<input v-model="form.kode_bull" name="kode_bull" maxlength="60" required></label>
                    <label>Kode batch<input v-model="form.kode_batch" name="kode_batch" maxlength="60"></label>
                    <label>Nama pejantan<input v-model="form.bull_name" name="bull_name" maxlength="100"></label>
                    <label>Produsen<input v-model="form.producer" name="producer" maxlength="100"></label>
                    <label>{{ item ? data.finalLabel : 'Stok awal (dosis)' }}
                        <input v-model="form.stock" name="stock" type="number" inputmode="numeric" min="0" max="4294967295" :required="!item" :placeholder="item?.stock">
                    </label>
                    <label>Catatan<textarea v-model="form.notes" name="notes"></textarea></label>
                </template>
                <button class="primary" :disabled="busy || (mode === 'transfer' && !source)">
                    {{ busy ? 'Menyimpan…' : mode === 'transfer' ? 'Catat penyaluran' : mode === 'damage' ? 'Simpan dan kurangi stok' : 'Simpan' }}
                </button>
            </form>
        </dialog>
    </section>
</template>

<style scoped>
.stock, dialog form, article, label { display:grid; gap:12px; min-width:0; grid-template-columns:minmax(0,1fr); }
.stock { overflow-wrap:anywhere; gap:16px; }
.stock h2 { font-size:17px; margin:0; font-weight:650; }
.stock p { margin:0; }
small { color:var(--text-muted); font-size:14px; }
.line, .buttons, .search, .summary, nav { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.line { justify-content:space-between; }
.line h2 { flex:1; }
nav { background:var(--bg-muted); padding:4px; border-radius:14px; gap:2px; }
nav a, .summary button { flex:1; text-align:center; }
.stock button, .stock a, summary { display:inline-flex; align-items:center; justify-content:center; min-height:44px; padding:8px 12px; border-radius:10px; cursor:pointer; font:inherit; font-size:14px; font-weight:600; color:var(--primary-text); }
.stock button, article, details { border:1px solid var(--border); background:var(--bg-surface); }
.stock button.primary, nav a[aria-current], .stock button[aria-pressed=true] { color:white; background:#006b52; border-color:#006b52; }
.stock button:disabled { opacity:.55; cursor:wait; }
.stock input, .stock select, .stock textarea { min-height:46px; padding:10px; border:1px solid var(--border-strong,var(--border)); background:var(--bg-surface); color:inherit; font:inherit; font-size:16px; border-radius:10px; width:100%; box-sizing:border-box; min-width:0; }
.search input { flex:1; }
.stock label { gap:5px; font-weight:600; }
.summary button { display:grid; min-width:125px; gap:4px; }
.summary strong { font-size:19px; }
.cards { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,325px),1fr)); gap:12px; }
article, details { gap:6px; border-radius:15px; padding:16px; align-content:start; }
details { padding:4px 14px; }
summary { display:list-item; line-height:28px; }
details .line,.change { padding:8px 0; border-top:1px solid var(--border); }
.change { display:grid; grid-template-columns:32% 1fr; gap:10px; }
b { padding:5px 10px; border-radius:9px; color:var(--primary-text); background:var(--primary-soft); font-variant-numeric:tabular-nums; }
.deficit, [role=alert] { background:#fff0ef; color:#9c2824; border-radius:8px; padding:6px 10px; }
.buttons { margin-top:6px; }
dialog { margin:auto; padding:20px; width:min(480px,94vw); max-height:90dvh; background:var(--bg-surface); color:var(--text); border:0; border-radius:18px; box-sizing:border-box; overscroll-behavior:contain; overflow:auto; }
dialog::backdrop { background:#092d2880; }
dialog header button { min-width:44px; }
@media(max-width:560px) {
    dialog { margin:auto auto 0; border-radius:18px 18px 0 0; width:100%; max-width:100%; padding:18px 16px calc(18px + env(safe-area-inset-bottom)); }
    .stock nav a { padding-inline:5px; }
    .buttons > * { flex:1 0 auto; }
}
</style>
