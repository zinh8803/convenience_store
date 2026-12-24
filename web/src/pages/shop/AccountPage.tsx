import { AccountCode } from './AccountCode'
import { ApiHttpError } from '../../api/httpClient'
import { list, message, request } from '../../data/storeData'
import { useState } from 'react'
import { useStore } from '../../state/storeContext'
import { AppLink } from '../../ui/atoms/Primitives'
import { navigateTo } from '../../utils/router'

export function AddressForm() {
  const { mutate } = useStore()
  return (
    <form
      className="live-form"
      onSubmit={async (e) => {
        e.preventDefault()
        const form = e.currentTarget
        const body = Object.fromEntries(new FormData(form))
        if (
          await mutate(
            'me/addresses',
            { method: 'POST', body: { ...body, is_default: !!body.is_default } },
            'Đã lưu địa chỉ',
          )
        )
          form.reset()
      }}
    >
      <h3>Thêm địa chỉ</h3>
      <input className="input" name="recipient_name" required placeholder="Người nhận" />
      <input className="input" name="phone" type="tel" required placeholder="Điện thoại" />
      <input className="input" name="address_line" required placeholder="Số nhà, đường" />
      <input
        className="input"
        name="administrative_area"
        required
        placeholder="Phường, tỉnh hoặc thành phố"
      />
      <input
        className="input"
        name="latitude"
        type="number"
        min="-90"
        max="90"
        step="any"
        placeholder="Vĩ độ (nếu có)"
      />
      <input
        className="input"
        name="longitude"
        type="number"
        min="-180"
        max="180"
        step="any"
        placeholder="Kinh độ (nếu có)"
      />
      <label>
        <input type="checkbox" name="is_default" /> Đặt làm mặc định
      </label>
      <button className="btn btn-primary">Lưu địa chỉ</button>
    </form>
  )
}

export function AccountPage() {
  const { currentUser: user, db, mutate } = useStore()
  const [history, setHistory] = useState<
    { id: string; type: string; points_delta: number; occurred_at: string }[]
  >([])
  const { pushToast } = useStore()
  const [register, setRegister] = useState(false)
  const [otp, requireCode] = useState(false)
  const [submitting, submit] = useState(false)
  if (!user)
    return (
      <main className="page-shell" style={{ maxWidth: 500 }}>
        <form
          key={String(register)}
          className="card card-pad live-form"
          onSubmit={async (e) => {
            e.preventDefault()
            if (submitting) return
            const body = Object.fromEntries(new FormData(e.currentTarget))
            if (register)
              return void mutate('auth/register', { method: 'POST', body }, 'Đã tạo tài khoản')
            submit(true)
            try {
              await request('auth/web/login', { method: 'POST', body })
              window.location.reload()
            } catch (err) {
              if (err instanceof ApiHttpError && err.fields?.otp) requireCode(true)
              pushToast('error', message(err))
              submit(false)
            }
          }}
        >
          <h1>{register ? 'Tạo tài khoản' : 'Đăng nhập'}</h1>
          {register && (
            <>
              <input className="input" required name="name" placeholder="Họ và tên" />
              <input className="input" name="email" type="email" placeholder="Email (tùy chọn)" />
            </>
          )}
          <input
            required
            className="input"
            name={register ? 'phone' : 'identifier'}
            placeholder={register ? 'Điện thoại' : 'Email hoặc điện thoại'}
            autoComplete="username"
          />
          <input
            required
            className="input"
            type="password"
            name="password"
            minLength={register ? 8 : 1}
            placeholder={register ? 'Mật khẩu từ 8 ký tự' : 'Mật khẩu'}
            autoComplete={register ? 'new-password' : 'current-password'}
          />
          {!register && otp && (
            <>
              <p>Nhập mã nhân viên có hiệu lực 5 phút.</p>
              <input
                name="otp"
                className="input"
                required
                autoComplete="one-time-code"
                inputMode="numeric"
                pattern="[0-9]{6}"
                placeholder="Mã xác nhận nhân viên"
              />
              <button type="button" className="btn btn-outline" onClick={() => requireCode(false)}>
                Nhập lại thông tin đăng nhập
              </button>
            </>
          )}
          <button className="btn btn-primary" disabled={submitting}>
            {register ? 'Đăng ký' : 'Đăng nhập'}
          </button>
          <button type="button" className="btn btn-outline" onClick={() => setRegister(!register)}>
            {register ? 'Đã có tài khoản' : 'Tạo tài khoản mới'}
          </button>
        </form>
        {!register && (
          <div className="card card-pad">
            <AccountCode channel="recovery" />
          </div>
        )}
      </main>
    )
  return (
    <main className="page-shell live-grid">
      <div className="card card-pad live-form">
        <h2>{user.display_name}</h2>
        {user.phone &&
          (user.phone_verified ? (
            <small>Đã xác minh điện thoại</small>
          ) : (
            <AccountCode channel="phone" />
          ))}
        {user.email &&
          (user.email_verified ? (
            <small>Đã xác minh email</small>
          ) : (
            <AccountCode channel="email" />
          ))}
        <p>
          {user.phone} · {user.email}
        </p>
        <p>
          {user.customer?.membership?.tier?.name} · {user.customer?.loyalty.points_balance} điểm
        </p>
        <AppLink className="btn btn-outline" to="/don-hang">
          Đơn hàng của tôi
        </AppLink>
        {user.audience === 'ADMIN_WEB' && (
          <AppLink className="btn btn-outline" to="/admin">
            Quản trị
          </AppLink>
        )}
        <details
          onToggle={(e) => {
            if (e.currentTarget.open)
              void list<(typeof history)[number]>('me/loyalty')
                .then(setHistory)
                .catch((e) => pushToast('error', message(e)))
          }}
        >
          <summary>Lịch sử điểm</summary>
          {history.map((h) => (
            <p key={h.id}>
              {new Date(h.occurred_at).toLocaleDateString('vi-VN')} · {h.type} · {h.points_delta}{' '}
              điểm
            </p>
          ))}
        </details>
        <h3>Thiết bị đăng nhập</h3>
        <details>
          <summary>Đăng xuất nhiều thiết bị</summary>
          <form
            className="live-form"
            onSubmit={(e) => {
              e.preventDefault()
              const body = Object.fromEntries(new FormData(e.currentTarget))
              void mutate('auth/revoke-group', { method: 'POST', body }, 'Đã thu hồi phiên')
            }}
          >
            <select name="scope" className="input">
              <option value="others">Thiết bị khác</option>
              <option value="all">Tất cả thiết bị</option>
            </select>
            <input
              className="input"
              name="password"
              type="password"
              required
              placeholder="Xác nhận mật khẩu"
            />
            <button className="btn btn-outline">Thu hồi các phiên</button>
          </form>
        </details>
        {db.sessions
          .filter((s) => !s.revoked_at)
          .map((s) => (
            <div key={s.id}>
              {s.device_label}{' '}
              {s.current ? (
                '· Hiện tại'
              ) : (
                <button
                  className="btn btn-ghost"
                  onClick={() =>
                    mutate('auth/sessions/' + s.id, { method: 'DELETE' }, 'Đã thu hồi phiên')
                  }
                >
                  Thu hồi
                </button>
              )}
            </div>
          ))}
        <button
          className="btn btn-primary"
          onClick={() =>
            mutate('auth/logout', { method: 'POST' }, 'Đã đăng xuất', () => navigateTo('/'))
          }
        >
          Đăng xuất
        </button>
        <h3>Thông báo ({db.notifications.length})</h3>
        {db.notifications.map((n) => (
          <div key={n.id}>
            {n.title}{' '}
            {!n.read_at && (
              <button
                className="btn btn-ghost"
                onClick={() =>
                  mutate('me/notifications/' + n.id + '/read', { method: 'POST' }, 'Đã đọc')
                }
              >
                Đánh dấu đã đọc
              </button>
            )}
          </div>
        ))}
      </div>
      <section className="card card-pad live-form">
        <h2>Sổ địa chỉ</h2>
        {db.addresses.map((a) => (
          <div key={a.id}>
            <strong>
              {a.recipient_name} · {a.phone}
            </strong>
            <p>{a.full_address}</p>
            <details>
              <summary>Sửa địa chỉ</summary>
              <form
                className="live-form"
                onSubmit={(e) => {
                  e.preventDefault()
                  void mutate(
                    'me/addresses/' + a.id,
                    { method: 'PATCH', body: Object.fromEntries(new FormData(e.currentTarget)) },
                    'Đã sửa địa chỉ',
                  )
                }}
              >
                <input
                  className="input"
                  required
                  name="recipient_name"
                  defaultValue={a.recipient_name}
                />
                <input className="input" required name="phone" defaultValue={a.phone} />
                <input
                  className="input"
                  required
                  name="address_line"
                  defaultValue={a.address_line}
                />
                <input
                  className="input"
                  required
                  name="administrative_area"
                  defaultValue={a.administrative_area}
                />
                <button className="btn btn-primary">Cập nhật</button>
              </form>
            </details>
            {a.is_default ? (
              'Mặc định'
            ) : (
              <button
                className="btn btn-outline"
                onClick={() =>
                  mutate('me/addresses/' + a.id + '/default', { method: 'POST' }, 'Đã chọn địa chỉ')
                }
              >
                Chọn mặc định
              </button>
            )}
            <button
              className="btn btn-ghost"
              onClick={() => mutate('me/addresses/' + a.id, { method: 'DELETE' }, 'Đã xóa địa chỉ')}
            >
              Xóa
            </button>
          </div>
        ))}
        <AddressForm />
      </section>
    </main>
  )
}
