import { branchChanges } from '../../packages/shared/src/branchChanges.ts'
import test from 'node:test'
import assert from 'node:assert/strict'
import { stockCovers, orderPayload, remainingQty, canReturn } from '../src/services/orderRules.ts'

test('Laravel checkout uses validated payment fields and coupon_code', () => {
  for (const [method, expected, provider] of [
    ['COD', 'cod'],
    ['BANK_QR', 'bank_transfer'],
    ['MOMO', 'gateway', 'momo'],
    ['ZALOPAY', 'gateway', 'zalopay'],
    ['BANK_SANDBOX', 'gateway', 'bank_sandbox'],
    ['CARD_SANDBOX', 'gateway', 'card_sandbox'],
  ]) {
    const result = orderPayload({ cart_id: '3', payment_method: method, coupon: 'BAC10' })
    assert.equal(result.payment_method, expected)
    assert.equal(result.payment_provider, provider)
    assert.equal(result.coupon_code, 'BAC10')
    assert.equal('coupon' in result, false)
  }
  assert.throws(() => orderPayload({ points: 10 }))
})

test('Checkout preserves version and OTP for points only', () => {
  const options = { payment_method: 'COD', points_proof: '012345', version: 4 }
  const body = orderPayload({ ...options, points: 10 })
  assert.equal(body.version, 4)
  assert.equal(body.otp, '012345')
  assert.equal(body.points, 10)
  assert.equal(orderPayload(options).otp, undefined)
})

test('stock must be active, local and sufficient for all lines', () => {
  const line = { sku_id: 'a', qty: '1' }
  const stock = [{ branch_id: '1', sku_id: 'a', available_qty: 1, is_active: true }]
  assert.equal(stockCovers('1', [line], stock), true)
  assert.equal(stockCovers('1', [line, line], stock), false)
  assert.equal(stockCovers('2', [line], stock), false)
  assert.equal(stockCovers('1', [line], [{ ...stock[0], is_active: false }]), false)
})

test('a pending return consumes capacity until rejected, and a refund cannot be approved twice', () => {
  const line = { id: 'a', qty: '1', returned_qty: 0 }
  const order = { id: '1', state: 'COMPLETED', items: [line] }
  const items = [{ order_item_id: 'a', qty: 1 }]
  const claim = { order_id: '1', status: 'pending', items }
  assert.equal(remainingQty(line, order.id, [claim]), 0)
  assert.equal(canReturn(order, items, [claim]), false)
  assert.equal(canReturn(order, items, [{ ...claim, status: 'rejected' }]), true)
  assert.equal(canReturn(order, [...items, ...items], []), false)
  line.returned_qty = 1
  assert.equal(canReturn(order, items, []), false)
})

test('return quantity keeps thousandths without floating point drift', () => {
  const line = { id: '7', qty: '0.300', returned_qty: 0.1 }
  assert.equal(remainingQty(line, '5', []), 0.2)
})

test('preview price and stock changes before opening another branch cart', () => {
  const line = { sku_id: '1', name: 'A', qty: '2', unit_vnd: 10000 }
  const offer = { id: '1', price_vnd: 12000, available_qty: '1' }
  const changes = branchChanges([line, { ...line, sku_id: '2', name: 'B' }], [offer])
  assert.match(changes[0], /Còn 1\/2.*10.*→.*12/)
  assert.equal(changes[1], 'B · Hết hàng')
  assert.deepEqual(branchChanges([line], [{...offer, available_qty: '2', price_vnd: 10000}]), [])
})
