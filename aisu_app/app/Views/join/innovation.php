<?php /** @var array $errors */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Innovation Cell</span>
    <h1>Submit an Innovation Proposal</h1>
    <p>Ideas, prototypes and pilots that solve real student or community problems. Every proposal receives written reviewer feedback.</p>
    <div class="breadcrumb-aisu"><a href="<?= url('/') ?>">Home</a><span>/</span><a href="<?= url('initiatives') ?>">Initiatives</a><span>/</span><span>Innovation</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-8">
        <?php if (!auth()): ?>
          <div class="alert alert-info">You need an account to submit and track a proposal. <a href="<?= url('login') ?>">Sign in</a> or <a href="<?= url('register') ?>">create one</a>.</div>
        <?php endif; ?>
        <form class="form-card" method="post" action="<?= url('join/innovation') ?>" enctype="multipart/form-data" data-once>
          <?= csrf_field() ?>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label required" for="title">Proposal title</label>
              <input class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" id="title" name="title" value="<?= attr(old('title')) ?>" required>
              <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="category">Category</label>
              <select class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>" id="category" name="category" required>
                <option value="">Select</option>
                <?php foreach (['Education', 'Health', 'Environment', 'Agriculture', 'Technology', 'Social impact', 'Other'] as $category): ?>
                  <option value="<?= $category ?>" <?= old('category') === $category ? 'selected' : '' ?>><?= $category ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors['category'])): ?><div class="invalid-feedback"><?= e($errors['category']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label required" for="stage">Stage</label>
              <select class="form-select" id="stage" name="stage" required>
                <?php foreach (['idea' => 'Idea', 'prototype' => 'Prototype', 'pilot' => 'Pilot'] as $value => $label): ?>
                  <option value="<?= $value ?>" <?= old('stage') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="team_size">Team size</label>
              <input class="form-control" type="number" id="team_size" name="team_size" min="1" value="<?= attr(old('team_size', 1)) ?>">
            </div>
            <div class="col-12">
              <label class="form-label required" for="summary">One-paragraph summary</label>
              <textarea class="form-control <?= isset($errors['summary']) ? 'is-invalid' : '' ?>" id="summary" name="summary" rows="3" required><?= e(old('summary')) ?></textarea>
              <?php if (isset($errors['summary'])): ?><div class="invalid-feedback"><?= e($errors['summary']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label required" for="problem_statement">Problem statement</label>
              <textarea class="form-control <?= isset($errors['problem_statement']) ? 'is-invalid' : '' ?>" id="problem_statement" name="problem_statement" rows="4" required><?= e(old('problem_statement')) ?></textarea>
              <?php if (isset($errors['problem_statement'])): ?><div class="invalid-feedback"><?= e($errors['problem_statement']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label required" for="solution">Proposed solution</label>
              <textarea class="form-control <?= isset($errors['solution']) ? 'is-invalid' : '' ?>" id="solution" name="solution" rows="4" required><?= e(old('solution')) ?></textarea>
              <?php if (isset($errors['solution'])): ?><div class="invalid-feedback"><?= e($errors['solution']) ?></div><?php endif; ?>
            </div>
            <div class="col-12">
              <label class="form-label" for="support_required">Support required from AISU</label>
              <textarea class="form-control" id="support_required" name="support_required" rows="2"><?= e(old('support_required')) ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label" for="attachment">Supporting document (PDF/image, max 5 MB)</label>
              <input class="form-control" type="file" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
            </div>
          </div>
          <button class="btn btn-brand btn-lg mt-4" type="submit" <?= auth() ? '' : 'disabled' ?>>Submit proposal</button>
        </form>
      </div>
      <aside class="col-lg-4">
        <div class="form-card">
          <h2 class="h6">Review process</h2>
          <ul class="timeline mt-3">
            <li><strong>Submitted</strong><span>You receive an AISUIC proposal number.</span></li>
            <li><strong>Under review</strong><span>Reviewers score originality, feasibility and impact.</span></li>
            <li><strong>Decision</strong><span>Approved proposals are eligible for incubation support.</span></li>
          </ul>
        </div>
      </aside>
    </div>
  </div>
</section>
