export type AudienceType = 'CUSTOMER_WEB' | 'CUSTOMER_APP' | 'ADMIN_WEB' | 'POS_WEB' | 'SHIPPER_APP'

export type MembershipTierCode = 'BRONZE' | 'SILVER' | 'GOLD'

export type OrderState =
  | 'PENDING_PAYMENT'
  | 'PLACED'
  | 'CONFIRMED'
  | 'PREPARING'
  | 'READY'
  | 'OUT_FOR_DELIVERY'
  | 'COMPLETED'
  | 'DELIVERY_EXCEPTION'
  | 'CANCELLED'

export type PaymentMethodCode = 'COD' | 'BANK_QR' | 'MOMO' | 'ZALOPAY' | 'BANK_SANDBOX' | 'CARD_SANDBOX'

export type PaymentStatus = 'unpaid' | 'pending' | 'paid' | 'refunded'

export type FulfillmentType = 'delivery' | 'pickup'

export interface ApiEnvelope<T> {
  data: T
}

export interface PaginationMeta {
  current_page: number
  per_page: number
  total: number
  last_page: number
}

export interface PaginatedEnvelope<T> {
  data: T[]
  meta: PaginationMeta
}

export interface ApiErrorDetail {
  code: string
  message: string
  fields?: Record<string, string[]>
  details?: Record<string, string[]>
}

export interface ApiErrorEnvelope {
  error: ApiErrorDetail
  request_id: string
}

export interface BusinessHour {
  weekday: number // 0 (CN) -> 6 (T7)
  opens_at: string
  closes_at: string
  closes_next_day: boolean
}

export interface BranchDateOverride {
  id: string
  date: string
  is_closed: boolean
  opens_at: string | null
  closes_at: string | null
  reason: string
}

export interface DeliveryZone {
  id: string
  name: string
  radius_km: number
  fee_vnd: number
  min_order_vnd: number
  eta_minutes: number
}

export interface StorefrontBranch {
  id: string
  code: string
  name: string
  phone: string
  address: string
  district: string
  latitude: number | null
  longitude: number | null
  timezone: string
  status: 'active' | 'maintenance' | 'inactive'
  online_enabled: boolean
  partner_methods?: string[]
  simulator_enabled?: boolean
  is_24h: boolean
  fee_vnd: number
  min_order_vnd: number
  prep_minutes: number
  distance_km?: number | null
  pause_reason?: string | null
  business_hours: BusinessHour[]
  date_overrides: BranchDateOverride[]
  delivery_zones: DeliveryZone[]
}

export interface StorefrontCategory {
  id: string
  parent_id: string | null
  name: string
  slug: string
  icon: string
  sort_order: number
  children?: StorefrontCategory[]
}

export interface ProductImage {
  file_path: string
  alt_text: string
}

export interface StorefrontSku {
  id: string
  sku: string
  barcode: string
  name: string
  category_ids: string[]
  category_id: string
  category_name: string
  brand_name: string
  kind: 'prepared' | 'packaged' | 'beverage' | 'household'
  price_vnd: number
  default_price_vnd: number
  promo_badge: string | null
  promo_ends_at: string | null
  available_qty: string // Khớp StorefrontSkuResource (VD: "24.000")
  safety_stock: number
  is_active_at_branch: boolean
  prep_minutes: number | null
  specifications?: {
    ingredients?: string
    allergens?: string
    packaging?: string
    storage?: string
  }
  allergens: string[]
  storage_note: string
  nearest_lot_code: string | null
  nearest_expiry_date: string | null
  unit: {
    code: string
    name: string
    allows_fraction: boolean
  }
  product: {
    id: string
    name: string
    slug: string
    description: string
    images: ProductImage[]
  }
}

export interface CartItem {
  id: string
  sku_id: string
  sku: string
  name: string
  unit_name: string
  image_url: string
  qty: string // Chuỗi số lượng khớp CartResource, nhưng nguyên với hàng cái/chai
  note: string
  unit_vnd: number
  list_unit_vnd: number
  line_subtotal_vnd: number
  available_qty: number
}

export interface Cart {
  id: string
  branch_id: string
  version: number
  status: 'open' | 'converted'
  subtotal_vnd: number
  items: CartItem[]
  expires_at: string | null
  updated_at: string
}

export interface BranchSwitchDiffItem {
  sku_id: string
  name: string
  old_qty: number
  new_qty: number
  old_unit_vnd: number
  new_unit_vnd: number
  issue: 'out_of_stock' | 'reduced_qty' | 'price_changed' | 'ok'
}

export interface BranchSwitchPreview {
  from_branch: StorefrontBranch
  to_branch: StorefrontBranch
  can_transfer_all: boolean
  items: BranchSwitchDiffItem[]
  old_subtotal_vnd: number
  new_subtotal_vnd: number
}

export interface CartQuoteRequest {
  version: number
  fulfillment_type: FulfillmentType
  address_id: string | null
  coupon?: string
  points?: number
}

export interface CartQuote {
  quote_id: string
  version: number
  expires_at: string
  subtotal_vnd: number // Tổng giá niêm yết
  auto_discount_vnd: number // Giảm tự động / giờ vàng
  coupon_code: string | null
  coupon_discount_vnd: number // Giảm từ mã nhập tay
  discount_vnd: number // Tổng giảm trên hàng (auto + coupon)
  points_used: number
  points_vnd: number
  max_redeemable_points: number
  requires_points_otp: boolean
  shipping_vnd: number
  ship_discount_vnd: number
  total_vnd: number
  estimated_points_earned: number
  warnings: string[]
}

export interface PlaceOrderInput {
  cart_id: string
  version: number
  quote_id: string
  fulfillment_type: FulfillmentType
  address_id: string | null
  payment_method: PaymentMethodCode
  coupon?: string
  points?: number
  points_proof?: string
  customer_note?: string
  idempotency_key: string
}

export interface CustomerOrderItem {
  id: string
  sku_id: string
  sku: string
  name: string
  unit: string
  qty: string
  note?: string
  returned_qty: number
  allows_fraction?: boolean
  unit_vnd: number
  discount_vnd: number
  line_total_vnd: number
}

export interface OrderTimelineEvent {
  id: string
  state: OrderState
  actor_name: string
  note: string
  created_at: string
}

export interface CustomerOrder {
  packed_at?: string
  support_requests?: { id: string; message: string; reply?: string }[]
  return_cases?: { return_number: string; reason: string; status: string }[]
  id: string
  number: string
  branch_id: string
  branch_name: string
  customer_id: string
  customer_name: string
  customer_phone: string
  channel: AudienceType
  fulfillment_type: FulfillmentType
  state: OrderState
  payment_method: PaymentMethodCode | 'LOCAL'
  payment_status: PaymentStatus
  refunds?: { id: number; amount: number; status: string; completed_at?: string | null }[]
  currency: 'VND'
  coupon_code: string | null
  points_redeemed: number
  points_earned: number
  subtotal_vnd: number
  discount_total_vnd: number
  tax_total_vnd: number
  shipping_fee_vnd: number
  ship_discount_vnd: number
  total_vnd: number
  customer_note: string | null
  idempotency_key: string
  placed_at: string
  cancelled_at: string | null
  cancel_reason: string | null
  items: CustomerOrderItem[]
  addresses: Array<{
    type: 'shipping'
    recipient_name: string
    phone: string
    address_snapshot: string
  }>
  delivery: {
    delivery_otp?: string | null
    id: string
    status: 'OFFERED' | 'ACCEPTED' | 'PICKED_UP' | 'DELIVERED' | 'EXCEPTION'
    shipper_name: string | null
    shipper_phone: string | null
    cod_vnd: number
    cod_settled: boolean
    delivered_at: string | null
  } | null
  timeline: OrderTimelineEvent[]
}

export interface ReturnRequestItem {
  id: string
  order_id: string
  order_number: string
  branch_id: string
  customer_name: string
  reason: string
  status: 'pending' | 'approved' | 'rejected' | 'refunded'
  refund_vnd: number
  points_restored: number
  restock_approved: boolean
  created_at: string
  reviewed_by: string | null
  items: Array<{
    order_item_id: string
    name: string
    qty: number
    refund_line_vnd: number
  }>
}

export interface CustomerAddress {
  id: string
  label: string
  recipient_name: string
  phone: string
  address_line: string
  administrative_area: string
  full_address: string
  latitude: number | null
  longitude: number | null
  is_default: boolean
  created_at: string
  updated_at: string
}

export interface LoyaltyEntry {
  id: string
  type: 'earn' | 'redeem' | 'hold' | 'release' | 'reverse' | 'adjust'
  points_delta: number
  reference_label: string
  created_at: string
}

export interface CustomerProfile {
  id: string
  user_id: string
  customer_code: string
  full_name: string
  phone: string
  email: string
  birthday: string | null
  status: 'active' | 'locked'
  tags: string[]
  crm_notes: string[]
  membership: {
    qualified_spend_vnd: number
    next_tier_target_vnd: number | null
    period_start: string
    period_end: string
    tier: {
      id: string
      code: MembershipTierCode
      name: string
      earn_rate_percent: number
      rank: number
    }
  }
  loyalty: {
    points_balance: number
    reserved_points: number
    entries: LoyaltyEntry[]
  }
}

export interface AuthSession {
  id: string
  public_id: string
  user_id: string
  current: boolean
  audience: AudienceType
  client_type: string
  device_label: string
  last_seen_at: string
  expires_at: string
  revoked_at: string | null
}

export interface CustomerNotification {
  id: string
  type: 'order' | 'loyalty' | 'promo' | 'security'
  title: string
  body: string
  read_at: string | null
  created_at: string
}

export interface CurrentUserIdentity {
  phone_verified?: boolean
  email_verified?: boolean
  branch_grants: { branch_id: string; permissions: string[] }[]
  user_id: string
  session_id: string
  display_name: string
  email: string
  phone: string
  role_label: string
  audience: AudienceType
  branch_ids: string[] // Rỗng nếu toàn chuỗi hoặc khách hàng
  is_chain_admin: boolean
  permissions: string[]
  reauth_valid_until: string | null
  customer: CustomerProfile | null
}

export interface CmsBanner {
  id: string
  title: string
  subtitle: string
  badge: string
  image_path: string
  target_url: string
  placement: 'hero' | 'promo_strip'
  branch_id: string | null
  sort_order: number
  starts_at: string
  ends_at: string
  status: 'active' | 'draft' | 'archived'
}

export interface CmsPostCategory {
  id: string
  name: string
  slug: string
  post_count: number
}

export interface CmsComment {
  id: string
  post_id: string
  post_title: string
  parent_id: string | null
  author_user_id: string
  author_name: string
  content: string
  status: 'pending' | 'approved' | 'hidden'
  moderation_note: string | null
  created_at: string
}

export interface CmsPost {
  featured_variant_ids?: string[]
  id: string
  slug: string
  title: string
  excerpt: string
  content: string
  cover_path: string
  status: 'published' | 'draft' | 'scheduled' | 'archived'
  allow_comments: boolean
  published_at: string | null
  category: {
    id: string
    name: string
    slug: string
  }
  author: {
    id: string
    name: string
  }
  comments: CmsComment[]
  updated_at: string
}

export interface HomeContent {
  banners: CmsBanner[]
  latest_posts: CmsPost[]
  categories: StorefrontCategory[]
}

export interface InventoryLotRecord {
  id: string
  branch_id: string
  branch_name: string
  sku_id: string
  sku_code: string
  sku_name: string
  lot_code: string
  on_hand_qty: number
  reserved_qty: number
  cost_vnd: number
  manufactured_at: string
  expires_at: string | null
  status: 'sellable' | 'near_expiry' | 'quarantined'
}

export interface PromotionCampaign {
  id: string
  code: string
  name: string
  type: 'time_window_percent' | 'shipping_support' | 'bundle_discount'
  discount_percent: number
  max_discount_vnd: number
  time_window_label: string
  branch_scope_label: string
  tier_scope: MembershipTierCode | 'ALL'
  status: 'active' | 'paused'
}

export interface CouponRecord {
  id: string
  code: string
  description: string
  discount_type: 'percent' | 'fixed'
  discount_value: number
  max_discount_vnd: number
  min_subtotal_vnd: number
  required_tier: MembershipTierCode | null
  usage_limit: number
  used_count: number
  status: 'active' | 'expired'
}

export interface StaffMemberRecord {
  id: string
  user_id: string
  name: string
  phone: string
  email: string
  role_code: string
  role_name: string
  scope_type: 'CHAIN' | 'BRANCH'
  branch_id: string | null
  branch_name: string
  shift_label: string
  in_active_shift: boolean
  status: 'active' | 'locked'
}

export interface PosShiftRecord {
  id: string
  terminal_code: string
  branch_id: string
  branch_name: string
  cashier_name: string
  opening_cash_vnd: number
  cash_sales_vnd: number
  cod_deposited_vnd: number
  cash_refunds_vnd: number
  expected_cash_vnd: number
  counted_cash_vnd: number | null
  status: 'open' | 'closed'
  opened_at: string
}

export interface SystemSettingRecord {
  id: string
  key: string
  value: string
  group: 'loyalty' | 'checkout' | 'delivery' | 'security'
  description: string
  updated_by_name: string
  updated_at: string
}

export interface AuditLogRecord {
  id: string
  actor_name: string
  actor_role: string
  action: string
  target_label: string
  branch_label: string
  request_id: string
  created_at: string
}
