import { BookOpen, CircleHelp, ClipboardCheck, Flag, Gem, History, KeyRound, LayoutDashboard, LogOut, Megaphone, Settings as Gear, ShieldCheck, Trophy, Users } from 'lucide-react'
import { useEffect, useState } from 'react'
import { api, events, session } from './api'
import { roles } from './labels'
import Announcements from './pages/Announcements'
import Competitions from './pages/Competitions'
import Dashboard from './pages/Dashboard'
import Lessons from './pages/Lessons'
import Login from './pages/Login'
import Papers from './pages/Papers'
import Password from './pages/Password'
import Players from './pages/Players'
import Logs from './pages/Logs'
import Questions from './pages/Questions'
import Reports from './pages/Reports'
import Settings from './pages/Settings'
import Team from './pages/Team'
import { ToastProvider } from './ui'

// Titre, icône, page, droit nécessaire.
const pages = {
  accueil: ['Tableau de bord', LayoutDashboard, Dashboard],
  questions: ['Questions', CircleHelp, Questions, 'questions'],
  signalements: ['Signalements', Flag, Reports, 'reports'],
  lecons: ['Leçons', BookOpen, Lessons, 'lessons'],
  copies: ['Copies d\'examen', ClipboardCheck, Papers, 'exams'],
  joueurs: ['Joueurs', Users, Players, 'users'],
  competitions: ['Compétitions', Trophy, Competitions, 'competitions'],
  annonces: ['Annonces', Megaphone, Announcements, 'announcements'],
  equipe: ['Équipe', ShieldCheck, Team, 'system'],
  reglages: ['Réglages', Gear, Settings, 'system'],
  journal: ['Journal', History, Logs, 'system'],
}
const readHash = () => {
  const [id, params] = location.hash.slice(2).split('?')
  return { id, params: Object.fromEntries(new URLSearchParams(params)) }
}

export default function App() {
  const [user, setUser] = useState(null)
  const [ready, setReady] = useState(!session.token)
  const [message, setMessage] = useState('')
  const [page, setPage] = useState(readHash)
  const [changing, setChanging] = useState(false)

  const enter = ({ user: me, permissions }) => setUser({ ...me, may: (right) => !right || permissions.includes('*') || permissions.includes(right) })

  useEffect(() => {
    const onHash = () => setPage(readHash())
    const onExpired = () => { setUser(null); setMessage('Ta session est terminée. Reconnecte-toi.') }
    addEventListener('hashchange', onHash)
    events.addEventListener('expired', onExpired)
    if (session.token) {
      api('admin/me').then(enter, (e) => { session.token = null; setMessage(e.message) }).finally(() => setReady(true))
    }
    return () => { removeEventListener('hashchange', onHash); events.removeEventListener('expired', onExpired) }
  }, [])

  const logout = async () => {
    await api('auth/logout', { method: 'POST' }).catch(() => {})
    session.token = null
    setMessage('')
    setUser(null)
  }

  if (!ready) return <p className="notice">Chargement…</p>
  if (!user) return <Login message={message} onLogin={enter} />

  const allowed = Object.entries(pages).filter(([, [, , , right]]) => user.may(right))
  const [id, [title, , Page]] = allowed.find(([key]) => key === page.id) ?? allowed[0]
  return (
    <ToastProvider>
      <div className="layout">
        <aside>
          <strong className="brand"><Gem /> MAARIFA</strong>
          <nav aria-label="Menu principal">
            {allowed.map(([key, [label, Icon]]) => (
              <a key={key} href={`#/${key}`} aria-current={id === key ? 'page' : undefined}><Icon /><span>{label}</span></a>
            ))}
          </nav>
          <p className="who">{user.username}<small>{roles[user.role]}</small></p>
          <button type="button" onClick={() => setChanging(true)}><KeyRound /><span>Mon mot de passe</span></button>
          <button type="button" onClick={logout}><LogOut /><span>Se déconnecter</span></button>
        </aside>
        <main>
          <h1>{title}</h1>
          <Page key={location.hash} me={user} params={page.params} />
        </main>
        {changing && <Password onClose={() => setChanging(false)} />}
      </div>
    </ToastProvider>
  )
}
