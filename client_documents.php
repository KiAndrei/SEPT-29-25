<?php
require_once 'session_manager.php';
validateUserAccess('client');
require_once 'config.php';
require_once 'audit_logger.php';
require_once 'action_logger_helper.php';
$client_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT profile_image FROM user_form WHERE id=?");
$stmt->bind_param("i", $client_id);
$stmt->execute();
$res = $stmt->get_result();
$profile_image = '';
if ($res && $row = $res->fetch_assoc()) {
    $profile_image = $row['profile_image'];
}
if (!$profile_image || !file_exists($profile_image)) {
        $profile_image = 'images/default-avatar.jpg';
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Generation - Opiña Law Office</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=<?= time() ?>">
    <link rel="stylesheet" href="assets/css/document-styles.css?v=<?= time() ?>">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar client-sidebar">
        <div class="sidebar-header">
        <img src="images/logo.png" alt="Logo">  
            <h2>Opiña Law Office</h2>
        </div>
        <ul class="sidebar-menu">
            <li>
                <a href="client_dashboard.php" title="View your case overview, statistics, and recent activities">
                    <div class="button-content">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </div>
                    <small>Overview & Statistics</small>
                </a>
            </li>
            <li>
                <a href="client_documents.php" title="Generate legal documents like affidavits and sworn statements">
                    <div class="button-content">
                        <i class="fas fa-file-alt"></i>
                        <span>Document Generation</span>
                    </div>
                    <small>Create Legal Documents</small>
                </a>
            </li>
            <li>
                <a href="client_cases.php" title="Track your legal cases, view case details, and upload documents">
                    <div class="button-content">
                        <i class="fas fa-gavel"></i>
                        <span>My Cases</span>
                    </div>
                    <small>Track Legal Cases</small>
                </a>
            </li>
            <li>
                <a href="client_schedule.php" title="View your upcoming appointments, hearings, and court schedules">
                    <div class="button-content">
                        <i class="fas fa-calendar-alt"></i>
                        <span>My Schedule</span>
                    </div>
                    <small>Appointments & Hearings</small>
                </a>
            </li>
            <li>
                <a href="client_messages.php" title="Communicate with your attorney and legal team">
                    <div class="button-content">
                        <i class="fas fa-envelope"></i>
                        <span>Messages</span>
                    </div>
                    <small>Chat with Attorney</small>
                </a>
            </li>

        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php 
        $page_title = 'Document Generation';
        $page_subtitle = 'Generate and manage your document storage';
        include 'components/profile_header.php'; 
        ?>

         <!-- Document Generation Grid -->
         <div class="document-grid">
            <!-- Row 1 -->
            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3>Affidavit of Loss</h3>
                <p>Generate affidavit of loss document</p>
                <button onclick="openAffidavitLossModal()" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </button>
            </div>

            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-id-card"></i>
                </div>
                <h3>Affidavit of Loss<br><span style="font-size: 0.9em; font-weight: 500;">(Senior ID)</span></h3>
                <p>Generate affidavit of loss for senior ID</p>
                <a href="files-generation/generate_affidavit_of_loss_senior_id.php" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </a>
            </div>

            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-user"></i>
                </div>
                <h3>Sworn Affidavit of Solo Parent</h3>
                <p>Generate sworn affidavit of solo parent</p>
                <button onclick="openSoloParentModal()" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </button>
            </div>

            <!-- Row 2 -->
            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-female"></i>
                </div>
                <h3>Sworn Affidavit of Mother</h3>
                <p>Generate sworn affidavit of mother</p>
                <a href="files-generation/generate_sworn_statement_of_mother.php" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </a>
            </div>

            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-wheelchair"></i>
                </div>
                <h3>Affidavit of Loss<br><span style="font-size: 0.9em; font-weight: 500;">(PWD ID)</span></h3>
                <p>Generate affidavit of loss for PWD ID</p>
                <button onclick="openPWDLossModal()" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </button>
            </div>

            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-book"></i>
                </div>
                <h3>Affidavit of Loss (Boticab Booklet/ID)</h3>
                <p>Generate affidavit of loss for Boticab booklet/ID</p>
                <button onclick="openBoticabLossModal()" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </button>
            </div>

            <!-- Row 3 -->
            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-users"></i>
                </div>
                <h3>Joint Affidavit (Two Disinterested Person)</h3>
                <p>Generate joint affidavit of two disinterested person</p>
                <a href="files-generation/generate_two_disintersted.php" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </a>
            </div>

            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-handshake"></i>
                </div>
                <h3>Joint Affidavit of Two Disinterested Person (Solo Parent)</h3>
                <p>Generate joint affidavit of two disinterested person (solo parent)</p>
                <a href="files-generation/generate_joint_affidavit_solo_parent.php" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </a>
            </div>

            <div class="document-box">
                <div class="document-icon">
                    <i class="fas fa-file-signature"></i>
                </div>
                <h3>Sworn Affidavit (Solo Parent)</h3>
                <p>Generate sworn affidavit for solo parent</p>
                <a href="files-generation/generate_sworn_affidavit_solo_parent.php" class="btn btn-primary generate-btn">
                    <i class="fas fa-edit"></i> Fill Up
                </a>
            </div>
        </div>
    </div>

    <!-- Affidavit of Loss Modal -->
    <div id="affidavitLossModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Affidavit of Loss</h2>
                <span class="close" onclick="closeAffidavitLossModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="affidavitLossForm" class="modal-form">
                    <div class="form-group">
                        <label for="fullName">Full Name <span class="required">*</span></label>
                        <input type="text" id="fullName" name="fullName" required placeholder="Enter your complete name">
                    </div>
                    
                    <div class="form-group">
                        <label for="completeAddress">Complete Address <span class="required">*</span></label>
                        <input type="text" id="completeAddress" name="completeAddress" required placeholder="Enter your complete address">
                    </div>
                    
                    <div class="form-group">
                        <label for="specifyItemLost">Specify Item Lost <span class="required">*</span></label>
                        <input type="text" id="specifyItemLost" name="specifyItemLost" required placeholder="e.g., Driver's License, Passport, ID Card">
                    </div>
                    
                    <div class="form-group">
                        <label for="itemLost">Item Lost <span class="required">*</span></label>
                        <input type="text" id="itemLost" name="itemLost" required placeholder="Describe the specific item that was lost">
                    </div>
                    
                    <div class="form-group">
                        <label for="itemDetails">Item Details <span class="required">*</span></label>
                        <input type="text" id="itemDetails" name="itemDetails" required placeholder="Provide detailed description of the lost item">
                    </div>
                    
                    <div class="form-group">
                        <label for="dateOfNotary">Date of Notary <span class="required">*</span></label>
                        <input type="date" id="dateOfNotary" name="dateOfNotary" required min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="closeAffidavitLossModal()" class="btn btn-secondary">Cancel</button>
                        <button type="button" onclick="saveAffidavitLoss()" class="btn btn-primary">Save</button>
                        <button type="button" onclick="viewAffidavitLoss()" class="btn btn-primary" style="background: #28a745;">View</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Solo Parent Affidavit Modal -->
    <div id="soloParentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user"></i> Sworn Affidavit of Solo Parent</h2>
                <span class="close" onclick="closeSoloParentModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="soloParentForm" class="modal-form">
                    <div class="form-group">
                        <label for="soloFullName">Full Name <span class="required">*</span></label>
                        <input type="text" id="soloFullName" name="fullName" required placeholder="Enter your complete name">
                    </div>
                    
                    <div class="form-group">
                        <label for="soloCompleteAddress">Complete Address <span class="required">*</span></label>
                        <textarea id="soloCompleteAddress" name="completeAddress" required placeholder="Enter your complete address including street, barangay, city, province" style="resize: vertical; min-height: 60px; padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif;"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="childrenNames">Name of Child/Children <span class="required">*</span></label>
                        <textarea id="childrenNames" name="childrenNames" required placeholder="Enter names of all children (separate each name with comma if multiple)" style="resize: vertical; min-height: 60px; padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif;"></textarea>
                        <div style="font-size: 0.75rem; color: var(--text-light); margin-top: 4px;">If multiple children, separate each name with a comma</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="yearsUnderCase">Number of Years as Solo Parent <span class="required">*</span></label>
                        <input type="text" id="yearsUnderCase" name="yearsUnderCase" required placeholder="e.g., 5 years">
                    </div>
                    
                    <div class="form-group">
                        <label>Reason for Being Solo Parent <span class="required">*</span></label>
                        <div class="radio-group" style="display: flex; flex-direction: column; gap: 8px; margin-top: 8px;">
                            <div class="radio-item" style="display: flex; align-items: center; gap: 8px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: all 0.3s ease;">
                                <input type="radio" id="reason1" name="reasonSection" value="Left the family home and abandoned us" style="width: auto; margin: 0;">
                                <label for="reason1" style="margin: 0; font-weight: 500; cursor: pointer;">Left the family home and abandoned us</label>
                            </div>
                            <div class="radio-item" style="display: flex; align-items: center; gap: 8px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: all 0.3s ease;">
                                <input type="radio" id="reason2" name="reasonSection" value="Died last" style="width: auto; margin: 0;">
                                <label for="reason2" style="margin: 0; font-weight: 500; cursor: pointer;">Died last</label>
                            </div>
                            <div class="radio-item" style="display: flex; align-items: center; gap: 8px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: all 0.3s ease;">
                                <input type="radio" id="reason3" name="reasonSection" value="Other reason, please state" style="width: auto; margin: 0;">
                                <label for="reason3" style="margin: 0; font-weight: 500; cursor: pointer;">Other reason, please state</label>
                            </div>
                        </div>
                        
                        <div id="otherReasonField" class="conditional-field" style="margin-top: 12px; padding: 12px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid var(--primary-color); display: none;">
                            <label for="otherReason" style="font-weight: 600; color: var(--text-dark); font-size: 0.85rem; margin-bottom: 6px; display: block;">Please specify other reason:</label>
                            <input type="text" id="otherReason" name="otherReason" placeholder="Enter the specific reason" style="padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif; width: 100%;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Employment Status <span class="required">*</span></label>
                        <div class="radio-group" style="display: flex; flex-direction: column; gap: 8px; margin-top: 8px;">
                            <div class="radio-item" style="display: flex; align-items: center; gap: 8px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: all 0.3s ease;">
                                <input type="radio" id="emp1" name="employmentStatus" value="Employee and earning" style="width: auto; margin: 0;">
                                <label for="emp1" style="margin: 0; font-weight: 500; cursor: pointer;">Employee and earning</label>
                            </div>
                            <div class="radio-item" style="display: flex; align-items: center; gap: 8px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: all 0.3s ease;">
                                <input type="radio" id="emp2" name="employmentStatus" value="Self-employed and earning" style="width: auto; margin: 0;">
                                <label for="emp2" style="margin: 0; font-weight: 500; cursor: pointer;">Self-employed and earning</label>
                            </div>
                            <div class="radio-item" style="display: flex; align-items: center; gap: 8px; padding: 8px; border: 2px solid var(--border-color); border-radius: 8px; cursor: pointer; transition: all 0.3s ease;">
                                <input type="radio" id="emp3" name="employmentStatus" value="Un-employed and dependent upon" style="width: auto; margin: 0;">
                                <label for="emp3" style="margin: 0; font-weight: 500; cursor: pointer;">Un-employed and dependent upon</label>
                            </div>
                        </div>

                        <div id="employeeAmountField" class="conditional-field" style="margin-top: 12px; padding: 12px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid var(--primary-color); display: none;">
                            <label for="employeeAmount" style="font-weight: 600; color: var(--text-dark); font-size: 0.85rem; margin-bottom: 6px; display: block;">Monthly Income Amount:</label>
                            <input type="text" id="employeeAmount" name="employeeAmount" placeholder="e.g., ₱25,000.00" style="padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif; width: 100%;">
                        </div>

                        <div id="selfEmployedAmountField" class="conditional-field" style="margin-top: 12px; padding: 12px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid var(--primary-color); display: none;">
                            <label for="selfEmployedAmount" style="font-weight: 600; color: var(--text-dark); font-size: 0.85rem; margin-bottom: 6px; display: block;">Monthly Income Amount:</label>
                            <input type="text" id="selfEmployedAmount" name="selfEmployedAmount" placeholder="e.g., ₱30,000.00" style="padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif; width: 100%;">
                        </div>

                        <div id="unemployedDependentField" class="conditional-field" style="margin-top: 12px; padding: 12px; background: #f8f9fa; border-radius: 8px; border-left: 4px solid var(--primary-color); display: none;">
                            <label for="unemployedDependent" style="font-weight: 600; color: var(--text-dark); font-size: 0.85rem; margin-bottom: 6px; display: block;">Dependent upon:</label>
                            <input type="text" id="unemployedDependent" name="unemployedDependent" placeholder="e.g., parents, relatives, government assistance" style="padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif; width: 100%;">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="soloDateOfNotary">Date of Notary <span class="required">*</span></label>
                        <input type="date" id="soloDateOfNotary" name="dateOfNotary" required min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="closeSoloParentModal()" class="btn btn-secondary">Cancel</button>
                        <button type="button" onclick="saveSoloParent()" class="btn btn-primary">Save</button>
                        <button type="button" onclick="viewSoloParent()" class="btn btn-primary" style="background: #28a745;">View</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PWD ID Loss Modal -->
    <div id="pwdLossModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-wheelchair"></i> Affidavit of Loss (PWD ID)</h2>
                <span class="close" onclick="closePWDLossModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="pwdLossForm" class="modal-form">
                    <div class="form-group">
                        <label for="pwdFullName">Full Name <span class="required">*</span></label>
                        <input type="text" id="pwdFullName" name="fullName" required placeholder="Enter your complete name">
                    </div>
                    
                    <div class="form-group">
                        <label for="pwdFullAddress">Full Address <span class="required">*</span></label>
                        <textarea id="pwdFullAddress" name="fullAddress" required placeholder="Enter your complete address including street, barangay, city, province" style="resize: vertical; min-height: 60px; padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif;"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="pwdDetailsOfLoss">Details of Loss <span class="required">*</span></label>
                        <textarea id="pwdDetailsOfLoss" name="detailsOfLoss" required placeholder="Describe the circumstances of how the PWD ID was lost" style="resize: vertical; min-height: 80px; padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif;"></textarea>
                        <div style="font-size: 0.75rem; color: var(--text-light); margin-top: 4px;">Please provide detailed information about when, where, and how the PWD ID was lost</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="pwdDateOfNotary">Date of Notary <span class="required">*</span></label>
                        <input type="date" id="pwdDateOfNotary" name="dateOfNotary" required min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="closePWDLossModal()" class="btn btn-secondary">Cancel</button>
                        <button type="button" onclick="savePWDLoss()" class="btn btn-primary">Save</button>
                        <button type="button" onclick="viewPWDLoss()" class="btn btn-primary" style="background: #28a745;">View</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Boticab Booklet/ID Loss Modal -->
    <div id="boticabLossModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-book"></i> Affidavit of Loss (Boticab Booklet/ID)</h2>
                <span class="close" onclick="closeBoticabLossModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form id="boticabLossForm" class="modal-form">
                    <div class="form-group">
                        <label for="boticabFullName">Full Name <span class="required">*</span></label>
                        <input type="text" id="boticabFullName" name="fullName" required placeholder="Enter your complete name">
                    </div>
                    
                    <div class="form-group">
                        <label for="boticabFullAddress">Full Address <span class="required">*</span></label>
                        <textarea id="boticabFullAddress" name="fullAddress" required placeholder="Enter your complete address including street, barangay, city, province" style="resize: vertical; min-height: 60px; padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif;"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="boticabDetailsOfLoss">Details of Loss <span class="required">*</span></label>
                        <textarea id="boticabDetailsOfLoss" name="detailsOfLoss" required placeholder="Describe the circumstances of how the Boticab booklet/ID was lost" style="resize: vertical; min-height: 80px; padding: 10px 12px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 0.85rem; transition: all 0.3s ease; background: white; font-family: 'Poppins', sans-serif;"></textarea>
                        <div style="font-size: 0.75rem; color: var(--text-light); margin-top: 4px;">Please provide detailed information about when, where, and how the Boticab booklet/ID was lost</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="boticabDateOfNotary">Date of Notary <span class="required">*</span></label>
                        <input type="date" id="boticabDateOfNotary" name="dateOfNotary" required min="<?= date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-actions">
                        <button type="button" onclick="closeBoticabLossModal()" class="btn btn-secondary">Cancel</button>
                        <button type="button" onclick="saveBoticabLoss()" class="btn btn-primary">Save</button>
                        <button type="button" onclick="viewBoticabLoss()" class="btn btn-primary" style="background: #28a745;">View</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <!-- Include JavaScript files -->
    <script src="assets/js/modal-functions.js?v=<?= time() ?>"></script>
    <script src="assets/js/form-handlers.js?v=<?= time() ?>"></script>
    <script src="assets/js/document-actions.js?v=<?= time() ?>"></script>
    <script src="assets/js/document-viewer.js?v=<?= time() ?>"></script>
    
    <script>
        // Profile Dropdown Functions
        function toggleProfileDropdown() {
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('show');
        }
        
        function editProfile() {
            document.getElementById('editProfileModal').style.display = 'block';
            // Close dropdown when opening modal
            document.getElementById('profileDropdown').classList.remove('show');
        }

        function closeEditProfileModal() {
            document.getElementById('editProfileModal').style.display = 'none';
        }
        
        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('img') && !event.target.closest('.profile-dropdown')) {
                const dropdowns = document.getElementsByClassName('profile-dropdown-content');
                for (let dropdown of dropdowns) {
                    if (dropdown.classList.contains('show')) {
                        dropdown.classList.remove('show');
                    }
                }
            }
        }
    </script>

    <!-- Document Viewer Modal -->
    <div id="documentViewerModal" class="modal document-viewer-modal">
        <div class="document-viewer-content">
            <div class="document-viewer-header">
                <div class="document-viewer-title">
                    <i class="fas fa-file-pdf"></i>
                    <h2>Document Preview</h2>
                </div>
                <div class="document-viewer-actions">
                    <button onclick="editDocument()" class="btn btn-edit">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button onclick="sendDocument()" class="btn btn-send">
                        <i class="fas fa-paper-plane"></i> Send
                    </button>
                    <span class="close" onclick="closeDocumentViewer()">&times;</span>
                </div>
            </div>
            <div class="document-viewer-body">
                <div id="documentContent" class="document-content">
                    <!-- Document will be loaded here -->
                </div>
            </div>
        </div>
    </div>

</body>
</html> 