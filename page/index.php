<?php
// Model
include '../model/auth.php'; // Adjust the path as needed
include '../model/db.php';

// Global variable
$page['page'] = 'Index';
$page['subpage'] = isset($_GET['subpage']) ? $_GET['subpage'] : 'login';


if (isset($_GET['function'])) {
    new ActiveIndex($page);
} else {
    new Index($page);
}



// ===== CLASSES =====

class Index
{

    private $page = '';
    private $subpage = '';

    function __construct($page)
    {
        $this->page = $page['page'];
        $this->subpage = $page['subpage'];

        $this->{$page['subpage']}();
    }
    function login()
    {
        include '../login/login.php';
    }

    function logout()
    {
        include '../login/logout.php';
    }
}

class ActiveIndex
{
    private $page = '';
    private $subpage = '';
    protected $auth = '';

    function __construct($page)
    {
        $this->page       = $page['page'];
        $this->subpage    = $page['subpage'];
        $this->auth  = new auth();


        $this->{$_GET['function']}();
    }

    function login()
    {
        if (isLoggedIn()) redirectToDashboard();

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = strtolower(trim($_POST['email'] ?? ''));
            $pass  = $_POST['password'] ?? '';
            $db    = getDB();
            $stmt  = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($pass, $user['password'])) {
                if (!$user['is_verified']) {
                    $err = 'Please verify your email before logging in.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name']    = $user['first_name'] . ' ' . $user['last_name'];
                    $_SESSION['email']   = $user['email'];
                    $_SESSION['role']    = $user['role'];
                    logAudit('LOGIN', 'users', $user['user_id']);
                    redirectToDashboard();
                }
            } else {
                $error = 'Invalid email or password.';

                include(__DIR__ . '/../login/login.php');
            }
        }
    }

    function register()
    {
        $register = $this->auth->register($_POST);

        echo "<script>alert('Register Succesfully');</script>";

        header('../login/login.php');
        exit();
    }
}
