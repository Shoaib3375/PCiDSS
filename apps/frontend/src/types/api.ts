/** Successful response envelope: `{"data": ..., "meta": {...}}`. */
export interface ApiSuccess<T> {
  data: T
  meta?: Record<string, unknown>
}

/** Error response envelope: `{"error": {"code", "message", "details", "correlation_id"}}`. */
export interface ApiErrorEnvelope {
  error: {
    code: string
    message: string
    details?: Record<string, unknown>
    correlation_id?: string
  }
}
