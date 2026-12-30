<?php
require_once __DIR__ . '/config.php';
?>
    </main>

    <!-- Comprehensive Modern Footer -->
    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <!-- Col 1: Brand & Purpose -->
                <div class="footer-brand">
                    <div style="display: inline-flex; background: #FFFFFF; padding: 6px 12px; border-radius: var(--radius-md); box-shadow: 0 2px 6px rgba(0,0,0,0.15); margin-bottom: 8px;">
                        <img src="/assets/images/logo.png" alt="QuizWiz Logo" loading="lazy" decoding="async" style="height: 38px; width: auto; object-fit: contain;">
                    </div>
                    <p>
                        QuizWiz offers online practice quizzes and championship programs for students across India, encouraging curiosity and academic achievement.
                    </p>
                    <div style="margin-top: 16px; display: flex; flex-direction: column; gap: 8px;">
                        <span style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.825rem; color: #E2E8F0; background: rgba(255,255,255,0.06); padding: 6px 12px; border-radius: 6px;">
                            <i class="fa-solid fa-shield-halved text-orange"></i> Verified National Quiz Initiative
                        </span>
                        <a href="/dpdp" style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.825rem; color: #34D399; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.3); padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                            <i class="fa-solid fa-user-shield"></i> DPDP Act 2023 Compliant
                        </a>
                    </div>
                </div>

                <!-- Col 2: Navigation Links -->
                <div>
                    <h4 class="footer-title">Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="/"><i class="fa-solid fa-angle-right text-orange"></i> Home</a></li>
                        <li><a href="/daily-quiz"><i class="fa-solid fa-fire text-orange"></i> Daily Quiz</a></li>
                        <li><a href="/puzzles"><i class="fa-solid fa-puzzle-piece text-orange"></i> Brain Puzzles</a></li>
                        <li><a href="/ambassador"><i class="fa-solid fa-crown text-orange"></i> Campus Ambassador</a></li>
                        <li><a href="/quizzes"><i class="fa-solid fa-angle-right text-orange"></i> Quiz Categories</a></li>
                        <li><a href="/Reward"><i class="fa-solid fa-gift text-orange"></i> Exclusive Rewards</a></li>
                        <li><a href="/rewards"><i class="fa-solid fa-trophy text-orange"></i> Prizes &amp; Scholarships</a></li>
                        <li><a href="/about"><i class="fa-solid fa-angle-right text-orange"></i> About Championships</a></li>
                        <li><a href="/enroll"><i class="fa-solid fa-angle-right text-orange"></i> Student Enrollment</a></li>
                        <li><a href="/contact"><i class="fa-solid fa-angle-right text-orange"></i> Help &amp; Support</a></li>
                    </ul>
                </div>

                <!-- Col 3: Legal & Trust Policies -->
                <div>
                    <h4 class="footer-title">Trust &amp; Policies</h4>
                    <ul class="footer-links">
                        <li><a href="/dpdp"><i class="fa-solid fa-shield-halved text-orange"></i> DPDP Act Compliance</a></li>
                        <li><a href="/privacy-policy"><i class="fa-solid fa-lock text-orange"></i> Privacy Policy</a></li>
                        <li><a href="/terms"><i class="fa-solid fa-file-contract text-orange"></i> Terms of Participation</a></li>
                        <li><a href="/refund-policy"><i class="fa-solid fa-rotate-left text-orange"></i> Refund &amp; Cancellation</a></li>
                        <li><a href="/quizzes?group=group-a"><i class="fa-solid fa-angle-right text-orange"></i> Group A (Class 1–5)</a></li>
                        <li><a href="/quizzes?group=group-b"><i class="fa-solid fa-angle-right text-orange"></i> Group B (Class 6–12)</a></li>
                        <li><a href="/enroll?group=group-c"><i class="fa-solid fa-angle-right text-orange"></i> Group C (12th Pass &amp; Above)</a></li>
                    </ul>
                </div>

                <!-- Col 4: Verified Contact Details -->
                <div>
                    <h4 class="footer-title">Contact &amp; Helpline</h4>
                    <ul class="footer-contact-list">
                        <li class="footer-contact-item">
                            <i class="fa-brands fa-whatsapp" style="color: #25D366;"></i>
                            <div>
                                <strong style="display: block; color: #FFFFFF; font-size: 0.85rem;">WhatsApp &amp; Helpline:</strong>
                                <a href="<?php echo WHATSAPP_URL; ?>" target="_blank" rel="noopener noreferrer">
                                    <?php echo PHONE_DISPLAY; ?>
                                </a>
                            </div>
                        </li>
                        <li class="footer-contact-item">
                            <i class="fa-solid fa-phone"></i>
                            <div>
                                <strong style="display: block; color: #FFFFFF; font-size: 0.85rem;">Phone Support:</strong>
                                <a href="tel:<?php echo PHONE_RAW; ?>">
                                    <?php echo PHONE_DISPLAY; ?>
                                </a>
                            </div>
                        </li>
                        <li class="footer-contact-item">
                            <i class="fa-regular fa-envelope"></i>
                            <div>
                                <strong style="display: block; color: #FFFFFF; font-size: 0.85rem;">Official Email:</strong>
                                <a href="mailto:<?php echo EMAIL_CONTACT; ?>">
                                    <?php echo EMAIL_CONTACT; ?>
                                </a>
                            </div>
                        </li>
                        <li class="footer-contact-item">
                            <i class="fa-solid fa-location-dot"></i>
                            <div>
                                <strong style="display: block; color: #FFFFFF; font-size: 0.85rem;">Headquarters:</strong>
                                <span><?php echo ADDRESS_CITY; ?></span>
                            </div>
                        </li>
                        <li style="margin-top: 14px;">
                            <strong style="display: block; color: #FFFFFF; font-size: 0.85rem; margin-bottom: 8px;">Official Social Handles:</strong>
                            <div style="display: flex; gap: 10px; align-items: center;">
                                <a href="<?php echo $social_links['facebook']; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background-color: #1877F2;" title="QuizWiz on Facebook" aria-label="Facebook">
                                    <i class="fa-brands fa-facebook-f"></i>
                                </a>
                                <a href="<?php echo $social_links['instagram']; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background: linear-gradient(45deg, #F58529, #DD2A7B, #8134AF);" title="QuizWiz on Instagram" aria-label="Instagram">
                                    <i class="fa-brands fa-instagram"></i>
                                </a>
                                <a href="<?php echo $social_links['linkedin']; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background-color: #0A66C2;" title="QuizWiz on LinkedIn" aria-label="LinkedIn">
                                    <i class="fa-brands fa-linkedin-in"></i>
                                </a>
                                <a href="<?php echo WHATSAPP_URL; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background-color: #25D366;" title="Chat on WhatsApp" aria-label="WhatsApp">
                                    <i class="fa-brands fa-whatsapp"></i>
                                </a>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Footer Bottom Bar -->
            <div class="footer-bottom">
                <div>
                    <p style="margin: 0; color: #94A3B8; font-size: 0.85rem;">
                        &copy; <?php echo date('Y'); ?> <strong>QuizWiz</strong>. All Rights Reserved. Empowering future leaders.
                    </p>
                    <div style="margin-top: 6px; font-size: 0.8rem; color: #64748B;">
                        <a href="/dpdp" style="color: #34D399; font-weight: 600; text-decoration: underline;">DPDP Act 2023</a> &bull; 
                        <a href="/privacy-policy" style="color: #94A3B8; text-decoration: underline;">Privacy Policy</a> &bull; 
                        <a href="/terms" style="color: #94A3B8; text-decoration: underline;">Terms &amp; Conditions</a> &bull; 
                        <a href="/refund-policy" style="color: #94A3B8; text-decoration: underline;">Refund Policy</a>
                    </div>
                    <div class="footer-partner-credit">
                        <span class="footer-partner-label">Powered by</span>
                        <div class="footer-partner-logos">
                            <div class="footer-partner-badge">
                                <img src="/assets/images/agentsofchange-logo.webp" alt="" loading="lazy" decoding="async">
                                <span>Agents of Change</span>
                            </div>
                            <span class="footer-partner-and" aria-hidden="true">&amp;</span>
                            <a class="footer-partner-badge footer-partner-badge--wide" href="https://futurenxt.online" target="_blank" rel="noopener noreferrer">
                                <img src="/assets/images/Futurenxt.jpeg" alt="" loading="lazy" decoding="async">
                                <span>FutureNXT</span>
                            </a>
                        </div>
                        <p class="footer-design-credit">Design by</p>
                        <a class="footer-partner-badge footer-partner-badge--wide" href="https://technxtai.com" target="_blank" rel="noopener noreferrer" aria-label="TechnxtAI website">
                            <img src="/assets/images/TechnxtAI.jpeg" alt="TechnxtAI" loading="lazy" decoding="async">
                            <span>TechnxtAI</span>
                        </a>
                    </div>
                </div>
                <div class="footer-social-icons">
                    <a href="<?php echo $social_links['facebook']; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background-color: #1877F2;" aria-label="Facebook">
                        <i class="fa-brands fa-facebook-f"></i>
                    </a>
                    <a href="<?php echo $social_links['instagram']; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background: linear-gradient(45deg, #F58529, #DD2A7B, #8134AF);" aria-label="Instagram">
                        <i class="fa-brands fa-instagram"></i>
                    </a>
                    <a href="<?php echo $social_links['linkedin']; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background-color: #0A66C2;" aria-label="LinkedIn">
                        <i class="fa-brands fa-linkedin-in"></i>
                    </a>
                    <a href="<?php echo WHATSAPP_URL; ?>" target="_blank" rel="noopener noreferrer" class="social-circle-btn" style="background-color: #25D366;" aria-label="WhatsApp">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp CTA Button (Sticky Bottom-Right) -->
    <a href="<?php echo WHATSAPP_URL; ?>" target="_blank" rel="noopener noreferrer" class="floating-whatsapp" aria-label="Chat on WhatsApp with QuizWiz Support">
        <i class="fa-brands fa-whatsapp" style="font-size: 1.3rem;"></i>
        <span>Chat with Us</span>
    </a>

    <!-- Interactive Quiz Preview Modal -->
    <div id="quizModal" class="quiz-player-modal" role="dialog" aria-modal="true" aria-labelledby="modalQuizTitle">
        <div class="quiz-player-card">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-light); padding-bottom: 16px; margin-bottom: 20px;">
                <h3 id="modalQuizTitle" style="margin: 0; font-size: 1.25rem;">Quick Practice Quiz</h3>
                <button onclick="closeQuizModal()" style="background: none; border: none; font-size: 1.35rem; color: var(--text-muted); cursor: pointer;" aria-label="Close Quiz">&times;</button>
            </div>
            <div id="quizQuestionContainer">
                <!-- Populated dynamically by main.js -->
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <?php
    require_once __DIR__ . '/../data/quizzes.php';
    ?>
    <script>
        window.quizWizCategoryQuestions = <?php echo json_encode($category_questions, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    </script>
    <script src="/assets/js/main.js?v=2.9" defer></script>
</body>
</html>
