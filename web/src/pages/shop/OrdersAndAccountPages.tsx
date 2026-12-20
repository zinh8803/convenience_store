import { useEffect, useState } from 'react'
import { DEMO_ACCOUNTS } from '../../data/mockDatabase'
import { useStore } from '../../state/storeContext'
import type { CustomerOrder } from '../../types/domain'
import { formatDateTimeVn, formatVnd } from '../../utils/format'
import {
  AppLink,
  EmptyState,
  OrderStateBadge,
  TierBadge,
} from '../../ui/atoms/Primitives'

export function OrdersPage({ orderId }: { orderId?: string }) {
  const {
    db,
    currentUser,
    cancelCustomerOrder,
    reorderPastOrder,
    submitReturnRequest,
  } = useStore()
  const [returnTarget, setReturnTarget] = useState<CustomerOrder | null>(null)
  const [returnReason, setReturnReason] = useState('Sản phẩm còn nguyên tem, đặt dư số lượng')
  const [returnQtys, setReturnQtys] = useState<Record<string, number>>({})

  const myOrders = currentUser?.customer
    ? db.orders.filter((o) => o.customer_id === currentUser.customer?.id)
    : db.orders

  const selectedOrder = orderId
    ? db.orders.find((o) => o.id === orderId) ?? null
    : myOrders[0] ?? null

  if (myOrders.length === 0) {
    return (
      <div className="container section-block">
        <EmptyState
          icon="📦"
          title="Chưa có đơn hàng nào"
          description="Đơn đặt hàng của bạn tại toàn bộ chi nhánh FreshMart sẽ xuất hiện tại đây."
          action={
            <AppLink to="/san-pham" className="btn btn-primary btn-sm">
              Đặt đơn đầu tiên
            </AppLink>
          }
        />
      </div>
    )
  }

  return (
    <div className="container section-block">
      <div className="section-head">
        <div>
          <h1 className="section-title">Theo dõi đơn hàng & Hỗ trợ đổi trả</h1>
          <p className="section-sub">
            Ba tiến trình độc lập: Thực hiện đơn • Thanh toán • Giao hàng nội bộ chi nhánh
          </p>
        </div>
        <AppLink to="/admin/orders" className="btn btn-sm btn-outline">
          ⚙️ Mở màn hình Điều phối Admin để xử lý thử đơn →
        </AppLink>
      </div>

      <div className="checkout-layout">
        {/* Danh sách đơn */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
          {myOrders.map((ord) => {
            const active = selectedOrder?.id === ord.id
            return (
              <AppLink
                key={ord.id}
                to={`/don-hang/${ord.id}`}
                className="card card-pad"
                style={{
                  borderColor: active ? 'var(--emerald-600)' : 'var(--slate-200)',
                  background: active ? 'var(--emerald-50)' : '#fff',
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                  <strong style={{ color: 'var(--slate-900)' }}>#{ord.number}</strong>
                  <OrderStateBadge state={ord.state} />
                </div>
                <div style={{ fontSize: '0.82rem', color: 'var(--slate-600)', marginTop: 4 }}>
                  🏪 {ord.branch_name} • {formatDateTimeVn(ord.placed_at)}
                </div>
                <div
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    marginTop: 8,
                    fontSize: '0.88rem',
                  }}
                >
                  <span>
                    {ord.items.length} dòng món • {ord.payment_method} ({ord.payment_status.toUpperCase()})
                  </span>
                  <strong style={{ color: 'var(--emerald-700)' }}>
                    {formatVnd(ord.total_vnd)}
                  </strong>
                </div>
              </AppLink>
            )
          })}
        </div>

        {/* Chi tiết đơn đang chọn */}
        {selectedOrder && (
          <div className="card card-pad" style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'start', flexWrap: 'wrap', gap: 8 }}>
              <div>
                <h2 style={{ margin: 0, fontSize: '1.16rem', color: 'var(--slate-900)' }}>
                  Đơn #{selectedOrder.number}
                </h2>
                <div style={{ fontSize: '0.8rem', color: 'var(--slate-500)' }}>
                  {selectedOrder.branch_name} • Đặt lúc {formatDateTimeVn(selectedOrder.placed_at)}
                </div>
              </div>
              <OrderStateBadge state={selectedOrder.state} />
            </div>

            {selectedOrder.delivery && (
              <div
                style={{
                  background: 'var(--emerald-50)',
                  border: '1px solid var(--emerald-100)',
                  borderRadius: 10,
                  padding: 12,
                  fontSize: '0.84rem',
                }}
              >
                <div style={{ fontWeight: 700, color: 'var(--emerald-800)' }}>
                  🛵 Tiến trình Shipper: {selectedOrder.delivery.status}
                </div>
                <div style={{ marginTop: 3 }}>
                  Nhân viên giao: <strong>{selectedOrder.delivery.shipper_name ?? 'Đang phân công'}</strong> (
                  {selectedOrder.delivery.shipper_phone ?? '—'}) • Mã OTP xác nhận giao:{' '}
                  <code style={{ fontWeight: 800 }}>{selectedOrder.delivery.delivery_otp}</code>
                </div>
                <div style={{ marginTop: 2 }}>
                  Khoản phải thu COD: <strong>{formatVnd(selectedOrder.delivery.cod_vnd)}</strong>
                </div>
              </div>
            )}

            {/* Dòng hàng */}
            <div>
              <strong style={{ fontSize: '0.88rem', display: 'block', marginBottom: 6 }}>
                Chi tiết dòng hàng (Snapshot lúc chốt đơn):
              </strong>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                {selectedOrder.items.map((item) => (
                  <div
                    key={item.id}
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      fontSize: '0.85rem',
                      padding: '6px 0',
                      borderBottom: '1px solid var(--slate-100)',
                    }}
                  >
                    <div>
                      <strong>{item.name}</strong> × {item.qty} {item.unit}
                      {item.returned_qty > 0 && (
                        <span className="badge badge-amber" style={{ marginLeft: 6 }}>
                          Đã trả {item.returned_qty}
                        </span>
                      )}
                      {item.discount_vnd > 0 && (
                        <div style={{ fontSize: '0.75rem', color: 'var(--emerald-700)' }}>
                          Phân bổ giảm giá & điểm: −{formatVnd(item.discount_vnd)}
                        </div>
                      )}
                    </div>
                    <strong>{formatVnd(item.line_total_vnd)}</strong>
                  </div>
                ))}
              </div>
            </div>

            {/* Tổng hợp tiền */}
            <div
              style={{
                background: 'var(--slate-50)',
                padding: 12,
                borderRadius: 10,
                fontSize: '0.85rem',
                display: 'flex',
                flexDirection: 'column',
                gap: 4,
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span>Tổng niêm yết:</span>
                <span>{formatVnd(selectedOrder.subtotal_vnd)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--emerald-700)' }}>
                <span>Tổng giảm ưu đãi & điểm ({selectedOrder.points_redeemed} điểm):</span>
                <span>−{formatVnd(selectedOrder.discount_total_vnd)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span>Phí giao sau hỗ trợ:</span>
                <span>{formatVnd(selectedOrder.shipping_fee_vnd)}</span>
              </div>
              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  fontWeight: 800,
                  fontSize: '1rem',
                  color: 'var(--slate-900)',
                  marginTop: 4,
                }}
              >
                <span>Tổng thanh toán ({selectedOrder.payment_method}):</span>
                <span style={{ color: 'var(--emerald-700)' }}>{formatVnd(selectedOrder.total_vnd)}</span>
              </div>
            </div>

            {/* Nhật ký chuyển trạng thái */}
            <div>
              <strong style={{ fontSize: '0.88rem', display: 'block', marginBottom: 8 }}>
                Lịch sử chuyển trạng thái:
              </strong>
              <div
                style={{
                  borderLeft: '2px solid var(--emerald-500)',
                  paddingLeft: 12,
                  display: 'flex',
                  flexDirection: 'column',
                  gap: 10,
                }}
              >
                {selectedOrder.timeline.map((ev) => (
                  <div key={ev.id} style={{ fontSize: '0.82rem' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', gap: 6 }}>
                      <strong>{ev.state}</strong>
                      <span style={{ color: 'var(--slate-500)' }}>{formatDateTimeVn(ev.created_at)}</span>
                    </div>
                    <div style={{ color: 'var(--slate-700)' }}>{ev.note}</div>
                    <div style={{ fontSize: '0.75rem', color: 'var(--slate-400)' }}>
                      Thực hiện bởi: {ev.actor_name}
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* Hành động của khách */}
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, paddingTop: 6 }}>
              <button
                type="button"
                className="btn btn-sm btn-primary"
                onClick={() => reorderPastOrder(selectedOrder.id)}
              >
                🔄 Mua lại đơn này
              </button>

              {(selectedOrder.state === 'PENDING_PAYMENT' ||
                selectedOrder.state === 'PLACED') && (
                <button
                  type="button"
                  className="btn btn-sm btn-danger"
                  onClick={() =>
                    cancelCustomerOrder(
                      selectedOrder.id,
                      'Khách đổi ý trước khi cửa hàng xác nhận',
                    )
                  }
                >
                  ✕ Hủy đơn hàng
                </button>
              )}

              {selectedOrder.state === 'COMPLETED' && (
                <button
                  type="button"
                  className="btn btn-sm btn-outline"
                  onClick={() => {
                    const initQtys: Record<string, number> = {}
                    for (const i of selectedOrder.items) {
                      const remain = Math.max(
                        0,
                        (Number.parseInt(i.qty, 10) || 0) - i.returned_qty,
                      )
                      initQtys[i.id] = remain > 0 ? 1 : 0
                    }
                    setReturnQtys(initQtys)
                    setReturnTarget(selectedOrder)
                  }}
                >
                  ↩ Yêu cầu Đổi / Trả hàng (Kịch bản T08)
                </button>
              )}
            </div>
          </div>
        )}
      </div>

      {/* Modal tạo phiếu trả hàng một phần/toàn bộ */}
      {returnTarget && (
        <div className="overlay-backdrop" onClick={() => setReturnTarget(null)}>
          <div className="modal-panel" onClick={(e) => e.stopPropagation()}>
            <h2 style={{ margin: '0 0 6px', fontSize: '1.16rem', color: 'var(--slate-900)' }}>
              Tạo phiếu yêu cầu trả hàng • #{returnTarget.number}
            </h2>
            <p style={{ margin: '0 0 14px', fontSize: '0.84rem', color: 'var(--slate-600)' }}>
              Tiền hoàn tính theo giá thực trả trên từng dòng (đã trừ phần ưu đãi & điểm phân bổ), không tính lại theo giá giờ hiện tại.
            </p>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10, marginBottom: 14 }}>
              {returnTarget.items.map((item) => {
                const bought = Number.parseInt(item.qty, 10) || 0
                const remain = Math.max(0, bought - item.returned_qty)
                return (
                  <div
                    key={item.id}
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                      padding: 10,
                      border: '1px solid var(--slate-200)',
                      borderRadius: 8,
                    }}
                  >
                    <div style={{ fontSize: '0.86rem' }}>
                      <strong>{item.name}</strong>
                      <div style={{ color: 'var(--slate-500)', fontSize: '0.78rem' }}>
                        Đã mua: {bought} • Còn có thể trả: {remain} • Thực trả dòng:{' '}
                        {formatVnd(item.line_total_vnd)}
                      </div>
                    </div>
                    <input
                      type="number"
                      className="input"
                      style={{ width: 76 }}
                      min={0}
                      max={remain}
                      value={returnQtys[item.id] ?? 0}
                      onChange={(e) =>
                        setReturnQtys((prev) => ({
                          ...prev,
                          [item.id]: Math.min(
                            remain,
                            Math.max(0, Number.parseInt(e.target.value, 10) || 0),
                          ),
                        }))
                      }
                    />
                  </div>
                )
              })}
            </div>

            <div className="field-group">
              <label className="field-label">Lý do đổi / trả hàng:</label>
              <input
                className="input"
                value={returnReason}
                onChange={(e) => setReturnReason(e.target.value)}
              />
            </div>

            <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}>
              <button
                type="button"
                className="btn btn-outline"
                onClick={() => setReturnTarget(null)}
              >
                Đóng
              </button>
              <button
                type="button"
                className="btn btn-primary"
                onClick={() => {
                  const ok = submitReturnRequest({
                    orderId: returnTarget.id,
                    reason: returnReason,
                    lines: Object.entries(returnQtys).map(([orderItemId, qty]) => ({
                      orderItemId,
                      qty,
                    })),
                  })
                  if (ok) setReturnTarget(null)
                }}
              >
                Gửi phiếu trả hàng (POST /returns)
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  )
}

export function AccountPage() {
  const {
    currentUser,
    userAddresses,
    userSessions,
    userNotifications,
    switchDemoAccount,
    loginWithCredentials,
    registerCustomerAccount,
    logoutCurrentSession,
    reauthenticateSession,
    revokeDeviceSession,
    revokeOtherSessions,
    revokeAllSessions,
    addCustomerAddress,
    setDefaultCustomerAddress,
    deleteCustomerAddress,
    markNotificationAsRead,
  } = useStore()

  const [activeTab, setActiveTab] = useState<'loyalty' | 'addresses' | 'sessions' | 'notifications'>('loyalty')
  const [authMode, setAuthMode] = useState<'login' | 'register'>('login')
  const [loginPhone, setLoginPhone] = useState('0901234567')
  const [loginPassword, setLoginPassword] = useState('demo1234')
  const [loginOtp, setLoginOtp] = useState('123456')

  const [regName, setRegName] = useState('')
  const [regPhone, setRegPhone] = useState('')
  const [regEmail, setRegEmail] = useState('')

  const [reauthPassword, setReauthPassword] = useState('demo1234')
  const [reauthOtp, setReauthOtp] = useState('123456')

  const [newAddrLabel, setNewAddrLabel] = useState('Nhà riêng')
  const [newAddrLine, setNewAddrLine] = useState('')
  const [newAddrArea, setNewAddrArea] = useState('Quận 1, TP.HCM')
  const [clockMs, setClockMs] = useState(() => Date.now())

  useEffect(() => {
    const timer = window.setInterval(() => {
      setClockMs(Date.now())
    }, 10000)
    return () => window.clearInterval(timer)
  }, [])

  if (!currentUser) {
    return (
      <div className="container section-block" style={{ maxWidth: 820 }}>
        <div className="grid-2">
          <div className="card card-pad">
            <div style={{ display: 'flex', gap: 8, marginBottom: 14 }}>
              <button
                type="button"
                className={`btn btn-sm ${authMode === 'login' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setAuthMode('login')}
              >
                Đăng nhập Web (Sanctum)
              </button>
              <button
                type="button"
                className={`btn btn-sm ${authMode === 'register' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setAuthMode('register')}
              >
                Đăng ký Thành viên mới
              </button>
            </div>

            {authMode === 'login' ? (
              <form
                onSubmit={(e) => {
                  e.preventDefault()
                  loginWithCredentials(loginPhone, loginPassword, loginOtp)
                }}
              >
                <div className="field-group">
                  <label className="field-label">Số điện thoại hoặc Email</label>
                  <input
                    className="input"
                    value={loginPhone}
                    onChange={(e) => setLoginPhone(e.target.value)}
                  />
                </div>
                <div className="field-group">
                  <label className="field-label">Mật khẩu</label>
                  <input
                    type="password"
                    className="input"
                    value={loginPassword}
                    onChange={(e) => setLoginPassword(e.target.value)}
                  />
                </div>
                <div className="field-group">
                  <label className="field-label">Mã TOTP 6 số (Bắt buộc nếu là nhân viên / Admin)</label>
                  <input
                    className="input"
                    value={loginOtp}
                    onChange={(e) => setLoginOtp(e.target.value)}
                  />
                </div>
                <button type="submit" className="btn btn-primary" style={{ width: '100%' }}>
                  Đăng nhập (GET /sanctum/csrf-cookie → POST /auth/web/login)
                </button>
              </form>
            ) : (
              <form
                onSubmit={(e) => {
                  e.preventDefault()
                  if (!regName.trim() || !regPhone.trim()) return
                  registerCustomerAccount(regName, regPhone, regEmail)
                }}
              >
                <div className="field-group">
                  <label className="field-label">Họ và tên</label>
                  <input
                    className="input"
                    placeholder="Nguyễn Văn B"
                    value={regName}
                    onChange={(e) => setRegName(e.target.value)}
                  />
                </div>
                <div className="field-group">
                  <label className="field-label">Số điện thoại (Xác thực OTP)</label>
                  <input
                    className="input"
                    placeholder="0912345678"
                    value={regPhone}
                    onChange={(e) => setRegPhone(e.target.value)}
                  />
                </div>
                <div className="field-group">
                  <label className="field-label">Email</label>
                  <input
                    className="input"
                    placeholder="ban@example.test"
                    value={regEmail}
                    onChange={(e) => setRegEmail(e.target.value)}
                  />
                </div>
                <button type="submit" className="btn btn-primary" style={{ width: '100%' }}>
                  Tạo tài khoản & Nhận +20 điểm chào mừng
                </button>
              </form>
            )}
          </div>

          <div className="card card-pad">
            <h2 style={{ margin: '0 0 8px', fontSize: '1.1rem', color: 'var(--slate-900)' }}>
              ⚡ Chọn nhanh tài khoản Demo có sẵn
            </h2>
            <p style={{ margin: '0 0 12px', fontSize: '0.84rem', color: 'var(--slate-500)' }}>
              Không lưu access token trong localStorage khi chạy chế độ API thật. Chọn 1 vai trò để kiểm thử ngay:
            </p>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {DEMO_ACCOUNTS.map((acc) => (
                <button
                  key={acc.id}
                  type="button"
                  className="card"
                  style={{
                    padding: 12,
                    textAlign: 'left',
                    background: 'var(--slate-50)',
                  }}
                  onClick={() => switchDemoAccount(acc.id)}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 6 }}>
                    <strong style={{ fontSize: '0.88rem', color: 'var(--slate-900)' }}>
                      {acc.label}
                    </strong>
                    <span className="badge badge-emerald">{acc.badge}</span>
                  </div>
                  <div style={{ fontSize: '0.78rem', color: 'var(--slate-600)', marginTop: 4 }}>
                    {acc.description}
                  </div>
                </button>
              ))}
            </div>
          </div>
        </div>
      </div>
    )
  }

  const cust = currentUser.customer
  const reauthActive =
    currentUser.reauth_valid_until !== null &&
    new Date(currentUser.reauth_valid_until).getTime() > clockMs

  return (
    <div className="container section-block">
      <div className="card card-pad" style={{ marginBottom: 18 }}>
        <div
          style={{
            display: 'flex',
            flexWrap: 'wrap',
            justifyContent: 'space-between',
            alignItems: 'center',
            gap: 12,
          }}
        >
          <div>
            <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
              <h1 style={{ margin: 0, fontSize: '1.32rem', color: 'var(--slate-900)' }}>
                {currentUser.display_name}
              </h1>
              <span className="badge badge-slate">{currentUser.audience}</span>
              {cust && <TierBadge tier={cust.membership.tier.code} />}
            </div>
            <div style={{ fontSize: '0.85rem', color: 'var(--slate-500)', marginTop: 4 }}>
              SĐT: {currentUser.phone} • Email: {currentUser.email} • Phiên hiện tại: #{currentUser.session_id}
            </div>
          </div>

          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            {currentUser.audience === 'ADMIN_WEB' && (
              <AppLink to="/admin" className="btn btn-sm btn-amber">
                ⚙️ Đi tới Cổng Quản Trị (/admin)
              </AppLink>
            )}
            <button
              type="button"
              className="btn btn-sm btn-danger"
              onClick={logoutCurrentSession}
            >
              Đăng xuất máy này
            </button>
          </div>
        </div>
      </div>

      <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', marginBottom: 16 }}>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'loyalty' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('loyalty')}
        >
          🎁 Hạng Thành viên & Điểm thưởng
        </button>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'sessions' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('sessions')}
        >
          🛡️ Thiết bị đang đăng nhập ({userSessions.length})
        </button>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'addresses' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('addresses')}
        >
          📍 Sổ địa chỉ ({userAddresses.length})
        </button>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'notifications' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('notifications')}
        >
          🔔 Thông báo ({userNotifications.length})
        </button>
      </div>

      {/* TAB 1: HẠNG & ĐIỂM */}
      {activeTab === 'loyalty' && (
        <div className="grid-2">
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              Hồ sơ Thành viên Toàn Chuỗi
            </h2>
            {cust ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
                <div
                  style={{
                    background: 'linear-gradient(135deg, #065f46, #059669)',
                    color: '#fff',
                    borderRadius: 14,
                    padding: 18,
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                    <span>Mã thành viên: <strong>{cust.customer_code}</strong></span>
                    <strong>{cust.membership.tier.name}</strong>
                  </div>
                  <div style={{ fontSize: '1.8rem', fontWeight: 800, margin: '10px 0 4px' }}>
                    {Math.max(0, cust.loyalty.points_balance - cust.loyalty.reserved_points)} điểm khả dụng
                  </div>
                  <div style={{ fontSize: '0.82rem', opacity: 0.9 }}>
                    Tổng số dư: {cust.loyalty.points_balance} điểm • Đang giữ chỗ đơn chờ:{' '}
                    {cust.loyalty.reserved_points} điểm (Quy đổi 1 điểm = 500 ₫)
                  </div>
                </div>

                <div style={{ fontSize: '0.86rem' }}>
                  <div>
                    Chi tiêu xét hạng 365 ngày:{' '}
                    <strong>{formatVnd(cust.membership.qualified_spend_vnd)}</strong>
                  </div>
                  {cust.membership.next_tier_target_vnd ? (
                    <div style={{ color: 'var(--slate-500)', marginTop: 2 }}>
                      Cần thêm{' '}
                      <strong>
                        {formatVnd(
                          Math.max(
                            0,
                            cust.membership.next_tier_target_vnd -
                              cust.membership.qualified_spend_vnd,
                          ),
                        )}
                      </strong>{' '}
                      để lên hạng kế tiếp (áp dụng từ đơn mua sau).
                    </div>
                  ) : (
                    <div style={{ color: 'var(--emerald-700)', fontWeight: 600, marginTop: 2 }}>
                      👑 Bạn đang ở hạng Vàng cao nhất (Tích 3% + 2 lượt hỗ trợ phí giao/tháng).
                    </div>
                  )}
                </div>
              </div>
            ) : (
              <p style={{ color: 'var(--slate-500)', fontSize: '0.88rem' }}>
                Tài khoản hiện tại là hồ sơ Nhân sự quản trị (ADMIN_WEB). Hãy chuyển sang tài khoản Nguyễn Minh An hoặc Trần Thu Hà để xem thẻ thành viên khách hàng.
              </p>
            )}
          </section>

          <section className="card card-pad">
            <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              Sổ cái biến động điểm (Loyalty Entries)
            </h2>
            {cust ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                {cust.loyalty.entries.map((entry) => (
                  <div
                    key={entry.id}
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      padding: '8px 10px',
                      background: 'var(--slate-50)',
                      borderRadius: 8,
                      fontSize: '0.84rem',
                    }}
                  >
                    <div>
                      <div style={{ fontWeight: 600 }}>{entry.reference_label}</div>
                      <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                        {formatDateTimeVn(entry.created_at)}
                      </div>
                    </div>
                    <strong
                      style={{
                        color:
                          entry.points_delta >= 0 ? 'var(--emerald-700)' : 'var(--amber-700)',
                      }}
                    >
                      {entry.points_delta >= 0 ? `+${entry.points_delta}` : entry.points_delta} đ
                    </strong>
                  </div>
                ))}
              </div>
            ) : (
              <div style={{ fontSize: '0.86rem', color: 'var(--slate-500)' }}>Không có dữ liệu điểm khách hàng.</div>
            )}
          </section>
        </div>
      )}

      {/* TAB 2: QUẢN LÝ PHIÊN THIẾT BỊ & THU HỒI TỪ XA (TRANG 7-8 PDF API) */}
      {activeTab === 'sessions' && (
        <div className="grid-2">
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 6px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              Thiết bị đang đăng nhập (GET /api/v1/auth/sessions)
            </h2>
            <p style={{ margin: '0 0 14px', fontSize: '0.82rem', color: 'var(--slate-500)' }}>
              Tình huống mất điện thoại (A05): Xác thực lại mật khẩu 5 phút, sau đó thu hồi phiên điện thoại từ xa. Phiên bị thu hồi sẽ nhận 401 ngay lập tức dù access token chưa hết hạn.
            </p>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {userSessions.map((sess) => (
                <div
                  key={sess.id}
                  style={{
                    border: '1px solid var(--slate-200)',
                    borderRadius: 10,
                    padding: 12,
                    background: sess.current ? 'var(--emerald-50)' : '#fff',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                    <strong style={{ fontSize: '0.88rem' }}>
                      #{sess.id} • {sess.device_label}
                    </strong>
                    <span className={`badge ${sess.current ? 'badge-emerald' : 'badge-blue'}`}>
                      {sess.audience} {sess.current ? '• Đang sử dụng' : ''}
                    </span>
                  </div>
                  <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)', marginTop: 4 }}>
                    Hoạt động cuối: {formatDateTimeVn(sess.last_seen_at)} • Hết hạn:{' '}
                    {formatDateTimeVn(sess.expires_at)}
                  </div>
                  {!sess.current && (
                    <div style={{ marginTop: 8 }}>
                      <button
                        type="button"
                        className="btn btn-sm btn-danger"
                        onClick={() => revokeDeviceSession(sess.id)}
                      >
                        Thu hồi thiết bị này (DELETE /auth/sessions/{sess.id})
                      </button>
                    </div>
                  )}
                </div>
              ))}
            </div>

            <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', marginTop: 14 }}>
              <button
                type="button"
                className="btn btn-sm btn-outline"
                onClick={revokeOtherSessions}
              >
                Đăng xuất các máy khác (logout-others)
              </button>
              <button
                type="button"
                className="btn btn-sm btn-danger"
                onClick={revokeAllSessions}
              >
                Đăng xuất toàn bộ tài khoản (logout-all)
              </button>
            </div>
          </section>

          <section className="card card-pad">
            <h2 style={{ margin: '0 0 6px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              Bước xác thực lại (POST /api/v1/auth/reauth)
            </h2>
            <p style={{ margin: '0 0 12px', fontSize: '0.82rem', color: 'var(--slate-500)' }}>
              Bắt buộc mở khóa xác thực lại (hiệu lực 5 phút trên phiên hiện tại) trước khi thu hồi phiên từ xa để tránh thao tác nhầm khi rời máy.
            </p>

            <div style={{ marginBottom: 12 }}>
              Trạng thái hiện tại:{' '}
              {reauthActive ? (
                <span className="badge badge-emerald">
                  ✓ Đã xác thực lại (Hiệu lực tới {formatDateTimeVn(currentUser.reauth_valid_until)})
                </span>
              ) : (
                <span className="badge badge-amber">Chưa xác thực lại (Sẽ trả 403 REAUTH_REQUIRED)</span>
              )}
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault()
                reauthenticateSession(reauthPassword, reauthOtp)
              }}
            >
              <div className="field-group">
                <label className="field-label">Mật khẩu xác nhận</label>
                <input
                  type="password"
                  className="input"
                  value={reauthPassword}
                  onChange={(e) => setReauthPassword(e.target.value)}
                />
              </div>
              {currentUser.audience === 'ADMIN_WEB' && (
                <div className="field-group">
                  <label className="field-label">Mã TOTP nhân viên (123456)</label>
                  <input
                    className="input"
                    value={reauthOtp}
                    onChange={(e) => setReauthOtp(e.target.value)}
                  />
                </div>
              )}
              <button type="submit" className="btn btn-primary btn-sm">
                Xác minh quyền thu hồi trong 5 phút
              </button>
            </form>
          </section>
        </div>
      )}

      {/* TAB 3: SỔ ĐỊA CHỈ */}
      {activeTab === 'addresses' && (
        <div className="grid-2">
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              Sổ địa chỉ cá nhân
            </h2>
            {userAddresses.length === 0 ? (
              <div style={{ fontSize: '0.86rem', color: 'var(--slate-500)' }}>
                Chưa có địa chỉ nào đã lưu.
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {userAddresses.map((addr) => (
                  <div
                    key={addr.id}
                    style={{
                      border: '1px solid var(--slate-200)',
                      borderRadius: 10,
                      padding: 12,
                    }}
                  >
                    <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8 }}>
                      <strong>
                        {addr.label} • {addr.recipient_name}
                      </strong>
                      {addr.is_default && <span className="badge badge-emerald">Mặc định</span>}
                    </div>
                    <div style={{ fontSize: '0.83rem', color: 'var(--slate-600)', marginTop: 4 }}>
                      {addr.full_address} ({addr.phone})
                    </div>
                    <div style={{ display: 'flex', gap: 8, marginTop: 8 }}>
                      {!addr.is_default && (
                        <button
                          type="button"
                          className="btn btn-sm btn-outline"
                          onClick={() => setDefaultCustomerAddress(addr.id)}
                        >
                          Đặt mặc định
                        </button>
                      )}
                      <button
                        type="button"
                        className="btn btn-sm btn-danger"
                        onClick={() => deleteCustomerAddress(addr.id)}
                      >
                        Xóa
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </section>

          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              Thêm địa chỉ nhận hàng mới
            </h2>
            <form
              onSubmit={(e) => {
                e.preventDefault()
                if (!newAddrLine.trim()) return
                addCustomerAddress({
                  label: newAddrLabel,
                  recipient_name: currentUser.display_name,
                  phone: currentUser.phone,
                  address_line: newAddrLine,
                  administrative_area: newAddrArea,
                  is_default: userAddresses.length === 0,
                })
                setNewAddrLine('')
              }}
            >
              <div className="field-group">
                <label className="field-label">Nhãn (Nhà riêng / Văn phòng)</label>
                <input
                  className="input"
                  value={newAddrLabel}
                  onChange={(e) => setNewAddrLabel(e.target.value)}
                />
              </div>
              <div className="field-group">
                <label className="field-label">Số nhà, tên đường</label>
                <input
                  className="input"
                  placeholder="VD: 120 Pasteur"
                  value={newAddrLine}
                  onChange={(e) => setNewAddrLine(e.target.value)}
                />
              </div>
              <div className="field-group">
                <label className="field-label">Phường / Quận / Thành phố</label>
                <input
                  className="input"
                  value={newAddrArea}
                  onChange={(e) => setNewAddrArea(e.target.value)}
                />
              </div>
              <button type="submit" className="btn btn-primary btn-sm">
                Lưu vào sổ địa chỉ
              </button>
            </form>
          </section>
        </div>
      )}

      {/* TAB 4: THÔNG BÁO */}
      {activeTab === 'notifications' && (
        <section className="card card-pad">
          <h2 style={{ margin: '0 0 12px', fontSize: '1.08rem', color: 'var(--slate-900)' }}>
            Trung tâm thông báo
          </h2>
          {userNotifications.length === 0 ? (
            <div style={{ fontSize: '0.86rem', color: 'var(--slate-500)' }}>
              Không có thông báo mới.
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {userNotifications.map((n) => (
                <div
                  key={n.id}
                  style={{
                    border: '1px solid var(--slate-200)',
                    borderRadius: 10,
                    padding: 12,
                    background: n.read_at ? '#fff' : 'var(--emerald-50)',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    gap: 10,
                    flexWrap: 'wrap',
                  }}
                >
                  <div>
                    <div style={{ fontWeight: 700, fontSize: '0.88rem' }}>{n.title}</div>
                    <div style={{ fontSize: '0.83rem', color: 'var(--slate-600)', marginTop: 2 }}>
                      {n.body}
                    </div>
                    <div style={{ fontSize: '0.75rem', color: 'var(--slate-400)', marginTop: 3 }}>
                      {formatDateTimeVn(n.created_at)}
                    </div>
                  </div>
                  {!n.read_at && (
                    <button
                      type="button"
                      className="btn btn-sm btn-outline"
                      onClick={() => markNotificationAsRead(n.id)}
                    >
                      Đánh dấu đã đọc
                    </button>
                  )}
                </div>
              ))}
            </div>
          )}
        </section>
      )}
    </div>
  )
}
