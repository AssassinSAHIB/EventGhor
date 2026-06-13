<?php
// auth.php
require_once 'config/db.php';

$error = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = trim($_POST['phone'] ?? '');
    $otp1 = $_POST['otp1'] ?? '';
    $otp2 = $_POST['otp2'] ?? '';
    $otp3 = $_POST['otp3'] ?? '';
    $otp4 = $_POST['otp4'] ?? '';
    
    $otp = $otp1 . $otp2 . $otp3 . $otp4;
    $action = $_POST['action'] ?? 'login'; // 'login' or 'signup'
    $fullName = trim($_POST['full_name'] ?? 'New User');

    // Validation
    if (empty($phone) || strlen($otp) !== 4) {
        $error = "Please enter a valid phone number and the 4-digit OTP.";
    } elseif ($otp !== '1234') { // Hardcoded OTP for local dev environment
        $error = "Invalid OTP. For testing, please use '1234'.";
    } else {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE phone_number = ?");
            $stmt->execute([$phone]);
            $user = $stmt->fetch();

            if ($user) {
                // User exists, log them in
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name']; // <--- ADD THIS LINE

                // Route them based on their role
                if ($_SESSION['role'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit;
            } else {
                // New user - Signup Flow
                $stmt = $pdo->prepare("INSERT INTO users (full_name, phone_number) VALUES (?, ?)");
                $stmt->execute([$fullName, $phone]);
                
                // Log the new user in immediately
                $_SESSION['user_id'] = $pdo->lastInsertId();
                $_SESSION['role'] = 'customer'; 
                $_SESSION['full_name'] = $fullName; // <--- ADD THIS LINE
                
                header("Location: dashboard.php");
                exit;
            }
        } catch (PDOException $e) {
            $error = "System error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authentication - EventGhor</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://images.unsplash.com/photo-1459749411175-04bf5292ceea?q=80&w=2000&auto=format&fit=crop') no-repeat center center / cover;
            padding: 1rem;
        }
        .auth-card {
            background: rgba(248, 249, 250, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--radius-lg);
            padding: 2.5rem;
            width: 100%;
            max-width: 400px;
            box-shadow: var(--shadow-lg);
            text-align: center;
        }
        .auth-header { margin-bottom: 2rem; }
        .auth-logo { font-size: 1.75rem; font-weight: 800; color: var(--clr-primary); margin-bottom: 0.25rem;}
        
        /* Toggle */
        .auth-toggle {
            display: flex;
            background: #E5E7EB;
            border-radius: var(--radius-pill);
            padding: 0.25rem;
            margin-bottom: 1.5rem;
        }
        .toggle-btn {
            flex: 1;
            padding: 0.5rem;
            border: none;
            background: transparent;
            border-radius: var(--radius-pill);
            font-weight: 600;
            cursor: pointer;
            color: var(--clr-text-muted);
            transition: all 0.3s ease;
        }
        .toggle-btn.active {
            background: var(--clr-surface);
            color: var(--clr-primary);
            box-shadow: var(--shadow-sm);
        }

        /* Phone Input Group */
        .phone-input-group {
            display: flex;
            background: var(--clr-surface);
            border: 1px solid var(--clr-border);
            border-radius: var(--radius-sm);
            overflow: hidden;
            margin-bottom: 1rem;
        }
        .phone-prefix {
            padding: 0.75rem 1rem;
            background: #F3F4F6;
            border-right: 1px solid var(--clr-border);
            font-weight: 600;
            color: var(--clr-text-main);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .phone-input {
            flex: 1;
            border: none;
            padding: 0.75rem;
            font-size: 1rem;
            outline: none;
        }

        /* OTP Input */
        .otp-group {
            display: flex;
            gap: 0.5rem;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            margin-top: 1rem;
        }
        .otp-input {
            width: 50px;
            height: 50px;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            border: 1px solid var(--clr-border);
            border-radius: var(--radius-sm);
            background: var(--clr-surface);
            outline: none;
        }
        .otp-input:focus { border-color: var(--clr-primary); }

        .info-box {
            background: #F3F4F6;
            border: 1px solid #E5E7EB;
            padding: 0.75rem;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            color: var(--clr-text-muted);
            margin-bottom: 1rem;
            text-align: left;
            display: flex;
            gap: 0.5rem;
        }

        .social-divider {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 2rem 0 1rem;
            font-size: 0.75rem;
            color: var(--clr-text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .social-divider::before, .social-divider::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid var(--clr-border);
        }
        .social-divider:not(:empty)::before { margin-right: .5em; }
        .social-divider:not(:empty)::after { margin-left: .5em; }

        .social-btns {
            display: flex;
            gap: 1rem;
        }
        .btn-social {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            background: var(--clr-surface);
            border: 1px solid var(--clr-border);
            padding: 0.75rem;
            border-radius: var(--radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-social:hover { background: #F3F4F6; }
        
        .error-msg {
            color: var(--clr-error);
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo">EventGhor</div>
            <p class="text-sm text-muted">The Cultural Curator of Bangladesh</p>
        </div>

        <?php if($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="auth.php" id="authForm">
            <input type="hidden" name="action" id="formAction" value="login">

            <div class="auth-toggle">
                <button type="button" class="toggle-btn active" id="tabLogin" onclick="switchTab('login')">Login</button>
                <button type="button" class="toggle-btn" id="tabSignup" onclick="switchTab('signup')">Signup</button>
            </div>

            <div class="form-group" id="nameGroup" style="display: none; text-align: left;">
                <label class="form-label text-sm">FULL NAME</label>
                <input type="text" name="full_name" class="form-control" placeholder="Enter your full name">
            </div>

            <div style="text-align: left; margin-bottom: 0.25rem;">
                <label class="form-label text-sm text-muted" style="margin: 0;">PHONE NUMBER</label>
            </div>
            <div class="phone-input-group">
                <div class="phone-prefix">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                    +880
                </div>
                <input type="tel" name="phone" class="phone-input" placeholder="1XXX XXXXXX" required pattern="[0-9]{10}" title="Enter 10 digit number after +880">
            </div>

            <div class="info-box">
                <svg width="16" height="16" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                <div>
                    <strong>Enter 4-digit code sent to your phone</strong><br>
                    <span style="font-size: 0.75rem;">Wait a moment for the SMS to arrive.</span>
                </div>
            </div>

            <div class="otp-group">
                <input type="text" name="otp1" class="otp-input" maxlength="1" required autocomplete="off">
                <input type="text" name="otp2" class="otp-input" maxlength="1" required autocomplete="off">
                <input type="text" name="otp3" class="otp-input" maxlength="1" required autocomplete="off">
                <input type="text" name="otp4" class="otp-input" maxlength="1" required autocomplete="off">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Continue</button>
        </form>

        <div class="social-divider">OR CONTINUE WITH</div>
        <div class="social-btns">
            <button class="btn-social">
                <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="Google" width="20"> Google
            </button>
            <button class="btn-social">
                <img src="https://www.svgrepo.com/show/475647/facebook-color.svg" alt="Facebook" width="20"> Facebook
            </button>
        </div>
        
        <div style="margin-top: 1.5rem; font-size: 0.75rem; color: var(--clr-text-muted);">
            <a href="#" style="text-decoration: underline;">TERMS</a> &nbsp;|&nbsp; <a href="#" style="text-decoration: underline;">PRIVACY POLICY</a>
        </div>
    </div>
</div>

<script>
    // Tab Switching Logic
    function switchTab(tab) {
        document.getElementById('formAction').value = tab;
        document.getElementById('tabLogin').classList.remove('active');
        document.getElementById('tabSignup').classList.remove('active');
        
        if (tab === 'login') {
            document.getElementById('tabLogin').classList.add('active');
            document.getElementById('nameGroup').style.display = 'none';
        } else {
            document.getElementById('tabSignup').classList.add('active');
            document.getElementById('nameGroup').style.display = 'block';
        }
    }

    // Auto-advance OTP inputs
    const otpInputs = document.querySelectorAll('.otp-input');
    otpInputs.forEach((input, index) => {
        input.addEventListener('input', function(e) {
            // Only allow numbers
            this.value = this.value.replace(/[^0-9]/g, '');
            if (this.value.length === 1 && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }
        });
        
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value.length === 0 && index > 0) {
                otpInputs[index - 1].focus();
            }
        });
    });
</script>

</body>
</html>