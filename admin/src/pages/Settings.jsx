import { useEffect, useState } from 'react'
import { api } from '../api'
import { avatars, games, spaces } from '../labels'
import { useApi, useToast } from '../ui'

const toForm = (s) => ({ ...s, banned_words: s.banned_words.join('\n') })
const words = (text) => [...new Set(text.split(/[\n,;]+/).map((w) => w.trim().toLowerCase()).filter(Boolean))]

export default function Settings() {
  const { data, error, reload } = useApi('admin/settings')
  const [form, setForm] = useState(null)
  const [problem, setProblem] = useState('')
  const [busy, setBusy] = useState(false)
  const toast = useToast()
  useEffect(() => { if (data) setForm(toForm(data.settings)) }, [data])

  if (error) return <div className="notice"><p>{error}</p><button type="button" onClick={reload}>Réessayer</button></div>
  if (!form) return <p className="notice">Chargement…</p>

  const set = (changes) => setForm((f) => ({ ...f, ...changes }))
  const amount = (label, value, onChange, min, max, usual) => (
    <label className="field" key={label}><span>{label}</span><input type="number" required min={min} max={max} value={value} onChange={(e) => onChange(e.target.value)} /><small>D'origine : {usual}</small></label>
  )
  const simple = (key, label, min, max) => amount(label, form[key], (v) => set({ [key]: v }), min, max, data.defaults[key])
  const nested = (group, key, label, min, max) => amount(label, form[group][key], (v) => set({ [group]: { ...form[group], [key]: v } }), min, max, data.defaults[group][key])
  const toggle = (game) => set({ disabled_games: form.disabled_games.includes(game) ? form.disabled_games.filter((g) => g !== game) : [...form.disabled_games, game] })

  const save = async (event) => {
    event.preventDefault()
    setBusy(true)
    setProblem('')
    try {
      const { settings } = await api('admin/settings', { method: 'PUT', body: { ...form, banned_words: words(form.banned_words) } })
      setForm(toForm(settings))
      toast('Réglages enregistrés.')
    } catch (e) {
      setProblem(e.message)
    }
    setBusy(false)
  }

  return (
    <form onSubmit={save}>
      <p className="muted">Les joueurs reçoivent ces réglages à la prochaine ouverture du jeu avec Internet.</p>
      <section className="card">
        <h2>Contact</h2>
        <p className="muted">Affiché aux joueurs, sur la page de confidentialité et dans le jeu. Utilise la même adresse que sur Google Play.</p>
        <label className="field"><span>E-mail de contact public</span><input type="email" maxLength={100} value={form.contact_email ?? ''} onChange={(e) => set({ contact_email: e.target.value })} /></label>
      </section>
      <section className="card">
        <h2>Jeux disponibles</h2>
        <p className="muted">Décoche un jeu pour le mettre en pause : il disparaît de l'accueil.</p>
        <div className="switches">
          {Object.entries(games).map(([id, label]) => <label className="check" key={id}><input type="checkbox" checked={!form.disabled_games.includes(id)} onChange={() => toggle(id)} /> {label}</label>)}
        </div>
      </section>
      <section className="card">
        <h2>Temps par question, en secondes</h2>
        <div className="grid">
          {Object.entries(spaces).map(([id, label]) => nested('seconds', id, `Solo ${label}`, 10, 120))}
          {simple('seconds_per_question', 'Duels, défis et tournois', 10, 60)}
        </div>
      </section>
      <section className="card">
        <h2>Points et pièces</h2>
        <div className="grid">
          {simple('xp_per_correct', 'XP par bonne réponse', 1, 100)}
          {simple('xp_perfect_bonus', 'Bonus XP sans faute', 0, 500)}
          {simple('coins_per_correct', 'Pièces par bonne réponse', 0, 50)}
          {simple('duel_win_xp', 'XP pour un duel gagné', 0, 500)}
          {simple('duel_win_coins', 'Pièces pour un duel gagné', 0, 500)}
        </div>
      </section>
      <section className="card">
        <h2>Prix des avatars, en pièces</h2>
        <div className="grid">{Object.entries(avatars).map(([id, label]) => nested('shop', id, label, 1, 100000))}</div>
      </section>
      <section className="card">
        <h2>Mots interdits</h2>
        <p className="muted">Refusés dans les pseudos et les noms de tournoi, même écrits avec des chiffres (« m3rde »). Un mot par ligne.</p>
        <label className="field"><span>Liste</span><textarea rows="8" value={form.banned_words} onChange={(e) => set({ banned_words: e.target.value })} /></label>
      </section>
      <div className="savebar">
        <button disabled={busy}>{busy ? 'Enregistrement…' : 'Enregistrer les réglages'}</button>
        <button type="button" className="ghost" onClick={() => setForm({ ...toForm(data.defaults), contact_email: form.contact_email })}>Remettre les valeurs d'origine</button>
        {problem && <p role="alert" className="error">{problem}</p>}
      </div>
    </form>
  )
}
