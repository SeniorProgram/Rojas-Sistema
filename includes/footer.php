</main>

<footer class="footer-tech">
    

    <!-- Barra inferior -->
    <div class="footer-bottom">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6 mb-3 mb-md-0">
                    <p class="copyright-text">
                        <i class="fas fa-code"></i>
                        <span>© <?php echo date('Y'); ?> <strong><?php echo function_exists('getConfig') ? (getConfig('nombre_tienda') ?? 'Rojas Distribuciones') : 'Rojas Distribuciones'; ?></strong> — Desarrollado por <strong>AdresPick</strong></span>
                    </p>
                </div>
                <div class="col-md-6">
                    <div class="footer-badges">
                        <div class="badge-tech">
                            <i class="fas fa-shield-alt"></i>
                            <span>Seguro</span>
                        </div>
                        <div class="badge-tech">
                            <i class="fas fa-bolt"></i>
                            <span>Rápido</span>
                        </div>
                        <div class="badge-tech">
                            <i class="fas fa-check-circle"></i>
                            <span>Confiable</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
:root {
    --color-primary: #e60023;
    --color-accent: #ff3b3b;
    --color-light: #ffffff;
    --color-primary-dark: #990014;
    --color-accent-dark: #ff1f1f;
}

/* ============================================
   FOOTER PRINCIPAL
============================================ */
.footer-tech {
    background: linear-gradient(180deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
    color: white;
    margin-top: 3rem;
    position: relative;
    overflow: hidden;
}

/* Secciones superiores removidas */

/* Patrón de fondo tech */
.footer-tech::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: 
        linear-gradient(30deg, transparent 0%, transparent 49%, rgba(255, 59, 59, 0.03) 49%, rgba(255, 59, 59, 0.03) 51%, transparent 51%, transparent 100%),
        linear-gradient(-30deg, transparent 0%, transparent 49%, rgba(255, 59, 59, 0.03) 49%, rgba(255, 59, 59, 0.03) 51%, transparent 51%, transparent 100%);
    background-size: 60px 60px;
    pointer-events: none;
}

/* Línea superior turquesa */
.footer-tech::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: linear-gradient(90deg, var(--color-accent), var(--color-accent-dark), var(--color-accent));
    box-shadow: 0 2px 8px rgba(255, 59, 59, 0.4);
}

 

 

 

/* ============================================
   FOOTER BOTTOM
============================================ */
.footer-bottom {
    background: rgba(0, 0, 0, 0.2);
    padding: 1.25rem 0;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    position: relative;
    z-index: 2;
}

.copyright-text {
    color: rgba(236, 240, 241, 0.9);
    margin: 0;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.copyright-text i {
    color: var(--color-accent);
    font-size: 1rem;
}

.copyright-text strong {
    color: var(--color-accent);
    font-weight: 700;
}

.footer-badges {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    flex-wrap: wrap;
}

.badge-tech {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    background: rgba(255, 59, 59, 0.15);
    border: 1px solid rgba(255, 59, 59, 0.3);
    border-radius: 20px;
    color: white;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.3s ease;
}

.badge-tech:hover {
    background: var(--color-accent);
    border-color: var(--color-accent);
    transform: scale(1.05);
    box-shadow: 0 4px 12px rgba(255, 59, 59, 0.35);
}

.badge-tech i {
    font-size: 0.9rem;
}

/* ============================================
   RESPONSIVE
============================================ */
@media (max-width: 992px) {
    .footer-content {
        padding: 3rem 0 1.5rem 0;
    }

    .footer-brand {
        padding-right: 0;
        margin-bottom: 2rem;
    }

    .system-info-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .footer-wave {
        top: -30px;
    }

    .footer-wave svg {
        height: 40px;
    }

    .footer-content {
        padding: 2.5rem 0 1.5rem 0;
    }

    .brand-header {
        flex-direction: column;
        text-align: center;
    }

    .brand-description {
        text-align: center;
    }

    .system-info-grid {
        grid-template-columns: 1fr;
    }

    .footer-badges {
        justify-content: center;
    }

    .copyright-text {
        justify-content: center;
        text-align: center;
        margin-bottom: 1rem;
    }
}

@media (max-width: 576px) {
    .brand-name {
        font-size: 1.5rem;
    }

    .brand-tagline {
        font-size: 0.85rem;
    }

    .info-card {
        padding: 1rem;
    }

    .info-icon {
        width: 40px;
        height: 40px;
    }

    .info-icon i {
        font-size: 1rem;
    }

    .info-value {
        font-size: 1rem;
    }

    .clock-value {
        font-size: 1.1rem;
    }

    .footer-badges {
        gap: 0.5rem;
    }

    .badge-tech {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
    }
}

/* ============================================
   ANIMACIONES
============================================ */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.footer-brand,
.system-info-grid {
    animation: fadeInUp 0.6s ease;
}

.system-info-grid {
    animation-delay: 0.1s;
}

.info-card {
    animation: fadeInUp 0.6s ease backwards;
}

.info-card:nth-child(1) { animation-delay: 0.15s; }
.info-card:nth-child(2) { animation-delay: 0.2s; }
.info-card:nth-child(3) { animation-delay: 0.25s; }
.info-card:nth-child(4) { animation-delay: 0.3s; }
</style>

<script>
// Actualizar el reloj en tiempo real
function updateTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('es-ES', { 
        hour: '2-digit', 
        minute: '2-digit', 
        second: '2-digit' 
    });
    const timeElement = document.getElementById('currentTime');
    if (timeElement) {
        timeElement.textContent = timeString;
    }
}

// Actualizar cada segundo
setInterval(updateTime, 1000);

// Actualizar inmediatamente
updateTime();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="/mi_sistema/assets/js/scripts.js"></script>

</body>
</html>
