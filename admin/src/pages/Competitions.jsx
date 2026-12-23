import { Plus } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api'
import { date, duelStatus, spaces } from '../labels'
import { Confirm, Listing, Modal, Select, Tag, useApi, useFilters, useToast } from '../ui'

const tabs = { tournament: 'Tournois', daily: 'Défis du jour', duels: 'Duels' }

export default function Competitions({ params }) {
  const [tab, setTab] = useState('tournament')
  return (
    <>
      <div className="tabs">{Object.entries(tabs).map(([id, label]) => <button key={id} type="button" aria-pressed={tab === id} onClick={() => setTab(id)}>{label}</button>)}</div>
      {tab === 'duels' ? <Duels /> : <Challenges key={tab} type={tab} create={params.nouveau} />}
    </>
  )
}

function SpaceFilter({ filters, setFilters }) {
  return <Select label="Espace" all="Tous" options={spaces} value={filters.space} onChange={(e) => setFilters({ space: e.target.value })} />
}

function Challenges({ type, create }) {
  const [filters, setFilters] = useFilters({ space: '', type })
  const state = useApi('admin/challenges', filters)
  const [open, setOpen] = useState(null)
  const [creating, setCreating] = useState(Boolean(create) && type === 'tournament')
  const cup = type === 'tournament'
  return (
    <>
      <div className="filters">
        <SpaceFilter {...{ filters, setFilters }} />
        {cup && <button type="button" onClick={() => setCreating(true)}><Plus /> Nouveau tournoi</button>}
      </div>
      <Listing state={state} items={state.data?.challenges ?? []} empty={cup ? 'Aucun tournoi pour le moment.' : 'Aucun défi joué pour le moment.'} onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Nom</th>{cup && <th>Code</th>}<th>Espace</th><th className="num">Joueurs</th><th>Fin</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.challenges.map((c) => (
            <tr key={c.id}>
              <td className="wide"><b>{c.name}</b>{c.creator && <small>Créé par {c.creator}</small>}</td>
              {cup && <td><code>{c.code}</code></td>}
              <td>{spaces[c.space]}</td><td className="num">{c.players}</td><td>{date(c.ends_at, true)}</td>
              <td><Tag tone={c.open ? 'on' : ''}>{c.open ? 'Ouvert' : 'Terminé'}</Tag></td>
              <td><button type="button" className="ghost" aria-label={`Voir ${c.name}`} onClick={() => setOpen(c.id)}>Voir</button></td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {open && <Challenge id={open} onClose={() => setOpen(null)} onChanged={state.reload} />}
      {creating && <NewTournament onClose={() => setCreating(false)} onCreated={(id) => { setCreating(false); setOpen(id); state.reload() }} />}
    </>
  )
}

function Challenge({ id, onClose, onChanged }) {
  const { data, error, reload } = useApi(`admin/challenges/${id}`)
  const [closing, setClosing] = useState(false)
  const toast = useToast()
  if (!data) return <Modal title="Épreuve" onClose={onClose}><p>{error ?? 'Chargement…'}</p></Modal>

  const { challenge: c, entries } = data
  const run = async (path, options, done) => {
    try {
      await api(`admin/challenges/${id}${path}`, options)
      toast(done)
      reload()
      onChanged()
    } catch (e) {
      toast(e.message, true)
    }
  }
  const rename = (event) => {
    event.preventDefault()
    run('', { method: 'PATCH', body: { name: new FormData(event.currentTarget).get('name') } }, 'Tournoi renommé.')
  }
  return (
    <Modal title={c.name} onClose={onClose}>
      {c.type === 'tournament' && (
        <>
          <p className="secret">Code à donner aux joueurs {spaces[c.space]} : <code>{c.code}</code></p>
          <form className="inline" onSubmit={rename}>
            <label className="field grow"><span>Nom</span><input name="name" defaultValue={c.name} required minLength={3} maxLength={40} /></label>
            <button className="ghost">Renommer</button>
            {c.open && <button type="button" className="ghost" onClick={() => setClosing(true)}>Terminer maintenant</button>}
          </form>
        </>
      )}
      <h3>Classement</h3>
      {entries.length ? (
        <div className="table"><table>
          <thead><tr><th className="num">Rang</th><th>Joueur</th><th className="num">Points</th><th className="num">Temps</th></tr></thead>
          <tbody>{entries.map((e, i) => (
            <tr key={e.username}><td className="num">{e.done ? i + 1 : '—'}</td><td>{e.username}</td><td className="num">{e.done ? `${e.points} / ${c.total}` : 'Pas terminé'}</td><td className="num">{Math.round(e.time_ms / 1000)} s</td></tr>
          ))}</tbody>
        </table></div>
      ) : <p className="muted">Personne n'a encore rejoint.</p>}
      {closing && <Confirm title="Terminer ce tournoi ?" text="Les joueurs ne pourront plus y participer. Le classement reste visible." action="Terminer" onClose={() => setClosing(false)} onConfirm={() => run('/close', { method: 'POST' }, 'Tournoi terminé.')} />}
    </Modal>
  )
}

function NewTournament({ onClose, onCreated }) {
  const [error, setError] = useState('')
  const submit = async (event) => {
    event.preventDefault()
    try {
      const { challenge } = await api('admin/challenges', { method: 'POST', body: Object.fromEntries(new FormData(event.currentTarget)) })
      onCreated(challenge.id)
    } catch (e) {
      setError(e.message)
    }
  }
  return (
    <Modal title="Nouveau tournoi" onClose={onClose}>
      <form onSubmit={submit}>
        <label className="field"><span>Nom</span><input name="name" required minLength={3} maxLength={40} /></label>
        <div className="grid">
          <Select label="Espace" name="space" options={spaces} />
          <label className="field"><span>Durée en jours</span><input name="days" type="number" min="1" max="30" defaultValue="7" required /></label>
        </div>
        <p className="muted">15 questions sont tirées au sort dans cet espace. Tu recevras un code à partager.</p>
        {error && <p role="alert" className="error">{error}</p>}
        <footer><button type="button" className="ghost" onClick={onClose}>Annuler</button><button>Créer</button></footer>
      </form>
    </Modal>
  )
}

function Duels() {
  const [filters, setFilters] = useFilters({ space: '' })
  const state = useApi('admin/duels', filters)
  return (
    <>
      <div className="filters"><SpaceFilter {...{ filters, setFilters }} /></div>
      <Listing state={state} items={state.data?.duels ?? []} empty="Aucun duel pour le moment." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Joueurs</th><th>Jeu</th><th>Espace</th><th>État</th><th>Date</th></tr></thead>
        <tbody>
          {state.data?.duels.map((d) => (
            <tr key={d.id}>
              <td className="wide">{d.players.map((p) => <div key={p.username}>{p.winner ? <b>{p.username} (gagnant)</b> : p.username} : {p.points}</div>)}</td>
              <td>{d.variant === 'brains' ? 'Duel des cerveaux' : 'Duel MAARIFA'}</td><td>{spaces[d.space]}</td>
              <td><Tag tone={d.status === 'playing' ? 'on' : ''}>{duelStatus[d.status] ?? d.status}</Tag></td><td>{date(d.created_at, true)}</td>
            </tr>
          ))}
        </tbody>
      </Listing>
    </>
  )
}
