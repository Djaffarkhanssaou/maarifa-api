@extends('layout')
@section('title', 'Supprimer mon compte')
@section('content')
<p>Cette page supprime un compte du jeu MAARIFA. Tu peux aussi le faire dans l'application : Profil, puis « Supprimer mon compte ».</p>
<h2>Ce qui est effacé tout de suite</h2>
<p>Le compte, le pseudo, l'adresse e-mail, les scores, les badges, les pièces et les participations aux duels et aux tournois. Il n'y a pas de retour en arrière.</p>
<h2>Ce qui peut rester</h2>
<p>Le nom d'un tournoi créé, sans lien avec le compte, et l'ancien pseudo dans l'historique de sécurité de l'administration.</p>
<form id="form">
<label for="login">Pseudo ou e-mail</label>
<input id="login" required autocomplete="username">
<label for="password">Mot de passe</label>
<input id="password" type="password" required autocomplete="current-password">
<button>Supprimer définitivement mon compte</button>
<p id="message" role="status"></p>
</form>
<h2>Mot de passe oublié ?</h2>
<p>Écris-nous avec le pseudo du compte et nous t'aiderons. Pour un enfant, c'est à un parent d'écrire.</p>
@include('contact')
<p><a href="/confidentialite">Politique de confidentialité</a></p>
<script nonce="{{ $nonce }}">
const form = document.getElementById('form'), message = document.getElementById('message')
form.addEventListener('submit', async (event) => {
  event.preventDefault()
  if (!confirm('Supprimer définitivement ce compte ?')) return
  const button = form.querySelector('button')
  button.disabled = true
  message.textContent = 'Un instant…'
  try {
    const reply = await fetch('/api/account/delete', {
      method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ login: form.login.value.trim(), password: form.password.value }),
    })
    const data = await reply.json()
    message.textContent = reply.status === 429 && !data.message?.startsWith('Trop') ? 'Trop de tentatives. Réessaie dans une minute.' : data.message
    if (reply.ok) form.reset()
  } catch {
    message.textContent = 'Connexion impossible. Réessaie dans un instant.'
  }
  button.disabled = false
})
</script>
@endsection
