const { test } = require('node:test')
const assert = require('node:assert/strict')
const ts = require('typescript')
const fs = require('node:fs')
const vm = require('node:vm')
const src = ts.transpileModule(fs.readFileSync('src/api.ts', 'utf8'), {
  compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
}).outputText
const response = (data, status = 200) => Response.json({ data }, { status })
function create(handler) {
  const client = {},
    vault = new Map()
  const secure = {
    getItemAsync: async (k) => vault.get(k),
    deleteItemAsync: async (k) => vault.delete(k),
    setItemAsync: async (k, v) => vault.set(k, v),
  }
  const fetch = async (url, opts) => {
    const path = url.split('/api/v1/')[1]
    assert.equal(opts.credentials, 'omit')
    if (path === 'auth/customer/login')
      return response({ access_token: 'access', refresh_token: 'rotate' })
    if (path === 'me') return response({ user_id: '1' })
    return handler(path, opts)
  }
  vm.runInNewContext(src, {
    exports: client,
    require: (name) =>
      name === 'react-native'
        ? { Platform: { OS: 'ios' } }
        : name === 'expo-crypto'
          ? { randomUUID: () => 'one-key' }
          : secure,
    process: { env: {} },
    AbortController,
    fetch,
    FormData,
    clearTimeout,
    setTimeout,
  })
  return { client, vault, secure }
}
test('eight expired requests share one token rotation', async () => {
  let refresh = 0
  const { client, vault } = create(async (path, options) => {
    if (path === 'auth/customer/refresh') {
      refresh++
      return response({ access_token: 'new', refresh_token: 'next' })
    }
    return options.headers.Authorization === 'Bearer new' ? response(1) : response(null, 401)
  })
  await client.login(false, {})
  await Promise.all(Array.from({ length: 8 }, () => client.api('me/orders')))
  assert.equal(refresh, 1)
  assert.deepEqual([...vault.values()], ['next'])
})
test('private response from previous session is discarded', async () => {
  let release
  const { client } = create(
    () =>
      new Promise((resolve) => {
        release = resolve
      }),
  )
  await client.login(false, {})
  const old = client.api('orders/1')
  await client.clear()
  await client.login(false, {})
  release(response({ id: '1' }))
  await assert.rejects(old, (e) => e.status === 401)
})
test('lost checkout uses owner-scoped lookup without storing points OTP', async () => {
  let posts = 0
  const { client, vault } = create(async (path, opts) => {
    assert.equal(opts.headers['Idempotency-Key'], 'one-key')
    if (path === 'orders') {
      posts++
      throw Error('lost')
    }
    assert.equal(path, 'orders/lookup')
    return response({ id: '42' })
  })
  await client.login(false, {})
  await assert.rejects(client.checkout('1', { otp: '123456' }))
  assert.deepEqual([...vault.values()], ['rotate', 'one-key'])
  assert.equal(await client.recover('2'), null)
  assert.equal(await client.checkout('1', {}), '42')
  assert.equal(posts, 1)
  assert.equal(vault.size, 1)
})
test('remote revocation clears secure storage on restart', async () => {
  const { client, vault } = create(() => response(null, 401))
  await client.login(false, {})
  await assert.rejects(client.start(), (e) => e.status === 401)
  assert.equal(vault.size, 0)
})

test('concurrent startup only consumes a refresh token once', async () => {
  let count = 0
  const { client } = create(async () => {
    count++
    return response({ access_token: 'restored', refresh_token: 'replacement' })
  })
  await client.login(false, {})
  await Promise.all([client.start(), client.start()])
  assert.equal(count, 1)
})

test('switching accounts during checkout storage lookup stops submission', async () => {
  let posts = 0
  const { client, secure } = create(async () => {
    posts++
    return response({ id: '77' })
  })
  await client.login(false, {})
  const read = secure.getItemAsync
  let release
  secure.getItemAsync = () => new Promise((resolve) => { release = resolve })
  const pending = client.checkout('1', { cart_id: 1 })
  secure.getItemAsync = read
  await client.clear()
  await client.login(false, {})
  release(undefined)
  await assert.rejects(pending, (e) => e.status === 401)
  assert.equal(posts, 0)
})
