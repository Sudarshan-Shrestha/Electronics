<style>
  .site-footer{
    background:#0f3d91;
    color:#fff;
    margin-top:60px;
}

.footer-content{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:40px;
    padding:40px 0;
    flex-wrap:wrap;
}

.footer-brand .logo{
    color:#fff;
    font-size:24px;
    font-weight:700;
    text-decoration:none;
    display:flex;
    align-items:center;
    gap:10px;
    margin-bottom:12px;
}

.footer-brand p{
    max-width:350px;
    color:#dbe8ff;
    line-height:1.6;
}

.footer-owner{
    display:flex;
    align-items:center;
    gap:18px;
    background:#ffffff;
    color:#222;
    padding:15px 20px;
    border-radius:12px;
    box-shadow:0 8px 20px rgba(0,0,0,.12);
}

.owner-photo{
    width:80px;
    height:80px;
    border-radius:50%;
    object-fit:cover;
    border:4px solid #0f3d91;
}

.owner-info h5{
    margin:0;
    color:#0f3d91;
    font-size:18px;
}

.owner-info p{
    margin:4px 0;
    font-size:14px;
}

.footer-bottom{
    background:#0b2f6d;
    text-align:center;
    padding:15px;
    color:#dbe8ff;
    border-top:1px solid rgba(255,255,255,.15);
}

.footer-bottom strong{
    color:#fff;
}

@media(max-width:768px){
    .footer-content{
        flex-direction:column;
        text-align:center;
    }

    .footer-owner{
        flex-direction:column;
    }
}
</style>
<footer class="site-footer">
    <div class="container footer-content">

        <div class="footer-brand">
            <a href="index.php" class="logo">
                <span class="logo-mark"><?= icon('bolt') ?></span>
                <span>TechNova</span>
            </a>
            <p>Quality electronics and technology solutions with trusted customer service.</p>
        </div>

        <div class="footer-owner">
            <img src="assets/images/sudarshan.jpg" alt="Sudarshan" class="owner-photo">

            <div class="owner-info">
                <h5>Sudarshan</h5>
                <p>Owner & Founder</p>

                <p>📞 +977-98XXXXXXXX</p>
                <p>✉️ sudarshan@email.com</p>
            </div>
        </div>

    </div>

    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> TechNova Electronics. All Rights Reserved | Designed & Developed by <strong>Sudarshan</strong></p>
    </div>
</footer>

<script src="<?= isset($ROOT) ? $ROOT : '' ?>assets/js/main.js"></script>