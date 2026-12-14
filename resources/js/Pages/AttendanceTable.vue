<script setup>
defineProps({ participants: Array, showActivity: Boolean })
</script>

<template>
    <div class="scroll">
        <table>
            <thead><tr><th>No.</th><th v-if="showActivity">Kegiatan</th><th>Nama</th><th>Kabupaten/Kota</th><th>NIP</th><th>Tanda tangan</th></tr></thead>
            <tbody>
                <tr v-for="(row, index) in participants" :key="row.id">
                    <td>{{ index + 1 }}</td><td v-if="showActivity">{{ row.nama_kegiatan }}</td>
                    <td>{{ row.nama }}</td><td>{{ row.kabupaten }}</td><td class="nip">{{ row.nip }}</td>
                    <td>
                        <svg viewBox="0 0 900 360" fill="none" stroke="#152842" stroke-width="5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline v-for="(line, i) in row.strokes" :key="i" :points="line.flat().join(' ')" />
                        </svg>
                        <small v-if="row.waktu_ttd">{{ row.waktu_ttd }}</small>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
.scroll { min-width: 0; overflow-x: auto }
table { border-collapse: collapse; width: 100%; font-size: .9rem }
td, th { text-align: left; padding: 8px; border: 1px solid #cbd5e1; overflow-wrap: anywhere }
.nip { white-space: nowrap }
svg { display: block; width: 145px; background: white }
small { display: block; margin-top: 6px; font-variant-numeric: tabular-nums }
@media print {
    .scroll { overflow: visible }
    tr { break-inside: avoid }
    table { font-size: 10pt }
    svg { width: 32mm }
}
</style>
