const KEY = 'maarifa-admin'

// La session s'arrête quand l'onglet se ferme.
export const session = {
  get token() { return sessionStorage.getItem(KEY) },
  set token(value) { value ? sessionStorage.setItem(KEY, value) : sessionStorage.removeItem(KEY) },
}

/** Prévient l'application quand le serveur ne reconnaît plus la session. */
export const events = new EventTarget()

export async function api(path, { method = 'GET', body, query, file } = {}) {
  const params = new URLSearchParams(Object.entries(query ?? {}).filter(([, v]) => v !== '' && v != null))
  const headers = { Accept: 'application/json' }
  const upload = body instanceof FormData
  if (body && !upload) headers['Content-Type'] = 'application/json'
  if (session.token) headers.Authorization = `Bearer ${session.token}`

  let response
  try {
    response = await fetch(`/api/${path}${params.size ? `?${params}` : ''}`, { method, headers, body: upload ? body : body && JSON.stringify(body) })
  } catch {
    throw new Error("Le serveur ne répond pas. Vérifie que l'API est lancée.")
  }
  if (file && response.ok) return response.blob()
  const data = await response.json().catch(() => ({}))
  if (response.ok) return data

  if (response.status === 401 && session.token) {
    session.token = null
    events.dispatchEvent(new Event('expired'))
  }
  if (response.status === 429 && !data.message?.startsWith('Trop')) throw new Error('Trop de demandes. Attends une minute et recommence.')
  const firstError = Object.values(data.errors ?? {})[0]?.[0]
  throw new Error(firstError ?? data.message ?? `Erreur du serveur (${response.status}).`)
}
