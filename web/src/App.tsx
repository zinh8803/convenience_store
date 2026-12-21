import { AdminPortal } from './pages/admin/AdminPortal'
import { CatalogPage } from './pages/shop/CatalogPage'
import { CheckoutPage } from './pages/shop/CheckoutPage'
import { CmsNewsPage } from './pages/shop/CmsNewsPage'
import { HomePage } from './pages/shop/HomePage'
import { AccountPage, OrdersPage } from './pages/shop/OrdersAndAccountPages'
import { StoreFinderPage } from './pages/shop/StoreFinderPage'
import { StoreProvider } from './state/StoreProvider'
import { StoreLayout } from './ui/templates/StoreLayout'
import { useRouterLocation } from './utils/router'

function AppRouter() {
  const { location } = useRouterLocation()
  const path = location.pathname

  if (path.startsWith('/admin')) {
    return <AdminPortal />
  }

  let pageContent = <HomePage />

  if (path === '/san-pham') {
    pageContent = <CatalogPage />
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

export function App() {
  return (
    <StoreProvider>
      <AppRouter />
    </StoreProvider>
  )
}

export default App
