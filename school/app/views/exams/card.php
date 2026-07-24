<?php
// Layout is typically included by Controller->view(), 
// but for a printable card we might want a clean page or a specific print style.
// We'll use the default layout but add a print-only style to hide everything else.
?>

<div class="no-print mb-4">
    <button onclick="window.print()" class="btn btn-primary">
        <i class="ri-printer-line me-1"></i> Print Admission Card
    </button>
    <a href="<?= APP_URL ?>/exams" class="btn btn-light ms-2">Back to Exams</a>
</div>

<div class="exam-card-container">
    <div class="card border-0 shadow-sm overflow-hidden" style="max-width: 600px; margin: 0 auto; border: 2px solid var(--primary) !important;">
        <div class="card-header text-white text-center py-3" style="background: var(--primary);">
            <h5 class="mb-0">EXAMINATION ADMISSION CARD</h5>
            <small><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></small>
        </div>
        <div class="card-body p-4">
            <div class="row align-items-center mb-4">
                <div class="col-sm-3 text-center mb-3 mb-sm-0">
                    <?php if (!empty($student['avatar'])): ?>
                        <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($student['avatar']) ?>" 
                             class="rounded shadow-sm" style="width: 100px; height: 100px; object-fit: cover; border: 3px solid #f1f5f9;">
                    <?php else: ?>
                        <div class="rounded shadow-sm d-flex align-items-center justify-content-center bg-light" 
                             style="width: 100px; height: 100px; border: 3px solid #f1f5f9;">
                            <i class="ri-user-line ri-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-sm-9">
                    <h4 class="mb-1"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h4>
                    <p class="text-muted mb-0"><strong>Student ID:</strong> <?= htmlspecialchars($student['student_id']) ?></p>
                    <p class="text-muted mb-0"><strong>Class:</strong> <?= htmlspecialchars($student['class_name'] . ' ' . $student['arm']) ?></p>
                </div>
            </div>

            <div class="bg-light p-3 rounded-3 mb-4">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="small text-uppercase fw-bold text-muted d-block">Exam Title</label>
                        <span><?= htmlspecialchars($exam['title']) ?></span>
                    </div>
                    <div class="col-6">
                        <label class="small text-uppercase fw-bold text-muted d-block">Subject</label>
                        <span><?= htmlspecialchars($exam['subject_name']) ?></span>
                    </div>
                    <div class="col-6">
                        <label class="small text-uppercase fw-bold text-muted d-block">Date & Time</label>
                        <span><?= !empty($exam['start_at']) ? date('d M Y, h:i A', strtotime($exam['start_at'])) : 'TBA' ?></span>
                    </div>
                    <div class="col-6">
                        <label class="small text-uppercase fw-bold text-muted d-block">Duration</label>
                        <span><?= $exam['duration'] ?> Minutes</span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-7">
                    <ul class="small text-muted ps-3 mb-0">
                        <li>Present this card at the exam hall.</li>
                        <li>Arrive 15 minutes before the start time.</li>
                        <li>No electronic devices allowed.</li>
                    </ul>
                </div>
                <div class="col-5 text-end">
                    <div class="mt-4 pt-2 border-top">
                        <small class="d-block fw-bold">Controller of Exams</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer bg-white border-0 text-center pb-4">
            <div class="d-inline-block p-2 bg-light rounded shadow-sm">
                <!-- Simple placeholder for a QR/Barcode -->
                <i class="ri-qr-code-line ri-2x text-dark"></i>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print, #sidebar, #topbar, footer { display: none !important; }
    #main { margin: 0 !important; padding: 0 !important; }
    body { background: white !important; }
    .exam-card-container { padding: 0 !important; }
    .card { box-shadow: none !important; border: 1px solid #000 !important; }
}
</style>
