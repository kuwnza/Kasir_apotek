<?php
session_start();
include '../koneksi.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        echo '<script>alert("Email dan password tidak boleh kosong!");</script>';
    } else {
        $stmt = $koneksi->prepare("SELECT * FROM admin WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $data = $result->fetch_assoc();

            if ($password === $data['password']) {
                $_SESSION['admin'] = $data;
                echo '<script>alert("Selamat datang, ' . htmlspecialchars($data['email'], ENT_QUOTES, 'UTF-8') . '"); 
                location.href="../dashbord.php";</script>';
            } else {
                echo '<script>alert("Password salah!");</script>';
            }
        } else {
            echo '<script>alert("Email tidak ditemukan!");</script>';
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background-color: #1a7f8a;
            /* Light cyan background */
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .container {
            background: #ffffff;
            /* White background for container */
            padding: 40px;
            border-radius: 15px;
            text-align: center;
            width: 400px;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }

        h2 {
            margin-bottom: 30px;
            font-weight: bold;
            color: #00796b;
            /* Teal color for headings */
        }

        label {
            display: block;
            text-align: left;
            font-weight: bold;
            margin-top: 10px;
            color: #00796b;
            /* Teal color for labels */
        }

        input {
            width: 100%;
            padding: 12px;
            border-radius: 25px;
            border: 2px solid #009688;
            /* Teal border color */
            margin-top: 5px;
            text-align: center;
            font-size: 16px;
        }

        input:focus {
            border-color: #004d40;
            /* Darker teal when focused */
            outline: none;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background: #00897b;
            /* Dark teal color for button */
            color: white;
            font-weight: bold;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .login-btn:hover {
            background: #00695c;
            /* Even darker teal on hover */
        }

        .back-btn {
            width: 100%;
            padding: 12px;
            margin-top: 10px;
            background: #f44336;
            /* Red color for back button */
            color: white;
            font-weight: bold;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .back-btn:hover {
            background: #c62828;
            /* Darker red on hover */
        }

        a {
            color: #00796b;
            /* Teal color for links */
            margin-top: 10px;
            display: inline-block;
            text-decoration: none;
            font-size: 14px;
        }

        a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Login Apotek</h2>
        <form action="" method="POST">
            <label>Email</label>
            <input type="email" name="email" placeholder="Email..." required>
            <label>Password</label>
            <input type="password" name="password" placeholder="Password..." required>
            <a href="lupa_password.php">Lupa Password?</a>
            <button type="submit" class="login-btn">LOGIN</button>
        </form>
    </div>
</body>

</html>