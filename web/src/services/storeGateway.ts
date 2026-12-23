import type { StoreData } from '../data/storeData'
import type {
  CmsComment,
  CmsPost,
  CurrentUserIdentity,
  StorefrontBranch,
  StorefrontSku,
} from '../types/domain'
import { haversineKm } from '../utils/format'

export function filterSkus(
  db: StoreData,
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
  const resolved = db.skus.filter((sku) => {
    if (categoryTreeIds.size > 0 && !sku.category_ids.some((id) => categoryTreeIds.has(id))) {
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

  return [...filtered].sort((a, b) => (a.distance_km ?? 999) - (b.distance_km ?? 999))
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
