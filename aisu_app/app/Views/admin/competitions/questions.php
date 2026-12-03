<?php /** @var array $competition, $questions, $difficulties, $errors */ ?>
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
  <div>
    <h1 class="admin-title">Questions</h1>
    <p class="small text-muted-2 mb-0"><?= e($competition['title']) ?> · <?= number_format(count($questions)) ?> question<?= count($questions) === 1 ? '' : 's' ?></p>
  </div>
  <a class="btn btn-sm btn-outline-navy" href="<?= url('admin/competitions/' . $competition['id'] . '/manage') ?>"><i class="fa-solid fa-arrow-left-long me-1"></i>Manage</a>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="panel">
      <div class="panel-head"><h2>Question bank</h2></div>
      <?php if (!$questions): ?>
        <p class="small text-muted-2 mb-0">No questions for this competition yet.</p>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table-aisu">
            <thead><tr><th>Question</th><th>Answer</th><th>Marks</th><th>Difficulty</th><th>Active</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($questions as $question): ?>
                <tr>
                  <td><?= e(mb_strimwidth((string) $question['question'], 0, 80, '…')) ?></td>
                  <td class="mono"><?= e((string) $question['correct_option']) ?></td>
                  <td><?= (int) $question['marks'] ?></td>
                  <td><?= e(humanise((string) $question['difficulty'])) ?></td>
                  <td><span class="badge <?= $question['is_active'] ? 'badge-success' : 'badge-muted' ?>"><?= $question['is_active'] ? 'Yes' : 'No' ?></span></td>
                  <td class="text-end">
                    <form class="d-inline" method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/questions/' . $question['id'] . '/delete') ?>" data-confirm="Delete this question?">
                      <?= csrf_field() ?>
                      <button class="btn btn-sm btn-outline-navy text-danger" type="submit"><i class="fa-regular fa-trash-can"></i></button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="col-xl-5">
    <div class="panel">
      <div class="panel-head"><h2>Add a question</h2></div>
      <form method="post" action="<?= url('admin/competitions/' . $competition['id'] . '/questions') ?>" data-once>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label required" for="question">Question</label>
          <textarea class="form-control <?= isset($errors['question']) ? 'is-invalid' : '' ?>" id="question" name="question" rows="3" required><?= e(old('question')) ?></textarea>
          <?php if (isset($errors['question'])): ?><div class="invalid-feedback"><?= e($errors['question']) ?></div><?php endif; ?>
        </div>
        <?php foreach (['A', 'B', 'C', 'D'] as $option): ?>
          <div class="mb-2">
            <label class="form-label" for="option_<?= strtolower($option) ?>">Option <?= $option ?></label>
            <input class="form-control <?= isset($errors['option_' . strtolower($option)]) ? 'is-invalid' : '' ?>" id="option_<?= strtolower($option) ?>" name="option_<?= strtolower($option) ?>" value="<?= attr(old('option_' . strtolower($option))) ?>" required>
          </div>
        <?php endforeach; ?>
        <div class="row g-2">
          <div class="col-6">
            <label class="form-label" for="correct_option">Correct option</label>
            <select class="form-select" id="correct_option" name="correct_option">
              <?php foreach (['A', 'B', 'C', 'D'] as $option): ?>
                <option value="<?= $option ?>" <?= old('correct_option', 'A') === $option ? 'selected' : '' ?>><?= $option ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label" for="marks">Marks</label>
            <input class="form-control" type="number" min="1" id="marks" name="marks" value="<?= attr(old('marks', '1')) ?>">
          </div>
          <div class="col-6">
            <label class="form-label" for="difficulty">Difficulty</label>
            <select class="form-select" id="difficulty" name="difficulty">
              <?php foreach ($difficulties as $difficulty): ?>
                <option value="<?= $difficulty ?>" <?= old('difficulty', 'medium') === $difficulty ? 'selected' : '' ?>><?= e(humanise($difficulty)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6 d-flex align-items-end">
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" value="1" id="is_active" name="is_active" <?= old('is_active', true) ? 'checked' : '' ?>>
              <label class="form-check-label small" for="is_active">Active</label>
            </div>
          </div>
        </div>
        <div class="mb-3 mt-2">
          <label class="form-label" for="explanation">Explanation (optional)</label>
          <textarea class="form-control" id="explanation" name="explanation" rows="2"><?= e(old('explanation')) ?></textarea>
        </div>
        <button class="btn btn-brand w-100" type="submit">Add question</button>
      </form>
    </div>
  </div>
</div>
