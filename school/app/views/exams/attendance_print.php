<?php
$cp = $settings['color_primary'] ?? '#546B41';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Exam Attendance - <?= htmlspecialchars($exam['title']) ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 40px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid <?= $cp ?>; padding-bottom: 20px; margin-bottom: 30px; }
        .header h1 { margin: 0; color: <?= $cp ?>; text-transform: uppercase; font-size: 24px; }
        .header p { margin: 5px 0; font-size: 14px; color: #666; }
        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 30px; }
        .info-item { border: 1px solid #eee; padding: 10px; border-radius: 5px; }
        .info-item label { font-weight: bold; font-size: 12px; color: #888; display: block; text-transform: uppercase; }
        .info-item span { font-size: 16px; font-weight: 500; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f9f9f9; font-weight: bold; text-transform: uppercase; font-size: 12px; }
        tr:nth-child(even) { background-color: #fcfcfc; }
        .sig-box { height: 40px; border: 1px solid #ccc; background: #fff; }
        .footer { margin-top: 50px; text-align: right; font-size: 12px; color: #999; }
        @media print {
            .no-print { display: none; }
            body { margin: 20px; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 20px; text-align: right;">
        <button onclick="window.print()" style="padding: 10px 20px; background: <?= $cp ?>; color: white; border: none; border-radius: 5px; cursor: pointer;">Print Sheet</button>
    </div>

    <div class="header">
        <h1><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></h1>
        <p>EXAMINATION ATTENDANCE SHEET</p>
    </div>

    <div class="info-grid">
        <div class="info-item">
            <label>Exam Title</label>
            <span><?= htmlspecialchars($exam['title']) ?></span>
        </div>
        <div class="info-item">
            <label>Subject</label>
            <span><?= htmlspecialchars($exam['subject_name']) ?></span>
        </div>
        <div class="info-item">
            <label>Class</label>
            <span><?= htmlspecialchars($exam['class_name'] . ' ' . $exam['arm']) ?></span>
        </div>
        <div class="info-item">
            <label>Date & Time</label>
            <span><?= $exam['start_at'] ? date('d M Y, H:i', strtotime($exam['start_at'])) : '____________________' ?></span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;">#</th>
                <th style="width: 120px;">Reg No</th>
                <th>Student Name</th>
                <th style="width: 150px;">Signature</th>
                <th style="width: 100px;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $i => $s): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><code><?= htmlspecialchars($s['reg_no']) ?></code></td>
                <td><?= htmlspecialchars($s['last_name'] . ' ' . $s['first_name']) ?></td>
                <td><div class="sig-box"></div></td>
                <td></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="footer">
        Generated on <?= date('d/m/Y H:i') ?> | Invigilator Name: ______________________________ Signature: _______________
    </div>
</body>
</html>
