import { useCallback, useEffect, useState } from 'react'

export interface RouteLocation {
  pathname: string
  search: string
  params: URLSearchParams
}

function readCurrentLocation(): RouteLocation {
  if (typeof window === 'undefined') {
    return {
      pathname: '/',
      search: '',
      params: new URLSearchParams(),
    }
  }
  return {
    pathname: window.location.pathname || '/',
    search: window.location.search || '',
    params: new URLSearchParams(window.location.search || ''),
  }
}

const ROUTE_CHANGE_EVENT = 'freshmart:navigate'

export function navigateTo(to: string, replace = false): void {
  if (typeof window === 'undefined') {
    return
  }
  if (replace) {
    window.history.replaceState({}, '', to)
  } else {
    window.history.pushState({}, '', to)
  }
  window.scrollTo({ top: 0, behavior: 'instant' })
  window.dispatchEvent(new Event(ROUTE_CHANGE_EVENT))
}

export function useRouterLocation(): {
  location: RouteLocation
  navigate: (to: string, replace?: boolean) => void
} {
  const [location, setLocation] = useState<RouteLocation>(() => readCurrentLocation())

  useEffect(() => {
    const sync = () => setLocation(readCurrentLocation())
    window.addEventListener('popstate', sync)
    window.addEventListener(ROUTE_CHANGE_EVENT, sync)
    return () => {
      window.removeEventListener('popstate', sync)
      window.removeEventListener(ROUTE_CHANGE_EVENT, sync)
    }
  }, [])

  const navigate = useCallback((to: string, replace = false) => {
    navigateTo(to, replace)
  }, [])

  return { location, navigate }
}
