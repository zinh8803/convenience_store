import type { CustomerOrder, PlaceOrderInput, ReturnRequestItem } from '../types/domain'

export function orderPayload(input: PlaceOrderInput) {
  const payment = {
    COD: { payment_method: 'cod' },
    BANK_QR: { payment_method: 'bank_transfer' },
    BANK_SANDBOX: { payment_method: 'gateway', payment_provider: 'bank_sandbox' },
    CARD_SANDBOX: { payment_method: 'gateway', payment_provider: 'card_sandbox' },
    MOMO: { payment_method: 'gateway', payment_provider: 'momo' },
    ZALOPAY: { payment_method: 'gateway', payment_provider: 'zalopay' },
  } as const
  if (input.points && !input.points_proof) {
    throw new Error('Nhập OTP để đổi điểm.')
  }
  return {
    cart_id: input.cart_id,
    version: input.version,
    points: input.points ?? 0,
    otp: input.points ? input.points_proof : undefined,
    fulfillment_type: input.fulfillment_type,
    address_id: input.address_id,
    coupon_code: input.coupon,
    ...payment[input.payment_method],
  }
}

type Line = Pick<CustomerOrder['items'][number], 'id' | 'qty' | 'returned_qty'>

export function remainingQty(line: Line, orderId: string, returns: ReturnRequestItem[]) {
  const pending = returns
    .filter((r) => r.order_id === orderId && (r.status === 'pending' || r.status === 'approved'))
    .flatMap((r) => r.items)
    .reduce((sum, i) => sum + (i.order_item_id === line.id ? i.qty : 0), 0)
  return Math.max(0, Math.round((Number(line.qty) - line.returned_qty - pending) * 1000) / 1000)
}

export function canReturn(
  order: CustomerOrder | undefined,
  items: ReturnRequestItem['items'],
  returns: ReturnRequestItem[],
) {
  if (!order || order.state !== 'COMPLETED' || !items.length) return false
  const ids = new Set(items.map((item) => item.order_item_id))
  return (
    ids.size === items.length &&
    items.every((item) => {
      const line = order.items.find((i) => i.id === item.order_item_id)
      return line && item.qty > 0 && item.qty <= remainingQty(line, order.id, returns)
    })
  )
}

export function stockCovers(
  branchId: string,
  items: { sku_id: string; qty: string }[],
  stock: { branch_id: string; sku_id: string; is_active: boolean; available_qty: number }[],
) {
  const needed = new Map<string, number>()
  for (const item of items) {
    const count = Number(item.qty)
    if (!Number.isSafeInteger(count) || count < 1) return false
    needed.set(item.sku_id, (needed.get(item.sku_id) ?? 0) + count)
  }
  return Array.from(needed).every(([sku, count]) =>
    stock.some(
      (s) =>
        s.branch_id === branchId && s.sku_id === sku && s.is_active && s.available_qty >= count,
    ),
  )
}
