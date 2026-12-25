import { exportSales } from './exportSales'
import { ShipperSelect, PriceHistory } from './Operations'
import Transfers from './Transfers'
import { canAct, masterPaths, masterPermission } from './access'
import './admin.css'
import {
  type LucideIcon,
  ArrowRightLeft,
  LayoutDashboard,
  ShoppingBag,
  Truck,
  Undo2,
  ChartColumn,
  Wallet,
  History,
  Package,
  Warehouse,
  AlarmClock,
  ClipboardCheck,
  Shapes,
  Tag,
  Ruler,
  Images,
  Users,
  Award,
  Percent,
  Ticket,
  Newspaper,
  Folders,
  FileText,
  PanelsTopLeft,
  MessageCircle,
  Flag,
  Store,
  Contact,
  UserRound,
  ShieldCheck,
  Clock,
  Settings,
  ScrollText,
  ArrowUpRight,
  ArrowLeft,
  Search,
  ChevronRight,
  Menu,
  X,
  RefreshCw,
} from 'lucide-react'
import { Editor, RecordTools, type RecordData, type LotChoice } from './RecordTools'
import { useDeferredValue, useEffect, useState } from 'react'
import { list, message } from '../../data/storeData'
import { useStore } from '../../state/storeContext'
import { AppLink } from '../../ui/atoms/Primitives'
import { ToastViewport } from '../../ui/molecules/Controls'
import { useRouterLocation } from '../../utils/router'
import { formatVnd } from '../../utils/format'

const pages = {
  dashboard: ['Tổng quan', 'admin/orders'],
  orders: ['Đơn hàng', 'admin/orders'],
  deliveries: ['Giao hàng và COD', 'admin/deliveries'],
  returns: ['Trả hàng', 'admin/returns'],
  branches: ['Chi nhánh', 'admin/branches'],
  transfers: ['Điều chuyển kho', 'admin/inventory/transfers'],
  catalog: ['Giá bán và tồn kho', 'admin/inventory/balances'],
  sales: ['Doanh thu', 'admin/sales-report'],
  alerts: ['Cảnh báo hạn dùng', 'admin/lot-alerts'],
  counts: ['Kiểm kê', 'admin/inventory/stock-counts'],
  payments: ['Thanh toán', 'admin/payments'],
  paymentEvents: ['Sự kiện thanh toán', 'admin/payment-events'],
  staff: ['Phân công', 'admin/branch-users'],
  roles: ['Vai trò', 'admin/roles'],
  products: ['Sản phẩm', 'admin/products'],
  groups: ['Ngành hàng', 'admin/categories'],
  brands: ['Thương hiệu', 'admin/brands'],
  units: ['Đơn vị', 'admin/units'],
  resources: ['Kho ảnh', 'admin/resources'],
  tiers: ['Hạng thành viên', 'admin/membership-tiers'],
  sections: ['Chuyên mục', 'cms/categories'],
  banners: ['Banner', 'cms/banners'],
  pages: ['Trang tĩnh', 'cms/pages'],
  reports: ['Báo cáo vi phạm', 'cms/reports'],
  cms: ['Bài viết', 'cms/posts'],
  comments: ['Bình luận', 'cms/comments'],
  promotions: ['Khuyến mãi', 'admin/promotions'],
  coupons: ['Mã giảm giá', 'admin/coupons'],
  customers: ['Khách hàng', 'admin/customers'],
  users: ['Nhân viên', 'admin/users'],
  shifts: ['Ca bán hàng', 'admin/pos/shifts'],
  system: ['Cấu hình', 'admin/settings'],
  logs: ['Nhật ký', 'admin/audit-logs'],
} as const
type Page = keyof typeof pages
type Row = RecordData & {
  id: string
  name?: string
  key?: string
  value_json?: unknown
  status?: string
  content?: string
  title?: string
  branch_id?: string
  order_number?: string
  return_number?: string
  code?: string
  full_name?: string
  email?: string
  action?: string
  reason?: string
  address?: string
  grand_total_vnd?: number
  branch?: { name: string }
  customer?: { full_name: string }
  variant?: { name: string; default_price_vnd: number; track_lot?: boolean; track_expiry?: boolean }
  lot_balances?: LotChoice[]
  stock_location?: { branch_id: string; name: string }
  stock_location_id?: string
  version?: number
  overdue?: boolean
  failure_reason?: string
  shipper_shift_id?: number
  order?: { branch_id: string; order_number: string; packed_at?: string }
  cod_collections?: Array<{
    id: string
    amount: number
    collector_branch_user_id: string
    settlement_item?: { allocated_received_amount: number }
    status: string
  }>
  variant_id?: string
  available_qty?: string
  items?: {
    name_snapshot: string
    quantity: string
    note?: string
    reservations?: { lot?: { lot_code: string; expires_at?: string }; quantity: string }[]
  }[]
  support_requests?: { id: string; message: string; reply?: string }[]
  packed_at?: string
  cancel_reason?: string
  channel?: string
  cashier_shift_id?: string
  discount_type?: string
  discount_value?: number
  placed_at?: string
  created_at?: string
  opened_at?: string
}
const transitions: Record<string, string[]> = {
  pending: ['confirmed', 'cancelled'],
  confirmed: ['preparing', 'completed', 'cancelled'],
  preparing: ['completed', 'cancelled'],
}
const states: Record<string, string> = {
  cancelled: 'Đã hủy',
  confirmed: 'Đã xác nhận',
  preparing: 'Đang chuẩn bị',
  succeeded: 'Thành công',
  rejected: 'Từ chối',
  assigned: 'Đã phân công',
  failed: 'Thất bại',
  expired: 'Hết hạn',
  delivered: 'Đã giao',
  offered: 'Chờ nhận',
  review: 'Chờ duyệt ảnh',
  returning: 'Đang trả về',
  picked_up: 'Đã lấy hàng',
  returned: 'Đã trả hàng',
  processed: 'Đã xử lý',
  refund_required: 'Chờ hoàn tiền',
  mismatch: 'Sai số tiền',
  counting: 'Đang đếm',
}
const labels: Record<string, string> = {
  confirmed: 'Xác nhận',
  preparing: 'Chuẩn bị',
  completed: 'Hoàn tất',
  cancelled: 'Hủy đơn',
  pending: 'Chờ xác nhận',
  requested: 'Chờ duyệt',
  active: 'Hoạt động',
  inactive: 'Tạm dừng',
  published: 'Đã đăng',
  review: 'Chờ duyệt',
  draft: 'Bản nháp',
  archived: 'Lưu trữ',
  approved: 'Đã duyệt',
  hidden: 'Đã ẩn',
}

function NewRecord({ page }: { page: Page }) {
  const { mutate } = useStore()
  const scopes = ['branch_ids', 'variant_ids', 'category_ids', 'membership_tier_ids']
  const optional = [
    ...scopes,
    'max_discount',
    'min_order_amount',
    'usage_limit',
    'usage_limit_per_customer',
  ]
  const forms: Partial<Record<Page, string[]>> = {
    branches: ['code', 'name', 'address'],

    promotions: [
      'name',
      'discount_type',
      'discount_value',
      'starts_at',
      'ends_at',
      'min_order_amount',
      'max_discount',
      ...scopes,
    ],
    coupons: ['promotion_id', 'code', 'usage_limit', 'usage_limit_per_customer'],
    system: ['key', 'value'],
  }
  const fields = forms[page]
  if (!fields) return null
  const names: Record<string, string> = {
    code: 'Mã',
    name: 'Tên',
    address: 'Địa chỉ',
    title: 'Tiêu đề',
    slug: 'Đường dẫn ngắn',
    content: 'Nội dung',
    discount_value: 'Mức giảm',
    max_discount: 'Giảm tối đa (₫)',
    min_order_amount: 'Đơn tối thiểu (₫)',
    usage_limit: 'Tổng số lượt',
    usage_limit_per_customer: 'Số lượt mỗi khách',
    branch_ids: 'ID chi nhánh',
    variant_ids: 'ID SKU',
    category_ids: 'ID danh mục',
    membership_tier_ids: 'ID hạng thành viên',
    starts_at: 'Bắt đầu',
    ends_at: 'Kết thúc',
    promotion_id: 'ID khuyến mãi',
    key: 'Khóa',
    value: 'Giá trị',
  }
  return (
    <details className="card card-pad">
      <summary>{page === 'system' ? 'Lưu cấu hình' : 'Tạo mới'}</summary>
      <form
        className="live-form"
        onSubmit={async (e) => {
          e.preventDefault()
          const form = e.currentTarget
          const body = Object.fromEntries(new FormData(form))
          for (const field of optional) {
            const value = String(body[field] ?? '').trim()
            if (!value) delete body[field]
            else if (scopes.includes(field))
              Object.assign(body, { [field]: value.split(/[,\s]+/).map(Number) })
          }
          if (page === 'promotions') {
            Object.assign(body, {
              status: 'active',
              is_stackable: !!body.is_stackable,
              starts_at: new Date(String(body.starts_at)).toISOString(),
              ends_at: new Date(String(body.ends_at)).toISOString(),
            })
            if (body.start && body.end) {
              const weekdays = body.day ? [Number(body.day)] : [1, 2, 3, 4, 5, 6, 7]
              Object.assign(body, {
                time_windows: weekdays.map((weekday) => ({
                  weekday,
                  starts_at_local: body.start + ':00',
                  ends_at_local: body.end + ':00',
                  ends_next_day: String(body.end) <= String(body.start),
                })),
              })
            }
            delete body.day
            delete body.start
            delete body.end
          }
          if (page === 'cms') body.status = 'draft'
          if (
            await mutate(
              pages[page][1],
              { method: page === 'system' ? 'PUT' : 'POST', body },
              'Đã lưu',
            )
          )
            form.reset()
        }}
      >
        {page === 'promotions' && (
          <>
            <label>
              Phạm vi giảm
              <select className="input" name="type">
                <option value="order_discount">Mã giảm đơn</option>
                <option value="item_discount">Tự động theo SKU</option>
                <option value="shipping_discount">Hỗ trợ phí giao</option>
              </select>
            </label>
            <label>
              <input type="checkbox" name="is_stackable" /> Cho phép cộng dồn với mã
            </label>
            <label>
              Ngày áp dụng
              <select name="day" className="input">
                <option value="">Hằng ngày</option>
                {['Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy', 'Chủ nhật'].map(
                  (day, i) => (
                    <option key={day} value={i + 1}>
                      {day}
                    </option>
                  ),
                )}
              </select>
            </label>
            <label>
              Từ giờ (Việt Nam)
              <input className="input" type="time" name="start" required />
            </label>
            <label>
              Đến giờ (trùng giờ bắt đầu là cả ngày)
              <input className="input" type="time" name="end" required />
            </label>
          </>
        )}
        {fields.map((f) =>
          f === 'discount_type' ? (
            <select key={f} className="input" name={f}>
              <option value="percent">Phần trăm</option>
              <option value="fixed">Số tiền</option>
            </select>
          ) : (
            <label key={f}>
              {names[f]}
              {f === 'content' ? (
                <textarea required className="input" name={f} />
              ) : (
                <input
                  className="input"
                  name={f}
                  required={!optional.includes(f)}
                  placeholder={
                    scopes.includes(f) ? 'Ví dụ 1,2 hoặc để trống cho tất cả' : undefined
                  }
                  type={f.endsWith('_at') ? 'datetime-local' : 'text'}
                />
              )}
            </label>
          ),
        )}
        <button className="btn btn-primary">Lưu</button>
      </form>
    </details>
  )
}

const groups: [string, Page[]][] = [
  [
    'Điều hành',
    ['dashboard', 'orders', 'deliveries', 'returns', 'sales', 'payments', 'paymentEvents'],
  ],
  [
    'Hàng hóa',
    [
      'products',
      'catalog',
      'transfers',
      'alerts',
      'counts',
      'groups',
      'brands',
      'units',
      'resources',
    ],
  ],
  ['Khách hàng', ['customers', 'tiers', 'promotions', 'coupons']],
  ['Nội dung', ['cms', 'sections', 'pages', 'banners', 'comments', 'reports']],
  ['Hệ thống', ['branches', 'staff', 'users', 'roles', 'shifts', 'system', 'logs']],
]
const icons: Record<Page, LucideIcon> = {
  dashboard: LayoutDashboard,
  orders: ShoppingBag,
  deliveries: Truck,
  returns: Undo2,
  sales: ChartColumn,
  payments: Wallet,
  paymentEvents: History,
  products: Package,
  catalog: Warehouse,
  transfers: ArrowRightLeft,
  alerts: AlarmClock,
  counts: ClipboardCheck,
  groups: Shapes,
  brands: Tag,
  units: Ruler,
  resources: Images,
  customers: Users,
  tiers: Award,
  promotions: Percent,
  coupons: Ticket,
  cms: Newspaper,
  sections: Folders,
  pages: FileText,
  banners: PanelsTopLeft,
  comments: MessageCircle,
  reports: Flag,
  branches: Store,
  staff: Contact,
  users: UserRound,
  roles: ShieldCheck,
  shifts: Clock,
  system: Settings,
  logs: ScrollText,
}
function DeliveryTotals({ rows }: { rows: Row[] }) {
  const collections = rows.flatMap((row) => row.cod_collections ?? [])
  if (!collections.length) return null
  const open = collections
    .filter((c) => c.status === 'collected')
    .reduce((total, c) => total + Number(c.amount), 0)
  const short = collections
    .filter((c) => c.status === 'short')
    .reduce(
      (total, c) =>
        total + Number(c.amount) - Number(c.settlement_item?.allocated_received_amount ?? 0),
      0,
    )
  return (
    <strong>
      COD theo bộ lọc · Chờ nộp {formatVnd(open)} · Thiếu chờ duyệt {formatVnd(short)}
    </strong>
  )
}

const statusColors: Record<string, string> = {
  pending: '#f2ab42',
  confirmed: '#5685e9',
  preparing: '#9474d9',
  completed: '#0c9777',
  cancelled: '#e27374',
}
function Dashboard({ rows }: { rows: Row[] }) {
  const [branch, setBranch] = useState('')
  const [period, setPeriod] = useState('all')
  const [today] = useState(() => new Date())
  const branches = [...new Set(rows.map((r) => r.branch?.name).filter(Boolean))]
  const orders = rows.filter(
    (r) =>
      (!branch || r.branch?.name === branch) &&
      (period === 'all' ||
        new Date(r.placed_at ?? r.created_at ?? 0).getTime() >=
          today.getTime() - Number(period) * 86400000),
  )
  const count = (status: string) => orders.filter((o) => o.status === status).length
  const sum = (list: Row[]) => list.reduce((t, o) => t + Number(o.grand_total_vnd ?? 0), 0)
  const revenue = sum(orders.filter((o) => o.status === 'completed'))
  const metrics: [string, string | number, LucideIcon, string][] = [
    ['Giá trị đơn hoàn tất', formatVnd(revenue), Wallet, 'green'],
    ['Tổng đơn hàng', orders.length, ShoppingBag, 'blue'],
    ['Chờ xác nhận', count('pending'), Clock, 'gold'],
    ['Đang xử lý', count('confirmed') + count('preparing'), Package, 'purple'],
  ]
  let progress = 0
  const pie = Object.entries(statusColors)
    .map(([key, color]) => {
      const start = progress
      progress += (100 * count(key)) / (orders.length || 1)
      return color + ' ' + start + '% ' + progress + '%'
    })
    .join(',')
  const amounts = branches
    .filter((b) => !branch || branch === b)
    .map((name) => ({
      name,
      total: sum(orders.filter((o) => o.branch?.name === name && o.status !== 'cancelled')),
    }))
    .sort((a, b) => b.total - a.total)
  return (
    <>
      <div className="ops-filters">
        <select aria-label="Chi nhánh" value={branch} onChange={(e) => setBranch(e.target.value)}>
          <option value="">Tất cả chi nhánh</option>
          {branches.map((b) => (
            <option key={b}>{b}</option>
          ))}
        </select>
        <select aria-label="Thời gian" value={period} onChange={(e) => setPeriod(e.target.value)}>
          <option value="all">Toàn bộ thời gian</option>
          <option value="7">7 ngày qua</option>
          <option value="30">30 ngày qua</option>
        </select>
      </div>
      <div className="ops-metrics">
        {metrics.map(([title, value, Icon, tone]) => (
          <div className="ops-panel" key={title}>
            <i className={tone}>
              <Icon size={21} />
            </i>
            <span>{title}</span>
            <strong>{value}</strong>
          </div>
        ))}
      </div>
      <div className="ops-plots">
        <section className="ops-panel">
          <h3>Giá trị đơn theo chi nhánh</h3>
          <small>Không bao gồm đơn đã hủy</small>
          <div className="ops-bars">
            {!amounts.length && 'Chưa có đơn hàng'}
            {amounts.map((b) => (
              <div key={b.name}>
                <div>
                  <span>{b.name}</span>
                  <b>{formatVnd(b.total)}</b>
                </div>
                <div className="ops-track">
                  <span style={{ width: (100 * b.total) / (amounts[0].total || 1) + '%' }} />
                </div>
              </div>
            ))}
          </div>
        </section>
        <section className="ops-panel">
          <h3>Trạng thái đơn hàng</h3>
          <div className="ops-split">
            <div
              className="ops-pie"
              style={{ background: orders.length ? 'conic-gradient(' + pie + ')' : '#edf1f4' }}
            >
              <div>
                <strong>{orders.length}</strong>đơn hàng
              </div>
            </div>
            <div>
              {Object.entries(statusColors).map(([key, color]) => (
                <div className="ops-key" key={key}>
                  <i style={{ background: color }} />
                  {states[key] ?? labels[key]}
                  <b>{count(key)}</b>
                </div>
              ))}
            </div>
          </div>
        </section>
      </div>
      <section className="ops-panel">
        <div className="ops-between">
          <h3>Đơn hàng gần đây</h3>
          <AppLink to="/admin/orders">
            Xem tất cả <ArrowUpRight size={16} />
          </AppLink>
        </div>
        {!orders.length ? (
          <p>Không có đơn trong khoảng đã chọn.</p>
        ) : (
          <div className="ops-table">
            <table>
              <thead>
                <tr>
                  {[
                    'Mã đơn',
                    'Khách hàng',
                    'Chi nhánh',
                    'Hình thức',
                    'Trạng thái',
                    'Tổng tiền',
                  ].map((k) => (
                    <th key={k}>{k}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {orders.slice(0, 8).map((r) => (
                  <tr key={r.id}>
                    <td>
                      <AppLink to={'/admin/orders?q=' + encodeURIComponent(r.order_number ?? '')}>
                        {r.order_number}
                      </AppLink>
                    </td>
                    <td>{r.customer?.full_name || 'Khách lẻ'}</td>
                    <td>{r.branch?.name}</td>
                    <td>{r.fulfillment_type === 'delivery' ? 'Giao hàng' : 'Tại quầy'}</td>
                    <td>
                      <span className="ops-status" data-state={r.status}>
                        {states[r.status ?? ''] ?? labels[r.status ?? ''] ?? r.status}
                      </span>
                    </td>
                    <td>{formatVnd(Number(r.grand_total_vnd))}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </>
  )
}

function Records({ page }: { page: Page }) {
  const { db, mutate, currentUser } = useStore()
  const canUpdateOrder = (r: Row) => canAct(currentUser, 'admin.orders.status', r.branch_id)
  const [search, setSearch] = useState(
    () => new URLSearchParams(window.location.search).get('q') ?? '',
  )
  const [filter, setFilter] = useState('')
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const [channel, setChannel] = useState('')
  const [shift, setShift] = useState('')
  const [refundFilter, setRefundFilter] = useState('')
  const [branchFilter, setBranchFilter] = useState('')
  const [limit, setLimit] = useState(15)
  const [data, setData] = useState<{ rows?: Row[]; error?: string; source?: string }>({})
  const term = useDeferredValue(search.trim().toLowerCase())
  const path = pages[page][1]
  const queryPath = page === 'sales' ? path + '?from=' + from + '&to=' + to : path
  useEffect(() => {
    let active = true
    const timer = setTimeout(() => {
      list<Row>(queryPath)
        .then((rows) => {
          if (active) setData({ rows, source: queryPath })
        })
        .catch((e) => {
          if (active) setData({ error: message(e) })
        })
    }, 0)
    return () => {
      clearTimeout(timer)
      active = false
    }
  }, [queryPath, db])
  if (data.error) return <p role="alert">{data.error}</p>
  if (!data.rows)
    return (
      <div className="ops-loading" role="status">
        Đang tải…
      </div>
    )
  if (page === 'dashboard') return <Dashboard rows={data.rows} />
  const statuses = [...new Set(data.rows.map((r) => r.status).filter(Boolean))]
  const scoped = [
    'deliveries',
    'orders',
    'catalog',
    'sales',
    'alerts',
    'counts',
    'payments',
    'paymentEvents',
  ].includes(page)
  const rowBranch = (r: Row) =>
    String(
      page === 'sales'
        ? r.id
        : (r.stock_location?.branch_id ?? r.branch_id ?? r.order?.branch_id ?? ''),
    )
  const branches = [...new Set(data.rows.map(rowBranch).filter(Boolean))]
  const localDay = (s: string) =>
    new Date(s).toLocaleDateString('sv-SE', { timeZone: 'Asia/Ho_Chi_Minh' })
  const visible = data.rows.filter(
    (r) =>
      (page !== 'payments' || !refundFilter ||
        (r.order_status === 'cancelled' && r.status === 'succeeded' &&
          ((refundFilter === 'due' && Number(r.refund_due) > 0) ||
           (refundFilter === 'processing' && Number(r.processing) > 0) ||
           (refundFilter === 'done' && Number(r.refunded) >= Number(r.amount))))) &&
      (page !== 'deliveries' || !shift || String(r.shipper_shift_id ?? 'web') === shift) &&
      (page !== 'orders' ||
        ((!channel || r.channel === channel) &&
          (!shift || String(r.cashier_shift_id ?? 'none') === shift) &&
          (!from || localDay(r.placed_at!) >= from) &&
          (!to || localDay(r.placed_at!) <= to))) &&
      (!scoped || !branches.includes(branchFilter) || rowBranch(r) === branchFilter) &&
      (!filter || filter === r.status) &&
      (!term || JSON.stringify(r).toLowerCase().includes(term)),
  )
  return (
    <>
      <div className="ops-tools">
        <label>
          <Search size={18} />
          <input
            type="search"
            aria-label="Tìm dữ liệu"
            placeholder="Tìm theo mã, tên, chi nhánh…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </label>
        {scoped && branches.length > 1 && (
          <select
            aria-label="Lọc chi nhánh"
            value={branchFilter}
            onChange={(e) => setBranchFilter(e.target.value)}
          >
            <option value="">Mọi chi nhánh được phép</option>
            {branches.map((id) => (
              <option key={id} value={id}>
                {db.branches.find((b) => String(b.id) === id)?.name ?? 'Chi nhánh #' + id}
              </option>
            ))}
          </select>
        )}
        {!!statuses.length && (
          <select
            aria-label="Trạng thái"
            value={filter}
            onChange={(e) => setFilter(e.target.value)}
          >
            <option value="">Mọi trạng thái</option>
            {statuses.map((s) => (
              <option key={s} value={s}>
                {states[s!] ?? labels[s!] ?? s}
              </option>
            ))}
          </select>
        )}
        {page === 'orders' && (
          <>
            <select
              aria-label="Kênh bán"
              value={channel}
              onChange={(e) => setChannel(e.target.value)}
            >
              <option value="">Mọi kênh</option>
              {[...new Set(data.rows.map((r) => r.channel))].map((c) => (
                <option key={c} value={c}>
                  {c}
                </option>
              ))}
            </select>
            <select aria-label="Ca bán" value={shift} onChange={(e) => setShift(e.target.value)}>
              <option value="">Mọi ca</option>
              {[...new Set(data.rows.map((r) => String(r.cashier_shift_id ?? 'none')))].map((c) => (
                <option key={c} value={c}>
                  {c === 'none' ? 'Không gắn ca' : 'Ca #' + c}
                </option>
              ))}
            </select>
          </>
        )}
        {page === 'deliveries' && (
          <select
            aria-label="Ca giao hàng"
            value={shift}
            onChange={(e) => setShift(e.target.value)}
          >
            <option value="">Mọi ca giao hàng</option>
            {[...new Set(data.rows.map((r) => String(r.shipper_shift_id ?? 'web')))].map((id) => (
              <option key={id} value={id}>
                {id === 'web' ? 'Chưa gắn ca' : 'Ca #' + id}
              </option>
            ))}
          </select>
        )}
        {page === 'payments' && (
          <select aria-label="Hoàn tiền đơn hủy" value={refundFilter} onChange={(e) => setRefundFilter(e.target.value)}>
            <option value="">Mọi giao dịch</option>
            <option value="due">Đơn hủy còn cần hoàn</option>
            <option value="processing">Đơn hủy đang hoàn</option>
            <option value="done">Đơn hủy đã hoàn đủ</option>
          </select>
        )}
        <span>{visible.length} kết quả</span>
        {page === 'deliveries' && <DeliveryTotals rows={visible} />}
      </div>
      {['orders', 'sales'].includes(page) && (
        <div className="ops-tools">
          <label>
            Đặt từ
            <input
              type="date"
              value={from}
              max={to || undefined}
              onChange={(e) => {
                setFrom(e.target.value)
                if (to && e.target.value > to) setTo('')
              }}
            />
          </label>
          <label>
            Đến
            <input
              type="date"
              min={from || undefined}
              value={to}
              onChange={(e) => {
                setTo(e.target.value)
                if (from && e.target.value && e.target.value < from) setFrom('')
              }}
            />
          </label>
          {page === 'sales' && (
            <button
              className="btn btn-outline"
              disabled={!visible.length || data.source !== queryPath}
              onClick={() => exportSales(visible, from, to)}
            >
              Xuất CSV
            </button>
          )}
        </div>
      )}
      <NewRecord page={page} />
      {page === 'roles' && currentUser?.is_chain_admin && (
        <Editor path="admin/permissions" spec="name code" title="Tạo mã quyền" />
      )}
      {(!masterPaths.includes(path) || canAct(currentUser, masterPermission(path, 'store'))) && (
        <Editor path={path} />
      )}
      {!visible.length && (
        <div className="ops-panel">
          {data.rows.length ? 'Không có kết quả phù hợp.' : 'Chưa có dữ liệu.'}
        </div>
      )}
      {visible.slice(0, limit).map((r, i) => {
        const status = r.status ?? ''
        const branch = r.stock_location?.branch_id ?? r.branch_id
        const can = (code: string) => canAct(currentUser, code, branch)
        const compact = ['products', 'catalog', 'branches', 'orders'].includes(page)
        const url = path + '/' + r.id
        return (
          <article
            key={page === 'alerts' ? rowBranch(r) + '-' + r.id : (r.id ?? r.key ?? i)}
            className={compact ? 'ops-record' : 'card card-pad live-form'}
          >
            <details
              open={!compact || (!!term && visible.length === 1)}
              className={compact ? 'ops-expand' : 'ops-static'}
            >
              <summary hidden={!compact}>
                {page === 'products' && r.images?.[0]?.file_path ? (
                  <img loading="lazy" src={r.images[0].file_path} width="52" height="46" alt="" />
                ) : (
                  <i>
                    {page === 'orders' ? (
                      <ShoppingBag size={19} />
                    ) : page === 'branches' ? (
                      <Store size={19} />
                    ) : (
                      <Package size={19} />
                    )}
                  </i>
                )}
                <div>
                  <strong>{r.name ?? r.order_number ?? r.variant?.name ?? r.code}</strong>
                  <small>
                    {page === 'products'
                      ? r.variants?.map((v) => v.sku).join(' · ')
                      : page === 'orders'
                        ? [r.customer?.full_name, r.branch?.name].filter(Boolean).join(' · ')
                        : (r.address ?? r.stock_location?.name)}
                  </small>
                </div>
                <b>
                  {page === 'orders'
                    ? formatVnd(Number(r.grand_total_vnd))
                    : page === 'products' && r.variants?.[0]?.default_price_vnd != null
                      ? (r.variants.length > 1 ? 'Từ ' : '') +
                        formatVnd(Math.min(...r.variants.map((v) => Number(v.default_price_vnd))))
                      : page === 'catalog'
                        ? 'Tồn ' + Number(r.available_qty)
                        : ''}
                </b>
                {status && (
                  <span className="ops-status" data-state={status}>
                    {states[status] ?? labels[status] ?? status}
                  </span>
                )}
                <ChevronRight size={18} />
              </summary>
              <div className="live-form">
                <div className="live-row">
                  <strong>
                    #{r.id}{' '}
                    {r.order_number ??
                      r.order?.order_number ??
                      r.return_number ??
                      r.title ??
                      r.name ??
                      r.full_name ??
                      r.variant?.name ??
                      r.code ??
                      r.action ??
                      r.key ??
                      r.opened_at}
                  </strong>
                  {status && (
                    <span className="ops-status" data-state={status}>
                      {states[status] ?? labels[status] ?? status}
                    </span>
                  )}
                </div>
                <div>
                  {[
                    r.branch?.name ??
                      (['payments', 'paymentEvents', 'alerts', 'counts', 'catalog'].includes(
                        page,
                      ) && branch
                        ? (db.branches.find((b) => String(b.id) === String(branch))?.name ??
                          'Chi nhánh #' + branch)
                        : undefined),
                    r.customer?.full_name,
                    r.placed_at && new Date(r.placed_at).toLocaleString('vi-VN'),
                    r.fulfillment_type &&
                      (r.fulfillment_type === 'delivery' ? 'Giao hàng' : 'Tại quầy'),
                  ]
                    .filter(Boolean)
                    .join(' · ')}{' '}
                  {r.reason} {r.address} {r.email} {r.stock_location?.name}
                  {r.available_qty && ' · Có thể bán ' + r.available_qty}
                  {r.variant && ' · Giá mặc định ' + formatVnd(r.variant.default_price_vnd)}
                  {r.discount_value != null &&
                    (r.discount_type === 'percent'
                      ? r.discount_value + '%'
                      : formatVnd(Number(r.discount_value)))}
                  {r.grand_total_vnd != null && formatVnd(r.grand_total_vnd)}
                  {r.value_json != null && JSON.stringify(r.value_json)}
                  {(page === 'comments' || page === 'reports') && r.content}
                </div>
                {page === 'orders' && (
                  <>
                    {r.cancel_reason && <p>Lý do hủy · {r.cancel_reason}</p>}
                    {r.packed_at ? (
                      <p>Đã đóng gói · {new Date(r.packed_at).toLocaleString('vi-VN')}</p>
                    ) : (
                      status === 'preparing' &&
                      canUpdateOrder(r) && (
                        <button
                          className="btn btn-outline"
                          onClick={() => mutate(url + '/pack', { method: 'POST' }, 'Đã đóng gói')}
                        >
                          Xác nhận đóng gói
                        </button>
                      )
                    )}
                    {r.support_requests?.map((q) => (
                      <section key={q.id}>
                        <strong>Khách cần hỗ trợ</strong>
                        <p>{q.message}</p>
                        {q.reply ? (
                          <p>Đã trả lời · {q.reply}</p>
                        ) : (
                          canUpdateOrder(r) && (
                            <form
                              className="live-row"
                              onSubmit={(e) => {
                                e.preventDefault()
                                void mutate(
                                  url + '/support',
                                  {
                                    method: 'POST',
                                    body: {
                                      request_id: q.id,
                                      reply: new FormData(e.currentTarget).get('reply'),
                                    },
                                  },
                                  'Đã trả lời khách',
                                )
                              }}
                            >
                              <input
                                className="input"
                                name="reply"
                                required
                                maxLength={500}
                                placeholder="Phản hồi khách hàng"
                              />
                              <button className="btn btn-primary">Trả lời</button>
                            </form>
                          )
                        )}
                      </section>
                    ))}
                  </>
                )}
                {page === 'orders' &&
                  r.items?.map((line, index) => (
                    <div key={index}>
                      {line.name_snapshot} × {Number(line.quantity)}{' '}
                      {line.note && ' · ' + line.note}
                      {line.reservations
                        ?.filter((x) => x.lot)
                        .map((x) => (
                          <small key={x.lot?.lot_code}>
                            {' '}
                            · Lô {x.lot?.lot_code} × {Number(x.quantity)} · HSD{' '}
                            {x.lot?.expires_at?.slice(0, 10)}
                          </small>
                        ))}
                    </div>
                  ))}
                <div className="live-row">
                  {page === 'deliveries' &&
                    r.order &&
                    canAct(currentUser, 'admin.deliveries.assign', r.order.branch_id) &&
                    !r.shipper_shift_id &&
                    ['pending', 'failed'].includes(status) && (
                      <form
                        className="live-row"
                        onSubmit={(e) => {
                          e.preventDefault()
                          void mutate(
                            url + '/assign',
                            {
                              method: 'POST',
                              body: Object.fromEntries(new FormData(e.currentTarget)),
                            },
                            'Đã phân công',
                          )
                        }}
                      >
                        <ShipperSelect branch={String(r.order.branch_id)} />
                        <button className="btn btn-outline">Giao cho nhân viên</button>
                      </form>
                    )}
                  {page === 'deliveries' &&
                    r.order &&
                    canAct(currentUser, 'admin.deliveries.assign', r.order.branch_id) && (
                      <>
                        <strong>
                          {r.order.order_number}{' '}
                          {r.shipper_shift_id && ' · Ca #' + r.shipper_shift_id}
                        </strong>
                        {r.overdue && (
                          <strong role="alert" style={{ color: '#ac4606' }}>
                            Quá hạn nhận · Cần điều phối
                          </strong>
                        )}
                        {r.failure_reason && <span>{r.failure_reason}</span>}
                        {status === 'review' && (
                          <a
                            className="btn btn-outline"
                            target="_blank"
                            rel="noreferrer"
                            href={'/api/v1/' + url + '/proof'}
                          >
                            Xem ảnh giao hàng
                          </a>
                        )}
                        {r.cod_collections
                          ?.filter((c) => c.status === 'short')
                          .map((c) => (
                            <span role="alert" key={c.id}>
                              Đã nhận {formatVnd(c.settlement_item?.allocated_received_amount ?? 0)}{' '}
                              / {formatVnd(c.amount)} · Chờ xử lý chênh lệch
                            </span>
                          ))}
                        {(r.cod_collections?.some((c) => c.status === 'short')
                          ? canAct(currentUser, 'admin.cod_settlements.store', r.order.branch_id)
                            ? ['resolve']
                            : []
                          : status === 'offered'
                            ? ['offer']
                            : status === 'assigned'
                              ? ['offer', ...(r.shipper_shift_id ? ['handover'] : [])]
                              : status === 'pending' && r.order.packed_at
                                ? ['offer']
                                : !r.shipper_shift_id
                                  ? []
                                  : status === 'review'
                                    ? ['approve', 'reject']
                                    : status === 'failed'
                                      ? ['retry', 'return']
                                      : status === 'picked_up'
                                        ? ['return']
                                        : status === 'returning'
                                          ? ['receive']
                                          : []
                        ).map((op) => (
                          <form
                            className="live-row"
                            key={op + r.id + r.version}
                            onSubmit={(e) => {
                              e.preventDefault()
                              const body = Object.fromEntries(new FormData(e.currentTarget))
                              if (body.scheduled_at)
                                body.scheduled_at = new Date(
                                  String(body.scheduled_at),
                                ).toISOString()
                              void mutate(
                                url + '/' + op,
                                {
                                  method: 'POST',
                                  body: { ...body, version: r.version, key: crypto.randomUUID() },
                                },
                                'Đã cập nhật chuyến',
                              )
                            }}
                          >
                            {op === 'handover' && (
                              <>
                                <input
                                  className="input"
                                  name="code"
                                  placeholder="Nhập mã trên túi"
                                  required
                                />
                                <input
                                  className="input"
                                  type="number"
                                  min={1}
                                  max={999}
                                  name="bags"
                                  required
                                  placeholder="Số túi"
                                />
                                <label>
                                  <input type="checkbox" name="sealed" required /> Niêm phong nguyên
                                  vẹn
                                </label>
                              </>
                            )}
                            {op === 'retry' && (
                              <label>
                                Hẹn lại{' '}
                                <input
                                  className="input"
                                  type="datetime-local"
                                  required
                                  name="scheduled_at"
                                />
                              </label>
                            )}
                            {op === 'receive' && (
                              <>
                                <label>
                                  <input type="checkbox" name="checked" required /> Đã kiểm đủ hàng
                                  trả
                                </label>
                                <select className="input" required defaultValue="" name="restock">
                                  <option value="">Xử lý hàng</option>
                                  <option value="1">Nhập lại đúng lô</option>
                                  <option value="0">Hỏng · Không nhập lại</option>
                                </select>
                              </>
                            )}
                            {!['handover', 'approve'].includes(op) && (
                              <input
                                className="input"
                                name={op === 'resolve' ? 'resolution' : 'note'}
                                required
                                maxLength={190}
                                placeholder={
                                  op === 'resolve' ? 'Cách xử lý tiền thiếu' : 'Lý do / biên bản'
                                }
                              />
                            )}
                            <button className="btn btn-outline">
                              {
                                (
                                  {
                                    offer: 'Mở lại cho app',
                                    handover: 'Bàn giao tại quầy',
                                    approve: 'Duyệt ảnh và xác nhận thu',
                                    reject: 'Từ chối ảnh',
                                    retry: 'Xác nhận lịch mới',
                                    return: 'Yêu cầu trả hàng',
                                    receive: 'Xác nhận nhận lại',
                                    resolve: 'Duyệt xử lý COD',
                                  } as Record<string, string>
                                )[op]
                              }
                            </button>
                          </form>
                        ))}
                      </>
                    )}
                  {r.cod_collections
                    ?.filter(
                      (c) =>
                        c.status === 'collected' &&
                        canAct(currentUser, 'admin.cod_settlements.store', r.order?.branch_id),
                    )
                    .map((c) => (
                      <form
                        key={c.id}
                        className="live-row"
                        onSubmit={(e) => {
                          e.preventDefault()
                          void mutate(
                            'admin/cod-settlements',
                            {
                              method: 'POST',
                              body: {
                                branch_id: r.order?.branch_id,
                                shipper_branch_user_id: c.collector_branch_user_id,
                                received_amount: new FormData(e.currentTarget).get('amount'),
                                cod_collection_ids: [c.id],
                              },
                            },
                            'Đã ghi nhận tiền thực nộp',
                          )
                        }}
                      >
                        <span>Đã thu {formatVnd(c.amount)}</span>
                        <input
                          className="input"
                          name="amount"
                          type="number"
                          required
                          min="0"
                          placeholder="Thực nhận"
                        />
                        <button className="btn btn-outline">Đối soát COD</button>
                      </form>
                    ))}
                  {page === 'orders' &&
                    canUpdateOrder(r) &&
                    transitions[status]
                      ?.filter(
                        (next) => !(r.fulfillment_type === 'delivery' && next === 'completed'),
                      )
                      .map((next) => (
                        <button
                          className={next === 'cancelled' ? 'btn btn-outline' : 'btn btn-primary'}
                          key={next}
                          onClick={() => {
                            const reason =
                              next === 'cancelled'
                                ? window.prompt('Lý do hủy đơn ' + r.order_number)?.trim()
                                : undefined
                            if (next === 'cancelled' && !reason) return
                            void mutate(
                              url + '/status',
                              { method: 'POST', body: { status: next, reason } },
                              'Đã cập nhật đơn',
                            )
                          }}
                        >
                          {labels[next]}
                        </button>
                      ))}
                  {page === 'returns' && status === 'requested' && (
                    <button
                      className="btn btn-primary"
                      onClick={() => mutate(url + '/approve', { method: 'POST' }, 'Đã duyệt')}
                    >
                      Duyệt trả hàng
                    </button>
                  )}
                  {page === 'branches' && (
                    <button
                      className="btn btn-outline"
                      onClick={() =>
                        mutate(
                          url,
                          {
                            method: 'PATCH',
                            body: { status: status === 'active' ? 'inactive' : 'active' },
                          },
                          'Đã cập nhật chi nhánh',
                        )
                      }
                    >
                      {status === 'active' ? 'Tạm dừng' : 'Kích hoạt'}
                    </button>
                  )}
                  {page === 'cms' && (
                    <button
                      className="btn btn-outline"
                      onClick={() =>
                        mutate(
                          url + (status === 'published' ? '/archive' : '/publish'),
                          { method: 'POST' },
                          'Đã cập nhật bài viết',
                        )
                      }
                    >
                      {status === 'published'
                        ? 'Lưu trữ'
                        : status === 'review'
                          ? 'Duyệt và đăng'
                          : 'Đăng bài'}
                    </button>
                  )}
                  {page === 'comments' &&
                    ['approved', 'hidden'].map((next) => (
                      <button
                        className="btn btn-outline"
                        key={next}
                        onClick={() =>
                          mutate(
                            url + '/moderate',
                            { method: 'PATCH', body: { status: next } },
                            'Đã kiểm duyệt',
                          )
                        }
                      >
                        {next === 'approved' ? 'Duyệt' : 'Ẩn'}
                      </button>
                    ))}
                  {page === 'customers' && (
                    <form
                      className="live-row"
                      onSubmit={(e) => {
                        e.preventDefault()
                        void mutate(
                          url + '/loyalty/adjust',
                          {
                            method: 'POST',
                            body: Object.fromEntries(new FormData(e.currentTarget)),
                          },
                          'Đã cập nhật điểm',
                        )
                      }}
                    >
                      <input
                        className="input"
                        required
                        type="number"
                        name="points_delta"
                        placeholder="Số điểm tăng hoặc giảm"
                      />
                      <button className="btn btn-outline">Điều chỉnh điểm</button>
                    </form>
                  )}
                  {page === 'catalog' &&
                    r.stock_location &&
                    can('admin.inventory.stock_counts.store') && (
                      <Editor
                        path="admin/inventory/stock-counts"
                        title="Kiểm kê SKU"
                        spec={
                          r.variant?.track_lot || r.variant?.track_expiry
                            ? 'counted_qty lot_id'
                            : 'counted_qty'
                        }
                        lots={r.lot_balances}
                        extra={{ stock_location_id: r.stock_location_id, variant_id: r.variant_id }}
                      />
                    )}
                  {page === 'catalog' &&
                    r.stock_location &&
                    can('admin.inventory.documents.store') &&
                    can('admin.inventory.documents.post') && (
                      <details>
                        <summary>Nhập hàng</summary>
                        <form
                          className="live-form"
                          onSubmit={async (e) => {
                            e.preventDefault()
                            const form = e.currentTarget
                            const fields = new FormData(form)
                            const item = {
                              stock_location_id: r.stock_location_id,
                              variant_id: r.variant_id,
                              quantity: fields.get('quantity'),
                              unit_cost: fields.get('unit_cost'),
                              lot_id: fields.get('lot_id') || null,
                            }
                            if (
                              await mutate(
                                'admin/inventory/documents',
                                {
                                  method: 'POST',
                                  body: {
                                    branch_id: r.stock_location?.branch_id,
                                    type: 'receipt',
                                    status: 'posted',
                                    items: [item],
                                  },
                                },
                                'Đã ghi sổ nhập hàng',
                              )
                            )
                              form.reset()
                          }}
                        >
                          <input
                            className="input"
                            name="quantity"
                            required
                            type="number"
                            min="1"
                            placeholder="Số lượng"
                          />
                          <input
                            className="input"
                            name="unit_cost"
                            required
                            type="number"
                            min="0"
                            placeholder="Đơn giá nhập"
                          />
                          {(r.variant?.track_lot || r.variant?.track_expiry) && (
                            <label>
                              Lô nhập *
                              <input
                                className="input"
                                name="lot_id"
                                type="number"
                                min="1"
                                required
                                list={'receipt-lots-' + r.id}
                                placeholder="Chọn hoặc nhập ID lô mới"
                              />
                              <datalist id={'receipt-lots-' + r.id}>
                                {r.lot_balances?.map(({ lot_id, lot }) => (
                                  <option key={lot_id} value={lot_id}>
                                    {lot.lot_code}
                                  </option>
                                ))}
                              </datalist>
                            </label>
                          )}
                          <button className="btn btn-outline">Ghi sổ nhập hàng</button>
                        </form>
                        {can('admin.inventory.lots.store') && (
                          <form
                            className="live-form"
                            onSubmit={(e) => {
                              e.preventDefault()
                              void mutate(
                                'admin/inventory/lots',
                                {
                                  method: 'POST',
                                  body: {
                                    variant_id: r.variant_id,
                                    ...Object.fromEntries(new FormData(e.currentTarget)),
                                  },
                                },
                                'Đã lưu lô hàng',
                                (id) => window.alert('ID lô hàng ' + id),
                              )
                            }}
                          >
                            <input className="input" name="lot_code" required placeholder="Mã lô" />
                            <label>
                              Hạn dùng
                              <input className="input" name="expires_at" type="date" />
                            </label>
                            <button className="btn btn-outline">Lưu lô hàng</button>
                          </form>
                        )}
                      </details>
                    )}
                  {page === 'catalog' &&
                    r.stock_location &&
                    can('admin.branches.variants.prices') && (
                      <form
                        className="live-row"
                        onSubmit={(e) => {
                          e.preventDefault()
                          const data = new FormData(e.currentTarget)
                          const price = data.get('price')
                          void mutate(
                            'admin/branches/' +
                              r.stock_location?.branch_id +
                              '/variants/' +
                              r.variant_id +
                              '/prices',
                            {
                              method: 'POST',
                              body: {
                                price,
                                replace_current: true,
                                starts_at: data.get('starts_at')
                                  ? new Date(String(data.get('starts_at'))).toISOString()
                                  : new Date().toISOString(),
                                ends_at: data.get('ends_at')
                                  ? new Date(String(data.get('ends_at'))).toISOString()
                                  : null,
                              },
                            },
                            'Đã cập nhật giá',
                          )
                        }}
                      >
                        <input
                          required
                          className="input"
                          type="number"
                          min="0"
                          name="price"
                          placeholder="Giá bán mới"
                        />
                        <label>
                          Bắt đầu (mặc định ngay bây giờ)
                          <input name="starts_at" type="datetime-local" className="input" />
                        </label>
                        <label>
                          Hết hiệu lực (tùy chọn)
                          <input type="datetime-local" name="ends_at" className="input" />
                        </label>
                        <button className="btn btn-outline">Lưu giá</button>
                      </form>
                    )}
                </div>
                {page === 'catalog' &&
                  r.stock_location &&
                  can('admin.branches.variants.prices') && (
                    <PriceHistory
                      path={'admin/branches/' + branch + '/variants/' + r.variant_id + '/prices'}
                    />
                  )}
                <RecordTools path={path} row={r} />
              </div>
            </details>
          </article>
        )
      })}
      {limit < visible.length && (
        <button className="btn btn-outline" onClick={() => setLimit(limit + 15)}>
          Xem thêm
        </button>
      )}
    </>
  )
}

export function AdminPortal() {
  const { currentUser, db: store } = useStore()
  const { location } = useRouterLocation()
  const slug = location.pathname.split('/')[2]
  const canView = (key: Page) => {
    if (currentUser?.is_chain_admin) return true
    const special: Partial<Record<Page, string>> = {
      catalog: 'admin.inventory.balances',
      sales: 'admin.sales.report',
      alerts: 'admin.inventory.alerts',
      counts: 'admin.inventory.stock_counts.index',
      paymentEvents: 'admin.payments.events',
      shifts: 'admin.pos.shifts.index',
    }
    const code = special[key] ?? pages[key][1].replaceAll('-', '_').replaceAll('/', '.') + '.index'
    return (
      currentUser?.permissions.includes(code) ||
      currentUser?.branch_grants.some((grant) => grant.permissions.includes(code))
    )
  }
  const allowed = groups.flatMap(([, keys]) => keys).filter(canView)
  const page = Object.hasOwn(pages, slug) ? (slug as Page) : (allowed[0] ?? 'dashboard')
  const [open, setOpen] = useState(false)
  const [query, setQuery] = useState('')
  const [refresh, setRefresh] = useState(0)
  const isStaff = currentUser?.audience === 'ADMIN_WEB'
  if (!isStaff)
    return (
      <main className="ops-gate">
        <ShieldCheck size={40} />
        <h2>Cần tài khoản nhân viên</h2>
        <AppLink className="btn btn-primary" to="/tai-khoan">
          Tài khoản
        </AppLink>
        <AppLink to="/">Về cửa hàng</AppLink>
        <ToastViewport />
      </main>
    )
  return (
    <div
      className={'ops ' + (open ? 'ops-open' : '')}
      onKeyDown={(e) => {
        if (e.key === 'Escape') setOpen(false)
      }}
    >
      {open && (
        <button
          className="ops-shade"
          aria-label="Đóng bảng điều hướng"
          onClick={() => setOpen(false)}
        />
      )}
      <aside>
        <div className="ops-logo">
          <span>
            <Store size={21} />
          </span>
          FreshMart <small>ADMIN</small>
          <button onClick={() => setOpen(false)} aria-label="Đóng menu">
            <X />
          </button>
        </div>
        <label className="ops-find">
          <Search size={17} />
          <input
            type="search"
            aria-label="Tìm chức năng"
            placeholder="Tìm chức năng"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
        </label>
        <nav
          aria-label="Quản trị"
          onClick={(e) => {
            if ((e.target as Element).closest('a')) {
              setOpen(false)
              setQuery('')
            }
          }}
        >
          {!allowed.some((key) =>
            pages[key][0].toLowerCase().includes(query.trim().toLowerCase()),
          ) && <p>Không có chức năng phù hợp.</p>}
          {groups.map(([group, keys]) => {
            const matched = keys.filter(
              (k) => canView(k) && pages[k][0].toLowerCase().includes(query.trim().toLowerCase()),
            )
            return (
              matched.length > 0 && (
                <section key={group}>
                  <h4>{group}</h4>
                  {matched.map((key) => {
                    const Icon = icons[key]
                    return (
                      <AppLink
                        key={key}
                        to={'/admin/' + key}
                        aria-current={page === key ? 'page' : undefined}
                      >
                        <Icon size={17} />
                        {pages[key][0]}
                      </AppLink>
                    )
                  })}
                </section>
              )
            )
          })}
        </nav>
        <AppLink className="ops-exit" to="/">
          <ArrowLeft size={17} /> Về cửa hàng
        </AppLink>
      </aside>
      <main>
        <header>
          <button aria-label="Mở menu" onClick={() => setOpen(true)}>
            <Menu />
          </button>
          <span>Quản trị cửa hàng</span>
          <ChevronRight size={15} />
          <b>{pages[page][0]}</b>
          {(currentUser.is_chain_admin || currentUser.branch_grants.some(g=>g.permissions.some(p=>['admin.inventory.documents.post','admin.inventory.transfers.dispatch','admin.deliveries.assign','admin.partners.reconcile','admin.cod_settlements.store','admin.payments.record','admin.refunds.store'].includes(p)))) && <a href="/admin/extensions">Vận hành cửa hàng</a>}
          {(currentUser.is_chain_admin || currentUser.branch_grants.some(g=>g.permissions.includes('admin.payments.events'))) && <a href="/admin/partners">Đối soát & vận hành</a>}
          {(currentUser.is_chain_admin || currentUser.branch_grants.some(g=>g.permissions.includes('admin.payments.record'))) && <a href="/pos">Mở POS</a>}
          <AppLink to="/tai-khoan" className="ops-user">
            <i>{currentUser.display_name?.slice(0, 1) || 'A'}</i>
            <span>
              {currentUser.display_name}
              <small>{currentUser.is_chain_admin ? 'Quản trị toàn chuỗi' : 'Nhân viên'}</small>
            </span>
          </AppLink>
        </header>
        <div className="ops-body">
          <div className="ops-heading">
            <h1>{pages[page][0]}</h1>
            <button
              className="ops-refresh"
              aria-label="Làm mới dữ liệu"
              onClick={() => setRefresh((n) => n + 1)}
            >
              <RefreshCw size={16} />
            </button>
          </div>
          {canView(page) ? (
            page === 'transfers' ? (
              <Transfers key={store.loadedAt + ':' + refresh} />
            ) : (
              <Records key={page + store.loadedAt + ':' + refresh + location.search} page={page} />
            )
          ) : (
            <section className="ops-panel" role="alert">
              Bạn chưa được cấp quyền xem mục này.
            </section>
          )}
        </div>
      </main>
      <ToastViewport />
    </div>
  )
}
