import type { CurrentUserIdentity } from '../../types/domain'

export function canAct(
  user: CurrentUserIdentity | null | undefined,
  code: string,
  branch?: string,
) {
  return Boolean(
    user?.is_chain_admin ||
    user?.permissions.includes(code) ||
    (branch != null &&
      user?.branch_grants.some(
        (grant) => String(grant.branch_id) === String(branch) && grant.permissions.includes(code),
      )),
  )
}

export const masterPaths = [
  'admin/categories',
  'admin/brands',
  'admin/units',
  'admin/membership-tiers',
]
export const masterPermission = (path: string, action: string) =>
  path.replaceAll('-', '_').replace('/', '.') + '.' + action
