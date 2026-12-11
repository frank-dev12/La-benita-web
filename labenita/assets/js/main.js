(() => {
  const WHATSAPP = "51987654321";
  const logo = document.getElementById("logo-labenita");
  const nav = document.querySelector(".site-nav");

  let logoClicks = 0;
  let logoTimer = null;

  if (logo) {
    logo.addEventListener("click", () => {
      logoClicks += 1;
      window.clearTimeout(logoTimer);
      logoTimer = window.setTimeout(() => {
        logoClicks = 0;
      }, 2500);

      if (logoClicks === 5) {
        logoClicks = 0;
        window.location.href = "admin/login.php";
      }
    });
  }

  const btnArriba = document.getElementById("btnArriba");
  const onScroll = () => {
    if (nav) nav.classList.toggle("scrolled", window.scrollY > 40);
    if (btnArriba) btnArriba.classList.toggle("visible", window.scrollY > 700);
  };
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  if (btnArriba) btnArriba.addEventListener("click", () => window.scrollTo({ top: 0 }));

  // Resalta en el menú la sección visible.
  if (window.bootstrap?.ScrollSpy && document.getElementById("menuPrincipal")) {
    window.bootstrap.ScrollSpy.getOrCreateInstance(document.body, {
      target: "#menuPrincipal",
      rootMargin: "-40% 0px -55% 0px",
    });
  }

  // En móvil, cerrar el menú desplegable al elegir una sección.
  const collapseEl = document.getElementById("menuPrincipal");
  if (collapseEl) {
    collapseEl.querySelectorAll("a[href^='#']").forEach((a) =>
      a.addEventListener("click", () => {
        if (collapseEl.classList.contains("show")) {
          window.bootstrap.Collapse.getOrCreateInstance(collapseEl).hide();
        }
      })
    );
  }

  // Newsletter: confirmación en línea en lugar de alert().
  const formNews = document.getElementById("formNewsletter");
  const msgNews = document.getElementById("newsletterMsg");
  if (formNews && msgNews) {
    formNews.addEventListener("submit", (ev) => {
      ev.preventDefault();
      const input = formNews.querySelector("input");
      if (!input.checkValidity()) {
        msgNews.textContent = "Ingresa un correo válido.";
        msgNews.className = "newsletter-msg error";
        input.focus();
        return;
      }
      input.value = "";
      msgNews.textContent = "¡Gracias por suscribirte! Pronto recibirás nuestras novedades.";
      msgNews.className = "newsletter-msg ok";
    });
  }

  // Carta completa: mostrar/ocultar, filtros por categoría y búsqueda.
  const btnCarta = document.getElementById("btnVerMenu");
  const carta = document.getElementById("cartaCompleta");
  if (btnCarta && carta) {
    const label = btnCarta.querySelector(".js-label");
    const icon = btnCarta.querySelector("i");
    btnCarta.addEventListener("click", () => {
      const abrir = carta.hidden;
      carta.hidden = !abrir;
      btnCarta.setAttribute("aria-expanded", String(abrir));
      label.textContent = abrir ? "OCULTAR MENÚ COMPLETO" : "VER MENÚ COMPLETO";
      icon.className = `bi ${abrir ? "bi-arrow-up" : "bi-arrow-down"} ms-2`;
      if (abrir) carta.scrollIntoView({ block: "start" });
    });

    const filtros = carta.querySelectorAll(".menu-filter");
    const grupos = carta.querySelectorAll(".menu-group");
    const buscar = document.getElementById("buscarPlato");
    const vacio = document.getElementById("menuVacio");
    let catActiva = "todas";

    const normalizar = (t) => t.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

    const aplicar = () => {
      const q = normalizar(buscar ? buscar.value.trim() : "");
      let visibles = 0;
      grupos.forEach((g) => {
        const enCat = catActiva === "todas" || g.dataset.cat === catActiva;
        let enGrupo = 0;
        g.querySelectorAll(".menu-item").forEach((item) => {
          const ok = enCat && (!q || normalizar(item.dataset.buscar || "").includes(q));
          item.hidden = !ok;
          if (ok) enGrupo += 1;
        });
        g.hidden = enGrupo === 0;
        visibles += enGrupo;
      });
      if (vacio) vacio.hidden = visibles > 0;
    };

    filtros.forEach((btn) =>
      btn.addEventListener("click", () => {
        catActiva = btn.dataset.cat;
        filtros.forEach((b) => {
          b.classList.toggle("active", b === btn);
          b.setAttribute("aria-selected", String(b === btn));
        });
        aplicar();
      })
    );
    if (buscar) buscar.addEventListener("input", aplicar);
  }

  // Reserva: evitar doble envío.
  const formReserva = document.getElementById("formReserva");
  if (formReserva) {
    formReserva.addEventListener("submit", () => {
      const btn = formReserva.querySelector("button[type=submit]");
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>ENVIANDO…';
      }
    });
  }

  const counters = document.querySelectorAll(".hero-counters button");
  const hero = document.getElementById("heroCarousel");
  if (hero && counters.length) {
    hero.addEventListener("slide.bs.carousel", (event) => {
      counters.forEach((btn, i) => btn.classList.toggle("active", i === event.to));
    });
  }

  const modalEl = document.getElementById("modalPlato");
  if (!modalEl) return;

  const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);

  const fill = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  };

  const abrirPlato = async (id) => {
    fill("modalPlatoNombre", "Cargando…");
    fill("modalPlatoDesc", "");
    fill("modalPlatoIng", "");
    fill("modalPlatoTiempo", "");
    fill("modalPlatoPrecio", "");
    fill("modalPlatoCat", "…");
    document.getElementById("modalPlatoImg").src = "";
    modal.show();

    try {
      const res = await fetch(`obtener_plato.php?id=${encodeURIComponent(id)}`, {
        headers: { Accept: "application/json" },
      });
      const data = await res.json();
      if (!data.ok || !data.plato) {
        fill("modalPlatoNombre", "No se pudo cargar el plato");
        fill("modalPlatoDesc", data.mensaje || "Inténtalo de nuevo.");
        return;
      }

      const p = data.plato;
      document.getElementById("modalPlatoImg").src = p.imagen;
      document.getElementById("modalPlatoImg").alt = p.nombre;
      fill("modalPlatoCat", String(p.categoria || "").toUpperCase());
      fill("modalPlatoNombre", p.nombre);
      fill("modalPlatoPrecio", p.precio_formato);
      fill("modalPlatoDesc", p.descripcion);
      fill("modalPlatoIng", p.ingredientes);
      fill("modalPlatoTiempo", p.tiempo_preparacion);

      const estado = document.getElementById("modalPlatoEstado");
      estado.textContent = p.activo ? "Activo" : "Inactivo";
      estado.style.display = "inline-block";

      const texto = encodeURIComponent(
        `Hola La Benita, quiero pedir *${p.nombre}* (${p.precio_formato}).`
      );
      document.getElementById("modalPlatoWhatsapp").href = `https://wa.me/${WHATSAPP}?text=${texto}`;
    } catch (err) {
      fill("modalPlatoNombre", "Error de conexión");
      fill("modalPlatoDesc", "No se pudo consultar obtener_plato.php.");
    }
  };

  document.querySelectorAll("[data-plato-id]").forEach((card) => {
    const id = card.getAttribute("data-plato-id");
    const trigger = () => abrirPlato(id);
    card.addEventListener("click", trigger);
    if (card.tagName === "BUTTON") return;
    card.addEventListener("keydown", (ev) => {
      if (ev.key === "Enter" || ev.key === " ") {
        ev.preventDefault();
        trigger();
      }
    });
  });
})();
