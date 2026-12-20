import { useState, type ReactNode } from 'react'
import { useStore } from '../../state/storeContext'
import { formatVnd } from '../../utils/format'
import { navigateTo, useRouterLocation } from '../../utils/router'
import { AppLink } from '../atoms/Primitives'
import { ToastViewport } from '../molecules/Controls'
import {
  BranchPickerModal,
  BranchSwitchConfirmModal,
  DemoIntegrationBar,
  QuickCartDrawer,
} from '../organisms/ModalsAndDrawers'

export function StoreLayout({ children }: { children: ReactNode }) {
  const {
    selectedBranch,
    currentUser,
    currentCart,
    cartItemCount,
    unreadNotificationCount,
    setIsBranchModalOpen,
    setIsCartDrawerOpen,
  } = useStore()
  const { location } = useRouterLocation()
  const [searchKeyword, setSearchKeyword] = useState(
    () => location.params.get('q') ?? '',
  )

  const navItems = [
    { to: '/', label: 'Trang chủ' },
    { to: '/san-pham', label: 'Thực đơn & Hàng hóa' },
    { to: '/cua-hang', label: 'Hệ thống cửa hàng' },
    { to: '/tin-tuc', label: 'Tin tức & Ưu đãi' },
    { to: '/don-hang', label: 'Theo dõi đơn' },
    { to: '/tai-khoan', label: 'Thành viên & Thiết bị' },
  ]

  const availablePoints = currentUser?.customer
    ? Math.max(
        0,
        currentUser.customer.loyalty.points_balance -
          currentUser.customer.loyalty.reserved_points,
      )
    : null

  return (
    <>
      <DemoIntegrationBar />

      <header className="store-header">
        <div className="container">
          <div className="store-header-top">
            <div style={{ display: 'flex', alignItems: 'center', gap: 12, flexWrap: 'wrap' }}>
              <AppLink to="/" className="brand-logo">
                <span className="brand-logo-mark">24</span>
                <span>FreshMart</span>
              </AppLink>

              <button
                type="button"
                className={`branch-selector-pill ${selectedBranch.online_enabled ? '' : 'paused'}`}
                onClick={() => setIsBranchModalOpen(true)}
                title="Đổi cửa hàng phục vụ"
              >
                <span>📍</span>
                <span style={{ overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap', maxWidth: 230 }}>
                  {selectedBranch.name}
                </span>
                <span style={{ opacity: 0.75 }}>▾</span>
              </button>
            </div>

            <form
              className="header-search-form"
              onSubmit={(event) => {
                event.preventDefault()
                const q = searchKeyword.trim()
                navigateTo(q ? `/san-pham?q=${encodeURIComponent(q)}` : '/san-pham')
              }}
            >
              <input
                className="header-search-input"
                placeholder="Tìm cơm hộp, onigiri, nước ép, mã SKU..."
                value={searchKeyword}
                onChange={(e) => setSearchKeyword(e.target.value)}
              />
              <button type="submit" className="btn btn-sm btn-primary" style={{ borderRadius: 999 }}>
                Tìm
              </button>
            </form>

            <div className="header-actions">
              <AppLink
                to="/tai-khoan"
                className="btn btn-sm btn-outline"
                style={{ borderRadius: 999 }}
              >
                <span>👤</span>
                <span>
                  {currentUser ? currentUser.display_name.split(' ').slice(-2).join(' ') : 'Đăng nhập'}
                </span>
                {availablePoints !== null && (
                  <span className="badge badge-amber">{availablePoints}đ</span>
                )}
                {unreadNotificationCount > 0 && (
                  <span className="badge badge-red">{unreadNotificationCount}</span>
                )}
              </AppLink>

              <button
                type="button"
                className="btn btn-sm btn-primary"
                style={{ borderRadius: 999 }}
                onClick={() => setIsCartDrawerOpen(true)}
              >
                <span>🛒</span>
                <span>{cartItemCount}</span>
                {currentCart.subtotal_vnd > 0 && (
                  <span>• {formatVnd(currentCart.subtotal_vnd)}</span>
                )}
              </button>
            </div>
          </div>

          <nav className="store-nav-bar" aria-label="Điều hướng cửa hàng">
            {navItems.map((item) => {
              const active =
                item.to === '/'
                  ? location.pathname === '/'
                  : location.pathname.startsWith(item.to)
              return (
                <AppLink
                  key={item.to}
                  to={item.to}
                  className={`store-nav-link ${active ? 'active' : ''}`}
                >
                  {item.label}
                </AppLink>
              )
            })}
          </nav>
        </div>
      </header>

      <main style={{ flex: 1, paddingBottom: 36 }}>{children}</main>

      <footer className="store-footer">
        <div className="container">
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))',
              gap: 22,
            }}
          >
            <div>
              <div className="brand-logo" style={{ marginBottom: 8 }}>
                <span className="brand-logo-mark">24</span>
                <span>FreshMart 24/7</span>
              </div>
              <p style={{ margin: 0, color: 'var(--slate-500)' }}>
                Chuỗi cửa hàng tiện lợi đa kênh (Web • App Khách • App Shipper • POS tại quầy • Quản trị chuỗi). Quản lý tồn kho thực phẩm theo lô FEFO an toàn.
              </p>
            </div>

            <div>
              <strong style={{ color: 'var(--slate-900)', display: 'block', marginBottom: 8 }}>
                Mua sắm & Thành viên
              </strong>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 5 }}>
                <AppLink to="/san-pham">Thực đơn chế biến nóng & Đồ uống</AppLink>
                <AppLink to="/cua-hang">Tra cứu chi nhánh & vùng giao</AppLink>
                <AppLink to="/don-hang">Theo dõi tiến trình giao & đổi trả</AppLink>
                <AppLink to="/tai-khoan">Hạng Đồng / Bạc / Vàng & Quản lý phiên</AppLink>
              </div>
            </div>

            <div>
              <strong style={{ color: 'var(--slate-900)', display: 'block', marginBottom: 8 }}>
                Chi nhánh đang phục vụ bạn
              </strong>
              <div>{selectedBranch.name}</div>
              <div style={{ color: 'var(--slate-500)', marginTop: 3 }}>
                {selectedBranch.address}
              </div>
              <div style={{ color: 'var(--emerald-700)', fontWeight: 600, marginTop: 4 }}>
                Hotline cửa hàng: {selectedBranch.phone}
              </div>
            </div>
          </div>
        </div>
      </footer>

      <BranchPickerModal />
      <BranchSwitchConfirmModal />
      <QuickCartDrawer />
      <ToastViewport />
    </>
  )
}
