<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Qnect - Password Recovery</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: "Inter", sans-serif;
            background: #f6f6f6;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 10px 20px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 16px rgba(0, 0, 0, 0.05);
        }

        header {
            margin-bottom: 10px;
            gap: 10px;
        }

        h1 {
            font-size: 32px;
            font-weight: bold;
            margin: 0;
        }

        h2 {
            font-size: 20px;
            color: #333;
            margin: 0;
        }

        .content {
            font-size: 16px;
            color: #555;
            line-height: 1.5;
        }

        p {
            margin: 0 0 10px 0;
        }

        .button {
            display: inline-block;
            padding: 12px 24px;
            background: #151618;
            color: #fff;
            border-radius: 16px;
            text-decoration: none;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: #888;
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <h1>Qnect</h1>
            <h2>Password Recovery Request</h2>
        </header>
        <div class="content">
            <p>Hello {{ $mailData['userName'] ?? 'there' }},</p>
            <p>We received a request to reset your password. Click the button below to set a new password:</p>
            <p style="text-align:center;">
                <a href="{{ $mailData['resetUrl'] }}" class="button" style="color: #fff;">Reset Password</a>
            </p>
            <p>This link will expire in 1 hour for security reasons.</p>
            <p>If you did not request a password reset, please ignore this email.</p>
        </div>
        <div class="footer">
            Qnect &copy; {{ date('Y') }}
        </div>
    </div>
</body>

</html>