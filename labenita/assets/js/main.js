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

  window.addEventListener("scroll", () => {
    if (!nav) return;
    nav.classList.toggle("scrolled", window.scrollY > 40);
  });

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
    card.addEventListener("keydown", (ev) => {
      if (ev.key === "Enter" || ev.key === " ") {
        ev.preventDefault();
        trigger();
      }
    });
  });
})();
