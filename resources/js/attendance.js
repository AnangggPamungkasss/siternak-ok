import { createApp } from 'vue'
import Attendance from './Pages/Attendance.vue'

const root = document.getElementById('attendance')
createApp(Attendance, JSON.parse(root.dataset.props)).mount(root)
