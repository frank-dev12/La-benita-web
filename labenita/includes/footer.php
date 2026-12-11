<footer class="site-footer" id="contacto">
    <div class="container">
        <div class="row g-4 gy-5">
            <div class="col-lg-4">
                <a class="brand-logo footer-brand" href="#inicio">
                    <span class="brand-emblem"><i class="bi bi-star"></i></span>
                    <span class="brand-text">LA BENITA<br><small>RESTAURANTE</small></span>
                </a>
                <p class="footer-about mt-3">Cocina peruana contemporánea en el corazón de Miraflores. Ingredientes de mercado, técnica de autor y un ambiente pensado para quedarse.</p>
                <div class="social-row">
                    <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="https://wa.me/51987654321" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    <a href="https://tiktok.com" target="_blank" rel="noopener" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="footer-title">Enlaces</h6>
                <ul class="footer-links">
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#nosotros">Nosotros</a></li>
                    <li><a href="#menu">Menú</a></li>
                    <li><a href="#reservas">Reservas</a></li>
                    <li><a href="#galeria">Galería</a></li>
                    <li><a href="#contacto">Contacto</a></li>
                </ul>
            </div>
            <div class="col-md-6 col-lg-3">
                <h6 class="footer-title">Información</h6>
                <ul class="footer-info">
                    <li><i class="bi bi-geo-alt-fill"></i> <a href="https://www.google.com/maps/search/?api=1&amp;query=Av.+La+Mar+1234+Miraflores+Lima" target="_blank" rel="noopener">Av. La Mar 1234, Miraflores</a></li>
                    <li><i class="bi bi-telephone-fill"></i> <a href="tel:+51987654321">+51 987 654 321</a></li>
                    <li><i class="bi bi-envelope-fill"></i> <a href="mailto:hola@labenita.com">hola@labenita.com</a></li>
                    <li><i class="bi bi-clock-fill"></i> Lun–Dom 12:00 pm – 11:00 pm</li>
                </ul>
            </div>
            <div class="col-lg-3">
                <h6 class="footer-title">Suscríbete</h6>
                <p class="footer-about">Recibe novedades del menú y promociones de temporada.</p>
                <form class="newsletter-form" id="formNewsletter" novalidate>
                    <input type="email" class="form-control" placeholder="Tu correo" required aria-label="Tu correo electrónico">
                    <button type="submit" aria-label="Enviar"><i class="bi bi-send-fill"></i></button>
                </form>
                <p class="newsletter-msg" id="newsletterMsg" role="status" aria-live="polite"></p>
            </div>
        </div>
        <div class="footer-copy">© <?= date('Y') ?> La Benita Restaurante. Todos los derechos reservados.</div>
    </div>
</footer>

<a class="whatsapp-float" href="https://wa.me/51987654321?text=Hola%20La%20Benita%2C%20quisiera%20hacer%20una%20consulta." target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp">
    <i class="bi bi-whatsapp"></i><span>¿Reservas o pedidos?</span>
</a>
<button type="button" class="back-to-top" id="btnArriba" aria-label="Volver arriba"><i class="bi bi-arrow-up"></i></button>

<div class="modal fade dish-modal" id="modalPlato" tabindex="-1" aria-hidden="true" aria-labelledby="modalPlatoNombre">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <button type="button" class="btn-close-modal" data-bs-dismiss="modal" aria-label="Cerrar">&times;</button>
            <div class="row g-0">
                <div class="col-md-5 dish-modal-media">
                    <img id="modalPlatoImg" src="" alt="">
                    <button type="button" class="btn btn-edit-fake d-none" id="btnEditarPlato">
                        <i class="bi bi-pencil me-2"></i>Editar plato
                    </button>
                </div>
                <div class="col-md-7 dish-modal-body">
                    <span class="badge-cat" id="modalPlatoCat">—</span>
                    <h3 id="modalPlatoNombre">Cargando…</h3>
                    <div class="d-flex align-items-center gap-3 flex-wrap">
                        <span class="price-lg" id="modalPlatoPrecio"></span>
                        <span class="badge-status" id="modalPlatoEstado">Activo</span>
                    </div>
                    <p id="modalPlatoDesc" class="mt-3 mb-4"></p>
                    <div class="modal-block">
                        <h6><i class="bi bi-check2-square me-2"></i>Ingredientes principales</h6>
                        <p id="modalPlatoIng"></p>
                    </div>
                    <div class="modal-block">
                        <h6><i class="bi bi-clock me-2"></i>Tiempo de preparación</h6>
                        <p id="modalPlatoTiempo"></p>
                    </div>
                    <a id="modalPlatoWhatsapp" class="btn btn-whatsapp w-100 mt-2" href="#" target="_blank" rel="noopener">
                        <i class="bi bi-whatsapp me-2"></i>Pedir por WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
