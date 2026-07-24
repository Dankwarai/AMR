<?php $days = ['Monday','Tuesday','Wednesday','Thursday','Friday']; ?>

<div class="page-header">
  <h4><i class="ri-calendar-schedule-line me-2" style="color:var(--primary)"></i>Timetable — <?= htmlspecialchars($class['name'] . ' ' . $class['arm']) ?></h4>
  <p><?= htmlspecialchars($class['section_name']) ?> Section</p>
</div>

<?php if (empty($slots)): ?>
<div class="card"><div class="card-body text-center text-muted py-5">No timetable entries for this class yet.</div></div>
<?php else:
  $byDay = [];
  foreach ($slots as $slot) $byDay[$slot['day']][] = $slot;
?>
<div class="row g-3">
  <?php foreach ($days as $day): if (empty($byDay[$day])) continue; ?>
  <div class="col-md-6 col-xl-4">
    <div class="card">
      <div class="card-header" style="background:var(--primary);color:#fff;border-radius:14px 14px 0 0 !important;">
        <i class="ri-calendar-line me-2"></i><?= $day ?>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm mb-0">
          <thead><tr><th>Time</th><th>Subject</th><th>Teacher</th></tr></thead>
          <tbody>
            <?php foreach ($byDay[$day] as $s): ?>
            <tr>
              <td style="font-size:.8rem;white-space:nowrap;"><?= substr($s['start_time'],0,5) ?> – <?= substr($s['end_time'],0,5) ?></td>
              <td><?= htmlspecialchars($s['subject_name']) ?></td>
              <td style="font-size:.8rem;"><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
