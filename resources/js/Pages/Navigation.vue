<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { QBtn, QCard, QDialog } from 'quasar'
import Glyph from './Glyph.vue'
import '../../css/navigation.css'

const props = defineProps({ data: Object, inertia: Boolean })
const emit = defineEmits(['go'])
const csrf = document.querySelector('meta[name="csrf-token"]').content
const opened = ref('')
const search = ref('')
const dark = ref(localStorage.getItem('theme') === 'dark')
document.documentElement.classList.toggle('dark', dark.value)
const reminders = ref([])
const onReminders = (event) => (reminders.value = event.detail)
onMounted(() => window.addEventListener('siternak:reminders', onReminders))
onUnmounted(() => window.removeEventListener('siternak:reminders', onReminders))
function theme() {
    dark.value = !dark.value
    document.documentElement.classList.toggle('dark', dark.value)
    localStorage.setItem('theme', dark.value ? 'dark' : 'light')
}
function notify(test) {
    if (test) window.SiTernakNotifier?.testMobileNotification()
    else window.SiTernakNotifier?.requestPermission()
}
const icons = {
    'Input IB baru': 'ib',
    Konfirmasi: 'schedule',
    'Data sapi': 'cow',
    Kebuntingan: 'birth',
    Pedet: 'calf',
    Peternak: 'person',
    'Master Straw': 'straw',
    'Distribusi Stok': 'swap',
    'Usulan distribusi': 'list',
    'Audit Stok': 'history',
    Rapat: 'schedule',
    Laporan: 'report',
    'Kinerja petugas': 'chart',
    Wilayah: 'region',
    Pengguna: 'person',
    'Pengaturan halaman depan': 'settings',
    'Akun saya': 'account',
    'Halaman utama': 'home',
    'Dashboard klasik': 'list',
    'Masuk akun': 'account',
}
const groups = computed(() => {
    const d = props.data
    const tabs = d.admin
        ? { home: 'Beranda', region: 'Ringkasan wilayah' }
        : d.staff
          ? { home: 'Beranda', schedule: 'Agenda', ib: 'IB ulang', history: 'Riwayat' }
          : { home: 'Dashboard' }
    const items = Object.entries(tabs).map(([key, title]) => ({
        key,
        title,
        icon: key,
        tab: true,
        url: d.dashboard + (key === 'home' ? '' : '?tab=' + key),
        active: props.inertia
            ? d.tab === key
            : !d.staff && location.pathname === new URL(d.dashboard).pathname,
    }))
    const groups = [{ name: 'Utama', items }]
    for (const [name, keys] of Object.entries({
        'Stok straw': ['Master Straw', 'Usulan distribusi', 'Distribusi Stok', 'Audit Stok'],
        Layanan: ['Input IB baru', 'Konfirmasi', 'Data sapi', 'Kebuntingan', 'Pedet', 'Peternak', 'Rapat'],
        Laporan: ['Laporan', 'Kinerja petugas'],
        Pengaturan: [
            'Wilayah',
            'Pengguna',
            'Pengaturan halaman depan',
            'Akun saya',
            'Halaman utama',
            'Dashboard klasik',
            'Masuk akun',
        ],
    })) {
        const items = keys
            .filter((k) => d.links[k])
            .map((k) => {
                const url = d.links[k]
                const path = new URL(url).pathname
                return {
                    key: k,
                    title: k,
                    icon: icons[k],
                    url,
                    active:
                        !props.inertia &&
                        (k === 'Dashboard klasik'
                            ? location.href === url
                            : location.pathname === path ||
                              (!['Master Straw', 'Distribusi Stok'].includes(k) && path !== '/' && location.pathname.startsWith(path + '/'))),
                }
            })
        if (items.length) groups.push({ name, items })
    }
    return groups
})
const mobile = computed(() => {
    const keys = props.data.admin
        ? ['home', 'Data sapi', 'Konfirmasi']
        : props.data.staff
          ? ['home', 'schedule', 'ib', 'history']
          : ['home', 'Data sapi', 'Laporan']
    const all = groups.value.flatMap((g) => g.items)
    return keys.map((key) => all.find((i) => i.key === key)).filter(Boolean)
})
function follow(event, item) {
    if (!event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && props.inertia && item.tab) {
        event.preventDefault()
        opened.value = ''
        emit('go', item.key)
    }
}
function open(panel) {
    search.value = ''
    opened.value = panel
}
const filtered = computed(() =>
    groups.value
        .map((g) => ({
            ...g,
            items: g.items.filter((i) => (g.name + ' ' + i.title).toLowerCase().includes(search.value.trim().toLowerCase())),
        }))
        .filter((g) => g.items.length),
)
</script>

<template>
    <div class="st-top">
        <a class="st-brand" :href="data.dashboard"><Glyph k="cow" />SiTernak<span>-OK</span></a>
        <small v-if="data.operator" data-operator-countdown aria-label="Sisa sesi"></small>
        <QBtn v-if="data.staff" round flat aria-label="Notifikasi" @click="open('notifications')"
            ><Glyph k="bell" /><b v-if="reminders.length" class="st-badge">{{ reminders.length }}</b></QBtn
        >
        <QBtn flat rounded no-caps class="st-toggle" @click="open('menu')"><Glyph k="list" />Menu</QBtn>
    </div>
    <nav class="st-sidebar" aria-label="Menu utama">
        <div class="st-profile">
            <b>{{ data.name.slice(0, 1) }}</b>
            <div>
                {{ data.name }}<small>{{ data.role }}</small>
            </div>
        </div>
        <template v-for="group in groups" :key="group.name">
            <div class="st-section">{{ group.name }}</div>
            <a
                v-for="item in group.items"
                :key="item.key"
                :href="item.url"
                :aria-current="item.active ? 'page' : null"
                @click="follow($event, item)"
            >
                <Glyph :k="item.icon" />{{ item.title }}
            </a>
        </template>
    </nav>
    <nav class="st-bottom" aria-label="Navigasi cepat">
        <a
            v-for="item in mobile"
            :key="item.key"
            :href="item.url"
            :aria-current="item.active ? 'page' : null"
            @click="follow($event, item)"
            ><Glyph :k="item.icon" />{{ item.title }}</a
        >
        <button type="button" @click="open('menu')"><Glyph k="list" />Menu</button>
    </nav>
    <QDialog :model-value="!!opened" @hide="opened = ''" :position="$q.screen.lt.sm ? 'bottom' : 'standard'">
        <QCard class="st-sheet">
            <div class="st-heading">
                <h2>{{ opened === 'menu' ? 'Semua menu' : 'Notifikasi' }}</h2>
                <QBtn flat round aria-label="Tutup" @click="opened = ''"><Glyph k="close" /></QBtn>
            </div>
            <template v-if="opened === 'menu'">
                <input type="search" aria-label="Cari menu" v-model="search" placeholder="Cari menu…" />
                <div v-for="group in filtered" :key="group.name">
                    <div class="st-section">{{ group.name }}</div>
                    <div class="st-grid">
                        <a
                            v-for="item in group.items"
                            :key="item.key"
                            :href="item.url"
                            :aria-current="item.active ? 'page' : null"
                            @click="follow($event, item)"
                            ><Glyph :k="item.icon" />{{ item.title }}</a
                        >
                    </div>
                </div>
                <p v-if="!filtered.length">Menu tidak ditemukan.</p>
                <div class="st-foot">
                    <QBtn flat no-caps @click="theme">{{ dark ? 'Mode terang' : 'Mode gelap' }}</QBtn>
                    <form v-if="data.logout" :action="data.logout" method="post">
                        <input type="hidden" name="_token" :value="csrf" /><QBtn
                            type="submit"
                            flat
                            no-caps
                            color="negative"
                            >Keluar akun</QBtn
                        >
                    </form>
                </div>
            </template>
            <template v-else>
                <p v-if="!reminders.length">Belum ada pengingat yang diterima.</p>
                <a
                    v-for="r in reminders"
                    :key="r.id"
                    class="st-reminder"
                    :href="r.action_url || data.links.Konfirmasi"
                >
                    <strong>{{ r.cow_name }} · {{ r.farmer_name }}</strong>
                    {{ r.milestone_label }} · {{ r.location }}
                </a>
                <a :href="data.links.Konfirmasi">Buka semua konfirmasi</a>
                <div class="st-foot">
                    <QBtn no-caps flat @click="notify(false)">Aktifkan notifikasi</QBtn>
                    <QBtn no-caps flat @click="notify(true)">Kirim uji</QBtn>
                </div>
                <form :action="data.sync" method="post">
                    <input type="hidden" name="_token" :value="csrf" /><QBtn type="submit" no-caps flat
                        >Sinkron 3 tahap</QBtn
                    >
                </form>
            </template>
        </QCard>
    </QDialog>
</template>
