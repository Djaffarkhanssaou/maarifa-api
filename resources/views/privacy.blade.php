@extends('layout')
@section('title', 'Politique de confidentialité')
@section('content')
<p class="date">Mise à jour : {{ $policy['updated'] }}</p>
<p>{{ $policy['intro'] }}</p>
@foreach ($policy['sections'] as $section)
<h2>{{ $section['title'] }}</h2>
<ul>
@foreach ($section['points'] as $point)
<li>{{ $point }}</li>
@endforeach
</ul>
@endforeach
<p><a href="/supprimer-mon-compte">Supprimer mon compte</a></p>
<h2>Nous écrire</h2>
@include('contact')
@endsection
