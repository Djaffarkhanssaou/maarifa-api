import { Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api'
import { lessonThemes, spaces } from '../labels'
import { Confirm, FormModal, Listing, Select, Tag, useAction, useApi, useFilters, useToast } from '../ui'

export default function Lessons() {
  const [filters, setFilters] = useFilters({ theme: '' })
  const state = useApi('admin/lessons', filters)
  const [editing, setEditing] = useState(null)
  const [deleting, setDeleting] = useState(null)
  const toast = useToast()
  const run = useAction(state.reload)

  return (
    <>
      <div className="filters">
        <Select label="Thème" all="Tous" options={lessonThemes} value={filters.theme} onChange={(e) => setFilters({ theme: e.target.value })} />
        <button type="button" onClick={() => setEditing({})}><Plus /> Nouvelle leçon</button>
      </div>
      <Listing state={state} items={state.data?.lessons ?? []} empty="Aucune leçon." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Titre</th><th>Thème</th><th>Espace</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.lessons.map((l) => (
            <tr key={l.id}>
              <td className="wide"><b>{l.title}</b><small>{l.body.length > 110 ? `${l.body.slice(0, 110)}…` : l.body}</small></td>
              <td>{lessonThemes[l.theme] ?? l.theme}</td><td>{spaces[l.space] ?? 'Tous'}</td>
              <td><Tag tone={l.is_active ? 'on' : ''}>{l.is_active ? 'Visible' : 'Masquée'}</Tag></td>
              <td className="actions">
                <button type="button" className="icon" aria-label={`Modifier : ${l.title}`} title="Modifier" onClick={() => setEditing(l)}><Pencil /></button>
                {!l.code && <button type="button" className="icon" aria-label={`Supprimer : ${l.title}`} title="Supprimer" onClick={() => setDeleting(l)}><Trash2 /></button>}
              </td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {editing && <LessonForm lesson={editing} onClose={() => setEditing(null)} onSaved={() => { setEditing(null); toast('Leçon enregistrée.'); state.reload() }} />}
      {deleting && <Confirm title="Supprimer cette leçon ?" text={`« ${deleting.title} » sera supprimée définitivement.`} action="Supprimer" onClose={() => setDeleting(null)} onConfirm={() => run(`admin/lessons/${deleting.id}`, { method: 'DELETE' }, 'Leçon supprimée.')} />}
    </>
  )
}

function LessonForm({ lesson, onClose, onSaved }) {
  const [form, setForm] = useState({ theme: 'comores', title: '', body: '', is_active: true, ...lesson, space: lesson.space ?? '', points: (lesson.points ?? []).join('\n') })
  const bind = (name) => ({ value: form[name], onChange: (e) => setForm({ ...form, [name]: e.target.value }) })
  const save = async () => {
    const { theme, title, body, is_active, space, points } = form
    await api(lesson.id ? `admin/lessons/${lesson.id}` : 'admin/lessons', {
      method: lesson.id ? 'PUT' : 'POST',
      body: { theme, title, body, is_active, space: space || null, points: points.split('\n').map((p) => p.trim()).filter(Boolean) },
    })
    onSaved()
  }
  return (
    <FormModal title={lesson.id ? 'Modifier la leçon' : 'Nouvelle leçon'} onClose={onClose} onSave={save}>
      <div className="grid"><Select label="Thème" options={lessonThemes} {...bind('theme')} /><Select label="Espace" all="Tous" options={spaces} {...bind('space')} /></div>
      <label className="field"><span>Titre</span><input required maxLength={80} {...bind('title')} /></label>
      <label className="field"><span>Texte</span><textarea rows="7" required maxLength={3000} {...bind('body')} /></label>
      <label className="field"><span>À retenir</span><textarea rows="4" required {...bind('points')} /><small>Un point par ligne, 6 au maximum.</small></label>
      <label className="check"><input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Visible dans le jeu</label>
    </FormModal>
  )
}
