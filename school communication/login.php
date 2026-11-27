<?php

session_start();

require_once 'database.php';

$error = "";

/*
|--------------------------------------------------------------------------
| LOGIN PROCESS
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Get values entered in the login form
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // Check that both fields were filled
    if ($username === "" || $password === "") {

        $error = "Please enter both your username and password.";

    } else {

        try {

            /*
            |--------------------------------------------------------------------------
            | FIND USER
            |--------------------------------------------------------------------------
            */

            $sql = "SELECT 
                        user_id,
                        username,
                        password_hash,
                        full_name,
                        role,
                        linked_id,
                        is_active
                    FROM users
                    WHERE username = :username
                    LIMIT 1";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":username" => $username
            ]);

            $user = $stmt->fetch();


            /*
            |--------------------------------------------------------------------------
            | VERIFY USER
            |--------------------------------------------------------------------------
            */

            if ($user) {

                // Check if account is active
                if (!$user["is_active"]) {

                    $error = "Your account is inactive. Please contact the administrator.";

                }

                // Verify password
                elseif (password_verify($password, $user["password_hash"])) {

                    /*
                    |--------------------------------------------------------------------------
                    | CREATE SESSION
                    |--------------------------------------------------------------------------
                    */

                    session_regenerate_id(true);

                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["username"] = $user["username"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["role"] = $user["role"];
                    $_SESSION["linked_id"] = $user["linked_id"];


                    /*
                    |--------------------------------------------------------------------------
                    | UPDATE LAST LOGIN
                    |--------------------------------------------------------------------------
                    */

                    $update = $pdo->prepare("
                        UPDATE users
                        SET last_login = CURRENT_TIMESTAMP
                        WHERE user_id = :user_id
                    ");

                    $update->execute([
                        ":user_id" => $user["user_id"]
                    ]);


                    /*
                    |--------------------------------------------------------------------------
                    | REDIRECT ACCORDING TO ROLE
                    |--------------------------------------------------------------------------
                    */

                    switch ($user["role"]) {

                        case "Administrator":
                            header("Location: admin_dashboard.php");
                            exit;

                        case "Head Teacher":
                            header("Location: headteacher_dashboard.php");
                            exit;

                        case "Communication Officer":
                            header("Location: communication_dashboard.php");
                            exit;

                        case "Bursar":
                            header("Location: bursar_dashboard.php");
                            exit;

                        case "Class Teacher":
                            header("Location: teacher_dashboard.php");
                            exit;

                        default:
                            $error = "Your account role has not been configured.";
                            session_unset();
                            session_destroy();
                            break;
                    }

                } else {

                    $error = "Incorrect username or password.";

                }

            } else {

                // We use the same message for security
                $error = "Incorrect username or password.";

            }

        } catch (PDOException $e) {

            $error = "Something went wrong while connecting to the system. Please try again.";

        }

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Precious Moments Schools</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }


        body {

            min-height: 100vh;

            background:
                linear-gradient(
                    rgba(16, 42, 67, 0.94),
                    rgba(16, 42, 67, 0.94)
                );

            display: flex;
            align-items: center;
            justify-content: center;

            padding: 30px;

        }


        /* =========================================
           MAIN LOGIN CONTAINER
        ========================================== */

        .login-container {

            width: 100%;
            max-width: 1050px;

            min-height: 620px;

            background: white;

            border-radius: 25px;

            overflow: hidden;

            display: grid;
            grid-template-columns: 1fr 1fr;

            box-shadow:
                0 25px 70px rgba(0, 0, 0, 0.35);

        }


        /* =========================================
           LEFT SIDE
        ========================================== */

        .login-left {

            background:
                linear-gradient(
                    rgba(16, 42, 67, 0.95),
                    rgba(16, 42, 67, 0.95)
                );

            color: white;

            padding: 60px 50px;

            display: flex;
            flex-direction: column;
            justify-content: center;

            position: relative;

            overflow: hidden;

        }


        .login-left::before {

            content: "";

            position: absolute;

            width: 280px;
            height: 280px;

            border-radius: 50%;

            background: rgba(212, 167, 44, 0.10);

            top: -100px;
            left: -100px;

        }


        .login-left::after {

            content: "";

            position: absolute;

            width: 220px;
            height: 220px;

            border-radius: 50%;

            background: rgba(212, 167, 44, 0.08);

            bottom: -90px;
            right: -70px;

        }


        .brand {

            position: relative;
            z-index: 2;

        }


        /* =========================================
           SCHOOL BADGE
        ========================================== */

        .badge {

            width: 90px;
            height: 90px;

            border-radius: 50%;

            background: #d4a72c;

            border: 5px solid white;

            color: #102a43;

            display: flex;
            align-items: center;
            justify-content: center;

            font-size: 28px;
            font-weight: bold;

            margin-bottom: 25px;

            box-shadow: 0 8px 20px rgba(0,0,0,0.2);

        }


        .login-left h1 {

            font-size: 36px;

            line-height: 1.2;

            margin-bottom: 15px;

        }


        .login-left h1 span {

            color: #e7c85c;

        }


        .login-left p {

            color: #dce5ee;

            font-size: 16px;

            line-height: 1.8;

            max-width: 430px;

        }


        .system-label {

            margin-top: 30px;

            display: inline-block;

            color: #e7c85c;

            font-size: 13px;

            font-weight: bold;

            letter-spacing: 2px;

            text-transform: uppercase;

        }


        /* =========================================
           RIGHT SIDE
        ========================================== */

        .login-right {

            padding: 55px 55px;

            display: flex;

            flex-direction: column;

            justify-content: center;

            background: #ffffff;

        }


        .login-heading {

            margin-bottom: 30px;

        }


        .login-heading h2 {

            color: #102a43;

            font-size: 30px;

            margin-bottom: 8px;

        }


        .login-heading p {

            color: #667085;

            font-size: 14px;

        }


        /* =========================================
           ERROR MESSAGE
        ========================================== */

        .error-message {

            background: #fff0f0;

            border-left: 4px solid #c0392b;

            color: #a93226;

            padding: 12px 15px;

            border-radius: 7px;

            margin-bottom: 20px;

            font-size: 14px;

        }


        /* =========================================
           FORM
        ========================================== */

        .form-group {

            margin-bottom: 20px;

        }


        .form-group label {

            display: block;

            color: #102a43;

            font-size: 14px;

            font-weight: bold;

            margin-bottom: 8px;

        }


        .input-box {

            position: relative;

        }


        .input-box input {

            width: 100%;

            height: 50px;

            border: 1px solid #d7dee7;

            border-radius: 10px;

            padding: 0 15px;

            font-size: 15px;

            outline: none;

            color: #102a43;

            transition: 0.3s;

        }


        .input-box input:focus {

            border-color: #d4a72c;

            box-shadow:
                0 0 0 3px rgba(212, 167, 44, 0.12);

        }


        .password-wrapper {

            position: relative;

        }


        .password-wrapper input {

            padding-right: 70px;

        }


        .show-password {

            position: absolute;

            right: 12px;

            top: 50%;

            transform: translateY(-50%);

            border: none;

            background: transparent;

            color: #667085;

            cursor: pointer;

            font-size: 12px;

            font-weight: bold;

        }


        .show-password:hover {

            color: #102a43;

        }


        /* =========================================
           LOGIN BUTTON
        ========================================== */

        .login-submit {

            width: 100%;

            height: 52px;

            border: none;

            border-radius: 10px;

            background: #102a43;

            color: white;

            font-size: 16px;

            font-weight: bold;

            cursor: pointer;

            transition: 0.3s;

            margin-top: 5px;

        }


        .login-submit:hover {

            background: #d4a72c;

            color: #102a43;

            transform: translateY(-2px);

            box-shadow: 0 8px 20px rgba(212,167,44,0.25);

        }


        /* =========================================
           BACK HOME
        ========================================== */

        .back-home {

            text-align: center;

            margin-top: 25px;

        }


        .back-home a {

            text-decoration: none;

            color: #667085;

            font-size: 14px;

        }


        .back-home a:hover {

            color: #102a43;

        }


        /* =========================================
           SECURITY NOTE
        ========================================== */

        .security-note {

            margin-top: 25px;

            padding: 12px;

            background: #f7f9fc;

            border-radius: 8px;

            text-align: center;

            color: #667085;

            font-size: 12px;

        }


        /* =========================================
           MOBILE
        ========================================== */

        @media (max-width: 800px) {

            body {

                padding: 15px;

            }


            .login-container {

                grid-template-columns: 1fr;

            }


            .login-left {

                padding: 40px 30px;

                min-height: 330px;

            }


            .login-left h1 {

                font-size: 28px;

            }


            .badge {

                width: 70px;
                height: 70px;

                font-size: 22px;

            }


            .login-right {

                padding: 40px 30px;

            }

        }


        @media (max-width: 450px) {

            .login-left {

                padding: 35px 25px;

            }


            .login-right {

                padding: 35px 25px;

            }


            .login-heading h2 {

                font-size: 25px;

            }

        }

    </style>

</head>


<body>


<div class="login-container">


    <!-- =====================================
         LEFT SIDE
    ====================================== -->

    <div class="login-left">

        <div class="brand">

            <div class="badge">
                PM
            </div>


            <h1>
                Precious Moments
                <span>Primary School</span>
            </h1>


            <p>
                Welcome to the Precious Moments School
                Communication System. Sign in to access the
                communication tools available for your account.
            </p>


            <div class="system-label">
                School Communication System
            </div>

        </div>

    </div>


    <!-- =====================================
         RIGHT SIDE
    ====================================== -->

    <div class="login-right">


        <div class="login-heading">

            <h2>Welcome Back!</h2>

            <p>
                Please enter your account details to continue.
            </p>

        </div>


        <?php if ($error !== ""): ?>

            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>


        <!-- LOGIN FORM -->

        <form method="POST" action="">


            <!-- USERNAME -->

            <div class="form-group">

                <label for="username">
                    Username
                </label>

                <div class="input-box">

                    <input
                        type="text"
                        id="username"
                        name="username"
                        placeholder="Enter your username"
                        value="<?php echo htmlspecialchars($_POST["username"] ?? ""); ?>"
                        autocomplete="username"
                        required
                    >

                </div>

            </div>


            <!-- PASSWORD -->

            <div class="form-group">

                <label for="password">
                    Password
                </label>

                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="show-password"
                        onclick="togglePassword()"
                        id="showButton"
                    >
                        SHOW
                    </button>

                </div>

            </div>


            <!-- LOGIN BUTTON -->

            <button
                type="submit"
                class="login-submit"
            >
                Login to System →
            </button>


        </form>


        <!-- BACK TO HOME -->

        <div class="back-home">

            <a href="index.php">
                ← Back to Precious Moments Home
            </a>

        </div>


        <!-- SECURITY MESSAGE -->

        <div class="security-note">

            🔒 Your account information is protected.
            Please do not share your password with others.

        </div>


    </div>

</div>


<script>

    function togglePassword() {

        const password =
            document.getElementById("password");

        const button =
            document.getElementById("showButton");


        if (password.type === "password") {

            password.type = "text";

            button.textContent = "HIDE";

        } else {

            password.type = "password";

            button.textContent = "SHOW";

        }

    }

</script>


</body>

</html>
```
