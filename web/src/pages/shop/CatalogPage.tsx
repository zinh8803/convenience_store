import { Search } from 'lucide-react'
import { useDeferredValue, useMemo, useState } from 'react'
import { filterSkus } from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import { useRouterLocation } from '../../utils/router'
import { CategoryIcon, EmptyState } from '../../ui/atoms/Primitives'
import { ProductCard } from '../../ui/molecules/Controls'
import { ProductDetailModal } from '../../ui/organisms/ModalsAndDrawers'

export function CatalogPage() {
  const { db, branchSkus, selectedBranch, setIsBranchModalOpen } = useStore()
  const { location } = useRouterLocation()

  const initialCategory = location.params.get('category') ?? 'all'
  const initialQuery = location.params.get('q') ?? ''
  const initialPromo = location.params.get('promo') === '1'

  const [page, setPage] = useState(1)
  const [selectedCategory, setSelectedCategory] = useState(initialCategory)
  const [keyword, setKeyword] = useState(initialQuery)
  const [onlyPromo, setOnlyPromo] = useState(initialPromo)
  const [onlyInStock, setOnlyInStock] = useState(false)
  const [sortBy, setSortBy] = useState<'popular' | 'price_asc' | 'price_desc'>('popular')
  const linked = location.params.get('sku')
  const [detailId, setDetailId] = useState<string | null>(linked)
  const detailSku = branchSkus.find((item) => String(item.id) === detailId) ?? null

  const deferredKeyword = useDeferredValue(keyword)
  const filteredSkus = useMemo(() => {
    return filterSkus(db, {
      q: deferredKeyword,
      categoryId: selectedCategory,
      onlyPromo,
      onlyInStock,
      sortBy,
    })
  }, [db, deferredKeyword, onlyInStock, onlyPromo, selectedCategory, sortBy])

  const pages = Math.max(1, Math.ceil(filteredSkus.length / 16))
  const active = Math.min(page, pages)
  return (
    <div className="page-shell">
      {linked && !db.skus.some((s) => String(s.id) === linked) && (
        <p role="status">Sản phẩm được giới thiệu chưa bán ở chi nhánh này.</p>
      )}
      <div className="section-head">
        <div>
          <h1 className="section-title">Danh mục sản phẩm</h1>
          <p className="section-sub">
            Giá bán và tồn kho tại <strong>{selectedBranch.name}</strong> ·{' '}
            <button
              type="button"
              onClick={() => setIsBranchModalOpen(true)}
              style={{
                border: 'none',
                background: 'transparent',
                color: 'var(--brand)',
                fontWeight: 600,
                padding: 0,
                textDecoration: 'underline',
              }}
            >
              Đổi điểm bán
            </button>
          </p>
        </div>
        <span className="badge badge-slate tabular">{filteredSkus.length} mặt hàng</span>
      </div>

      <div className="card card-pad catalog-controls" style={{ marginBottom: 20 }}>
        <div
          style={{
            display: 'flex',
            flexWrap: 'wrap',
            gap: 8,
            marginBottom: 14,
          }}
        >
          <button
            type="button"
            className={`btn btn-sm ${selectedCategory === 'all' ? 'btn-primary' : 'btn-outline'}`}
            onClick={() => setSelectedCategory('all')}
          >
            Tất cả
          </button>
          {db.categories.map((cat) => (
            <button
              key={cat.id}
              type="button"
              className={`btn btn-sm ${selectedCategory === cat.id ? 'btn-primary' : 'btn-outline'}`}
              onClick={() => setSelectedCategory(cat.id)}
            >
              <CategoryIcon name={cat.icon} size={14} />
              <span>{cat.name}</span>
            </button>
          ))}
        </div>

        <div className="catalog-filter-row">
          <div style={{ position: 'relative' }}>
            <Search
              size={15}
              style={{
                position: 'absolute',
                left: 11,
                top: '50%',
                transform: 'translateY(-50%)',
                color: 'var(--ink-400)',
              }}
            />
            <input
              className="input"
              style={{ paddingLeft: 34 }}
              placeholder="Lọc theo tên món, thương hiệu, mã SKU hoặc mã vạch..."
              value={keyword}
              onChange={(e) => {
                setPage(1)
                setKeyword(e.target.value)
              }}
            />
          </div>

          <select
            className="select"
            value={sortBy}
            onChange={(e) => setSortBy(e.target.value as 'popular' | 'price_asc' | 'price_desc')}
          >
            <option value="popular">Sắp xếp: Phổ biến</option>
            <option value="price_asc">Giá: Thấp đến cao</option>
            <option value="price_desc">Giá: Cao đến thấp</option>
          </select>

          <div
            style={{
              display: 'flex',
              gap: 16,
              flexWrap: 'wrap',
              fontSize: '0.84rem',
              color: 'var(--ink-700)',
            }}
          >
            <label
              style={{ display: 'inline-flex', alignItems: 'center', gap: 6, cursor: 'pointer' }}
            >
              <input
                type="checkbox"
                checked={onlyPromo}
                onChange={(e) => setOnlyPromo(e.target.checked)}
              />
              <span>Đang giảm giá</span>
            </label>

            <label
              style={{ display: 'inline-flex', alignItems: 'center', gap: 6, cursor: 'pointer' }}
            >
              <input
                type="checkbox"
                checked={onlyInStock}
                onChange={(e) => setOnlyInStock(e.target.checked)}
              />
              <span>Còn hàng</span>
            </label>
          </div>
        </div>
      </div>

      {filteredSkus.length === 0 ? (
        <EmptyState
          title="Không tìm thấy mặt hàng phù hợp"
          description="Thử xóa điều kiện lọc hoặc tìm kiếm với từ khóa khác."
          action={
            <button
              type="button"
              className="btn btn-primary btn-sm"
              onClick={() => {
                setSelectedCategory('all')
                setKeyword('')
                setOnlyPromo(false)
                setOnlyInStock(false)
              }}
            >
              Đặt lại bộ lọc
            </button>
          }
        />
      ) : (
        <div className="grid-products">
          {filteredSkus.slice((active - 1) * 16, active * 16).map((sku) => (
            <ProductCard
              key={sku.id}
              sku={sku}
              onOpenDetail={(item) => setDetailId(String(item.id))}
            />
          ))}
        </div>
      )}

      {pages > 1 && (
        <div className="live-row">
          <button
            className="btn btn-outline"
            disabled={active === 1}
            onClick={() => setPage(active - 1)}
          >
            Trang trước
          </button>
          {active}/{pages}
          <button
            className="btn btn-outline"
            disabled={active === pages}
            onClick={() => setPage(active + 1)}
          >
            Trang sau
          </button>
        </div>
      )}
      <ProductDetailModal sku={detailSku} onClose={() => setDetailId(null)} />
    </div>
  )
}
