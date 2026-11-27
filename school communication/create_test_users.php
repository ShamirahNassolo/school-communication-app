```php
<?php

require_once 'database.php';

$message = "";
$error = "";

$testUsers = [

    [
        "username" => "admin",
        "password" => "Admin@123",
        "full_name" => "Sarah Namukasa",
        "role" => "Administrator"
    ],

    [
        "username" => "headteacher",
        "password" => "Head@123",
        "full_name" => "David Okello",
        "role" => "Head Teacher"
    ],

    [
        "username" => "comms",
        "password" => "Comms@123",
        "full_name" => "Grace Atim",
        "role" => "Communication Officer"
    ],

    [
        "username" => "bursar",
        "password" => "Bursar@123",
        "full_name" => "Patrick Ocen",
        "role" => "Bursar"
    ],

    [
        "username" => "teacher",
        "password" => "Teacher@123",
        "full_name" => "Mary Auma",
        "role" => "Class Teacher"
    ]

];


try {

    $created = [];
    $existing = [];


    foreach ($testUsers as $user) {

        /*
        |--------------------------------------------------------------------------
        | CHECK WHETHER USER ALREADY EXISTS
        |--------------------------------------------------------------------------
        */

        $check = $pdo->prepare("
            SELECT user_id
            FROM users
            WHERE username = :username
            LIMIT 1
        ");

        $check->execute([
            ":username" => $user["username"]
        ]);

        $existingUser = $check->fetch();


        if ($existingUser) {

            $existing[] = $user["username"];

            continue;
        }


        /*
        |--------------------------------------------------------------------------
        | HASH PASSWORD
        |--------------------------------------------------------------------------
        */

        $passwordHash = password_hash(
            $user["password"],
            PASSWORD_DEFAULT
        );


        /*
        |--------------------------------------------------------------------------
        | INSERT USER
        |--------------------------------------------------------------------------
        */

        $insert = $pdo->prepare("
            INSERT INTO users
            (
                username,
                password_hash,
                full_name,
                role,
                is_active
            )
            VALUES
            (
                :username,
                :password_hash,
                :full_name,
                :role,
                TRUE
            )
        ");


        $insert->execute([

            ":username" => $user["username"],

            ":password_hash" => $passwordHash,

            ":full_name" => $user["full_name"],

            ":role" => $user["role"]

        ]);


        $created[] = $user["username"];

    }


    $message = "Test users have been processed successfully.";


} catch (PDOException $e) {

    $error = "Database error: " . $e->getMessage();

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Test Users | Precious Moments</title>


    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, Helvetica, sans-serif;
        }


        body {

            min-height: 100vh;

            background: #102a43;

            display: flex;

            justify-content: center;

            align-items: center;

            padding: 30px;

        }


        .container {

            width: 100%;

            max-width: 850px;

            background: white;

            border-radius: 20px;

            padding: 40px;

            box-shadow: 0 20px 60px rgba(0,0,0,0.3);

        }


        .header {

            text-align: center;

            margin-bottom: 30px;

        }


        .badge {

            width: 70px;

            height: 70px;

            border-radius: 50%;

            background: #d4a72c;

            border: 4px solid #102a43;

            color: #102a43;

            display: flex;

            align-items: center;

            justify-content: center;

            margin: 0 auto 15px;

            font-size: 22px;

            font-weight: bold;

        }


        h1 {

            color: #102a43;

            margin-bottom: 8px;

        }


        .header p {

            color: #667085;

        }


        .success {

            background: #eaf8ef;

            border-left: 5px solid #2e8b57;

            color: #216e40;

            padding: 15px;

            border-radius: 8px;

            margin-bottom: 20px;

        }


        .error {

            background: #fff0f0;

            border-left: 5px solid #c0392b;

            color: #a93226;

            padding: 15px;

            border-radius: 8px;

            margin-bottom: 20px;

        }


        .user-list {

            display: grid;

            grid-template-columns: repeat(2, 1fr);

            gap: 15px;

        }


        .user-card {

            border: 1px solid #e1e7ee;

            border-radius: 12px;

            padding: 18px;

            background: #f8fafc;

        }


        .user-card h3 {

            color: #102a43;

            margin-bottom: 10px;

            font-size: 17px;

        }


        .user-card p {

            color: #667085;

            font-size: 14px;

            margin: 5px 0;

        }


        .username {

            color: #102a43 !important;

            font-weight: bold;

        }


        .password {

            color: #a87800 !important;

            font-weight: bold;

        }


        .role {

            display: inline-block;

            background: #fff4cf;

            color: #8a6800;

            padding: 5px 9px;

            border-radius: 15px;

            font-size: 12px;

            margin-top: 5px;

        }


        .login-button {

            display: block;

            width: 220px;

            margin: 30px auto 0;

            text-align: center;

            background: #102a43;

            color: white;

            padding: 13px;

            border-radius: 9px;

            text-decoration: none;

            font-weight: bold;

        }


        .login-button:hover {

            background: #d4a72c;

            color: #102a43;

        }


        .warning {

            margin-top: 25px;

            padding: 13px;

            background: #fff8df;

            color: #806000;

            border-radius: 8px;

            text-align: center;

            font-size: 13px;

        }


        @media (max-width: 650px) {

            .user-list {

                grid-template-columns: 1fr;

            }

            .container {

                padding: 25px;

            }

        }

    </style>

</head>


<body>


<div class="container">


    <div class="header">

        <div class="badge">
            PM
        </div>

        <h1>Precious Moments Schools</h1>

        <p>Test User Accounts</p>

    </div>


    <?php if ($message !== ""): ?>

        <div class="success">

            ✓ <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <?php if ($error !== ""): ?>

        <div class="error">

            <?php echo htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>


    <div class="user-list">


        <?php foreach ($testUsers as $user): ?>

            <div class="user-card">

                <h3>
                    <?php echo htmlspecialchars($user["full_name"]); ?>
                </h3>

                <p class="username">
                    Username:
                    <?php echo htmlspecialchars($user["username"]); ?>
                </p>

                <p class="password">
                    Password:
                    <?php echo htmlspecialchars($user["password"]); ?>
                </p>

                <span class="role">
                    <?php echo htmlspecialchars($user["role"]); ?>
                </span>

            </div>

        <?php endforeach; ?>


    </div>


    <a href="login.php" class="login-button">
        Go to Login →
    </a>


    <div class="warning">

        ⚠ This is a temporary development file.
        Delete <strong>create_test_users.php</strong>
        after the test accounts have been created.

    </div>


</div>


</body>

</html>

