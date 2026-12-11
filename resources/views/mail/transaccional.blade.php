<x-mail::message>
# {{ $greeting }}

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

Gracias,<br>
El equipo de {{ config('mail.from.name') }}

@isset($actionText)
<x-slot:subcopy>
Si el botón no abre el enlace, cópialo y pégalo en el navegador.

[{{ $displayableActionUrl }}]({{ $actionUrl }})
</x-slot:subcopy>
@endisset
</x-mail::message>
