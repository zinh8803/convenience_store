import { createProductIllustration, type ProductVisualKind } from './productArtwork'

export function formatVnd(amount: number): string {
  const rounded = Math.round(amount)
  return `${rounded.toLocaleString('vi-VN')}₫`
}

export function formatDateTimeVn(isoString: string | null | undefined): string {
  if (!isoString) {
    return '—'
  }
  const date = new Date(isoString)
  if (Number.isNaN(date.getTime())) {
    return isoString
  }
  return new Intl.DateTimeFormat('vi-VN', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'Asia/Ho_Chi_Minh',
  }).format(date)
}

export function formatDateVn(isoOrDate: string | null | undefined): string {
  if (!isoOrDate) {
    return '—'
  }
  const date = new Date(isoOrDate)
  if (Number.isNaN(date.getTime())) {
    return isoOrDate
  }
  return new Intl.DateTimeFormat('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    timeZone: 'Asia/Ho_Chi_Minh',
  }).format(date)
}

export function parseAvailableQty(qtyString: string): number {
  const parsed = Number.parseFloat(qtyString)
  if (Number.isNaN(parsed)) {
    return 0
  }
  return Math.max(0, Math.floor(parsed))
}

export function haversineKm(
  lat1: number,
  lon1: number,
  lat2: number,
  lon2: number,
): number {
  const toRad = (deg: number) => (deg * Math.PI) / 180
  const earthRadiusKm = 6371
  const dLat = toRad(lat2 - lat1)
  const dLon = toRad(lon2 - lon1)
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
  return Math.round(earthRadiusKm * c * 100) / 100
}

export function generateUuid(): string {
  if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
    return crypto.randomUUID()
  }
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
    const rand = Math.floor(Math.random() * 16)
    const value = char === 'x' ? rand : (rand & 0x3) | 0x8
    return value.toString(16)
  })
}

export function generateRequestId(): string {
  return `rq_${Math.random().toString(36).slice(2, 10)}`
}

export function createArtworkSvg(
  _legacyIcon: string,
  title: string,
  _accentStart?: string,
  _accentEnd?: string,
  tag?: string,
  visualKind: ProductVisualKind = 'editorial_lunch',
): string {
  return createProductIllustration(visualKind, tag ?? title.slice(0, 18))
}
