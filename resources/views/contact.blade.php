@if ($contact)
<p>L'équipe MAARIFA : <a href="mailto:{{ $contact }}">{{ $contact }}</a></p>
@else
<p>Utilise l'adresse de contact affichée sur la fiche de MAARIFA dans Google Play.</p>
@endif
