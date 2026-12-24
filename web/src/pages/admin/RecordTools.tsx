import { canAct, masterPaths, masterPermission } from './access'
import { useEffect, useState } from 'react'
import { list, message } from '../../data/storeData'
import { useStore } from '../../state/storeContext'
import { AppLink } from '../../ui/atoms/Primitives'

export interface RecordData {
  usage_limit?: number | null
  usage_limit_per_customer?: number | null
  discount_type?: string
  discount_value?: string
  can_deliver?: boolean
  collected?: number
  all_refunds?: number
  points_used?: number
  discounts?: number
  codes_used?: number
  has_proof?: boolean
  featured_variant_ids?: string[]
  id: string
  name?: string
  title?: string
  slug?: string
  status?: string
  category?: { id: string }
  categories?: { id: string }[]
  variants?: {
    default_price_vnd?: number
    id: string
    name: string
    sku: string
    barcodes?: { barcode: string }[]
  }[]
  images?: { id: string; file_path: string }[]
  file_path?: string
  comment_id?: string
  published_at?: string
  specifications?: Record<string, string>
  orders_count?: number
  outstanding?: number
  refunded_total?: number
  gross?: number
  expires_at?: string
  payment_id?: string
  user?: { name: string }
  roles?: { id: string; name: string }[]
  permissions?: { id: string; name: string; code: string }[]
  code?: string
  scope_type?: string
  user_id?: string
  employee_code?: string
  fulfillment_type?: string
  method?: string
  amount?: number
  provider?: string
  order_status?: string
  cod_expected_amount_vnd?: number
  refund_amount?: number
  payment_ref?: string
  refunded?: boolean | number
  processing?: number
  refund_due?: number
  stock_location?: { branch_id: string }
  branch_id?: string
}

const branchPermissions: Record<string, string> = {
  'orders.index': 'Xem đơn hàng',
  'orders.show': 'Xem chi tiết đơn',
  'orders.status': 'Đổi trạng thái đơn',
  'inventory.balances': 'Xem tồn kho',
  'inventory.alerts': 'Xem hạn dùng',
  'inventory.stock_counts.index': 'Xem kiểm kê',
  'inventory.stock_counts.store': 'Lập phiếu kiểm kê',
  'inventory.stock_counts.approve': 'Duyệt kiểm kê',
  'inventory.documents.index': 'Xem chứng từ kho',
  'inventory.documents.store': 'Lập chứng từ kho',
  'inventory.documents.post': 'Ghi sổ kho',
  'inventory.transfers.index': 'Xem điều chuyển',
  'inventory.transfers.store': 'Lập phiếu điều chuyển',
  'inventory.transfers.dispatch': 'Xuất điều chuyển',
  'inventory.transfers.receive': 'Nhận điều chuyển',
  'inventory.transfers.cancel': 'Hủy điều chuyển',
  'inventory.transfers.resolve': 'Xử lý thiếu hàng điều chuyển',
  'payments.index': 'Xem thanh toán',
  'payments.record': 'Ghi nhận thanh toán',
  'partners.reconcile': 'Đối soát lô',
  'payments.events': 'Xem sự kiện thanh toán',
  'refunds.store': 'Hoàn tiền',
  'sales.report': 'Xem doanh thu',
}

const fields: Record<string, string> = {
  usage_limit: 'Tổng lượt tối đa',
  usage_limit_per_customer: 'Số lượt tối đa mỗi khách',
  discount_value: 'Mức giảm',
  user_id: 'Nhân viên',
  role_ids: 'Vai trò',
  permission_ids: 'Quyền được cấp',
  scope_type: 'Phạm vi',
  email: 'Email',
  password: 'Mật khẩu',
  employee_code: 'Mã nhân viên',
  reference: 'Mã giao dịch',
  result: 'Kết quả',
  ingredients: 'Thành phần',
  allergens: 'Dị ứng',
  storage: 'Bảo quản',
  packaging: 'Quy cách',
  counted_qty: 'Thực đếm',
  safety_stock: 'Tồn an toàn',
  title: 'Tiêu đề',
  name: 'Tên',
  slug: 'Đường dẫn ngắn',
  excerpt: 'Tóm tắt',
  content: 'Nội dung',
  status: 'Trạng thái',
  seo_title: 'Tiêu đề SEO',
  seo_description: 'Mô tả SEO',
  post_category_id: 'Chuyên mục',
  resource_id: 'Ảnh',
  published_at: 'Thời gian đăng',
  starts_at: 'Bắt đầu',
  ends_at: 'Kết thúc',
  sort_order: 'Thứ tự',
  target_url: 'Liên kết nội bộ',
  placement: 'Vị trí',
  branch_id: 'Chi nhánh',
  parent_id: 'Nhóm cha',
  brand_id: 'Thương hiệu',
  category_ids: 'Danh mục',
  featured_variant_ids: 'Sản phẩm trong bài (tối đa 12)',
  banner_sku: 'Liên kết tới SKU (ưu tiên hơn URL)',
  description: 'Mô tả',
  sku: 'Mã SKU',
  unit_id: 'Đơn vị',
  default_price: 'Giá bán mặc định',
  barcode: 'Mã vạch',
  track_lot: 'Theo dõi lô',
  track_expiry: 'Theo dõi hạn sử dụng',
  code: 'Mã',
  allows_fraction: 'Cho phép số lượng lẻ',
  variant_id: 'SKU',
  alt_text: 'Mô tả ảnh',
  image: 'Tệp ảnh',
  rank: 'Thứ hạng',
  minimum_qualified_spend: 'Chi tiêu tối thiểu',
  type: 'Loại',
  is_sellable: 'Cho phép bán',
  quantity: 'Số lượng',
  unit_cost: 'Giá nhập',
  stock_location_id: 'ID vị trí kho',
  lot_id: 'ID lô',
  amount: 'Số tiền',
  reason: 'Lý do',
  payment_id: 'ID thanh toán',
  return_id: 'ID phiếu trả',
  role: 'Vai trò',
  proof: 'Bằng chứng giao hàng',
  note: 'Ghi chú',
  phone: 'Số điện thoại',
  latitude: 'Vĩ độ',
  longitude: 'Kinh độ',
  address: 'Địa chỉ',
}
const forms: Record<string, string> = {
  'admin/users': 'name email password',
  'admin/roles': 'name code scope_type',
  'admin/branch-users': 'branch_id user_id employee_code? role_ids',
  'cms/posts':
    'title slug post_category_id? excerpt? content resource_id? featured_variant_ids? seo_title? seo_description?',
  'cms/categories': 'name slug parent_id? status',
  'cms/banners':
    'title resource_id placement banner_sku? target_url? branch_id? sort_order? starts_at? ends_at? status',
  'cms/pages': 'title slug content status published_at?',
  'admin/categories': 'name slug parent_id? sort_order? status',
  'admin/brands': 'name slug status',
  'admin/units': 'code name allows_fraction',
  'admin/products':
    'name slug brand_id? category_ids? description? ingredients? allergens? storage? packaging? status',
  'admin/resources': 'image',
  'admin/membership-tiers': 'code name rank minimum_qualified_spend status',
}
const sources: Record<string, string> = {
  user_id: 'admin/users',
  role_ids: 'admin/roles?scope_type=branch',
  permission_ids: 'admin/permissions',
  post_category_id: 'cms/categories',
  brand_id: 'admin/brands',
  unit_id: 'admin/units',
  resource_id: 'admin/resources',
  category_ids: 'admin/categories',
  featured_variant_ids: 'admin/products',
  banner_sku: 'admin/products',
  branch_id: 'admin/branches',
}
const labels: Record<string, string> = {
  success: 'Thành công',
  failed: 'Thất bại',
  branch: 'Chi nhánh',
  global: 'Toàn chuỗi',
  draft: 'Nháp',
  active: 'Hoạt động',
  inactive: 'Tạm ngừng',
  published: 'Xuất bản',
  archived: 'Lưu trữ',
  hero: 'Trang chủ',
  promo_strip: 'Dải ưu đãi',
  sales: 'Bán hàng',
  quarantine: 'Cách ly',
  damaged: 'Hàng hỏng',
}
function Choice({
  path,
  name,
  value,
  required,
}: {
  path: string
  name: string
  value: string
  required: boolean
}) {
  const [rows, setRows] = useState<RecordData[]>()
  const [error, setError] = useState('')
  useEffect(() => {
    let active = true
    list<RecordData>(path)
      .then((r) => {
        if (active)
          setRows(
            ['featured_variant_ids', 'banner_sku'].includes(name)
              ? r.flatMap((product) =>
                  (product.variants ?? []).map((v) => ({
                    id: String(v.id),
                    name: v.sku + ' · ' + v.name,
                  })),
                )
              : r,
          )
      })
      .catch((e) => {
        if (active) setError(message(e))
      })
    return () => {
      active = false
    }
  }, [path, name])
  if (!rows)
    return (
      <select required className="input" aria-busy={!error} aria-invalid={!!error} defaultValue="">
        <option value="">{error || 'Đang tải lựa chọn…'}</option>
      </select>
    )
  const multi = ['featured_variant_ids', 'category_ids', 'role_ids', 'permission_ids'].includes(
    name,
  )
  return (
    <>
      {error}
      <select
        key={rows.length}
        className="input"
        name={name}
        required={required}
        multiple={multi}
        defaultValue={multi ? value.split(',') : value}
      >
        {!multi && <option value="">—</option>}
        {rows.map((r) => (
          <option value={r.id} key={r.id}>
            #{r.id} {r.name ?? r.file_path} {name === 'permission_ids' && r.code}
          </option>
        ))}
      </select>
    </>
  )
}

function localTime(value: string) {
  const d = new Date(value)
  return Number.isFinite(d.getTime())
    ? new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16)
    : ''
}

export type LotChoice = {
  lot_id: string | number
  on_hand_qty: string
  lot: { lot_code: string; expires_at?: string }
}
export function Editor({
  path,
  row,
  spec = forms[path],
  title,
  method,
  extra,
  lots,
}: {
  lots?: LotChoice[]
  path: string
  row?: RecordData
  spec?: string
  title?: string
  method?: 'POST' | 'PATCH' | 'PUT'
  extra?: Record<string, unknown>
}) {
  const { mutate, currentUser } = useStore()
  const [open, setOpen] = useState(false)
  if (!spec) return null
  const defaults: Record<string, unknown> = {
    status: path === 'cms/pages' ? 'draft' : 'active',
    ...row,
    ...row?.specifications,
    post_category_id: row?.category?.id,
    permission_ids: row?.permissions?.map((p) => p.id).join(','),
    role_ids: row?.roles?.map((role) => role.id).join(','),
    category_ids: row?.categories?.map((c) => c.id).join(','),
  }
  const options: Record<string, string[]> = {
    scope_type: ['branch', 'global'],
    result: ['success', 'failed'],
    placement: ['hero', 'promo_strip'],
    type: ['sales', 'quarantine', 'damaged'],
    status:
      path === 'cms/pages'
        ? ['draft', 'published', 'archived']
        : path === 'admin/products' || path === 'admin/promotions'
          ? ['active', 'draft', 'inactive']
          : ['active', 'inactive'],
  }
  const keys = spec.split(' ')
  return (
    <details className="card card-pad" onToggle={(e) => setOpen(e.currentTarget.open)}>
      <summary>{title ?? (row ? 'Chỉnh sửa' : 'Tạo mới')}</summary>
      {open && (
        <form
          className="live-form"
          onSubmit={async (e) => {
            e.preventDefault()
            const form = new FormData(e.currentTarget)
            const body: Record<string, unknown> = { ...extra }
            for (const token of keys) {
              const name = token.replace('?', '')
              const value = form.get(name)
              if (name === 'image' || name === 'proof') continue
              if (
                name === 'featured_variant_ids' ||
                name === 'category_ids' ||
                name === 'role_ids' ||
                name === 'permission_ids'
              )
                body[name] = form.getAll(name)
              else if (
                ['allows_fraction', 'track_lot', 'track_expiry', 'is_sellable'].includes(name)
              )
                body[name] = !!value
              else if (value && name.endsWith('_at'))
                body[name] = new Date(String(value)).toISOString()
              else if (value) body[name] = value
              else if (row && name !== 'sort_order') body[name] = null
            }
            if (path === 'cms/banners') {
              if (body.banner_sku) body.target_url = '/san-pham?sku=' + body.banner_sku
              delete body.banner_sku
            }
            if (path === 'admin/products') {
              const specifications: Record<string, unknown> = {}
              for (const k of ['ingredients', 'allergens', 'storage', 'packaging']) {
                specifications[k] = body[k]
                delete body[k]
              }
              body.specifications = specifications
            }
            if (path === 'admin/inventory/stock-counts') {
              const { stock_location_id, ...item } = body
              await mutate(
                path,
                { method: 'POST', body: { stock_location_id, items: [item] } },
                'Đã tạo kiểm kê',
              )
              return
            }
            if (path === 'cms/pages' && body.status === 'published' && !body.published_at)
              body.published_at = new Date().toISOString()
            if (path === 'cms/posts' && !row) body.status = 'draft'
            if (path === 'admin/inventory/documents') {
              const { branch_id, ...item } = body
              await mutate(
                path,
                {
                  method: 'POST',
                  body: { branch_id, items: [item], type: 'receipt', status: 'posted' },
                },
                'Đã nhập hàng',
              )
              return
            }
            if (spec.includes('proof'))
              for (const [key, v] of Object.entries(extra ?? {})) form.set(key, String(v))
            // Keep the request key across remounts if a committed refund loses its response.
            const slot = path === 'admin/refunds'
              ? ['refund', currentUser?.session_id, body.payment_id, body.return_id ?? 0, body.amount].join(':')
              : undefined
            const idempotencyKey = slot ? sessionStorage.getItem(slot) || crypto.randomUUID() : undefined
            if (slot && idempotencyKey) sessionStorage.setItem(slot, idempotencyKey)
            const saved = await mutate(
              row && !method ? path + '/' + row.id : path,
              {
                idempotencyKey,
                method: method ?? (row ? 'PATCH' : 'POST'),
                body: spec === 'image' || spec.includes('proof') ? form : body,
              },
              'Đã lưu',
            )
            if (saved && slot) sessionStorage.removeItem(slot)
          }}
        >
          {keys.map((token) => {
            const name = token.replace('?', '')
            const required = !token.endsWith('?')
            const value = String(defaults[name] ?? '')
            const source = name === 'parent_id' ? path : sources[name]
            const time = name.endsWith('_at')
            return (
              <label key={name}>
                {name === 'lot_id' && lots?.length
                  ? 'Lô tại vị trí kiểm kê'
                  : (fields[name] ?? name)}
                {required ? ' *' : ''}
                {name === 'lot_id' && lots?.length ? (
                  <select className="input" name="lot_id" required defaultValue="">
                    <option value="" disabled>
                      Chọn lô
                    </option>
                    {lots.map(({ lot_id, lot, on_hand_qty }) => (
                      <option key={lot_id} value={lot_id}>
                        {lot.lot_code} · Tồn {Number(on_hand_qty)}
                        {lot.expires_at ? ' · HSD ' + lot.expires_at.slice(0, 10) : ''}
                      </option>
                    ))}
                  </select>
                ) : path === 'admin/permissions' && name === 'code' ? (
                  <>
                    <input
                      className="input"
                      name="code"
                      list="branch-permissions"
                      required
                      placeholder="Chọn quyền hoặc nhập mã"
                    />
                    <datalist id="branch-permissions">
                      {Object.entries(branchPermissions).map(([code, label]) => (
                        <option key={code} value={'admin.' + code}>
                          {label}
                        </option>
                      ))}
                    </datalist>
                  </>
                ) : source ? (
                  <Choice path={source} name={name} value={value} required={required} />
                ) : options[name] ? (
                  <select name={name} className="input" defaultValue={value}>
                    {options[name].map((v) => (
                      <option key={v} value={v}>
                        {labels[v]}
                      </option>
                    ))}
                  </select>
                ) : ['allows_fraction', 'track_lot', 'track_expiry', 'is_sellable'].includes(
                    name,
                  ) ? (
                  <input name={name} type="checkbox" defaultChecked={value === 'true'} />
                ) : ['content', 'description', 'excerpt'].includes(name) ? (
                  <textarea
                    name={name}
                    rows={name === 'content' ? 8 : 3}
                    className="textarea"
                    required={required}
                    defaultValue={value}
                  />
                ) : name === 'image' || name === 'proof' ? (
                  <input
                    name={name}
                    type="file"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    required
                  />
                ) : (
                  <input
                    className="input"
                    name={name}
                    required={required}
                    type={
                      name === 'password'
                        ? 'password'
                        : time
                          ? 'datetime-local'
                          : /^(usage_limit|usage_limit_per_customer|rank|sort_order|amount|default_price|quantity|unit_cost|minimum_qualified_spend)$/.test(
                                name,
                              )
                            ? 'number'
                            : 'text'
                    }
                    defaultValue={time ? localTime(value) : value}
                  />
                )}
              </label>
            )
          })}
          <button className="btn btn-primary editor-save">Lưu</button>
        </form>
      )}
    </details>
  )
}

export function RecordTools({ path, row }: { path: string; row: RecordData }) {
  const { mutate, pushToast, db, currentUser } = useStore()
  const [history, setHistory] = useState<{ id: string; title: string; created_at: string }[]>()
  const url = path + '/' + row.id
  const branch = row.stock_location?.branch_id ?? row.branch_id
  const can = (code: string) => canAct(currentUser, code, branch)
  if (path === 'admin/coupons' || path === 'admin/promotions') {
    const coupon = path === 'admin/coupons'
    const permission = path.replace('/', '.')
    return (
      <>
        {coupon ? (
          <p>
            Tổng lượt {row.usage_limit ?? 'không giới hạn'} · Mỗi khách{' '}
            {row.usage_limit_per_customer ?? 'không giới hạn'}
          </p>
        ) : (
          <p>
            Mức giảm {Number(row.discount_value).toLocaleString('vi-VN')}
            {row.discount_type === 'percent' ? '%' : '₫'}
          </p>
        )}
        {can(permission + '.update') && (
          <Editor
            path={path}
            row={row}
            spec={
              coupon
                ? 'usage_limit? usage_limit_per_customer? status'
                : 'name discount_value status'
            }
          />
        )}
        {row.status !== 'active' && can(permission + '.destroy') && (
          <button
            className="btn btn-ghost"
            onClick={() => {
              if (confirm('Xóa mục chưa sử dụng này?'))
                void mutate(url, { method: 'DELETE' }, 'Đã xóa')
            }}
          >
            Xóa
          </button>
        )}
      </>
    )
  }
  if (masterPaths.includes(path))
    return (
      <>
        {can(masterPermission(path, 'update')) && <Editor path={path} row={row} />}
        {can(masterPermission(path, 'destroy')) && (
          <button
            className="btn btn-ghost"
            onClick={() => {
              if (confirm('Xóa “' + row.name + '”? Thao tác này không thể hoàn tác.'))
                void mutate(url, { method: 'DELETE' }, 'Đã xóa')
            }}
          >
            Xóa
          </button>
        )}
      </>
    )
  if (path === 'admin/sales-report')
    return (
      <p>
        {row.orders_count ?? 0} đơn hoàn tất · Tổng {Number(row.gross).toLocaleString('vi-VN')}₫ ·
        Đã hoàn {Number(row.refunded_total).toLocaleString('vi-VN')}₫ · Thuần{' '}
        {(Number(row.gross) - Number(row.refunded_total)).toLocaleString('vi-VN')}₫ · COD chưa nộp{' '}
        {Number(row.outstanding).toLocaleString('vi-VN')}₫
        <br />
        Đã thu {Number(row.collected).toLocaleString('vi-VN')}₫ · Hoàn mọi đơn{' '}
        {Number(row.all_refunds).toLocaleString('vi-VN')}₫ · Giảm giá{' '}
        {Number(row.discounts).toLocaleString('vi-VN')}₫ · {row.codes_used} lượt mã ·{' '}
        {row.points_used} điểm đã dùng
      </p>
    )
  if (path === 'admin/lot-alerts')
    return (
      <p>
        Lô {Reflect.get(row, 'code')} · Hạn dùng {row.expires_at}
      </p>
    )
  if (
    path === 'admin/inventory/stock-counts' &&
    row.status === 'counting' &&
    can('admin.inventory.stock_counts.approve')
  )
    return (
      <button
        className="btn btn-outline"
        onClick={() => mutate(url + '/approve', { method: 'POST' }, 'Đã duyệt kiểm kê')}
      >
        Duyệt kiểm kê
      </button>
    )
  if (path === 'admin/roles')
    return (
      <>
        <p>
          {row.scope_type === 'branch' ? 'Chi nhánh' : 'Toàn chuỗi'} ·{' '}
          {row.permissions?.map((p) => p.name).join(', ') || 'Chưa gán quyền riêng'}
        </p>
        {row.scope_type === 'branch' && (
          <small>
            Quyền chỉ áp dụng tại chi nhánh được phân công. Ghi sổ nhập hàng cần cả quyền tạo và ghi
            sổ chứng từ.
          </small>
        )}
        {row.code !== 'chain_admin' && (
          <Editor
            row={row}
            path={url + '/permissions'}
            method="PUT"
            spec="permission_ids?"
            title="Cập nhật quyền"
          />
        )}
      </>
    )
  if (path === 'admin/branch-users')
    return (
      <>
        <p>
          {row.user?.name} · {row.roles?.map((r) => r.name).join(', ')}
        </p>
        <Editor
          row={row}
          path={path}
          method="POST"
          spec="employee_code? role_ids? status"
          title="Cập nhật phân công"
          extra={{ branch_id: row.branch_id, user_id: row.user_id }}
        />
      </>
    )
  if (path === 'admin/payments')
    return (
      <>
        <strong>
          {row.method === 'gateway' ? 'Mô phỏng · ' + row.provider : row.method} ·{' '}
          {Number(row.amount).toLocaleString('vi-VN')}₫
        </strong>
        {can('admin.payments.record') &&
          (row.status === 'pending' || (row.status === 'expired' && row.method === 'gateway')) &&
          !(row.method === 'cod' && row.fulfillment_type === 'delivery') && (
            <Editor
              path={url + '/record'}
              title={
                row.method === 'gateway'
                  ? 'Giả lập sự kiện thanh toán'
                  : 'Ghi nhận giao dịch'
              }
              spec="amount reference result"
            />
          )}
        {row.order_status === 'cancelled' && row.status === 'succeeded' && (
          <p>
            Cần hoàn {Number(row.refund_due).toLocaleString('vi-VN')}₫ · Đang xử lý{' '}
            {Number(row.processing).toLocaleString('vi-VN')}₫ · Đã hoàn{' '}
            {Number(row.refunded).toLocaleString('vi-VN')}₫
          </p>
        )}
        {can('admin.refunds.store') && Number(row.refund_due) > 0 && (
            <Editor
              path="admin/refunds"
              title="Hoàn tiền đơn hủy"
              spec="amount reason"
              extra={{ payment_id: row.id }}
            />
          )}
      </>
    )
  if (path === 'admin/returns')
    return (
      <>
        <p>Giá trị trả {Number(row.refund_amount).toLocaleString('vi-VN')}₫</p>
        {row.has_proof && (
          <a
            className="btn btn-outline"
            target="_blank"
            rel="noreferrer"
            href={'/api/v1/' + url + '/proof'}
          >
            Xem ảnh bằng chứng
          </a>
        )}
        {row.status === 'requested' && (
          <Editor path={url + '/reject'} spec="reason" title="Từ chối phiếu" />
        )}
        {row.status === 'completed' && row.payment_ref && !row.refunded && (
          <Editor
            path="admin/refunds"
            spec="reason"
            title="Xác nhận hoàn tiền"
            extra={{ return_id: row.id, payment_id: row.payment_ref, amount: row.refund_amount }}
          />
        )}
        {row.refunded && <strong>Đã ghi nhận hoàn tiền</strong>}
      </>
    )
  if (path === 'admin/deliveries') {
    if (!row.can_deliver)
      return <p>COD cần thu {Number(row.cod_expected_amount_vnd).toLocaleString('vi-VN')}₫</p>
    const event = 'me/deliveries/' + row.id + '/event'
    return (
      <>
        <p>COD cần thu {Number(row.cod_expected_amount_vnd).toLocaleString('vi-VN')}₫</p>
        {['assigned', 'failed'].includes(row.status ?? '') && (
          <button
            className="btn btn-primary"
            onClick={() =>
              mutate(event, { method: 'POST', body: { event: 'picked_up' } }, 'Đã nhận hàng')
            }
          >
            Nhận đi giao
          </button>
        )}
        {row.status === 'failed' && (
          <Editor path={event} spec="note" title="Trả về cửa hàng" extra={{ event: 'returned' }} />
        )}
        {row.status === 'picked_up' && (
          <>
            <Editor
              path={event}
              spec="amount proof"
              title="Xác nhận giao hàng"
              extra={{ event: 'delivered' }}
            />
            <Editor
              path={event}
              spec="note"
              title="Giao không thành công"
              extra={{ event: 'failed' }}
            />
          </>
        )}
      </>
    )
  }
  if (path === 'admin/resources')
    return <img width="140" src={row.file_path} alt={'Ảnh ' + row.id} />
  if (path === 'cms/reports')
    return (
      <div className="live-row">
        Bình luận #{row.comment_id}
        <button
          className="btn btn-outline"
          onClick={() =>
            mutate(
              'cms/comments/' + row.comment_id + '/moderate',
              { method: 'PATCH', body: { status: 'hidden' } },
              'Đã ẩn',
            )
          }
        >
          Ẩn bình luận
        </button>
        <button
          className="btn btn-primary"
          onClick={() => mutate(url + '/resolve', { method: 'POST' }, 'Đã xử lý')}
        >
          Đóng báo cáo
        </button>
      </div>
    )
  return (
    <>
      {['cms/posts', 'cms/categories', 'cms/pages', 'cms/banners', 'admin/products'].includes(
        path,
      ) && <Editor path={path} row={row} />}
      {path === 'cms/pages' && row.slug && <AppLink to={'/trang/' + row.slug}>Xem trang</AppLink>}
      {['cms/categories', 'cms/banners'].includes(path) && (
        <button
          className="btn btn-ghost"
          onClick={() => {
            if (confirm('Xóa mục này?')) void mutate(url, { method: 'DELETE' }, 'Đã xóa')
          }}
        >
          Xóa
        </button>
      )}
      {path === 'cms/posts' && (
        <>
          {row.published_at && (
            <span>Thời gian đăng {new Date(row.published_at).toLocaleString('vi-VN')}</span>
          )}
          {row.status === 'draft' && (
            <button
              className="btn btn-outline"
              onClick={() =>
                mutate(url, { method: 'PATCH', body: { status: 'review' } }, 'Đã gửi duyệt')
              }
            >
              Gửi duyệt
            </button>
          )}
          {row.status === 'review' && (
            <button
              className="btn btn-outline"
              onClick={() =>
                mutate(url, { method: 'PATCH', body: { status: 'draft' } }, 'Đã trả về bản nháp')
              }
            >
              Trả về nháp
            </button>
          )}
          <Editor title="Hẹn giờ đăng" path={url + '/publish'} spec="published_at" />
          <button
            className="btn btn-outline"
            onClick={() =>
              list<NonNullable<typeof history>[number]>(url + '/revisions')
                .then(setHistory)
                .catch((e) => pushToast('error', message(e)))
            }
          >
            Lịch sử chỉnh sửa
          </button>
          {history?.length === 0 && <p>Chưa có phiên bản trước.</p>}
          {history?.map((h) => (
            <button
              className="btn btn-ghost"
              key={h.id}
              onClick={() => {
                if (confirm('Khôi phục thành bản nháp và ngừng hiển thị bài hiện tại?'))
                  void mutate(
                    url + '/revisions/' + h.id + '/restore',
                    { method: 'POST' },
                    'Đã khôi phục bản nháp',
                  )
              }}
            >
              Khôi phục {h.created_at} · {h.title}
            </button>
          ))}
        </>
      )}
      {path === 'admin/branches' && (
        <>
          <Editor path={path} row={row} spec="name address phone? latitude? longitude?" />
          <details className="card card-pad">
            <summary>Thay cấu hình nhận đơn và vùng giao</summary>
            <form
              className="live-form"
              onSubmit={(e) => {
                e.preventDefault()
                const f = new FormData(e.currentTarget)
                const areas = String(f.get('areas'))
                  .split(';')
                  .map((s) => s.trim())
                  .filter(Boolean)
                void mutate(
                  url + '/settings',
                  {
                    method: 'PUT',
                    body: {
                      key: 'checkout.policy',
                      value: {
                        areas,
                        paused: f.has('paused'),
                        radius_km: Number(f.get('radius')) || null,
                      },
                    },
                  },
                  'Đã cập nhật vùng giao',
                )
              }}
            >
              <label>
                <input type="checkbox" name="paused" /> Tạm ngừng nhận đơn
              </label>
              <label>
                Khu vực như trên địa chỉ khách, ngăn cách bằng dấu chấm phẩy
                <input className="input" name="areas" />
              </label>
              <label>
                Bán kính giao (km), cần tọa độ hai bên
                <input type="number" className="input" name="radius" step="any" min="0.001" />
              </label>
              <p>Bỏ trống cả hai để nhận mọi địa chỉ. Lưu sẽ thay thế cấu hình trước.</p>
              <button className="btn btn-primary">Lưu vùng giao</button>
            </form>
          </details>
          <details className="card card-pad">
            <summary>Ngày nghỉ và lịch nhận đơn</summary>
            <form
              className="live-form"
              onSubmit={(e) => {
                e.preventDefault()
                const f = new FormData(e.currentTarget)
                void mutate(
                  url + '/date-overrides',
                  { method: 'POST', body: { date: f.get('date'), is_closed: !f.has('open') } },
                  'Đã lưu lịch riêng',
                )
              }}
            >
              <input className="input" type="date" name="date" required />
              <label>
                <input type="checkbox" name="open" /> Mở cả ngày thay vì nghỉ
              </label>
              <button className="btn btn-primary">Lưu ngày riêng</button>
            </form>
            <form
              className="live-form"
              onSubmit={(e) => {
                e.preventDefault()
                const f = new FormData(e.currentTarget)
                const opens_at = f.get('start') + ':00',
                  closes_at = f.get('end') + ':00'
                const hours = f.getAll('day').map((day) => ({
                  weekday: Number(day),
                  opens_at,
                  closes_at,
                  closes_next_day: closes_at <= opens_at,
                }))
                if (!hours.length) return pushToast('error', 'Chọn ngày mở cửa')
                void mutate(
                  url + '/business-hours',
                  { method: 'PUT', body: { hours } },
                  'Đã thay lịch tuần',
                )
              }}
            >
              {['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'].map((day, i) => (
                <label key={day}>
                  <input name="day" type="checkbox" value={i + 1} />
                  {day}
                </label>
              ))}
              <label>
                Mở
                <input name="start" className="input" type="time" required />
              </label>
              <label>
                Đóng
                <input name="end" className="input" type="time" required />
              </label>
              <button className="btn btn-primary">Thay toàn bộ lịch tuần</button>
            </form>
          </details>
          <Editor
            path={url + '/stock-locations'}
            title="Tạo vị trí kho"
            spec="code name type is_sellable"
          />
        </>
      )}
      {path === 'admin/products' && (
        <>
          <div className="live-row">
            {row.images?.map((img) => (
              <button
                key={img.id}
                className="btn btn-ghost"
                onClick={() => {
                  if (confirm('Gỡ ảnh này?'))
                    void mutate(url + '/images/' + img.id, { method: 'DELETE' }, 'Đã gỡ ảnh')
                }}
              >
                <img width="50" src={img.file_path} alt="Ảnh sản phẩm" />
                Gỡ
              </button>
            ))}
          </div>
          <Editor
            path={url + '/images'}
            title="Gắn ảnh sản phẩm"
            spec="resource_id alt_text? sort_order?"
          />
          <Editor
            path={url + '/variants'}
            title="Thêm SKU"
            spec="name sku barcode? unit_id default_price track_lot track_expiry status"
          />
          {row.variants?.map((v) => (
            <details key={v.id}>
              <summary>
                #{v.id} · {v.name} · {v.sku} {v.barcodes?.map((b) => b.barcode).join(', ')}
              </summary>
              <Editor
                path={url + '/images'}
                title="Gắn ảnh SKU"
                spec="resource_id alt_text? sort_order?"
                extra={{ variant_id: v.id }}
              />
              <Editor
                path="admin/inventory/stock-counts"
                title="Kiểm kê SKU"
                spec="stock_location_id counted_qty lot_id?"
                extra={{ variant_id: v.id }}
              />
              <Editor
                path="admin/inventory/documents"
                title="Nhập vào kho"
                spec="branch_id stock_location_id quantity unit_cost lot_id?"
                extra={{ variant_id: v.id }}
              />
              {db.branches.map((b) => (
                <div key={b.id} className="live-row">
                  {b.name}
                  <Editor
                    path={'admin/branches/' + b.id + '/variants/' + v.id}
                    spec="safety_stock"
                    title="Mở bán với tồn an toàn"
                    method="PUT"
                    extra={{ is_active: true }}
                  />
                  {[true, false].map((active) => (
                    <button
                      key={String(active)}
                      className="btn btn-outline"
                      onClick={() =>
                        mutate(
                          'admin/branches/' + b.id + '/variants/' + v.id,
                          { method: 'PUT', body: { is_active: active } },
                          'Đã cập nhật trạng thái bán',
                        )
                      }
                    >
                      {active ? 'Mở bán' : 'Ngừng bán'}
                    </button>
                  ))}
                </div>
              ))}
            </details>
          ))}
        </>
      )}
    </>
  )
}
