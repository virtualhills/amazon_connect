<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authorization Complete</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f6f6f6; margin: 0; padding: 0; }
        .container { max-width: 520px; margin: 60px auto; background: #ffffff; padding: 40px; border-radius: 8px; box-shadow: 0 10px 35px rgba(0, 0, 0, 0.1); text-align: center; }
        h1 { color: #1a3c8a; }
        p { color: #333333; }
        a.button { display: inline-block; margin-top: 24px; padding: 12px 20px; background-color: #1a3c8a; color: #ffffff; text-decoration: none; border-radius: 4px; }
        a.button:hover { background-color: #162f6b; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Amazon authorization complete</h1>
        <p>Your Amazon Selling Partner account is now linked. You can safely close this window.</p>
        @if (!empty($returnUrl))
            <a class="button" href="{{ $returnUrl }}">Return to your application</a>
        @endif
    </div>
</body>
</html>
