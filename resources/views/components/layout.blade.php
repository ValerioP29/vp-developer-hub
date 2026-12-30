@props(['title'=>'Panoramica'])
<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#102b32"><title>{{ $title }} · VP Hub</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<a href="#main" class="skip-link">Vai al contenuto</a>
@auth
<header class="topbar">
    <a class="brand" href="/dashboard">vp<span>·</span></a>
    <nav aria-label="Navigazione principale">
        @foreach([['/dashboard','Panoramica','grid','dashboard'],['/clienti','Clienti','users','clienti*'],['/statistiche','Statistiche','chart','statistiche']] as [$url,$text,$icon,$match])
        <a href="{{ $url }}" @class(['nav-link','active'=>request()->is($match)]) @if(request()->is($match)) aria-current="page" @endif><x-icon :name="$icon"/><span>{{ $text }}</span></a>
        @endforeach
    </nav>
    <div class="topbar-actions">
        <a class="button primary" href="/fatture/nuova{{ request()->route('client') instanceof \App\Models\Client && request()->route('client')->exists ? '?cliente='.request()->route('client')->id : '' }}"><x-icon name="plus"/><span>Fattura</span></a>
        <button type="button" class="icon-button" data-theme-toggle aria-label="Cambia tema chiaro o scuro"><x-icon name="sun"/></button>
        <form method="post" action="/logout">@csrf<button class="icon-button" aria-label="Esci"><x-icon name="logout"/></button></form>
    </div>
</header>
@endauth
<main id="main" class="{{ auth()->check() ? 'main-content' : 'auth-page' }}">
@if(session('notice'))<div class="notice" role="status"><x-icon name="check"/>{{ session('notice') }}</div>@endif
@if(session('status'))<div class="notice" role="status">{{ is_string(session('status')) ? __(session('status')) : 'Operazione completata.' }}</div>@endif
@if(isset($errors) && $errors->any())<div class="error-box" role="alert"><strong>Controlla i dati inseriti</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
{{ $slot }}
</main>
</body></html>
