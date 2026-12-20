import {
  ChevronDown,
  MapPin,
  Phone,
  Search,
  ShoppingBag,
  SlidersHorizontal,
  User,
} from 'lucide-react'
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
    switchDemoAccount,
    setIsBranchModalOpen,
    setIsCartDrawerOpen,
  } = useStore()
  const { location } = useRouterLocation()
  const [searchKeyword, setSearchKeyword] = useState(
    () => location.params.get('q') ?? '',
  )

  const navItems = [
    { to: '/', label: 'Trang chủ' },
    { to: '/san-pham', label: 'Sản phẩm' },
    { to: '/cua-hang', label: 'Cửa hàng' },
    { to: '/tin-tuc', label: 'Tin tức & Ưu đãi' },
    { to: '/don-hang', label: 'Đơn hàng' },
    { to: '/tai-khoan', label: 'Tài khoản' },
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
      <div className="utility-bar">
        <div className="container utility-bar-inner">
          <span className="utility-tagline">
            Giao nhanh 18–25 phút từ cửa hàng gần bạn · Kiểm soát thực phẩm tươi theo lô FEFO
          </span>
          <div className="utility-links">
            <AppLink to="/cua-hang" className="utility-link">
              <MapPin size={12} />
              <span>Hệ thống 4 chi nhánh TP.HCM</span>
            </AppLink>
            <span style={{ opacity: 0.3 }}>|</span>
            <button
              type="button"
              className="utility-link"
              style={{ background: 'transparent', border: 'none', padding: 0, fontSize: 'inherit' }}
              onClick={() => {
                if (!currentUser || currentUser.audience !== 'ADMIN_WEB') {
                  switchDemoAccount('1')
                }
                navigateTo('/admin')
              }}
            >
              <SlidersHorizontal size={12} />
              <span>Kênh Quản trị</span>
            </button>
          </div>
        </div>
      </div>

      <header className="store-header">
        <div className="container">
          <div className="store-header-top">
            <div className="header-brand-cluster">
              <AppLink to="/" className="brand-logo">
                <span className="brand-logo-mark">24/7</span>
                <span>FRESHMART</span>
              </AppLink>

              <button
                type="button"
                className={`branch-trigger ${selectedBranch.online_enabled ? '' : 'paused'}`}
                onClick={() => setIsBranchModalOpen(true)}
                title="Đổi cửa hàng phục vụ"
              >
                <span
                  className={`branch-dot ${selectedBranch.online_enabled ? '' : 'paused'}`}
                />
                <span className="branch-trigger-text">{selectedBranch.name}</span>
                <ChevronDown size={14} style={{ flexShrink: 0, opacity: 0.65 }} />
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
              <Search size={15} style={{ color: 'var(--ink-400)', flexShrink: 0 }} />
              <input
                className="header-search-input"
                placeholder="Tìm cơm hộp, onigiri, nước uống, đồ dùng..."
                value={searchKeyword}
                onChange={(e) => setSearchKeyword(e.target.value)}
              />
              <button type="submit" className="btn btn-sm btn-primary">
                Tìm
              </button>
            </form>

            <div className="header-actions">
              <AppLink to="/tai-khoan" className="btn btn-sm btn-outline">
                <User size={15} />
                <span>
                  {currentUser
                    ? currentUser.display_name.split(' ').slice(-2).join(' ')
                    : 'Đăng nhập'}
                </span>
                {availablePoints !== null && (
                  <span className="badge badge-slate tabular">{availablePoints} đ</span>
                )}
                {unreadNotificationCount > 0 && (
                  <span className="badge badge-red tabular">{unreadNotificationCount}</span>
                )}
              </AppLink>

              <button
                type="button"
                className="btn btn-sm btn-primary tabular"
                onClick={() => setIsCartDrawerOpen(true)}
              >
                <ShoppingBag size={15} />
                <span>Giỏ hàng ({cartItemCount})</span>
                {currentCart.subtotal_vnd > 0 && (
                  <span>· {formatVnd(currentCart.subtotal_vnd)}</span>
                )}
              </button>
            </div>
          </div>
        </div>

        <div className="store-nav-wrap">
          <div className="container">
            <nav className="store-nav-bar" aria-label="Điều hướng chính">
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
        </div>
      </header>

      <main>{children}</main>

      <footer className="store-footer">
        <div className="container">
          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(230px, 1fr))',
              gap: 28,
            }}
          >
            <div>
              <div className="brand-logo" style={{ marginBottom: 10 }}>
                <span className="brand-logo-mark">24/7</span>
                <span>FRESHMART</span>
              </div>
              <p style={{ margin: 0, color: 'var(--ink-500)', lineHeight: 1.6 }}>
                Hệ thống cửa hàng tiện lợi phục vụ bữa ăn tươi chế biến trong ngày, đồ uống ướp lạnh và nhu yếu phẩm 24/7 tại TP.HCM.
              </p>
            </div>

            <div>
              <strong style={{ color: 'var(--ink-900)', display: 'block', marginBottom: 10 }}>
                Danh mục & Dịch vụ
              </strong>
              <div style={{ display: 'flex', flexDirection: 'column', gap: 6 }}>
                <AppLink to="/san-pham">Thực đơn chế biến & Đồ uống</AppLink>
                <AppLink to="/cua-hang">Tra cứu cửa hàng & Phí giao</AppLink>
                <AppLink to="/don-hang">Theo dõi đơn & Hỗ trợ đổi trả</AppLink>
                <AppLink to="/tai-khoan">Thành viên FreshMart Rewards</AppLink>
              </div>
            </div>

            <div>
              <strong style={{ color: 'var(--ink-900)', display: 'block', marginBottom: 10 }}>
                Điểm bán đang phục vụ
              </strong>
              <div style={{ color: 'var(--ink-800)', fontWeight: 600 }}>
                {selectedBranch.name}
              </div>
              <div style={{ color: 'var(--ink-500)', marginTop: 4 }}>
                {selectedBranch.address}
              </div>
              <div
                style={{
                  color: 'var(--brand)',
                  fontWeight: 600,
                  marginTop: 6,
                  display: 'inline-flex',
                  alignItems: 'center',
                  gap: 6,
                }}
              >
                <Phone size={13} />
                <span>{selectedBranch.phone}</span>
              </div>
            </div>
          </div>
        </div>
      </footer>

      <BranchPickerModal />
      <BranchSwitchConfirmModal />
      <QuickCartDrawer />
      <DemoIntegrationBar />
      <ToastViewport />
    </>
  )
}
