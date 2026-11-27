
<?php
require_once 'database.php';

// New test login credentials
$testUsers = [
    'admin' => 'Admin@123',
    'headteacher' => 'Head@123',
    'comms' => 'Comms@123',
    'bursar' => 'Bursar@123',
    'teacher' => 'Teacher@123'
];

echo "<h2>School Communication System - Password Reset</h2>";

foreach ($testUsers as $username => $password) {

    // Generate a secure password hash
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Update the existing user's password
    $sql = "UPDATE users
            SET password_hash = :password
            WHERE username = :username";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':password' => $hashedPassword,
        ':username' => $username
    ]);

    if ($stmt->rowCount() > 0) {
        echo "Successfully reset password for: "
             . htmlspecialchars($username) . "<br>";
    } else {
        // Check whether the account exists
        $check = $pdo->prepare(
            "SELECT user_id FROM users WHERE username = ?"
        );
        $check->execute([$username]);

        if ($check->fetch()) {
            echo "Password already had this value for: "
                 . htmlspecialchars($username) . "<br>";
        } else {
            echo "User not found: "
                 . htmlspecialchars($username) . "<br>";
        }
    }
}

echo "<h3>Password reset process completed.</h3>";
?>
