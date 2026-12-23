<?php
// Reusable footer. The page sets $footer first:
//   name, tagline  the project's own identity
//   repository     its GitHub address, used for the source, issue and licence links
//   licence        the name of the licence in LICENSE
$repository = htmlspecialchars($footer['repository']);

// The copyright year is always the current year in Melbourne.
$year = (new DateTime('now', new DateTimeZone('Australia/Melbourne')))->format('Y');
?>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-main">
                <div>
                    <p class="footer-name"><?php echo htmlspecialchars($footer['name']); ?></p>
                    <p class="footer-title"><?php echo htmlspecialchars($footer['tagline']); ?></p>
                </div>
                <nav aria-label="Project links">
                    <ul class="footer-links">
                        <li><a href="<?php echo $repository; ?>" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"/><path d="M9 18c-4.51 2-5-2-7-2"/></svg><span>Source code</span><span class="sr-only"> on GitHub (opens in a new tab)</span></a></li>
                        <li><a href="<?php echo $repository; ?>/issues" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg><span>Report a problem</span><span class="sr-only"> on GitHub (opens in a new tab)</span></a></li>
                        <li><a href="mailto:info@sumankandel.com"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg><span>Email</span></a></li>
                    </ul>
                </nav>
                <div class="footer-top">
                    <a href="#" title="Back to top" aria-label="Back to top"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></svg></a>
                </div>
            </div>
            <div class="footer-legal">
                <p>© <?php echo $year; ?> Suman Kandel</p>
                <ul class="footer-policies">
                    <li><a href="<?php echo $repository; ?>/blob/main/LICENSE" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($footer['licence']); ?><span class="sr-only"> (opens in a new tab)</span></a></li>
                    <li class="js-only"><button type="button" data-open-privacy>Privacy &amp; Data Notice</button></li>
                </ul>
            </div>
        </div>
    </footer>

    <dialog id="privacy" aria-labelledby="privacy_heading">
        <h2 id="privacy_heading">Privacy &amp; Data Notice</h2>
        <p>What you type is sent to the server that runs this calculator, only to work out the result. The calculator does not save it.</p>
        <p>The calculator does not use cookies, analytics or tracking.</p>
        <p>Questions: <a href="mailto:info@sumankandel.com">info@sumankandel.com</a></p>
        <form method="dialog"><button class="primary">Close</button></form>
    </dialog>
    <script src="app.js"></script>
