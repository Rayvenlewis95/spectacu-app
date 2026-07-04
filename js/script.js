// script.js
document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // 1. MOBILE HAMBURGER MENU TOGGLE
    // ==========================================
    const menuToggle = document.querySelector('.menu-toggle');
    const navLinks = document.querySelector('.nav-links');

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', () => {
            menuToggle.classList.toggle('active');
            navLinks.classList.toggle('active');
        });
    }

    // ==========================================
    // 2. TIMELINE ASYNC BOOKMARK HANDLING & MODAL INTERCEPTOR
    // ==========================================
    const bookmarkButtons = document.querySelectorAll('.btn-bookmark');
    const modal = document.getElementById('premiumModal');
    const closeBtn = document.getElementById('closeModal');
    const cancelBtn = document.getElementById('cancelModal');

    bookmarkButtons.forEach(button => {
        button.addEventListener('click', function (e) {

            // IF THE MODAL EXISTS: The user is on the free tier dashboard. 
            // Intercept the click and display the custom premium upsell.
            if (modal) {
                e.preventDefault();
                modal.classList.add('active');
                return; // Stop execution here
            }

            // IF NO MODAL EXISTS: The user is on premium.php. Proceed with AJAX bookmarking.
            const postId = this.getAttribute('data-id');
            if (!postId) return;

            fetch('toggle_bookmark.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `post_id=${postId}`
            })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'bookmarked') {
                        this.style.backgroundColor = 'var(--color-puzzle-pink)';
                        this.innerText = '★ Bookmarked';
                    } else if (data.status === 'unbookmarked') {
                        this.style.backgroundColor = '#ffffff';
                        this.innerText = '☆ Save to Archive';
                    }
                })
                .catch(err => console.error('Error handling bookmark logic:', err));
        });
    });

    // Wire up modal closing events ONLY if the modal markup is present on the page
    if (modal) {
        const closeModal = () => modal.classList.remove('active');

        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

        // Close if clicking anywhere outside the white modal content panel box
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closeModal();
            }
        });
    }

    // ==========================================
    // 3. CARD LIFTING INTERACTIVE HOVER EFFECTS
    // ==========================================
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        card.addEventListener('mouseenter', () => {
            card.style.transform = 'translateY(-2px)';
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = 'translateY(0)';
        });
    });

    // ==========================================
    // 4. GOOGLE SIGN-IN INTERACTION HANDLERS
    // ==========================================
    const signInBtn = document.getElementById('googleSignInBtn');
    if (signInBtn) {
        signInBtn.addEventListener('click', () => {
            console.log('Initiating secure handoff sequence to Google Identity Identity Provider...');
        });
    }

    const signinBtnLegacy = document.querySelector("#signinbtn");
    if (signinBtnLegacy) {
        gsap.set(signinBtnLegacy, { cursor: "pointer" });
        signinBtnLegacy.addEventListener("click", () => {
            window.open("https://accounts.google.com/o/oauth2/v2/auth?client_id=978768616852-mfm74uii9agqt5iutq9sh3mjjlgclcdb.apps.googleusercontent.com&redirect_uri=https://www.spectacu.com/oauth_callback.php&response_type=code&scope=openid%20profile%20email&prompt=select_account", "_self");
        });
    }

    // ==========================================
    // 5. GSAP SVG ANIMATION TIMELINES
    // (Safeguarded so they don't crash on pages without the landing page SVG)
    // ==========================================
    if (document.querySelector("#globespinner")) {
        gsap.to("#globespinner", {
            y: -10,
            duration: 1.5,
            repeat: -1,
            yoyo: true,
            ease: "power1.inOut"
        });
    }

    if (document.querySelector("#innerring, #doubleline1, #doubleline2")) {
        gsap.to("#innerring, #doubleline1, #doubleline2", {
            opacity: 0,
            duration: 6,
            repeat: -1,
            yoyo: true,
            ease: "power1.inOut"
        });
    }

});