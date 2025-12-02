<?php
// Expects $errors (array) and $old (array of previous values)
?>
<div class="row">
  <div class="col-md-8 offset-md-2">
    <div class="card shadow-sm">
      <div class="card-header">
        <h5 class="mb-0">Create Ticket</h5>
      </div>
      <div class="card-body">
        <?php if (!empty($errors)): ?>
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $err): ?>
                <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="submit.php" novalidate>
          <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <input type="text" class="form-control" id="name" name="name"
                   value="<?php echo htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="mb-3">
            <label class="form-label" for="email">Email *</label>
            <input type="email" class="form-control" id="email" name="email" required
                   value="<?php echo htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="mb-3">
            <label class="form-label" for="phone">Phone</label>
            <input type="text" class="form-control" id="phone" name="phone"
                   value="<?php echo htmlspecialchars($old['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="mb-3">
            <label class="form-label" for="subject">Subject</label>
            <input type="text" class="form-control" id="subject" name="subject"
                   value="<?php echo htmlspecialchars($old['subject'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
          </div>

          <div class="mb-3">
            <label class="form-label" for="message">Message *</label>
            <textarea class="form-control" id="message" name="message" rows="5" required><?php
              echo htmlspecialchars($old['message'] ?? '', ENT_QUOTES, 'UTF-8');
            ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary">Submit Ticket</button>
        </form>
      </div>
    </div>
  </div>
</div>
