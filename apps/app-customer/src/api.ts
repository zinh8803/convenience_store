import { Platform } from 'react-native'
import * as Secure from 'expo-secure-store'
import { randomUUID } from 'expo-crypto'
import type { ApiEnvelope } from '../../../packages/shared/src/contracts'
import type { CustomerOrder, CustomerProfile } from '../../../web/src/types/domain'
export type {
  Cart,
  CartItem,
  StorefrontSku,
  StorefrontBranch,
  CustomerAddress,
  AuthSession,
} from '../../../web/src/types/domain'
export type Me = {
  user_id: string
  session_id: string
  display_name: string
  customer: CustomerProfile
}
export type Order = Omit<
  CustomerOrder,
  'state' | 'delivery' | 'payment_method' | 'payment_status'
> & {
  state: string
  delivery?: { status: string; delivery_otp?: string }
  payment_method: string
  payment_status: string
  payment_provider?: string
  refunds?: { id: number; amount: number; status: string }[]
}
type Tokens = { access_token: string; refresh_token: string }
type Envelope<T> = ApiEnvelope<T> & { meta?: { current_page: number; last_page: number } }
export const origin =
  process.env.EXPO_PUBLIC_API_URL || (Platform.OS === 'web' ? '' : 'http://127.0.0.1:8000')
const native = Platform.OS !== 'web'
const memory = new Map<string, string>()
async function persist(k: string, v: string | null) {
  if (native) return v === null ? Secure.deleteItemAsync(k) : Secure.setItemAsync(k, v)
  if (v === null) memory.delete(k)
  else memory.set(k, v)
}
async function read(k: string) {
  return native ? Secure.getItemAsync(k) : memory.get(k)
}
let token: string | undefined
let epoch = 0
let refreshing: Promise<void> | undefined
let invalid = () => {}
export function onExpired(fn: () => void) {
  invalid = fn
}
export class ApiError extends Error {
  status: number
  constructor(status: number, message: string) {
    super(message)
    this.status = status
  }
}
export async function clear() {
  epoch++
  token = undefined
  refreshing = undefined
  invalid()
  await persist('customer_refresh', null)
}
async function adopt(pair: Tokens, expected: number) {
  if (epoch !== expected) throw new ApiError(401, 'Phiên đã thay đổi.')
  await persist('customer_refresh', pair.refresh_token)
  requireSession(expected)
  token = pair.access_token
}
async function send<T>(
  path: string,
  method: string,
  body?: object,
  key?: string,
  bearer?: string,
): Promise<Envelope<T>> {
  const form = body instanceof FormData
  const controller = new AbortController()
  const timeout = setTimeout(() => controller.abort(), 18000)
  try {
    const response = await fetch(origin + '/api/v1/' + path, {
      credentials: 'omit',
      method,
      signal: controller.signal,
      headers: {
        Accept: 'application/json',
        ...(!form ? { 'Content-Type': 'application/json' } : {}),
        ...(bearer ? { Authorization: 'Bearer ' + bearer } : {}),
        ...(key ? { 'Idempotency-Key': key } : {}),
      },
      body: form ? body : JSON.stringify(body),
    })
    if (response.status === 204) return { data: undefined as T }
    const payload = await response.json()
    if (!response.ok) {
      const fields = payload.error?.fields ?? payload.errors ?? {}
      const first = Object.values(fields).flat()[0]
      throw new ApiError(
        response.status,
        String(first || payload.error?.message || payload.message || 'Yêu cầu không hợp lệ'),
      )
    }
    return payload
  } catch (e) {
    if (e instanceof ApiError) throw e
    throw new ApiError(0, 'Mất kết nối. Hãy đồng bộ lại khi có mạng.')
  } finally {
    clearTimeout(timeout)
  }
}
async function rotate(expected: number) {
  const refresh_token = await read('customer_refresh')
  requireSession(expected)
  if (!refresh_token) return
  try {
    const pair = await send<Tokens>('auth/customer/refresh', 'POST', { refresh_token })
    await adopt(pair.data, expected)
  } catch (e) {
    if (epoch === expected && e instanceof ApiError && [401, 403, 422].includes(e.status)) {
      await clear()
      throw new ApiError(401, 'Phiên đã hết hạn. Vui lòng đăng nhập lại.')
    }
    throw e
  }
}
function requireSession(expected: number) {
  if (epoch !== expected) throw new ApiError(401, 'Phiên đã thay đổi.')
}
function refreshOnce(expected: number) {
  requireSession(expected)
  refreshing ??= rotate(expected).finally(() => {
    if (epoch === expected) refreshing = undefined
  })
  return refreshing
}
export async function start() {
  const expected = epoch
  await refreshOnce(expected)
  requireSession(expected)
  return !!token
}
export async function login(register: boolean, input: object) {
  const expected = epoch
  const pair = await send<Tokens>('auth/customer/' + (register ? 'register' : 'login'), 'POST', {
    ...input,
    device_name: 'FreshMart · ' + Platform.OS,
  })
  await adopt(pair.data, expected)
  try {
    return await api<Me>('me')
  } catch (e) {
    if (epoch === expected) await clear()
    throw e
  }
}
export async function logout() {
  try {
    await api('auth/logout', 'POST', {})
  } finally {
    await clear()
  }
}
async function request<T>(path: string, method = 'GET', body?: object, key?: string) {
  const expected = epoch,
    previous = token
  try {
    let r: Envelope<T>
    try {
      r = await send<T>(path, method, body, key, previous)
    } catch (e) {
      if (!(e instanceof ApiError) || e.status !== 401 || !previous || expected !== epoch) throw e
      if (previous === token) await refreshOnce(expected)
      if (expected !== epoch || !token) throw e
      r = await send<T>(path, method, body, key, token)
    }
    if (expected !== epoch) throw new ApiError(401, 'Phiên đã thay đổi.')
    return r
  } catch (e) {
    if (expected === epoch && previous && e instanceof ApiError && e.status === 401) await clear()
    throw e
  }
}
export async function api<T>(path: string, method = 'GET', body?: object, key?: string) {
  return (await request<T>(path, method, body, key)).data
}
export async function all<T>(path: string) {
  const rows: T[] = []
  for (let page = 1; ; page++) {
    const r = await request<T[]>(
      path + (path.includes('?') ? '&' : '?') + 'page=' + page + '&per_page=50',
    )
    rows.push(...r.data)
    if (!r.meta || page >= r.meta.last_page) return rows
  }
}
export async function recover(user: string) {
  const id = 'checkout_' + user
  const expected = epoch
  const key = await read(id)
  requireSession(expected)
  if (!key) return null
  try {
    const order = await api<{ id: string }>('orders/lookup', 'GET', undefined, key)
    await persist(id, null)
    requireSession(expected)
    return order.id
  } catch (e) {
    if (e instanceof ApiError && e.status === 404) return null
    throw e
  }
}
export async function checkout(user: string, body: object) {
  const id = 'checkout_' + user
  const expected = epoch
  const found = await recover(user)
  requireSession(expected)
  if (found) return found
  const key = (await read(id)) || randomUUID()
  requireSession(expected)
  await persist(id, key)
  requireSession(expected)
  try {
    const order = await api<Order>('orders', 'POST', body, key)
    await persist(id, null)
    requireSession(expected)
    return order.id
  } catch (e) {
    requireSession(expected)
    if (e instanceof ApiError && e.status > 0 && e.status < 500 && e.status !== 401) {
      if (e.status === 409) {
        const prior = await recover(user)
        if (prior) return prior
      }
      await persist(id, null)
    }
    throw e
  }
}
