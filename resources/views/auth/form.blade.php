@php
$titles=['login'=>'Accedi','forgot'=>'Recupera la password','reset'=>'Nuova password','confirm'=>'Conferma la password'];
$actions=['login'=>'/login','forgot'=>'/forgot-password','reset'=>'/reset-password','confirm'=>'/user/confirm-password'];
@endphp
<x-layout :title="$titles[$mode]">
<div class="card auth-form"><div class="brand">vp<span>·</span></div><h1>{{ $titles[$mode] }}</h1>
<form method="post" action="{{ $actions[$mode] }}" class="stack">@csrf
@if($mode==='login')<label>Email o username<input type="text" name="login" value="{{ old('login') }}" required autocomplete="username" autofocus maxlength="180" autocapitalize="none" spellcheck="false"></label>@endif
@if(in_array($mode,['forgot','reset']))<label>Email<input type="email" name="email" value="{{ old('email',$request->email ?? '') }}" required autocomplete="username" autofocus></label>@endif
@if($mode==='reset')<input type="hidden" name="token" value="{{ $request->route('token') }}">@endif
@if(in_array($mode,['login','reset','confirm']))<label>Password<input type="password" name="password" required autocomplete="{{ $mode==='reset'?'new-password':'current-password' }}" @if($mode==='reset') minlength="12" @endif></label>@endif
@if($mode==='reset')<label>Conferma password<input type="password" name="password_confirmation" required autocomplete="new-password"></label><small class="muted">Almeno 12 caratteri, maiuscole, minuscole, numeri e simboli.</small>@endif
<button class="button primary wide">{{ $mode==='forgot'?'Invia link di recupero':($mode==='login'?'Entra':'Continua') }}</button>
</form>
@if($mode==='login')<a class="text-link" href="/forgot-password">Password dimenticata?</a>@else<a href="/login" class="text-link">Torna all’accesso</a>@endif
</div>
</x-layout>
