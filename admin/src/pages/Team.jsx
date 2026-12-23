import { UserPlus } from 'lucide-react'
import { useState } from 'react'
import { api } from '../api'
import { date, roleHelp, roles } from '../labels'
import { FormModal, Listing, Modal, NewPassword, Tag, useApi, useToast } from '../ui'
import { Player } from './Players'

const staff = Object.entries(roles).filter(([id]) => id !== 'user')

/** L'équipe d'administration : identifiants, rôles et connexions. */
export default function Team({ me }) {
  const state = useApi('admin/team')
  const [open, setOpen] = useState(null)
  const [adding, setAdding] = useState(false)
  const [created, setCreated] = useState(null)

  return (
    <>
      <div className="filters">
        <p className="muted grow">Ces personnes se connectent sur cette page avec leur pseudo. Leur mot de passe reste secret, même pour toi. En cas d'oubli : « Gérer », puis « Nouveau mot de passe ».</p>
        <button type="button" onClick={() => setAdding(true)}><UserPlus /> Ajouter une personne</button>
      </div>
      <Listing state={state} items={state.data?.team ?? []} empty="Personne dans l'équipe." onPage={() => {}}>
        <thead><tr><th>Pseudo de connexion</th><th>Rôle</th><th>Dernière connexion</th><th>État</th><th>Actions</th></tr></thead>
        <tbody>
          {state.data?.team.map((u) => (
            <tr key={u.id}>
              <td><b>{u.username}</b>{u.id === me.id && ' (toi)'}{u.email && <small>{u.email}</small>}</td>
              <td>{roles[u.role]}<small>{roleHelp[u.role]}</small></td>
              <td>{u.last_login ? date(u.last_login, true) : 'Jamais'}</td>
              <td>{u.suspended ? <Tag tone="off">Suspendu</Tag> : u.connected ? <Tag tone="on">Connecté</Tag> : <Tag>Hors ligne</Tag>}</td>
              <td><button type="button" className="ghost" aria-label={`Gérer ${u.username}`} onClick={() => setOpen(u.id)}>Gérer</button></td>
            </tr>
          ))}
        </tbody>
      </Listing>
      {open && <Player id={open} me={me} onClose={() => setOpen(null)} onChanged={state.reload} />}
      {adding && <AddMember onClose={() => setAdding(false)} onCreated={(account) => { setAdding(false); setCreated(account); state.reload() }} />}
      {created && <Created account={created} onClose={() => setCreated(null)} />}
    </>
  )
}

function AddMember({ onClose, onCreated }) {
  const [form, setForm] = useState({ username: '', email: '', password: '', role: 'editor' })
  const set = (name) => (e) => setForm({ ...form, [name]: e.target.value })
  const save = async () => onCreated(await api('admin/team', { method: 'POST', body: { ...form, username: form.username.trim(), email: form.email.trim() || null } }))
  return (
    <FormModal title="Ajouter une personne" action="Créer le compte" onClose={onClose} onSave={save}>
      <label className="field"><span>Pseudo de connexion</span><input value={form.username} onChange={set('username')} required minLength={3} maxLength={20} autoComplete="off" /></label>
      <label className="field"><span>E-mail (facultatif)</span><input type="email" value={form.email} onChange={set('email')} autoComplete="off" /></label>
      <NewPassword min={12} value={form.password} onChange={(password) => setForm({ ...form, password })} />
      <fieldset>
        <legend>Rôle</legend>
        {staff.map(([id, label]) => (
          <label className="check" key={id}><input type="radio" name="role" checked={form.role === id} onChange={() => setForm({ ...form, role: id })} /><span><b>{label}</b><small>{roleHelp[id]}</small></span></label>
        ))}
      </fieldset>
      <p className="muted">Donne ce pseudo et ce mot de passe à la personne. Elle pourra changer son mot de passe après sa première connexion.</p>
    </FormModal>
  )
}

function Created({ account, onClose }) {
  const toast = useToast()
  const address = `${location.origin}/admin/`
  const copy = async () => {
    try {
      await navigator.clipboard.writeText(`Administration MAARIFA\nAdresse : ${address}\nPseudo : ${account.username}\nMot de passe : ${account.password}\nChange ce mot de passe après ta première connexion.`)
      toast('Identifiants copiés.')
    } catch {
      toast('Copie impossible. Note les identifiants à la main.', true)
    }
  }
  return (
    <Modal title={`${roles[account.role]} ajouté`} onClose={onClose}>
      <dl>
        <div><dt>Adresse</dt><dd>{address}</dd></div>
        <div><dt>Pseudo</dt><dd>{account.username}</dd></div>
      </dl>
      <p className="secret">Mot de passe : <code>{account.password}</code><small>Note-le ou copie-le maintenant : il ne sera plus affiché. Envoie-le seulement à cette personne, qui le changera avec « Mon mot de passe ».</small></p>
      <footer>
        <button type="button" className="ghost" onClick={onClose}>Fermer</button>
        <button type="button" onClick={copy}>Copier les identifiants</button>
      </footer>
    </Modal>
  )
}
