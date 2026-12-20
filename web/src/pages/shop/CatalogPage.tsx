import { useMemo, useState } from 'react'
import { resolveBranchSkusFromMock } from '../../services/storeGateway'
import { useStore } from '../../state/storeContext'
import type { StorefrontSku } from '../../types/domain'
import { useRouterLocation } from '../../utils/router'
import { EmptyState } from '../../ui/atoms/Primitives'
import { ProductCard } from '../../ui/molecules/Controls'
import { ProductDetailModal } from '../../ui/organisms/ModalsAndDrawers'

export function CatalogPage() {
  const { db, selectedBranch, setIsBranchModalOpen } = useStore()
  const { location } = useRouterLocation()

  const initialCategory = location.params.get('category') ?? 'all'
  const initialQuery = location.params.get('q') ?? ''
  const initialPromo = location.params.get('promo') === '1'

  const [selectedCategory, setSelectedCategory] = useState(initialCategory)
  const [keyword, setKeyword] = useState(initialQuery)
  const [onlyPromo, setOnlyPromo] = useState(initialPromo)
  const [onlyInStock, setOnlyInStock] = useState(false)
  const [sortBy, setSortBy] = useState<'popular' | 'price_asc' | 'price_desc'>('popular')
  const [detailSku, setDetailSku] = useState<StorefrontSku | null>(null)

  const filteredSkus = useMemo(() => {
    return resolveBranchSkusFromMock(db, selectedBranch.id, {
      q: keyword,
      categoryId: selectedCategory,
      onlyPromo,
      onlyInStock,
      sortBy,
    })
  }, [db, keyword, onlyInStock, onlyPromo, selectedBranch.id, selectedCategory, sortBy])

  return (
    <div className="container">
      <section className="section-block">
        <div className="section-head">
          <div>
            <h1 className="section-title">Thực đơn & Hàng hóa tiện lợi</h1>
            <p className="section-sub">
              Đang xem giá & tồn kho bán được tại <strong>{selectedBranch.name}</strong> •{' '}
              <button
                type="button"
                onClick={() => setIsBranchModalOpen(true)}
                style={{
                  border: 'none',
                  background: 'transparent',
                  color: 'var(--emerald-700)',
                  fontWeight: 700,
                  padding: 0,
                  textDecoration: 'underline',
                }}
              >
                Đổi cửa hàng
              </button>
            </p>
          </div>
          <span className="badge badge-emerald">
            Tìm thấy {filteredSkus.length} sản phẩm
          </span>
        </div>

        {/* Bộ lọc danh mục & điều kiện */}
        <div className="card card-pad" style={{ marginBottom: 18 }}>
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
              Tất cả ngành hàng
            </button>
            {db.categories.map((cat) => (
              <button
                key={cat.id}
                type="button"
                className={`btn btn-sm ${selectedCategory === cat.id ? 'btn-primary' : 'btn-outline'}`}
                onClick={() => setSelectedCategory(cat.id)}
              >
                {cat.icon} {cat.name}
              </button>
            ))}
          </div>

          <div
            style={{
              display: 'grid',
              gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))',
              gap: 12,
              alignItems: 'center',
            }}
          >
            <input
              className="input"
              placeholder="Lọc theo tên món, thương hiệu, SKU, mã vạch..."
              value={keyword}
              onChange={(e) => setKeyword(e.target.value)}
            />

            <select
              className="select"
              value={sortBy}
              onChange={(e) =>
                setSortBy(e.target.value as 'popular' | 'price_asc' | 'price_desc')
              }
            >
              <option value="popular">Sắp xếp: Đề xuất phổ biến</option>
              <option value="price_asc">Giá: Thấp đến cao</option>
              <option value="price_desc">Giá: Cao đến thấp</option>
            </select>

            <div style={{ display: 'flex', gap: 14, flexWrap: 'wrap', fontSize: '0.86rem' }}>
              <label style={{ display: 'inline-flex', alignItems: 'center', gap: 6, cursor: 'pointer' }}>
                <input
                  type="checkbox"
                  checked={onlyPromo}
                  onChange={(e) => setOnlyPromo(e.target.checked)}
                />
                <span>Đang ưu đãi giá</span>
              </label>

              <label style={{ display: 'inline-flex', alignItems: 'center', gap: 6, cursor: 'pointer' }}>
                <input
                  type="checkbox"
                  checked={onlyInStock}
                  onChange={(e) => setOnlyInStock(e.target.checked)}
                />
                <span>Chỉ hiện còn hàng</span>
              </label>
            </div>
          </div>
        </div>

        {filteredSkus.length === 0 ? (
          <EmptyState
            icon="🔎"
            title="Không tìm thấy sản phẩm phù hợp"
            description="Hãy thử bỏ bớt bộ lọc khuyến mãi hoặc tìm với từ khóa khác."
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
                Xóa bộ lọc
              </button>
            }
          />
        ) : (
          <div className="grid-products">
            {filteredSkus.map((sku) => (
              <ProductCard
                key={sku.id}
                sku={sku}
                onOpenDetail={(item) => setDetailSku(item)}
              />
            ))}
          </div>
        )}
      </section>

      <ProductDetailModal sku={detailSku} onClose={() => setDetailSku(null)} />
    </div>
  )
}
