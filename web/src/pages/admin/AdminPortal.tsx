import {
  ArrowLeft,
  Boxes,
  ClipboardList,
  LayoutDashboard,
  Lock,
  Newspaper,
  Settings2,
  Store,
  TicketPercent,
} from 'lucide-react'
import { useState } from 'react'
import {
  canStaffManageBranch,
  getNextAllowedAdminStates,
} from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import type { CouponRecord } from '../../types/domain'
import { formatDateTimeVn, formatDateVn, formatVnd } from '../../utils/format'
import { useRouterLocation } from '../../utils/router'
import { AppLink, OrderStateBadge, TierBadge } from '../../ui/atoms/Primitives'
import { ToastViewport } from '../../ui/molecules/Controls'
import { DemoIntegrationBar } from '../../ui/organisms/ModalsAndDrawers'

export function AdminPortal() {
  const {
    db,
    currentUser,
    switchDemoAccount,
    adminTransitionOrderState,
    adminSettleOrderCod,
    adminReviewReturnRequest,
    adminUpdateBranchSku,
    adminReceiveInventoryLot,
    adminToggleBranchOnline,
    adminCreateCmsPost,
    adminTogglePostPublish,
    adminModerateComment,
    adminCreateCoupon,
    adminAdjustCustomerPoints,
    adminUpsertSystemSetting,
  } = useStore()
  const { location } = useRouterLocation()

  const [branchFilter, setBranchFilter] = useState<string>('all')
  const [selectedCatalogBranchId, setSelectedCatalogBranchId] = useState<string>('1')
  const [editingSkuId, setEditingSkuId] = useState<string | null>(null)
  const [editListPrice, setEditListPrice] = useState<number>(40000)
  const [editPromoPrice, setEditPromoPrice] = useState<string>('')
  const [editPromoBadge, setEditPromoBadge] = useState<string>('')
  const [editAvailQty, setEditAvailQty] = useState<number>(20)

  const [lotSkuId, setLotSkuId] = useState<string>('120')
  const [lotCode, setLotCode] = useState<string>('LOT-NEW-20261221')
  const [lotQty, setLotQty] = useState<number>(20)
  const [lotCost, setLotCost] = useState<number>(21000)
  const [lotExpiry, setLotExpiry] = useState<string>('2026-12-28')

  const [postTitle, setPostTitle] = useState('')
  const [postExcerpt, setPostExcerpt] = useState('')
  const [postContent, setPostContent] = useState('')
  const [postCatId, setPostCatId] = useState('pc-1')

  const [cpCode, setCpCode] = useState('')
  const [cpDesc, setCpDesc] = useState('')
  const [cpType, setCpType] = useState<'percent' | 'fixed'>('percent')
  const [cpVal, setCpVal] = useState<number>(10)
  const [cpMax, setCpMax] = useState<number>(20000)
  const [cpMin, setCpMin] = useState<number>(50000)
  const [cpTier, setCpTier] = useState<CouponRecord['required_tier']>(null)

  const [settingKey, setSettingKey] = useState('loyalty.point_value_vnd')
  const [settingVal, setSettingVal] = useState('500')

  if (!currentUser || currentUser.audience !== 'ADMIN_WEB') {
    return (
      <div className="page-shell" style={{ maxWidth: 620 }}>
        <div className="card card-pad" style={{ textAlign: 'center', padding: '40px 28px' }}>
          <div
            style={{
              width: 44,
              height: 44,
              borderRadius: 10,
              background: 'var(--sale-soft)',
              color: 'var(--sale)',
              display: 'inline-flex',
              alignItems: 'center',
              justifyContent: 'center',
              marginBottom: 12,
            }}
          >
            <Lock size={20} />
          </div>
          <h1 style={{ margin: '0 0 8px', fontSize: '1.22rem', color: 'var(--ink-900)' }}>
            Khu vực dành cho Nhân sự Quản trị
          </h1>
          <p style={{ margin: '0 0 20px', fontSize: '0.87rem', color: 'var(--ink-600)' }}>
            Tài khoản hiện tại không có quyền truy cập phân hệ điều hành chuỗi và chi nhánh.
          </p>
          <div style={{ display: 'flex', justifyContent: 'center', gap: 10, flexWrap: 'wrap' }}>
            <button
              type="button"
              className="btn btn-primary btn-sm"
              onClick={() => switchDemoAccount('1')}
            >
              Chuyển sang Admin Toàn Chuỗi
            </button>
            <button
              type="button"
              className="btn btn-outline btn-sm"
              onClick={() => switchDemoAccount('10')}
            >
              Chuyển sang Quản lý CN Quận 1
            </button>
            <AppLink to="/" className="btn btn-ghost btn-sm">
              <ArrowLeft size={14} />
              <span>Về cửa hàng</span>
            </AppLink>
          </div>
        </div>
        <DemoIntegrationBar />
        <ToastViewport />
      </div>
    )
  }

  const subPath = location.pathname.replace(/^\/admin\/?/, '') || 'dashboard'

  const adminNav = [
    { key: 'dashboard', to: '/admin', label: 'Tổng quan', Icon: LayoutDashboard },
    { key: 'orders', to: '/admin/orders', label: 'Đơn hàng & Giao nhận', Icon: ClipboardList },
    { key: 'catalog', to: '/admin/catalog', label: 'Giá bán & Lô kho', Icon: Boxes },
    { key: 'branches', to: '/admin/branches', label: 'Chi nhánh', Icon: Store },
    { key: 'cms', to: '/admin/cms', label: 'Tin tức & Bình luận', Icon: Newspaper },
    { key: 'promotions', to: '/admin/promotions', label: 'Khuyến mãi & CRM', Icon: TicketPercent },
    { key: 'system', to: '/admin/system', label: 'Nhân sự & Cấu hình', Icon: Settings2 },
  ]

  const effectiveOrders =
    branchFilter === 'all'
      ? db.orders
      : db.orders.filter((o) => o.branch_id === branchFilter)

  const completedOrders = effectiveOrders.filter((o) => o.state === 'COMPLETED')
  const refundedTotal = db.returns
    .filter(
      (r) =>
        r.status === 'refunded' &&
        (branchFilter === 'all' || r.branch_id === branchFilter),
    )
    .reduce((s, r) => s + r.refund_vnd, 0)

  const netGoodsRevenue = Math.max(
    0,
    completedOrders.reduce(
      (s, o) => s + Math.max(0, o.total_vnd - o.shipping_fee_vnd),
      0,
    ) - refundedTotal,
  )

  const pendingCodTotal = effectiveOrders
    .filter((o) => o.delivery && o.delivery.cod_vnd > 0 && !o.delivery.cod_settled)
    .reduce((s, o) => s + (o.delivery?.cod_vnd ?? 0), 0)

  const pendingComments = db.posts.flatMap((p) =>
    p.comments
      .filter((c) => c.status === 'pending')
      .map((c) => ({ ...c, post_id: p.id, post_title: p.title })),
  )

  return (
    <>
      <div className="admin-shell">
        <aside className="admin-sidebar">
          <div className="admin-sidebar-brand">
            <div>
              <div style={{ fontWeight: 800, fontSize: '0.98rem', color: 'var(--ink-900)', letterSpacing: '-0.02em' }}>
                FRESHMART OPS
              </div>
              <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)', marginTop: 2 }}>
                {currentUser.display_name} ·{' '}
                {currentUser.is_chain_admin
                  ? 'Toàn chuỗi'
                  : `Chi nhánh #${currentUser.branch_ids.join(',')}`}
              </div>
            </div>
          </div>

          <div className="admin-nav-list">
            {adminNav.map(({ key, to, label, Icon }) => {
              const active =
                key === 'dashboard'
                  ? subPath === 'dashboard'
                  : subPath.startsWith(key)
              return (
                <AppLink
                  key={key}
                  to={to}
                  className={`admin-nav-item ${active ? 'active' : ''}`}
                >
                  <Icon size={16} strokeWidth={1.8} />
                  <span>{label}</span>
                </AppLink>
              )
            })}
          </div>

          <div style={{ marginTop: 'auto', paddingTop: 12 }}>
            <AppLink to="/" className="admin-nav-item">
              <ArrowLeft size={15} />
              <span>Về trang bán hàng</span>
            </AppLink>
          </div>
        </aside>

        <main className="admin-main">
          <div
            className="card card-pad"
            style={{
              marginBottom: 20,
              display: 'flex',
              flexWrap: 'wrap',
              justifyContent: 'space-between',
              alignItems: 'center',
              gap: 12,
            }}
          >
            <div>
              <div style={{ fontWeight: 700, fontSize: '1.08rem', color: 'var(--ink-900)' }}>
                Hệ thống Điều hành Cửa hàng
              </div>
              <div style={{ fontSize: '0.81rem', color: 'var(--ink-500)', marginTop: 2 }}>
                Vai trò hiện tại: <strong>{currentUser.role_label}</strong>
              </div>
            </div>

            <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
              <span style={{ fontSize: '0.81rem', color: 'var(--ink-600)', fontWeight: 500 }}>
                Chi nhánh:
              </span>
              <select
                className="select"
                style={{ width: 230 }}
                value={branchFilter}
                onChange={(e) => setBranchFilter(e.target.value)}
              >
                <option value="all">Tất cả chi nhánh (4)</option>
                {db.branches.map((b) => (
                  <option key={b.id} value={b.id}>
                    {b.code} · {b.name}
                  </option>
                ))}
              </select>
            </div>
          </div>

          {/* 1. DASHBOARD */}
          {subPath === 'dashboard' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-4">
                <div className="card card-pad tabular">
                  <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)', fontWeight: 600 }}>
                    Doanh thu hàng thuần
                  </div>
                  <div style={{ fontSize: '1.42rem', fontWeight: 800, color: 'var(--ink-900)', margin: '6px 0 3px' }}>
                    {formatVnd(netGoodsRevenue)}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                    Đã trừ hoàn trả ({formatVnd(refundedTotal)})
                  </div>
                </div>

                <div className="card card-pad tabular">
                  <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)', fontWeight: 600 }}>
                    Đơn hàng trực tuyến
                  </div>
                  <div style={{ fontSize: '1.42rem', fontWeight: 800, color: 'var(--ink-900)', margin: '6px 0 3px' }}>
                    {effectiveOrders.length}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                    Hoàn tất: {completedOrders.length} · Đang mở:{' '}
                    {effectiveOrders.filter((o) => o.state !== 'COMPLETED' && o.state !== 'CANCELLED').length}
                  </div>
                </div>

                <div className="card card-pad tabular">
                  <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)', fontWeight: 600 }}>
                    COD chờ nộp quỹ
                  </div>
                  <div style={{ fontSize: '1.42rem', fontWeight: 800, color: 'var(--warn)', margin: '6px 0 3px' }}>
                    {formatVnd(pendingCodTotal)}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                    Đối soát riêng theo ca giao
                  </div>
                </div>

                <div className="card card-pad tabular">
                  <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)', fontWeight: 600 }}>
                    Tác vụ chờ duyệt
                  </div>
                  <div style={{ fontSize: '1.42rem', fontWeight: 800, color: 'var(--ink-900)', margin: '6px 0 3px' }}>
                    {pendingComments.length + db.returns.filter((r) => r.status === 'pending').length}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                    {pendingComments.length} bình luận ·{' '}
                    {db.returns.filter((r) => r.status === 'pending').length} phiếu trả hàng
                  </div>
                </div>
              </div>

              <div className="grid-2">
                <section className="card card-pad">
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 }}>
                    <h2 style={{ margin: 0, fontSize: '1rem', color: 'var(--ink-900)' }}>
                      Đơn hàng gần đây
                    </h2>
                    <AppLink to="/admin/orders" className="btn btn-sm btn-outline">
                      Điều phối đơn
                    </AppLink>
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {effectiveOrders.slice(0, 5).map((ord) => (
                      <div
                        key={ord.id}
                        className="tabular"
                        style={{
                          padding: '10px 12px',
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          gap: 8,
                          flexWrap: 'wrap',
                        }}
                      >
                        <div style={{ fontSize: '0.84rem' }}>
                          <strong style={{ color: 'var(--ink-900)' }}>#{ord.number}</strong> · {ord.customer_name}
                          <div style={{ color: 'var(--ink-500)', fontSize: '0.76rem', marginTop: 2 }}>
                            {ord.branch_name} · {formatVnd(ord.total_vnd)} ({ord.payment_method})
                          </div>
                        </div>
                        <OrderStateBadge state={ord.state} />
                      </div>
                    ))}
                  </div>
                </section>

                <section className="card card-pad">
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 12 }}>
                    <h2 style={{ margin: 0, fontSize: '1rem', color: 'var(--ink-900)' }}>
                      Theo dõi lô hàng FEFO
                    </h2>
                    <AppLink to="/admin/catalog" className="btn btn-sm btn-outline">
                      Quản lý kho
                    </AppLink>
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.inventoryLots.slice(0, 4).map((lot) => (
                      <div
                        key={lot.id}
                        className="tabular"
                        style={{
                          padding: '10px 12px',
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          gap: 8,
                          fontSize: '0.83rem',
                        }}
                      >
                        <div>
                          <strong style={{ color: 'var(--ink-900)' }}>{lot.lot_code}</strong> · {lot.sku_name}
                          <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)', marginTop: 2 }}>
                            {lot.branch_name} · Tồn: {lot.on_hand_qty} (Giữ: {lot.reserved_qty}) · HSD:{' '}
                            {formatDateVn(lot.expires_at)}
                          </div>
                        </div>
                        <span
                          className={`badge ${lot.status === 'near_expiry' ? 'badge-amber' : 'badge-emerald'}`}
                        >
                          {lot.status === 'near_expiry' ? 'Cận hạn' : 'Đạt chuẩn'}
                        </span>
                      </div>
                    ))}
                  </div>
                </section>
              </div>
            </div>
          )}

          {/* 2. ĐƠN HÀNG & ĐỔI TRẢ */}
          {subPath.startsWith('orders') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <section className="card card-pad">
                <h2 style={{ margin: '0 0 6px', fontSize: '1.05rem', color: 'var(--ink-900)' }}>
                  Xử lý đơn hàng & Đối soát tiền thu hộ (COD)
                </h2>
                <p style={{ margin: '0 0 14px', fontSize: '0.82rem', color: 'var(--ink-500)' }}>
                  Nhân sự chỉ được phép chuyển trạng thái đơn thuộc phạm vi chi nhánh được phân công.
                </p>

                <div className="table-wrap">
                  <table className="data-table tabular">
                    <thead>
                      <tr>
                        <th>Mã đơn / Chi nhánh</th>
                        <th>Khách hàng</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th>Giao nhận & COD</th>
                        <th>Cập nhật</th>
                      </tr>
                    </thead>
                    <tbody>
                      {effectiveOrders.map((ord) => {
                        const nextStates = getNextAllowedAdminStates(ord.state)
                        const hasScope = canStaffManageBranch(currentUser, ord.branch_id)
                        const branchShippers = db.staff.filter(
                          (s) =>
                            s.role_code === 'SHIPPER' &&
                            (s.branch_id === ord.branch_id || s.branch_id === null),
                        )
                        const defaultShipper = branchShippers[0]?.name ?? 'Đỗ Thành Đạt'

                        return (
                          <tr key={ord.id}>
                            <td>
                              <strong style={{ color: 'var(--ink-900)' }}>#{ord.number}</strong>
                              <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)' }}>
                                {ord.branch_name}
                              </div>
                            </td>
                            <td>
                              {ord.customer_name}
                              <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)' }}>
                                {ord.customer_phone}
                              </div>
                            </td>
                            <td>
                              <strong>{formatVnd(ord.total_vnd)}</strong>
                              <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                                {ord.payment_method} · {ord.payment_status}
                              </div>
                            </td>
                            <td>
                              <OrderStateBadge state={ord.state} />
                            </td>
                            <td style={{ fontSize: '0.8rem' }}>
                              {ord.delivery ? (
                                <>
                                  <div>
                                    {ord.delivery.shipper_name} ({ord.delivery.status})
                                  </div>
                                  <div style={{ marginTop: 2 }}>
                                    COD: <strong>{formatVnd(ord.delivery.cod_vnd)}</strong>{' '}
                                    {ord.delivery.cod_vnd > 0 && (
                                      <span
                                        className={`badge ${ord.delivery.cod_settled ? 'badge-emerald' : 'badge-amber'}`}
                                      >
                                        {ord.delivery.cod_settled ? 'Đã nộp' : 'Chưa nộp'}
                                      </span>
                                    )}
                                  </div>
                                </>
                              ) : (
                                <span style={{ color: 'var(--ink-400)' }}>Chưa phân công</span>
                              )}
                            </td>
                            <td>
                              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                                {nextStates.map((st) => (
                                  <button
                                    key={st}
                                    type="button"
                                    className={`btn btn-sm ${st === 'CANCELLED' || st === 'DELIVERY_EXCEPTION' ? 'btn-danger' : 'btn-primary'}`}
                                    title={hasScope ? '' : 'Ngoài phạm vi chi nhánh được phân công'}
                                    onClick={() =>
                                      adminTransitionOrderState(
                                        ord.id,
                                        st,
                                        undefined,
                                        defaultShipper,
                                      )
                                    }
                                  >
                                    {st}
                                  </button>
                                ))}

                                {ord.delivery &&
                                  ord.delivery.cod_vnd > 0 &&
                                  !ord.delivery.cod_settled &&
                                  ord.state === 'COMPLETED' && (
                                    <button
                                      type="button"
                                      className="btn btn-sm btn-outline"
                                      onClick={() => adminSettleOrderCod(ord.id)}
                                    >
                                      Xác nhận nộp COD
                                    </button>
                                  )}
                              </div>
                            </td>
                          </tr>
                        )
                      })}
                    </tbody>
                  </table>
                </div>
              </section>

              <section className="card card-pad">
                <h2 style={{ margin: '0 0 12px', fontSize: '1.05rem', color: 'var(--ink-900)' }}>
                  Yêu cầu đổi / trả hàng
                </h2>
                <div className="table-wrap">
                  <table className="data-table tabular">
                    <thead>
                      <tr>
                        <th>Mã phiếu / Đơn gốc</th>
                        <th>Khách hàng & Lý do</th>
                        <th>Sản phẩm trả</th>
                        <th>Tiền hoàn</th>
                        <th>Trạng thái</th>
                        <th>Xử lý</th>
                      </tr>
                    </thead>
                    <tbody>
                      {db.returns.map((ret) => (
                        <tr key={ret.id}>
                          <td>
                            <strong>#{ret.id}</strong>
                            <div style={{ fontSize: '0.76rem', color: 'var(--ink-500)' }}>
                              #{ret.order_number}
                            </div>
                          </td>
                          <td>
                            <strong>{ret.customer_name}</strong>
                            <div style={{ fontSize: '0.78rem', color: 'var(--ink-600)' }}>
                              {ret.reason}
                            </div>
                          </td>
                          <td style={{ fontSize: '0.8rem' }}>
                            {ret.items.map((i) => `${i.name} (x${i.qty})`).join(', ')}
                          </td>
                          <td>
                            <strong>{formatVnd(ret.refund_vnd)}</strong>
                          </td>
                          <td>
                            <span
                              className={`badge ${
                                ret.status === 'refunded'
                                  ? 'badge-emerald'
                                  : ret.status === 'rejected'
                                    ? 'badge-red'
                                    : 'badge-amber'
                              }`}
                            >
                              {ret.status}
                            </span>
                          </td>
                          <td>
                            {ret.status === 'pending' ? (
                              <div style={{ display: 'flex', gap: 6 }}>
                                <button
                                  type="button"
                                  className="btn btn-sm btn-primary"
                                  onClick={() => adminReviewReturnRequest(ret.id, true)}
                                >
                                  Duyệt hoàn tiền
                                </button>
                                <button
                                  type="button"
                                  className="btn btn-sm btn-danger"
                                  onClick={() => adminReviewReturnRequest(ret.id, false)}
                                >
                                  Từ chối
                                </button>
                              </div>
                            ) : (
                              <span style={{ fontSize: '0.78rem', color: 'var(--ink-500)' }}>
                                {ret.reviewed_by}
                              </span>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </section>
            </div>
          )}

          {/* 3. CATALOG & KHO FEFO */}
          {subPath.startsWith('catalog') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <section className="card card-pad">
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 14 }}>
                  <div>
                    <h2 style={{ margin: 0, fontSize: '1.05rem', color: 'var(--ink-900)' }}>
                      Giá bán & Tồn kho theo Chi nhánh
                    </h2>
                    <div style={{ fontSize: '0.8rem', color: 'var(--ink-500)' }}>
                      Thay đổi sẽ được áp dụng ngay trên trang mua hàng của chi nhánh tương ứng.
                    </div>
                  </div>

                  <select
                    className="select"
                    style={{ width: 250 }}
                    value={selectedCatalogBranchId}
                    onChange={(e) => setSelectedCatalogBranchId(e.target.value)}
                  >
                    {db.branches.map((b) => (
                      <option key={b.id} value={b.id}>
                        {b.name}
                      </option>
                    ))}
                  </select>
                </div>

                <div className="table-wrap">
                  <table className="data-table tabular">
                    <thead>
                      <tr>
                        <th>Sản phẩm</th>
                        <th>Giá niêm yết</th>
                        <th>Giá ưu đãi</th>
                        <th>Tồn bán được</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                      </tr>
                    </thead>
                    <tbody>
                      {db.baseSkus.map((sku) => {
                        const ov = db.branchOverrides.find(
                          (o) =>
                            o.branch_id === selectedCatalogBranchId &&
                            o.sku_id === sku.id,
                        )
                        if (!ov) return null
                        const isEditing = editingSkuId === sku.id

                        return (
                          <tr key={sku.id}>
                            <td>
                              <strong style={{ color: 'var(--ink-900)' }}>{sku.name}</strong>
                              <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                                {sku.sku} · {sku.barcode}
                              </div>
                            </td>
                            <td>
                              {isEditing ? (
                                <input
                                  type="number"
                                  className="input tabular"
                                  style={{ width: 104 }}
                                  value={editListPrice}
                                  onChange={(e) =>
                                    setEditListPrice(Number.parseInt(e.target.value, 10) || 0)
                                  }
                                />
                              ) : (
                                formatVnd(ov.list_price_vnd)
                              )}
                            </td>
                            <td>
                              {isEditing ? (
                                <div style={{ display: 'flex', gap: 6 }}>
                                  <input
                                    type="number"
                                    className="input tabular"
                                    style={{ width: 96 }}
                                    placeholder="Không giảm"
                                    value={editPromoPrice}
                                    onChange={(e) => setEditPromoPrice(e.target.value)}
                                  />
                                  <input
                                    className="input"
                                    style={{ width: 120 }}
                                    placeholder="Nhãn"
                                    value={editPromoBadge}
                                    onChange={(e) => setEditPromoBadge(e.target.value)}
                                  />
                                </div>
                              ) : ov.promo_price_vnd ? (
                                <span style={{ color: 'var(--sale)', fontWeight: 600 }}>
                                  {formatVnd(ov.promo_price_vnd)}
                                </span>
                              ) : (
                                '—'
                              )}
                            </td>
                            <td>
                              {isEditing ? (
                                <input
                                  type="number"
                                  className="input tabular"
                                  style={{ width: 80 }}
                                  value={editAvailQty}
                                  onChange={(e) =>
                                    setEditAvailQty(Number.parseInt(e.target.value, 10) || 0)
                                  }
                                />
                              ) : (
                                <strong>
                                  {ov.available_qty} {sku.unit.name.toLowerCase()}
                                </strong>
                              )}
                            </td>
                            <td>
                              <span
                                className={`badge ${ov.is_active ? 'badge-emerald' : 'badge-slate'}`}
                              >
                                {ov.is_active ? 'Đang bán' : 'Tạm ẩn'}
                              </span>
                            </td>
                            <td>
                              {isEditing ? (
                                <div style={{ display: 'flex', gap: 6 }}>
                                  <button
                                    type="button"
                                    className="btn btn-sm btn-primary"
                                    onClick={() => {
                                      const promoNum = editPromoPrice.trim()
                                        ? Number.parseInt(editPromoPrice, 10)
                                        : null
                                      const ok = adminUpdateBranchSku(
                                        selectedCatalogBranchId,
                                        sku.id,
                                        {
                                          listPriceVnd: editListPrice,
                                          promoPriceVnd: promoNum,
                                          promoBadge: promoNum
                                            ? editPromoBadge || 'Giá ưu đãi'
                                            : null,
                                          availableQty: editAvailQty,
                                          isActive: ov.is_active,
                                        },
                                      )
                                      if (ok) setEditingSkuId(null)
                                    }}
                                  >
                                    Lưu
                                  </button>
                                  <button
                                    type="button"
                                    className="btn btn-sm btn-outline"
                                    onClick={() => setEditingSkuId(null)}
                                  >
                                    Hủy
                                  </button>
                                </div>
                              ) : (
                                <button
                                  type="button"
                                  className="btn btn-sm btn-outline"
                                  onClick={() => {
                                    setEditingSkuId(sku.id)
                                    setEditListPrice(ov.list_price_vnd)
                                    setEditPromoPrice(
                                      ov.promo_price_vnd ? String(ov.promo_price_vnd) : '',
                                    )
                                    setEditPromoBadge(ov.promo_badge ?? '')
                                    setEditAvailQty(ov.available_qty)
                                  }}
                                >
                                  Chỉnh sửa
                                </button>
                              )}
                            </td>
                          </tr>
                        )
                      })}
                    </tbody>
                  </table>
                </div>
              </section>

              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
                    Nhập lô hàng mới (FEFO)
                  </h2>
                  <form
                    onSubmit={(e) => {
                      e.preventDefault()
                      adminReceiveInventoryLot({
                        branchId: selectedCatalogBranchId,
                        skuId: lotSkuId,
                        lotCode,
                        qty: lotQty,
                        costVnd: lotCost,
                        expiresAt: lotExpiry,
                      })
                    }}
                  >
                    <div className="field-group">
                      <label className="field-label">Sản phẩm</label>
                      <select
                        className="select"
                        value={lotSkuId}
                        onChange={(e) => setLotSkuId(e.target.value)}
                      >
                        {db.baseSkus.map((s) => (
                          <option key={s.id} value={s.id}>
                            {s.sku} · {s.name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="grid-2">
                      <div className="field-group">
                        <label className="field-label">Mã lô</label>
                        <input
                          className="input"
                          value={lotCode}
                          onChange={(e) => setLotCode(e.target.value)}
                        />
                      </div>
                      <div className="field-group">
                        <label className="field-label">Hạn sử dụng</label>
                        <input
                          type="date"
                          className="input"
                          value={lotExpiry}
                          onChange={(e) => setLotExpiry(e.target.value)}
                        />
                      </div>
                    </div>
                    <div className="grid-2">
                      <div className="field-group">
                        <label className="field-label">Số lượng nhập</label>
                        <input
                          type="number"
                          className="input tabular"
                          min={1}
                          value={lotQty}
                          onChange={(e) =>
                            setLotQty(Number.parseInt(e.target.value, 10) || 1)
                          }
                        />
                      </div>
                      <div className="field-group">
                        <label className="field-label">Giá vốn đơn vị (VND)</label>
                        <input
                          type="number"
                          className="input tabular"
                          value={lotCost}
                          onChange={(e) =>
                            setLotCost(Number.parseInt(e.target.value, 10) || 0)
                          }
                        />
                      </div>
                    </div>
                    <button type="submit" className="btn btn-primary btn-sm">
                      Xác nhận nhập kho
                    </button>
                  </form>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
                    Lô hàng đang lưu kho
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.inventoryLots.map((lot) => (
                      <div
                        key={lot.id}
                        className="tabular"
                        style={{
                          padding: '10px 12px',
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          fontSize: '0.82rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong style={{ color: 'var(--ink-900)' }}>
                            {lot.lot_code} · {lot.sku_code}
                          </strong>
                          <span
                            className={`badge ${lot.status === 'near_expiry' ? 'badge-amber' : 'badge-emerald'}`}
                          >
                            HSD: {formatDateVn(lot.expires_at)}
                          </span>
                        </div>
                        <div style={{ color: 'var(--ink-600)', marginTop: 3 }}>
                          {lot.branch_name} · Tồn thực: <strong>{lot.on_hand_qty}</strong> · Đang giữ:{' '}
                          <strong>{lot.reserved_qty}</strong> · Giá vốn: {formatVnd(lot.cost_vnd)}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>
            </div>
          )}

          {/* 4. CHI NHÁNH */}
          {subPath.startsWith('branches') && (
            <div className="grid-2">
              {db.branches.map((branch) => (
                <section key={branch.id} className="card card-pad">
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap', alignItems: 'center' }}>
                    <div style={{ display: 'flex', gap: 6 }}>
                      <span className="badge badge-slate">{branch.code}</span>
                      <span
                        className={`badge ${branch.online_enabled ? 'badge-emerald' : 'badge-amber'}`}
                      >
                        {branch.online_enabled ? 'Nhận đơn Online' : 'Tạm ngưng Online'}
                      </span>
                    </div>
                    <button
                      type="button"
                      className={`btn btn-sm ${branch.online_enabled ? 'btn-danger' : 'btn-primary'}`}
                      onClick={() =>
                        adminToggleBranchOnline(
                          branch.id,
                          !branch.online_enabled,
                          'Tạm ngưng nhận đơn để kiểm kê định kỳ',
                        )
                      }
                    >
                      {branch.online_enabled ? 'Tạm ngưng đơn' : 'Mở nhận đơn'}
                    </button>
                  </div>

                  <h3 style={{ margin: '12px 0 4px', fontSize: '1.02rem', color: 'var(--ink-900)' }}>
                    {branch.name}
                  </h3>
                  <div style={{ fontSize: '0.84rem', color: 'var(--ink-600)' }}>
                    {branch.address} · {branch.phone}
                  </div>
                  <div className="tabular" style={{ fontSize: '0.81rem', color: 'var(--ink-500)', marginTop: 8 }}>
                    {branch.delivery_zones
                      .map(
                        (z) =>
                          `${z.name}: phí ${formatVnd(z.fee_vnd)}, tối thiểu ${formatVnd(z.min_order_vnd)}`,
                      )
                      .join(' · ')}
                  </div>
                </section>
              ))}
            </div>
          )}

          {/* 5. CMS TIN TỨC & BÌNH LUẬN */}
          {subPath.startsWith('cms') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Đăng bài viết mới
                  </h2>
                  <form
                    onSubmit={(e) => {
                      e.preventDefault()
                      if (!postTitle.trim() || !postContent.trim()) return
                      const ok = adminCreateCmsPost({
                        title: postTitle,
                        excerpt: postExcerpt || postContent.slice(0, 110),
                        content: postContent,
                        categoryId: postCatId,
                        publishNow: true,
                      })
                      if (ok) {
                        setPostTitle('')
                        setPostExcerpt('')
                        setPostContent('')
                      }
                    }}
                  >
                    <div className="field-group">
                      <label className="field-label">Chuyên mục</label>
                      <select
                        className="select"
                        value={postCatId}
                        onChange={(e) => setPostCatId(e.target.value)}
                      >
                        {db.postCategories.map((c) => (
                          <option key={c.id} value={c.id}>
                            {c.name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="field-group">
                      <label className="field-label">Tiêu đề</label>
                      <input
                        className="input"
                        placeholder="Nhập tiêu đề bài viết..."
                        value={postTitle}
                        onChange={(e) => setPostTitle(e.target.value)}
                      />
                    </div>
                    <div className="field-group">
                      <label className="field-label">Tóm tắt ngắn</label>
                      <input
                        className="input"
                        value={postExcerpt}
                        onChange={(e) => setPostExcerpt(e.target.value)}
                      />
                    </div>
                    <div className="field-group">
                      <label className="field-label">Nội dung chi tiết</label>
                      <textarea
                        className="textarea"
                        rows={4}
                        value={postContent}
                        onChange={(e) => setPostContent(e.target.value)}
                      />
                    </div>
                    <button type="submit" className="btn btn-primary btn-sm">
                      Xuất bản bài viết
                    </button>
                  </form>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Kiểm duyệt bình luận ({pendingComments.length} chờ duyệt)
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                    {db.posts.flatMap((p) =>
                      p.comments.map((cm) => (
                        <div
                          key={cm.id}
                          style={{
                            border: '1px solid var(--border)',
                            borderRadius: 'var(--radius-sm)',
                            padding: '11px 13px',
                            background:
                              cm.status === 'pending' ? 'var(--warn-soft)' : 'var(--bg-surface)',
                            fontSize: '0.83rem',
                          }}
                        >
                          <div style={{ display: 'flex', justifyContent: 'space-between', gap: 6 }}>
                            <strong style={{ color: 'var(--ink-900)' }}>
                              {cm.author_name}{' '}
                              <span style={{ fontWeight: 400, color: 'var(--ink-500)' }}>
                                · {p.title.slice(0, 34)}...
                              </span>
                            </strong>
                            <span
                              className={`badge ${
                                cm.status === 'approved'
                                  ? 'badge-emerald'
                                  : cm.status === 'hidden'
                                    ? 'badge-red'
                                    : 'badge-amber'
                              }`}
                            >
                              {cm.status}
                            </span>
                          </div>
                          <div style={{ margin: '6px 0 8px', color: 'var(--ink-700)' }}>
                            {cm.content}
                          </div>
                          <div style={{ display: 'flex', gap: 6 }}>
                            {cm.status !== 'approved' && (
                              <button
                                type="button"
                                className="btn btn-sm btn-primary"
                                onClick={() => adminModerateComment(p.id, cm.id, 'approved')}
                              >
                                Duyệt
                              </button>
                            )}
                            {cm.status !== 'hidden' && (
                              <button
                                type="button"
                                className="btn btn-sm btn-danger"
                                onClick={() => adminModerateComment(p.id, cm.id, 'hidden')}
                              >
                                Ẩn
                              </button>
                            )}
                          </div>
                        </div>
                      )),
                    )}
                  </div>
                </section>
              </div>

              <section className="card card-pad">
                <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                  Danh sách bài viết
                </h2>
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Tiêu đề</th>
                        <th>Chuyên mục</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                      </tr>
                    </thead>
                    <tbody>
                      {db.posts.map((p) => (
                        <tr key={p.id}>
                          <td>
                            <strong style={{ color: 'var(--ink-900)' }}>{p.title}</strong>
                            <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                              /tin-tuc/{p.slug}
                            </div>
                          </td>
                          <td>{p.category.name}</td>
                          <td>
                            <span
                              className={`badge ${p.status === 'published' ? 'badge-emerald' : 'badge-slate'}`}
                            >
                              {p.status}
                            </span>
                          </td>
                          <td>
                            {p.status === 'published' ? (
                              <button
                                type="button"
                                className="btn btn-sm btn-danger"
                                onClick={() => adminTogglePostPublish(p.id, 'archived')}
                              >
                                Gỡ bài
                              </button>
                            ) : (
                              <button
                                type="button"
                                className="btn btn-sm btn-primary"
                                onClick={() => adminTogglePostPublish(p.id, 'published')}
                              >
                                Xuất bản
                              </button>
                            )}
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </section>
            </div>
          )}

          {/* 6. KHUYẾN MÃI & CRM */}
          {subPath.startsWith('promotions') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Tạo mã giảm giá mới
                  </h2>
                  <form
                    onSubmit={(e) => {
                      e.preventDefault()
                      if (!cpCode.trim()) return
                      const ok = adminCreateCoupon({
                        code: cpCode,
                        description: cpDesc || `Mã ưu đãi ${cpCode.toUpperCase()}`,
                        discountType: cpType,
                        discountValue: cpVal,
                        maxDiscountVnd: cpMax,
                        minSubtotalVnd: cpMin,
                        requiredTier: cpTier,
                      })
                      if (ok) {
                        setCpCode('')
                        setCpDesc('')
                      }
                    }}
                  >
                    <div className="grid-2">
                      <div className="field-group">
                        <label className="field-label">Mã giảm giá</label>
                        <input
                          className="input"
                          placeholder="Ví dụ: TET2027"
                          value={cpCode}
                          onChange={(e) => setCpCode(e.target.value.toUpperCase())}
                        />
                      </div>
                      <div className="field-group">
                        <label className="field-label">Hạng áp dụng</label>
                        <select
                          className="select"
                          value={cpTier ?? ''}
                          onChange={(e) =>
                            setCpTier(
                              e.target.value
                                ? (e.target.value as CouponRecord['required_tier'])
                                : null,
                            )
                          }
                        >
                          <option value="">Mọi khách hàng</option>
                          <option value="SILVER">Từ Hạng Bạc</option>
                          <option value="GOLD">Chỉ Hạng Vàng</option>
                        </select>
                      </div>
                    </div>
                    <div className="grid-3">
                      <div className="field-group">
                        <label className="field-label">Hình thức</label>
                        <select
                          className="select"
                          value={cpType}
                          onChange={(e) =>
                            setCpType(e.target.value as 'percent' | 'fixed')
                          }
                        >
                          <option value="percent">Theo %</option>
                          <option value="fixed">Số tiền VND</option>
                        </select>
                      </div>
                      <div className="field-group">
                        <label className="field-label">Mức giảm</label>
                        <input
                          type="number"
                          className="input tabular"
                          value={cpVal}
                          onChange={(e) =>
                            setCpVal(Number.parseInt(e.target.value, 10) || 0)
                          }
                        />
                      </div>
                      <div className="field-group">
                        <label className="field-label">Giảm tối đa</label>
                        <input
                          type="number"
                          className="input tabular"
                          value={cpMax}
                          onChange={(e) =>
                            setCpMax(Number.parseInt(e.target.value, 10) || 0)
                          }
                        />
                      </div>
                    </div>
                    <div className="field-group">
                      <label className="field-label">Đơn hàng tối thiểu (VND)</label>
                      <input
                        type="number"
                        className="input tabular"
                        value={cpMin}
                        onChange={(e) =>
                          setCpMin(Number.parseInt(e.target.value, 10) || 0)
                        }
                      />
                    </div>
                    <button type="submit" className="btn btn-primary btn-sm">
                      Phát hành mã
                    </button>
                  </form>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Mã giảm giá đang mở
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.coupons.map((cp) => (
                      <div
                        key={cp.id}
                        className="tabular"
                        style={{
                          padding: '10px 12px',
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          fontSize: '0.82rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong style={{ color: 'var(--ink-900)' }}>{cp.code}</strong>
                          <span className="badge badge-slate">
                            Đã dùng {cp.used_count}/{cp.usage_limit}
                          </span>
                        </div>
                        <div style={{ color: 'var(--ink-600)', marginTop: 3 }}>
                          {cp.description}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>

              <section className="card card-pad">
                <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                  Khách hàng thành viên (CRM)
                </h2>
                <div className="table-wrap">
                  <table className="data-table tabular">
                    <thead>
                      <tr>
                        <th>Khách hàng</th>
                        <th>Hạng & Chi tiêu năm</th>
                        <th>Điểm khả dụng</th>
                        <th>Ghi chú chăm sóc</th>
                        <th>Điều chỉnh</th>
                      </tr>
                    </thead>
                    <tbody>
                      {Object.values(db.identities)
                        .filter((u) => u.customer !== null)
                        .map((u) => {
                          const c = u.customer!
                          return (
                            <tr key={u.user_id}>
                              <td>
                                <strong style={{ color: 'var(--ink-900)' }}>{c.full_name}</strong>
                                <div style={{ fontSize: '0.75rem', color: 'var(--ink-500)' }}>
                                  {c.customer_code} · {c.phone}
                                </div>
                              </td>
                              <td>
                                <TierBadge tier={c.membership.tier.code} />
                                <div style={{ fontSize: '0.76rem', marginTop: 3 }}>
                                  {formatVnd(c.membership.qualified_spend_vnd)}
                                </div>
                              </td>
                              <td>
                                <strong>
                                  {c.loyalty.points_balance - c.loyalty.reserved_points} điểm
                                </strong>{' '}
                                (Giữ: {c.loyalty.reserved_points})
                              </td>
                              <td style={{ fontSize: '0.78rem' }}>
                                <div>{c.tags.join(' · ')}</div>
                                <div style={{ color: 'var(--ink-500)' }}>
                                  {c.crm_notes[0] ?? '—'}
                                </div>
                              </td>
                              <td>
                                <button
                                  type="button"
                                  className="btn btn-sm btn-outline"
                                  onClick={() =>
                                    adminAdjustCustomerPoints(
                                      u.user_id,
                                      10,
                                      'Cộng điểm chăm sóc khách hàng',
                                    )
                                  }
                                >
                                  +10 điểm
                                </button>
                              </td>
                            </tr>
                          )
                        })}
                    </tbody>
                  </table>
                </div>
              </section>
            </div>
          )}

          {/* 7. SYSTEM SETTINGS & POS */}
          {subPath.startsWith('system') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 6px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Tham số vận hành hệ thống
                  </h2>
                  <p style={{ margin: '0 0 12px', fontSize: '0.8rem', color: 'var(--ink-500)' }}>
                    Đồng bộ với bảng cấu hình trung tâm và áp dụng ngay cho công thức tính giá.
                  </p>

                  <form
                    style={{ display: 'flex', gap: 8, marginBottom: 14, flexWrap: 'wrap' }}
                    onSubmit={(e) => {
                      e.preventDefault()
                      adminUpsertSystemSetting(settingKey, settingVal)
                    }}
                  >
                    <select
                      className="select"
                      style={{ flex: 1, minWidth: 190 }}
                      value={settingKey}
                      onChange={(e) => {
                        setSettingKey(e.target.value)
                        const found = db.systemSettings.find((s) => s.key === e.target.value)
                        if (found) setSettingVal(found.value)
                      }}
                    >
                      {db.systemSettings.map((s) => (
                        <option key={s.id} value={s.key}>
                          {s.key}
                        </option>
                      ))}
                    </select>
                    <input
                      className="input tabular"
                      style={{ width: 104 }}
                      value={settingVal}
                      onChange={(e) => setSettingVal(e.target.value)}
                    />
                    <button type="submit" className="btn btn-primary btn-sm">
                      Cập nhật
                    </button>
                  </form>

                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.systemSettings.map((s) => (
                      <div
                        key={s.id}
                        className="tabular"
                        style={{
                          padding: '9px 11px',
                          background: 'var(--bg-subtle)',
                          borderRadius: 'var(--radius-sm)',
                          fontSize: '0.81rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <span style={{ fontWeight: 600, color: 'var(--ink-900)' }}>{s.key}</span>
                          <strong>{s.value}</strong>
                        </div>
                        <div style={{ color: 'var(--ink-500)', fontSize: '0.75rem', marginTop: 2 }}>
                          {s.description}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 6px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Đối soát két tiền mặt POS
                  </h2>
                  <p style={{ margin: '0 0 12px', fontSize: '0.8rem', color: 'var(--ink-500)' }}>
                    Tiền kỳ vọng = Đầu ca + Bán tiền mặt + COD nộp quầy − Hoàn tiền mặt.
                  </p>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                    {db.posShifts.map((sh) => (
                      <div
                        key={sh.id}
                        className="tabular"
                        style={{
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          padding: '12px 14px',
                          fontSize: '0.83rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong style={{ color: 'var(--ink-900)' }}>
                            {sh.terminal_code} · {sh.branch_name}
                          </strong>
                          <span
                            className={`badge ${sh.status === 'open' ? 'badge-emerald' : 'badge-slate'}`}
                          >
                            {sh.status === 'open' ? 'Đang mở ca' : 'Đã chốt ca'}
                          </span>
                        </div>
                        <div style={{ marginTop: 5, color: 'var(--ink-600)' }}>
                          Thu ngân: {sh.cashier_name} · Đầu ca: {formatVnd(sh.opening_cash_vnd)} · Bán TM:{' '}
                          {formatVnd(sh.cash_sales_vnd)} · COD: {formatVnd(sh.cod_deposited_vnd)} · Hoàn: −
                          {formatVnd(sh.cash_refunds_vnd)}
                        </div>
                        <div style={{ marginTop: 5, fontWeight: 700, color: 'var(--brand)' }}>
                          Số dư kỳ vọng: {formatVnd(sh.expected_cash_vnd)}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>

              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Nhân sự trong ca
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.staff.map((st) => (
                      <div
                        key={st.id}
                        style={{
                          padding: '10px 12px',
                          border: '1px solid var(--border)',
                          borderRadius: 'var(--radius-sm)',
                          fontSize: '0.82rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong style={{ color: 'var(--ink-900)' }}>
                            {st.name} · {st.role_name}
                          </strong>
                          <span className="badge badge-slate">{st.scope_type}</span>
                        </div>
                        <div style={{ color: 'var(--ink-500)', marginTop: 3 }}>
                          {st.branch_name} · {st.shift_label}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 12px', fontSize: '1.04rem', color: 'var(--ink-900)' }}>
                    Nhật ký thao tác quản trị
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.auditLogs.slice(0, 8).map((log) => (
                      <div
                        key={log.id}
                        className="tabular"
                        style={{
                          padding: '9px 11px',
                          background: 'var(--bg-subtle)',
                          borderRadius: 'var(--radius-sm)',
                          fontSize: '0.79rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong style={{ color: 'var(--ink-900)' }}>{log.action}</strong>
                          <span style={{ color: 'var(--ink-400)' }}>{log.request_id}</span>
                        </div>
                        <div style={{ color: 'var(--ink-700)', marginTop: 2 }}>
                          {log.target_label}
                        </div>
                        <div style={{ color: 'var(--ink-400)', fontSize: '0.73rem', marginTop: 2 }}>
                          {log.actor_name} · {log.branch_label} · {formatDateTimeVn(log.created_at)}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>
            </div>
          )}
        </main>
      </div>

      <DemoIntegrationBar />
      <ToastViewport />
    </>
  )
}
