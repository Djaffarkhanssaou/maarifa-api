import { Gem } from 'lucide-react'
import { useState } from 'react'
import { api, session } from '../api'

export default function Login({ message, onLogin }) {
  const [error, setError] = useState(message)
  const [busy, setBusy] = useState(false)

  const submit = async (event) => {
    event.preventDefault()
    const form = Object.fromEntries(new FormData(event.currentTarget))
    setBusy(true)
    setError('')
    try {
      const { token } = await api('auth/login', { method: 'POST', body: { ...form, admin: true } })
      session.token = token
      onLogin(await api('admin/me'))
    } catch (e) {
      if (session.token) {
        await api('auth/logout', { method: 'POST' }).catch(() => {})
        session.token = null
      }
      setError(e.message)
      setBusy(false)
    }
  }

  return (
    <div className="login">
      <form onSubmit={submit}>
        <strong className="brand"><Gem /> MAARIFA</strong>
        <h1>Administration</h1>
        <label className="field"><span>Pseudo ou e-mail</span><input name="login" autoComplete="username" required autoFocus /></label>
        <label className="field"><span>Mot de passe</span><input name="password" type="password" autoComplete="current-password" required /></label>
        {error && <p role="alert" className="error">{error}</p>}
        <small>Mot de passe oublié ? Demande à un administrateur de t'en donner un nouveau.</small>
        <button disabled={busy}>{busy ? 'Connexion…' : 'Se connecter'}</button>
      </form>
    </div>
  )
}
