import type { ApiErrorEnvelope } from '../types/domain'

export class ApiHttpError extends Error {
  public readonly status: number
  public readonly code: string
  public readonly requestId: string
  public readonly fields?: Record<string, string[]>

  constructor(params: {
    status: number
    code: string
    message: string
    requestId: string
    fields?: Record<string, string[]>
  }) {
    super(params.message)
    this.name = 'ApiHttpError'
    this.status = params.status
    this.code = params.code
    this.requestId = params.requestId
    this.fields = params.fields
  }
}

function readCookie(name: string): string | null {
  if (typeof document === 'undefined') {
    return null
  }
  const match = document.cookie
    .split('; ')
    .find((entry) => entry.startsWith(`${name}=`))
  if (!match) {
    return null
  }
  const rawValue = match.slice(name.length + 1)
  try {
    return decodeURIComponent(rawValue)
  } catch {
    return rawValue
  }
}

function resolveApiBaseUrl(): string {
  const configured = import.meta.env.VITE_API_BASE_URL as string | undefined
  if (configured && configured.trim().length > 0) {
    return configured.trim().replace(/\/+$/, '')
  }
  return ''
}

export async function ensureSanctumCsrfCookie(): Promise<void> {
  const base = resolveApiBaseUrl()
  await fetch(`${base}/sanctum/csrf-cookie`, {
    method: 'GET',
    credentials: 'include',
    headers: {
      Accept: 'application/json',
    },
  })
}

export interface HttpRequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  idempotencyKey?: string
  signal?: AbortSignal
}

export async function apiRequest<T>(
  path: string,
  options: HttpRequestOptions = {},
  retriedCsrf = false,
): Promise<T> {
  const method = options.method ?? 'GET'
  const isWrite = method !== 'GET'
  const base = resolveApiBaseUrl()

  if (isWrite && !readCookie('XSRF-TOKEN')) {
    await ensureSanctumCsrfCookie()
  }

  const headers: Record<string, string> = {
    Accept: 'application/json',
  }

  if (options.body !== undefined && !(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json'
  }

  if (isWrite) {
    const xsrf = readCookie('XSRF-TOKEN')
    if (xsrf) {
      headers['X-XSRF-TOKEN'] = xsrf
    }
  }

  if (options.idempotencyKey) {
    headers['Idempotency-Key'] = options.idempotencyKey
  }

  const response = await fetch(`${base}${path}`, {
    method,
    credentials: 'include',
    headers,
    body: options.body instanceof FormData ? options.body : options.body !== undefined ? JSON.stringify(options.body) : undefined,
    signal: options.signal,
  })

  // Nếu gặp 419 CSRF_MISMATCH trên Web: làm mới CSRF đúng 1 lần rồi gửi lại
  if (response.status === 419 && isWrite && !retriedCsrf) {
    await ensureSanctumCsrfCookie()
    return apiRequest<T>(path, options, true)
  }

  // Phản hồi 204 No Content: tuyệt đối không gọi response.json()
  if (response.status === 204) {
    return undefined as T
  }

  const headerRequestId = response.headers.get('X-Request-Id') ?? 'rq_local'

  if (!response.ok) {
    let parsedError: ApiErrorEnvelope | null
    try {
      parsedError = (await response.json()) as ApiErrorEnvelope
    } catch {
      parsedError = null
    }
    throw new ApiHttpError({
      status: response.status,
      code: parsedError?.error?.code ?? `HTTP_${response.status}`,
      message:
        parsedError?.error?.message ??
        `Yêu cầu API thất bại với mã HTTP ${response.status}.`,
      requestId: parsedError?.request_id ?? headerRequestId,
      fields: parsedError?.error?.fields ?? parsedError?.error?.details,
    })
  }

  return (await response.json()) as T
}
