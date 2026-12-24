<?php

// Règles du jeu. Les mêmes valeurs existent côté Flutter (lib/core/game_rules.dart).
return [
    'spaces' => ['kids', 'junior', 'expert'],

    'games' => [
        'millionaire', 'daily', 'mystery_word', 'true_false', 'world_culture', 'champion',
        'riddles', 'world_tour', 'who_am_i', 'memory', 'math', 'music', 'wheel', 'family',
        'duel', 'brain_duel', 'tournament', 'learning', 'numbers', 'colors', 'shapes', 'counting', 'pictures', 'characters', 'computer', 'logic', 'web_course', 'science',
    ],

    'categories' => [
        'animaux', 'nature', 'formes', 'calcul', 'sciences', 'geographie', 'comores', 'sport', 'musique', 'histoire',
        'technologie', 'afrique', 'economie', 'politique', 'logique', 'enigmes', 'objets', 'personnalites', 'informatique',
    ],

    // Questions actives à garder par espace (et par niveau pour « quiz »), sinon un jeu serait incomplet.
    'min_questions' => ['quiz' => 5, 'truefalse' => 10, 'riddle' => 8, 'whoami' => 5, 'word' => 5],

    // Droits de l'équipe d'administration. « * » : tout, y compris les rôles, les réglages et le journal.
    'roles' => [
        'admin' => ['*'],
        'editor' => ['questions', 'lessons', 'reports'],
        'moderator' => ['users', 'competitions', 'announcements'],
    ],

    // Les valeurs suivantes se modifient aussi dans l'administration (voir GameSettings).
    'contact_email' => '', // affiché sur les pages publiques et dans le jeu
    'disabled_games' => [],
    'seconds' => ['kids' => 45, 'junior' => 30, 'expert' => 25], // temps par question en solo
    'banned_words' => [
        'admin', 'moderateur', 'maarifa', 'connard', 'connasse', 'salope', 'salaud', 'putain', 'pute', 'merde', 'encule',
        'batard', 'nique', 'nazi', 'fuck', 'shit', 'bitch', 'sexe', 'porn',
    ],

    'xp_per_correct' => 10,
    'xp_perfect_bonus' => 20,
    'coins_per_correct' => 2,
    'duel_win_xp' => 30,
    'duel_win_coins' => 20,

    'seconds_per_question' => 20,
    'network_grace_seconds' => 5,
    'daily_questions' => 10,
    'tournament_questions' => 15,
    'duel_questions' => 10,
    'duel_idle_seconds' => 45, // sans réponse pendant ce délai, le joueur est considéré comme parti

    // Récompense de connexion, sur un cycle de sept jours.
    'daily_rewards' => [
        ['xp' => 20, 'coins' => 10], ['xp' => 30, 'coins' => 10], ['xp' => 40, 'coins' => 20],
        ['xp' => 50, 'coins' => 20], ['xp' => 60, 'coins' => 30], ['xp' => 80, 'coins' => 40],
        ['xp' => 150, 'coins' => 100],
    ],

    'free_avatars' => ['paw', 'rabbit', 'bird', 'bee'],
    'shop' => [
        'flower' => 100, 'sailboat' => 150, 'mountain' => 200, 'bolt' => 300,
        'rocket' => 400, 'robot' => 500, 'diamond' => 750, 'medal' => 1500,
    ],

    'badges' => [
        'first_steps' => ['name' => 'Premiers pas', 'stat' => 'questions_answered', 'goal' => 10],
        'curious' => ['name' => 'Curieux', 'stat' => 'questions_answered', 'goal' => 100],
        'scholar' => ['name' => 'Érudit', 'stat' => 'correct_answers', 'goal' => 500],
        'master' => ['name' => 'Maître du savoir', 'stat' => 'correct_answers', 'goal' => 1000],
        'regular' => ['name' => 'Assidu', 'stat' => 'max_streak', 'goal' => 7],
        'duelist' => ['name' => 'Duelliste', 'stat' => 'victories', 'goal' => 10],
        'invincible' => ['name' => 'Invincible', 'stat' => 'victories', 'goal' => 50],
        'millionaire' => ['name' => 'Millionnaire', 'stat' => 'millions', 'goal' => 1],
    ],
];
