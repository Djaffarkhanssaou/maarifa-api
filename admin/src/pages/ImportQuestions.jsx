import { useState } from 'react'
import { api } from '../api'
import { Modal } from '../ui'

/** Le fichier est d'abord vérifié en entier ; rien n'est enregistré tant qu'il reste une erreur. */
export default function ImportQuestions({ onClose, onSaved }) {
  const [file, setFile] = useState(null)
  const [report, setReport] = useState(null)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const send = async (chosen, check) => {
    const body = new FormData()
    body.append('file', chosen)
    body.append('check', check ? '1' : '0')
    setBusy(true)
    setError('')
    try {
      const result = await api('admin/questions/import', { method: 'POST', body })
      if (result.saved) return onSaved(`${result.created} question(s) ajoutée(s), ${result.updated} modifiée(s).`)
      setReport(result)
    } catch (e) {
      setReport(null)
      setError(e.message)
    }
    setBusy(false)
  }
  const choose = (e) => {
    const chosen = e.target.files[0]
    setFile(chosen)
    setReport(null)
    if (chosen) send(chosen, true)
  }
  const ready = report && !report.error_count && report.created + report.updated > 0

  return (
    <Modal title="Importer des questions" onClose={onClose}>
      <p>Clique d'abord sur « Exporter pour Excel » pour obtenir un modèle. Ajoute tes lignes en laissant la case <b>code</b> vide, puis enregistre au format <b>CSV UTF-8</b>.</p>
      <p className="muted">Une ligne avec un code met à jour la question existante. Mets toujours la bonne réponse dans la colonne « bonne_reponse ».</p>
      <label className="field"><span>Fichier CSV</span><input type="file" accept=".csv,.txt" disabled={busy} onChange={choose} /></label>
      {busy && <p>Vérification du fichier…</p>}
      {error && <p role="alert" className="error">{error}</p>}
      {report && (
        <>
          <p className="secret">{report.rows} ligne(s) lue(s) : {report.created} à ajouter, {report.updated} à modifier, {report.unchanged} inchangée(s), {report.error_count} en erreur.</p>
          {report.error_count > 0 && (
            <>
              <p className="error">Corrige ces lignes dans Excel, puis choisis à nouveau le fichier. Rien n'a été enregistré.</p>
              <div className="table"><table>
                <thead><tr><th className="num">Ligne</th><th>Question</th><th>Problème</th></tr></thead>
                <tbody>{report.errors.map((e) => <tr key={e.line}><td className="num">{e.line}</td><td>{e.text}</td><td>{e.message}</td></tr>)}</tbody>
              </table></div>
            </>
          )}
        </>
      )}
      <footer>
        <button type="button" className="ghost" onClick={onClose}>Annuler</button>
        <button type="button" disabled={!ready || busy} onClick={() => send(file, false)}>Importer</button>
      </footer>
    </Modal>
  )
}
