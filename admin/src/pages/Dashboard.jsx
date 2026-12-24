import { Megaphone, Plus, Trophy } from 'lucide-react'
import { useState } from 'react'
import { date, games, kinds, number, spaces } from '../labels'
import { Bars, Select, useApi } from '../ui'

const periods = { 7: '7 jours', 14: '14 jours', 30: '30 jours', 90: '90 jours' }
const metrics = { games: ['Parties', 'partie(s)'], players: ['Joueurs actifs', 'joueur(s)'], signups: ['Inscriptions', 'inscription(s)'] }
const dayName = (day) => new Date(`${day}T12:00`).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' })

function Change({ now, before, unit = '' }) {
  if (now == null || before == null) return 'Pas de comparaison possible'
  const gap = now - before
  return gap === 0 ? 'Comme la période précédente' : `${gap > 0 ? '+' : '−'}${number(Math.abs(gap))}${unit} par rapport à avant`
}

export default function Dashboard({ me }) {
  const [query, setQuery] = useState({ days: '14', space: '' })
  const [metric, setMetric] = useState('games')
  const { data, error, reload, loading } = useApi('admin/stats', query)
  if (error) return <div className="notice"><p>{error}</p><button type="button" onClick={reload}>Réessayer</button></div>
  if (!data) return <p className="notice">Chargement…</p>

  const { now, before, todo } = data
  const tiles = [
    ['Joueurs actifs', number(now.players), <Change now={now.players} before={before.players} />],
    ['Nouveaux inscrits', number(now.signups), <Change now={now.signups} before={before.signups} />],
    ['Parties jouées', number(now.games), <Change now={now.games} before={before.games} />],
    ['Bonnes réponses', now.success == null ? '—' : `${now.success} %`, <Change now={now.success} before={before.success} unit=" points" />],
    ['Joueurs qui reviennent', number(now.returning), 'Ont joué au moins 2 jours différents'],
  ]
  const tasks = [
    [todo.reports, 'question(s) signalée(s) à vérifier', 'signalements', 'reports'],
    [todo.papers, 'copie(s) d\'examen à corriger', 'copies', 'exams'],
    [todo.reported_players, 'joueur(s) signalé(s) à vérifier', 'joueurs?statut=reported', 'users'],
    [todo.flagged_names, 'pseudo(s) à vérifier', 'joueurs?statut=flagged', 'users'],
    [todo.paused_games, 'jeu(x) en pause', 'reglages', 'system'],
    [todo.open_tournaments, 'tournoi(s) en cours', 'competitions', 'competitions'],
  ].filter(([n, , , right]) => n > 0 && me.may(right))
  const count = (space, kind) => data.questions.find((q) => q.space === space && q.kind === kind)?.n ?? 0

  return (
    <div className={loading ? 'loading' : ''}>
      <div className="filters">
        <Select label="Période" options={periods} value={query.days} onChange={(e) => setQuery({ ...query, days: e.target.value })} />
        <Select label="Espace" all="Tous" options={spaces} value={query.space} onChange={(e) => setQuery({ ...query, space: e.target.value })} />
        {me.may('questions') && <a className="button" href="#/questions?nouveau=1"><Plus /> Question</a>}
        {me.may('competitions') && <a className="button" href="#/competitions?nouveau=1"><Trophy /> Tournoi</a>}
        {me.may('announcements') && <a className="button" href="#/annonces?nouveau=1"><Megaphone /> Annonce</a>}
      </div>

      <section className="tiles">
        {tiles.map(([label, value, note]) => <div className="card" key={label}><span>{label}</span><b>{value}</b><small>{note}</small></div>)}
      </section>

      <section className="card">
        <div className="head">
          <h2>Activité des {periods[data.activity.length]}</h2>
          <div className="tabs">{Object.entries(metrics).map(([id, [label]]) => <button key={id} type="button" aria-pressed={metric === id} onClick={() => setMetric(id)}>{label}</button>)}</div>
        </div>
        <Bars rows={data.activity.map((d) => ({ day: d.day, value: d[metric] }))} format={dayName} unit={metrics[metric][1]} />
        <p className="muted">Seuls les joueurs connectés sont comptés. Les parties des invités restent sur leur téléphone.</p>
      </section>

      <div className="columns">
        <section className="card">
          <h2>À faire</h2>
          {tasks.length ? <ul className="todo">{tasks.map(([n, label, page]) => <li key={page}><a href={`#/${page}`}>{n} {label}</a></li>)}</ul> : <p className="muted">Rien à signaler.</p>}
        </section>
        <section className="card">
          <h2>Meilleurs joueurs</h2>
          {data.top_players.length ? (
            <table><tbody>{data.top_players.map((p, i) => <tr key={p.username}><td className="num">{i + 1}</td><td><b>{p.username}</b><small>{spaces[p.space]}, {p.games} partie(s)</small></td><td className="num">{number(p.xp)} XP</td></tr>)}</tbody></table>
          ) : <p className="muted">Aucune partie sur cette période.</p>}
        </section>
        <section className="card">
          <h2>Jeux les plus joués</h2>
          {data.top_games.length ? (
            <table><tbody>{data.top_games.map((g) => <tr key={g.mode}><td>{games[g.mode] ?? g.mode}</td><td className="num">{number(g.n)}</td></tr>)}</tbody></table>
          ) : <p className="muted">Aucune partie sur cette période.</p>}
        </section>
        <section className="card">
          <h2>Dernières parties</h2>
          {data.recent.length ? (
            <table><tbody>{data.recent.map((r) => <tr key={r.id}><td><b>{r.username}</b><small>{games[r.mode] ?? r.mode}</small></td><td className="num">{r.score} / {r.total}</td><td className="num"><small>{date(r.at, true)}</small></td></tr>)}</tbody></table>
          ) : <p className="muted">Aucune partie enregistrée.</p>}
        </section>
        <section className="card">
          <h2>Joueurs et questions par espace</h2>
          <div className="table"><table>
            <thead><tr><th>Total</th>{Object.values(spaces).map((s) => <th className="num" key={s}>{s}</th>)}</tr></thead>
            <tbody>
              <tr><td><b>Joueurs</b></td>{Object.keys(spaces).map((s) => <td className="num" key={s}><b>{number(data.players_by_space[s])}</b></td>)}</tr>
              {Object.entries(kinds).map(([kind, label]) => (
                <tr key={kind}><td>{label}</td>{Object.keys(spaces).map((s) => <td className="num" key={s}>{count(s, kind)}</td>)}</tr>
              ))}
            </tbody>
          </table></div>
        </section>
      </div>
    </div>
  )
}
