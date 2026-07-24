<?php
$cp = $settings['color_primary'] ?? '#546B41';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admission Letter - <?= htmlspecialchars($students[0]['first_name'] . ' ' . $students[0]['last_name']) ?></title>
    <style>
        @page { size: A4; margin: 0; }
        body { font-family: 'Times New Roman', Times, serif; color: #1a1a1a; line-height: 1.6; margin: 0; padding: 0; background: #f0f2f5; }
        .page { background: #fff; width: 210mm; min-height: 297mm; margin: 20mm auto; padding: 25mm; box-shadow: 0 0 20px rgba(0,0,0,0.1); position: relative; box-sizing: border-box; }
        
        .letter-head { display: flex; align-items: center; border-bottom: 3px double <?= $cp ?>; padding-bottom: 20px; margin-bottom: 40px; gap: 20px; }
        .logo-box { width: 80px; height: 80px; background: <?= $cp ?>; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .logo-box img { width: 60px; height: 60px; object-fit: contain; }
        .school-meta { flex: 1; }
        .school-name { font-size: 26px; font-weight: 900; color: <?= $cp ?>; margin: 0; text-transform: uppercase; letter-spacing: 1px; }
        .school-info { font-size: 13px; color: #444; margin: 2px 0; font-weight: 500; }
        
        .letter-title { text-align: center; font-size: 22px; font-weight: bold; margin: 40px 0; color: #000; border-bottom: 2px solid #000; display: inline-block; width: 100%; padding-bottom: 5px; text-transform: uppercase; }
        .date { text-align: right; margin-bottom: 30px; font-weight: bold; }
        .recipient { margin-bottom: 40px; border-left: 4px solid <?= $cp ?>; padding-left: 15px; }
        .recipient strong { font-size: 18px; color: #000; }
        
        .content { margin-bottom: 40px; text-align: justify; font-size: 16px; }
        .highlight-box { background: #f9fafb; border: 1px solid #e5e7eb; padding: 20px; border-radius: 8px; margin: 25px 0; }
        .highlight-box h5 { margin: 0 0 10px 0; font-size: 14px; color: <?= $cp ?>; text-transform: uppercase; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .info-item { font-size: 15px; }
        .info-item b { color: <?= $cp ?>; }

        .student-creds { border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 16px; background: #fff; }
        .student-creds h6 { color: <?= $cp ?>; font-weight: 800; margin: 0 0 10px 0; font-size: 15px; border-bottom: 1px solid #e5e7eb; padding-bottom: 8px; }
        .creds-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 20px; font-size: 14px; }
        .creds-grid .label { color: #888; }
        .creds-grid .value { font-weight: 600; color: #1a1a1a; }

        .signature-section { margin-top: 60px; display: flex; justify-content: space-between; align-items: flex-end; }
        .sig-block { text-align: center; width: 200px; }
        .sig-line { border-top: 1px solid #000; margin-bottom: 5px; }
        .sig-text { font-size: 14px; font-weight: bold; }

        .footer { position: absolute; bottom: 20mm; left: 25mm; right: 25mm; text-align: center; font-size: 11px; color: #666; border-top: 1px solid #eee; padding-top: 15px; }
        
        .watermark { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-45deg); font-size: 100px; color: <?= $cp ?>0d; white-space: nowrap; pointer-events: none; user-select: none; font-weight: 900; z-index: 0; }

        .actions { position: fixed; top: 20px; right: 20px; z-index: 100; display: flex; gap: 10px; }
        .btn { padding: 10px 20px; border-radius: 8px; font-weight: bold; cursor: pointer; border: none; text-decoration: none; transition: 0.2s; }
        .btn-print { background: <?= $cp ?>; color: #fff; }
        .btn-back { background: #fff; color: #444; border: 1px solid #ddd; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }

        @media print {
            .actions { display: none; }
            body { background: none; }
            .page { margin: 0; box-shadow: none; width: 100%; height: 100vh; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a href="javascript:window.history.back()" class="btn btn-back">Back to List</a>
        <button onclick="window.print()" class="btn btn-print">Print Letter</button>
    </div>

    <div class="page">
        <div class="watermark">OFFICIAL ADMISSION</div>

        <div class="letter-head">
            <div class="logo-box">
                <?php if (!empty($settings['school_logo'])): ?>
                    <img src="<?= APP_URL ?>/public/images/<?= htmlspecialchars($settings['school_logo']) ?>" alt="Logo">
                <?php else: ?>
                    <svg viewBox="0 0 24 24" fill="white" width="40" height="40"><path d="M21 20H3V18H21V20ZM11.5 2L15.5 4.5V11L11.5 13.5L7.5 11V4.5L11.5 2ZM11.5 4.1L9.5 5.6V9.9L11.5 11.4L13.5 9.9V5.6L11.5 4.1ZM19 9V17H5V9H7V15H17V9H19Z"></path></svg>
                <?php endif; ?>
            </div>
            <div class="school-meta">
                <h1 class="school-name"><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h1>
                <p class="school-info"><?= htmlspecialchars($settings['school_address'] ?? 'School Address') ?></p>
                <p class="school-info">Email: <?= htmlspecialchars($settings['school_email'] ?? 'admin@school.edu') ?> | Web: <?= htmlspecialchars($settings['school_website'] ?? 'www.school.edu') ?></p>
            </div>
        </div>

        <div class="date">
            Date: <?= date('d F, Y') ?>
        </div>

        <div class="recipient">
            <strong><?= strtoupper(htmlspecialchars($registration['full_name'] ?? $students[0]['first_name'] . ' ' . $students[0]['last_name'])) ?></strong><br>
            Reference: ADM/<?= date('Y') ?>/<?= str_pad($registration['id'] ?? $students[0]['id'], 4, '0', STR_PAD_LEFT) ?>
        </div>

        <div class="letter-title">Letter of Provisional Admission</div>

        <div class="content">
            <p>Dear <?= htmlspecialchars(explode(' ', $registration['full_name'] ?? '')[0]) ?>,</p>
            
            <p>Following the review of your application for enrollment, we are pleased to inform you that the following student(s) have been offered <b>Provisional Admission</b> into <strong><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></strong> for the current academic session.</p>

            <p>This offer is based on the information provided in your application and is subject to the confirmation of original credentials. The placement details and portal access credentials for each student are as follows:</p>

            <?php foreach ($students as $student): ?>
            <div class="student-creds">
                <h6><i class="ri-graduation-cap-line"></i> <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h6>
                <div class="creds-grid">
                    <div><span class="label">Assigned Class:</span> <span class="value"><?= htmlspecialchars($student['class_name'] . ' ' . $student['arm']) ?></span></div>
                    <div><span class="label">Academic Section:</span> <span class="value"><?= htmlspecialchars($student['section_name']) ?></span></div>
                    <div><span class="label">Student ID:</span> <span class="value"><?= htmlspecialchars($student['student_id']) ?></span></div>
                    <div><span class="label">School Email:</span> <span class="value"><?= htmlspecialchars($student['school_email'] ?? '') ?></span></div>
                    <div><span class="label">Initial Password:</span> <span class="value"><?= htmlspecialchars($student['initial_password'] ?? '') ?></span></div>
                </div>
            </div>
            <?php endforeach; ?>

            <p><b>Next Steps:</b><br>
            To formalize this admission, please log in to the student portal using the <b>Student ID</b> and <b>School Email</b> with the <b>Initial Password</b> provided above. Each student is required to:</p>
            <ul>
                <li>Change their password on first login.</li>
                <li>Update their profile information and upload a recent passport photograph.</li>
                <li>Pay the mandatory <b>Acceptance Fee</b> via the finance module.</li>
                <li>Download their termly timetable and subject list.</li>
            </ul>

            <p><b>Parent Portal Access:</b><br>
            As a parent/guardian, you may log in to your dedicated dashboard using your <b>Gmail address (<?= htmlspecialchars($registration['email'] ?? '') ?>)</b> and the password you created during registration to monitor academic progress and manage financial obligations.</p>

            <p>We congratulate you on this milestone and look forward to welcoming your family into our vibrant academic community.</p>
        </div>

        <div class="signature-section">
            <div class="sig-block">
                <div class="sig-line"></div>
                <div class="sig-text">Registrar</div>
            </div>
            <div class="sig-block">
                <div class="sig-line"></div>
                <div class="sig-text">School Principal</div>
            </div>
        </div>

        <div class="footer">
            <?= htmlspecialchars($settings['school_name'] ?? '') ?> — Committed to Academic Excellence and Integrity.<br>
            <span style="font-size: 9px; color: #999;">Document Verified: <?= hash('crc32', $students[0]['student_id'] . date('Y-m-d')) ?></span>
        </div>
    </div>
</body>
</html>
