/**
 * QuizWiz Main JavaScript
 * Handles mobile drawer, animated counters, interactive demo quiz player, and category filters.
 */

document.addEventListener('DOMContentLoaded', () => {
    // ----------------------------------------------------
    // 1. Mobile Drawer Navigation
    // ----------------------------------------------------
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const closeDrawerBtn = document.getElementById('closeDrawerBtn');
    const mobileDrawer = document.getElementById('mobileDrawer');
    const drawerBackdrop = document.getElementById('drawerBackdrop');

    function openMobileMenu() {
        if (mobileDrawer && drawerBackdrop) {
            mobileDrawer.classList.add('open');
            drawerBackdrop.classList.add('open');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeMobileMenu() {
        if (mobileDrawer && drawerBackdrop) {
            mobileDrawer.classList.remove('open');
            drawerBackdrop.classList.remove('open');
            document.body.style.overflow = '';
        }
    }

    if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openMobileMenu);
    if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeMobileMenu);
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeMobileMenu);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeMobileMenu();
    });

    // ----------------------------------------------------
    // 2. High-Speed Animated Stats Counters (Starts at 0)
    // ----------------------------------------------------
    const counterElements = document.querySelectorAll('[data-target-count]');

    if ('IntersectionObserver' in window && counterElements.length > 0) {
        const counterObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const target = parseInt(el.getAttribute('data-target-count'), 10);
                    animateHighSpeedCounter(el, target);
                    observer.unobserve(el);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px 50px 0px' });

        counterElements.forEach(el => counterObserver.observe(el));
    } else {
        counterElements.forEach(el => {
            animateHighSpeedCounter(el, parseInt(el.getAttribute('data-target-count'), 10));
        });
    }

    function animateHighSpeedCounter(el, target) {
        const duration = 750; // Ultra high-speed 750ms count-up
        const startTime = performance.now();

        function update(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);
            
            // Cubic ease-out: rockets from 0 with high velocity, then locks onto the target
            const easeOutProgress = 1 - Math.pow(1 - progress, 3);
            const currentVal = Math.floor(easeOutProgress * target);

            el.textContent = currentVal.toLocaleString('en-IN') + '+';

            if (progress < 1) {
                requestAnimationFrame(update);
            } else {
                el.textContent = target.toLocaleString('en-IN') + '+';
            }
        }

        requestAnimationFrame(update);
    }

    // ----------------------------------------------------
    // 3. Quiz Category Filter (For Quizzes Page)
    // ----------------------------------------------------
    const filterButtons = document.querySelectorAll('.quiz-filter-btn');
    const quizCards = document.querySelectorAll('.quiz-card-item');

    if (filterButtons.length > 0 && quizCards.length > 0) {
        filterButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                filterButtons.forEach(b => b.classList.remove('active', 'btn-primary'));
                filterButtons.forEach(b => b.classList.add('btn-outline-navy'));
                
                btn.classList.remove('btn-outline-navy');
                btn.classList.add('active', 'btn-primary');

                const filter = btn.getAttribute('data-filter');

                quizCards.forEach(card => {
                    const group = card.getAttribute('data-group') || '';
                    const diff = card.getAttribute('data-diff') || '';

                    if (filter === 'all' || group.includes(filter) || diff.toLowerCase() === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });
    }

    // ----------------------------------------------------
    // 4. Interactive Quiz Player Modal (Preview Field-Specific Quizzes)
    // ----------------------------------------------------
    let activeQuestions = [];
    let currentQIndex = 0;
    let userScore = 0;

    window.openQuizModal = function(categoryKey = 'science-explorer', categoryTitle = '') {
        const modal = document.getElementById('quizModal');
        if (modal) {
            modal.classList.add('open');
            document.body.style.overflow = 'hidden';
            initQuizRunner(categoryKey, categoryTitle);
        }
    };

    window.closeQuizModal = function() {
        const modal = document.getElementById('quizModal');
        if (modal) {
            modal.classList.remove('open');
            document.body.style.overflow = '';
        }
    };

    function initQuizRunner(categoryKey, title) {
        currentQIndex = 0;
        userScore = 0;

        const qBank = window.quizWizCategoryQuestions || {};
        const availableKeys = Object.keys(qBank);
        if (qBank[categoryKey] && Array.isArray(qBank[categoryKey]) && qBank[categoryKey].length > 0) {
            activeQuestions = qBank[categoryKey];
        } else if (availableKeys.length > 0 && Array.isArray(qBank[availableKeys[0]])) {
            activeQuestions = qBank[availableKeys[0]];
        } else {
            activeQuestions = [];
        }

        const titleEl = document.getElementById('modalQuizTitle');
        if (titleEl) {
            titleEl.textContent = (title ? title + ' - Field Test' : 'Quick Practice Quiz');
        }
        renderQuestion();
    }

    function renderQuestion() {
        const container = document.getElementById('quizQuestionContainer');
        if (!container) return;

        if (currentQIndex >= activeQuestions.length) {
            // Render Result
            container.innerHTML = `
                <div style="text-align: center; padding: 24px 0;">
                    <div style="font-size: 3rem; margin-bottom: 12px;">🏆</div>
                    <h3 style="color: var(--primary); margin-bottom: 8px;">Quiz Completed!</h3>
                    <p style="font-size: 1.15rem; color: var(--text-secondary); margin-bottom: 24px;">
                        You scored <strong>${userScore} out of ${activeQuestions.length}</strong>!
                    </p>
                    <p style="font-size: 0.95rem; color: var(--text-muted); margin-bottom: 24px;">
                        Want to compete with thousands of students across India and win awards?
                    </p>
                    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                        <a href="/enroll" class="btn btn-primary">Enroll in Championship</a>
                        <button onclick="closeQuizModal()" class="btn btn-outline-navy">Close</button>
                    </div>
                </div>
            `;
            return;
        }

        const q = activeQuestions[currentQIndex];
        let optionsHtml = '';

        q.options.forEach((opt, idx) => {
            optionsHtml += `
                <button class="quiz-option-btn" data-index="${idx}">
                    <span style="font-weight: 700; color: var(--primary); min-width: 24px;">${String.fromCharCode(65 + idx)}.</span>
                    <span>${escapeHtml(opt)}</span>
                </button>
            `;
        });

        container.innerHTML = `
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; font-size: 0.85rem; color: var(--text-muted);">
                <span>Question ${currentQIndex + 1} of ${activeQuestions.length}</span>
                <span style="color: var(--secondary); font-weight: 600;">Score: ${userScore}</span>
            </div>
            <h4 style="font-size: 1.15rem; color: var(--primary); margin-bottom: 20px; line-height: 1.4;">
                ${escapeHtml(q.q)}
            </h4>
            <div class="options-group">
                ${optionsHtml}
            </div>
            <div id="explanationBox" style="display: none; padding: 12px; border-radius: 8px; font-size: 0.9rem; margin-top: 16px;"></div>
            <div style="margin-top: 20px; text-align: right;">
                <button id="nextQBtn" class="btn btn-navy btn-sm" style="display: none;">Next Question →</button>
            </div>
        `;

        const optionBtns = container.querySelectorAll('.quiz-option-btn');
        const expBox = document.getElementById('explanationBox');
        const nextBtn = document.getElementById('nextQBtn');

        optionBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const selected = parseInt(this.getAttribute('data-index'), 10);
                optionBtns.forEach(b => b.disabled = true);

                if (selected === q.correct) {
                    this.classList.add('correct');
                    userScore++;
                    expBox.style.display = 'block';
                    expBox.style.background = '#ECFDF5';
                    expBox.style.color = '#065F46';
                    expBox.innerHTML = `<strong>Correct!</strong> ${escapeHtml(q.exp)}`;
                } else {
                    this.classList.add('wrong');
                    optionBtns[q.correct].classList.add('correct');
                    expBox.style.display = 'block';
                    expBox.style.background = '#FEF2F2';
                    expBox.style.color = '#991B1B';
                    expBox.innerHTML = `<strong>Incorrect.</strong> ${escapeHtml(q.exp)}`;
                }

                nextBtn.style.display = 'inline-flex';
            });
        });

        nextBtn.addEventListener('click', () => {
            currentQIndex++;
            renderQuestion();
        });
    }

    // -------------------------------------------------------------------------
    // 4. Prevent Double Submission & Handle Registration AJAX (HTTP 409)
    // -------------------------------------------------------------------------
    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function setButtonLoading(btn, isLoading) {
        if (!btn) return;
        if (isLoading) {
            if (!btn.dataset.originalHtml) {
                btn.dataset.originalHtml = btn.innerHTML;
            }
            const loadingText = btn.dataset.loadingText || 'Please wait...';
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> ' + loadingText;
        } else {
            btn.disabled = false;
            if (btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            }
        }
    }

    document.querySelectorAll('form[data-lock-submit="true"]').forEach(form => {
        if (form.dataset.ajaxRegister === 'true') {
            return; // Handled below with fetch + re-enable in finally
        }
        form.addEventListener('submit', (e) => {
            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = 'true';
            const btn = form.querySelector('button[type="submit"], input[type="submit"]');
            setButtonLoading(btn, true);
        });
    });

    const enrollForm = document.getElementById('enrollForm');
    if (enrollForm && enrollForm.dataset.ajaxRegister === 'true') {
        const feedbackEl = document.getElementById('enrollAjaxFeedback');
        enrollForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (enrollForm.dataset.submitting === 'true') {
                return;
            }

            const btn = enrollForm.querySelector('button[type="submit"], input[type="submit"]');
            enrollForm.dataset.submitting = 'true';
            setButtonLoading(btn, true);

            if (feedbackEl) {
                feedbackEl.style.display = 'none';
                feedbackEl.innerHTML = '';
            }

            try {
                const formData = new FormData(enrollForm);
                const res = await fetch('/api/register', {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json().catch(() => ({ ok: false, message: 'Unexpected server response.' }));

                if (feedbackEl) {
                    feedbackEl.style.display = 'block';
                    if (res.ok && data.ok) {
                        feedbackEl.innerHTML =
                            '<div style="background:#ECFDF5;border:1.5px solid #10B981;color:#065F46;padding:16px;border-radius:var(--radius-md);">' +
                            '<i class="fa-solid fa-circle-check" style="font-size:1.2rem;margin-right:8px;"></i>' +
                            escapeHtml(data.message || 'Registration successful!') +
                            '</div>';
                        enrollForm.reset();
                    } else {
                        const loginBtn = (res.status === 409 && data.login_url)
                            ? '<div style="margin-top:12px;"><a href="' + escapeHtml(data.login_url) + '" class="btn btn-primary btn-sm"><i class="fa-solid fa-right-to-bracket"></i> Go to Login</a></div>'
                            : '';
                        feedbackEl.innerHTML =
                            '<div style="background:#FEF2F2;border:1.5px solid #EF4444;color:#991B1B;padding:16px;border-radius:var(--radius-md);">' +
                            '<i class="fa-solid fa-triangle-exclamation" style="font-size:1.2rem;margin-right:8px;"></i>' +
                            escapeHtml(data.message || 'Could not complete registration.') +
                            loginBtn +
                            '</div>';
                    }
                    feedbackEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            } catch (err) {
                if (feedbackEl) {
                    feedbackEl.style.display = 'block';
                    feedbackEl.innerHTML =
                        '<div style="background:#FEF2F2;border:1.5px solid #EF4444;color:#991B1B;padding:16px;border-radius:var(--radius-md);">' +
                        '<i class="fa-solid fa-triangle-exclamation" style="font-size:1.2rem;margin-right:8px;"></i>' +
                        'Network error. Please check your connection and try again.' +
                        '</div>';
                }
            } finally {
                enrollForm.dataset.submitting = 'false';
                setButtonLoading(btn, false);
                if (window.turnstile && typeof window.turnstile.reset === 'function') {
                    try { window.turnstile.reset(); } catch (_) {}
                }
            }
        });
    }

    // Optimistic UI for standard POST forms (ambassador, contact)
    document.querySelectorAll('form[method="POST"]:not(#enrollForm)').forEach(form => {
        form.addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.style.opacity = '0.85';
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Submitting...';
            }
        });
    });
});
