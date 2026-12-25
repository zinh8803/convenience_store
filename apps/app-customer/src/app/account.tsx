import { useState } from 'react'
import { Text, Platform, Switch } from 'react-native'
import { router } from 'expo-router'
import { api, login, logout, type Me, type AuthSession, type CustomerAddress } from '../api'
import { Page, Card, Row, Btn, Field, Empty, when, s, useData, useStore } from '../ui'

function Login() {
  const { run, setMe, notify } = useStore()
  const [creating, mode] = useState(false),
    [name, rename] = useState(''),
    [email, identify] = useState(''),
    [password, secret] = useState('')
  return (
    <Page
      title={creating ? 'Tạo tài khoản' : 'Chào bạn'}
      sub="Một tài khoản dùng chung cho web và ứng dụng."
    >
      <Card>
        {creating && <Field name="Họ và tên" value={name} set={rename} />}
        <Field
          name={creating ? 'Email' : 'Email hoặc số điện thoại'}
          value={email}
          set={identify}
        />
        <Field name="Mật khẩu" value={password} set={secret} secret />
        <Btn
          text={creating ? 'Đăng ký' : 'Đăng nhập'}
          press={() =>
            run(async () => {
              const user = await login(
                creating,
                creating
                  ? { name, email: email.trim(), password }
                  : { identifier: email.trim(), password },
              )
              secret('')
              setMe(user)
              notify('Xin chào ' + user.display_name)
              router.replace('/')
            })
          }
        />
        <Btn
          text={creating ? 'Đã có tài khoản' : 'Tạo tài khoản'}
          quiet
          press={() => mode(!creating)}
        />
      </Card>
    </Page>
  )
}
type Notice = {
  id: string
  title: string
  read_at?: string
  created_at: string
  data?: { order_id?: number }
}
type Prefs = { transactions: boolean; marketing: boolean }
function AddressBook() {
  const { run, reload } = useStore()
  const list = useData<CustomerAddress[]>('me/addresses')
  const [id, select] = useState(''),
    [name, rename] = useState(''),
    [phone, tel] = useState(''),
    [line, street] = useState(''),
    [area, zone] = useState('')
  function edit(address?: CustomerAddress) {
    select(address?.id || '')
    rename(address?.recipient_name || '')
    tel(address?.phone || '')
    street(address?.address_line || '')
    zone(address?.administrative_area || '')
  }
  return (
    <Card>
      <Text style={s.h}>Sổ địa chỉ</Text>
      {list?.map((a) => (
        <Card key={a.id}>
          <Text style={s.h}>
            {a.recipient_name} {a.is_default ? '· Mặc định' : ''}
          </Text>
          <Text>
            {a.phone} · {a.address_line}, {a.administrative_area}
          </Text>
          <Row>
            <Btn quiet text="Sửa" press={() => edit(a)} />
            {!a.is_default && (
              <Btn
                quiet
                text="Đặt mặc định"
                press={() =>
                  run(async () => {
                    await api('me/addresses/' + a.id + '/default', 'POST', {})
                    reload()
                  })
                }
              />
            )}
            <Btn
              quiet
              text="Xóa"
              press={() =>
                run(async () => {
                  await api('me/addresses/' + a.id, 'DELETE')
                  edit()
                  reload()
                })
              }
            />
          </Row>
        </Card>
      ))}
      <Field name="Tên người nhận" value={name} set={rename} />
      <Field name="Số điện thoại nhận" value={phone} set={tel} />
      <Field name="Đường và số nhà" value={line} set={street} />
      <Field name="Quận hoặc khu vực" value={area} set={zone} />
      <Row>
        <Btn
          text={id ? 'Lưu địa chỉ' : 'Thêm địa chỉ'}
          press={() =>
            run(async () => {
              await api('me/addresses' + (id ? '/' + id : ''), id ? 'PATCH' : 'POST', {
                recipient_name: name,
                phone,
                address_line: line,
                administrative_area: area,
              })
              edit()
              reload()
            })
          }
        />
        {!!id && <Btn quiet text="Hủy sửa" press={() => edit()} />}
      </Row>
    </Card>
  )
}
function Profile({ me }: { me: Me }) {
  const { run, notify, setMe, reload } = useStore()
  const [name, rename] = useState(me.customer.full_name),
    [phone, set] = useState(me.customer.phone ?? '')
  const sessions = useData<(AuthSession & { device_name?: string })[]>('auth/sessions')
  const prefs = useData<Prefs>('me/preferences')
  const notices = useData<Notice[]>('me/notifications', true, 30000)
  const points =
    useData<{ id: number; type: string; points_delta: number; occurred_at: string }[]>('me/loyalty')
  return (
    <Page title={me.customer.full_name} sub={me.customer.email}>
      <Card>
        <Row>
          <Btn
            text="Đăng xuất"
            press={() =>
              run(async () => {
                await logout()
                router.replace('/account')
              })
            }
          />
          <Btn quiet text="Đơn của tôi" press={() => router.push('/orders')} />
        </Row>
        <Text style={s.h}>
          {me.customer.membership?.tier?.name || 'Thành viên'} ·{' '}
          {me.customer.loyalty?.points_balance || 0} điểm
        </Text>
        {points?.slice(0, 5).map((x) => (
          <Text key={x.id}>
            {when(x.occurred_at)} · {x.points_delta} điểm
          </Text>
        ))}
        <Field name="Họ và tên" value={name} set={rename} />
        <Field name="Số điện thoại" value={phone} set={set} />
        <Btn
          quiet
          text="Cập nhật hồ sơ"
          press={() =>
            run(async () => {
              await api('me/profile', 'PATCH', { full_name: name, phone: phone || null })
              setMe(await api('me'))
              notify('Đã cập nhật hồ sơ')
            })
          }
        />
      </Card>
      <AddressBook />
      <Card>
        <Text style={s.h}>Thông báo</Text>
        {prefs &&
          (['transactions', 'marketing'] as const).map((key) => (
            <Row key={key}>
              <Switch
                accessibilityLabel={key === 'marketing' ? 'Tiếp thị' : 'Giao dịch'}
                value={prefs[key]}
                onValueChange={(v) =>
                  run(async () => {
                    await api('me/preferences', 'PATCH', { ...prefs, [key]: v })
                    reload()
                  })
                }
              />
              <Text>
                {key === 'marketing' ? 'Tiếp thị và khuyến mãi' : 'Giao dịch và giao hàng'}
              </Text>
            </Row>
          ))}
        {Platform.OS !== 'web' && (
          <Row>
            <Btn
              quiet
              text="Bật push"
              press={() =>
                run(async () => {
                  const push = await import('expo-notifications')
                  if (!(await push.requestPermissionsAsync()).granted) {
                    notify('Chưa được cấp quyền thông báo.')
                    return
                  }
                  const token = (await push.getDevicePushTokenAsync()).data
                  await api('me/device', 'PUT', { platform: Platform.OS, token })
                  notify('Đã đăng ký thiết bị.')
                })
              }
            />
            <Btn
              quiet
              text="Tắt push"
              press={() =>
                run(async () => {
                  await api('me/device', 'PUT', { platform: Platform.OS, token: null })
                  notify('Đã tắt push.')
                })
              }
            />
          </Row>
        )}
        {!notices?.length && <Empty loading={!notices} text="Chưa có thông báo" />}
        {notices?.map((n) => (
          <Btn
            quiet={!!n.read_at}
            key={n.id}
            text={n.title}
            press={() =>
              run(async () => {
                const fresh = await api<Notice>('me/notifications/' + n.id + '/read', 'POST', {})
                if (fresh.data?.order_id)
                  router.push({ pathname: '/orders', params: { id: String(fresh.data.order_id) } })
                reload()
              })
            }
          />
        ))}
      </Card>
      <Card>
        <Text style={s.h}>Thiết bị đang đăng nhập</Text>
        {sessions?.map((item) => (
          <Card key={item.id}>
            <Text>
              {item.device_name || item.client_type} · {when(item.last_seen_at || item.expires_at)}
            </Text>
            {item.id === me.session_id ? (
              <Text style={s.small}>Thiết bị này</Text>
            ) : (
              <Btn
                text="Thu hồi"
                quiet
                press={() =>
                  run(async () => {
                    await api('auth/sessions/' + item.id, 'DELETE')
                    reload()
                  })
                }
              />
            )}
          </Card>
        ))}
      </Card>
    </Page>
  )
}
export default function Account() {
  const { me } = useStore()
  return me ? <Profile me={me} /> : <Login />
}
