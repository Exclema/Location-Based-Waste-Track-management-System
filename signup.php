<?php
require_once 'config.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        redirect('admin_dashboard.php');
    } else {
        redirect('consumer_dashboard.php');
    }
}

$error = '';
$success = '';

if (isset($_POST['signup'])) {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $user_type = 'consumer'; // Only consumers can self-register
    
    $location_lat = NULL;
    $location_lng = NULL;
    $location_name = NULL;
    
    if (isset($_POST['location'])) {
        $location_parts = explode(',', $_POST['location']);
        if (count($location_parts) >= 3) {
            $location_lat = floatval($location_parts[0]);
            $location_lng = floatval($location_parts[1]);
            $location_name = $conn->real_escape_string($location_parts[2]);
        }
    }
    
    if ($password !== $confirm_password) {
        $error = 'Passwords do not match!';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters!';
    } else {
        $check_sql = "SELECT * FROM users WHERE email = '$email'";
        $check_result = $conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $error = 'Email already registered!';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            if ($location_lat !== NULL && $location_lng !== NULL && $location_name !== NULL) {
                $sql = "INSERT INTO users (email, password, user_type, full_name, location_lat, location_lng, location_name) 
                        VALUES ('$email', '$hashed_password', '$user_type', '$full_name', $location_lat, $location_lng, '$location_name')";
            } else {
                $sql = "INSERT INTO users (email, password, user_type, full_name) 
                        VALUES ('$email', '$hashed_password', '$user_type', '$full_name')";
            }
            
            if ($conn->query($sql)) {
                // Store user ID for payment
                $new_user_id = $conn->insert_id;
                $_SESSION['pending_user_id'] = $new_user_id;
                $_SESSION['pending_user_email'] = $email;
                $_SESSION['pending_user_name'] = $full_name;
                
                // Redirect to payment instead of login
                header('Location: mpesa_payment.php');
                exit();
            } else {
                $error = 'Registration failed: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up - SmartWaste Ruiru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 50px 0;
        }
        .signup-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .signup-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .payment-notice {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="signup-container">
                    <div class="signup-header">
                        <i class="bi bi-person-plus-fill fs-1"></i>
                        <h2 class="mt-2">Create Account</h2>
                        <p class="mb-0">Join SmartWaste Ruiru Community</p>
                    </div>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger mx-4 mt-3">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success mx-4 mt-3">
                            <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-4">
                        <!-- Payment Notice -->
                        <div class="payment-notice">
                            <h6 class="mb-2"><i class="bi bi-credit-card"></i> Registration Fee Required</h6>
                            <p class="mb-0 small">
                                After creating your account, you'll be redirected to pay <strong>KES 100</strong> 
                                registration fee via M-Pesa to activate your account.
                            </p>
                        </div>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" name="full_name" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                    <input type="email" class="form-control" name="email" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" name="password" minlength="6" required>
                                </div>
                                <small class="text-muted">Minimum 6 characters</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Confirm Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" name="confirm_password" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label"><i class="bi bi-geo-alt"></i> Your Location (Ruiru Area)</label>
                                <select class="form-select" name="location" required>
                                    <option value="">Select your area...</option>
                                    <option value="-1.1500,36.9667,Ruiru Town Center">Ruiru Town Center</option>
                                    <option value="-1.1450,36.9700,Toll Station Area">Toll Station Area</option>
                                    <option value="-1.1550,36.9620,Membley Estate">Membley Estate</option>
                                    <option value="-1.1520,36.9750,Ruiru Market">Ruiru Market</option>
                                    <option value="-1.1480,36.9680,Kimbo Area">Kimbo Area</option>
                                    <option value="-1.1420,36.9730,Githurai Area">Githurai Area</option>
                                    <option value="-1.1580,36.9650,Kahawa West">Kahawa West</option>
                                    <option value="-1.1530,36.9590,Mwiki Area">Mwiki Area</option>
                                    <option value="-1.1470,36.9710,Bypass Area">Bypass Area</option>
                                    <option value="-1.1510,36.9640,Railways Area">Railways Area</option>
                                </select>
                                <small class="text-muted">We'll show you bins and trucks near your location</small>
                            </div>
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" required id="terms">
                                <label class="form-check-label" for="terms">
                                    I agree to the <a href="#" class="text-decoration-none">Terms & Conditions</a> 
                                    and understand the KES 100 registration fee
                                </label>
                            </div>
                            <button type="submit" name="signup" class="btn btn-primary w-100 mb-3">
                                <i class="bi bi-person-plus"></i> Create Account & Proceed to Payment
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="text-muted">Already have an account?</p>
                            <a href="consumer_login.php" class="btn btn-outline-success">
                                <i class="bi bi-box-arrow-in-right"></i> Login Instead
                            </a>
                        </div>
                        
                        <hr class="my-4">
                        <div class="text-center">
                            <a href="landing.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Home
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>