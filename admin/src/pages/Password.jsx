import { useState } from 'react'
import { api } from '../api'
import { Modal, useToast } from '../ui'

/** Changer son propre mot de passe. */
export default function Password({ onClose }) {
  const toast = useToast()
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const submit = async (event) => {
    event.preventDefault()
    const { current, password, again } = Object.fromEntries(new FormData(event.currentTarget))
    if (password !== again) return setError('Les deux nouveaux mots de passe sont différents.')
    setBusy(true)
    setError('')
    try {
      toast((await api('me/password', { method: 'POST', body: { current, password } })).message)
      onClose()
    } catch (e) {
      setError(e.message)
      setBusy(false)
    }
  }

  return (
    <Modal title="Changer mon mot de passe" onClose={onClose}>
      <form onSubmit={submit}>
        <label className="field"><span>Mot de passe actuel</span><input name="current" type="password" autoComplete="current-password" required /></label>
        <label className="field"><span>Nouveau mot de passe (12 caractères ou plus)</span><input name="password" type="password" autoComplete="new-password" minLength={12} maxLength={72} required /></label>
        <label className="field"><span>Encore une fois</span><input name="again" type="password" autoComplete="new-password" required /></label>
        {error && <p role="alert" className="error">{error}</p>}
        <footer>
          <button type="button" className="ghost" onClick={onClose}>Annuler</button>
          <button disabled={busy}>Changer</button>
        </footer>
      </form>
    </Modal>
  )
}
