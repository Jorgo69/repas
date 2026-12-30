{!! $title !!}

{!! $body !!}
@if ($url)

{!! $action !!} : {!! $url !!}
@endif
@if ($stopUrl)

Ne plus recevoir ces emails : {!! $stopUrl !!}
@endif
