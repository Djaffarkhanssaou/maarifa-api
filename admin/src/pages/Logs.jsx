import { categories, date, games, levels, kinds, roles, spaces } from '../labels'
import { Listing, Select, useApi, useFilters } from '../ui'

const actions = {
  'question.create': 'Question ajoutée', 'question.update': 'Question modifiée', 'question.delete': 'Question supprimée', 'question.import': 'Questions importées',
  'report.resolve': 'Signalement classé', 'account.login': "Connexion à l'administration", 'account.password': 'Mot de passe personnel changé',
  'lesson.create': 'Leçon ajoutée', 'lesson.update': 'Leçon modifiée', 'lesson.delete': 'Leçon supprimée',
  'announcement.create': 'Annonce ajoutée', 'announcement.update': 'Annonce modifiée', 'announcement.delete': 'Annonce supprimée',
  'user.create': "Compte ajouté à l'équipe", 'user.report': 'Signalement de joueur classé', 'user.suspend': 'Suspension changée', 'user.rename': 'Joueur renommé', 'user.update': 'Compte corrigé', 'user.delete': 'Compte supprimé', 'user.password': 'Mot de passe remplacé', 'user.role': 'Rôle changé',
  'tournament.create': 'Tournoi créé', 'tournament.rename': 'Tournoi renommé', 'tournament.close': 'Tournoi terminé', 'settings.update': 'Réglages modifiés',
  'paper.grade': 'Copie notée', 'exam.create': 'Examen créé', 'exam.rename': 'Examen renommé',
}
const types = { account: 'Connexions', question: 'Questions', report: 'Signalements', lesson: 'Leçons', announcement: 'Annonces', user: 'Joueurs', tournament: 'Tournois', paper: 'Copies', exam: 'Examens', settings: 'Réglages' }
const fields = {
  online_play: 'Jeu avec les autres',   contact_email: 'E-mail de contact', text: 'Question', options: 'Réponses', correct_index: 'Bonne réponse', hints: 'Indices', explanation: 'Explication', category: 'Thème', difficulty: 'Niveau', kind: 'Type',
  space: 'Espace', is_active: 'Active', theme: 'Thème', title: 'Titre', body: 'Texte', points: 'À retenir', ends_on: 'Dernier jour', suspended: 'Suspendu', username: 'Pseudo', role: 'Rôle',
  ends_at: 'Fin', name: 'Nom', disabled_games: 'Jeux en pause', seconds: 'Temps en solo', seconds_per_question: 'Temps en ligne', xp_per_correct: 'XP par réponse',
  xp_perfect_bonus: 'Bonus sans faute', coins_per_correct: 'Pièces par réponse', duel_win_xp: 'XP duel gagné', duel_win_coins: 'Pièces duel gagné', shop: 'Prix des avatars', banned_words: 'Mots interdits', score: 'Note sur 20',
}
const names = { category: categories, difficulty: levels, kind: kinds, space: spaces, role: roles }

function show(field, value) {
  if (value == null || value === '') return 'vide'
  if (field === 'is_active' || field === 'suspended' || field === 'online_play') return Number(value) ? 'oui' : 'non'
  if (field === 'correct_index') return `n° ${Number(value) + 1}`
  if (names[field]) return names[field][value] ?? value
  let data = value
  if (typeof data === 'string' && /^[[{]/.test(data)) try { data = JSON.parse(data) } catch { /* texte ordinaire */ }
  if (Array.isArray(data)) return data.map((v) => games[v] ?? v).join(', ') || 'aucun'
  return typeof data === 'object' ? Object.entries(data).map(([k, v]) => `${spaces[k] ?? k} ${v}`).join(', ') : String(data)
}

export default function Logs() {
  const [filters, setFilters] = useFilters({ username: '', type: '' })
  const state = useApi('admin/logs', filters)
  const authors = Object.fromEntries((state.data?.authors ?? []).map((name) => [name, name]))
  const bind = (name) => ({ value: filters[name], onChange: (e) => setFilters({ [name]: e.target.value }) })
  return (
    <>
      <div className="filters">
        <Select label="Auteur" all="Tous" options={authors} {...bind('username')} />
        <Select label="Sujet" all="Tous" options={types} {...bind('type')} />
      </div>
      <Listing state={state} items={state.data?.logs ?? []} empty="Aucune action enregistrée." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Date</th><th>Auteur</th><th>Action</th><th>Détail</th></tr></thead>
        <tbody>
          {state.data?.logs.map((log) => (
            <tr key={log.id}>
              <td>{date(log.created_at, true)}</td><td><b>{log.username}</b></td><td>{actions[log.action] ?? log.action}</td>
              <td className="wide">
                {log.target}
                {log.changes && <ul className="changes">{Object.entries(log.changes).map(([field, [before, after]]) => <li key={field}>{fields[field] ?? field} : <del>{show(field, before)}</del> → {show(field, after)}</li>)}</ul>}
              </td>
            </tr>
          ))}
        </tbody>
      </Listing>
    </>
  )
}
