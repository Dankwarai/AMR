<div class="page-header mb-4">
    <h4>Class Assignments</h4>
    <p class="text-muted">Assignments given to students in <?= htmlspecialchars($class['name'] . ' ' . $class['arm']) ?></p>
</div>

<div class="card border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Subject</th>
                        <th>Title</th>
                        <th>Teacher</th>
                        <th>Due Date</th>
                        <th>Submissions</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td class="fw-bold"><?= htmlspecialchars($a['subject_name']) ?></td>
                        <td><?= htmlspecialchars($a['title']) ?></td>
                        <td><?= htmlspecialchars($a['teacher_name']) ?></td>
                        <td><?= date('d M Y', strtotime($a['due_date'])) ?></td>
                        <td>
                            <span class="badge bg-light text-primary"><?= $a['submission_count'] ?> Submissions</span>
                        </td>
                        <td>
                            <a href="<?= APP_URL ?>/assignments/<?= $a['id'] ?>/view" class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($assignments)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">No assignments found for this class.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
