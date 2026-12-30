<x-mail::message>
# {{ $title }}

{{ $text }}

<x-mail::button :url="$link">
{{ $button }}
</x-mail::button>

{{ $note }}

<x-slot:subcopy>
{{ __('messages.button_help') }} <span class="break-all">[{{ $link }}]({{ $link }})</span>
</x-slot:subcopy>
</x-mail::message>
