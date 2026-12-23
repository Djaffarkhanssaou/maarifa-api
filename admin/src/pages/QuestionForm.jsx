import { useState } from 'react'
import { api } from '../api'
import { categories, kinds, levels, spaces, success } from '../labels'
import { Modal, Select } from '../ui'

const optionsFor = (kind, old = []) => {
  if (kind === 'truefalse') return ['Vrai', 'Faux']
  return Array.from({ length: kind === 'word' ? 1 : 4 }, (_, i) => (['Vrai', 'Faux'].includes(old[i]) ? '' : old[i] ?? ''))
}
const usesHints = (kind) => kind === 'whoami' || kind === 'word'

export default function QuestionForm({ question, onClose, onSaved }) {
  const [form, setForm] = useState({
    kind: 'quiz', space: 'kids', category: 'sciences', difficulty: 'debutant', text: '', correct_index: 0, is_active: true, ...question,
    options: question.options ?? optionsFor('quiz'), explanation: question.explanation ?? '',
    hints: [...(question.hints ?? []), '', '', ''].slice(0, 3),
  })
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)
  const set = (changes) => setForm((f) => ({ ...f, ...changes }))
  const bind = (name) => ({ value: form[name], onChange: (e) => set({ [name]: e.target.value }) })
  const replace = (name, index) => (e) => set({ [name]: form[name].map((v, i) => (i === index ? e.target.value : v)) })
  const changeKind = (kind) => set({
    kind, options: optionsFor(kind, form.options), correct_index: 0,
    text: kind === 'whoami' ? 'Qui suis-je ?' : form.text === 'Qui suis-je ?' ? '' : form.text,
  })

  const save = async (event) => {
    event.preventDefault()
    setBusy(true)
    setError('')
    const { kind, space, category, difficulty, text, correct_index, is_active, options, explanation, hints } = form
    const filled = hints.map((h) => h.trim()).filter(Boolean)
    const body = {
      kind, space, category, difficulty, text: text.trim(), correct_index, is_active, explanation: explanation.trim() || null,
      options: options.map((o) => o.trim()), hints: usesHints(kind) ? filled : null,
    }
    try {
      await api(question.id ? `admin/questions/${question.id}` : 'admin/questions', { method: question.id ? 'PUT' : 'POST', body })
      onSaved(question.id ? 'Question modifiée.' : 'Question ajoutée.')
    } catch (e) {
      setError(e.message)
      setBusy(false)
    }
  }

  return (
    <Modal title={question.id ? 'Modifier la question' : 'Nouvelle question'} onClose={onClose}>
      <form onSubmit={save}>
        {success(question) && <p className="muted">{success(question).rate} % de bonnes réponses sur {question.times_answered} en duel, défi et tournoi.</p>}
        <div className="grid">
          <Select label="Type" options={kinds} value={form.kind} onChange={(e) => changeKind(e.target.value)} />
          <Select label="Espace" options={spaces} {...bind('space')} />
          <Select label="Thème" options={categories} {...bind('category')} />
          <Select label="Niveau" options={levels} {...bind('difficulty')} />
        </div>
        <label className="field">
          <span>{{ truefalse: 'Affirmation', word: 'Définition du mot' }[form.kind] ?? 'Question'}</span>
          <textarea rows="2" maxLength={200} required {...bind('text')} />
        </label>

        {form.kind === 'word' ? (
          <label className="field">
            <span>Mot à trouver</span>
            <input required minLength={3} maxLength={14} value={form.options[0]} onChange={replace('options', 0)} />
            <small>3 à 14 lettres, sans espace. Les accents seront retirés.</small>
          </label>
        ) : (
          <fieldset>
            <legend>Réponses : coche la bonne</legend>
            {form.options.map((option, i) => (
              <div className="option" key={i}>
                <input type="radio" name="correct" aria-label={`La réponse ${i + 1} est la bonne`} checked={form.correct_index === i} onChange={() => set({ correct_index: i })} />
                <input aria-label={`Réponse ${i + 1}`} required maxLength={80} readOnly={form.kind === 'truefalse'} value={option} onChange={replace('options', i)} />
              </div>
            ))}
          </fieldset>
        )}

        {usesHints(form.kind) && (
          <fieldset>
            <legend>{form.kind === 'word' ? 'Indice' : 'Indices, du plus difficile au plus facile'}</legend>
            {form.hints.slice(0, form.kind === 'word' ? 1 : 3).map((hint, i) => (
              <input key={i} aria-label={`Indice ${i + 1}`} required maxLength={120} value={hint} onChange={replace('hints', i)} />
            ))}
          </fieldset>
        )}

        <label className="field">
          <span>Explication affichée après la réponse</span>
          <textarea rows="2" maxLength={300} {...bind('explanation')} />
        </label>
        <label className="check"><input type="checkbox" checked={form.is_active} onChange={(e) => set({ is_active: e.target.checked })} /> Question active dans le jeu</label>
        {error && <p role="alert" className="error">{error}</p>}
        <footer>
          <button type="button" className="ghost" onClick={onClose}>Annuler</button>
          <button disabled={busy}>{busy ? 'Enregistrement…' : 'Enregistrer'}</button>
        </footer>
      </form>
    </Modal>
  )
}
