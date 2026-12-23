<?php

return [
    'accepted' => 'Tu dois accepter :attribute.',
    'array' => 'Le champ « :attribute » doit être une liste.',
    'boolean' => 'Le champ « :attribute » doit être oui ou non.',
    'date' => 'Le champ « :attribute » doit être une date.',
    'date_format' => 'Le champ « :attribute » n\'a pas le bon format.',
    'distinct' => 'Le champ « :attribute » contient deux fois la même valeur.',
    'different' => 'Le champ « :attribute » doit être différent du champ « :other ».',
    'email' => 'Cette adresse e-mail semble incorrecte.',
    'extensions' => 'Ce type de fichier n\'est pas accepté. Types possibles : :values.',
    'file' => 'Le champ « :attribute » doit être un fichier.',
    'in' => 'La valeur choisie pour « :attribute » n\'est pas possible.',
    'integer' => 'Le champ « :attribute » doit être un nombre entier.',
    'list' => 'Le champ « :attribute » doit être une liste.',
    'lte' => [
        'array' => 'Le champ « :attribute » ne peut pas dépasser :value éléments.',
        'file' => 'Le champ « :attribute » ne peut pas dépasser :value Ko.',
        'numeric' => 'Le champ « :attribute » ne peut pas dépasser :value.',
        'string' => 'Le champ « :attribute » ne peut pas dépasser :value caractères.',
    ],
    'max' => [
        'array' => 'Le champ « :attribute » ne peut pas contenir plus de :max éléments.',
        'file' => 'Le fichier ne peut pas dépasser :max Ko.',
        'numeric' => 'Le champ « :attribute » ne peut pas dépasser :max.',
        'string' => 'Le champ « :attribute » ne peut pas dépasser :max caractères.',
    ],
    'min' => [
        'array' => 'Le champ « :attribute » doit contenir au moins :min éléments.',
        'file' => 'Le fichier doit faire au moins :min Ko.',
        'numeric' => 'Le champ « :attribute » doit être au moins :min.',
        'string' => 'Le champ « :attribute » doit contenir au moins :min caractères.',
    ],
    'numeric' => 'Le champ « :attribute » doit être un nombre.',
    'regex' => 'Le champ « :attribute » contient des caractères non autorisés.',
    'required' => 'Le champ « :attribute » est obligatoire.',
    'size' => [
        'array' => 'Le champ « :attribute » doit contenir :size éléments.',
        'file' => 'Le fichier doit faire :size Ko.',
        'numeric' => 'Le champ « :attribute » doit être :size.',
        'string' => 'Le champ « :attribute » doit contenir :size caractères.',
    ],
    'string' => 'Le champ « :attribute » doit être un texte.',
    'unique' => 'Le champ « :attribute » est déjà pris. Essaie autre chose.',
    'uploaded' => 'Le fichier n\'a pas pu être envoyé.',

    'custom' => [
        'username' => ['unique' => 'Ce pseudo est déjà pris. Choisis-en un autre.'],
        'password' => ['different' => 'Choisis un mot de passe différent de l\'actuel.'],
        'email' => ['unique' => 'Cette adresse e-mail a déjà un compte.'],
    ],

    'attributes' => [
        'username' => 'pseudo', 'login' => 'pseudo ou e-mail', 'email' => 'e-mail', 'password' => 'mot de passe', 'current' => 'mot de passe actuel',
        'space' => 'espace', 'avatar' => 'avatar', 'code' => 'code', 'name' => 'nom', 'title' => 'titre',
        'text' => 'texte', 'question' => 'question', 'options' => 'réponses', 'options.*' => 'réponse',
        'answer' => 'réponse', 'category' => 'catégorie', 'level' => 'niveau', 'explanation' => 'explication',
        'reason' => 'raison', 'comment' => 'commentaire', 'file' => 'fichier', 'search' => 'recherche',
        'role' => 'rôle', 'starts_at' => 'début', 'ends_at' => 'fin', 'days' => 'nombre de jours',
    ],
];
