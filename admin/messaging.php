<?php
// Include admin header layout
require_once 'includes/admin-header.php';

$success = '';
$error = '';

// Check for session flash messages
if (isset($_SESSION['flash_success'])) {
    $success = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])) {
    $error = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

// Get selected thread ID
$selected_thread_id = isset($_GET['thread_id']) ? intval($_GET['thread_id']) : null;

// Handle Send Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message']) && $selected_thread_id) {
    $message_content = sanitize($_POST['message_content']);
    $admin_id = $_SESSION['admin_id'];

    if (empty($message_content)) {
        $error = "Message content cannot be empty.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (thread_id, sender_role, sender_id, content) VALUES (?, 'admin', ?, ?)");
            $stmt->execute([$selected_thread_id, $admin_id, $message_content]);
            
            $_SESSION['flash_success'] = "Message sent successfully!";
            redirect("messaging.php?thread_id=" . $selected_thread_id);
        } catch (Exception $e) {
            $error = "Failed to send message: " . $e->getMessage();
        }
    }
}

// Handle Create New Thread
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_thread'])) {
    $parent_id = intval($_POST['parent_id']);
    $teacher_id = intval($_POST['teacher_id']);
    $student_id = !empty($_POST['student_id']) ? intval($_POST['student_id']) : null;

    if (!$parent_id || !$teacher_id) {
        $error = "Please select both a parent and a teacher.";
    } else {
        try {
            // Check if thread already exists
            $check_stmt = $pdo->prepare("SELECT id FROM message_threads WHERE parent_id = ? AND teacher_id = ? AND (student_id = ? OR (student_id IS NULL AND ? IS NULL)) LIMIT 1");
            $check_stmt->execute([$parent_id, $teacher_id, $student_id, $student_id]);
            $existing_thread = $check_stmt->fetch();

            if ($existing_thread) {
                $_SESSION['flash_success'] = "Thread already exists.";
                redirect("messaging.php?thread_id=" . $existing_thread['id']);
            } else {
                $stmt = $pdo->prepare("INSERT INTO message_threads (parent_id, teacher_id, student_id) VALUES (?, ?, ?)");
                $stmt->execute([$parent_id, $teacher_id, $student_id]);
                $new_thread_id = $pdo->lastInsertId();

                // Send an automated greeting message from admin
                $greet_stmt = $pdo->prepare("INSERT INTO messages (thread_id, sender_role, sender_id, content) VALUES (?, 'admin', ?, 'Hello! This thread has been established by the administrator to facilitate communication.')");
                $greet_stmt->execute([$new_thread_id, $_SESSION['admin_id']]);

                $_SESSION['flash_success'] = "New message thread created!";
                redirect("messaging.php?thread_id=" . $new_thread_id);
            }
        } catch (Exception $e) {
            $error = "Failed to create thread: " . $e->getMessage();
        }
    }
}

// Fetch all parents, teachers, and students for the new thread form
$parents = [];
$teachers = [];
$students = [];
try {
    $parents = $pdo->query("SELECT id, parent_name, email FROM parent_accounts ORDER BY parent_name ASC")->fetchAll();
    $teachers = $pdo->query("SELECT id, teacher_name, email FROM teacher_accounts ORDER BY teacher_name ASC")->fetchAll();
    $students = $pdo->query("SELECT id, name, roll_no FROM students WHERE status = 'active' ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    // Silent fail
}

// Fetch all threads
$threads = [];
try {
    $threads_stmt = $pdo->query("
        SELECT mt.id, mt.created_at, 
               pa.parent_name, ta.teacher_name, s.name AS student_name,
               (SELECT content FROM messages WHERE thread_id = mt.id ORDER BY id DESC LIMIT 1) AS last_msg,
               (SELECT sent_at FROM messages WHERE thread_id = mt.id ORDER BY id DESC LIMIT 1) AS last_msg_time
        FROM message_threads mt
        JOIN parent_accounts pa ON pa.id = mt.parent_id
        JOIN teacher_accounts ta ON ta.id = mt.teacher_id
        LEFT JOIN students s ON s.id = mt.student_id
        ORDER BY last_msg_time DESC, mt.id DESC
    ");
    $threads = $threads_stmt->fetchAll();
} catch (Exception $e) {
    $error = "Error loading threads: " . $e->getMessage();
}

// Fetch messages of the selected thread
$messages = [];
$selected_thread = null;
if ($selected_thread_id) {
    try {
        // Fetch thread details
        $thread_details_stmt = $pdo->prepare("
            SELECT mt.id, pa.parent_name, ta.teacher_name, s.name AS student_name
            FROM message_threads mt
            JOIN parent_accounts pa ON pa.id = mt.parent_id
            JOIN teacher_accounts ta ON ta.id = mt.teacher_id
            LEFT JOIN students s ON s.id = mt.student_id
            WHERE mt.id = ? LIMIT 1
        ");
        $thread_details_stmt->execute([$selected_thread_id]);
        $selected_thread = $thread_details_stmt->fetch();

        if ($selected_thread) {
            // Fetch messages
            $msg_stmt = $pdo->prepare("
                SELECT m.*, 
                       CASE 
                           WHEN m.sender_role = 'admin' THEN 'Administrator'
                           WHEN m.sender_role = 'parent' THEN ?
                           WHEN m.sender_role = 'teacher' THEN ?
                       END AS sender_name
                FROM messages m
                WHERE m.thread_id = ?
                ORDER BY m.id ASC
            ");
            $msg_stmt->execute([$selected_thread['parent_name'], $selected_thread['teacher_name'], $selected_thread_id]);
            $messages = $msg_stmt->fetchAll();
        }
    } catch (Exception $e) {
        $error = "Error loading messages: " . $e->getMessage();
    }
}
?>

<!-- Header -->
<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
    <div>
        <h2 style="font-family: var(--font-heading); color: var(--admin-primary); margin-bottom: 5px;">Communication Center</h2>
        <p style="color: var(--admin-text-muted); font-size: 0.95rem;">Monitor discussions, broadcast guidelines, and message parents or staff.</p>
    </div>
    <div>
        <button onclick="openModal('createThreadModal')" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Start New Thread
        </button>
    </div>
</div>

<!-- Alert Notifications -->
<?php if (!empty($success)): ?>
    <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
<?php endif; ?>

<!-- Messaging Grid Layout -->
<div style="display: grid; grid-template-columns: 320px 1fr; gap: 30px; height: 600px; margin-bottom: 30px;">
    
    <!-- Left Sidebar: Active Threads List -->
    <div class="admin-card" style="display: flex; flex-direction: column; height: 100%; overflow: hidden;">
        <div class="admin-card-header" style="padding: 15px 20px;">
            <h2>Discussions List</h2>
        </div>
        
        <div style="flex-grow: 1; overflow-y: auto; padding: 10px;">
            <?php if (count($threads) > 0): ?>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($threads as $th): 
                        $is_active = $selected_thread_id === $th['id'];
                    ?>
                        <a href="?thread_id=<?php echo $th['id']; ?>" 
                           style="display: block; padding: 14px; border-radius: 8px; border: 1px solid <?php echo $is_active ? 'var(--admin-accent)' : 'var(--admin-border)'; ?>; 
                                  background: <?php echo $is_active ? 'rgba(201,158,16,0.06)' : '#ffffff'; ?>; text-decoration: none; transition: var(--transition);">
                            <div style="font-weight: 700; color: var(--admin-primary); font-size: 0.95rem; display: flex; align-items: center; gap: 6px;">
                                <i class="fa-solid fa-users" style="color: var(--admin-accent); font-size: 0.85rem;"></i>
                                <?php echo htmlspecialchars($th['parent_name']); ?> / <?php echo htmlspecialchars($th['teacher_name']); ?>
                            </div>
                            <?php if ($th['student_name']): ?>
                                <div style="font-size: 0.8rem; color: var(--admin-text-muted); margin-top: 2px;">
                                    Ref Student: <strong><?php echo htmlspecialchars($th['student_name']); ?></strong>
                                </div>
                            <?php endif; ?>
                            
                            <div style="font-size: 0.82rem; color: #475569; margin-top: 8px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 100%;">
                                <?php echo htmlspecialchars($th['last_msg'] ?? 'No messages yet'); ?>
                            </div>
                            
                            <?php if ($th['last_msg_time']): ?>
                                <div style="font-size: 0.75rem; color: var(--admin-text-muted); text-align: right; margin-top: 6px;">
                                    <?php echo date('d M, h:i A', strtotime($th['last_msg_time'])); ?>
                                </div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--admin-text-muted);">
                    <i class="fa-solid fa-comments" style="font-size: 2rem; display: block; margin-bottom: 10px; opacity: 0.4;"></i>
                    No discussions found.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Right Sidebar: Selected Conversation Chat Window -->
    <div class="admin-card" style="display: flex; flex-direction: column; height: 100%; overflow: hidden;">
        <?php if ($selected_thread): ?>
            <!-- Chat Header -->
            <div class="admin-card-header" style="padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--admin-border);">
                <div>
                    <h2 style="font-size: 1.15rem; color: var(--admin-primary); margin: 0;">
                        <?php echo htmlspecialchars($selected_thread['parent_name']); ?> &harr; <?php echo htmlspecialchars($selected_thread['teacher_name']); ?>
                    </h2>
                    <?php if ($selected_thread['student_name']): ?>
                        <span style="font-size: 0.8rem; color: var(--admin-text-muted);">
                            Student: <strong><?php echo htmlspecialchars($selected_thread['student_name']); ?></strong>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Chat messages body container -->
            <div id="chatHistory" style="flex-grow: 1; overflow-y: auto; padding: 20px; background-color: #f8fafc; display: flex; flex-direction: column; gap: 15px;">
                <?php foreach ($messages as $msg): 
                    $is_admin = $msg['sender_role'] === 'admin';
                ?>
                    <div style="display: flex; flex-direction: column; align-items: <?php echo $is_admin ? 'flex-end' : 'flex-start'; ?>; max-width: 80%; 
                                margin-left: <?php echo $is_admin ? 'auto' : '0'; ?>; margin-right: <?php echo $is_admin ? '0' : 'auto'; ?>;">
                        
                        <span style="font-size: 0.75rem; color: var(--admin-text-muted); font-weight: 700; margin-bottom: 3px; padding: 0 4px;">
                            <?php echo htmlspecialchars($msg['sender_name']); ?>
                        </span>
                        
                        <div style="padding: 12px 16px; border-radius: 10px; font-size: 0.92rem; line-height: 1.5;
                                    background: <?php echo $is_admin ? 'var(--admin-primary)' : '#ffffff'; ?>;
                                    color: <?php echo $is_admin ? '#ffffff' : '#0f172a'; ?>;
                                    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
                                    border: 1px solid <?php echo $is_admin ? 'var(--admin-primary)' : 'var(--admin-border)'; ?>;">
                            <?php echo nl2br(htmlspecialchars($msg['content'])); ?>
                        </div>
                        
                        <span style="font-size: 0.72rem; color: var(--admin-text-muted); margin-top: 4px; padding: 0 4px;">
                            <?php echo date('d M h:i A', strtotime($msg['sent_at'])); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Chat Input Footer -->
            <div style="padding: 15px; border-top: 1px solid var(--admin-border); background: #ffffff;">
                <form method="POST" action="" style="display: flex; gap: 10px; margin-bottom: 0;">
                    <input type="text" name="message_content" class="form-control" placeholder="Write your message here as administrator..." style="margin-bottom: 0;" required autocomplete="off">
                    <button type="submit" name="send_message" class="btn btn-primary" style="padding: 10px 24px; display: inline-flex; align-items: center; gap: 6px;">
                        Send <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
            
            <!-- Auto Scroll Script for Chat Window -->
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const chatHistory = document.getElementById('chatHistory');
                    if (chatHistory) {
                        chatHistory.scrollTop = chatHistory.scrollHeight;
                    }
                });
            </script>
            
        <?php else: ?>
            <div style="flex-grow: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px; color: var(--admin-text-muted); background-color: #f8fafc;">
                <i class="fa-solid fa-comments-dollar" style="font-size: 4rem; margin-bottom: 16px; opacity: 0.3;"></i>
                <h3 style="margin: 0 0 5px; color: var(--admin-primary);">No Thread Selected</h3>
                <p style="margin: 0; font-size: 0.95rem;">Select an active discussion from the left sidebar panel, or start a new thread to communicate.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal: Create New Thread -->
<div id="createThreadModal" class="modal" style="display: none;">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Establish New Message Thread</h3>
            <span class="modal-close" onclick="closeModal('createThreadModal')">&times;</span>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="parent_id">Select Parent Account</label>
                    <select id="parent_id" name="parent_id" class="form-control" required>
                        <option value="">-- Choose Parent --</option>
                        <?php foreach ($parents as $pr): ?>
                            <option value="<?php echo $pr['id']; ?>">
                                <?php echo htmlspecialchars($pr['parent_name']); ?> (<?php echo htmlspecialchars($pr['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Select Teacher Account</label>
                    <select id="teacher_id" name="teacher_id" class="form-control" required>
                        <option value="">-- Choose Teacher --</option>
                        <?php foreach ($teachers as $tr): ?>
                            <option value="<?php echo $tr['id']; ?>">
                                <?php echo htmlspecialchars($tr['teacher_name']); ?> (<?php echo htmlspecialchars($tr['email']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="student_id">Reference Student (Optional)</label>
                    <select id="student_id" name="student_id" class="form-control">
                        <option value="">-- No Student Reference --</option>
                        <?php foreach ($students as $std): ?>
                            <option value="<?php echo $std['id']; ?>">
                                <?php echo htmlspecialchars($std['name']); ?> (Roll: <?php echo htmlspecialchars($std['roll_no']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="modal-footer" style="padding: 15px 24px; border-top: 1px solid var(--admin-border); display: flex; justify-content: flex-end; gap: 12px; background-color: var(--admin-bg);">
                <button type="button" onclick="closeModal('createThreadModal')" class="btn btn-secondary">Cancel</button>
                <button type="submit" name="create_thread" class="btn btn-primary">Establish Thread</button>
            </div>
        </form>
    </div>
</div>

<?php require_once 'includes/admin-footer.php'; ?>
