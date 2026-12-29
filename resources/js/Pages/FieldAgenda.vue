<script setup>
import { ref, watch } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import { QBtn, QDialog, QCard } from 'quasar'
import Glyph from './Glyph.vue'

const props = defineProps({ data: Object, csrf: String })
defineEmits(['go'])
const term = ref(props.data.search)
watch(
    () => props.data.search,
    (value) => (term.value = value),
)
const titles = {
    home: 'Agenda lapangan',
    schedule: 'Jadwal konfirmasi',
    ib: 'Sapi siap IB ulang',
    history: 'Riwayat IB saya',
}
const item = ref(null)
const show = ref(false)
const custom = ref(false)
const saving = ref(false)
const date = (day, options) => new Date(day + 'T12:00').toLocaleDateString('id-ID', options)
function open(row) {
    if (props.data.tab !== 'ib') {
        location.assign(row.url)
        return
    }
    item.value = row
    custom.value = !props.data.straws.length
    show.value = true
}
function search() {
    router.get(props.data.dashboard, { tab: props.data.tab, q: term.value.trim() })
}
</script>

<template>
    <main>
        <template v-if="data.tab === 'home'">
            <div class="hero" :style="{ '--hero-image': 'url(' + data.hero + ')' }">
                <p>{{ date(data.today, { dateStyle: 'full' }) }}</p>
                <h1>Halo, {{ data.name.split(' ')[0] }}!</h1>
                <div>Inseminator · Gorontalo</div>
                <p class="summary">
                    <b>{{ data.counts.schedule }}</b> jadwal kontrol · {{ data.counts.ib }} siap IB ulang
                </p>
            </div>
            <div class="shortcuts box">
                <QBtn flat no-caps :href="data.links['Input IB baru']"
                    ><i class="ib"><Glyph k="ib" /></i>IB baru</QBtn
                >
                <QBtn flat no-caps @click="$emit('go', 'ib')"
                    ><i class="birth"><Glyph k="history" /></i>IB ulang</QBtn
                >
                <QBtn flat no-caps :href="data.links['Data sapi']"
                    ><i class="cow"><Glyph k="cow" /></i>Cari sapi</QBtn
                >
                <QBtn flat no-caps :href="data.links.Konfirmasi"
                    ><i class="history"><Glyph k="schedule" /></i>Konfirmasi</QBtn
                >
            </div>
        </template>
        <div class="content">
            <div class="line">
                <component :is="data.tab === 'home' ? 'h2' : 'h1'">{{ titles[data.tab] }}</component>
                <QBtn v-if="data.tab === 'home'" no-caps flat color="primary" :href="data.links.Konfirmasi"
                    >Semua tahap<Glyph k="next"
                /></QBtn>
            </div>
            <form v-if="data.tab !== 'home'" class="search" @submit.prevent="search">
                <Glyph k="find" /><input
                    v-model="term"
                    type="search"
                    maxlength="100"
                    placeholder="Sapi, NIK sapi, peternak…"
                    aria-label="Cari sapi atau peternak"
                />
                <QBtn type="submit" flat no-caps color="primary">Cari</QBtn>
            </form>
            <div v-if="data.tab === 'home'" class="pills">
                <QBtn flat no-caps rounded class="picked" @click="$emit('go', 'schedule')"
                    >Kontrol {{ data.counts.schedule }}</QBtn
                >
                <QBtn flat no-caps rounded @click="$emit('go', 'ib')">IB ulang {{ data.counts.ib }}</QBtn>
            </div>
            <div class="box entries">
                <button v-for="t in data.items" :key="t.id" class="entry" @click="open(t)">
                    <span class="date" :class="t.date ? 'birth' : 'ib'">
                        <template v-if="t.date"
                            ><b>{{ date(t.date, { day: 'numeric' }) }}</b
                            >{{ date(t.date, { month: 'short' }) }}</template
                        >
                        <Glyph v-else k="ib" />
                    </span>
                    <span class="info">
                        <strong
                            >{{ t.name }} <small>· {{ t.owner }}</small></strong
                        >
                        <small
                            >{{ t.district }} · {{ t.label }}
                            {{ data.tab === 'history' ? t.date?.slice(0, 4) : '' }}</small
                        >
                        <small>{{ t.nik }}</small>
                    </span>
                    <Glyph k="next" />
                </button>
                <p v-if="!data.items.length" class="empty">
                    {{ data.search ? 'Tidak ada hasil pencarian.' : 'Belum ada data untuk daftar ini.' }}
                </p>
            </div>
            <div class="line pagination">
                <Link v-if="data.previous" :href="data.previous">Sebelumnya</Link>
                <Link v-if="data.next" :href="data.next">Berikutnya</Link>
            </div>
        </div>
        <QDialog v-model="show" :position="$q.screen.lt.sm ? 'bottom' : 'standard'">
            <QCard v-if="item" class="sheet">
                <div class="line">
                    <h2>IB ulang · {{ item.name }}</h2>
                    <QBtn flat round aria-label="Tutup" @click="show = false"><Glyph k="close" /></QBtn>
                </div>
                <p>{{ item.owner }} · {{ item.district }}</p>
                <a :href="item.url">{{ item.nik }}</a>
                <form method="post" :action="data.store" @submit="saving = true">
                    <input type="hidden" name="_token" :value="csrf" />
                    <input type="hidden" name="cow_id" :value="item.cow" />
                    <label
                        >Tanggal IB<input
                            type="date"
                            required
                            name="insemination_date"
                            :value="data.today"
                            :max="data.today"
                    /></label>
                    <label
                        >Sumber straw
                        <select
                            name="straw_mode"
                            :value="custom ? 'custom' : 'master'"
                            @change="custom = $event.target.value === 'custom'"
                        >
                            <option value="master" :disabled="!data.straws.length">Stok provinsi</option>
                            <option value="custom">Input manual</option>
                        </select>
                    </label>
                    <template v-if="custom">
                        <label
                            >Rumpun pejantan<select required name="straw_rumpun">
                                <option value="">Pilih rumpun…</option>
                                <option v-for="b in data.breeds" :key="b">{{ b }}</option>
                            </select></label
                        >
                        <label>Kode bull<input name="straw_kode_bull" required maxlength="120" /></label>
                        <label>Kode batch<input name="straw_kode_batch" required maxlength="120" /></label>
                    </template>
                    <label v-else
                        >Identitas pejantan
                        <select name="bull_straw_id" required>
                            <option value="">Pilih straw…</option>
                            <option v-for="s in data.straws" :key="s.id" :value="s.id">{{ s.label }}</option>
                        </select>
                    </label>
                    <section v-if="data.supply_items?.length" class="supply-usage">
                        <h3>Pemakaian barang non-IB pada pelayanan ini</h3>
                        <p>Isi jumlah barang yang dipakai. Stok inseminator akan berkurang sesuai jumlah yang dicatat.</p>
                        <label v-for="supply in data.supply_items" :key="supply.id">
                            {{ supply.name }} dipakai ({{ supply.unit }})
                            <input
                                type="number"
                                :name="`supply_usage[${supply.id}]`"
                                min="0"
                                max="1000000"
                                step="0.001"
                                value="0"
                            />
                        </label>
                    </section>
                    <QBtn type="submit" :disable="saving" color="primary" no-caps unelevated class="submit"
                        >Simpan IB ulang</QBtn
                    >
                </form>
            </QCard>
        </QDialog>
    </main>
</template>
