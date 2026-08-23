<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Enterprise Forum Framework') ?></title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #f8fafc; margin: 0; padding: 0; }
        .navbar { background: #1e293b; padding: 1rem 2rem; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #334155; }
        .navbar a { color: #38bdf8; text-decoration: none; font-weight: 600; margin-right: 1.5rem; }
        .container { max-width: 1200px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #1e293b; border-radius: 0.5rem; padding: 1.5rem; border: 1px solid #334155; margin-bottom: 1.5rem; }
        .btn { background: #0284c7; color: white; border: none; padding: 0.5rem 1rem; border-radius: 0.25rem; cursor: pointer; text-decoration: none; font-weight: 500; }
        .btn:hover { background: #0369a1; }
        .badge { background: #334155; color: #94a3b8; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-size: 0.85rem; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div>
            <a href="/">Forum Home</a>
            <a href="/admin">Admin Dashboard</a>
        </div>
        <div>
            <a href="/login">Login</a>
        </div>
    </nav>
    <div class="container">
        <?= $content ?>
    </div>
</body>
</html>
