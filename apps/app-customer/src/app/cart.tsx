import { useState } from 'react'
import { Text } from 'react-native'
import { router } from 'expo-router'
import { api, checkout, type Cart, type CartItem, type CustomerAddress } from '../api'
import { Page, Card, Row, Btn, Field, Empty, money, when, s, useData, useStore } from '../ui'
type Quote = {
  version: number
  expires_at: string
  quote_token: string
  grand_total_vnd: number
  discount_total_vnd: number
  shipping_fee_vnd: number
  points_vnd: number
  max_points: number
}
function Item({ cart, line }: { cart: Cart; line: CartItem }) {
  const { run, setCart, reload } = useStore()
  const [qty, set] = useState(String(Number(line.qty))),
    [note, edit] = useState(line.note)
  function update(quantity: number) {
    run(async () => {
      try {
        setCart(
          await api<Cart>('carts/' + cart.id + '/items/' + line.sku_id, 'PUT', {
            quantity,
            note,
            version: cart.version,
          }),
        )
      } catch (e) {
        reload()
        throw e
      }
    })
  }
  return (
    <Card>
      <Text style={s.h}>
        {line.name} · {money(line.line_subtotal_vnd)}
      </Text>
      <Text style={s.muted}>Số lượng · {line.unit_name}</Text>
      <Field name="Số lượng" value={qty} set={set} num />
      <Field name="Ghi chú món" value={note} set={edit} />
      <Row>
        <Btn
          quiet
          text="Cập nhật"
          disabled={!(Number(qty) > 0)}
          press={() => update(Number(qty))}
        />
        <Btn quiet text="Bỏ món" press={() => update(0)} />
      </Row>
    </Card>
  )
}
export default function Basket() {
  const { cart, branch, me, run, reload, notify } = useStore()
  const addresses = useData<CustomerAddress[]>(me ? 'me/addresses' : '')
  const [shipping, ship] = useState(false),
    [address, select] = useState(''),
    [coupon, apply] = useState(''),
    [points, redeem] = useState(''),
    [otp, enter] = useState(''),
    [method, pay] = useState('cod')
  const [offer, quote] = useState<{ key: string; data: Quote }>()
  if (!me)
    return (
      <Page title="Giỏ hàng">
        <Btn text="Đăng nhập" press={() => router.push('/account')} />
      </Page>
    )
  const id = address || addresses?.find((a) => a.is_default)?.id || addresses?.[0]?.id
  const input = {
    version: cart?.version,
    fulfillment_type: shipping ? 'delivery' : 'pickup',
    address_id: shipping ? id : null,
    coupon_code: coupon.trim() || null,
    points: Number(points || 0),
  }
  const partners: string[] = branch?.partner_methods ?? []
  const simulated = method === 'gateway' || partners.includes(method)
  const key = JSON.stringify([cart?.id, input, method])
  const q = offer?.key === key ? offer.data : null
  return (
    <Page title={'Giỏ hàng · ' + (branch?.code || '')} sub={branch?.name}>
      {!cart?.items.length ? (
        <>
          <Empty loading={!cart} text="Giỏ ở chi nhánh này đang trống." />
          <Btn text="Chọn sản phẩm" press={() => router.replace('/')} />
        </>
      ) : (
        <>
          {cart.items.map((line) => (
            <Item key={cart.id + '-' + cart.version + '-' + line.id} line={line} cart={cart} />
          ))}
          <Card>
            <Text style={s.h}>Nhận hàng</Text>
            <Row>
              <Btn quiet={shipping} text="Tại quầy" press={() => ship(false)} />
              <Btn quiet={!shipping} text="Giao tận nơi" press={() => ship(true)} />
            </Row>
            {shipping && (
              <>
                {addresses?.map((a) => (
                  <Btn
                    key={a.id}
                    quiet={id !== a.id}
                    text={a.recipient_name + ' · ' + a.address_line}
                    press={() => select(a.id)}
                  />
                ))}
                <Btn quiet text="Sổ địa chỉ" press={() => router.push('/account')} />
              </>
            )}
            <Text style={s.h}>Ưu đãi</Text>
            <Field name="Mã giảm giá" value={coupon} set={apply} />
            <Text style={s.muted}>
              Tích lũy {me.customer?.loyalty?.points_balance ?? 0} điểm · 500 ₫ mỗi điểm
            </Text>
            <Field
              name="Điểm muốn dùng"
              value={points}
              set={(v) => {
                redeem(v)
                enter('')
              }}
              num
            />
            <Text style={s.h}>Thanh toán</Text>
            <Row>
              {[
                ['cod', 'Khi nhận hàng'],
                ['bank_transfer', 'Chuyển khoản'],
                ...partners.map(code => [code, ({momo:'MoMo',zalopay:'ZaloPay',bank_sandbox:'Ngân hàng',card_sandbox:'Thẻ'}[code] ?? code)+' · Mô phỏng']),
                ...(branch?.simulator_enabled ? [['gateway', 'Ví thử nghiệm']] : []),
              ].map(([k, t]) => (
                <Btn key={k} quiet={method !== k} text={t} press={() => pay(k)} />
              ))}
            </Row>
            {method !== 'cod' && (
              <Text style={s.muted}>
                {simulated
                  ? 'Mô phỏng · Quầy xác nhận giao dịch thử.'
                  : 'Chờ cửa hàng xác nhận tiền đã nhận.'}{' '}
                Khi quay lại, app sẽ kiểm tra trạng thái trên máy chủ.
              </Text>
            )}
            <Btn
              text="Lấy báo giá"
              disabled={shipping && !id}
              press={() =>
                run(async () => {
                  quote(undefined)
                  enter('')
                  try {
                    quote({
                      key,
                      data: await api<Quote>('carts/' + cart.id + '/quote', 'POST', input),
                    })
                  } catch (e) {
                    reload()
                    throw e
                  }
                })
              }
            />
          </Card>
          {q && (
            <Card>
              <Text style={s.muted}>
                Tạm tính {money(cart.subtotal_vnd)} · Phí giao {money(q.shipping_fee_vnd)}
              </Text>
              <Text>
                Giảm {money(q.discount_total_vnd)} · Điểm quy đổi {money(q.points_vnd)}
              </Text>
              <Text style={s.price}>Cần trả {money(q.grand_total_vnd)}</Text>
              <Text style={s.small}>Hiệu lực đến {when(q.expires_at)}</Text>
              {input.points > 0 && (
                <>
                  <Btn
                    quiet
                    text="Lấy mã dùng điểm"
                    press={() =>
                      run(async () => {
                        const res = await api<{ local_code?: string }>(
                          'me/points/challenge',
                          'POST',
                          { cart_id: cart.id, points: input.points },
                        )
                        notify(res.local_code ? 'Mã thử · ' + res.local_code : 'Đã gửi mã')
                      })
                    }
                  />
                  <Field name="Mã xác nhận dùng điểm" value={otp} set={enter} num />
                </>
              )}
              <Btn
                text="Đặt hàng"
                disabled={input.points > 0 && !otp}
                press={() =>
                  run(async () => {
                    const proof = otp
                    enter('')
                    if (Date.parse(q.expires_at) <= Date.now()) {
                      quote(undefined)
                      notify('Báo giá hết hạn. Hãy lấy lại báo giá.')
                      return
                    }
                    try {
                      const orderId = await checkout(me.user_id, {
                        ...input,
                        cart_id: cart.id,
                        quote_token: q.quote_token,
                        expected_total_vnd: q.grand_total_vnd,
                        otp: proof || null,
                        payment_method: simulated ? 'gateway' : method,
                        ...(simulated ? { payment_provider: method === 'gateway' ? 'local_simulator' : method } : {}),
                      })
                      router.replace({ pathname: '/orders', params: { id: orderId } })
                    } finally {
                      quote(undefined)
                      reload()
                    }
                  })
                }
              />
            </Card>
          )}
        </>
      )}
    </Page>
  )
}
