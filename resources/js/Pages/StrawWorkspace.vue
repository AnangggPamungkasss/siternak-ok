<script setup>
import { computed, onMounted, ref, nextTick } from 'vue'

const { data } = defineProps({ data: { type: Object, required: true } })
const csrf = document.querySelector('meta[name="csrf-token"]').content
const tabs = { master: 'Barang IB', distribution: 'Distribusi', non_ib: 'Barang Non-IB', audit: 'Audit' }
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
const selectedBreed = ref(null)
const breedDetail = ref(null)
const breedLoading = ref(false)
const breedError = ref('')
const selectedTransaction = ref(null)
const transactionRows = ref([])
const transactionHasMore = ref(false)
const transactionBeforeId = ref(null)
const transactionBusy = ref(false)
const transactionError = ref('')
const transactionRequestId = ref(0)

async function fetchDetail(params) {
    const url = new URL(data.detail_url, window.location.origin)
    Object.entries(params).forEach(([key, value]) => url.searchParams.set(key, value))
    const response = await fetch(url, { headers: { Accept: 'application/json' } })
    if (!response.ok) {
        throw new Error(`Detail stok tidak dapat dimuat (HTTP ${response.status}).`)
    }

    return response.json()
}

async function retrySelectedBreed() {
    const group = data.groups.find(row => row.breed === selectedBreed.value)
    if (!group) return
    selectedBreed.value = null
    await nextTick()
    await selectBreed(group)
}

async function selectBreed(group) {
    if (selectedBreed.value === group.breed) {
        selectedBreed.value = null
        breedDetail.value = null
        breedLoading.value = false
        selectedTransaction.value = null
        transactionRows.value = []
        transactionBusy.value = false
        transactionRequestId.value++
        return
    }

    selectedBreed.value = group.breed
    breedDetail.value = null
    breedError.value = ''
    selectedTransaction.value = null
    transactionRows.value = []
    transactionRequestId.value++
    breedLoading.value = true
    try {
        const result = await fetchDetail({ breed: group.breed })
        if (selectedBreed.value === group.breed) breedDetail.value = result
    } catch (error) {
        if (selectedBreed.value === group.breed) {
            breedError.value = error instanceof Error ? error.message : 'Detail stok gagal dimuat.'
        }
    } finally {
        if (selectedBreed.value === group.breed) breedLoading.value = false
    }
}

async function loadTransactions(target, append = false) {
    const requestId = ++transactionRequestId.value
    selectedTransaction.value = target
    transactionError.value = ''
    transactionBusy.value = true
    if (!append) {
        transactionRows.value = []
        transactionBeforeId.value = null
        transactionHasMore.value = false
    }

    const params = { breed: target.breed, ...target.params }
    if (append && transactionBeforeId.value) params.before_id = transactionBeforeId.value

    try {
        const result = await fetchDetail(params)
        if (requestId !== transactionRequestId.value) return
        transactionRows.value = append
            ? [...transactionRows.value, ...result.movements]
            : result.movements
        transactionHasMore.value = result.has_more
        transactionBeforeId.value = result.next_before_id
    } catch (error) {
        if (requestId === transactionRequestId.value) {
            transactionError.value = error instanceof Error ? error.message : 'Riwayat transaksi gagal dimuat.'
        }
    } finally {
        if (requestId === transactionRequestId.value) transactionBusy.value = false
    }
}

function selectBatchTransactions(batch) {
    const key = `batch:${batch.id}`
    if (selectedTransaction.value?.key === key) {
        selectedTransaction.value = null
        transactionRows.value = []
        transactionRequestId.value++
        transactionBusy.value = false
        return
    }
    loadTransactions({
        key,
        label: batch.display_label,
        breed: selectedBreed.value,
        params: { batch_id: batch.id },
    })
}

function selectUnmappedTransactions() {
    if (selectedTransaction.value?.key === 'unmapped') {
        selectedTransaction.value = null
        transactionRows.value = []
        transactionRequestId.value++
        transactionBusy.value = false
        return
    }
    loadTransactions({
        key: 'unmapped',
        label: 'Batch belum tercatat',
        breed: selectedBreed.value,
        params: { unmapped: 1 },
    })
}

function loadMoreTransactions() {
    if (selectedTransaction.value && transactionHasMore.value && !transactionBusy.value) {
        loadTransactions(selectedTransaction.value, true)
    }
}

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
onMounted(async () => {
    const old = data.old
    const row = data.rows?.find(entry => entry.id === Number(old.item_id))
    if (errors.value.length && ((old.intent === 'transfer' && transfer) ||
        (old.intent === 'damage' && row?.damage) ||
        (data.create && old.intent === 'create') ||
        (data.create && row && ['restock', 'edit'].includes(old.intent)))) {
        open(old.intent, row, old)
        return
    }

    if (!errors.value.length || !data.create || !['restock', 'edit'].includes(old.intent)
        || !old.item_id || !old.original_breed) return

    const group = data.groups.find(entry => entry.breed === old.original_breed)
    if (!group) return

    selectedBreed.value = group.breed
    breedLoading.value = true
    try {
        breedDetail.value = await fetchDetail({ breed: group.breed })
        const batch = breedDetail.value.batches.find(entry => entry.id === Number(old.item_id))
        if (batch) open(old.intent, batch, old)
    } catch (error) {
        breedError.value = error instanceof Error ? error.message : 'Detail stok gagal dimuat.'
    } finally {
        breedLoading.value = false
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
            <div class="master-detail">
                <section class="breed-list" aria-label="Daftar rumpun straw">
                    <h2>Rumpun</h2>
                    <button
                        v-for="group in data.groups"
                        :key="group.breed"
                        class="breed-option"
                        :class="{ selected: selectedBreed === group.breed }"
                        :aria-expanded="selectedBreed === group.breed"
                        @click="selectBreed(group)"
                    >
                        <span class="line">
                            <strong>{{ group.breed }}</strong>
                            <b>{{ number(group.total_stock) }} dosis</b>
                        </span>
                        <small>{{ group.batch_count }} batch · {{ data.scope_label }}</small>
                    </button>
                    <p v-if="!data.groups.length">Rumpun tidak ditemukan.</p>
                </section>

                <section class="breed-detail" aria-live="polite">
                    <div v-if="!selectedBreed" class="empty-detail">
                        <i class="fa-solid fa-dna" aria-hidden="true"></i>
                        <h2>Pilih rumpun straw</h2>
                        <p>Pilih rumpun di sebelah kiri untuk melihat batch, saldo lokasi, dan transaksi.</p>
                    </div>
                    <p v-else-if="breedLoading" role="status">Memuat detail {{ selectedBreed }}…</p>
                    <div v-else-if="breedError" role="alert" class="error-detail">
                        <p>{{ breedError }}</p>
                        <button class="primary" @click="retrySelectedBreed">Coba lagi</button>
                    </div>
                    <template v-else-if="breedDetail">
                        <header class="detail-heading">
                            <div>
                                <p>Rumpun dipilih</p>
                                <h2>{{ breedDetail.breed }}</h2>
                            </div>
                            <strong>{{ number(data.groups.find(group => group.breed === selectedBreed)?.total_stock ?? 0) }} dosis</strong>
                        </header>

                        <section class="location-summary" aria-label="Saldo per jenis lokasi">
                            <article v-for="total in breedDetail.location_totals" :key="total.type">
                                <small>{{ locations[total.type] || total.type }}</small>
                                <strong>{{ number(total.quantity) }}</strong>
                                <small>dosis</small>
                            </article>
                        </section>

                        <div class="line section-title">
                            <h3>Batch terdaftar</h3>
                            <span>{{ breedDetail.batches.length }} batch</span>
                        </div>
                        <div v-if="!breedDetail.batches.length" class="empty-detail compact">
                            Belum ada batch master untuk rumpun ini.
                        </div>
                        <article v-for="batch in breedDetail.batches" :key="batch.id" class="batch-card">
                            <div class="batch-heading">
                                <div>
                                    <h3>{{ batch.kode_bull }} · {{ batch.kode_batch || 'Tanpa kode batch' }}</h3>
                                    <small>{{ batch.bull_name }} · {{ batch.producer || 'Produsen belum dicatat' }}</small>
                                </div>
                                <strong>{{ number(batch.scope_stock) }} dosis</strong>
                            </div>
                            <div class="batch-location-list">
                                <div v-for="location in batch.locations" :key="location.owner_key" class="line">
                                    <span>{{ location.label }}</span>
                                    <strong>{{ number(location.quantity) }} dosis</strong>
                                </div>
                                <small v-if="!batch.locations.length">Belum ada saldo pada cakupan Anda.</small>
                            </div>
                            <div class="buttons">
                                <button
                                    :aria-expanded="selectedTransaction?.key === `batch:${batch.id}`"
                                    @click="selectBatchTransactions(batch)"
                                >
                                    {{ selectedTransaction?.key === `batch:${batch.id}` ? 'Tutup transaksi' : 'Lihat transaksi' }}
                                </button>
                                <button v-if="data.create && batch.restock" class="primary" @click="open('restock', batch)">
                                    {{ data.restockLabel }}
                                </button>
                                <button v-if="data.create && batch.edit" @click="open('edit', batch)">Edit master</button>
                                <a v-if="batch.audit" :href="batch.audit">Audit master</a>
                            </div>
                        </article>

                        <article v-if="breedDetail.unmapped_balances.length" class="batch-card unmapped-card">
                            <div class="batch-heading">
                                <div>
                                    <h3>Batch belum tercatat</h3>
                                    <small>Saldo historis tidak dipasangkan ke batch tertentu.</small>
                                </div>
                                <strong>{{ number(breedDetail.unmapped_balances.reduce((sum, row) => sum + Number(row.quantity), 0)) }} dosis</strong>
                            </div>
                            <div class="batch-location-list">
                                <div v-for="balance in breedDetail.unmapped_balances" :key="balance.owner_key" class="line">
                                    <span>{{ balance.label }}</span>
                                    <strong>{{ number(balance.quantity) }} dosis</strong>
                                </div>
                            </div>
                            <button @click="selectUnmappedTransactions">
                                {{ selectedTransaction?.key === 'unmapped' ? 'Tutup transaksi' : 'Lihat transaksi belum terpetakan' }}
                            </button>
                        </article>

                        <section v-if="selectedTransaction" class="transaction-detail">
                            <header class="line">
                                <div>
                                    <small>Riwayat stok</small>
                                    <h3>{{ selectedTransaction.label }}</h3>
                                </div>
                                <span>{{ transactionRows.length }} transaksi</span>
                            </header>
                            <p v-if="transactionBusy && !transactionRows.length" role="status">Memuat transaksi…</p>
                            <p v-else-if="transactionError" role="alert">{{ transactionError }}</p>
                            <div v-else-if="!transactionRows.length" class="empty-detail compact">
                                Belum ada transaksi untuk batch ini.
                            </div>
                            <article v-for="movement in transactionRows" :key="movement.id" class="movement-row">
                                <div class="line">
                                    <strong>{{ movementNames[movement.type] || movement.type }}</strong>
                                    <time>{{ movement.when }}</time>
                                </div>
                                <p>{{ movement.from }} <span aria-hidden="true">→</span> {{ movement.to }}</p>
                                <div class="line">
                                    <small>{{ movement.performer }}</small>
                                    <b>{{ number(movement.quantity) }} dosis</b>
                                </div>
                                <small v-if="movement.pregnancy_record_id">Rekam IB #{{ movement.pregnancy_record_id }}</small>
                                <small v-if="movement.notes">{{ movement.notes }}</small>
                            </article>
                            <button v-if="transactionHasMore" :disabled="transactionBusy" @click="loadMoreTransactions">
                                {{ transactionBusy ? 'Memuat…' : 'Muat transaksi sebelumnya' }}
                            </button>
                        </section>
                    </template>
                </section>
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
        <p v-if="data.page === 'audit' && !data.rows.length">Belum ada data yang cocok.</p>

        <dialog ref="dialog" aria-labelledby="stock-title" @close="errors = []; mode = ''">
            <form v-if="mode" method="post" :action="endpoint" enctype="multipart/form-data" @submit="submit">
                <header class="line"><h2 id="stock-title">{{ actions[mode] }}</h2>
                    <button type="button" aria-label="Tutup" @click="dialog.close()">×</button>
                </header>
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="intent" :value="mode">
                <input v-if="item" type="hidden" name="item_id" :value="item.id">
                <input v-if="item" type="hidden" name="original_breed" :value="item.breed">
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
.master-detail { display:grid; grid-template-columns:minmax(240px, 320px) minmax(0, 1fr); align-items:start; gap:16px; }
.breed-list, .breed-detail { display:grid; gap:12px; min-width:0; }
.breed-list { position:sticky; top:12px; }
.breed-list > h2 { margin:0; }
.stock button.breed-option { display:grid; justify-content:stretch; gap:5px; min-height:70px; text-align:left; }
.stock button.breed-option.selected { border-color:#006b52; background:var(--primary-soft); }
.breed-option .line { width:100%; }
.breed-option small { text-align:left; }
.detail-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:18px; border:1px solid var(--border); border-radius:15px; background:var(--bg-surface); }
.detail-heading p { color:var(--text-muted); font-size:13px; }
.detail-heading h2 { font-size:22px; }
.detail-heading > strong { color:var(--primary-text); font-size:20px; font-variant-numeric:tabular-nums; }
.location-summary { display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); gap:10px; }
.location-summary article { gap:3px; padding:14px; }
.location-summary strong { font-size:21px; font-variant-numeric:tabular-nums; }
.section-title { margin-top:4px; }
.section-title h3, .batch-heading h3, .transaction-detail h3 { margin:0; font-size:16px; }
.batch-card { gap:12px; }
.batch-heading { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; }
.batch-heading > div { min-width:0; }
.batch-heading > strong { flex:none; color:var(--primary-text); font-variant-numeric:tabular-nums; }
.batch-location-list { display:grid; gap:7px; padding-top:10px; border-top:1px solid var(--border); }
.batch-location-list .line { font-size:14px; }
.buttons a { border:1px solid var(--border); background:var(--bg-surface); }
.unmapped-card { border-style:dashed; }
.transaction-detail { display:grid; gap:10px; padding-top:12px; border-top:1px solid var(--border); }
.transaction-detail > header { align-items:flex-end; }
.transaction-detail > header small { display:block; }
.movement-row { gap:7px; padding:12px; border-radius:12px; }
.movement-row time { color:var(--text-muted); font-size:12px; }
.movement-row p { font-size:14px; }
.empty-detail { display:grid; justify-items:center; align-content:center; min-height:240px; padding:24px; border:1px dashed var(--border-strong); border-radius:15px; text-align:center; color:var(--text-muted); }
.empty-detail i { color:var(--primary); font-size:24px; }
.empty-detail h2 { margin-top:10px; color:var(--text); }
.empty-detail.compact { min-height:0; }
.error-detail { display:grid; gap:10px; }
dialog { margin:auto; padding:20px; width:min(480px,94vw); max-height:90dvh; background:var(--bg-surface); color:var(--text); border:0; border-radius:18px; box-sizing:border-box; overscroll-behavior:contain; overflow:auto; }
dialog::backdrop { background:#092d2880; }
dialog header button { min-width:44px; }
@media(max-width:760px) {
    .master-detail { grid-template-columns:minmax(0,1fr); }
    .breed-list { position:static; }
    .breed-list > h2 { font-size:16px; }
    .breed-list > button { width:100%; }
    .empty-detail { min-height:140px; }
}
@media(max-width:560px) {
    dialog { margin:auto auto 0; border-radius:18px 18px 0 0; width:100%; max-width:100%; padding:18px 16px calc(18px + env(safe-area-inset-bottom)); }
    .stock nav a { padding-inline:5px; }
    .buttons > * { flex:1 0 auto; }
    .detail-heading { align-items:flex-start; flex-direction:column; }
    .location-summary { grid-template-columns:repeat(2, minmax(0, 1fr)); }
    .batch-heading { flex-direction:column; }
    .transaction-detail > header { align-items:flex-start; flex-direction:column; }
}
</style>
