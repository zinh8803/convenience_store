import { useEffect, useRef, useState, type ReactNode } from 'react'
import { ApiHttpError } from '../api/httpClient'
import { branchChanges } from '../../../packages/shared/src/branchChanges'
import type { Cart, StorefrontSku } from '../types/domain'
import {
  customerSection,
  loadCustomerSection,
  mapCart,
  loadNews,
  list,
  loadStore,
  message,
  request,
  type StoreData,
} from '../data/storeData'
import { navigateTo, useRouterLocation } from '../utils/router'
import { StoreContext, type StoreContextValue, type ToastMessage } from './storeContext'

export function StoreProvider({ children }: { children: ReactNode }) {
  const [db, setDb] = useState<StoreData>()
  const { location: route } = useRouterLocation()
  const onNews = route.pathname.startsWith('/tin-tuc')
  const stamp = db?.loadedAt
  const section = customerSection(route.pathname)
  const loaded = db?.section
  const branches = db?.branches
  const sessionUser = db?.user
  const [error, setError] = useState('')
  useEffect(() => {
    if (!sessionUser || !branches || !section || loaded === section) return
    let active = true
    const timer = setTimeout(() => {
      void loadCustomerSection(section, branches, sessionUser.session_id)
        .then((profile) => {
          if (active)
            setDb((prev) => (prev && prev.loadedAt === stamp ? { ...prev, ...profile } : prev))
        })
        .catch((e) => {
          if (active) setError(message(e))
        })
    }, 0)
    return () => {
      active = false
      clearTimeout(timer)
    }
  }, [sessionUser, branches, section, loaded, stamp])
  const [busy, setBusy] = useState(false)
  const lock = useRef(false)
  const [isBranchModalOpen, setIsBranchModalOpen] = useState(false)
  const [isCartDrawerOpen, setIsCartDrawerOpen] = useState(false)
  const [toasts, setToasts] = useState<ToastMessage[]>([])

  useEffect(() => {
    let active = true
    const timer = setTimeout(() => {
      loadStore(localStorage.getItem('store.branch') ?? '')
        .then((data) => {
          if (active) setDb(data)
        })
        .catch((e) => {
          if (active) setError(message(e))
        })
    }, 0)
    return () => {
      active = false
      clearTimeout(timer)
    }
  }, [])

  useEffect(() => {
    if (!onNews || !stamp) return
    let active = true
    const timer = setTimeout(() => {
      void loadNews()
        .then((news) => {
          if (active) setDb((prev) => (prev?.loadedAt === stamp ? { ...prev, ...news } : prev))
        })
        .catch((e) => {
          if (active) setError(message(e))
        })
    }, 0)
    return () => {
      active = false
      clearTimeout(timer)
    }
  }, [onNews, stamp])
  if (error)
    return (
      <main className="page-shell" role="alert">
        <h2>Không tải được dữ liệu cửa hàng</h2>
        <p>{error}</p>
        <button className="btn btn-primary" onClick={() => location.reload()}>
          Thử lại
        </button>
      </main>
    )
  if (!db)
    return (
      <main className="store-load" role="status">
        <strong>FreshMart</strong>
        <span>Đang tải dữ liệu…</span>
        <div />
        <div />
        <div />
      </main>
    )

  const { selectedBranch, currentCart, user } = db
  function dismissToast(id: string) {
    setToasts((items) => items.filter((t) => t.id !== id))
  }
  const pushToast: StoreContextValue['pushToast'] = (tone, title, detail) => {
    const id = crypto.randomUUID()
    setToasts((items) => [...items.slice(-3), { id, tone, title, detail }])
    setTimeout(() => dismissToast(id), 5000)
  }
  async function run(action: () => Promise<unknown>, success: string, branch = selectedBranch.id) {
    if (lock.current) return false
    lock.current = true
    setBusy(true)
    let saved = false
    try {
      const outcome = await action()
      saved = true
      setDb(await loadStore(branch))
      if (outcome === 'mismatch')
        pushToast('error', 'Số tiền không khớp. Chưa xác nhận thanh toán.')
      else if (outcome === 'failed') pushToast('error', 'Giao dịch thất bại. Đã lưu sự kiện.')
      else if (outcome === 'refund_required')
        pushToast('info', 'Đơn đã hủy. Cần hoàn tiền cho khách.')
      else pushToast('success', success)
      return true
    } catch (e) {
      if (saved) setError('Thao tác đã hoàn tất. Không tải lại được dữ liệu. ' + message(e))
      else if (user && e instanceof ApiHttpError && e.status === 401) location.reload()
      else {
        pushToast('error', message(e))
        try {
          setDb(await loadStore(selectedBranch.id))
        } catch (err) {
          setError(message(err))
        }
      }
      return false
    } finally {
      lock.current = false
      setBusy(false)
    }
  }

  const mutate: StoreContextValue['mutate'] = (path, options, success, redirect) =>
    run(async () => {
      type Result = { id: string; result?: string }
      const key =
        path === 'orders' && options.method === 'POST' ? options.idempotencyKey : undefined
      let result: Result
      try {
        result = await request<Result>(
          path,
          key ? { ...options, signal: AbortSignal.timeout(20000) } : options,
        )
      } catch (error) {
        if (!key || (error instanceof ApiHttpError && error.status < 500 && error.status !== 408))
          throw error
        // The server may have committed the order before the response was lost.
        try {
          result = await request<Result>('orders/lookup', {
            idempotencyKey: key,
            signal: AbortSignal.timeout(8000),
          })
        } catch {
          throw new Error(
            'Chưa xác định được kết quả đặt hàng. Hãy kiểm tra Đơn hàng của tôi trước khi đặt lại.',
          )
        }
      }
      redirect?.(result?.id)
      return result?.result
    }, success)

  async function put(sku: string, quantity: number, note?: string, version = currentCart.version) {
    const updated = await request<Cart>('carts/' + currentCart.id + '/items/' + sku, {
      method: 'PUT',
      body: { quantity, version, note },
    })
    return updated
  }
  const value: StoreContextValue = {
    db,
    busy,
    currentUser: user,
    selectedBranch,
    currentCart,
    branchSkus: db.skus,
    cartItemCount: currentCart.items.reduce((sum, i) => sum + Number(i.qty), 0),
    unreadNotificationCount: db.notifications.filter((n) => !n.read_at).length,
    isBranchModalOpen,
    isCartDrawerOpen,
    setIsBranchModalOpen,
    setIsCartDrawerOpen,
    toasts,
    pushToast,
    dismissToast,
    mutate,
    async requestSelectBranch(id) {
      setIsBranchModalOpen(false)
      if (id === selectedBranch.id || lock.current) return
      if (currentCart.items.length) {
        lock.current = true
        setBusy(true)
        try {
          const skus = await list<StorefrontSku>('branches/' + id + '/skus')
          const changes = branchChanges(currentCart.items, skus)
          const title = 'Chuyển sang ' + db.branches.find(b => b.id === id)?.name + '?'
          const info = 'Giỏ cũ sẽ được giữ nguyên. Cửa hàng mới có giỏ riêng.'
          if (!window.confirm([title, ...changes, info].join('\n'))) return
        } catch (e) {
          pushToast('error', message(e))
          return
        } finally {
          lock.current = false
          setBusy(false)
        }
      }
      const ok = await run(async () => {}, 'Đã mở giỏ hàng riêng của chi nhánh', id)
      if (ok) localStorage.setItem('store.branch', id)
    },
    setCartItemQuantity(sku, qty, note) {
      if (!user) {
        setIsCartDrawerOpen(false)
        navigateTo('/tai-khoan')
        return pushToast('info', 'Đăng nhập để sử dụng giỏ hàng')
      }
      if (qty > Number(db.skus.find((s) => s.id === sku)?.available_qty ?? 0))
        return pushToast('error', 'Không đủ hàng')
      if (lock.current) return
      lock.current = true
      setBusy(true)
      void put(sku, qty, note)
        .then((cart) => {
          setDb((prev) =>
            prev && prev.loadedAt === db.loadedAt
              ? { ...prev, currentCart: mapCart(cart, db.skus, selectedBranch.id) }
              : prev,
          )
          pushToast('success', 'Đã cập nhật giỏ hàng')
        })
        .catch(async (e) => {
          if (e instanceof ApiHttpError && e.status === 409) {
            try {
              setDb(await loadStore(selectedBranch.id))
            } catch (err) {
              setError(message(err))
            }
          }
          if (e instanceof ApiHttpError && e.status === 401) location.reload()
          else pushToast('error', message(e))
        })
        .finally(() => {
          lock.current = false
          setBusy(false)
        })
    },
    clearCurrentCart() {
      void run(async () => {
        let last = currentCart
        for (const item of currentCart.items)
          last = await put(item.sku_id, 0, undefined, last.version)
      }, 'Đã xóa giỏ hàng')
    },
    reorderPastOrder(id) {
      const order = db.orders.find((o) => o.id === id)
      if (!order || !currentCart.id) return
      void run(async () => {
        for (const line of order.items) {
          const qty =
            Number(line.qty) +
            Number(currentCart.items.find((i) => i.sku_id === line.sku_id)?.qty ?? 0)
          if (qty > Number(db.skus.find((s) => s.id === line.sku_id)?.available_qty ?? 0))
            throw new Error('Không đủ hàng cho ' + line.name)
        }
        let last = currentCart
        for (const line of order.items)
          last = await put(
            line.sku_id,
            Number(line.qty) +
              Number(currentCart.items.find((i) => i.sku_id === line.sku_id)?.qty ?? 0),
            undefined,
            last.version,
          )
        setIsCartDrawerOpen(true)
      }, 'Đã thêm vào giỏ hàng')
    },
    cancelCustomerOrder: (id, reason) =>
      mutate('orders/' + id + '/cancel', { method: 'POST', body: { reason } }, 'Đã hủy đơn'),
    submitReturnRequest: ({ orderId, reason, lines, proof }) => {
      const body = new FormData()
      body.set('order_id', orderId)
      body.set('reason', reason)
      if (proof) body.set('proof', proof)
      lines.forEach((line, index) => {
        body.set('items[' + index + '][order_item_id]', line.orderItemId)
        body.set('items[' + index + '][quantity]', String(line.qty))
      })
      return mutate('returns', { method: 'POST', body }, 'Đã gửi yêu cầu trả hàng')
    },
    submitPostComment: (id, content, parent_id) =>
      mutate(
        'posts/' + id + '/comments',
        { method: 'POST', body: { content, parent_id } },
        'Đã gửi bình luận',
      ),
  }
  return (
    <StoreContext.Provider value={value}>
      <div inert={busy} aria-busy={busy}>
        {children}
      </div>
    </StoreContext.Provider>
  )
}
