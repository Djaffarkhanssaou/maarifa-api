import { cleanup, render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, beforeEach, expect, test, vi } from 'vitest'
import App from './App'

const admin = { id: 1, username: 'chef', role: 'admin' }
const question = {
  id: 7, code: null, kind: 'quiz', space: 'kids', category: 'sciences', difficulty: 'debutant', text: 'Quelle planète ?',
  options: ['Mars', 'Terre', 'Vénus', 'Saturne'], correct_index: 1, explanation: null, hints: null, is_active: true,
}
let calls, routes

beforeEach(() => {
  sessionStorage.clear()
  location.hash = ''
  calls = []
  routes = {
    'POST /api/auth/login': [200, { token: 't', user: admin }],
    'POST /api/auth/logout': [200, {}],
    'GET /api/admin/me': [200, { user: admin, permissions: ['*'] }],
    'GET /api/admin/stats': [200, {
      now: { games: 444, players: 3, success: 40, signups: 2, returning: 1 }, before: { games: 400, players: 3, success: null, signups: 0 }, players_total: 9,
      activity: Array.from({ length: 14 }, (_, i) => ({ day: `2026-12-${i + 10}`, games: i, players: 1, signups: 0 })), top_games: [{ mode: 'math', n: 5 }],
      top_players: [], recent: [], questions: [], players_by_space: { kids: 3 }, todo: { reports: 2, flagged_names: 0, open_tournaments: 0, paused_games: 0 },
    }],
    'GET /api/admin/questions': [200, { questions: [question], total: 1, page: 1, pages: 1 }],
  }
  vi.stubGlobal('fetch', async (url, { method, body, headers }) => {
    const path = url.split('?')[0]
    calls.push({ method, url, headers, body: body instanceof FormData ? Object.fromEntries(body) : body && JSON.parse(body) })
    const [status, data] = routes[`${method} ${path}`] ?? [404, { message: 'Route absente' }]
    return { ok: status < 400, status, json: async () => data }
  })
})
afterEach(cleanup)

async function login(user) {
  render(<App />)
  await user.type(screen.getByLabelText('Pseudo ou e-mail'), 'chef')
  await user.type(screen.getByLabelText('Mot de passe'), 'motdepasse')
  await user.click(screen.getByRole('button', { name: 'Se connecter' }))
}
async function openQuestions(user) {
  await login(user)
  await user.click(await screen.findByRole('link', { name: 'Questions' }))
  await screen.findByText('Quelle planète ?')
}

test("l'administrateur se connecte et voit les chiffres", async () => {
  await login(userEvent.setup())
  expect(await screen.findByText('444')).toBeTruthy()
  expect(screen.getByText('Le génie des maths')).toBeTruthy()
  expect(calls.at(-1).headers.Authorization).toBe('Bearer t')
})

test('un joueur est refusé et sa session est fermée', async () => {
  routes['GET /api/admin/me'] = [403, { message: 'Accès réservé aux administrateurs.' }]
  await login(userEvent.setup())
  expect((await screen.findByRole('alert')).textContent).toBe('Accès réservé aux administrateurs.')
  expect(sessionStorage.length).toBe(0)
  expect(calls.at(-1).url).toBe('/api/auth/logout')
})

test('une session expirée ramène à la connexion', async () => {
  const user = userEvent.setup()
  await login(user)
  await screen.findByText('444')
  routes['GET /api/admin/questions'] = [401, { message: 'Connecte-toi pour continuer.' }]
  await user.click(screen.getByRole('link', { name: 'Questions' }))
  expect((await screen.findByRole('alert')).textContent).toMatch('session est terminée')
})

test('les filtres et la recherche partent au serveur', async () => {
  const user = userEvent.setup()
  await openQuestions(user)
  await user.selectOptions(screen.getByLabelText('Espace'), 'kids')
  await user.type(screen.getByLabelText('Rechercher un texte'), 'lune')
  await waitFor(() => expect(calls.at(-1).url).toContain('search=lune'))
  expect(calls.at(-1).url).toContain('space=kids')
})

test('le formulaire s\'adapte au vrai ou faux et envoie la bonne réponse', async () => {
  const user = userEvent.setup()
  await openQuestions(user)
  routes['POST /api/admin/questions'] = [201, { question }]
  await user.click(screen.getByRole('button', { name: 'Nouvelle question' }))
  const form = within(screen.getByRole('dialog'))
  await user.selectOptions(form.getByLabelText('Type'), 'truefalse')
  await user.type(form.getByLabelText('Affirmation'), 'La Lune est un fromage.')
  await user.click(form.getByLabelText('La réponse 2 est la bonne'))
  await user.click(form.getByRole('button', { name: 'Enregistrer' }))
  await screen.findByText('Question ajoutée.')
  expect(calls.find((c) => c.method === 'POST' && c.url === '/api/admin/questions').body).toMatchObject({ kind: 'truefalse', options: ['Vrai', 'Faux'], correct_index: 1, hints: null })
  expect(screen.queryByRole('dialog')).toBeNull()
})

test("une erreur du serveur s'affiche sans perdre la saisie", async () => {
  const user = userEvent.setup()
  await openQuestions(user)
  routes['PUT /api/admin/questions/7'] = [422, { errors: { options: ['Les réponses doivent être différentes.'] } }]
  await user.click(screen.getByRole('button', { name: 'Modifier : Quelle planète ?' }))
  await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
  expect((await screen.findByRole('alert')).textContent).toBe('Les réponses doivent être différentes.')
  expect(screen.getByLabelText('Réponse 2').value).toBe('Terre')
})

test('la suppression demande une confirmation', async () => {
  const user = userEvent.setup()
  await openQuestions(user)
  routes['DELETE /api/admin/questions/7'] = [200, { deleted: true }]
  await user.click(screen.getByRole('button', { name: 'Supprimer : Quelle planète ?' }))
  expect(calls.some((c) => c.method === 'DELETE')).toBe(false)
  await user.click(screen.getByRole('button', { name: 'Supprimer' }))
  await screen.findByText('Question supprimée.')
})

test("un rédacteur ne voit que les pages de son rôle", async () => {
  routes['GET /api/admin/me'] = [200, { user: { ...admin, role: 'editor' }, permissions: ['questions', 'lessons', 'reports'] }]
  location.hash = '#/reglages'
  await login(userEvent.setup())
  await screen.findByText('444')
  const menu = within(screen.getByRole('navigation', { name: 'Menu principal' })).getAllByRole('link').map((a) => a.textContent)
  expect(menu).toEqual(['Tableau de bord', 'Questions', 'Signalements', 'Leçons'])
  expect(screen.getByText('2 question(s) signalée(s) à vérifier')).toBeTruthy()
})

test("l'import vérifie le fichier avant d'enregistrer", async () => {
  const user = userEvent.setup()
  await openQuestions(user)
  const report = { rows: 2, created: 1, updated: 0, unchanged: 0, errors: [{ line: 3, text: 'X ?', message: 'Thème inconnu.' }], error_count: 1, saved: false }
  routes['POST /api/admin/questions/import'] = [200, report]
  await user.click(screen.getByRole('button', { name: 'Importer' }))
  const box = within(screen.getByRole('dialog'))
  await user.upload(box.getByLabelText('Fichier CSV'), new File(['a'], 'q.csv'))
  await box.findByText('Thème inconnu.')
  expect(box.getByRole('button', { name: 'Importer' }).disabled).toBe(true)

  routes['POST /api/admin/questions/import'] = [200, { ...report, rows: 1, errors: [], error_count: 0 }]
  await user.upload(box.getByLabelText('Fichier CSV'), new File(['b'], 'q2.csv'))
  await waitFor(() => expect(box.getByRole('button', { name: 'Importer' }).disabled).toBe(false))
  expect(calls.at(-1).body.check).toBe('1')
  routes['POST /api/admin/questions/import'] = [200, { ...report, saved: true }]
  await user.click(box.getByRole('button', { name: 'Importer' }))
  await screen.findByText('1 question(s) ajoutée(s), 0 modifiée(s).')
  expect(calls.filter((c) => c.url.endsWith('import')).at(-1).body.check).toBe('0')
})

test('les réglages envoient les jeux en pause et les mots interdits', async () => {
  const user = userEvent.setup()
  const settings = {
    disabled_games: [], seconds: { kids: 45, junior: 30, expert: 25 }, seconds_per_question: 20, xp_per_correct: 10, xp_perfect_bonus: 20, coins_per_correct: 2,
    duel_win_xp: 30, duel_win_coins: 20, banned_words: ['idiot'],
    shop: { flower: 1, sailboat: 1, mountain: 1, bolt: 1, rocket: 1, robot: 1, diamond: 1, medal: 1 },
  }
  routes['GET /api/admin/settings'] = [200, { settings, defaults: settings }]
  routes['PUT /api/admin/settings'] = [200, { settings, defaults: settings }]
  await login(user)
  await user.click(await screen.findByRole('link', { name: 'Réglages' }))
  await user.click(await screen.findByLabelText('Mode famille'))
  await user.type(screen.getByLabelText('E-mail de contact public'), 'aide@exemple.org')
  await user.type(screen.getByLabelText('Liste'), '\nBête, ')
  await user.click(screen.getByRole('button', { name: 'Enregistrer les réglages' }))
  await screen.findByText('Réglages enregistrés.')
  expect(calls.find((c) => c.method === 'PUT').body).toMatchObject({ contact_email: 'aide@exemple.org', disabled_games: ['family'], banned_words: ['idiot', 'bête'] })
})

test('corriger une question signalée classe le signalement', async () => {
  const user = userEvent.setup()
  routes['GET /api/admin/reports'] = [200, { reports: [{ question, count: 2, reasons: { typo: 2 }, last: '2026-12-22T10:00:00Z' }], total: 1, page: 1, pages: 1 }]
  routes['PUT /api/admin/questions/7'] = [200, { question }]
  routes['POST /api/admin/reports/7/resolve'] = [200, { resolved: 2 }]
  await login(user)
  await user.click(await screen.findByRole('link', { name: 'Signalements' }))
  await screen.findByText("Faute d'orthographe (2)")
  await user.click(screen.getByRole('button', { name: 'Corriger : Quelle planète ?' }))
  await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
  await screen.findByText('Question corrigée et signalement classé.')
})

test('le journal montre les valeurs avant et après', async () => {
  const user = userEvent.setup()
  routes['GET /api/admin/logs'] = [200, { logs: [{ id: 1, username: 'chef', action: 'user.role', target: 'madi', changes: { role: ['user', 'editor'] }, created_at: '2026-12-22T10:00:00Z' }], authors: ['chef'], total: 1, page: 1, pages: 1 }]
  await login(user)
  await user.click(await screen.findByRole('link', { name: 'Journal' }))
  expect((await screen.findByText(/Rôle :/)).textContent).toBe('Rôle : Joueur → Rédacteur')
})

test('un joueur signalé est affiché avec le motif puis classé', async () => {
  const user = userEvent.setup()
  const player = { id: 4, username: 'madi', space: 'junior', level: 1, xp: 0, coins: 0, victories: 0, duels: 0, correct_answers: 0, questions_answered: 0, max_streak: 0, badges: [], role: 'user', suspended: false }
  routes['GET /api/admin/users'] = [200, { users: [player], total: 1, page: 1, pages: 1 }]
  routes['GET /api/admin/users/4'] = [200, { user: { ...player, reports: { bad_name: 2 } }, history: [] }]
  routes['POST /api/admin/users/4/reports/resolve'] = [200, { resolved: 2 }]
  location.hash = '#/joueurs?statut=reported'
  await login(user)
  await user.click(await screen.findByRole('button', { name: 'Voir madi' }))
  expect(calls.find((c) => c.url.startsWith('/api/admin/users?')).url).toContain('status=reported')
  await screen.findByText(/Pseudo choquant \(2\)/)
  await user.click(screen.getByRole('button', { name: 'Classer le signalement' }))
  await screen.findByText('Signalement classé.')
})

test('chacun change son propre mot de passe', async () => {
  routes['POST /api/me/password'] = [200, { message: 'Mot de passe changé.' }]
  const user = userEvent.setup()
  await login(user)
  expect(calls[0].body.admin).toBe(true)
  await user.click(await screen.findByRole('button', { name: 'Mon mot de passe' }))
  await user.type(screen.getByLabelText('Mot de passe actuel'), 'ancien-secret')
  await user.type(screen.getByLabelText(/Nouveau mot de passe/), 'baobab-bleu-du-lac')
  await user.type(screen.getByLabelText('Encore une fois'), 'autre-chose-du-lac')
  await user.click(screen.getByRole('button', { name: 'Changer' }))
  expect((await screen.findByRole('alert')).textContent).toMatch('différents')
  await user.clear(screen.getByLabelText('Encore une fois'))
  await user.type(screen.getByLabelText('Encore une fois'), 'baobab-bleu-du-lac')
  await user.click(screen.getByRole('button', { name: 'Changer' }))
  expect(await screen.findByText('Mot de passe changé.')).toBeTruthy()
  expect(calls.at(-1).body).toEqual({ current: 'ancien-secret', password: 'baobab-bleu-du-lac' })
})

test("un administrateur ajoute un rédacteur et voit l'équipe", async () => {
  const member = (id, username, role, more) => ({ id, username, role, email: null, suspended: false, connected: false, last_login: null, ...more })
  routes['GET /api/admin/team'] = [200, { team: [member(1, 'chef', 'admin', { connected: true }), member(2, 'ali', 'moderator')], total: 2, page: 1, pages: 1 }]
  routes['POST /api/admin/team'] = [201, { username: 'zara', role: 'editor', password: 'Provisoire1234' }]
  const user = userEvent.setup()
  await login(user)
  await user.click(await screen.findByRole('link', { name: 'Équipe' }))
  expect(within((await screen.findByText('ali')).closest('tr')).getByText('Jamais')).toBeTruthy()
  expect(screen.getByText('Connecté')).toBeTruthy()
  await user.click(screen.getByRole('button', { name: 'Ajouter une personne' }))
  await user.type(screen.getByLabelText('Pseudo de connexion'), 'zara')
  await user.click(screen.getByRole('button', { name: 'En proposer un' }))
  expect(screen.getByLabelText(/Mot de passe \(12/).value).toMatch(/^\w{14}$/)
  await user.clear(screen.getByLabelText(/Mot de passe \(12/))
  await user.type(screen.getByLabelText(/Mot de passe \(12/), 'Provisoire1234')
  await user.click(screen.getByRole('radio', { name: /Rédacteur/ }))
  await user.click(screen.getByRole('button', { name: 'Créer le compte' }))
  expect(await screen.findByText('Provisoire1234')).toBeTruthy()
  expect(calls.find((c) => c.method === 'POST' && c.url === '/api/admin/team').body).toEqual({ username: 'zara', email: null, password: 'Provisoire1234', role: 'editor' })
})

test("un compte se corrige, reçoit un mot de passe et se supprime", async () => {
  const player = { id: 4, username: 'madi', space: 'expert', role: 'user', email: 'm@exemple.org', level: 1, xp: 0, coins: 0, victories: 0, duels: 0, correct_answers: 0, questions_answered: 0, max_streak: 0, badges: [], online_play: true, suspended: false }
  routes['GET /api/admin/users'] = [200, { users: [player], total: 1, page: 1, pages: 1 }]
  routes['GET /api/admin/users/4'] = [200, { user: player, history: [] }]
  routes['PATCH /api/admin/users/4'] = [200, { user: player }]
  routes['POST /api/admin/users/4/password'] = [200, { password: 'baobab-bleu' }]
  routes['DELETE /api/admin/users/4'] = [200, {}]
  const user = userEvent.setup()
  await login(user)
  await user.click(await screen.findByRole('link', { name: 'Joueurs' }))
  await user.click(await screen.findByRole('button', { name: 'Voir madi' }))
  await user.click(await screen.findByRole('button', { name: 'Modifier' }))
  const form = within(screen.getByRole('dialog', { name: 'Modifier madi' }))
  await user.selectOptions(form.getByLabelText('Espace'), 'kids')
  expect(form.queryByLabelText(/E-mail/)).toBeNull()
  await user.click(form.getByRole('checkbox'))
  await user.click(form.getByRole('button', { name: 'Enregistrer' }))
  await waitFor(() => expect(calls.find((c) => c.method === 'PATCH').body).toMatchObject({ username: 'madi', space: 'kids', online_play: false }))
  await user.click(await screen.findByRole('button', { name: 'Nouveau mot de passe' }))
  await user.type(screen.getByLabelText(/Mot de passe \(8/), 'baobab-bleu')
  await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
  expect(await screen.findByText('baobab-bleu')).toBeTruthy()
  await user.click(screen.getByRole('button', { name: 'Supprimer' }))
  await user.click(screen.getByRole('button', { name: 'Supprimer le compte' }))
  await waitFor(() => expect(calls.some((c) => c.method === 'DELETE')).toBe(true))
  await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull())
})

test("l'administrateur corrige une copie et enregistre la note", async () => {
  const paper = { id: 4, title: 'Examen final', group: false, status: 'submitted', score: null, username: 'amina', submitted_at: '2026-12-24T10:00:00Z' }
  const questions = [
    { id: 'html-1', part: 'html', points: 4, text: 'Écris un menu.', answer: '<nav>\n  <a>Accueil</a>\n</nav>', mark: null, guide: 'nav et liens' },
    { id: 'projet-1', part: 'projet', points: 5, text: 'Une boutique.', answer: '', mark: null, guide: 'grille' },
  ]
  routes['GET /api/admin/papers'] = [200, { papers: [paper], total: 1, page: 1, pages: 1 }]
  routes['GET /api/admin/papers/4'] = [200, { paper: { ...paper, comment: null, questions } }]
  routes['POST /api/admin/papers/4/grade'] = [200, { paper }]
  const user = userEvent.setup()
  await login(user)
  await user.click(await screen.findByRole('link', { name: "Copies d'examen" }))
  await user.click(await screen.findByRole('button', { name: 'Corriger la copie de amina' }))
  const box = within(await screen.findByRole('dialog', { name: 'Copie de amina' }))
  expect(box.getByText(/<a>Accueil/)).toBeTruthy()
  expect(box.getByLabelText('Note sur 5').value).toBe('0')
  await user.type(box.getByLabelText('Note sur 4'), '3.5')
  await user.type(box.getByLabelText('Commentaire pour le joueur'), 'Bien')
  expect(box.getByText('3,5 / 20')).toBeTruthy()
  await user.click(box.getByRole('button', { name: 'Enregistrer la note' }))
  expect(await screen.findByText(/Note enregistrée/)).toBeTruthy()
  expect(calls.find((c) => c.method === 'POST' && c.url.endsWith('/grade')).body).toEqual({ marks: { 'html-1': 3.5, 'projet-1': 0 }, comment: 'Bien' })
})

test("l'administrateur crée un examen en duel", async () => {
  routes['GET /api/admin/papers'] = [200, { papers: [], total: 0, page: 1, pages: 1 }]
  routes['GET /api/admin/exams'] = [200, { exams: [{ id: 7, name: 'Vilain nom', code: 'ABCD1234', players: 2, open: true, ends_at: '2026-12-26T10:00:00Z', creator: 'ali' }], total: 1, page: 1, pages: 1 }]
  routes['PATCH /api/admin/exams/7'] = [200, { exam: {} }]
  routes['POST /api/admin/exams'] = [201, { exam: { code: 'WEB12345' } }]
  const user = userEvent.setup()
  await login(user)
  await user.click(await screen.findByRole('link', { name: "Copies d'examen" }))
  await user.click(screen.getByRole('button', { name: 'Examens en duel' }))
  await user.click(screen.getByRole('button', { name: 'Nouvel examen' }))
  await user.type(screen.getByLabelText('Nom'), 'Coupe du web')
  await user.click(screen.getByRole('button', { name: 'Créer' }))
  expect(await screen.findByText(/WEB12345/)).toBeTruthy()
  expect(calls.find((c) => c.method === 'POST' && c.url.endsWith('/exams')).body).toEqual({ name: 'Coupe du web', hours: 72 })
  await user.click(screen.getByRole('button', { name: 'Renommer Vilain nom' }))
  await user.clear(screen.getByLabelText('Nom'))
  await user.type(screen.getByLabelText('Nom'), 'Joli nom')
  await user.click(screen.getByRole('button', { name: 'Enregistrer' }))
  expect(await screen.findByText('Examen renommé.')).toBeTruthy()
  expect(calls.find((c) => c.method === 'PATCH').body).toEqual({ name: 'Joli nom' })
})
