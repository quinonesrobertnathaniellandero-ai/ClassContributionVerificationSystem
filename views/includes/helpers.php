<?php
function pendingRegistrationTable(array $pendingUsers): string
{
    ob_start();
    ?>
    <div class="card table-card">
        <?php if (!$pendingUsers): ?>
            <div class="empty-state"><span aria-hidden="true">✓</span><h3>All caught up</h3><p>There are no registration requests to review.</p></div>
        <?php else: ?>
            <div class="table-scroll" role="region" aria-label="Scrollable registration requests" tabindex="0">
                <table>
                    <thead><tr><th scope="col">Applicant</th><th scope="col">Account type</th><th scope="col">ID / reference</th><th scope="col">Course / department</th><th scope="col">Submitted</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($pendingUsers as $pending): ?>
                            <tr>
                                <td><strong><?= e($pending['full_name']) ?></strong><small class="table-sub"><?= e($pending['email']) ?></small></td>
                                <td><?= e(roleLabel($pending['role'])) ?></td>
                                <td><?= e($pending['reference_no'] ?: '—') ?></td>
                                <td><?= e($pending['course_department'] ?: '—') ?></td>
                                <td><?= e(formatDate($pending['created_at'])) ?></td>
                                <td>
                                    <div class="inline-actions">
                                        <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="approve_user"><input type="hidden" name="user_id" value="<?= (int) $pending['id'] ?>"><button class="button button-small button-primary" type="submit">Approve</button></form>
                                        <form method="post" data-confirm="Reject this registration?"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="action" value="reject_user"><input type="hidden" name="user_id" value="<?= (int) $pending['id'] ?>"><button class="button button-small button-light-danger" type="submit">Reject</button></form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php
    return (string) ob_get_clean();
}


function proofPreview(string $proofPath): string
{
    $safePath = e($proofPath);
    $extension = strtolower(pathinfo($proofPath, PATHINFO_EXTENSION));

    if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {

        $preview = '
        <button type="button"
            aria-label="Enlarge payment proof"
            style="border:0;background:transparent;padding:0;cursor:zoom-in;"
            onclick="this.nextElementSibling.showModal()">

            <img src="' . $safePath . '"
                alt="Payment proof"
                loading="lazy">
        </button>

        <dialog aria-label="Payment proof preview"
            style="
                position:fixed;
                inset:0;
                width:100%;
                height:100%;
                max-width:none;
                max-height:none;
                margin:0;
                padding:16px;
                border:0;
                box-sizing:border-box;
                background:rgba(0,0,0,0.92);
                overflow:auto;
            ">

            <button type="button"
                aria-label="Close image preview"
                onclick="this.closest(\'dialog\').close()"
                style="
                    position:absolute;
                    top:15px;
                    right:15px;
                    width:44px;
                    height:44px;
                    border:1px solid rgba(255,255,255,0.3);
                    border-radius:50%;
                    background:rgba(255,255,255,0.15);
                    color:white;
                    font-size:30px;
                    cursor:pointer;
                    z-index:1;
                ">&times;</button>

            <div
                onclick="if(event.target === this) this.closest(\'dialog\').close()"
                style="
                    display:flex;
                    align-items:center;
                    justify-content:center;
                    height:100%;
                    padding-top:44px;
                    box-sizing:border-box;
                ">

                <img src="' . $safePath . '"
                    alt="Enlarged payment proof"
                    style="
                        display:block;
                        width:auto;
                        height:auto;
                        max-width:100%;
                        max-height:100%;
                        object-fit:contain;
                        border-radius:8px;
                    ">
            </div>
        </dialog>';

    } elseif ($extension === 'pdf') {

        $preview = '<iframe src="' . $safePath . '"
            title="Payment proof PDF"
            loading="lazy"></iframe>';

    } else {

        $preview = '<a class="text-link"
            href="' . $safePath . '"
            target="_blank"
            rel="noopener">Open file in new tab</a>';
    }

    return '<details class="proof-preview">
        <summary>
            <span class="proof-open-label">Open proof</span>
            <span class="proof-close-label">Close proof</span>
        </summary>
        <div class="proof-preview-content">'
            . $preview .
        '</div>
    </details>';
}


