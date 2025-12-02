<?php
// Expects $emails (array of assoc arrays) and optional $error, $info.
?>
<div class="row">
  <div class="col-12">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <h5 class="mb-0">Unread Emails</h5>
      <a class="btn btn-sm btn-outline-secondary" href="/auto_ticket_feature/public/inbox.php">Refresh</a>
    </div>

    <?php if (!empty($error)): ?>
      <div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php elseif (!empty($info)): ?>
      <div class="alert alert-info"><?php echo htmlspecialchars($info, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php endif; ?>

    <?php if (!empty($emails)): ?>
      <div class="table-responsive">
        <table class="table table-striped align-middle">
          <thead>
            <tr>
              <th style="width: 30%;">From</th>
              <th style="width: 35%;">Subject</th>
              <th style="width: 15%;">Date</th>
              <th style="width: 20%;">Snippet</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($emails as $email): ?>
              <tr>
                <td><?php echo htmlspecialchars($email['from'] ?? '(unknown)', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($email['subject'] ?? '(no subject)', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($email['date'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($email['snippet'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php elseif (empty($error) && empty($info)): ?>
      <div class="alert alert-secondary">No unread emails found.</div>
    <?php endif; ?>
  </div>
</div>
