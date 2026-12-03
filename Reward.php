<?php
$current_page = 'rewards';
$page_title = 'Exclusive Rewards | QuizWiz';
$page_desc = 'Explore Your Rewards and Exciting Gifts at QuizWiz, featuring the Sony PlayStation 5 (PS5) 1TB and Redmi 15A 5G.';

require_once __DIR__ . '/includes/header.php';
?>

<style>
    .reward-hero {
        background: linear-gradient(135deg, var(--primary) 0%, #10163A 100%);
        padding: 64px 0 56px;
        color: #FFFFFF;
        position: relative;
        overflow: hidden;
    }

    .reward-hero::before {
        content: '';
        position: absolute;
        top: -120px;
        right: -80px;
        width: 360px;
        height: 360px;
        background: radial-gradient(circle, rgba(255, 107, 0, 0.22) 0%, rgba(255, 107, 0, 0) 70%);
        pointer-events: none;
    }

    .reward-hero::after {
        content: '';
        position: absolute;
        bottom: -140px;
        left: -80px;
        width: 340px;
        height: 340px;
        background: radial-gradient(circle, rgba(59, 130, 246, 0.16) 0%, rgba(59, 130, 246, 0) 70%);
        pointer-events: none;
    }

    .reward-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 32px;
        align-items: stretch;
    }

    .reward-product-card {
        background: var(--bg-card);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-lg);
        overflow: hidden;
        display: flex;
        flex-direction: column;
        transition: transform var(--transition-smooth), box-shadow var(--transition-smooth);
        position: relative;
    }

    .reward-product-card:hover {
        transform: translateY(-6px);
        box-shadow: var(--shadow-card-hover);
    }

    .reward-product-card--ps5 {
        border-top: 5px solid var(--secondary);
    }

    .reward-product-card--redmi {
        border-top: 5px solid var(--primary);
    }

    .reward-card-stage {
        position: relative;
        height: 310px;
        padding: 28px 24px 20px;
        background: radial-gradient(circle at center, #FFFFFF 0%, #F1F5F9 100%);
        border-bottom: 1px solid var(--border-light);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .reward-card-stage img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: auto;
        object-fit: contain;
        border-radius: var(--radius-md);
        filter: drop-shadow(0 12px 24px rgba(15, 23, 42, 0.14));
        transition: transform var(--transition-smooth);
    }

    .reward-product-card:hover .reward-card-stage img {
        transform: scale(1.03);
    }

    .reward-badge {
        position: absolute;
        top: 16px;
        left: 16px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: var(--radius-full);
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        z-index: 2;
    }

    .reward-badge--grand {
        background: #FFF7ED;
        color: #C2410C;
        border: 1px solid #FDBA74;
    }

    .reward-badge--tech {
        background: #EEF2FF;
        color: var(--primary);
        border: 1px solid #C7D2FE;
    }

    .reward-card-body {
        padding: 28px;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .reward-category-label {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--secondary);
        margin-bottom: 6px;
    }

    .reward-product-title {
        font-size: 1.5rem;
        color: var(--primary);
        margin-bottom: 10px;
        line-height: 1.25;
    }

    .reward-product-subtitle {
        font-size: 0.95rem;
        color: var(--text-secondary);
        margin-bottom: 20px;
        line-height: 1.55;
    }

    .reward-specs-list {
        list-style: none;
        padding: 0;
        margin: 0 0 24px;
        display: grid;
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .reward-spec-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 14px;
        background: var(--bg-body);
        border: 1px solid var(--border-light);
        border-radius: var(--radius-md);
        font-size: 0.9rem;
        color: var(--text-primary);
        font-weight: 500;
    }

    .reward-spec-item i {
        width: 20px;
        text-align: center;
        color: var(--secondary);
        font-size: 0.95rem;
        flex-shrink: 0;
    }

    .reward-card-footer {
        margin-top: auto;
        padding-top: 8px;
    }

    @media (max-width: 640px) {
        .reward-hero {
            padding: 48px 0 42px;
        }

        .reward-card-stage {
            height: 250px;
            padding: 20px 16px 16px;
        }

        .reward-card-body {
            padding: 22px 20px;
        }
    }
</style>

<!-- EXCLUSIVE REWARDS HERO -->
<section class="reward-hero">
    <div class="container text-center" style="position: relative; z-index: 2;">
        <div class="section-eyebrow" style="background: rgba(255, 107, 0, 0.2); color: #FFA366; border-color: rgba(255, 107, 0, 0.4);">
            <i class="fa-solid fa-gift text-orange"></i> QuizWiz Rewards Showcase
        </div>
        <h1 style="color: #FFFFFF; margin-bottom: 14px; font-size: clamp(2.1rem, 4.2vw, 3.1rem);">
            Exclusive Rewards
        </h1>
        <p style="color: #CBD5E1; max-width: 680px; margin: 0 auto; font-size: 1.15rem; line-height: 1.6;">
            Explore Your Rewards and Exciting Gifts
        </p>
    </div>
</section>

<!-- REWARD PRODUCT CARDS SECTION -->
<section class="section">
    <div class="container">
        <div class="reward-grid">

            <!-- Reward 1: Sony PlayStation 5 (PS5) - 1TB -->
            <article class="reward-product-card reward-product-card--ps5">
                <div class="reward-card-stage">
                    <span class="reward-badge reward-badge--grand">
                        <i class="fa-solid fa-crown"></i> Reward 1
                    </span>
                    <img
                        src="/assets/images/ps5-reward.webp"
                        alt="Sony PlayStation 5 (PS5) 1TB Console Box"
                        loading="eager"
                        decoding="async"
                    >
                </div>

                <div class="reward-card-body">
                    <div class="reward-category-label">Next-Gen Gaming Console</div>
                    <h2 class="reward-product-title">Sony PlayStation 5 (PS5) – 1TB</h2>
                    <p class="reward-product-subtitle">
                        Experience lightning-fast loading, immersive next-generation gaming, and stunning 4K visuals with the official Sony PlayStation 5.
                    </p>

                    <ul class="reward-specs-list">
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-hard-drive"></i>
                            <span><strong>Storage:</strong> 1TB High-Speed SSD</span>
                        </li>
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-display"></i>
                            <span><strong>Display Output:</strong> 4K 120Hz &amp; HDR Support</span>
                        </li>
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-gamepad"></i>
                            <span><strong>Controller:</strong> DualSense Wireless Controller</span>
                        </li>
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span><strong>Warranty:</strong> Official 1 Year Sony Warranty</span>
                        </li>
                    </ul>

                    <div class="reward-card-footer">
                        <a href="/enroll" class="btn btn-primary btn-lg" style="width: 100%;">
                            <i class="fa-solid fa-trophy"></i> Participate to Win
                        </a>
                    </div>
                </div>
            </article>

            <!-- Reward 2: Redmi 15A 5G -->
            <article class="reward-product-card reward-product-card--redmi">
                <div class="reward-card-stage">
                    <span class="reward-badge reward-badge--tech">
                        <i class="fa-solid fa-mobile-screen-button"></i> Reward 2
                    </span>
                    <img
                        src="/assets/images/redmi-15a-reward.webp"
                        alt="Redmi 15A 5G 4GB RAM 128GB Storage Box"
                        loading="eager"
                        decoding="async"
                    >
                </div>

                <div class="reward-card-body">
                    <div class="reward-category-label">5G Smartphone</div>
                    <h2 class="reward-product-title">Redmi 15A 5G (4GB + 128GB)</h2>
                    <p class="reward-product-subtitle">
                        Built for everyday speed and long-lasting performance with 5G connectivity, AI dual camera, and a massive battery.
                    </p>

                    <ul class="reward-specs-list">
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-memory"></i>
                            <span><strong>Memory &amp; Storage:</strong> 4GB RAM + 128GB Storage (Black)</span>
                        </li>
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-signal"></i>
                            <span><strong>Connectivity:</strong> 5G Enabled</span>
                        </li>
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-camera"></i>
                            <span><strong>Camera:</strong> 32MP AI Dual Camera</span>
                        </li>
                        <li class="reward-spec-item">
                            <i class="fa-solid fa-battery-full"></i>
                            <span><strong>Battery:</strong> 6300mAh (typ) Mega Battery</span>
                        </li>
                    </ul>

                    <div class="reward-card-footer">
                        <a href="/enroll" class="btn btn-outline-navy btn-lg" style="width: 100%;">
                            <i class="fa-solid fa-trophy"></i> Participate to Win
                        </a>
                    </div>
                </div>
            </article>

        </div>

        <!-- Supporting Navigation Strip to Existing Pages -->
        <div style="margin-top: 48px; background: var(--primary-surface); border: 1px solid #C7D2FE; border-radius: var(--radius-xl); padding: 28px 32px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px;">
            <div>
                <h3 style="color: var(--primary); font-size: 1.25rem; margin-bottom: 4px;">
                    Ready to compete in the All India Quiz Championship?
                </h3>
                <p style="color: var(--text-secondary); margin: 0; font-size: 0.95rem;">
                    Explore all scholarship tiers, merit certificates, and daily practice quizzes.
                </p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 12px;">
                <a href="/rewards" class="btn btn-outline-navy">
                    <i class="fa-solid fa-award"></i> View All Prizes
                </a>
                <a href="/daily-quiz" class="btn btn-primary">
                    <i class="fa-solid fa-play"></i> Play Daily Quiz
                </a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
