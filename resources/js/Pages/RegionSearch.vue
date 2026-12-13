<script setup>
import { ref, watch } from 'vue'
import Glyph from './Glyph.vue'

const query = ref('')
const none = ref(false)
const groups = Array.from(document.querySelectorAll('[data-area]'), (area) => ({
    area,
    name: area.dataset.area.toLowerCase(),
    districts: Array.from(area.querySelectorAll('[data-district]'), (district) => ({
        district,
        name: district.dataset.district.toLowerCase(),
        villages: Array.from(district.querySelectorAll('.village-item'), (row) => ({
            row,
            name: row.textContent.trim().toLowerCase(),
        })),
    })),
}))
watch(query, (value) => {
    const term = value.trim().toLowerCase()
    for (const { area, name, districts } of groups) {
        const matchArea = name.includes(term)
        for (const { district, name, villages } of districts) {
            const matchDistrict = matchArea || name.includes(term)
            for (const { row, name } of villages) row.hidden = !matchDistrict && !name.includes(term)
            district.hidden = !matchDistrict && !villages.some((v) => !v.row.hidden)
        }
        area.hidden = !matchArea && !districts.some((d) => !d.district.hidden)
    }
    none.value = !groups.some((g) => !g.area.hidden)
})
</script>
<template>
    <div class="card card-pad st-filters">
        <label
            ><Glyph k="find" /><input
                v-model="query"
                type="search"
                aria-label="Cari wilayah"
                placeholder="Cari nama atau kode wilayah…"
        /></label>
        <span v-if="none" role="status">Wilayah tidak ditemukan.</span>
    </div>
</template>
