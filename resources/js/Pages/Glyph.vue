<script setup>
defineProps({ k: String })
const paths = {
    bell: 'M4 17h16l-2-4V9a6 6 0 0 0-12 0v4zM10 20q2 3 4 0M12 2v1',
    person: 'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21v-2a8 5 0 0 1 16 0v2Z',
    report: 'M5 3h10l4 4v14H5zM9 9h4m-4 4h6m-6 4h6',
    chart: 'M3 20h18M6 16v-5m6 5V4m6 12V8',
    calf: 'M12 21V11Q12 3 3 4q0 9 9 9Q12 5 21 6q0 9-9 9',
    straw: 'M7 3h10M8 3v14a4 4 0 0 0 8 0V3M8 11h8',
    settings:
        'M4 7h5m4 0h7M4 17h8m4 0h4M13 7a2 2 0 1 1-4 0 2 2 0 1 1 4 0ZM16 17a2 2 0 1 1-4 0 2 2 0 1 1 4 0Z',
    account: 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM6 18q6-7 12 0',

    cow: 'M6 9Q1 9 2 4Q4 7 8 6Q12 3 16 6Q20 7 22 4Q23 9 18 9L17 17Q17 21 12 21T7 17Z M9 10v1m6-1v1M7 17Q7 14 12 14T17 17M10 17h.1M14 17h.1',
    swap: 'M3 8h17l-4-4M21 16H4l4 4',
    home: 'M3 10l9-7 9 7v11h-6v-7H9v7H3Z',
    list: 'M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1',
    history: 'M3 11a9 9 0 1 1 2 7M3 5v6h6m3-4v6l4 2',
    pin: 'M12 22S4 14 4 9a8 8 0 1 1 16 0c0 5-8 13-8 13zM15 9a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
    region: 'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15m6-12v15',
    schedule: 'M4 5h16v16H4zM8 3v5m8-5v5M4 11h16M9 16l2 2 4-4',
    ib: 'M4 4h16v16H4ZM12 8v8m-4-4h8',
    birth: 'M12 21C-8 9 7-2 12 7c5-9 20 2 0 14ZM6 12h4l1-2 2 5 1-3h4',
    find: 'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0zM16 16l6 6',
    next: 'M9 5l7 7-7 7',
    close: 'M5 5l14 14M19 5 5 19',
}
</script>
<template>
    <svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.8"
        stroke-linejoin="round"
        stroke-linecap="round"
    >
        <path :d="paths[k]" />
    </svg>
</template>
