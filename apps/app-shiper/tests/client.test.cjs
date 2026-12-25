const { test } = require('node:test')
const assert = require('node:assert/strict')
const ts = require('typescript')
const fs = require('node:fs')
const vm = require('node:vm')
const source = fs.readFileSync('client.ts', 'utf8')
function setup(fetch) {
  const store = new Map()
  const client = {}
  const SecureStore = {
    getItemAsync: async (k) => store.get(k),
    setItemAsync: async (k, v) => store.set(k, v),
    deleteItemAsync: async (k) => store.delete(k),
  }
  vm.runInNewContext(
    ts.transpileModule(source, {
      compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
    }).outputText,
    {
      exports: client,
      require: (name) => (name === 'react-native' ? { Platform: { OS: 'ios' } } : SecureStore),
      process: { env: {} },
      AbortController,
      fetch,
      FormData,
      clearTimeout,
      setTimeout,
    },
  )
  return { client, store }
}
const old = { staff_id: 1, access_token: 'access-old', refresh_token: 'refresh-old' }
const fresh = { ...old, access_token: 'access-new', refresh_token: 'refresh-new' }
test('parallel 401s share one refresh and never persist bearer', async () => {
  let rotations = 0
  const { client, store } = setup(async (url, init) => {
    if (url.endsWith('/refresh')) {
      rotations++
      await new Promise((resolve) => setTimeout(resolve, 15))
      return Response.json({ data: fresh })
    }
    return init.headers.Authorization === 'Bearer access-new'
      ? Response.json({ data: 42 })
      : Response.json({}, { status: 401 })
  })
  await client.save(old)
  assert.equal(store.get('shipper'), 'refresh-old')
  const values = await Promise.all(Array.from({ length: 8 }, () => client.api('deliveries')))
  assert.equal(rotations, 1)
  assert.equal(values.filter((n) => n === 42).length, 8)
  assert.equal(store.get('shipper'), 'refresh-new')
  await client.save(null)
  assert.equal(store.size, 0)
})
test('restart rotates refresh, lost result only checks status', async () => {
  const calls = []
  const { client, store } = setup(async (url, init) => {
    calls.push([url, init.method])
    return Response.json({ data: url.endsWith('/refresh') ? fresh : { status: 'delivered' } })
  })
  store.set('shipper', 'refresh-old')
  await client.restore()
  await client.mark({ staff: 1, id: 4, key: 'delivery-key', version: 4, action: 'complete' })
  assert.match(await client.reconcile(), /Đã giao/)
  assert.equal(calls.length, 3)
  assert.equal(calls[2][1], 'GET')
  assert.ok(calls[2][0].endsWith('deliveries/4'))
  assert.equal(store.has('uncertain'), false)
})
