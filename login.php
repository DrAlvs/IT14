<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Inventory System</title>
    <link rel="icon" type="image/png" href="favicon.png">
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    <link rel="shortcut icon" href="favicon.ico">
    <link rel="apple-touch-icon" href="logo.jpg">
    <link rel="icon" type="image/jpeg" href="logo.jpg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');
        
        body {
            background: url('xx.jpg') no-repeat center center fixed;
            background-size: cover;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            font-family: 'Poppins', sans-serif;
            overflow: hidden;
            position: relative;
        }

    body::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5); /* Dark overlay */
            z-index: 1;
        }

    .login-container {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(14px);
            padding: 40px;
            border-radius: 16px;
            box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.3);
            width: 350px;
            text-align: center;
            color: white;
            position: relative;
            z-index: 2;
        }

        
		.login-container:hover {
		}
        .login-container h2 {
            margin-bottom: 20px;
            font-weight: 600;
        }
        .form-control {
            background: rgba(255, 255, 255, 0.25);
            border: none;
            color: white;
            padding: 12px;
            border-radius: 8px;
        }
        .form-control::placeholder {
            color: #ddd;
        }
        .form-control:focus {
            outline: none;
            box-shadow: 0px 0px 10px rgba(255, 255, 255, 0.5);
            background: rgba(255, 255, 255, 0.3);
        }
        .btn-login {
            background: linear-gradient(90deg, #4facfe, #00f2fe);
            border: none;
            color: white;
            width: 100%;
            padding: 12px;
            font-size: 18px;
            border-radius: 8px;
            font-weight: bold;
            box-shadow: 0px 4px 10px rgba(0, 242, 254, 0.3);
        }
        .btn-login:hover {
            background: linear-gradient(90deg, #00f2fe, #4facfe);
            box-shadow: 0px 6px 15px rgba(0, 242, 254, 0.5);
        }
        .text-center a {
            color: #c1e3ff;
            text-decoration: none;
        }
        .text-center a:hover {
            text-decoration: underline;
            color: #ffffff;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>Login</h2>
        <form action="authenticate.php" method="POST">
            <div class="mb-3">
                <input type="text" id="username" name="username" class="form-control" placeholder="Username" required>
            </div>
            <div class="mb-3">
                <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <button type="submit" class="btn btn-login">Login</button>
        </form>
        <p class="text-center mt-3"><a href="#">Forgot Password?</a></p>
    </div>
</body>
</html>
