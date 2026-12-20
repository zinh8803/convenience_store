import { useEffect, useState, type ReactNode } from "react";
import { api, ApiError } from "../api";
import type { Health } from "../contracts";
import { Button } from "./atoms";

export function ServiceStatus() {
  const [state, setState] = useState<"loading" | "ok" | "error">("loading");
  const [attempt, setAttempt] = useState(0);
  const [requestId, setRequestId] = useState<string>();
  useEffect(() => {
    const controller = new AbortController();
    setState("loading");
    setRequestId(undefined);
    api<Health>("/api/v1/health", { signal: controller.signal })
      .then((data) => {
        if (!controller.signal.aborted)
          setState(data?.status === "ok" ? "ok" : "error");
      })
      .catch((error) => {
        if (!controller.signal.aborted) {
          setState("error");
          if (error instanceof ApiError) setRequestId(error.requestId);
        }
      });
    return () => controller.abort();
  }, [attempt]);
  return (
    <div className={`service-status ${state}`} role="status">
      <span className="status-dot" />
      {state === "loading"
        ? "Đang kết nối…"
        : state === "ok"
          ? "Dịch vụ đang sẵn sàng"
          : "Chưa kết nối được dịch vụ"}
      {state === "error" && (
        <>
          <Button
            className="text-button"
            onClick={() => setAttempt((value) => value + 1)}
          >
            Thử lại
          </Button>
          {requestId && <small>Mã tra cứu: {requestId}</small>}
        </>
      )}
    </div>
  );
}

export function DataTable({
  headers,
  rows,
  empty,
}: {
  headers: string[];
  rows: ReactNode[][];
  empty: string;
}) {
  return (
    <div className="table-scroll">
      <table>
        <thead>
          <tr>
            {headers.map((header) => (
              <th key={header}>{header}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.length ? (
            rows.map((row, i) => (
              <tr key={i}>
                {row.map((cell, j) => (
                  <td key={j}>{cell}</td>
                ))}
              </tr>
            ))
          ) : (
            <tr>
              <td colSpan={headers.length}>{empty}</td>
            </tr>
          )}
        </tbody>
      </table>
    </div>
  );
}
