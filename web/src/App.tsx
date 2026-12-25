import { lazy, Suspense } from 'react'
import { StaticPage } from './pages/shop/StaticPage'
const AdminPortal = lazy(() =>
  import('./pages/admin/AdminPortal').then((m) => ({ default: m.AdminPortal })),
)
import { CatalogPage } from './pages/shop/CatalogPage'
import { CheckoutPage } from './pages/shop/CheckoutPage'
import { CmsNewsPage } from './pages/shop/CmsNewsPage'
import { HomePage } from './pages/shop/HomePage'
import { AccountPage } from './pages/shop/AccountPage'
import { OrdersPage } from './pages/shop/OrdersAndAccountPages'
import { StoreFinderPage } from './pages/shop/StoreFinderPage'
import { StoreProvider } from './state/StoreProvider'
import { StoreLayout } from './ui/templates/StoreLayout'
import { useRouterLocation } from './utils/router'

function AppRouter() {
  const { location } = useRouterLocation()
  const path = location.pathname

  if (path.startsWith('/admin')) {
    return (
      <Suspense
        fallback={
          <div className="store-load" role="status">
            Đang mở quản trị…
          </div>
        }
      >
        <AdminPortal />
      </Suspense>
    )
  }

  let pageContent = <HomePage />

  if (path.startsWith('/trang/')) {
    pageContent = <StaticPage key={path} slug={decodeURIComponent(path.slice(7))} />
  } else if (path === '/san-pham') {
    pageContent = <CatalogPage key={location.search} />
  } else if (path === '/cua-hang') {
    pageContent = <StoreFinderPage />
  } else if (path === '/tin-tuc') {
    pageContent = <CmsNewsPage />
  } else if (path.startsWith('/tin-tuc/')) {
    const slug = decodeURIComponent(path.slice('/tin-tuc/'.length))
    pageContent = <CmsNewsPage slug={slug} />
  } else if (path === '/gio-hang' || path === '/thanh-toan') {
    pageContent = <CheckoutPage />
  } else if (path === '/don-hang') {
    pageContent = <OrdersPage />
  } else if (path.startsWith('/don-hang/')) {
    const orderId = decodeURIComponent(path.slice('/don-hang/'.length))
    pageContent = <OrdersPage orderId={orderId} />
  } else if (path === '/tai-khoan') {
    pageContent = <AccountPage />
  }

  return <StoreLayout>{pageContent}</StoreLayout>
}

const Extensions = lazy(() => import('./pages/admin/Extensions'))
const Partners = lazy(() => import('./pages/admin/Partners'))
const Counter = lazy(() => import('./pages/pos/Counter'))
export function App() {
  const { location } = useRouterLocation()
  if (location.pathname === '/admin/extensions') return <Suspense fallback="Đang mở vận hành…"><Extensions /></Suspense>
  if (location.pathname === '/admin/partners')
    return <Suspense fallback="Đang mở đối soát…"><Partners /></Suspense>
  if (location.pathname === '/pos' || location.pathname.startsWith('/pos/'))
    return (
      <Suspense fallback="Đang mở quầy…">
        <Counter />
      </Suspense>
    )
  const admin = location.pathname.startsWith('/admin')
  return (
    <StoreProvider key={admin ? 'admin' : 'shop'}>
      <AppRouter />
    </StoreProvider>
  )
}

export default App
