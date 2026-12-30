<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clearance Management System</title>
    <link rel="stylesheet" href="student/bootstrap/css/bootstrap.css">
    <style>
        body {
            background: #ecf0f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
        }
        .portal-card {
            background: #fff;
            border-radius: 6px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            padding: 32px;
            max-width: 460px;
            width: 100%;
            text-align: center;
        }
        .portal-card h2 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #3c8dbc;
            font-weight: 600;
        }
        .portal-card p {
            color: #666;
            margin-bottom: 24px;
        }
        .portal-actions .btn {
            margin-bottom: 12px;
            padding: 12px 16px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="portal-card">
        <h2>Clearance Management System</h2>
        <p>Select a portal to continue</p>
        <div class="portal-actions">
            <a href="student/login.php" class="btn btn-primary btn-block">Student Portal</a>
            <a href="admin/login.php" class="btn btn-success btn-block">Admin Portal</a>
        </div>
    </div>
</body>
</html>
