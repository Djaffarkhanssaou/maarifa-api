import { Download, Pencil, Plus, Trash2, Upload } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api'
import { categories, kinds, levels, spaces, success } from '../labels'
import { Confirm, Listing, Search, Select, Tag, useApi, useFilters, useToast } from '../ui'
import ImportQuestions from './ImportQuestions'
import QuestionForm from './QuestionForm'

export default function Questions({ params }) {
  const [filters, setFilters] = useFilters({ search: '', space: '', kind: '', category: '', difficulty: '', active: '', sort: '' })
  const state = useApi('admin/questions', filters)
  const [editing, setEditing] = useState(params.nouveau ? {} : null)
  const [importing, setImporting] = useState(false)
  const [deleting, setDeleting] = useState(null)
  const toast = useToast()
  const bind = (name) => ({ value: filters[name], onChange: (e) => setFilters({ [name]: e.target.value }) })

  const run = async (action, done) => {
    try {
      await action()
      toast(done)
      state.reload()
    } catch (e) {
      toast(e.message, true)
    }
  }
  const download = async () => {
    try {
      const link = document.createElement('a')
      link.href = URL.createObjectURL(await api('admin/questions/export', { query: filters, file: true }))
      link.download = 'questions-maarifa.csv'
      link.click()
      setTimeout(() => URL.revokeObjectURL(link.href), 10000)
    } catch (e) {
      toast(e.message, true)
    }
  }
  const toggle = (q) => run(
    () => api(`admin/questions/${q.id}`, { method: 'PUT', body: { is_active: !q.is_active } }),
    q.is_active ? 'Question désactivée.' : 'Question réactivée.',
  )

  return (
    <>
      <div className="filters">
        <Search label="Rechercher un texte" onSearch={(search) => setFilters({ search })} />
        <Select label="Espace" all="Tous" options={spaces} {...bind('space')} />
        <Select label="Type" all="Tous" options={kinds} {...bind('kind')} />
        <Select label="Thème" all="Tous" options={categories} {...bind('category')} />
        <Select label="Niveau" all="Tous" options={levels} {...bind('difficulty')} />
        <Select label="État" all="Tous" options={{ 1: 'Actives', 0: 'Désactivées' }} {...bind('active')} />
        <Select label="Trier" options={{ '': 'Les plus récentes', hardest: 'Les plus ratées', easiest: 'Les plus réussies' }} {...bind('sort')} />
      </div>
      <div className="toolbar">
        <button type="button" onClick={() => setEditing({})}><Plus /> Nouvelle question</button>
        <button type="button" className="ghost" onClick={() => setImporting(true)}><Upload /> Importer</button>
        <button type="button" className="ghost" onClick={download}><Download /> Exporter pour Excel</button>
      </div>
      <Listing state={state} items={state.data?.questions ?? []} empty={filters.sort ? 'Pas encore assez de réponses pour ce tri : il en faut cinq par question, en duel, défi ou tournoi.' : 'Aucune question ne correspond à ces filtres.'} onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Question</th><th>Espace</th><th>Type</th><th>Thème</th><th>Niveau</th><th className="num">Réussite</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.questions.map((q) => (
            <tr key={q.id}>
              <td className="wide">{q.text}<small>Réponse : {q.options[q.correct_index]}</small></td>
              <td>{spaces[q.space]}</td><td>{kinds[q.kind]}</td><td>{categories[q.category] ?? q.category}</td><td>{levels[q.difficulty]}</td>
              <td className="num">{success(q) ? <>{success(q).rate} %{success(q).note && <small>{success(q).note}</small>}</> : '—'}</td>
              <td><Tag tone={q.is_active ? 'on' : ''}>{q.is_active ? 'Active' : 'Désactivée'}</Tag></td>
              <td className="actions">
                <button type="button" className="icon" aria-label={`Modifier : ${q.text}`} title="Modifier" onClick={() => setEditing(q)}><Pencil /></button>
                <button type="button" className="ghost" onClick={() => toggle(q)}>{q.is_active ? 'Désactiver' : 'Réactiver'}</button>
                {!q.code && <button type="button" className="icon" aria-label={`Supprimer : ${q.text}`} title="Supprimer" onClick={() => setDeleting(q)}><Trash2 /></button>}
              </td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {editing && <QuestionForm question={editing} onClose={() => setEditing(null)} onSaved={(text) => { setEditing(null); toast(text); state.reload() }} />}
      {importing && <ImportQuestions onClose={() => setImporting(false)} onSaved={(text) => { setImporting(false); toast(text); state.reload() }} />}
      {deleting && (
        <Confirm
          title="Supprimer cette question ?" text={`« ${deleting.text} » sera supprimée définitivement.`} action="Supprimer"
          onClose={() => setDeleting(null)}
          onConfirm={() => run(() => api(`admin/questions/${deleting.id}`, { method: 'DELETE' }), 'Question supprimée.')}
        />
      )}
    </>
  )
}
