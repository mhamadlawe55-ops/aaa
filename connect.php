<?php
session_start();
$conn = new mysqli("localhost", "root", "", "login");
if ($conn->connect_error)
    die("DB Error: " . $conn->connect_error);
if (!file_exists('uploads'))
    mkdir('uploads', 0777, true);

// Helper: check admin
function isAdmin()
{
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}
// Helper: check login
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}