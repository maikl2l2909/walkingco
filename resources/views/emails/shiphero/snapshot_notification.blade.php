<div class="shiphero-wrapper">
    <div>
        <pre>{{ $messageBody }}</pre>
    </div>

    <p>Timestamp: {{ \Carbon\Carbon::now()->toDateTimeString() }}</p>
</div>