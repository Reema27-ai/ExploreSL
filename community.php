
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$isLoggedIn = is_logged_in();
$currentUserId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;

$postTypes = [
    'travel_story' => 'Travel Story',
    'question' => 'Question',
    'recommendation' => 'Recommendation',
    'local_discovery' => 'Local Discovery',
    'discussion' => 'Discussion'
];

$selectedType = $_GET['type'] ?? 'all';

if (!array_key_exists($selectedType, $postTypes) && $selectedType !== 'all') {
    $selectedType = 'all';
}

$totalPostCount = (int)$pdo->query("
    SELECT COUNT(*) FROM posts
")->fetchColumn();

if ($selectedType === 'all') {
    $stmt = $pdo->query("
        SELECT p.*, u.name, u.profile_image
        FROM posts p
        JOIN users u ON p.user_id = u.user_id
        ORDER BY p.created_at DESC
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT p.*, u.name, u.profile_image
        FROM posts p
        JOIN users u ON p.user_id = u.user_id
        WHERE p.post_type = ?
        ORDER BY p.created_at DESC
    ");

    $stmt->execute([$selectedType]);
}

$posts = $stmt->fetchAll();
$feedCount = count($posts);

// Load likes and comments
foreach ($posts as &$post) {

    $likeStmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM post_likes
        WHERE post_id = ?
    ");

    $likeStmt->execute([$post['post_id']]);
    $post['like_count'] = (int)$likeStmt->fetchColumn();

    $post['liked_by_me'] = false;

    if ($isLoggedIn) {
        $checkLike = $pdo->prepare("
            SELECT like_id
            FROM post_likes
            WHERE post_id = ? AND user_id = ?
        ");

        $checkLike->execute([
            $post['post_id'],
            $currentUserId
        ]);

        $post['liked_by_me'] = (bool)$checkLike->fetchColumn();
    }

    $commentStmt = $pdo->prepare("
        SELECT
            c.comment_id,
            c.user_id,
            c.comment_text,
            c.created_at,
            u.name
        FROM post_comments c
        JOIN users u ON c.user_id = u.user_id
        WHERE c.post_id = ?
        ORDER BY c.created_at ASC
    ");

    $commentStmt->execute([$post['post_id']]);

    $post['comments'] = $commentStmt->fetchAll(PDO::FETCH_ASSOC);
    $post['comment_count'] = count($post['comments']);
}

unset($post);

$pageTitle = 'Community';

require __DIR__ . '/includes/header.php';
?>

<section class="community-page">

    <!-- Community Hero -->
    <div class="community-hero">

        <div class="community-hero-content">

            <span class="eyebrow">
                TRAVELLERS · LOCALS · STORYTELLERS
            </span>

            <h1>
                Every journey has a story.
                <em>Share yours.</em>
            </h1>

            <p>
                Connect with fellow explorers, exchange experiences
                and discover Sierra Leone through the stories of others.
            </p>

            <a href="#community-feed" class="community-hero-link">
                Explore the community <span>↗</span>
            </a>

        </div>

        <div class="community-hero-decoration">
            <span>EXPLORE</span>
            <strong>SL.</strong>
            <small>ONE COMMUNITY. MANY STORIES.</small>
        </div>

    </div>

    <!-- Introduction -->
    <div class="community-intro">

        <div>
            <span class="eyebrow blue">THE EXPLORESL COMMUNITY</span>

            <h2>
                Discover more.
                <em>Together.</em>
            </h2>

            <p>
                A shared space for questions, recommendations,
                travel stories and meaningful conversations.
            </p>
        </div>

        <div class="community-stat">
            <strong><?= $totalPostCount ?></strong>
            <span>COMMUNITY POSTS</span>
        </div>

    </div>

    <!-- Community Layout -->
    <div class="community-social-layout" id="community-feed">

        <!-- LEFT SIDEBAR -->
        <aside class="community-profile-sidebar">

            <div class="community-explore-card">

                <span class="eyebrow blue">EXPLORE DISCUSSIONS</span>

                <h3>What brings you here?</h3>

                <p>
                    Find conversations, discover ideas and
                    connect with fellow travellers.
                </p>

                <nav class="community-category-nav">

                    <a href="community.php"
                       class="<?= $selectedType === 'all' ? 'active' : '' ?>">
                        <span>✦</span> All discussions
                    </a>

                    <?php foreach ($postTypes as $type => $label): ?>

                        <?php if ($type === 'discussion') continue; ?>

                        <a href="community.php?type=<?= e($type) ?>"
                           class="<?= $selectedType === $type ? 'active' : '' ?>">

                            <span>
                                <?php
                                $icons = [
                                    'travel_story' => '✈',
                                    'question' => '?',
                                    'recommendation' => '♡',
                                    'local_discovery' => '⌖'
                                ];

                                echo $icons[$type];
                                ?>
                            </span>

                            <?= e($label) ?>

                        </a>

                    <?php endforeach; ?>

                </nav>

            </div>

        </aside>

        <!-- CENTRE: COMMUNITY FEED -->
        <div class="community-main">

            <!-- Create Post -->
            <?php if ($isLoggedIn): ?>

                <form class="community-composer"
                      method="post"
                      action="member/create-post.php"
                      enctype="multipart/form-data">

                    <span class="eyebrow blue">YOUR VOICE MATTERS</span>

                    <h3>What's on your mind?</h3>

                    <p>
                        Share a travel tip, ask a question or tell
                        everyone about an experience in Sierra Leone.
                    </p>

                    <label for="post_type">
                        What would you like to share?
                    </label>

                    <select name="post_type" id="post_type" required>
                        <option value="travel_story">✈ Travel Story</option>
                        <option value="question">? Ask a Question</option>
                        <option value="recommendation">♡ Recommendation</option>
                        <option value="local_discovery">⌖ Local Discovery</option>
                    </select>

                    <textarea
                        name="content"
                        maxlength="1500"
                        placeholder="Start a conversation with the community..."
                    ></textarea>

                    <div class="community-image-upload">

                        <label for="community-image">
                            <span>📷</span>
                            Add a Photo
                        </label>

                        <input
                            type="file"
                            name="image"
                            id="community-image"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small>JPEG, PNG or WebP · Maximum 5 MB</small>

                        <div id="image-preview"></div>

                    </div>

                    <div class="composer-footer">

                        <span>Up to 1,500 characters</span>

                        <button type="submit" class="btn btn-gradient">
                            Publish post ↗
                        </button>

                    </div>

                </form>

            <?php else: ?>

                <div class="community-join-card">

                    <span class="eyebrow blue">JOIN THE CONVERSATION</span>

                    <h3>Have something to share?</h3>

                    <p>
                        Log in or create an account to publish
                        your own stories and join discussions.
                    </p>

                    <a href="auth/login.php" class="btn btn-gradient">
                        Join the community ↗
                    </a>

                </div>

            <?php endif; ?>

            <!-- Feed Heading -->
            <div class="community-feed-heading">

                <div>
                    <span class="eyebrow blue">FROM OUR MEMBERS</span>

                    <h2>
                        <?= $selectedType === 'all'
                            ? 'Community feed'
                            : e($postTypes[$selectedType]) ?>
                    </h2>
                </div>

                <span><?= $feedCount ?> posts</span>

            </div>

            <!-- Posts -->
            <?php if ($posts): ?>

                <div class="community-post-list">

                    <?php foreach ($posts as $p): ?>

                        <article class="community-post"
                                 data-post-id="<?= (int)$p['post_id'] ?>">

                            <!-- Author -->
                            <div class="post-author">

                                <a
                                    href="profile.php?id=<?= (int)$p['user_id'] ?>"
                                    class="post-profile-link"
                                >

                                    <div class="post-avatar">

                                        <?php if (!empty($p['profile_image'])): ?>

                                            <img
                                                src="<?= e($p['profile_image']) ?>"
                                                alt="<?= e($p['name']) ?>"
                                            >

                                        <?php else: ?>

                                            <?= e(strtoupper(substr($p['name'], 0, 1))) ?>

                                        <?php endif; ?>

                                    </div>

                                    <strong><?= e($p['name']) ?></strong>

                                </a>

                                
                                <div class="post-author-right">

                                    <span>
                                        <?= date('d M Y', strtotime($p['created_at'])) ?>
                                    </span>

                                    <?php if ($isLoggedIn && (int)$p['user_id'] === $currentUserId): ?>

                                        <div class="post-menu">

                                            <button
                                                type="button"
                                                class="post-menu-toggle"
                                                aria-label="Post options"
                                                aria-expanded="false"
                                            >
                                                ⋯
                                            </button>

                                            <div class="post-menu-dropdown" hidden>

                                                <a href="member/edit-post.php?id=<?= (int)$p['post_id'] ?>">
                                                    <span>✎</span>
                                                    Edit post
                                                </a>

                                                <form
                                                    method="POST"
                                                    action="member/delete-post.php"
                                                    onsubmit="return confirm('Are you sure you want to delete this post? This action cannot be undone.');"
                                                >

                                                    <input
                                                        type="hidden"
                                                        name="post_id"
                                                        value="<?= (int)$p['post_id'] ?>"
                                                    >

                                                    <button type="submit" class="post-menu-delete">
                                                        <span>⌫</span>
                                                        Delete post
                                                    </button>

                                                </form>

                                            </div>

                                        </div>

                                    <?php endif; ?>

                                </div>

                            </div>


                            <!-- Post Type -->
                            <div class="post-type-label">
                                <?= e($postTypes[$p['post_type']] ?? 'Discussion') ?>
                            </div>

                            <!-- Post Content -->
                            <div class="post-content">
                                <?= nl2br(e($p['content'])) ?>
                            </div>

                            <!-- Post Image -->
                            <?php if (!empty($p['image_path'])): ?>

                                <div class="community-post-image">

                                    <img
                                        src="<?= e($p['image_path']) ?>"
                                        alt="Photo shared by <?= e($p['name']) ?>"
                                        loading="lazy"
                                    >

                                </div>

                            <?php endif; ?>

                            <!-- Post Actions -->
                            <div class="post-footer">

                                <span>✦ ExploreSL Community</span>

                                <div class="post-actions">

                                    <!-- Like Button -->
                                    <button
                                        type="button"
                                        class="like-button <?= $p['liked_by_me'] ? 'liked' : '' ?>"
                                        data-post-id="<?= (int)$p['post_id'] ?>"
                                        <?= !$isLoggedIn ? 'disabled title="Log in to like posts"' : '' ?>
                                    >

                                        <span class="like-icon">
                                            <?= $p['liked_by_me'] ? '♥' : '♡' ?>
                                        </span>

                                        <span class="like-text">
                                            <?= $p['liked_by_me'] ? 'Liked' : 'Like' ?>
                                        </span>

                                        <span class="like-count">
                                            <?= (int)$p['like_count'] ?>
                                        </span>

                                    </button>

                                    <!-- Comment Toggle -->
                                    <button
                                        type="button"
                                        class="comment-button"
                                        data-post-id="<?= (int)$p['post_id'] ?>"
                                        aria-expanded="false"
                                    >

                                        <span class="comment-icon">◯</span>
                                        <span>Comments</span>

                                        <span class="comment-count">
                                            <?= (int)$p['comment_count'] ?>
                                        </span>

                                    </button>

                                </div>

                            </div>

                            <!-- Comments Section -->
                            <div class="post-comments-section"
                                 id="comments-<?= (int)$p['post_id'] ?>"
                                 hidden>

                                <div class="comments-heading">

                                    <strong>Community conversation</strong>

                                    <span>
                                        <?= (int)$p['comment_count'] ?>
                                        <?= $p['comment_count'] === 1 ? 'comment' : 'comments' ?>
                                    </span>

                                </div>

                                
<!-- Existing Comments -->
<div class="comments-list">

    <?php if ($p['comments']): ?>

        <?php foreach ($p['comments'] as $comment): ?>

            <div class="community-comment"
                 data-comment-id="<?= (int)$comment['comment_id'] ?>">

                <div class="comment-avatar">
                    <?= e(strtoupper(substr($comment['name'], 0, 1))) ?>
                </div>

                <div class="comment-content">

                    <div class="comment-bubble">

                        <strong class="comment-author">
                            <?= e($comment['name']) ?>
                        </strong>

                        <p>
                            <?= nl2br(e($comment['comment_text'])) ?>
                        </p>

                    </div>

                    <div class="comment-meta">

                        <span>
                            <?= date('d M Y', strtotime($comment['created_at'])) ?>
                        </span>

                        <?php if ($isLoggedIn && (int)$comment['user_id'] === $currentUserId): ?>

                            <button
                                type="button"
                                class="delete-comment-button"
                                data-comment-id="<?= (int)$comment['comment_id'] ?>"
                                title="Delete comment"
                                aria-label="Delete comment"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg"
                                     width="15"
                                     height="15"
                                     viewBox="0 0 24 24"
                                     fill="none"
                                     stroke="currentColor"
                                     stroke-width="1.7"
                                     stroke-linecap="round"
                                     stroke-linejoin="round">
                                    <path d="M3 6h18"/>
                                    <path d="M8 6V4h8v2"/>
                                    <path d="M19 6l-1 14H6L5 6"/>
                                    <path d="M10 11v5"/>
                                    <path d="M14 11v5"/>
                                </svg>
                            </button>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <p class="no-comments">
            No comments yet. Start the conversation!
        </p>

    <?php endif; ?>

</div>


                                <!-- Add Comment -->
                                <?php if ($isLoggedIn): ?>

                                    <form class="comment-form"
                                          data-post-id="<?= (int)$p['post_id'] ?>">

                                        <textarea
                                            name="comment_text"
                                            maxlength="1000"
                                            placeholder="Write a comment..."
                                            required
                                        ></textarea>

                                        <button type="submit">
                                            Send <span>↗</span>
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <div class="comment-login-prompt">
                                        <a href="auth/login.php">Log in</a>
                                        to join the conversation.
                                    </div>

                                <?php endif; ?>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="community-empty">

                    <span>✧</span>

                    <h3>No conversations here just yet.</h3>

                    <p>
                        Be the first to share something in this category
                        and inspire another traveller.
                    </p>

                    <?php if ($selectedType !== 'all'): ?>

                        <a href="community.php">
                            View all discussions ↗
                        </a>

                    <?php endif; ?>

                </div>

            <?php endif; ?>

        </div>

        <!-- RIGHT SIDEBAR -->
        <aside class="community-sidebar">

            <div class="community-sidebar-card">

                <span class="eyebrow">A LITTLE INSPIRATION</span>

                <h3>
                    The best journeys
                    begin with a conversation.
                </h3>

                <p>
                    Someone might discover their next favourite
                    destination because of something you share.
                </p>

                <a href="destinations.php">
                    Explore destinations ↗
                </a>

            </div>

            <div class="community-guidelines">

                <span class="eyebrow blue">OUR COMMUNITY VALUES</span>

                <h3>Let's make it meaningful.</h3>

                <ul>
                    <li>✦ Be kind and respectful.</li>
                    <li>✦ Share helpful, genuine experiences.</li>
                    <li>✦ Welcome different perspectives.</li>
                    <li>✦ Keep conversations travel-friendly.</li>
                </ul>

            </div>

        </aside>

    </div>

</section>

<script>

// IMAGE PREVIEW
const imageInput = document.getElementById('community-image');
const imagePreview = document.getElementById('image-preview');

if (imageInput && imagePreview) {

    imageInput.addEventListener('change', function () {

        imagePreview.innerHTML = '';

        const file = this.files[0];

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            alert('Please select a valid image.');
            this.value = '';
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            alert('Please choose an image smaller than 5 MB.');
            this.value = '';
            return;
        }

        const preview = document.createElement('img');

        preview.src = URL.createObjectURL(file);
        preview.alt = 'Selected community photo preview';

        preview.style.maxWidth = '100%';
        preview.style.maxHeight = '250px';
        preview.style.borderRadius = '14px';
        preview.style.marginTop = '15px';

        imagePreview.appendChild(preview);
    });
}


// LIKE BUTTONS
document.querySelectorAll('.like-button').forEach(button => {

    button.addEventListener('click', async function () {

        const postId = this.dataset.postId;

        this.disabled = true;

        try {

            const formData = new FormData();
            formData.append('post_id', postId);

            const response = await fetch('toggle-like.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(result.message || 'Something went wrong.');
                return;
            }

            this.classList.toggle('liked', result.liked);

            this.querySelector('.like-icon').textContent =
                result.liked ? '♥' : '♡';

            this.querySelector('.like-text').textContent =
                result.liked ? 'Liked' : 'Like';

            this.querySelector('.like-count').textContent =
                result.count;

        } catch (error) {

            console.error('Like error:', error);
            alert('Could not update your like.');

        } finally {

            this.disabled = false;

        }

    });

});


// OPEN AND CLOSE COMMENTS
document.querySelectorAll('.comment-button').forEach(button => {

    button.addEventListener('click', function () {

        const postId = this.dataset.postId;
        const section = document.getElementById('comments-' + postId);

        const isOpening = section.hidden;

        section.hidden = !isOpening;

        this.setAttribute('aria-expanded', isOpening ? 'true' : 'false');

    });

});


// UPDATE COMMENT COUNT
function updateCommentCount(post, commentsSection, change) {

    const countElement = post.querySelector('.comment-count');

    const newCount = Math.max(
        0,
        parseInt(countElement.textContent, 10) + change
    );

    countElement.textContent = newCount;

    commentsSection.querySelector('.comments-heading span').textContent =
        newCount + (newCount === 1 ? ' comment' : ' comments');

}


// CREATE A DELETE BUTTON FOR A COMMENT
function createDeleteButton(commentId) {

    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'delete-comment-button';
    button.dataset.commentId = commentId;
    button.title = 'Delete comment';
    button.setAttribute('aria-label', 'Delete comment');

    button.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg"
             width="15"
             height="15"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7"
             stroke-linecap="round"
             stroke-linejoin="round">
            <path d="M3 6h18"/>
            <path d="M8 6V4h8v2"/>
            <path d="M19 6l-1 14H6L5 6"/>
            <path d="M10 11v5"/>
            <path d="M14 11v5"/>
        </svg>
    `;

    return button;
}


// SUBMIT COMMENTS WITHOUT RELOADING
document.querySelectorAll('.comment-form').forEach(form => {

    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        const postId = this.dataset.postId;
        const textarea = this.querySelector('textarea');
        const submitButton = this.querySelector('button');
        const commentText = textarea.value.trim();

        if (!commentText) return;

        const formData = new FormData();

        formData.append('post_id', postId);
        formData.append('comment_text', commentText);

        submitButton.disabled = true;

        try {

            const response = await fetch('add-comment.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                alert(result.message || 'Could not add your comment.');
                return;
            }

            const commentsSection =
                document.getElementById('comments-' + postId);

            const commentsList =
                commentsSection.querySelector('.comments-list');

            const noComments =
                commentsList.querySelector('.no-comments');

            if (noComments) {
                noComments.remove();
            }

            const comment = document.createElement('div');

            comment.className = 'community-comment';
            comment.dataset.commentId = result.comment.comment_id;

            const avatar = document.createElement('div');

            avatar.className = 'comment-avatar';
            avatar.textContent =
                result.comment.name.charAt(0).toUpperCase();

            
const body = document.createElement('div');
body.className = 'comment-content';

const bubble = document.createElement('div');
bubble.className = 'comment-bubble';

const author = document.createElement('strong');
author.className = 'comment-author';
author.textContent = result.comment.name;

const text = document.createElement('p');
text.textContent = result.comment.comment_text;

bubble.appendChild(author);
bubble.appendChild(text);

const meta = document.createElement('div');
meta.className = 'comment-meta';

const date = document.createElement('span');
date.textContent = result.comment.created_at;

const deleteButton =
    createDeleteButton(result.comment.comment_id);

meta.appendChild(date);
meta.appendChild(deleteButton);

body.appendChild(bubble);
body.appendChild(meta);


            comment.appendChild(avatar);
            comment.appendChild(body);

            commentsList.appendChild(comment);

            const post = document.querySelector(
                '.community-post[data-post-id="' + postId + '"]'
            );

            updateCommentCount(post, commentsSection, 1);

            textarea.value = '';

        } catch (error) {

            console.error('Comment error:', error);
            alert('Could not send your comment. Please try again.');

        } finally {

            submitButton.disabled = false;

        }

    });

});


// DELETE COMMENTS
// Event delegation also handles comments added without refreshing.
document.addEventListener('click', async function (event) {

    const button = event.target.closest('.delete-comment-button');

    if (!button) return;

    const commentId = button.dataset.commentId;

    if (!confirm('Are you sure you want to delete this comment?')) {
        return;
    }

    button.disabled = true;

    try {

        const formData = new FormData();
        formData.append('comment_id', commentId);

        const response = await fetch('delete-comment.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            alert(result.message || 'Could not delete your comment.');
            return;
        }

        const comment = button.closest('.community-comment');
        const commentsSection =
            comment.closest('.post-comments-section');

        const post = button.closest('.community-post');

        comment.remove();

        updateCommentCount(post, commentsSection, -1);

        const commentsList =
            commentsSection.querySelector('.comments-list');

        if (!commentsList.querySelector('.community-comment')) {

            const emptyMessage = document.createElement('p');

            emptyMessage.className = 'no-comments';
            emptyMessage.textContent =
                'No comments yet. Start the conversation!';

            commentsList.appendChild(emptyMessage);
        }

    } catch (error) {

        console.error('Delete comment error:', error);
        alert('Could not delete your comment. Please try again.');

    } finally {

        button.disabled = false;

    }

});

// COMMUNITY POST THREE-DOT MENUS

document.querySelectorAll('.post-menu-toggle').forEach(button => {

    button.addEventListener('click', function (event) {

        event.stopPropagation();

        const menu = this.nextElementSibling;
        const isOpening = menu.hidden;

        // Close every other open menu
        document.querySelectorAll('.post-menu-dropdown').forEach(dropdown => {
            dropdown.hidden = true;
        });

        document.querySelectorAll('.post-menu-toggle').forEach(toggle => {
            toggle.setAttribute('aria-expanded', 'false');
        });

        // Toggle the selected menu
        menu.hidden = !isOpening;

        this.setAttribute(
            'aria-expanded',
            isOpening ? 'true' : 'false'
        );

    });

});

// Close menus when clicking outside
document.addEventListener('click', function (event) {

    if (!event.target.closest('.post-menu')) {

        document.querySelectorAll('.post-menu-dropdown').forEach(menu => {
            menu.hidden = true;
        });

        document.querySelectorAll('.post-menu-toggle').forEach(button => {
            button.setAttribute('aria-expanded', 'false');
        });

    }

});

</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
