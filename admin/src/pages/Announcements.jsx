import { Pencil, Plus, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api'
import { date, spaces } from '../labels'
import { Confirm, FormModal, Listing, Select, Tag, useAction, useApi, useFilters, useToast } from '../ui'

export default function Announcements({ params }) {
  const [filters, setFilters] = useFilters({})
  const state = useApi('admin/announcements', filters)
  const [editing, setEditing] = useState(params.nouveau ? {} : null)
  const [deleting, setDeleting] = useState(null)
  const toast = useToast()
  const run = useAction(state.reload)

  return (
    <>
      <p className="muted">Une annonce s'affiche sur l'accueil du jeu, à la prochaine ouverture de l'application avec Internet.</p>
      <div className="toolbar"><button type="button" onClick={() => setEditing({})}><Plus /> Nouvelle annonce</button></div>
      <Listing state={state} items={state.data?.announcements ?? []} empty="Aucune annonce pour le moment." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Annonce</th><th>Espace</th><th>Dernier jour</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.announcements.map((a) => (
            <tr key={a.id}>
              <td className="wide"><b>{a.title}</b><small>{a.body}</small></td>
              <td>{spaces[a.space] ?? 'Tous'}</td><td>{a.ends_on ? date(`${a.ends_on}T12:00`) : 'Sans fin'}</td>
              <td><Tag tone={a.visible ? 'on' : ''}>{a.visible ? 'Affichée' : a.is_active ? 'Terminée' : 'Masquée'}</Tag></td>
              <td className="actions">
                <button type="button" className="icon" aria-label={`Modifier : ${a.title}`} title="Modifier" onClick={() => setEditing(a)}><Pencil /></button>
                <button type="button" className="icon" aria-label={`Supprimer : ${a.title}`} title="Supprimer" onClick={() => setDeleting(a)}><Trash2 /></button>
              </td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {editing && <AnnouncementForm item={editing} onClose={() => setEditing(null)} onSaved={() => { setEditing(null); toast('Annonce enregistrée.'); state.reload() }} />}
      {deleting && <Confirm title="Supprimer cette annonce ?" text={`« ${deleting.title} » sera supprimée définitivement.`} action="Supprimer" onClose={() => setDeleting(null)} onConfirm={() => run(`admin/announcements/${deleting.id}`, { method: 'DELETE' }, 'Annonce supprimée.')} />}
    </>
  )
}

function AnnouncementForm({ item, onClose, onSaved }) {
  const [form, setForm] = useState({ title: '', body: '', is_active: true, ...item, space: item.space ?? '', ends_on: item.ends_on ?? '' })
  const bind = (name) => ({ value: form[name], onChange: (e) => setForm({ ...form, [name]: e.target.value }) })
  const save = async () => {
    const { title, body, is_active, space, ends_on } = form
    await api(item.id ? `admin/announcements/${item.id}` : 'admin/announcements', {
      method: item.id ? 'PUT' : 'POST', body: { title, body, is_active, space: space || null, ends_on: ends_on || null },
    })
    onSaved()
  }
  return (
    <FormModal title={item.id ? "Modifier l'annonce" : 'Nouvelle annonce'} onClose={onClose} onSave={save}>
      <label className="field"><span>Titre</span><input required maxLength={60} {...bind('title')} /></label>
      <label className="field"><span>Message</span><textarea rows="3" required maxLength={300} {...bind('body')} /></label>
      <div className="grid">
        <Select label="Espace" all="Tous" options={spaces} {...bind('space')} />
        <label className="field"><span>Dernier jour (facultatif)</span><input type="date" {...bind('ends_on')} /></label>
      </div>
      <label className="check"><input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} /> Afficher dans le jeu</label>
    </FormModal>
  )
}
