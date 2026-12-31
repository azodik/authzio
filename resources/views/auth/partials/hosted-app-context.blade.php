<div class="app-context">
    <span class="app-context-mark" aria-hidden="true">
        @if ($client->logo_url)
            <img src="{{ $client->logo_url }}" alt="">
        @else
            {{ strtoupper(substr($client->name, 0, 1)) }}
        @endif
    </span>
    <span class="app-context-text">
        {!! __('Continue to :app', ['app' => '<strong>'.e($client->name).'</strong>']) !!}
    </span>
</div>
