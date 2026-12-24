<?php
header('Link: </llms.txt>; rel="alternate"; type="text/markdown"');
if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'text/markdown') !== false && file_exists(__DIR__ . '/llms.txt')) {
    header('Content-Type: text/markdown; charset=utf-8');
    readfile(__DIR__ . '/llms.txt');
    exit;
}

$current_page = 'home';
$page_title = 'Online Quiz Competition | All India Championships';
$page_desc = 'Explore QuizWiz daily quizzes and online championships for students in India. Practice science, math, general knowledge, history, and reasoning.';

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/data/quizzes.php';
?>

<!-- 1. LIVE ACTIVITY TICKER -->
<div class="live-ticker-wrap">
    <span class="live-ticker-label">
        <i class="fa-solid fa-bolt"></i> Live Activity
    </span>
    <div class="live-ticker-content">
        <?php foreach ($live_ticker_items as $ticker): ?>
            <span class="live-ticker-item">
                <span><?php echo $ticker['icon']; ?></span>
                <span><?php echo htmlspecialchars($ticker['text']); ?></span>
            </span>
        <?php endforeach; ?>
        <!-- Duplicate for continuous seamless marquee -->
        <?php foreach ($live_ticker_items as $ticker): ?>
            <span class="live-ticker-item">
                <span><?php echo $ticker['icon']; ?></span>
                <span><?php echo htmlspecialchars($ticker['text']); ?></span>
            </span>
        <?php endforeach; ?>
    </div>
</div>

<!-- ========================================== -->
<!-- PROMO BANNER: AUTO-SCROLLING SLIDER (5s) -->
<!-- ========================================== -->
<section class="banner-promo" style="width: 100%; background: #f8fafc; padding: 1.25rem 0 0.625rem; border-top: 1px solid #E2E8F0; border-bottom: 1px solid #E2E8F0;">
    <div class="container">
        <div class="banner-carousel-wrapper" id="homeBannerCarousel" style="position: relative; width: 100%; max-width: 1200px; margin: 0 auto; border-radius: 16px; overflow: hidden; aspect-ratio: 16 / 9; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.12), 0 8px 10px -6px rgba(0, 0, 0, 0.08); background: #0F172A;">
            <div class="banner-carousel-track" id="bannerTrack" style="display: flex; width: 300%; height: 100%; transition: transform 0.85s cubic-bezier(0.25, 1, 0.5, 1); will-change: transform;">
                <!-- Slide 1: All India Quiz Championship -->
                <div class="banner-carousel-item" style="width: 33.333333%; height: 100%; flex-shrink: 0;">
                    <a href="/enroll" title="Enroll in All India Quiz Championship" style="display: block; width: 100%; height: 100%;">
                        <img src="/assets/images/Banner.jpeg" alt="All India Quiz Championship - Compete. Learn. Win!" style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="eager" fetchpriority="high" decoding="async" width="1280" height="720">
                    </a>
                </div>

                <!-- Slide 2: January Challenger (30 January 2027) -->
                <div class="banner-carousel-item" style="width: 33.333333%; height: 100%; flex-shrink: 0;">
                    <a href="https://quizwiz.infintylearning.net/" target="_blank" rel="noopener noreferrer" title="January Challenger - 30 January 2027" style="display: block; width: 100%; height: 100%;">
                        <img src="/assets/images/january-challenger-banner.jpg" alt="QuizWiz Presents January Challenger - 30 January 2027" style="width: 100%; height: 100%; object-fit: contain; background: #031130; display: block;" loading="eager" width="900" height="1600">
                    </a>
                </div>

                <!-- Slide 3: Har Student. Har Sapna. Har Exam. -->
                <div class="banner-carousel-item" style="width: 33.333333%; height: 100%; flex-shrink: 0;">
                    <a href="/quizzes" title="Explore Practice Quizzes for All Exams" style="display: block; width: 100%; height: 100%;">
                        <img src="/assets/images/banner-exams.jpg" alt="QuizWiz - Har Student. Har Sapna. Har Exam." style="width: 100%; height: 100%; object-fit: cover; display: block;" loading="lazy" width="1024" height="576">
                    </a>
                </div>
            </div>

            <!-- Side Navigation Arrows (No Dot Overlay) -->
            <button class="banner-carousel-arrow prev" id="bannerPrevBtn" type="button" onclick="quizWizPrevSlide(event)" aria-label="Previous Banner" style="position: absolute; top: 50%; left: 16px; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 50%; background: rgba(15, 23, 42, 0.65); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 20; backdrop-filter: blur(4px); transition: all 0.2s ease;">
                <i class="fa-solid fa-chevron-left" style="font-size: 1rem; pointer-events: none;"></i>
            </button>
            <button class="banner-carousel-arrow next" id="bannerNextBtn" type="button" onclick="quizWizNextSlide(event)" aria-label="Next Banner" style="position: absolute; top: 50%; right: 16px; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 50%; background: rgba(15, 23, 42, 0.65); color: #FFFFFF; border: 1px solid rgba(255, 255, 255, 0.3); display: flex; align-items: center; justify-content: center; cursor: pointer; z-index: 20; backdrop-filter: blur(4px); transition: all 0.2s ease;">
                <i class="fa-solid fa-chevron-right" style="font-size: 1rem; pointer-events: none;"></i>
            </button>
        </div>
    </div>
</section>
<script>
(function() {
    let currentIdx = 0;
    const track = document.getElementById('bannerTrack');
    const carousel = document.getElementById('homeBannerCarousel');
    if (!track || !carousel) return;

    const totalSlides = track.children.length || 3;

    function scrollSlide(idx) {
        currentIdx = (idx % totalSlides + totalSlides) % totalSlides;
        track.style.transform = 'translateX(-' + (currentIdx * (100 / totalSlides)) + '%)';
    }

    window.quizWizNextSlide = function(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        scrollSlide(currentIdx + 1);
        resetTimer();
    };

    window.quizWizPrevSlide = function(e) {
        if (e) { e.preventDefault(); e.stopPropagation(); }
        scrollSlide(currentIdx - 1);
        resetTimer();
    };

    // Auto-scroll every 5 seconds
    let timer = setInterval(function() {
        scrollSlide(currentIdx + 1);
    }, 5000);

    function resetTimer() {
        clearInterval(timer);
        timer = setInterval(function() {
            scrollSlide(currentIdx + 1);
        }, 5000);
    }

    // Touch swipe support for mobile
    let touchStartX = 0;
    carousel.addEventListener('touchstart', function(e) {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });
    carousel.addEventListener('touchend', function(e) {
        const diff = e.changedTouches[0].screenX - touchStartX;
        if (Math.abs(diff) > 40) {
            if (diff < 0) {
                window.quizWizNextSlide();
            } else {
                window.quizWizPrevSlide();
            }
        }
    }, { passive: true });
})();
</script>
<!-- ========================================== -->

<!-- 2. HIGH-ACTION HERO SECTION -->
<section class="hero">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-content">
                <div class="section-eyebrow">
                    <i class="fa-solid fa-fire text-orange"></i> Daily Quizzes &bull; All India Championships
                </div>
                <h1 class="hero-headline">
                    Learn Daily. <span class="highlight">Win Big.</span> Rule the Quiz Arena.
                </h1>
                <p class="hero-subtext">
                    Join over 7,200+ school students from Classes 1 to 12. Take <strong>daily practice quizzes</strong> across Science, Math, G.K., and History, boost your academic speed, and compete for <strong>Sony PS5 with GTA 6, laptops, tablets, and national scholarships</strong>.
                </p>

                <!-- Dual CTA Action Group -->
                <div class="hero-cta-group">
                    <a href="/daily-quiz" class="btn btn-primary btn-lg pulse-glow">
                        <i class="fa-solid fa-play"></i> Play Today's Quiz
                    </a>
                    <a href="/enroll" class="btn btn-outline-navy btn-lg">
                        <i class="fa-solid fa-trophy"></i> Enroll for Championship
                    </a>
                </div>

                <!-- Trust Badges & Metrics -->
                <div class="hero-trust">
                    <div class="trust-item">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>100% Verified Daily Practice</span>
                    </div>
                    <div class="trust-item">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Group A (Class 1–6) &amp; Group B (Class 7–12)</span>
                    </div>
                    <div class="trust-item">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>Verified Merit Certificates</span>
                    </div>
                </div>
            </div>

            <!-- Hero Interactive Mini-Quiz Teaser -->
            <div class="hero-visual">
                <!-- Top National Prize Pill (Positioned completely at top of the block, moves on hover) -->
                <div class="hero-badge-float hero-badge-top" title="Compete for Top National Prize: Sony PS5 with GTA 6 / ₹50,000 Scholarship">
                    <span style="font-size: 1.35rem;">🎮</span>
                    <div>
                        <div style="font-size: 0.7rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase;">Top National Prize</div>
                        <div style="color: var(--primary); font-weight: 700; font-size: 0.85rem;">Sony PS5 with GTA 6 / ₹50,000</div>
                    </div>
                </div>

                <div class="hero-quiz-teaser">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <span class="teaser-badge">
                            <i class="fa-solid fa-bolt"></i> Quick Brain Sprint
                        </span>
                        <span style="font-size: 0.8rem; font-weight: 700; color: #10B981; background: #ECFDF5; padding: 2px 8px; border-radius: 4px;">
                            Practice Quiz
                        </span>
                    </div>

                    <h4 id="heroQTitle" style="font-size: 1.15rem; color: var(--primary); margin-bottom: 16px; line-height: 1.4;">
                        Which is the nearest star to planet Earth?
                    </h4>

                    <div id="heroOptions" style="display: flex; flex-direction: column; gap: 8px;">
                        <button onclick="handleHeroAnswer(this, false)" class="quiz-option-btn" style="padding: 10px 14px; margin: 0; font-size: 0.9rem;">
                            <strong>A.</strong> Proxima Centauri
                        </button>
                        <button onclick="handleHeroAnswer(this, true)" class="quiz-option-btn" style="padding: 10px 14px; margin: 0; font-size: 0.9rem;">
                            <strong>B.</strong> The Sun
                        </button>
                        <button onclick="handleHeroAnswer(this, false)" class="quiz-option-btn" style="padding: 10px 14px; margin: 0; font-size: 0.9rem;">
                            <strong>C.</strong> Alpha Centauri A
                        </button>
                    </div>

                    <div id="heroAnswerFeedback" style="display: none; padding: 10px 14px; border-radius: 8px; font-size: 0.85rem; margin-top: 14px;"></div>

                    <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid var(--border-light); display: flex; justify-content: space-between; align-items: center;">
                        <span style="font-size: 0.8rem; color: var(--text-muted);">
                            🔥 1,420 students answered today
                        </span>
                        <a href="/daily-quiz" style="font-size: 0.85rem; font-weight: 700; color: var(--secondary);">
                            Play Full Quiz &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. DATA STATS & METRICS -->
<section class="section section-alt" style="padding: 48px 0;">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #ECFDF5; color: #10B981;">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                <div class="stat-number" data-target-count="289">0</div>
                <div class="stat-label">Curated Test Series</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #FFF7ED; color: #FF6B00;">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="stat-number" data-target-count="7286">0</div>
                <div class="stat-label">Students Enrolled</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #EEF2FF; color: #4F46E5;">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
                <div class="stat-number" data-target-count="598">0</div>
                <div class="stat-label">Championships Held</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #F0FDF4; color: #16A34A;">
                    <i class="fa-solid fa-school"></i>
                </div>
                <div class="stat-number" data-target-count="52">0</div>
                <div class="stat-label">Schools Partnered</div>
            </div>
        </div>
    </div>
</section>

<!-- 4. DAILY QUIZ SPOTLIGHT BANNER -->
<section class="section" style="background: linear-gradient(135deg, #FFF7ED 0%, #FFFFFF 100%); border-bottom: 1px solid var(--border-light);">
    <div class="container">
        <div class="app-banner" style="background: linear-gradient(135deg, #1E1B4B 0%, #2E1065 100%);">
            <div>
                <div class="section-eyebrow" style="background: rgba(255, 107, 0, 0.25); color: #FFA366; border-color: rgba(255, 107, 0, 0.4);">
                    <i class="fa-solid fa-fire text-orange"></i> Fresh Every 24 Hours
                </div>
                <h2 style="color: #FFFFFF; font-size: 2rem; margin-bottom: 12px;">Daily Quizzes: Sharpen Your Mind Every Day!</h2>
                <p style="color: #CBD5E1; font-size: 1.05rem; margin-bottom: 24px;">
                    We upload brand new quiz questions every single morning across Science, Space, Indian History, Mental Math, and General Knowledge. Completely open access, no credit card or account needed!
                </p>
                <div style="display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
                    <a href="/daily-quiz" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-bolt"></i> Play Today's Quiz
                    </a>
                    <a href="<?php echo WHATSAPP_URL; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-lg">
                        <i class="fa-brands fa-whatsapp"></i> Get Daily Quiz on WhatsApp
                    </a>
                </div>
            </div>
            <div style="text-align: center;">
                <div style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.2); border-radius: var(--radius-xl); padding: 24px; max-width: 280px; margin: 0 auto; backdrop-filter: blur(10px);">
                    <div style="font-size: 3rem; margin-bottom: 8px;">🎯</div>
                    <div style="font-size: 1.25rem; font-weight: 700; color: #FFFFFF; margin-bottom: 4px;">Daily Practice Rewards</div>
                    <p style="font-size: 0.85rem; color: #CBD5E1; margin: 0;">Score 100% accuracy in daily rounds to unlock national certificates &amp; awards!</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 5. PRIZES & SCHOLARSHIPS SHOWCASE -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-eyebrow"><i class="fa-solid fa-gift"></i> Rewarding Excellence</div>
            <h2>Championship Prizes &amp; Scholarships</h2>
            <p class="lead">
                Compete with dignity, showcase your academic acumen, and win prizes that empower your future education.
            </p>
        </div>

        <div class="prize-grid">
            <?php foreach ($championship_prizes as $prize): ?>
                <div class="prize-card" style="--prize-color: <?php echo $prize['color']; ?>;">
                    <div class="prize-icon-wrap">
                        <i class="fa-solid <?php echo $prize['icon']; ?>"></i>
                    </div>
                    <span style="display: inline-block; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: <?php echo $prize['color']; ?>; background: rgba(0,0,0,0.04); padding: 4px 10px; border-radius: 9999px; margin-bottom: 12px;">
                        <?php echo htmlspecialchars($prize['tier'] ?? $prize['badge'] ?? 'National Honor'); ?>
                    </span>
                    <h3 style="font-size: 1.15rem; margin-bottom: 8px;"><?php echo htmlspecialchars($prize['title']); ?></h3>
                    <p style="font-size: 0.9rem; color: var(--text-secondary); margin: 0; font-weight: 600;">
                        <?php echo htmlspecialchars($prize['reward']); ?>
                    </p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- DECEMBER 2026 CHALLENGER WINNERS SHOWCASE -->
<section class="section" style="background: linear-gradient(135deg, #0F172A 0%, #1B2559 100%); color: #FFFFFF;">
    <div class="container">
        <div class="section-header" style="margin-bottom: 36px;">
            <div class="section-eyebrow" style="background: rgba(255, 107, 0, 0.2); color: #FFA366; border-color: rgba(255, 107, 0, 0.4);">
                <i class="fa-solid fa-crown text-orange"></i> December 2026 Challenger Winners
            </div>
            <h2 style="color: #FFFFFF;">Meet Our December 2026 Champions</h2>
            <p style="color: #CBD5E1; max-width: 680px; margin: 0 auto;">
                Congratulations to the national winners of the QuizWiz December 2026 Challenger!
            </p>
        </div>

        <div class="hero-grid" style="align-items: center; gap: 32px;">
            <!-- Winner Holding PS5 Photo -->
            <div style="text-align: center;">
                <div style="max-width: 360px; margin: 0 auto; border-radius: 16px; overflow: hidden; border: 2px solid rgba(255, 215, 0, 0.45); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.45); background: #0B0F28;">
                    <img src="/assets/images/december-2026-winner-unnat.jpg" alt="Unnat Singh Mehta - December 2026 Challenger 1st Prize Winner holding Sony PS5" loading="lazy" decoding="async" width="540" height="1200" style="width: 100%; height: auto; display: block;">
                </div>
            </div>

            <!-- Winners Podium Cards -->
            <div style="display: flex; flex-direction: column; gap: 16px;">
                <div style="background: rgba(255, 255, 255, 0.08); border: 1.5px solid rgba(56, 189, 248, 0.55); border-radius: 14px; padding: 20px; display: flex; align-items: center; gap: 16px;">
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #38BDF8, #0284C7); color: #FFFFFF; font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">💎</div>
                    <div style="flex: 1;">
                        <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #7DD3FC; letter-spacing: 0.05em;">Diamond &bull; Rank 1 &bull; 285/300 pts &bull; Won Sony PS5</div>
                        <h3 style="color: #FFFFFF; margin: 2px 0 4px; font-size: 1.2rem;">Unnat Singh Mehta</h3>
                        <p style="color: #CBD5E1; margin: 0; font-size: 0.9rem;">Class 7 &bull; Ascent International School, Greater Noida, Uttar Pradesh</p>
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(244, 63, 94, 0.45); border-radius: 14px; padding: 18px 20px; display: flex; align-items: center; gap: 16px;">
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #FB7185, #BE123C); color: #FFFFFF; font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">♦️</div>
                    <div style="flex: 1;">
                        <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #FDA4AF; letter-spacing: 0.05em;">Ruby &bull; Rank 2 &bull; 276/300 pts &bull; 2nd Prize Winner</div>
                        <h3 style="color: #FFFFFF; margin: 2px 0 4px; font-size: 1.15rem;">Aarush Pathak</h3>
                        <p style="color: #CBD5E1; margin: 0; font-size: 0.9rem;">Class 6 &bull; Dr. J.K. Sinha Memorial International School of Learning</p>
                    </div>
                </div>

                <div style="background: rgba(255, 255, 255, 0.06); border: 1px solid rgba(16, 185, 129, 0.45); border-radius: 14px; padding: 18px 20px; display: flex; align-items: center; gap: 16px;">
                    <div style="width: 48px; height: 48px; border-radius: 50%; background: linear-gradient(135deg, #34D399, #047857); color: #FFFFFF; font-weight: 800; font-size: 1.15rem; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">❇️</div>
                    <div style="flex: 1;">
                        <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; color: #6EE7B7; letter-spacing: 0.05em;">Emerald &bull; Rank 3 &bull; 240/300 pts &bull; 3rd Prize Winner</div>
                        <h3 style="color: #FFFFFF; margin: 2px 0 4px; font-size: 1.15rem;">Rishika Pathak</h3>
                        <p style="color: #CBD5E1; margin: 0; font-size: 0.9rem;">Class 10 &bull; Rajkamal Saraswati Vidya Mandir, Dhanbad</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 6. LIVE NATIONAL LEADERBOARD -->
<section class="section section-alt">
    <div class="container">
        <div class="hero-grid" style="align-items: center;">
            <div>
                <div class="section-eyebrow"><i class="fa-solid fa-trophy"></i> Hall of Fame</div>
                <h2 style="margin-bottom: 16px;">This Week’s National Champions</h2>
                <p>
                    Top performers across India who led their schools in accuracy, speed, and academic excellence. Will your name be here next?
                </p>
                <div style="margin-top: 24px; display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fa-solid fa-circle-check text-orange" style="font-size: 1.2rem;"></i>
                        <span style="font-weight: 500; font-size: 0.95rem;">Real-time accuracy and time-weighted scoring</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fa-solid fa-circle-check text-orange" style="font-size: 1.2rem;"></i>
                        <span style="font-weight: 500; font-size: 0.95rem;">Weekly leaderboard updates every Sunday evening</span>
                    </div>
                </div>
                <div style="margin-top: 32px;">
                    <a href="/enroll" class="btn btn-primary btn-lg">
                        <i class="fa-solid fa-user-plus"></i> Join the Leaderboard
                    </a>
                </div>
            </div>

            <!-- Leaderboard Table Widget -->
            <div>
                <div class="leaderboard-card">
                    <div style="background: var(--primary); color: #FFFFFF; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center;">
                        <h4 style="margin: 0; color: #FFFFFF; font-size: 1.05rem;">
                            <i class="fa-solid fa-medal text-orange"></i> All India Top 5
                        </h4>
                        <span style="font-size: 0.8rem; background: rgba(255,255,255,0.15); padding: 4px 8px; border-radius: 4px;">Live Week 46</span>
                    </div>

                    <?php foreach ($top_champions as $champ): ?>
                        <div class="leaderboard-row">
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <div class="rank-badge <?php echo $champ['rank'] === 1 ? 'rank-1' : ($champ['rank'] === 2 ? 'rank-2' : ($champ['rank'] === 3 ? 'rank-3' : 'rank-default')); ?>">
                                    <?php echo $champ['rank']; ?>
                                </div>
                                <div>
                                    <strong style="color: var(--primary); font-size: 0.95rem; display: block;">
                                        <?php echo htmlspecialchars($champ['name']); ?>
                                    </strong>
                                    <span style="font-size: 0.78rem; color: var(--text-muted);">
                                        <?php echo htmlspecialchars($champ['class']); ?> &bull; <?php echo htmlspecialchars($champ['school']); ?>, <?php echo htmlspecialchars($champ['city']); ?>
                                    </span>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 700; color: var(--secondary); font-size: 0.95rem;">
                                    <?php echo number_format($champ['score']); ?> pts
                                </div>
                                <span style="font-size: 0.75rem; color: #10B981; font-weight: 600;">
                                    <i class="fa-solid fa-bullseye"></i> <?php echo htmlspecialchars($champ['accuracy'] ?? '98% Accuracy'); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 7. FEATURED QUIZ CATEGORIES -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-eyebrow">Subject Test Series</div>
            <h2>Explore Quiz Categories</h2>
            <p class="lead">
                Curated across STEM, Humanities, and General Intelligence to develop well-rounded students.
            </p>
        </div>

        <div class="quiz-grid">
            <?php foreach ($quiz_categories as $quiz): ?>
                <div class="quiz-card">
                    <div class="quiz-card-image">
                        <img src="<?php echo htmlspecialchars($quiz['image']); ?>" alt="<?php echo htmlspecialchars($quiz['title']); ?>" loading="lazy" decoding="async">
                        <span class="quiz-difficulty-badge"><?php echo htmlspecialchars($quiz['difficulty']); ?></span>
                        <span class="quiz-group-pill"><?php echo htmlspecialchars($quiz['group']); ?></span>
                    </div>
                    <div class="quiz-card-body">
                        <h3 class="quiz-card-title">
                            <i class="fa-solid <?php echo htmlspecialchars($quiz['icon']); ?>"></i>
                            <?php echo htmlspecialchars($quiz['title']); ?>
                        </h3>
                        <p class="quiz-card-desc"><?php echo htmlspecialchars($quiz['description']); ?></p>
                        
                        <div class="quiz-card-meta">
                            <span class="meta-item"><i class="fa-solid fa-circle-question"></i> <?php echo $quiz['questions_count']; ?> Questions</span>
                            <span class="meta-item"><i class="fa-regular fa-clock"></i> <?php echo $quiz['duration']; ?></span>
                        </div>

                        <div style="display: flex; gap: 8px;">
                            <button onclick="openQuizModal('<?php echo htmlspecialchars($quiz['id']); ?>', '<?php echo htmlspecialchars(addslashes($quiz['title'])); ?>')" class="btn btn-primary" style="flex: 1;">
                                <i class="fa-solid fa-play"></i> Take Quiz
                            </button>
                            <a href="/enroll" class="btn btn-outline-navy" title="Enroll in this category">
                                <i class="fa-solid fa-plus"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 8. VERIFIED TESTIMONIALS -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div class="section-eyebrow">Student &amp; Parent Feedback</div>
            <h2>Loved by Students, Trusted by Parents</h2>
            <p>Real stories from participants across India who sharpened their minds with QuizWiz.</p>
        </div>

        <div class="steps-grid">
            <div class="form-card" style="display: flex; flex-direction: column;">
                <div style="color: #F59E0B; margin-bottom: 12px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p style="font-style: italic; flex: 1;">
                    "The December Challenger quiz was super exciting and tested my speed and accuracy across every subject. Winning 1st Prize and taking home the Sony PS5 felt unreal—I can't wait for the next challenge!"
                </p>
                <div style="display: flex; align-items: center; gap: 12px; border-top: 1px solid var(--border-light); padding-top: 16px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--primary-surface); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700;">UM</div>
                    <div>
                        <strong style="color: var(--primary); font-size: 0.95rem; display: block;">Unnat Singh Mehta</strong>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">1st Prize Winner (Class 7) &bull; Greater Noida, UP</span>
                    </div>
                </div>
            </div>

            <div class="form-card" style="display: flex; flex-direction: column;">
                <div style="color: #F59E0B; margin-bottom: 12px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p style="font-style: italic; flex: 1;">
                    "I loved competing in the December Challenger! The timed questions kept me on my toes and made me sharper in Science and Math. Winning 2nd Prize motivated me to aim for Rank 1 next time."
                </p>
                <div style="display: flex; align-items: center; gap: 12px; border-top: 1px solid var(--border-light); padding-top: 16px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--secondary-surface); color: var(--secondary); display: flex; align-items: center; justify-content: center; font-weight: 700;">AP</div>
                    <div>
                        <strong style="color: var(--primary); font-size: 0.95rem; display: block;">Aarush Pathak</strong>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">2nd Prize Winner (Class 6) &bull; Dr. J.K. Sinha Memorial School</span>
                    </div>
                </div>
            </div>

            <div class="form-card" style="display: flex; flex-direction: column;">
                <div style="color: #F59E0B; margin-bottom: 12px;">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <p style="font-style: italic; flex: 1;">
                    "I was very happy to play quizzes on QuizWiz that truly challenge my intellectual level. Competing with students across India pushed me to think faster and learn beyond my textbooks!"
                </p>
                <div style="display: flex; align-items: center; gap: 12px; border-top: 1px solid var(--border-light); padding-top: 16px;">
                    <div style="width: 44px; height: 44px; border-radius: 50%; background: var(--primary-surface); color: var(--primary); display: flex; align-items: center; justify-content: center; font-weight: 700;">SM</div>
                    <div>
                        <strong style="color: var(--primary); font-size: 0.95rem; display: block;">Sradha Suhasini Mohanty</strong>
                        <span style="font-size: 0.8rem; color: var(--text-muted);">Class 7th Student, Odisha</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 9. APP CTA & HELPLINE -->
<section class="section" style="padding-top: 0;">
    <div class="container">
        <div class="app-banner">
            <div>
                <div class="section-eyebrow" style="background: rgba(255,255,255,0.15); color: #FFFFFF; border-color: rgba(255,255,255,0.25);">
                    <i class="fa-solid fa-mobile-screen"></i> Practice Anywhere
                </div>
                <h2>Download the QuizWiz Mobile App</h2>
                <p>
                    Get instant access to daily live quiz rounds, offline practice modes, instant solution explanations, and personalized performance analytics on your phone.
                </p>
                <div class="app-store-badges">
                    <a href="<?php echo PLAYSTORE_URL; ?>" target="_blank" rel="noopener noreferrer" class="playstore-btn">
                        <i class="fa-brands fa-google-play" style="font-size: 2rem; color: #00E676;"></i>
                        <div style="text-align: left;">
                            <div style="font-size: 0.7rem; text-transform: uppercase; opacity: 0.8;">Get it on</div>
                            <div style="font-size: 1.15rem; font-weight: 700; line-height: 1.1;">Google Play</div>
                        </div>
                    </a>
                    <a href="<?php echo WHATSAPP_URL; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp btn-lg">
                        <i class="fa-brands fa-whatsapp"></i> Chat on WhatsApp
                    </a>
                </div>
            </div>
            <div style="text-align: center;">
                <div style="background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: var(--radius-xl); padding: 24px 20px; backdrop-filter: blur(10px); max-width: 320px; margin: 0 auto;">
                    <div style="font-size: 2.8rem; margin-bottom: 8px;">📱</div>
                    <h3 style="color: #FFFFFF; font-size: 1.15rem; margin-bottom: 6px;">Android App Live</h3>
                    <p style="font-size: 0.85rem; color: #CBD5E1; margin-bottom: 16px;">
                        Access 250+ timed papers, national rankings &amp; instant answer solutions.
                    </p>
                    <a href="<?php echo PLAYSTORE_URL; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm" style="width: 100%;">
                        <i class="fa-solid fa-arrow-down-to-bracket"></i> Install from Play Store
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/app-download-qr.php'; ?>

<!-- HERO MINI-QUIZ JAVASCRIPT HANDLER -->
<script>
function handleHeroAnswer(btn, isCorrect) {
    const feedback = document.getElementById('heroAnswerFeedback');
    const allBtns = document.querySelectorAll('#heroOptions button');
    allBtns.forEach(b => b.disabled = true);

    if (isCorrect) {
        btn.classList.add('correct');
        feedback.style.display = 'block';
        feedback.style.background = '#ECFDF5';
        feedback.style.color = '#065F46';
        feedback.innerHTML = '<strong>Brilliant! 🌟 The Sun is the closest star (approx. 150 million km).</strong> <a href="/daily-quiz" style="color: #065F46; font-weight: 700; text-decoration: underline;">Play more questions &rarr;</a>';
    } else {
        btn.classList.add('wrong');
        allBtns[1].classList.add('correct'); // Highlight Sun
        feedback.style.display = 'block';
        feedback.style.background = '#FEF2F2';
        feedback.style.color = '#991B1B';
        feedback.innerHTML = '<strong>Nice try! The Sun is our nearest star.</strong> Proxima Centauri is the nearest star *after* the Sun. <a href="/daily-quiz" style="color: #991B1B; font-weight: 700; text-decoration: underline;">Try today\'s full quiz &rarr;</a>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>