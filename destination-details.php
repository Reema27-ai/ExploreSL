
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT d.*, c.category_name
     FROM destinations d
     LEFT JOIN categories c ON d.category_id = c.category_id
     WHERE d.destination_id = ?'
);

$st->execute([$id]);
$d = $st->fetch();

if (!$d) {
    http_response_code(404);
    exit('Destination not found.');
}

$pageTitle = $d['name'];

$isSaved = false;

if (is_logged_in()) {
    $savedCheck = $pdo->prepare(
        'SELECT 1 FROM saved_destinations
         WHERE user_id = ? AND destination_id = ?
         LIMIT 1'
    );

    $savedCheck->execute([
        $_SESSION['user_id'],
        $id
    ]);

    $isSaved = (bool) $savedCheck->fetchColumn();
}

// Fetch gallery images for this destination
$galleryStmt = $pdo->prepare(
    'SELECT * FROM destination_images
     WHERE destination_id = ?
     ORDER BY display_order ASC, image_id ASC'
);

$galleryStmt->execute([$id]);
$galleryImages = $galleryStmt->fetchAll();

// Google Maps fallback if no saved map link exists.
$mapQuery = !empty($d['full_address'])
    ? $d['full_address']
    : $d['name'] . ', Sierra Leone';

$mapsUrl = !empty($d['map_link'])
    ? $d['map_link']
    : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQuery);

// Prepare WhatsApp number.
$whatsappNumber = !empty($d['whatsapp_number'])
    ? preg_replace('/\D/', '', $d['whatsapp_number'])
    : '';

require __DIR__ . '/includes/header.php';
?>

<!-- DESTINATION HERO -->
<section class="detail-hero"
    style="background-image:
    linear-gradient(90deg, rgba(5,27,42,.78), rgba(5,27,42,.12)),
    url('<?= e($d['image'] ?: 'assets/images/coast.svg') ?>')">

    <div>
        <span class="eyebrow">
            <?= e($d['category_name'] ?? 'DESTINATION') ?>
            · <?= e($d['district'] ?? 'SIERRA LEONE') ?>
        </span>

        <h1><?= e($d['name']) ?></h1>

<?php if (is_logged_in()): ?>

    <form action="save-destination.php" method="post"
          class="destination-save-form">

        <input type="hidden" name="destination_id"
               value="<?= (int)$id ?>">

        <button type="submit" class="destination-save-btn"
                <?= $isSaved ? 'disabled' : '' ?>>

            <?php if ($isSaved): ?>
                <i class="fa-solid fa-bookmark"></i>
                Saved to your wishlist
            <?php else: ?>
                <i class="fa-regular fa-bookmark"></i>
                Save to my wishlist
            <?php endif; ?>

        </button>

    </form>

<?php else: ?>

    <a href="auth/login.php" class="destination-save-btn">
        <i class="fa-regular fa-bookmark"></i>
        Sign in to save this place
    </a>

<?php endif; ?>

    </div>
</section>


<!-- DESTINATION INFORMATION -->
<section class="section detail-layout">

    <article class="detail-article">

    <span class="eyebrow blue">ABOUT THIS PLACE</span>

    <h2>Make room for <em>discovery.</em></h2>

    <p><?= nl2br(e($d['description'])) ?></p>


    <!-- DESTINATION PHOTO GALLERY GOES HERE -->


    <!-- DESTINATION VIDEO -->
<?php if (!empty($d['youtube_url'])): ?>

    <section class="destination-video-section">

        <div class="video-heading">
            <span class="eyebrow blue">WATCH & DISCOVER</span>

            <h2>See it before <em>you go.</em></h2>

            <p>
                Take a closer look at
                <?= e($d['name']) ?> before planning your visit.
            </p>
        </div>

        <div class="destination-video">
            <iframe
                src="<?= e(youtube_embed($d['youtube_url'])) ?>"
                title="<?= e($d['name']) ?> video"
                frameborder="0"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                referrerpolicy="strict-origin-when-cross-origin"
                allowfullscreen>
            </iframe>
        </div>

    </section>

<?php endif; ?>

</article>


    <!-- VISITOR INFORMATION CARD -->
    <aside class="contact-card visit-card">

        <div class="visit-card-heading">
            <span class="eyebrow blue">YOUR TRAVEL COMPANION</span>
            <h3>Plan your visit<span>.</span></h3>
            <p>Everything you need to know before exploring this destination.</p>
        </div>


        <!-- LOCATION -->
        <?php if (!empty($d['full_address'])): ?>

            <div class="visit-info-block">

                <div class="visit-icon">
                    <i class="fa-solid fa-location-dot"></i>
                </div>

                <div class="visit-info-content">
                    <span class="visit-label">LOCATION</span>

                    <p id="destinationAddress">
                        <?= e($d['full_address']) ?>
                    </p>

                    <button type="button"
                        class="copy-address-btn"
                        onclick="copyDestinationAddress()">
                        <i class="fa-regular fa-copy"></i>
                        <span id="copyAddressText">Copy address</span>
                    </button>
                </div>

            </div>

        <?php endif; ?>


        <!-- DISTRICT -->
        <?php if (!empty($d['district'])): ?>

            <div class="visit-info-block">

                <div class="visit-icon">
                    <i class="fa-solid fa-map"></i>
                </div>

                <div class="visit-info-content">
                    <span class="visit-label">DISTRICT / AREA</span>
                    <p><?= e($d['district']) ?></p>
                </div>

            </div>

        <?php endif; ?>


        <!-- OPENING HOURS -->
        <?php if (!empty($d['opening_hours'])): ?>

            <div class="visit-feature-card hours-feature">

                <div class="feature-card-top">
                    <div class="feature-icon">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7v5l3.5 2" />
    </svg>
</div>

                    <span class="feature-tag">VISIT INFORMATION</span>
                </div>

                <h4>Opening Hours</h4>

                <p class="feature-description">
                    Know when to plan your visit.
                </p>

                <div class="hours-content">
                    <?= nl2br(e($d['opening_hours'])) ?>
                </div>

            </div>

        <?php endif; ?>


        <!-- HOW TO GET THERE -->
        <?php if (!empty($d['how_to_get_there'])): ?>

            <div class="visit-feature-card directions-feature">

                <div class="feature-card-top">
                    <div class="feature-icon">
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="6" cy="18" r="2.5" />
        <circle cx="18" cy="6" r="2.5" />
        <path d="M8.5 18h2a3 3 0 0 0 3-3v-6a3 3 0 0 1 3-3" />
    </svg>
</div>

                    <span class="feature-tag">TRAVEL GUIDE</span>
                </div>

                <h4>How to Get There</h4>

                <p class="feature-description">
                    Find your way to this destination.
                </p>

                <div class="directions-content">
                    <?= nl2br(e($d['how_to_get_there'])) ?>
                </div>

                <a href="<?= e($mapsUrl) ?>"
                   class="visit-action-btn directions-btn"
                   target="_blank"
                   rel="noopener">

                    <span>
                        <i class="fa-solid fa-diamond-turn-right"></i>
                        Get Directions
                    </span>

                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                </a>

            </div>

        <?php endif; ?>


        <!-- CONTACT DETAILS -->
        <?php if (
            !empty($d['contact_name']) ||
            !empty($d['phone']) ||
            !empty($d['email']) ||
            !empty($d['website']) ||
            !empty($d['social_media'])
        ): ?>

            <div class="visit-contact-section">

                <span class="visit-label">NEED MORE INFORMATION?</span>

                <h4>Contact details</h4>

                <?php if (!empty($d['contact_name'])): ?>
                    <p>
                        <i class="fa-solid fa-user"></i>
                        <?= e($d['contact_name']) ?>
                    </p>
                <?php endif; ?>

                <?php if (!empty($d['phone'])): ?>
                    <a href="tel:<?= e(preg_replace('/[^+0-9]/', '', $d['phone'])) ?>">
                        <i class="fa-solid fa-phone"></i>
                        <?= e($d['phone']) ?>
                    </a>
                <?php endif; ?>

                <?php if (!empty($d['email'])): ?>
                    <a href="mailto:<?= e($d['email']) ?>">
                        <i class="fa-regular fa-envelope"></i>
                        <?= e($d['email']) ?>
                    </a>
                <?php endif; ?>

                <?php if (!empty($d['website'])): ?>
                    <a href="<?= e($d['website']) ?>"
                       target="_blank"
                       rel="noopener">
                        <i class="fa-solid fa-globe"></i>
                        Visit website
                        <i class="fa-solid fa-arrow-up-right-from-square external-icon"></i>
                    </a>
                <?php endif; ?>

                <?php if (!empty($d['social_media'])): ?>
                    <p>
                        <i class="fa-solid fa-hashtag"></i>
                        <?= e($d['social_media']) ?>
                    </p>
                <?php endif; ?>

            </div>

        <?php endif; ?>


        <!-- MAIN MAP BUTTON -->
        <a href="<?= e($mapsUrl) ?>"
           class="visit-map-btn"
           target="_blank"
           rel="noopener">

            <i class="fa-solid fa-map-location-dot"></i>
            Explore on Google Maps
            <i class="fa-solid fa-arrow-up-right-from-square"></i>

        </a>


        <!-- WHATSAPP CONTACT BUTTON -->
        <?php if (!empty($whatsappNumber)): ?>

            <a href="https://wa.me/<?= e($whatsappNumber) ?>"
               class="visit-whatsapp-btn"
               target="_blank"
               rel="noopener">

                <svg viewBox="0 0 32 32" aria-hidden="true">
    <path fill="currentColor" d="M16.01 3C8.84 3 3 8.83 3 16c0 2.29.6 4.53 1.75 6.5L3 29l6.67-1.72A12.94 12.94 0 0 0 16 29c7.17 0 13-5.83 13-13S23.18 3 16.01 3zm0 23.82c-2.03 0-4.03-.55-5.76-1.6l-.41-.24-3.96 1.02 1.05-3.86-.27-.42A10.76 10.76 0 1 1 16.01 26.82z"/>
</svg>
                Chat with us on WhatsApp

            </a>

        <?php endif; ?>


        <div class="visit-card-note">
            <i class="fa-solid fa-circle-info"></i>
            <span>
                Please confirm opening hours, transport arrangements
                and contact details before travelling.
            </span>
        </div>

    </aside>

</section>


<!-- COPY ADDRESS FUNCTION -->
<script>
function copyDestinationAddress() {
    const addressElement = document.getElementById('destinationAddress');
    const buttonText = document.getElementById('copyAddressText');

    if (!addressElement || !buttonText) return;

    const address = addressElement.innerText.trim();

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(address)
            .then(() => {
                buttonText.textContent = 'Address copied!';
                setTimeout(() => {
                    buttonText.textContent = 'Copy address';
                }, 2000);
            })
            .catch(() => {
                buttonText.textContent = 'Unable to copy';
            });
    } else {
        const temp = document.createElement('textarea');
        temp.value = address;
        document.body.appendChild(temp);
        temp.select();

        try {
            document.execCommand('copy');
            buttonText.textContent = 'Address copied!';
        } catch (error) {
            buttonText.textContent = 'Unable to copy';
        }

        document.body.removeChild(temp);

        setTimeout(() => {
            buttonText.textContent = 'Copy address';
        }, 2000);
    }
}
</script>


<!-- DESTINATION PHOTO GALLERY -->

<?php if (!empty($galleryImages)): ?>

<section class="destination-gallery-section">

    <div class="gallery-heading">
        <span class="eyebrow blue">A CLOSER LOOK</span>

        <h2>Explore the <em>moments.</em></h2>

        <p>
            Take a glimpse of what awaits you at
            <?= e($d['name']) ?>.
        </p>
    </div>

    <div class="destination-gallery">

        <?php foreach ($galleryImages as $index => $photo): ?>

            <button
                type="button"
                class="gallery-photo gallery-photo-<?= $index === 0 ? 'featured' : 'small' ?>"
                onclick="openGallery(<?= (int)$index ?>)"
                aria-label="View gallery image <?= (int)$index + 1 ?>">

                <img
                    src="<?= e($photo['image_path']) ?>"
                    alt="<?= e($photo['caption'] ?: $d['name']) ?>"
                    loading="lazy">

                <?php if (!empty($photo['caption'])): ?>
                    <span class="gallery-photo-caption">
                        <?= e($photo['caption']) ?>
                    </span>
                <?php endif; ?>

                <span class="gallery-zoom">
                    <i class="fa-solid fa-expand"></i>
                </span>

            </button>

        <?php endforeach; ?>

    </div>

    <div class="gallery-footer">
        <span>
            <i class="fa-regular fa-images"></i>
            <?= count($galleryImages) ?> photographs
        </span>

        <span>Captured moments of Sierra Leone</span>
    </div>

</section>


<!-- GALLERY LIGHTBOX -->

<div class="gallery-lightbox" id="galleryLightbox">

    <button class="gallery-close"
        type="button"
        onclick="closeGallery()"
        aria-label="Close gallery">
        &times;
    </button>

    <button class="gallery-nav gallery-prev"
        type="button"
        onclick="changeGallery(-1)"
        aria-label="Previous image">
        &#10094;
    </button>

    <div class="gallery-lightbox-content">

        <img id="lightboxImage" src="" alt="Gallery photograph">

        <p id="lightboxCaption"></p>

        <span id="lightboxCounter"></span>

    </div>

    <button class="gallery-nav gallery-next"
        type="button"
        onclick="changeGallery(1)"
        aria-label="Next image">
        &#10095;
    </button>

</div>


<script>
const galleryPhotos = <?= json_encode(
    array_map(function ($photo) use ($d) {
        return [
            'src' => $photo['image_path'],
            'caption' => $photo['caption'] ?: $d['name']
        ];
    }, $galleryImages),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let currentGalleryIndex = 0;

function openGallery(index) {
    currentGalleryIndex = index;
    updateGallery();

    document.getElementById('galleryLightbox').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeGallery() {
    document.getElementById('galleryLightbox').classList.remove('active');
    document.body.style.overflow = '';
}

function changeGallery(direction) {
    currentGalleryIndex =
        (currentGalleryIndex + direction + galleryPhotos.length)
        % galleryPhotos.length;

    updateGallery();
}

function updateGallery() {
    const photo = galleryPhotos[currentGalleryIndex];

    document.getElementById('lightboxImage').src = photo.src;
    document.getElementById('lightboxCaption').textContent = photo.caption;

    document.getElementById('lightboxCounter').textContent =
        (currentGalleryIndex + 1) + ' / ' + galleryPhotos.length;
}

document.addEventListener('keydown', function(event) {
    const lightbox = document.getElementById('galleryLightbox');

    if (!lightbox || !lightbox.classList.contains('active')) return;

    if (event.key === 'Escape') closeGallery();
    if (event.key === 'ArrowRight') changeGallery(1);
    if (event.key === 'ArrowLeft') changeGallery(-1);
});
</script>

<?php endif; ?>


<!-- FLOATING WHATSAPP ICON -->
<?php if (!empty($whatsappNumber)): ?>

<a href="https://wa.me/<?= e($whatsappNumber) ?>"
   class="floating-whatsapp"
   target="_blank"
   rel="noopener"
   aria-label="Chat on WhatsApp"
   title="Chat on WhatsApp">

    <svg viewBox="0 0 32 32" aria-hidden="true">
        <path fill="currentColor" d="M16.01 3C8.84 3 3 8.83 3 16c0 2.29.6 4.53 1.75 6.5L3 29l6.67-1.72A12.94 12.94 0 0 0 16 29c7.17 0 13-5.83 13-13S23.18 3 16.01 3zm0 23.82c-2.03 0-4.03-.55-5.76-1.6l-.41-.24-3.96 1.02 1.05-3.86-.27-.42A10.76 10.76 0 1 1 16.01 26.82zm5.9-8.06c-.32-.16-1.91-.94-2.2-1.05-.3-.11-.52-.16-.74.16-.21.32-.84 1.05-1.03 1.27-.19.21-.38.24-.7.08-.32-.16-1.36-.5-2.6-1.59-.96-.86-1.6-1.92-1.79-2.24-.19-.32-.02-.49.14-.65.15-.14.32-.38.48-.56.16-.19.21-.32.32-.54.1-.21.05-.4-.03-.56-.08-.16-.74-1.78-1.01-2.44-.27-.64-.54-.55-.74-.56h-.64c-.22 0-.57.08-.86.4-.3.32-1.13 1.1-1.13 2.68s1.16 3.1 1.32 3.31c.16.22 2.28 3.49 5.53 4.89.77.33 1.37.53 1.84.68.77.24 1.47.21 2.03.13.62-.09 1.91-.78 2.18-1.53.27-.75.27-1.39.19-1.53-.08-.13-.29-.21-.61-.37z"/>
    </svg>

</a>

<?php endif; ?>


<?php require __DIR__ . '/includes/footer.php'; ?>
