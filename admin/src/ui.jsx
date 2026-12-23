import { ChevronLeft, ChevronRight, X } from 'lucide-react'
import { createContext, useCallback, useContext, useEffect, useRef, useState } from 'react'
import { api } from './api'

/** Charge une liste ou une fiche, et ignore les réponses arrivées trop tard. */
export function useApi(path, query) {
  const [state, setState] = useState({ loading: true })
  const [version, setVersion] = useState(0)
  const key = JSON.stringify(query ?? {})

  useEffect(() => {
    let current = true
    setState((s) => ({ ...s, loading: true, error: null }))
    api(path, { query: JSON.parse(key) }).then(
      (data) => current && setState({ data, loading: false }),
      (error) => current && setState({ error: error.message, loading: false }),
    )
    return () => { current = false }
  }, [path, key, version])

  return { ...state, reload: useCallback(() => setVersion((v) => v + 1), []) }
}

const ToastContext = createContext(() => {})
export const useToast = () => useContext(ToastContext)

export function ToastProvider({ children }) {
  const [toast, setToast] = useState(null)
  useEffect(() => {
    if (!toast) return
    const timer = setTimeout(() => setToast(null), 5000)
    return () => clearTimeout(timer)
  }, [toast])
  const show = useCallback((text, bad = false) => setToast({ text, bad }), [])

  return (
    <ToastContext value={show}>
      {children}
      <div role="status" className={`toast ${toast ? 'show' : ''} ${toast?.bad ? 'bad' : ''}`}>{toast?.text}</div>
    </ToastContext>
  )
}

export function Modal({ title, onClose, children }) {
  const ref = useRef(null)
  useEffect(() => { ref.current?.showModal?.() }, [])
  return (
    <dialog ref={ref} open={!HTMLDialogElement.prototype.showModal || undefined} aria-label={title} onCancel={(e) => { e.preventDefault(); onClose() }}>
      <header>
        <h2>{title}</h2>
        <button type="button" className="icon" aria-label="Fermer" onClick={onClose}><X /></button>
      </header>
      {children}
    </dialog>
  )
}

export function Confirm({ title, text, action, onConfirm, onClose }) {
  const [busy, setBusy] = useState(false)
  const run = async () => {
    setBusy(true)
    await onConfirm()
    onClose()
  }
  return (
    <Modal title={title} onClose={onClose}>
      <p>{text}</p>
      <footer>
        <button type="button" className="ghost" onClick={onClose}>Annuler</button>
        <button type="button" disabled={busy} onClick={run}>{action}</button>
      </footer>
    </Modal>
  )
}

export function Select({ label, all, options, ...props }) {
  return (
    <label className="field">
      <span>{label}</span>
      <select {...props}>
        {all && <option value="">{all}</option>}
        {Object.entries(options).map(([value, text]) => <option key={value} value={value}>{text}</option>)}
      </select>
    </label>
  )
}

export function Listing({ state, items, empty, onPage, children }) {
  if (state.error) return <div className="notice"><p>{state.error}</p><button type="button" onClick={state.reload}>Réessayer</button></div>
  if (!state.data) return <p className="notice">Chargement…</p>
  if (!items.length) return <p className="notice">{empty}</p>
  const { page, pages, total } = state.data
  return (
    <div className={state.loading ? 'loading' : ''}>
      <div className="table"><table>{children}</table></div>
      <nav className="pager" aria-label="Pages">
        <span>{total} au total</span>
        <button type="button" className="icon" aria-label="Page précédente" disabled={page <= 1} onClick={() => onPage(page - 1)}><ChevronLeft /></button>
        <span>Page {page} sur {pages}</span>
        <button type="button" className="icon" aria-label="Page suivante" disabled={page >= pages} onClick={() => onPage(page + 1)}><ChevronRight /></button>
      </nav>
    </div>
  )
}

/** Lance une action du serveur et annonce le résultat. */
export function useAction(after) {
  const toast = useToast()
  return async (path, options, done) => {
    try {
      const result = await api(path, options)
      toast(done)
      after?.(result)
      return result
    } catch (e) {
      toast(e.message, true)
    }
  }
}

/** Formulaire dans une fenêtre : affiche l'erreur du serveur sans perdre la saisie. */
export function FormModal({ title, onClose, onSave, action = 'Enregistrer', children }) {
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const submit = async (event) => {
    event.preventDefault()
    setBusy(true)
    setError('')
    try {
      await onSave()
    } catch (e) {
      setError(e.message)
      setBusy(false)
    }
  }
  return (
    <Modal title={title} onClose={onClose}>
      <form onSubmit={submit}>
        {children}
        {error && <p role="alert" className="error">{error}</p>}
        <footer>
          <button type="button" className="ghost" onClick={onClose}>Annuler</button>
          <button disabled={busy}>{busy ? 'Enregistrement…' : action}</button>
        </footer>
      </form>
    </Modal>
  )
}

export function Bars({ rows, format, unit }) {
  const most = Math.max(1, ...rows.map((r) => r.value))
  const step = Math.ceil(rows.length / 15)
  return (
    <ol className="bars">
      {rows.map(({ day, value }, i) => {
        const label = `${format(day)} : ${value} ${unit}`
        return (
          <li key={day} aria-label={label} title={label}>
            <b>{rows.length <= 31 && value ? value : ''}</b><i style={{ height: `${(value / most) * 120}px` }} /><span>{i % step === 0 ? day.slice(8) : '\u00a0'}</span>
          </li>
        )
      })}
    </ol>
  )
}

export const Tag = ({ children, tone = '' }) => <span className={`tag ${tone}`}>{children}</span>

/** Filtres d'une liste : tout changement ramène à la première page. */
export function useFilters(initial) {
  const [filters, setFilters] = useState({ ...initial, page: 1 })
  return [filters, (changes) => setFilters((f) => ({ ...f, page: 1, ...changes }))]
}

export function Search({ label, onSearch }) {
  const [text, setText] = useState('')
  const callback = useRef(onSearch)
  callback.current = onSearch
  const first = useRef(true)
  useEffect(() => {
    if (first.current) { first.current = false; return }
    const timer = setTimeout(() => callback.current(text.trim()), 350)
    return () => clearTimeout(timer)
  }, [text])
  return (
    <label className="field grow">
      <span>{label}</span>
      <input type="search" value={text} maxLength={100} onChange={(e) => setText(e.target.value)} />
    </label>
  )
}

/** Mot de passe que l'administrateur choisit pour quelqu'un d'autre : visible, avec une proposition solide. */
export function NewPassword({ value, onChange, min }) {
  const suggest = () => {
    const letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'
    onChange(Array.from(crypto.getRandomValues(new Uint32Array(14)), (n) => letters[n % letters.length]).join(''))
  }
  return (
    <div className="inline">
      <label className="field grow"><span>Mot de passe ({min} caractères ou plus)</span><input value={value} onChange={(e) => onChange(e.target.value)} required minLength={min} maxLength={72} autoComplete="off" autoCapitalize="none" spellCheck="false" /></label>
      <button type="button" className="ghost" onClick={suggest}>En proposer un</button>
    </div>
  )
}
