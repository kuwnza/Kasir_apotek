<?php
include '../koneksi.php';

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Asia/Jakarta');
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['token'])) {
    $token = $_POST['token'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {
        echo '<script>alert("Password dan konfirmasi tidak cocok."); history.back();</script>';
        exit;
    }

    $stmt = $koneksi->prepare("UPDATE admin SET password=?, reset_token=NULL, reset_expiry=NULL WHERE reset_token=?");
    $stmt->bind_param("ss", $password, $token);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        echo '<script>alert("Password berhasil diganti."); location.href="login.php";</script>';
    } else {
        echo '<script>alert("Gagal mengganti password.");</script>';
    }
}


if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $stmt = $koneksi->prepare("SELECT * FROM admin WHERE reset_token=? AND reset_expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Token valid
?>
        <!DOCTYPE html>
        <html lang="id">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Reset Password</title>
            <link rel="stylesheet" href="styles.css">
        </head>

        <body>
            <div class="container">
                <div class="login-box">
                    <h2>Reset Password</h2>
                    <form method="post" onsubmit="return validatePassword();">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                        <label>Password Baru</label>
                        <input type="password" name="password" id="password" placeholder="Password baru" required>

                        <label>Konfirmasi Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" placeholder="Ulangi password" required>

                        <button type="submit" class="login-btn">GANTI PASSWORD</button>
                    </form>
                </div>
            </div>
        </body>
        </html>
<script>
function validatePassword() {
    const pw = document.getElementById("password").value;
    const cpw = document.getElementById("confirm_password").value;
    if (pw !== cpw) {
        alert("Password dan konfirmasi tidak cocok!");
        return false;
    }
    return true;
}
</script>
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
<?php
    } else {
        echo '<script>alert("Token tidak valid atau kadaluarsa."); location.href="login.php";</script>';
    }
}
?>