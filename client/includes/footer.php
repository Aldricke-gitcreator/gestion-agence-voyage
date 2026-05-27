</div><!-- /.client-main -->

<footer style="background:var(--c-dark);color:#94a3b8;padding:40px 32px 24px;margin-top:auto;">
    <div style="max-width:1140px;margin:0 auto;">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:32px;margin-bottom:32px;">
            <div>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <div style="width:34px;height:34px;border-radius:8px;background:linear-gradient(135deg,#38bdf8,#6366f1);display:flex;align-items:center;justify-content:center;color:#fff;font-size:14px;">
                        <i class="fas fa-plane-departure"></i>
                    </div>
                    <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;font-size:16px;color:#f1f5f9;"><?= APP_NAME ?></span>
                </div>
                <p style="font-size:13px;max-width:260px;line-height:1.7;">Votre partenaire de voyage de confiance pour des aventures inoubliables à travers le monde.</p>
            </div>
            <div>
                <div style="font-size:12px;font-weight:600;letter-spacing:.8px;text-transform:uppercase;color:#cbd5e1;margin-bottom:12px;">Navigation</div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <a href="index.php" style="color:#94a3b8;text-decoration:none;font-size:13px;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='#94a3b8'">Accueil</a>
                    <a href="destinations.php" style="color:#94a3b8;text-decoration:none;font-size:13px;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='#94a3b8'">Destinations</a>
                    <a href="voyages.php" style="color:#94a3b8;text-decoration:none;font-size:13px;" onmouseover="this.style.color='#38bdf8'" onmouseout="this.style.color='#94a3b8'">Nos voyages</a>
                </div>
            </div>
            <div>
                <div style="font-size:12px;font-weight:600;letter-spacing:.8px;text-transform:uppercase;color:#cbd5e1;margin-bottom:12px;">Contact</div>
                <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;">
                    <span><i class="fas fa-phone me-2" style="color:#38bdf8;"></i>+237 600 000 000</span>
                    <span><i class="fas fa-envelope me-2" style="color:#38bdf8;"></i>contact@agencevoyage.cm</span>
                    <span><i class="fas fa-map-marker-alt me-2" style="color:#38bdf8;"></i>Douala, Cameroun</span>
                </div>
            </div>
        </div>
        <div style="border-top:1px solid rgba(255,255,255,.08);padding-top:20px;text-align:center;font-size:12px;">
            &copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; Tous droits réservés
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
