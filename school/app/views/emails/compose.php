<?php $isDraft = !empty($draft); ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-0 fw-bold">
            <i class="ri-edit-box-line me-2" style="color:var(--primary)"></i>
            <?= $isDraft ? 'Edit Draft' : 'Compose Email' ?>
        </h4>
        <p class="text-muted mb-0 small">Send official communications to staff, parents, or students</p>
    </div>
    <a href="<?= APP_URL ?>/emails" class="btn btn-outline-secondary btn-sm">
        <i class="ri-arrow-left-line me-1"></i>Back
    </a>
</div>

<div class="row g-4">
    <!-- Compose Form -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="<?= APP_URL ?>/emails/send" method="POST" id="composeForm">
        <?= $this->csrfField() ?>
                    <?php if ($isDraft): ?>
                    <input type="hidden" name="draft_id" value="<?= $draft['id'] ?>">
                    <?php endif; ?>

                    <!-- Recipient Type -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">To</label>
                        <div class="d-flex gap-2 flex-wrap" id="recipientTabs">
                            <?php
                            $types = [
                                'individual' => ['ri-user-line',   'Individual'],
                                'role'       => ['ri-team-line',   'By Role'],
                                'class'      => ['ri-book-open-line','By Class'],
                                'all'        => ['ri-global-line', 'Everyone'],
                            ];
                            $currentType = $draft['recipient_type'] ?? 'individual';
                            foreach ($types as $val => [$icon, $label]):
                            ?>
                            <label class="recipient-tab border rounded px-3 py-2 d-flex align-items-center gap-2 cursor-pointer <?= $currentType===$val ? 'active-tab' : '' ?>"
                                   style="cursor:pointer;<?= $currentType===$val ? 'background:var(--primary);color:#fff;border-color:var(--primary)!important' : '' ?>">
                                <input type="radio" name="recipient_type" value="<?= $val ?>" class="d-none" <?= $currentType===$val ? 'checked' : '' ?>>
                                <i class="<?= $icon ?>"></i> <?= $label ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Individual -->
                    <div class="audience-panel mb-3" id="panel_individual" <?= $currentType!=='individual' ? 'style="display:none"' : '' ?>>
                        <input type="email" name="email" class="form-control" placeholder="recipient@example.com"
                               value="<?= htmlspecialchars($draft['recipient_email'] ?? '') ?>">
                    </div>

                    <!-- By Role -->
                    <div class="audience-panel mb-3" id="panel_role" <?= $currentType!=='role' ? 'style="display:none"' : '' ?>>
                        <select name="role_id" class="form-select">
                            <option value="">— Select Role Group —</option>
                            <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['display_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- By Class -->
                    <div class="audience-panel mb-3" id="panel_class" <?= $currentType!=='class' ? 'style="display:none"' : '' ?>>
                        <select name="class_id" class="form-select">
                            <option value="">— Select Class —</option>
                            <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name'] . ' ' . $c['arm']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- All Users notice -->
                    <div class="audience-panel mb-3" id="panel_all" <?= $currentType!=='all' ? 'style="display:none"' : '' ?>>
                        <div class="alert alert-warning py-2 mb-0 small">
                            <i class="ri-alert-line me-1"></i>This will send to <strong>all active users</strong> in the system.
                        </div>
                    </div>

                    <!-- Subject -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Subject</label>
                        <input type="text" name="subject" class="form-control" required placeholder="e.g. Important School Announcement"
                               value="<?= htmlspecialchars($draft['subject'] ?? '') ?>">
                    </div>

                    <!-- Body -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Message</label>
                        <div id="editor" style="min-height:280px;border:1px solid #dee2e6;border-radius:8px;background:#fff"></div>
                        <textarea name="body" id="bodyInput" class="d-none"><?= htmlspecialchars($draft['body'] ?? '') ?></textarea>
                    </div>

                    <!-- Actions -->
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" name="action" value="send" class="btn-primary-custom" id="sendBtn">
                            <i class="ri-send-plane-fill me-2"></i>Send Now
                        </button>
                        <button type="submit" name="action" value="draft" class="btn btn-outline-secondary" id="draftBtn">
                            <i class="ri-save-line me-2"></i>Save Draft
                        </button>
                        <a href="<?= APP_URL ?>/emails" class="btn btn-light">Discard</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="col-lg-4">
        <!-- Templates -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold py-3">
                <i class="ri-file-list-3-line me-2" style="color:var(--primary)"></i>Quick Templates
            </div>
            <div class="list-group list-group-flush">
                <?php
                $templates = [
                    ['Fee Reminder',       'Reminder: School Fees Due',          '<p>Dear Parent/Guardian,</p><p>This is a reminder that school fees for the current term are due. Kindly ensure payment is made before the deadline to avoid any disruption to your child\'s education.</p><p>Please visit the school accounts office or use the online payment portal.</p><p>Thank you for your cooperation.</p>'],
                    ['Exam Notice',        'Upcoming Examination Notice',         '<p>Dear Students and Parents,</p><p>This is to inform you that the end-of-term examinations will commence soon. Students are advised to prepare adequately and report to school on time.</p><p>The timetable will be shared shortly. Please ensure all outstanding fees are cleared before the exam period.</p>'],
                    ['School Closure',     'School Closure Notice',              '<p>Dear Parents and Staff,</p><p>Please be informed that the school will be closed on <strong>[DATE]</strong> due to <strong>[REASON]</strong>. Normal activities will resume on <strong>[RESUMPTION DATE]</strong>.</p><p>We apologize for any inconvenience caused.</p>'],
                    ['Result Release',     'Term Results Now Available',         '<p>Dear Parents/Guardians,</p><p>We are pleased to inform you that the results for the current term are now available. You may collect your ward\'s result card from the school office during working hours.</p><p>We encourage you to review the results with your child and discuss areas for improvement.</p>'],
                    ['PTA Meeting',        'PTA Meeting Invitation',             '<p>Dear Parents/Guardians,</p><p>You are cordially invited to the Parent-Teacher Association (PTA) meeting scheduled for <strong>[DATE]</strong> at <strong>[TIME]</strong> in the school hall.</p><p>Your attendance is very important. We look forward to seeing you.</p>'],
                    ['Welcome Back',       'Welcome Back to a New Term!',        '<p>Dear Students and Parents,</p><p>We warmly welcome you back to a new and exciting term! We hope you had a restful holiday and are ready to learn and grow.</p><p>Please ensure all required materials and fees are ready. We look forward to a productive term together.</p>'],
                ];
                foreach ($templates as [$title, $subject, $body]):
                ?>
                <button type="button" class="list-group-item list-group-item-action py-2 px-3 small border-0"
                        onclick="applyTemplate(<?= htmlspecialchars(json_encode($subject)) ?>, <?= htmlspecialchars(json_encode($body)) ?>)">
                    <i class="ri-file-text-line me-2 text-muted"></i><?= $title ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Sender Info -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3">
                <div class="small text-muted mb-1">Sending from</div>
                <div class="fw-semibold"><?= htmlspecialchars($settings['school_name'] ?? 'School') ?></div>
                <div class="small text-muted"><?= htmlspecialchars($settings['smtp_user'] ?? $settings['school_email'] ?? '') ?></div>
                <hr class="my-2">
                <div class="small text-muted">
                    <i class="ri-shield-check-line me-1 text-success"></i>Gmail SMTP · TLS Encrypted
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quill Rich Text Editor -->
<link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
// Init Quill
const quill = new Quill('#editor', {
    theme: 'snow',
    placeholder: 'Write your message here…',
    modules: {
        toolbar: [
            [{ header: [1,2,3,false] }],
            ['bold','italic','underline'],
            [{ color:[] },{ background:[] }],
            [{ list:'ordered' },{ list:'bullet' }],
            ['link'],
            ['clean']
        ]
    }
});

// Load draft body into editor
const savedBody = document.getElementById('bodyInput').value;
if (savedBody) quill.root.innerHTML = savedBody;

// Sync to textarea on submit
document.getElementById('composeForm').addEventListener('submit', function() {
    document.getElementById('bodyInput').value = quill.root.innerHTML;
    const btn = document.activeElement;
    if (btn && btn.value === 'send') {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Sending…';
    }
});

// Recipient type tabs
document.querySelectorAll('.recipient-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        const val = this.querySelector('input').value;
        document.querySelectorAll('.recipient-tab').forEach(t => {
            t.style.background = ''; t.style.color = ''; t.style.borderColor = '';
        });
        this.style.background = 'var(--primary)';
        this.style.color = '#fff';
        this.style.borderColor = 'var(--primary)';
        document.querySelectorAll('.audience-panel').forEach(p => p.style.display = 'none');
        document.getElementById('panel_' + val).style.display = '';
    });
});

// Apply template
function applyTemplate(subject, body) {
    document.querySelector('[name="subject"]').value = subject;
    quill.root.innerHTML = body;
}
</script>
