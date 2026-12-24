import { useState } from 'react'
import { Text } from 'react-native'
import { router, useLocalSearchParams } from 'expo-router'
import * as Picker from 'expo-image-picker'
import { api, type Order } from '../api'
import { Page, Btn, Card, Field, Row, Empty, s, money, when, label, useStore, useData } from '../ui'

function Returns({ order }: { order: Order }) {
  const { run, notify, reload } = useStore()
  const [reason, set] = useState(''),
    [items, change] = useState<Record<string, string>>({}),
    [photo, pick] = useState<Picker.ImagePickerAsset>()
  const lines = order.items.filter((i) => Number(i.qty) > Number(i.returned_qty || 0))
  if (!lines.length) return null
  return (
    <Card>
      <Text style={s.h}>Yêu cầu trả hàng</Text>
      {lines.map((i) => (
        <Field
          key={i.id}
          name={i.name + ' · tối đa ' + (Number(i.qty) - Number(i.returned_qty || 0))}
          num
          value={items[i.id] || ''}
          set={(qty) => change({ ...items, [i.id]: qty })}
        />
      ))}
      <Field name="Lý do trả" value={reason} set={set} />
      <Btn
        quiet
        text={photo ? 'Bỏ ảnh đã chọn' : 'Thêm ảnh minh chứng'}
        press={() =>
          run(async () => {
            if (photo) {
              pick(undefined)
              return
            }
            const result = await Picker.launchImageLibraryAsync({
              mediaTypes: ['images'],
              quality: 0.7,
            })
            if (!result.canceled) pick(result.assets[0])
          })
        }
      />
      <Btn
        text="Gửi yêu cầu trả"
        disabled={!reason.trim() || !Object.values(items).some((v) => Number(v) > 0)}
        press={() =>
          run(async () => {
            const data = new FormData()
            data.append('order_id', String(order.id))
            data.append('reason', reason)
            Object.entries(items)
              .filter(([, q]) => Number(q) > 0)
              .forEach(([id, q], i) => {
                data.append('items[' + i + '][order_item_id]', id)
                data.append('items[' + i + '][quantity]', q)
              })
            if (photo)
              data.append(
                'proof',
                photo.file ||
                  ({
                    uri: photo.uri,
                    name: photo.fileName || 'proof.jpg',
                    type: photo.mimeType || 'image/jpeg',
                  } as unknown as Blob),
              )
            await api('returns', 'POST', data)
            change({})
            set('')
            pick(undefined)
            reload()
            notify('Đã gửi yêu cầu trả hàng.')
          })
        }
      />
    </Card>
  )
}
function Detail({ id }: { id: string }) {
  const { run, reload, notify } = useStore()
  const o = useData<Order>('orders/' + id, false, 15000)
  const [message, write] = useState(''),
    [cancel, ask] = useState(false)
  return (
    <Page title="Chi tiết đơn">
      <Btn text="Tất cả đơn hàng" quiet press={() => router.replace('/orders')} />
      {o && (
        <>
          <ViewOrder order={o} />
          <Card>
            <Text style={s.h}>Sản phẩm</Text>
            {o.items.map((item) => (
              <Text key={item.id}>
                {item.name} × {Number(item.qty)} · {money(item.line_total_vnd)}
              </Text>
            ))}
            <Text style={s.muted}>
              Phí giao {money(o.shipping_fee_vnd)} · Giảm {money(o.discount_total_vnd)}
            </Text>
            <Text style={s.price}>{money(o.total_vnd)}</Text>
            {o.payment_provider === 'local_simulator' && (
              <Text style={s.muted}>Giao dịch ví thử nghiệm. Trạng thái do cửa hàng xác minh.</Text>
            )}
            {o.payment_provider === 'local_simulator' && o.payment_status !== 'paid' && (
              <Btn
                quiet
                text="Quay lại từ ví thử nghiệm"
                press={() =>
                  router.replace({ pathname: '/payment-return', params: { order_id: o.id } })
                }
              />
            )}
            <Btn quiet text="Kiểm tra thanh toán" press={reload} />
            {o.state === 'pending' && (
              <Btn
                quiet
                text={cancel ? 'Xác nhận hủy đơn' : 'Hủy đơn'}
                press={() =>
                  cancel
                    ? run(async () => {
                        await api('orders/' + id + '/cancel', 'POST', {
                          reason: 'Khách hủy trên app',
                        })
                        reload()
                      })
                    : ask(true)
                }
              />
            )}
          </Card>
          <Card>
            <Text style={s.h}>Tiến trình</Text>
            {o.timeline?.map((e) => (
              <Text key={e.id}>
                {when(e.created_at)} · {label(e.state)}
              </Text>
            ))}
            {o.return_cases?.map((r) => (
              <Text key={r.return_number}>
                {r.return_number} · {label(r.status)} · {r.reason}
              </Text>
            ))}
            {o.refunds?.map((r) => (
              <Text key={r.id}>
                Hoàn {money(r.amount)} · {label(r.status)}
              </Text>
            ))}
          </Card>
          <Card>
            <Text style={s.h}>Khiếu nại và hỗ trợ</Text>
            {o.support_requests?.map((r) => (
              <Text key={r.id}>
                {r.message} · {r.reply || 'Chờ trả lời'}
              </Text>
            ))}
            {!o.support_requests?.some((r) => !r.reply) && (
              <>
                <Field name="Nội dung cần hỗ trợ" value={message} set={write} />
                <Btn
                  text="Gửi hỗ trợ"
                  disabled={!message.trim()}
                  press={() =>
                    run(async () => {
                      await api('orders/' + id + '/support', 'POST', { message })
                      write('')
                      reload()
                      notify('Đã gửi tới cửa hàng.')
                    })
                  }
                />
              </>
            )}
          </Card>
          {o.state === 'completed' && <Returns order={o} />}
        </>
      )}
    </Page>
  )
}
function ViewOrder({ order: o }: { order: Order }) {
  return (
    <Card>
      <Text style={s.h}>
        {o.number} · {label(o.state)}
      </Text>
      <Text style={s.muted}>
        {o.branch_name} · {when(o.placed_at)}
      </Text>
      <Text>
        {o.payment_method === 'cod'
          ? 'Khi nhận hàng'
          : o.payment_method === 'gateway'
            ? (({ momo: 'MoMo', zalopay: 'ZaloPay', bank_sandbox: 'Ngân hàng', card_sandbox: 'Thẻ' }[
                  o.payment_provider ?? ''
                ] ?? 'Ví') + ' · Mô phỏng')
            : 'Chuyển khoản'}{' '}
        · {label(o.payment_status)}
      </Text>
      {o.delivery && <Text style={s.h}>Giao hàng · {label(o.delivery.status)}</Text>}
      {!!o.delivery?.delivery_otp && (
        <>
          <Text style={s.title}>Mã nhận {o.delivery.delivery_otp}</Text>
          <Text>Chỉ đọc mã sau khi đã nhận đủ hàng.</Text>
        </>
      )}
    </Card>
  )
}
export default function Orders() {
  const { me } = useStore(),
    { id } = useLocalSearchParams<{ id?: string }>()
  const list = useData<Order[]>(me && !id ? 'me/orders' : '', true)
  if (!me)
    return (
      <Page title="Đơn hàng">
        <Btn text="Đăng nhập" press={() => router.replace('/account')} />
      </Page>
    )
  if (id && /^\d+$/.test(id)) return <Detail key={id} id={id} />
  return (
    <Page title="Đơn của tôi">
      {!list?.length && <Empty loading={!list} text="Bạn chưa đặt đơn nào." />}
      {list?.map((o) => (
        <Card key={o.id}>
          <Row>
            <Text style={s.h}>{o.number}</Text>
            <Text style={s.price}>{money(o.total_vnd)}</Text>
          </Row>
          <Text>
            {o.branch_name} · {label(o.delivery?.status || o.state)}
          </Text>
          <Btn
            quiet
            text="Xem chi tiết"
            press={() => router.push({ pathname: '/orders', params: { id: o.id } })}
          />
        </Card>
      ))}
    </Page>
  )
}
