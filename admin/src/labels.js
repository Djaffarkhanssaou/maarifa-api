export const spaces = { kids: 'Kids', junior: 'Junior', expert: 'Expert' }

export const kinds = {
  quiz: 'Quiz à 4 choix', truefalse: 'Vrai ou faux', riddle: 'Énigme', whoami: 'Qui suis-je ?', word: 'Mot mystère',
}

export const levels = { debutant: 'Facile', confirme: 'Moyen', expert: 'Difficile' }

export const categories = {
  animaux: 'Animaux', nature: 'Nature', formes: 'Couleurs et formes', calcul: 'Calcul', sciences: 'Sciences',
  geographie: 'Géographie', comores: 'Comores', sport: 'Sport', musique: 'Musique', histoire: 'Histoire',
  technologie: 'Technologie', afrique: 'Afrique', economie: 'Économie', politique: 'Politique', logique: 'Logique',
  enigmes: 'Énigmes', objets: 'Objets', personnalites: 'Personnalités', informatique: 'Informatique',
}

export const games = {
  millionaire: 'En route vers le million', daily: 'Défi du jour', mystery_word: 'Mot mystère', true_false: 'Vrai ou faux',
  world_culture: 'Culture du monde', champion: 'Champion des connaissances', riddles: 'Énigmes', world_tour: 'Le tour du monde',
  who_am_i: 'Qui suis-je ?', memory: 'Mémoire magique', math: 'Le génie des maths', music: 'Devine la musique',
  wheel: 'La roue', family: 'Mode famille', duel: 'Duel MAARIFA', brain_duel: 'Duel des cerveaux', tournament: 'Tournoi',
  learning: 'Mode apprentissage', numbers: 'Les chiffres', colors: 'Les couleurs', shapes: 'Les formes', counting: 'Je compte',
  pictures: 'Les images', characters: 'Le bon personnage', computer: "Les bases de l'informatique", logic: 'Défi réflexion', web_course: 'Créer un site web', science: 'Science',
}

export const lessonThemes = { ...categories, culture: 'Culture' }

export const roles = { user: 'Joueur', editor: 'Rédacteur', moderator: 'Modérateur', admin: 'Administrateur' }

export const roleHelp = {
  user: "Aucun accès à l'administration.",
  editor: 'Questions, leçons et signalements.',
  moderator: 'Joueurs, compétitions et annonces.',
  admin: 'Tout, y compris les réglages, les rôles et le journal.',
}

export const reasons = { wrong_answer: 'Réponse fausse', typo: "Faute d'orthographe", unclear: 'Question pas claire', inappropriate: 'Contenu choquant' }

export const playerReasons = { bad_name: 'Pseudo choquant', bad_tournament: 'Nom de tournoi ou d\'examen choquant', cheating: 'Triche' }

export const avatars = {
  flower: 'Fleur', sailboat: 'Voilier', mountain: 'Montagne', bolt: 'Éclair', rocket: 'Fusée', robot: 'Robot', diamond: 'Diamant', medal: 'Médaille',
}

/** Taux de réussite d'une question, à partir de cinq réponses. */
export function success({ times_answered: n, times_correct: ok }) {
  if (!n || n < 5) return null
  const rate = Math.round((100 * ok) / n)
  return { rate, note: n < 10 ? null : rate < 25 ? 'Très dure' : rate > 95 ? 'Très facile' : null }
}

export const examParts = { html: 'HTML', css: 'CSS', js: 'JavaScript', erreur: 'Trouver les erreurs', projet: 'Projet' }

export const examHours = { 1: '1 heure', 24: '1 jour', 72: '3 jours', 168: '7 jours' }

export const duelStatus = { waiting: 'En attente', playing: 'En cours', finished: 'Terminé' }

export const number = (value) => new Intl.NumberFormat('fr-FR').format(value ?? 0)

export const date = (value, withTime = false) => value
  ? new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', ...(withTime && { timeStyle: 'short' }) }).format(new Date(value))
  : '—'
