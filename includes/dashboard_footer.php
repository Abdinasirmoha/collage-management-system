<?php
/**
 * Dashboard layout footer: closes the layout and adds the session
 * expiry warning modal plus the shared JavaScript file.
 */
?>
        </div><!-- /.dash-content -->
    </div><!-- /.dash-main -->
</div><!-- /.dash-wrapper -->

<div class="expiry-modal" id="expiryModal">
    <div class="box">
        <h3>Your session is about to expire</h3>
        <p>You will be logged out soon because of inactivity.</p>
        <div class="countdown" id="expiryCountdown">60</div>
        <button type="button" class="btn btn-primary" id="stayLoggedInBtn">Stay logged in</button>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>js/main.js"></script>
</body>
</html>
