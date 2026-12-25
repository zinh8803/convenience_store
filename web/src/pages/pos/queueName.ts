export const queueName = (id: number) => 'fm-cash-v1-' + id

export type Sale = {
  key: string
  sold_at: string
  amount: number
  lines: { id: number; qty: number; price: number; sku: string }[]
}

// Never treat unreadable till data as an empty shift.
export function readQueue(shift: number): Sale[] | null {
  try {
    const rows: unknown = JSON.parse(localStorage.getItem(queueName(shift)) ?? '[]')
    if (!Array.isArray(rows)) return null
    for (const sale of rows as Sale[]) {
      if (
        typeof sale?.key !== 'string' ||
        !Number.isFinite(Date.parse(sale.sold_at)) ||
        !Number.isSafeInteger(sale.amount) ||
        !Array.isArray(sale.lines) ||
        !sale.lines.length ||
        !sale.lines.every(
          (l) =>
            Number.isSafeInteger(l?.id) &&
            Number.isSafeInteger(l.qty) &&
            Number.isSafeInteger(l.price) &&
            typeof l.sku === 'string',
        )
      )
        return null
    }
    return rows
  } catch {
    return null
  }
}
