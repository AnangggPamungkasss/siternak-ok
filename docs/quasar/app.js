const paths = {
 cow:'M6 9Q1 9 2 4Q4 7 8 6Q12 3 16 6Q20 7 22 4Q23 9 18 9L17 17Q17 21 12 21T7 17Z M9 10v1m6-1v1M7 17Q7 14 12 14T17 17M10 17h.1M14 17h.1',
 swap:'M3 8h17l-4-4M21 16H4l4 4',home:'M3 10l9-7 9 7v11h-6v-7H9v7H3Z',
 list:'M9 5h12M9 12h12M9 19h12M3 5h1M3 12h1M3 19h1',
 history:'M3 11a9 9 0 1 1 2 7M3 5v6h6m3-4v6l4 2',
 pin:'M12 22S4 14 4 9a8 8 0 1 1 16 0c0 5-8 13-8 13zM15 9a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
 region:'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15m6-12v15',
 schedule:'M4 5h16v16H4zM8 3v5m8-5v5M4 11h16M9 16l2 2 4-4',
 ib:'M4 4h16v16H4ZM12 8v8m-4-4h8',
 birth:'M12 21C-8 9 7-2 12 7c5-9 20 2 0 14ZM6 12h4l1-2 2 5 1-3h4',
 find:'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0zM16 16l6 6',
 next:'M9 5l7 7-7 7',close:'M5 5l14 14M19 5 5 19'
}
const regions=[
 ['Kab. Gorontalo',3470,1620,880,18],['Pohuwato',2500,1290,655,12],
 ['Boalemo',2160,1010,537,9],['Bone Bolango',1840,920,491,7],
 ['Gorontalo Utara',1610,760,385,5],['Kota Gorontalo',900,400,221,3]
]
const app=Vue.createApp({
 data:()=>({
  admin:innerWidth>=900,page:'home',filter:'all',search:'',region:-1,regions,
  actions:{ib:'IB ulang',birth:'Kelahiran',cow:'Cari sapi',history:'Riwayat'},
  filters:{all:'Semua',birth:'Kelahiran',ib:'IB ulang'},
  stages:['PKB 90 hari','Siap melahirkan','Fase melahirkan'],
  tasks:[
   ['Melati','Rahman Daud','Limboto','0016',13,'Konfirmasi kelahiran'],
   ['Sari','Ahmad Ali','Limboto','0073',13,'IB ke-2'],
   ['Bunga','Hasna Yusuf','Telaga','0051',14,'Konfirmasi kelahiran'],
   ['Bintang','Nur Musa','Tibawa','0092',15,'IB ke-3']
  ].map(([name,owner,place,num,day,action])=>({name,owner,place,id:'75.01.01.2001-SAPI-'+num,day,action,kind:action.startsWith('IB')?'ib':'birth',result:''})),
  item:null,dialog:false,date:'',result:''
 }),
 computed:{
  menu(){return this.admin?{home:'Beranda',region:'Wilayah',schedule:'Jadwal'}:{home:'Beranda',list:'Agenda',cow:'Sapi',history:'Riwayat'}},
  pending(){return this.tasks.filter(t=>!t.result)},
  history(){return this.tasks.filter(t=>t.result)},
  shown(){
   const list=this.page==='cow'?this.tasks:this.page==='history'?this.history:this.pending
   return list.filter(t=>(this.filter==='all'||this.filter===t.kind)&&[t.name,t.id,t.owner,t.place].join(' ').toLowerCase().includes(this.search.trim().toLowerCase()))
  },
  choices(){return this.item.kind==='ib'?['Limousin · LIM-9901','Bali · BAL-2102']:['Sudah melahirkan','Belum melahirkan']},
  rows(){return this.region===-1?regions:[regions[this.region]]},
  totals(){return this.region!==-1?this.rows[0]:['Provinsi Gorontalo',...[1,2,3,4].map(i=>regions.reduce((sum,r)=>sum+r[i],0))]},
  ranked(){return [...this.rows].sort((a,b)=>b[2]/b[1]-a[2]/a[1])}
 },
 methods:{
  go(k){this.page=k;this.filter='all';this.search='';window.scrollTo(0,0)},
  flip(){this.admin=!this.admin;this.go('home')},
  shortcut(k){if(k in this.filters){this.go('list');this.filter=k}else this.go(k)},
  open(t){this.item=t;this.date='2026-12-13';this.result='';this.dialog=true},
  save(){
   this.item.result=this.result+(this.item.kind==='ib'?' · '+new Date(this.date+'T12:00').toLocaleDateString('id-ID'):'')
   this.dialog=false
   this.$q.notify({message:this.item.name+' tersimpan di Riwayat',position:'top',timeout:1600})
  },
  fmt:n=>n.toLocaleString('id-ID'),
  percent:r=>(100*r[2]/r[1]).toLocaleString('id-ID',{maximumFractionDigits:1}),
  dates(r){const a=Math.ceil(r[4]/2),b=Math.floor(r[4]/3);return [a,b,r[4]-a-b]},
  showRegion(r){this.item=r;this.dialog=true},
  focusRegion(){this.region=regions.findIndex(r=>r[0]===this.item[0]);this.dialog=false;this.go('home')}
 }
})
app.component('glyph',{props:['k'],data:()=>({paths}),template:'<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path :d="paths[k]"/></svg>'})
app.use(Quasar,{config:{brand:{primary:'#006b52'}}})
app.mount('#app')
