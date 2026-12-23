import { useState } from 'react'
import { api } from '../api'
import { date, games, number, playerReasons, roleHelp, roles, spaces } from '../labels'
import { Confirm, FormModal, Listing, Modal, NewPassword, Search, Select, Tag, useApi, useFilters, useToast } from '../ui'

export default function Players({ me, params }) {
  const [filters, setFilters] = useFilters({ search: '', space: '', status: params.statut ?? '' })
  const state = useApi('admin/users', filters)
  const [open, setOpen] = useState(null)

  return (
    <>
      <div className="filters">
        <Search label="Rechercher un pseudo ou un e-mail" onSearch={(search) => setFilters({ search })} />
        <Select label="Espace" all="Tous" options={spaces} value={filters.space} onChange={(e) => setFilters({ space: e.target.value })} />
        <Select label="Statut" all="Tous" options={{ reported: 'Signalés par des joueurs', flagged: 'Pseudo à vérifier', suspended: 'Suspendus', staff: "Équipe d'administration" }} value={filters.status} onChange={(e) => setFilters({ status: e.target.value })} />
      </div>
      <Listing state={state} items={state.data?.users ?? []} empty="Aucun joueur ne correspond." onPage={(page) => setFilters({ page })}>
        <thead><tr><th>Joueur</th><th>Espace</th><th className="num">Niveau</th><th className="num">XP</th><th className="num">Pièces</th><th>Inscription</th><th>Statut</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.users.map((u) => (
            <tr key={u.id}>
              <td><b>{u.username}</b>{u.email && <small>{u.email}</small>}</td>
              <td>{spaces[u.space]}</td><td className="num">{u.level}</td><td className="num">{number(u.xp)}</td><td className="num">{number(u.coins)}</td>
              <td>{date(u.created_at)}</td>
              <td>{u.suspended ? <Tag tone="off">Suspendu</Tag> : <Tag tone="on">{u.role === 'user' ? 'Actif' : roles[u.role]}</Tag>}{u.flagged && <> <Tag tone="off">Pseudo à vérifier</Tag></>}</td>
              <td><button type="button" className="ghost" aria-label={`Voir ${u.username}`} onClick={() => setOpen(u.id)}>Voir</button></td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {open && <Player id={open} me={me} onClose={() => setOpen(null)} onChanged={state.reload} />}
    </>
  )
}

export function Player({ id, me, onClose, onChanged }) {
  const { data, error, reload } = useApi(`admin/users/${id}`)
  const [confirm, setConfirm] = useState(null)
  const [password, setPassword] = useState('')
  const [form, setForm] = useState(null)
  const toast = useToast()
  if (!data) return <Modal title="Compte" onClose={onClose}><p>{error ?? 'Chargement…'}</p></Modal>

  const { user, history } = data
  const run = (path, options, done) => async () => {
    try {
      const result = await api(`admin/users/${id}/${path}`, options)
      toast(done)
      reload()
      onChanged()
    } catch (e) {
      toast(e.message, true)
    }
  }
  const remove = async () => {
    try {
      await api(`admin/users/${id}`, { method: 'DELETE' })
      toast('Compte supprimé.')
      onChanged()
      onClose()
    } catch (e) {
      toast(e.message, true)
    }
  }
  const actions = [
    user.suspended
      ? ['Réactiver', `${user.username} pourra de nouveau se connecter.`, run('suspend', { method: 'POST' }, 'Compte réactivé.')]
      : ['Suspendre', `${user.username} sera déconnecté du jeu et ne pourra plus se connecter.`, run('suspend', { method: 'POST' }, 'Compte suspendu.')],
  ]

  return (
    <Modal title={user.username} onClose={onClose}>
      <dl>
        {[['Espace', spaces[user.space]], ['Niveau', user.level], ['XP', number(user.xp)], ['Pièces', number(user.coins)],
          ['Duels gagnés', `${user.victories} sur ${user.duels}`], ['Bonnes réponses', `${number(user.correct_answers)} sur ${number(user.questions_answered)}`],
          ['Meilleure série de jours', user.max_streak], ['Badges', user.badges.length], ['Joue avec les autres', user.online_play ? 'Oui' : 'Non']].map(([k, v]) => <div key={k}><dt>{k}</dt><dd>{v}</dd></div>)}
      </dl>
      {password && <p className="secret">Nouveau mot de passe : <code>{password}</code><small>Note-le maintenant : il ne sera plus affiché.</small></p>}
      {Object.keys(user.reports ?? {}).length > 0 && (
        <div className="secret">Signalé par des joueurs : {Object.entries(user.reports).map(([reason, n]) => `${playerReasons[reason]} (${n})`).join(', ')}
          <div className="buttons"><button type="button" className="ghost" onClick={run('reports/resolve', { method: 'POST' }, 'Signalement classé.')}>Classer le signalement</button></div>
        </div>
      )}
      {user.flagged && <p className="secret">Ce pseudo contient un mot interdit. Donne-lui un autre nom avec « Modifier ».</p>}
      {me.id === user.id ? <p className="muted">C'est ton compte : tu ne peux ni le suspendre ni changer son rôle.</p> : (
        <div className="buttons">{actions.map(([label, text, action]) => <button key={label} type="button" className="ghost" onClick={() => setConfirm({ label, text, action })}>{label}</button>)}
          <button type="button" className="ghost" onClick={() => setForm('infos')}>Modifier</button>
          <button type="button" className="ghost" onClick={() => setForm('password')}>Nouveau mot de passe</button>
          {me.may('system') && <button type="button" className="ghost" onClick={() => setForm('role')}>Changer le rôle</button>}
          {me.may('system') && <button type="button" className="ghost" onClick={() => setConfirm({ label: 'Supprimer le compte', text: `Le compte « ${user.username} », ses scores et ses parties seront effacés définitivement. Pour bloquer quelqu'un sans rien perdre, choisis plutôt « Suspendre ».`, action: remove })}>Supprimer</button>}
        </div>
      )}
      <h3>Dernières parties</h3>
      {history.length ? (
        <div className="table"><table><tbody>{history.map((g) => (
          <tr key={g.id}><td>{games[g.mode] ?? g.mode}</td><td className="num">{g.score} / {g.total}</td><td className="num">+{g.xp_gained} XP</td><td>{date(g.created_at, true)}</td></tr>
        ))}</tbody></table></div>
      ) : <p className="muted">Aucune partie enregistrée.</p>}
      {form && <EditPlayer field={form} user={user} onClose={() => setForm(null)} onSaved={(secret) => { setForm(null); setPassword(secret ?? ''); toast('Compte modifié.'); reload(); onChanged() }} />}
      {confirm && <Confirm title={`${confirm.label} ?`} text={confirm.text} action={confirm.label} onConfirm={confirm.action} onClose={() => setConfirm(null)} />}
    </Modal>
  )
}

function EditPlayer({ field, user, onClose, onSaved }) {
  const [form, setForm] = useState({ username: user.username, email: user.email ?? '', space: user.space, online_play: user.online_play, role: user.role, password: '' })
  const set = (changes) => setForm({ ...form, ...changes })
  const path = `admin/users/${user.id}`

  if (field === 'password') {
    const save = async () => onSaved((await api(`${path}/password`, { method: 'POST', body: { password: form.password } })).password)
    return (
      <FormModal title={`Nouveau mot de passe de ${user.username}`} onClose={onClose} onSave={save}>
        <NewPassword min={user.role === 'user' ? 8 : 12} value={form.password} onChange={(password) => set({ password })} />
        <p className="muted">L'ancien mot de passe ne marchera plus et cette personne sera déconnectée partout.</p>
      </FormModal>
    )
  }
  if (field === 'role') {
    const save = async () => { await api(`${path}/role`, { method: 'PUT', body: { role: form.role } }); onSaved() }
    return (
      <FormModal title={`Rôle de ${user.username}`} onClose={onClose} onSave={save}>
        <fieldset>
          <legend>Rôle</legend>
          {Object.entries(roles).map(([id, label]) => (
            <label className="check" key={id}><input type="radio" name="role" checked={form.role === id} onChange={() => set({ role: id })} /><span><b>{label}</b><small>{roleHelp[id]}</small></span></label>
          ))}
        </fieldset>
      </FormModal>
    )
  }
  const save = async () => {
    const { username, email, space, online_play } = form
    await api(path, { method: 'PATCH', body: { username: username.trim(), email: email.trim() || null, space, online_play } })
    onSaved()
  }
  return (
    <FormModal title={`Modifier ${user.username}`} onClose={onClose} onSave={save}>
      <label className="field"><span>Pseudo</span><input value={form.username} onChange={(e) => set({ username: e.target.value })} required minLength={3} maxLength={20} /><small>Préviens la personne si tu le changes : elle se connecte avec.</small></label>
      <Select label="Espace" options={spaces} value={form.space} onChange={(e) => set({ space: e.target.value })} />
      {form.space === 'expert'
        ? <label className="field"><span>E-mail (facultatif)</span><input type="email" value={form.email} onChange={(e) => set({ email: e.target.value })} /></label>
        : <p className="muted">Aucun e-mail n'est gardé dans les espaces Kids et Junior.</p>}
      <label className="check"><input type="checkbox" checked={form.online_play} onChange={(e) => set({ online_play: e.target.checked })} /> <span>Peut jouer avec les autres<small>Duels, tournois et classements. Pour un enfant, demande l'accord d'un parent.</small></span></label>
    </FormModal>
  )
}
