import { useCallback, useMemo, useRef, useState, type ReactNode } from 'react'
import {
  loadMockDatabase,
  resetMockDatabase,
  saveMockDatabase,
  type MockDatabaseState,
} from '../data/mockDatabase'
import {
  appendAuditLog,
  canStaffManageBranch,
  computeBranchSwitchPreview,
  computeMockQuote,
  createMockCouponRecord,
  createMockPostRecord,
  getOrCreateMockCart,
  realApiConnector,
  resolveBranchSkusFromMock,
} from '../services/storeGateway'
import type {
  BranchSwitchPreview,
  CartQuoteRequest,
  CouponRecord,
  CurrentUserIdentity,
  CustomerOrder,
  OrderState,
  PlaceOrderInput,
} from '../types/domain'
import { canReturn, remainingQty, stockCovers } from '../services/orderRules'
import { formatVnd, generateUuid } from '../utils/format'
import { navigateTo } from '../utils/router'
import { StoreContext, type StoreContextValue, type ToastMessage } from './storeContext'

export function StoreProvider({ children }: { children: ReactNode }) {
  const [db, setDb] = useState<MockDatabaseState>(() => loadMockDatabase())
  const latest = useRef(db)
  const [apiLiveStatus, setApiLiveStatus] = useState<StoreContextValue['apiLiveStatus']>('idle')
  const [isBranchModalOpen, setIsBranchModalOpen] = useState(false)
  const [isCartDrawerOpen, setIsCartDrawerOpen] = useState(false)
  const [pendingBranchSwitch, setPendingBranchSwitch] = useState<BranchSwitchPreview | null>(null)
  const [toasts, setToasts] = useState<ToastMessage[]>([])

  const commitDb = useCallback((updater: (prev: MockDatabaseState) => MockDatabaseState) => {
    const next = updater(latest.current)
    if (next === latest.current) return false
    saveMockDatabase(next)
    latest.current = next
    setDb(next)
    return true
  }, [])

  const dismissToast = useCallback((id: string) => {
    setToasts((prev) => prev.filter((item) => item.id !== id))
  }, [])

  const pushToast = useCallback(
    (tone: ToastMessage['tone'], title: string, detail?: string) => {
      const id = `toast-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`
      setToasts((prev) => [...prev.slice(-3), { id, tone, title, detail }])
      window.setTimeout(() => {
        setToasts((prev) => prev.filter((item) => item.id !== id))
      }, 4600)
    },
    [],
  )

  const currentUser: CurrentUserIdentity | null = useMemo(() => {
    if (!db.currentUserId) {
      return null
    }
    return db.identities[db.currentUserId] ?? null
  }, [db.currentUserId, db.identities])

  const selectedBranch = useMemo(() => {
    return (
      db.branches.find((b) => b.id === db.selectedBranchId) ?? db.branches[0]
    )
  }, [db.branches, db.selectedBranchId])

  const userCartKey = currentUser?.user_id ?? 'guest'

  const currentCart = useMemo(() => {
    return getOrCreateMockCart(db, userCartKey, selectedBranch.id)
  }, [db, userCartKey, selectedBranch.id])

  const cartItemCount = useMemo(() => {
    return currentCart.items.reduce(
      (sum, item) => sum + (Number.parseInt(item.qty, 10) || 0),
      0,
    )
  }, [currentCart.items])

  const branchSkus = useMemo(() => {
    return resolveBranchSkusFromMock(db, selectedBranch.id)
  }, [db, selectedBranch.id])

  const userAddresses = useMemo(() => {
    if (!currentUser) return []
    return db.addressesByUser[currentUser.user_id] ?? []
  }, [currentUser, db.addressesByUser])

  const userSessions = useMemo(() => {
    if (!currentUser) return []
    return (db.sessionsByUser[currentUser.user_id] ?? []).filter(
      (s) => s.revoked_at === null,
    )
  }, [currentUser, db.sessionsByUser])

  const userNotifications = useMemo(() => {
    if (!currentUser) return []
    return db.notificationsByUser[currentUser.user_id] ?? []
  }, [currentUser, db.notificationsByUser])

  const unreadNotificationCount = useMemo(() => {
    return userNotifications.filter((n) => n.read_at === null).length
  }, [userNotifications])

  const checkApiHealth = useCallback(
    async () => {
      setApiLiveStatus('checking')
      try {
        const health = await realApiConnector.checkHealth()
        setApiLiveStatus('connected')
        pushToast(
          'success',
          'Đã kết nối Laravel API /api/v1/health',
          `Phản hồi máy chủ: ${health.status} (${health.timestamp_utc})`,
        )
      } catch {
        setApiLiveStatus('unreachable')
        pushToast(
          'warning',
          'API Laravel (/api/v1) chưa chạy hoặc chưa merge vào nhánh hiện tại',
          'Dữ liệu mẫu vẫn được lưu trên máy.',
        )
      }
    },
    [pushToast],
  )

  const resetAllDemoData = useCallback(() => {
    const fresh = resetMockDatabase()
    latest.current = fresh
    setDb(fresh)
    setPendingBranchSwitch(null)
    pushToast(
      'success',
      'Đã khôi phục dữ liệu mẫu ban đầu',
      'Giỏ hàng mẫu 74.000đ, 4 chi nhánh, mã BAC10 và đơn #802 đã trở về trạng thái gốc.',
    )
  }, [pushToast])

  // Chọn & chuyển chi nhánh (T02)
  const requestSelectBranch = useCallback(
    (branchId: string) => {
      if (branchId === selectedBranch.id) {
        setIsBranchModalOpen(false)
        return
      }
      const target = db.branches.find((b) => b.id === branchId)
      if (!target) {
        return
      }
      if (currentCart.items.length > 0) {
        const preview = computeBranchSwitchPreview(db, currentCart, branchId)
        if (preview) {
          setPendingBranchSwitch(preview)
          setIsBranchModalOpen(false)
          return
        }
      }
      commitDb((prev) => ({ ...prev, selectedBranchId: branchId }))
      setIsBranchModalOpen(false)
      pushToast(
        'success',
        `Đã chuyển sang ${target.name}`,
        target.online_enabled
          ? `Phí giao cơ bản ${formatVnd(target.fee_vnd)} • Chuẩn bị ~${target.prep_minutes} phút.`
          : 'Lưu ý: Chi nhánh này hiện đang tạm ngưng nhận đơn trực tuyến.',
      )
    },
    [commitDb, currentCart, db, pushToast, selectedBranch.id],
  )

  const confirmPendingBranchSwitch = useCallback(() => {
    if (!pendingBranchSwitch) return
    const targetBranch = pendingBranchSwitch.to_branch
    const targetSkus = resolveBranchSkusFromMock(db, targetBranch.id)

    const transferredItems = pendingBranchSwitch.items
      .filter((diff) => diff.new_qty > 0)
      .map((diff, idx) => {
        const sku = targetSkus.find((s) => s.id === diff.sku_id)
        const oldLine = currentCart.items.find((i) => i.sku_id === diff.sku_id)
        const unitVnd = sku ? sku.price_vnd : diff.new_unit_vnd
        const listVnd = sku ? sku.default_price_vnd : unitVnd
        const avail = sku ? Math.floor(Number.parseFloat(sku.available_qty)) : diff.new_qty
        return {
          id: `ci-tr-${Date.now()}-${idx}`,
          sku_id: diff.sku_id,
          sku: sku?.sku ?? oldLine?.sku ?? diff.sku_id,
          name: diff.name,
          unit_name: sku?.unit.name ?? oldLine?.unit_name ?? 'Đơn vị',
          image_url:
            sku?.product.images[0]?.file_path ?? oldLine?.image_url ?? '',
          qty: String(diff.new_qty),
          note: oldLine?.note ?? '',
          unit_vnd: unitVnd,
          list_unit_vnd: listVnd,
          line_subtotal_vnd: unitVnd * diff.new_qty,
          available_qty: avail,
        }
      })

    const subtotal = transferredItems.reduce((s, i) => s + i.line_subtotal_vnd, 0)
    const targetKey = `${userCartKey}:${targetBranch.id}`

    commitDb((prev) => ({
      ...prev,
      selectedBranchId: targetBranch.id,
      cartsByUserAndBranch: {
        ...prev.cartsByUserAndBranch,
        [targetKey]: {
          id: String(Math.floor(200 + Math.random() * 700)),
          branch_id: targetBranch.id,
          version: 1,
          status: 'open',
          subtotal_vnd: subtotal,
          items: transferredItems,
          expires_at: new Date(Date.now() + 12 * 3600 * 1000).toISOString(),
          updated_at: new Date().toISOString(),
        },
      },
    }))

    setPendingBranchSwitch(null)
    pushToast(
      'success',
      `Đã tạo giỏ mới tại ${targetBranch.name}`,
      `Giữ nguyên giỏ cũ tại ${pendingBranchSwitch.from_branch.name} và cập nhật giá/tồn mới.`,
    )
  }, [commitDb, currentCart.items, db, pendingBranchSwitch, pushToast, userCartKey])

  const cancelPendingBranchSwitch = useCallback(() => {
    if (!pendingBranchSwitch) return
    const oldName = pendingBranchSwitch.from_branch.name
    setPendingBranchSwitch(null)
    pushToast('info', `Giữ nguyên ${oldName}`, 'Giỏ hàng và báo giá hiện tại không thay đổi.')
  }, [pendingBranchSwitch, pushToast])

  // Tài khoản & Phiên
  const switchDemoAccount = useCallback(
    (userId: string) => {
      const identity = db.identities[userId]
      if (!identity) return
      commitDb((prev) => ({
        ...prev,
        currentUserId: userId,
        selectedBranchId:
          identity.audience === 'ADMIN_WEB' &&
          !identity.is_chain_admin &&
          identity.branch_ids.length > 0
            ? identity.branch_ids[0]
            : prev.selectedBranchId,
      }))
      pushToast(
        'success',
        `Đã chuyển sang: ${identity.display_name}`,
        `${identity.role_label} (${identity.audience})`,
      )
    },
    [commitDb, db.identities, pushToast],
  )

  const loginWithCredentials = useCallback(
    (phone: string, password: string, otp?: string): boolean => {
      const cleanPhone = phone.trim()
      if (!cleanPhone || password.trim().length < 4) {
        pushToast('error', 'Thông tin chưa hợp lệ', 'Vui lòng nhập số điện thoại và mật khẩu tối thiểu 4 ký tự.')
        return false
      }
      const matched = Object.values(db.identities).find(
        (u) => u.phone === cleanPhone || u.email === cleanPhone,
      )
      if (!matched) {
        pushToast(
          'error',
          'INVALID_CREDENTIALS',
          'Không tìm thấy tài khoản khớp số điện thoại/email trong bộ dữ liệu mẫu.',
        )
        return false
      }
      if (matched.audience === 'ADMIN_WEB' && (!otp || otp.trim().length !== 6)) {
        pushToast(
          'warning',
          'Tài khoản Nhân viên/Quản trị yêu cầu mã TOTP 6 số',
          'Nhập mã OTP bất kỳ gồm 6 chữ số (VD: 123456) để xác thực phiên ADMIN_WEB.',
        )
        return false
      }
      commitDb((prev) => ({ ...prev, currentUserId: matched.user_id }))
      pushToast('success', `Xin chào ${matched.display_name}!`, 'Đã khởi tạo phiên Sanctum SPA giả lập thành công.')
      return true
    },
    [commitDb, db.identities, pushToast],
  )

  const registerCustomerAccount = useCallback(
    (fullName: string, phone: string, email: string) => {
      const newId = String(Math.floor(50 + Math.random() * 900))
      const sessionId = String(Math.floor(200 + Math.random() * 800))
      const now = new Date().toISOString()

      const newIdentity: CurrentUserIdentity = {
        user_id: newId,
        session_id: sessionId,
        display_name: fullName.trim(),
        email: email.trim() || `user${newId}@example.test`,
        phone: phone.trim(),
        role_label: 'Khách hàng Thành viên Đồng',
        audience: 'CUSTOMER_WEB',
        branch_ids: [],
        is_chain_admin: false,
        permissions: ['orders.create', 'comments.create', 'returns.create'],
        reauth_valid_until: null,
        customer: {
          id: `cus-${newId}`,
          user_id: newId,
          customer_code: `CUS-00${newId}`,
          full_name: fullName.trim(),
          phone: phone.trim(),
          email: email.trim() || `user${newId}@example.test`,
          birthday: null,
          status: 'active',
          tags: ['Khách mới đăng ký'],
          crm_notes: [],
          membership: {
            qualified_spend_vnd: 0,
            next_tier_target_vnd: 3000000,
            period_start: '2026-01-01',
            period_end: '2026-12-31',
            tier: {
              id: '1',
              code: 'BRONZE',
              name: 'Thành viên Đồng',
              earn_rate_percent: 1,
              rank: 1,
            },
          },
          loyalty: {
            points_balance: 20,
            reserved_points: 0,
            entries: [
              {
                id: `le-welcome-${newId}`,
                type: 'earn',
                points_delta: 20,
                reference_label: 'Tặng 20 điểm chào mừng thành viên mới FreshMart',
                created_at: now,
              },
            ],
          },
        },
      }

      commitDb((prev) => ({
        ...prev,
        currentUserId: newId,
        identities: { ...prev.identities, [newId]: newIdentity },
        sessionsByUser: {
          ...prev.sessionsByUser,
          [newId]: [
            {
              id: sessionId,
              public_id: `sess_${sessionId}_web`,
              user_id: newId,
              current: true,
              audience: 'CUSTOMER_WEB',
              client_type: 'web',
              device_label: 'Trình duyệt Web hiện tại',
              last_seen_at: now,
              expires_at: new Date(Date.now() + 12 * 3600 * 1000).toISOString(),
              revoked_at: null,
            },
          ],
        },
        addressesByUser: { ...prev.addressesByUser, [newId]: [] },
        notificationsByUser: {
          ...prev.notificationsByUser,
          [newId]: [
            {
              id: `nt-wel-${newId}`,
              type: 'loyalty',
              title: 'Chào mừng gia nhập FreshMart Rewards (+20 điểm)',
              body: 'Bạn được tặng 20 điểm thưởng (10.000đ) và mã DEMO10 cho đơn đầu tiên!',
              read_at: null,
              created_at: now,
            },
          ],
        },
      }))
      pushToast('success', 'Đăng ký thành công!', 'Tặng ngay +20 điểm thưởng chào mừng vào ví thành viên Đồng.')
    },
    [commitDb, pushToast],
  )

  const logoutCurrentSession = useCallback(() => {
    commitDb((prev) => ({ ...prev, currentUserId: null }))
    pushToast('info', 'Đã đăng xuất phiên hiện tại', 'Cookie phiên đã được hủy an toàn (HTTP 204).')
  }, [commitDb, pushToast])

  const reauthenticateSession = useCallback(
    (password: string, otp?: string): boolean => {
      if (!currentUser) return false
      if (password.trim().length < 4) {
        pushToast('error', 'Mật khẩu xác thực lại không đúng', 'Nhập mật khẩu demo bất kỳ từ 4 ký tự trở lên.')
        return false
      }
      if (currentUser.audience === 'ADMIN_WEB' && (!otp || otp.trim().length !== 6)) {
        pushToast('warning', 'Cần mã OTP 6 số cho phiên nhân viên', 'Nhập 123456 để mở khóa xác thực lại 5 phút.')
        return false
      }
      const validUntil = new Date(Date.now() + 5 * 60 * 1000).toISOString()
      commitDb((prev) => ({
        ...prev,
        identities: {
          ...prev.identities,
          [currentUser.user_id]: {
            ...currentUser,
            reauth_valid_until: validUntil,
          },
        },
      }))
      pushToast('success', 'Xác thực lại thành công (5 phút)', 'Bạn có thể thực hiện thu hồi phiên thiết bị từ xa.')
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const hasValidReauth = useCallback((): boolean => {
    if (!currentUser?.reauth_valid_until) return false
    return new Date(currentUser.reauth_valid_until).getTime() > Date.now()
  }, [currentUser])

  const revokeDeviceSession = useCallback(
    (sessionId: string): boolean => {
      if (!currentUser) return false
      if (!hasValidReauth()) {
        pushToast(
          'warning',
          '403 REAUTH_REQUIRED',
          'Vui lòng xác thực lại mật khẩu (hiệu lực 5 phút) trước khi thu hồi thiết bị từ xa.',
        )
        return false
      }
      const target = userSessions.find((s) => s.id === sessionId)
      if (!target) return false
      if (target.current) {
        pushToast('error', '409 CURRENT_SESSION', 'Không dùng DELETE cho phiên hiện tại. Hãy dùng nút Đăng xuất.')
        return false
      }
      const now = new Date().toISOString()
      commitDb((prev) => ({
        ...prev,
        sessionsByUser: {
          ...prev.sessionsByUser,
          [currentUser.user_id]: (prev.sessionsByUser[currentUser.user_id] ?? []).map((s) =>
            s.id === sessionId ? { ...s, revoked_at: now } : s,
          ),
        },
      }))
      pushToast(
        'success',
        `Đã thu hồi từ xa: ${target.device_label}`,
        'Mọi access/refresh token của thiết bị đó đã bị chặn tức thì trên máy chủ.',
      )
      return true
    },
    [commitDb, currentUser, hasValidReauth, pushToast, userSessions],
  )

  const revokeOtherSessions = useCallback((): boolean => {
    if (!currentUser) return false
    if (!hasValidReauth()) {
      pushToast('warning', '403 REAUTH_REQUIRED', 'Vui lòng xác thực lại trước khi đăng xuất các máy khác.')
      return false
    }
    const now = new Date().toISOString()
    commitDb((prev) => ({
      ...prev,
      sessionsByUser: {
        ...prev.sessionsByUser,
        [currentUser.user_id]: (prev.sessionsByUser[currentUser.user_id] ?? []).map((s) =>
          s.current ? s : { ...s, revoked_at: now },
        ),
      },
    }))
    pushToast('success', 'Đã đóng toàn bộ các thiết bị khác', 'Chỉ giữ lại duy nhất phiên trên máy hiện tại.')
    return true
  }, [commitDb, currentUser, hasValidReauth, pushToast])

  const revokeAllSessions = useCallback((): boolean => {
    if (!currentUser) return false
    if (!hasValidReauth()) {
      pushToast('warning', '403 REAUTH_REQUIRED', 'Vui lòng xác thực lại trước khi đăng xuất toàn bộ tài khoản.')
      return false
    }
    commitDb((prev) => ({ ...prev, currentUserId: null }))
    pushToast('info', 'Đã thu hồi tất cả phiên đăng nhập', 'Tài khoản đã được đăng xuất trên mọi thiết bị.')
    return true
  }, [commitDb, currentUser, hasValidReauth, pushToast])

  // Địa chỉ & thông báo
  const addCustomerAddress = useCallback(
    (input: {
      label: string
      recipient_name: string
      phone: string
      address_line: string
      administrative_area: string
      is_default: boolean
    }) => {
      if (!currentUser) return
      const now = new Date().toISOString()
      const newAddr = {
        id: String(Math.floor(100 + Math.random() * 900)),
        label: input.label.trim() || 'Địa chỉ giao hàng',
        recipient_name: input.recipient_name.trim(),
        phone: input.phone.trim(),
        address_line: input.address_line.trim(),
        administrative_area: input.administrative_area.trim(),
        full_address: `${input.address_line.trim()}, ${input.administrative_area.trim()}`,
        latitude: 10.775,
        longitude: 106.7,
        is_default: input.is_default,
        created_at: now,
        updated_at: now,
      }
      commitDb((prev) => {
        const list = prev.addressesByUser[currentUser.user_id] ?? []
        const normalized =
          input.is_default || list.length === 0
            ? list.map((a) => ({ ...a, is_default: false }))
            : list
        return {
          ...prev,
          addressesByUser: {
            ...prev.addressesByUser,
            [currentUser.user_id]: [
              { ...newAddr, is_default: input.is_default || list.length === 0 },
              ...normalized,
            ],
          },
        }
      })
      pushToast('success', 'Đã lưu địa chỉ mới vào sổ địa chỉ')
    },
    [commitDb, currentUser, pushToast],
  )

  const setDefaultCustomerAddress = useCallback(
    (addressId: string) => {
      if (!currentUser) return
      commitDb((prev) => ({
        ...prev,
        addressesByUser: {
          ...prev.addressesByUser,
          [currentUser.user_id]: (prev.addressesByUser[currentUser.user_id] ?? []).map((a) => ({
            ...a,
            is_default: a.id === addressId,
          })),
        },
      }))
      pushToast('success', 'Đã cập nhật địa chỉ nhận hàng mặc định')
    },
    [commitDb, currentUser, pushToast],
  )

  const deleteCustomerAddress = useCallback(
    (addressId: string) => {
      if (!currentUser) return
      commitDb((prev) => ({
        ...prev,
        addressesByUser: {
          ...prev.addressesByUser,
          [currentUser.user_id]: (prev.addressesByUser[currentUser.user_id] ?? []).filter(
            (a) => a.id !== addressId,
          ),
        },
      }))
      pushToast('info', 'Đã xóa địa chỉ khỏi sổ địa chỉ')
    },
    [commitDb, currentUser, pushToast],
  )

  const markNotificationAsRead = useCallback(
    (notificationId: string) => {
      if (!currentUser) return
      const now = new Date().toISOString()
      commitDb((prev) => ({
        ...prev,
        notificationsByUser: {
          ...prev.notificationsByUser,
          [currentUser.user_id]: (prev.notificationsByUser[currentUser.user_id] ?? []).map((n) =>
            n.id === notificationId ? { ...n, read_at: now } : n,
          ),
        },
      }))
    },
    [commitDb, currentUser],
  )

  // Giỏ hàng, báo giá & đặt đơn
  const setCartItemQuantity = useCallback(
    (skuId: string, qty: number, note?: string) => {
      const sku = branchSkus.find((s) => s.id === skuId)
      if (!sku) return
      const maxAvail = Math.floor(Number.parseFloat(sku.available_qty))

      if (qty > maxAvail) {
        pushToast(
          'warning',
          'Vượt quá tồn kho bán được tại chi nhánh',
          `${sku.name} hiện còn tối đa ${maxAvail} ${sku.unit.name.toLowerCase()} khả dụng.`,
        )
        return
      }

      const key = `${userCartKey}:${selectedBranch.id}`
      commitDb((prev) => {
        const cart = getOrCreateMockCart(prev, userCartKey, selectedBranch.id)
        const existingIdx = cart.items.findIndex((i) => i.sku_id === skuId)
        const nextItems = [...cart.items]

        if (qty <= 0) {
          if (existingIdx >= 0) {
            nextItems.splice(existingIdx, 1)
          }
        } else if (existingIdx >= 0) {
          const old = nextItems[existingIdx]
          nextItems[existingIdx] = {
            ...old,
            qty: String(qty),
            note: note !== undefined ? note : old.note,
            unit_vnd: sku.price_vnd,
            list_unit_vnd: sku.default_price_vnd,
            line_subtotal_vnd: sku.price_vnd * qty,
            available_qty: maxAvail,
          }
        } else {
          nextItems.push({
            id: `ci-${Date.now()}`,
            sku_id: sku.id,
            sku: sku.sku,
            name: sku.name,
            unit_name: sku.unit.name,
            image_url: sku.product.images[0]?.file_path ?? '',
            qty: String(qty),
            note: note ?? '',
            unit_vnd: sku.price_vnd,
            list_unit_vnd: sku.default_price_vnd,
            line_subtotal_vnd: sku.price_vnd * qty,
            available_qty: maxAvail,
          })
        }

        const subtotal = nextItems.reduce((s, i) => s + i.line_subtotal_vnd, 0)
        return {
          ...prev,
          cartsByUserAndBranch: {
            ...prev.cartsByUserAndBranch,
            [key]: {
              ...cart,
              version: cart.version + 1,
              items: nextItems,
              subtotal_vnd: subtotal,
              updated_at: new Date().toISOString(),
            },
          },
        }
      })

      if (qty > 0 && !currentCart.items.some((i) => i.sku_id === skuId)) {
        pushToast('success', 'Đã thêm vào giỏ hàng', `${sku.name} (${formatVnd(sku.price_vnd)})`)
      }
    },
    [branchSkus, commitDb, currentCart.items, pushToast, selectedBranch.id, userCartKey],
  )

  const updateCartItemNote = useCallback(
    (skuId: string, note: string) => {
      const key = `${userCartKey}:${selectedBranch.id}`
      commitDb((prev) => {
        const cart = getOrCreateMockCart(prev, userCartKey, selectedBranch.id)
        return {
          ...prev,
          cartsByUserAndBranch: {
            ...prev.cartsByUserAndBranch,
            [key]: {
              ...cart,
              version: cart.version + 1,
              items: cart.items.map((item) =>
                item.sku_id === skuId ? { ...item, note } : item,
              ),
              updated_at: new Date().toISOString(),
            },
          },
        }
      })
    },
    [commitDb, selectedBranch.id, userCartKey],
  )

  const clearCurrentCart = useCallback(() => {
    const key = `${userCartKey}:${selectedBranch.id}`
    commitDb((prev) => {
      const cart = getOrCreateMockCart(prev, userCartKey, selectedBranch.id)
      return {
        ...prev,
        cartsByUserAndBranch: {
          ...prev.cartsByUserAndBranch,
          [key]: {
            ...cart,
            version: cart.version + 1,
            items: [],
            subtotal_vnd: 0,
            updated_at: new Date().toISOString(),
          },
        },
      }
    })
  }, [commitDb, selectedBranch.id, userCartKey])

  const getCartQuote = useCallback(
    (req: CartQuoteRequest) => {
      return computeMockQuote(db, currentCart, currentUser, req)
    },
    [currentCart, currentUser, db],
  )

  const verifyPointsRedemptionOtp = useCallback(
    (quoteId: string, otp: string): string | null => {
      if (otp.trim() !== '123456') {
        pushToast('error', 'Mã OTP xác thực điểm chưa đúng', 'Dùng mã OTP demo 123456 để ký points_proof.')
        return null
      }
      const proof = `proof_${quoteId}_${Date.now()}`
      pushToast('success', 'Đã xác thực đổi điểm thưởng', 'Mã points_proof dùng 1 lần đã gắn với báo giá hiện tại.')
      return proof
    },
    [pushToast],
  )

  const placeCustomerOrder = useCallback(
    (input: Omit<PlaceOrderInput, 'cart_id' | 'version'>): CustomerOrder | null => {
      if (!currentUser) {
        pushToast('warning', 'Vui lòng đăng nhập để đặt đơn', 'Chọn tài khoản khách mẫu hoặc đăng nhập để tích điểm & theo dõi giao hàng.')
        navigateTo('/tai-khoan')
        return null
      }
      if (!selectedBranch.online_enabled) {
        pushToast('error', 'Chi nhánh tạm ngưng nhận đơn online', selectedBranch.pause_reason ?? 'Vui lòng đổi chi nhánh phục vụ khác.')
        return null
      }
      if (currentCart.items.length === 0) {
        pushToast('warning', 'Giỏ hàng đang trống')
        return null
      }

      // Chống tạo lặp theo Idempotency-Key (A09)
      const existingByKey = latest.current.orders.find(
        (o) => o.idempotency_key === input.idempotency_key,
      )
      if (existingByKey) {
        pushToast(
          'info',
          `Khôi phục đơn theo Idempotency-Key: #${existingByKey.number}`,
          'Không trừ kho hoặc tạo đơn lần thứ hai.',
        )
        return existingByKey
      }

      const quote = computeMockQuote(db, currentCart, currentUser, {
        version: currentCart.version,
        fulfillment_type: input.fulfillment_type,
        address_id: input.address_id,
        coupon: input.coupon,
        points: input.points,
      })

      if (
        input.fulfillment_type === 'delivery' &&
        currentCart.subtotal_vnd < selectedBranch.min_order_vnd
      ) {
        pushToast(
          'error',
          'Chưa đạt giá trị giao tối thiểu',
          `Đơn giao tận nơi tại ${selectedBranch.name} cần tối thiểu ${formatVnd(selectedBranch.min_order_vnd)}.`,
        )
        return null
      }

      if (quote.points_used > 0 && !input.points_proof) {
        pushToast(
          'warning',
          'Cần xác thực OTP trước khi dùng điểm thưởng',
          'Nhập mã OTP 123456 ở khung Đổi điểm để nhận points_proof.',
        )
        return null
      }

      const addr =
        input.fulfillment_type === 'delivery'
          ? userAddresses.find((a) => a.id === input.address_id) ?? userAddresses[0]
          : null

      if (input.fulfillment_type === 'delivery' && !addr) {
        pushToast('error', 'Thiếu địa chỉ nhận hàng', 'Vui lòng chọn hoặc thêm địa chỉ giao hàng.')
        return null
      }

      const orderId = generateUuid()
      const orderNumber = 'ORD-' + orderId.slice(0, 13).toUpperCase()
      const now = new Date().toISOString()
      const isOnlinePrepaid = input.payment_method !== 'COD'
      const initialState: OrderState = 'PLACED'
      const initialPayStatus = isOnlinePrepaid ? 'paid' : 'pending'

      // Phân bổ giảm giá về từng dòng hàng theo tỷ trọng
      const goodsTotalAfterAuto = Math.max(1, currentCart.subtotal_vnd)
      const extraReduction = quote.coupon_discount_vnd + quote.points_vnd

      const orderItems = currentCart.items.map((line, index) => {
        const qtyNum = Number.parseInt(line.qty, 10) || 1
        const listLine = line.list_unit_vnd * qtyNum
        const autoCut = listLine - line.line_subtotal_vnd
        const shareCut = Math.round(
          (line.line_subtotal_vnd / goodsTotalAfterAuto) * extraReduction,
        )
        const netLine = Math.max(0, listLine - autoCut - shareCut)
        return {
          id: `oi-${orderId}-${index + 1}`,
          sku_id: line.sku_id,
          sku: line.sku,
          name: line.name,
          unit: line.unit_name,
          qty: line.qty,
          returned_qty: 0,
          unit_vnd: line.list_unit_vnd,
          discount_vnd: autoCut + shareCut,
          line_total_vnd: netLine,
        }
      })

      const newOrder: CustomerOrder = {
        id: orderId,
        number: orderNumber,
        branch_id: selectedBranch.id,
        branch_name: selectedBranch.name,
        customer_id: currentUser.customer?.id ?? currentUser.user_id,
        customer_name: currentUser.display_name,
        customer_phone: currentUser.phone,
        channel: 'CUSTOMER_WEB',
        fulfillment_type: input.fulfillment_type,
        state: initialState,
        payment_method: input.payment_method,
        payment_status: initialPayStatus,
        currency: 'VND',
        coupon_code: quote.coupon_code,
        points_redeemed: quote.points_used,
        points_earned: quote.estimated_points_earned,
        subtotal_vnd: quote.subtotal_vnd,
        discount_total_vnd: quote.discount_vnd + quote.points_vnd,
        tax_total_vnd: 0,
        shipping_fee_vnd: Math.max(0, quote.shipping_vnd - quote.ship_discount_vnd),
        ship_discount_vnd: quote.ship_discount_vnd,
        total_vnd: quote.total_vnd,
        customer_note: input.customer_note?.trim() || null,
        idempotency_key: input.idempotency_key,
        placed_at: now,
        cancelled_at: null,
        cancel_reason: null,
        items: orderItems,
        addresses: addr
          ? [
              {
                type: 'shipping',
                recipient_name: addr.recipient_name,
                phone: addr.phone,
                address_snapshot: addr.full_address,
              },
            ]
          : [],
        delivery: null,
        timeline: [
          {
            id: `tl-${orderId}-1`,
            state: initialState,
            actor_name: currentUser.display_name,
            note: isOnlinePrepaid
              ? `Thanh toán ${input.payment_method} (${formatVnd(quote.total_vnd)}) thành công, đã giữ tồn kho FEFO.`
              : `Đặt đơn COD (${formatVnd(quote.total_vnd)}) thành công, đã giữ tồn kho FEFO.`,
            created_at: now,
          },
        ],
      }

      const cartKey = `${userCartKey}:${selectedBranch.id}`

      const saved = commitDb((prev) => {
        if (!stockCovers(selectedBranch.id, currentCart.items, prev.branchOverrides) ||
          prev.orders.some(o => o.id === orderId || o.number === orderNumber) ||
          getOrCreateMockCart(prev, userCartKey, selectedBranch.id).version !== currentCart.version) return prev
        // Trừ tồn kho bán được tại chi nhánh
        const nextOverrides = prev.branchOverrides.map((ov) => {
          if (ov.branch_id !== selectedBranch.id) return ov
          const orderedQty = currentCart.items.reduce(
            (sum, item) => item.sku_id === ov.sku_id ? sum + Number(item.qty) : sum, 0,
          )
          if (!orderedQty) return ov
          return {
            ...ov,
            available_qty: ov.available_qty - orderedQty,
          }
        })

        // Tăng lượt dùng coupon nếu có
        const nextCoupons = prev.coupons.map((cp) =>
          cp.code === quote.coupon_code
            ? { ...cp, used_count: cp.used_count + 1 }
            : cp,
        )

        // Giữ điểm thưởng nếu khách đổi điểm
        const prevIdentity = prev.identities[currentUser.user_id]
        const nextIdentities = { ...prev.identities }
        if (prevIdentity?.customer && quote.points_used > 0) {
          nextIdentities[currentUser.user_id] = {
            ...prevIdentity,
            customer: {
              ...prevIdentity.customer,
              loyalty: {
                ...prevIdentity.customer.loyalty,
                reserved_points:
                  prevIdentity.customer.loyalty.reserved_points + quote.points_used,
                entries: [
                  {
                    id: `le-hold-${orderId}`,
                    type: 'hold',
                    points_delta: -quote.points_used,
                    reference_label: `Giữ ${quote.points_used} điểm cho đơn #${orderNumber}`,
                    created_at: now,
                  },
                  ...prevIdentity.customer.loyalty.entries,
                ],
              },
            },
          }
        }

        return {
          ...prev,
          branchOverrides: nextOverrides,
          coupons: nextCoupons,
          identities: nextIdentities,
          orders: [newOrder, ...prev.orders],
          cartsByUserAndBranch: {
            ...prev.cartsByUserAndBranch,
            [cartKey]: {
              ...currentCart,
              version: currentCart.version + 1,
              items: [],
              subtotal_vnd: 0,
              updated_at: now,
            },
          },
          notificationsByUser: {
            ...prev.notificationsByUser,
            [currentUser.user_id]: [
              {
                id: `nt-ord-${orderId}`,
                type: 'order',
                title: `Đặt đơn #${orderNumber} thành công (${formatVnd(quote.total_vnd)})`,
                body: `${selectedBranch.name} đã nhận đơn và đang chuẩn bị hàng cho bạn.`,
                read_at: null,
                created_at: now,
              },
              ...(prev.notificationsByUser[currentUser.user_id] ?? []),
            ],
          },
        }
      })

      if (!saved) {
        pushToast('warning', 'Không thể tạo đơn', 'Kiểm tra lại giỏ hàng và số lượng còn bán tại chi nhánh.')
        return null
      }
      pushToast(
        'success',
        `Đơn demo #${orderNumber} thành công!`,
        `Tổng thanh toán ${formatVnd(quote.total_vnd)} • Bạn có thể qua cổng /admin để duyệt & giao thử đơn này ngay.`,
      )
      return newOrder
    },
    [
      commitDb,
      currentCart,
      currentUser,
      db,
      pushToast,
      selectedBranch,
      userAddresses,
      userCartKey,
    ],
  )

  const cancelCustomerOrder = useCallback(
    (orderId: string, reason: string): boolean => {
      const target = db.orders.find((o) => o.id === orderId)
      if (!target) return false
      if (target.state !== 'PENDING_PAYMENT' && target.state !== 'PLACED') {
        pushToast(
          'warning',
          'Đơn đã được cửa hàng xác nhận chế biến',
          'Khách chỉ tự hủy ở PENDING_PAYMENT hoặc PLACED. Vui lòng liên hệ quản lý chi nhánh để hỗ trợ.',
        )
        return false
      }
      const now = new Date().toISOString()
      commitDb((prev) => {
        // Nhả tồn kho đã giữ
        const nextOverrides = prev.branchOverrides.map((ov) => {
          if (ov.branch_id !== target.branch_id) return ov
          const item = target.items.find((i) => i.sku_id === ov.sku_id)
          if (!item) return ov
          return {
            ...ov,
            available_qty: ov.available_qty + (Number.parseInt(item.qty, 10) || 0),
          }
        })

        // Nhả điểm đang giữ nếu có
        const nextIdentities = { ...prev.identities }
        if (currentUser?.customer && target.points_redeemed > 0) {
          const iden = nextIdentities[currentUser.user_id]
          if (iden?.customer) {
            nextIdentities[currentUser.user_id] = {
              ...iden,
              customer: {
                ...iden.customer,
                loyalty: {
                  ...iden.customer.loyalty,
                  reserved_points: Math.max(
                    0,
                    iden.customer.loyalty.reserved_points - target.points_redeemed,
                  ),
                  entries: [
                    {
                      id: `le-rel-${Date.now()}`,
                      type: 'release',
                      points_delta: target.points_redeemed,
                      reference_label: `Hoàn trả điểm giữ chỗ do hủy đơn #${target.number}`,
                      created_at: now,
                    },
                    ...iden.customer.loyalty.entries,
                  ],
                },
              },
            }
          }
        }

        return {
          ...prev,
          branchOverrides: nextOverrides,
          identities: nextIdentities,
          orders: prev.orders.map((o) =>
            o.id === orderId
              ? {
                  ...o,
                  state: 'CANCELLED',
                  payment_status: o.payment_status === 'paid' ? 'refunded' : o.payment_status,
                  cancelled_at: now,
                  cancel_reason: reason.trim() || 'Khách yêu cầu hủy đơn trước khi xác nhận',
                  timeline: [
                    ...o.timeline,
                    {
                      id: `tl-cancel-${Date.now()}`,
                      state: 'CANCELLED',
                      actor_name: currentUser?.display_name ?? 'Khách hàng',
                      note: `Đã hủy đơn & giải phóng tồn kho giữ chỗ: ${reason}`,
                      created_at: now,
                    },
                  ],
                }
              : o,
          ),
        }
      })
      pushToast('info', `Đã hủy đơn #${target.number}`, 'Tồn kho giữ chỗ và điểm thưởng (nếu có) đã được hoàn lại.')
      return true
    },
    [commitDb, currentUser, db.orders, pushToast],
  )

  const reorderPastOrder = useCallback(
    (orderId: string) => {
      const past = db.orders.find((o) => o.id === orderId)
      if (!past) return
      const targetSkus = resolveBranchSkusFromMock(db, past.branch_id)
      const rebuiltItems = past.items
        .map((line, idx) => {
          const sku = targetSkus.find((s) => s.id === line.sku_id)
          if (!sku) return null
          const avail = Math.floor(Number.parseFloat(sku.available_qty))
          if (avail <= 0) return null
          const desired = Number.parseInt(line.qty, 10) || 1
          const finalQty = Math.min(desired, avail)
          return {
            id: `ci-re-${Date.now()}-${idx}`,
            sku_id: sku.id,
            sku: sku.sku,
            name: sku.name,
            unit_name: sku.unit.name,
            image_url: sku.product.images[0]?.file_path ?? '',
            qty: String(finalQty),
            note: '',
            unit_vnd: sku.price_vnd,
            list_unit_vnd: sku.default_price_vnd,
            line_subtotal_vnd: sku.price_vnd * finalQty,
            available_qty: avail,
          }
        })
        .filter((x): x is NonNullable<typeof x> => x !== null)

      const subtotal = rebuiltItems.reduce((s, i) => s + i.line_subtotal_vnd, 0)
      const cartKey = `${userCartKey}:${past.branch_id}`

      commitDb((prev) => ({
        ...prev,
        selectedBranchId: past.branch_id,
        cartsByUserAndBranch: {
          ...prev.cartsByUserAndBranch,
          [cartKey]: {
            id: String(Math.floor(300 + Math.random() * 600)),
            branch_id: past.branch_id,
            version: 1,
            status: 'open',
            subtotal_vnd: subtotal,
            items: rebuiltItems,
            expires_at: new Date(Date.now() + 12 * 3600 * 1000).toISOString(),
            updated_at: new Date().toISOString(),
          },
        },
      }))
      pushToast(
        'success',
        `Đã tạo giỏ mới từ đơn #${past.number}`,
        'Đã kiểm tra lại giá hiện hành và tồn kho tại chi nhánh.',
      )
      navigateTo('/gio-hang')
    },
    [commitDb, db, pushToast, userCartKey],
  )

  const submitReturnRequest = useCallback(
    (input: {
      orderId: string
      reason: string
      lines: Array<{ orderItemId: string; qty: number }>
    }): boolean => {
      const order = db.orders.find((o) => o.id === input.orderId)
      if (!order || order.state !== 'COMPLETED') {
        pushToast('warning', 'Chỉ tạo phiếu trả hàng cho đơn đã COMPLETED')
        return false
      }
      const validLines = input.lines.filter((l) => l.qty > 0)
      if (validLines.length === 0) {
        pushToast('warning', 'Vui lòng chọn ít nhất 1 sản phẩm cần trả')
        return false
      }

      let totalRefundVnd = 0
      const mappedItems = validLines
        .map((line) => {
          const oi = order.items.find((i) => i.id === line.orderItemId)
          if (!oi) return null
          const boughtQty = Number.parseInt(oi.qty, 10) || 1
          const remainQty = remainingQty(oi, order.id, db.returns)
          if (line.qty > remainQty) return null
          const actualQty = line.qty
          if (actualQty <= 0) return null
          const refundLineVnd = Math.round((oi.line_total_vnd / boughtQty) * actualQty)
          totalRefundVnd += refundLineVnd
          return {
            order_item_id: oi.id,
            name: oi.name,
            qty: actualQty,
            refund_line_vnd: refundLineVnd,
          }
        })
        .filter((x): x is NonNullable<typeof x> => x !== null)

      if (mappedItems.length !== validLines.length) {
        pushToast('error', 'Số lượng yêu cầu trả vượt quá số lượng còn lại trên đơn')
        return false
      }

      const pointsRatio =
        order.points_redeemed > 0 && order.total_vnd > 0
          ? Math.round((totalRefundVnd / Math.max(1, order.total_vnd - order.shipping_fee_vnd)) * order.points_redeemed)
          : 0

      const saved = commitDb((prev) => {
        const current = prev.orders.find(o => o.id === order.id)
        if (!canReturn(current, mappedItems, prev.returns)) return prev
        return {
          ...prev,
          returns: [
            {
              id: generateUuid(),
              order_id: order.id,
              order_number: order.number,
              branch_id: order.branch_id,
              customer_name: order.customer_name,
              reason: input.reason.trim(),
              status: 'pending',
              refund_vnd: totalRefundVnd,
              points_restored: pointsRatio,
              restock_approved: true,
              created_at: new Date().toISOString(),
              reviewed_by: null,
              items: mappedItems,
            },
            ...prev.returns,
          ],
        }
      })
      if (!saved) {
        pushToast('warning', 'Phiếu vượt số lượng còn có thể trả')
        return false
      }
      pushToast(
        'success',
        `Đã gửi yêu cầu đổi/trả đơn #${order.number}`,
        `Dự kiến hoàn ${formatVnd(totalRefundVnd)} sau khi Quản lý chi nhánh phê duyệt.`,
      )
      return true
    },
    [commitDb, db.orders, db.returns, pushToast],
  )

  const submitPostComment = useCallback(
    (postId: string, content: string, parentId: string | null = null): boolean => {
      if (!currentUser) {
        pushToast('warning', 'Vui lòng đăng nhập để gửi bình luận')
        return false
      }
      const clean = content.trim()
      if (clean.length < 3) {
        pushToast('warning', 'Nội dung bình luận quá ngắn')
        return false
      }
      commitDb((prev) => ({
        ...prev,
        posts: prev.posts.map((p) => {
          if (p.id !== postId) return p
          return {
            ...p,
            comments: [
              ...p.comments,
              {
                id: `cm-${Date.now()}`,
                post_id: p.id,
                post_title: p.title,
                parent_id: parentId,
                author_user_id: currentUser.user_id,
                author_name: currentUser.display_name,
                content: clean,
                status: 'pending',
                moderation_note: null,
                created_at: new Date().toISOString(),
              },
            ],
          }
        }),
      }))
      pushToast(
        'success',
        'Đã gửi bình luận (Đang chờ kiểm duyệt)',
        'Theo quy chuẩn T01, bình luận chờ duyệt hiện với bạn và Quản trị viên CMS.',
      )
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  // ===================== ADMIN OPERATIONS =====================
  const adminTransitionOrderState = useCallback(
    (
      orderId: string,
      nextState: OrderState,
      note?: string,
      shipperName?: string,
    ): boolean => {
      const target = db.orders.find((o) => o.id === orderId)
      if (!target || !currentUser) return false
      if (!canStaffManageBranch(currentUser, target.branch_id)) {
        pushToast('error', '403 FORBIDDEN (Sai phạm vi chi nhánh)', 'Bạn không có quyền thao tác đơn của chi nhánh khác (Kịch bản T11).')
        return false
      }
      const now = new Date().toISOString()

      commitDb((prev) => {
        let nextStateDb: MockDatabaseState = {
          ...prev,
          orders: prev.orders.map((o) => {
            if (o.id !== orderId) return o
            let nextDelivery = o.delivery
            if (nextState === 'READY' && o.fulfillment_type === 'delivery' && !nextDelivery) {
              nextDelivery = {
                id: String(Math.floor(50 + Math.random() * 100)),
                status: 'OFFERED',
                shipper_name: shipperName ?? 'Đỗ Thành Đạt',
                shipper_phone: '0907771122',
                delivery_otp: String(Math.floor(1000 + Math.random() * 9000)),
                cod_vnd: o.payment_method === 'COD' ? o.total_vnd : 0,
                cod_settled: o.payment_method !== 'COD',
                delivered_at: null,
              }
            } else if (nextState === 'OUT_FOR_DELIVERY' && o.fulfillment_type === 'delivery') {
              nextDelivery = {
                id: nextDelivery?.id ?? String(Math.floor(50 + Math.random() * 100)),
                status: 'PICKED_UP',
                shipper_name: shipperName ?? nextDelivery?.shipper_name ?? 'Đỗ Thành Đạt',
                shipper_phone: nextDelivery?.shipper_phone ?? '0907771122',
                delivery_otp: nextDelivery?.delivery_otp ?? '5519',
                cod_vnd: o.payment_method === 'COD' ? o.total_vnd : 0,
                cod_settled: o.payment_method !== 'COD',
                delivered_at: null,
              }
            } else if (nextState === 'COMPLETED' && nextDelivery) {
              nextDelivery = {
                ...nextDelivery,
                status: 'DELIVERED',
                delivered_at: now,
              }
            } else if (nextState === 'DELIVERY_EXCEPTION' && nextDelivery) {
              nextDelivery = {
                ...nextDelivery,
                status: 'EXCEPTION',
              }
            }

            const nextPaymentStatus =
              nextState === 'COMPLETED' ? 'paid' : o.payment_status

            return {
              ...o,
              state: nextState,
              payment_status: nextPaymentStatus,
              delivery: nextDelivery,
              timeline: [
                ...o.timeline,
                {
                  id: `tl-${Date.now()}`,
                  state: nextState,
                  actor_name: `${currentUser.display_name} (${currentUser.role_label})`,
                  note:
                    note ??
                    `Chuyển trạng thái đơn sang ${nextState}${shipperName ? ` • Điều phối: ${shipperName}` : ''}`,
                  created_at: now,
                },
              ],
            }
          }),
        }

        // Nếu hoàn tất đơn: chốt trừ điểm đã giữ & cộng điểm thưởng mới 1 lần
        if (nextState === 'COMPLETED') {
          const ownerEntry = Object.values(nextStateDb.identities).find(
            (u) => u.customer?.id === target.customer_id,
          )
          if (ownerEntry?.customer) {
            const cust = ownerEntry.customer
            const newBalance =
              cust.loyalty.points_balance - target.points_redeemed + target.points_earned
            const newReserved = Math.max(
              0,
              cust.loyalty.reserved_points - target.points_redeemed,
            )
            nextStateDb = {
              ...nextStateDb,
              identities: {
                ...nextStateDb.identities,
                [ownerEntry.user_id]: {
                  ...ownerEntry,
                  customer: {
                    ...cust,
                    membership: {
                      ...cust.membership,
                      qualified_spend_vnd:
                        cust.membership.qualified_spend_vnd +
                        Math.max(0, target.total_vnd - target.shipping_fee_vnd),
                    },
                    loyalty: {
                      points_balance: Math.max(0, newBalance),
                      reserved_points: newReserved,
                      entries: [
                        {
                          id: `le-done-${Date.now()}`,
                          type: 'earn',
                          points_delta: target.points_earned,
                          reference_label: `Hoàn tất đơn #${target.number} (+${target.points_earned} điểm, chốt ${target.points_redeemed} điểm đổi)`,
                          created_at: now,
                        },
                        ...cust.loyalty.entries,
                      ],
                    },
                  },
                },
              },
            }
          }
        }

        return appendAuditLog(
          nextStateDb,
          currentUser,
          `order.transition.${nextState.toLowerCase()}`,
          `Đơn #${target.number} → ${nextState}`,
          `Branch#${target.branch_id}`,
        )
      })

      pushToast('success', `Đơn #${target.number} → ${nextState}`)
      return true
    },
    [commitDb, currentUser, db.orders, pushToast],
  )

  const adminSettleOrderCod = useCallback(
    (orderId: string): boolean => {
      const target = db.orders.find((o) => o.id === orderId)
      if (!target?.delivery || !currentUser) return false
      if (!canStaffManageBranch(currentUser, target.branch_id)) {
        pushToast('error', '403 FORBIDDEN', 'Không có quyền quyết toán COD chi nhánh khác.')
        return false
      }
      commitDb((prev) => {
        const updated = {
          ...prev,
          orders: prev.orders.map((o) =>
            o.id === orderId && o.delivery
              ? { ...o, delivery: { ...o.delivery, cod_settled: true } }
              : o,
          ),
        }
        return appendAuditLog(
          updated,
          currentUser,
          'cod_settlement.confirmed',
          `Đã nhận đủ COD ${formatVnd(target.delivery?.cod_vnd ?? 0)} đơn #${target.number}`,
          `Branch#${target.branch_id}`,
        )
      })
      pushToast(
        'success',
        `Đã đối soát nộp quỹ COD đơn #${target.number}`,
        `Số tiền thu hộ ${formatVnd(target.delivery.cod_vnd)} đã khớp quỹ (không cộng trùng doanh thu).`,
      )
      return true
    },
    [commitDb, currentUser, db.orders, pushToast],
  )

  const adminReviewReturnRequest = useCallback(
    (returnId: string, approve: boolean): boolean => {
      const ret = db.returns.find((r) => r.id === returnId)
      if (!ret || ret.status !== 'pending' || !currentUser) return false
      if (!canStaffManageBranch(currentUser, ret.branch_id)) {
        pushToast('error', '403 FORBIDDEN', 'Không có quyền duyệt phiếu trả của chi nhánh khác.')
        return false
      }
      const saved = commitDb((prev) => {
        const pending = prev.returns.find(r => r.id === returnId)
        if (pending?.status !== 'pending') return prev
        if (approve && !canReturn(prev.orders.find(o => o.id === pending.order_id), pending.items, [])) return prev
        const nextReturns = prev.returns.map((r) =>
          r.id === returnId
            ? {
                ...r,
                status: (approve ? 'refunded' : 'rejected') as 'refunded' | 'rejected',
                reviewed_by: currentUser.display_name,
              }
            : r,
        )
        const nextOrders = approve
          ? prev.orders.map((o) => {
              if (o.id !== ret.order_id) return o
              return {
                ...o,
                items: o.items.map((oi) => {
                  const found = ret.items.find((ri) => ri.order_item_id === oi.id)
                  return found
                    ? { ...oi, returned_qty: oi.returned_qty + found.qty }
                    : oi
                }),
              }
            })
          : prev.orders

        return appendAuditLog(
          { ...prev, returns: nextReturns, orders: nextOrders },
          currentUser,
          approve ? 'return.approved_refunded' : 'return.rejected',
          `Phiếu trả #${ret.id} (${ret.order_number}) • ${formatVnd(ret.refund_vnd)}`,
          `Branch#${ret.branch_id}`,
        )
      })
      if (!saved) {
        pushToast('warning', 'Phiếu đã xử lý hoặc vượt số lượng có thể trả')
        return false
      }
      pushToast(
        approve ? 'success' : 'info',
        approve
          ? `Đã phê duyệt trả hàng & hoàn ${formatVnd(ret.refund_vnd)}`
          : 'Đã từ chối yêu cầu trả hàng',
      )
      return true
    },
    [commitDb, currentUser, db.returns, pushToast],
  )

  const adminUpdateBranchSku = useCallback(
    (
      branchId: string,
      skuId: string,
      updates: {
        listPriceVnd: number
        promoPriceVnd: number | null
        promoBadge: string | null
        availableQty: number
        isActive: boolean
      },
    ): boolean => {
      if (!currentUser || !canStaffManageBranch(currentUser, branchId)) {
        pushToast('error', '403 FORBIDDEN', 'Bạn không có quyền chỉnh giá/tồn tại chi nhánh này.')
        return false
      }
      commitDb((prev) => {
        const nextOverrides = prev.branchOverrides.map((ov) =>
          ov.branch_id === branchId && ov.sku_id === skuId
            ? {
                ...ov,
                list_price_vnd: updates.listPriceVnd,
                promo_price_vnd: updates.promoPriceVnd,
                promo_badge: updates.promoBadge,
                available_qty: Math.max(0, updates.availableQty),
                is_active: updates.isActive,
              }
            : ov,
        )
        return appendAuditLog(
          { ...prev, branchOverrides: nextOverrides },
          currentUser,
          'branch_sku.updated',
          `SKU#${skuId} tại Branch#${branchId}: giá=${updates.promoPriceVnd ?? updates.listPriceVnd}, tồn=${updates.availableQty}`,
          `Branch#${branchId}`,
        )
      })
      pushToast('success', 'Đã cập nhật giá & tồn kho chi nhánh', 'Storefront của khách hàng đã đồng bộ tức thì.')
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const adminReceiveInventoryLot = useCallback(
    (input: {
      branchId: string
      skuId: string
      lotCode: string
      qty: number
      costVnd: number
      expiresAt: string
    }): boolean => {
      if (!currentUser || !canStaffManageBranch(currentUser, input.branchId)) {
        pushToast('error', '403 FORBIDDEN', 'Không có quyền nhập lô cho chi nhánh khác.')
        return false
      }
      const branch = db.branches.find((b) => b.id === input.branchId)
      const baseSku = db.baseSkus.find((s) => s.id === input.skuId)
      if (!branch || !baseSku || input.qty <= 0) return false

      commitDb((prev) => {
        const nextLots = [
          {
            id: `lot-${Date.now()}`,
            branch_id: branch.id,
            branch_name: branch.name,
            sku_id: baseSku.id,
            sku_code: baseSku.sku,
            sku_name: baseSku.name,
            lot_code: input.lotCode.trim().toUpperCase(),
            on_hand_qty: input.qty,
            reserved_qty: 0,
            cost_vnd: input.costVnd,
            manufactured_at: new Date().toISOString().slice(0, 10),
            expires_at: input.expiresAt || null,
            status: 'sellable' as const,
          },
          ...prev.inventoryLots,
        ]
        const nextOverrides = prev.branchOverrides.map((ov) =>
          ov.branch_id === branch.id && ov.sku_id === baseSku.id
            ? { ...ov, available_qty: ov.available_qty + input.qty }
            : ov,
        )
        return appendAuditLog(
          { ...prev, inventoryLots: nextLots, branchOverrides: nextOverrides },
          currentUser,
          'inventory_lot.received',
          `Nhập lô ${input.lotCode} (+${input.qty} ${baseSku.unit.name}) cho ${baseSku.sku}`,
          branch.code,
        )
      })
      pushToast('success', `Đã nhập lô ${input.lotCode} (+${input.qty})`, 'Tồn bán được theo FEFO đã tự động tăng.')
      return true
    },
    [commitDb, currentUser, db.baseSkus, db.branches, pushToast],
  )

  const adminToggleBranchOnline = useCallback(
    (branchId: string, onlineEnabled: boolean, pauseReason?: string): boolean => {
      if (!currentUser || !canStaffManageBranch(currentUser, branchId)) {
        pushToast('error', '403 FORBIDDEN', 'Bạn không có quyền đổi trạng thái chi nhánh này.')
        return false
      }
      commitDb((prev) => {
        const nextBranches = prev.branches.map((b) =>
          b.id === branchId
            ? {
                ...b,
                online_enabled: onlineEnabled,
                status: onlineEnabled ? ('active' as const) : ('maintenance' as const),
                pause_reason: onlineEnabled
                  ? null
                  : pauseReason?.trim() || 'Tạm ngưng nhận đơn trực tuyến theo điều phối chi nhánh.',
              }
            : b,
        )
        return appendAuditLog(
          { ...prev, branches: nextBranches },
          currentUser,
          'branch.online_status_changed',
          `Branch#${branchId} online_enabled=${String(onlineEnabled)}`,
          `Branch#${branchId}`,
        )
      })
      pushToast(
        'success',
        onlineEnabled ? 'Đã mở nhận đơn online cho chi nhánh' : 'Đã tạm ngưng nhận đơn online',
      )
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const adminCreateCmsPost = useCallback(
    (input: {
      title: string
      excerpt: string
      content: string
      categoryId: string
      publishNow: boolean
    }): boolean => {
      if (!currentUser || currentUser.audience !== 'ADMIN_WEB') return false
      const post = createMockPostRecord(db, currentUser, input)
      commitDb((prev) =>
        appendAuditLog(
          { ...prev, posts: [post, ...prev.posts] },
          currentUser,
          input.publishNow ? 'cms.post_published' : 'cms.post_drafted',
          post.title,
          currentUser.is_chain_admin ? 'CHAIN' : `Branch#${currentUser.branch_ids[0] ?? '1'}`,
        ),
      )
      pushToast(
        'success',
        input.publishNow ? 'Đã xuất bản bài viết lên Trang chủ & Tin tức' : 'Đã lưu bản nháp bài viết',
      )
      return true
    },
    [commitDb, currentUser, db, pushToast],
  )

  const adminTogglePostPublish = useCallback(
    (postId: string, status: 'published' | 'archived'): boolean => {
      if (!currentUser || currentUser.audience !== 'ADMIN_WEB') return false
      commitDb((prev) =>
        appendAuditLog(
          {
            ...prev,
            posts: prev.posts.map((p) =>
              p.id === postId
                ? {
                    ...p,
                    status,
                    published_at: status === 'published' ? new Date().toISOString() : p.published_at,
                  }
                : p,
            ),
          },
          currentUser,
          `cms.post_${status}`,
          `Post#${postId} → ${status}`,
          'CHAIN',
        ),
      )
      pushToast('success', status === 'published' ? 'Đã công khai bài viết' : 'Đã gỡ bài viết khỏi trang công khai')
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const adminModerateComment = useCallback(
    (postId: string, commentId: string, status: 'approved' | 'hidden'): boolean => {
      if (!currentUser || currentUser.audience !== 'ADMIN_WEB') return false
      commitDb((prev) =>
        appendAuditLog(
          {
            ...prev,
            posts: prev.posts.map((p) => {
              if (p.id !== postId) return p
              return {
                ...p,
                comments: p.comments.map((cm) =>
                  // Khi ẩn bình luận cha, ẩn luôn nhánh trả lời 1 cấp (theo trang 4 đặc tả!)
                  cm.id === commentId || (status === 'hidden' && cm.parent_id === commentId)
                    ? {
                        ...cm,
                        status,
                        moderation_note: `Xử lý bởi ${currentUser.display_name}`,
                      }
                    : cm,
                ),
              }
            }),
          },
          currentUser,
          `cms.comment_${status}`,
          `Comment#${commentId} trên Post#${postId}`,
          'CHAIN',
        ),
      )
      pushToast(
        'success',
        status === 'approved' ? 'Đã duyệt hiển thị bình luận công khai' : 'Đã ẩn bình luận (cùng nhánh trả lời)',
      )
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const adminCreateCoupon = useCallback(
    (input: {
      code: string
      description: string
      discountType: 'percent' | 'fixed'
      discountValue: number
      maxDiscountVnd: number
      minSubtotalVnd: number
      requiredTier: CouponRecord['required_tier']
    }): boolean => {
      if (!currentUser?.is_chain_admin) {
        pushToast('error', '403 FORBIDDEN', 'Chỉ Admin Toàn Chuỗi mới tạo được mã khuyến mãi hệ thống.')
        return false
      }
      const coupon = createMockCouponRecord(input)
      commitDb((prev) =>
        appendAuditLog(
          { ...prev, coupons: [coupon, ...prev.coupons] },
          currentUser,
          'promotion.coupon_created',
          `Mã ${coupon.code}`,
          'CHAIN',
        ),
      )
      pushToast('success', `Đã phát hành mã giảm giá ${coupon.code}`, 'Khách hàng có thể áp dụng ngay tại bước Thanh toán.')
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const adminAdjustCustomerPoints = useCallback(
    (userId: string, delta: number, reason: string): boolean => {
      if (!currentUser || currentUser.audience !== 'ADMIN_WEB') return false
      const target = db.identities[userId]
      if (!target?.customer || delta === 0) return false
      const now = new Date().toISOString()
      commitDb((prev) => {
        const cust = prev.identities[userId]?.customer
        if (!cust) return prev
        const nextIdentities = {
          ...prev.identities,
          [userId]: {
            ...prev.identities[userId],
            customer: {
              ...cust,
              loyalty: {
                ...cust.loyalty,
                points_balance: Math.max(0, cust.loyalty.points_balance + delta),
                entries: [
                  {
                    id: `le-adj-${Date.now()}`,
                    type: 'adjust' as const,
                    points_delta: delta,
                    reference_label: `Điều chỉnh CRM bởi ${currentUser.display_name}: ${reason}`,
                    created_at: now,
                  },
                  ...cust.loyalty.entries,
                ],
              },
            },
          },
        }
        return appendAuditLog(
          { ...prev, identities: nextIdentities },
          currentUser,
          'crm.loyalty_adjusted',
          `${cust.full_name} (${delta > 0 ? `+${delta}` : delta} điểm): ${reason}`,
          'CHAIN',
        )
      })
      pushToast('success', `Đã điều chỉnh điểm thành viên cho ${target.display_name}`)
      return true
    },
    [commitDb, currentUser, db.identities, pushToast],
  )

  const adminUpsertSystemSetting = useCallback(
    (key: string, value: string, description?: string): boolean => {
      if (!currentUser?.is_chain_admin) {
        pushToast('error', '403 FORBIDDEN', 'Chỉ Admin Toàn Chuỗi mới cập nhật được seting_system.')
        return false
      }
      const now = new Date().toISOString()
      commitDb((prev) => {
        const exists = prev.systemSettings.some((s) => s.key === key)
        const nextSettings = exists
          ? prev.systemSettings.map((s) =>
              s.key === key
                ? {
                    ...s,
                    value,
                    description: description ?? s.description,
                    updated_by_name: currentUser.display_name,
                    updated_at: now,
                  }
                : s,
            )
          : [
              {
                id: `ss-${Date.now()}`,
                key,
                value,
                group: 'checkout' as const,
                description: description ?? 'Cấu hình vận hành bổ sung',
                updated_by_name: currentUser.display_name,
                updated_at: now,
              },
              ...prev.systemSettings,
            ]
        return appendAuditLog(
          { ...prev, systemSettings: nextSettings },
          currentUser,
          'seting_system.upserted',
          `${key} = ${value}`,
          'CHAIN',
        )
      })
      pushToast('success', `Đã lưu cấu hình seting_system: ${key} = ${value}`)
      return true
    },
    [commitDb, currentUser, pushToast],
  )

  const value: StoreContextValue = {
    apiLiveStatus,
    db,
    currentUser,
    selectedBranch,
    currentCart,
    cartItemCount,
    branchSkus,
    userAddresses,
    userSessions,
    userNotifications,
    unreadNotificationCount,
    isBranchModalOpen,
    isCartDrawerOpen,
    pendingBranchSwitch,
    toasts,
    setIsBranchModalOpen,
    setIsCartDrawerOpen,
    dismissToast,
    pushToast,
    checkApiHealth,
    resetAllDemoData,
    requestSelectBranch,
    confirmPendingBranchSwitch,
    cancelPendingBranchSwitch,
    switchDemoAccount,
    loginWithCredentials,
    registerCustomerAccount,
    logoutCurrentSession,
    reauthenticateSession,
    revokeDeviceSession,
    revokeOtherSessions,
    revokeAllSessions,
    addCustomerAddress,
    setDefaultCustomerAddress,
    deleteCustomerAddress,
    markNotificationAsRead,
    setCartItemQuantity,
    updateCartItemNote,
    clearCurrentCart,
    getCartQuote,
    verifyPointsRedemptionOtp,
    placeCustomerOrder,
    cancelCustomerOrder,
    reorderPastOrder,
    submitReturnRequest,
    submitPostComment,
    adminTransitionOrderState,
    adminSettleOrderCod,
    adminReviewReturnRequest,
    adminUpdateBranchSku,
    adminReceiveInventoryLot,
    adminToggleBranchOnline,
    adminCreateCmsPost,
    adminTogglePostPublish,
    adminModerateComment,
    adminCreateCoupon,
    adminAdjustCustomerPoints,
    adminUpsertSystemSetting,
  }

  return <StoreContext.Provider value={value}>{children}</StoreContext.Provider>
}
