<?php
// Handle member operations
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $member_id = intval($_GET['id']);
    
    if ($action === 'delete' && $member_id != $_SESSION['user_id']) {
        $query = "DELETE FROM members WHERE id = '$member_id' AND cooperative_id = '{$_SESSION['cooperative_id']}'";
        if (mysqli_query($conn, $query)) {
            echo "<script>alert('عضو حذف شد!'); window.location.href='?page=members';</script>";
        }
    }
}

// Handle edit member
if (isset($_POST['edit_member'])) {
    $member_id = sanitize_input($_POST['member_id']);
    $username = sanitize_input($_POST['username']);
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'] ? md5(sanitize_input($_POST['password'])) : '';
    
    if ($password) {
        $query = "UPDATE members SET username = '$username', full_name = '$full_name', 
                  phone = '$phone', email = '$email', password = '$password' 
                  WHERE id = '$member_id' AND cooperative_id = '{$_SESSION['cooperative_id']}'";
    } else {
        $query = "UPDATE members SET username = '$username', full_name = '$full_name', 
                  phone = '$phone', email = '$email' 
                  WHERE id = '$member_id' AND cooperative_id = '{$_SESSION['cooperative_id']}'";
    }
    
    if (mysqli_query($conn, $query)) {
        // Handle project assignments
        if (isset($_POST['project_ids']) && is_array($_POST['project_ids'])) {
            // First remove all existing assignments
            mysqli_query($conn, "DELETE FROM member_projects WHERE member_id = '$member_id'");
            
            // Add new assignments
            foreach ($_POST['project_ids'] as $project_id) {
                $project_id = intval($project_id);
                mysqli_query($conn, "INSERT INTO member_projects (member_id, project_id) VALUES ('$member_id', '$project_id')");
            }
        }
        
        echo "<script>alert('عضو بروزرسانی شد!'); window.location.href='?page=members';</script>";
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">مدیریت اعضا</h1>
    <div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
            <i class="fas fa-plus"></i> عضو جدید
        </button>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addMemberToProjectModal">
            <i class="fas fa-user-plus"></i> افزودن به پروژه
        </button>
        <button class="btn btn-info" data-bs-toggle="modal" data-bs-target="#addPaymentForMemberModal">
            <i class="fas fa-money-bill"></i> ثبت پرداخت برای عضو
        </button>
    </div>
</div>

<!-- Members Table -->
<div class="table-responsive">
    <table class="table table-striped">
        <thead>
            <tr>
                <th>نام و نام خانوادگی</th>
                <th>نام کاربری</th>
                <th>تلفن</th>
                <th>ایمیل</th>
                <th>وضعیت</th>
                <th>تاریخ عضویت</th>
                <th>عملیات</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $query = "SELECT * FROM members WHERE cooperative_id = '{$_SESSION['cooperative_id']}' ORDER BY created_at DESC";
            $result = mysqli_query($conn, $query);
            while ($member = mysqli_fetch_assoc($result)):
            ?>
            <tr>
                <td><?php echo $member['full_name']; ?></td>
                <td><?php echo $member['username']; ?></td>
                <td><?php echo $member['phone']; ?></td>
                <td><?php echo $member['email']; ?></td>
                <td>
                    <?php if ($member['is_active']): ?>
                        <span class="badge bg-success">فعال</span>
                    <?php else: ?>
                        <span class="badge bg-danger">غیرفعال</span>
                    <?php endif; ?>
                </td>
                <td><?php echo persian_date('Y/m/d', strtotime($member['created_at'])); ?></td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="viewMember(<?php echo $member['id']; ?>)">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-warning" onclick="editMember(<?php echo $member['id']; ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php if ($member['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                            <input type="hidden" name="new_status" value="<?php echo $member['is_active'] ? '0' : '1'; ?>">
                            <button type="submit" name="toggle_member" class="btn btn-sm <?php echo $member['is_active'] ? 'btn-secondary' : 'btn-success'; ?>" 
                                    onclick="return confirm('آیا مطمئن هستید؟')">
                                <?php echo $member['is_active'] ? 'غیرفعال' : 'فعال'; ?>
                            </button>
                        </form>
                        <button class="btn btn-sm btn-danger" onclick="deleteMember(<?php echo $member['id']; ?>)">
                            <i class="fas fa-trash"></i>
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">عضو جدید</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">نام و نام خانوادگی:</label>
                        <input type="text" class="form-control" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">نام کاربری:</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">رمز عبور:</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تلفن:</label>
                        <input type="text" class="form-control" name="phone">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ایمیل:</label>
                        <input type="email" class="form-control" name="email">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="add_member" class="btn btn-primary">افزودن</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Member Modal -->
<div class="modal fade" id="editMemberModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش عضو</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="member_id" id="editMemberId">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">نام و نام خانوادگی:</label>
                                <input type="text" class="form-control" name="full_name" id="editMemberName" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">نام کاربری:</label>
                                <input type="text" class="form-control" name="username" id="editMemberUsername" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">تلفن:</label>
                                <input type="text" class="form-control" name="phone" id="editMemberPhone">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">ایمیل:</label>
                                <input type="email" class="form-control" name="email" id="editMemberEmail">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">رمز عبور جدید (اختیاری):</label>
                        <input type="password" class="form-control" name="password" placeholder="اگر می‌خواهید رمز را تغییر دهید وارد کنید">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">پروژه‌های عضو:</label>
                        <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ced4da; padding: 10px;">
                            <?php
                            $projects_query = "SELECT * FROM projects WHERE cooperative_id = '{$_SESSION['cooperative_id']}'";
                            $projects_result = mysqli_query($conn, $projects_query);
                            while ($project = mysqli_fetch_assoc($projects_result)):
                            ?>
                            <div class="form-check">
                                <input class="form-check-input project-checkbox" type="checkbox" name="project_ids[]" value="<?php echo $project['id']; ?>" id="edit_project_<?php echo $project['id']; ?>">
                                <label class="form-check-label" for="edit_project_<?php echo $project['id']; ?>">
                                    <?php echo $project['name']; ?>
                                </label>
                            </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="edit_member" class="btn btn-primary">بروزرسانی</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Member to Project Modal -->
<div class="modal fade" id="addMemberToProjectModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">افزودن عضو به پروژه</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">انتخاب عضو:</label>
                        <select class="form-control" name="member_id" required>
                            <option value="">انتخاب کنید...</option>
                            <?php
                            $query = "SELECT * FROM members WHERE cooperative_id = '{$_SESSION['cooperative_id']}' AND is_active = 1";
                            $result = mysqli_query($conn, $query);
                            while ($member = mysqli_fetch_assoc($result)):
                            ?>
                            <option value="<?php echo $member['id']; ?>"><?php echo $member['full_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">انتخاب پروژه:</label>
                        <select class="form-control" name="project_id" required>
                            <option value="">انتخاب کنید...</option>
                            <?php
                            $query = "SELECT * FROM projects WHERE cooperative_id = '{$_SESSION['cooperative_id']}'";
                            $result = mysqli_query($conn, $query);
                            while ($project = mysqli_fetch_assoc($result)):
                            ?>
                            <option value="<?php echo $project['id']; ?>"><?php echo $project['name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="add_member_to_project" class="btn btn-primary">افزودن</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add Payment for Member Modal -->
<div class="modal fade" id="addPaymentForMemberModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">ثبت پرداخت برای عضو</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">انتخاب عضو:</label>
                                <select class="form-control" name="member_id" required>
                                    <option value="">انتخاب کنید...</option>
                                    <?php
                                    $query = "SELECT * FROM members WHERE cooperative_id = '{$_SESSION['cooperative_id']}' AND is_active = 1";
                                    $result = mysqli_query($conn, $query);
                                    while ($member = mysqli_fetch_assoc($result)):
                                    ?>
                                    <option value="<?php echo $member['id']; ?>"><?php echo $member['full_name']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">انتخاب پروژه:</label>
                                <select class="form-control" name="project_id" required>
                                    <option value="">انتخاب کنید...</option>
                                    <?php
                                    $query = "SELECT * FROM projects WHERE cooperative_id = '{$_SESSION['cooperative_id']}'";
                                    $result = mysqli_query($conn, $query);
                                    while ($project = mysqli_fetch_assoc($result)):
                                    ?>
                                    <option value="<?php echo $project['id']; ?>"><?php echo $project['name']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">مبلغ (تومان):</label>
                                <input type="number" class="form-control" name="amount" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">نوع پرداخت:</label>
                                <select class="form-control" name="payment_type" id="adminPaymentType" required onchange="toggleAdminPaymentFields()">
                                    <option value="">انتخاب کنید...</option>
                                    <option value="cash">نقد</option>
                                    <option value="check">چک</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4" id="adminCashDateContainer">
                            <div class="mb-3">
                                <label class="form-label">تاریخ پرداخت:</label>
                                <div id="admin_payment_date_picker" data-date-picker="payment_date" data-default-date="<?php echo persian_date('Y/m/d'); ?>"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Check specific fields -->
                    <div id="adminCheckFields" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">شماره چک:</label>
                                    <input type="text" class="form-control" name="check_number">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">تاریخ سررسید چک:</label>
                                    <div id="admin_check_due_date_picker" data-date-picker="check_date" data-default-date="<?php echo persian_date('Y/m/d'); ?>"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">تصویر سند:</label>
                        <input type="file" class="form-control" name="payment_image" accept="image/*,.pdf">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">یادداشت:</label>
                        <textarea class="form-control" name="admin_note" rows="2" placeholder="یادداشت اختیاری..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="add_payment_for_member" class="btn btn-primary">ثبت پرداخت</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Member Details Modal -->
<div class="modal fade" id="memberDetailsModal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">جزئیات عضو</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="memberDetailsContent">
                <!-- Member details will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function viewMember(memberId) {
    var modal = new bootstrap.Modal(document.getElementById('memberDetailsModal'));
    document.getElementById('memberDetailsContent').innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> در حال بارگیری...</div>';
    modal.show();
    
    // Load member details (would be AJAX in real app)
    setTimeout(function() {
        document.getElementById('memberDetailsContent').innerHTML = 
            '<h6>اطلاعات عضو شماره ' + memberId + '</h6><p>جزئیات عضو در اینجا نمایش داده می‌شود.</p>';
    }, 1000);
}

function editMember(memberId) {
    document.getElementById('editMemberId').value = memberId;
    
    // In real app, load member data via AJAX
    var modal = new bootstrap.Modal(document.getElementById('editMemberModal'));
    modal.show();
}

function deleteMember(memberId) {
    if (confirm('آیا از حذف این عضو مطمئن هستید؟\nتمام پرداخت‌های این عضو نیز حذف خواهند شد!')) {
        window.location.href = '?page=members&action=delete&id=' + memberId;
    }
}

function toggleAdminPaymentFields() {
    var paymentType = document.getElementById('adminPaymentType').value;
    var checkFields = document.getElementById('adminCheckFields');
    var cashDateContainer = document.getElementById('adminCashDateContainer');
    
    if (paymentType === 'check') {
        checkFields.style.display = 'block';
        cashDateContainer.style.display = 'none';
    } else {
        checkFields.style.display = 'none';
        cashDateContainer.style.display = 'block';
    }
}
</script>