// anti-cheat.js - Anti-Cheating System for Quiz Platform

class AntiCheatSystem {
    constructor() {
        this.attemptId = null;
        this.tabSwitchCount = 0;
        this.copyPasteCount = 0;
        this.warningCount = 0;
        this.maxWarnings = 3;
        this.isActive = false;
        this.warningShown = false;
        this.quizStarted = false;
    }

    // Initialize the anti-cheat system
    initialize(attemptId) {
        this.attemptId = attemptId;
        this.isActive = true;
        this.quizStarted = true;
        
        this.showInitialWarning();
        this.attachGlobalDismissHandlers();
        this.setupEventListeners();
        this.updateWarningDisplay();
        
        console.log('Anti-cheat system initialized for attempt:', attemptId);
    }

    // Show initial warning before quiz starts
    showInitialWarning() {
        const overlay = document.createElement('div');
        overlay.className = 'warning-overlay active';
        overlay.id = 'initialWarning';
        overlay.innerHTML = `
            <div class="warning-box">
                <h2>⚠️ Anti-Cheat System Active</h2>
                <p><strong>This quiz is monitored for cheating attempts.</strong></p>
                <div style="text-align: left; margin: 25px 0;">
                    <h3 style="color: #E74C3C; margin-bottom: 15px;">Prohibited Actions:</h3>
                    <ul style="line-height: 2;">
                        <li>❌ Switching tabs or windows</li>
                        <li>❌ Copying or pasting content</li>
                        <li>❌ Right-clicking anywhere</li>
                        <li>❌ Exiting fullscreen mode</li>
                        <li>❌ Using keyboard shortcuts (Ctrl+C, Ctrl+V, etc.)</li>
                        <li>❌ Opening developer tools</li>
                    </ul>
                </div>
                <div style="background: #FFF3CD; padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <strong>⚠️ Warning System:</strong>
                    <p style="margin-top: 10px;">You have <strong>3 warnings</strong> before your quiz is automatically submitted.</p>
                    <p>All violations are logged and reported to your instructor.</p>
                </div>
                <button class="btn btn-primary btn-lg" onclick="window.antiCheat && window.antiCheat.closeInitialWarning()">
                    I Understand - Start Quiz
                </button>
            </div>
        `;
        document.body.appendChild(overlay);
    }

    // Close initial warning and start monitoring
    closeInitialWarning() {
        const overlay = document.getElementById('initialWarning');
        if (overlay) {
            overlay.remove();
        }
        this.requestFullScreen();
        this.createWarningBanner();
    }

    // Request fullscreen mode
    requestFullScreen() {
        const elem = document.documentElement;
        if (elem.requestFullscreen) {
            elem.requestFullscreen().catch(err => {
                console.log('Fullscreen request failed:', err);
            });
        } else if (elem.webkitRequestFullscreen) {
            elem.webkitRequestFullscreen();
        } else if (elem.msRequestFullscreen) {
            elem.msRequestFullscreen();
        }
    }

    // Setup all event listeners
    setupEventListeners() {
        // Tab switch detection
        window.addEventListener('blur', () => this.handleTabSwitch());
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.handleTabSwitch();
            }
        });

        // Copy-paste detection
        document.addEventListener('copy', (e) => this.handleCopy(e));
        document.addEventListener('paste', (e) => this.handlePaste(e));
        document.addEventListener('cut', (e) => this.handleCut(e));

        // Right-click prevention
        document.addEventListener('contextmenu', (e) => this.handleRightClick(e));

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => this.handleKeyboard(e));

        // Fullscreen change
        document.addEventListener('fullscreenchange', () => this.handleFullScreenChange());
        document.addEventListener('webkitfullscreenchange', () => this.handleFullScreenChange());
        document.addEventListener('mozfullscreenchange', () => this.handleFullScreenChange());
        document.addEventListener('MSFullscreenChange', () => this.handleFullScreenChange());

        // Prevent text selection (optional)
        // document.addEventListener('selectstart', (e) => this.handleSelection(e));
    }

    // Handle tab switch
    handleTabSwitch() {
        if (!this.isActive || !this.quizStarted) return;
        
        this.tabSwitchCount++;
        this.warningCount++;
        
        this.logCheatAttempt('tab_switch', 'User switched tabs or lost window focus');
        this.showWarning(
            'Tab Switch Detected!',
            `WARNING ${this.warningCount}/${this.maxWarnings}: Do not switch tabs during the quiz!<br>
            <strong>This violation has been logged.</strong>`
        );
        
        this.updateWarningDisplay();
        this.updateAttemptStats();
        
        if (this.warningCount >= this.maxWarnings) {
            this.autoSubmitQuiz();
        }
    }

    // Handle copy attempt
    handleCopy(e) {
        if (!this.isActive || !this.quizStarted) return;
        
        e.preventDefault();
        this.copyPasteCount++;
        this.warningCount++;
        
        this.logCheatAttempt('copy_paste', 'User attempted to copy content');
        this.showWarning(
            'Copy Attempt Detected!',
            `WARNING ${this.warningCount}/${this.maxWarnings}: Copying is not allowed during the quiz!`
        );
        
        this.updateWarningDisplay();
        this.updateAttemptStats();
        
        if (this.warningCount >= this.maxWarnings) {
            this.autoSubmitQuiz();
        }
        
        return false;
    }

    // Handle paste attempt
    handlePaste(e) {
        if (!this.isActive || !this.quizStarted) return;
        
        e.preventDefault();
        this.copyPasteCount++;
        this.warningCount++;
        
        this.logCheatAttempt('copy_paste', 'User attempted to paste content');
        this.showWarning(
            'Paste Attempt Detected!',
            `WARNING ${this.warningCount}/${this.maxWarnings}: Pasting is not allowed during the quiz!`
        );
        
        this.updateWarningDisplay();
        this.updateAttemptStats();
        
        if (this.warningCount >= this.maxWarnings) {
            this.autoSubmitQuiz();
        }
        
        return false;
    }

    // Handle cut attempt
    handleCut(e) {
        if (!this.isActive || !this.quizStarted) return;
        
        e.preventDefault();
        this.copyPasteCount++;
        
        this.logCheatAttempt('copy_paste', 'User attempted to cut content');
        this.showBanner('Cutting text is not allowed during the quiz!');
        
        return false;
    }

    // Handle right-click
    handleRightClick(e) {
        if (!this.isActive || !this.quizStarted) return;
        
        e.preventDefault();
        this.logCheatAttempt('right_click', 'User attempted right-click');
        this.showBanner('Right-click is disabled during the quiz!');
        
        return false;
    }

    // Handle keyboard shortcuts
    handleKeyboard(e) {
        if (!this.isActive || !this.quizStarted) return;
        
        // Block common shortcuts
        const blockedShortcuts = [
            { ctrl: true, key: 'c' },  // Copy
            { ctrl: true, key: 'v' },  // Paste
            { ctrl: true, key: 'x' },  // Cut
            { ctrl: true, key: 'a' },  // Select all (in quiz area)
            { ctrl: true, key: 'p' },  // Print
            { ctrl: true, key: 's' },  // Save
            { ctrl: true, key: 'f' },  // Find
            { ctrl: true, key: 'u' },  // View source
            { ctrl: true, shift: true, key: 'i' },  // Dev tools
            { ctrl: true, shift: true, key: 'j' },  // Console
            { ctrl: true, shift: true, key: 'c' },  // Inspect
            { key: 'F12' },  // Dev tools
            { key: 'PrintScreen' }  // Screenshot
        ];
        
        const isBlocked = blockedShortcuts.some(shortcut => {
            return (!shortcut.ctrl || (e.ctrlKey || e.metaKey)) &&
                   (!shortcut.shift || e.shiftKey) &&
                   (e.key.toLowerCase() === shortcut.key.toLowerCase());
        });
        
        if (isBlocked) {
            e.preventDefault();
            this.logCheatAttempt('keyboard_shortcut', `Blocked shortcut: ${e.key}`);
            this.showBanner('This keyboard shortcut is disabled during the quiz!');
            return false;
        }
    }

    // Handle fullscreen change
    handleFullScreenChange() {
        if (!this.isActive || !this.quizStarted) return;
        
        const isFullScreen = document.fullscreenElement ||
                            document.webkitFullscreenElement ||
                            document.mozFullScreenElement ||
                            document.msFullscreenElement;
        
        if (!isFullScreen) {
            this.warningCount++;
            this.logCheatAttempt('fullscreen_exit', 'User exited fullscreen mode');
            this.showWarning(
                'Fullscreen Mode Exited!',
                `WARNING ${this.warningCount}/${this.maxWarnings}: Please stay in fullscreen mode!`
            );
            
            this.updateWarningDisplay();
            
            // Request fullscreen again
            setTimeout(() => this.requestFullScreen(), 500);
            
            if (this.warningCount >= this.maxWarnings) {
                this.autoSubmitQuiz();
            }
        }
    }

    // Show warning overlay
    showWarning(title, message) {
        if (this.warningShown) return;
        this.warningShown = true;
        
        const overlay = document.createElement('div');
        overlay.className = 'warning-overlay active';
        overlay.id = 'cheatWarning';
        overlay.innerHTML = `
            <div class="warning-box">
                <h2 style="color: #E74C3C;">⚠️ ${title}</h2>
                <p>${message}</p>
                <div style="background: #FFF3CD; padding: 15px; border-radius: 8px; margin: 20px 0;">
                    <strong>Remaining Warnings: ${this.maxWarnings - this.warningCount}</strong>
                </div>
                <p style="font-size: 0.9rem; color: #666;">
                    This incident has been logged and reported to your instructor.
                </p>
                <button class="btn btn-danger btn-lg" onclick="antiCheat.closeWarning()">
                    I Understand
                </button>
            </div>
        `;
        document.body.appendChild(overlay);
    }

    // Close warning overlay
    closeWarning() {
        const overlay = document.getElementById('cheatWarning');
        if (overlay) {
            overlay.remove();
        }
        this.warningShown = false;
    }

    // Fallback: allow ESC or Enter to close overlays and click-to-dismiss background
    attachGlobalDismissHandlers() {
        document.addEventListener('keydown', (e) => {
            if (!this.isActive) return;
            if (e.key === 'Escape' || e.key === 'Enter') {
                const initial = document.getElementById('initialWarning');
                if (initial) {
                    this.closeInitialWarning();
                }
                const cheat = document.getElementById('cheatWarning');
                if (cheat) {
                    this.closeWarning();
                }
            }
        });
        document.addEventListener('click', (e) => {
            const initial = document.getElementById('initialWarning');
            if (initial && e.target === initial) {
                this.closeInitialWarning();
            }
            const cheat = document.getElementById('cheatWarning');
            if (cheat && e.target === cheat) {
                this.closeWarning();
            }
        });
    }

    // Show temporary banner
    showBanner(message) {
        let banner = document.getElementById('tempBanner');
        if (!banner) {
            banner = document.createElement('div');
            banner.id = 'tempBanner';
            banner.className = 'warning-banner';
            document.body.appendChild(banner);
        }
        
        banner.textContent = message;
        banner.classList.add('active');
        
        setTimeout(() => {
            banner.classList.remove('active');
        }, 3000);
    }

    // Create permanent warning banner
    createWarningBanner() {
        const banner = document.createElement('div');
        banner.id = 'warningBanner';
        banner.className = 'warning-banner active';
        banner.innerHTML = this.getWarningBannerHTML();
        document.body.insertBefore(banner, document.body.firstChild);
    }

    // Update warning display
    updateWarningDisplay() {
        const banner = document.getElementById('warningBanner');
        if (banner) {
            banner.innerHTML = this.getWarningBannerHTML();
        }
    }

    // Get warning banner HTML
    getWarningBannerHTML() {
        return `
            ⚠️ ANTI-CHEAT ACTIVE | 
            Warnings: ${this.warningCount}/${this.maxWarnings} | 
            Tab Switches: ${this.tabSwitchCount} | 
            Copy/Paste Attempts: ${this.copyPasteCount}
        `;
    }

    // Log cheat attempt to server
    async logCheatAttempt(cheatType, description) {
        if (!this.attemptId) return;
        
        try {
            await fetch('./log-cheat.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    attempt_id: this.attemptId,
                    cheat_type: cheatType,
                    description: description
                })
            });
        } catch (error) {
            console.error('Failed to log cheat attempt:', error);
        }
    }

    // Update attempt statistics
    async updateAttemptStats() {
        if (!this.attemptId) return;
        
        try {
            await fetch('./update-attempt-stats.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    attempt_id: this.attemptId,
                    tab_switches: this.tabSwitchCount,
                    copy_paste_attempts: this.copyPasteCount,
                    warnings: this.warningCount
                })
            });
        } catch (error) {
            console.error('Failed to update attempt stats:', error);
        }
    }

    // Auto-submit quiz due to excessive warnings
    autoSubmitQuiz() {
        alert(`Maximum warnings (${this.maxWarnings}) reached!\n\nYour quiz will be automatically submitted now.\n\nAll violations have been logged and reported to your instructor.`);
        
        // Call the quiz submission function
        if (typeof submitQuiz === 'function') {
            submitQuiz(true); // true = auto-submit due to cheating
        } else {
            // Fallback: redirect to dashboard
            window.location.href = 'dashboard.php';
        }
    }

    // Deactivate anti-cheat system
    deactivate() {
        this.isActive = false;
        this.quizStarted = false;
        
        // Remove warning banner
        const banner = document.getElementById('warningBanner');
        if (banner) {
            banner.remove();
        }
        
        // Exit fullscreen
        if (document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
        
        console.log('Anti-cheat system deactivated');
    }

    // Get statistics
    getStats() {
        return {
            tabSwitches: this.tabSwitchCount,
            copyPasteAttempts: this.copyPasteCount,
            totalWarnings: this.warningCount
        };
    }
}

// Create global instance
const antiCheat = new AntiCheatSystem();

// Export for use in other scripts
window.antiCheat = antiCheat;
