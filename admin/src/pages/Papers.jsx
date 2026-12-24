import { Pencil, Plus } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api'
import { date, examHours, examParts, number } from '../labels'
import { FormModal, Listing, Modal, Select, Tag, useApi, useFilters, useToast } from '../ui'

const tabs = { submitted: 'À corriger', graded: 'Corrigées', exams: 'Examens en duel' }

/** Copies de l'examen « Créer un site web », à noter sur 20. */
export default function Papers() {
  const [tab, setTab] = useState('submitted')
  return (
    <>
      <div className="tabs">{Object.entries(tabs).map(([id, label]) => <button key={id} type="button" aria-pressed={tab === id} onClick={() => setTab(id)}>{label}</button>)}</div>
      {tab === 'exams' ? <Exams /> : <PaperList key={tab} status={tab} />}
    </>
  )
}

function PaperList({ status }) {
  const [filters, setFilters] = useFilters({ status })
  const state = useApi('admin/papers', filters)
  const [open, setOpen] = useState(null)
  const toast = useToast()
  const graded = status === 'graded'
  return (
    <>
      <Listing state={state} items={state.data?.papers ?? []} empty={graded ? 'Aucune copie corrigée.' : 'Aucune copie à corriger.'} onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Joueur</th><th>Examen</th><th>Envoyée le</th>{graded && <th className="num">Note</th>}<th>Actions</th></tr></thead>
        <tbody>
          {state.data?.papers.map((p) => (
            <tr key={p.id}>
              <td><b>{p.username}</b></td><td>{p.title}{p.group && <small>Examen en duel</small>}</td><td>{date(p.submitted_at, true)}</td>
              {graded && <td className="num">{number(p.score)} / 20</td>}
              <td><button type="button" className={graded ? 'ghost' : ''} aria-label={`${graded ? 'Revoir' : 'Corriger'} la copie de ${p.username}`} onClick={() => setOpen(p.id)}>{graded ? 'Revoir' : 'Corriger'}</button></td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {open && <Paper id={open} onClose={() => setOpen(null)} onSaved={() => { setOpen(null); toast('Note enregistrée. Le joueur la verra dans le jeu.'); state.reload() }} />}
    </>
  )
}

function Paper({ id, onClose, onSaved }) {
  const { data, error } = useApi(`admin/papers/${id}`)
  if (!data) return <Modal title="Copie" onClose={onClose}><p>{error ?? 'Chargement…'}</p></Modal>
  return <Marking paper={data.paper} onClose={onClose} onSaved={onSaved} />
}

function Marking({ paper, onClose, onSaved }) {
  const [marks, setMarks] = useState(() => Object.fromEntries(paper.questions.map((q) => [q.id, q.mark ?? (q.answer ? '' : 0)])))
  const [comment, setComment] = useState(paper.comment ?? '')
  const total = Object.values(marks).reduce((sum, m) => sum + (Number(m) || 0), 0)
  const save = async () => {
    await api(`admin/papers/${paper.id}/grade`, { method: 'POST', body: { marks: Object.fromEntries(Object.entries(marks).map(([k, v]) => [k, Number(v)])), comment } })
    onSaved()
  }
  return (
    <FormModal title={`Copie de ${paper.username}`} onClose={onClose} onSave={save} action="Enregistrer la note">
      <p className="muted">{paper.title}, envoyée le {date(paper.submitted_at, true)}</p>
      {paper.questions.map((q, i) => (
        <section className="answer" key={q.id}>
          <h3>{i + 1}. {examParts[q.part]}</h3>
          <p className="statement">{q.text}</p>
          <b>Sa réponse</b>
          {q.answer ? <pre>{q.answer}</pre> : <p className="muted">Pas de réponse.</p>}
          <details><summary>Voir le corrigé</summary><p>{q.guide}</p></details>
          <label className="field mark"><span>Note sur {q.points}</span><input type="number" required min="0" max={q.points} step="0.5" value={marks[q.id]} onChange={(e) => setMarks({ ...marks, [q.id]: e.target.value })} /></label>
        </section>
      ))}
      <label className="field"><span>Commentaire pour le joueur</span><textarea rows="3" maxLength={1000} value={comment} onChange={(e) => setComment(e.target.value)} /></label>
      <p className="secret">Total : <b>{number(total)} / 20</b></p>
    </FormModal>
  )
}

function Exams() {
  const [filters, setFilters] = useFilters({})
  const state = useApi('admin/exams', filters)
  const [creating, setCreating] = useState(false)
  const [editing, setEditing] = useState(null)
  const [form, setForm] = useState({ name: '', hours: '72' })
  const toast = useToast()
  const create = async () => {
    const { exam } = await api('admin/exams', { method: 'POST', body: { name: form.name, hours: Number(form.hours) } })
    setCreating(false)
    setForm({ name: '', hours: '72' })
    toast(`Examen créé. Code à donner aux joueurs : ${exam.code}`)
    state.reload()
  }
  const rename = async () => {
    await api(`admin/exams/${editing.id}`, { method: 'PATCH', body: { name: editing.name } })
    setEditing(null)
    toast('Examen renommé.')
    state.reload()
  }
  return (
    <>
      <div className="filters"><button type="button" onClick={() => setCreating(true)}><Plus /> Nouvel examen</button></div>
      <Listing state={state} items={state.data?.exams ?? []} empty="Aucun examen en duel." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Nom</th><th>Créé par</th><th>Code</th><th className="num">Joueurs</th><th>Fin</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.exams.map((e) => (
            <tr key={e.id}><td className="wide"><b>{e.name}</b></td><td>{e.creator ?? 'Compte supprimé'}</td><td><code>{e.code}</code></td><td className="num">{e.players}</td><td>{date(e.ends_at, true)}</td><td><Tag tone={e.open ? 'on' : ''}>{e.open ? 'Ouvert' : 'Terminé'}</Tag></td><td><button type="button" className="ghost" aria-label={`Renommer ${e.name}`} onClick={() => setEditing({ id: e.id, name: e.name })}><Pencil /> Renommer</button></td></tr>
          ))}
        </tbody>
      </Listing>
      {editing && (
        <FormModal title="Renommer l'examen" onClose={() => setEditing(null)} onSave={rename}>
          <label className="field"><span>Nom</span><input required minLength={3} maxLength={40} value={editing.name} onChange={(e) => setEditing({ ...editing, name: e.target.value })} /></label>
        </FormModal>
      )}
      {creating && (
        <FormModal title="Nouvel examen en duel" onClose={() => setCreating(false)} onSave={create} action="Créer">
          <label className="field"><span>Nom</span><input required minLength={3} maxLength={40} value={form.name} onChange={(e) => setForm({ ...form, name: e.target.value })} /></label>
          <Select label="Durée" options={examHours} value={form.hours} onChange={(e) => setForm({ ...form, hours: e.target.value })} />
          <p className="muted">Tout le monde reçoit le même sujet de 5 questions. Tu recevras un code à partager avec les joueurs Expert.</p>
        </FormModal>
      )}
    </>
  )
}
