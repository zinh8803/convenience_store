import { createContext, useContext } from 'react'
import type { MockDatabaseState } from '../data/mockDatabase'
import type {
  ApiMode,
  AuthSession,
  BranchSwitchPreview,
  Cart,
  CartQuote,
  CartQuoteRequest,
  CouponRecord,
  CurrentUserIdentity,
  CustomerAddress,
  CustomerNotification,
  CustomerOrder,
  OrderState,
  PlaceOrderInput,
  StorefrontBranch,
  StorefrontSku,
} from '../types/domain'

export interface ToastMessage {
  id: string
  tone: 'success' | 'error' | 'info' | 'warning'
  title: string
  detail?: string
}

export interface StoreContextValue {
  apiMode: ApiMode
  apiLiveStatus: 'idle' | 'checking' | 'connected' | 'unreachable'
  db: MockDatabaseState
  currentUser: CurrentUserIdentity | null
  selectedBranch: StorefrontBranch
  currentCart: Cart
  cartItemCount: number
  branchSkus: StorefrontSku[]
  userAddresses: CustomerAddress[]
  userSessions: AuthSession[]
  userNotifications: CustomerNotification[]
  unreadNotificationCount: number
  isBranchModalOpen: boolean
  isCartDrawerOpen: boolean
  pendingBranchSwitch: BranchSwitchPreview | null
  toasts: ToastMessage[]

  setIsBranchModalOpen: (open: boolean) => void
  setIsCartDrawerOpen: (open: boolean) => void
  dismissToast: (id: string) => void
  pushToast: (tone: ToastMessage['tone'], title: string, detail?: string) => void
  toggleApiMode: (mode: ApiMode) => Promise<void>
  resetAllDemoData: () => void

  // Chọn & chuyển chi nhánh (T02)
  requestSelectBranch: (branchId: string) => void
  confirmPendingBranchSwitch: () => void
  cancelPendingBranchSwitch: () => void

  // Tài khoản & phiên thiết bị (A01, A05, A06)
  switchDemoAccount: (userId: string) => void
  loginWithCredentials: (phone: string, password: string, otp?: string) => boolean
  registerCustomerAccount: (fullName: string, phone: string, email: string) => void
  logoutCurrentSession: () => void
  reauthenticateSession: (password: string, otp?: string) => boolean
  revokeDeviceSession: (sessionId: string) => boolean
  revokeOtherSessions: () => boolean
  revokeAllSessions: () => boolean

  // Địa chỉ & thông báo
  addCustomerAddress: (input: {
    label: string
    recipient_name: string
    phone: string
    address_line: string
    administrative_area: string
    is_default: boolean
  }) => void
  setDefaultCustomerAddress: (addressId: string) => void
  deleteCustomerAddress: (addressId: string) => void
  markNotificationAsRead: (notificationId: string) => void

  // Giỏ hàng, báo giá & đặt đơn (T03, A09)
  setCartItemQuantity: (skuId: string, qty: number, note?: string) => void
  updateCartItemNote: (skuId: string, note: string) => void
  clearCurrentCart: () => void
  getCartQuote: (req: CartQuoteRequest) => CartQuote
  verifyPointsRedemptionOtp: (quoteId: string, otp: string) => string | null
  placeCustomerOrder: (input: Omit<PlaceOrderInput, 'cart_id' | 'version'>) => CustomerOrder | null
  cancelCustomerOrder: (orderId: string, reason: string) => boolean
  reorderPastOrder: (orderId: string) => void
  submitReturnRequest: (input: {
    orderId: string
    reason: string
    lines: Array<{ orderItemId: string; qty: number }>
  }) => boolean

  // CMS công khai
  submitPostComment: (postId: string, content: string, parentId?: string | null) => boolean

  // Quản trị Admin & Vận hành chuỗi
  adminTransitionOrderState: (
    orderId: string,
    nextState: OrderState,
    note?: string,
    shipperName?: string,
  ) => boolean
  adminSettleOrderCod: (orderId: string) => boolean
  adminReviewReturnRequest: (returnId: string, approve: boolean) => boolean
  adminUpdateBranchSku: (
    branchId: string,
    skuId: string,
    updates: {
      listPriceVnd: number
      promoPriceVnd: number | null
      promoBadge: string | null
      availableQty: number
      isActive: boolean
    },
  ) => boolean
  adminReceiveInventoryLot: (input: {
    branchId: string
    skuId: string
    lotCode: string
    qty: number
    costVnd: number
    expiresAt: string
  }) => boolean
  adminToggleBranchOnline: (branchId: string, onlineEnabled: boolean, pauseReason?: string) => boolean
  adminCreateCmsPost: (input: {
    title: string
    excerpt: string
    content: string
    categoryId: string
    publishNow: boolean
  }) => boolean
  adminTogglePostPublish: (postId: string, status: 'published' | 'archived') => boolean
  adminModerateComment: (
    postId: string,
    commentId: string,
    status: 'approved' | 'hidden',
  ) => boolean
  adminCreateCoupon: (input: {
    code: string
    description: string
    discountType: 'percent' | 'fixed'
    discountValue: number
    maxDiscountVnd: number
    minSubtotalVnd: number
    requiredTier: CouponRecord['required_tier']
  }) => boolean
  adminAdjustCustomerPoints: (userId: string, delta: number, reason: string) => boolean
  adminUpsertSystemSetting: (key: string, value: string, description?: string) => boolean
}

export const StoreContext = createContext<StoreContextValue | null>(null)

export function useStore(): StoreContextValue {
  const ctx = useContext(StoreContext)
  if (!ctx) {
    throw new Error('useStore phải được gọi bên trong StoreProvider.')
  }
  return ctx
}
