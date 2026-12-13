<?php
/** Comments list + form. Uses $post, $comments, $replies, $commentCount from post.php */
$notice = [
    'pending' => ['ok', 'Thank you! Your comment has been received and will appear after review.'],
    'invalid' => ['err', 'Please enter your name, a valid email and a comment (3 to 3000 characters).'],
    'toomany' => ['err', 'You are commenting too quickly. Please wait a few minutes and try again.'],
][$_GET['comment'] ?? ''] ?? null;

$renderComment = static function (array $c, bool $canReply): void { ?>
        <article class="c-card" id="comment-<?= $c['id'] ?>">
          <header class="c-head">
            <span class="c-avatar<?= $c['is_admin'] ? ' is-admin' : '' ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
            <div>
              <strong class="c-name"><?= e($c['name']) ?></strong><?= $c['is_admin'] ? ' <span class="c-badge">Author</span>' : '' ?>
              <time datetime="<?= iso_date($c['created_at']) ?>"><?= date('M j, Y \a\t g:i a', strtotime($c['created_at'])) ?></time>
            </div>
          </header>
          <div class="c-body"><?= nl2br(e($c['body'])) ?></div>
<?php if ($canReply): ?>
          <button type="button" class="c-reply" data-reply="<?= $c['id'] ?>" data-name="<?= e($c['name']) ?>">Reply</button>
<?php endif ?>
        </article>
<?php };
?>
      <section class="comments" id="comments">
        <h2><?= $commentCount ? $commentCount . ' Comment' . ($commentCount === 1 ? '' : 's') : 'Comments' ?></h2>
<?php if ($comments): ?>
        <ol class="c-list">
<?php foreach ($comments as $c): ?>
          <li>
<?php $renderComment($c, true) ?>
<?php if (!empty($replies[$c['id']])): ?>
            <ol class="c-children">
<?php foreach ($replies[$c['id']] as $r): ?>
              <li><?php $renderComment($r, false) ?></li>
<?php endforeach ?>
            </ol>
<?php endif ?>
          </li>
<?php endforeach ?>
        </ol>
<?php else: ?>
        <p>No comments yet. Be the first to share your experience or ask a question.</p>
<?php endif ?>

        <div class="c-respond" id="respond">
          <div class="c-respond-head">
            <h3 id="reply-title">Leave a Comment</h3>
            <button type="button" class="c-cancel" id="cancel-reply" hidden>Cancel reply</button>
          </div>
<?php if ($notice): ?>
          <p class="c-notice c-notice-<?= $notice[0] ?>" role="status"><?= $notice[1] ?></p>
<?php endif ?>
          <form class="c-form" id="comment-form" method="post" action="<?= url('blog/comment.php') ?>">
            <input type="hidden" name="post_id" value="<?= (int) $post['id'] ?>">
            <input type="hidden" name="parent_id" value="">
            <input type="hidden" name="ts" value="<?= time() ?>">
            <div class="c-hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <p class="c-help">Your email address will not be published. Comments are reviewed before they appear.</p>
            <div class="field">
              <label for="c-body">Comment <span class="req">*</span></label>
              <textarea id="c-body" name="body" rows="5" minlength="3" maxlength="3000" required></textarea>
            </div>
            <div class="form-row">
              <div class="field">
                <label for="c-name">Name <span class="req">*</span></label>
                <input id="c-name" name="name" autocomplete="name" minlength="2" maxlength="80" required>
              </div>
              <div class="field">
                <label for="c-email">Email <span class="req">*</span></label>
                <input id="c-email" name="email" type="email" autocomplete="email" maxlength="190" required>
              </div>
            </div>
            <button class="btn">Post Comment</button>
          </form>
        </div>
      </section>
