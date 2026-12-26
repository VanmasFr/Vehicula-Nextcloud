<script setup>
import { createApp, ref, computed, onMounted, nextTick, h } from 'vue'
import axios from '@nextcloud/axios'
import { generateUrl, imagePath } from '@nextcloud/router'
import { strings, languages, fallbackLanguage } from './strings.js'
import packageInfo from '../package.json'
import { exportTables } from './export.js'
import { pdf } from './reports.js'
import {
	LayoutDashboard,
	CarFront,
	Car,
	Truck,
    Tractor,
	BusFront,
	Bike,
	Wrench,
	CalendarDays,
	FolderOpen,
	Images,
	Wallet,
	ChartNoAxesCombined,
	Users,
	Settings,
	Search,
	Plus,
	Bell,
	TriangleAlert,
	CheckCircle2,
	ArrowRight,
	ArrowLeft,
	LayoutGrid,
	List,
	Info,
	History,
	Menu,
	X,
	Pencil,
	Trash2,
	Upload,
	Download,
	FileText,
	ChevronRight,
	ChevronLeft,
	ClipboardCheck,
	User,
	MapPin,
	Fuel,
	RefreshCw,
	ShieldCheck,
	Check,
	Camera,
	Eye,
	CalendarCheck,
	FileChartColumn,
	Layers,
	LoaderCircle,
	Droplet,
	Battery,
	Disc,
	ScanSearch,
	Heart, Github, Newspaper, ExternalLink, ArrowRightLeft, Columns3,
} from 'lucide-vue-next'
const appVersion = packageInfo.version
const icons = {
	donations: Heart,
	releases: Newspaper,
	dashboard: LayoutDashboard,
	vehicles: CarFront,
	vehicle: CarFront,
	car: Car,
	van: BusFront,
	truck: Truck,
	motorcycle: Bike,
	tasks: Wrench,
	task: Wrench,
	calendar: CalendarDays,
	documents: FolderOpen,
	document: FileText,
	photos: Images,
	photo: Camera,
	costs: Wallet,
	expense: Wallet,
	reports: ChartNoAxesCombined,
	users: Users,
	settings: Settings,
	info: Info,
	history: History,
	booking: CalendarCheck,
	issue: TriangleAlert,
	grant: User,
	monthly: FileChartColumn,
	financial: Wallet,
	summary: CarFront,
	expiry: ShieldCheck,
	oil: Droplet,
	inspection: ScanSearch,
	repair: Wrench,
	tires: Disc,
	battery: Battery,
	service: ClipboardCheck,
}
icons.bike=Bike;icons.scooter=({size})=>h('svg',{viewBox:'0 0 24 24',width:size,height:size,fill:'none',stroke:'currentColor','stroke-width':2,'stroke-linecap':'round'},[h('circle',{cx:5,cy:18,r:2.5}),h('circle',{cx:19,cy:18,r:2.5}),h('path',{d:'M7.5 18H13L17 11M19 18L15 4H11'})]);icons.bus=BusFront;icons.tractor=Tractor
const Icon = ({ name, size = 18 }) => h(icons[name] || FileText, { size, 'aria-hidden': true })
const endpoint = generateUrl('/apps/vehicula/api')
const api = (path) => endpoint + '/' + path
const state = ref(null),
	settings = computed(() => state.value?.settings || {}),
	lang = computed(() => settings.value.language || 'en')
const t = (k) => strings[k]?.[languages.indexOf(lang.value)] || strings[k]?.[languages.indexOf(fallbackLanguage)] || ofKind('vtype').find(v=>v.id===k)?.title || k
function languageName(code) {
	try { return new Intl.DisplayNames([lang.value], { type: 'language' }).of(code) || code } catch { return code }
}
const entries = computed(() => state.value?.entries || [])
const byId = computed(() => Object.fromEntries(entries.value.map((r) => [r.id, r])))
const get = (id) => byId.value[id] || {}
const ofKind = (k) => entries.value.filter((x) => x.kind === k)
const vehicles = computed(() => ofKind('vehicle').sort((a, b) => a.plate.localeCompare(b.plate)))
const admin = computed(() => state.value?.role === 'admin'),
	manage = computed(() => admin.value || state.value?.role === 'manager')
const can=p=>state.value?.permissions?.includes(p) || (p.endsWith('.write')&&(state.value?.permissions?.includes(p.replace('.write','.create'))||state.value?.permissions?.includes(p.replace('.write','.update')))) || false
const preferences=ref(null), preferenceSaving=ref(false)
async function savePreferences(){
	if (preferenceSaving.value) return
	preferenceSaving.value=true
	try{await axios.post(api('preferences'),{value:preferences.value});await load();toast('saved')}catch(e){fail(e)}finally{preferenceSaving.value=false}
}
const fleetChoice=ref(''), fleetName=ref('')
const transferOpen=ref(false), destination=ref('')
const destinations=computed(()=>state.value.workspace.fleets.filter(f=>f.owned && f.id!==state.value.workspace.selected))
async function transferVehicle() {
	if (busy.value || loading.value || !destination.value) return
	const {id:key,rev} = vehicle.value
	const target = destination.value
	busy.value = true
	error.value = ''
	try {
		await axios.post(api('transfer'), {key,rev,destination:target})
		transferOpen.value = false
		fleetChoice.value = target
		await switchFleet()
		if (state.value.workspace.selected===target && get(key).id) {
			show(get(key))
			toast('transferred')
		}
	} catch(e) { fail(e) } finally { busy.value = false }
}
async function switchFleet(){const target=new URL(location.href);target.searchParams.set('fleet',fleetChoice.value);history.replaceState(null,'',target);exportSelection.value=[];axios.defaults.headers.common['X-Vehicula-Fleet']=fleetChoice.value;await refresh();go('dashboard')}
async function workspaceAction(action,value){try{const {data}=await axios.post(api('workspace'),{action,value});if(data.id)fleetChoice.value=data.id;await switchFleet();fleetName.value=''}catch(e){fail(e)}}
const write = computed(() => (state.value?.permissions||[]).some(p=>p.endsWith('.create')))
const pages = {
	dashboard: 'overview',
	vehicles: 'fleet',
	tasks: 'planning',
	calendar: 'calendar',
	documents: 'library',
	photos: 'gallery',
	costs: 'finance',
	reports: 'pdf',
	users: 'permissions',
	settings: 'configuration',
    donations:'community',
    releases:'changes',
	alerts: 'recentAlerts',
}
const nav = computed(() => [
	['navigation', ['dashboard', 'vehicles', 'tasks', 'calendar']],
	['management', ['documents', 'photos', 'costs', ...(can('export')?['reports']:[]),'releases','donations']],
	['administration', admin.value?['users','settings']:['settings']],
])
const tabs = ['info', 'history', 'tasks', 'photos', 'documents', 'costs']
const current = ref('dashboard'),
	vid = ref(''),
	tab = ref('info'),
	detail = computed(() => current.value === 'detail'),
	section = computed(() => (detail.value ? tab.value : current.value))
const vehicle = computed(() => get(vid.value)),
	query = ref(''),
	mobile = ref(false),
	grid = ref(true),
	grouped = ref(false)
const filter = ref('all'),
	selected = ref(''),
	category = ref(''),
	scroll = ref()
const name = (v) => [v.make, v.model].filter(Boolean).join(' ')
const label = (v) => [v.plate, name(v)].filter(Boolean).join(' · ')
const title = (r) => r.kind==='booking' ? (r.borrowerName || (state.value?.members||[]).find(m=>m.uid===r.borrower)?.name || '') + (r.title?' · '+r.title:'') : r.title || t(r.type || r.kind)
const initials = (s) =>
	s
		?.trim()
		.split(/\s+/)
		.slice(0, 2)
		.map((p) => p[0])
		.join('')
		.toUpperCase()
const searchResults = computed(() =>
	vehicles.value.filter((v) =>
		[label(v), v.vin, v.owner, v.location].join(' ').toLowerCase().includes(query.value.toLowerCase().trim()),
	),
)
const cleanFilters = () => {
	resetCalendar()
	transferOpen.value = false
	filter.value = 'all'
	selected.value = ''
	category.value = ''
	query.value = ''
	mobile.value = false
}
function route() {
	const [key, id, part] = location.hash.substring(1).split('/')
	current.value =
		key === 'detail' && get(id).kind === 'vehicle'
			? 'detail'
			: Object.hasOwn(pages, key) && (key!=='users' || admin.value)
				? key
				: 'dashboard'
	vid.value = detail.value ? id : ''
	tab.value = tabs.includes(part) ? part : 'info'
	cleanFilters()
	if (scroll.value) scroll.value.scrollTop = 0
	if (current.value === 'settings') draft.value = clone(settings.value)
}
function go(key, id = '', part = '') {
	const hash = [key, id, part].filter(Boolean).join('/')
	if (location.hash !== '#' + hash) history.pushState(null, '', '#' + hash)
	route()
}
const show = (v, part = 'info') => go('detail', v.id, part)
const now = ref(new Date())
const today = computed(() =>
	new Intl.DateTimeFormat('sv-SE', {
		timeZone: settings.value.zone || 'Europe/Paris',
		year: 'numeric',
		month: '2-digit',
		day: '2-digit',
	}).format(now.value),
)
const pad = (n) => String(n).padStart(2, '0')
const day = (x) => new Date(x + 'T12:00:00Z')
const iso = (d) => d.toISOString().slice(0, 10)
const shift = (ym, n) => {
	let d = day(ym.slice(0, 7) + '-01')
	d.setUTCMonth(d.getUTCMonth() + n)
	return iso(d).slice(0, 7)
}
const days = (d) => Math.round((day(d) - day(today.value)) / 86400000)
const fmt = (x, options = { dateStyle: 'medium' }) =>
	x ? day(x).toLocaleDateString(lang.value, { ...options, timeZone: 'UTC' }) : '—'
const monthName = (ym, long = true) =>
	fmt(ym + '-01', long ? { month: 'long', year: 'numeric' } : { month: 'short' })
const stamp = (at) =>
	at
		? new Date(at * 1000).toLocaleString(lang.value, {
				timeZone: settings.value.zone,
				dateStyle: 'short',
				timeStyle: 'short',
			})
		: '—'
const num = (x, d = 0) => Number(x || 0).toLocaleString(lang.value, { maximumFractionDigits: d })
const money = (x, d = 2) => num(x, d) + ' €'
const year = ref(''),
	month = ref(''),
	from = ref(''),
	to = ref('')
const dialog = ref(),
	modal = ref(''),
	draft = ref({}),
	busy = ref(false),
	error = ref(''),
	notice = ref(''),
	loading = ref(false)
const clone = (x) => JSON.parse(JSON.stringify(x))
let timer
function toast(k) {
	clearTimeout(timer)
	notice.value = t(k)
	timer = setTimeout(() => (notice.value = ''), 3200)
}
function fail(e) {
	error.value = t(e.response?.status === 413 ? 'tooBig' : e.response?.data?.error || 'error')
}
async function load(initial = false) {
	let data;try{data=(await axios.get(api('fleet'))).data}catch(e){if(e.response?.status!==403)throw e;delete axios.defaults.headers.common['X-Vehicula-Fleet'];const target=new URL(location.href);target.searchParams.delete('fleet');history.replaceState(null,'',target);data=(await axios.get(api('fleet'))).data}
	if (!data.me) throw Error()
	state.value = data
    preferences.value=(await axios.post(api('preferences'))).data
    fleetChoice.value=data.workspace.selected || ''
    axios.defaults.headers.common['X-Vehicula-Fleet']=fleetChoice.value
	now.value = new Date()
	if (initial) {
		restoreColumns(data.me.uid)
		year.value = today.value.slice(0, 4)
		month.value = today.value.slice(0, 7)
		from.value = year.value + '-01-01'
		to.value = year.value + '-12-31'
		route()
	}
	if (detail.value && !get(vid.value).id) go('vehicles')
}
async function refresh() {
	if (loading.value) return
	loading.value = true
	error.value = ''
	try {
		await load(!state.value)
		route()
	} catch (e) {
		fail(e)
	} finally {
		loading.value = false
	}
}
onMounted(() => {
    const fleet=new URLSearchParams(location.search).get('fleet');if(fleet)axios.defaults.headers.common['X-Vehicula-Fleet']=fleet;
	refresh()
	window.addEventListener('popstate', () => {
		close()
		route()
	})
	setInterval(() => (now.value = new Date()), 60000)
})
const types = computed(()=>['car', 'van', 'truck', 'motorcycle',...ofKind('vtype').map(v=>v.id)]),
	statuses = ['active', 'inRepair', 'inactive','sold'],
	ops = ['oil', 'inspection', 'service', 'repair', 'tires', 'battery', 'other'],
	categories = ['preventive', 'corrective', 'inspection'],
	progress = ['todo', 'planned', 'progress', 'done'],
	docTypes = [
		'manual',
		'registration',
		'insurance',
		'inspection',
		'invoice','quote','expenseNote','purchase','sale',
		'warranty',
		'leasing',
		'accident',
		'other',
	],
	photoTypes = ['general', 'damage', 'before', 'after']
const cars = computed(() => vehicles.value.filter((v) => ['all', v.type, v.status].includes(filter.value)))
const applies = (r) => !(vid.value || selected.value) || r.vehicle === (vid.value || selected.value)
const pending = (r) => r.status !== 'done'
const late = (r) =>
	pending(r) &&
	r.kind !== 'issue' &&
	r.kind !== 'booking' &&
	((r.date && days(r.date) < 0) ||
		(r.threshold !== undefined && r.threshold !== '' && +get(r.vehicle).mileage >= +r.threshold))
const urgent = (r) => pending(r) && (late(r) || r.priority === 'high')
const sortTasks = (a, b) =>
	Number(pending(b)) - Number(pending(a)) ||
	Number(!!late(b)) - Number(!!late(a)) ||
	Number(urgent(b)) - Number(urgent(a)) ||
	(a.date || 'z').localeCompare(b.date || 'z')
const tasks = computed(() => ofKind('task').sort(sortTasks))
const scheduled = computed(() => tasks.value.filter(r=>pending(r)&&get(r.vehicle).status!=='sold'))
const overdue = computed(() => scheduled.value.filter(late))
const issues = computed(() => ofKind('issue').sort(sortTasks))
const notifications = computed(() =>
	[
		...scheduled.value.filter((r) => urgent(r) || (r.date && days(r.date) <= +settings.value.reminder)),
		...vehicles.value
			.filter((v) => v.status!=='sold' && v.expiry && days(v.expiry) <= +settings.value.reminder)
			.map((v) => ({ kind: 'expiry', vehicle: v.id, id: v.id, date: v.expiry })),
		...issues.value.filter(pending),
        ...ofKind('booking').filter(r=>r.borrower===state.value.me.uid&&r.end>=today.value&&days(r.date)<=+settings.value.reminder),
        ...(can('budget')?budgetAlerts.value:[]),
	].sort(sortTasks),
)
const events = computed(() =>
	ofKind('event')
		.filter(applies)
		.sort((a, b) => b.at - a.at),
)
const upcoming = (v) => scheduled.value.find((r) => r.vehicle === v.id)
const limit = (r) => (r.threshold !== undefined && r.threshold !== '' ? num(r.threshold) + ' km' : '')
const due = (r) => [r.date ? fmt(r.date) : '', limit(r)].filter(Boolean).join(' · ') || '—'
const relative = (r) =>
	late(r)
		? t('late')
		: r.date
			? new Intl.RelativeTimeFormat(lang.value, { numeric: 'auto' }).format(days(r.date), 'day')
			: limit(r)
const tone = (r) =>
	late(r) || r.priority === 'high'
		? 'red'
		: r.status === 'done'
			? 'green'
			: r.kind === 'booking'
				? 'purple'
				: r.kind === 'expiry' || r.type === 'inspection'
					? 'orange'
					: 'blue'
const taskFilters = ['all', 'urgent', 'upcoming', 'done', 'preventive', 'corrective', 'issue']
function matches(r, f) {
	return (
		f === 'all' ||
		(f === 'urgent' && urgent(r)) ||
		(f === 'done' && !pending(r)) ||
		(f === 'upcoming' && pending(r) && !urgent(r)) ||
		r.category === f ||
		r.kind === f
	)
}
const opsList = computed(() => [...tasks.value, ...issues.value].filter(applies).sort(sortTasks))
const filteredTasks = computed(() => opsList.value.filter((r) => matches(r, filter.value)))
const groups = computed(() =>
	grouped.value && !detail.value
		? vehicles.value
				.map((v) => ({ v, rows: filteredTasks.value.filter((r) => r.vehicle === v.id) }))
				.filter((g) => g.rows.length)
		: [{ rows: filteredTasks.value }],
)
const files = computed(() =>
	ofKind(section.value === 'photos' ? 'photo' : 'document')
		.filter(applies)
		.filter((r) => !category.value || r.type === category.value)
		.sort((a, b) => b.at - a.at),
)
const url = (r) => api('files/' + r.id)
const cash = computed(() =>
	[
		...ofKind('expense'),
		...tasks.value.filter((r) => !pending(r) && r.cost !== '').map((r) => ({ ...r, date: r.finished })),
	].sort((a, b) => b.date.localeCompare(a.date)),
)
const sum = (rows) => rows.reduce((s, r) => s + Math.round(+r.cost * 100), 0) / 100
const period = computed(() => cash.value.filter((r) => validPeriod.value&&r.date>=from.value&&r.date<=to.value))
const personal = computed(() => period.value.filter(applies))
const periodMonths=computed(()=>validPeriod.value?Math.max(1,(+to.value.slice(0,4)-+from.value.slice(0,4))*12+(+to.value.slice(5,7)-+from.value.slice(5,7))+1):1)
const years = computed(() =>
	[...new Set([today.value.slice(0, 4), ...cash.value.map((r) => r.date.slice(0, 4))])].sort().reverse(),
)
const expenses = (rows) =>
	vehicles.value.map((v) => {
		const list = rows.filter((r) => r.vehicle === v.id)
		return { v, amounts: categories.map((c) => sum(list.filter((r) => r.category === c))), total: sum(list) }
	})
const costs = computed(() => expenses(period.value))
const chart = computed(() =>
	Array.from({ length: 6 }, (_, i) => {
		const ym = shift(today.value, i - 5),
			rs = cash.value.filter((r) => r.date.startsWith(ym))
		return {
			ym,
			values: [
				sum(rs.filter((r) => r.category !== 'corrective')),
				sum(rs.filter((r) => r.category === 'corrective')),
			],
		}
	}),
)
const maxBar = computed(() => Math.max(...chart.value.flatMap((b) => b.values)))
const stats = computed(() => {
	const ym = today.value.slice(0, 7),
		q = shift(ym, -((+ym.slice(5) - 1) % 3))
	const qsum = (n) =>
		sum(cash.value.filter((r) => r.date >= shift(q, n) + '-01' && r.date < shift(q, n + 3) + '-01'))
	const active = vehicles.value.filter((v) => v.status === 'active')
	const added = new Map(
		ofKind('event')
			.filter((e) => e.source === 'vehicle' && e.action === 'created')
			.map((e) => [e.vehicle, e.at]),
	)
	const repairs = vehicles.value.filter(
		(v) => v.status === 'inRepair' || tasks.value.some((r) => r.vehicle === v.id && r.status === 'progress'),
	)
	return [
		[
			CarFront,
			active.length,
			'activeCount',
			'+' +
				active.filter((v) => new Date((added.get(v.id) || 0) * 1000).toISOString().startsWith(ym)).length +
				' ' +
				t('thisMonth'),
			'blue',
		],
		[
			Wrench,
			repairs.length,
			'inMaintenance',
			issues.value.filter(pending).length + ' · ' + t('issue'),
			'red',
		],
		[
			CheckCircle2,
			tasks.value.filter((r) => !pending(r) && r.finished.startsWith(ym)).length,
			'monthCount',
			scheduled.value.filter((r) => !urgent(r)).length + ' · ' + t('upcoming'),
			'green',
		],
		[Wallet, money(qsum(0)), 'quarter', money(qsum(-3)) + ' · ' + t('previous'), 'purple'],
	]
})
const columnSets = {
	tasks: ['priority','type','vehicle','deadline','finished','assignee','status','actions'],
	documents: ['document','vehicle','type','date','size','actions'],
	costs: ['vehicle', ...categories, 'total','budget'],
	users: ['account','role','scope','status','actions'],
	vehicles: ['year','fuel','location','task'],
}
const fixedColumn = { tasks:'type', documents:'document', costs:'vehicle', users:'account' }
const availableColumns = computed(() => (columnSets[section.value] || []).filter(k => {
	if (k === 'budget') return can('budget')
	if (k === 'vehicle' && section.value === 'tasks') return !detail.value && !grouped.value
	return true
}))
const hiddenColumns = ref({})
function setHidden(keys) {
	hiddenColumns.value[section.value] = keys
	try { localStorage.setItem('vehicula:columns:'+state.value.me.uid, JSON.stringify(hiddenColumns.value)) }
	catch { /* Storage may be disabled; keep the session choices. */ }
}
function restoreColumns(uid) {
	try {
		const saved = JSON.parse(localStorage.getItem('vehicula:columns:'+uid) || '{}')
		for (const key of Object.keys(columnSets)) if (Array.isArray(saved[key])) hiddenColumns.value[key] = saved[key]
	} catch { hiddenColumns.value = {} }
}
const visibleColumn = k => availableColumns.value.includes(k) &&
	(k === fixedColumn[section.value] || !hiddenColumns.value[section.value]?.includes(k))
const headers = computed(() => availableColumns.value.filter(visibleColumn))
const ColumnPicker = () => h('details', {class:'v-columns'}, [
	h('summary', [h(Columns3,{size:16}), ' '+t('columns')]),
	h('div',{class:'v-row'},[
		...availableColumns.value.filter(k=>k!==fixedColumn[section.value]).map(k=>h('label',{class:'v-check',key:k},[
			h('input',{type:'checkbox',checked:visibleColumn(k),onChange:e=>{
				const hidden = new Set(hiddenColumns.value[section.value])
				if (e.target.checked) hidden.delete(k); else hidden.add(k)
				setHidden([...hidden])
			}}), t(k),
		])),
		h('button',{type:'button',onClick:()=>setHidden([])},t('reset')),
	]),
])

const legend = {task:'blue', urgent:'red', inspection:'orange', expiry:'orange', booking:'purple', done:'green'}
const excluded = ref([]), borrowerFilter = ref(''), creatorFilter = ref('')
function resetCalendar() {
	excluded.value = []
	borrowerFilter.value = creatorFilter.value = selected.value = ''
}
function toggleCategory(key) {
	excluded.value = excluded.value.includes(key) ? excluded.value.filter(k=>k!==key) : [...excluded.value,key]
}
const bookings = computed(()=>ofKind('booking'))
const borrowers = computed(()=>[...new Map(bookings.value.map(r=>[r.borrower || '-',r.borrowerName || t('unknownPerson')]))].sort((a,b)=>a[1].localeCompare(b[1])))
const creators = computed(()=>[...new Set(bookings.value.map(r=>r.createdBy || t('unknownPerson')))].sort((a,b)=>a.localeCompare(b)))
const agenda = computed(() => {
	const items = []
	// Keep the source record intact so editing a completion never changes its deadline.
	function addEvent(record, date, category) {
		if (!date || !applies(record) || excluded.value.includes(category)) return
		if (date.slice(0,7)>month.value || (record.end || date).slice(0,7)<month.value) return
		const completed = category==='done'
		items.push({ record, date, end:record.end, key:record.id+':'+category, color:legend[category],
			text:(completed?t('done')+' · ':'')+title(record), when:completed?fmt(date):due(record) })
	}
	for (const r of bookings.value) {
		if (borrowerFilter.value && (r.borrower || '-')!==borrowerFilter.value) continue
		if (creatorFilter.value && (r.createdBy || t('unknownPerson'))!==creatorFilter.value) continue
		addEvent(r,r.date,'booking')
	}
	if (!borrowerFilter.value && !creatorFilter.value) {
		for (const r of tasks.value) {
			const finished = !pending(r) && r.finished
			if (finished) addEvent(r,finished,'done')
			if (r.date!==finished) addEvent(r,r.date,urgent(r)?'urgent':r.type==='inspection'?'inspection':'task')
		}
		for (const r of issues.value) if (!pending(r)) addEvent(r,r.finished,'done')
		for (const v of vehicles.value) if (v.expiry) addEvent({kind:'expiry',vehicle:v.id,id:v.id,date:v.expiry},v.expiry,'expiry')
	}
	return items.sort((a,b)=>a.date.localeCompare(b.date))
})
const calendar = computed(() => {
	const start = day(month.value + '-01'),
		offset = (start.getUTCDay() + 6) % 7
	const last = new Date(Date.UTC(start.getUTCFullYear(), start.getUTCMonth() + 1, 0)).getUTCDate()
	return Array.from({ length: Math.ceil((last + offset) / 7) * 7 }, (_, i) => {
		let n = i - offset + 1,
			d = month.value + '-' + pad(n)
		return n > 0 && n <= last
			? { n, d, items: agenda.value.filter((r) => r.date <= d && (r.end || r.date) >= d) }
			: null
	})
})
const fields = {
	vehicle: [
		'plate',
		'type',
		'make',
		'model',
		'year',
		'fuel',
		'mileage',
		'status',
		'soldDate',
        'vin',
		'color',
		'body',
		'acquired',
		'owner',
		'location',
		'consumption',
		'insurance',
		'expiry',
		'purchase',
		'valuation',
		'budget',
		'notes',
	],
	task: [
		'vehicle',
		'type',
		'title',
		'category',
		'priority',
		'status',
		'date',
		'threshold',
		'estimate',
		'assignee',
		'finished',
		'reading',
		'cost',
		'notes',
	],
	issue: ['vehicle', 'type', 'priority', 'status', 'date', 'finished', 'notes'],
	booking: ['vehicle', 'borrower','title', 'date', 'end', 'notes'],
	expense: ['vehicle', 'title', 'date', 'category', 'cost', 'notes'],
	document: ['vehicle', 'type', 'title', 'related', 'notes'],
	photo: ['vehicle', 'type', 'title', 'related', 'notes'],
	grant: ['email'],
	role:['title'],
    vtype:['title','icon'],
    settings: ['organization', 'zone', 'language', 'budget', 'reminder', 'limit', 'email'],
}
const amounts = ['purchase', 'valuation', 'budget', 'estimate', 'cost'],
	numbers = ['year', 'mileage', 'reading', 'threshold', 'consumption', ...amounts],
	dates = ['date', 'end', 'acquired', 'expiry', 'finished','soldDate']
const required = (k) =>
	['vehicle', 'plate', 'make', 'model', 'borrower','soldDate','email'].includes(k) ||
	(k === 'title' && ['expense','role','vtype'].includes(draft.value.kind)) ||
	(k === 'cost' && draft.value.kind === 'expense') ||
	(k === 'notes' && draft.value.kind === 'issue') ||
	(['date', 'end'].includes(k) && draft.value.kind !== 'task')
const inputType = (k) =>
	numbers.includes(k) ? 'number' : dates.includes(k) ? 'date' : k === 'email' ? 'email' : 'text'
const attachments = ref([]),
	step = ref(''),
	taskDocumentInput = ref(),
	taskDocumentType = ref('invoice')
const options = computed(() => {
	const r = draft.value
	return {
        icon:['car','van','truck','motorcycle','bike','scooter','bus','tractor'],
        borrower:r.kind==='booking'&&r.id&&!formWrite.value?[[r.borrower,r.borrowerName]]:(state.value.members||[]).filter(m=> (!m.scope.length||m.scope.includes(r.vehicle))&&(can('reserveOthers')||m.uid===state.value.me.uid)).map(m=>[m.uid,m.uid===state.value.me.uid?t('me'):m.name]),
		type: {
			vehicle: types.value,
			task: ops,
			issue: ['mechanical', 'electronic', 'bodywork', 'other'],
			photo: photoTypes,
			document: docTypes,
		}[r.kind],
		fuel: ['diesel', 'petrol', 'electric', 'hybrid', 'other'],
		status: r.kind === 'vehicle' ? statuses : progress,
		category: categories,
		priority: ['high', 'medium', 'low'],
		vehicle: vehicles.value.filter(v=>r.kind!=='booking'||r.id||v.status!=='sold').map((v) => [v.id, label(v)]),
		related: entries.value
			.filter((x) => x.vehicle === r.vehicle && ['task', 'issue', 'expense'].includes(x.kind))
			.map((x) => [x.id, title(x) + ' · ' + due(x)]),
	}
})
const relatedFiles = computed(() => {
	if (!draft.value.id) return []
	return entries.value
		.filter((file) => file.related === draft.value.id && ['document', 'photo'].includes(file.kind))
		.sort((a, b) => (b.at || 0) - (a.at || 0))
})
const formFields = computed(() =>
	(fields[draft.value.kind] || []).filter(k=>k!=='email'||!draft.value.id).filter(k=>k!=='soldDate'||draft.value.status==='sold').filter(k=>k!=='budget'||can('budget')).filter(
		(k) =>
			!['finished', 'cost', 'reading'].includes(k) ||
			!['task','issue'].includes(draft.value.kind) ||
			draft.value.status === 'done',
	),
)
const locked = k => (!!draft.value.id&&['uid','vehicle'].includes(k)) || !formWrite.value
const formWrite=computed(()=>draft.value.kind==='booking'&&draft.value.id&&draft.value.borrower!==state.value.me.uid&&!can('reserveOthers')?false:['grant','role','vtype','settings'].includes(draft.value.kind)?admin.value:can(draft.value.kind+(draft.value.id?'.update':'.create')))
const attachmentType=ref('invoice')
async function fileAction(action,version=-1){if(busy.value)return;busy.value=true;try{await axios.post(api('file-action'),{key:draft.value.id,rev:draft.value.rev,action,version});await load();draft.value=clone(get(draft.value.id));toast('saved')}catch(e){fail(e)}finally{busy.value=false}}
function replaceFile(){open('form',draft.value)}
const oil = () => Array.from({ length: 7 }, (_, i) => ({ label: t('check' + (i + 1)), done: false }))
function changeField(k) {
	const r = draft.value
	if (k === 'type' && r.kind === 'task') {
		r.category = r.type === 'inspection' ? 'inspection' : r.type === 'repair' ? 'corrective' : 'preventive'
		if (r.type === 'oil' && !r.checks.length) r.checks = oil()
		else if (r.type !== 'oil' && JSON.stringify(r.checks) === JSON.stringify(oil())) r.checks = []
	}
	if (k === 'vehicle') {r.related = '';if(r.kind==='booking'&&!options.value.borrower.some(([id])=>id===r.borrower))r.borrower=state.value.me.uid}
	if (k === 'status' && ['task','issue'].includes(r.kind) && r.status === 'done') r.finished ||= today.value
	if (k === 'date' && r.kind === 'booking' && r.end < r.date) r.end = r.date
}
const addStep = () => {
	if (step.value.trim()) {
		draft.value.checks.push({ label: step.value.trim(), done: false })
		step.value = ''
	}
}
function close() {
    if(document.fullscreenElement) document.exitFullscreen().catch(()=>{})
	if (busy.value) return
	modal.value = ''
	error.value = ''
	dialog.value?.close()
	attachments.value = []

	if (current.value === 'settings') draft.value = clone(settings.value)
}
function open(mode, r = {}) {
    if(busy.value)return
	error.value = ''
	draft.value = clone(r)
	modal.value = mode
	attachments.value = []
	step.value = ''
	taskDocumentType.value = 'invoice'
	nextTick(() => {
		dialog.value.showModal()
		dialog.value.scrollTop = 0
	})
}
function add(kind, overrides = {}) {
	const list = {
		vehicle: { type: 'car', fuel: 'diesel', status: 'active', mileage: 0 },
		task: {
			type: 'service',
			category: 'preventive',
			priority: 'medium',
			status: 'planned',
			checks: [],
			date: '',
		},
		issue: { type: 'mechanical', priority: 'medium', status: 'todo' },
		booking: { end: today.value,borrower:state.value.me.uid },
		expense: { category: 'preventive' },
		photo: { type: 'general', related: '' },
		document: { type: 'manual', related: '' },
		grant: { roles:[], scope: [], email: '' },role:{permissions:[]},vtype:{icon:'car'},
	}
	if (!vehicles.value.length && !['vehicle', 'grant','role','vtype'].includes(kind))
		return can('vehicle.create') ? add('vehicle') : toast('empty')
	open('form', {
		kind,
		vehicle: vid.value || selected.value || (vehicles.value.length === 1 ? vehicles.value[0].id : ''),
		date: today.value,
		...list[kind],
		...overrides,
	})

}
function edit(r) {
	if(r.kind==='budget'){if(r.vehicle)show(get(r.vehicle),'costs');else go('costs');return}
    if (r.kind === 'expiry') return show(get(r.vehicle))
	if (['photo', 'document'].includes(r.kind)) return view(r)
	open('form', r)
}
async function setCover(r){try{await axios.post(api('file-action'),{key:r.id,rev:r.rev,action:'cover'});await load()}catch(e){fail(e)}}
async function fullscreen(){try{await dialog.value.querySelector('.v-pad').requestFullscreen()}catch(e){error.value=t('error')}}
function permissionLabel(p){const [k,a]=p.split('.');return a?t(k)+' · '+t(a):t(p)}
function view(r) {
	open('view', r)
}
function selectFiles(list) {
	attachments.value = Array.from(list).slice(0, draft.value.kind === 'document' || (draft.value.kind === 'photo' && draft.value.id) ? 1 : undefined)
	error.value = attachments.value.some((f) => !f.size || f.size > +settings.value.limit * 1048576)
		? t('tooBig')
		: ''
}
function chooseTaskDocuments() {
	taskDocumentInput.value?.click()
}
function selectTaskDocuments(list) {
	attachments.value.push(...Array.from(list))
	error.value = attachments.value.some((f) => !f.size || f.size > +settings.value.limit * 1048576)
		? t('tooBig')
		: ''
	if (taskDocumentInput.value) taskDocumentInput.value.value = ''
}
async function save() {
	if (busy.value || (modal.value==='form'&&!formWrite.value)) return
	error.value = ''
	busy.value = true
	const r = draft.value
	const created = !r.id
	if (modal.value === 'remove') attachments.value = []
	try {
		if (attachments.value.some((f) => !f.size || f.size > +settings.value.limit * 1048576)) {
			error.value = t('tooBig')
			return
		}
		if (['issue', 'photo'].includes(r.kind) && attachments.value.some((f) => !/[.](jpe?g|png|gif|webp)$/i.test(f.name))) {
			error.value = t('fileType')
			return
		}
		let id = r.id
		if (modal.value === 'remove') {
			await axios.delete(api('entries/' + r.id), { params: { rev: r.rev } })
		} else {
			if (r.kind === 'task') addStep()
			if (!['document', 'photo'].includes(r.kind)) {
				const { data } = await axios.post(api('entries'), { item: r })
				id = data.id
				if (!id) throw Error()
				if (attachments.value.length) {
					r.id = id
					r.rev = (r.rev || 0) + 1
				}
			} else if (!attachments.value.length) {
				error.value = t('fileError')
				return
			}
			while (attachments.value.length) {
				const data = new FormData()
				data.append(
					'metadata',
					JSON.stringify(
						r.kind === 'task' ? { kind: 'document', vehicle: r.vehicle, type: taskDocumentType.value, related: id } : r.kind === 'issue' ? { kind: 'photo', vehicle: r.vehicle, type: 'damage', related: id } : r.kind==='expense'?{kind:'document',vehicle:r.vehicle,type:attachmentType.value,related:id}:r,
					),
				)
				data.append('attachment', attachments.value[0])
				await axios.post(api('files'), data)
				attachments.value.shift()
			}
		}
		await load()
		busy.value = false
		close()
		if (r.kind === 'vehicle' && created) show(get(id))
		if (created && !detail.value && r.kind !== 'vehicle') cleanFilters()
		if (created && r.kind === 'booking' && current.value === 'calendar') month.value = r.date.slice(0, 7)
		if (created && r.kind === 'expense' && current.value === 'costs') year.value = r.date.slice(0, 4)
		if (current.value === 'settings') draft.value = clone(settings.value)
		toast('saved')
	} catch (e) {
		fail(e)
	} finally {
		busy.value = false
	}
}
const canDelete = (r) =>
    (can(r.kind+'.delete')||(['grant','role','vtype'].includes(r.kind)&&admin.value)) &&
	r.id &&
	!r.native &&
	r.kind !== 'settings' &&
	!(r.kind === 'grant' && r.uid === state.value.me.uid)
async function costExport(format){
 if(!can('export')||!validPeriod.value)return
 try{const rows=detail.value?personal.value:period.value;await exportTables(format,[{name:t('costs'),rows:[['date','vehicle','category','title','cost'].map(t),...rows.map(r=>[r.date,label(get(r.vehicle)),t(r.category),title(r),+r.cost])]}])}catch(e){fail(e)}
}

const exportKinds=ref(['task','issue','booking','expense','event','document','photo'])
const includeTasks=ref(true), exportSelection=ref([]), exportFormat=ref('xlsx'), includeFiles=ref(true)
const validDay=d=>/^\d{4}-\d{2}-\d{2}$/.test(d)&&!Number.isNaN(day(d).getTime())&&iso(day(d))===d
const validPeriod=computed(()=>validDay(from.value)&&validDay(to.value)&&from.value<=to.value)
function preset(period){from.value=period==='month'?today.value.slice(0,7)+'-01':today.value.slice(0,4)+'-01-01';to.value=period==='month'?iso(new Date(Date.UTC(+today.value.slice(0,4),+today.value.slice(5,7),0))):today.value.slice(0,4)+'-12-31'}
async function report(format){try{
 if(!can('export')||!validPeriod.value)return
 const rows=cash.value.filter(r=>r.date>=from.value&&r.date<=to.value)
 const tables=[{name:t('vehicles'),rows:[['plate','make','model','status','mileage'].map(t),...vehicles.value.map(v=>[v.plate,v.make,v.model,t(v.status),+v.mileage])]},{name:t('costs'),rows:[['vehicle',...categories,'total',...(can('budget')?['budget']:[])].map(t),...expenses(rows).map(a=>[label(a.v),...a.amounts,a.total,...(can('budget')?[a.v.budget||'']:[])])]},{name:t('expense'),rows:[['date','vehicle','category','title','cost'].map(t),...rows.map(r=>[r.date,label(get(r.vehicle)),t(r.category),title(r),+r.cost])]}]
 tables.push({name:t('issues'),rows:[['vehicle','date','title','priority','status'].map(t),...issues.value.filter(r=>r.date>=from.value&&r.date<=to.value).map(r=>[label(get(r.vehicle)),r.date,title(r),t(r.priority),t(r.status)])]},{name:t('calendar'),rows:[['vehicle','borrower','date','end','title'].map(t),...ofKind('booking').filter(r=>r.end>=from.value&&r.date<=to.value).map(r=>[label(get(r.vehicle)),r.borrowerName,r.date,r.end,r.title])]})
 if(includeTasks.value)tables.push({name:t('tasks'),rows:[['vehicle','task','date','status','assignee'].map(t),...tasks.value.filter(r=>(r.finished||r.date)>=from.value&&(r.finished||r.date)<=to.value).map(r=>[label(get(r.vehicle)),title(r),r.finished||r.date,t(r.status),r.assignee])]})
 if(format==='pdf')pdf(t('reports'),from.value+' — '+to.value,tables.map(t=>[t.rows[0],t.rows.slice(1)]),'report');else await exportTables(format,tables)
}catch(e){fail(e)}}
async function exportVehicles(){try{
 const ids=exportSelection.value;if(!ids.length||!can('export'))return
 const data=entries.value.filter(r=>(ids.includes(r.id)||ids.includes(r.vehicle))&&(r.kind==='vehicle'||exportKinds.value.includes(r.kind)))
 const tables=[];for(const kind of ['vehicle','task','issue','booking','expense','event','document','photo']){
 const rows=data.filter(r=>r.kind===kind);if(!rows.length)continue
 const keys=[...new Set(rows.flatMap(r=>Object.keys(r)))].filter(k=>!['rev','fleet','versions','kind'].includes(k))
 tables.push({name:t(kind),rows:[keys.map(t),...rows.map(r=>keys.map(k=>Array.isArray(r[k])?JSON.stringify(r[k]):['status','type','category','priority','fuel','action','source'].includes(k)?t(r[k]??''):['at','createdAt'].includes(k)?stamp(r[k]):r[k]??''))]})}
 const files=includeFiles.value?data.filter(r=>['photo','document'].includes(r.kind)).map(r=>({name:r.id+'-'+r.filename.replace(/[^\p{L}\p{N}._-]/gu,'_'),load:()=>axios.get(url(r)+'?download=1',{responseType:'arraybuffer'})})):[]
 await exportTables(exportFormat.value,tables,files,data)
}catch(e){fail(e)}}
const annualSpend=v=>v?+(state.value?.budgetUsage?.[v.id]||0):Object.values(state.value?.budgetUsage||{}).reduce((a,b)=>a+(+b),0)
const budgetTone=(amount,budget)=>!+budget?'':amount>=+budget?'red ink':amount>=+budget*.8?'orange ink':''
const budgetAlerts=computed(()=>[{id:'global',budget:settings.value.budget},...vehicles.value].filter(v=>+v.budget&&annualSpend(v.id==='global'?null:v)>=+v.budget*.8).map(v=>({id:'budget-'+v.id,kind:'budget',vehicle:v.id==='global'?'':v.id,title:t('budget')+' '+today.value.slice(0,4),notes:money(annualSpend(v.id==='global'?null:v))+' / '+money(v.budget),priority:annualSpend(v.id==='global'?null:v)>=+v.budget?'high':'medium'})))
</script>
<template>
	<div class="v-shell" :lang="lang">
		<div v-if="!state" class="v-empty">
			<LoaderCircle v-if="loading" class="spin" /><template v-else
				>{{ error }}<button @click="refresh"><RefreshCw />{{ t('refresh') }}</button></template
			>
		</div>
		<template v-else>
			<button v-if="mobile" class="v-shade" :aria-label="t('close')" @click="mobile = false"></button>
			<aside :class="{ revealed: mobile }">
				<button class="v-brand" @click="go('dashboard')">
					<span><img :src="imagePath('vehicula','app.svg')" width="26" height="26" alt=""></span>
					<div>
						Vehicula<small>{{ settings.organization || t('tagline') }}</small>
					</div>
				</button>
				<div class="v-pad"><label>{{t('fleet')}}<select v-model="fleetChoice" :disabled="loading" @change="switchFleet"><option v-for="f in state.workspace.fleets" :value="f.id">{{f.name}}</option></select></label><form @submit.prevent="workspaceAction('create',fleetName)"><input v-model="fleetName" :placeholder="t('newFleet')" required maxlength="250"><button>{{t('create')}}</button></form><button v-for="i in state.workspace.invitations" @click="workspaceAction('accept',i.invitation)">{{t('accept')}} · {{i.name}}</button></div><nav id="app-navigation-vehicula" :aria-label="t('navigation')">
					<div v-for="[group, links] in nav" :key="group">
						<div class="v-caption">{{ t(group) }}</div>
						<button
							v-for="k in links"
							:key="k"
							:class="{ selected: current === k || (detail && k === 'vehicles') }"
							@click="go(k)"
						>
							<Icon :name="k" />{{ t(k) }}<b v-if="k === 'tasks' && overdue.length">{{ overdue.length }}</b>
						</button>
					</div>
				</nav>
				<div class="v-account">
					<strong>{{ initials(state.me.name) }}</strong>
					<div>
						{{ state.me.name }}<small>{{ state.role==='none'?t('newFleet'):t(state.role) }}</small>
					</div>
					<button :title="t('refresh')" @click="refresh"><RefreshCw :class="{ spin: loading }" /></button>
				</div>
			</aside>
			<div class="v-main">
				<header>
					<button class="v-mobile" :aria-label="t('navigation')" @click="mobile = true"><Menu /></button>
					<div class="v-heading">
						<h1>{{ detail ? name(vehicle) : t(current) }}</h1>
						<small>{{
							detail ? vehicle.plate : current === 'calendar' ? monthName(month) : t(pages[current])
						}}</small>
					</div>
					<div class="v-search" @keydown.esc="query = ''">
						<Search /><input
							v-model="query"
							type="search"
							:placeholder="t('search')"
							:aria-label="t('search')"
							@keydown.enter="searchResults.length && show(searchResults[0])"
						/>
						<div v-if="query" class="v-results">
							<button v-for="v in searchResults" :key="v.id" @click="show(v)">{{ label(v) }}</button
							><span v-if="!searchResults.length">{{ t('empty') }}</span>
						</div>
					</div>
					<button
						class="v-month"
						@click="
							month = today.slice(0, 7);
							go('calendar')
						"
					>
						<CalendarDays />{{ monthName(today.slice(0, 7)) }}
					</button>
					<button v-if="write" class="primary v-quick" :aria-label="t('add')" @click="open('quick')">
						<Plus /><span>{{ t('add') }}</span>
					</button>
					<button class="v-bell" :title="t('alerts')" @click="go('alerts')">
						<Bell /><i v-if="notifications.length"></i>
					</button>
				</header>
				<div ref="scroll" id="app-content-vehicula" role="main" class="v-body">
                    <article v-if="state.role==='none' && current==='dashboard'">
                        <h2>{{t('firstFleet')}}</h2>
                        <form class="v-row" @submit.prevent="workspaceAction('create',fleetName)">
                            <label>{{t('newFleet')}}<input required v-model="fleetName" maxlength="250"></label>
                            <button class="primary">{{t('create')}}</button>
                        </form>
                        <button v-for="i in state.workspace.invitations" :key="i.id" @click="workspaceAction('accept',i.invitation)">{{t('accept')}} · {{i.name}}</button>
                    </article>
					<div v-if="!modal && error" class="v-banner red">
						{{ error }}<button @click="refresh">{{ t('refresh') }}</button>
					</div>
					<div
						v-if="!vehicles.length && can('vehicle.create') && ['dashboard', 'vehicles'].includes(current)"
						class="v-welcome"
					>
						<span class="v-logo"><CarFront :size="36" /></span>
						<div>
							<h2>{{ t('welcome') }}</h2>
							<p>{{ t('start') }}</p>
						</div>
						<button class="primary" @click="add('vehicle')"><Plus />{{ t('newvehicle') }}</button>
					</div>
					<template v-if="current === 'dashboard' && state.role!=='none'">
						<div v-if="overdue.length" class="v-banner red">
							<TriangleAlert /><strong>{{ overdue.length }} {{ t(overdue.length > 1 ? 'lateMany' : 'lateText') }}</strong
							><button
								@click="
									go('tasks');
									filter = 'urgent'
								"
							>
								{{ t('view') }} <ArrowRight />
							</button>
						</div>
						<div class="v-stats">
							<article v-for="[icon, value, text, hint, color] in stats" :key="text" :class="color">
								<component :is="icon" /><strong>{{ value }}</strong
								><span>{{ t(text) }}</span
								><small>{{ hint }}</small>
							</article>
						</div>
						<div class="v-cols">
							<article>
								<div class="v-row">
									<h3>{{ t('next') }}</h3>
									<button class="link" @click="go('tasks')">{{ t('viewAll') }} <ArrowRight /></button>
								</div>
								<button
									v-for="r in scheduled.slice(0, 4)"
									:key="r.id"
									class="v-item"
									:class="tone(r)"
									@click="edit(r)"
								>
									<i><Icon :name="r.type" /></i>
									<div>
										{{ title(r) }}<small>{{ label(get(r.vehicle)) }}</small>
									</div>
									<b>{{ relative(r) }}</b>
								</button>
								<div v-if="!scheduled.length" class="v-empty">
									<CalendarCheck />{{ t('noTask')
									}}<button v-if="can('task.create') && vehicles.length" @click="add('task')">
										<Plus />{{ t('newtask') }}
									</button>
								</div>
							</article>
							<article>
								<h3>{{ t('chart') }}</h3>
								<div class="v-chart">
									<span v-if="!maxBar">{{ t('noData') }}</span>
									<div v-for="b in chart" :key="b.ym">
										<div>
											<i
												v-for="(n, i) in b.values"
												:key="i"
												:class="i ? 'red' : 'blue'"
												:style="{ height: (maxBar ? (n / maxBar) * 100 : 0) + '%' }"
												:title="t(categories[i]) + ' · ' + money(n)"
											></i>
										</div>
										<small>{{ monthName(b.ym, false) }}</small>
									</div>
								</div>
								<div class="v-legend">
									<span class="blue">{{ t('preventive') }} / {{ t('inspection') }}</span
									><span class="red">{{ t('corrective') }}</span>
								</div>
							</article>
						</div>
					</template>
					<div
						v-if="['dashboard', 'alerts'].includes(current)"
						:class="{ 'v-cols': current === 'dashboard' }"
					>
						<article>
							<div class="v-row">
								<h3>{{ t('recentAlerts') }}</h3>
								<button
									v-if="current !== 'alerts' && notifications.length > 4"
									class="link"
									@click="go('alerts')"
								>
									{{ t('viewAll') }}
								</button>
							</div>
							<button
								v-for="r in notifications.slice(0, current === 'alerts' ? undefined : 4)"
								:key="r.id"
								class="v-item alert"
								:class="tone(r)"
								@click="edit(r)"
							>
								<TriangleAlert />
								<div>
									<strong>{{ title(r) }} · {{ get(r.vehicle).plate || settings.organization }}</strong
									><small>{{ ['issue','budget'].includes(r.kind) ? r.notes : due(r) }}</small>
								</div>
								<ChevronRight />
							</button>
							<div v-if="!notifications.length" class="v-empty"><ShieldCheck />{{ t('noAlerts') }}</div>
						</article>
						<article v-if="current === 'dashboard' && state.role!=='none'">
							<h3>{{ t('activity') }}</h3>
							<button
								v-for="e in events.slice(0, 4)"
								:key="e.id"
								class="v-item activity"
								@click="show(get(e.vehicle), 'history')"
							>
								<div>
									<small>{{ stamp(e.at) }}</small
									><strong>{{ t(e.action) }} · {{ e.title || t(e.type || e.source) }}</strong
									><small>{{ label(get(e.vehicle)) }} · {{ e.author }}</small>
								</div>
							</button>
							<div v-if="!events.length" class="v-empty"><History />{{ t('noActivity') }}</div>
						</article>
					</div>
					<template v-if="current === 'vehicles'"><details v-if="can('export')"><summary>{{t('exportVehicles')}}</summary><label class="v-check" v-for="v in vehicles"><input type="checkbox" v-model="exportSelection" :value="v.id">{{label(v)}}</label><label class="v-check" v-for="k in ['task','issue','booking','expense','event','document','photo']"><input type="checkbox" v-model="exportKinds" :value="k">{{t(k)}}</label><select v-model="exportFormat"><option v-for="f in ['csv','xlsx','ods','html','json']">{{f}}</option></select><label class="v-check"><input type="checkbox" v-model="includeFiles">{{t('includeFiles')}}</label><button :disabled="!exportSelection.length" @click="exportVehicles">{{t('export')}}</button></details>
						<div class="v-row">
							<h2>
								{{ t('vehicles') }} <small>({{ vehicles.length }})</small>
							</h2>
							<button :class="{ pressed: grid }" @click="grid = true"><LayoutGrid />{{ t('grid') }}</button
							><button :class="{ pressed: !grid }" @click="grid = false"><List />{{ t('list') }}</button>
							<button v-if="can('vehicle.create') && vehicles.length" class="primary" @click="add('vehicle')">
								<Plus />{{ t('newvehicle') }}
							</button>
						</div>
						<div class="v-filters">
							<button
								v-for="k in ['all', ...statuses, ...types]"
								:key="k"
								:class="{ primary: filter === k }"
								@click="filter = k"
							>
								<Icon v-if="types.includes(k)" :name="k" />{{ t(k) }}
								<span v-if="!types.includes(k)"
									>({{ k === 'all' ? vehicles.length : vehicles.filter((v) => v.status === k).length }})</span
								>
							</button>
						</div>
						<ColumnPicker v-if="!grid"/>
						<div v-if="cars.length" :class="grid ? 'v-cards' : 'v-list'">
							<button v-for="v in cars" :key="v.id" class="v-car" @click="show(v)">
								<div class="v-illustration">
									<img v-if="get(v.cover).id" :src="url(get(v.cover))" :alt="label(v)" class="v-cover"><Icon v-else :name="ofKind('vtype').find(t=>t.id===v.type)?.icon||v.type" :size="68" /><span
										class="v-pill"
										:class="{
											green: v.status === 'active',
											orange: v.status === 'inRepair',
											red: v.status === 'inactive',
										}"
										>{{ t(v.status) }}</span
									>
								</div>
								<div class="v-carinfo">
									<b class="v-plate">{{ v.plate }}</b>
									<h3>{{ name(v) }}</h3>
									<div class="v-meta">
										<span v-if="v.year && (grid || visibleColumn('year'))"><CalendarDays />{{ v.year }}</span
										><span v-if="grid || visibleColumn('fuel')"><Fuel />{{ t(v.fuel) }}</span
										><span v-if="v.location && (grid || visibleColumn('location'))"><MapPin />{{ v.location }}</span>
									</div>
								</div>
								<div v-if="grid || visibleColumn('task')" class="v-progress" :class="upcoming(v) ? tone(upcoming(v)) : 'green'">
									<small>{{ upcoming(v) ? title(upcoming(v)) : t('task') }}</small
									><b>{{ upcoming(v) ? relative(upcoming(v)) : t('current') }}</b>
									<i
										><span
											:style="{
												width:
													(upcoming(v) && +upcoming(v).threshold
														? Math.min(100, (v.mileage / upcoming(v).threshold) * 100)
														: upcoming(v)?.date
															? Math.min(100, Math.max(4, 100 - days(upcoming(v).date) / 3.65))
															: 100) + '%',
											}"
										></span
									></i>
								</div>
							</button>
						</div>
						<div v-else-if="vehicles.length || !manage" class="v-empty">{{ t('empty') }}</div>
					</template>
					<template v-if="detail">
						<div class="v-row">
							<button @click="go('vehicles')"><ArrowLeft />{{ t('back') }}</button><span class="spacer"></span>
							<button v-if="settings.owner===state.me.uid && destinations.length" :disabled="loading || busy" :aria-expanded="transferOpen" @click="destination=''; transferOpen=!transferOpen"><ArrowRightLeft/>{{t('transfer')}}</button>
							<button v-if="can('vehicle.update')" @click="edit(vehicle)"><Pencil />{{ t('edit') }}</button>
						</div>
						<article v-if="transferOpen">
							<h3>{{label(vehicle)}} · {{settings.organization}}</h3>
							<p>{{t('transferWarning')}}</p>
							<form class="v-row" @submit.prevent="transferVehicle">
								<label>{{t('destination')}}<select v-model="destination" required :disabled="busy">
									<option value="" disabled>—</option>
									<option v-for="f in destinations" :key="f.id" :value="f.id">{{f.name}}</option>
								</select></label>
								<button type="button" :disabled="busy" @click="transferOpen=false">{{t('cancel')}}</button>
								<button class="primary" :disabled="!destination || busy || loading">{{t('confirmTransfer')}}</button>
							</form>
						</article>
						<article class="v-detail">
							<button v-if="get(vehicle.cover).id" class="v-detail-photo" @click="view(get(vehicle.cover))">
								<img :src="url(get(vehicle.cover))" :alt="label(vehicle)">
							</button>
							<div v-else class="v-illustration"><Icon :name="ofKind('vtype').find(t=>t.id===vehicle.type)?.icon||vehicle.type" :size="54" /></div>
							<div class="spacer">
								<b class="v-plate">{{ vehicle.plate }}</b>
								<h2>{{ name(vehicle) }}</h2>
								<div class="v-filters">
									<span
										v-for="s in [
											t(vehicle.status),
											t(vehicle.type),
											t(vehicle.fuel),
											vehicle.year,
											vehicle.owner,
										].filter(Boolean)"
										:key="s"
										>{{ s }}</span
									>
								</div>
							</div>
							<div>
								<h2>{{ num(vehicle.mileage) }} km</h2>
								<small>{{ t('mileage') }}</small
								><button
									v-if="upcoming(vehicle)"
									class="link"
									:class="tone(upcoming(vehicle))"
									@click="edit(upcoming(vehicle))"
								>
									{{ title(upcoming(vehicle)) }} · {{ relative(upcoming(vehicle)) }}
								</button>
								<div v-if="write" class="v-row">
									<button v-if="can('task.create')" class="primary" @click="add('task')"><Plus />{{ t('task') }}</button
									><button v-if="can('issue.create')" @click="add('issue')"><TriangleAlert />{{ t('newissue') }}</button>
								</div>
							</div>
						</article>
						<div class="v-tabs">
							<button v-for="k in tabs" :key="k" :class="{ pressed: tab === k }" @click="show(vehicle, k)">
								<Icon :name="k" />{{ t(k) }}
							</button>
						</div>
						<div v-if="tab === 'info'" class="v-info">
							<div v-for="k in fields.vehicle.filter(k=>k!=='budget'||can('budget'))" :key="k">
								<small>{{ t(k) }}</small
								>{{
									vehicle[k] !== ''
										? amounts.includes(k)
											? money(vehicle[k])
											: dates.includes(k)
												? fmt(vehicle[k])
												: k === 'mileage'
													? num(vehicle[k]) + ' km'
													: ['fuel', 'type', 'status'].includes(k)
														? t(vehicle[k])
														: vehicle[k]
										: '—'
								}}
							</div>
						</div>
						<article v-if="tab === 'history'">
							<div v-for="e in events" :key="e.id" class="v-event">
								<Icon :name="e.source" />
								<div>
									<small>{{ stamp(e.at) }} · {{ e.author }} · {{ num(e.reading) }} km</small>
									<h3>{{ t(e.action) }} · {{ e.title || t(e.type || e.source) }}</h3>
									<p>{{ e.notes }}</p>
									<b v-if="e.cost != null && e.cost !== ''">{{ money(e.cost) }}</b>
									<button
										v-for="file in entries.filter((f) => f.related === e.target)"
										:key="file.id"
										class="link"
										@click="view(file)"
									>
										<Icon :name="file.kind" />{{ file.title }}
									</button>
								</div>
								<button v-if="get(e.target).id && e.source !== 'vehicle'" @click="edit(get(e.target))">
									{{ t('view') }}
								</button>
							</div>
						</article>
					</template>
					<div v-if="['tasks', 'calendar', 'documents', 'photos'].includes(section)" class="v-row">
						<h2>
							{{ t(section === 'tasks' ? 'planning' : section === 'photos' ? 'gallery' : section) }}
							<span v-if="section === 'calendar'"> · {{ monthName(month) }}</span>
						</h2>
						<template v-if="section === 'calendar'"
							><button :aria-label="monthName(shift(month, -1))" @click="month = shift(month, -1)">
								<ChevronLeft /></button
							><button @click="month = today.slice(0, 7)">{{ t('today') }}</button
							><button :aria-label="monthName(shift(month, 1))" @click="month = shift(month, 1)">
								<ChevronRight /></button
						></template>
						<template v-if="write && vehicles.length">
							<button v-if="section === 'tasks' && !detail && can('issue.create')" @click="add('issue')">
								<TriangleAlert />{{ t('newissue') }}
							</button>
							<button
								v-if="can(({tasks:'task',calendar:'booking',photos:'photo',documents:'document'}[section])+'.create')"
								class="primary"
								@click="
									add({ tasks: 'task', calendar: 'booking', photos: 'photo', documents: 'document' }[section])
								"
							>
								<Plus />{{
									t(
										'new' +
											{ tasks: 'task', calendar: 'booking', photos: 'photo', documents: 'document' }[section],
									)
								}}
							</button>
						</template>
					</div>
					<div v-if="section === 'tasks'" class="v-filters">
						<button v-for="f in taskFilters" :key="f" :class="{ primary: f === filter }" @click="filter = f">
							{{ t(f) }} ({{ opsList.filter((r) => matches(r, f)).length }})
						</button>
					</div>
					<div
						v-if="
							['tasks', 'calendar', 'documents', 'photos'].includes(section) &&
							(!detail || ['photos', 'documents'].includes(section))
						"
						class="v-row"
					>
						<select v-if="!detail" v-model="selected" :aria-label="t('vehicle')">
							<option value="">{{ t('allVehicles') }}</option>
							<option v-for="v in vehicles" :key="v.id" :value="v.id">{{ label(v) }}</option>
						</select>
						<template v-if="section==='calendar'">
							<select v-model="borrowerFilter" :aria-label="t('borrower')">
								<option value="">{{ t('allBorrowers') }}</option>
								<option v-for="[uid,person] in borrowers" :value="uid" :key="uid">{{person}}</option>
							</select>
							<select v-model="creatorFilter" :aria-label="t('bookedBy')">
								<option value="">{{ t('allCreators') }}</option>
								<option v-for="person in creators" :key="person">{{person}}</option>
							</select>
							<button v-if="selected || borrowerFilter || creatorFilter || excluded.length" @click="resetCalendar">{{t('reset')}}</button>
						</template>
						<select
							v-if="['documents', 'photos'].includes(section)"
							v-model="category"
							:aria-label="t('type')"
						>
							<option value="">{{ t('allTypes') }}</option>
							<option v-for="k in section === 'photos' ? photoTypes : docTypes" :key="k" :value="k">
								{{ t(k) }}
							</option>
						</select>
						<button v-if="section === 'tasks'" :class="{ pressed: grouped }" @click="grouped = !grouped">
							<Layers />{{ t('group') }}
						</button>
					</div>
					<ColumnPicker v-if="['tasks','documents'].includes(section)" :key="section"/>
					<template v-if="section === 'tasks'">
						<div v-if="!filteredTasks.length" class="v-empty"><Wrench />{{ t('empty') }}</div>
						<template v-for="group in groups" :key="group.v?.id || 'all'">
							<div v-if="group.rows.length" class="v-table">
								<h3 v-if="group.v">{{ label(group.v) }} · {{ group.rows.length }}</h3>
								<table>
									<thead>
										<tr>
											<th v-for="k in headers" :key="k">{{t(k)}}</th>
										</tr>
									</thead>
									<tbody>
										<tr v-for="r in group.rows" :key="r.id">
											<td v-if="visibleColumn('priority')">
												<span
													class="v-pill"
													:class="r.priority === 'high' ? 'red' : r.priority === 'medium' ? 'orange' : 'blue'"
													>{{ t(r.priority) }}</span
												>
											</td>
											<td>
												<button class="link" @click="edit(r)">
													<Icon :name="r.kind === 'issue' ? 'issue' : r.type" />{{ title(r) }}</button
												><small v-if="r.kind === 'issue'">{{ r.notes.slice(0, 64) }}</small
												><small v-else-if="r.checks.length"
													>{{ t('checks') }} · {{ r.checks.filter((c) => c.done).length }}/{{
														r.checks.length
													}}</small
												>
											</td>
											<td v-if="visibleColumn('vehicle')">
												<button class="link" @click="show(get(r.vehicle))">{{ get(r.vehicle).plate }}</button
												><small>{{ name(get(r.vehicle)) }}</small>
											</td>
											<td v-if="visibleColumn('deadline')">
												{{ due(r) }}<small v-if="late(r)" class="red ink">{{ t('late') }}</small>
											</td>
											<td v-if="visibleColumn('finished')">{{ r.finished ? fmt(r.finished) : '—' }}</td>
											<td v-if="visibleColumn('assignee')">{{ r.assignee || '—' }}</td>
											<td v-if="visibleColumn('status')">
												<span class="v-pill" :class="tone(r)">{{ t(r.status) }}</span>
											</td>
											<td v-if="visibleColumn('actions')">
												<button @click="edit(r)">{{ t('view') }}</button>
											</td>
										</tr>
									</tbody>
								</table>
							</div>
						</template>
					</template>
					<template v-if="section === 'calendar'">
						<div class="v-legend" role="group" :aria-label="t('legend')">
							<button v-for="(color,k) in legend" :key="k" :class="color" :aria-pressed="!excluded.includes(k)" @click="toggleCategory(k)"><span>{{t(k)}}</span></button>
						</div>
						<div class="v-calendar">
							<b v-for="i in 7" :key="i">{{ fmt('2024-01-0' + i, { weekday: 'short' }) }}</b>
							<div v-for="(d, i) in calendar" :key="i" :class="{ today: d?.d === today, blank: !d }">
								<template v-if="d"
									><button
										class="day"
										:disabled="!can('booking.create') || !vehicles.length"
										@click="add('booking', { date: d.d, end: d.d })"
									>
										{{ d.n }}
									</button>
									<button
										v-for="r in d.items"
										:key="r.key"
										:class="r.color"
										:title="r.text + ' · ' + get(r.record.vehicle).plate"
										@click="edit(r.record)"
									>
										{{ r.text }} · {{ get(r.record.vehicle).plate }}
									</button></template
								>
							</div>
						</div>
							<article>
								<h3>{{ t('events') }}</h3>
								<button v-for="r in agenda" :key="r.key" class="v-item" :class="r.color" @click="edit(r.record)">
									<Icon :name="r.record.kind" />
									<div>
										{{r.text}}<small>{{get(r.record.vehicle).plate}} · {{r.when}} {{r.end ? ' – '+fmt(r.end) : ''}}</small>
										<small v-if="r.record.kind==='booking'">{{t('bookedBy')}} : {{r.record.createdBy || t('unknownPerson')}}</small>
									</div>
								</button>
								<div v-if="!agenda.length" class="v-empty">{{ t('empty') }}</div>
							</article>
					</template>
					<template v-if="section === 'documents' || section === 'photos'">
						<div v-if="!files.length" class="v-empty"><Icon :name="section" />{{ t('empty') }}</div>
						<div v-else-if="section === 'photos'" class="v-gallery">
							<div v-for="r in files" :key="r.id" class="v-photo-card"><button @click="view(r)"><img loading="lazy" :src="url(r)" :alt="r.title" /><span>{{ get(r.vehicle).plate }} · {{ t(r.type) }}</span></button><button v-if="can('photo.update')&&can('vehicle.update')" class="v-star" :aria-label="t('cover')" :aria-pressed="get(r.vehicle).cover===r.id" :title="t('cover')" @click="setCover(r)">{{get(r.vehicle).cover===r.id?'★':'☆'}}</button></div>
						</div>
						<div v-else class="v-table">
							<table>
								<thead>
									<tr>
										<th v-for="k in headers" :key="k">
											{{ t(k) }}
										</th>
									</tr>
								</thead>
								<tbody>
									<tr v-for="r in files" :key="r.id">
										<td>
											<button class="link" @click="view(r)"><FileText />{{ r.title }}</button>
										</td>
										<td v-if="visibleColumn('vehicle')">{{ get(r.vehicle).plate }}</td>
										<td v-if="visibleColumn('type')">{{ t(r.type==='purchase'?'purchaseDocument':r.type) }}</td>
										<td v-if="visibleColumn('date')">{{ fmt(r.date) }}</td>
										<td v-if="visibleColumn('size')">{{ num(r.size / 1024, 1) }} KB</td>
										<td v-if="visibleColumn('actions')">
											<button @click="view(r)"><Eye />{{ t('view') }}</button>
										</td>
									</tr>
								</tbody>
							</table>
						</div>
					</template>
					<template v-if="section === 'costs'">
						<div class="v-row">
							<h2>{{ t('costs') }}</h2><span v-if="can('budget')&&+(detail?vehicle.budget:settings.budget)" :class="budgetTone(annualSpend(detail?vehicle:null),detail?vehicle.budget:settings.budget)">{{t('budget')}} {{today.slice(0,4)}} · {{money(annualSpend(detail?vehicle:null))}} / {{money(detail?vehicle.budget:settings.budget)}}</span>
							<template v-if="true"
								><label>{{t('from')}}<input type="date" v-model="from"></label><label>{{t('to')}}<input type="date" v-model="to"></label><button @click="preset('year')">{{t('currentYear')}}</button><button v-for="f in can('export')?['csv','xlsx','ods']:[]" :disabled="!validPeriod" @click="costExport(f)">{{f.toUpperCase()}}</button></template
							><button v-if="can('expense.create') && vehicles.length" class="primary" @click="add('expense')">
								<Plus />{{ t('newexpense') }}
							</button>
						</div>
						<div class="v-stats">
							<article
								v-for="[k, val] in detail
									? [
											['total', money(sum(personal))],
											['perKm', +vehicle.mileage ? money(sum(personal) / vehicle.mileage, 3) : '—'],
											[
												'average',
												money(sum(personal) / periodMonths),
											],
											['valuation', vehicle.valuation ? money(vehicle.valuation) : '—'],
										]
									: [
											['total', money(sum(period))],
											['average', money(sum(period) / periodMonths)],
											['perVehicle', money(sum(period) / (vehicles.length || 1))],
											...(can('budget')?[['budget', settings.budget ? money(settings.budget) : '—']]:[]),
										]"
								:key="k"
							>
								<Wallet /><strong>{{ val }}</strong
								><span>{{ t(k) }}</span>
							</article>
						</div>
						<ColumnPicker v-if="!detail"/>
						<div v-if="!detail" class="v-table">
							<h3>{{ t('byVehicle') }} · {{ fmt(from) }} — {{ fmt(to) }}</h3>
							<table>
								<thead>
									<tr>
										<th v-for="k in headers" :key="k">{{ t(k) }}</th>
									</tr>
								</thead>
								<tbody>
									<tr v-for="a in costs" :key="a.v.id">
										<td>
											<button class="link" @click="show(a.v, 'costs')">{{ label(a.v) }}</button>
										</td>
										<template v-for="(n, i) in a.amounts" :key="i"><td v-if="visibleColumn(categories[i])">{{ money(n) }}</td></template>
										<td v-if="visibleColumn('total')">
											<strong>{{ money(a.total) }}</strong>
										</td>
										<td v-if="visibleColumn('budget')">
											<template v-if="+a.v.budget"
												><progress :value="annualSpend(a.v)" :max="a.v.budget"></progress
												><small :class="budgetTone(annualSpend(a.v),a.v.budget)"
													>{{ num((annualSpend(a.v) / a.v.budget) * 100) }} % · {{ money(a.v.budget) }}</small
												></template
											><span v-else>—</span>
										</td>
									</tr>
								</tbody>
							</table>
						</div>
						<article>
							<h3>{{ t('recent') }}</h3>
							<button v-for="r in detail ? personal : period" :key="r.id" class="v-item" @click="edit(r)">
								<Icon :name="r.kind" />
								<div>
									{{ title(r) }}<small>{{ get(r.vehicle).plate }} · {{ fmt(r.date) }}</small>
								</div>
								<b>{{ money(r.cost) }}</b>
							</button>
							<div v-if="!(detail ? personal : period).length" class="v-empty">{{ t('noData') }}</div>
						</article>
					</template>
					<article v-if="section==='reports'"><h2>{{t('reports')}}</h2><div class="v-row"><label>{{t('from')}}<input type="date" v-model="from"></label><label>{{t('to')}}<input type="date" v-model="to"></label><button @click="preset('month')">{{t('thisMonth')}}</button><button @click="preset('year')">{{t('currentYear')}}</button></div><label class="v-check"><input type="checkbox" v-model="includeTasks">{{t('includeTasks')}}</label><div class="v-row"><button v-for="format in ['pdf','csv','xlsx','ods']" :disabled="!validPeriod||!can('export')" @click="report(format)">{{format.toUpperCase()}}</button></div></article>
                    <template v-if="section === 'users' && admin"><article><button v-for="r in ofKind('role')" @click="edit(r)">{{r.title}}</button></article>
						<div class="v-row">
							<h2>{{ t('permissions') }}</h2><button @click="add('role')">{{t('newrole')}}</button>
							<button class="primary" @click="add('grant')"><Plus />{{ t('newgrant') }}</button>
						</div>
						<ColumnPicker/>
						<div class="v-table">
							<table>
								<thead>
									<tr>
										<th v-for="k in headers" :key="k">
											{{ t(k) }}
										</th>
									</tr>
								</thead>
								<tbody>
									<tr v-for="g in ofKind('grant')" :key="g.id">
										<td>
											{{ g.name }}<small>{{ g.email || g.uid }}</small>
										</td>
										<td v-if="visibleColumn('role')">{{ g.role }}</td>
										<td v-if="visibleColumn('scope')">
											{{
												!g.scope.length
													? t('all')
													: g.scope.map((id) => get(id).plate||t('deletedVehicle')).join(', ') || '—'
											}}
										</td>
										<td v-if="visibleColumn('status')">
											<span class="v-pill" :class="g.enabled ? 'green' : 'red'">{{
												t(!g.accepted?'invited':g.enabled?'active':'inactive')
											}}</span>
										</td>
										<td v-if="visibleColumn('actions')">
											<span v-if="g.native">Nextcloud</span
											><button
												v-else-if="g.uid !== state.me.uid && (g.uid !== settings.owner)"
												@click="edit(g)"
											>
												{{ t('edit') }}
											</button>
										</td>
									</tr>
								</tbody>
							</table>
						</div>
					</template>
					<article v-if="section==='releases'" class="v-about">
						<div class="v-row"><Newspaper/><h2>Vehicula {{appVersion}}</h2></div>
						<ul><li v-for="key in ['notesFleet','notesCalendar','notesColumns','notesFiles','notesDocuments','notesLanguage']" :key="key">{{t(key)}}</li></ul>
						<a class="v-btn" href="https://github.com/VanmasFr/Vehicula-Nextcloud/releases" target="_blank" rel="noopener noreferrer">GitHub Releases <ExternalLink/></a>
					</article>
					<template v-if="section==='donations'">
						<article class="v-about v-thanks">
							<Heart :size="36"/><h2>{{t('thanks')}}</h2><p>{{t('supportIntro')}}</p>
							<div class="v-support-links">
								<a v-for="[site,link] in [['GitHub Sponsors','https://github.com/sponsors/VanmasFr'],['PayPal','https://paypal.me/VanmasFR'],['Liberapay','https://liberapay.com/Vanmas/donate']]" :key="site" class="v-btn" target="_blank" rel="noopener noreferrer" :href="link">{{site}} <ExternalLink aria-hidden="true"/></a>
							</div>
						</article>
						<article class="v-about">
							<h2>{{t('contribute')}}</h2><p>{{t('contributeText')}}</p>
							<div class="v-row">
								<a class="v-btn" href="https://github.com/VanmasFr/Vehicula-Nextcloud" target="_blank" rel="noopener noreferrer"><Github/> Vehicula-Nextcloud</a>
								<a class="v-btn" href="https://github.com/VanmasFr/Vehicula-Nextcloud/issues" target="_blank" rel="noopener noreferrer">{{t('feedback')}} <ExternalLink/></a>
							</div>
						</article>
					</template>
					<article v-if="section==='settings'&&preferences" class="v-preferences"><h2>{{t('interfaceLanguage')}}</h2><label>{{t('interfaceLanguage')}}<select v-model="preferences.language" :aria-label="t('interfaceLanguage')" :disabled="preferenceSaving"><option value="">{{t('accountLanguage')}}</option><option v-for="code in languages" :key="code" :value="code">{{languageName(code)}}</option></select></label><p>{{t('languageHelp')}}</p><h2>{{t('personalNotifications')}}</h2><p>{{t('notificationHelp')}}</p><div v-for="(pref,event) in Object.fromEntries(Object.entries(preferences).filter(([event])=>['due','budget','issue','booking'].includes(event)&&(event!=='budget'||can('budget'))))"><h3>{{t(event)}}</h3><div class="v-row"><label v-for="channel in ['internal','email']">{{t(channel==='email'?'emailChannel':channel)}}<select v-model="pref[channel]"><option v-for="f in ['off','immediate','daily','weekly']" :value="f">{{t(f)}}</option></select></label></div></div><button :disabled="preferenceSaving" @click="savePreferences">{{t('save')}}</button></article>
					<article v-if="section==='settings'&&admin"><button @click="add('vtype')">{{t('newvtype')}}</button><button v-for="v in ofKind('vtype')" @click="edit(v)">{{v.title}}</button></article><form v-if="section === 'settings' && !modal && admin" class="v-cols" @submit.prevent="save">
						<article>
							<h3>{{ t('general') }}</h3>
							<label>{{ t('organization') }}<input required v-model="draft.organization" maxlength="250" /></label>
							<label
								>{{ t('zone')
								}}<select v-model="draft.zone">
									<option v-for="z in state.zones" :key="z">{{ z }}</option>
								</select></label
							>

							<label v-if="can('budget')"
								>{{ t('budget') }} (€)<input v-model="draft.budget" type="number" step="0.01" min="0"
							/></label>
						</article>
						<article>
							<h3>{{ t('notifications') }}</h3>
							<label
								>{{ t('reminder')
								}}<select v-model="draft.reminder">
									<option v-for="n in [7, 14, 30]" :key="n">{{ n }}</option>
								</select></label
							>
							<label
								>{{ t('limit')
								}}<select v-model="draft.limit">
									<option v-for="n in [200]" :key="n">{{ n }}</option>
								</select></label
							>
							<p>{{t('commonEmailHelp')}}</p><label>{{ t('email') }}<input v-model="draft.email" type="email" /></label>
							<button type="submit" class="primary" :disabled="busy"><Check />{{ t('save') }}</button>
						</article>
					</form>
				</div>
			</div>
			<dialog ref="dialog" @cancel.prevent="close" @click.self="close" aria-labelledby="v-title">
				<form v-if="modal" @submit.prevent="save">
					<div class="v-row v-modalhead">
						<h2 id="v-title">
							{{
								modal === 'quick'
									? t('add')
									: modal === 'remove'
										? t('remove')
										: modal === 'view'
											? draft.title
											: draft.id
												? t(draft.kind)
												: t('new' + draft.kind)
							}}
						</h2>
						<button type="button" :aria-label="t('close')" @click="close"><X /></button>
					</div>
					<div v-if="modal === 'quick'" class="v-form">
						<button
							v-for="k in (['vehicle','task','expense']).concat([
								'booking',
								'issue',
								'document',
								'photo',
							]).filter(k=>can(k+'.create'))"
							:key="k"
							type="button"
							@click="add(k)"
						>
							<Icon :name="k" />{{ t('new' + k) }}
						</button>
					</div>
					<div v-if="modal === 'remove'" class="v-pad">
						<h3>{{ t('confirm') }}</h3>
						<p>{{ draft.plate || draft.name || title(draft) }}</p>
						<p v-if="draft.kind === 'vehicle'">{{ t('cascade') }}</p>
					</div>
					<div v-if="modal === 'view'" class="v-pad"><div class="v-row"><button type="button" @click="fullscreen">{{t('fullscreen')}}</button><a class="v-btn" :href="url(draft)" target="_blank" rel="noopener noreferrer">{{t('newTab')}}</a></div>
						<img
							v-if="draft.mime.startsWith('image/')"
							:src="url(draft)"
							:alt="draft.title"
							class="v-preview"
						/>
						<iframe v-if="draft.mime === 'application/pdf'" :src="url(draft)" :title="draft.title"></iframe>
						<div class="v-row"><button v-if="can(draft.kind+'.update')" type="button" @click="replaceFile">{{t('replaceFile')}}</button><button v-if="draft.kind==='photo'&&can('vehicle.update')&&can('photo.update')" type="button" @click="fileAction('cover')">{{get(draft.vehicle).cover===draft.id?'★':'☆'}} {{t('cover')}}</button></div><article v-if="draft.versions?.length"><h3>{{t('versions')}}</h3><div v-for="(version,i) in draft.versions" class="v-row"><span>{{stamp(version.at)}} · {{version.author}}</span><a :href="url(draft)+'?version='+i+'&download=1'" class="v-btn">{{t('download')}}</a><button type="button" v-if="can(draft.kind+'.update')" @click="fileAction('restore',i)">{{t('restore')}}</button></div></article><p>{{ draft.filename }} · {{ get(draft.vehicle).plate }} · {{ t(draft.type==='purchase'?'purchaseDocument':draft.type) }}</p>
						<p>{{ draft.notes }}</p>
						<a class="v-btn" :href="url(draft) + '?download=1'" :download="draft.filename"
							><Download />{{ t('download') }}</a
						>
					</div>
					<div v-if="modal === 'form'" class="v-form">
						<label v-for="k in formFields" :key="k" :class="{ wide: k === 'notes' || k === 'vehicle' }"
							>{{ t(k === 'email' && draft.kind === 'grant' ? 'emailAddress' : k === 'uid' ? 'account' : k === 'date' && draft.kind === 'task' ? 'deadline' : k) }}
							{{ amounts.includes(k) ? '(€)' : '' }} {{ required(k) ? '*' : '' }}
							<select
								v-if="options[k]"
								v-model="draft[k]"
								:name="k"
								:required="required(k)"
								:disabled="locked(k)"
								@change="changeField(k)"
							>
								<option v-if="['uid', 'vehicle', 'related'].includes(k)" value="">{{ t('choose') }}</option>
								<option
									v-for="opt in options[k]"
									:key="Array.isArray(opt) ? opt[0] : opt"
									:value="Array.isArray(opt) ? opt[0] : opt"
								>
									{{ Array.isArray(opt) ? opt[1] : t(draft.kind==='document'&&opt==='purchase'?'purchaseDocument':opt) }}
								</option>
							</select>
							<textarea
								v-else-if="k === 'notes'"
								v-model="draft[k]"
								:name="k"
								rows="3"
								maxlength="5000"
								:required="required(k)"
								:disabled="locked(k)"
							></textarea>
							<input
								v-else
								v-model="draft[k]"
								:name="k"
								:type="inputType(k)"
								:list="k === 'assignee' ? 'v-people' : undefined"
								:disabled="locked(k)"
								:required="required(k)"
								maxlength="250"
								:min="numbers.includes(k) ? (k === 'year' ? 1800 : 0) : undefined"
								:max="k === 'year' ? 2200 : k === 'finished' ? today : undefined"
								:step="amounts.includes(k) || k === 'consumption' ? '0.01' : undefined"
								@change="changeField(k)"
							/>
						</label>
						<datalist id="v-people">
							<option v-for="u in state.people" :key="u">{{ u }}</option>
						</datalist>
						<div v-if="draft.kind === 'grant'" class="wide">
							<p v-if="!vehicles.length">{{ t('welcome') }}</p>
							<h3>{{ t('scope') }}</h3><p>{{t('scopeHelp')}}</p><label v-for="id in draft.scope.filter(id=>!get(id).id)" class="v-check"><input type="checkbox" v-model="draft.scope" :value="id">{{t('deletedVehicle')}}</label>
							<label v-for="v in vehicles" :key="v.id" class="v-check"
								><input type="checkbox" v-model="draft.scope" :value="v.id" />{{ label(v) }}</label
							>
						</div>
						<div v-if="draft.kind==='grant'" class="wide"><h3>{{draft.name||t('role')}}</h3><label class="v-check" v-for="r in ofKind('role')"><input type="checkbox" v-model="draft.roles" :value="r.id">{{r.title}}</label></div><div v-if="draft.kind==='role'" class="wide"><label class="v-check" v-for="p in state.permissionChoices"><input type="checkbox" v-model="draft.permissions" :value="p">{{permissionLabel(p)}}</label></div><div v-if="draft.kind === 'task'" class="wide">
							<h3>{{ t('checks') }}</h3>
							<div v-for="(c, i) in draft.checks" :key="i" class="v-row">
								<label class="v-check"
									><input v-model="c.done" type="checkbox" :disabled="!formWrite" /><span
										:class="{ strike: c.done }"
										>{{ c.label }}</span
									></label
								><button
									v-if="formWrite"
									type="button"
									:aria-label="t('remove')"
									@click="draft.checks.splice(i, 1)"
								>
									<X />
								</button>
							</div>
							<div v-if="formWrite" class="v-row">
								<input
									v-model="step"
									:placeholder="t('step')"
									maxlength="250"
									@keydown.enter.prevent="addStep"
								/><button type="button" @click="addStep"><Plus />{{ t('add') }}</button>
							</div>
						</div>
						<div v-if="draft.kind==='task'" class="wide v-task-documents">
							<div class="v-row"><h3>{{t('documents')}}</h3><button v-if="formWrite&&can('document.create')" type="button" :disabled="busy" @click="chooseTaskDocuments"><Plus/>{{t('newdocument')}}</button></div><p v-if="formWrite&&can('document.create')">{{t('taskDocumentHelp')}}</p>
							<label v-if="formWrite&&can('document.create')" class="v-task-document-type">{{t('type')}}<select v-model="taskDocumentType" :disabled="busy"><option v-for="k in docTypes" :key="k" :value="k">{{t(k)}}</option></select></label>
							<input v-if="formWrite&&can('document.create')" ref="taskDocumentInput" class="v-file-input" type="file" multiple :disabled="busy" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.jpg,.jpeg,.png,.gif,.webp" @change="selectTaskDocuments($event.target.files)">
							<div v-if="attachments.length" class="v-pending-files"><div v-for="(file,i) in attachments" :key="file.name+i" class="v-row"><span>{{file.name}}</span><button type="button" :aria-label="t('remove')" @click="attachments.splice(i,1)"><X/></button></div></div>
						</div>
						<label v-if="draft.kind==='expense' && formWrite && can('document.create')" class="wide">{{t('type')}}<select v-model="attachmentType"><option v-for="k in ['invoice','quote','expenseNote']" :value="k">{{t(k)}}</option></select></label>
						<div v-if="draft.id && relatedFiles.length" class="wide v-related-files"><h3>{{t('documents')}} ({{relatedFiles.length}})</h3>
							<a
								v-for="f in relatedFiles"
								:key="f.id"
								class="v-btn"
:href="url(f)" target="_blank" rel="noopener noreferrer"
							><FileText />{{ f.title }}</a
							>
						</div>
						<label
							v-if="formWrite && (['document','photo'].includes(draft.kind)||(draft.kind==='issue'&&can('photo.create'))||(draft.kind==='expense'&&can('document.create')))"
							class="wide v-drop"
							@dragover.prevent
							@drop.prevent="selectFiles($event.dataTransfer.files)"
						>
							<Upload />{{ t('drop')
							}}<small
								>{{ ['document','expense'].includes(draft.kind) ? 'PDF, Office, ' : '' }}JPG, PNG, GIF, WebP ·
								{{ settings.limit }} MB</small
							>
							<input
								type="file"
								:multiple="draft.kind !== 'document' && !(draft.kind === 'photo' && draft.id)"
								:accept="
									(['document','expense'].includes(draft.kind) ? '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,' : '') +
									'.jpg,.jpeg,.png,.gif,.webp'
								"
								@change="selectFiles($event.target.files)"
							/>
							<b v-for="file in attachments" :key="file.name">{{ file.name }}</b>
						</label>
					</div>
					<div v-if="modal !== 'quick'" class="v-footer">
						<div v-if="error" class="red ink wide" role="alert">{{ error }}</div>
						<div class="v-row">
							<button
								v-if="modal !== 'remove' && canDelete(draft)"
								type="button"
								class="red ink"
								@click="
									modal = 'remove';
									error = ''
								"
							>
								<Trash2 />{{ t('remove') }}
							</button>
							<span class="spacer"></span><button type="button" @click="close">{{ t('cancel') }}</button>
							<button
								v-if="modal === 'remove' || (modal === 'form' && formWrite)"
								type="submit"
								:class="modal === 'remove' ? 'danger' : 'primary'"
								:disabled="busy"
							>
								<LoaderCircle v-if="busy" class="spin" /><Check v-else />{{
									t(modal === 'remove' ? 'remove' : 'save')
								}}
							</button>
						</div>
					</div>
				</form>
			</dialog>
			<div v-if="notice" class="v-toast" role="status"><CheckCircle2 />{{ notice }}</div>
		</template>
	</div>
</template>
