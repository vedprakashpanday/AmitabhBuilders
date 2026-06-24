<?php
session_start();
include_once "connectdb.php";

// Check Admin Login
if (!isset($_SESSION['sponsor_id']) || $_SESSION['status'] !== 'active') {
    header('Location: ../../adminlogin.php');
    exit();
}

// ==========================================
// 1. AUTO CREATE TABLES
// ==========================================
try {
    // MOU Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `tbl_mou` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `member_id` varchar(50) NOT NULL,
      `letter_content` longtext NOT NULL,
      `is_allowed` tinyint(1) NOT NULL DEFAULT 1,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Common MOU Template Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `common_mou` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `type` varchar(50) NOT NULL,
      `content` longtext NOT NULL,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {}

// ==========================================
// 2. AJAX HANDLERS
// ==========================================
if (isset($_POST['action'])) {
    
    // FETCH MEMBER DATA + COMMISSION
    if ($_POST['action'] === 'get_member_data') {
        if (ob_get_length()) ob_clean(); 
        header('Content-Type: application/json');

        try {
            $mem_id = trim($_POST['mem_id']);
            
            $stmt = $pdo->prepare("SELECT * FROM tbl_regist WHERE mem_sid = ?");
            $stmt->execute([$mem_id]);
            $mem = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($mem) {
                // Fetch Commission
                $commission = "0";
                $designation = $mem['designation'] ?? 'Member';
                try {
                    // Note: Ensure your commission table name is correct (tbl_comission or tbl_commission)
                    $stmt_com = $pdo->prepare("SELECT commission FROM tbl_commision WHERE designation = ? LIMIT 1");
                    $stmt_com->execute([$designation]);
                    $commission = $stmt_com->fetchColumn() ?: "0";
                } catch (Throwable $e) {}

               // DOJ को '1st July, 2025' वाले फॉर्मेट में बदलने के लिए
$joining_date = !empty($mem['doj']) ? date('dS F, Y', strtotime($mem['doj'])) : date('dS F, Y');

$data = [
    'm_name' => $mem['m_name'] ?? 'Unknown',
    'so_do_name' => $mem['so_do_name'] ?? '-',
    'address' => $mem['address'] ?? '-',
    'designation' => $designation,
    'commission' => $commission,
    'joining_date' => $joining_date // यहाँ doj भेज रहे हैं
];

                echo json_encode(['status' => 'success', 'data' => $data]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Member not found']);
            }
        } catch (Throwable $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit;
    }

    // FETCH COMMON MOU
    if ($_POST['action'] === 'get_common') {
        $stmt = $pdo->prepare("SELECT content FROM common_mou WHERE type = 'member_mou' LIMIT 1");
        $stmt->execute();
        $content = $stmt->fetchColumn();
        echo json_encode(['exists' => $content ? true : false, 'content' => $content]);
        exit;
    }

    // SAVE COMMON MOU
    if ($_POST['action'] === 'save_common') {
        $content = $_POST['content'];
        $stmt = $pdo->prepare("SELECT id FROM common_mou WHERE type = 'member_mou' LIMIT 1");
        $stmt->execute();
        $exists = $stmt->fetchColumn();

        if ($exists) {
            $pdo->prepare("UPDATE common_mou SET content = ? WHERE id = ?")->execute([$content, $exists]);
        } else {
            $pdo->prepare("INSERT INTO common_mou (type, content) VALUES ('member_mou', ?)")->execute([$content]);
        }
        echo 'success';
        exit;
    }

    // TOGGLE ALLOW/DISALLOW
    if ($_POST['action'] === 'toggle_allow') {
        $pdo->prepare("UPDATE tbl_mou SET is_allowed = ? WHERE id = ?")->execute([$_POST['status'], $_POST['id']]);
        echo 'success';
        exit;
    }

    // DELETE MOU
    if ($_POST['action'] === 'delete_mou') {
        $pdo->prepare("DELETE FROM tbl_mou WHERE id = ?")->execute([$_POST['id']]);
        echo 'success';
        exit;
    }

   // SERVER SIDE DATATABLES FETCH
    if ($_POST['action'] === 'fetch_mou_list') {
        if (ob_get_length()) ob_clean();
        header('Content-Type: application/json'); // 🔥 JSON Force header

        try {
            $start = $_POST['start'] ?? 0;
            $length = $_POST['length'] ?? 10;
            $searchValue = $_POST['search']['value'] ?? '';

            $where = "1=1";
            $params = [];

            if (!empty($searchValue)) {
                $where .= " AND (tm.member_id LIKE ? OR tr.m_name LIKE ?)";
                $params = ["%$searchValue%", "%$searchValue%"];
            }

            // Total
            $tot = $pdo->query("SELECT COUNT(*) FROM tbl_mou")->fetchColumn();
            
            // Filtered Total - 🔥 FIX: COLLATE utf8mb4_general_ci जोड़ा गया है 🔥
            $filtStmt = $pdo->prepare("SELECT COUNT(*) FROM tbl_mou tm LEFT JOIN tbl_regist tr ON tm.member_id COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci WHERE $where");
            $filtStmt->execute($params);
            $filtTot = $filtStmt->fetchColumn();

            // Data - 🔥 FIX: COLLATE utf8mb4_general_ci जोड़ा गया है 🔥
            $sql = "SELECT tm.*, tr.m_name, tr.designation FROM tbl_mou tm LEFT JOIN tbl_regist tr ON tm.member_id COLLATE utf8mb4_general_ci = tr.mem_sid COLLATE utf8mb4_general_ci WHERE $where ORDER BY tm.id DESC LIMIT $start, $length";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $data = [];
            $i = $start + 1;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $safe_content = htmlspecialchars($row['letter_content'] ?? '', ENT_QUOTES);
                $checked = $row['is_allowed'] == 1 ? 'checked' : '';
                
                $toggleBtn = "<div class='form-check form-switch d-flex justify-content-center'>
                                <input class='form-check-input toggle-allow-btn' type='checkbox' data-id='{$row['id']}' $checked style='cursor:pointer; width:40px; height:20px;'>
                              </div>";

                $actions = "
                    <button class='btn btn-sm btn-primary view-mou' data-content='{$safe_content}' title='View MOU'><i class='mdi mdi-eye'></i></button>
                    <button class='btn btn-sm btn-warning edit-mou' data-id='{$row['id']}' data-mid='{$row['member_id']}' data-content='{$safe_content}' title='Edit'><i class='mdi mdi-pencil'></i></button>
                    <button class='btn btn-sm btn-danger del-mou' data-id='{$row['id']}' title='Delete'><i class='mdi mdi-delete'></i></button>
                    <button class='btn btn-sm btn-info print-mou' data-content='{$safe_content}' title='Print'><i class='mdi mdi-printer'></i></button>
                ";

                $data[] = [
                    $i++,
                    "<b>" . ($row['m_name'] ?? 'Unknown') . "</b><br><small>{$row['member_id']}</small>",
                    $row['designation'] ?? '-',
                    date('d M, Y', strtotime($row['created_at'])),
                    $toggleBtn,
                    $actions
                ];
            }

            echo json_encode([
                "draw" => intval($_POST['draw'] ?? 1),
                "recordsTotal" => intval($tot),
                "recordsFiltered" => intval($filtTot),
                "data" => $data
            ]);
        } catch (Exception $e) {
            echo json_encode([
                "draw" => intval($_POST['draw'] ?? 1),
                "recordsTotal" => 0,
                "recordsFiltered" => 0,
                "data" => [],
                "error" => "Database Error: " . $e->getMessage()
            ]);
        }
        exit;
    }
}

// ==========================================
// 3. SAVE / UPDATE MOU
// ==========================================
if (isset($_POST['save_mou'])) {
    $edit_id = $_POST['edit_id'] ?? '';
    $member_id = $_POST['member_id'];
    $letter_content = $_POST['letter_content'];

    if (!empty($edit_id)) {
        $stmt = $pdo->prepare("UPDATE tbl_mou SET member_id=?, letter_content=? WHERE id=?");
        $stmt->execute([$member_id, $letter_content, $edit_id]);
        $msg = "MOU Updated Successfully!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO tbl_mou (member_id, letter_content) VALUES (?, ?)");
        $stmt->execute([$member_id, $letter_content]);
        $msg = "MOU Generated Successfully!";
    }
    echo "<script>alert('$msg'); window.location.href='member_mou.php';</script>";
    exit;
}

// Fetch All Members for Select2
$members = [];
try {
    $members = $pdo->query("SELECT mem_sid, m_name FROM tbl_regist where status='active' ORDER BY m_name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e){}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Member MOU | Amitabh Builders</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/x-icon" href="../../icon/harihomes1-fevicon.png">
    <link rel="stylesheet" href="../resources/vendors/feather/feather.css">
    <link rel="stylesheet" href="../resources/vendors/ti-icons/css/themify-icons.css">
    <link rel="stylesheet" href="../resources/vendors/css/vendor.bundle.base.css">
    <link rel="stylesheet" href="../resources/vendors/mdi/css/materialdesignicons.min.css">
    <link rel="stylesheet" href="../resources/css/vertical-layout-light/style.css">
    <link rel="stylesheet" href="../resources/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

    <style>
        .select2-container .select2-selection--single { height: 45px; border: 1px solid #ced4da; padding-top: 8px; border-radius: 6px; }
        
        /* 🔥 Hide commission section inside Summernote editor only 🔥 */
        .note-editable .commission-section { display: none !important; }

        /* 🔥 Ensure commission section is visible in View Modal and Print 🔥 */
        #viewLetterContent .commission-section { display: block !important; }
        @media print { .commission-section { display: block !important; } }
    </style>
</head>

<body class="bg-light">
    <div class="wrapper">
        <div class="container-scroller">
            <div class="container-fluid page-body-wrapper">
                <?php include 'adminheadersidepanel.php'; ?>

                <div class="main-panel w-100">
                    <div class="content-wrapper">
                        
                        <div class="card shadow border-0 rounded-4 mb-4">
                            <div class="card-header bg-primary text-white py-3 rounded-top-4">
                                <h4 class="mb-0 fw-bold"><i class="mdi mdi-handshake me-2"></i>Generate Member MOU</h4>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST" id="mouForm">
                                    <input type="hidden" name="edit_id" id="edit_id">

                                    <div class="row align-items-center mb-4">
                                        <div class="col-md-5">
                                            <label class="form-label fw-bold">Select Member (ABM)</label>
                                            <select name="member_id" id="memberSelect" class="form-control" required>
                                                <option value="">Search by Name or ID...</option>
                                                <?php foreach ($members as $mem): ?>
                                                    <option value="<?= $mem['mem_sid'] ?>"><?= $mem['m_name'] ?> (<?= $mem['mem_sid'] ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="col-md-7 d-flex gap-4 mt-4">
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="applyCommonBtn">
                                                <label class="form-check-label fw-bold text-success ms-2" for="applyCommonBtn">Apply Common MOU Template</label>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" id="editCommonBtn">
                                                <label class="form-check-label fw-bold text-warning ms-2" for="editCommonBtn">Edit Common Template</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-bold text-danger">MOU Content (Commission details are hidden here but will appear in Print/View)</label>
                                            <textarea name="letter_content" id="letter_content" class="summernote" required></textarea>
                                        </div>
                                    </div>

                                    <div class="text-center mt-3">
                                        <button type="submit" name="save_mou" id="submitBtn" class="btn btn-success px-5 fw-bold py-2 rounded-pill shadow">
                                            <i class="mdi mdi-content-save"></i> Save MOU
                                        </button>
                                        <button type="button" id="cancelEdit" class="btn btn-danger px-4 py-2 rounded-pill ms-2 shadow" style="display:none;">Cancel Edit</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card shadow border-0 rounded-4">
                            <div class="card-header bg-dark text-white py-3 rounded-top-4">
                                <h5 class="mb-0 fw-bold"><i class="mdi mdi-format-list-bulleted me-2"></i>Generated MOUs</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="mouTable" class="table table-hover table-bordered w-100 text-center align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>S.No</th>
                                                <th>Member Info</th>
                                                <th>Designation</th>
                                                <th>Generated On</th>
                                                <th>Allow Access <br><small>(Portal View)</small></th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="commonModal" data-bs-backdrop="static" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="mdi mdi-text-box-plus"></i> Set Common MOU Template</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <b>Use these placeholders:</b> <br>
                        <code>{{CURRENT_DATE}}</code>, <code>{{MEMBER_NAME}}</code>, <code>{{MEMBER_ID}}</code>, <code>{{SO_DO_NAME}}</code>, <code>{{ADDRESS}}</code>, <code>{{DESIGNATION}}</code>, <code>{{COMMISSION_PCT}}</code>
                    </div>
                    <textarea id="commonEditor" class="summernote"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="saveCommonBtn" class="btn btn-success"><i class="mdi mdi-content-save"></i> Save Template</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title text-white"><i class="mdi mdi-eye"></i> MOU Preview</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-white" style="padding: 40px; font-family: Arial, sans-serif; line-height: 1.6;" id="viewLetterContent">
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../resources/vendors/js/vendor.bundle.base.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

    <script>
        // Default Common Template matching your PDF
      // 🔥 Exact PDF Match Common Template 🔥
        const defaultTemplate = `<h4 style="text-align: center; text-decoration: underline;">MEMORANDUM OF UNDERSTANDING</h4>
<p>This Memorandum of Understanding (MOU) is made and entered into on this <strong>{{CURRENT_DATE}}</strong> by and between:</p>
<p><strong>Amitabha Builders and Developers Pvt. Ltd. (ABDPL)</strong><br>
1st Floor, Pappu Yadav Building, south of NH 27, Bhuskaul, Kakarghati Chowk,<br>
Darbhanga-846007, Hereinafter referred to as "the Company"</p>
<p><strong>AND</strong></p>
<p><strong>{{MEMBER_NAME}} (ID No.: {{MEMBER_ID}})</strong><br>
S/o, D/o, W/o: {{SO_DO_NAME}}<br>
{{ADDRESS}}<br>
Hereinafter referred to as "<strong>{{DESIGNATION}}</strong>"</p>
<p>WHEREAS, the Company is engrossed in the business of real estate development and sales, and the {{DESIGNATION}} specializes in marketing and promotion of services.</p>
<p>WHEREAS, both parties have agreed to a collaborative partnership to market and sell the Company's Villas in "Janki Villa" Situated at Basaila More on NH.57</p>
<p>NOW, Therefore, in consideration of the mutual agreements herein, the parties have put their hand together and agreed as follows:</p>

<p><strong>1. PURPOSE OF THE MOU</strong><br>This MOU defines the terms and conditions under which the Representative will provide marketing and sales support to the Company for the overall growth and its Real Estate Project.</p>

<p><strong>2. SCOPE OF SERVICES</strong><br>The {{DESIGNATION}} will be committed to perform the following services:<br>
• Develop and execute marketing campaigns for designated properties.<br>
• Generate supporting leads and qualify potential buyers.<br>
• Provide regular reports on marketing performance and sales progress.<br>
• Assist in property presentations and show-arounds as needed.</p>

<p><strong>3. RESPONSIBILITIES OF THE COMPANY</strong><br>
• Provide the Agent with all necessary marketing materials and property information.<br>
• Clearly define sales targets and commission structures.<br>
• The Project rates shall be determined only after obtaining opinion of Project-Head and Marketing Team.<br>
• The Commission will be paid after deduction of TDS @5% of the Value of Commission.<br>
• If any member of Marketing Team wishes to take commission in Cash, in such situation, Cash-Handling Charges, as decided by the management will be deducted and the same will never be reversed.<br>
• For Presenting any Gift or Reward earned for achievement of Targets, a specific date shall be scheduled on mutual consent between Marketing Team and the Office Administration.<br>
• The company takes full responsibilities of releasing payment of Commission, twice a month.<br>
• Analyse and Approve marketing plans and promotional materials.<br>
• All team members of Marketing wing will have to abide by Rules and Norms of the Company and Everyone is expected to maintain Discipline and Corporate decorum all the times.<br>
• All the Office bearers in the Marketing Wing holding position of Assistant General Manager and above are required to attend the Office at least Four (04) days in a week.<br>
• From our entire Marketing Team, he who conduct Site Visit of our customer First and has valid proof such as date wise photographs with the customer will only be considered as valid for payment of commission for any deal.<br>
• This will be responsibility of the Marketing Team Head to induct any marketing member, assign a suitable position based on their Experience and Performance. Team Head will provide him / them the authentic information pertaining to the Company, for the sake or interest of the Company. The Company shall have No Interference in such process.<br>
• Once a marketing member joins a Team, He Must stay and remain in that Team Only.<br>
• Leaving any Team will be Counted as Against Company's Norms and Rules, unless there is reliable proof underlining that his Team Head/Seniors have treated him unfairly. Company's management reserve the right to address the issue sincerely and take decision in view of the business interest of the Company.<br>
• As regard this Memorandum of Understanding, Any of Marketing members are Not allowed to work simultaneously for any other company.<br>
• This MOU reiterates that you are supposed to work for M/s Amitabha Builders and Developers Pvt. Ltd. only. If you are found violating this Norm of the Company, the company has reserved right to take disciplinary action against you.<br>
• If any Marketing person makes a promise to a customer and that goes against the Company's Policies, for such issue marketing team will be solely responsible for Monitory make up.<br>
• If a dispute arises between Customer and the Marketing Team, then promised amount or value of material (if any) will be deducted from the payable Commission and kept on HOLD (for the cadres involved) till issue is duly verified and amicably resolved. This will be subject to submission of valid evidence from Customers end.<br>
• For the purpose of payment of Commission, If any Lead Marketing deliberately skips giving names of their Junior (s) colleague (s) and later includes name(s) of such Member, in this situation Amount paid/ payable to Junior members will be recovered from the responsible Team Lead. In addition to this concerned erratic person may be penalised.<br>
• Marketing persons Must not take any payment in cash from any Customer, if found that payment received in cash and not deposited with Company's accounts dept. then your commission will be stopped forthwith and Penalty shall be imposed.</p>

<p><strong>4. RESPONSIBILITIES of "{{DESIGNATION}}"</strong><br>
• Develop and Execute Project Plan, its scope and Catch-up Plan to set Timeline.<br>
• Develop Brokerage, Marketing Strategies, Coordination with his Team, Promote Business, Enhance Branding Concept, Implement Sales Conduct etc.<br>
• Create impactful Policies to achieve Target.<br>
• Nurturing Client relationship.<br>
• Maintain professional conduct and adherence to all relevant real estate regulations.<br>
• Execute Market research and maintaining Competitiveness.<br>
• Manage Comprehensive marketing campaigns in alignment with Companies business objectives.<br>
• Provide Realistic training and development opportunities for Sales Team.<br>
• Formulate and sincerely manage Marketing Budget.<br>
• Your Role Should be to provide equal support to all marketing activities without any discrimination and to diligently fulfil the task assigned to you.<br>
• You shall not hold or serve as a {{DESIGNATION}} or in any other strength with any other company in the duration of tenure with us.<br>
• Company assures remittance of Commission in time. Any Concern, if raised Will be resolved promptly.<br>
• You will be responsible to provide Training to Team Member once in week and or fortnight and ensure that they have all the information/ Updates about company's Policy.<br>
• In future, you may be entrusted with some more responsibilities, if felt required, for the sake of Company's business promotion.</p>

<div class="commission-section" style="background:#f9f9f9; padding:10px; border-left:4px solid green;">
<p><strong>5. COMMISSION AND PAYMENT</strong><br>
You shall be entitled to a commission of <strong>{{COMMISSION_PCT}}%</strong> of the Net Sale price for each property sold through his efforts on direct booking and after deduction of team cadre deduction in case of Team booking. This will be paid upon successful closing of the sale. Payment schedules are being outlined here below:</p>
</div>

<p><strong>6. TERM AND TERMINATION</strong><br>This MOU shall commence on <strong>{{CURRENT_DATE}}</strong> and remain in effect.</p>

<p><strong>7. CONFIDENTIALITY</strong><br>Both parties agree to keep all proprietary information and business dealings strictly confidential. Breach of Confidentiality may attract Strict negative action.</p>

<p><strong>8. GOVERNING LAW</strong><br>This MOU shall be governed by and construed in accordance with the Laws of India.</p>

<p><strong>9. AMENDMENTS</strong><br>Any amendments or modifications to this MOU must be in writing and signed by both the parties.<br><br>
IN WITNESS WHEREOF, the parties have executed this Memorandum of Understanding on the date first written herein above.</p>

<br>
<table style="width: 100%; border: none;">
    <tr>
        <td style="border: none; text-align: left; vertical-align: bottom;">
            <strong>FOR AND ON BEHALF OF</strong><br>
            ΑΜΙΤΑΒΗ BUILDERS & DEVELOPERS PVT. LTD.<br><br><br><br>
            Amitabh Kumar<br>
            CHAIRMAN & MANAGING DIRECTOR
        </td>
        <td style="border: none; text-align: right; vertical-align: bottom;">
            <br><br><br><br><br>
            Signature of {{MEMBER_NAME}}
        </td>
    </tr>
</table>
<br>
<p><strong>Declaration:</strong> I have read and understood terms and conditions of the MOU. All the conditions are ACCEPTED to me and I hereby undertake to abide by all the above conditions, rules and regulations of the company in force from time to time.</p>`;

        $(document).ready(function() {
            // Select2 & Summernote Init
            $('#memberSelect').select2({ width: '100%' });
            
            $('.summernote').summernote({
                height: 400,
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'underline', 'clear']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['table', ['table']],
                    ['view', ['fullscreen', 'codeview']]
                ]
            });

            // Initialize Server-Side DataTables with Excel Button
            var mouTable = $('#mouTable').DataTable({
                "processing": true,
                "serverSide": true,
                "pageLength": 10,
                "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
                "ajax": {
                    "url": "member_mou.php",
                    "type": "POST",
                    "data": { action: 'fetch_mou_list' }
                },
                "order": [], 
                "columnDefs": [{ "orderable": false, "targets": [4, 5] }],
                dom: 'lBfrtip',
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: 'Export Excel',
                        className: 'btn btn-success mb-3',
                        exportOptions: { columns: [0, 1, 2, 3] } // Don't export toggle and action columns
                    }
                ]
            });

            let currentMemData = {};

            // Fetch Member Details
            $('#memberSelect').change(function() {
                let mem_id = $(this).val();
                let edit_id = $('#edit_id').val(); 

                if(mem_id) {
                    $.post('', {action: 'get_member_data', mem_id: mem_id}, function(res) {
                        if(res.status === 'success') {
                            currentMemData = res.data;
                            if($('#applyCommonBtn').is(':checked') && !edit_id) {
                                processTemplate(mem_id);
                            }
                        }
                    });
                }
            });

            // Process Template
            function processTemplate(mem_id) {
                if(!mem_id || !currentMemData.m_name) {
                    alert("Please select Member first!");
                    $('#applyCommonBtn').prop('checked', false);
                    return;
                }
                
                $.post('', {action: 'get_common'}, function(res) {
                    let common = JSON.parse(res);
                    if(!common.exists) {
                        $('#commonEditor').summernote('code', defaultTemplate);
                        $('#commonModal').modal('show');
                    } else {
                        let template = common.content;
                        
                        // Replace Placeholders
                        // अब यह डेटाबेस वाले DOJ से रिप्लेस होगा
                        template = template.replace(/{{CURRENT_DATE}}/g, currentMemData.joining_date);
                        template = template.replace(/{{MEMBER_NAME}}/g, currentMemData.m_name);
                        template = template.replace(/{{MEMBER_ID}}/g, mem_id);
                        template = template.replace(/{{SO_DO_NAME}}/g, currentMemData.so_do_name);
                        template = template.replace(/{{ADDRESS}}/g, currentMemData.address);
                        template = template.replace(/{{DESIGNATION}}/g, currentMemData.designation);
                        template = template.replace(/{{COMMISSION_PCT}}/g, currentMemData.commission);

                        $('#letter_content').summernote('code', template);
                    }
                });
            }

            // Apply Common Checkbox
            $('#applyCommonBtn').change(function() {
                if($(this).is(':checked')) {
                    processTemplate($('#memberSelect').val());
                }
            });

            // Edit Common Template
            $('#editCommonBtn').change(function() {
                if($(this).is(':checked')) {
                    $.post('', {action: 'get_common'}, function(res) {
                        let common = JSON.parse(res);
                        $('#commonEditor').summernote('code', common.exists ? common.content : defaultTemplate);
                        $('#commonModal').modal('show');
                    });
                    setTimeout(() => $(this).prop('checked', false), 300);
                }
            });

            // Save Common Template
            $('#saveCommonBtn').click(function() {
                let content = $('#commonEditor').summernote('code');
                $.post('', {action: 'save_common', content: content}, function(res) {
                    if(res === 'success') {
                        alert("Common Template Saved!");
                        $('#commonModal').modal('hide');
                    }
                });
            });

            // EDIT FUNCTION
            $(document).on('click', '.edit-mou', function(e) {
                e.preventDefault();
                $('#edit_id').val($(this).data('id'));
                $('#memberSelect').val($(this).data('mid')).trigger('change');
                $('#letter_content').summernote('code', $(this).data('content'));
                
                $('#submitBtn').removeClass('btn-success').addClass('btn-warning').html('<i class="mdi mdi-content-save"></i> Update MOU');
                $('#cancelEdit').show();
                window.scrollTo({top:0, behavior:'smooth'});
            });

            // CANCEL EDIT
            $('#cancelEdit').click(function() {
                $('#edit_id').val('');
                $('#mouForm')[0].reset();
                $('#memberSelect').val('').trigger('change');
                $('#letter_content').summernote('code', '');
                $('#submitBtn').removeClass('btn-warning').addClass('btn-success').html('<i class="mdi mdi-content-save"></i> Save MOU');
                $(this).hide();
            });

            // DELETE FUNCTION
            $(document).on('click', '.del-mou', function(e) {
                e.preventDefault();
                if(confirm('Are you sure you want to delete this MOU?')) {
                    $.post('', {action: 'delete_mou', id: $(this).data('id')}, function(res) {
                        if(res === 'success') mouTable.ajax.reload(null, false);
                    });
                }
            });

            // TOGGLE ALLOW/DISALLOW
            $(document).on('change', '.toggle-allow-btn', function() {
                let id = $(this).data('id');
                let status = $(this).is(':checked') ? 1 : 0;
                $.post('', {action: 'toggle_allow', id: id, status: status}, function(res) {
                    if(res !== 'success') alert('Error updating status');
                });
            });

            // VIEW FUNCTION
            $(document).on('click', '.view-mou', function(e) {
                e.preventDefault();
                $('#viewLetterContent').html($(this).data('content'));
                $('#viewModal').modal('show');
            });

            // PRINT FUNCTION
            $(document).on('click', '.print-mou', function(e) {
                e.preventDefault();
                let content = $(this).data('content');
                let win = window.open('', '', 'width=1000,height=800');
                
                win.document.write(`
                <html>
                <head>
                    <title>Print MOU</title>
                    <style>
                        body { font-family: Arial, sans-serif; font-size: 14px; line-height: 1.6; margin: 0; padding: 5px; }
                        .watermark { position: fixed; inset: 0; display: flex; align-items: center; justify-content: center; opacity: 0.06; pointer-events: none; z-index: 0; }
                        .watermark img { max-width: 420px; }
                        .header-wrap { display: flex; align-items: center; border-bottom: 2px solid #000; padding-bottom: 15px; margin-bottom: 20px; gap: 20px; }
                        .header-logo { width: 18%; text-align: center; }
                        .logo-image { max-width: 130px; height: 80px; }
                        .iso { font-size: 7px; color: red; font-weight: bold; display: block; margin-top: 5px; }
                        .header-text { width: 75%; text-align: center; }
                        .company-title { font-size: 20px; font-weight: 800; margin-bottom: 4px; line-height: 1.2; }
                        .cin-text { font-size: 13px; font-weight: 600; margin-bottom: 4px; }
                        .small-text { font-size: 10px; line-height: 1.4; }
                        .letter-content { position: relative; z-index: 1; }
                        /* 🔥 Ensure commission is printed 🔥 */
                        .commission-section { display: block !important; }
                    </style>
                </head>
                <body>
                    <div class="watermark"><img src="../../image/harihomes1-logo.png"></div>
                    <div class="header-wrap">
                        <div class="header-logo"><img src="../../image/harihomes1-logo.png" class="logo-image"><br><span class="iso">(An ISO 9001:2015 Certified Company)</span></div>
                        <div class="header-text">
                            <div class="company-title">AMITABH BUILDERS AND DEVELOPERS PVT LTD</div>
                            <div class="cin-text">CIN NO. : U24299BR2024PTC072712</div>
                            <div class="small-text"><b>Head Office :</b> 1st Floor, Pappu Yadav Building, South of NH-27, Kakarghati Chowk, Bhuskaul, Darbhanga-846007</div>
                            <div class="small-text"><b>Branch Office :</b> Near Jha Indian Petrol Pump, Mohana Chowk, Jhanjharpur, Madhubani, Pin-847404 (Bihar)</div>
                            <div class="small-text">Phone : <b>9060218 / 222 / 333 / 666</b> | WhatsApp : <b>9472467007</b> | Website : <b>www.jankivilla.com</b></div>
                        </div>
                    </div>
                    <div class="letter-content">${content}</div>
                </body>
                </html>`);
                
                win.document.close();
                win.focus();
                setTimeout(() => { win.print(); }, 800); 
            });
        });
    </script>
</body>
</html>