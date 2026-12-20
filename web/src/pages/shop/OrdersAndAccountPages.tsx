import {
  Award,
  Bell,
  Laptop,
  LogOut,
  MapPin,
  RefreshCw,
  RotateCcw,
  Shield,
  SlidersHorizontal,
  Smartphone,
  Truck,
  X,
} from 'lucide-react'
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
      <div className="page-shell">
        <EmptyState
          title="Chưa có đơn hàng nào"
          description="Lịch sử đặt hàng và trạng thái giao nhận của bạn sẽ hiển thị tại đây."
          action={
            <AppLink to="/san-pham" className="btn btn-primary btn-sm">
              Khám phá sản phẩm
            </AppLink>
          }
        />
      </div>
    )
  }

  return (
    <div className="page-shell">
      <div className="section-head">
        <div>
          <h1 className="section-title">Đơn hàng của tôi</h1>
          <p className="section-sub">
            Theo dõi trạng thái chuẩn bị món, thông tin nhân viên giao và yêu cầu đổi trả sau mua
          </p>
        </div>
      </div>

      <div className="orders-layout">
        {/* Cột trái: Danh sách đơn */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
          {myOrders.map((ord) => {
            const active = selectedOrder?.id === ord.id
            return (
              <AppLink
                key={ord.id}
                to={`/don-hang/${ord.id}`}
                className="card"
                style={{
                  padding: '14px 16px',
                  borderColor: active ? 'var(--brand)' : 'var(--border)',
                  background: active ? 'var(--brand-soft)' : 'var(--bg-surface)',
                }}
              >
                <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap', alignItems: 'center' }}>
                  <strong className="tabular" style={{ color: 'var(--ink-900)', fontSize: '0.9rem' }}>
                    #{ord.number}
                  </strong>
                  <OrderStateBadge state={ord.state} />
                </div>
                <div style={{ fontSize: '0.8rem', color: 'var(--ink-500)', marginTop: 4 }}>
                  {ord.branch_name} · {formatDateTimeVn(ord.placed_at)}
                </div>
                <div
                  className="tabular"
                  style={{
                    display: 'flex',
                    justifyContent: 'space-between',
                    marginTop: 8,
                    fontSize: '0.86rem',
                  }}
                >
                  <span style={{ color: 'var(--ink-600)' }}>
                    {ord.items.length} sản phẩm · {ord.payment_method}
                  </span>
                  <strong style={{ color: 'var(--ink-900)' }}>
                    {formatVnd(ord.total_vnd)}
                  </strong>
                </div>
              </AppLink>
            )
          })}
        </div>

        {/* Cột phải: Chi tiết đơn */}
        {selectedOrder && (
          <div className="card card-pad" style={{ display: 'flex', flexDirection: 'column', gap: 16 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', flexWrap: 'wrap', gap: 8 }}>
              <div>
                <h2 className="tabular" style={{ margin: 0, fontSize: '1.14rem', color: 'var(--ink-900)' }}>
                  Đơn hàng #{selectedOrder.number}
                </h2>
                <div style={{ fontSize: '0.81rem', color: 'var(--ink-500)', marginTop: 2 }}>
                  {selectedOrder.branch_name} · Đặt lúc {formatDateTimeVn(selectedOrder.placed_at)}
                </div>
              </div>
              <OrderStateBadge state={selectedOrder.state} />
            </div>

            {selectedOrder.delivery && (
              <div
                className="tabular"
                style={{
                  background: 'var(--brand-soft)',
                  border: '1px solid var(--brand-border)',
                  borderRadius: 'var(--radius-sm)',
                  padding: '12px 14px',
                  fontSize: '0.84rem',
                }}
              >
                <div style={{ fontWeight: 600, color: 'var(--brand)', display: 'flex', alignItems: 'center', gap: 6 }}>
                  <Truck size={15} />
                  <span>Trạng thái giao nhận: {selectedOrder.delivery.status}</span>
                </div>
                <div style={{ marginTop: 4, color: 'var(--ink-800)' }}>
                  Nhân viên giao: <strong>{selectedOrder.delivery.shipper_name ?? 'Đang điều phối'}</strong> (
                  {selectedOrder.delivery.shipper_phone ?? '—'}) · Mã nhận hàng:{' '}
                  <strong>{selectedOrder.delivery.delivery_otp}</strong>
                </div>
                <div style={{ marginTop: 2, color: 'var(--ink-600)' }}>
                  Số tiền thu khi giao: <strong>{formatVnd(selectedOrder.delivery.cod_vnd)}</strong>
                </div>
              </div>
            )}

            <div>
              <strong style={{ fontSize: '0.86rem', color: 'var(--ink-900)', display: 'block', marginBottom: 8 }}>
                Sản phẩm trong đơn
              </strong>
              <div style={{ display: 'flex', flexDirection: 'column' }}>
                {selectedOrder.items.map((item) => (
                  <div
                    key={item.id}
                    className="tabular"
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      fontSize: '0.86rem',
                      padding: '9px 0',
                      borderBottom: '1px solid var(--bg-subtle)',
                    }}
                  >
                    <div>
                      <span style={{ fontWeight: 600, color: 'var(--ink-900)' }}>{item.name}</span> ×{' '}
                      {item.qty} {item.unit.toLowerCase()}
                      {item.returned_qty > 0 && (
                        <span className="badge badge-amber" style={{ marginLeft: 8 }}>
                          Đã hoàn {item.returned_qty}
                        </span>
                      )}
                      {item.discount_vnd > 0 && (
                        <div style={{ fontSize: '0.76rem', color: 'var(--brand)', marginTop: 2 }}>
                          Đã giảm ưu đãi & điểm: −{formatVnd(item.discount_vnd)}
                        </div>
                      )}
                    </div>
                    <strong style={{ color: 'var(--ink-900)' }}>{formatVnd(item.line_total_vnd)}</strong>
                  </div>
                ))}
              </div>
            </div>

            <div
              className="tabular"
              style={{
                background: 'var(--bg-subtle)',
                padding: '12px 14px',
                borderRadius: 'var(--radius-sm)',
                fontSize: '0.85rem',
                display: 'flex',
                flexDirection: 'column',
                gap: 5,
              }}
            >
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--ink-600)' }}>Tổng tiền hàng niêm yết</span>
                <span>{formatVnd(selectedOrder.subtotal_vnd)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', color: 'var(--brand)' }}>
                <span>Ưu đãi & đổi điểm ({selectedOrder.points_redeemed} điểm)</span>
                <span>−{formatVnd(selectedOrder.discount_total_vnd)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                <span style={{ color: 'var(--ink-600)' }}>Phí giao hàng</span>
                <span>{formatVnd(selectedOrder.shipping_fee_vnd)}</span>
              </div>
              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  fontWeight: 700,
                  fontSize: '0.98rem',
                  color: 'var(--ink-900)',
                  marginTop: 4,
                  paddingTop: 6,
                  borderTop: '1px solid var(--border)',
                }}
              >
                <span>Tổng thanh toán ({selectedOrder.payment_method})</span>
                <span>{formatVnd(selectedOrder.total_vnd)}</span>
              </div>
            </div>

            <div>
              <strong style={{ fontSize: '0.86rem', color: 'var(--ink-900)', display: 'block', marginBottom: 10 }}>
                Tiến trình xử lý
              </strong>
              <div
                style={{
                  borderLeft: '2px solid var(--border-strong)',
                  paddingLeft: 14,
                  display: 'flex',
                  flexDirection: 'column',
                  gap: 12,
                }}
              >
                {selectedOrder.timeline.map((ev) => (
                  <div key={ev.id} style={{ fontSize: '0.82rem' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8 }}>
                      <strong style={{ color: 'var(--ink-900)' }}>{ev.state}</strong>
                      <span className="tabular" style={{ color: 'var(--ink-400)' }}>
                        {formatDateTimeVn(ev.created_at)}
                      </span>
                    </div>
                    <div style={{ color: 'var(--ink-700)', marginTop: 2 }}>{ev.note}</div>
                    <div style={{ fontSize: '0.75rem', color: 'var(--ink-400)', marginTop: 1 }}>
                      {ev.actor_name}
                    </div>
                  </div>
                ))}
              </div>
            </div>

            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 8, paddingTop: 4 }}>
              <button
                type="button"
                className="btn btn-sm btn-primary"
                onClick={() => reorderPastOrder(selectedOrder.id)}
              >
                <RefreshCw size={13} />
                <span>Đặt lại đơn này</span>
              </button>

              {(selectedOrder.state === 'PENDING_PAYMENT' ||
                selectedOrder.state === 'PLACED') && (
                <button
                  type="button"
                  className="btn btn-sm btn-danger"
                  onClick={() =>
                    cancelCustomerOrder(
                      selectedOrder.id,
                      'Khách yêu cầu hủy trước khi cửa hàng xác nhận',
                    )
                  }
                >
                  Hủy đơn hàng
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
                  <RotateCcw size={13} />
                  <span>Yêu cầu đổi / trả hàng</span>
                </button>
              )}
            </div>
          </div>
        )}
      </div>

      {returnTarget && (
        <div className="overlay-backdrop" onClick={() => setReturnTarget(null)}>
          <div className="modal-panel" onClick={(e) => e.stopPropagation()}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 8 }}>
              <h2 style={{ margin: 0, fontSize: '1.12rem', color: 'var(--ink-900)' }}>
                Yêu cầu trả hàng · #{returnTarget.number}
              </h2>
              <button type="button" className="btn btn-sm btn-ghost" onClick={() => setReturnTarget(null)}>
                <X size={16} />
              </button>
            </div>
            <p style={{ margin: '0 0 16px', fontSize: '0.84rem', color: 'var(--ink-600)' }}>
              Số tiền hoàn lại được tính theo đơn giá thực trả trên từng mặt hàng sau khi trừ ưu đãi.
            </p>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10, marginBottom: 14 }}>
              {returnTarget.items.map((item) => {
                const bought = Number.parseInt(item.qty, 10) || 0
                const remain = Math.max(0, bought - item.returned_qty)
                return (
                  <div
                    key={item.id}
                    className="tabular"
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                      gap: 12,
                      padding: '10px 12px',
                      border: '1px solid var(--border)',
                      borderRadius: 'var(--radius-sm)',
                    }}
                  >
                    <div style={{ fontSize: '0.85rem' }}>
                      <strong style={{ color: 'var(--ink-900)' }}>{item.name}</strong>
                      <div style={{ color: 'var(--ink-500)', fontSize: '0.78rem', marginTop: 2 }}>
                        Đã mua: {bought} · Có thể trả: {remain} · Thành tiền: {formatVnd(item.line_total_vnd)}
                      </div>
                    </div>
                    <input
                      type="number"
                      className="input tabular"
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
              <label className="field-label">Lý do trả hàng</label>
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
                Hủy bỏ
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
                Gửi yêu cầu trả hàng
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
      <div className="page-shell">
        <div className="grid-2">
          <div className="card card-pad">
            <div style={{ display: 'flex', gap: 8, marginBottom: 16 }}>
              <button
                type="button"
                className={`btn btn-sm ${authMode === 'login' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setAuthMode('login')}
              >
                Đăng nhập
              </button>
              <button
                type="button"
                className={`btn btn-sm ${authMode === 'register' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setAuthMode('register')}
              >
                Đăng ký thành viên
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
                  <label className="field-label">Mã xác thực nhân viên (chỉ dành cho Quản trị)</label>
                  <input
                    className="input tabular"
                    value={loginOtp}
                    onChange={(e) => setLoginOtp(e.target.value)}
                  />
                </div>
                <button type="submit" className="btn btn-primary" style={{ width: '100%' }}>
                  Đăng nhập tài khoản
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
                  <label className="field-label">Số điện thoại</label>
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
                  Tạo tài khoản mới
                </button>
              </form>
            )}
          </div>

          <div className="card card-pad">
            <h2 style={{ margin: '0 0 6px', fontSize: '1.06rem', color: 'var(--ink-900)' }}>
              Tài khoản mẫu dùng thử nhanh
            </h2>
            <p style={{ margin: '0 0 14px', fontSize: '0.84rem', color: 'var(--ink-500)' }}>
              Chọn một hồ sơ có sẵn để trải nghiệm quyền lợi thành viên hoặc giao diện quản trị chi nhánh:
            </p>
            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {DEMO_ACCOUNTS.map((acc) => (
                <button
                  key={acc.id}
                  type="button"
                  className="card"
                  style={{
                    padding: '12px 14px',
                    textAlign: 'left',
                    background: 'var(--bg-subtle)',
                  }}
                  onClick={() => switchDemoAccount(acc.id)}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                    <strong style={{ fontSize: '0.88rem', color: 'var(--ink-900)' }}>
                      {acc.label}
                    </strong>
                    <span className="badge badge-emerald">{acc.badge}</span>
                  </div>
                  <div style={{ fontSize: '0.78rem', color: 'var(--ink-600)', marginTop: 4 }}>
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
    <div className="page-shell">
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
              <h1 style={{ margin: 0, fontSize: '1.26rem', color: 'var(--ink-900)' }}>
                {currentUser.display_name}
              </h1>
              {cust && <TierBadge tier={cust.membership.tier.code} />}
            </div>
            <div className="tabular" style={{ fontSize: '0.84rem', color: 'var(--ink-500)', marginTop: 4 }}>
              {currentUser.phone} · {currentUser.email}
            </div>
          </div>

          <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap' }}>
            {currentUser.audience === 'ADMIN_WEB' && (
              <AppLink to="/admin" className="btn btn-sm btn-outline">
                <SlidersHorizontal size={14} />
                <span>Mở Cổng Quản Trị</span>
              </AppLink>
            )}
            <button
              type="button"
              className="btn btn-sm btn-danger"
              onClick={logoutCurrentSession}
            >
              <LogOut size={14} />
              <span>Đăng xuất</span>
            </button>
          </div>
        </div>
      </div>

      <div style={{ display: 'flex', gap: 8, flexWrap: 'wrap', marginBottom: 18 }}>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'loyalty' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('loyalty')}
        >
          <Award size={14} />
          <span>Thành viên & Điểm thưởng</span>
        </button>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'sessions' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('sessions')}
        >
          <Shield size={14} />
          <span>Thiết bị đăng nhập ({userSessions.length})</span>
        </button>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'addresses' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('addresses')}
        >
          <MapPin size={14} />
          <span>Sổ địa chỉ ({userAddresses.length})</span>
        </button>
        <button
          type="button"
          className={`btn btn-sm ${activeTab === 'notifications' ? 'btn-primary' : 'btn-outline'}`}
          onClick={() => setActiveTab('notifications')}
        >
          <Bell size={14} />
          <span>Thông báo ({userNotifications.length})</span>
        </button>
      </div>

      {activeTab === 'loyalty' && (
        <div className="grid-2">
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
              Thẻ thành viên FreshMart
            </h2>
            {cust ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 14 }}>
                <div
                  className="tabular"
                  style={{
                    background: 'var(--brand)',
                    color: '#ffffff',
                    borderRadius: 'var(--radius-md)',
                    padding: '18px 20px',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '0.82rem', opacity: 0.9 }}>
                    <span>Mã thẻ: {cust.customer_code}</span>
                    <strong>{cust.membership.tier.name}</strong>
                  </div>
                  <div style={{ fontSize: '1.7rem', fontWeight: 800, margin: '10px 0 4px' }}>
                    {Math.max(0, cust.loyalty.points_balance - cust.loyalty.reserved_points)} điểm
                  </div>
                  <div style={{ fontSize: '0.8rem', opacity: 0.88 }}>
                    Tổng tích lũy: {cust.loyalty.points_balance} điểm · Đang giữ chỗ:{' '}
                    {cust.loyalty.reserved_points} điểm
                  </div>
                </div>

                <div className="tabular" style={{ fontSize: '0.85rem', color: 'var(--ink-700)' }}>
                  <div>
                    Chi tiêu xét hạng 365 ngày:{' '}
                    <strong>{formatVnd(cust.membership.qualified_spend_vnd)}</strong>
                  </div>
                  {cust.membership.next_tier_target_vnd ? (
                    <div style={{ color: 'var(--ink-500)', marginTop: 3 }}>
                      Tích lũy thêm{' '}
                      <strong>
                        {formatVnd(
                          Math.max(
                            0,
                            cust.membership.next_tier_target_vnd -
                              cust.membership.qualified_spend_vnd,
                          ),
                        )}
                      </strong>{' '}
                      để nâng lên hạng tiếp theo.
                    </div>
                  ) : (
                    <div style={{ color: 'var(--brand)', fontWeight: 600, marginTop: 3 }}>
                      Bạn đang ở hạng Vàng cao nhất toàn chuỗi (tích điểm 3%).
                    </div>
                  )}
                </div>
              </div>
            ) : (
              <p style={{ color: 'var(--ink-500)', fontSize: '0.86rem', margin: 0 }}>
                Tài khoản hiện tại là hồ sơ Nhân sự quản trị. Chuyển sang hồ sơ khách hàng ở góc dưới trái để xem thẻ thành viên.
              </p>
            )}
          </section>

          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
              Lịch sử điểm thưởng
            </h2>
            {cust ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                {cust.loyalty.entries.map((entry) => (
                  <div
                    key={entry.id}
                    className="tabular"
                    style={{
                      display: 'flex',
                      justifyContent: 'space-between',
                      alignItems: 'center',
                      gap: 10,
                      padding: '9px 11px',
                      background: 'var(--bg-subtle)',
                      borderRadius: 'var(--radius-sm)',
                      fontSize: '0.84rem',
                    }}
                  >
                    <div>
                      <div style={{ fontWeight: 500, color: 'var(--ink-900)' }}>
                        {entry.reference_label}
                      </div>
                      <div style={{ fontSize: '0.75rem', color: 'var(--ink-400)' }}>
                        {formatDateTimeVn(entry.created_at)}
                      </div>
                    </div>
                    <strong
                      style={{
                        color:
                          entry.points_delta >= 0 ? 'var(--brand)' : 'var(--warn)',
                        flexShrink: 0,
                      }}
                    >
                      {entry.points_delta >= 0 ? `+${entry.points_delta}` : entry.points_delta} điểm
                    </strong>
                  </div>
                ))}
              </div>
            ) : (
              <div style={{ fontSize: '0.86rem', color: 'var(--ink-500)' }}>Không có lịch sử điểm.</div>
            )}
          </section>
        </div>
      )}

      {activeTab === 'sessions' && (
        <div className="grid-2">
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 6px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
              Thiết bị đang đăng nhập
            </h2>
            <p style={{ margin: '0 0 14px', fontSize: '0.82rem', color: 'var(--ink-500)' }}>
              Nếu làm mất điện thoại, bạn có thể xác nhận mật khẩu ở khung bên cạnh để thu hồi quyền truy cập từ xa.
            </p>

            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {userSessions.map((sess) => (
                <div
                  key={sess.id}
                  style={{
                    border: '1px solid var(--border)',
                    borderRadius: 'var(--radius-sm)',
                    padding: '12px 14px',
                    background: sess.current ? 'var(--brand-soft)' : 'var(--bg-surface)',
                  }}
                >
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap', alignItems: 'center' }}>
                    <strong style={{ fontSize: '0.87rem', color: 'var(--ink-900)', display: 'inline-flex', alignItems: 'center', gap: 6 }}>
                      {sess.client_type === 'web' ? <Laptop size={15} /> : <Smartphone size={15} />}
                      <span>{sess.device_label}</span>
                    </strong>
                    <span className={`badge ${sess.current ? 'badge-emerald' : 'badge-slate'}`}>
                      {sess.current ? 'Thiết bị này' : sess.audience}
                    </span>
                  </div>
                  <div className="tabular" style={{ fontSize: '0.77rem', color: 'var(--ink-500)', marginTop: 5 }}>
                    Hoạt động gần nhất: {formatDateTimeVn(sess.last_seen_at)} · Hết hạn:{' '}
                    {formatDateTimeVn(sess.expires_at)}
                  </div>
                  {!sess.current && (
                    <div style={{ marginTop: 8 }}>
                      <button
                        type="button"
                        className="btn btn-sm btn-danger"
                        onClick={() => revokeDeviceSession(sess.id)}
                      >
                        Đăng xuất thiết bị này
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
                Đăng xuất các máy khác
              </button>
              <button
                type="button"
                className="btn btn-sm btn-danger"
                onClick={revokeAllSessions}
              >
                Đăng xuất mọi thiết bị
              </button>
            </div>
          </section>

          <section className="card card-pad">
            <h2 style={{ margin: '0 0 6px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
              Xác nhận bảo mật
            </h2>
            <p style={{ margin: '0 0 12px', fontSize: '0.82rem', color: 'var(--ink-500)' }}>
              Nhập lại mật khẩu để mở quyền quản lý phiên đăng nhập trong 5 phút.
            </p>

            <div style={{ marginBottom: 14 }}>
              {reauthActive ? (
                <span className="badge badge-emerald">
                  Đã mở khóa bảo mật đến {formatDateTimeVn(currentUser.reauth_valid_until)}
                </span>
              ) : (
                <span className="badge badge-slate">Đang khóa thao tác nhạy cảm</span>
              )}
            </div>

            <form
              onSubmit={(e) => {
                e.preventDefault()
                reauthenticateSession(reauthPassword, reauthOtp)
              }}
            >
              <div className="field-group">
                <label className="field-label">Mật khẩu hiện tại</label>
                <input
                  type="password"
                  className="input"
                  value={reauthPassword}
                  onChange={(e) => setReauthPassword(e.target.value)}
                />
              </div>
              {currentUser.audience === 'ADMIN_WEB' && (
                <div className="field-group">
                  <label className="field-label">Mã xác thực nhân viên (123456)</label>
                  <input
                    className="input tabular"
                    value={reauthOtp}
                    onChange={(e) => setReauthOtp(e.target.value)}
                  />
                </div>
              )}
              <button type="submit" className="btn btn-primary btn-sm">
                Xác nhận mật khẩu
              </button>
            </form>
          </section>
        </div>
      )}

      {activeTab === 'addresses' && (
        <div className="grid-2">
          <section className="card card-pad">
            <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
              Địa chỉ đã lưu
            </h2>
            {userAddresses.length === 0 ? (
              <div style={{ fontSize: '0.86rem', color: 'var(--ink-500)' }}>
                Bạn chưa lưu địa chỉ giao hàng nào.
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                {userAddresses.map((addr) => (
                  <div
                    key={addr.id}
                    style={{
                      border: '1px solid var(--border)',
                      borderRadius: 'var(--radius-sm)',
                      padding: '12px 14px',
                    }}
                  >
                    <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8 }}>
                      <strong style={{ fontSize: '0.88rem', color: 'var(--ink-900)' }}>
                        {addr.label} · {addr.recipient_name}
                      </strong>
                      {addr.is_default && <span className="badge badge-emerald">Mặc định</span>}
                    </div>
                    <div style={{ fontSize: '0.83rem', color: 'var(--ink-600)', marginTop: 4 }}>
                      {addr.full_address} ({addr.phone})
                    </div>
                    <div style={{ display: 'flex', gap: 8, marginTop: 10 }}>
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
            <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
              Thêm địa chỉ mới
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
                <label className="field-label">Nhãn địa chỉ</label>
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
                  placeholder="Ví dụ: 120 Pasteur"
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
                Lưu địa chỉ
              </button>
            </form>
          </section>
        </div>
      )}

      {activeTab === 'notifications' && (
        <section className="card card-pad">
          <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
            Thông báo của bạn
          </h2>
          {userNotifications.length === 0 ? (
            <div style={{ fontSize: '0.86rem', color: 'var(--ink-500)' }}>
              Chưa có thông báo mới.
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {userNotifications.map((n) => (
                <div
                  key={n.id}
                  style={{
                    border: '1px solid var(--border)',
                    borderRadius: 'var(--radius-sm)',
                    padding: '12px 14px',
                    background: n.read_at ? 'var(--bg-surface)' : 'var(--brand-soft)',
                    display: 'flex',
                    justifyContent: 'space-between',
                    alignItems: 'center',
                    gap: 12,
                    flexWrap: 'wrap',
                  }}
                >
                  <div>
                    <div style={{ fontWeight: 600, fontSize: '0.88rem', color: 'var(--ink-900)' }}>
                      {n.title}
                    </div>
                    <div style={{ fontSize: '0.83rem', color: 'var(--ink-600)', marginTop: 2 }}>
                      {n.body}
                    </div>
                    <div style={{ fontSize: '0.75rem', color: 'var(--ink-400)', marginTop: 4 }}>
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
