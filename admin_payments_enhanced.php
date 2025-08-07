<?php
// Handle payment operations
if (isset($_POST['edit_payment'])) {
    $payment_id = sanitize_input($_POST['payment_id']);
    $amount = sanitize_input($_POST['amount']);
    $payment_type = sanitize_input($_POST['payment_type']);
    
    // Build payment date
    $payment_date = $_POST['payment_date_year'] . '/' . 
                   str_pad($_POST['payment_date_month'], 2, '0', STR_PAD_LEFT) . '/' . 
                   str_pad($_POST['payment_date_day'], 2, '0', STR_PAD_LEFT);
    $payment_date = persian_to_gregorian($payment_date);
    
    $is_approved = intval($_POST['is_approved']);
    $is_collected = intval($_POST['is_collected']);
    $admin_note_public = sanitize_input($_POST['admin_note_public']);
    $admin_note_private = sanitize_input($_POST['admin_note_private']);
    
    if ($payment_type == 'cash') {
        $payment_id_field = sanitize_input($_POST['payment_id_field']);
        $query = "UPDATE payments SET 
                  amount = '$amount',
                  payment_type = '$payment_type',
                  payment_date = '$payment_date',
                  payment_id = '$payment_id_field',
                  check_number = NULL,
                  check_date = NULL,
                  is_approved = '$is_approved',
                  is_collected = 0,
                  collection_date = NULL,
                  admin_note_public = '$admin_note_public',
                  admin_note_private = '$admin_note_private'
                  WHERE id = '$payment_id'";
    } else {
        $check_number = sanitize_input($_POST['check_number']);
        $check_date = $_POST['check_date_year'] . '/' . 
                     str_pad($_POST['check_date_month'], 2, '0', STR_PAD_LEFT) . '/' . 
                     str_pad($_POST['check_date_day'], 2, '0', STR_PAD_LEFT);
        $check_date = persian_to_gregorian($check_date);
        
        $collection_date = null;
        if ($is_collected && $_POST['collection_date_year']) {
            $collection_date = $_POST['collection_date_year'] . '/' . 
                              str_pad($_POST['collection_date_month'], 2, '0', STR_PAD_LEFT) . '/' . 
                              str_pad($_POST['collection_date_day'], 2, '0', STR_PAD_LEFT);
            $collection_date = persian_to_gregorian($collection_date);
        }
        
        $query = "UPDATE payments SET 
                  amount = '$amount',
                  payment_type = '$payment_type',
                  payment_date = '$payment_date',
                  payment_id = NULL,
                  check_number = '$check_number',
                  check_date = '$check_date',
                  is_approved = '$is_approved',
                  is_collected = '$is_collected',
                  collection_date = " . ($collection_date ? "'$collection_date'" : "NULL") . ",
                  admin_note_public = '$admin_note_public',
                  admin_note_private = '$admin_note_private'
                  WHERE id = '$payment_id'";
    }
    
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('پرداخت بروزرسانی شد!'); window.location.href='?page=payments';</script>";
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">مدیریت پرداخت‌ها</h1>
</div>

<!-- Payments Table -->
<div class="table-responsive">
    <table class="table table-striped">
        <thead>
            <tr>
                <th>عضو</th>
                <th>پروژه</th>
                <th>مبلغ</th>
                <th>نوع</th>
                <th>تاریخ پرداخت</th>
                <th>وضعیت</th>
                <th>عملیات</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $query = "SELECT p.*, m.full_name as member_name, pr.name as project_name 
                      FROM payments p 
                      JOIN members m ON p.member_id = m.id 
                      JOIN projects pr ON p.project_id = pr.id 
                      WHERE pr.cooperative_id = '{$_SESSION['cooperative_id']}' 
                      ORDER BY p.created_at DESC";
            $result = mysqli_query($conn, $query);
            while ($payment = mysqli_fetch_assoc($result)):
            ?>
            <tr>
                <td><?php echo $payment['member_name']; ?></td>
                <td><?php echo $payment['project_name']; ?></td>
                <td><?php echo format_currency($payment['amount']); ?></td>
                <td>
                    <?php if ($payment['payment_type'] == 'cash'): ?>
                        <span class="badge bg-success">نقد</span>
                    <?php else: ?>
                        <span class="badge bg-warning">چک</span>
                    <?php endif; ?>
                </td>
                <td><?php echo persian_date('Y/m/d', strtotime($payment['payment_date'])); ?></td>
                <td>
                    <?php if ($payment['is_approved']): ?>
                        <span class="badge bg-success">تایید شده</span>
                    <?php else: ?>
                        <span class="badge bg-warning">در انتظار</span>
                    <?php endif; ?>
                    
                    <?php if ($payment['payment_type'] == 'check'): ?>
                        <br>
                        <?php if ($payment['is_collected']): ?>
                            <span class="badge bg-info">وصول شده</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">وصول نشده</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="viewPayment(<?php echo $payment['id']; ?>)">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-sm btn-warning" onclick="editPayment(<?php echo $payment['id']; ?>)">
                        <i class="fas fa-edit"></i>
                    </button>
                    <?php if (!$payment['is_approved']): ?>
                        <button class="btn btn-sm btn-success" onclick="approvePayment(<?php echo $payment['id']; ?>, 'approve')">
                            <i class="fas fa-check"></i>
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="approvePayment(<?php echo $payment['id']; ?>, 'reject')">
                            <i class="fas fa-times"></i>
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($payment['payment_type'] == 'check' && !$payment['is_collected'] && $payment['is_approved']): ?>
                        <button class="btn btn-sm btn-primary" onclick="markCollected(<?php echo $payment['id']; ?>)">
                            وصول
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Edit Payment Modal -->
<div class="modal fade" id="editPaymentModal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">ویرایش پرداخت</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id" id="editPaymentId">
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">مبلغ (تومان):</label>
                                <input type="number" class="form-control" name="amount" id="editPaymentAmount" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">نوع پرداخت:</label>
                                <select class="form-control" name="payment_type" id="editPaymentType" onchange="toggleEditPaymentFields()">
                                    <option value="cash">نقد</option>
                                    <option value="check">چک</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">تاریخ پرداخت:</label>
                                <div id="edit_payment_date_picker" data-date-picker="payment_date"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cash fields -->
                    <div id="editCashFields">
                        <div class="mb-3">
                            <label class="form-label">شناسه پرداخت:</label>
                            <input type="text" class="form-control" name="payment_id_field" id="editPaymentIdField">
                        </div>
                    </div>
                    
                    <!-- Check fields -->
                    <div id="editCheckFields" style="display: none;">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">شماره چک:</label>
                                    <input type="text" class="form-control" name="check_number" id="editCheckNumber">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">تاریخ چک:</label>
                                    <div id="edit_check_date_picker" data-date-picker="check_date"></div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_collected" value="1" id="editIsCollected" onchange="toggleCollectionDate()">
                                    <label class="form-check-label" for="editIsCollected">
                                        چک وصول شده
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6" id="collectionDateContainer" style="display: none;">
                                <div class="mb-3">
                                    <label class="form-label">تاریخ وصول:</label>
                                    <div id="edit_collection_date_picker" data-date-picker="collection_date"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" name="is_approved" value="1" id="editIsApproved">
                                <label class="form-check-label" for="editIsApproved">
                                    پرداخت تایید شده
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">توضیحات عمومی:</label>
                        <textarea class="form-control" name="admin_note_public" id="editAdminNotePublic" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">توضیحات خصوصی:</label>
                        <textarea class="form-control" name="admin_note_private" id="editAdminNotePrivate" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="mark_collected" class="btn btn-success">ثبت وصول</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewPayment(paymentId) {
    window.open('view_payment.php?id=' + paymentId, '_blank', 'width=800,height=600');
}

function editPayment(paymentId) {
    document.getElementById('editPaymentId').value = paymentId;
    
    // In real app, load payment data via AJAX
    var modal = new bootstrap.Modal(document.getElementById('editPaymentModal'));
    modal.show();
}

function approvePayment(paymentId, action) {
    document.getElementById('approvePaymentId').value = paymentId;
    document.getElementById('approveAction').value = action;
    
    if (action === 'approve') {
        document.getElementById('approveModalTitle').textContent = 'تایید پرداخت';
        document.getElementById('approveBtn').textContent = 'تایید';
        document.getElementById('approveBtn').className = 'btn btn-success';
    } else {
        document.getElementById('approveModalTitle').textContent = 'رد پرداخت';
        document.getElementById('approveBtn').textContent = 'رد';
        document.getElementById('approveBtn').className = 'btn btn-danger';
    }
    
    var modal = new bootstrap.Modal(document.getElementById('approveModal'));
    modal.show();
}

function markCollected(paymentId) {
    document.getElementById('collectedPaymentId').value = paymentId;
    
    var modal = new bootstrap.Modal(document.getElementById('collectedModal'));
    modal.show();
}

function toggleEditPaymentFields() {
    var paymentType = document.getElementById('editPaymentType').value;
    var cashFields = document.getElementById('editCashFields');
    var checkFields = document.getElementById('editCheckFields');
    
    if (paymentType === 'cash') {
        cashFields.style.display = 'block';
        checkFields.style.display = 'none';
    } else {
        cashFields.style.display = 'none';
        checkFields.style.display = 'block';
    }
}

function toggleCollectionDate() {
    var isCollected = document.getElementById('editIsCollected').checked;
    var container = document.getElementById('collectionDateContainer');
    
    if (isCollected) {
        container.style.display = 'block';
    } else {
        container.style.display = 'none';
    }
}
</script>-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="edit_payment" class="btn btn-primary">بروزرسانی</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Approve Payment Modal -->
<div class="modal fade" id="approveModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="approveModalTitle">تایید پرداخت</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id" id="approvePaymentId">
                    <input type="hidden" name="action" id="approveAction">
                    
                    <div class="mb-3">
                        <label class="form-label">توضیحات عمومی (قابل مشاهده توسط کاربر):</label>
                        <textarea class="form-control" name="admin_note_public" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">توضیحات خصوصی (فقط برای مدیر):</label>
                        <textarea class="form-control" name="admin_note_private" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">انصراف</button>
                    <button type="submit" name="approve_payment" class="btn" id="approveBtn">تایید</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mark Collected Modal -->
<div class="modal fade" id="collectedModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">علامت‌گذاری وصول چک</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="payment_id" id="collectedPaymentId">
                    
                    <div class="mb-3">
                        <label class="form-label">تاریخ وصول:</label>
                        <div id="collection_date_picker" data-date-picker="collection_date" data-default-date="<?php echo persian_date('Y/m/d'); ?>"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data