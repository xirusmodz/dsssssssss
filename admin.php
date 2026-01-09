<?php
session_start();
include 'db.php';

// 1. AUTOMATIC CLEANUP (Delete keys older than 24 hours)
$conn->query("DELETE FROM ip_logs WHERE created_at < NOW() - INTERVAL 1 DAY");

// 2. LOGIN LOGIC
if (isset($_POST['login'])) {
    if ($_POST['admin_pass'] === "saurabh123") { 
        $_SESSION['is_admin'] = true;
        header("Location: admin.php"); 
        exit;
    } else {
        $error = "Access Denied!";
    }
}

// 3. LOGOUT LOGIC
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

// 4. GENERATE KEY LOGIC
if (isset($_POST['create_key']) && isset($_SESSION['is_admin'])) {
    $days = (int)$_POST['custom_days'];
    if ($days <= 0) $days = 1;

    $max_dev = (int)$_POST['max_devices'];
    $custom_input = trim($_POST['custom_key_input']);

    if (!empty($custom_input)) {
        $new_key = $custom_input;
    } else {
        $new_key = "VIP-" . strtoupper(bin2hex(random_bytes(3))) . "-SAURABH";
    }
    
    $expiry = date('Y-m-d H:i:s', strtotime("+$days days"));
    
    $check = $conn->query("SELECT * FROM premium_keys WHERE key_code = '$new_key'");
    
    if ($check->num_rows > 0) {
        $_SESSION['msg'] = "Error: Key Already Exists!";
        $_SESSION['msg_type'] = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO premium_keys (key_code, max_devices, expiry_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sis", $new_key, $max_dev, $expiry);
        
        if ($stmt->execute()) {
            $_SESSION['newly_created_key'] = $new_key;
            $_SESSION['msg'] = "Key Generated Successfully!";
            $_SESSION['msg_type'] = "success";
        }
    }
    header("Location: admin.php");
    exit;
}

// 5. DELETE SELECTED
if (isset($_POST['delete_selected']) && isset($_SESSION['is_admin'])) {
    if(!empty($_POST['check_list'])) {
        $ids_to_delete = $_POST['check_list'];
        $ids = implode(',', array_map('intval', $ids_to_delete));
        
        $conn->query("DELETE FROM ip_logs WHERE id IN ($ids)");
        
        $_SESSION['msg'] = "Selected Logs Deleted Successfully!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['msg'] = "No keys selected!";
        $_SESSION['msg_type'] = "error";
    }
    header("Location: admin.php");
    exit;
}

// 6. DELETE ALL FREE KEYS
if (isset($_POST['del_all_free']) && isset($_SESSION['is_admin'])) {
    $conn->query("DELETE FROM ip_logs");
    $_SESSION['msg'] = "All Website Logs Deleted Successfully!";
    $_SESSION['msg_type'] = "success";
    header("Location: admin.php");
    exit;
}

// 7. INDIVIDUAL DELETE ACTIONS
if (isset($_GET['del_vip']) && isset($_SESSION['is_admin'])) {
    $id = (int)$_GET['del_vip'];
    $conn->query("DELETE FROM premium_keys WHERE id=$id");
    header("Location: admin.php");
    exit;
}
if (isset($_GET['del_free']) && isset($_SESSION['is_admin'])) {
    $id = (int)$_GET['del_free'];
    $conn->query("DELETE FROM ip_logs WHERE id=$id");
    header("Location: admin.php");
    exit;
}

// --- STATS LOGIC (NEW) ---
$total_keys = 0;
$today_keys = 0;
if (isset($_SESSION['is_admin'])) {
    // Count Total
    $res_total = $conn->query("SELECT COUNT(*) as cnt FROM ip_logs");
    $total_keys = $res_total->fetch_assoc()['cnt'];

    // Count Today
    $res_today = $conn->query("SELECT COUNT(*) as cnt FROM ip_logs WHERE DATE(created_at) = CURDATE()");
    $today_keys = $res_today->fetch_assoc()['cnt'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RGB Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@600;700&display=swap" rel="stylesheet">
    <style>
        @keyframes rgbBorder {
            0% { border-color: #ff0000; box-shadow: 0 0 10px #ff0000, 0 0 5px #ff0000 inset; }
            20% { border-color: #ffff00; box-shadow: 0 0 10px #ffff00, 0 0 5px #ffff00 inset; }
            40% { border-color: #00ff00; box-shadow: 0 0 10px #00ff00, 0 0 5px #00ff00 inset; }
            60% { border-color: #00ffff; box-shadow: 0 0 10px #00ffff, 0 0 5px #00ffff inset; }
            80% { border-color: #0000ff; box-shadow: 0 0 10px #0000ff, 0 0 5px #0000ff inset; }
            100% { border-color: #ff00ff; box-shadow: 0 0 10px #ff00ff, 0 0 5px #ff00ff inset; }
        }
        @keyframes textGlow {
            0% { text-shadow: 0 0 5px #00ff41; } 50% { text-shadow: 0 0 20px #00ff41, 0 0 10px #fff; } 100% { text-shadow: 0 0 5px #00ff41; }
        }

        body { background-color: #050505; color: #fff; font-family: 'Rajdhani', sans-serif; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: auto; }

        .logo-area { text-align: center; margin-bottom: 30px; }
        .logo-img { width: 90px; height: 90px; border-radius: 50%; border: 3px solid #fff; animation: rgbBorder 4s infinite linear; }
        h1 { margin: 10px 0 0 0; text-transform: uppercase; font-size: 32px; letter-spacing: 2px; }
        
        .card {
            background: #0a0a0a; border-radius: 15px; padding: 25px; margin-bottom: 30px;
            border: 2px solid transparent; position: relative;
            box-shadow: 0 0 20px rgba(0,0,0,0.8);
        }
        .rgb-card {
            background: linear-gradient(#0a0a0a, #0a0a0a) padding-box,
                        linear-gradient(45deg, #ff0000, #00ff00, #0000ff, #ff00ff) border-box;
            border: 3px solid transparent;
        }

        label { font-size: 14px; color: #00f2ff; display: block; margin-bottom: 5px; font-weight: bold; }
        input {
            width: 100%; padding: 12px; margin-bottom: 15px; background: #111;
            border: 1px solid #333; color: #fff; border-radius: 8px;
            font-family: 'Rajdhani', sans-serif; font-size: 16px; box-sizing: border-box; transition: 0.3s;
        }
        input:focus { border-color: #00ff41; box-shadow: 0 0 10px rgba(0, 255, 65, 0.5); outline: none; }

        .btn-rgb {
            width: 100%; padding: 12px; border: none; border-radius: 8px; cursor: pointer;
            background: linear-gradient(90deg, #00ff41, #008f11); color: #000;
            font-weight: bold; font-size: 18px; text-transform: uppercase; letter-spacing: 1px;
            transition: 0.3s; margin-top: 10px;
        }
        .btn-rgb:hover { box-shadow: 0 0 20px #00ff41; transform: scale(1.02); color: #fff; }

        .logout-btn { color: #ff0055; text-decoration: none; border: 1px solid #ff0055; padding: 5px 15px; border-radius: 5px; font-weight: bold; }
        .logout-btn:hover { background: #ff0055; color: #fff; box-shadow: 0 0 10px #ff0055; }

        table { width: 100%; border-collapse: collapse; font-size: 15px; }
        th { text-align: left; color: #00f2ff; border-bottom: 2px solid #333; padding: 12px; text-transform: uppercase; }
        td { padding: 12px; border-bottom: 1px solid #222; }
        tr:hover { background: #111; }
        
        .del-btn { color: #ff3333; text-decoration: none; font-weight: bold; font-size: 12px; border: 1px solid #ff3333; padding: 4px 8px; border-radius: 4px; }
        .del-btn:hover { background: #ff3333; color: #fff; }

        .success-box {
            background: rgba(0, 255, 65, 0.05); border: 2px solid #00ff41; padding: 20px;
            border-radius: 10px; text-align: center; margin-bottom: 25px;
            animation: textGlow 3s infinite alternate;
        }
        .key-display { font-size: 24px; font-weight: bold; color: #fff; margin: 15px 0; letter-spacing: 2px; background: #000; padding: 10px; border-radius: 5px; border: 1px dashed #00ff41; }
        
        /* Danger Buttons */
        .btn-danger { background: #440000; border: 1px solid red; color: white; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: bold; }
        .btn-danger:hover { background: red; box-shadow: 0 0 10px red; }
        
        .btn-warning { background: #442200; border: 1px solid orange; color: orange; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 12px; font-weight: bold; margin-right: 10px; }
        .btn-warning:hover { background: orange; color: #000; box-shadow: 0 0 10px orange; }

        .flex-row { display: flex; gap: 15px; }
        .flex-row > div { flex: 1; }
        .chk-box { transform: scale(1.5); cursor: pointer; accent-color: #00ff41; }
        
        .stats-badge { background: #222; border: 1px solid #444; padding: 5px 10px; border-radius: 5px; font-size: 13px; margin-left: 10px; color: #aaa; }
        .highlight-today { color: #00ff41; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">

    <?php if (!isset($_SESSION['is_admin'])): ?>
        <div class="logo-area" style="margin-top: 80px;">
            <img src="logo.png" alt="Logo" class="logo-img">
            <h1>SAURABH<span style="color:#00ff41;">XMOD</span></h1>
            <p style="color:#aaa; letter-spacing:3px;">ACCESS CONTROL</p>
        </div>

        <div class="card rgb-card" style="max-width: 400px; margin: 0 auto;">
            <form method="POST">
                <label>SECURE PASSWORD</label>
                <input type="password" name="admin_pass" placeholder="Enter Key...">
                <button type="submit" name="login" class="btn-rgb">UNLOCK PANEL</button>
            </form>
            <?php if(isset($error)) echo "<p style='color:red; text-align:center; margin-top:10px; font-weight:bold;'>⚠️ $error</p>"; ?>
        </div>

    <?php else: ?>
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:30px;">
            <div style="display:flex; align-items:center; gap:15px;">
                <img src="logo.png" alt="Logo" style="width:60px; height:60px; border-radius:50%; box-shadow: 0 0 15px #00f2ff;">
                <div>
                    <h2 style="margin:0; font-size:24px; color:#fff;">OWNER <span style="color:#00ff41;">PANEL</span></h2>
                    <span style="font-size:12px; color:#aaa; letter-spacing:1px;">WELCOME SAURABH</span>
                </div>
            </div>
            <a href="?logout=true" class="logout-btn">LOGOUT</a>
        </div>

        <?php if (isset($_SESSION['newly_created_key'])): ?>
            <div class="success-box">
                <span style="color:#00ff41; font-size:16px;">✅ NEW KEY GENERATED</span>
                <div class="key-display" id="generatedKey"><?php echo $_SESSION['newly_created_key']; ?></div>
                <button class="btn-rgb" style="width:auto; padding:5px 20px; font-size:14px;" onclick="copyGenKey()">COPY NOW</button>
            </div>
            <?php unset($_SESSION['newly_created_key']); ?>
        <?php endif; ?>

        <?php 
            if(isset($_SESSION['msg']) && !isset($_SESSION['newly_created_key'])) {
                $col = ($_SESSION['msg_type'] == 'error') ? 'red' : '#00ff41';
                echo "<p style='color:$col; text-align:center; margin-bottom:20px; font-weight:bold; border:1px solid $col; padding:10px; border-radius:5px;'>" . $_SESSION['msg'] . "</p>";
                unset($_SESSION['msg']);
            }
        ?>

        <div class="card rgb-card">
            <h3 style="color:#fff; margin-top:0; border-bottom:1px solid #333; padding-bottom:10px;">
                <span style="color:#00ff41;">⚡</span> CREATE VIP KEY
            </h3>
            <form method="POST">
                <div class="flex-row">
                    <div style="flex:2;">
                        <label>Custom Key Name (Optional)</label>
                        <input type="text" name="custom_key_input" placeholder="e.g. SAURABH-VIP-1">
                    </div>
                    <div style="flex:1;">
                        <label>Max Devices</label>
                        <input type="number" name="max_devices" value="1" min="1">
                    </div>
                </div>
                <label>Validity (In Days)</label>
                <input type="number" name="custom_days" placeholder="Enter Days (e.g. 7, 30, 365)" required>
                <button type="submit" name="create_key" class="btn-rgb">GENERATE & COPY</button>
            </form>
        </div>

        <div class="card">
            <h3 style="color:#00ff41; margin-top:0;">💎 VIP Keys (Manual)</h3>
            <div style="overflow-x:auto;">
                <table>
                    <tr><th>Key Code</th><th>Devices</th><th>Expires</th><th>Action</th></tr>
                    <?php
                    $sql = "SELECT * FROM premium_keys ORDER BY id DESC";
                    $res = $conn->query($sql);
                    if($res->num_rows > 0) {
                        while($row = $res->fetch_assoc()) {
                            $days = floor((strtotime($row['expiry_date']) - time()) / 86400);
                            $exp_txt = ($days < 0) ? "<span style='color:red'>Expired</span>" : "<span style='color:#fff'>$days Days</span>";
                            $k = $row['key_code'];
                            $copyOnClick = "onclick=\"navigator.clipboard.writeText('$k'); alert('Copied: $k')\"";
                            echo "<tr>";
                            echo "<td style='cursor:pointer; color:#00ff41; font-weight:bold;' $copyOnClick title='Click to Copy'>$k</td>";
                            echo "<td>".$row['devices_used']." / ".$row['max_devices']."</td>";
                            echo "<td>$exp_txt</td>";
                            echo "<td><a href='?del_vip=".$row['id']."' class='del-btn'>DEL</a></td>";
                            echo "</tr>";
                        }
                    } else { echo "<tr><td colspan='4' style='text-align:center; color:#555;'>No keys found.</td></tr>"; }
                    ?>
                </table>
            </div>
        </div>

        <div class="card">
            <form method="POST">
                <div style="border-bottom:1px solid #333; padding-bottom:10px; margin-bottom:15px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                        <div style="display:flex; align-items:center;">
                            <h3 style="color:#00f2ff; margin:0;">🌐 Website Keys</h3>
                            <span class="stats-badge">
                                Today: <span class="highlight-today"><?php echo $today_keys; ?></span> | 
                                Total: <?php echo $total_keys; ?>
                            </span>
                        </div>
                        
                        <div>
                            <button type="submit" name="delete_selected" class="btn-warning">🗑 DELETE SELECTED</button>
                            <button type="submit" name="del_all_free" class="btn-danger" onclick="return confirm('WARNING: Are you sure?');">❌ DELETE ALL</button>
                        </div>
                    </div>
                </div>

                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40px; text-align:center;">
                                    <input type="checkbox" id="checkAll" class="chk-box">
                                </th>
                                <th style="width:50px; color:#aaa;">S.No</th>
                                <th>User IP / Status</th>
                                <th>Key Code</th>
                                <th>Created At</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                        $sql2 = "SELECT * FROM ip_logs ORDER BY id DESC LIMIT 100";
                        $res2 = $conn->query($sql2);
                        
                        // Counter setup
                        $s_no = 1;

                        if($res2->num_rows > 0) {
                            while($row = $res2->fetch_assoc()) {
                                // Time Calculation
                                $created_time = strtotime($row['created_at']);
                                $time_ago = round((time() - $created_time) / 60);
                                $time_txt = ($time_ago > 60) ? round($time_ago/60)."h ago" : $time_ago."m ago";
                                
                                // Exact Date format
                                $exact_date = date("d M, h:i A", $created_time);

                                $dev_status = ($row['device_id']) ? "<span style='color:lime'>Locked</span>" : "<span style='color:gray'>Free</span>";
                                $k = $row['generated_key'];
                                $copyOnClick = "onclick=\"navigator.clipboard.writeText('$k'); alert('Copied: $k')\"";

                                echo "<tr>";
                                echo "<td style='text-align:center;'><input type='checkbox' name='check_list[]' value='".$row['id']."' class='chk-box'></td>";
                                
                                // S.NO Display
                                echo "<td style='color:#aaa;'>$s_no</td>";
                                
                                echo "<td>".$row['user_ip']." <small>($dev_status)</small></td>";
                                echo "<td style='cursor:pointer; color:#00f2ff;' $copyOnClick>$k</td>";
                                
                                // TIME Display (Ago + Exact)
                                echo "<td>
                                        <span style='color:#fff;'>$time_txt</span><br>
                                        <small style='color:#666;'>$exact_date</small>
                                      </td>";
                                
                                echo "<td><a href='?del_free=".$row['id']."' class='del-btn' style='background:#444; border-color:#555;'>RESET</a></td>";
                                echo "</tr>";

                                // Increment Counter
                                $s_no++;
                            }
                        } else { echo "<tr><td colspan='6' style='text-align:center; color:#555;'>No data found.</td></tr>"; }
                        ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>

    <?php endif; ?>

</div>

<script>
    function copyGenKey() {
        var range = document.createRange();
        range.selectNode(document.getElementById("generatedKey"));
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
        document.execCommand("copy");
        window.getSelection().removeAllRanges();
        alert("Key Copied Successfully!");
    }

    document.getElementById('checkAll').onclick = function() {
        var checkboxes = document.querySelectorAll('input[name="check_list[]"]');
        for (var checkbox of checkboxes) {
            checkbox.checked = this.checked;
        }
    }
</script>

</body>
</html>
