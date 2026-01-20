<?php
session_start();
require_once '../config.php';

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $id = intval($_POST['id']);
    $status = $_POST['status'];
    $type = $_POST['type'];
    $notes = htmlspecialchars(trim($_POST['notes'] ?? ''));
    
    $conn = getDBConnection();
    if ($conn) {
        if ($type === 'event') {
            $stmt = $conn->prepare("UPDATE event_submissions SET status = ?, notes = ? WHERE id = ?");
        } else {
            $stmt = $conn->prepare("UPDATE contact_submissions SET status = ?, notes = ? WHERE id = ?");
        }
        $stmt->bind_param("ssi", $status, $notes, $id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
    }
    header('Location: dashboard.php');
    exit;
}

// Handle delete
if (isset($_GET['delete']) && isset($_GET['type'])) {
    $id = intval($_GET['delete']);
    $type = $_GET['type'];
    
    $conn = getDBConnection();
    if ($conn) {
        if ($type === 'event') {
            $stmt = $conn->prepare("DELETE FROM event_submissions WHERE id = ?");
        } else {
            $stmt = $conn->prepare("DELETE FROM contact_submissions WHERE id = ?");
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
    }
    header('Location: dashboard.php');
    exit;
}

// Get statistics
$conn = getDBConnection();
$stats = [
    'total_events' => 0,
    'new_events' => 0,
    'total_contacts' => 0,
    'new_contacts' => 0
];

if ($conn) {
    $result = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count FROM event_submissions");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_events'] = $row['total'];
        $stats['new_events'] = $row['new_count'];
    }
    
    $result = $conn->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count FROM contact_submissions");
    if ($result) {
        $row = $result->fetch_assoc();
        $stats['total_contacts'] = $row['total'];
        $stats['new_contacts'] = $row['new_count'];
    }
}

// Get sorting parameters
$sort_by = $_GET['sort'] ?? 'created_at';
$sort_order = $_GET['order'] ?? 'DESC';
$allowed_sort_fields = ['id', 'client_name', 'client_email', 'event_type', 'status', 'created_at'];
if (!in_array($sort_by, $allowed_sort_fields)) {
    $sort_by = 'created_at';
}
$sort_order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';

// Get all submissions with sorting
$recent_events = [];
$recent_contacts = [];

if ($conn) {
    $sort_field = $sort_by === 'client_name' ? 'client_name' : ($sort_by === 'client_email' ? 'client_email' : $sort_by);
    $result = $conn->query("SELECT * FROM event_submissions ORDER BY $sort_field $sort_order");
    if ($result) {
        $recent_events = $result->fetch_all(MYSQLI_ASSOC);
    }
    
    $contact_sort_by = $_GET['contact_sort'] ?? 'created_at';
    $contact_sort_order = $_GET['contact_order'] ?? 'DESC';
    $allowed_contact_fields = ['id', 'name', 'email', 'status', 'created_at'];
    if (!in_array($contact_sort_by, $allowed_contact_fields)) {
        $contact_sort_by = 'created_at';
    }
    $contact_sort_order = strtoupper($contact_sort_order) === 'ASC' ? 'ASC' : 'DESC';
    
    $contact_sort_field = $contact_sort_by === 'name' ? 'name' : ($contact_sort_by === 'email' ? 'email' : $contact_sort_by);
    $result = $conn->query("SELECT * FROM contact_submissions ORDER BY $contact_sort_field $contact_sort_order");
    if ($result) {
        $recent_contacts = $result->fetch_all(MYSQLI_ASSOC);
    }
    $conn->close();
}

$active_tab = $_GET['tab'] ?? 'events';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Wedding Moments</title>
    <link rel="stylesheet" href="../styles.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #f5f5f5;
            font-family: 'Lato', sans-serif;
        }
        .admin-header {
            background: linear-gradient(135deg, var(--dark-bg) 0%, #1a1a1a 100%);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .admin-header h1 {
            font-family: 'Cormorant Garamond', serif;
            color: var(--primary-gold);
            font-size: 1.8rem;
        }
        .admin-header .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .admin-header a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            background: rgba(212, 175, 55, 0.2);
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .admin-header a:hover {
            background: var(--primary-gold);
        }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 40px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid var(--primary-gold);
        }
        .stat-card h3 {
            color: var(--text-gray);
            font-size: 0.9rem;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-gold);
            font-family: 'Cormorant Garamond', serif;
        }
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #e8e8e8;
        }
        .tab {
            padding: 15px 25px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            color: var(--text-gray);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .tab.active {
            color: var(--primary-gold);
            border-bottom-color: var(--primary-gold);
            font-weight: 600;
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: var(--dark-bg);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        th.sortable {
            cursor: pointer;
            user-select: none;
            position: relative;
        }
        th.sortable:hover {
            background: rgba(212, 175, 55, 0.2);
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #e8e8e8;
        }
        tr:hover {
            background: #f9f9f9;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .status-new {
            background: #e3f2fd;
            color: #1976d2;
        }
        .status-contacted {
            background: #fff3e0;
            color: #f57c00;
        }
        .status-confirmed {
            background: #e8f5e9;
            color: #388e3c;
        }
        .status-completed {
            background: #f1f8e9;
            color: #689f38;
        }
        .status-read {
            background: #e8f5e9;
            color: #388e3c;
        }
        .status-replied {
            background: #e1f5fe;
            color: #0277bd;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.85rem;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }
        .btn-edit {
            background: var(--primary-gold);
            color: white;
        }
        .btn-delete {
            background: #f44336;
            color: white;
        }
        .btn-whatsapp {
            background: #25D366;
            color: white;
        }
        .btn:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }
        .btn-group {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-header {
            margin-bottom: 20px;
        }
        .modal-header h2 {
            font-family: 'Cormorant Garamond', serif;
            color: var(--primary-gold);
            margin-bottom: 10px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: var(--text-dark);
        }
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e8e8e8;
            border-radius: 5px;
            font-size: 1rem;
        }
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-gray);
        }
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        @media (max-width: 768px) {
            .admin-header {
                flex-direction: column;
                gap: 15px;
                padding: 15px 20px;
            }
            .admin-header .user-info {
                flex-wrap: wrap;
                justify-content: center;
            }
            .container {
                padding: 20px 15px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .table-container {
                overflow-x: auto;
            }
            table {
                min-width: 800px;
            }
            th, td {
                padding: 10px 8px;
                font-size: 0.85rem;
            }
            .btn-group {
                flex-direction: column;
            }
            .btn {
                width: 100%;
                margin-bottom: 5px;
            }
            .modal-content {
                width: 95%;
                margin: 10px;
                padding: 20px;
            }
            .details-modal, .whatsapp-modal {
                max-width: 95%;
            }
        }
        @media (max-width: 480px) {
            .admin-header h1 {
                font-size: 1.4rem;
            }
            .stat-card .number {
                font-size: 2rem;
            }
            .tabs {
                flex-wrap: wrap;
            }
            .tab {
                flex: 1;
                min-width: 120px;
            }
        }
        .details-modal {
            max-width: 700px;
        }
        .details-section {
            margin-bottom: 25px;
        }
        .details-section h3 {
            font-family: 'Cormorant Garamond', serif;
            color: var(--primary-gold);
            margin-bottom: 15px;
            font-size: 1.5rem;
            border-bottom: 2px solid var(--primary-gold);
            padding-bottom: 10px;
        }
        .detail-item {
            display: flex;
            margin-bottom: 12px;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        .detail-label {
            font-weight: 600;
            min-width: 150px;
            color: var(--text-dark);
        }
        .detail-value {
            flex: 1;
            color: var(--text-gray);
        }
        .whatsapp-modal {
            max-width: 600px;
        }
        .message-template {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #25D366;
        }
        .message-preview {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
            min-height: 150px;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
            font-family: 'Lato', sans-serif;
            line-height: 1.6;
        }
        .template-select {
            margin-bottom: 15px;
        }
        .template-select select {
            width: 100%;
            padding: 10px;
            border: 2px solid #e8e8e8;
            border-radius: 5px;
            font-size: 1rem;
        }
    </style>
</head>
<body>
    <div class="admin-header">
        <h1>Wedding Moments - Admin Dashboard</h1>
        <div class="user-info">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="?logout=1">Logout</a>
            <a href="../index.php">View Website</a>
        </div>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Event Submissions</h3>
                <div class="number"><?php echo $stats['total_events']; ?></div>
            </div>
            <div class="stat-card">
                <h3>New Event Submissions</h3>
                <div class="number"><?php echo $stats['new_events']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Contact Messages</h3>
                <div class="number"><?php echo $stats['total_contacts']; ?></div>
            </div>
            <div class="stat-card">
                <h3>New Contact Messages</h3>
                <div class="number"><?php echo $stats['new_contacts']; ?></div>
            </div>
        </div>
        
        <div class="tabs">
            <button class="tab <?php echo $active_tab === 'events' ? 'active' : ''; ?>" onclick="switchTab('events')">Event Submissions</button>
            <button class="tab <?php echo $active_tab === 'contacts' ? 'active' : ''; ?>" onclick="switchTab('contacts')">Contact Messages</button>
        </div>
        
        <div id="events-tab" class="tab-content <?php echo $active_tab === 'events' ? 'active' : ''; ?>">
            <div class="table-container">
                <?php if (empty($recent_events)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📋</div>
                        <p>No event submissions yet.</p>
                    </div>
                <?php else: ?>
                    <table id="events-table">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="id">ID <?php echo $sort_by === 'id' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th class="sortable" data-sort="client_name">Name <?php echo $sort_by === 'client_name' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th class="sortable" data-sort="client_email">Email <?php echo $sort_by === 'client_email' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th>Phone</th>
                                <th class="sortable" data-sort="event_type">Event Type <?php echo $sort_by === 'event_type' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th>Call Time</th>
                                <th class="sortable" data-sort="status">Status <?php echo $sort_by === 'status' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th class="sortable" data-sort="created_at">Date <?php echo $sort_by === 'created_at' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_events as $event): 
                                $formData = !empty($event['form_data']) ? json_decode($event['form_data'], true) : [];
                            ?>
                                <tr>
                                    <td><?php echo $event['id']; ?></td>
                                    <td><?php echo htmlspecialchars($event['client_name']); ?></td>
                                    <td><?php echo htmlspecialchars($event['client_email']); ?></td>
                                    <td><?php echo htmlspecialchars($event['client_phone']); ?></td>
                                    <td><?php echo ucfirst(htmlspecialchars($event['event_type'])); ?></td>
                                    <td><?php echo htmlspecialchars($event['best_call_time'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $event['status']; ?>">
                                            <?php echo ucfirst($event['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($event['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-edit" onclick="viewDetails(<?php echo $event['id']; ?>, 'event', <?php echo htmlspecialchars(json_encode($event)); ?>, <?php echo htmlspecialchars(json_encode($formData)); ?>)">View</button>
                                            <button class="btn btn-whatsapp" onclick="openWhatsAppModalEvent(<?php echo $event['id']; ?>, <?php echo htmlspecialchars(json_encode($event)); ?>, <?php echo htmlspecialchars(json_encode($formData)); ?>)">📱 WhatsApp</button>
                                            <button class="btn btn-edit" onclick="openModal(<?php echo $event['id']; ?>, 'event', '<?php echo $event['status']; ?>', `<?php echo addslashes($event['notes'] ?? ''); ?>`)">Edit</button>
                                            <a href="?delete=<?php echo $event['id']; ?>&type=event&tab=events" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this submission?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <div id="contacts-tab" class="tab-content <?php echo $active_tab === 'contacts' ? 'active' : ''; ?>">
            <div class="table-container">
                <?php if (empty($recent_contacts)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">✉️</div>
                        <p>No contact messages yet.</p>
                    </div>
                <?php else: ?>
                    <table id="contacts-table">
                        <thead>
                            <tr>
                                <th class="sortable" data-sort="id">ID <?php echo $contact_sort_by === 'id' ? ($contact_sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th class="sortable" data-sort="name">Name <?php echo $contact_sort_by === 'name' ? ($contact_sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th class="sortable" data-sort="email">Email <?php echo $contact_sort_by === 'email' ? ($contact_sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th class="sortable" data-sort="status">Status <?php echo $contact_sort_by === 'status' ? ($contact_sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th class="sortable" data-sort="created_at">Date <?php echo $contact_sort_by === 'created_at' ? ($contact_sort_order === 'ASC' ? '↑' : '↓') : ''; ?></th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_contacts as $contact): ?>
                                <tr>
                                    <td><?php echo $contact['id']; ?></td>
                                    <td><?php echo htmlspecialchars($contact['name']); ?></td>
                                    <td><?php echo htmlspecialchars($contact['email']); ?></td>
                                    <td><?php echo htmlspecialchars($contact['subject'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars(substr($contact['message'], 0, 50)) . '...'; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $contact['status']; ?>">
                                            <?php echo ucfirst($contact['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($contact['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-edit" onclick="viewDetails(<?php echo $contact['id']; ?>, 'contact', <?php echo htmlspecialchars(json_encode($contact)); ?>, null)">View</button>
                                            <button class="btn btn-whatsapp" onclick="openWhatsAppModalContact(<?php echo $contact['id']; ?>, <?php echo htmlspecialchars(json_encode($contact)); ?>)">📱 WhatsApp</button>
                                            <button class="btn btn-edit" onclick="openModal(<?php echo $contact['id']; ?>, 'contact', '<?php echo $contact['status']; ?>', `<?php echo addslashes($contact['notes'] ?? ''); ?>`)">Edit</button>
                                            <a href="?delete=<?php echo $contact['id']; ?>&type=contact&tab=contacts" class="btn btn-delete" onclick="return confirm('Are you sure you want to delete this message?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Details Modal -->
    <div id="detailsModal" class="modal">
        <div class="modal-content details-modal">
            <div class="modal-header">
                <h2>Submission Details</h2>
            </div>
            <div id="detailsContent"></div>
            <div class="form-actions">
                <button type="button" class="btn" onclick="closeDetailsModal()">Close</button>
            </div>
        </div>
    </div>
    
    <!-- WhatsApp Modal -->
    <div id="whatsappModal" class="modal">
        <div class="modal-content whatsapp-modal">
            <div class="modal-header">
                <h2>📱 Send WhatsApp Message</h2>
            </div>
            <form id="whatsappForm">
                <input type="hidden" id="whatsapp_id" name="id">
                <input type="hidden" id="whatsapp_type" name="type">
                <input type="hidden" id="whatsapp_phone" name="phone">
                
                <div class="form-group">
                    <label for="template_select">Message Template</label>
                    <div class="template-select">
                        <select id="template_select" onchange="updateMessageTemplate()">
                            <option value="custom">Custom Message</option>
                            <option value="greeting">Greeting & Acknowledgment</option>
                            <option value="confirmation">Booking Confirmation</option>
                            <option value="followup">Follow-up</option>
                            <option value="reminder">Event Reminder</option>
                            <option value="thankyou">Thank You</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_phone_input">Phone Number (with country code)</label>
                    <input type="text" id="whatsapp_phone_input" placeholder="e.g., 919876543210" oninput="document.getElementById('whatsapp_phone').value = this.value.replace(/[^0-9]/g, ''); updateWhatsAppLink();">
                </div>
                
                <div class="form-group">
                    <label for="whatsapp_message">Message</label>
                    <div class="message-preview" id="message_preview">Your message will appear here...</div>
                    <textarea id="whatsapp_message" name="message" rows="8" oninput="updatePreview()" style="margin-top: 10px;"></textarea>
                </div>
                
                <div class="form-actions">
                    <a id="whatsapp_link" href="#" target="_blank" class="btn btn-whatsapp" style="flex: 1;">Send via WhatsApp</a>
                    <button type="button" class="btn" onclick="closeWhatsAppModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Update Status</h2>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="id" id="modal_id">
                <input type="hidden" name="type" id="modal_type">
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="modal_status" required>
                        <option value="new">New</option>
                        <option value="contacted">Contacted</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="read">Read</option>
                        <option value="replied">Replied</option>
                        <option value="archived">Archived</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea name="notes" id="modal_notes" placeholder="Add any notes here..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-edit">Update</button>
                    <button type="button" class="btn" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            
            event.target.classList.add('active');
            document.getElementById(tab + '-tab').classList.add('active');
            
            // Update URL
            window.history.pushState({}, '', '?tab=' + tab);
        }
        
        // Sorting functionality
        document.querySelectorAll('.sortable').forEach(th => {
            th.addEventListener('click', function() {
                const sortField = this.dataset.sort;
                const currentTab = document.querySelector('.tab.active').textContent.toLowerCase().includes('event') ? 'events' : 'contacts';
                const urlParams = new URLSearchParams(window.location.search);
                const currentSort = urlParams.get('sort') || urlParams.get('contact_sort') || 'created_at';
                const currentOrder = urlParams.get('order') || urlParams.get('contact_order') || 'DESC';
                
                let newOrder = 'ASC';
                if (currentTab === 'events') {
                    if (currentSort === sortField && currentOrder === 'ASC') {
                        newOrder = 'DESC';
                    }
                    window.location.href = '?tab=events&sort=' + sortField + '&order=' + newOrder;
                } else {
                    if (currentSort === sortField && currentOrder === 'ASC') {
                        newOrder = 'DESC';
                    }
                    window.location.href = '?tab=contacts&contact_sort=' + sortField + '&contact_order=' + newOrder;
                }
            });
        });
        
        function viewDetails(id, type, data, formData) {
            const content = document.getElementById('detailsContent');
            let html = '';
            
            if (type === 'event') {
                html += '<div class="details-section"><h3>Client Information</h3>';
                html += '<div class="detail-item"><span class="detail-label">Name:</span><span class="detail-value">' + escapeHtml(data.client_name) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Email:</span><span class="detail-value">' + escapeHtml(data.client_email) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Phone:</span><span class="detail-value">' + escapeHtml(data.client_phone) + '</span></div>';
                html += '</div>';
                
                html += '<div class="details-section"><h3>Event Details</h3>';
                html += '<div class="detail-item"><span class="detail-label">Event Type:</span><span class="detail-value">' + escapeHtml(data.event_type.charAt(0).toUpperCase() + data.event_type.slice(1)) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Best Call Time:</span><span class="detail-value">' + escapeHtml(data.best_call_time || 'N/A') + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Preferred Day:</span><span class="detail-value">' + escapeHtml(data.preferred_day || 'N/A') + '</span></div>';
                html += '</div>';
                
                if (formData && Object.keys(formData).length > 0) {
                    html += '<div class="details-section"><h3>Additional Information</h3>';
                    for (const [key, value] of Object.entries(formData)) {
                        if (value && value !== '') {
                            const label = key.replace(/([A-Z])/g, ' $1').replace(/^./, str => str.toUpperCase());
                            html += '<div class="detail-item"><span class="detail-label">' + escapeHtml(label) + ':</span><span class="detail-value">' + escapeHtml(value) + '</span></div>';
                        }
                    }
                    html += '</div>';
                }
                
                html += '<div class="details-section"><h3>Status & Notes</h3>';
                html += '<div class="detail-item"><span class="detail-label">Status:</span><span class="detail-value">' + escapeHtml(data.status.charAt(0).toUpperCase() + data.status.slice(1)) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Submitted:</span><span class="detail-value">' + new Date(data.created_at).toLocaleString() + '</span></div>';
                if (data.notes) {
                    html += '<div class="detail-item"><span class="detail-label">Notes:</span><span class="detail-value">' + escapeHtml(data.notes) + '</span></div>';
                }
                html += '</div>';
            } else {
                html += '<div class="details-section"><h3>Contact Information</h3>';
                html += '<div class="detail-item"><span class="detail-label">Name:</span><span class="detail-value">' + escapeHtml(data.name) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Email:</span><span class="detail-value">' + escapeHtml(data.email) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Subject:</span><span class="detail-value">' + escapeHtml(data.subject || 'N/A') + '</span></div>';
                html += '</div>';
                
                html += '<div class="details-section"><h3>Message</h3>';
                html += '<div class="detail-item"><span class="detail-value" style="white-space: pre-wrap;">' + escapeHtml(data.message) + '</span></div>';
                html += '</div>';
                
                html += '<div class="details-section"><h3>Status & Notes</h3>';
                html += '<div class="detail-item"><span class="detail-label">Status:</span><span class="detail-value">' + escapeHtml(data.status.charAt(0).toUpperCase() + data.status.slice(1)) + '</span></div>';
                html += '<div class="detail-item"><span class="detail-label">Submitted:</span><span class="detail-value">' + new Date(data.created_at).toLocaleString() + '</span></div>';
                if (data.notes) {
                    html += '<div class="detail-item"><span class="detail-label">Notes:</span><span class="detail-value">' + escapeHtml(data.notes) + '</span></div>';
                }
                html += '</div>';
            }
            
            content.innerHTML = html;
            document.getElementById('detailsModal').classList.add('active');
        }
        
        function closeDetailsModal() {
            document.getElementById('detailsModal').classList.remove('active');
        }
        
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, m => map[m]);
        }
        
        function openModal(id, type, status, notes) {
            document.getElementById('modal_id').value = id;
            document.getElementById('modal_type').value = type;
            document.getElementById('modal_status').value = status;
            document.getElementById('modal_notes').value = notes || '';
            document.getElementById('editModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('editModal').classList.remove('active');
        }
        
        // Close modals on outside click
        document.getElementById('editModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        document.getElementById('detailsModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDetailsModal();
            }
        });
        
        // WhatsApp functionality
        let currentWhatsAppData = null;
        let currentWhatsAppFormData = null;
        
        const messageTemplates = {
            greeting: function(data, formData) {
                const name = data.client_name || data.name;
                const eventType = data.event_type ? data.event_type.charAt(0).toUpperCase() + data.event_type.slice(1) : 'Event';
                return `Hello ${name}! 👋

Thank you for contacting Wedding Moments! We're thrilled that you're considering us for your ${eventType}.

We've received your inquiry and our team will review it shortly. We'll get back to you within 24 hours.

Best regards,
Wedding Moments Team
📞 +91 44 4234 5678`;
            },
            confirmation: function(data, formData) {
                const name = data.client_name || data.name;
                const eventType = data.event_type ? data.event_type.charAt(0).toUpperCase() + data.event_type.slice(1) : 'Event';
                const eventDate = formData && formData.eventDate ? formData.eventDate : 'TBD';
                return `Hello ${name}! 🎉

Great news! We're excited to confirm your ${eventType} photography booking with Wedding Moments!

Event Date: ${eventDate}
Event Type: ${eventType}

Our team will be in touch soon to discuss the details and answer any questions you may have.

We look forward to capturing your special moments!

Best regards,
Wedding Moments Team
📞 +91 44 4234 5678`;
            },
            followup: function(data, formData) {
                const name = data.client_name || data.name;
                return `Hello ${name}! 👋

We wanted to follow up on your inquiry with Wedding Moments. 

Is there a convenient time for us to discuss your photography needs? Please let us know your preferred time, and we'll be happy to schedule a call.

Looking forward to hearing from you!

Best regards,
Wedding Moments Team
📞 +91 44 4234 5678`;
            },
            reminder: function(data, formData) {
                const name = data.client_name || data.name;
                const eventDate = formData && formData.eventDate ? formData.eventDate : 'your event';
                return `Hello ${name}! 📅

This is a friendly reminder about your upcoming event on ${eventDate}.

We're excited to be part of your special day! If you have any last-minute questions or need to discuss any details, please don't hesitate to reach out.

See you soon!

Best regards,
Wedding Moments Team
📞 +91 44 4234 5678`;
            },
            thankyou: function(data, formData) {
                const name = data.client_name || data.name;
                return `Hello ${name}! 🙏

Thank you for choosing Wedding Moments for your special occasion!

We're honored to have been part of your celebration. We hope you're delighted with the memories we've captured together.

If you need anything else or have any questions, please feel free to reach out.

Warm regards,
Wedding Moments Team
📞 +91 44 4234 5678`;
            },
            custom: function(data, formData) {
                return '';
            }
        };
        
        function openWhatsAppModalEvent(id, data, formData) {
            currentWhatsAppData = data;
            currentWhatsAppFormData = formData;
            document.getElementById('whatsapp_id').value = id;
            document.getElementById('whatsapp_type').value = 'event';
            
            // Extract and clean phone number
            let phone = data.client_phone || '';
            phone = phone.replace(/[\s\-\(\)]/g, '');
            if (phone.startsWith('91') && phone.length > 10) {
                // Already has country code
            } else if (phone.startsWith('+91')) {
                phone = phone.substring(3);
            } else if (phone.length === 10) {
                phone = '91' + phone;
            } else if (phone.length > 10 && !phone.startsWith('91')) {
                phone = '91' + phone.replace(/^91/, '');
            }
            
            document.getElementById('whatsapp_phone').value = phone;
            document.getElementById('whatsapp_phone_input').value = phone;
            document.getElementById('template_select').value = 'greeting';
            updateMessageTemplate();
            document.getElementById('whatsappModal').classList.add('active');
        }
        
        function openWhatsAppModalContact(id, data) {
            currentWhatsAppData = data;
            currentWhatsAppFormData = null;
            document.getElementById('whatsapp_id').value = id;
            document.getElementById('whatsapp_type').value = 'contact';
            
            // For contact form, we don't have phone, so we'll need to ask or use email
            // For now, we'll leave it empty and user can enter manually
            document.getElementById('whatsapp_phone').value = '';
            document.getElementById('template_select').value = 'greeting';
            updateMessageTemplate();
            document.getElementById('whatsappModal').classList.add('active');
        }
        
        function closeWhatsAppModal() {
            document.getElementById('whatsappModal').classList.remove('active');
            currentWhatsAppData = null;
            currentWhatsAppFormData = null;
        }
        
        function updateMessageTemplate() {
            const template = document.getElementById('template_select').value;
            let message = '';
            
            if (template !== 'custom' && messageTemplates[template] && currentWhatsAppData) {
                message = messageTemplates[template](currentWhatsAppData, currentWhatsAppFormData || {});
            }
            
            document.getElementById('whatsapp_message').value = message;
            updatePreview();
        }
        
        function updatePreview() {
            const message = document.getElementById('whatsapp_message').value;
            document.getElementById('message_preview').textContent = message || 'Your message will appear here...';
            updateWhatsAppLink();
        }
        
        function updateWhatsAppLink() {
            const phone = document.getElementById('whatsapp_phone').value;
            const message = document.getElementById('whatsapp_message').value;
            
            if (phone && message) {
                const encodedMessage = encodeURIComponent(message);
                const whatsappUrl = `https://wa.me/${phone}?text=${encodedMessage}`;
                document.getElementById('whatsapp_link').href = whatsappUrl;
                document.getElementById('whatsapp_link').style.display = 'inline-block';
            } else {
                document.getElementById('whatsapp_link').href = '#';
                document.getElementById('whatsapp_link').style.display = phone ? 'inline-block' : 'none';
            }
        }
        
        // Initialize
        document.getElementById('whatsapp_message').addEventListener('input', updatePreview);
        document.getElementById('whatsapp_phone').addEventListener('input', updateWhatsAppLink);
        document.getElementById('template_select').addEventListener('change', updateMessageTemplate);
        
        // Close WhatsApp modal on outside click
        document.getElementById('whatsappModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeWhatsAppModal();
            }
        });
    </script>
</body>
</html>
