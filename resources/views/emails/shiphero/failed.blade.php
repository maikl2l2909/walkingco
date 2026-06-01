<div class="shiphero-wrapper">
    <ul>
        @foreach($messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>

    <p>Timestamp: {{ \Carbon\Carbon::now()->toDateTimeString() }}</p>
</div>