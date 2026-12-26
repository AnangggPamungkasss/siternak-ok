<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
    pickerId: { type: String, required: true },
    inputName: { type: String, default: 'roles[]' },
    options: { type: Array, required: true },
    initialRoles: { type: Array, default: () => [] },
})

const root = ref(null)
const open = ref(false)
const selectedRoles = ref([...props.initialRoles])

function setRoles(roles) {
    selectedRoles.value = Array.isArray(roles) ? [...roles] : []
}

function toggleRole(role) {
    selectedRoles.value = selectedRoles.value.includes(role)
        ? selectedRoles.value.filter((selected) => selected !== role)
        : [...selectedRoles.value, role]
}

function removeRole(role) {
    selectedRoles.value = selectedRoles.value.filter((selected) => selected !== role)
}

function handleRoleUpdate(event) {
    if (event.detail?.pickerId === props.pickerId) {
        setRoles(event.detail.roles)
    }
}

function closeOnOutsideClick(event) {
    if (root.value && !root.value.contains(event.target)) {
        open.value = false
    }
}

onMounted(() => {
    window.addEventListener('user-role-picker:set', handleRoleUpdate)
    document.addEventListener('click', closeOnOutsideClick)
})

onBeforeUnmount(() => {
    window.removeEventListener('user-role-picker:set', handleRoleUpdate)
    document.removeEventListener('click', closeOnOutsideClick)
})
</script>

<template>
    <div ref="root" class="user-role-picker">
        <div class="user-role-picker-control">
            <div class="user-role-picker-chips">
                <span v-for="role in selectedRoles" :key="role" class="user-role-picker-chip">
                    {{ options.find((option) => option.value === role)?.label ?? role }}
                    <button
                        type="button"
                        :aria-label="`Hapus role ${options.find((option) => option.value === role)?.label ?? role}`"
                        @click="removeRole(role)"
                    >
                        &times;
                    </button>
                </span>
                <span v-if="selectedRoles.length === 0" class="user-role-picker-placeholder">
                    Pilih satu atau beberapa role
                </span>
            </div>
            <button
                type="button"
                class="user-role-picker-toggle"
                aria-label="Buka pilihan role"
                aria-haspopup="true"
                :aria-expanded="open"
                @click="open = !open"
            >
                <span aria-hidden="true">{{ open ? '▴' : '▾' }}</span>
            </button>
        </div>

        <div v-if="open" class="user-role-picker-options" role="group" aria-label="Pilihan role">
            <label v-for="option in options" :key="option.value" class="user-role-picker-option">
                <input
                    type="checkbox"
                    :value="option.value"
                    :checked="selectedRoles.includes(option.value)"
                    @change="toggleRole(option.value)"
                >
                <span>{{ option.label }}</span>
            </label>
        </div>

        <input
            v-for="role in selectedRoles"
            :key="`form-${role}`"
            type="hidden"
            :name="inputName"
            :value="role"
        >
    </div>
</template>

<style scoped>
.user-role-picker {
    position: relative;
}

.user-role-picker-control {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 46px;
    padding: 5px 8px;
    border: 1px solid var(--border-strong);
    border-radius: 12px;
    background: var(--st-paper);
}

.user-role-picker-chips {
    display: flex;
    flex: 1;
    flex-wrap: wrap;
    gap: 5px;
    min-width: 0;
}

.user-role-picker-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 8px;
    border-radius: 5px;
    background: #1681e8;
    color: #fff;
    font-size: 13px;
    line-height: 1.4;
}

.user-role-picker-chip button,
.user-role-picker-toggle {
    border: 0;
    cursor: pointer;
    color: inherit;
}

.user-role-picker-chip button {
    padding: 0;
    background: transparent;
    font-size: 16px;
    line-height: 1;
}

.user-role-picker-toggle {
    flex: none;
    min-width: 28px;
    background: transparent;
    color: var(--st-ink);
}

.user-role-picker-placeholder {
    align-self: center;
    color: var(--st-muted);
    font-size: 14px;
}

.user-role-picker-options {
    position: absolute;
    z-index: 30;
    top: calc(100% + 4px);
    right: 0;
    left: 0;
    max-height: 220px;
    overflow-y: auto;
    border: 1px solid var(--border-strong);
    border-radius: 8px;
    background: var(--st-paper);
    box-shadow: 0 8px 24px rgb(23 52 42 / 16%);
}

.user-role-picker-option {
    display: flex;
    align-items: center;
    gap: 9px;
    min-height: 42px;
    padding: 8px 12px;
    cursor: pointer;
    color: var(--st-ink);
}

.user-role-picker-option:hover {
    background: var(--st-active);
}
</style>
