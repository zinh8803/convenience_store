import { createContext, useContext } from 'react'
import type { StoreData } from '../data/storeData'
import type { HttpRequestOptions } from '../api/httpClient'

export interface ToastMessage {
  id: string
  tone: 'success' | 'error' | 'info' | 'warning'
  title: string
  detail?: string
}

export interface StoreContextValue {
  db: StoreData
  currentUser: StoreData['user']
  selectedBranch: StoreData['selectedBranch']
  currentCart: StoreData['currentCart']
  cartItemCount: number
  branchSkus: StoreData['skus']
  unreadNotificationCount: number
  isBranchModalOpen: boolean
  isCartDrawerOpen: boolean
  toasts: ToastMessage[]
  setIsBranchModalOpen: (open: boolean) => void
  setIsCartDrawerOpen: (open: boolean) => void
  dismissToast: (id: string) => void
  pushToast: (tone: ToastMessage['tone'], title: string, detail?: string) => void
  requestSelectBranch: (branchId: string) => void
  setCartItemQuantity: (skuId: string, qty: number, note?: string) => void
  clearCurrentCart: () => void
  cancelCustomerOrder: (orderId: string, reason: string) => void
  reorderPastOrder: (orderId: string) => void
  submitReturnRequest: (input: {
    orderId: string
    proof?: File
    reason: string
    lines: Array<{ orderItemId: string; qty: number }>
  }) => Promise<boolean>
  submitPostComment: (postId: string, content: string, parentId?: string | null) => Promise<boolean>
  mutate: (
    path: string,
    options: HttpRequestOptions,
    success: string,
    redirect?: (id: string) => void,
  ) => Promise<boolean>
  busy: boolean
}

export const StoreContext = createContext<StoreContextValue | null>(null)
export function useStore() {
  const value = useContext(StoreContext)
  if (!value) throw new Error('Thiếu StoreProvider')
  return value
}
