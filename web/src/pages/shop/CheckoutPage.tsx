import { useEffect, useRef, useState } from 'react'
import { request, message } from '../../data/storeData'
import { orderPayload } from '../../services/orderRules'
import { useStore } from '../../state/storeContext'
import type { FulfillmentType, PaymentMethodCode } from '../../types/domain'
import { AppLink } from '../../ui/atoms/Primitives'
import { QuantityPicker } from '../../ui/molecules/Controls'
import { formatVnd, generateUuid } from '../../utils/format'
import { navigateTo } from '../../utils/router'
import { AddressForm } from './AccountPage'

interface Quote {
  max_points: number
  points_vnd: number
  subtotal_vnd: number
  shipping_fee_vnd: number
  discount_total_vnd: number
  grand_total_vnd: number
}

export function CheckoutPage() {
  const {
    db,
    pushToast,
    currentCart: cart,
    setCartItemQuantity,
    clearCurrentCart,
    mutate,
    selectedBranch,
  } = useStore()
  const [mode, setMode] = useState<FulfillmentType>('delivery')
  const [address, setAddress] = useState('')
  const [coupon, setCoupon] = useState('')
  const [points, setPoints] = useState(0)
  const [otp, setOtp] = useState('')
  const [payment, setPayment] = useState<PaymentMethodCode | 'LOCAL'>('COD')
  const attempt = useRef<{ key: string; id: string } | null>(null)
  const [result, setResult] = useState<{ key: string; quote?: Quote; error?: string }>()
  const addressId =
    mode === 'pickup'
      ? null
      : (db.addresses.find((a) => a.id === address)?.id ??
        db.addresses.find((a) => a.is_default)?.id ??
        db.addresses[0]?.id ??
        null)
  const key = JSON.stringify([cart.id, cart.version, mode, addressId, coupon, payment, points])
  const quote = result?.key === key ? result.quote : undefined
  const empty = !cart.items.length
  useEffect(() => {
    if (empty) return
    const controller = new AbortController()
    const timer = setTimeout(() => {
      request<Quote>('carts/' + cart.id + '/quote', {
        method: 'POST',
        signal: controller.signal,
        body: {
          points,
          version: cart.version,
          fulfillment_type: mode,
          address_id: addressId,
          coupon_code: coupon.trim() || null,
        },
      })
        .then((quote) => {
          if (!controller.signal.aborted) setResult({ key, quote })
        })
        .catch((e) => {
          if (!controller.signal.aborted) setResult({ key, error: message(e) })
        })
    }, 250)
    return () => {
      clearTimeout(timer)
      controller.abort()
    }
  }, [key, cart.id, cart.version, mode, addressId, coupon, points, empty])
  if (empty)
    return (
      <main className="page-shell">
        <h2>Giỏ hàng trống</h2>
        <AppLink className="btn btn-primary" to="/san-pham">
          Chọn sản phẩm
        </AppLink>
      </main>
    )
  const insufficient = cart.items.some((i) => Number(i.qty) > i.available_qty)
  return (
    <main className="page-shell live-grid">
      <section className="card card-pad live-form">
        <h2>Giỏ hàng · {selectedBranch.name}</h2>
        {cart.items.map((i) => (
          <div key={i.id} className="live-row">
            <div>
              <strong>{i.name}</strong>
              <p>{formatVnd(i.line_subtotal_vnd)}</p>
              <form
                onSubmit={(e) => {
                  e.preventDefault()
                  setCartItemQuantity(
                    i.sku_id,
                    Number(i.qty),
                    String(new FormData(e.currentTarget).get('note')),
                  )
                }}
              >
                <input
                  key={i.note}
                  className="input"
                  maxLength={255}
                  name="note"
                  defaultValue={i.note}
                  placeholder="Ghi chú món"
                />
                <button className="btn btn-sm btn-ghost">Lưu ghi chú</button>
              </form>
            </div>
            <QuantityPicker
              qty={Number(i.qty)}
              maxQty={i.available_qty}
              onChange={(qty) => setCartItemQuantity(i.sku_id, qty)}
            />
          </div>
        ))}
        <button className="btn btn-outline" onClick={clearCurrentCart}>
          Xóa giỏ hàng
        </button>
        <h3>Nhận hàng</h3>
        <select
          className="input"
          value={mode}
          onChange={(e) => setMode(e.target.value as FulfillmentType)}
        >
          <option value="delivery">Giao tận nơi</option>
          <option value="pickup">Nhận tại cửa hàng</option>
        </select>
        {mode === 'delivery' && (
          <>
            {db.addresses.map((a) => (
              <label key={a.id}>
                <input
                  type="radio"
                  checked={addressId === a.id}
                  onChange={() => setAddress(a.id)}
                />{' '}
                {a.recipient_name} · {a.full_address}
              </label>
            ))}
            <details open={!addressId}>
              <summary>Thêm địa chỉ giao hàng</summary>
              <AddressForm />
            </details>
          </>
        )}
      </section>
      <section className="card card-pad live-form">
        <h2>Thanh toán</h2>
        <select
          className="input"
          value={payment}
          onChange={(e) => setPayment(e.target.value as PaymentMethodCode)}
        >
          <option value="COD">Thanh toán khi nhận hàng</option>
          {selectedBranch.simulator_enabled && (
            <option value="LOCAL">Giả lập thanh toán trực tuyến (local)</option>
          )}
          {selectedBranch.partner_methods?.map(provider => (
            <option key={provider} value={provider.toUpperCase()}>
              {{momo:'MoMo',zalopay:'ZaloPay',bank_sandbox:'Ngân hàng',card_sandbox:'Thẻ'}[provider]} · Mô phỏng
            </option>
          ))}
          <option value="BANK_QR">Chuyển khoản ngân hàng</option>
        </select>
        <input
          className="input"
          placeholder="Mã giảm giá"
          value={coupon}
          onChange={(e) => setCoupon(e.target.value)}
        />
        <label>
          Điểm sử dụng (500₫ mỗi điểm, tối đa 20% tiền hàng sau giảm)
          <input
            type="number"
            className="input"
            min={0}
            value={points}
            onChange={(e) => {
              setPoints(Math.max(0, Math.floor(Number(e.target.value))))
              setOtp('')
            }}
          />
        </label>
        {points > 0 && (
          <>
            <button
              className="btn btn-outline"
              disabled={!quote}
              onClick={async () => {
                try {
                  const { local_code } = await request<{ local_code: string }>(
                    'me/points/challenge',
                    { method: 'POST', body: { cart_id: cart.id, points } },
                  )
                  window.alert('OTP giả lập local trong 3 phút: ' + local_code)
                } catch (e) {
                  pushToast('error', message(e))
                }
              }}
            >
              Nhận mã xác nhận đổi điểm
            </button>
            <input
              className="input"
              value={otp}
              onChange={(e) => setOtp(e.target.value)}
              placeholder="Mã xác nhận"
            />
          </>
        )}
        {quote ? (
          <>
            <div className="live-row">
              Tiền hàng <span>{formatVnd(quote.subtotal_vnd)}</span>
            </div>
            <div className="live-row">
              Giảm giá <span>−{formatVnd(quote.discount_total_vnd)}</span>
            </div>
            <div className="live-row">
              Điểm (tối đa {quote.max_points}) <span>−{formatVnd(quote.points_vnd)}</span>
            </div>
            <div className="live-row">
              Phí giao hàng <span>{formatVnd(quote.shipping_fee_vnd)}</span>
            </div>
            <h3 className="live-row">
              Tổng cộng <span>{formatVnd(quote.grand_total_vnd)}</span>
            </h3>
          </>
        ) : (
          <p role="status">{result?.key === key ? result.error : 'Đang lấy báo giá…'}</p>
        )}
        {insufficient && <p role="alert">Số lượng vượt tồn kho. Vui lòng cập nhật giỏ hàng.</p>}
        <button
          className="btn btn-primary"
          disabled={
            !quote ||
            (payment === 'LOCAL' && !selectedBranch.simulator_enabled) ||
            (!['LOCAL','COD','BANK_QR'].includes(payment) && !selectedBranch.partner_methods?.includes(payment.toLowerCase())) ||
            (points > 0 && !otp) ||
            insufficient ||
            (mode === 'delivery' && !addressId)
          }
          onClick={() => {
            const attemptKey = JSON.stringify([key, otp, quote?.grand_total_vnd])
            if (attempt.current?.key !== attemptKey)
              attempt.current = { key: attemptKey, id: generateUuid() }
            const idempotencyKey = attempt.current.id
            const payload = orderPayload({
              cart_id: cart.id,
              version: cart.version,
              quote_id: key,
              points,
              points_proof: otp,
              fulfillment_type: mode,
              address_id: addressId,
              coupon: coupon.trim() || undefined,
              payment_method: payment === 'LOCAL' ? 'COD' : payment,
              idempotency_key: idempotencyKey,
            })
            void mutate(
              'orders',
              {
                method: 'POST',
                body: {
                  ...payload,
                  ...(payment === 'LOCAL'
                    ? { payment_method: 'gateway', payment_provider: 'local_simulator' }
                    : {}),
                  expected_total_vnd: quote?.grand_total_vnd,
                },
                idempotencyKey,
              },
              'Đặt hàng thành công',
              (id) => navigateTo('/don-hang/' + id),
            )
          }}
        >
          Đặt hàng
        </button>
      </section>
    </main>
  )
}
