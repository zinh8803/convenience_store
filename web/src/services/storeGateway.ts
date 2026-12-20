import { apiRequest, ensureSanctumCsrfCookie } from '../api/httpClient'
import type { MockDatabaseState } from '../data/mockDatabase'
import type {
  ApiEnvelope,
  ApiMode,
  BranchSwitchDiffItem,
  BranchSwitchPreview,
  Cart,
  CartQuote,
  CartQuoteRequest,
  CmsComment,
  CmsPost,
  CouponRecord,
  CurrentUserIdentity,
  CustomerAddress,
  CustomerOrder,
  HomeContent,
  OrderState,
  PaginatedEnvelope,
  PlaceOrderInput,
  StorefrontBranch,
  StorefrontCategory,
  StorefrontSku,
} from '../types/domain'
import { createArtworkSvg, generateRequestId, haversineKm } from '../utils/format'

export function resolveBranchSkusFromMock(
  db: MockDatabaseState,
  branchId: string,
  filters?: {
    q?: string
    categoryId?: string
    onlyPromo?: boolean
    onlyInStock?: boolean
    sortBy?: 'popular' | 'price_asc' | 'price_desc'
  },
): StorefrontSku[] {
  const categoryTreeIds = new Set<string>()
  if (filters?.categoryId && filters.categoryId !== 'all') {
    categoryTreeIds.add(filters.categoryId)
    for (const parent of db.categories) {
      if (parent.id === filters.categoryId && parent.children) {
        for (const child of parent.children) {
          categoryTreeIds.add(child.id)
        }
      }
    }
  }

  const keyword = filters?.q?.trim().toLowerCase() ?? ''

  const resolved = db.baseSkus
    .map((base): StorefrontSku | null => {
      const ov = db.branchOverrides.find(
        (item) => item.branch_id === branchId && item.sku_id === base.id,
      )
      if (!ov || !ov.is_active) {
        return null
      }
      const effectivePrice = ov.promo_price_vnd ?? ov.list_price_vnd
      return {
        ...base,
        price_vnd: effectivePrice,
        default_price_vnd: ov.list_price_vnd,
        promo_badge: ov.promo_badge,
        available_qty: `${ov.available_qty}.000`,
        is_active_at_branch: ov.is_active,
      }
    })
    .filter((item): item is StorefrontSku => item !== null)
    .filter((sku) => {
      if (categoryTreeIds.size > 0 && !categoryTreeIds.has(sku.category_id)) {
        return false
      }
      if (keyword.length > 0) {
        const hay = `${sku.name} ${sku.sku} ${sku.brand_name} ${sku.barcode}`.toLowerCase()
        if (!hay.includes(keyword)) {
          return false
        }
      }
      if (filters?.onlyPromo && sku.price_vnd >= sku.default_price_vnd) {
        return false
      }
      if (filters?.onlyInStock && Number.parseFloat(sku.available_qty) <= 0) {
        return false
      }
      return true
    })

  if (filters?.sortBy === 'price_asc') {
    resolved.sort((a, b) => a.price_vnd - b.price_vnd)
  } else if (filters?.sortBy === 'price_desc') {
    resolved.sort((a, b) => b.price_vnd - a.price_vnd)
  }

  return resolved
}

export function getOrCreateMockCart(
  db: MockDatabaseState,
  userKey: string,
  branchId: string,
): Cart {
  const key = `${userKey}:${branchId}`
  const existing = db.cartsByUserAndBranch[key]
  if (existing && existing.status === 'open') {
    // Đồng bộ lại giá & tồn khả dụng mới nhất từ chi nhánh
    const skus = resolveBranchSkusFromMock(db, branchId)
    let subtotal = 0
    const syncedItems = existing.items.map((line) => {
      const found = skus.find((s) => s.id === line.sku_id)
      const unitVnd = found ? found.price_vnd : line.unit_vnd
      const listVnd = found ? found.default_price_vnd : line.list_unit_vnd
      const avail = found ? Math.floor(Number.parseFloat(found.available_qty)) : 0
      const qtyNum = Math.max(1, Number.parseInt(line.qty, 10) || 1)
      const lineSub = unitVnd * qtyNum
      subtotal += lineSub
      return {
        ...line,
        unit_vnd: unitVnd,
        list_unit_vnd: listVnd,
        line_subtotal_vnd: lineSub,
        available_qty: avail,
      }
    })
    return {
      ...existing,
      items: syncedItems,
      subtotal_vnd: subtotal,
    }
  }

  return {
    id: String(Math.floor(100 + Math.random() * 900)),
    branch_id: branchId,
    version: 1,
    status: 'open',
    subtotal_vnd: 0,
    items: [],
    expires_at: new Date(Date.now() + 12 * 3600 * 1000).toISOString(),
    updated_at: new Date().toISOString(),
  }
}

export function computeBranchSwitchPreview(
  db: MockDatabaseState,
  currentCart: Cart,
  toBranchId: string,
): BranchSwitchPreview | null {
  const fromBranch = db.branches.find((b) => b.id === currentCart.branch_id)
  const toBranch = db.branches.find((b) => b.id === toBranchId)
  if (!fromBranch || !toBranch) {
    return null
  }
  const targetSkus = resolveBranchSkusFromMock(db, toBranchId)
  let newSubtotal = 0
  let canTransferAll = true

  const items: BranchSwitchDiffItem[] = currentCart.items.map((item) => {
    const oldQty = Number.parseInt(item.qty, 10) || 0
    const target = targetSkus.find((s) => s.id === item.sku_id)
    const avail = target ? Math.floor(Number.parseFloat(target.available_qty)) : 0
    const newUnit = target ? target.price_vnd : item.unit_vnd

    if (!target || avail <= 0) {
      canTransferAll = false
      return {
        sku_id: item.sku_id,
        name: item.name,
        old_qty: oldQty,
        new_qty: 0,
        old_unit_vnd: item.unit_vnd,
        new_unit_vnd: newUnit,
        issue: 'out_of_stock',
      }
    }

    const newQty = Math.min(oldQty, avail)
    newSubtotal += newQty * newUnit

    let issue: BranchSwitchDiffItem['issue'] = 'ok'
    if (newQty < oldQty) {
      canTransferAll = false
      issue = 'reduced_qty'
    } else if (newUnit !== item.unit_vnd) {
      issue = 'price_changed'
    }

    return {
      sku_id: item.sku_id,
      name: item.name,
      old_qty: oldQty,
      new_qty: newQty,
      old_unit_vnd: item.unit_vnd,
      new_unit_vnd: newUnit,
      issue,
    }
  })

  return {
    from_branch: fromBranch,
    to_branch: toBranch,
    can_transfer_all: canTransferAll,
    items,
    old_subtotal_vnd: currentCart.subtotal_vnd,
    new_subtotal_vnd: newSubtotal,
  }
}

export function computeMockQuote(
  db: MockDatabaseState,
  cart: Cart,
  user: CurrentUserIdentity | null,
  req: CartQuoteRequest,
): CartQuote {
  const warnings: string[] = []
  const branch = db.branches.find((b) => b.id === cart.branch_id) ?? db.branches[0]

  // 1. Tính tổng niêm yết & giảm tự động theo dòng (giờ vàng)
  let listSubtotalVnd = 0
  let afterAutoSubtotalVnd = 0
  for (const item of cart.items) {
    const qty = Number.parseInt(item.qty, 10) || 0
    listSubtotalVnd += item.list_unit_vnd * qty
    afterAutoSubtotalVnd += item.unit_vnd * qty
  }
  const autoDiscountVnd = Math.max(0, listSubtotalVnd - afterAutoSubtotalVnd)

  // 2. Xét mã giảm giá nhập tay (tối đa 1 mã)
  let appliedCouponCode: string | null = null
  let couponDiscountVnd = 0
  const rawCoupon = req.coupon?.trim().toUpperCase() ?? ''

  if (rawCoupon.length > 0) {
    const foundCoupon = db.coupons.find(
      (c) => c.code.toUpperCase() === rawCoupon && c.status === 'active',
    )
    if (!foundCoupon) {
      warnings.push(`Mã "${rawCoupon}" không tồn tại hoặc đã hết hiệu lực.`)
    } else if (foundCoupon.used_count >= foundCoupon.usage_limit) {
      warnings.push(`Mã "${rawCoupon}" đã hết lượt sử dụng toàn chuỗi.`)
    } else if (afterAutoSubtotalVnd < foundCoupon.min_subtotal_vnd) {
      warnings.push(
        `Mã "${rawCoupon}" yêu cầu tiền hàng sau ưu đãi tối thiểu ${foundCoupon.min_subtotal_vnd.toLocaleString('vi-VN')} ₫.`,
      )
    } else {
      const customerTier = user?.customer?.membership.tier.code ?? 'BRONZE'
      const tierRank: Record<string, number> = { BRONZE: 1, SILVER: 2, GOLD: 3 }
      if (
        foundCoupon.required_tier &&
        (tierRank[customerTier] ?? 1) < (tierRank[foundCoupon.required_tier] ?? 99)
      ) {
        warnings.push(
          `Mã "${rawCoupon}" chỉ dành cho thành viên hạng ${foundCoupon.required_tier === 'GOLD' ? 'Vàng' : 'Bạc'} trở lên.`,
        )
      } else {
        appliedCouponCode = foundCoupon.code
        if (foundCoupon.discount_type === 'percent') {
          const rawCut = Math.floor((afterAutoSubtotalVnd * foundCoupon.discount_value) / 100)
          couponDiscountVnd = Math.min(rawCut, foundCoupon.max_discount_vnd)
        } else {
          couponDiscountVnd = Math.min(foundCoupon.discount_value, afterAutoSubtotalVnd)
        }
      }
    }
  }

  const goodsAfterDiscountsVnd = Math.max(0, afterAutoSubtotalVnd - couponDiscountVnd)

  // 3. Quy tắc đổi điểm (1 điểm = 500đ, trần 20% tiền hàng sau ưu đãi, không vượt số dư khả dụng)
  const pointSetting = db.systemSettings.find((s) => s.key === 'loyalty.point_value_vnd')
  const maxPctSetting = db.systemSettings.find((s) => s.key === 'loyalty.max_redeem_percent')
  const pointValueVnd = Number.parseInt(pointSetting?.value ?? '500', 10) || 500
  const maxRedeemPct = Number.parseInt(maxPctSetting?.value ?? '20', 10) || 20

  const availablePoints = user?.customer
    ? Math.max(0, user.customer.loyalty.points_balance - user.customer.loyalty.reserved_points)
    : 0
  const capByOrderPoints = Math.floor(
    ((goodsAfterDiscountsVnd * maxRedeemPct) / 100) / pointValueVnd,
  )
  const maxRedeemablePoints = Math.max(0, Math.min(availablePoints, capByOrderPoints))

  let pointsUsed = Math.max(0, Math.floor(req.points ?? 0))
  if (pointsUsed > maxRedeemablePoints) {
    warnings.push(
      `Số điểm đổi được giới hạn tối đa ${maxRedeemablePoints} điểm (${maxRedeemPct}% tiền hàng sau giảm & số dư khả dụng).`,
    )
    pointsUsed = maxRedeemablePoints
  }
  const pointsVnd = pointsUsed * pointValueVnd
  const netGoodsVnd = Math.max(0, goodsAfterDiscountsVnd - pointsVnd)

  // 4. Phí giao hàng & hỗ trợ phí giao
  let shippingVnd = 0
  let shipDiscountVnd = 0
  if (req.fulfillment_type === 'delivery') {
    shippingVnd = branch.fee_vnd
    if (afterAutoSubtotalVnd < branch.min_order_vnd && cart.items.length > 0) {
      warnings.push(
        `Đơn giao tận nơi tại ${branch.name} cần tối thiểu ${branch.min_order_vnd.toLocaleString('vi-VN')} ₫ tiền hàng.`,
      )
    }
    const shipPromo = db.promotions.find(
      (p) => p.type === 'shipping_support' && p.status === 'active',
    )
    if (shipPromo && afterAutoSubtotalVnd >= 60000) {
      shipDiscountVnd = Math.min(shippingVnd, shipPromo.max_discount_vnd)
    }
  }

  const totalVnd = netGoodsVnd + Math.max(0, shippingVnd - shipDiscountVnd)
  const earnRate = user?.customer?.membership.tier.earn_rate_percent ?? 1
  const estimatedPointsEarned = Math.floor(((netGoodsVnd * earnRate) / 100) / pointValueVnd)

  return {
    quote_id: `q_${cart.id}_v${cart.version}_${pointsUsed}_${appliedCouponCode ?? 'none'}`,
    version: cart.version,
    expires_at: new Date(Date.now() + 10 * 60 * 1000).toISOString(),
    subtotal_vnd: listSubtotalVnd,
    auto_discount_vnd: autoDiscountVnd,
    coupon_code: appliedCouponCode,
    coupon_discount_vnd: couponDiscountVnd,
    discount_vnd: autoDiscountVnd + couponDiscountVnd,
    points_used: pointsUsed,
    points_vnd: pointsVnd,
    max_redeemable_points: maxRedeemablePoints,
    requires_points_otp: pointsUsed > 0,
    shipping_vnd: shippingVnd,
    ship_discount_vnd: shipDiscountVnd,
    total_vnd: totalVnd,
    estimated_points_earned: estimatedPointsEarned,
    warnings,
  }
}

/* ============================================================================
 * Real API Connector Helpers (Sẵn sàng kết nối nhánh dev sau khi merge MR API)
 * ============================================================================ */

export const realApiConnector = {
  async checkHealth(): Promise<{ status: string; timestamp_utc: string }> {
    const res = await apiRequest<ApiEnvelope<{ status: string; timestamp_utc: string }>>(
      '/api/v1/health',
    )
    return res.data
  },

  async fetchHomeContent(): Promise<HomeContent> {
    const res = await apiRequest<ApiEnvelope<HomeContent>>('/api/v1/home')
    return res.data
  },

  async fetchBranches(lat?: number, lng?: number): Promise<StorefrontBranch[]> {
    const query =
      lat !== undefined && lng !== undefined ? `?lat=${lat}&lng=${lng}` : ''
    const res = await apiRequest<ApiEnvelope<StorefrontBranch[]>>(
      `/api/v1/branches${query}`,
    )
    return res.data
  },

  async fetchCategories(): Promise<StorefrontCategory[]> {
    const res = await apiRequest<ApiEnvelope<StorefrontCategory[]>>('/api/v1/categories')
    return res.data
  },

  async fetchBranchSkus(
    branchId: string,
    params?: { q?: string; category_id?: string },
  ): Promise<PaginatedEnvelope<StorefrontSku>> {
    const search = new URLSearchParams()
    if (params?.q) search.set('q', params.q)
    if (params?.category_id) search.set('category_id', params.category_id)
    const suffix = search.toString() ? `?${search.toString()}` : ''
    return apiRequest<PaginatedEnvelope<StorefrontSku>>(
      `/api/v1/branches/${branchId}/skus${suffix}`,
    )
  },

  async webLogin(payload: { phone?: string; email?: string; password: string; otp?: string }) {
    await ensureSanctumCsrfCookie()
    return apiRequest<ApiEnvelope<unknown>>('/api/v1/auth/web/login', {
      method: 'POST',
      body: payload,
    })
  },

  async webLogout(): Promise<void> {
    await apiRequest<void>('/api/v1/auth/logout', { method: 'POST' })
  },

  async placeOrder(input: PlaceOrderInput): Promise<CustomerOrder> {
    const res = await apiRequest<ApiEnvelope<CustomerOrder>>('/api/v1/orders', {
      method: 'POST',
      idempotencyKey: input.idempotency_key,
      body: input,
    })
    return res.data
  },
}

/* ============================================================================
 * Pure Mock State Reducers (Phản hồi tức thì cả Storefront & Admin)
 * ============================================================================ */

export function filterBranchesByLocation(
  branches: StorefrontBranch[],
  query: string,
  coords: { lat: number; lng: number } | null,
): StorefrontBranch[] {
  const q = query.trim().toLowerCase()
  const mapped = branches.map((branch) => {
    if (coords && branch.latitude !== null && branch.longitude !== null) {
      return {
        ...branch,
        distance_km: haversineKm(coords.lat, coords.lng, branch.latitude, branch.longitude),
      }
    }
    return branch
  })

  const filtered =
    q.length === 0
      ? mapped
      : mapped.filter((b) =>
          `${b.name} ${b.code} ${b.address} ${b.district}`.toLowerCase().includes(q),
        )

  return [...filtered].sort(
    (a, b) => (a.distance_km ?? 999) - (b.distance_km ?? 999),
  )
}

export function getInitialApiMode(): ApiMode {
  const envMode = (import.meta.env.VITE_API_MODE as string | undefined)?.toLowerCase()
  if (envMode === 'api') {
    return 'api'
  }
  return 'mock'
}

export function appendAuditLog(
  db: MockDatabaseState,
  actor: CurrentUserIdentity,
  action: string,
  targetLabel: string,
  branchLabel: string,
): MockDatabaseState {
  const nextLog = {
    id: `al-${Date.now()}`,
    actor_name: actor.display_name,
    actor_role: actor.role_label,
    action,
    target_label: targetLabel,
    branch_label: branchLabel,
    request_id: generateRequestId(),
    created_at: new Date().toISOString(),
  }
  return {
    ...db,
    auditLogs: [nextLog, ...db.auditLogs],
  }
}

export function createMockPostRecord(
  db: MockDatabaseState,
  actor: CurrentUserIdentity,
  input: {
    title: string
    excerpt: string
    content: string
    categoryId: string
    publishNow: boolean
  },
): CmsPost {
  const cat =
    db.postCategories.find((c) => c.id === input.categoryId) ?? db.postCategories[0]
  const slug =
    input.title
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-+|-+$/g, '') || `bai-viet-${Date.now()}`

  return {
    id: `post-${Date.now()}`,
    slug,
    title: input.title,
    excerpt: input.excerpt,
    content: input.content,
    cover_path: createArtworkSvg('📰', input.title, '#059669', '#1e40af', cat.name.toUpperCase()),
    status: input.publishNow ? 'published' : 'draft',
    allow_comments: true,
    published_at: input.publishNow ? new Date().toISOString() : null,
    category: {
      id: cat.id,
      name: cat.name,
      slug: cat.slug,
    },
    author: {
      id: actor.user_id,
      name: actor.display_name,
    },
    comments: [],
    updated_at: new Date().toISOString(),
  }
}

export function createMockCouponRecord(input: {
  code: string
  description: string
  discountType: 'percent' | 'fixed'
  discountValue: number
  maxDiscountVnd: number
  minSubtotalVnd: number
  requiredTier: CouponRecord['required_tier']
}): CouponRecord {
  return {
    id: `cp-${Date.now()}`,
    code: input.code.trim().toUpperCase(),
    description: input.description,
    discount_type: input.discountType,
    discount_value: input.discountValue,
    max_discount_vnd: input.maxDiscountVnd,
    min_subtotal_vnd: input.minSubtotalVnd,
    required_tier: input.requiredTier,
    usage_limit: 200,
    used_count: 0,
    status: 'active',
  }
}

export function canStaffManageBranch(
  user: CurrentUserIdentity | null,
  branchId: string,
): boolean {
  if (!user || user.audience !== 'ADMIN_WEB') {
    return false
  }
  if (user.is_chain_admin) {
    return true
  }
  return user.branch_ids.includes(branchId)
}

export function getNextAllowedAdminStates(current: OrderState): OrderState[] {
  switch (current) {
    case 'PENDING_PAYMENT':
      return ['PLACED', 'CANCELLED']
    case 'PLACED':
      return ['CONFIRMED', 'CANCELLED']
    case 'CONFIRMED':
      return ['PREPARING', 'CANCELLED']
    case 'PREPARING':
      return ['READY']
    case 'READY':
      return ['OUT_FOR_DELIVERY', 'COMPLETED']
    case 'OUT_FOR_DELIVERY':
      return ['COMPLETED', 'DELIVERY_EXCEPTION']
    case 'DELIVERY_EXCEPTION':
      return ['OUT_FOR_DELIVERY', 'CANCELLED']
    default:
      return []
  }
}

export function getVisiblePostComments(
  post: CmsPost,
  viewer: CurrentUserIdentity | null,
): CmsComment[] {
  const isModerator =
    viewer?.audience === 'ADMIN_WEB' && viewer.permissions.includes('cms.moderate')
  return post.comments.filter((cm) => {
    if (cm.status === 'approved') {
      return true
    }
    if (cm.status === 'pending') {
      return isModerator || (viewer !== null && cm.author_user_id === viewer.user_id)
    }
    return isModerator
  })
}

export type { CustomerAddress }
