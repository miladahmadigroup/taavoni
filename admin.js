// View payment details
function viewPayment(paymentId) {
    window.open('view_payment.php?id=' + paymentId, '_blank', 'width=800,height=600');
}

// Approve/reject payment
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

// Mark check as collected
function markCollected(paymentId) {
    document.getElementById('collectedPaymentId').value = paymentId;
    document.getElementById('collectionDate').value = getCurrentPersianDate();
    
    var modal = new bootstrap.Modal(document.getElementById('collectedModal'));
    modal.show();
}

// Get current Persian date
function getCurrentPersianDate() {
    var today = new Date();
    var year = today.getFullYear() - 621;
    var month = String(today.getMonth() + 1).padStart(2, '0');
    var day = String(today.getDate()).padStart(2, '0');
    return year + '/' + month + '/' + day;
}

// Delete notification
function deleteNotification(notificationId) {
    if (confirm('آیا از حذف این اطلاعیه مطمئن هستید؟')) {
        window.location.href = '?page=notifications&delete=' + notificationId;
    }
}

// View project
function viewProject(projectId) {
    alert('قابلیت مشاهده جزئیات پروژه در نسخه بعدی اضافه خواهد شد.');
}

// Edit project
function editProject(projectId) {
    alert('قابلیت ویرایش پروژه در نسخه بعدی اضافه خواهد شد.');
}