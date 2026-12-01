
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title') - CetakHub</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .navbar {
            background: #1e293b;
            color: white;
            padding: 18px 24px;
        }

        .container {
            display: flex;
            min-height: calc(100vh - 58px);
        }

        .sidebar {
            width: 230px;
            background: #334155;
            padding: 20px;
            color: white;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 5px;
        }

        .sidebar a:hover {
            background: #475569;
        }

        .content {
            flex: 1;
            padding: 30px;
        }
    </style>
</head>

<body>

    <header class="navbar">
        <strong>CetakHub</strong>
    </header>

    <div class="container">

        <aside class="sidebar">
            <h3>Menu</h3>

            <a href="/dashboard">Dashboard</a>
            <a href="#">Pelanggan</a>
            <a href="#">Pesanan</a>
            <a href="#">Inventaris</a>
        </aside>

        <main class="content">
            @yield('content')
        </main>

    </div>

</body>
</html>
