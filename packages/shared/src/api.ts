import type { ApiEnvelope, ApiErrorBody } from "./contracts";

export class ApiError extends Error {
  constructor(
    public status: number,
    public code: string,
    message: string,
    public requestId?: string,
    public fields?: Record<string, string[]>,
  ) {
    super(message);
  }
}

export function csrfToken(cookie: string): string | undefined {
  const value = cookie
    .split(";")
    .map((part) => part.trim())
    .find((part) => part.startsWith("XSRF-TOKEN="));
  return value
    ? decodeURIComponent(value.substring("XSRF-TOKEN=".length))
    : undefined;
}

// Relative URLs keep browser cookies bound to the current web host.
// Mutations are never replayed automatically, including after 419 or a timeout.
export async function api<T>(
  path: string,
  init: RequestInit = {},
): Promise<T | undefined> {
  if (!path.startsWith("/api/") && path !== "/sanctum/csrf-cookie")
    throw new Error("API path must be same-origin");
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");
  if (init.body && !(init.body instanceof FormData))
    headers.set("Content-Type", "application/json");
  if (
    !["GET", "HEAD", "OPTIONS"].includes((init.method ?? "GET").toUpperCase())
  ) {
    const token = csrfToken(
      typeof document === "undefined" ? "" : document.cookie,
    );
    if (token) headers.set("X-XSRF-TOKEN", token);
  }
  const response = await fetch(path, {
    ...init,
    headers,
    credentials: "same-origin",
  });
  if (response.status === 204) return undefined;
  const requestId = response.headers.get("X-Request-Id") ?? undefined;
  const body = (await response.json().catch(() => null)) as
    ApiEnvelope<T> | ApiErrorBody | null;
  if (!response.ok) {
    const error = body && "error" in body ? body : null;
    throw new ApiError(
      response.status,
      error?.error.code ?? "HTTP_ERROR",
      error?.error.message ?? "Không thể kết nối dịch vụ. Vui lòng thử lại.",
      error?.request_id ?? requestId,
      error?.error.fields,
    );
  }
  if (!body || !("data" in body))
    throw new ApiError(
      response.status,
      "INVALID_RESPONSE",
      "Dữ liệu phản hồi không hợp lệ.",
      requestId,
    );
  return body.data;
}
