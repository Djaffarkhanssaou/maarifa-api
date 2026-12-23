import { useState } from 'react'
import { date, reasons, spaces } from '../labels'
import { Listing, useAction, useApi, useFilters, useToast } from '../ui'
import QuestionForm from './QuestionForm'

export default function Reports({ me }) {
  const [filters, setFilters] = useFilters({})
  const state = useApi('admin/reports', filters)
  const [editing, setEditing] = useState(null)
  const toast = useToast()
  const run = useAction(state.reload)
  const resolve = (id, done = 'Signalement classé.') => run(`admin/reports/${id}/resolve`, { method: 'POST' }, done)

  return (
    <>
      <p className="muted">Les joueurs signalent une question depuis le jeu, avec le bouton « Signaler une erreur ».</p>
      <Listing state={state} items={state.data?.reports ?? []} empty="Aucune question signalée." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Question</th><th>Espace</th><th>Motifs</th><th>Dernier signalement</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.reports.map(({ question: q, reasons: found, last }) => (
            <tr key={q.id}>
              <td className="wide">{q.text}<small>Réponse : {q.options[q.correct_index]}</small></td>
              <td>{spaces[q.space]}</td>
              <td>{Object.entries(found).map(([reason, n]) => <div key={reason}>{reasons[reason]} ({n})</div>)}</td>
              <td>{date(last, true)}</td>
              <td className="actions">
                {me.may('questions') && <button type="button" className="ghost" aria-label={`Corriger : ${q.text}`} onClick={() => setEditing(q)}>Corriger</button>}
                <button type="button" className="ghost" aria-label={`Classer : ${q.text}`} onClick={() => resolve(q.id)}>Classer</button>
              </td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {editing && <QuestionForm question={editing} onClose={() => setEditing(null)} onSaved={(text) => { const { id } = editing; setEditing(null); toast(text); resolve(id, 'Question corrigée et signalement classé.') }} />}
    </>
  )
}
