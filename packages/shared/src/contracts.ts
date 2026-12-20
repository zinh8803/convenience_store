export interface ApiEnvelope<T> {
  data: T;
}
export interface ApiErrorBody {
  error: { code: string; message: string; fields?: Record<string, string[]> };
  request_id: string;
}
export interface Health {
  status: "ok";
  service: string;
  time: string;
}
export interface Identity {
  user_id: string;
  session_id: string;
  display_name: string;
  permissions: string[];
  audience: "CUSTOMER_WEB" | "ADMIN_WEB";
  branch_ids: string[];
}
