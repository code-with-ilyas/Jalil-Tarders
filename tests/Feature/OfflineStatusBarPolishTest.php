<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Offline status bar polish (2026-12-20, user-reported):
 *
 * Pehle main offline bar HAR waqt render hota tha — online + synced
 * halat mein bhi "Offline tayyar hai" wali slim patti permanent nazar
 * aati thi, jo user ko buri lagti thi. Fix: saaf halat (online, 0
 * pending, snapshot tayyar, session theek) mein bar bilkul hide ho
 * jata hai aur POS ka offset class bhi hat jata hai; offline/syncing/
 * pending halaton mein patli professional English patti aati hai.
 * Driver side par visibility pehle se theek thi — wahan sirf bar ke
 * alfaaz English kar diye gaye (install prompt waisa hi rehta hai).
 *
 * JS behavior Pest mein run nahi hota, is liye repo ke pattern par
 * static wiring assertions. Asal browser behavior headless-Chrome
 * screenshots se verify kiya gaya (PR description dekhen).
 */
class OfflineStatusBarPolishTest extends TestCase
{
    public function test_main_bar_hidden_when_online_and_synced(): void
    {
        $js = file_get_contents(public_path('js/main-offline.js'));

        // Saaf halat ki shart: online + 0 pending + snapshot tayyar +
        // session theek + offline mode ON + sync nahi chal raha
        $this->assertStringContainsString(
            'const clean = online && count === 0 && snapshotReady && !sessionExpired && !offlineDisabled && !isSyncing;',
            $js
        );

        // Saaf halat mein bar hide + khali + POS offset class hat jata hai
        $this->assertStringContainsString("bar.style.display = 'none';", $js);
        $this->assertStringContainsString("document.documentElement.classList.remove('jt-mo-bar-on');", $js);
    }

    public function test_main_bar_uses_professional_english_states(): void
    {
        $js = file_get_contents(public_path('js/main-offline.js'));

        $this->assertStringContainsString('You are offline — changes will sync automatically', $js);
        $this->assertStringContainsString("'Syncing… ' + count + ' pending'", $js);
        $this->assertStringContainsString("count + ' pending — Sync now'", $js);
        $this->assertStringContainsString('Sync now (', $js);
        $this->assertStringContainsString('Preparing offline data…', $js);
        $this->assertStringContainsString('Session expired — please log in again. Your data is safe.', $js);
        $this->assertStringContainsString('Offline mode is off', $js);
        $this->assertStringContainsString('Last sync: ', $js);
    }

    public function test_old_permanent_bar_text_removed_everywhere(): void
    {
        $main   = file_get_contents(public_path('js/main-offline.js'));
        $driver = file_get_contents(public_path('js/driver-offline.js'));

        foreach (['Offline tayyar hai', 'tayyar ho raha hai', 'Abhi Sync karen', 'OFFLINE MODE — kaam device mein save ho raha hai'] as $old) {
            $this->assertStringNotContainsString($old, $main, "Purana bar text main client mein nahi hona chahiye: {$old}");
            $this->assertStringNotContainsString($old, $driver, "Purana bar text driver client mein nahi hona chahiye: {$old}");
        }
    }

    public function test_driver_bar_visibility_and_english_states(): void
    {
        $js = file_get_contents(public_path('js/driver-offline.js'));

        // Online + synced + install prompt nahi + session theek -> bar hide
        $this->assertStringContainsString(
            'if (online && count === 0 && !canInstall && !sessionExpired && !isSyncing) {',
            $js
        );

        // Install prompt sirf installable + not-dismissed par
        $this->assertStringContainsString('const canInstall = Boolean(deferredInstallPrompt) && !installDismissed;', $js);

        $this->assertStringContainsString('You are offline — changes will sync automatically', $js);
        $this->assertStringContainsString('Syncing… ${count} pending', $js);
        $this->assertStringContainsString('${count} pending — Sync now', $js);
        $this->assertStringContainsString('Install for offline use', $js);
    }
}
