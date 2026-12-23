import { Platform } from 'react-native'
import * as SecureStore from 'expo-secure-store'

export type Session = {
  access_token: string
  refresh_token: string
  name: string
  branch: string
  staff_id: number
}
export type Job = {
  id: number
  code: string
  area?: string
  km?: number
  phone?: string
  address?: string
  recipient?: string
  cod: number
  version: number
  status: string
  scheduled_at?: string
}
export type Duty = {
  shift: null | { id: number; state: string; expires_at: string }
  collections: {
    id: number
    delivery_id: number
    amount: number
    status: string
    received?: number | null
  }[]
}
const base =
  (process.env.EXPO_PUBLIC_API_URL || (Platform.OS === 'web' ? '' : 'http://127.0.0.1:8000')) +
  '/api/v1/'
const native = Platform.OS !== 'web'
let session: Session | null = null
let refreshing: Promise<void> | undefined
export class RequestError extends Error {
  constructor(
    message: string,
    public status: number,
  ) {
    super(message)
  }
}
export async function save(value: Session | null) {
  session = value
  if (native) {
    if (value) await SecureStore.setItemAsync('shipper', value.refresh_token)
    else await SecureStore.deleteItemAsync('shipper')
  }
}
export async function restore() {
  const data = native ? await SecureStore.getItemAsync('shipper') : null
  if (data) {
    try {
      await save(await api<Session>('shipper/refresh', { refresh_token: data }, false))
    } catch (e) {
      if (e instanceof RequestError && [401, 403, 422].includes(e.status)) {
        await save(null)
        return null
      }
      throw e
    }
  }
  return session
}
async function renew(previous: Session) {
  try {
    const next = await api<Session>(
      'shipper/refresh',
      { refresh_token: previous.refresh_token },
      false,
    )
    if (session === previous) await save(next)
  } catch (e) {
    if (e instanceof RequestError && [401, 422].includes(e.status)) {
      await save(null)
      throw new RequestError('Hết phiên. Hãy đăng nhập lại.', 401)
    }
    throw e
  }
}
export async function api<T>(path: string, body?: object, auth = true, retry = true): Promise<T> {
  const current = session
  const multipart = body instanceof FormData
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), 20000)
  let response: Response
  try {
    response = await fetch(base + path, {
      signal: controller.signal,
      method: body ? 'POST' : 'GET',
      headers: {
        Accept: 'application/json',
        ...(!multipart ? { 'Content-Type': 'application/json' } : {}),
        ...(auth && current ? { Authorization: 'Bearer ' + current.access_token } : {}),
      },
      body: multipart ? body : JSON.stringify(body),
    })
  } finally {
    clearTimeout(timer)
  }
  if (response.status === 401 && auth && current && retry) {
    if (current === session) {
      refreshing ??= renew(current).finally(() => {
        refreshing = undefined
      })
      await refreshing
    }
    if (!session || session.staff_id !== current.staff_id)
      throw new RequestError('Phiên đã đóng', 401)
    return api<T>(path, body, true, false)
  }
  const result = await response.json()
  if (!response.ok)
    throw new RequestError(
      result.message || result.error?.message || 'Không thể xử lý yêu cầu',
      response.status,
    )
  return result.data
}
type Pending = { id: number; staff: number; action: string; version: number; key: string }
let pending: Pending | null = null
export async function mark(value: Pending | null) {
  pending = value
  if (native) {
    if (value) await SecureStore.setItemAsync('uncertain', JSON.stringify(value))
    else await SecureStore.deleteItemAsync('uncertain')
  }
}
export async function reconcile() {
  if (native) pending = JSON.parse((await SecureStore.getItemAsync('uncertain')) || 'null')
  if (!pending || pending.staff !== session?.staff_id) return ''
  await api('shipper/shift', {
    action: 'sync',
    delivery_id: pending.id,
    operation: pending.action,
    key: pending.key,
  })
  const last = pending
  let job: Job | undefined
  try {
    job = await api<Job>('deliveries/' + last.id)
  } catch (e) {
    if (!(e instanceof RequestError && e.status === 404)) throw e
  }
  await mark(null)
  return (
    'Đã đồng bộ chuyến #' +
    last.id +
    ' · ' +
    (job?.status === 'delivered'
      ? 'Đã giao'
      : job?.status === 'review'
        ? 'Đang duyệt'
        : 'Kiểm tra trạng thái trước khi tiếp tục') +
    '. Không thu lại tiền.'
  )
}
