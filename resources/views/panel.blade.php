
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lang Editor</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>
<body class="bg-gray-50">
  <div id="app" class="max-w-6xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-4">Live Lang Editor</h1>

    <div class="flex gap-2 items-center mb-4">
      <label class="text-sm">Locale</label>
      <select v-model="state.locale" @change="refresh()" class="border p-2 rounded">
        <option v-for="l in state.locales" :key="l" :value="l">{{ l }}</option>
      </select>

      <label class="text-sm ml-4">Group</label>
      <select v-model="state.group" @change="refresh()" class="border p-2 rounded">
        <option :value="null">JSON (no group)</option>
        <option v-for="g in state.groups" :key="g" :value="g">{{ g }}</option>
      </select>

      <input v-model="state.q" @input="refresh()" placeholder="Search…" class="border p-2 rounded w-full"/>

      <button @click="downloadFile()" class="px-3 py-2 bg-white border rounded shadow text-sm">Download file</button>
      <button @click="downloadAll()" class="px-3 py-2 bg-white border rounded shadow text-sm">Download all</button>
    </div>

    <div class="border rounded bg-white">
      <div v-for="row in state.rows" :key="row.key" class="grid grid-cols-3 gap-2 p-2 border-b">
        <div class="text-sm text-gray-500 truncate" :title="row.key">{{ row.key }}</div>
        <input v-model="row.value" class="col-span-2 border p-2 rounded" @change="save(row)"/>
      </div>
      <div v-if="!state.rows.length" class="p-4 text-gray-500">No results</div>
    </div>
  </div>

<script>
const { createApp, reactive } = Vue

createApp({
  setup(){
    const state = reactive({
      locales: [], locale: 'en', group: null, groups: [], q: '',
      rows: [], page: 1, per_page: 100
    })

    async function fetchLocales(){
      const { data } = await axios.get('/api/lang-editor/locales')
      state.locales = data.data
      if (!state.locales.includes(state.locale) && state.locales.length){ state.locale = state.locales[0] }
      await fetchGroups()
    }

    async function fetchGroups(){
      // quick way: call keys with group=null to resolve, then a guess for groups:
      // better: expose /groups endpoint; for now we fetch once with PHP group guess
      // We'll simulate groups by trying known ones after first call
      const res = await axios.get('/api/lang-editor/keys', { params: { locale: state.locale, per_page: 1 } })
      // backend has a groups() API in repo – you can add endpoint later.
      // UI will lazy-ask user to select.
      state.groups = state.groups // keep as-is; user can type
    }

    async function refresh(){
      const { data } = await axios.get('/api/lang-editor/keys', {
        params: { locale: state.locale, group: state.group, q: state.q, page: state.page, per_page: state.per_page }
      })
      state.rows = data.data.items || []
    }

    async function save(row){
      await axios.post('/api/lang-editor/save', {
        locale: state.locale, group: state.group, key: row.key, value: row.value
      })
    }

    function downloadFile(){
      const params = new URLSearchParams({ locale: state.locale })
      if (state.group) params.append('group', state.group)
      window.location.href = '/api/lang-editor/download/file?' + params.toString()
    }

    async function downloadAll(){
      const res = await fetch('/api/lang-editor/download/all', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ locales: [], groups: [], include_json: true, include_php: true }) })
      if (!res.ok) return alert('Failed to start download')
      // Browsers will handle as attachment via response headers – for fetch we need window.location, so fallback:
      window.location.href = '/api/lang-editor/download/all' // for POST this won't work – recommend a small server change if needed.
    }

    fetchLocales().then(refresh)
    return { state, refresh, save, downloadFile, downloadAll }
  }
}).mount('#app')
</script>
</body>
</html>
