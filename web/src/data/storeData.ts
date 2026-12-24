import { apiRequest, ApiHttpError, type HttpRequestOptions } from '../api/httpClient'
import type {
  AuthSession,
  Cart,
  CmsComment,
  CmsPost,
  CmsPostCategory,
  CurrentUserIdentity,
  CustomerAddress,
  CustomerNotification,
  CustomerOrder,
  HomeContent,
  OrderState,
  PaginatedEnvelope,
  StorefrontBranch,
  StorefrontSku,
} from '../types/domain'

export async function request<T>(path: string, options?: HttpRequestOptions) {
  const response = await apiRequest<{ data: T }>('/api/v1/' + path, options)
  return response?.data
}

export async function list<T>(path: string) {
  const items: T[] = []
  for (let page = 1; ; page++) {
    const result = await apiRequest<PaginatedEnvelope<T>>(
      '/api/v1/' + path + (path.includes('?') ? '&' : '?') + 'page=' + page,
    )
    items.push(...result.data)
    if (!result.meta?.last_page || page >= result.meta.last_page) return items
  }
}

export function message(error: unknown) {
  if (error instanceof ApiHttpError && error.fields) {
    const detail = Object.values(error.fields)
      .flat()
      .filter((v) => typeof v === 'string')
      .join(' ')
    if (detail) return detail
  }
  return error instanceof Error ? error.message : 'Không thể kết nối máy chủ'
}

type Identity = CurrentUserIdentity & { global_roles: string[] }
async function identity(): Promise<CurrentUserIdentity | null> {
  try {
    const me = await request<Identity>('me')
    const chain = me.global_roles.includes('chain_admin')
    const staff =
      chain || me.branch_ids.length || me.global_roles.some((role) => role !== 'customer')
    const profile = me.customer
    return {
      ...me,
      is_chain_admin: chain,
      audience: staff ? 'ADMIN_WEB' : 'CUSTOMER_WEB',
      role_label: staff ? 'Nhân viên' : 'Khách hàng',
      permissions: me.permissions ?? [],
      branch_grants: me.branch_grants ?? [],
      customer: profile && {
        ...profile,
        loyalty: {
          ...profile.loyalty,
          points_balance: profile.loyalty?.points_balance ?? 0,
          reserved_points: profile.loyalty?.reserved_points ?? 0,
          entries: [],
        },
      },
    }
  } catch (error) {
    if (error instanceof ApiHttpError && error.status === 401) return null
    throw error
  }
}

type CommentResponse = CmsComment & {
  author?: { name: string; id: string }
  replies?: CommentResponse[]
}
function comments(rows: CommentResponse[]): CmsComment[] {
  return rows.flatMap((row) => [
    { ...row, author_name: row.author?.name ?? '', author_user_id: row.author?.id ?? '' },
    ...comments(row.replies ?? []),
  ])
}

const states: Record<string, OrderState> = {
  pending: 'PLACED',
  confirmed: 'CONFIRMED',
  preparing: 'PREPARING',
  completed: 'COMPLETED',
  cancelled: 'CANCELLED',
}
type OrderResponse = Omit<CustomerOrder, 'state' | 'payment_method' | 'addresses'> & {
  state: string
  payment_method: string
  payment_provider: string | null
  addresses?: Array<
    Omit<CustomerOrder['addresses'][number], 'address_snapshot'> & {
      address_snapshot: { line: string; area: string }
    }
  >
}

function order(row: OrderResponse, branches: StorefrontBranch[]): CustomerOrder {
  return {
    ...row,
    state: states[row.state],
    branch_name: branches.find((b) => b.id === row.branch_id)?.name ?? row.branch_name,
    payment_method:
      row.payment_method === 'cod'
        ? 'COD'
        : row.payment_method === 'bank_transfer'
          ? 'BANK_QR'
          : row.payment_provider === 'local_simulator'
            ? 'LOCAL'
            : row.payment_provider === 'momo'
              ? 'MOMO'
              : row.payment_provider === 'bank_sandbox'
                ? 'BANK_SANDBOX'
                : row.payment_provider === 'card_sandbox'
                  ? 'CARD_SANDBOX'
                  : 'ZALOPAY',
    items: row.items.map((line) => ({ ...line, returned_qty: Number(line.returned_qty ?? 0) })),
    addresses: (row.addresses ?? []).map((a) => ({
      ...a,
      address_snapshot: [a.address_snapshot?.line, a.address_snapshot?.area]
        .filter(Boolean)
        .join(', '),
    })),
    timeline: (row.timeline ?? []).map((e) => ({ ...e, state: states[e.state] })),
    delivery: row.delivery ?? null,
  }
}

export function mapCart(cart: Cart | null, skus: StorefrontSku[], branchId: string): Cart {
  return {
    id: cart?.id ?? '',
    branch_id: branchId,
    status: 'open',
    subtotal_vnd: cart?.subtotal_vnd ?? 0,
    version: Number(cart?.version ?? 1),
    updated_at: cart?.updated_at ?? '',
    expires_at: cart?.expires_at ?? null,
    items: (cart?.items ?? []).map((item) => {
      const sku = skus.find((s) => s.id === item.sku_id)
      return {
        ...item,
        available_qty: Number(sku?.available_qty ?? 0),
        list_unit_vnd: sku?.default_price_vnd ?? item.unit_vnd,
        image_url: sku?.product.images[0]?.file_path ?? '',
      }
    }),
  }
}

export async function loadNews() {
  const [posts, postCategories] = await Promise.all([
    list<CmsPost>('posts'),
    list<CmsPostCategory>('post-categories'),
  ])
  return { posts: posts.map(normalizePost), postCategories, newsReady: true }
}
function normalizePost(p: CmsPost) {
  return {
    ...p,
    category: p.category ?? { id: '', name: '', slug: '' },
    author: p.author ?? { id: '', name: '' },
    allow_comments: true,
    comments: comments(p.comments ?? []),
  }
}

export function customerSection(path: string) {
  if (path.startsWith('/don-hang')) return 'orders'
  if (path === '/tai-khoan') return 'account'
  if (path === '/thanh-toan' || path === '/gio-hang') return 'checkout'
  return ''
}

export async function loadCustomerSection(
  section: string,
  branches: StorefrontBranch[],
  sessionId: string,
) {
  const [addresses, sessions, orders] = await Promise.all([
    section === 'account' || section === 'checkout' ? list<CustomerAddress>('me/addresses') : [],
    section === 'account' ? list<AuthSession & { device_name: string }>('auth/sessions') : [],
    section === 'orders' ? list<OrderResponse>('me/orders') : [],
  ])
  return {
    section,
    addresses,
    orders: orders.map((o) => order(o, branches)),
    sessions: sessions.map((s) => ({
      ...s,
      current: s.id === sessionId,
      device_label: s.device_name ?? s.client_type,
    })),
  }
}

export async function loadStore(branchId: string) {
  const admin = location.pathname.startsWith('/admin')
  const [branches, user] = await Promise.all([list<StorefrontBranch>('branches'), identity()])
  const branch = branches.find((b) => b.id === branchId) ?? branches[0]
  const selectedBranch: StorefrontBranch = {
    ...branch,
    id: branch?.id ?? '',
    name: branch?.name ?? 'Chưa có cửa hàng',
    online_enabled: branch?.online_enabled ?? false,
    fee_vnd: branch?.fee_vnd ?? 0,
    business_hours: branch?.business_hours ?? [],
    delivery_zones: [],
    date_overrides: [],
  }
  const customer = !admin && user
  const [products, notifications, home, cart, profile] = await Promise.all([
    !admin && branch ? list<StorefrontSku>('branches/' + branch.id + '/skus') : [],
    customer ? list<CustomerNotification>('me/notifications') : [],
    admin
      ? { categories: [], banners: [], latest_posts: [] }
      : request<HomeContent>('home?branch_id=' + selectedBranch.id),
    customer && branch
      ? request<Cart>('carts', { method: 'POST', body: { branch_id: branch.id } })
      : null,
    loadCustomerSection(
      customer ? customerSection(location.pathname) : '',
      branches,
      user?.session_id ?? '',
    ),
  ])
  const categories = home.categories
  const posts = home.latest_posts
  const postCategories: CmsPostCategory[] = []
  const skus = products.map((s) => ({
    ...s,
    allergens: s.specifications?.allergens?.split(',') ?? [],
    storage_note: s.specifications?.storage ?? '',
    is_active_at_branch: true,
    prep_minutes: null,
    promo_badge: null,
    category_id: s.category_ids[0] ?? '',
    product: {
      ...s.product,
      description: [
        s.product.description,
        s.specifications?.ingredients,
        s.specifications?.packaging,
      ]
        .filter(Boolean)
        .join(' · '),
    },
  }))
  const currentCart = mapCart(cart, skus, selectedBranch.id)

  return {
    newsReady: false,
    loadedAt: Date.now(),
    branches: branches.map((b) => ({
      ...b,
      business_hours: b.business_hours ?? [],
      delivery_zones: [],
      date_overrides: [],
    })),
    categories,
    banners: home.banners,
    postCategories,
    skus,
    selectedBranch,
    currentCart,
    user,
    posts: posts.map(normalizePost),
    notifications,
    ...profile,
  }
}
export type StoreData = Awaited<ReturnType<typeof loadStore>>
