import { DEMO_ACCOUNTS } from '../../data/mockDatabase'
import { useStore } from '../../state/storeContext'
import type { StorefrontSku } from '../../types/domain'
import { formatDateVn, formatVnd, parseAvailableQty } from '../../utils/format'
import { navigateTo, useRouterLocation } from '../../utils/router'
import { PriceDisplay } from '../atoms/Primitives'
import { QuantityPicker } from '../molecules/Controls'

export function DemoIntegrationBar() {
  const {
    apiMode,
    apiLiveStatus,
    currentUser,
    switchDemoAccount,
    toggleApiMode,
    resetAllDemoData,
  } = useStore()
  const { location } = useRouterLocation()
  const isAdminRoute = location.pathname.startsWith('/admin')

  return (
    <div className="demo-bar">
      <div className="demo-bar-inner">
        <div className="demo-bar-group">
          <span style={{ fontWeight: 700, color: '#6ee7b7' }}>
            ● Nhánh feature/web
          </span>
          <span>Nguồn dữ liệu:</span>
          <button
            type="button"
            className={`demo-pill-btn ${apiMode === 'mock' ? 'active' : ''}`}
            onClick={() => void toggleApiMode('mock')}
          >
            Fake Data (Mock)
          </button>
          <button
            type="button"
            className={`demo-pill-btn ${apiMode === 'api' ? 'active' : ''}`}
            onClick={() => void toggleApiMode('api')}
            title="Thử ping /api/v1/health của nhánh dev sau khi merge MR API"
          >
            Laravel API (/api/v1)
            {apiMode === 'api' && apiLiveStatus === 'connected' ? ' ✓' : ''}
            {apiMode === 'api' && apiLiveStatus === 'unreachable' ? ' (Fallback)' : ''}
          </button>
        </div>

        <div className="demo-bar-group">
          <label htmlFor="demo-persona-select">Vai trò thử nhanh:</label>
          <select
            id="demo-persona-select"
            className="demo-select"
            value={currentUser?.user_id ?? ''}
            onChange={(e) => {
              const val = e.target.value
              if (val) switchDemoAccount(val)
            }}
          >
            {!currentUser && <option value="">-- Khách vãng lai (Chưa đăng nhập) --</option>}
            {DEMO_ACCOUNTS.map((acc) => (
              <option key={acc.id} value={acc.id}>
                {acc.label}
              </option>
            ))}
          </select>

          <button
            type="button"
            className="demo-pill-btn amber"
            onClick={() => {
              if (isAdminRoute) {
                navigateTo('/')
              } else {
                if (!currentUser || currentUser.audience !== 'ADMIN_WEB') {
                  switchDemoAccount('1')
                }
                navigateTo('/admin')
              }
            }}
          >
            {isAdminRoute ? '← Về Web Mua Hàng' : '⚙️ Mở Cổng Quản Trị (/admin)'}
          </button>

          <button
            type="button"
            className="demo-pill-btn"
            onClick={resetAllDemoData}
          >
            ↺ Reset Fake Data
          </button>
        </div>
      </div>
    </div>
  )
}

export function BranchPickerModal() {
  const {
    db,
    selectedBranch,
    isBranchModalOpen,
    setIsBranchModalOpen,
    requestSelectBranch,
  } = useStore()

  if (!isBranchModalOpen) return null

  return (
    <div
      className="overlay-backdrop"
      onClick={() => setIsBranchModalOpen(false)}
    >
      <div className="modal-panel" onClick={(e) => e.stopPropagation()}>
        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            marginBottom: 14,
          }}
        >
          <div>
            <h2 style={{ margin: 0, fontSize: '1.2rem', color: 'var(--slate-900)' }}>
              Chọn cửa hàng FreshMart phục vụ bạn
            </h2>
            <p style={{ margin: '3px 0 0', fontSize: '0.84rem', color: 'var(--slate-500)' }}>
              Giá, ưu đãi giờ vàng, tồn kho theo lô và phí giao phụ thuộc chi nhánh bạn chọn.
            </p>
          </div>
          <button
            type="button"
            className="btn btn-sm btn-outline"
            onClick={() => setIsBranchModalOpen(false)}
          >
            Đóng
          </button>
        </div>

        <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
          {db.branches.map((branch) => {
            const isSelected = branch.id === selectedBranch.id
            return (
              <div
                key={branch.id}
                className="card"
                style={{
                  padding: 14,
                  borderColor: isSelected ? 'var(--emerald-600)' : 'var(--slate-200)',
                  background: isSelected ? 'var(--emerald-50)' : '#fff',
                }}
              >
                <div
                  style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    justifyContent: 'space-between',
                    gap: 8,
                    alignItems: 'center',
                  }}
                >
                  <div>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                      <strong style={{ color: 'var(--slate-900)' }}>{branch.name}</strong>
                      {branch.online_enabled ? (
                        <span className="badge badge-emerald">
                          {branch.is_24h ? 'Mở 24/7' : 'Đang nhận đơn'}
                        </span>
                      ) : (
                        <span className="badge badge-amber">Tạm ngưng đơn online</span>
                      )}
                      {branch.distance_km != null && (
                        <span className="badge badge-slate">~{branch.distance_km} km</span>
                      )}
                    </div>
                    <div style={{ fontSize: '0.83rem', color: 'var(--slate-600)', marginTop: 4 }}>
                      📍 {branch.address}
                    </div>
                    <div style={{ fontSize: '0.8rem', color: 'var(--slate-500)', marginTop: 3 }}>
                      Phí giao từ <strong>{formatVnd(branch.fee_vnd)}</strong> • Đơn tối thiểu{' '}
                      <strong>{formatVnd(branch.min_order_vnd)}</strong> • Soạn ~{branch.prep_minutes} phút
                    </div>
                    {branch.pause_reason && (
                      <div style={{ fontSize: '0.79rem', color: 'var(--amber-700)', marginTop: 4 }}>
                        ⚠️ {branch.pause_reason}
                      </div>
                    )}
                  </div>

                  <button
                    type="button"
                    className={`btn btn-sm ${isSelected ? 'btn-outline' : 'btn-primary'}`}
                    onClick={() => requestSelectBranch(branch.id)}
                  >
                    {isSelected ? 'Đang chọn ✓' : 'Chọn cửa hàng này'}
                  </button>
                </div>
              </div>
            )
          })}
        </div>
      </div>
    </div>
  )
}

export function BranchSwitchConfirmModal() {
  const {
    pendingBranchSwitch,
    confirmPendingBranchSwitch,
    cancelPendingBranchSwitch,
  } = useStore()

  if (!pendingBranchSwitch) return null

  return (
    <div className="overlay-backdrop">
      <div className="modal-panel">
        <span className="badge badge-amber" style={{ marginBottom: 8 }}>
          Kiểm tra chênh lệch giỏ hàng khi đổi chi nhánh (Kịch bản T02)
        </span>
        <h2 style={{ margin: '0 0 6px', fontSize: '1.18rem', color: 'var(--slate-900)' }}>
          Chuyển từ {pendingBranchSwitch.from_branch.name} sang{' '}
          {pendingBranchSwitch.to_branch.name}?
        </h2>
        <p style={{ margin: '0 0 14px', fontSize: '0.86rem', color: 'var(--slate-600)' }}>
          Hệ thống đã đối chiếu giá và tồn kho thực tế tại chi nhánh mới. Nếu từ chối, giỏ hàng cũ vẫn được giữ nguyên.
        </p>

        <div className="table-wrap" style={{ marginBottom: 14 }}>
          <table className="data-table">
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th>SL cũ → mới</th>
                <th>Đơn giá cũ → mới</th>
                <th>Trạng thái</th>
              </tr>
            </thead>
            <tbody>
              {pendingBranchSwitch.items.map((item) => (
                <tr key={item.sku_id}>
                  <td style={{ fontWeight: 600 }}>{item.name}</td>
                  <td>
                    {item.old_qty} → <strong>{item.new_qty}</strong>
                  </td>
                  <td>
                    {formatVnd(item.old_unit_vnd)} →{' '}
                    <strong>{formatVnd(item.new_unit_vnd)}</strong>
                  </td>
                  <td>
                    {item.issue === 'ok' && (
                      <span className="badge badge-emerald">Đủ hàng & giữ giá</span>
                    )}
                    {item.issue === 'price_changed' && (
                      <span className="badge badge-amber">Đổi giá chi nhánh</span>
                    )}
                    {item.issue === 'reduced_qty' && (
                      <span className="badge badge-amber">Giảm theo tồn còn lại</span>
                    )}
                    {item.issue === 'out_of_stock' && (
                      <span className="badge badge-red">Hết hàng (bỏ khỏi giỏ mới)</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div
          style={{
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            background: 'var(--slate-50)',
            padding: '10px 14px',
            borderRadius: 10,
            marginBottom: 16,
            fontSize: '0.88rem',
          }}
        >
          <span>
            Tạm tính cũ: <strong>{formatVnd(pendingBranchSwitch.old_subtotal_vnd)}</strong>
          </span>
          <span>
            Tạm tính tại chi nhánh mới:{' '}
            <strong style={{ color: 'var(--emerald-700)' }}>
              {formatVnd(pendingBranchSwitch.new_subtotal_vnd)}
            </strong>
          </span>
        </div>

        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10 }}>
          <button
            type="button"
            className="btn btn-outline"
            onClick={cancelPendingBranchSwitch}
          >
            Giữ nguyên {pendingBranchSwitch.from_branch.name}
          </button>
          <button
            type="button"
            className="btn btn-primary"
            onClick={confirmPendingBranchSwitch}
          >
            Đồng ý chuyển sang chi nhánh mới
          </button>
        </div>
      </div>
    </div>
  )
}

export function QuickCartDrawer() {
  const {
    selectedBranch,
    currentCart,
    isCartDrawerOpen,
    setIsCartDrawerOpen,
    setCartItemQuantity,
  } = useStore()

  if (!isCartDrawerOpen) return null

  return (
    <div
      className="drawer-backdrop"
      onClick={() => setIsCartDrawerOpen(false)}
    >
      <aside className="drawer-panel" onClick={(e) => e.stopPropagation()}>
        <div
          style={{
            padding: '16px 18px',
            borderBottom: '1px solid var(--slate-200)',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
          }}
        >
          <div>
            <h3 style={{ margin: 0, fontSize: '1.08rem', color: 'var(--slate-900)' }}>
              🛒 Giỏ hàng ({currentCart.items.length} món)
            </h3>
            <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)' }}>
              {selectedBranch.name} • Phiên bản giỏ v{currentCart.version}
            </div>
          </div>
          <button
            type="button"
            className="btn btn-sm btn-outline"
            onClick={() => setIsCartDrawerOpen(false)}
          >
            Đóng
          </button>
        </div>

        <div style={{ flex: 1, overflowY: 'auto', padding: 16 }}>
          {currentCart.items.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '44px 12px', color: 'var(--slate-500)' }}>
              <div style={{ fontSize: '2.2rem', marginBottom: 8 }}>🧺</div>
              <p style={{ margin: '0 0 14px' }}>Chưa có sản phẩm nào trong giỏ tại chi nhánh này.</p>
              <button
                type="button"
                className="btn btn-primary btn-sm"
                onClick={() => {
                  setIsCartDrawerOpen(false)
                  navigateTo('/san-pham')
                }}
              >
                Khám phá thực đơn 24/7
              </button>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
              {currentCart.items.map((item) => {
                const qty = Number.parseInt(item.qty, 10) || 1
                return (
                  <div
                    key={item.id}
                    className="card"
                    style={{ padding: 12, display: 'flex', gap: 10 }}
                  >
                    <img
                      src={item.image_url}
                      alt={item.name}
                      style={{
                        width: 64,
                        height: 64,
                        borderRadius: 8,
                        objectFit: 'cover',
                        flexShrink: 0,
                      }}
                    />
                    <div style={{ flex: 1, minWidth: 0 }}>
                      <div
                        style={{
                          fontWeight: 700,
                          fontSize: '0.86rem',
                          color: 'var(--slate-900)',
                        }}
                      >
                        {item.name}
                      </div>
                      <div style={{ fontSize: '0.78rem', color: 'var(--slate-500)', margin: '2px 0 6px' }}>
                        {formatVnd(item.unit_vnd)} / {item.unit_name}
                        {item.note && ` • "${item.note}"`}
                      </div>
                      <div
                        style={{
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                        }}
                      >
                        <QuantityPicker
                          qty={qty}
                          maxQty={item.available_qty}
                          onChange={(next) => setCartItemQuantity(item.sku_id, next)}
                        />
                        <strong style={{ color: 'var(--emerald-700)', fontSize: '0.9rem' }}>
                          {formatVnd(item.line_subtotal_vnd)}
                        </strong>
                      </div>
                    </div>
                  </div>
                )
              })}
            </div>
          )}
        </div>

        {currentCart.items.length > 0 && (
          <div
            style={{
              padding: 16,
              borderTop: '1px solid var(--slate-200)',
              background: 'var(--slate-50)',
            }}
          >
            <div
              style={{
                display: 'flex',
                justifyContent: 'space-between',
                marginBottom: 10,
                fontSize: '0.95rem',
              }}
            >
              <span>Tạm tính (đã áp giờ vàng):</span>
              <strong style={{ color: 'var(--emerald-700)', fontSize: '1.08rem' }}>
                {formatVnd(currentCart.subtotal_vnd)}
              </strong>
            </div>
            <button
              type="button"
              className="btn btn-primary"
              style={{ width: '100%' }}
              onClick={() => {
                setIsCartDrawerOpen(false)
                navigateTo('/thanh-toan')
              }}
            >
              Áp mã giảm giá, đổi điểm & Thanh toán →
            </button>
          </div>
        )}
      </aside>
    </div>
  )
}

export function ProductDetailModal({
  sku,
  onClose,
}: {
  sku: StorefrontSku | null
  onClose: () => void
}) {
  const { selectedBranch, currentCart, setCartItemQuantity, updateCartItemNote } =
    useStore()

  if (!sku) return null

  const available = parseAvailableQty(sku.available_qty)
  const cartLine = currentCart.items.find((i) => i.sku_id === sku.id)
  const inCartQty = cartLine ? Number.parseInt(cartLine.qty, 10) || 0 : 0
  const cover = sku.product.images[0]?.file_path ?? ''

  return (
    <div className="overlay-backdrop" onClick={onClose}>
      <div className="modal-panel" onClick={(e) => e.stopPropagation()}>
        <div
          style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(230px, 1fr))',
            gap: 18,
          }}
        >
          <div>
            <img
              src={cover}
              alt={sku.name}
              style={{
                width: '100%',
                borderRadius: 12,
                aspectRatio: '16 / 12',
                objectFit: 'cover',
              }}
            />
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6, marginTop: 10 }}>
              <span className="badge badge-slate">SKU: {sku.sku}</span>
              <span className="badge badge-slate">Barcode: {sku.barcode}</span>
              <span className="badge badge-emerald">Đơn vị: {sku.unit.name}</span>
            </div>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'start' }}>
              <span className="badge badge-blue">{sku.category_name}</span>
              <button type="button" className="btn btn-sm btn-outline" onClick={onClose}>
                ✕
              </button>
            </div>

            <h2 style={{ margin: 0, fontSize: '1.22rem', color: 'var(--slate-900)' }}>
              {sku.name}
            </h2>

            <PriceDisplay
              currentVnd={sku.price_vnd}
              listVnd={sku.default_price_vnd}
            />

            <p style={{ margin: 0, fontSize: '0.88rem', color: 'var(--slate-600)' }}>
              {sku.product.description}
            </p>

            <div
              style={{
                background: 'var(--slate-50)',
                border: '1px solid var(--slate-200)',
                borderRadius: 10,
                padding: 10,
                fontSize: '0.81rem',
                display: 'flex',
                flexDirection: 'column',
                gap: 4,
              }}
            >
              <div>
                🏪 Chi nhánh: <strong>{selectedBranch.name}</strong> (Tồn bán được:{' '}
                <strong>{available} {sku.unit.name}</strong>)
              </div>
              {sku.nearest_lot_code && (
                <div>
                  📦 Lô xuất ưu tiên (FEFO): <strong>{sku.nearest_lot_code}</strong> • HSD:{' '}
                  <strong>{formatDateVn(sku.nearest_expiry_date)}</strong>
                </div>
              )}
              {sku.prep_minutes !== null && (
                <div>⏱️ Thời gian làm nóng / chuẩn bị: ~{sku.prep_minutes} phút</div>
              )}
              {sku.allergens.length > 0 && (
                <div style={{ color: 'var(--amber-700)' }}>
                  ⚠️ Cảnh báo dị ứng: <strong>{sku.allergens.join(', ')}</strong>
                </div>
              )}
              <div>❄️ Bảo quản: {sku.storage_note}</div>
            </div>

            {inCartQty > 0 && (
              <div className="field-group" style={{ marginBottom: 4 }}>
                <label className="field-label" htmlFor="sku-detail-note">
                  Ghi chú chế biến / đóng gói cho cửa hàng:
                </label>
                <input
                  id="sku-detail-note"
                  className="input"
                  placeholder="VD: Hâm nóng kỹ, tách đá riêng, lấy muỗng đũa..."
                  value={cartLine?.note ?? ''}
                  onChange={(e) => updateCartItemNote(sku.id, e.target.value)}
                />
              </div>
            )}

            <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginTop: 'auto' }}>
              {available <= 0 ? (
                <button type="button" className="btn btn-outline" disabled>
                  Tạm hết hàng tại chi nhánh này
                </button>
              ) : inCartQty > 0 ? (
                <>
                  <QuantityPicker
                    qty={inCartQty}
                    maxQty={available}
                    onChange={(next) => setCartItemQuantity(sku.id, next)}
                  />
                  <button
                    type="button"
                    className="btn btn-primary"
                    onClick={() => {
                      onClose()
                      navigateTo('/thanh-toan')
                    }}
                  >
                    Đến thanh toán →
                  </button>
                </>
              ) : (
                <button
                  type="button"
                  className="btn btn-primary"
                  style={{ width: '100%' }}
                  onClick={() => setCartItemQuantity(sku.id, 1)}
                >
                  + Thêm vào giỏ ({formatVnd(sku.price_vnd)})
                </button>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
