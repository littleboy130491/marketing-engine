<!doctype html><html lang="en"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Email preferences</title>
<body style="font:18px system-ui;max-width:32rem;margin:15vh auto;padding:1rem">
<h1>Email preferences</h1>
@if($done)You have been unsubscribed from marketing emails.
@else<form method="post">@csrf<button style="font:inherit;padding:.75rem">Unsubscribe from marketing emails</button></form>@endif
</body></html>
