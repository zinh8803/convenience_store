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

  // Form nhập lô FEFO
  const [lotSkuId, setLotSkuId] = useState<string>('120')
  const [lotCode, setLotCode] = useState<string>('LOT-NEW-20261221')
  const [lotQty, setLotQty] = useState<number>(20)
  const [lotCost, setLotCost] = useState<number>(21000)
  const [lotExpiry, setLotExpiry] = useState<string>('2026-12-28')

  // Form CMS
  const [postTitle, setPostTitle] = useState('')
  const [postExcerpt, setPostExcerpt] = useState('')
  const [postContent, setPostContent] = useState('')
  const [postCatId, setPostCatId] = useState('pc-1')

  // Form Coupon
  const [cpCode, setCpCode] = useState('')
  const [cpDesc, setCpDesc] = useState('')
  const [cpType, setCpType] = useState<'percent' | 'fixed'>('percent')
  const [cpVal, setCpVal] = useState<number>(10)
  const [cpMax, setCpMax] = useState<number>(20000)
  const [cpMin, setCpMin] = useState<number>(50000)
  const [cpTier, setCpTier] = useState<CouponRecord['required_tier']>(null)

  // Form seting_system
  const [settingKey, setSettingKey] = useState('loyalty.point_value_vnd')
  const [settingVal, setSettingVal] = useState('500')

  // Guard phân quyền ADMIN_WEB (P1-02: không tải dữ liệu nghiệp vụ admin khi chưa có quyền)
  if (!currentUser || currentUser.audience !== 'ADMIN_WEB') {
    return (
      <>
        <DemoIntegrationBar />
        <div className="container section-block" style={{ maxWidth: 640 }}>
          <div className="card card-pad" style={{ textAlign: 'center', padding: 36 }}>
            <div style={{ fontSize: '2.6rem', marginBottom: 8 }}>🔒</div>
            <span className="badge badge-red">403 FORBIDDEN • ADMIN_WEB GUARD</span>
            <h1 style={{ margin: '10px 0 8px', fontSize: '1.35rem', color: 'var(--slate-900)' }}>
              Yêu cầu phiên Quản trị viên hoặc Quản lý chi nhánh
            </h1>
            <p style={{ margin: '0 0 18px', fontSize: '0.88rem', color: 'var(--slate-600)' }}>
              Phiên hiện tại ({currentUser ? `${currentUser.display_name} - ${currentUser.audience}` : 'Khách chưa đăng nhập'}) không thuộc kênh <code>ADMIN_WEB</code>. Theo chuẩn an toàn P1-02, giao diện chặn tải dữ liệu quản trị trước khi xác minh quyền.
            </p>
            <div style={{ display: 'flex', justifyContent: 'center', gap: 10, flexWrap: 'wrap' }}>
              <button
                type="button"
                className="btn btn-primary"
                onClick={() => switchDemoAccount('1')}
              >
                Đăng nhập nhanh: Admin Toàn Chuỗi
              </button>
              <button
                type="button"
                className="btn btn-amber"
                onClick={() => switchDemoAccount('10')}
              >
                Đăng nhập nhanh: Quản lý CN Quận 1
              </button>
              <AppLink to="/" className="btn btn-outline">
                ← Về Web Mua Hàng
              </AppLink>
            </div>
          </div>
        </div>
        <ToastViewport />
      </>
    )
  }

  const subPath = location.pathname.replace(/^\/admin\/?/, '') || 'dashboard'

  const adminNav = [
    { key: 'dashboard', to: '/admin', label: '📊 Tổng quan & Báo cáo' },
    { key: 'orders', to: '/admin/orders', label: '📦 Đơn hàng, Giao & Đổi trả' },
    { key: 'catalog', to: '/admin/catalog', label: '🍱 Giá SKU & Kho lô FEFO' },
    { key: 'branches', to: '/admin/branches', label: '🏪 Chi nhánh & Vùng giao' },
    { key: 'cms', to: '/admin/cms', label: '📰 CMS Tin tức & Bình luận' },
    { key: 'promotions', to: '/admin/promotions', label: '🏷️ Ưu đãi, Mã & CRM' },
    { key: 'system', to: '/admin/system', label: '⚙️ Nhân sự, POS & Settings' },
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
      <DemoIntegrationBar />

      <div className="admin-shell">
        <aside className="admin-sidebar">
          <div className="admin-sidebar-brand">
            <div style={{ fontWeight: 800, fontSize: '1.08rem', color: '#fff' }}>
              FreshMart Admin
            </div>
            <div style={{ fontSize: '0.76rem', color: '#6ee7b7', marginTop: 2 }}>
              {currentUser.display_name} • {currentUser.is_chain_admin ? 'CHAIN SCOPE' : `BRANCH #${currentUser.branch_ids.join(',')}`}
            </div>
          </div>

          <div className="admin-nav-list">
            {adminNav.map((item) => {
              const active =
                item.key === 'dashboard'
                  ? subPath === 'dashboard'
                  : subPath.startsWith(item.key)
              return (
                <AppLink
                  key={item.key}
                  to={item.to}
                  className={`admin-nav-item ${active ? 'active' : ''}`}
                >
                  {item.label}
                </AppLink>
              )
            })}
          </div>

          <div style={{ marginTop: 'auto', paddingTop: 10 }}>
            <AppLink
              to="/"
              className="admin-nav-item"
              style={{ background: 'rgba(255,255,255,0.06)' }}
            >
              🛒 Mở Storefront Khách hàng
            </AppLink>
          </div>
        </aside>

        <main className="admin-main">
          {/* Header phạm vi quyền */}
          <div
            className="card card-pad"
            style={{
              marginBottom: 18,
              display: 'flex',
              flexWrap: 'wrap',
              justifyContent: 'space-between',
              alignItems: 'center',
              gap: 12,
            }}
          >
            <div>
              <div style={{ fontWeight: 800, fontSize: '1.12rem', color: 'var(--slate-900)' }}>
                Trung tâm Vận hành Chuỗi & Chi nhánh (/api/v1/admin/* & /api/v1/cms/*)
              </div>
              <div style={{ fontSize: '0.82rem', color: 'var(--slate-500)' }}>
                Phạm vi phiên: <strong>{currentUser.role_label}</strong> • Mọi thay đổi được ghi vào{' '}
                <code>audit_logs</code> và đồng bộ tức thì sang Web Khách hàng.
              </div>
            </div>

            <div style={{ display: 'flex', alignItems: 'center', gap: 8 }}>
              <span style={{ fontSize: '0.82rem', fontWeight: 600 }}>Lọc chi nhánh:</span>
              <select
                className="select"
                style={{ width: 230 }}
                value={branchFilter}
                onChange={(e) => setBranchFilter(e.target.value)}
              >
                <option value="all">Toàn chuỗi (4 chi nhánh)</option>
                {db.branches.map((b) => (
                  <option key={b.id} value={b.id}>
                    {b.code} • {b.name}
                  </option>
                ))}
              </select>
            </div>
          </div>

          {/* 1. DASHBOARD */}
          {subPath === 'dashboard' && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-4">
                <div className="card card-pad">
                  <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)', fontWeight: 700 }}>
                    DOANH SỐ HÀNG THUẦN
                  </div>
                  <div style={{ fontSize: '1.45rem', fontWeight: 800, color: 'var(--emerald-700)', margin: '6px 0 2px' }}>
                    {formatVnd(netGoodsRevenue)}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                    Đã trừ hoàn trả ({formatVnd(refundedTotal)}), tách riêng phí ship
                  </div>
                </div>

                <div className="card card-pad">
                  <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)', fontWeight: 700 }}>
                    TỔNG ĐƠN TRỰC TUYẾN
                  </div>
                  <div style={{ fontSize: '1.45rem', fontWeight: 800, color: 'var(--slate-900)', margin: '6px 0 2px' }}>
                    {effectiveOrders.length} đơn
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                    Hoàn tất: {completedOrders.length} • Đang xử lý:{' '}
                    {effectiveOrders.filter((o) => o.state !== 'COMPLETED' && o.state !== 'CANCELLED').length}
                  </div>
                </div>

                <div className="card card-pad">
                  <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)', fontWeight: 700 }}>
                    TIỀN COD SHIPPER CHƯA NỘP
                  </div>
                  <div style={{ fontSize: '1.45rem', fontWeight: 800, color: 'var(--amber-700)', margin: '6px 0 2px' }}>
                    {formatVnd(pendingCodTotal)}
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                    Theo dõi độc lập, không cộng trùng doanh thu
                  </div>
                </div>

                <div className="card card-pad">
                  <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)', fontWeight: 700 }}>
                    CẢNH BÁO VẬN HÀNH
                  </div>
                  <div style={{ fontSize: '1.45rem', fontWeight: 800, color: 'var(--blue-700)', margin: '6px 0 2px' }}>
                    {pendingComments.length + db.returns.filter((r) => r.status === 'pending').length} mục
                  </div>
                  <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                    {pendingComments.length} bình luận chờ duyệt •{' '}
                    {db.returns.filter((r) => r.status === 'pending').length} phiếu trả hàng
                  </div>
                </div>
              </div>

              <div className="grid-2">
                <section className="card card-pad">
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
                    <h2 style={{ margin: 0, fontSize: '1.05rem' }}>Đơn hàng cần điều phối ngay</h2>
                    <AppLink to="/admin/orders" className="btn btn-sm btn-outline">
                      Mở điều phối →
                    </AppLink>
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {effectiveOrders.slice(0, 5).map((ord) => (
                      <div
                        key={ord.id}
                        style={{
                          padding: 10,
                          border: '1px solid var(--slate-200)',
                          borderRadius: 8,
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          gap: 8,
                          flexWrap: 'wrap',
                        }}
                      >
                        <div style={{ fontSize: '0.84rem' }}>
                          <strong>#{ord.number}</strong> • {ord.customer_name}
                          <div style={{ color: 'var(--slate-500)', fontSize: '0.76rem' }}>
                            {ord.branch_name} • {formatVnd(ord.total_vnd)} ({ord.payment_method})
                          </div>
                        </div>
                        <OrderStateBadge state={ord.state} />
                      </div>
                    ))}
                  </div>
                </section>

                <section className="card card-pad">
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: 10 }}>
                    <h2 style={{ margin: 0, fontSize: '1.05rem' }}>Lô hàng cận hạn & Tồn kho FEFO</h2>
                    <AppLink to="/admin/catalog" className="btn btn-sm btn-outline">
                      Quản lý lô →
                    </AppLink>
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.inventoryLots.slice(0, 4).map((lot) => (
                      <div
                        key={lot.id}
                        style={{
                          padding: 10,
                          border: '1px solid var(--slate-200)',
                          borderRadius: 8,
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          fontSize: '0.83rem',
                        }}
                      >
                        <div>
                          <strong>{lot.lot_code}</strong> • {lot.sku_name}
                          <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                            {lot.branch_name} • Tồn thực: {lot.on_hand_qty} (Giữ: {lot.reserved_qty}) • HSD:{' '}
                            {formatDateVn(lot.expires_at)}
                          </div>
                        </div>
                        <span
                          className={`badge ${lot.status === 'near_expiry' ? 'badge-amber' : 'badge-emerald'}`}
                        >
                          {lot.status === 'near_expiry' ? 'Cận hạn' : 'Đủ chuẩn bán'}
                        </span>
                      </div>
                    ))}
                  </div>
                </section>
              </div>
            </div>
          )}

          {/* 2. ĐƠN HÀNG, ĐIỀU PHỐI GIAO & ĐỔI TRẢ */}
          {subPath.startsWith('orders') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <section className="card card-pad">
                <h2 style={{ margin: '0 0 6px', fontSize: '1.12rem' }}>
                  Điều phối vòng đời đơn hàng & Đối soát COD
                </h2>
                <p style={{ margin: '0 0 14px', fontSize: '0.82rem', color: 'var(--slate-500)' }}>
                  Khi chưa bật App Shipper ở Phase 2, Quản lý điều phối trực tiếp bàn giao, xác nhận giao hàng và thu quỹ COD ngay tại đây. Quản lý CN Quận 1 bị chặn nếu cố sửa đơn CN Quận 3 (Kịch bản T11).
                </p>

                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Mã đơn / Chi nhánh</th>
                        <th>Khách hàng</th>
                        <th>Tổng tiền / Thu</th>
                        <th>Trạng thái</th>
                        <th>Shipper & COD</th>
                        <th>Thao tác chuyển bước</th>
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
                              <strong>#{ord.number}</strong>
                              <div style={{ fontSize: '0.76rem', color: 'var(--slate-500)' }}>
                                {ord.branch_name}
                              </div>
                            </td>
                            <td>
                              {ord.customer_name}
                              <div style={{ fontSize: '0.76rem', color: 'var(--slate-500)' }}>
                                {ord.customer_phone}
                              </div>
                            </td>
                            <td>
                              <strong>{formatVnd(ord.total_vnd)}</strong>
                              <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                                {ord.payment_method} • {ord.payment_status}
                              </div>
                            </td>
                            <td>
                              <OrderStateBadge state={ord.state} />
                            </td>
                            <td style={{ fontSize: '0.8rem' }}>
                              {ord.delivery ? (
                                <>
                                  <div>
                                    🛵 {ord.delivery.shipper_name} ({ord.delivery.status})
                                  </div>
                                  <div>
                                    COD: <strong>{formatVnd(ord.delivery.cod_vnd)}</strong>{' '}
                                    {ord.delivery.cod_vnd > 0 && (
                                      <span
                                        className={`badge ${ord.delivery.cod_settled ? 'badge-emerald' : 'badge-amber'}`}
                                      >
                                        {ord.delivery.cod_settled ? 'Đã nộp quỹ' : 'Chưa nộp'}
                                      </span>
                                    )}
                                  </div>
                                </>
                              ) : (
                                <span style={{ color: 'var(--slate-400)' }}>Chưa tạo nhiệm vụ giao</span>
                              )}
                            </td>
                            <td>
                              <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6 }}>
                                {nextStates.map((st) => (
                                  <button
                                    key={st}
                                    type="button"
                                    className={`btn btn-sm ${st === 'CANCELLED' || st === 'DELIVERY_EXCEPTION' ? 'btn-danger' : 'btn-primary'}`}
                                    title={hasScope ? '' : 'Thử bấm để kiểm tra chặn quyền chéo chi nhánh T11'}
                                    onClick={() =>
                                      adminTransitionOrderState(
                                        ord.id,
                                        st,
                                        undefined,
                                        defaultShipper,
                                      )
                                    }
                                  >
                                    → {st}
                                  </button>
                                ))}

                                {ord.delivery &&
                                  ord.delivery.cod_vnd > 0 &&
                                  !ord.delivery.cod_settled &&
                                  ord.state === 'COMPLETED' && (
                                    <button
                                      type="button"
                                      className="btn btn-sm btn-amber"
                                      onClick={() => adminSettleOrderCod(ord.id)}
                                    >
                                      ✓ Nhận tiền COD vào quỹ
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

              {/* Duyệt phiếu Đổi / Trả hàng */}
              <section className="card card-pad">
                <h2 style={{ margin: '0 0 10px', fontSize: '1.1rem' }}>
                  Phê duyệt phiếu Đổi / Trả & Hoàn tiền (/api/v1/admin/returns)
                </h2>
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Mã phiếu / Đơn gốc</th>
                        <th>Khách hàng & Lý do</th>
                        <th>Món trả</th>
                        <th>Tiền hoàn dự kiến</th>
                        <th>Trạng thái</th>
                        <th>Quyết định</th>
                      </tr>
                    </thead>
                    <tbody>
                      {db.returns.map((ret) => (
                        <tr key={ret.id}>
                          <td>
                            <strong>#{ret.id}</strong>
                            <div style={{ fontSize: '0.76rem', color: 'var(--slate-500)' }}>
                              Đơn #{ret.order_number}
                            </div>
                          </td>
                          <td>
                            <strong>{ret.customer_name}</strong>
                            <div style={{ fontSize: '0.78rem', color: 'var(--slate-600)' }}>
                              {ret.reason}
                            </div>
                          </td>
                          <td style={{ fontSize: '0.8rem' }}>
                            {ret.items.map((i) => `${i.name} (x${i.qty})`).join(', ')}
                          </td>
                          <td>
                            <strong style={{ color: 'var(--emerald-700)' }}>
                              {formatVnd(ret.refund_vnd)}
                            </strong>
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
                              {ret.status.toUpperCase()}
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
                                  Duyệt & Hoàn tiền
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
                              <span style={{ fontSize: '0.78rem', color: 'var(--slate-500)' }}>
                                Duyệt bởi {ret.reviewed_by}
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

          {/* 3. CATALOG GIÁ CHI NHÁNH & KHO LÔ FEFO */}
          {subPath.startsWith('catalog') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <section className="card card-pad">
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: 10, marginBottom: 12 }}>
                  <div>
                    <h2 style={{ margin: 0, fontSize: '1.12rem' }}>
                      Bảng giá SKU & Tồn bán được theo Chi nhánh
                    </h2>
                    <div style={{ fontSize: '0.8rem', color: 'var(--slate-500)' }}>
                      Chỉnh sửa giá niêm yết, giá giờ vàng hoặc tồn kho tại đây sẽ cập nhật ngay trên Storefront.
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
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>SKU / Tên sản phẩm</th>
                        <th>Giá niêm yết</th>
                        <th>Giá ưu đãi hiện hành</th>
                        <th>Tồn bán được</th>
                        <th>Trạng thái</th>
                        <th>Chỉnh sửa</th>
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
                              <strong>{sku.name}</strong>
                              <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                                {sku.sku} • Barcode: {sku.barcode}
                              </div>
                            </td>
                            <td>
                              {isEditing ? (
                                <input
                                  type="number"
                                  className="input"
                                  style={{ width: 105 }}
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
                                    className="input"
                                    style={{ width: 100 }}
                                    placeholder="Bỏ trống = ko giảm"
                                    value={editPromoPrice}
                                    onChange={(e) => setEditPromoPrice(e.target.value)}
                                  />
                                  <input
                                    className="input"
                                    style={{ width: 130 }}
                                    placeholder="Nhãn ưu đãi"
                                    value={editPromoBadge}
                                    onChange={(e) => setEditPromoBadge(e.target.value)}
                                  />
                                </div>
                              ) : ov.promo_price_vnd ? (
                                <span style={{ color: 'var(--emerald-700)', fontWeight: 700 }}>
                                  {formatVnd(ov.promo_price_vnd)} ({ov.promo_badge})
                                </span>
                              ) : (
                                '—'
                              )}
                            </td>
                            <td>
                              {isEditing ? (
                                <input
                                  type="number"
                                  className="input"
                                  style={{ width: 80 }}
                                  value={editAvailQty}
                                  onChange={(e) =>
                                    setEditAvailQty(Number.parseInt(e.target.value, 10) || 0)
                                  }
                                />
                              ) : (
                                <strong>
                                  {ov.available_qty} {sku.unit.name}
                                </strong>
                              )}
                            </td>
                            <td>
                              <span
                                className={`badge ${ov.is_active ? 'badge-emerald' : 'badge-slate'}`}
                              >
                                {ov.is_active ? 'Đang mở bán' : 'Ẩn kệ'}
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
                                            ? editPromoBadge || 'Ưu đãi tại quầy'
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
                                  Sửa giá / tồn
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

              {/* Nhập lô hàng mới FEFO */}
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.06rem' }}>
                    + Nhập lô hàng mới theo hạn dùng FEFO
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
                      <label className="field-label">Sản phẩm nhập kho</label>
                      <select
                        className="select"
                        value={lotSkuId}
                        onChange={(e) => setLotSkuId(e.target.value)}
                      >
                        {db.baseSkus.map((s) => (
                          <option key={s.id} value={s.id}>
                            {s.sku} • {s.name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="grid-2">
                      <div className="field-group">
                        <label className="field-label">Mã Lô (Lot Code)</label>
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
                          className="input"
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
                          className="input"
                          value={lotCost}
                          onChange={(e) =>
                            setLotCost(Number.parseInt(e.target.value, 10) || 0)
                          }
                        />
                      </div>
                    </div>
                    <button type="submit" className="btn btn-primary btn-sm">
                      Ghi phiếu nhập lô & Tăng tồn bán được
                    </button>
                  </form>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.06rem' }}>
                    Danh sách Lô tồn hiện hành
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.inventoryLots.map((lot) => (
                      <div
                        key={lot.id}
                        style={{
                          padding: 10,
                          border: '1px solid var(--slate-200)',
                          borderRadius: 8,
                          fontSize: '0.82rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong>
                            {lot.lot_code} • {lot.sku_code}
                          </strong>
                          <span
                            className={`badge ${lot.status === 'near_expiry' ? 'badge-amber' : 'badge-emerald'}`}
                          >
                            HSD: {formatDateVn(lot.expires_at)}
                          </span>
                        </div>
                        <div style={{ color: 'var(--slate-600)', marginTop: 3 }}>
                          {lot.branch_name} • Tồn thực: <strong>{lot.on_hand_qty}</strong> • Đang giữ:{' '}
                          <strong>{lot.reserved_qty}</strong> • Giá vốn: {formatVnd(lot.cost_vnd)}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>
            </div>
          )}

          {/* 4. CHI NHÁNH & VÙNG GIAO */}
          {subPath.startsWith('branches') && (
            <div className="grid-2">
              {db.branches.map((branch) => (
                <section key={branch.id} className="card card-pad">
                  <div style={{ display: 'flex', justifyContent: 'space-between', gap: 8, flexWrap: 'wrap' }}>
                    <div>
                      <span className="badge badge-slate" style={{ marginRight: 6 }}>
                        {branch.code}
                      </span>
                      <span
                        className={`badge ${branch.online_enabled ? 'badge-emerald' : 'badge-amber'}`}
                      >
                        {branch.online_enabled ? 'Đang mở bán Online' : 'Tạm ngưng Online'}
                      </span>
                    </div>
                    <button
                      type="button"
                      className={`btn btn-sm ${branch.online_enabled ? 'btn-danger' : 'btn-primary'}`}
                      onClick={() =>
                        adminToggleBranchOnline(
                          branch.id,
                          !branch.online_enabled,
                          'Tạm ngưng nhận đơn để kiểm kê giữa ca',
                        )
                      }
                    >
                      {branch.online_enabled ? 'Tạm ngưng nhận đơn' : 'Mở nhận đơn lại'}
                    </button>
                  </div>

                  <h3 style={{ margin: '10px 0 4px', color: 'var(--slate-900)' }}>
                    {branch.name}
                  </h3>
                  <div style={{ fontSize: '0.84rem', color: 'var(--slate-600)' }}>
                    📍 {branch.address} • ☎️ {branch.phone}
                  </div>
                  <div style={{ fontSize: '0.82rem', color: 'var(--slate-500)', marginTop: 6 }}>
                    Vùng giao cấu hình:{' '}
                    {branch.delivery_zones
                      .map(
                        (z) =>
                          `${z.name}: phí ${formatVnd(z.fee_vnd)}, tối thiểu ${formatVnd(z.min_order_vnd)}`,
                      )
                      .join(' | ')}
                  </div>
                </section>
              ))}
            </div>
          )}

          {/* 5. CMS TIN TỨC & KIỂM DUYỆT BÌNH LUẬN */}
          {subPath.startsWith('cms') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                    Soạn & Xuất bản bài viết CMS mới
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
                      <label className="field-label">Tiêu đề bài viết</label>
                      <input
                        className="input"
                        placeholder="VD: Khai trương quầy thức ăn nóng 24/7 tại Quận 3"
                        value={postTitle}
                        onChange={(e) => setPostTitle(e.target.value)}
                      />
                    </div>
                    <div className="field-group">
                      <label className="field-label">Mô tả tóm tắt</label>
                      <input
                        className="input"
                        value={postExcerpt}
                        onChange={(e) => setPostExcerpt(e.target.value)}
                      />
                    </div>
                    <div className="field-group">
                      <label className="field-label">Nội dung bài viết</label>
                      <textarea
                        className="textarea"
                        rows={4}
                        value={postContent}
                        onChange={(e) => setPostContent(e.target.value)}
                      />
                    </div>
                    <button type="submit" className="btn btn-primary btn-sm">
                      Xuất bản công khai ngay
                    </button>
                  </form>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                    Hàng chờ kiểm duyệt bình luận ({pendingComments.length} chờ duyệt)
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                    {db.posts.flatMap((p) =>
                      p.comments.map((cm) => (
                        <div
                          key={cm.id}
                          style={{
                            border: '1px solid var(--slate-200)',
                            borderRadius: 9,
                            padding: 10,
                            background: cm.status === 'pending' ? 'var(--amber-50)' : '#fff',
                            fontSize: '0.83rem',
                          }}
                        >
                          <div style={{ display: 'flex', justifyContent: 'space-between', gap: 6 }}>
                            <strong>
                              {cm.author_name} • <span style={{ fontWeight: 400 }}>{p.title.slice(0, 36)}...</span>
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
                          <div style={{ margin: '5px 0 8px' }}>{cm.content}</div>
                          <div style={{ display: 'flex', gap: 6 }}>
                            {cm.status !== 'approved' && (
                              <button
                                type="button"
                                className="btn btn-sm btn-primary"
                                onClick={() => adminModerateComment(p.id, cm.id, 'approved')}
                              >
                                ✓ Duyệt hiển thị
                              </button>
                            )}
                            {cm.status !== 'hidden' && (
                              <button
                                type="button"
                                className="btn btn-sm btn-danger"
                                onClick={() => adminModerateComment(p.id, cm.id, 'hidden')}
                              >
                                Ẩn bình luận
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
                <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                  Danh sách bài viết CMS (Gỡ bài có hiệu lực tức thì)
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
                            <strong>{p.title}</strong>
                            <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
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
                                Gỡ bài ngay
                              </button>
                            ) : (
                              <button
                                type="button"
                                className="btn btn-sm btn-primary"
                                onClick={() => adminTogglePostPublish(p.id, 'published')}
                              >
                                Xuất bản lại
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

          {/* 6. KHUYẾN MÃI, COUPON & CRM KHÁCH HÀNG */}
          {subPath.startsWith('promotions') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                    Phát hành Mã giảm giá mới (Chỉ Admin Toàn Chuỗi)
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
                        <label className="field-label">Mã Coupon</label>
                        <input
                          className="input"
                          placeholder="VD: TET2027"
                          value={cpCode}
                          onChange={(e) => setCpCode(e.target.value.toUpperCase())}
                        />
                      </div>
                      <div className="field-group">
                        <label className="field-label">Hạng yêu cầu</label>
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
                          <option value="">Tất cả hạng</option>
                          <option value="SILVER">Từ Hạng Bạc</option>
                          <option value="GOLD">Chỉ Hạng Vàng</option>
                        </select>
                      </div>
                    </div>
                    <div className="grid-3">
                      <div className="field-group">
                        <label className="field-label">Loại giảm</label>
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
                        <label className="field-label">Giá trị</label>
                        <input
                          type="number"
                          className="input"
                          value={cpVal}
                          onChange={(e) =>
                            setCpVal(Number.parseInt(e.target.value, 10) || 0)
                          }
                        />
                      </div>
                      <div className="field-group">
                        <label className="field-label">Trần giảm (VND)</label>
                        <input
                          type="number"
                          className="input"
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
                        className="input"
                        value={cpMin}
                        onChange={(e) =>
                          setCpMin(Number.parseInt(e.target.value, 10) || 0)
                        }
                      />
                    </div>
                    <button type="submit" className="btn btn-primary btn-sm">
                      Tạo mã giảm giá
                    </button>
                  </form>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                    Danh sách Mã giảm giá đang hoạt động
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.coupons.map((cp) => (
                      <div
                        key={cp.id}
                        style={{
                          padding: 10,
                          border: '1px solid var(--slate-200)',
                          borderRadius: 8,
                          fontSize: '0.82rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong>{cp.code}</strong>
                          <span className="badge badge-emerald">
                            Đã dùng {cp.used_count}/{cp.usage_limit}
                          </span>
                        </div>
                        <div style={{ color: 'var(--slate-600)', marginTop: 2 }}>
                          {cp.description}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>

              <section className="card card-pad">
                <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                  Hồ sơ Khách hàng Thành viên CRM (/api/v1/admin/customers)
                </h2>
                <div className="table-wrap">
                  <table className="data-table">
                    <thead>
                      <tr>
                        <th>Mã KH / Họ tên</th>
                        <th>Hạng & Chi tiêu 365 ngày</th>
                        <th>Điểm khả dụng</th>
                        <th>Tags & Ghi chú CRM</th>
                        <th>Chăm sóc điểm</th>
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
                                <strong>{c.full_name}</strong>
                                <div style={{ fontSize: '0.75rem', color: 'var(--slate-500)' }}>
                                  {c.customer_code} • {c.phone}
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
                                <div>{c.tags.join(' • ')}</div>
                                <div style={{ color: 'var(--slate-500)' }}>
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
                                      'Tri ân khách hàng thân thiết CSKH',
                                    )
                                  }
                                >
                                  +10 điểm CSKH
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

          {/* 7. NHÂN SỰ, CA POS, SETING_SYSTEM & AUDIT LOGS */}
          {subPath.startsWith('system') && (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 18 }}>
              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 6px', fontSize: '1.08rem' }}>
                    Cấu hình Hệ thống <code>seting_system</code> (DB + Cache-first)
                  </h2>
                  <p style={{ margin: '0 0 12px', fontSize: '0.8rem', color: 'var(--slate-500)' }}>
                    Khớp trực tiếp với module <code>/api/v1/admin/seting-system</code> vừa thêm trên nhánh <code>feature/api</code>. Thử đổi giá trị 1 điểm sang VND rồi quay lại trang Thanh toán để thấy Quote đổi tức thì!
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
                      className="input"
                      style={{ width: 110 }}
                      value={settingVal}
                      onChange={(e) => setSettingVal(e.target.value)}
                    />
                    <button type="submit" className="btn btn-primary btn-sm">
                      Lưu & Sync Cache
                    </button>
                  </form>

                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.systemSettings.map((s) => (
                      <div
                        key={s.id}
                        style={{
                          padding: '8px 10px',
                          background: 'var(--slate-50)',
                          borderRadius: 8,
                          fontSize: '0.81rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <code>{s.key}</code>
                          <strong>{s.value}</strong>
                        </div>
                        <div style={{ color: 'var(--slate-500)', fontSize: '0.75rem' }}>
                          {s.description}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 8px', fontSize: '1.08rem' }}>
                    Đối soát két tiền Ca máy POS (Trang 15 Đặc tả)
                  </h2>
                  <p style={{ margin: '0 0 12px', fontSize: '0.8rem', color: 'var(--slate-500)' }}>
                    Công thức: <code>Kỳ vọng = Đầu ca + Bán tiền mặt + COD nộp máy − Chi hoàn tiền mặt</code> (Không cộng doanh số QR vào két tiền mặt).
                  </p>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
                    {db.posShifts.map((sh) => (
                      <div
                        key={sh.id}
                        style={{
                          border: '1px solid var(--slate-200)',
                          borderRadius: 10,
                          padding: 12,
                          fontSize: '0.83rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong>
                            {sh.terminal_code} • {sh.branch_name}
                          </strong>
                          <span
                            className={`badge ${sh.status === 'open' ? 'badge-emerald' : 'badge-slate'}`}
                          >
                            Ca {sh.status.toUpperCase()}
                          </span>
                        </div>
                        <div style={{ marginTop: 4, color: 'var(--slate-600)' }}>
                          Thu ngân: {sh.cashier_name} • Đầu ca: {formatVnd(sh.opening_cash_vnd)} • Bán TM:{' '}
                          {formatVnd(sh.cash_sales_vnd)} • COD nộp: {formatVnd(sh.cod_deposited_vnd)} • Hoàn TM: −
                          {formatVnd(sh.cash_refunds_vnd)}
                        </div>
                        <div style={{ marginTop: 4, fontWeight: 700, color: 'var(--emerald-700)' }}>
                          Tiền kỳ vọng trong két: {formatVnd(sh.expected_cash_vnd)}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>
              </div>

              <div className="grid-2">
                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                    Nhân sự & Phân công Ca làm việc
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.staff.map((st) => (
                      <div
                        key={st.id}
                        style={{
                          padding: 10,
                          border: '1px solid var(--slate-200)',
                          borderRadius: 8,
                          fontSize: '0.82rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong>
                            {st.name} ({st.role_name})
                          </strong>
                          <span className="badge badge-emerald">{st.scope_type}</span>
                        </div>
                        <div style={{ color: 'var(--slate-500)', marginTop: 2 }}>
                          {st.branch_name} • {st.shift_label}
                        </div>
                      </div>
                    ))}
                  </div>
                </section>

                <section className="card card-pad">
                  <h2 style={{ margin: '0 0 10px', fontSize: '1.08rem' }}>
                    Nhật ký Kiểm toán <code>audit_logs</code>
                  </h2>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
                    {db.auditLogs.slice(0, 8).map((log) => (
                      <div
                        key={log.id}
                        style={{
                          padding: '8px 10px',
                          background: 'var(--slate-50)',
                          borderRadius: 8,
                          fontSize: '0.79rem',
                        }}
                      >
                        <div style={{ display: 'flex', justifyContent: 'space-between' }}>
                          <strong>{log.action}</strong>
                          <code>{log.request_id}</code>
                        </div>
                        <div style={{ color: 'var(--slate-700)', marginTop: 2 }}>
                          {log.target_label}
                        </div>
                        <div style={{ color: 'var(--slate-400)', fontSize: '0.73rem', marginTop: 2 }}>
                          {log.actor_name} • {log.branch_label} • {formatDateTimeVn(log.created_at)}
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

      <ToastViewport />
    </>
  )
}
