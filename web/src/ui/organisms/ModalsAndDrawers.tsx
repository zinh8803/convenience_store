import {
  AlertTriangle,
  ArrowRight,
  Clock,
  Database,
  MapPin,
  Package,
  RefreshCw,
  ShieldAlert,
  ShoppingBag,
  SlidersHorizontal,
  Store,
  X,
} from 'lucide-react'
import { useState } from 'react'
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
  const [open, setOpen] = useState(false)
  const isAdminRoute = location.pathname.startsWith('/admin')

  return (
    <div className="dev-dock">
      {open && (
        <div className="dev-dock-popover">
          <div
            style={{
              display: 'flex',
              justifyContent: 'space-between',
              alignItems: 'center',
              marginBottom: 10,
            }}
          >
            <strong style={{ fontSize: '0.84rem', color: 'var(--ink-900)' }}>
              Cấu hình môi trường Demo
            </strong>
            <button
              type="button"
              onClick={() => setOpen(false)}
              style={{
                border: 'none',
                background: 'transparent',
                color: 'var(--ink-500)',
                padding: 2,
                display: 'inline-flex',
              }}
            >
              <X size={15} />
            </button>
          </div>

          <div className="field-group">
            <span className="field-label">Nguồn dữ liệu</span>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 6 }}>
              <button
                type="button"
                className={`btn btn-sm ${apiMode === 'mock' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => void toggleApiMode('mock')}
              >
                Fake Data
              </button>
              <button
                type="button"
                className={`btn btn-sm ${apiMode === 'api' ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => void toggleApiMode('api')}
              >
                API /api/v1
                {apiMode === 'api' && apiLiveStatus === 'connected' ? ' (OK)' : ''}
              </button>
            </div>
          </div>

          <div className="field-group">
            <label className="field-label" htmlFor="dev-persona-select">
              Chuyển nhanh tài khoản
            </label>
            <select
              id="dev-persona-select"
              className="select"
              style={{ fontSize: '0.82rem', padding: '6px 9px' }}
              value={currentUser?.user_id ?? ''}
              onChange={(e) => {
                if (e.target.value) switchDemoAccount(e.target.value)
              }}
            >
              {!currentUser && <option value="">Khách chưa đăng nhập</option>}
              {DEMO_ACCOUNTS.map((acc) => (
                <option key={acc.id} value={acc.id}>
                  {acc.label}
                </option>
              ))}
            </select>
          </div>

          <div style={{ display: 'flex', gap: 8 }}>
            <button
              type="button"
              className="btn btn-sm btn-outline"
              style={{ flex: 1 }}
              onClick={() => {
                if (isAdminRoute) {
                  navigateTo('/')
                } else {
                  if (!currentUser || currentUser.audience !== 'ADMIN_WEB') {
                    switchDemoAccount('1')
                  }
                  navigateTo('/admin')
                }
                setOpen(false)
              }}
            >
              <SlidersHorizontal size={13} />
              <span>{isAdminRoute ? 'Về Cửa hàng' : 'Mở Quản trị'}</span>
            </button>

            <button
              type="button"
              className="btn btn-sm btn-outline"
              onClick={() => {
                resetAllDemoData()
                setOpen(false)
              }}
              title="Khôi phục dữ liệu mẫu"
            >
              <RefreshCw size={13} />
              <span>Reset</span>
            </button>
          </div>
        </div>
      )}

      <button
        type="button"
        className="dev-dock-trigger"
        onClick={() => setOpen((v) => !v)}
      >
        <Database size={13} />
        <span>
          {apiMode === 'mock' ? 'Demo: Fake Data' : 'Demo: API /v1'} ·{' '}
          {currentUser ? currentUser.display_name.split(' ').slice(-2).join(' ') : 'Khách'}
        </span>
      </button>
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
            alignItems: 'flex-start',
            gap: 12,
            marginBottom: 16,
          }}
        >
          <div>
            <h2 style={{ margin: 0, fontSize: '1.15rem', color: 'var(--ink-900)' }}>
              Chọn cửa hàng phục vụ
            </h2>
            <p style={{ margin: '4px 0 0', fontSize: '0.84rem', color: 'var(--ink-500)' }}>
              Giá bán, ưu đãi theo khung giờ và lượng hàng tồn được cập nhật riêng theo từng điểm bán.
            </p>
          </div>
          <button
            type="button"
            className="btn btn-sm btn-ghost"
            onClick={() => setIsBranchModalOpen(false)}
            aria-label="Đóng"
          >
            <X size={16} />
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
                  padding: '14px 16px',
                  borderColor: isSelected ? 'var(--brand)' : 'var(--border)',
                  background: isSelected ? 'var(--brand-soft)' : 'var(--bg-surface)',
                }}
              >
                <div
                  style={{
                    display: 'flex',
                    flexWrap: 'wrap',
                    justifyContent: 'space-between',
                    gap: 10,
                    alignItems: 'center',
                  }}
                >
                  <div style={{ flex: 1, minWidth: 220 }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: 8, flexWrap: 'wrap' }}>
                      <strong style={{ color: 'var(--ink-900)', fontSize: '0.94rem' }}>
                        {branch.name}
                      </strong>
                      {branch.online_enabled ? (
                        <span className="badge badge-emerald">
                          {branch.is_24h ? 'Mở cửa 24/7' : 'Đang hoạt động'}
                        </span>
                      ) : (
                        <span className="badge badge-amber">Tạm ngưng đơn online</span>
                      )}
                      {branch.distance_km != null && (
                        <span className="badge badge-slate tabular">{branch.distance_km} km</span>
                      )}
                    </div>
                    <div
                      style={{
                        fontSize: '0.82rem',
                        color: 'var(--ink-600)',
                        marginTop: 5,
                        display: 'flex',
                        alignItems: 'center',
                        gap: 5,
                      }}
                    >
                      <MapPin size={13} />
                      <span>{branch.address}</span>
                    </div>
                    <div className="tabular" style={{ fontSize: '0.79rem', color: 'var(--ink-500)', marginTop: 4 }}>
                      Phí giao từ <strong>{formatVnd(branch.fee_vnd)}</strong> · Đơn tối thiểu{' '}
                      <strong>{formatVnd(branch.min_order_vnd)}</strong> · Chuẩn bị ~{branch.prep_minutes} phút
                    </div>
                    {branch.pause_reason && (
                      <div
                        style={{
                          fontSize: '0.79rem',
                          color: 'var(--warn)',
                          marginTop: 5,
                          display: 'flex',
                          alignItems: 'center',
                          gap: 5,
                        }}
                      >
                        <AlertTriangle size={13} />
                        <span>{branch.pause_reason}</span>
                      </div>
                    )}
                  </div>

                  <button
                    type="button"
                    className={`btn btn-sm ${isSelected ? 'btn-outline' : 'btn-primary'}`}
                    onClick={() => requestSelectBranch(branch.id)}
                  >
                    {isSelected ? 'Đang chọn' : 'Chọn cửa hàng'}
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
        <span className="badge badge-amber" style={{ marginBottom: 10 }}>
          Thay đổi cửa hàng phục vụ
        </span>
        <h2 style={{ margin: '0 0 6px', fontSize: '1.14rem', color: 'var(--ink-900)' }}>
          Chuyển giỏ hàng sang {pendingBranchSwitch.to_branch.name}?
        </h2>
        <p style={{ margin: '0 0 16px', fontSize: '0.86rem', color: 'var(--ink-600)' }}>
          Một số mặt hàng có sự thay đổi về giá bán hoặc số lượng tồn tại cửa hàng mới. Bạn có thể xác nhận chuyển hoặc giữ nguyên giỏ cũ.
        </p>

        <div className="table-wrap" style={{ marginBottom: 16 }}>
          <table className="data-table">
            <thead>
              <tr>
                <th>Sản phẩm</th>
                <th>Số lượng</th>
                <th>Đơn giá</th>
                <th>Tình trạng</th>
              </tr>
            </thead>
            <tbody>
              {pendingBranchSwitch.items.map((item) => (
                <tr key={item.sku_id}>
                  <td style={{ fontWeight: 600, color: 'var(--ink-900)' }}>{item.name}</td>
                  <td className="tabular">
                    {item.old_qty} → <strong>{item.new_qty}</strong>
                  </td>
                  <td className="tabular">
                    {formatVnd(item.old_unit_vnd)} →{' '}
                    <strong>{formatVnd(item.new_unit_vnd)}</strong>
                  </td>
                  <td>
                    {item.issue === 'ok' && (
                      <span className="badge badge-emerald">Đủ hàng, giữ giá</span>
                    )}
                    {item.issue === 'price_changed' && (
                      <span className="badge badge-amber">Khác giá chi nhánh</span>
                    )}
                    {item.issue === 'reduced_qty' && (
                      <span className="badge badge-amber">Giảm theo tồn còn lại</span>
                    )}
                    {item.issue === 'out_of_stock' && (
                      <span className="badge badge-red">Hết hàng tại điểm mới</span>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>

        <div
          className="tabular"
          style={{
            display: 'flex',
            flexWrap: 'wrap',
            justifyContent: 'space-between',
            alignItems: 'center',
            gap: 8,
            background: 'var(--bg-subtle)',
            padding: '11px 14px',
            borderRadius: 'var(--radius-sm)',
            marginBottom: 18,
            fontSize: '0.87rem',
          }}
        >
          <span>
            Tạm tính cũ: <strong>{formatVnd(pendingBranchSwitch.old_subtotal_vnd)}</strong>
          </span>
          <span>
            Tạm tính mới:{' '}
            <strong style={{ color: 'var(--brand)' }}>
              {formatVnd(pendingBranchSwitch.new_subtotal_vnd)}
            </strong>
          </span>
        </div>

        <div style={{ display: 'flex', justifyContent: 'flex-end', gap: 10, flexWrap: 'wrap' }}>
          <button
            type="button"
            className="btn btn-outline"
            onClick={cancelPendingBranchSwitch}
          >
            Giữ cửa hàng cũ
          </button>
          <button
            type="button"
            className="btn btn-primary"
            onClick={confirmPendingBranchSwitch}
          >
            Xác nhận chuyển cửa hàng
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
            borderBottom: '1px solid var(--border)',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
          }}
        >
          <div>
            <h3 style={{ margin: 0, fontSize: '1.02rem', color: 'var(--ink-900)' }}>
              Giỏ hàng ({currentCart.items.length})
            </h3>
            <div style={{ fontSize: '0.78rem', color: 'var(--ink-500)', marginTop: 2 }}>
              {selectedBranch.name}
            </div>
          </div>
          <button
            type="button"
            className="btn btn-sm btn-ghost"
            onClick={() => setIsCartDrawerOpen(false)}
            aria-label="Đóng giỏ hàng"
          >
            <X size={16} />
          </button>
        </div>

        <div style={{ flex: 1, overflowY: 'auto', padding: 16 }}>
          {currentCart.items.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '56px 16px', color: 'var(--ink-500)' }}>
              <ShoppingBag size={32} strokeWidth={1.5} style={{ margin: '0 auto 12px' }} />
              <p style={{ margin: '0 0 16px', fontSize: '0.88rem' }}>
                Giỏ hàng của bạn đang trống.
              </p>
              <button
                type="button"
                className="btn btn-primary btn-sm"
                onClick={() => {
                  setIsCartDrawerOpen(false)
                  navigateTo('/san-pham')
                }}
              >
                Xem danh mục hàng hóa
              </button>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
              {currentCart.items.map((item) => {
                const qty = Number.parseInt(item.qty, 10) || 1
                return (
                  <div
                    key={item.id}
                    className="card"
                    style={{ padding: 12, display: 'flex', gap: 12 }}
                  >
                    <img
                      src={item.image_url}
                      alt={item.name}
                      style={{
                        width: 64,
                        height: 64,
                        borderRadius: 6,
                        objectFit: 'cover',
                        flexShrink: 0,
                        background: '#f4f5f7',
                      }}
                    />
                    <div style={{ flex: 1, minWidth: 0 }}>
                      <div
                        style={{
                          fontWeight: 600,
                          fontSize: '0.86rem',
                          color: 'var(--ink-900)',
                          lineHeight: 1.35,
                        }}
                      >
                        {item.name}
                      </div>
                      <div
                        className="tabular"
                        style={{ fontSize: '0.77rem', color: 'var(--ink-500)', margin: '3px 0 8px' }}
                      >
                        {formatVnd(item.unit_vnd)} / {item.unit_name}
                        {item.note && ` · "${item.note}"`}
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
                        <strong className="tabular" style={{ color: 'var(--ink-900)', fontSize: '0.9rem' }}>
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
              borderTop: '1px solid var(--border)',
              background: 'var(--bg-subtle)',
            }}
          >
            <div
              className="tabular"
              style={{
                display: 'flex',
                justifyContent: 'space-between',
                marginBottom: 12,
                fontSize: '0.92rem',
              }}
            >
              <span style={{ color: 'var(--ink-600)' }}>Tạm tính</span>
              <strong style={{ color: 'var(--ink-900)', fontSize: '1.06rem' }}>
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
              <span>Tiến hành thanh toán</span>
              <ArrowRight size={15} />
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
            gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))',
            gap: 20,
          }}
        >
          <div>
            <img
              src={cover}
              alt={sku.name}
              style={{
                width: '100%',
                borderRadius: 8,
                aspectRatio: '4 / 3',
                objectFit: 'cover',
                background: '#f4f5f7',
                border: '1px solid var(--border)',
              }}
            />
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 6, marginTop: 10 }}>
              <span className="badge badge-slate">Mã: {sku.sku}</span>
              <span className="badge badge-slate tabular">EAN: {sku.barcode}</span>
              <span className="badge badge-slate">Quy cách: {sku.unit.name}</span>
            </div>
          </div>

          <div style={{ display: 'flex', flexDirection: 'column', gap: 10 }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <span className="badge badge-emerald">{sku.category_name}</span>
              <button
                type="button"
                className="btn btn-sm btn-ghost"
                onClick={onClose}
                aria-label="Đóng"
              >
                <X size={16} />
              </button>
            </div>

            <h2 style={{ margin: 0, fontSize: '1.18rem', color: 'var(--ink-900)', lineHeight: 1.32 }}>
              {sku.name}
            </h2>

            <PriceDisplay
              currentVnd={sku.price_vnd}
              listVnd={sku.default_price_vnd}
            />

            <p style={{ margin: 0, fontSize: '0.87rem', color: 'var(--ink-600)' }}>
              {sku.product.description}
            </p>

            <div
              style={{
                background: 'var(--bg-subtle)',
                border: '1px solid var(--border)',
                borderRadius: 'var(--radius-sm)',
                padding: '10px 12px',
                fontSize: '0.8rem',
                display: 'flex',
                flexDirection: 'column',
                gap: 6,
                color: 'var(--ink-700)',
              }}
            >
              <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                <Store size={13} />
                <span>
                  {selectedBranch.name} · Còn <strong>{available} {sku.unit.name.toLowerCase()}</strong>
                </span>
              </div>
              {sku.nearest_lot_code && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                  <Package size={13} />
                  <span>
                    Lô xuất FEFO: <strong>{sku.nearest_lot_code}</strong> · HSD:{' '}
                    <strong>{formatDateVn(sku.nearest_expiry_date)}</strong>
                  </span>
                </div>
              )}
              {sku.prep_minutes !== null && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 6 }}>
                  <Clock size={13} />
                  <span>Thời gian làm nóng tại quầy: ~{sku.prep_minutes} phút</span>
                </div>
              )}
              {sku.allergens.length > 0 && (
                <div style={{ display: 'flex', alignItems: 'center', gap: 6, color: 'var(--warn)' }}>
                  <ShieldAlert size={13} />
                  <span>Thành phần lưu ý dị ứng: {sku.allergens.join(', ')}</span>
                </div>
              )}
              <div style={{ color: 'var(--ink-500)' }}>{sku.storage_note}</div>
            </div>

            {inCartQty > 0 && (
              <div className="field-group" style={{ marginBottom: 4 }}>
                <label className="field-label" htmlFor="sku-detail-note">
                  Ghi chú cho nhân viên quầy
                </label>
                <input
                  id="sku-detail-note"
                  className="input"
                  placeholder="Ví dụ: Hâm nóng kỹ, tách đá riêng..."
                  value={cartLine?.note ?? ''}
                  onChange={(e) => updateCartItemNote(sku.id, e.target.value)}
                />
              </div>
            )}

            <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginTop: 'auto', paddingTop: 6 }}>
              {available <= 0 ? (
                <button type="button" className="btn btn-outline" disabled>
                  Tạm hết hàng tại cửa hàng này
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
                    style={{ flex: 1 }}
                    onClick={() => {
                      onClose()
                      navigateTo('/thanh-toan')
                    }}
                  >
                    Thanh toán ngay
                  </button>
                </>
              ) : (
                <button
                  type="button"
                  className="btn btn-primary"
                  style={{ width: '100%' }}
                  onClick={() => setCartItemQuantity(sku.id, 1)}
                >
                  Thêm vào giỏ · {formatVnd(sku.price_vnd)}
                </button>
              )}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
