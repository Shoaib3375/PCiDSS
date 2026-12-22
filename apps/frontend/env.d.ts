/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** API base path or URL. Defaults to "/api/v1": same origin, routed to the backend by nginx. */
  readonly VITE_API_BASE_URL?: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}
