<?php
session_start();
include 'db.php';

// --- 1. REAL IP DETECTION ---
function getUserIP() {
    if (isset($_SERVER["HTTP_CF_CONNECTING_IP"])) return $_SERVER["HTTP_CF_CONNECTING_IP"];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $addr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($addr[0]);
    }
    return $_SERVER['REMOTE_ADDR'];
}

$user_ip = getUserIP();
$show_key = false;
$final_key = "";
$status_text = "Waiting for Verification...";

// --- 2. AUTO CLEANUP (Delete keys older than 24 hours) ---
$conn->query("DELETE FROM ip_logs WHERE created_at < NOW() - INTERVAL 1 DAY");

// --- 3. CHECK EXISTING KEY ---
$checkSql = "SELECT * FROM ip_logs WHERE user_ip = '$user_ip' LIMIT 1";
$result = $conn->query($checkSql);

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $show_key = true;
    $final_key = $row['generated_key'];
    $status_text = "Active Key Found";
}

// --- 4. GENERATE KEY LOGIC (Only after Verification) ---
if (isset($_POST['generate_final'])) {
    // Session Check: verify.php ne 'true' set kiya hai ya nahi?
    if (isset($_SESSION['verification_complete']) && $_SESSION['verification_complete'] == true) {
        
        // Purana IP record delete karo (Auto Reset)
        $conn->query("DELETE FROM ip_logs WHERE user_ip = '$user_ip'");

        $final_key = "SAURABH-" . strtoupper(bin2hex(random_bytes(3))) . "-XMOD";
        
        // Save to DB
        $stmt = $conn->prepare("INSERT INTO ip_logs (user_ip, generated_key, device_id) VALUES (?, ?, NULL)");
        $stmt->bind_param("ss", $user_ip, $final_key);
        $stmt->execute();
        
        $show_key = true;
        unset($_SESSION['verification_complete']); // Session clear
        header("Refresh:0");
        exit;
    } 
    // Agar bina verify kiye form submit kiya
    else {
        session_destroy();
        header("Location: index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SAURABHXMOD KEY SYSTEM</title>
    <link rel="stylesheet" href="style.css">
    <script>
        // Disable Inspect Element
        document.addEventListener('contextmenu', event => event.preventDefault());
        document.onkeydown = function(e) {
            if(e.keyCode == 123) return false;
            if(e.ctrlKey && e.shiftKey && e.keyCode == 'I'.charCodeAt(0)) return false;
            if(e.ctrlKey && e.keyCode == 'U'.charCodeAt(0)) return false;
        }
    </script>
    <style>
        /* Social Button Styles specifically for this section */
        .social-btn {
            display: block;
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            text-align: center;
            transition: transform 0.2s;
        }
        .social-btn:active { transform: scale(0.98); }
        .tg-btn {
            background-color: #0088cc;
            color: white;
            border: 1px solid #0077b5;
            box-shadow: 0 0 10px rgba(0, 136, 204, 0.4);
        }
        .insta-btn {
            background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%);
            color: white;
            border: none;
        }
    </style>
</head>
<body>

<div class="container">
    
    <div class="neon-card active-card">
        <div class="status-dot online">System Status: Online <span class="dot"></span></div>
        <div class="logo-container"><img src="logo.png" alt="Logo" class="logo-glow"></div>
        <h1>SAURABHXMOD <br><span style="font-size:12px; color:#aaa;">SECURE KEY SYSTEM</span></h1>
    </div>

    <div class="neon-card">
        <?php if ($show_key): ?>
            <h2>Access Key Generated</h2>
            <p style="font-size:11px; color:#00ff41;">Status: Verified & Secure</p>
            
            <input type="text" value="<?php echo $final_key; ?>" id="keyInput" class="custom-input" style="text-align:center; color:#00f2ff; font-weight:bold; border-color:#00f2ff;" readonly>
            <button onclick="copyKey()" class="btn-gradient">Copy Key</button>
            
            <div style="margin-top:15px; border-top:1px dashed #333; padding-top:10px;">
                <p style="font-size:10px; color:#666;">Need a new key?</p>
                <a href="go.php?id=1" class="btn-secondary" style="font-size:11px; padding:5px 10px; border:1px solid #ff0055; color:#ff0055; text-decoration:none; border-radius:4px;">RESET & GET NEW KEY</a>
            </div>

        <?php else: ?>
            <h2>Complete Verification</h2>
            <p style="font-size:11px; color:#aaa; margin-bottom:15px;">Complete the shortlink verification to generate key.</p>
            
            <div style="text-align:left; margin-bottom:10px;">
                <label style="font-size:12px; color:#aaa;">Select Server</label>
                <select id="serverSelect" class="custom-input" onchange="changeLink()">
                    <option value="1">Global Server 1 (Fastest)</option>
                    <option value="2">Asia Server 2</option>
                    <option value="3">Europe Server 3</option>
                </select>
            </div>
            
            <a id="genBtn" href="go.php?id=1" class="btn-gradient" style="display:block; text-align:center; text-decoration:none; line-height:40px;">START VERIFICATION</a>
        <?php endif; ?>
    </div>

    <div class="neon-card">
        <h2 style="text-align:left; font-size:14px; color:#fff; border-bottom:1px solid #333; padding-bottom:5px;">Security Log</h2>
        <div class="log-box" style="text-align:left; font-family:monospace; font-size:11px; color:#00ff41; line-height:1.6;">
            <div><span style="color:#aaa;">[<?php echo date("H:i:s"); ?>]</span> IP: <span style="color:#fff;"><?php echo $user_ip; ?></span></div>
            <div><span style="color:#aaa;">[<?php echo date("H:i:s"); ?>]</span> Anti-Bypass: <span style="color:#00f2ff;">Active</span></div>
            <div><span style="color:#aaa;">[<?php echo date("H:i:s"); ?>]</span> Status: <?php echo $status_text; ?></div>
        </div>
    </div>

    <div class="neon-card" style="border: 1px solid #0088cc; box-shadow: 0 0 10px rgba(0, 136, 204, 0.2);">
        <h2 style="font-size:16px; color:#fff; margin-bottom: 5px;">JOIN TELEGRAM FOR FREE HACK</h2>
        <p style="font-size:11px; color:#aaa; margin-bottom:15px;">Stay updated with latest mods & bypasses</p>
        
        <a href="https://t.me/+wiQWIPHbRE85N2Y1" target="_blank" class="social-btn tg-btn">
            JOIN TELEGRAM CHANNEL
        </a>
        
        <a href="https://www.instagram.com/saurabh_lalawat?igsh=MXFmZGpwdGVyenB2bA==" target="_blank" class="social-btn insta-btn">
            FOLLOW ON INSTAGRAM
        </a>
    </div>
    </div>

<script>
    function changeLink() { 
        var id = document.getElementById("serverSelect").value;
        document.getElementById("genBtn").href = "go.php?id=" + id; 
    }
    function copyKey() {
        var k = document.getElementById("keyInput"); k.select(); document.execCommand("copy"); alert("Copied!");
    }
</script>
</body>
</html>
